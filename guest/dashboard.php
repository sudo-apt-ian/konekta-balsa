<?php
/**
 * ============================================================
 * WAVERESERVE — Guest Dashboard ("Lagoon Editorial")
 * ============================================================
 * Live summary of upcoming cottage stays, balances due, unread
 * messages/notifications, and recent booking ledger.
 * ============================================================
 */
require_once __DIR__ . '/../config/session.php';
require_once __DIR__ . '/../config/database.php';
require_once __DIR__ . '/../config/constants.php';
require_once __DIR__ . '/../includes/functions.php';
require_once __DIR__ . '/../includes/auth.php';

requireRole(ROLE_GUEST);

$user = currentUser();
$uid  = (int)$user['id'];
$db   = db();

expireStaleReservationHolds($db);

$stmtMyRes = $db->prepare("SELECT status, COUNT(*) AS cnt FROM reservations WHERE user_id = ? GROUP BY status");
$stmtMyRes->execute([$uid]);
$myResByStatus = [];
while ($r = $stmtMyRes->fetch()) {
    $myResByStatus[$r['status']] = (int)$r['cnt'];
}
$myTotal   = array_sum($myResByStatus);
$myActive  = ($myResByStatus[STATUS_CONFIRMED] ?? 0) + ($myResByStatus[STATUS_CHECKED_IN] ?? 0);
$myPending = $myResByStatus[STATUS_PENDING] ?? 0;

$stmtBal = $db->prepare("SELECT COALESCE(SUM(balance), 0) FROM reservations WHERE user_id = ? AND status IN ('pending','confirmed','checked_in')");
$stmtBal->execute([$uid]);
$outstandingBalance = (float)$stmtBal->fetchColumn();

$stmtUpcoming = $db->prepare(
    "SELECT r.*, c.name AS cottage_name, c.location_spot
     FROM reservations r
     JOIN cottages c ON c.id = r.cottage_id
     WHERE r.user_id = ? AND r.status IN ('confirmed','pending','checked_in') AND r.check_in >= CURDATE()
     ORDER BY r.check_in ASC LIMIT 1"
);
$stmtUpcoming->execute([$uid]);
$upcoming = $stmtUpcoming->fetch();

$stmtRecent = $db->prepare(
    "SELECT r.*, c.name AS cottage_name
     FROM reservations r
     JOIN cottages c ON c.id = r.cottage_id
     WHERE r.user_id = ?
     ORDER BY r.created_at DESC LIMIT 6"
);
$stmtRecent->execute([$uid]);
$recentReservations = $stmtRecent->fetchAll();

$notifCount = getUnreadNotificationCount($uid);
$msgCount   = getUnreadMessageCount($uid);

$pageTitle = 'Guest Dashboard — ' . APP_NAME;
include __DIR__ . '/../includes/header.php';
?>

<section class="kb-page-header">
  <div class="container">
    <div class="d-flex flex-wrap justify-content-between align-items-end gap-3">
      <div>
        <span class="kb-eyebrow kb-eyebrow-sand">Guest Hospitality Portal</span>
        <h1 class="display-6 mb-1">Welcome back, <?= e($user['first_name']) ?></h1>
        <p class="mb-0">Manage your floating cottage reservations, water activity add-ons, and payment receipts.</p>
      </div>
      <div class="d-flex flex-wrap gap-2">
        <a href="<?= e(BASE_URL) ?>/guest/cottages.php" class="kb-btn-sand">
          <i class="bi bi-calendar2-plus" aria-hidden="true"></i> Book a Cottage
        </a>
        <a href="<?= e(BASE_URL) ?>/guest/reservations.php" class="btn btn-outline-light">
          My Reservations
        </a>
        <a href="<?= e(BASE_URL) ?>/guest/messages.php" class="btn btn-outline-light"
           aria-label="Messages<?= $msgCount > 0 ? ', ' . (int)$msgCount . ' unread' : '' ?>">
          Messages
          <?php if ($msgCount > 0): ?>
            <span class="kb-badge kb-badge-warning ms-1" aria-hidden="true"><?= (int)$msgCount ?></span>
          <?php endif; ?>
        </a>
      </div>
    </div>
  </div>
