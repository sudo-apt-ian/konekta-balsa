<?php
/**
 * ============================================================
 * WAVERESERVE — Threaded Messaging API (AJAX)
 * ============================================================
 * Fetches thread messages, creates new threads, or appends a
 * reply in an active client-admin/staff thread with role-based
 * access enforcement via `includes/services/message_service.php`.
 * ============================================================
 */
require_once __DIR__ . '/../config/session.php';
require_once __DIR__ . '/../config/database.php';
require_once __DIR__ . '/../config/constants.php';
require_once __DIR__ . '/../includes/functions.php';
require_once __DIR__ . '/../includes/auth.php';
require_once __DIR__ . '/../includes/services/message_service.php';

if (!headers_sent()) {
    header('Content-Type: application/json; charset=utf-8');
}

if (!isLoggedIn()) {
    http_response_code(401);
    echo json_encode(['success' => false, 'message' => 'Authentication required.']);
    return;
}

$user   = currentUser();
$userId = (int)$user['id'];
$role   = (string)$user['role'];
$db     = db();

$rawBody = file_get_contents('php://input');
$jsonIn  = [];
if (is_string($rawBody) && trim($rawBody) !== '') {
    $decoded = json_decode($rawBody, true);
    if (is_array($decoded)) {
        $jsonIn = $decoded;
    }
}
$input    = array_merge($_GET, $_POST, $jsonIn);
$action   = (string)($input['action'] ?? 'list');
$threadId = (int)($input['thread_id'] ?? 0);

if (($_SERVER['REQUEST_METHOD'] ?? 'GET') === 'POST') {
    $token = (string)($input['csrf_token'] ?? $_SERVER['HTTP_X_CSRF_TOKEN'] ?? '');
    if (!validateCSRFToken($token)) {
        echo json_encode(['success' => false, 'message' => 'Invalid CSRF token.']);
        return;
    }

    if ($action === 'create_thread') {
        $res = createMessageThread(
            $userId,
            (string)($input['subject'] ?? ''),
            (string)($input['body'] ?? ''),
            (string)($input['category'] ?? 'general'),
            !empty($input['reservation_id']) ? (int)$input['reservation_id'] : null,
            !empty($input['enrollment_id']) ? (int)$input['enrollment_id'] : null,
            !empty($input['research_id']) ? (int)$input['research_id'] : null
        );
        echo json_encode($res);
        return;
    }

    // Default POST action: reply to thread
    $res = postThreadReply(
        $threadId,
        $userId,
        $role,
        (string)($input['body'] ?? ''),
        isset($input['status']) ? (string)$input['status'] : null,
        !empty($input['assigned_to']) ? (int)$input['assigned_to'] : null
    );
    echo json_encode($res);
    return;
}

if ($threadId <= 0) {
    echo json_encode(['success' => false, 'message' => 'Valid thread_id is required.']);
    return;
}

$stmtThread = $db->prepare('SELECT * FROM message_threads WHERE id = ? LIMIT 1');
$stmtThread->execute([$threadId]);
$thread = $stmtThread->fetch();

if (!$thread) {
    echo json_encode(['success' => false, 'message' => 'Conversation thread not found.']);
    return;
}

$isStaffOrAdmin = in_array($role, [ROLE_ADMIN, ROLE_STAFF], true);
if (!$isStaffOrAdmin && (int)$thread['client_user_id'] !== $userId) {
    http_response_code(403);
    echo json_encode(['success' => false, 'message' => 'Access denied to this conversation thread.']);
    return;
}

// Fetch messages in thread
$stmtMsgs = $db->prepare(
    'SELECT m.id, m.sender_id, m.receiver_id, m.subject, m.body, m.is_read, m.created_at,
            u.first_name, u.last_name, u.role
     FROM messages m
     JOIN users u ON u.id = m.sender_id
     WHERE m.thread_id = ?
     ORDER BY m.created_at ASC, m.id ASC'
);
$stmtMsgs->execute([$threadId]);
$messages = $stmtMsgs->fetchAll();

echo json_encode([
    'success'  => true,
    'thread'   => [
        'id'             => (int)$thread['id'],
        'subject'        => $thread['subject'],
        'category'       => $thread['category'],
        'client_user_id' => (int)$thread['client_user_id'],
        'assigned_to'    => $thread['assigned_to'] ? (int)$thread['assigned_to'] : null,
        'status'         => $thread['status'],
    ],
    'messages' => $messages,
]);
