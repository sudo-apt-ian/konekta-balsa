<?php
/**
 * ============================================================
 * WAVERESERVE — Staff / Instructor Messaging Console (Module 10)
 * ============================================================
 * Allows Staff / Lifeguard Instructors to view and reply to
 * client conversation threads and update thread status.
 * ============================================================
 */
require_once __DIR__ . '/../config/session.php';
require_once __DIR__ . '/../config/database.php';
require_once __DIR__ . '/../config/constants.php';
require_once __DIR__ . '/../includes/functions.php';
require_once __DIR__ . '/../includes/auth.php';

requireRole([ROLE_STAFF, ROLE_ADMIN]);

$user    = currentUser();
$staffId = (int)$user['id'];
$db      = db();

if (($_SERVER['REQUEST_METHOD'] ?? 'GET') === 'POST') {
    requireCsrf();
    $action   = $_POST['action'] ?? '';
    $threadId = (int)($_POST['thread_id'] ?? 0);

    if ($action === 'reply_thread' && $threadId > 0) {
        $body   = trim($_POST['body'] ?? '');
        $status = $_POST['status'] ?? 'open';

        $stmtThr = $db->prepare('SELECT * FROM message_threads WHERE id = ? LIMIT 1');
        $stmtThr->execute([$threadId]);
        $thread = $stmtThr->fetch();

        if ($thread && $body !== '') {
            $clientId = (int)$thread['client_user_id'];
            $db->beginTransaction();

            $db->prepare(
                'INSERT INTO messages (thread_id, sender_id, receiver_id, subject, body, is_read)
                 VALUES (?, ?, ?, ?, ?, 0)'
            )->execute([$threadId, $staffId, $clientId, 'Re: ' . $thread['subject'], $body]);

            $db->prepare(
                'UPDATE message_threads
                 SET status = ?, assigned_to = COALESCE(assigned_to, ?), staff_last_read_at = NOW(), last_message_at = NOW()
                 WHERE id = ?'
            )->execute([in_array($status, ['open', 'resolved', 'closed'], true) ? $status : 'open', $staffId, $threadId]);

            createNotification(
                $clientId,
                NOTIF_MESSAGE,
                'Staff Reply: ' . truncate($thread['subject'], 50),
                'Instructor ' . $user['first_name'] . ' replied to your inquiry thread.',
                BASE_URL . '/guest/messages.php?thread_id=' . $threadId
            );

            logActivity($staffId, 'staff_reply_thread', 'message_threads', $threadId);
            $db->commit();
            setFlash('success', 'Reply sent to client.');
        }
        redirect(BASE_URL . '/staff/messages.php?thread_id=' . $threadId);
    }
}

$threads = $db->query(
    "SELECT mt.*, c.first_name AS client_first, c.last_name AS client_last, c.role AS client_role
     FROM message_threads mt
     JOIN users c ON c.id = mt.client_user_id
     ORDER BY mt.last_message_at DESC"
)->fetchAll();

$activeThreadId = isset($_GET['thread_id']) ? (int)$_GET['thread_id'] : (int)($threads[0]['id'] ?? 0);
$activeThread   = null;
$threadMessages = [];

foreach ($threads as $t) {
    if ((int)$t['id'] === $activeThreadId) {
        $activeThread = $t;
        break;
    }
}

if ($activeThread) {
    $db->prepare('UPDATE messages SET is_read = 1, read_at = NOW() WHERE thread_id = ? AND receiver_id = ? AND is_read = 0')
       ->execute([$activeThreadId, $staffId]);

    $stmtMsgs = $db->prepare(
        'SELECT m.*, u.first_name, u.last_name, u.role
         FROM messages m
         JOIN users u ON u.id = m.sender_id
         WHERE m.thread_id = ?
         ORDER BY m.created_at ASC, m.id ASC'
    );
    $stmtMsgs->execute([$activeThreadId]);
    $threadMessages = $stmtMsgs->fetchAll();
}

$pageTitle = 'Staff Client Messages — ' . APP_NAME;
include __DIR__ . '/../includes/header.php';
?>

<section class="kb-page-header">
  <div class="container">
    <div class="d-flex flex-wrap justify-content-between align-items-end gap-3">
      <div>
        <span class="kb-eyebrow kb-eyebrow-sand">Staff &amp; Instructor Communications</span>
        <h1 class="display-6 mb-1 text-white">Client &amp; Trainee Message Threads</h1>
        <p class="mb-0">Respond to guest arrival questions, trainee swim pre-assessments, and field logistics.</p>
      </div>
      <a href="<?= e(BASE_URL) ?>/staff/dashboard.php" class="btn btn-outline-light">Back to Staff Dashboard</a>
    </div>
  </div>
