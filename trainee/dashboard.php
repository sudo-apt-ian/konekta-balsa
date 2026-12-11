<?php
/**
 * ============================================================
 * WAVERESERVE — Lifeguard Trainee Dashboard ("Lagoon Editorial")
 * ============================================================
 */
require_once __DIR__ . '/../config/session.php';
require_once __DIR__ . '/../config/database.php';
require_once __DIR__ . '/../config/constants.php';
require_once __DIR__ . '/../includes/functions.php';
require_once __DIR__ . '/../includes/auth.php';

requireRole(ROLE_TRAINEE);

$user = currentUser();
$uid  = (int)$user['id'];
$db   = db();

$stmtEnroll = $db->prepare(
    "SELECT te.*, ts.batch_code, ts.start_date, ts.end_date, ts.schedule_time, ts.location,
            tp.title AS program_title, tp.fee, tp.certification_type,
            c.certificate_number
     FROM trainee_enrollments te
     JOIN training_schedules ts ON te.schedule_id = ts.id
     JOIN training_programs tp ON ts.program_id = tp.id
     LEFT JOIN certificates c ON c.enrollment_id = te.id
     WHERE te.user_id = ?
     ORDER BY ts.start_date DESC"
);
$stmtEnroll->execute([$uid]);
$enrollments = $stmtEnroll->fetchAll();

$activeCount    = 0;
$completedCount = 0;
$certCount      = 0;
foreach ($enrollments as $e) {
    if (in_array($e['status'], ['active', 'approved'], true)) $activeCount++;
    if ($e['status'] === 'completed') $completedCount++;
    if (!empty($e['certificate_number']) || (int)$e['certificate_issued'] === 1) $certCount++;
}

$notifCount = getUnreadNotificationCount($uid);

// Fetch upcoming day-by-day training sessions (prioritize enrolled batches; else show open batches)
$enrolledScheduleIds = array_map(static fn($e) => (int)$e['schedule_id'], $enrollments);
$upcomingSessions = [];
$showingEnrolledSessions = false;
try {
    if (!empty($enrolledScheduleIds)) {
        $ph = implode(',', array_fill(0, count($enrolledScheduleIds), '?'));
        $stmtSess = $db->prepare(
            "SELECT tss.*, ts.batch_code, tp.title AS program_title
             FROM training_sessions tss
             JOIN training_schedules ts ON ts.id = tss.schedule_id
             JOIN training_programs tp ON tp.id = ts.program_id
             WHERE tss.schedule_id IN ({$ph})
             ORDER BY tss.session_date ASC, tss.session_number ASC
             LIMIT 10"
        );
        $stmtSess->execute($enrolledScheduleIds);
        $upcomingSessions = $stmtSess->fetchAll();
        $showingEnrolledSessions = !empty($upcomingSessions);
    }
    if (empty($upcomingSessions)) {
        $upcomingSessions = $db->query(
            "SELECT tss.*, ts.batch_code, tp.title AS program_title
             FROM training_sessions tss
             JOIN training_schedules ts ON ts.id = tss.schedule_id
             JOIN training_programs tp ON tp.id = ts.program_id
             WHERE ts.status IN ('upcoming', 'ongoing') AND tp.is_active = 1
             ORDER BY tss.session_date ASC, tss.session_number ASC
             LIMIT 8"
        )->fetchAll();
    }
} catch (Throwable $e) {
    // training_sessions table not migrated yet — degrade gracefully
    $upcomingSessions = [];
}

$focusLabels = [
    'orientation' => ['Orientation', 'kb-badge-info'],
    'practical'   => ['Practical Drill', 'kb-badge-success'],
    'lecture'     => ['BLS / Classroom', 'kb-badge-warning'],
    'assessment'  => ['Final Assessment', 'kb-badge-danger'],
];

$pageTitle = 'Lifeguard Trainee Dashboard — ' . APP_NAME;
include __DIR__ . '/../includes/header.php';
?>

<section class="kb-page-header">
  <div class="container">
    <div class="d-flex flex-wrap justify-content-between align-items-end gap-3">
      <div>
        <span class="kb-eyebrow kb-eyebrow-sand">Lifeguard Schooling Portal</span>
        <h1 class="display-6 mb-1">Welcome, Trainee <?= e($user['first_name'] . ' ' . $user['last_name']) ?></h1>
        <p class="mb-0">Track your open-water rescue training cohorts, practical swim assessments, and official certifications.</p>
      </div>
      <div class="d-flex flex-wrap gap-2">
        <a href="<?= e(BASE_URL) ?>/trainee/enrollments.php" class="kb-btn-sand">
          <i class="bi bi-life-preserver" aria-hidden="true"></i> Enrollments &amp; Batches
        </a>
        <a href="<?= e(BASE_URL) ?>/guest/profile.php" class="btn btn-outline-light">
          Medical &amp; Swim Profile
        </a>
      </div>
    </div>
  </div>
