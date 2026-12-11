<?php
/**
 * ============================================================
 * WAVERESERVE — Trainee Enrollments & Cohort Application (Module 8)
 * ============================================================
 * Allows Lifeguard Trainees to apply to upcoming training batches
 * with atomic `FOR UPDATE` capacity enforcement, view skill
 * assessments, submit tuition payments, and open certificates.
 * ============================================================
 */
require_once __DIR__ . '/../config/session.php';
require_once __DIR__ . '/../config/database.php';
require_once __DIR__ . '/../config/constants.php';
require_once __DIR__ . '/../includes/functions.php';
require_once __DIR__ . '/../includes/auth.php';

requireRole(ROLE_TRAINEE);

$user   = currentUser();
$userId = (int)$user['id'];
$db     = db();

// ── Handle Trainee Batch Application ─────────────────────────
if (($_SERVER['REQUEST_METHOD'] ?? 'GET') === 'POST') {
    requireCsrf();
    $action = $_POST['action'] ?? '';

    if ($action === 'enroll_schedule') {
        $scheduleId = (int)($_POST['schedule_id'] ?? 0);

        if ($scheduleId <= 0) {
            setFlash('danger', 'Please select a valid training batch schedule.');
        } else {
            try {
                $db->beginTransaction();

                // Lock schedule row to enforce capacity strictly
                $stmtSched = $db->prepare(
                    "SELECT ts.*, tp.title AS program_title, tp.max_capacity AS program_capacity, tp.fee
                     FROM training_schedules ts
                     JOIN training_programs tp ON tp.id = ts.program_id
                     WHERE ts.id = ? FOR UPDATE"
                );
                $stmtSched->execute([$scheduleId]);
                $sched = $stmtSched->fetch();

                if (!$sched || !in_array($sched['status'], ['upcoming', 'ongoing'], true)) {
                    $db->rollBack();
                    setFlash('warning', 'This training cohort is no longer open for enrollment.');
                } else {
                    // Check duplicate enrollment
                    $stmtDup = $db->prepare('SELECT id FROM trainee_enrollments WHERE user_id = ? AND schedule_id = ? LIMIT 1');
                    $stmtDup->execute([$userId, $scheduleId]);
                    if ($stmtDup->fetch()) {
                        $db->rollBack();
                        setFlash('warning', 'You are already enrolled in batch ' . $sched['batch_code'] . '.');
                    } elseif (!hasTrainingSlots($scheduleId)) {
                        $db->rollBack();
                        setFlash('danger', 'Batch ' . $sched['batch_code'] . ' has reached its maximum class capacity.');
                    } else {
                        $refCode = generateEnrollmentCode();
                        $stmtIns = $db->prepare(
                            "INSERT INTO trainee_enrollments
                             (reference_code, user_id, schedule_id, enrollment_date, status, payment_status, amount_paid)
                             VALUES (?, ?, ?, CURDATE(), 'pending', 'unpaid', 0.00)"
                        );
                        $stmtIns->execute([$refCode, $userId, $scheduleId]);
                        $newEnrollId = (int)$db->lastInsertId();

                        syncScheduleEnrolledCount($scheduleId, $db);

                        createNotification(
                            $userId,
                            NOTIF_TRAINING,
                            'Enrollment Application Received (' . $refCode . ')',
                            'Your enrollment for ' . $sched['program_title'] . ' (' . $sched['batch_code'] . ') is pending instructor review.',
                            BASE_URL . '/trainee/enrollments.php'
                        );

                        logActivity($userId, 'trainee_enroll_schedule', 'trainee_enrollments', $newEnrollId, null, [
                            'reference_code' => $refCode,
                            'schedule_id'    => $scheduleId,
                        ]);

                        $db->commit();
                        setFlash('success', "Enrollment {$refCode} submitted for {$sched['program_title']} ({$sched['batch_code']})!");
                    }
                }
            } catch (Throwable $e) {
                if ($db->inTransaction()) {
                    $db->rollBack();
                }
                error_log('Trainee enrollment error: ' . $e->getMessage());
                setFlash('danger', 'Could not complete enrollment. Please try again.');
            }
        }
        redirect(BASE_URL . '/trainee/enrollments.php');
    }
}

