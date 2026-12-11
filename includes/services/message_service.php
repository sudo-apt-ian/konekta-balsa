<?php
/**
 * ============================================================
 * WAVERESERVE — Threaded Messaging Backend Service
 * ============================================================
 * Manages client-resort conversation threads (`message_threads`)
 * and individual messages (`messages`) with read-receipt tracking
 * and event notifications.
 * ============================================================
 */
require_once __DIR__ . '/../../config/database.php';
require_once __DIR__ . '/../../config/constants.php';
require_once __DIR__ . '/../functions.php';
require_once __DIR__ . '/notification_service.php';

/**
 * Create a new conversation thread and initial message.
 *
 * @param int         $clientId
 * @param string      $subject
 * @param string      $body
 * @param string      $category
 * @param int|null    $reservationId
 * @param int|null    $enrollmentId
 * @param int|null    $researchId
 * @param int|null    $inquiryId
 * @return array      ['success' => bool, 'thread_id' => int, 'message_id' => int]
 */
function createMessageThread(
    int $clientId,
    string $subject,
    string $body,
    string $category = 'general',
    ?int $reservationId = null,
    ?int $enrollmentId = null,
    ?int $researchId = null,
    ?int $inquiryId = null
): array {
    $db = db();
    $subject = trim($subject);
    $body    = trim($body);

    if ($subject === '' || $body === '') {
        return ['success' => false, 'message' => 'Subject and message body are required.'];
    }

    if (!in_array($category, ['reservation', 'training', 'research', 'payment', 'general'], true)) {
        $category = 'general';
    }

    $targetRole = $category === 'training' ? ROLE_STAFF : ROLE_ADMIN;
    $stmtRec = $db->prepare('SELECT id FROM users WHERE role = ? AND is_active = 1 ORDER BY id ASC LIMIT 1');
    $stmtRec->execute([$targetRole]);
    $receiverId = (int)($stmtRec->fetchColumn() ?: 1);

    $ownTx = !$db->inTransaction();
    if ($ownTx) {
        $db->beginTransaction();
    }

    try {
        $stmtThr = $db->prepare(
            "INSERT INTO message_threads
             (subject, category, client_user_id, assigned_to, reservation_id, enrollment_id, research_id, inquiry_id,
              status, client_last_read_at, last_message_at)
             VALUES (?, ?, ?, ?, ?, ?, ?, ?, 'open', NOW(), NOW())"
        );
        $stmtThr->execute([$subject, $category, $clientId, $receiverId, $reservationId, $enrollmentId, $researchId, $inquiryId]);
        $threadId = (int)$db->lastInsertId();

        $stmtMsg = $db->prepare(
            'INSERT INTO messages (thread_id, sender_id, receiver_id, subject, body, is_read)
             VALUES (?, ?, ?, ?, ?, 0)'
        );
        $stmtMsg->execute([$threadId, $clientId, $receiverId, $subject, $body]);
        $messageId = (int)$db->lastInsertId();

        createNotification(
            $receiverId,
            NOTIF_MESSAGE,
            'New Inquiry: ' . truncate($subject, 50),
            'New conversation thread #' . $threadId . ' opened.',
            ($targetRole === ROLE_ADMIN ? BASE_URL . '/admin/messages.php?thread_id=' : BASE_URL . '/staff/messages.php?thread_id=') . $threadId
        );

        logActivity($clientId, 'create_message_thread', 'message_threads', $threadId, null, [
            'subject'  => $subject,
            'category' => $category,
        ]);

        if ($ownTx) {
            $db->commit();
        }

        return [
            'success'    => true,
            'thread_id'  => $threadId,
            'message_id' => $messageId,
        ];
    } catch (Throwable $e) {
        if ($ownTx && $db->inTransaction()) {
            $db->rollBack();
        }
        error_log('createMessageThread failed: ' . $e->getMessage());
        return ['success' => false, 'message' => 'Could not create conversation thread.'];
    }
}

