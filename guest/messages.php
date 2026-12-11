<?php
/**
 * ============================================================
 * WAVERESERVE — Client Threaded Messaging (Module 10)
 * ============================================================
 * Shared client-admin/staff threaded messaging portal for
 * Guest, Lifeguard Trainee, and Researcher roles.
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

// Redirect Admin/Staff to their dedicated messaging consoles if accessed directly without thread param
if ($role === ROLE_ADMIN && empty($_GET['thread_id'])) {
    redirect(BASE_URL . '/admin/messages.php');
}
if ($role === ROLE_STAFF && empty($_GET['thread_id'])) {
    redirect(BASE_URL . '/staff/messages.php');
}

// ── Handle POST Actions ──────────────────────────────────────
if (($_SERVER['REQUEST_METHOD'] ?? 'GET') === 'POST') {
    requireCsrf();
    $action = $_POST['action'] ?? '';

    // 1. Start a New Thread
    if ($action === 'create_thread') {
        $subject       = trim($_POST['subject'] ?? '');
        $category      = $_POST['category'] ?? 'general';
        $body          = trim($_POST['body'] ?? '');
        $reservationId = !empty($_POST['reservation_id']) ? (int)$_POST['reservation_id'] : null;

        if ($subject === '' || $body === '') {
            setFlash('danger', 'Please provide both a subject and message body.');
            redirect(BASE_URL . '/guest/messages.php');
        }

        if (!in_array($category, ['reservation', 'training', 'research', 'payment', 'general'], true)) {
            $category = 'general';
        }

        // Default receiver is primary Admin (or Staff for training)
        $receiverRole = $category === 'training' ? 'staff' : 'admin';
        $stmtRec = $db->prepare("SELECT id FROM users WHERE role = ? AND is_active = 1 ORDER BY id ASC LIMIT 1");
        $stmtRec->execute([$receiverRole]);
        $receiverId = (int)($stmtRec->fetchColumn() ?: 1);

        $db->beginTransaction();
        $stmtThr = $db->prepare(
            "INSERT INTO message_threads
             (subject, category, client_user_id, assigned_to, reservation_id, status, client_last_read_at, last_message_at)
             VALUES (?, ?, ?, ?, ?, 'open', NOW(), NOW())"
        );
        $stmtThr->execute([$subject, $category, $userId, $receiverId, $reservationId]);
        $threadId = (int)$db->lastInsertId();

        $stmtMsg = $db->prepare(
            "INSERT INTO messages (thread_id, sender_id, receiver_id, subject, body, is_read)
             VALUES (?, ?, ?, ?, ?, 0)"
        );
        $stmtMsg->execute([$threadId, $userId, $receiverId, $subject, $body]);

        createNotification(
            $receiverId,
            NOTIF_MESSAGE,
            'New Inquiry: ' . truncate($subject, 50),
            $user['first_name'] . ' ' . $user['last_name'] . ' started a new conversation thread.',
            ($receiverRole === 'admin' ? BASE_URL . '/admin/messages.php?thread_id=' : BASE_URL . '/staff/messages.php?thread_id=') . $threadId
        );

        logActivity($userId, 'client_create_thread', 'message_threads', $threadId, null, ['subject' => $subject]);
        $db->commit();

        setFlash('success', 'Your inquiry thread has been sent to our sanctuary desk.');
        redirect(BASE_URL . '/guest/messages.php?thread_id=' . $threadId);
    }

    // 2. Reply to Existing Thread
    if ($action === 'reply_thread') {
        $threadId = (int)($_POST['thread_id'] ?? 0);
        $body     = trim($_POST['body'] ?? '');

        $stmtThr = $db->prepare('SELECT * FROM message_threads WHERE id = ? AND client_user_id = ? LIMIT 1');
        $stmtThr->execute([$threadId, $userId]);
        $thread = $stmtThr->fetch();

        if ($thread && $body !== '') {
            $receiverId = (int)($thread['assigned_to'] ?: 1);
            $db->beginTransaction();

            $db->prepare(
                'INSERT INTO messages (thread_id, sender_id, receiver_id, subject, body, is_read)
                 VALUES (?, ?, ?, ?, ?, 0)'
            )->execute([$threadId, $userId, $receiverId, 'Re: ' . $thread['subject'], $body]);

            $db->prepare(
                "UPDATE message_threads
                 SET status = 'open', client_last_read_at = NOW(), last_message_at = NOW()
                 WHERE id = ?"
            )->execute([$threadId]);

            createNotification(
                $receiverId,
                NOTIF_MESSAGE,
                'New Reply: ' . truncate($thread['subject'], 50),
                $user['first_name'] . ' replied to thread #' . $threadId . '.',
                BASE_URL . '/admin/messages.php?thread_id=' . $threadId
            );

            $db->commit();
            setFlash('success', 'Reply sent.');
        }
        redirect(BASE_URL . '/guest/messages.php?thread_id=' . $threadId);
    }
}

// Fetch all threads for this client
$stmtThreads = $db->prepare(
    "SELECT mt.*, u.first_name AS staff_first, u.last_name AS staff_last,
            (SELECT COUNT(*) FROM messages m WHERE m.thread_id = mt.id AND m.receiver_id = ? AND m.is_read = 0) AS unread_count
     FROM message_threads mt
     LEFT JOIN users u ON u.id = mt.assigned_to
     WHERE mt.client_user_id = ?
     ORDER BY mt.last_message_at DESC"
);
$stmtThreads->execute([$userId, $userId]);
$threads = $stmtThreads->fetchAll();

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
    // Mark incoming messages in this thread as read
    $db->prepare('UPDATE messages SET is_read = 1, read_at = NOW() WHERE thread_id = ? AND receiver_id = ? AND is_read = 0')
       ->execute([$activeThreadId, $userId]);
    $db->prepare('UPDATE message_threads SET client_last_read_at = NOW() WHERE id = ?')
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

$pageTitle = 'Sanctuary Concierge & Messages — ' . APP_NAME;
include __DIR__ . '/../includes/header.php';
?>

<section class="kb-page-header">
  <div class="container">
    <div class="d-flex flex-wrap justify-content-between align-items-end gap-3">
      <div>
        <span class="kb-eyebrow kb-eyebrow-sand">Direct Sanctuary Communications</span>
        <h1 class="display-6 mb-1 text-white">Concierge &amp; Instructor Inbox</h1>
        <p class="mb-0">Communicate directly with Kuya Jessie's hospitality desk and lifeguard instructors.</p>
      </div>
      <a href="<?= e(ROLE_DASHBOARDS[$role] ?? BASE_URL) ?>" class="btn btn-outline-light">Back to Dashboard</a>
    </div>
  </div>
</section>

<section class="kb-section">
  <div class="container">
    <div class="row g-4">
      <!-- Left: Thread List + New Inquiry Form -->
      <div class="col-lg-5">
        <div class="kb-card p-0 overflow-hidden mb-4">
          <div class="p-3 border-bottom">
            <span class="kb-eyebrow">Conversation History</span>
            <h2 class="h6 mb-0">My Message Threads (<?= count($threads) ?>)</h2>
          </div>

          <?php if (empty($threads)): ?>
            <div class="p-4 text-center text-muted small">No conversation threads yet. Start a new inquiry below.</div>
          <?php else: ?>
            <div class="list-group list-group-flush">
              <?php foreach ($threads as $t):
                $tId = (int)$t['id'];
                $isActive = ($tId === $activeThreadId);
              ?>
                <a href="<?= e(BASE_URL) ?>/guest/messages.php?thread_id=<?= $tId ?>"
                   class="list-group-item list-group-item-action p-3 kb-thread-link <?= $isActive ? 'is-active' : '' ?>"
                   <?= $isActive ? 'aria-current="true"' : '' ?>>
                  <div class="d-flex justify-content-between align-items-start gap-2">
                    <div class="fw-semibold"><?= e($t['subject']) ?></div>
                    <?php if ((int)$t['unread_count'] > 0): ?>
                      <span class="kb-badge kb-badge-danger"><?= (int)$t['unread_count'] ?> new</span>
                    <?php else: ?>
                      <span class="kb-badge kb-badge-secondary"><?= e(ucfirst($t['status'])) ?></span>
                    <?php endif; ?>
                  </div>
                  <div class="small text-muted d-flex justify-content-between mt-1">
                    <span><?= e(ucfirst($t['category'])) ?> · <?= e(trim(($t['staff_first'] ?? 'Sanctuary') . ' ' . ($t['staff_last'] ?? 'Desk'))) ?></span>
                    <span><?= timeAgo($t['last_message_at']) ?></span>
                  </div>
                </a>
              <?php endforeach; ?>
            </div>
          <?php endif; ?>
        </div>

        <!-- Start New Thread Form -->
        <div class="kb-card p-4">
          <span class="kb-eyebrow">New Inquiry</span>
          <h2 class="h5 mb-3">Start a Conversation</h2>
          <form method="POST" action="<?= e(BASE_URL) ?>/guest/messages.php">
            <?= csrfField() ?>
            <input type="hidden" name="action" value="create_thread" />
            <?php if (!empty($_GET['reservation_id'])): ?>
              <input type="hidden" name="reservation_id" value="<?= (int)$_GET['reservation_id'] ?>" />
            <?php endif; ?>

            <div class="mb-2">
              <label class="kb-label" for="new_category">Topic Category *</label>
              <select name="category" id="new_category" class="form-select kb-select" required>
                <option value="reservation" <?= $role === ROLE_GUEST ? 'selected' : '' ?>>Cottage Reservation &amp; Boat Transfer</option>
                <option value="training" <?= $role === ROLE_TRAINEE ? 'selected' : '' ?>>Lifeguard Schooling &amp; Schedules</option>
                <!-- [RESEARCH MODULE NOTE: Marine Research category commented out for Guest messaging]
                <option value="research" <?= $role === ROLE_RESEARCHER ? 'selected' : '' ?>>Marine Research Station &amp; Permits</option>
                -->
                <option value="payment">Down Payment &amp; Receipt Verification</option>
                <option value="general">General Sanctuary Inquiry</option>
              </select>
            </div>

            <div class="mb-2">
              <label class="kb-label" for="new_subject">Subject *</label>
              <input type="text" name="subject" id="new_subject" class="form-control kb-input" required placeholder="e.g. Early boat transfer request" />
            </div>

            <div class="mb-3">
              <label class="kb-label" for="new_body">Message *</label>
              <textarea name="body" id="new_body" rows="3" class="form-control kb-textarea" required placeholder="Write your message here..."></textarea>
            </div>

            <button type="submit" class="kb-btn-primary w-100 justify-content-center">
              <i class="bi bi-send" aria-hidden="true"></i> Send Inquiry
            </button>
          </form>
        </div>
      </div>

      <!-- Right: Active Thread Conversation -->
      <div class="col-lg-7">
        <div class="kb-card p-4 d-flex flex-column">
          <?php if (!$activeThread): ?>
            <div class="text-center text-muted my-auto py-5">
              Select a conversation thread on the left or start a new inquiry.
            </div>
          <?php else: ?>
            <div class="pb-3 mb-3 border-bottom d-flex justify-content-between align-items-start">
              <div>
                <span class="kb-eyebrow">Thread #<?= (int)$activeThread['id'] ?> · <?= e(strtoupper($activeThread['category'])) ?></span>
                <h2 class="h5 mb-0"><?= e($activeThread['subject']) ?></h2>
              </div>
              <span class="kb-badge kb-badge-info"><?= e(ucfirst($activeThread['status'])) ?></span>
            </div>

            <div class="d-flex flex-column gap-3 mb-4 kb-thread-scroll">
              <?php foreach ($threadMessages as $m):
                $isMine = ((int)$m['sender_id'] === $userId);
              ?>
                <div class="p-3 kb-bubble <?= $isMine ? 'kb-bubble--mine' : '' ?>">
                  <div class="d-flex justify-content-between align-items-center mb-1 small">
                    <strong>
                      <?= e($m['first_name'] . ' ' . $m['last_name']) ?>
                      <span class="text-muted fw-normal">(<?= e(ROLE_LABELS[$m['role']] ?? $m['role']) ?>)</span>
                    </strong>
                    <span class="text-muted"><?= formatDateTime($m['created_at']) ?></span>
                  </div>
                  <div class="small kb-pre-line"><?= e($m['body']) ?></div>
                </div>
              <?php endforeach; ?>
            </div>

            <form method="POST" action="<?= e(BASE_URL) ?>/guest/messages.php" class="pt-3 border-top">
              <?= csrfField() ?>
              <input type="hidden" name="action" value="reply_thread" />
              <input type="hidden" name="thread_id" value="<?= (int)$activeThread['id'] ?>" />
              <div class="mb-2">
                <label class="kb-label" for="guest_reply_body">Reply to Thread</label>
                <textarea name="body" id="guest_reply_body" rows="3" class="form-control kb-textarea" required placeholder="Type your reply..."></textarea>
              </div>
              <button type="submit" class="kb-btn-primary">
                <i class="bi bi-reply" aria-hidden="true"></i> Send Reply
              </button>
            </form>
          <?php endif; ?>
        </div>
      </div>
    </div>
  </div>
</section>

<?php include __DIR__ . '/../includes/footer.php'; ?>
