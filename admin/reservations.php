  <?php
  /**
   * ============================================================
   * WAVERESERVE — Admin Cottage Reservations (Module 6)
   * ============================================================
   * Full administrative ledger for cottage bookings with status
   * transition state machine, overlap verification on confirm,
   * `reservation_status_history` audit logging, and add-on view.
   * ============================================================
   */
  require_once __DIR__ . '/../config/session.php';
  require_once __DIR__ . '/../config/database.php';
  require_once __DIR__ . '/../config/constants.php';
  require_once __DIR__ . '/../includes/functions.php';
  require_once __DIR__ . '/../includes/auth.php';

  requireRole(ROLE_ADMIN);

  $user    = currentUser();
  $adminId = (int)$user['id'];
  $db      = db();

  expireStaleReservationHolds($db);

  $transitions = [
      STATUS_PENDING    => [STATUS_CONFIRMED, STATUS_CANCELLED],
      STATUS_CONFIRMED  => [STATUS_CHECKED_IN, STATUS_CANCELLED, STATUS_NO_SHOW],
      STATUS_CHECKED_IN => [STATUS_COMPLETED],
      STATUS_COMPLETED  => [],
      STATUS_CANCELLED  => [],
      STATUS_NO_SHOW    => [],
  ];

  if (($_SERVER['REQUEST_METHOD'] ?? 'GET') === 'POST') {
      requireCsrf();
      $reservationId = (int)($_POST['reservation_id'] ?? 0);
      $nextStatus    = trim((string)($_POST['status'] ?? ''));
      $notes         = trim((string)($_POST['notes'] ?? ''));

      if ($reservationId <= 0 || !isset(RESERVATION_STATUS_LABELS[$nextStatus])) {
          setFlash('danger', 'Please select a valid reservation and status transition.');
      } else {
          try {
              $db->beginTransaction();

              $stmtRes = $db->prepare('SELECT * FROM reservations WHERE id = ? FOR UPDATE');
              $stmtRes->execute([$reservationId]);
              $res = $stmtRes->fetch();

              if (!$res) {
                  $db->rollBack();
                  setFlash('warning', 'Reservation not found.');
              } elseif (!in_array($nextStatus, $transitions[$res['status']] ?? [], true)) {
                  $db->rollBack();
                  setFlash('warning', 'Transition from ' . $res['status'] . ' to ' . $nextStatus . ' is not permitted.');
              } else {
                  // Re-verify cottage availability before confirming
                  if ($nextStatus === STATUS_CONFIRMED && !isCottageAvailable(
                      (int)$res['cottage_id'],
                      $res['check_in'],
                      $res['check_out'],
                      (int)$res['id'],
                      $res['booking_type'] ?? 'overnight'
                  )) {
                      $db->rollBack();
                      setFlash('danger', 'Cannot confirm: dates now overlap another confirmed stay or maintenance blackout.');
                  } else {
                      $confirmedBy  = $nextStatus === STATUS_CONFIRMED  ? $adminId : $res['confirmed_by'];
                      $confirmedAt  = $nextStatus === STATUS_CONFIRMED  ? date('Y-m-d H:i:s') : $res['confirmed_at'];
                      $checkedInAt  = $nextStatus === STATUS_CHECKED_IN ? date('Y-m-d H:i:s') : $res['checked_in_at'];
                      $checkedOutAt = $nextStatus === STATUS_COMPLETED  ? date('Y-m-d H:i:s') : $res['checked_out_at'];
                      $cancelledAt  = $nextStatus === STATUS_CANCELLED  ? date('Y-m-d H:i:s') : $res['cancelled_at'];
                      $cancelReason = $nextStatus === STATUS_CANCELLED  ? ($notes ?: 'Cancelled by Administrator.') : $res['cancellation_reason'];

                      $stmtUpd = $db->prepare(
                          'UPDATE reservations
                          SET status = ?,
                              confirmed_by = ?,
                              confirmed_at = ?,
                              checked_in_at = ?,
                              checked_out_at = ?,
                              cancelled_at = ?,
                              cancellation_reason = ?
                          WHERE id = ?'
                      );
                      $stmtUpd->execute([
                          $nextStatus,
                          $confirmedBy,
                          $confirmedAt,
                          $checkedInAt,
                          $checkedOutAt,
                          $cancelledAt,
                          $cancelReason,
                          $reservationId,
                      ]);

                      $db->prepare(
                          'INSERT INTO reservation_status_history (reservation_id, from_status, to_status, changed_by, notes)
                          VALUES (?, ?, ?, ?, ?)'
                      )->execute([
                          $reservationId,
                          $res['status'],
                          $nextStatus,
                          $adminId,
                          $notes ?: ('Status updated to ' . RESERVATION_STATUS_LABELS[$nextStatus] . ' by Admin.'),
                      ]);

                      createNotification(
                          (int)$res['user_id'],
                          NOTIF_RESERVATION,
                          'Reservation ' . RESERVATION_STATUS_LABELS[$nextStatus] . ' (' . $res['reference_code'] . ')',
                          'Your cottage reservation ' . $res['reference_code'] . ' is now ' . RESERVATION_STATUS_LABELS[$nextStatus] . '.',
                          BASE_URL . '/guest/reservations.php'
                      );

                      logActivity($adminId, 'admin_reservation_status', 'reservations', $reservationId, [
                          'status' => $res['status'],
                      ], [
                          'status' => $nextStatus,
                      ]);

                      $db->commit();

                      // Send confirmation/cancellation email to guest if SMTP is configured
                      if (in_array($nextStatus, [STATUS_CONFIRMED, STATUS_CANCELLED], true)) {
                          try {
                              require_once __DIR__ . '/../includes/mailer.php';
                              $stmtGuestMail = $db->prepare(
                                  'SELECT u.email, u.first_name, c.name AS cottage_name
                                  FROM users u
                                  JOIN cottages c ON c.id = ?
                                  WHERE u.id = ? LIMIT 1'
                              );
                              $stmtGuestMail->execute([(int)$res['cottage_id'], (int)$res['user_id']]);
                              $gm = $stmtGuestMail->fetch();
                              if ($gm && !empty($gm['email'])) {
                                  sendReservationStatusEmail((string)$gm['email'], (string)$gm['first_name'], [
                                      'reference_code' => (string)$res['reference_code'],
                                      'cottage_name'   => (string)$gm['cottage_name'],
                                      'status_label'   => RESERVATION_STATUS_LABELS[$nextStatus] ?? ucfirst($nextStatus),
                                      'check_in'       => formatDate((string)$res['check_in']),
                                      'check_out'      => formatDate((string)$res['check_out']),
                                      'note'           => $notes,
                                  ]);
                              }
                          } catch (Throwable $mailErr) {
                              error_log('Reservation status email error: ' . $mailErr->getMessage());
                          }
                      }

                      setFlash('success', "Reservation {$res['reference_code']} updated to " . RESERVATION_STATUS_LABELS[$nextStatus] . '.');
                  }
              }
          } catch (Throwable $e) {
              if ($db->inTransaction()) {
                  $db->rollBack();
              }
              error_log('Admin reservation update error: ' . $e->getMessage());
              setFlash('danger', 'Failed to update reservation status.');
          }
      }
      redirect(BASE_URL . '/admin/reservations.php');
  }

  $statusFilter = trim((string)($_GET['status'] ?? ''));
  $search       = trim((string)($_GET['search'] ?? $_GET['q'] ?? ''));

  $statusCounts = array_fill_keys(array_keys(RESERVATION_STATUS_LABELS), 0);
  foreach ($db->query('SELECT status, COUNT(*) AS total FROM reservations GROUP BY status')->fetchAll() as $row) {
      if (isset($statusCounts[$row['status']])) {
          $statusCounts[$row['status']] = (int)$row['total'];
      }
  }

  $where  = [];
  $params = [];
  if ($statusFilter !== '' && isset(RESERVATION_STATUS_LABELS[$statusFilter])) {
      $where[]  = 'r.status = ?';
      $params[] = $statusFilter;
  }
  if ($search !== '') {
      $where[] = '(r.reference_code LIKE ? OR c.name LIKE ? OR u.first_name LIKE ? OR u.last_name LIKE ? OR u.email LIKE ?)';
      $term    = '%' . $search . '%';
      array_push($params, $term, $term, $term, $term, $term);
  }
  $whereSql = !empty($where) ? ('WHERE ' . implode(' AND ', $where)) : '';

  $stmtReservations = $db->prepare(
      "SELECT r.*, u.first_name, u.last_name, u.email, u.phone, c.name AS cottage_name
      FROM reservations r
      JOIN users u ON u.id = r.user_id
      JOIN cottages c ON c.id = r.cottage_id
      {$whereSql}
      ORDER BY CASE r.status WHEN 'pending' THEN 0 WHEN 'confirmed' THEN 1 WHEN 'checked_in' THEN 2 ELSE 3 END,
                r.check_in DESC, r.id DESC"
  );
  $stmtReservations->execute($params);
  $reservations = $stmtReservations->fetchAll();

  // Map reservation_id => water activities
  $resActivities = [];
  if (!empty($reservations)) {
      $ids = array_map(static fn($r) => (int)$r['id'], $reservations);
      $ph  = implode(',', array_fill(0, count($ids), '?'));
      $stmtRA = $db->prepare(
          "SELECT ra.*, wa.name AS activity_name
          FROM reservation_activities ra
          JOIN water_activities wa ON wa.id = ra.activity_id
          WHERE ra.reservation_id IN ({$ph})"
      );
      $stmtRA->execute($ids);
      while ($row = $stmtRA->fetch()) {
          $resActivities[(int)$row['reservation_id']][] = $row;
      }
  }

  $pageTitle      = 'Cottage Reservations — ' . APP_NAME;
  $pageHeading    = 'Floating Cottage Reservations';
  $pageSubheading = 'Verify down payments, confirm bookings, manage check-ins/check-outs, and inspect attached water excursions.';

  include __DIR__ . '/../includes/admin_header.php';
  ?>

  <!-- Status Summary Pills -->
  <div class="row g-2 mb-3">
    <?php foreach (RESERVATION_STATUS_LABELS as $stKey => $stLabel): ?>
      <div class="col-6 col-md-4 col-xl-2">
        <a href="<?= e(BASE_URL) ?>/admin/reservations.php?status=<?= urlencode($stKey) ?>" class="text-decoration-none">
          <div class="kb-stat-box p-3 <?= $statusFilter === $stKey ? 'is-selected' : '' ?> <?= (int)$statusCounts[$stKey] === 0 ? 'is-quiet' : '' ?>">
            <div class="kb-stat-label"><?= e($stLabel) ?></div>
            <div class="kb-stat-val kb-tabular"><?= (int)$statusCounts[$stKey] ?></div>
          </div>
        </a>
      </div>
    <?php endforeach; ?>
  </div>

  <!-- Filter Bar -->
  <div class="kb-card p-3 mb-3">
    <form method="GET" action="<?= e(BASE_URL) ?>/admin/reservations.php" class="row g-2 align-items-end">
      <div class="col-md-6">
        <label class="kb-label">Search Reference, Guest, Email, or Cottage</label>
        <input type="text" name="search" class="form-control kb-input" value="<?= e($search) ?>" placeholder="e.g. KB-20261110-1042 or Balsa Amihan" />
      </div>
      <div class="col-md-4">
        <label class="kb-label">Reservation Status</label>
        <select name="status" class="form-select kb-select">
          <option value="">All Statuses</option>
          <?php foreach (RESERVATION_STATUS_LABELS as $stKey => $stLabel): ?>
            <option value="<?= e($stKey) ?>" <?= $statusFilter === $stKey ? 'selected' : '' ?>><?= e($stLabel) ?></option>
          <?php endforeach; ?>
        </select>
      </div>
      <div class="col-md-2 d-flex gap-1">
        <button type="submit" class="kb-btn-primary w-100 justify-content-center py-2">Filter</button>
        <?php if ($search !== '' || $statusFilter !== ''): ?>
          <a href="<?= e(BASE_URL) ?>/admin/reservations.php" class="kb-btn-outline py-2 px-2" title="Clear"><i class="bi bi-x-lg"></i></a>
        <?php endif; ?>
      </div>
    </form>
  </div>

  <!-- Reservations Table -->
  <div class="kb-card p-0 overflow-hidden">
    <div class="p-3 border-bottom d-flex justify-content-between align-items-center">
      <span class="small fw-semibold"><?= count($reservations) ?> Reservation(s) Listed</span>
      <a href="<?= e(BASE_URL) ?>/admin/payments.php" class="kb-btn-outline btn-sm py-1 px-2">
        <i class="bi bi-credit-card"></i> Open Payment Ledger
      </a>
    </div>

    <div class="table-responsive">
      <table class="kb-table">
        <thead>
          <tr>
            <th>Reference &amp; Guest</th>
            <th>Cottage &amp; Format</th>
            <th>Dates</th>
            <th>Financials</th>
            <th>Status</th>
            <th class="text-end">Transition Action</th>
          </tr>
        </thead>
        <tbody>
          <?php if (empty($reservations)): ?>
            <tr><td colspan="6" class="text-center py-4 text-muted">No reservations match your criteria.</td></tr>
          <?php else: ?>
            <?php foreach ($reservations as $r):
              $rId = (int)$r['id'];
              $acts = $resActivities[$rId] ?? [];
              $nextOptions = $transitions[$r['status']] ?? [];
            ?>
              <tr>
                <td>
                  <div><code><?= e($r['reference_code']) ?></code></div>
                  <div class="fw-semibold kb-text-navy"><?= e($r['first_name'] . ' ' . $r['last_name']) ?></div>
                  <div class="small text-muted"><?= e($r['email']) ?></div>
                </td>
                <td>
                  <div class="fw-semibold"><?= e($r['cottage_name']) ?></div>
                  <div class="small text-muted">
                    <?= ($r['booking_type'] ?? 'overnight') === 'day_use' ? 'Day-Use' : 'Overnight' ?> · <?= (int)$r['guests_count'] ?> pax
                  </div>
                  <?php if (!empty($acts)): ?>
                    <div class="mt-1">
                      <?php foreach ($acts as $a): ?>
                        <span class="kb-badge kb-badge-info"><?= e($a['activity_name']) ?> ×<?= (int)$a['quantity'] ?></span>
                      <?php endforeach; ?>
                    </div>
                  <?php endif; ?>
                </td>
                <td class="small kb-tabular">
                  <div><?= formatDate($r['check_in']) ?></div>
                  <div class="text-muted">to <?= formatDate($r['check_out']) ?></div>
                </td>
                <td class="small kb-tabular">
                  <div>Total: <strong><?= formatPrice((float)$r['total_amount']) ?></strong></div>
                  <div class="text-success">Paid: <?= formatPrice((float)$r['amount_paid']) ?></div>
                  <div class="text-danger">Bal: <?= formatPrice((float)$r['balance']) ?> (<?= e($r['payment_status']) ?>)</div>
                </td>
                <td><?= statusBadge($r['status'], RESERVATION_STATUS_LABELS, RESERVATION_STATUS_COLORS) ?></td>
                <td class="text-end">
                  <?php if (!empty($nextOptions)): ?>
                    <form method="POST" action="<?= e(BASE_URL) ?>/admin/reservations.php" class="d-inline-flex gap-1 align-items-center">
                      <?= csrfField() ?>
                      <input type="hidden" name="reservation_id" value="<?= $rId ?>" />
                      <select name="status" class="form-select form-select-sm kb-select kb-status-select">
                        <?php foreach ($nextOptions as $opt): ?>
                          <option value="<?= e($opt) ?>"><?= e(RESERVATION_STATUS_LABELS[$opt]) ?></option>
                        <?php endforeach; ?>
                      </select>
                      <button type="submit" class="kb-btn-primary btn-sm py-1 px-2">Apply</button>
                    </form>
                  <?php else: ?>
                    <span class="small text-muted">Finalized</span>
                  <?php endif; ?>
                </td>
              </tr>
            <?php endforeach; ?>
          <?php endif; ?>
        </tbody>
      </table>
    </div>
  </div>

  <?php include __DIR__ . '/../includes/admin_footer.php'; ?>
