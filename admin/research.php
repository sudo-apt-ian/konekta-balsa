<?php
/**
 * ============================================================
 * KONEKTA BALSA — Admin Research Reservation Management
 * ============================================================
 * Review marine research proposals, inspect uploaded documents,
 * approve/reject/complete requests, update payment status, and
 * notify researchers via in-app & Brevo email notifications.
 * ============================================================
 */
require_once __DIR__ . '/../config/session.php';
require_once __DIR__ . '/../config/database.php';
require_once __DIR__ . '/../config/constants.php';
require_once __DIR__ . '/../includes/functions.php';
require_once __DIR__ . '/../includes/auth.php';
require_once __DIR__ . '/../includes/mailer.php';

requireRole(ROLE_ADMIN);

$admin = currentUser();
$aid   = (int)$admin['id'];
$db    = db();

$allowedStatuses    = ['pending', 'approved', 'ongoing', 'completed', 'rejected', 'cancelled'];
$allowedPayStatuses = ['unpaid', 'partial', 'paid', 'waived'];

// Handle status / payment / notes update
if (($_SERVER['REQUEST_METHOD'] ?? 'GET') === 'POST') {
    if (!validateCSRFToken((string)($_POST['csrf_token'] ?? ''))) {
        setFlash('danger', 'Your form session expired. Please refresh and try again.');
        redirect(BASE_URL . '/admin/research.php');
    }

    $researchId = (int)($_POST['research_id'] ?? 0);
    $newStatus  = (string)($_POST['status'] ?? '');
    $newPay     = (string)($_POST['payment_status'] ?? 'unpaid');
    $adminNotes = trim((string)($_POST['admin_notes'] ?? ''));

    if ($researchId <= 0 || !in_array($newStatus, $allowedStatuses, true) || !in_array($newPay, $allowedPayStatuses, true)) {
        setFlash('danger', 'Invalid research reservation update parameters.');
        redirect(BASE_URL . '/admin/research.php');
    }

    $stmtRow = $db->prepare(
        "SELECT rr.*, u.first_name, u.last_name, u.email
         FROM research_reservations rr
         JOIN users u ON u.id = rr.user_id
         WHERE rr.id = ?
         LIMIT 1"
    );
    $stmtRow->execute([$researchId]);
    $row = $stmtRow->fetch();

    if (!$row) {
        setFlash('danger', 'Research reservation not found.');
        redirect(BASE_URL . '/admin/research.php');
    }

    try {
        $amountPaid = (float)$row['amount_paid'];
        if ($newPay === 'paid') {
            $amountPaid = (float)$row['fee'];
        } elseif ($newPay === 'waived' || $newPay === 'unpaid') {
            $amountPaid = 0.00;
        }

        $setApproved = ($newStatus === 'approved' && empty($row['approved_at']));
        if ($setApproved) {
            $stmtUpd = $db->prepare(
                "UPDATE research_reservations
                 SET status = ?, payment_status = ?, amount_paid = ?, admin_notes = ?,
                     approved_by = ?, approved_at = NOW(), updated_at = NOW()
                 WHERE id = ?"
            );
            $stmtUpd->execute([$newStatus, $newPay, $amountPaid, $adminNotes !== '' ? $adminNotes : null, $aid, $researchId]);
        } else {
            $stmtUpd = $db->prepare(
                "UPDATE research_reservations
                 SET status = ?, payment_status = ?, amount_paid = ?, admin_notes = ?, updated_at = NOW()
                 WHERE id = ?"
            );
            $stmtUpd->execute([$newStatus, $newPay, $amountPaid, $adminNotes !== '' ? $adminNotes : null, $researchId]);
        }

        $statusLabel = RESEARCH_STATUS_LABELS[$newStatus] ?? ucfirst($newStatus);
        createNotification(
            (int)$row['user_id'],
            NOTIF_RESEARCH,
            'Research Request ' . $statusLabel . ' (' . $row['reference_code'] . ')',
            'Your research reservation "' . truncate((string)$row['title'], 70) . '" is now ' . $statusLabel . '.'
            . ($adminNotes !== '' ? ' Admin note: ' . truncate($adminNotes, 120) : ''),
            BASE_URL . '/researcher/projects.php'
        );

        logActivity(
            $aid,
            'research_status_updated',
            'research_reservations',
            $researchId,
            ['status' => $row['status'], 'payment_status' => $row['payment_status']],
            ['reference_code' => $row['reference_code'], 'status' => $newStatus, 'payment_status' => $newPay]
        );

        // Best-effort email notification
        try {
            if (!empty($row['email']) && isMailConfigured()) {
                sendBrandedTransactionalEmail(
                    (string)$row['email'],
                    'Research Reservation ' . $statusLabel . ' — ' . $row['reference_code'] . ' | ' . APP_NAME,
                    'Research Status Update',
                    'Reference ' . $row['reference_code'],
                    'Hi ' . ($row['first_name'] ?? 'Researcher') . ', your marine research reservation status has been updated by our administration team.',
                    [
                        'Reference Code'  => $row['reference_code'],
                        'Study Title'     => $row['title'],
                        'Fieldwork Dates' => formatDate($row['start_date']) . ' to ' . formatDate($row['end_date']),
                        'New Status'      => $statusLabel,
                        'Payment Status'  => ucfirst($newPay),
                        'Admin Notes'     => $adminNotes !== '' ? $adminNotes : 'None',
                    ],
                    'View My Research Requests',
                    absoluteAppUrl('/researcher/projects.php')
                );
            }
        } catch (Throwable $mailEx) {
            error_log('Research status email skipped: ' . $mailEx->getMessage());
        }

        setFlash('success', 'Research reservation ' . $row['reference_code'] . ' updated to ' . $statusLabel . '.');
    } catch (Throwable $e) {
        error_log('Admin research update error: ' . $e->getMessage());
        setFlash('danger', 'Failed to update research reservation.');
    }

    redirect(BASE_URL . '/admin/research.php');
}

