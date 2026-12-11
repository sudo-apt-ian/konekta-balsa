<?php
/**
 * ============================================================
 * WAVERESERVE — Staff Lifeguard Training & Grading (Module 8)
 * ============================================================
 * Allows Lifeguard Instructors to view cohorts, update trainee
 * enrollment progress, and log practical/written assessments.
 * ============================================================
 */
require_once __DIR__ . '/../config/session.php';
require_once __DIR__ . '/../config/database.php';
require_once __DIR__ . '/../config/constants.php';
require_once __DIR__ . '/../includes/functions.php';
require_once __DIR__ . '/../includes/auth.php';

requireRole([ROLE_STAFF, ROLE_ADMIN]);

$user    = currentUser();
$staffId = (int)$user['id'];
$db      = db();

if (($_SERVER['REQUEST_METHOD'] ?? 'GET') === 'POST') {
    requireCsrf();
    $action = $_POST['action'] ?? '';

    if ($action === 'record_assessment') {
        $enrollId  = (int)($_POST['enrollment_id'] ?? 0);
        $skillArea = trim($_POST['skill_area'] ?? '');
        $score     = (float)($_POST['score'] ?? 0);
        $maxScore  = max(1, (float)($_POST['max_score'] ?? 100));
        $passed    = ($score / $maxScore) >= 0.75 ? 1 : 0;
        $remarks   = trim($_POST['remarks'] ?? '');

        if ($enrollId > 0 && $skillArea !== '') {
            $db->prepare(
                'INSERT INTO enrollment_assessments (enrollment_id, skill_area, score, max_score, passed, remarks, assessed_by)
                 VALUES (?, ?, ?, ?, ?, ?, ?)'
            )->execute([$enrollId, $skillArea, $score, $maxScore, $passed, $remarks ?: null, $staffId]);

            $stmtAvg = $db->prepare('SELECT AVG((score / max_score) * 100) FROM enrollment_assessments WHERE enrollment_id = ?');
            $stmtAvg->execute([$enrollId]);
            $avgGrade = round((float)$stmtAvg->fetchColumn(), 2);

            $db->prepare('UPDATE trainee_enrollments SET final_grade = ? WHERE id = ?')->execute([$avgGrade, $enrollId]);
            logActivity($staffId, 'staff_record_assessment', 'enrollment_assessments', $enrollId, null, [
                'skill_area' => $skillArea,
                'score'      => $score,
            ]);
            setFlash('success', "Logged assessment '{$skillArea}' ({$score}/{$maxScore}).");
        }
        redirect(BASE_URL . '/staff/training.php');
    }

    if ($action === 'update_trainee_status') {
        $enrollId = (int)($_POST['enrollment_id'] ?? 0);
        $status   = $_POST['status'] ?? 'active';
        $notes    = trim($_POST['progress_notes'] ?? '');

        if (in_array($status, ['approved', 'active', 'completed', 'dropped'], true)) {
            $completedAt = $status === 'completed' ? date('Y-m-d') : null;
            $db->prepare(
                'UPDATE trainee_enrollments
                 SET status = ?, progress_notes = COALESCE(?, progress_notes), completed_at = COALESCE(?, completed_at)
                 WHERE id = ?'
            )->execute([$status, $notes ?: null, $completedAt, $enrollId]);
            logActivity($staffId, 'staff_update_enrollment', 'trainee_enrollments', $enrollId, null, ['status' => $status]);
            setFlash('success', 'Updated trainee status.');
        }
        redirect(BASE_URL . '/staff/training.php');
    }
}

$schedules = $db->query(
    'SELECT ts.*, tp.title AS program_title, tp.max_capacity AS program_capacity,
            u.first_name AS inst_first, u.last_name AS inst_last
     FROM training_schedules ts
     JOIN training_programs tp ON tp.id = ts.program_id
     LEFT JOIN users u ON u.id = ts.instructor_id
     ORDER BY ts.start_date DESC'
)->fetchAll();

$enrollments = $db->query(
    'SELECT te.*, u.first_name, u.last_name, u.email, ts.batch_code, tp.title AS program_title
     FROM trainee_enrollments te
     JOIN users u ON u.id = te.user_id
     JOIN training_schedules ts ON ts.id = te.schedule_id
     JOIN training_programs tp ON tp.id = ts.program_id
     ORDER BY te.created_at DESC'
)->fetchAll();

$assessmentsByEnrollment = [];
$stmtAss = $db->query('SELECT * FROM enrollment_assessments ORDER BY assessed_at ASC');
while ($a = $stmtAss->fetch()) {
    $assessmentsByEnrollment[(int)$a['enrollment_id']][] = $a;
}

$pageTitle = 'Lifeguard Instructor Console — ' . APP_NAME;
include __DIR__ . '/../includes/header.php';
?>

<section class="kb-page-header">
  <div class="container">
    <div class="d-flex flex-wrap justify-content-between align-items-end gap-3">
      <div>
        <span class="kb-eyebrow kb-eyebrow-sand">Lifeguard Schooling</span>
        <h1 class="display-6 mb-1 text-white">Training Batches &amp; Trainee Grading</h1>
        <p class="mb-0">Evaluate open-water endurance, CPR/AED drills, and spinal rescue assessments.</p>
      </div>
      <a href="<?= e(BASE_URL) ?>/staff/dashboard.php" class="btn btn-outline-light">Back to Staff Dashboard</a>
    </div>
  </div>
</section>

