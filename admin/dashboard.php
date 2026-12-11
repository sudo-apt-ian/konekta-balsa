<?php
/**
 * ============================================================
 * WAVERESERVE — Admin Dashboard ("Lagoon Editorial")
 * ============================================================
 * Live KPIs from MySQL, today's arrival/departure schedule,
 * pending action queues across hospitality, lifeguard schooling,
 * and payments, plus recent system activity.
 * ============================================================
 */
require_once __DIR__ . '/../config/session.php';
require_once __DIR__ . '/../config/database.php';
require_once __DIR__ . '/../config/constants.php';
require_once __DIR__ . '/../includes/functions.php';
require_once __DIR__ . '/../includes/auth.php';

requireRole(ROLE_ADMIN);

$user = currentUser();
$db   = db();

// Automatically expire stale reservation holds before computing stats
expireStaleReservationHolds($db);

// ── Live KPIs from MySQL ────────────────────────────────────
$stmtUsers = $db->query("SELECT role, COUNT(*) AS cnt FROM users GROUP BY role");
$usersByRole = [];
while ($r = $stmtUsers->fetch()) {
    $usersByRole[$r['role']] = (int)$r['cnt'];
}
$totalUsers = array_sum($usersByRole);

$stmtRes = $db->query("SELECT status, COUNT(*) AS cnt FROM reservations GROUP BY status");
$resByStatus = [];
while ($r = $stmtRes->fetch()) {
    $resByStatus[$r['status']] = (int)$r['cnt'];
}
$totalReservations   = array_sum($resByStatus);
$pendingReservations = $resByStatus[STATUS_PENDING] ?? 0;
$activeReservations  = ($resByStatus[STATUS_CONFIRMED] ?? 0) + ($resByStatus[STATUS_CHECKED_IN] ?? 0);

// Verified real revenue vs Demo volume
$realVerifiedRevenue = getRealVerifiedRevenue($db);
$demoVolume = (float)$db->query("SELECT COALESCE(SUM(amount), 0) FROM payments WHERE status = 'verified' AND is_demo = 1")->fetchColumn();

$pendingPayments   = (int)$db->query("SELECT COUNT(*) FROM payments WHERE status = 'pending'")->fetchColumn();
$availableCottages = (int)$db->query("SELECT COUNT(*) FROM cottages WHERE status = 'available'")->fetchColumn();
$totalCottages     = (int)$db->query("SELECT COUNT(*) FROM cottages")->fetchColumn();
$activeBlackouts   = (int)$db->query("SELECT COUNT(*) FROM cottage_blackouts WHERE end_date >= CURDATE()")->fetchColumn();

$activeEnrollments = (int)$db->query("SELECT COUNT(*) FROM trainee_enrollments WHERE status IN ('pending','approved','active')")->fetchColumn();
$pendingEnrollments = (int)$db->query("SELECT COUNT(*) FROM trainee_enrollments WHERE status = 'pending'")->fetchColumn();
$activeSchedules   = (int)$db->query("SELECT COUNT(*) FROM training_schedules WHERE status IN ('upcoming','ongoing')")->fetchColumn();

// Today's Arrivals & Departures
$stmtTodayOps = $db->query(
    "SELECT r.*, u.first_name, u.last_name, u.phone, c.name AS cottage_name, c.location_spot
     FROM reservations r
     JOIN users u ON u.id = r.user_id
     JOIN cottages c ON c.id = r.cottage_id
     WHERE (r.check_in = CURDATE() OR r.check_out = CURDATE())
       AND r.status IN ('pending','confirmed','checked_in')
     ORDER BY r.check_in ASC"
);
$todayOps = $stmtTodayOps->fetchAll();

// 14-Day Fleet Occupancy Strip Data
$fleetCottages = $db->query("SELECT id, name, capacity, status FROM cottages ORDER BY sort_order ASC, id ASC")->fetchAll();
$stripStart    = new DateTimeImmutable('today');
$stripEnd      = $stripStart->modify('+13 days');
$stripDays     = [];
for ($i = 0; $i < 14; $i++) {
    $stripDays[] = $stripStart->modify("+{$i} days");
}

$stmtStripRes = $db->prepare(
    "SELECT cottage_id, booking_type, check_in, check_out, status, reference_code
     FROM reservations
     WHERE status IN ('pending','confirmed','checked_in')
       AND check_in <= ?
       AND check_out >= ?"
);
$stmtStripRes->execute([$stripEnd->format('Y-m-d'), $stripStart->format('Y-m-d')]);
$stripResRows = $stmtStripRes->fetchAll();

$stmtStripBlk = $db->prepare(
    "SELECT cottage_id, start_date, end_date, reason
     FROM cottage_blackouts
     WHERE start_date <= ?
       AND end_date >= ?"
);
$stmtStripBlk->execute([$stripEnd->format('Y-m-d'), $stripStart->format('Y-m-d')]);
$stripBlkRows = $stmtStripBlk->fetchAll();