// Filters
$search       = trim((string)($_GET['q'] ?? ''));
$statusFilter = (string)($_GET['status'] ?? '');

$countsByStatus = [];
$stmtCnt = $db->query('SELECT status, COUNT(*) AS cnt FROM research_reservations GROUP BY status');
while ($cRow = $stmtCnt->fetch()) {
    $countsByStatus[$cRow['status']] = (int)$cRow['cnt'];
}

$where  = [];
$params = [];
if ($statusFilter !== '' && in_array($statusFilter, $allowedStatuses, true)) {
    $where[]  = 'rr.status = ?';
    $params[] = $statusFilter;
}
if ($search !== '') {
    $where[]  = '(rr.reference_code LIKE ? OR rr.title LIKE ? OR rr.institution LIKE ? OR u.first_name LIKE ? OR u.last_name LIKE ? OR u.email LIKE ?)';
    $like     = '%' . $search . '%';
    $params   = array_merge($params, [$like, $like, $like, $like, $like, $like]);
}

$sql = "SELECT rr.*, u.first_name, u.last_name, u.email, u.phone, c.name AS cottage_name
        FROM research_reservations rr
        JOIN users u ON u.id = rr.user_id
        LEFT JOIN cottages c ON c.id = rr.cottage_id";
if (!empty($where)) {
    $sql .= ' WHERE ' . implode(' AND ', $where);
}
$sql .= ' ORDER BY rr.created_at DESC';

$stmtList = $db->prepare($sql);
$stmtList->execute($params);
$requests = $stmtList->fetchAll();

$docsByResearch = [];
if (!empty($requests)) {
    $ids = array_map(static fn($r) => (int)$r['id'], $requests);
    $ph  = implode(',', array_fill(0, count($ids), '?'));
    $stmtDocs = $db->prepare("SELECT * FROM research_documents WHERE research_id IN ({$ph}) ORDER BY created_at DESC");
    $stmtDocs->execute($ids);
    while ($d = $stmtDocs->fetch()) {
        $docsByResearch[(int)$d['research_id']][] = $d;
    }
}