<section class="kb-section">
  <div class="container">
    <!-- Cohorts Table -->
    <div class="kb-card p-0 overflow-hidden mb-4">
      <div class="p-3 border-bottom">
        <span class="kb-eyebrow">Active &amp; Upcoming Batches</span>
        <h2 class="h6 mb-0">Scheduled Lifeguard Cohorts</h2>
      </div>
      <div class="table-responsive">
        <table class="kb-table">
          <thead>
            <tr><th>Batch</th><th>Program</th><th>Instructor</th><th>Dates &amp; Location</th><th>Enrolled</th><th>Status</th></tr>
          </thead>
          <tbody>
            <?php foreach ($schedules as $s):
              $liveCnt = getScheduleEnrolledCount((int)$s['id'], $db);
              $cap = (int)($s['capacity'] ?: $s['program_capacity']);
            ?>
              <tr>
                <td><code><?= e($s['batch_code']) ?></code></td>
                <td class="fw-semibold"><?= e($s['program_title']) ?></td>
                <td><?= e(trim(($s['inst_first'] ?? '') . ' ' . ($s['inst_last'] ?? ''))) ?></td>
                <td class="small kb-tabular">
                  <?= formatDate($s['start_date'], 'M d') ?> – <?= formatDate($s['end_date'], 'M d, Y') ?> · <?= e($s['location'] ?? '') ?>
                </td>
                <td class="kb-tabular fw-semibold"><?= $liveCnt ?> / <?= $cap ?></td>
                <td><span class="kb-badge kb-badge-info"><?= e(ucfirst($s['status'])) ?></span></td>
              </tr>
            <?php endforeach; ?>
          </tbody>
        </table>
      </div>
    </div>

    <!-- Trainee Assessment Roster -->
    <h2 class="h5 mb-3">Enrolled Trainees &amp; Skill Assessments</h2>
    <div class="row g-3">
      <?php foreach ($enrollments as $en):
        $eId = (int)$en['id'];
        $ass = $assessmentsByEnrollment[$eId] ?? [];
      ?>
        <div class="col-lg-6">
          <div class="kb-card p-4 h-100">
            <div class="d-flex justify-content-between align-items-start mb-2">
              <div>
                <code><?= e($en['reference_code']) ?></code> · <code><?= e($en['batch_code']) ?></code>
                <h3 class="h6 mb-0 mt-1"><?= e($en['first_name'] . ' ' . $en['last_name']) ?></h3>
                <div class="small text-muted"><?= e($en['program_title']) ?></div>
              </div>
              <div class="text-end">
                <?= statusBadge($en['status'], ENROLLMENT_STATUSES, ENROLLMENT_STATUS_COLORS) ?>
                <?php if ($en['final_grade'] !== null): ?>
                  <div class="small fw-bold mt-1 kb-tabular">Avg: <?= number_format((float)$en['final_grade'], 1) ?>%</div>
                <?php endif; ?>
              </div>
            </div>

            <?php if (!empty($ass)): ?>
              <div class="mb-3">
                <?php foreach ($ass as $a): ?>
                  <div class="small d-flex justify-content-between py-1 border-bottom">
                    <span><?= e($a['skill_area']) ?></span>
                    <span class="kb-tabular fw-semibold"><?= number_format((float)$a['score'], 0) ?>/<?= number_format((float)$a['max_score'], 0) ?></span>
                  </div>
                <?php endforeach; ?>
              </div>
            <?php endif; ?>

            <form method="POST" action="<?= e(BASE_URL) ?>/staff/training.php" class="row g-2 mb-2">
              <?= csrfField() ?>
              <input type="hidden" name="action" value="record_assessment" />
              <input type="hidden" name="enrollment_id" value="<?= $eId ?>" />
              <div class="col-6">
                <input type="text" name="skill_area" class="form-control form-control-sm kb-input" placeholder="Skill (e.g. CPR &amp; AED)" required />
              </div>
              <div class="col-3">
                <input type="number" step="0.5" name="score" class="form-control form-control-sm kb-input" placeholder="Score" min="0" max="100" required />
              </div>
              <div class="col-3">
                <button type="submit" class="kb-btn-outline btn-sm w-100 justify-content-center py-1">Log Score</button>
              </div>
            </form>

            <form method="POST" action="<?= e(BASE_URL) ?>/staff/training.php" class="d-flex gap-2 pt-2 border-top">
              <?= csrfField() ?>
              <input type="hidden" name="action" value="update_trainee_status" />
              <input type="hidden" name="enrollment_id" value="<?= $eId ?>" />
              <select name="status" class="form-select form-select-sm kb-select kb-field-narrow">
                <option value="approved" <?= $en['status'] === 'approved' ? 'selected' : '' ?>>Approved</option>
                <option value="active" <?= $en['status'] === 'active' ? 'selected' : '' ?>>Active</option>
                <option value="completed" <?= $en['status'] === 'completed' ? 'selected' : '' ?>>Completed</option>
                <option value="dropped" <?= $en['status'] === 'dropped' ? 'selected' : '' ?>>Dropped</option>
              </select>
              <input type="text" name="progress_notes" class="form-control form-control-sm kb-input" value="<?= e($en['progress_notes'] ?? '') ?>" placeholder="Instructor remarks..." />
              <button type="submit" class="kb-btn-primary btn-sm py-1 px-3">Update</button>
            </form>
          </div>
        </div>
      <?php endforeach; ?>
    </div>
  </div>
</section>

<?php include __DIR__ . '/../includes/footer.php'; ?>
