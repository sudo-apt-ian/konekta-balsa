<?php
/**
 * ============================================================
 * KONEKTA BALSA — IoT RFID Cards API (/api/cards)
 * ============================================================
 * GET    /api/cards          ESP32 (x-api-key) or Admin/Staff: list cards
 *                            Returns compact JSON: [{"uid":"...","name":"..."}]
 * POST   /api/cards          Admin/Staff: register or update {uid, name, reservation_id?}
 * DELETE /api/cards?uid=XX   Admin/Staff: unregister card
 * ============================================================
 */
require_once __DIR__ . '/../config/session.php';
require_once __DIR__ . '/../config/database.php';
require_once __DIR__ . '/../config/constants.php';
require_once __DIR__ . '/../includes/functions.php';
require_once __DIR__ . '/../includes/auth.php';
require_once __DIR__ . '/../includes/rfid_helper.php';

header('Content-Type: application/json; charset=utf-8');
header('Cache-Control: no-store, no-cache, must-revalidate');

$method   = strtoupper((string)($_SERVER['REQUEST_METHOD'] ?? 'GET'));
$isDevice = isValidRfidDeviceRequest();
$isDash   = isValidRfidDashboardRequest();

$db = db();
ensureRfidTables($db);

if ($method === 'GET') {
    if (!$isDevice && !$isDash) {
        http_response_code(401);
        echo json_encode(['error' => 'Unauthorized']);
        exit;
    }

    // ESP32 expects exact compact JSON with keys in order: [{"uid":"...","name":"..."}]
    if ($isDevice && !$isDash) {
        $devHeader = getRfidHeader('x-device-id');
        recordRfidDeviceHeartbeat($db, $devHeader !== '' ? $devHeader : 'esp32-1');

        $rows = $db->query('SELECT uid, name FROM rfid_cards ORDER BY registered_at ASC')->fetchAll();
        $out = [];
        foreach ($rows as $r) {
            $out[] = [
                'uid'  => strtoupper((string)$r['uid']),
                'name' => cleanRfidCardName((string)($r['name'] ?? '')),
            ];
        }
        echo json_encode($out, JSON_UNESCAPED_SLASHES | JSON_UNESCAPED_UNICODE);
        exit;
    }

    // Dashboard request gets enriched card rows with linked reservation code
    $rows = $db->query(
        "SELECT rc.uid, rc.name, rc.reservation_id, rc.registered_at,
                r.reference_code AS reservation_code, c.name AS cottage_name
         FROM rfid_cards rc
         LEFT JOIN reservations r ON r.id = rc.reservation_id
         LEFT JOIN cottages c ON c.id = r.cottage_id
         ORDER BY rc.registered_at DESC"
    )->fetchAll();

    $out = [];
    foreach ($rows as $r) {
        $out[] = [
            'uid'              => strtoupper((string)$r['uid']),
            'name'             => (string)($r['name'] ?? ''),
            'reservation_id'   => $r['reservation_id'] ? (int)$r['reservation_id'] : null,
            'reservation_code' => $r['reservation_code'] ?: null,
            'cottage_name'     => $r['cottage_name'] ?: null,
            'registered_at'    => (string)$r['registered_at'],
        ];
    }
    echo json_encode($out, JSON_UNESCAPED_SLASHES | JSON_UNESCAPED_UNICODE);
    exit;
}

if (!$isDash) {
    http_response_code(401);
    echo json_encode(['error' => 'Unauthorized']);
    exit;
}

// Validate CSRF for session-authenticated dashboard mutations
if (isLoggedIn()) {
    $csrf = getRfidHeader('x-csrf-token') ?: (string)($_POST['csrf_token'] ?? '');
    if (!validateCSRFToken($csrf)) {
        http_response_code(403);
        echo json_encode(['error' => 'Invalid CSRF token. Please refresh the page.']);
        exit;
    }
}

if ($method === 'POST') {
    $raw  = file_get_contents('php://input');
    $body = json_decode($raw ?: '', true);
    if (!is_array($body)) {
        http_response_code(400);
        echo json_encode(['error' => 'Bad JSON']);
        exit;
    }

    $uid = strtoupper(trim((string)($body['uid'] ?? '')));
    if (!isValidRfidUid($uid)) {
        http_response_code(400);
        echo json_encode(['error' => 'Bad card ID (hex letters and numbers, 8 to 20 characters)']);
        exit;
    }

    $name  = cleanRfidCardName((string)($body['name'] ?? ''));
    $resId = !empty($body['reservation_id']) ? (int)$body['reservation_id'] : null;
    if ($resId !== null && $resId <= 0) {
        $resId = null;
    }

    $actorId = isLoggedIn() ? currentUserId() : null;
    $stmt = $db->prepare(
        "INSERT INTO rfid_cards (uid, name, reservation_id, registered_by, registered_at)
         VALUES (?, ?, ?, ?, NOW())
         ON DUPLICATE KEY UPDATE
           name = VALUES(name),
           reservation_id = VALUES(reservation_id),
           registered_by = VALUES(registered_by)"
    );
    $stmt->execute([$uid, $name, $resId, $actorId]);

    if ($actorId) {
        logActivity($actorId, 'rfid_card_registered', 'rfid_cards', null, null, [
            'uid' => $uid,
            'name' => $name,
            'reservation_id' => $resId,
        ]);
    }

    http_response_code(201);
    echo json_encode(['ok' => true, 'uid' => $uid, 'name' => $name]);
    exit;
}

if ($method === 'DELETE') {
    $uid = strtoupper(trim((string)($_GET['uid'] ?? '')));
    if (!isValidRfidUid($uid)) {
        http_response_code(400);
        echo json_encode(['error' => 'Bad card ID']);
        exit;
    }

    $stmt = $db->prepare('DELETE FROM rfid_cards WHERE uid = ?');
    $stmt->execute([$uid]);
    $removed = $stmt->rowCount() > 0;

    if ($removed && isLoggedIn()) {
        logActivity(currentUserId(), 'rfid_card_unregistered', 'rfid_cards', null, null, ['uid' => $uid]);
    }

    echo json_encode(['ok' => true, 'removed' => $removed]);
    exit;
}

http_response_code(405);
echo json_encode(['error' => 'Method not allowed']);