// Recent Reservations (last 12 for interactive live search & status filtering)
$stmtRecentRes = $db->query(
    "SELECT r.*, u.first_name, u.last_name, c.name AS cottage_name
     FROM reservations r
     JOIN users u ON u.id = r.user_id
     JOIN cottages c ON c.id = r.cottage_id
     ORDER BY r.created_at DESC
     LIMIT 12"
);
$recentReservations = $stmtRecentRes->fetchAll();

// ── Interactive Analytics Data (6-Month Trend + Cottage Breakdown + Guest Rating) ──
$monthKeys   = [];
$monthLabels = [];
$monthRevMap = [];
$monthResMap = [];
for ($m = 5; $m >= 0; $m--) {
    $dt = new DateTimeImmutable("first day of -{$m} months");
    $k  = $dt->format('Y-m');
    $monthKeys[]     = $k;
    $monthLabels[]   = $dt->format('M Y');
    $monthRevMap[$k] = 0.0;
    $monthResMap[$k] = 0;
}

$stmtRevTrend = $db->query(
    "SELECT DATE_FORMAT(COALESCE(verified_at, created_at), '%Y-%m') AS ym,
            COALESCE(SUM(amount), 0) AS total
     FROM payments
     WHERE status = 'verified' AND is_demo = 0 AND payment_type != 'refund'
       AND COALESCE(verified_at, created_at) >= DATE_SUB(CURDATE(), INTERVAL 6 MONTH)
     GROUP BY ym"
);
foreach ($stmtRevTrend->fetchAll() as $row) {
    if (isset($monthRevMap[$row['ym']])) {
        $monthRevMap[$row['ym']] = round((float)$row['total'], 2);
    }
}

$stmtResTrend = $db->query(
    "SELECT DATE_FORMAT(created_at, '%Y-%m') AS ym, COUNT(*) AS cnt
     FROM reservations
     WHERE status != 'cancelled'
       AND created_at >= DATE_SUB(CURDATE(), INTERVAL 6 MONTH)
     GROUP BY ym"
);
foreach ($stmtResTrend->fetchAll() as $row) {
    if (isset($monthResMap[$row['ym']])) {
        $monthResMap[$row['ym']] = (int)$row['cnt'];
    }
}

$cottagePerfRows = $db->query(
    "SELECT c.name,
            COUNT(CASE WHEN r.status != 'cancelled' THEN r.id END) AS bookings,
            COALESCE(SUM(CASE WHEN r.status != 'cancelled' THEN r.total_amount ELSE 0 END), 0) AS volume
     FROM cottages c
     LEFT JOIN reservations r ON r.cottage_id = c.id
     GROUP BY c.id, c.name
     ORDER BY c.sort_order ASC, c.id ASC"
)->fetchAll();

$guestAvgRating   = 0.0;
$guestReviewCount = 0;
try {
    $revStat = $db->query('SELECT COUNT(*) AS cnt, COALESCE(AVG(rating), 0) AS avg_r FROM guest_reviews WHERE is_approved = 1')->fetch();
    $guestReviewCount = (int)($revStat['cnt'] ?? 0);
    $guestAvgRating   = round((float)($revStat['avg_r'] ?? 0), 1);
} catch (Throwable $e) {
    // Table optional
}

$dashboardChartData = [
    'months'          => $monthLabels,
    'monthlyRevenue'  => array_values($monthRevMap),
    'monthlyBookings' => array_values($monthResMap),
    'cottageNames'    => array_column($cottagePerfRows, 'name'),
    'cottageBookings' => array_map('intval', array_column($cottagePerfRows, 'bookings')),
    'cottageVolume'   => array_map('floatval', array_column($cottagePerfRows, 'volume')),
    'statusLabels'    => ['Confirmed', 'Pending', 'Checked-In', 'Completed', 'Cancelled'],
    'statusCounts'    => [
        (int)($resByStatus[STATUS_CONFIRMED] ?? 0),
        (int)($resByStatus[STATUS_PENDING] ?? 0),
        (int)($resByStatus[STATUS_CHECKED_IN] ?? 0),
        (int)($resByStatus[STATUS_COMPLETED] ?? 0),
        (int)($resByStatus[STATUS_CANCELLED] ?? 0),
    ],
];

// Pending Payments Queue (last 5)
$stmtPendingPayRows = $db->query(
    "SELECT p.*, u.first_name, u.last_name
     FROM payments p
     JOIN users u ON u.id = p.user_id
     WHERE p.status = 'pending'
     ORDER BY p.created_at ASC
     LIMIT 5"
);
$pendingPayRows = $stmtPendingPayRows->fetchAll();

// Recent Audit Trail (last 8)
$stmtLogs = $db->query(
    "SELECT al.*, u.first_name, u.last_name, u.role
     FROM activity_logs al
     LEFT JOIN users u ON u.id = al.user_id
     ORDER BY al.created_at DESC
     LIMIT 8"
);
$recentLogs = $stmtLogs->fetchAll();

