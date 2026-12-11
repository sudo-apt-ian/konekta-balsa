<?php
/**
 * ============================================================
 * WAVERESERVE — Lifeguard Schooling & Batch Schedules (Phase 4)
 * ============================================================
 * Displays active training programs and live upcoming/ongoing
 * batch schedules with real-time remaining slot counts.
 * ============================================================
 */
require_once __DIR__ . '/../config/session.php';
require_once __DIR__ . '/../config/database.php';
require_once __DIR__ . '/../config/constants.php';
require_once __DIR__ . '/../includes/functions.php';
require_once __DIR__ . '/../includes/auth.php';

$db = db();

$stmtPrograms = $db->query('SELECT * FROM training_programs WHERE is_active = 1 ORDER BY id ASC');
$programs = $stmtPrograms->fetchAll();

$stmtSchedules = $db->query(
    "SELECT ts.*, tp.title AS program_title, tp.fee, tp.duration_weeks,
            COALESCE(ts.capacity, tp.max_capacity) AS effective_capacity,
            u.first_name AS instructor_first, u.last_name AS instructor_last
     FROM training_schedules ts
     JOIN training_programs tp ON tp.id = ts.program_id
     JOIN users u ON u.id = ts.instructor_id
     WHERE tp.is_active = 1 AND ts.status IN ('upcoming', 'ongoing')
     ORDER BY ts.start_date ASC"
);
$schedules = $stmtSchedules->fetchAll();

// Fetch day-by-day sessions per batch (safe fallback if migration not yet imported)
$sessionsByBatch = [];
if (!empty($schedules)) {
    try {
        $sIds = array_map(static fn($s) => (int)$s['id'], $schedules);
        $ph   = implode(',', array_fill(0, count($sIds), '?'));
        $stmtS = $db->prepare(
            "SELECT * FROM training_sessions
             WHERE schedule_id IN ({$ph})
             ORDER BY session_date ASC, session_number ASC"
        );
        $stmtS->execute($sIds);
        while ($row = $stmtS->fetch()) {
            $sessionsByBatch[(int)$row['schedule_id']][] = $row;
        }
    } catch (Throwable $e) {
        $sessionsByBatch = [];
    }
}

$pageTitle = 'Lifeguard Certification School — ' . APP_NAME;
require_once __DIR__ . '/../includes/header.php';
?>

