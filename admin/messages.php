<?php
/**
 * ============================================================
 * WAVERESERVE — Admin Threaded Messaging Console (Module 10)
 * ============================================================
 * Full administrative inbox for viewing, assigning, replying to,
 * and resolving client conversation threads (`message_threads`).
 * ============================================================
 */
require_once __DIR__ . '/../config/session.php';
require_once __DIR__ . '/../config/database.php';
require_once __DIR__ . '/../config/constants.php';
require_once __DIR__ . '/../includes/functions.php';
require_once __DIR__ . '/../includes/auth.php';

requireRole(ROLE_ADMIN);

$currentAdmin = currentUser();
$adminId      = (int)$currentAdmin['id'];
$db           = db();

if (($_SERVER['REQUEST_METHOD'] ?? 'GET') === 'POST') {
    requireCsrf();
    $action   = $_POST['action'] ?? '';
    $threadId = (int)($_POST['thread_id'] ?? 0);

    if ($action === 'reply_thread' && $threadId > 0) {
        $body       = trim($_POST['body'] ?? '');
        $status     = $_POST['status'] ?? 'open';
        $assignedTo = !empty($_POST['assigned_to']) ? (int)$_POST['assigned_to'] : $adminId;

        $stmtThr = $db->prepare('SELECT * FROM message_threads WHERE id = ? LIMIT 1');
        $stmtThr->execute([$threadId]);
        $thread = $stmtThr->fetch();

        if ($thread && $body !== '') {
            $clientId = (int)$thread['client_user_id'];
            $db->beginTransaction();

            $db->prepare(
                'INSERT INTO messages (thread_id, sender_id, receiver_id, subject, body, is_read)
                 VALUES (?, ?, ?, ?, ?, 0)'
            )->execute([$threadId, $adminId, $clientId, 'Re: ' . $thread['subject'], $body]);

            $db->prepare(
                'UPDATE message_threads
                 SET status = ?, assigned_to = ?, staff_last_read_at = NOW(), last_message_at = NOW()
                 WHERE id = ?'
            )->execute([in_array($status, ['open', 'resolved', 'closed'], true) ? $status : 'open', $assignedTo, $threadId]);

            createNotification(
                $clientId,
                NOTIF_MESSAGE,
                'Sanctuary Administration Reply: ' . truncate($thread['subject'], 50),
                'Administration replied to your conversation thread.',
                BASE_URL . '/guest/messages.php?thread_id=' . $threadId
            );

            logActivity($adminId, 'admin_reply_thread', 'message_threads', $threadId, null, ['status' => $status]);
            $db->commit();
            setFlash('success', 'Reply sent to client.');
        }
        redirect(BASE_URL . '/admin/messages.php?thread_id=' . $threadId);
    }
}

$threads = $db->query(
    "SELECT mt.*,
            c.first_name AS client_first, c.last_name AS client_last, c.email AS client_email, c.role AS client_role,
            s.first_name AS staff_first, s.last_name AS staff_last
     FROM message_threads mt
     JOIN users c ON c.id = mt.client_user_id
     LEFT JOIN users s ON s.id = mt.assigned_to
     ORDER BY mt.last_message_at DESC"
)->fetchAll();

$staffList = $db->query("SELECT id, first_name, last_name, role FROM users WHERE role IN ('admin','staff') AND is_active = 1 ORDER BY id ASC")->fetchAll();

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
       ->execute([$activeThreadId, $adminId]);
    $db->prepare('UPDATE message_threads SET staff_last_read_at = NOW() WHERE id = ?')
       ->execute([$activeThreadId]);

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

$pageTitle      = 'Client Messages — ' . APP_NAME;
$pageHeading    = 'Client & Trainee Threaded Inbox';
$pageSubheading = 'Manage cottage reservation inquiries and lifeguard training conversation threads.';

include __DIR__ . '/../includes/admin_header.php';
?>

