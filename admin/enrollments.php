<?php
/**
 * ============================================================
 * WAVERESERVE — Admin Trainee Enrollments & Certificates (Module 8)
 * ============================================================
 * Manage trainee enrollments, verify capacity before approval,
 * record practical/written skill assessments, and issue official
 * completion certificates (`certificates` table).
 * ============================================================
 */
require_once __DIR__ . '/../config/session.php';
require_once __DIR__ . '/../config/database.php';
require_once __DIR__ . '/../config/constants.php';
require_once __DIR__ . '/../includes/functions.php';
require_once __DIR__ . '/../includes/auth.php';

requireRole(ROLE_ADMIN);

$currentAdmin = currentUser();
$adminId      = (int)$currentAdmin['id'];
$db           = db();

// ── Handle POST Actions ──────────────────────────────────────
if (($_SERVER['REQUEST_METHOD'] ?? 'GET') === 'POST') {
    requireCsrf();
    $action = $_POST['action'] ?? '';

    // 1. Update Enrollment Status
    if ($action === 'update_enrollment') {
        $enrollId = (int)($_POST['enrollment_id'] ?? 0);
        $status   = $_POST['status'] ?? '';
        $finalGrd = $_POST['final_grade'] !== '' ? (float)$_POST['final_grade'] : null;
        $notes    = trim($_POST['progress_notes'] ?? '');

        $stmtCur = $db->prepare('SELECT * FROM trainee_enrollments WHERE id = ? LIMIT 1');
        $stmtCur->execute([$enrollId]);
        $enr = $stmtCur->fetch();

        if ($enr && isset(ENROLLMENT_STATUSES[$status])) {
            $completedAt = $status === 'completed' ? date('Y-m-d') : $enr['completed_at'];
            $approvedBy  = in_array($status, ['approved', 'active', 'completed'], true) ? ($enr['approved_by'] ?: $adminId) : $enr['approved_by'];
            $approvedAt  = in_array($status, ['approved', 'active', 'completed'], true) ? ($enr['approved_at'] ?: date('Y-m-d H:i:s')) : $enr['approved_at'];

            $stmtUpd = $db->prepare(
                'UPDATE trainee_enrollments
                 SET status = ?, final_grade = COALESCE(?, final_grade), progress_notes = COALESCE(?, progress_notes),
                     approved_by = ?, approved_at = ?, completed_at = ?
                 WHERE id = ?'
            );
            $stmtUpd->execute([$status, $finalGrd, $notes ?: null, $approvedBy, $approvedAt, $completedAt, $enrollId]);
            syncScheduleEnrolledCount((int)$enr['schedule_id'], $db);

            createNotification(
                (int)$enr['user_id'],
                NOTIF_TRAINING,
                'Training Enrollment ' . ENROLLMENT_STATUSES[$status],
                'Your lifeguard enrollment (' . $enr['reference_code'] . ') is now ' . ENROLLMENT_STATUSES[$status] . '.',
                BASE_URL . '/trainee/enrollments.php'
            );

            logActivity($adminId, 'admin_update_enrollment', 'trainee_enrollments', $enrollId, ['status' => $enr['status']], ['status' => $status]);
            setFlash('success', "Enrollment {$enr['reference_code']} updated to " . ENROLLMENT_STATUSES[$status] . '.');
        }
        redirect(BASE_URL . '/admin/enrollments.php');
    }

    // 2. Record Skill Assessment
    if ($action === 'add_assessment') {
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
            )->execute([$enrollId, $skillArea, $score, $maxScore, $passed, $remarks ?: null, $adminId]);

            // Update average final_grade on enrollment
            $stmtAvg = $db->prepare('SELECT AVG((score / max_score) * 100) FROM enrollment_assessments WHERE enrollment_id = ?');
            $stmtAvg->execute([$enrollId]);
            $avgGrade = round((float)$stmtAvg->fetchColumn(), 2);
            $db->prepare('UPDATE trainee_enrollments SET final_grade = ? WHERE id = ?')->execute([$avgGrade, $enrollId]);

            logActivity($adminId, 'admin_record_assessment', 'enrollment_assessments', $enrollId, null, [
                'skill_area' => $skillArea,
                'score'      => $score,
            ]);
            setFlash('success', "Recorded assessment '{$skillArea}' ({$score}/{$maxScore}).");
        }
        redirect(BASE_URL . '/admin/enrollments.php');
    }

    // 3. Issue Official Completion Certificate
    if ($action === 'issue_certificate') {
        $enrollId = (int)($_POST['enrollment_id'] ?? 0);
        $stmtEnr  = $db->prepare('SELECT * FROM trainee_enrollments WHERE id = ? LIMIT 1');
        $stmtEnr->execute([$enrollId]);
        $enr = $stmtEnr->fetch();

        if ($enr) {
            $certNumber = 'CERT-KB-' . date('Y') . '-' . str_pad((string)$enrollId, 4, '0', STR_PAD_LEFT);
            $issuedAt   = date('Y-m-d');
            $validUntil = date('Y-m-d', strtotime('+2 years'));

            $db->beginTransaction();
            $db->prepare(
                'INSERT INTO certificates (enrollment_id, certificate_number, issued_by, issued_at, valid_until, remarks)
                 VALUES (?, ?, ?, ?, ?, ?)
                 ON DUPLICATE KEY UPDATE issued_by = VALUES(issued_by), issued_at = VALUES(issued_at), valid_until = VALUES(valid_until)'
            )->execute([$enrollId, $certNumber, $adminId, $issuedAt, $validUntil, 'Certified Open-Water Lifeguard']);

            $db->prepare(
                "UPDATE trainee_enrollments
                 SET status = 'completed', certificate_issued = 1, completed_at = COALESCE(completed_at, CURDATE())
                 WHERE id = ?"
            )->execute([$enrollId]);

            createNotification(
                (int)$enr['user_id'],
                NOTIF_TRAINING,
                'Official Lifeguard Certificate Issued (' . $certNumber . ')',
                'Congratulations! Your official lifeguard completion certificate ' . $certNumber . ' has been issued.',
                BASE_URL . '/trainee/certificate.php?enrollment_id=' . $enrollId
            );

            logActivity($adminId, 'admin_issue_certificate', 'certificates', $enrollId, null, ['certificate_number' => $certNumber]);
            $db->commit();
            setFlash('success', "Issued official certificate {$certNumber} for enrollment {$enr['reference_code']}.");
        }
        redirect(BASE_URL . '/admin/enrollments.php');
    }
}

