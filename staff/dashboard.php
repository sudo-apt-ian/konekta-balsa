<?php
/**
 * ============================================================
 * WAVERESERVE — Staff / Lifeguard Instructor Dashboard
 * ============================================================
 * Operational console for Lifeguard Instructors & Staff showing
 * today's cottage check-ins, assigned training batches, active
 * trainees awaiting assessment, and unread client messages.
 * ============================================================
 */
require_once __DIR__ . '/../config/session.php';
require_once __DIR__ . '/../config/database.php';
require_once __DIR__ . '/../config/constants.php';
require_once __DIR__ . '/../includes/functions.php';
require_once __DIR__ . '/../includes/auth.php';

requireRole(ROLE_STAFF);

$user = currentUser();
$uid  = (int)$user['id'];
$db   = db();

expireStaleReservationHolds($db);

$todayCheckins = (int)$db->query("SELECT COUNT(*) FROM reservations WHERE check_in = CURDATE() AND status IN ('confirmed','checked_in')")->fetchColumn();
$pendingRes    = (int)$db->query("SELECT COUNT(*) FROM reservations WHERE status = 'pending'")->fetchColumn();

$stmtMyTraining = $db->prepare("SELECT COUNT(*) FROM training_schedules WHERE instructor_id = ? AND status IN ('upcoming','ongoing')");
$stmtMyTraining->execute([$uid]);
$myTrainingCount = (int)$stmtMyTraining->fetchColumn();

$stmtMyEnrollees = $db->prepare(
    "SELECT COUNT(*) FROM trainee_enrollments te
     JOIN training_schedules ts ON te.schedule_id = ts.id
     WHERE ts.instructor_id = ? AND te.status IN ('pending','approved','active')"
);
$stmtMyEnrollees->execute([$uid]);
$myEnrollees = (int)$stmtMyEnrollees->fetchColumn();

$msgCount = getUnreadMessageCount($uid);

$stmtSchedules = $db->prepare(
    "SELECT ts.*, tp.title AS program_title, tp.max_capacity
     FROM training_schedules ts
     JOIN training_programs tp ON ts.program_id = tp.id
     WHERE ts.instructor_id = ? AND ts.status IN ('upcoming','ongoing')
     ORDER BY ts.start_date ASC LIMIT 6"
);
$stmtSchedules->execute([$uid]);
$mySchedules = $stmtSchedules->fetchAll();

$stmtCheckins = $db->query(
    "SELECT r.*, u.first_name, u.last_name, c.name AS cottage_name
     FROM reservations r
     JOIN users u ON r.user_id = u.id
     JOIN cottages c ON r.cottage_id = c.id
     WHERE r.status IN ('confirmed','pending','checked_in')
     ORDER BY r.check_in ASC LIMIT 6"
);
$upcomingCheckins = $stmtCheckins->fetchAll();

$pageTitle = 'Staff & Instructor Dashboard — ' . APP_NAME;
include __DIR__ . '/../includes/header.php';
?>