</section>

<section class="kb-section">
  <div class="container">
    <!-- ═══════ PRIMARY KPI ROW — certification leads ═══════ -->
    <div class="row g-3 mb-4">
      <div class="col-xl-4">
        <div class="kb-stat-box kb-stat--hero h-100<?= $certCount === 0 ? ' is-quiet' : '' ?>">
          <div class="kb-stat-head">
            <div class="kb-stat-label">Certificates Issued</div>
            <i class="bi bi-award kb-stat-icon" aria-hidden="true"></i>
          </div>
          <div class="kb-stat-val"><?= $certCount ?><span class="kb-stat-fraction"> / <?= $completedCount ?> completed</span></div>
          <div class="kb-meta d-flex justify-content-between mt-2">
            <span><?= $activeCount ?> cohort<?= $activeCount === 1 ? '' : 's' ?> in progress</span>
            <span><?= count($enrollments) ?> total</span>
          </div>
        </div>
      </div>

      <div class="col-xl-8">
        <div class="row g-3 h-100">
          <div class="col-md-4 col-6">
            <div class="kb-stat-box<?= count($enrollments) === 0 ? ' is-quiet' : '' ?>">
              <div class="kb-stat-head">
                <div class="kb-stat-label">Total Enrollments</div>
                <i class="bi bi-journal-bookmark kb-stat-icon" aria-hidden="true"></i>
              </div>
              <div class="kb-stat-val"><?= count($enrollments) ?></div>
              <div class="kb-meta mt-2">All cohorts applied to</div>
            </div>
          </div>

          <div class="col-md-4 col-6">
            <div class="kb-stat-box<?= $activeCount === 0 ? ' is-quiet' : '' ?>">
              <div class="kb-stat-head">
                <div class="kb-stat-label">Active / Approved</div>
                <i class="bi bi-activity kb-stat-icon" aria-hidden="true"></i>
              </div>
              <div class="kb-stat-val"><?= $activeCount ?></div>
              <div class="kb-meta mt-2">Currently training</div>
            </div>
          </div>

          <div class="col-md-4 col-6">
            <div class="kb-stat-box<?= $completedCount === 0 ? ' is-quiet' : '' ?>">
              <div class="kb-stat-head">
                <div class="kb-stat-label">Completed Tracks</div>
                <i class="bi bi-check2-circle kb-stat-icon" aria-hidden="true"></i>
              </div>
              <div class="kb-stat-val"><?= $completedCount ?></div>
              <div class="kb-meta mt-2">Assessments passed</div>
            </div>
          </div>
        </div>
      </div>
    </div>

    <!-- ═══════ DAY-BY-DAY TRAINING SESSION TIMETABLE ═══════ -->
    <div class="kb-card p-0 overflow-hidden mb-4">
      <div class="kb-panel-head">
        <div>
          <span class="kb-eyebrow">Session Timetable</span>
          <h2 class="h6 mb-0">
            <?= $showingEnrolledSessions ? 'My Scheduled Training Sessions' : 'Upcoming Lifeguard Training Sessions' ?>
          </h2>
        </div>
        <a href="<?= e(BASE_URL) ?>/trainee/enrollments.php" class="kb-btn-primary btn-sm py-1 px-3">
          <i class="bi bi-calendar-plus" aria-hidden="true"></i> Reserve Training Slot
        </a>
      </div>
      <?php if (empty($upcomingSessions)): ?>
        <div class="kb-empty py-4">
          <span class="kb-empty-icon"><i class="bi bi-calendar3" aria-hidden="true"></i></span>
          <p class="kb-empty-title mb-1">No training sessions scheduled yet</p>
          <p class="kb-empty-hint mb-0">Check back soon or view open batches to reserve your lifeguard training slot.</p>
        </div>
      <?php else: ?>
        <div class="p-3 d-flex flex-column gap-2">
          <?php foreach ($upcomingSessions as $sess):
            $sDate = new DateTimeImmutable((string)$sess['session_date']);
            [$fLabel, $fClass] = $focusLabels[$sess['focus_type'] ?? 'practical'] ?? ['Session', 'kb-badge-secondary'];
            $isMyBatch = in_array((int)$sess['schedule_id'], $enrolledScheduleIds, true);
          ?>
            <div class="kb-session-row">
              <div class="kb-session-date kb-tabular">
                <div class="kb-session-month"><?= e($sDate->format('M')) ?></div>
                <div class="kb-session-day"><?= e($sDate->format('d')) ?></div>
              </div>
              <div class="flex-grow-1 min-w-0">
                <div class="d-flex flex-wrap align-items-center gap-2 mb-1">
                  <span class="kb-badge <?= e($fClass) ?>">Day <?= (int)$sess['session_number'] ?> · <?= e($fLabel) ?></span>
                  <code class="small"><?= e($sess['batch_code']) ?></code>
                  <span class="small text-muted"><?= e($sess['program_title']) ?></span>
                </div>
                <div class="fw-semibold kb-text-navy"><?= e($sess['topic']) ?></div>
                <div class="small text-muted mt-1 d-flex flex-wrap gap-3">
                  <span class="kb-tabular"><i class="bi bi-clock me-1" aria-hidden="true"></i><?= e($sess['start_time']) ?> – <?= e($sess['end_time']) ?></span>
                  <?php if (!empty($sess['location'])): ?>
                    <span><i class="bi bi-geo-alt me-1" aria-hidden="true"></i><?= e($sess['location']) ?></span>
                  <?php endif; ?>
                </div>
                <?php if (!empty($sess['notes'])): ?>
                  <div class="small text-muted mt-1"><i class="bi bi-info-circle me-1" aria-hidden="true"></i><?= e($sess['notes']) ?></div>
                <?php endif; ?>
              </div>
              <div class="flex-shrink-0">
                <?php if ($isMyBatch): ?>
                  <span class="kb-badge kb-badge-success"><i class="bi bi-check2 me-1" aria-hidden="true"></i>Reserved</span>
                <?php else: ?>
                  <a href="<?= e(BASE_URL) ?>/trainee/enrollments.php?schedule_id=<?= (int)$sess['schedule_id'] ?>" class="kb-btn-outline btn-sm py-1 px-2">
                    Reserve Batch
                  </a>
                <?php endif; ?>
              </div>
            </div>
          <?php endforeach; ?>
        </div>
      <?php endif; ?>
    </div>

    <div class="kb-card p-0 overflow-hidden">
      <div class="kb-panel-head">
        <div>
          <span class="kb-eyebrow">Training Record</span>
          <h2 class="h6 mb-0">My Lifeguard Training Cohorts</h2>
        </div>
        <a href="<?= e(BASE_URL) ?>/trainee/enrollments.php" class="kb-btn-outline">Manage &amp; Apply</a>
      </div>
      <div class="table-responsive">
        <table class="kb-table">
          <thead>
            <tr>
              <th scope="col">Reference &amp; Batch</th>
              <th scope="col">Program</th>
              <th scope="col">Schedule</th>
              <th scope="col">Grade</th>
              <th scope="col">Status</th>
              <th scope="col" class="text-end">Action</th>
            </tr>
          </thead>
          <tbody>
            <?php if (empty($enrollments)): ?>
              <tr>
                <td colspan="6">
                  <div class="kb-empty">
                    <span class="kb-empty-icon"><i class="bi bi-mortarboard" aria-hidden="true"></i></span>
                    <p class="kb-empty-title mb-1">No enrollments yet</p>
                    <p class="kb-empty-hint mb-3">Apply to an open cohort to start your lifeguard certification.</p>
                    <a href="<?= e(BASE_URL) ?>/trainee/enrollments.php" class="kb-btn-primary">Browse open cohorts</a>
                  </div>
                </td>
              </tr>
            <?php else: ?>
              <?php foreach ($enrollments as $en): ?>
                <tr>
                  <td>
                    <div><code><?= e($en['reference_code']) ?></code></div>
                    <div class="small text-muted">Batch <code><?= e($en['batch_code']) ?></code></div>
                  </td>
                  <td>
                    <div class="fw-semibold"><?= e($en['program_title']) ?></div>
                    <div class="small text-muted"><?= e($en['certification_type'] ?? '') ?></div>
                  </td>
                  <td class="small kb-tabular"><?= formatDate($en['start_date'], 'M d') ?> – <?= formatDate($en['end_date'], 'M d, Y') ?></td>
                  <td class="kb-tabular fw-semibold"><?= $en['final_grade'] !== null ? number_format((float)$en['final_grade'], 1) . '%' : '—' ?></td>
                  <td><?= statusBadge($en['status'], ENROLLMENT_STATUSES, ENROLLMENT_STATUS_COLORS) ?></td>
                  <td class="text-end">
                    <?php if (!empty($en['certificate_number']) || (int)$en['certificate_issued'] === 1): ?>
                      <a href="<?= e(BASE_URL) ?>/trainee/certificate.php?enrollment_id=<?= (int)$en['id'] ?>" target="_blank" rel="noopener" class="kb-btn-sand">
                        <i class="bi bi-award" aria-hidden="true"></i> Certificate
                        <span class="visually-hidden">(opens in a new tab)</span>
                      </a>
                    <?php else: ?>
                      <a href="<?= e(BASE_URL) ?>/trainee/enrollments.php" class="kb-btn-outline">Details</a>
                    <?php endif; ?>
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