$statusFilter = trim((string)($_GET['status'] ?? ''));
$where  = [];
$params = [];
if ($statusFilter !== '' && isset(ENROLLMENT_STATUSES[$statusFilter])) {
    $where[]  = 'te.status = ?';
    $params[] = $statusFilter;
}
$whereSql = !empty($where) ? ('WHERE ' . implode(' AND ', $where)) : '';

$stmt = $db->prepare(
    "SELECT te.*, u.first_name, u.last_name, u.email,
            ts.batch_code, ts.start_date, ts.end_date,
            tp.title AS program_title, tp.fee, tp.certification_type,
            c.certificate_number, c.valid_until
     FROM trainee_enrollments te
     JOIN users u ON u.id = te.user_id
     JOIN training_schedules ts ON ts.id = te.schedule_id
     JOIN training_programs tp ON tp.id = ts.program_id
     LEFT JOIN certificates c ON c.enrollment_id = te.id
     {$whereSql}
     ORDER BY te.created_at DESC, te.id DESC"
);
$stmt->execute($params);
$enrollments = $stmt->fetchAll();

// Map enrollment_id => assessments
$assessmentsByEnrollment = [];
$stmtAss = $db->query('SELECT * FROM enrollment_assessments ORDER BY assessed_at ASC');
while ($a = $stmtAss->fetch()) {
    $assessmentsByEnrollment[(int)$a['enrollment_id']][] = $a;
}

