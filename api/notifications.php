<?php
/**
 * ============================================================
 * WAVERESERVE — Live Notifications & Unread Counter API
 * ============================================================
 * Returns unread notification & message counts for navbar/sidebar
 * badges and supports marking notifications as read via AJAX.
 * ============================================================
 */
require_once __DIR__ . '/../config/session.php';
require_once __DIR__ . '/../config/database.php';
require_once __DIR__ . '/../config/constants.php';
require_once __DIR__ . '/../includes/functions.php';
require_once __DIR__ . '/../includes/auth.php';

if (!headers_sent()) {
    header('Content-Type: application/json; charset=utf-8');
}

if (!isLoggedIn()) {
    echo json_encode([
        'success'              => true,
        'authenticated'        => false,
        'unread_notifications' => 0,
        'unread_messages'      => 0,
    ]);
    return;
}

$user   = currentUser();
$userId = (int)($user['id'] ?? 0);
$db     = db();

$rawBody = file_get_contents('php://input');
$jsonIn  = [];
if (is_string($rawBody) && trim($rawBody) !== '') {
    $decoded = json_decode($rawBody, true);
    if (is_array($decoded)) {
        $jsonIn = $decoded;
    }
}
$input  = array_merge($_GET, $_POST, $jsonIn);
$action = (string)($input['action'] ?? 'counts');

if (($_SERVER['REQUEST_METHOD'] ?? 'GET') === 'POST') {
    $token = (string)($input['csrf_token'] ?? $_SERVER['HTTP_X_CSRF_TOKEN'] ?? '');
    if (!validateCSRFToken($token)) {
        echo json_encode(['success' => false, 'message' => 'Invalid CSRF token.']);
        exit;
    }

    if ($action === 'mark_read') {
        $notifId = (int)($input['notification_id'] ?? 0);
        if ($notifId > 0) {
            $db->prepare('UPDATE notifications SET is_read = 1, read_at = NOW() WHERE id = ? AND user_id = ?')
               ->execute([$notifId, $userId]);
        }
    } elseif ($action === 'mark_all_read') {
        $db->prepare('UPDATE notifications SET is_read = 1, read_at = NOW() WHERE user_id = ? AND is_read = 0')
           ->execute([$userId]);
    }
}

echo json_encode([
    'success'              => true,
    'authenticated'        => true,
    'unread_notifications' => getUnreadNotificationCount($userId, $db),
    'unread_messages'      => getUnreadMessageCount($userId, $db),
]);

