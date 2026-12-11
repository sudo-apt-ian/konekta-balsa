<?php
/**
 * ============================================================
 * WAVERESERVE — Admin Lifeguard Training & Batches (Module 7)
 * ============================================================
 * Full CRUD for `training_programs` (curriculum, tuition fee,
 * duration, max capacity, certification type) and
 * `training_schedules` (batch code, instructor, dates, status).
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

    if ($action === 'save_program') {
        $progId        = (int)($_POST['program_id'] ?? 0);
        $title         = trim($_POST['title'] ?? '');
        $description   = trim($_POST['description'] ?? '');
        $durationWeeks = max(1, (int)($_POST['duration_weeks'] ?? 2));
        $fee           = max(0, (float)($_POST['fee'] ?? 0));
        $maxCapacity   = max(1, (int)($_POST['max_capacity'] ?? 15));
        $requirements  = trim($_POST['requirements'] ?? $_POST['prerequisites'] ?? '');
        $certType      = trim($_POST['certification_type'] ?? '');
        $isActive      = isset($_POST['is_active']) ? 1 : 0;

        if ($title === '' || $fee <= 0) {
            setFlash('danger', 'Program title and tuition fee are required.');
            redirect(BASE_URL . '/admin/training.php');
        }

        $baseSlug = slugify($title) ?: 'program-' . time();
        $slug     = $baseSlug;
        $stmtSlug = $db->prepare('SELECT id FROM training_programs WHERE slug = ? AND id != ? LIMIT 1');
        $stmtSlug->execute([$slug, $progId]);
        if ($stmtSlug->fetch()) {
            $slug = $baseSlug . '-' . substr((string)time(), -4);
        }

        if ($progId > 0) {
            $stmtUpd = $db->prepare(
                'UPDATE training_programs
                 SET title = ?, slug = ?, description = ?, duration_weeks = ?,
                     fee = ?, max_capacity = ?, requirements = ?, certification_type = ?, is_active = ?
                 WHERE id = ?'
            );
            $stmtUpd->execute([
                $title, $slug, $description ?: null, $durationWeeks,
                $fee, $maxCapacity, $requirements ?: null, $certType ?: null, $isActive, $progId,
            ]);
            logActivity($adminId, 'admin_update_program', 'training_programs', $progId, null, ['title' => $title]);
            setFlash('success', "Updated training program: {$title}.");
        } else {
            $stmtIns = $db->prepare(
                'INSERT INTO training_programs
                 (title, slug, description, duration_weeks, fee, max_capacity, requirements, certification_type, image, is_active)
                 VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?, ?)'
            );
            $stmtIns->execute([
                $title, $slug, $description ?: null, $durationWeeks,
                $fee, $maxCapacity, $requirements ?: null, $certType ?: null, 'training-lifeguard.svg', $isActive,
            ]);
            $newProgId = (int)$db->lastInsertId();
            logActivity($adminId, 'admin_create_program', 'training_programs', $newProgId, null, ['title' => $title]);
            setFlash('success', "Created training program: {$title}.");
        }
        redirect(BASE_URL . '/admin/training.php');
    }

    if ($action === 'save_schedule') {
        $schedId      = (int)($_POST['schedule_id'] ?? 0);
        $programId    = (int)($_POST['program_id'] ?? 0);
        $instructorId = (int)($_POST['instructor_id'] ?? $adminId);
        $batchCode    = strtoupper(trim($_POST['batch_code'] ?? ''));
        $startDate    = trim($_POST['start_date'] ?? '');
        $endDate      = trim($_POST['end_date'] ?? '');
        $scheduleTime = trim($_POST['schedule_time'] ?? '07:30 AM – 04:00 PM');
        $location     = trim($_POST['location'] ?? 'Lagoon Training Deck B');
        $capacity     = $_POST['capacity'] !== '' ? max(1, (int)$_POST['capacity']) : null;
        $status       = $_POST['status'] ?? 'upcoming';

        if ($batchCode === '') {
            $batchCode = 'LG-' . date('Ym') . '-' . random_int(10, 99);
        }

        if ($programId <= 0 || $startDate === '' || $endDate === '' || $endDate < $startDate) {
            setFlash('danger', 'Please provide valid program, batch code, and start/end dates.');
            redirect(BASE_URL . '/admin/training.php');
        }

        if (!isset(SCHEDULE_STATUSES[$status])) {
            $status = 'upcoming';
        }

        if ($schedId > 0) {
            $stmtUpd = $db->prepare(
                'UPDATE training_schedules
                 SET batch_code = ?, program_id = ?, instructor_id = ?, start_date = ?, end_date = ?,
                     schedule_time = ?, location = ?, capacity = ?, status = ?
                 WHERE id = ?'
            );
            $stmtUpd->execute([
                $batchCode, $programId, $instructorId, $startDate, $endDate,
                $scheduleTime, $location, $capacity, $status, $schedId,
            ]);
            syncScheduleEnrolledCount($schedId, $db);
            logActivity($adminId, 'admin_update_schedule', 'training_schedules', $schedId, null, ['batch_code' => $batchCode]);
            setFlash('success', "Updated training batch {$batchCode}.");
        } else {
            $stmtIns = $db->prepare(
                'INSERT INTO training_schedules
                 (batch_code, program_id, instructor_id, start_date, end_date, schedule_time, location, capacity, enrolled_count, status)
                 VALUES (?, ?, ?, ?, ?, ?, ?, ?, 0, ?)'
            );
            $stmtIns->execute([
                $batchCode, $programId, $instructorId, $startDate, $endDate,
                $scheduleTime, $location, $capacity, $status,
            ]);
            $newSchedId = (int)$db->lastInsertId();
            logActivity($adminId, 'admin_create_schedule', 'training_schedules', $newSchedId, null, ['batch_code' => $batchCode]);
            setFlash('success', "Scheduled new lifeguard training batch {$batchCode}.");
        }
        redirect(BASE_URL . '/admin/training.php');
    }

    if ($action === 'add_session') {
        $scheduleId  = (int)($_POST['schedule_id'] ?? 0);
        $sessionNum  = max(1, (int)($_POST['session_number'] ?? 1));
        $sessionDate = trim((string)($_POST['session_date'] ?? ''));
        $startTime   = trim((string)($_POST['start_time'] ?? '08:00 AM'));
        $endTime     = trim((string)($_POST['end_time'] ?? '12:00 PM'));
        $topic       = mb_substr(trim((string)($_POST['topic'] ?? '')), 0, 160);
        $location    = mb_substr(trim((string)($_POST['location'] ?? '')), 0, 160);
        $focusType   = (string)($_POST['focus_type'] ?? 'practical');
        $notes       = mb_substr(trim((string)($_POST['notes'] ?? '')), 0, 255);

        if (!in_array($focusType, ['orientation', 'practical', 'lecture', 'assessment'], true)) {
            $focusType = 'practical';
        }

        if ($scheduleId <= 0 || $sessionDate === '' || $topic === '') {
            setFlash('danger', 'Batch, session date, and topic are required.');
        } else {
            try {
                $stmtAddS = $db->prepare(
                    'INSERT INTO training_sessions
                     (schedule_id, session_number, session_date, start_time, end_time, topic, location, focus_type, notes)
                     VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?)'
                );
                $stmtAddS->execute([
                    $scheduleId, $sessionNum, $sessionDate, $startTime, $endTime,
                    $topic, $location ?: null, $focusType, $notes ?: null,
                ]);
                logActivity($adminId, 'admin_add_training_session', 'training_sessions', (int)$db->lastInsertId(), null, ['topic' => $topic]);
                setFlash('success', "Added Day {$sessionNum} training session: {$topic}.");
            } catch (Throwable $e) {
                error_log('Add training session failed: ' . $e->getMessage());
                setFlash('danger', 'Could not add training session. Please import database/migration_add_training_sessions.sql first.');
            }
        }
        redirect(BASE_URL . '/admin/training.php#session-timetable');
    }

    if ($action === 'delete_session') {
        $sessId = (int)($_POST['session_id'] ?? 0);
        if ($sessId > 0) {
            try {
                $db->prepare('DELETE FROM training_sessions WHERE id = ?')->execute([$sessId]);
                logActivity($adminId, 'admin_delete_training_session', 'training_sessions', $sessId);
                setFlash('success', 'Training session removed from timetable.');
            } catch (Throwable $e) {
                setFlash('danger', 'Failed to remove training session.');
            }
        }
        redirect(BASE_URL . '/admin/training.php#session-timetable');
    }
}

$allTrainingSessions = [];
try {
    $allTrainingSessions = $db->query(
        'SELECT tss.*, ts.batch_code, tp.title AS program_title
         FROM training_sessions tss
         JOIN training_schedules ts ON ts.id = tss.schedule_id
         JOIN training_programs tp ON tp.id = ts.program_id
         ORDER BY tss.session_date ASC, tss.session_number ASC'
    )->fetchAll();
} catch (Throwable $e) {
    $allTrainingSessions = [];
}

$programs = $db->query('SELECT * FROM training_programs ORDER BY id ASC')->fetchAll();
$instructors = $db->query("SELECT id, first_name, last_name, role FROM users WHERE role IN ('staff','admin') AND is_active = 1 ORDER BY role DESC, id ASC")->fetchAll();

$schedules = $db->query(
    'SELECT ts.*, tp.title AS program_title, tp.max_capacity AS program_capacity,
            u.first_name AS inst_first, u.last_name AS inst_last
     FROM training_schedules ts
     JOIN training_programs tp ON tp.id = ts.program_id
     LEFT JOIN users u ON u.id = ts.instructor_id
     ORDER BY ts.start_date DESC, ts.id DESC'
)->fetchAll();

$editProgId = isset($_GET['edit_program']) ? (int)$_GET['edit_program'] : 0;
$editingProgram = null;
foreach ($programs as $p) {
    if ((int)$p['id'] === $editProgId) {
        $editingProgram = $p;
        break;
    }
}

$editSchedId = isset($_GET['edit_schedule']) ? (int)$_GET['edit_schedule'] : 0;
$editingSchedule = null;
foreach ($schedules as $s) {
    if ((int)$s['id'] === $editSchedId) {
        $editingSchedule = $s;
        break;
    }
}

$pageTitle      = 'Lifeguard Training & Batches — ' . APP_NAME;
$pageHeading    = 'Lifeguard Training Curricula & Batch Schedules';
$pageSubheading = 'Manage open-water certification tracks, tuition fees, cohort capacities, and instructor assignments.';

include __DIR__ . '/../includes/admin_header.php';
?>

<div class="row g-4">
  <!-- Left Column: Programs & Schedules Tables -->
  <div class="col-lg-8">
    <!-- Programs Card -->
    <div class="kb-card p-0 overflow-hidden mb-4">
      <div class="p-3 border-bottom d-flex justify-content-between align-items-center">
        <div>
          <span class="kb-eyebrow">Curriculum Catalog</span>
          <h2 class="h6 mb-0">Lifeguard Training Programs (<?= count($programs) ?>)</h2>
        </div>
        <a href="<?= e(BASE_URL) ?>/admin/enrollments.php" class="kb-btn-outline btn-sm py-1 px-2">
          Manage Trainee Enrollments <i class="bi bi-arrow-right"></i>
        </a>
      </div>

      <div class="table-responsive">
        <table class="kb-table">
          <thead>
            <tr>
              <th>Program &amp; Credential</th>
              <th>Duration</th>
              <th>Max Cap</th>
              <th>Tuition</th>
              <th>Status</th>
              <th class="text-end">Edit</th>
            </tr>
          </thead>
          <tbody>
            <?php foreach ($programs as $p): ?>
              <tr>
                <td>
                  <div class="fw-semibold kb-text-navy"><?= e($p['title']) ?></div>
                  <div class="small text-muted"><?= e($p['certification_type'] ?: 'Standard Completion') ?></div>
                </td>
                <td class="small kb-tabular"><?= (int)$p['duration_weeks'] ?> wks</td>
                <td class="kb-tabular"><?= (int)$p['max_capacity'] ?> trainees</td>
                <td class="kb-tabular fw-semibold"><?= formatPrice((float)$p['fee']) ?></td>
                <td>
                  <?php if ((int)$p['is_active'] === 1): ?>
                    <span class="kb-badge kb-badge-success">Active</span>
                  <?php else: ?>
                    <span class="kb-badge kb-badge-secondary">Archived</span>
                  <?php endif; ?>
                </td>
                <td class="text-end">
                  <a href="<?= e(BASE_URL) ?>/admin/training.php?edit_program=<?= (int)$p['id'] ?>" class="kb-btn-outline btn-sm py-1 px-2">
                    <i class="bi bi-pencil"></i>
                  </a>
                </td>
              </tr>
            <?php endforeach; ?>
          </tbody>
        </table>
      </div>
    </div>

    <!-- Batch Schedules Card -->
    <div class="kb-card p-0 overflow-hidden">
      <div class="p-3 border-bottom">
        <span class="kb-eyebrow">Scheduled Cohorts</span>
        <h2 class="h6 mb-0">Training Batch Schedules (<?= count($schedules) ?>)</h2>
      </div>

      <div class="table-responsive">
        <table class="kb-table">
          <thead>
            <tr>
              <th>Batch Code &amp; Program</th>
              <th>Instructor</th>
              <th>Dates &amp; Hours</th>
              <th>Enrolled / Cap</th>
              <th>Status</th>
              <th class="text-end">Edit</th>
            </tr>
          </thead>
          <tbody>
            <?php foreach ($schedules as $s):
              $liveEnrolled = getScheduleEnrolledCount((int)$s['id'], $db);
              $cap = (int)($s['capacity'] ?: $s['program_capacity']);
            ?>
              <tr>
                <td>
                  <div><code><?= e($s['batch_code']) ?></code></div>
                  <div class="fw-semibold small"><?= e($s['program_title']) ?></div>
                </td>
                <td class="small"><?= e(trim(($s['inst_first'] ?? '') . ' ' . ($s['inst_last'] ?? '')) ?: 'TBA') ?></td>
                <td class="small kb-tabular">
                  <div><?= formatDate($s['start_date'], 'M d') ?> – <?= formatDate($s['end_date'], 'M d, Y') ?></div>
                  <div class="text-muted"><?= e($s['schedule_time'] ?: '') ?></div>
                </td>
                <td class="kb-tabular fw-semibold"><?= $liveEnrolled ?> / <?= $cap ?></td>
                <td><span class="kb-badge kb-badge-info"><?= e(SCHEDULE_STATUSES[$s['status']] ?? $s['status']) ?></span></td>
                <td class="text-end">
                  <a href="<?= e(BASE_URL) ?>/admin/training.php?edit_schedule=<?= (int)$s['id'] ?>" class="kb-btn-outline btn-sm py-1 px-2">
                    <i class="bi bi-pencil"></i>
                  </a>
                </td>
              </tr>
            <?php endforeach; ?>
          </tbody>
        </table>
      </div>
    </div>
  </div>

  <!-- Right Column: Program Form & Schedule Form -->
  <div class="col-lg-4">
    <!-- Program Form -->
    <div class="kb-card p-4 mb-4">
      <span class="kb-eyebrow"><?= $editingProgram ? 'Edit Program #' . (int)$editingProgram['id'] : 'Curriculum Editor' ?></span>
      <h2 class="h5 mb-3"><?= $editingProgram ? 'Update Training Program' : 'Create Training Program' ?></h2>

      <form method="POST" action="<?= e(BASE_URL) ?>/admin/training.php">
        <?= csrfField() ?>
        <input type="hidden" name="action" value="save_program" />
        <input type="hidden" name="program_id" value="<?= (int)($editingProgram['id'] ?? 0) ?>" />

        <div class="mb-2">
          <label class="kb-label">Program Title *</label>
          <input type="text" name="title" class="form-control kb-input" required value="<?= e($editingProgram['title'] ?? '') ?>" />
        </div>

        <div class="row g-2 mb-2">
          <div class="col-6">
            <label class="kb-label">Duration (Weeks) *</label>
            <input type="number" name="duration_weeks" class="form-control kb-input" min="1" required value="<?= (int)($editingProgram['duration_weeks'] ?? 2) ?>" />
          </div>
          <div class="col-6">
            <label class="kb-label">Max Capacity *</label>
            <input type="number" name="max_capacity" class="form-control kb-input" min="1" required value="<?= (int)($editingProgram['max_capacity'] ?? 15) ?>" />
          </div>
        </div>

        <div class="row g-2 mb-2">
          <div class="col-6">
            <label class="kb-label">Tuition Fee (PHP) *</label>
            <input type="number" step="0.01" name="fee" class="form-control kb-input" required value="<?= e($editingProgram['fee'] ?? '4500.00') ?>" />
          </div>
          <div class="col-6">
            <label class="kb-label">Certification Type</label>
            <input type="text" name="certification_type" class="form-control kb-input" value="<?= e($editingProgram['certification_type'] ?? 'Open-Water Lifeguard L1') ?>" />
          </div>
        </div>

        <div class="mb-2">
          <label class="kb-label">Requirements / Prerequisites</label>
          <input type="text" name="requirements" class="form-control kb-input" value="<?= e($editingProgram['requirements'] ?? '200m continuous swim') ?>" />
        </div>

        <div class="mb-2">
          <label class="kb-label">Syllabus Summary</label>
          <textarea name="description" rows="2" class="form-control kb-textarea"><?= e($editingProgram['description'] ?? '') ?></textarea>
        </div>

        <div class="form-check mb-3">
          <input class="form-check-input" type="checkbox" name="is_active" id="progActive"
                 <?= ((int)($editingProgram['is_active'] ?? 1) === 1) ? 'checked' : '' ?> />
          <label class="form-check-label small fw-semibold" for="progActive">Active Curriculum</label>
        </div>

        <div class="d-grid gap-2">
          <button type="submit" class="kb-btn-primary justify-content-center">
            <?= $editingProgram ? 'Update Program' : 'Save New Program' ?>
          </button>
          <?php if ($editingProgram): ?>
            <a href="<?= e(BASE_URL) ?>/admin/training.php" class="kb-btn-outline justify-content-center">Cancel</a>
          <?php endif; ?>
        </div>
      </form>
    </div>

    <!-- Batch Schedule Form -->
    <div class="kb-card p-4">
      <span class="kb-eyebrow"><?= $editingSchedule ? 'Edit Batch #' . (int)$editingSchedule['id'] : 'Cohort Scheduler' ?></span>
      <h2 class="h5 mb-3"><?= $editingSchedule ? 'Update Batch Schedule' : 'Schedule New Cohort' ?></h2>

      <form method="POST" action="<?= e(BASE_URL) ?>/admin/training.php">
        <?= csrfField() ?>
        <input type="hidden" name="action" value="save_schedule" />
        <input type="hidden" name="schedule_id" value="<?= (int)($editingSchedule['id'] ?? 0) ?>" />

        <div class="mb-2">
          <label class="kb-label">Training Program *</label>
          <select name="program_id" class="form-select kb-select" required>
            <?php foreach ($programs as $p): ?>
              <option value="<?= (int)$p['id'] ?>" <?= ((int)($editingSchedule['program_id'] ?? 0) === (int)$p['id']) ? 'selected' : '' ?>>
                <?= e($p['title']) ?>
              </option>
            <?php endforeach; ?>
          </select>
        </div>

        <div class="row g-2 mb-2">
          <div class="col-6">
            <label class="kb-label">Batch Code *</label>
            <input type="text" name="batch_code" class="form-control kb-input" required value="<?= e($editingSchedule['batch_code'] ?? ('LG-' . date('Ym') . '-' . random_int(10, 99))) ?>" />
          </div>
          <div class="col-6">
            <label class="kb-label">Instructor *</label>
            <select name="instructor_id" class="form-select kb-select" required>
              <?php foreach ($instructors as $inst): ?>
                <option value="<?= (int)$inst['id'] ?>" <?= ((int)($editingSchedule['instructor_id'] ?? 2) === (int)$inst['id']) ? 'selected' : '' ?>>
                  <?= e($inst['first_name'] . ' ' . $inst['last_name']) ?>
                </option>
              <?php endforeach; ?>
            </select>
          </div>
        </div>

        <div class="row g-2 mb-2">
          <div class="col-6">
            <label class="kb-label">Start Date *</label>
            <input type="date" name="start_date" class="form-control kb-input" required value="<?= e($editingSchedule['start_date'] ?? date('Y-m-d', strtotime('+10 days'))) ?>" />
          </div>
          <div class="col-6">
            <label class="kb-label">End Date *</label>
            <input type="date" name="end_date" class="form-control kb-input" required value="<?= e($editingSchedule['end_date'] ?? date('Y-m-d', strtotime('+24 days'))) ?>" />
          </div>
        </div>

        <div class="row g-2 mb-2">
          <div class="col-7">
            <label class="kb-label">Daily Hours</label>
            <input type="text" name="schedule_time" class="form-control kb-input" value="<?= e($editingSchedule['schedule_time'] ?? '07:30 AM – 03:30 PM') ?>" />
          </div>
          <div class="col-5">
            <label class="kb-label">Override Cap</label>
            <input type="number" name="capacity" class="form-control kb-input" min="1" value="<?= e($editingSchedule['capacity'] ?? '') ?>" placeholder="Default" />
          </div>
        </div>

        <div class="row g-2 mb-3">
          <div class="col-7">
            <label class="kb-label">Training Deck / Zone</label>
            <input type="text" name="location" class="form-control kb-input" value="<?= e($editingSchedule['location'] ?? 'North Channel Rescue Deck') ?>" />
          </div>
          <div class="col-5">
            <label class="kb-label">Batch Status</label>
            <select name="status" class="form-select kb-select">
              <?php foreach (SCHEDULE_STATUSES as $sKey => $sLbl): ?>
                <option value="<?= e($sKey) ?>" <?= ($editingSchedule['status'] ?? 'upcoming') === $sKey ? 'selected' : '' ?>><?= e($sLbl) ?></option>
              <?php endforeach; ?>
            </select>
          </div>
        </div>

        <div class="d-grid gap-2">
          <button type="submit" class="kb-btn-primary justify-content-center">
            <?= $editingSchedule ? 'Update Batch Schedule' : 'Create Batch Schedule' ?>
          </button>
          <?php if ($editingSchedule): ?>
            <a href="<?= e(BASE_URL) ?>/admin/training.php" class="kb-btn-outline justify-content-center">Cancel</a>
          <?php endif; ?>
        </div>
      </form>
    </div>
  </div>
</div>

<!-- ═══════ DAY-BY-DAY TRAINING SESSION TIMETABLE MANAGEMENT ═══════ -->
<div class="row g-4 mt-2" id="session-timetable">
  <div class="col-lg-8">
    <div class="kb-card p-0 overflow-hidden">
      <div class="kb-panel-head">
        <div>
          <span class="kb-eyebrow">Daily Timetable</span>
          <h2 class="h6 mb-0">Scheduled Lifeguard Training Sessions (<?= count($allTrainingSessions) ?>)</h2>
        </div>
      </div>
      <div class="table-responsive">
        <table class="kb-table">
          <thead>
            <tr>
              <th>Batch</th>
              <th>Day &amp; Date</th>
              <th>Session Topic &amp; Location</th>
              <th>Focus</th>
              <th class="text-end">Action</th>
            </tr>
          </thead>
          <tbody>
            <?php if (empty($allTrainingSessions)): ?>
              <tr>
                <td colspan="5" class="text-center py-4 text-muted small">
                  No daily training sessions added yet. Use the form on the right to schedule sessions for any batch.
                </td>
              </tr>
            <?php else: ?>
              <?php foreach ($allTrainingSessions as $tsRow): ?>
                <tr>
                  <td><code><?= e($tsRow['batch_code']) ?></code></td>
                  <td class="small kb-tabular text-nowrap">
                    <div class="fw-semibold">Day <?= (int)$tsRow['session_number'] ?> · <?= formatDate($tsRow['session_date'], 'M d, Y') ?></div>
                    <div class="text-muted"><?= e($tsRow['start_time']) ?> – <?= e($tsRow['end_time']) ?></div>
                  </td>
                  <td class="small">
                    <div class="fw-semibold kb-text-navy"><?= e($tsRow['topic']) ?></div>
                    <div class="text-muted"><?= e($tsRow['location'] ?: 'Main Training Deck') ?></div>
                  </td>
                  <td><span class="kb-badge kb-badge-info text-capitalize"><?= e($tsRow['focus_type']) ?></span></td>
                  <td class="text-end">
                    <form method="POST" action="<?= e(BASE_URL) ?>/admin/training.php" class="m-0 d-inline">
                      <?= csrfField() ?>
                      <input type="hidden" name="action" value="delete_session" />
                      <input type="hidden" name="session_id" value="<?= (int)$tsRow['id'] ?>" />
                      <button type="submit" class="btn btn-sm btn-outline-danger" title="Remove session">
                        <i class="bi bi-trash" aria-hidden="true"></i>
                      </button>
                    </form>
                  </td>
                </tr>
              <?php endforeach; ?>
            <?php endif; ?>
          </tbody>
        </table>
      </div>
    </div>
  </div>

  <div class="col-lg-4">
    <div class="kb-card p-3">
      <span class="kb-eyebrow">Add Session</span>
      <h2 class="h6 mb-3">Schedule a Training Day</h2>
      <form method="POST" action="<?= e(BASE_URL) ?>/admin/training.php">
        <?= csrfField() ?>
        <input type="hidden" name="action" value="add_session" />

        <div class="mb-2">
          <label class="kb-label">Training Batch *</label>
          <select name="schedule_id" class="form-select kb-select" required>
            <?php foreach ($schedules as $sc): ?>
              <option value="<?= (int)$sc['id'] ?>"><?= e($sc['batch_code']) ?> — <?= e($sc['program_title']) ?></option>
            <?php endforeach; ?>
          </select>
        </div>

        <div class="row g-2 mb-2">
          <div class="col-4">
            <label class="kb-label">Day # *</label>
            <input type="number" name="session_number" class="form-control kb-input" min="1" max="30" value="1" required />
          </div>
          <div class="col-8">
            <label class="kb-label">Session Date *</label>
            <input type="date" name="session_date" class="form-control kb-input" value="<?= date('Y-m-d', strtotime('+3 days')) ?>" required />
          </div>
        </div>

        <div class="row g-2 mb-2">
          <div class="col-6">
            <label class="kb-label">Start Time</label>
            <input type="text" name="start_time" class="form-control kb-input" value="08:00 AM" required />
          </div>
          <div class="col-6">
            <label class="kb-label">End Time</label>
            <input type="text" name="end_time" class="form-control kb-input" value="12:00 PM" required />
          </div>
        </div>

        <div class="mb-2">
          <label class="kb-label">Session Topic / Drill *</label>
          <input type="text" name="topic" class="form-control kb-input" placeholder="e.g. Open-Water Rescue &amp; CPR Drills" required />
        </div>

        <div class="row g-2 mb-2">
          <div class="col-7">
            <label class="kb-label">Venue / Deck</label>
            <input type="text" name="location" class="form-control kb-input" value="Lagoon Training Deck" />
          </div>
          <div class="col-5">
            <label class="kb-label">Focus Type</label>
            <select name="focus_type" class="form-select kb-select">
              <option value="orientation">Orientation</option>
              <option value="practical" selected>Practical Drill</option>
              <option value="lecture">BLS / Classroom</option>
              <option value="assessment">Assessment</option>
            </select>
          </div>
        </div>

        <div class="mb-3">
          <label class="kb-label">What to Bring / Notes</label>
          <input type="text" name="notes" class="form-control kb-input" placeholder="Swimwear, goggles, towel..." />
        </div>

        <button type="submit" class="kb-btn-primary w-100 justify-content-center">
          <i class="bi bi-plus-circle" aria-hidden="true"></i> Add Training Session
        </button>
      </form>
    </div>
  </div>
</div>

<?php include __DIR__ . '/../includes/admin_footer.php'; ?>