// Fetch trainee's enrollments
$stmtMy = $db->prepare(
    "SELECT te.*, ts.batch_code, ts.start_date, ts.end_date, ts.schedule_time, ts.location,
            tp.title AS program_title, tp.fee, tp.certification_type,
            c.certificate_number
     FROM trainee_enrollments te
     JOIN training_schedules ts ON ts.id = te.schedule_id
     JOIN training_programs tp ON tp.id = ts.program_id
     LEFT JOIN certificates c ON c.enrollment_id = te.id
     WHERE te.user_id = ?
     ORDER BY te.created_at DESC"
);
$stmtMy->execute([$userId]);
$myEnrollments = $stmtMy->fetchAll();

$enrolledScheduleIds = array_map(static fn($r) => (int)$r['schedule_id'], $myEnrollments);

// Map enrollment_id => assessments
$myAssessments = [];
if (!empty($myEnrollments)) {
    $eIds = array_map(static fn($r) => (int)$r['id'], $myEnrollments);
    $ph   = implode(',', array_fill(0, count($eIds), '?'));
    $stmtAss = $db->prepare("SELECT * FROM enrollment_assessments WHERE enrollment_id IN ({$ph}) ORDER BY assessed_at ASC");
    $stmtAss->execute($eIds);
    while ($row = $stmtAss->fetch()) {
        $myAssessments[(int)$row['enrollment_id']][] = $row;
    }
}

// Fetch open schedules for enrollment
$openSchedules = $db->query(
    "SELECT ts.*, tp.title AS program_title, tp.fee, tp.duration_weeks,
            tp.max_capacity AS program_capacity, tp.requirements, tp.certification_type,
            u.first_name AS inst_first, u.last_name AS inst_last
     FROM training_schedules ts
     JOIN training_programs tp ON tp.id = ts.program_id
     LEFT JOIN users u ON u.id = ts.instructor_id
     WHERE tp.is_active = 1 AND ts.status IN ('upcoming', 'ongoing')
     ORDER BY ts.start_date ASC"
)->fetchAll();

// Map schedule_id => day-by-day training sessions
$sessionsBySchedule = [];
$allSchedIds = array_values(array_unique(array_merge(
    $enrolledScheduleIds,
    array_map(static fn($s) => (int)$s['id'], $openSchedules)
)));
if (!empty($allSchedIds)) {
    try {
        $phS = implode(',', array_fill(0, count($allSchedIds), '?'));
        $stmtTS = $db->prepare(
            "SELECT * FROM training_sessions
             WHERE schedule_id IN ({$phS})
             ORDER BY session_date ASC, session_number ASC"
        );
        $stmtTS->execute($allSchedIds);
        while ($row = $stmtTS->fetch()) {
            $sessionsBySchedule[(int)$row['schedule_id']][] = $row;
        }
    } catch (Throwable $e) {
        $sessionsBySchedule = [];
    }
}

$preselectScheduleId = isset($_GET['schedule_id']) ? (int)$_GET['schedule_id'] : 0;

$pageTitle = 'My Lifeguard Enrollments — ' . APP_NAME;
include __DIR__ . '/../includes/header.php';
?>

<section class="kb-page-header">
  <div class="container">
    <div class="d-flex flex-wrap justify-content-between align-items-end gap-3">
      <div>
        <span class="kb-eyebrow kb-eyebrow-sand">Lifeguard Academy</span>
        <h1 class="display-6 mb-1 text-white">My Training Enrollments &amp; Cohorts</h1>
        <p class="mb-0">Enroll in open-water lifeguard batches, track practical assessment scores, and download completion certificates.</p>
      </div>
      <div class="d-flex gap-2">
        <a href="<?= e(BASE_URL) ?>/trainee/dashboard.php" class="btn btn-outline-light">Trainee Dashboard</a>
        <a href="<?= e(BASE_URL) ?>/guest/messages.php" class="kb-btn-sand"><i class="bi bi-chat-dots"></i> Message Instructor</a>
      </div>
    </div>
  </div>
</section>