</section>

<section class="kb-section">
  <div class="container">
    <!-- ═══════ PRIMARY KPI ROW — one figure leads ═══════ -->
    <div class="row g-3 mb-4">
      <div class="col-xl-4">
        <div class="kb-stat-box kb-stat--hero h-100<?= $outstandingBalance <= 0 ? ' is-quiet' : '' ?>">
          <div class="kb-stat-head">
            <div class="kb-stat-label">Balance Due</div>
            <i class="bi bi-wallet2 kb-stat-icon" aria-hidden="true"></i>
          </div>
          <div class="kb-stat-val"><?= formatPrice($outstandingBalance) ?></div>
          <div class="kb-meta d-flex justify-content-between mt-2">
            <span><?= $myActive ?> active booking<?= $myActive === 1 ? '' : 's' ?></span>
            <span><?= $upcoming ? 'Next ' . e(formatDate($upcoming['check_in'], 'M d')) : 'Nothing scheduled' ?></span>
          </div>
        </div>
      </div>

      <div class="col-xl-8">
        <div class="row g-3 h-100">
          <div class="col-md-4 col-6">
            <div class="kb-stat-box<?= $myTotal === 0 ? ' is-quiet' : '' ?>">
              <div class="kb-stat-head">
                <div class="kb-stat-label">Total Bookings</div>
                <i class="bi bi-journal-bookmark kb-stat-icon" aria-hidden="true"></i>
              </div>
              <div class="kb-stat-val"><?= $myTotal ?></div>
              <div class="kb-meta mt-2">All time</div>
            </div>
          </div>

          <div class="col-md-4 col-6">
            <div class="kb-stat-box<?= $myActive === 0 ? ' is-quiet' : '' ?>">
              <div class="kb-stat-head">
                <div class="kb-stat-label">Confirmed / Active</div>
                <i class="bi bi-check2-circle kb-stat-icon" aria-hidden="true"></i>
              </div>
              <div class="kb-stat-val"><?= $myActive ?></div>
              <div class="kb-meta mt-2">Ready for arrival</div>
            </div>
          </div>

          <div class="col-md-4 col-6">
            <div class="kb-stat-box<?= $myPending === 0 ? ' is-quiet' : '' ?>">
              <div class="kb-stat-head">
                <div class="kb-stat-label">Pending Confirmation</div>
                <i class="bi bi-hourglass-split kb-stat-icon" aria-hidden="true"></i>
              </div>
              <div class="kb-stat-val"><?= $myPending ?></div>
              <div class="kb-meta mt-2">Awaiting admin review</div>
            </div>
          </div>
        </div>
      </div>
    </div>

    <div class="row g-4">
      <!-- Left: Next Upcoming Stay -->
      <div class="col-lg-5">
        <div class="kb-card p-4 h-100">
          <span class="kb-eyebrow">Next Scheduled Departure</span>
          <h2 class="h5 mb-3">Upcoming Lagoon Stay</h2>
          <?php if ($upcoming): ?>
            <div class="kb-inset p-3 mb-3">
              <div class="d-flex justify-content-between align-items-center mb-1">
                <code><?= e($upcoming['reference_code']) ?></code>
                <?= statusBadge($upcoming['status'], RESERVATION_STATUS_LABELS, RESERVATION_STATUS_COLORS) ?>
              </div>
              <h3 class="h6 mb-1"><?= e($upcoming['cottage_name']) ?></h3>
              <div class="small text-muted mb-2"><?= e($upcoming['location_spot'] ?: 'Coastal Lagoon') ?> &middot; <?= (int)$upcoming['guests_count'] ?> guests</div>
              <div class="small kb-tabular mb-2">
                <i class="bi bi-calendar-event me-1" aria-hidden="true"></i>
                <?= formatDate($upcoming['check_in']) ?> – <?= formatDate($upcoming['check_out']) ?>
              </div>
              <div class="d-flex flex-wrap justify-content-between align-items-center gap-2 pt-2 border-top small">
                <span>Balance due: <strong class="kb-tabular"><?= formatPrice((float)$upcoming['balance']) ?></strong></span>
                <?php if ((float)$upcoming['balance'] > 0): ?>
                  <a href="<?= e(BASE_URL) ?>/account/pay.php?type=reservation&amp;id=<?= (int)$upcoming['id'] ?>" class="kb-btn-primary">
                    Pay Down Payment
                  </a>
                <?php endif; ?>
              </div>
            </div>
          <?php else: ?>
            <div class="kb-empty">
              <span class="kb-empty-icon"><i class="bi bi-sunrise" aria-hidden="true"></i></span>
              <p class="kb-empty-title mb-1">No upcoming stay</p>
              <p class="kb-empty-hint mb-3">Pick a balsa and a date, and your confirmation will appear right here.</p>
              <a href="<?= e(BASE_URL) ?>/guest/cottages.php" class="kb-btn-primary">
                <i class="bi bi-calendar2-plus" aria-hidden="true"></i> Reserve a Floating Cottage
              </a>
            </div>
          <?php endif; ?>
        </div>
      </div>

      <!-- Right: Recent Reservations -->
      <div class="col-lg-7">
        <div class="kb-card p-0 overflow-hidden h-100">
          <div class="kb-panel-head">
            <div>
              <span class="kb-eyebrow">Ledger</span>
              <h2 class="h6 mb-0">Recent Reservations</h2>
            </div>
            <a href="<?= e(BASE_URL) ?>/guest/reservations.php" class="kb-btn-outline">View All</a>
          </div>
          <div class="table-responsive">
            <table class="kb-table">
              <thead>
                <tr>
                  <th scope="col">Reference</th>
                  <th scope="col">Cottage</th>
                  <th scope="col">Dates</th>
                  <th scope="col">Total / Balance</th>
                  <th scope="col">Status</th>
                </tr>
              </thead>
              <tbody>
                <?php if (empty($recentReservations)): ?>
                  <tr>
                    <td colspan="5">
                      <div class="kb-empty">
                        <span class="kb-empty-icon"><i class="bi bi-calendar2-x" aria-hidden="true"></i></span>
                        <p class="kb-empty-title mb-1">No reservations yet</p>
                        <p class="kb-empty-hint mb-0">Your booking history appears here after your first floating cottage reservation.</p>
                      </div>
                    </td>
                  </tr>
                <?php else: ?>
                  <?php foreach ($recentReservations as $r): ?>
                    <tr>
                      <td><code><?= e($r['reference_code']) ?></code></td>
                      <td>
                        <div class="fw-semibold"><?= e($r['cottage_name']) ?></div>
                        <div class="small text-muted"><?= ($r['booking_type'] ?? 'overnight') === 'day_use' ? 'Day-Use' : 'Overnight' ?></div>
                      </td>
                      <td class="small kb-tabular"><?= formatDate($r['check_in'], 'M d') ?> – <?= formatDate($r['check_out'], 'M d, Y') ?></td>
                      <td class="kb-tabular small">
                        <div class="fw-semibold"><?= formatPrice((float)$r['total_amount']) ?></div>
                        <div class="text-muted">Bal: <?= formatPrice((float)$r['balance']) ?></div>
                      </td>
                      <td><?= statusBadge($r['status'], RESERVATION_STATUS_LABELS, RESERVATION_STATUS_COLORS) ?></td>
                    </tr>
                  <?php endforeach; ?>
                <?php endif; ?>
              </tbody>
            </table>
          </div>
        </div>
      </div>
    </div>
  </div>
</section>

<?php include __DIR__ . '/../includes/footer.php'; ?>
