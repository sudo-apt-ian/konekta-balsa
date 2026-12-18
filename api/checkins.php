<?php
/**
 * ============================================================
 * KONEKTA BALSA — IoT RFID Check-Ins Feed (/api/checkins)
 * ============================================================
 * GET    /api/checkins          Admin/Staff: latest 100 tap events
 * GET    /api/checkins?meta=1   Admin/Staff: {device_status, rows}
 * DELETE /api/checkins          Admin/Staff: clear tap activity log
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

if (!isValidRfidDashboardRequest()) {
    http_response_code(401);
    echo json_encode(['error' => 'Unauthorized']);
    exit;
}

$method = strtoupper((string)($_SERVER['REQUEST_METHOD'] ?? 'GET'));
$db = db();
ensureRfidTables($db);

if ($method === 'DELETE') {
    if (isLoggedIn()) {
        $csrf = getRfidHeader('x-csrf-token') ?: (string)($_POST['csrf_token'] ?? '');
        if (!validateCSRFToken($csrf)) {
            http_response_code(403);
            echo json_encode(['error' => 'Invalid CSRF token. Please refresh the page.']);
            exit;
        }
    }
    $deleted = $db->exec('DELETE FROM rfid_checkins');
    if (isLoggedIn()) {
        logActivity(currentUserId(), 'rfid_log_cleared', 'rfid_checkins', null, 'Cleared RFID check-in activity log');
    }
    echo json_encode(['ok' => true, 'deleted' => (int)$deleted]);
    exit;
}

if ($method !== 'GET') {
    http_response_code(405);
    echo json_encode(['error' => 'Method not allowed']);
    exit;
}

$rows = $db->query(
    "SELECT ci.id, ci.device, ci.uid, ci.name, ci.reservation_id, ci.event, ci.occurred_at,
            r.reference_code AS reservation_code, c.name AS cottage_name
     FROM rfid_checkins ci
     LEFT JOIN reservations r ON r.id = ci.reservation_id
     LEFT JOIN cottages c ON c.id = r.cottage_id
     ORDER BY ci.occurred_at DESC, ci.id DESC
     LIMIT 100"
)->fetchAll();

$out = [];
foreach ($rows as $r) {
    $ts = strtotime((string)$r['occurred_at']);
    $out[] = [
        'id'               => (int)$r['id'],
        'device'           => (string)$r['device'],
        'uid'              => strtoupper((string)$r['uid']),
        'name'             => $r['name'] !== null ? (string)$r['name'] : '',
        'reservation_id'   => $r['reservation_id'] ? (int)$r['reservation_id'] : null,
        'reservation_code' => $r['reservation_code'] ?: null,
        'cottage_name'     => $r['cottage_name'] ?: null,
        'event'            => (string)$r['event'],
        'occurred_at'      => $ts ? date('c', $ts) : (string)$r['occurred_at'],
        'occurred_at_ph'   => $ts ? date('M j, Y g:i:s A', $ts) : (string)$r['occurred_at'],
    ];
}

if (!empty($_GET['meta'])) {
    echo json_encode([
        'device_status' => getRfidDeviceStatus($db),
        'rows'          => $out,
    ], JSON_UNESCAPED_SLASHES | JSON_UNESCAPED_UNICODE);
    exit;
}

echo json_encode($out, JSON_UNESCAPED_SLASHES | JSON_UNESCAPED_UNICODE);
