<?php
/**
 * ============================================================
 * KONEKTA BALSA — Research Reservation Dashboard
 * ============================================================
 * Dedicated dashboard for Researchers and accessible to any
 * logged-in Guest who submits marine research reservations.
 * ============================================================
 */
require_once __DIR__ . '/../config/session.php';
require_once __DIR__ . '/../config/database.php';
require_once __DIR__ . '/../config/constants.php';
require_once __DIR__ . '/../includes/functions.php';
require_once __DIR__ . '/../includes/auth.php';

requireRole(ROLE_RESEARCHER);

$user = currentUser();
$uid  = (int)$user['id'];
$db   = db();

$stmtCounts = $db->prepare('SELECT status, COUNT(*) AS cnt FROM research_reservations WHERE user_id = ? GROUP BY status');
$stmtCounts->execute([$uid]);
$byStatus = [];
while ($row = $stmtCounts->fetch()) {
    $byStatus[$row['status']] = (int)$row['cnt'];
}

$totalRequests  = array_sum($byStatus);
$pendingCount   = $byStatus['pending'] ?? 0;
$approvedCount  = ($byStatus['approved'] ?? 0) + ($byStatus['ongoing'] ?? 0);
$completedCount = $byStatus['completed'] ?? 0;

$stmtRecent = $db->prepare(
    "SELECT rr.*, c.name AS cottage_name
     FROM research_reservations rr
     LEFT JOIN cottages c ON c.id = rr.cottage_id
     WHERE rr.user_id = ?
     ORDER BY rr.created_at DESC
     LIMIT 6"
);
$stmtRecent->execute([$uid]);
$recentProjects = $stmtRecent->fetchAll();

$pageTitle = 'Research Dashboard — ' . APP_NAME;
include __DIR__ . '/../includes/header.php';
?>

<section class="kb-page-header">
  <div class="container">
    <div class="d-flex flex-wrap justify-content-between align-items-end gap-3">
      <div>
        <span class="kb-eyebrow kb-eyebrow-sand">Marine Research Portal</span>
        <h1 class="display-6 mb-1">Welcome, <?= e($user['first_name']) ?></h1>
        <p class="mb-0">Submit marine fieldwork proposals, upload endorsement documents, and track admin approval.</p>
      </div>
      <div class="d-flex flex-wrap gap-2">
        <a href="<?= e(BASE_URL) ?>/researcher/new-project.php" class="kb-btn-sand">
          <i class="bi bi-calendar2-plus" aria-hidden="true"></i> New Research Reservation
        </a>
        <a href="<?= e(BASE_URL) ?>/researcher/projects.php" class="btn btn-outline-light">
          My Research Requests
        </a>
        <a href="<?= e(BASE_URL) ?>/public/research.php" class="btn btn-outline-light">
          Station Guidelines
        </a>
      </div>
    </div>
  </div>
</section>

<section class="kb-section">
  <div class="container">
    <div class="row g-3 mb-4">
      <div class="col-md-3 col-6">
        <div class="kb-stat-box<?= $totalRequests === 0 ? ' is-quiet' : '' ?>">
          <div class="kb-stat-head">
            <div class="kb-stat-label">Total Requests</div>
            <i class="bi bi-journal-richtext kb-stat-icon" aria-hidden="true"></i>
          </div>
          <div class="kb-stat-val"><?= $totalRequests ?></div>
          <div class="kb-meta mt-2">All submissions</div>
        </div>
      </div>
      <div class="col-md-3 col-6">
        <div class="kb-stat-box<?= $pendingCount === 0 ? ' is-quiet' : '' ?>">
          <div class="kb-stat-head">
            <div class="kb-stat-label">Pending Review</div>
            <i class="bi bi-hourglass-split kb-stat-icon" aria-hidden="true"></i>
          </div>
          <div class="kb-stat-val"><?= $pendingCount ?></div>
          <div class="kb-meta mt-2">Awaiting admin approval</div>
        </div>
      </div>
      <div class="col-md-3 col-6">
        <div class="kb-stat-box<?= $approvedCount === 0 ? ' is-quiet' : '' ?>">
          <div class="kb-stat-head">
            <div class="kb-stat-label">Approved / Ongoing</div>
            <i class="bi bi-check2-circle kb-stat-icon" aria-hidden="true"></i>
          </div>
          <div class="kb-stat-val"><?= $approvedCount ?></div>
          <div class="kb-meta mt-2">Cleared for fieldwork</div>
        </div>
      </div>
      <div class="col-md-3 col-6">
        <div class="kb-stat-box<?= $completedCount === 0 ? ' is-quiet' : '' ?>">
          <div class="kb-stat-head">
            <div class="kb-stat-label">Completed</div>
            <i class="bi bi-award kb-stat-icon" aria-hidden="true"></i>
          </div>
          <div class="kb-stat-val"><?= $completedCount ?></div>
          <div class="kb-meta mt-2">Finished studies</div>
        </div>
      </div>
    </div>

    <div class="kb-card p-0 overflow-hidden">
      <div class="kb-panel-head">
        <div>
          <span class="kb-eyebrow">Recent Activity</span>
          <h2 class="h5 mb-0">Your Research Reservations</h2>
        </div>
        <a href="<?= e(BASE_URL) ?>/researcher/projects.php" class="btn btn-outline-secondary btn-sm fw-semibold">
          View All &rarr;
        </a>
      </div>

      <?php if (empty($recentProjects)): ?>
        <div class="kb-empty">
          <span class="kb-empty-icon"><i class="bi bi-journal-plus" aria-hidden="true"></i></span>
          <h3 class="kb-empty-title mb-1">No research reservations yet</h3>
          <p class="kb-empty-hint mb-3">Ready to schedule fieldwork in Calatagan? Submit your study title, dates, and endorsement letter online.</p>
          <a href="<?= e(BASE_URL) ?>/researcher/new-project.php" class="kb-btn-primary">
            <i class="bi bi-calendar2-plus" aria-hidden="true"></i> Submit Research Reservation
          </a>
        </div>
      <?php else: ?>
        <div class="table-responsive">
          <table class="table kb-table mb-0 align-middle">
            <thead>
              <tr>
                <th>Reference &amp; Study</th>
                <th>Type</th>
                <th>Fieldwork Dates</th>
                <th>Floating Base</th>
                <th>Status</th>
              </tr>
            </thead>
            <tbody>
              <?php foreach ($recentProjects as $proj): ?>
                <tr>
                  <td>
                    <div class="small text-muted kb-num"><?= e($proj['reference_code']) ?></div>
                    <div class="fw-semibold"><?= e($proj['title']) ?></div>
                    <?php if (!empty($proj['institution'])): ?>
                      <div class="small text-muted"><?= e($proj['institution']) ?></div>
                    <?php endif; ?>
                  </td>
                  <td class="small"><?= e(RESEARCH_TYPES[$proj['research_type']] ?? ucfirst((string)$proj['research_type'])) ?></td>
                  <td class="small kb-num">
                    <?= e(formatDate($proj['start_date'])) ?><br />
                    <span class="text-muted">to <?= e(formatDate($proj['end_date'])) ?></span>
                  </td>
                  <td class="small"><?= e($proj['cottage_name'] ?: 'Shore / Boat Access Only') ?></td>
                  <td><?= statusBadge((string)$proj['status'], RESEARCH_STATUS_LABELS, RESEARCH_STATUS_COLORS) ?></td>
                </tr>
              <?php endforeach; ?>
            </tbody>
          </table>
        </div>
      <?php endif; ?>
    </div>
  </div>
</section>

<?php include __DIR__ . '/../includes/footer.php'; ?>
