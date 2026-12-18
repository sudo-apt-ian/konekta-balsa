<?php
/**
 * ============================================================
 * KONEKTA BALSA — IoT RFID Check-In Webhook (/api/checkin)
 * ============================================================
 * ESP32 posts every card tap here:
 *   POST /api/checkin
 *   Header: x-api-key: <DEVICE_API_KEY>
 *   Body:   {"device":"esp32-1","uid":"04A1B2C3","name":"Ana","event":"check_in","epoch":1760000000}
 *
 * - Saves row into rfid_checkins.
 * - If card is linked to a Konekta Balsa reservation, automatically
 *   syncs status: check_in -> checked_in, return -> completed.
 * - On event === 'return', unregisters the card from rfid_cards and
 *   replies {"ok":true,"unregistered":true} so the board removes it immediately.
 * ============================================================
 */
require_once __DIR__ . '/../config/session.php';
require_once __DIR__ . '/../config/database.php';
require_once __DIR__ . '/../config/constants.php';
require_once __DIR__ . '/../includes/functions.php';
require_once __DIR__ . '/../includes/auth.php';
require_once __DIR__ . '/../includes/rfid_helper.php';

header('Content-Type: application/json; charset=utf-8');
header('Cache-Control: no-store');

if (strtoupper((string)($_SERVER['REQUEST_METHOD'] ?? '')) !== 'POST') {
    http_response_code(405);
    echo json_encode(['error' => 'Method not allowed']);
    exit;
}

if (!isValidRfidDeviceRequest()) {
    http_response_code(401);
    echo json_encode(['error' => 'Unauthorized']);
    exit;
}

$raw  = file_get_contents('php://input');
$body = json_decode($raw ?: '', true);
if (!is_array($body)) {
    http_response_code(400);
    echo json_encode(['error' => 'Bad JSON']);
    exit;
}

$uid    = strtoupper(trim((string)($body['uid'] ?? '')));
$event  = trim((string)($body['event'] ?? ''));
$device = mb_substr(trim((string)($body['device'] ?? 'esp32-1')), 0, 40);
$name   = mb_substr(trim((string)($body['name'] ?? '')), 0, 40);
$name   = $name !== '' ? $name : null;

if (!isValidRfidUid($uid)) {
    http_response_code(400);
    echo json_encode(['error' => 'Bad uid']);
    exit;
}
if (!in_array($event, ['check_in', 'return', 'denied'], true)) {
    http_response_code(400);
    echo json_encode(['error' => 'Bad event']);
    exit;
}

// Use device NTP epoch when sane; otherwise fall back to accurate server time (Asia/Manila)
$epoch = isset($body['epoch']) ? (int)$body['epoch'] : 0;
$now   = time();
$deviceTimeOk = ($epoch > 1700000000 && $epoch < $now + 86400);
$occurredAt = $deviceTimeOk ? date('Y-m-d H:i:s', $epoch) : date('Y-m-d H:i:s', $now);

$db = db();
ensureRfidTables($db);
recordRfidDeviceHeartbeat($db, $device ?: 'esp32-1');

// Look up registered card to see if it's linked to a floating cottage reservation
$stmtCard = $db->prepare('SELECT uid, name, reservation_id FROM rfid_cards WHERE uid = ? LIMIT 1');
$stmtCard->execute([$uid]);
$cardRow = $stmtCard->fetch();

$linkedResId = ($cardRow && !empty($cardRow['reservation_id'])) ? (int)$cardRow['reservation_id'] : null;
if ($name === null && $cardRow && !empty($cardRow['name'])) {
    $name = (string)$cardRow['name'];
}

$stmtIns = $db->prepare(
    'INSERT INTO rfid_checkins (device, uid, name, reservation_id, event, occurred_at, received_at)
     VALUES (?, ?, ?, ?, ?, ?, NOW())'
);
$stmtIns->execute([$device ?: 'esp32-1', $uid, $name, $linkedResId, $event, $occurredAt]);

// Automatically sync linked floating cottage reservation status
if ($linkedResId !== null) {
    try {
        if ($event === 'check_in') {
            $upd = $db->prepare("UPDATE reservations SET status = 'checked_in' WHERE id = ? AND status = 'confirmed'");
            $upd->execute([$linkedResId]);
            if ($upd->rowCount() > 0) {
                logActivity(null, 'rfid_reservation_checked_in', 'reservations', $linkedResId, ['status' => 'confirmed'], ['status' => 'checked_in', 'uid' => $uid, 'device' => $device]);
            }
        } elseif ($event === 'return') {
            $upd = $db->prepare("UPDATE reservations SET status = 'completed' WHERE id = ? AND status = 'checked_in'");
            $upd->execute([$linkedResId]);
            if ($upd->rowCount() > 0) {
                logActivity(null, 'rfid_reservation_completed', 'reservations', $linkedResId, ['status' => 'checked_in'], ['status' => 'completed', 'uid' => $uid, 'device' => $device]);
            }
        }
    } catch (Throwable $ex) {
        error_log('RFID reservation sync warning: ' . $ex->getMessage());
    }
}

$unregistered = false;
$autoUnreg = getSetting('rfid_auto_unregister_return', '1') !== '0';
if ($event === 'return' && $autoUnreg) {
    $del = $db->prepare('DELETE FROM rfid_cards WHERE uid = ?');
    $del->execute([$uid]);
    $unregistered = $del->rowCount() > 0;
}

http_response_code(201);
echo json_encode(['ok' => true, 'unregistered' => $unregistered]);