/**
 * Append a reply to an existing conversation thread with authorization verification.
 *
 * @param int         $threadId
 * @param int         $senderId
 * @param string      $senderRole
 * @param string      $body
 * @param string|null $nextStatus
 * @param int|null    $assignTo
 * @return array
 */
function postThreadReply(
    int $threadId,
    int $senderId,
    string $senderRole,
    string $body,
    ?string $nextStatus = null,
    ?int $assignTo = null
): array {
    $db   = db();
    $body = trim($body);
    if ($body === '') {
        return ['success' => false, 'message' => 'Message body cannot be empty.'];
    }

    $stmtThr = $db->prepare('SELECT * FROM message_threads WHERE id = ? LIMIT 1');
    $stmtThr->execute([$threadId]);
    $thread = $stmtThr->fetch();

    if (!$thread) {
        return ['success' => false, 'message' => 'Conversation thread not found.'];
    }

    $isStaffOrAdmin = in_array($senderRole, [ROLE_ADMIN, ROLE_STAFF], true);
    $clientId       = (int)$thread['client_user_id'];

    if (!$isStaffOrAdmin && $clientId !== $senderId) {
        return ['success' => false, 'message' => 'Access denied to this conversation thread.'];
    }

    $receiverId = $isStaffOrAdmin ? $clientId : (int)($thread['assigned_to'] ?: 1);
    $statusVal  = ($nextStatus && in_array($nextStatus, ['open', 'resolved', 'closed'], true))
        ? $nextStatus
        : 'open';
    $assignedVal = $assignTo ?: ($isStaffOrAdmin ? $senderId : ($thread['assigned_to'] ?: 1));

    $ownTx = !$db->inTransaction();
    if ($ownTx) {
        $db->beginTransaction();
    }

    try {
        $stmtMsg = $db->prepare(
            'INSERT INTO messages (thread_id, sender_id, receiver_id, subject, body, is_read)
             VALUES (?, ?, ?, ?, ?, 0)'
        );
        $stmtMsg->execute([$threadId, $senderId, $receiverId, 'Re: ' . $thread['subject'], $body]);
        $messageId = (int)$db->lastInsertId();

        if ($isStaffOrAdmin) {
            $db->prepare(
                'UPDATE message_threads
                 SET status = ?, assigned_to = ?, staff_last_read_at = NOW(), last_message_at = NOW()
                 WHERE id = ?'
            )->execute([$statusVal, $assignedVal, $threadId]);

            createNotification(
                $clientId,
                NOTIF_MESSAGE,
                'Reply on: ' . truncate($thread['subject'], 50),
                truncate($body, 90),
                BASE_URL . '/guest/messages.php?thread_id=' . $threadId
            );
        } else {
            $db->prepare(
                "UPDATE message_threads
                 SET status = 'open', client_last_read_at = NOW(), last_message_at = NOW()
                 WHERE id = ?"
            )->execute([$threadId]);

            createNotification(
                $receiverId,
                NOTIF_MESSAGE,
                'Client Reply: ' . truncate($thread['subject'], 50),
                truncate($body, 90),
                BASE_URL . '/admin/messages.php?thread_id=' . $threadId
            );
        }

        logActivity($senderId, 'reply_message_thread', 'messages', $messageId, null, [
            'thread_id' => $threadId,
            'status'    => $statusVal,
        ]);

        if ($ownTx) {
            $db->commit();
        }

        return [
            'success'    => true,
            'thread_id'  => $threadId,
            'message_id' => $messageId,
            'status'     => $statusVal,
        ];
    } catch (Throwable $e) {
        if ($ownTx && $db->inTransaction()) {
            $db->rollBack();
        }
        error_log('postThreadReply failed: ' . $e->getMessage());
        return ['success' => false, 'message' => 'Could not send reply.'];
    }
}