$pageTitle      = 'Trainee Enrollments & Certificates — ' . APP_NAME;
$pageHeading    = 'Lifeguard Trainee Enrollments, Grading & Certification';
$pageSubheading = 'Review applicant enrollments, log practical swim/CPR assessments, and issue official lifeguard certificates.';

include __DIR__ . '/../includes/admin_header.php';
?>

<div class="kb-card p-3 mb-3 d-flex flex-wrap justify-content-between align-items-center gap-2">
  <div class="d-flex flex-wrap gap-2">
    <a href="<?= e(BASE_URL) ?>/admin/enrollments.php" class="<?= $statusFilter === '' ? 'kb-btn-primary' : 'kb-btn-outline' ?> btn-sm py-1 px-3">All</a>
    <?php foreach (ENROLLMENT_STATUSES as $sKey => $sLbl): ?>
      <a href="<?= e(BASE_URL) ?>/admin/enrollments.php?status=<?= urlencode($sKey) ?>"
         class="<?= $statusFilter === $sKey ? 'kb-btn-primary' : 'kb-btn-outline' ?> btn-sm py-1 px-3">
        <?= e($sLbl) ?>
      </a>
    <?php endforeach; ?>
  </div>
  <a href="<?= e(BASE_URL) ?>/admin/training.php" class="kb-btn-outline btn-sm py-1 px-2">
    <i class="bi bi-life-preserver"></i> Manage Programs &amp; Batches
  </a>
</div>

