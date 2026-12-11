<?php
/**
 * ============================================================
 * WAVERESERVE — Notification Backend Service
 * ============================================================
 * Event-driven notifications for users and role-based broadcast
 * alerts (e.g., notifying all active Admins or Staff).
 * ============================================================
 */
require_once __DIR__ . '/../../config/database.php';
require_once __DIR__ . '/../../config/constants.php';
require_once __DIR__ . '/../functions.php';

/**
 * Notify all active users holding a specific role (e.g., ROLE_ADMIN or ROLE_STAFF).
 *
 * @param string|array $roles
 * @param string       $type
 * @param string       $title
 * @param string       $message
 * @param string|null  $link
 * @return int         Number of notifications created
 */
function notifyRoleUsers(
    string|array $roles,
    string $type,
    string $title,
    string $message,
    ?string $link = null
): int {
    $db       = db();
    $roleList = is_array($roles) ? array_values($roles) : [$roles];
    if (empty($roleList)) {
        return 0;
    }

    $placeholders = implode(',', array_fill(0, count($roleList), '?'));
    $stmt = $db->prepare("SELECT id FROM users WHERE is_active = 1 AND role IN ({$placeholders})");
    $stmt->execute($roleList);
    $userIds = $stmt->fetchAll(PDO::FETCH_COLUMN);

    $count = 0;
    foreach ($userIds as $uid) {
        createNotification((int)$uid, $type, $title, $message, $link);
        $count++;
    }
    return $count;
}

/**
 * Mark a single notification or all notifications for a user as read.
 *
 * @param int      $userId
 * @param int|null $notificationId  Null to mark all as read
 * @return int     Affected rows
 */
function markUserNotificationsRead(int $userId, ?int $notificationId = null): int
{
    $db = db();
    if ($notificationId !== null && $notificationId > 0) {
        $stmt = $db->prepare(
            'UPDATE notifications SET is_read = 1, read_at = NOW() WHERE id = ? AND user_id = ? AND is_read = 0'
        );
        $stmt->execute([$notificationId, $userId]);
        return $stmt->rowCount();
    }

    $stmt = $db->prepare(
        'UPDATE notifications SET is_read = 1, read_at = NOW() WHERE user_id = ? AND is_read = 0'
    );
    $stmt->execute([$userId]);
    return $stmt->rowCount();
}