$pageTitle      = 'Admin Dashboard — ' . APP_NAME;
$pageHeading    = 'Sanctuary Operations Overview';
$pageSubheading = 'Live cottage occupancy, verified financial ledger, and lifeguard schooling operations.';

include __DIR__ . '/../includes/admin_header.php';
?>

<!-- ═══════ PRIMARY KPI ROW — one figure leads ═══════ -->
<div class="row g-3 mb-4">
  <div class="col-xl-4">
    <div class="kb-stat-box kb-stat--hero h-100">
      <div class="d-flex justify-content-between align-items-start">
        <div class="kb-stat-label">Verified Revenue</div>
        <i class="bi bi-cash-coin kb-stat-icon" aria-hidden="true"></i>
      </div>
      <div class="kb-stat-val"><?= formatPrice($realVerifiedRevenue) ?></div>
      <div class="kb-meta d-flex justify-content-between mt-2">
        <span>Confirmed &amp; verified remittances</span>
      </div>
    </div>
  </div>

  <div class="col-xl-8">
    <div class="row g-3 h-100">
      <div class="col-md-4">
        <div class="kb-stat-box">
          <div class="d-flex justify-content-between align-items-start">
            <div class="kb-stat-label">Reservations</div>
            <i class="bi bi-calendar-check kb-stat-icon" aria-hidden="true"></i>
          </div>
          <div class="kb-stat-val"><?= $totalReservations ?></div>
          <div class="kb-meta d-flex justify-content-between mt-2">
            <span><strong><?= $activeReservations ?></strong> active</span>
            <span><strong><?= $pendingReservations ?></strong> pending</span>
          </div>
        </div>
      </div>

      <div class="col-md-4">
        <div class="kb-stat-box">
          <div class="d-flex justify-content-between align-items-start">
            <div class="kb-stat-label">Fleet Available</div>
            <i class="bi bi-house-door kb-stat-icon" aria-hidden="true"></i>
          </div>
          <div class="kb-stat-val"><?= $availableCottages ?><span class="kb-stat-fraction"> / <?= $totalCottages ?></span></div>
          <div class="kb-meta d-flex justify-content-between mt-2">
            <span>Operational balsas</span>
            <span><strong><?= $activeBlackouts ?></strong> blackout(s)</span>
          </div>
        </div>
      </div>

      <div class="col-md-4">
        <div class="kb-stat-box">
          <div class="d-flex justify-content-between align-items-start">
            <!-- [RESEARCH MODULE NOTE: Updated label and metrics to Lifeguard Schooling only] -->
            <div class="kb-stat-label">Lifeguard Schooling</div>
            <i class="bi bi-life-preserver kb-stat-icon" aria-hidden="true"></i>
          </div>
          <div class="kb-stat-val"><?= $activeEnrollments ?><span class="kb-stat-fraction"> active</span></div>
          <div class="kb-meta d-flex justify-content-between mt-2">
            <span><strong><?= $activeSchedules ?></strong> batches</span>
            <span><strong><?= $pendingEnrollments ?></strong> pending</span>
          </div>
        </div>
      </div>
    </div>
  </div>
</div>

<!-- ═══════ ACTION QUEUE STRIP ═══════ -->
<div class="kb-card p-3 mb-4">
  <div class="row g-3 align-items-center">
    <div class="col-lg-3">
      <span class="kb-eyebrow">Action Queues</span>
      <div class="fw-semibold">Items Requiring Verification</div>
      <div class="kb-meta mt-1">Oldest first · verify or release</div>
    </div>
    <div class="col-lg-9">
      <div class="kb-queue-grid">
        <a href="<?= e(BASE_URL) ?>/admin/reservations.php?status=pending" class="kb-queue <?= $pendingReservations > 0 ? 'kb-queue--urgent' : '' ?>">
          <i class="bi bi-calendar2-week" aria-hidden="true"></i> Pending bookings
          <span class="kb-queue-count"><?= $pendingReservations ?></span>
        </a>
        <a href="<?= e(BASE_URL) ?>/admin/payments.php?status=pending" class="kb-queue <?= $pendingPayments > 0 ? 'kb-queue--urgent' : '' ?>">
          <i class="bi bi-receipt" aria-hidden="true"></i> Unverified receipts
          <span class="kb-queue-count"><?= $pendingPayments ?></span>
        </a>
        <a href="<?= e(BASE_URL) ?>/admin/enrollments.php?status=pending" class="kb-queue <?= $pendingEnrollments > 0 ? 'kb-queue--urgent' : '' ?>">
          <i class="bi bi-person-badge" aria-hidden="true"></i> Trainee applications
          <span class="kb-queue-count"><?= $pendingEnrollments ?></span>
        </a>
        <a href="<?= e(BASE_URL) ?>/admin/users.php" class="kb-queue">
          <i class="bi bi-people" aria-hidden="true"></i> Accounts
          <span class="kb-queue-count"><?= $totalUsers ?></span>
        </a>
      </div>
    </div>
  </div>