<div class="row g-4">
  <div class="col-lg-5">
    <div class="kb-card p-0 overflow-hidden">
      <div class="p-3 border-bottom">
        <span class="kb-eyebrow">Sanctuary Inbox</span>
        <h2 class="h6 mb-0">Conversation Threads (<?= count($threads) ?>)</h2>
      </div>
      <div class="list-group list-group-flush">
        <?php if (empty($threads)): ?>
          <div class="p-4 text-center text-muted small">No client message threads recorded.</div>
        <?php else: ?>
          <?php foreach ($threads as $t):
            $tId = (int)$t['id'];
          ?>
            <a href="<?= e(BASE_URL) ?>/admin/messages.php?thread_id=<?= $tId ?>"
               class="list-group-item list-group-item-action p-3 kb-thread-link<?= $tId === $activeThreadId ? ' is-active' : '' ?>"
               <?= $tId === $activeThreadId ? 'aria-current="true"' : '' ?>>
              <div class="d-flex justify-content-between align-items-start gap-2">
                <strong class="kb-text-navy"><?= e($t['subject']) ?></strong>
                <span class="kb-badge kb-badge-secondary"><?= e(ucfirst($t['status'])) ?></span>
              </div>
              <div class="small text-muted mt-1 d-flex justify-content-between">
                <span><?= e($t['client_first'] . ' ' . $t['client_last']) ?> (<?= e($t['client_role']) ?>)</span>
                <span><?= timeAgo($t['last_message_at']) ?></span>
              </div>
            </a>
          <?php endforeach; ?>
        <?php endif; ?>
      </div>
    </div>
  </div>

  <div class="col-lg-7">
    <div class="kb-card p-4 h-100 d-flex flex-column">
      <?php if (!$activeThread): ?>
        <div class="text-center text-muted my-auto py-5">Select a conversation thread on the left.</div>
      <?php else: ?>
        <div class="pb-3 mb-3 border-bottom d-flex justify-content-between align-items-start">
          <div>
            <span class="kb-eyebrow">Thread #<?= (int)$activeThread['id'] ?> · <?= e(strtoupper($activeThread['category'])) ?></span>
            <h2 class="h5 mb-0"><?= e($activeThread['subject']) ?></h2>
            <div class="small text-muted">Client: <?= e($activeThread['client_first'] . ' ' . $activeThread['client_last']) ?> (<?= e($activeThread['client_email']) ?>)</div>
          </div>
          <span class="kb-badge kb-badge-info"><?= e(ucfirst($activeThread['status'])) ?></span>
        </div>

        <div class="d-flex flex-column gap-3 mb-4 kb-thread-scroll">
          <?php foreach ($threadMessages as $m): ?>
            <div class="p-3 kb-bubble<?= (int)$m['sender_id'] === $adminId ? ' kb-bubble--mine' : '' ?>">
              <div class="d-flex justify-content-between small mb-1">
                <strong><?= e($m['first_name'] . ' ' . $m['last_name']) ?> (<?= e($m['role']) ?>)</strong>
                <span class="text-muted"><?= formatDateTime($m['created_at']) ?></span>
              </div>
              <div class="small kb-pre-line"><?= e($m['body']) ?></div>
            </div>
          <?php endforeach; ?>
        </div>

        <form method="POST" action="<?= e(BASE_URL) ?>/admin/messages.php" class="mt-auto pt-3 border-top">
          <?= csrfField() ?>
          <input type="hidden" name="action" value="reply_thread" />
          <input type="hidden" name="thread_id" value="<?= (int)$activeThread['id'] ?>" />

          <div class="mb-2">
            <label class="kb-label">Reply Message *</label>
            <textarea name="body" rows="3" class="form-control kb-textarea" required placeholder="Type official reply..."></textarea>
          </div>

          <div class="row g-2 align-items-center">
            <div class="col-sm-4">
              <select name="status" class="form-select form-select-sm kb-select">
                <option value="open" <?= $activeThread['status'] === 'open' ? 'selected' : '' ?>>Status: Open</option>
                <option value="resolved" <?= $activeThread['status'] === 'resolved' ? 'selected' : '' ?>>Status: Resolved</option>
                <option value="closed" <?= $activeThread['status'] === 'closed' ? 'selected' : '' ?>>Status: Closed</option>
              </select>
            </div>
            <div class="col-sm-4">
              <select name="assigned_to" class="form-select form-select-sm kb-select">
                <?php foreach ($staffList as $st): ?>
                  <option value="<?= (int)$st['id'] ?>" <?= ((int)($activeThread['assigned_to'] ?? $adminId) === (int)$st['id']) ? 'selected' : '' ?>>
                    Assign: <?= e($st['first_name'] . ' ' . $st['last_name']) ?>
                  </option>
                <?php endforeach; ?>
              </select>
            </div>
            <div class="col-sm-4 text-sm-end">
              <button type="submit" class="kb-btn-primary w-100 justify-content-center py-2">
                <i class="bi bi-reply"></i> Send Reply
              </button>
            </div>
          </div>
        </form>
      <?php endif; ?>
    </div>
  </div>
</div>

<?php include __DIR__ . '/../includes/admin_footer.php'; ?>