<div class="container py-5">
  <div class="d-flex flex-wrap justify-content-between align-items-end mb-4 gap-3">
    <div>
      <span class="kb-eyebrow">Water Safety &amp; Open-Water Rescue Academy</span>
      <h1 class="h2 mb-1">Lifeguard Training Programs &amp; Batch Schedules</h1>
      <p class="mb-0 kb-text-ink">
        Practical open-water lifeguarding, rescue board recoveries, and BLS certification conducted at Kuya Jessie's Floating Houses.
      </p>
    </div>
    <?php if (isLoggedIn() && currentUserRole() === ROLE_TRAINEE): ?>
      <a href="<?= e(BASE_URL) ?>/trainee/enrollments.php" class="kb-btn-primary">
        <i class="bi bi-person-badge"></i> Go to Trainee Portal
      </a>
    <?php else: ?>
      <a href="<?= e(BASE_URL) ?>/public/register.php" class="kb-btn-primary">
        <i class="bi bi-person-plus"></i> Register as Lifeguard Trainee
      </a>
    <?php endif; ?>
  </div>

  <!-- Program Curriculum Cards -->
  <div class="row g-4 mb-5">
    <?php foreach ($programs as $prog): ?>
      <div class="col-lg-4">
        <div class="kb-card p-4 h-100 d-flex flex-column justify-content-between">
          <div>
            <div class="d-flex justify-content-between align-items-start gap-2 mb-2">
              <span class="kb-chip"><i class="bi bi-award"></i> <?= e($prog['certification_type']) ?></span>
              <span class="kb-chip kb-num"><?= (int)$prog['duration_weeks'] ?> Weeks</span>
            </div>
            <h2 class="h4 mt-2 mb-2"><?= e($prog['title']) ?></h2>
            <p class="small mb-3 kb-text-ink">
              <?= e($prog['description']) ?>
            </p>
            <?php if (!empty($prog['requirements'])): ?>
              <div class="kb-inset p-3 mb-3 small">
                <strong>Prerequisites:</strong> <?= e($prog['requirements']) ?>
              </div>
            <?php endif; ?>
          </div>

          <div class="pt-3 border-top d-flex justify-content-between align-items-center kb-num">
            <div>
              <div class="small text-muted">Program Tuition &amp; Assessment Fee</div>
              <strong class="fs-5 kb-text-navy"><?= formatPrice($prog['fee']) ?></strong>
            </div>
            <span class="small text-muted">Max <?= (int)$prog['max_capacity'] ?> / batch</span>
          </div>
        </div>
      </div>
    <?php endforeach; ?>
  </div>

  <!-- Live Upcoming & Ongoing Batch Schedules -->
  <div class="kb-card p-0 overflow-hidden">
    <div class="kb-panel-head">
      <div>
        <span class="kb-eyebrow">Open Enrollment Batches</span>
        <h2 class="h5 mb-0">Upcoming &amp; Active Training Schedules</h2>
      </div>
      <span class="small text-muted">Capacity is enforced in real time</span>
    </div>

    <div class="table-responsive">
      <table class="kb-table">
        <thead>
          <tr>
            <th scope="col">Batch Code</th>
            <th scope="col">Program</th>
            <th scope="col">Lead Instructor</th>
            <th scope="col">Training Dates &amp; Hours</th>
            <th scope="col">Location</th>
            <th scope="col">Remaining Slots</th>
            <th scope="col" class="text-end">Action</th>
          </tr>
        </thead>
        <tbody>
          <?php if (!empty($schedules)): ?>
            <?php foreach ($schedules as $sch): ?>
              <?php
              $liveEnrolled = getScheduleEnrolledCount((int)$sch['id'], $db);
              $cap          = (int)$sch['effective_capacity'];
              $remaining    = max(0, $cap - $liveEnrolled);
              ?>
              <tr>
                <td class="fw-bold kb-num"><?= e($sch['batch_code']) ?></td>
                <td>
                  <div class="fw-semibold"><?= e($sch['program_title']) ?></div>
                  <div class="small text-muted kb-num"><?= formatPrice($sch['fee']) ?></div>
                </td>
                <td>Coach <?= e($sch['instructor_first'] . ' ' . $sch['instructor_last']) ?></td>
                <td class="small kb-num">
                  <div><?= formatDate($sch['start_date']) ?> &ndash; <?= formatDate($sch['end_date']) ?></div>
                  <div class="text-muted"><?= e($sch['schedule_time']) ?></div>
                  <?php $batchSess = $sessionsByBatch[(int)$sch['id']] ?? []; ?>
                  <?php if (!empty($batchSess)): ?>
                    <details class="mt-2">
                      <summary class="small fw-semibold kb-text-ocean" style="cursor:pointer;">
                        View <?= count($batchSess) ?> scheduled sessions
                      </summary>
                      <div class="mt-1 ps-2 border-start">
                        <?php foreach ($batchSess as $bs): ?>
                          <div class="py-1">
                            <strong>Day <?= (int)$bs['session_number'] ?> (<?= formatDate($bs['session_date'], 'M d') ?>):</strong>
                            <?= e($bs['topic']) ?>
                            <span class="text-muted">(<?= e($bs['start_time']) ?>–<?= e($bs['end_time']) ?>)</span>
                          </div>
                        <?php endforeach; ?>
                      </div>
                    </details>
                  <?php endif; ?>
                </td>
                <td class="small"><?= e($sch['location']) ?></td>
                <td class="kb-num">
                  <?php if ($remaining > 0): ?>
                    <span class="kb-badge kb-badge-success"><?= $remaining ?> of <?= $cap ?> slots open</span>
                  <?php else: ?>
                    <span class="kb-badge kb-badge-danger">Batch Full (<?= $cap ?>/<?= $cap ?>)</span>
                  <?php endif; ?>
                </td>
                <td class="text-end">
                  <?php if ($remaining <= 0): ?>
                    <span class="kb-btn-outline disabled" aria-disabled="true">Full</span>
                  <?php elseif (isLoggedIn() && currentUserRole() === ROLE_TRAINEE): ?>
                    <a href="<?= e(BASE_URL) ?>/trainee/enrollments.php?schedule_id=<?= (int)$sch['id'] ?>" class="kb-btn-primary">
                      Apply to Batch
                    </a>
                  <?php else: ?>
                    <a href="<?= e(BASE_URL) ?>/public/register.php" class="kb-btn-outline">
                      Sign Up as Trainee
                    </a>
                  <?php endif; ?>
                </td>
              </tr>
            <?php endforeach; ?>
          <?php else: ?>
            <tr>
              <td colspan="7">
                <div class="kb-empty">
                  <span class="kb-empty-icon"><i class="bi bi-calendar2-x" aria-hidden="true"></i></span>
                  <p class="kb-empty-title mb-1">No open batches</p>
                  <p class="kb-empty-hint mb-3">New lifeguard training schedules are published here as soon as the academy opens enrollment.</p>
                  <a href="<?= e(BASE_URL) ?>/public/register.php" class="kb-btn-primary">Register as Trainee</a>
                </div>
              </td>
            </tr>
          <?php endif; ?>
        </tbody>
      </table>
    </div>
  </div>
</div>

<?php require_once __DIR__ . '/../includes/footer.php'; ?>
