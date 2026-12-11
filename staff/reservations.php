<?php
/**
 * ============================================================
 * WAVERESERVE — Staff Cottage Reservations Desk (Module 6)
 * ============================================================
 * Allows Lifeguard Instructors / Resort Staff to confirm bookings,
 * check guests in (`checked_in`), complete departures (`completed`),
 * or flag no-shows (`no_show`) with full audit history.
 * ============================================================
 */
require_once __DIR__ . '/../config/session.php';
require_once __DIR__ . '/../config/database.php';
require_once __DIR__ . '/../config/constants.php';
require_once __DIR__ . '/../includes/functions.php';
require_once __DIR__ . '/../includes/auth.php';
require_once __DIR__ . '/../includes/services/payment_service.php';
require_once __DIR__ . '/../includes/services/reservation_service.php';

requireRole([ROLE_STAFF, ROLE_ADMIN]);

$user    = currentUser();
$staffId = (int)$user['id'];
$db      = db();

expireStaleReservationHolds($db);

$staffTransitions = [
    STATUS_PENDING    => [STATUS_CONFIRMED],
    STATUS_CONFIRMED  => [STATUS_CHECKED_IN, STATUS_NO_SHOW],
    STATUS_CHECKED_IN => [STATUS_COMPLETED],
];

if (($_SERVER['REQUEST_METHOD'] ?? 'GET') === 'POST') {
    requireCsrf();
    $action     = trim((string)($_POST['action'] ?? 'update_status'));
    $resId      = (int)($_POST['reservation_id'] ?? 0);

    if ($action === 'record_cash') {
        $cashAmount = (float)($_POST['cash_amount'] ?? 0);
        $payType    = (string)($_POST['payment_type'] ?? 'balance');
        $resCash    = recordOnsiteCashPayment($staffId, 'reservation', $resId, $cashAmount, $payType, 'Dockside cash payment recorded by staff.');
        setFlash($resCash['success'] ? 'success' : 'danger', $resCash['message']);
        redirect(BASE_URL . '/staff/reservations.php');
    }

    $nextStatus = trim((string)($_POST['status'] ?? ''));
    $resTrans   = transitionReservationStatus($resId, $nextStatus, $staffId, (string)$user['role']);
    setFlash($resTrans['success'] ? 'success' : 'warning', $resTrans['message']);
    redirect(BASE_URL . '/staff/reservations.php');
}

$statusFilter = trim((string)($_GET['status'] ?? ''));
$search       = trim((string)($_GET['search'] ?? ''));

$where  = [];
$params = [];
if ($statusFilter !== '' && isset(RESERVATION_STATUS_LABELS[$statusFilter])) {
    $where[]  = 'r.status = ?';
    $params[] = $statusFilter;
}
if ($search !== '') {
    $where[] = '(r.reference_code LIKE ? OR u.first_name LIKE ? OR u.last_name LIKE ? OR c.name LIKE ?)';
    $term    = '%' . $search . '%';
    array_push($params, $term, $term, $term, $term);
}
$whereSql = !empty($where) ? ('WHERE ' . implode(' AND ', $where)) : '';

$stmt = $db->prepare(
    "SELECT r.*, u.first_name, u.last_name, u.phone, c.name AS cottage_name, c.location_spot
     FROM reservations r
     JOIN users u ON u.id = r.user_id
     JOIN cottages c ON c.id = r.cottage_id
     {$whereSql}
     ORDER BY r.check_in ASC, r.id DESC LIMIT 60"
);
$stmt->execute($params);
$reservations = $stmt->fetchAll();

$pageTitle = 'Staff Reservations Desk — ' . APP_NAME;
include __DIR__ . '/../includes/header.php';
?>

<section class="kb-page-header">
  <div class="container">
    <div class="d-flex flex-wrap justify-content-between align-items-end gap-3">
      <div>
        <span class="kb-eyebrow kb-eyebrow-sand">Dockside Operations</span>
        <h1 class="display-6 mb-1 text-white">Cottage Arrival &amp; Departure Desk</h1>
        <p class="mb-0">Manage guest check-ins, mooring assignments, and departure completions.</p>
      </div>
      <div class="d-flex gap-2">
        <a href="<?= e(BASE_URL) ?>/staff/training.php" class="kb-btn-sand">Lifeguard Batches</a>
        <a href="<?= e(BASE_URL) ?>/staff/dashboard.php" class="btn btn-outline-light">Staff Dashboard</a>
      </div>
    </div>
  </div>
</section>