$pageTitle      = 'Research Reservations — ' . APP_NAME;
$pageHeading    = 'Marine Research Reservations';
$pageSubheading = 'Review fieldwork proposals, verify endorsement documents, and manage station access';
include __DIR__ . '/../includes/admin_header.php';
?>

<!-- Status KPI Row -->
<div class="row g-3 mb-4">
  <?php foreach ($allowedStatuses as $st): ?>
    <div class="col-6 col-md-4 col-xl-2">
      <div class="kb-stat-box p-3">
        <div class="kb-stat-label text-uppercase small"><?= e(RESEARCH_STATUS_LABELS[$st] ?? ucfirst($st)) ?></div>
        <div class="kb-stat-val fs-4 mt-1"><?= (int)($countsByStatus[$st] ?? 0) ?></div>
      </div>
    </div>
  <?php endforeach; ?>
</div>

<!-- Filter Bar -->
<div class="kb-card p-3 mb-4">
  <form method="GET" action="" class="row g-2 align-items-end">
    <div class="col-md-6">
      <label for="q" class="kb-label">Search Reference, Study Title, Institution, or Researcher</label>
      <input type="text" class="form-control kb-input" id="q" name="q" value="<?= e($search) ?>"
             placeholder="e.g., RES-2026... or Batangas State University" />
    </div>
    <div class="col-md-4">
      <label for="status" class="kb-label">Status</label>
      <select class="form-select kb-select" id="status" name="status">
        <option value="">All Statuses</option>
        <?php foreach ($allowedStatuses as $st): ?>
          <option value="<?= e($st) ?>" <?= $statusFilter === $st ? 'selected' : '' ?>>
            <?= e(RESEARCH_STATUS_LABELS[$st] ?? ucfirst($st)) ?>
          </option>
        <?php endforeach; ?>
      </select>
    </div>
    <div class="col-md-2 d-flex gap-2">
      <button type="submit" class="kb-btn-primary w-100">Filter</button>
    </div>
  </form>
</div>