</div>

<!-- ═══════ INTERACTIVE ANALYTICS CHARTS ═══════ -->
<div class="row g-4 mb-4">
  <div class="col-lg-8">
    <div class="kb-card p-0 overflow-hidden h-100">
      <div class="kb-panel-head">
        <div>
          <span class="kb-eyebrow">Interactive Analytics</span>
          <h2 class="h6 mb-0" id="kbMainChartTitle">6-Month Verified Revenue Trend</h2>
        </div>
        <div class="kb-seg-group" role="group" aria-label="Chart metric switcher">
          <button type="button" class="kb-seg-btn is-active" data-chart-mode="revenue">Revenue (₱)</button>
          <button type="button" class="kb-seg-btn" data-chart-mode="bookings">Bookings</button>
          <button type="button" class="kb-seg-btn" data-chart-mode="cottages">By Cottage</button>
        </div>
      </div>
      <div class="p-3 p-md-4">
        <div class="kb-chart-wrap">
          <canvas id="kbAdminTrendChart" aria-label="Interactive revenue and booking chart" role="img"></canvas>
        </div>
      </div>
    </div>
  </div>

  <div class="col-lg-4">
    <div class="kb-card p-0 overflow-hidden h-100 d-flex flex-column">
      <div class="kb-panel-head">
        <div>
          <span class="kb-eyebrow">Booking Mix</span>
          <h2 class="h6 mb-0">Reservation Status</h2>
        </div>
        <?php if ($guestReviewCount > 0): ?>
          <span class="kb-badge kb-badge-warning kb-tabular" title="Average guest rating">
            <i class="bi bi-star-fill" aria-hidden="true"></i> <?= e(number_format($guestAvgRating, 1)) ?> (<?= $guestReviewCount ?>)
          </span>
        <?php endif; ?>
      </div>
      <div class="p-3 p-md-4 flex-grow-1 d-flex flex-column justify-content-center">
        <div class="kb-chart-wrap kb-chart-wrap--donut">
          <canvas id="kbAdminStatusChart" aria-label="Reservation status breakdown chart" role="img"></canvas>
        </div>
        <div class="small text-muted text-center mt-2">Click any slice to filter Recent Reservations below</div>
      </div>
    </div>
  </div>
</div>