</section>

<section class="kb-section">
  <div class="container">
    <div class="row g-4">
      <div class="col-lg-5">
        <div class="kb-card p-0 overflow-hidden">
          <div class="p-3 border-bottom">
            <span class="kb-eyebrow">Active Inquiries</span>
            <h2 class="h6 mb-0">Client Threads (<?= count($threads) ?>)</h2>
          </div>
          <div class="list-group list-group-flush">
            <?php foreach ($threads as $t):
              $tId = (int)$t['id'];
            ?>
              <a href="<?= e(BASE_URL) ?>/staff/messages.php?thread_id=<?= $tId ?>"
                 class="list-group-item list-group-item-action p-3 kb-thread-link <?= $tId === $activeThreadId ? 'is-active' : '' ?>"
                 <?= $tId === $activeThreadId ? 'aria-current="true"' : '' ?>>
                <div class="d-flex justify-content-between">
                  <strong><?= e($t['subject']) ?></strong>
                  <span class="kb-badge kb-badge-secondary"><?= e(ucfirst($t['status'])) ?></span>
                </div>
                <div class="small text-muted mt-1">
                  <?= e($t['client_first'] . ' ' . $t['client_last']) ?> (<?= e($t['client_role']) ?>) · <?= timeAgo($t['last_message_at']) ?>
                </div>
              </a>
            <?php endforeach; ?>
          </div>
        </div>
      </div>

      <div class="col-lg-7">
        <div class="kb-card p-4 d-flex flex-column">
          <?php if (!$activeThread): ?>
            <div class="text-center text-muted my-auto py-5">Select a thread to view messages.</div>
          <?php else: ?>
            <div class="pb-3 mb-3 border-bottom d-flex justify-content-between align-items-start">
              <div>
                <span class="kb-eyebrow">Thread #<?= (int)$activeThread['id'] ?> · <?= e(strtoupper($activeThread['category'])) ?></span>
                <h2 class="h5 mb-0"><?= e($activeThread['subject']) ?></h2>
              </div>
              <span class="kb-badge kb-badge-info"><?= e(ucfirst($activeThread['status'])) ?></span>
            </div>

            <div class="d-flex flex-column gap-3 mb-4 kb-thread-scroll">
              <?php foreach ($threadMessages as $m): ?>
                <div class="p-3 kb-bubble <?= (int)$m['sender_id'] === $staffId ? 'kb-bubble--mine' : '' ?>">
                  <div class="d-flex justify-content-between small mb-1">
                    <strong><?= e($m['first_name'] . ' ' . $m['last_name']) ?> (<?= e($m['role']) ?>)</strong>
                    <span class="text-muted"><?= formatDateTime($m['created_at']) ?></span>
                  </div>
                  <div class="small kb-pre-line"><?= e($m['body']) ?></div>
                </div>
              <?php endforeach; ?>
            </div>

            <form method="POST" action="<?= e(BASE_URL) ?>/staff/messages.php" class="pt-3 border-top">
              <?= csrfField() ?>
              <input type="hidden" name="action" value="reply_thread" />
              <input type="hidden" name="thread_id" value="<?= (int)$activeThread['id'] ?>" />
              <div class="mb-2">
                <label class="kb-label" for="staff_reply_body">Reply to Thread</label>
                <textarea name="body" id="staff_reply_body" rows="3" class="form-control kb-textarea" required placeholder="Write staff reply..."></textarea>
              </div>
              <div class="d-flex justify-content-between align-items-center gap-2">
                <label class="visually-hidden" for="reply_status">Thread status after reply</label>
                <select name="status" id="reply_status" class="form-select form-select-sm kb-select kb-field-narrow">
                  <option value="open" <?= $activeThread['status'] === 'open' ? 'selected' : '' ?>>Keep Open</option>
                  <option value="resolved" <?= $activeThread['status'] === 'resolved' ? 'selected' : '' ?>>Mark Resolved</option>
                  <option value="closed" <?= $activeThread['status'] === 'closed' ? 'selected' : '' ?>>Close Thread</option>
                </select>
                <button type="submit" class="kb-btn-primary"><i class="bi bi-reply" aria-hidden="true"></i> Send Reply</button>
              </div>
            </form>
          <?php endif; ?>
        </div>
      </div>
    </div>
  </div>
</section>

<?php include __DIR__ . '/../includes/footer.php'; ?>