<div class="d-flex flex-column gap-3">
  <?php if (empty($enrollments)): ?>
    <div class="kb-card p-5 text-center text-muted">No trainee enrollments found.</div>
  <?php else: ?>
    <?php foreach ($enrollments as $en):
      $eId  = (int)$en['id'];
      $assList = $assessmentsByEnrollment[$eId] ?? [];
    ?>
      <div class="kb-card p-4">
        <div class="row g-3 align-items-start">
          <div class="col-lg-4">
            <div class="d-flex align-items-center gap-2 mb-1">
              <code><?= e($en['reference_code']) ?></code>
              <?= statusBadge($en['status'], ENROLLMENT_STATUSES, ENROLLMENT_STATUS_COLORS) ?>
            </div>
            <h2 class="h5 mb-1"><?= e($en['first_name'] . ' ' . $en['last_name']) ?></h2>
            <div class="small text-muted mb-2"><?= e($en['email']) ?></div>
            <div class="small fw-semibold kb-text-navy"><?= e($en['program_title']) ?></div>
            <div class="small text-muted">
              Batch <code><?= e($en['batch_code']) ?></code> · <?= formatDate($en['start_date'], 'M d') ?> – <?= formatDate($en['end_date'], 'M d, Y') ?>
            </div>
            <div class="small mt-2 kb-tabular">
              Tuition Paid: <strong><?= formatPrice((float)$en['amount_paid']) ?></strong> / <?= formatPrice((float)$en['fee']) ?>
              (<?= e(ucfirst($en['payment_status'])) ?>)
            </div>
          </div>

          <!-- Skill Assessments -->
          <div class="col-lg-4">
            <div class="small fw-semibold mb-2 kb-text-navy">
              Practical &amp; Written Assessments
              <?php if ($en['final_grade'] !== null): ?>
                <span class="badge bg-dark ms-1 kb-tabular">Avg: <?= number_format((float)$en['final_grade'], 1) ?>%</span>
              <?php endif; ?>
            </div>

            <?php if (!empty($assList)): ?>
              <div class="mb-2 d-flex flex-column gap-1">
                <?php foreach ($assList as $as): ?>
                  <div class="small d-flex justify-content-between px-2 py-1 kb-inset">
                    <span><?= e($as['skill_area']) ?></span>
                    <span class="kb-tabular fw-semibold <?= (int)$as['passed'] === 1 ? 'text-success' : 'text-danger' ?>">
                      <?= number_format((float)$as['score'], 0) ?>/<?= number_format((float)$as['max_score'], 0) ?>
                    </span>
                  </div>
                <?php endforeach; ?>
              </div>
            <?php endif; ?>

            <form method="POST" action="<?= e(BASE_URL) ?>/admin/enrollments.php" class="row g-1">
              <?= csrfField() ?>
              <input type="hidden" name="action" value="add_assessment" />
              <input type="hidden" name="enrollment_id" value="<?= $eId ?>" />
              <div class="col-7">
                <input type="text" name="skill_area" class="form-control form-control-sm kb-input" placeholder="e.g. 400m Swim &amp; Tow" required />
              </div>
              <div class="col-3">
                <input type="number" step="0.5" name="score" class="form-control form-control-sm kb-input" placeholder="Score" min="0" max="100" required />
              </div>
              <div class="col-2">
                <button type="submit" class="kb-btn-outline btn-sm w-100 justify-content-center py-1 px-1" title="Log Score">+</button>
              </div>
            </form>
          </div>

          <!-- Status Update & Certificate Issuance -->
          <div class="col-lg-4">
            <form method="POST" action="<?= e(BASE_URL) ?>/admin/enrollments.php" class="mb-2">
              <?= csrfField() ?>
              <input type="hidden" name="action" value="update_enrollment" />
              <input type="hidden" name="enrollment_id" value="<?= $eId ?>" />
              <div class="row g-2 mb-2">
                <div class="col-7">
                  <label class="kb-label">Status</label>
                  <select name="status" class="form-select form-select-sm kb-select">
                    <?php foreach (ENROLLMENT_STATUSES as $sKey => $sLbl): ?>
                      <option value="<?= e($sKey) ?>" <?= $en['status'] === $sKey ? 'selected' : '' ?>><?= e($sLbl) ?></option>
                    <?php endforeach; ?>
                  </select>
                </div>
                <div class="col-5">
                  <label class="kb-label">Final Grade</label>
                  <input type="number" step="0.1" name="final_grade" class="form-control form-control-sm kb-input" value="<?= e($en['final_grade'] ?? '') ?>" />
                </div>
              </div>
              <div class="d-flex gap-2">
                <input type="text" name="progress_notes" class="form-control form-control-sm kb-input" value="<?= e($en['progress_notes'] ?? '') ?>" placeholder="Instructor notes..." />
                <button type="submit" class="kb-btn-primary btn-sm py-1 px-3">Save</button>
              </div>
            </form>

            <div class="d-flex justify-content-between align-items-center pt-2 border-top">
              <?php if (!empty($en['certificate_number'])): ?>
                <span class="small text-success fw-semibold">
                  <i class="bi bi-award"></i> <code><?= e($en['certificate_number']) ?></code>
                </span>
                <a href="<?= e(BASE_URL) ?>/trainee/certificate.php?enrollment_id=<?= $eId ?>" target="_blank" class="kb-btn-outline btn-sm py-1 px-2">
                  View Certificate
                </a>
              <?php else: ?>
                <span class="small text-muted">No certificate issued</span>
                <form method="POST" action="<?= e(BASE_URL) ?>/admin/enrollments.php" class="d-inline">
                  <?= csrfField() ?>
                  <input type="hidden" name="action" value="issue_certificate" />
                  <input type="hidden" name="enrollment_id" value="<?= $eId ?>" />
                  <button type="submit" class="kb-btn-sand btn-sm py-1 px-2">
                    <i class="bi bi-award"></i> Issue Certificate
                  </button>
                </form>
              <?php endif; ?>
            </div>
          </div>
        </div>
      </div>
    <?php endforeach; ?>
  <?php endif; ?>
</div>

<?php include __DIR__ . '/../includes/admin_footer.php'; ?>