<!-- Requests Table -->
<div class="kb-card p-0 overflow-hidden">
  <div class="kb-panel-head">
    <h2 class="h6 mb-0"><?= count($requests) ?> Research Reservation(s) Listed</h2>
    <a href="<?= e(BASE_URL) ?>/public/research.php" target="_blank" rel="noopener noreferrer" class="btn btn-outline-secondary btn-sm">
      <i class="bi bi-box-arrow-up-right me-1"></i> Public Page
    </a>
  </div>

  <?php if (empty($requests)): ?>
    <div class="kb-empty">
      <span class="kb-empty-icon"><i class="bi bi-journal-richtext" aria-hidden="true"></i></span>
      <h3 class="kb-empty-title mb-1">No research reservations match your filter</h3>
      <p class="kb-empty-hint mb-0">Submitted student and institutional marine research requests will appear here.</p>
    </div>
  <?php else: ?>
    <div class="table-responsive">
      <table class="table kb-table mb-0 align-middle">
        <thead>
          <tr>
            <th>Reference &amp; Researcher</th>
            <th>Study Details &amp; Documents</th>
            <th>Dates &amp; Base</th>
            <th>Status &amp; Review Action</th>
          </tr>
        </thead>
        <tbody>
          <?php foreach ($requests as $req):
              $rid  = (int)$req['id'];
              $docs = $docsByResearch[$rid] ?? [];
          ?>
            <tr>
              <td style="min-width: 190px;">
                <div class="small text-muted kb-num"><?= e($req['reference_code']) ?></div>
                <div class="fw-semibold"><?= e($req['first_name'] . ' ' . $req['last_name']) ?></div>
                <div class="small text-muted"><?= e($req['email']) ?></div>
                <?php if (!empty($req['institution'])): ?>
                  <div class="small fw-medium mt-1"><?= e($req['institution']) ?></div>
                <?php endif; ?>
                <?php if (!empty($req['adviser_name'])): ?>
                  <div class="small text-muted">Adviser: <?= e($req['adviser_name']) ?></div>
                <?php endif; ?>
              </td>

              <td style="min-width: 260px;">
                <div class="fw-semibold mb-1"><?= e($req['title']) ?></div>
                <div class="mb-1">
                  <span class="kb-chip"><?= e(RESEARCH_TYPES[$req['research_type']] ?? ucfirst((string)$req['research_type'])) ?></span>
                  <span class="kb-chip"><?= (int)$req['participants_count'] ?> pax</span>
                </div>
                <?php if (!empty($req['description'])): ?>
                  <div class="small text-muted mb-1"><?= e(truncate((string)$req['description'], 140)) ?></div>
                <?php endif; ?>
                <?php if (!empty($req['equipment_needed'])): ?>
                  <div class="small text-muted"><strong>Equipment:</strong> <?= e(truncate((string)$req['equipment_needed'], 100)) ?></div>
                <?php endif; ?>
                <?php if (!empty($docs)): ?>
                  <div class="mt-2 d-flex flex-wrap gap-1">
                    <?php foreach ($docs as $d): ?>
                      <a href="<?= e(UPLOADS_URL . '/research/' . rawurlencode($d['file_path'])) ?>" target="_blank" rel="noopener noreferrer"
                         class="btn btn-outline-secondary btn-sm py-0 px-2" style="font-size: 0.75rem;">
                        <i class="bi bi-paperclip"></i> <?= e(truncate((string)$d['title'], 28)) ?>
                      </a>
                    <?php endforeach; ?>
                  </div>
                <?php endif; ?>
              </td>

              <td class="small kb-num" style="min-width: 150px;">
                <div><?= e(formatDate($req['start_date'])) ?></div>
                <div class="text-muted">to <?= e(formatDate($req['end_date'])) ?></div>
                <div class="mt-1 fw-medium"><?= e($req['cottage_name'] ?: 'Shore / Boat Only') ?></div>
                <div class="mt-1">Fee: <strong><?= formatPrice((float)$req['fee']) ?></strong></div>
                <div class="text-muted text-capitalize">Pay: <?= e($req['payment_status']) ?></div>
              </td>

              <td style="min-width: 260px;">
                <div class="mb-2"><?= statusBadge((string)$req['status'], RESEARCH_STATUS_LABELS, RESEARCH_STATUS_COLORS) ?></div>
                <form method="POST" action="" class="d-flex flex-column gap-2">
                  <?= csrfField() ?>
                  <input type="hidden" name="research_id" value="<?= $rid ?>" />
                  <div class="d-flex gap-1">
                    <select class="form-select form-select-sm" name="status" aria-label="Status">
                      <?php foreach ($allowedStatuses as $st): ?>
                        <option value="<?= e($st) ?>" <?= $req['status'] === $st ? 'selected' : '' ?>>
                          <?= e(RESEARCH_STATUS_LABELS[$st] ?? ucfirst($st)) ?>
                        </option>
                      <?php endforeach; ?>
                    </select>
                    <select class="form-select form-select-sm" name="payment_status" aria-label="Payment status">
                      <?php foreach ($allowedPayStatuses as $ps): ?>
                        <option value="<?= e($ps) ?>" <?= $req['payment_status'] === $ps ? 'selected' : '' ?>>
                          <?= ucfirst($ps) ?>
                        </option>
                      <?php endforeach; ?>
                    </select>
                  </div>
                  <div class="d-flex gap-1">
                    <input type="text" class="form-control form-control-sm" name="admin_notes"
                           value="<?= e((string)($req['admin_notes'] ?? '')) ?>" placeholder="Admin review note..." />
                    <button type="submit" class="btn btn-sm btn-primary text-nowrap">Save</button>
                  </div>
                </form>
              </td>
            </tr>
          <?php endforeach; ?>
        </tbody>
      </table>
    </div>
  <?php endif; ?>
</div>

<?php include __DIR__ . '/../includes/admin_footer.php'; ?>