<section class="kb-section">
  <div class="container">
    <div class="row g-4">
      <!-- Left: My Active & Past Enrollments -->
      <div class="col-lg-7">
        <span class="kb-eyebrow">Academic &amp; Practical Record</span>
        <h2 class="h4 mb-3">My Enrolled Batches (<?= count($myEnrollments) ?>)</h2>

        <?php if (empty($myEnrollments)): ?>
          <div class="kb-card p-5 text-center text-muted">
            You have not enrolled in any lifeguard training cohorts yet. Select an open batch on the right to apply.
          </div>
        <?php else: ?>
          <div class="d-flex flex-column gap-3">
            <?php foreach ($myEnrollments as $en):
              $eId = (int)$en['id'];
              $ass = $myAssessments[$eId] ?? [];
              $balance = max(0, round((float)$en['fee'] - (float)$en['amount_paid'], 2));
            ?>
              <article class="kb-card p-4">
                <div class="d-flex flex-wrap justify-content-between align-items-start gap-2 mb-2">
                  <div>
                    <code><?= e($en['reference_code']) ?></code> · Batch <code><?= e($en['batch_code']) ?></code>
                    <h3 class="h5 mb-0 mt-1"><?= e($en['program_title']) ?></h3>
                    <div class="small text-muted"><?= e($en['certification_type'] ?: '') ?></div>
                  </div>
                  <div class="text-end">
                    <?= statusBadge($en['status'], ENROLLMENT_STATUSES, ENROLLMENT_STATUS_COLORS) ?>
                    <?php if ($en['final_grade'] !== null): ?>
                      <div class="small fw-bold mt-1 kb-tabular">Final Grade: <?= number_format((float)$en['final_grade'], 1) ?>%</div>
                    <?php endif; ?>
                  </div>
                </div>

                <div class="small kb-tabular mb-2">
                  <i class="bi bi-calendar3 me-1"></i> <?= formatDate($en['start_date']) ?> – <?= formatDate($en['end_date']) ?>
                  · <?= e($en['schedule_time'] ?: 'TBA') ?> · <?= e($en['location'] ?: 'Lagoon Deck') ?>
                </div>

                <?php $enSessions = $sessionsBySchedule[(int)$en['schedule_id']] ?? []; ?>
                <?php if (!empty($enSessions)): ?>
                  <details class="kb-faq mb-3" open>
                    <summary>Training Session Schedule (<?= count($enSessions) ?> sessions)</summary>
                    <div class="kb-faq-body pt-1">
                      <?php foreach ($enSessions as $tsItem): ?>
                        <div class="d-flex justify-content-between align-items-start gap-2 py-2 border-bottom small">
                          <div>
                            <div class="fw-semibold kb-text-navy">Day <?= (int)$tsItem['session_number'] ?>: <?= e($tsItem['topic']) ?></div>
                            <div class="text-muted"><?= e($tsItem['location'] ?: '') ?><?= !empty($tsItem['notes']) ? ' · ' . e($tsItem['notes']) : '' ?></div>
                          </div>
                          <div class="text-end text-nowrap kb-tabular">
                            <div class="fw-semibold"><?= formatDate($tsItem['session_date'], 'M d') ?></div>
                            <div class="text-muted"><?= e($tsItem['start_time']) ?>–<?= e($tsItem['end_time']) ?></div>
                          </div>
                        </div>
                      <?php endforeach; ?>
                    </div>
                  </details>
                <?php endif; ?>

                <?php if (!empty($ass)): ?>
                  <div class="p-2 kb-inset mb-3">
                    <div class="small fw-semibold mb-1">Practical &amp; Written Skill Assessments:</div>
                    <?php foreach ($ass as $a): ?>
                      <div class="small d-flex justify-content-between">
                        <span><?= e($a['skill_area']) ?></span>
                        <span class="kb-tabular fw-semibold"><?= number_format((float)$a['score'], 0) ?>/<?= number_format((float)$a['max_score'], 0) ?></span>
                      </div>
                    <?php endforeach; ?>
                  </div>
                <?php endif; ?>

                <div class="d-flex flex-wrap justify-content-between align-items-center pt-2 border-top small">
                  <div class="kb-tabular">
                    Tuition Paid: <strong class="text-success"><?= formatPrice((float)$en['amount_paid']) ?></strong> / <?= formatPrice((float)$en['fee']) ?>
                  </div>
                  <div class="d-flex gap-2">
                    <?php if ($balance > 0 && !in_array($en['status'], ['rejected', 'dropped'], true)): ?>
                      <a href="<?= e(BASE_URL) ?>/account/pay.php?type=enrollment&amp;id=<?= $eId ?>" class="kb-btn-primary btn-sm py-1 px-2">
                        <i class="bi bi-credit-card"></i> Pay Tuition (<?= formatPrice($balance) ?>)
                      </a>
                    <?php endif; ?>
                    <?php if (!empty($en['certificate_number']) || (int)$en['certificate_issued'] === 1): ?>
                      <a href="<?= e(BASE_URL) ?>/trainee/certificate.php?enrollment_id=<?= $eId ?>" target="_blank" class="kb-btn-sand btn-sm py-1 px-2">
                        <i class="bi bi-award"></i> Official Certificate
                      </a>
                    <?php endif; ?>
                  </div>
                </div>
              </article>
            <?php endforeach; ?>
          </div>
        <?php endif; ?>
      </div>

      <!-- Right: Open Training Batches -->
      <div class="col-lg-5">
        <span class="kb-eyebrow">Open Cohorts</span>
        <h2 class="h4 mb-3">Available Training Schedules</h2>

        <div class="d-flex flex-column gap-3">
          <?php foreach ($openSchedules as $s):
            $sId = (int)$s['id'];
            $cap = (int)($s['capacity'] ?: $s['program_capacity']);
            $liveCnt = getScheduleEnrolledCount($sId, $db);
            $slotsLeft = max(0, $cap - $liveCnt);
            $alreadyIn = in_array($sId, $enrolledScheduleIds, true);
          ?>
            <div class="kb-card p-3 <?= $preselectScheduleId === $sId ? 'border-dark' : '' ?>">
              <div class="d-flex justify-content-between align-items-start mb-1">
                <div>
                  <code><?= e($s['batch_code']) ?></code>
                  <h3 class="h6 mb-0 mt-1"><?= e($s['program_title']) ?></h3>
                </div>
                <span class="kb-badge <?= $slotsLeft > 0 ? 'kb-badge-success' : 'kb-badge-danger' ?> kb-tabular">
                  <?= $slotsLeft ?> / <?= $cap ?> slots open
                </span>
              </div>
              <div class="small text-muted mb-2">
                <?= formatDate($s['start_date'], 'M d') ?> – <?= formatDate($s['end_date'], 'M d, Y') ?> · Instructor <?= e(trim(($s['inst_first'] ?? '') . ' ' . ($s['inst_last'] ?? ''))) ?>
              </div>
              <?php $openSess = $sessionsBySchedule[$sId] ?? []; ?>
              <?php if (!empty($openSess)): ?>
                <details class="kb-faq mb-2">
                  <summary>View <?= count($openSess) ?>-Day Training Schedule</summary>
                  <div class="kb-faq-body pt-1">
                    <?php foreach ($openSess as $os): ?>
                      <div class="py-1 border-bottom small">
                        <div class="d-flex justify-content-between gap-2">
                          <span class="fw-semibold kb-text-navy">Day <?= (int)$os['session_number'] ?> · <?= formatDate($os['session_date'], 'M d') ?></span>
                          <span class="text-muted kb-tabular"><?= e($os['start_time']) ?>–<?= e($os['end_time']) ?></span>
                        </div>
                        <div class="text-muted"><?= e($os['topic']) ?></div>
                      </div>
                    <?php endforeach; ?>
                  </div>
                </details>
              <?php endif; ?>
              <div class="d-flex justify-content-between align-items-center pt-2 border-top">
                <span class="fw-bold kb-tabular"><?= formatPrice((float)$s['fee']) ?></span>
                <?php if ($alreadyIn): ?>
                  <span class="kb-badge kb-badge-info">Already Reserved</span>
                <?php elseif ($slotsLeft <= 0): ?>
                  <span class="kb-badge kb-badge-secondary">Batch Full</span>
                <?php else: ?>
                  <form method="POST" action="<?= e(BASE_URL) ?>/trainee/enrollments.php" class="m-0">
                    <?= csrfField() ?>
                    <input type="hidden" name="action" value="enroll_schedule" />
                    <input type="hidden" name="schedule_id" value="<?= $sId ?>" />
                    <button type="submit" class="kb-btn-primary btn-sm py-1 px-3">
                      Reserve Training Slot
                    </button>
                  </form>
                <?php endif; ?>
              </div>
            </div>
          <?php endforeach; ?>
        </div>
      </div>
    </div>
  </div>
</section>

<?php include __DIR__ . '/../includes/footer.php'; ?>