<!-- ═══════ 14-DAY FLOATING COTTAGE OCCUPANCY STRIP ═══════ -->
<div class="kb-card p-0 overflow-hidden mb-4">
  <div class="kb-panel-head">
    <div>
      <span class="kb-eyebrow">Lagoon Fleet Telemetry</span>
      <h2 class="h6 mb-0">14-Day Floating Cottage Occupancy Matrix</h2>
    </div>
    <div class="d-flex flex-wrap align-items-center gap-2">
      <div class="kb-seg-group" role="group" aria-label="Filter occupancy matrix">
        <button type="button" class="kb-seg-btn is-active" data-matrix-filter="all">All</button>
        <button type="button" class="kb-seg-btn" data-matrix-filter="booked">Booked</button>
        <button type="button" class="kb-seg-btn" data-matrix-filter="hold">Holds</button>
        <button type="button" class="kb-seg-btn" data-matrix-filter="open">Open</button>
        <button type="button" class="kb-seg-btn" data-matrix-filter="blackout">Blackout</button>
      </div>
    </div>
  </div>
  <div class="px-3 py-2 border-bottom bg-light d-flex flex-wrap align-items-center justify-content-between gap-2 kb-meta">
    <div class="d-flex flex-wrap align-items-center gap-3">
      <span><span class="kb-cell-key kb-cell--open"></span>Open</span>
      <span><span class="kb-cell-key kb-cell--booked"></span>Confirmed / Checked-In</span>
      <span><span class="kb-cell-key kb-cell--hold"></span>Pending Hold</span>
      <span><span class="kb-cell-key kb-cell--blackout"></span>Blackout / Maintenance</span>
    </div>
    <span>Click any BKD or HLD cell to open that reservation</span>
  </div>
  <div class="table-responsive">
    <table class="kb-table kb-matrix mb-0 text-center">
      <thead>
        <tr>
          <th class="text-start kb-matrix-cottage">Floating Cottage</th>
          <?php foreach ($stripDays as $dObj): ?>
            <th class="px-1 py-2 kb-tabular kb-matrix-day-col <?= (int)$dObj->format('N') >= 6 ? 'is-weekend' : '' ?>">
              <div class="kb-matrix-day"><?= $dObj->format('D') ?></div>
              <div><?= $dObj->format('M d') ?></div>
            </th>
          <?php endforeach; ?>
        </tr>
      </thead>
      <tbody>
        <?php foreach ($fleetCottages as $fc):
          $fcId = (int)$fc['id'];
        ?>
          <tr>
            <th scope="row">
              <?= e($fc['name']) ?>
              <span class="kb-matrix-sub">Up to <?= (int)$fc['capacity'] ?> pax</span>
            </th>
            <?php foreach ($stripDays as $dObj):
              $ymd = $dObj->format('Y-m-d');
              $cellState = 'open';
              $cellTitle = 'Available';

              $cellRef = null;
              if ($fc['status'] !== 'available') {
                  $cellState = 'blackout';
                  $cellTitle = 'Cottage status: ' . $fc['status'];
              } else {
                  foreach ($stripBlkRows as $blk) {
                      if ((int)$blk['cottage_id'] === $fcId && $ymd >= $blk['start_date'] && $ymd <= $blk['end_date']) {
                          $cellState = 'blackout';
                          $cellTitle = 'Blackout: ' . ($blk['reason'] ?: 'Maintenance');
                          break;
                      }
                  }
                  if ($cellState === 'open') {
                      foreach ($stripResRows as $sr) {
                          if ((int)$sr['cottage_id'] !== $fcId) continue;
                          $occupies = ($sr['booking_type'] ?? 'overnight') === 'day_use'
                              ? ($ymd === $sr['check_in'])
                              : ($ymd >= $sr['check_in'] && $ymd < $sr['check_out']);
                          if ($occupies) {
                              $cellState = $sr['status'] === 'pending' ? 'hold' : 'booked';
                              $cellTitle = $sr['reference_code'] . ' (' . ucfirst($sr['status']) . ')';
                              $cellRef   = $sr['reference_code'];
                              break;
                          }
                      }
                  }
              }

              $cellClass = match ($cellState) {
                  'booked'   => 'kb-cell--booked',
                  'hold'     => 'kb-cell--hold',
                  'blackout' => 'kb-cell--blackout',
                  default    => 'kb-cell--open',
              };
              $badgeCode = match ($cellState) {
                  'booked'   => 'BKD',
                  'hold'     => 'HLD',
                  'blackout' => 'MNT',
                  default    => 'OPN',
              };
            ?>
              <td class="p-1 align-middle" title="<?= e($cellTitle) ?>" data-cell-state="<?= e($cellState) ?>">
                <?php if ($cellRef !== null): ?>
                  <a href="<?= e(BASE_URL) ?>/admin/reservations.php?search=<?= urlencode($cellRef) ?>"
                     class="kb-cell <?= $cellClass ?> text-decoration-none">
                    <?= $badgeCode ?>
                    <span class="visually-hidden"><?= e($cellTitle) ?></span>
                  </a>
                <?php else: ?>
                  <span class="kb-cell <?= $cellClass ?>">
                    <?= $badgeCode ?>
                    <span class="visually-hidden"><?= e($cellTitle) ?></span>
                  </span>
                <?php endif; ?>
              </td>
            <?php endforeach; ?>
          </tr>
        <?php endforeach; ?>
      </tbody>
    </table>
  </div>
</div>