<section class="kb-page-header">
  <div class="container">
    <div class="d-flex flex-wrap justify-content-between align-items-end gap-3">
      <div>
        <span class="kb-eyebrow kb-eyebrow-sand">Instructor &amp; Dockside Console</span>
        <h1 class="display-6 mb-1">Welcome, Instructor <?= e($user['first_name'] . ' ' . $user['last_name']) ?></h1>
        <p class="mb-0">Coordinate cottage check-ins, conduct lifeguard training batches, and grade trainee skill assessments.</p>
      </div>
      <div class="d-flex flex-wrap gap-2">
        <a href="<?= e(BASE_URL) ?>/staff/training.php" class="kb-btn-sand">
          <i class="bi bi-life-preserver" aria-hidden="true"></i> Lifeguard Training &amp; Grading
        </a>
        <a href="<?= e(BASE_URL) ?>/staff/reservations.php" class="btn btn-outline-light">
          Cottage Reservations
        </a>
        <a href="<?= e(BASE_URL) ?>/staff/messages.php" class="btn btn-outline-light"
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
    <!-- ═══════ PRIMARY KPI ROW — today's numbers lead ═══════ -->
    <div class="row g-3 mb-4">
      <div class="col-xl-4">
        <div class="kb-stat-box kb-stat--hero h-100<?= $todayCheckins === 0 ? ' is-quiet' : '' ?>">
          <div class="kb-stat-head">
            <div class="kb-stat-label">Today's Arrivals</div>
            <i class="bi bi-sunrise kb-stat-icon" aria-hidden="true"></i>
          </div>
          <div class="kb-stat-val"><?= $todayCheckins ?></div>
          <div class="kb-meta d-flex justify-content-between mt-2">
            <span><?= date('D, M j') ?></span>
            <span><?= $pendingRes ?> awaiting confirmation</span>
          </div>
        </div>
      </div>

      <div class="col-xl-8">
        <div class="row g-3 h-100">
          <div class="col-md-4 col-6">
            <div class="kb-stat-box<?= $pendingRes === 0 ? ' is-quiet' : '' ?>">
              <div class="kb-stat-head">
                <div class="kb-stat-label">Pending Bookings</div>
                <i class="bi bi-hourglass-split kb-stat-icon" aria-hidden="true"></i>
              </div>
              <div class="kb-stat-val"><?= $pendingRes ?></div>
              <div class="kb-meta mt-2">Desk review queue</div>
            </div>
          </div>

          <div class="col-md-4 col-6">
            <div class="kb-stat-box<?= $myTrainingCount === 0 ? ' is-quiet' : '' ?>">
              <div class="kb-stat-head">
                <div class="kb-stat-label">Assigned Cohorts</div>
                <i class="bi bi-people kb-stat-icon" aria-hidden="true"></i>
              </div>
              <div class="kb-stat-val"><?= $myTrainingCount ?></div>
              <div class="kb-meta mt-2">Upcoming or ongoing</div>
            </div>
          </div>

          <div class="col-md-4 col-6">
            <div class="kb-stat-box<?= $myEnrollees === 0 ? ' is-quiet' : '' ?>">
              <div class="kb-stat-head">
                <div class="kb-stat-label">Active Trainees</div>
                <i class="bi bi-person-badge kb-stat-icon" aria-hidden="true"></i>
              </div>
              <div class="kb-stat-val"><?= $myEnrollees ?></div>
              <div class="kb-meta mt-2">Across your batches</div>
            </div>
          </div>
        </div>
      </div>
    </div>

    <div class="row g-4">
      <div class="col-lg-6">
        <div class="kb-card p-0 overflow-hidden h-100">
          <div class="kb-panel-head">
            <div>
              <span class="kb-eyebrow">Dockside Desk</span>
              <h2 class="h6 mb-0">Upcoming &amp; Active Cottage Stays</h2>
            </div>
            <a href="<?= e(BASE_URL) ?>/staff/reservations.php" class="kb-btn-outline">Open Desk</a>
          </div>
          <div class="table-responsive">
            <table class="kb-table">
              <thead>
                <tr>
                  <th scope="col">Ref</th>
                  <th scope="col">Guest</th>
                  <th scope="col">Cottage</th>
                  <th scope="col">Check-In</th>
                  <th scope="col">Status</th>
                </tr>
              </thead>
              <tbody>
                <?php if (empty($upcomingCheckins)): ?>
                  <tr>
                    <td colspan="5">
                      <div class="kb-empty">
                        <span class="kb-empty-icon"><i class="bi bi-calendar2-x" aria-hidden="true"></i></span>
                        <p class="kb-empty-title mb-1">No upcoming check-ins</p>
                        <p class="kb-empty-hint mb-0">Confirmed stays appear here as soon as a guest books a balsa.</p>
                      </div>
                    </td>
                  </tr>
                <?php else: ?>
                  <?php foreach ($upcomingCheckins as $t): ?>
                    <tr>
                      <td><code><?= e($t['reference_code']) ?></code></td>
                      <td><?= e($t['first_name'] . ' ' . $t['last_name']) ?></td>
                      <td><?= e($t['cottage_name']) ?></td>
                      <td class="small kb-tabular"><?= formatDate($t['check_in']) ?></td>
                      <td><?= statusBadge($t['status'], RESERVATION_STATUS_LABELS, RESERVATION_STATUS_COLORS) ?></td>
                    </tr>
                  <?php endforeach; ?>
                <?php endif; ?>
              </tbody>
            </table>
          </div>
        </div>
      </div>

      <div class="col-lg-6">
        <div class="kb-card p-0 overflow-hidden h-100">
          <div class="kb-panel-head">
            <div>
              <span class="kb-eyebrow">Lifeguard School</span>
              <h2 class="h6 mb-0">My Assigned Training Batches</h2>
            </div>
            <a href="<?= e(BASE_URL) ?>/staff/training.php" class="kb-btn-outline">Grade Trainees</a>
          </div>
          <div class="table-responsive">
            <table class="kb-table">
              <thead>
                <tr>
                  <th scope="col">Program &amp; Batch</th>
                  <th scope="col">Dates</th>
                  <th scope="col">Enrolled</th>
                  <th scope="col">Status</th>
                </tr>
              </thead>
              <tbody>
                <?php if (empty($mySchedules)): ?>
                  <tr>
                    <td colspan="4">
                      <div class="kb-empty">
                        <span class="kb-empty-icon"><i class="bi bi-mortarboard" aria-hidden="true"></i></span>
                        <p class="kb-empty-title mb-1">No batches assigned</p>
                        <p class="kb-empty-hint mb-0">The admin assigns instructors to a cohort before it appears here.</p>
                      </div>
                    </td>
                  </tr>
                <?php else: ?>
                  <?php foreach ($mySchedules as $s):
                    $cap = (int)($s['capacity'] ?: $s['max_capacity']);
                    $liveCnt = getScheduleEnrolledCount((int)$s['id'], $db);
                  ?>
                    <tr>
                      <td>
                        <div class="fw-semibold"><?= e($s['program_title']) ?></div>
                        <div class="small text-muted"><code><?= e($s['batch_code'] ?? '') ?></code></div>
                      </td>
                      <td class="small kb-tabular"><?= formatDate($s['start_date'], 'M d') ?> – <?= formatDate($s['end_date'], 'M d, Y') ?></td>
                      <td class="kb-tabular"><?= $liveCnt ?> / <?= $cap ?></td>
                      <td><span class="kb-badge kb-badge-info"><?= e(ucfirst($s['status'])) ?></span></td>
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
