<?php
/**
 * ============================================================
 * WAVERESERVE — User Notifications Center (Module 11)
 * ============================================================
 * Lists system, reservation, payment, training, research, and
 * messaging notifications for any authenticated user with
 * mark-single-read and mark-all-read actions.
 * ============================================================
 */
require_once __DIR__ . '/../config/session.php';
require_once __DIR__ . '/../config/database.php';
require_once __DIR__ . '/../config/constants.php';
require_once __DIR__ . '/../includes/functions.php';
require_once __DIR__ . '/../includes/auth.php';

requireLogin();

$user   = currentUser();
$userId = (int)$user['id'];
$role   = $user['role'] ?? ROLE_GUEST;
$db     = db();

if (($_SERVER['REQUEST_METHOD'] ?? 'GET') === 'POST') {
    requireCsrf();
    $action = $_POST['action'] ?? '';

    if ($action === 'mark_all_read') {
        $db->prepare('UPDATE notifications SET is_read = 1, read_at = NOW() WHERE user_id = ? AND is_read = 0')
           ->execute([$userId]);
        setFlash('success', 'All notifications marked as read.');
        redirect(BASE_URL . '/account/notifications.php');
    }

    if ($action === 'mark_read') {
        $notifId = (int)($_POST['notification_id'] ?? 0);
        $db->prepare('UPDATE notifications SET is_read = 1, read_at = NOW() WHERE id = ? AND user_id = ?')
           ->execute([$notifId, $userId]);
        redirect(BASE_URL . '/account/notifications.php');
    }
}

$stmt = $db->prepare('SELECT * FROM notifications WHERE user_id = ? ORDER BY created_at DESC, id DESC LIMIT 60');
$stmt->execute([$userId]);
$notifications = $stmt->fetchAll();

$pageTitle = 'Notifications — ' . APP_NAME;
include __DIR__ . '/../includes/header.php';
?>

<section class="kb-page-header">
  <div class="container">
    <div class="d-flex flex-wrap justify-content-between align-items-end gap-3">
      <div>
        <span class="kb-eyebrow kb-eyebrow-sand">System Alerts</span>
        <h1 class="display-6 mb-1 text-white">Notification Center</h1>
        <p class="mb-0 text-white-50">Real-time updates for cottage reservations, payment verifications, and lifeguard training cohorts.</p>
      </div>
      <div class="d-flex gap-2">
        <form method="POST" action="<?= e(BASE_URL) ?>/account/notifications.php" class="m-0">
          <?= csrfField() ?>
          <input type="hidden" name="action" value="mark_all_read" />
          <button type="submit" class="kb-btn-sand">
            <i class="bi bi-check2-all"></i> Mark All Read
          </button>
        </form>
        <a href="<?= e(ROLE_DASHBOARDS[$role] ?? BASE_URL) ?>" class="btn btn-outline-light">Dashboard</a>
      </div>
    </div>
  </div>
</section>

<section class="kb-section">
  <div class="container kb-container--narrow">
    <?php if (empty($notifications)): ?>
      <div class="kb-card">
        <div class="kb-empty py-5">
          <span class="kb-empty-icon"><i class="bi bi-bell-slash" aria-hidden="true"></i></span>
          <p class="kb-empty-title mb-1">No notifications yet</p>
          <p class="kb-empty-hint mb-0">Reservation confirmations, payment verification updates, and training notices will appear here.</p>
        </div>
      </div>
    <?php else: ?>
      <div class="d-flex flex-column gap-2">
        <?php foreach ($notifications as $n):
          $isUnread = ((int)$n['is_read'] === 0);
        ?>
          <div class="kb-card kb-notif p-3 d-flex justify-content-between align-items-start gap-3<?= $isUnread ? ' is-unread' : '' ?>">
            <div>
              <div class="d-flex align-items-center gap-2 mb-1">
                <span class="kb-badge kb-badge-info"><?= e(strtoupper($n['type'])) ?></span>
                <strong class="kb-text-navy"><?= e($n['title']) ?></strong>
                <span class="small text-muted">· <?= timeAgo($n['created_at']) ?></span>
              </div>
              <div class="small kb-text-ink"><?= e($n['message']) ?></div>
            </div>

            <div class="d-flex gap-2 align-items-center flex-shrink-0">
              <?php if (!empty($n['link'])): ?>
                <a href="<?= e($n['link']) ?>" class="kb-btn-outline btn-sm py-1 px-2">Open</a>
              <?php endif; ?>
              <?php if ($isUnread): ?>
                <form method="POST" action="<?= e(BASE_URL) ?>/account/notifications.php" class="m-0">
                  <?= csrfField() ?>
                  <input type="hidden" name="action" value="mark_read" />
                  <input type="hidden" name="notification_id" value="<?= (int)$n['id'] ?>" />
                  <button type="submit" class="kb-btn-primary btn-sm py-1 px-2" title="Mark as read">
                    <i class="bi bi-check2"></i>
                  </button>
                </form>
              <?php endif; ?>
            </div>
          </div>
        <?php endforeach; ?>
      </div>
    <?php endif; ?>
  </div>
</section>

<?php include __DIR__ . '/../includes/footer.php'; ?>