<!-- ═══════ MAIN OPERATIONAL TABLES ═══════ -->
<div class="row g-4 mb-4">
  <!-- Left Column: Recent Reservations & Today's Schedule -->
  <div class="col-lg-7">
    <div class="kb-card p-0 overflow-hidden mb-4" id="kbRecentResPanel">
      <div class="kb-panel-head">
        <div>
          <span class="kb-eyebrow">Hospitality Queue</span>
          <h2 class="h6 mb-0">Recent Cottage Reservations</h2>
        </div>
        <a href="<?= e(BASE_URL) ?>/admin/reservations.php" class="kb-btn-outline btn-sm py-1 px-2">
          Manage All <i class="bi bi-arrow-right"></i>
        </a>
      </div>
      <div class="px-3 py-2 border-bottom d-flex flex-wrap align-items-center justify-content-between gap-2 bg-light">
        <div class="kb-seg-group" role="group" aria-label="Filter recent reservations by status">
          <button type="button" class="kb-seg-btn is-active" data-res-status="all">All</button>
          <button type="button" class="kb-seg-btn" data-res-status="pending">Pending</button>
          <button type="button" class="kb-seg-btn" data-res-status="confirmed">Confirmed</button>
          <button type="button" class="kb-seg-btn" data-res-status="checked_in">Checked-In</button>
          <button type="button" class="kb-seg-btn" data-res-status="completed">Completed</button>
        </div>
        <div class="kb-live-search">
          <i class="bi bi-search" aria-hidden="true"></i>
          <input type="search" id="kbRecentResSearch" class="form-control form-control-sm"
                 placeholder="Filter guest, ref, cottage..." aria-label="Filter recent reservations" />
        </div>
      </div>
      <div class="table-responsive">
        <table class="kb-table" id="kbRecentResTable">
          <thead>
            <tr>
              <th>Reference</th>
              <th>Guest</th>
              <th>Cottage &amp; Type</th>
              <th>Schedule</th>
              <th>Amount</th>
              <th>Status</th>
            </tr>
          </thead>
          <tbody>
            <?php if (empty($recentReservations)): ?>
              <tr>
                <td colspan="6">
                  <div class="kb-empty">
                    <span class="kb-empty-icon"><i class="bi bi-calendar2-x" aria-hidden="true"></i></span>
                    <div class="kb-empty-title">No reservations yet</div>
                    <div class="kb-empty-hint">Bookings land here the moment a guest reserves a balsa from the public site.</div>
                  </div>
                </td>
              </tr>
            <?php else: ?>
              <?php foreach ($recentReservations as $res): ?>
                <tr data-status="<?= e($res['status']) ?>"
                    data-search="<?= e(strtolower($res['reference_code'] . ' ' . $res['first_name'] . ' ' . $res['last_name'] . ' ' . $res['cottage_name'])) ?>">
                  <td>
                    <a href="<?= e(BASE_URL) ?>/admin/reservations.php?search=<?= urlencode($res['reference_code']) ?>" class="fw-semibold text-decoration-none kb-text-navy">
                      <code><?= e($res['reference_code']) ?></code>
                    </a>
                  </td>
                  <td><?= e($res['first_name'] . ' ' . $res['last_name']) ?></td>
                  <td>
                    <div class="fw-semibold"><?= e($res['cottage_name']) ?></div>
                    <div class="small text-muted"><?= ($res['booking_type'] ?? 'overnight') === 'day_use' ? 'Day-Use' : 'Overnight' ?> · <?= (int)($res['guests_count'] ?? $res['num_guests'] ?? 1) ?> pax</div>
                  </td>
                  <td class="small kb-tabular">
                    <?= formatDate($res['check_in'], 'M d') ?> – <?= formatDate($res['check_out'], 'M d, Y') ?>
                  </td>
                  <td class="kb-tabular fw-semibold"><?= formatPrice((float)$res['total_amount']) ?></td>
                  <td><?= statusBadge($res['status'], RESERVATION_STATUS_LABELS, RESERVATION_STATUS_COLORS) ?></td>
                </tr>
              <?php endforeach; ?>
              <tr id="kbRecentResEmptyFilter" class="d-none">
                <td colspan="6" class="text-center py-4 text-muted small">
                  No matching reservations for this filter.
                </td>
              </tr>
            <?php endif; ?>
          </tbody>
        </table>
      </div>
    </div>

    <!-- Pending Payments Queue -->
    <div class="kb-card p-0 overflow-hidden">
      <div class="kb-panel-head">
        <div>
          <span class="kb-eyebrow">Financial Verification</span>
          <h2 class="h6 mb-0">Payments Awaiting Verification</h2>
        </div>
        <a href="<?= e(BASE_URL) ?>/admin/payments.php" class="kb-btn-outline btn-sm py-1 px-2">
          Open Ledger <i class="bi bi-arrow-right"></i>
        </a>
      </div>
      <div class="table-responsive">
        <table class="kb-table">
          <thead>
            <tr>
              <th>Client</th>
              <th>Method &amp; Ref</th>
              <th>Mode</th>
              <th>Amount</th>
              <th>Submitted</th>
            </tr>
          </thead>
          <tbody>
            <?php if (empty($pendingPayRows)): ?>
              <tr>
                <td colspan="5">
                  <div class="kb-empty">
                    <span class="kb-empty-icon"><i class="bi bi-check2-circle" aria-hidden="true"></i></span>
                    <div class="kb-empty-title">Ledger is clear</div>
                    <div class="kb-empty-hint">Every submitted receipt has been verified. New payments will queue here.</div>
                  </div>
                </td>
              </tr>
            <?php else: ?>
              <?php foreach ($pendingPayRows as $pay): ?>
                <tr>
                  <td><?= e($pay['first_name'] . ' ' . $pay['last_name']) ?></td>
                  <td>
                    <span class="text-uppercase fw-semibold small"><?= e($pay['payment_method']) ?></span>
                    <div class="small text-muted"><code><?= e($pay['reference_number'] ?: 'N/A') ?></code></div>
                  </td>
                  <td>
                    <span class="kb-badge kb-badge-info">Remittance</span>
                  </td>
                  <td class="kb-tabular fw-semibold"><?= formatPrice((float)$pay['amount']) ?></td>
                  <td class="small text-muted"><?= timeAgo($pay['created_at']) ?></td>
                </tr>
              <?php endforeach; ?>
            <?php endif; ?>
          </tbody>
        </table>
      </div>
    </div>
  </div>

  <!-- Right Column: Today's Arrivals/Departures, Role Breakdown & Audit Trail -->
  <div class="col-lg-5">
    <div class="kb-card p-0 overflow-hidden mb-4">
      <div class="kb-panel-head">
        <div>
          <span class="kb-eyebrow">Daily Pier Manifest</span>
          <h2 class="h6 mb-0">Today's Arrivals &amp; Departures (<?= date('M d') ?>)</h2>
        </div>
        <span class="kb-badge kb-badge-info"><?= count($todayOps) ?> Scheduled</span>
      </div>
      <div class="p-3">
        <?php if (empty($todayOps)): ?>
          <div class="kb-empty">
            <span class="kb-empty-icon"><i class="bi bi-sunrise" aria-hidden="true"></i></span>
            <div class="kb-empty-title">Clear pier today</div>
            <div class="kb-empty-hint">No check-ins or check-outs scheduled for <?= date('M d') ?>.</div>
          </div>
        <?php else: ?>
          <?php foreach ($todayOps as $op): ?>
            <div class="d-flex justify-content-between align-items-center py-2 border-bottom small">
              <div>
                <div class="fw-semibold"><?= e($op['first_name'] . ' ' . $op['last_name']) ?> (<code><?= e($op['reference_code']) ?></code>)</div>
                <div class="text-muted"><?= e($op['cottage_name']) ?> &middot; <?= (int)$op['guests_count'] ?> pax</div>
              </div>
              <div>
                <?= statusBadge($op['status'], RESERVATION_STATUS_LABELS, RESERVATION_STATUS_COLORS) ?>
              </div>
            </div>
          <?php endforeach; ?>
        <?php endif; ?>
      </div>
    </div>

    <div class="kb-card p-3 mb-4">
      <span class="kb-eyebrow">Directory Distribution</span>
      <h2 class="h6 mb-3">Accounts by Role (<?= $totalUsers ?> Total)</h2>
      <div class="row g-2">
        <?php foreach (ROLE_LABELS as $rKey => $rLabel): ?>
          <div class="col-6">
            <div class="p-2 kb-inset d-flex justify-content-between align-items-center">
              <span class="small fw-semibold"><?= e($rLabel) ?></span>
              <span class="badge bg-dark kb-tabular"><?= $usersByRole[$rKey] ?? 0 ?></span>
            </div>
          </div>
        <?php endforeach; ?>
      </div>
    </div>

    <div class="kb-card p-0 overflow-hidden">
      <div class="kb-panel-head">
        <div>
          <span class="kb-eyebrow">Security &amp; Accountability</span>
          <h2 class="h6 mb-0">Recent Audit Trail</h2>
        </div>
        <a href="<?= e(BASE_URL) ?>/admin/activity_log.php" class="kb-btn-outline btn-sm py-1 px-2">
          Full Audit Log <i class="bi bi-arrow-right"></i>
        </a>
      </div>
      <div class="divide-y">
        <?php if (empty($recentLogs)): ?>
          <div class="p-4 text-center text-muted small">No recent audit logs recorded.</div>
        <?php else: ?>
          <?php foreach ($recentLogs as $log): ?>
            <div class="p-3 border-bottom d-flex justify-content-between align-items-start gap-2">
              <div>
                <div class="small fw-semibold kb-text-navy">
                  <?= e(trim(($log['first_name'] ?? 'System') . ' ' . ($log['last_name'] ?? ''))) ?>
                  <?php if (!empty($log['table_name'])): ?>
                    <span class="text-muted fw-normal">on <code><?= e($log['table_name']) ?></code></span>
                  <?php endif; ?>
                </div>
                <div class="small kb-text-ink"><code><?= e($log['action']) ?></code> <?= $log['record_id'] ? '(#' . (int)$log['record_id'] . ')' : '' ?></div>
              </div>
              <span class="small text-muted text-nowrap"><?= timeAgo($log['created_at']) ?></span>
            </div>
          <?php endforeach; ?>
        <?php endif; ?>
      </div>
    </div>
  </div>