<section class="kb-section">
  <div class="container">
    <div class="kb-card p-3 mb-3">
      <form method="GET" action="<?= e(BASE_URL) ?>/staff/reservations.php" class="row g-2 align-items-end">
        <div class="col-md-6">
          <label class="kb-label" for="res_search">Search Reference, Guest, or Cottage</label>
          <input type="text" name="search" id="res_search" class="form-control kb-input" value="<?= e($search) ?>" placeholder="Reference code or guest name..." />
        </div>
        <div class="col-md-4">
          <label class="kb-label" for="res_status">Status</label>
          <select name="status" id="res_status" class="form-select kb-select">
            <option value="">All Statuses</option>
            <?php foreach (RESERVATION_STATUS_LABELS as $k => $lbl): ?>
              <option value="<?= e($k) ?>" <?= $statusFilter === $k ? 'selected' : '' ?>><?= e($lbl) ?></option>
            <?php endforeach; ?>
          </select>
        </div>
        <div class="col-md-2">
          <button type="submit" class="kb-btn-primary w-100 justify-content-center py-2">Filter</button>
        </div>
      </form>
    </div>

    <div class="kb-card p-0 overflow-hidden">
      <div class="table-responsive">
        <table class="kb-table">
          <thead>
            <tr>
              <th>Reference</th>
              <th>Guest &amp; Contact</th>
              <th>Cottage &amp; Spot</th>
              <th>Schedule</th>
              <th>Payment</th>
              <th>Status</th>
              <th class="text-end">Dockside Action</th>
            </tr>
          </thead>
          <tbody>
            <?php if (empty($reservations)): ?>
              <tr><td colspan="7" class="text-center py-4 text-muted">No reservations found.</td></tr>
            <?php else: ?>
              <?php foreach ($reservations as $r):
                $opts = $staffTransitions[$r['status']] ?? [];
              ?>
                <tr>
                  <td><code><?= e($r['reference_code']) ?></code></td>
                  <td>
                    <div class="fw-semibold"><?= e($r['first_name'] . ' ' . $r['last_name']) ?></div>
                    <div class="small text-muted"><?= e($r['phone'] ?: 'No phone') ?> · <?= (int)$r['guests_count'] ?> pax</div>
                  </td>
                  <td>
                    <div class="fw-semibold"><?= e($r['cottage_name']) ?></div>
                    <div class="small text-muted"><?= e($r['location_spot'] ?: 'Main Lagoon') ?></div>
                  </td>
                  <td class="small kb-tabular">
                    <?= formatDate($r['check_in']) ?> – <?= formatDate($r['check_out']) ?>
                  </td>
                  <td class="small kb-tabular">
                    <div>Paid: <?= formatPrice((float)$r['amount_paid']) ?></div>
                    <div class="text-muted">Bal: <?= formatPrice((float)$r['balance']) ?></div>
                  </td>
                  <td><?= statusBadge($r['status'], RESERVATION_STATUS_LABELS, RESERVATION_STATUS_COLORS) ?></td>
                  <td class="text-end">
                    <div class="d-flex flex-wrap justify-content-end gap-1">
                      <?php if (!empty($opts)): ?>
                        <form method="POST" action="<?= e(BASE_URL) ?>/staff/reservations.php" class="d-inline-flex gap-1">
                          <?= csrfField() ?>
                          <input type="hidden" name="action" value="update_status" />
                          <input type="hidden" name="reservation_id" value="<?= (int)$r['id'] ?>" />
                          <select name="status" class="form-select form-select-sm kb-select kb-field-narrow">
                            <?php foreach ($opts as $o): ?>
                              <option value="<?= e($o) ?>"><?= e(RESERVATION_STATUS_LABELS[$o]) ?></option>
                            <?php endforeach; ?>
                          </select>
                          <button type="submit" class="kb-btn-primary btn-sm py-1 px-2">Update</button>
                        </form>
                      <?php endif; ?>

                      <?php if ((float)$r['balance'] > 0 && !in_array($r['status'], ['cancelled', 'no_show'], true)): ?>
                        <form method="POST" action="<?= e(BASE_URL) ?>/staff/reservations.php" class="d-inline-flex gap-1">
                          <?= csrfField() ?>
                          <input type="hidden" name="action" value="record_cash" />
                          <input type="hidden" name="reservation_id" value="<?= (int)$r['id'] ?>" />
                          <input type="hidden" name="payment_type" value="balance" />
                          <input type="hidden" name="cash_amount" value="<?= (float)$r['balance'] ?>" />
                          <button type="submit" class="kb-btn-outline btn-sm py-1 px-2" title="Record On-Site Cash Settlement">
                            <i class="bi bi-cash-coin"></i> Collect <?= formatPrice((float)$r['balance']) ?>
                          </button>
                        </form>
                      <?php endif; ?>
                    </div>
                  </td>
                </tr>
              <?php endforeach; ?>
            <?php endif; ?>
          </tbody>
        </table>
      </div>
    </div>
  </div>
</section>

<?php include __DIR__ . '/../includes/footer.php'; ?>