</div>

<script src="https://cdn.jsdelivr.net/npm/chart.js@4.4.7/dist/chart.umd.min.js"></script>
<script>
document.addEventListener('DOMContentLoaded', function () {
  const data = <?= json_encode($dashboardChartData, JSON_HEX_TAG | JSON_HEX_AMP | JSON_HEX_APOS | JSON_HEX_QUOT) ?>;

  // 1. Interactive Trend / Cottage Chart
  const trendCanvas = document.getElementById('kbAdminTrendChart');
  const titleEl     = document.getElementById('kbMainChartTitle');
  let trendChart    = null;

  function renderTrendChart(mode) {
    if (!trendCanvas || typeof Chart === 'undefined') return;
    if (trendChart) trendChart.destroy();

    let labels = data.months;
    let values = data.monthlyRevenue;
    let label  = 'Verified Revenue (₱)';
    let color  = '#1D9A90';
    let isPeso = true;

    if (mode === 'bookings') {
      values = data.monthlyBookings;
      label  = 'Active Reservations';
      color  = '#0B2340';
      isPeso = false;
      if (titleEl) titleEl.textContent = '6-Month Reservation Volume';
    } else if (mode === 'cottages') {
      labels = data.cottageNames;
      values = data.cottageBookings;
      label  = 'Total Bookings per Floating House';
      color  = '#165B84';
      isPeso = false;
      if (titleEl) titleEl.textContent = 'Bookings by Floating Cottage';
    } else if (titleEl) {
      titleEl.textContent = '6-Month Verified Revenue Trend';
    }

    trendChart = new Chart(trendCanvas, {
      type: 'bar',
      data: {
        labels: labels,
        datasets: [{
          label: label,
          data: values,
          backgroundColor: color + 'CC',
          hoverBackgroundColor: color,
          borderRadius: 8,
          maxBarThickness: 44,
        }],
      },
      options: {
        responsive: true,
        maintainAspectRatio: false,
        plugins: {
          legend: { display: false },
          tooltip: {
            callbacks: {
              label: function (ctx) {
                const v = Number(ctx.raw || 0);
                return isPeso
                  ? ' ₱' + v.toLocaleString('en-PH', { minimumFractionDigits: 2 })
                  : ' ' + v + ' booking' + (v === 1 ? '' : 's');
              },
            },
          },
        },
        scales: {
          x: { grid: { display: false } },
          y: {
            beginAtZero: true,
            ticks: {
              precision: isPeso ? 0 : 0,
              callback: function (v) {
                return isPeso ? '₱' + Number(v).toLocaleString('en-PH') : v;
              },
            },
            grid: { color: 'rgba(11, 35, 64, 0.06)' },
          },
        },
      },
    });
  }

  renderTrendChart('revenue');

  document.querySelectorAll('[data-chart-mode]').forEach(function (btn) {
    btn.addEventListener('click', function () {
      document.querySelectorAll('[data-chart-mode]').forEach(function (b) { b.classList.remove('is-active'); });
      this.classList.add('is-active');
      renderTrendChart(this.getAttribute('data-chart-mode'));
    });
  });

  // 2. Interactive Reservation Status Doughnut (click slice -> filters table)
  const statusCanvas = document.getElementById('kbAdminStatusChart');
  const statusKeys   = ['confirmed', 'pending', 'checked_in', 'completed', 'cancelled'];
  if (statusCanvas && typeof Chart !== 'undefined') {
    new Chart(statusCanvas, {
      type: 'doughnut',
      data: {
        labels: data.statusLabels,
        datasets: [{
          data: data.statusCounts,
          backgroundColor: ['#1D9A90', '#D99B26', '#165B84', '#2F7D5B', '#B4372F'],
          borderWidth: 2,
          borderColor: '#FFFFFF',
          hoverOffset: 6,
        }],
      },
      options: {
        responsive: true,
        maintainAspectRatio: false,
        cutout: '64%',
        plugins: {
          legend: { position: 'bottom', labels: { boxWidth: 10, padding: 12, font: { size: 12 } } },
        },
        onClick: function (_evt, elements) {
          if (!elements.length) return;
          const idx = elements[0].index;
          const key = statusKeys[idx] || 'all';
          const targetBtn = document.querySelector('[data-res-status="' + key + '"]');
          if (targetBtn) {
            targetBtn.click();
            document.getElementById('kbRecentResPanel')?.scrollIntoView({ behavior: 'smooth', block: 'nearest' });
          }
        },
      },
    });
  }

  // 3. Interactive Occupancy Matrix Filter
  document.querySelectorAll('[data-matrix-filter]').forEach(function (btn) {
    btn.addEventListener('click', function () {
      const mode = this.getAttribute('data-matrix-filter');
      document.querySelectorAll('[data-matrix-filter]').forEach(function (b) { b.classList.remove('is-active'); });
      this.classList.add('is-active');
      document.querySelectorAll('.kb-matrix td[data-cell-state]').forEach(function (td) {
        const match = mode === 'all' || td.getAttribute('data-cell-state') === mode;
        td.classList.toggle('is-dimmed', !match);
      });
    });
  });

  // 4. Live Filter & Search on Recent Reservations Table
  let activeResStatus = 'all';
  const searchInput = document.getElementById('kbRecentResSearch');
  const emptyRow    = document.getElementById('kbRecentResEmptyFilter');

  function applyResFilters() {
    const q = (searchInput ? searchInput.value : '').trim().toLowerCase();
    let visible = 0;
    document.querySelectorAll('#kbRecentResTable tbody tr[data-status]').forEach(function (tr) {
      const stOk = activeResStatus === 'all' || tr.getAttribute('data-status') === activeResStatus;
      const qOk  = q === '' || (tr.getAttribute('data-search') || '').includes(q);
      const show = stOk && qOk;
      tr.classList.toggle('d-none', !show);
      if (show) visible++;
    });
    if (emptyRow) emptyRow.classList.toggle('d-none', visible > 0);
  }

  document.querySelectorAll('[data-res-status]').forEach(function (btn) {
    btn.addEventListener('click', function () {
      activeResStatus = this.getAttribute('data-res-status') || 'all';
      document.querySelectorAll('[data-res-status]').forEach(function (b) { b.classList.remove('is-active'); });
      this.classList.add('is-active');
      applyResFilters();
    });
  });

  if (searchInput) {
    searchInput.addEventListener('input', applyResFilters);
  }
});
</script>

<?php include __DIR__ . '/../includes/admin_footer.php'; ?>
