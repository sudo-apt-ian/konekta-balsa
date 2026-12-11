<?php
/**
 * ============================================================
 * WAVERESERVE — Guided Water Activities Catalog (Phase 4)
 * ============================================================
 * Displays all active water activities from MySQL with search
 * and duration filtering.
 * ============================================================
 */
require_once __DIR__ . '/../config/session.php';
require_once __DIR__ . '/../config/database.php';
require_once __DIR__ . '/../config/constants.php';
require_once __DIR__ . '/../includes/functions.php';
require_once __DIR__ . '/../includes/auth.php';

$db = db();

$search     = trim((string)($_GET['q'] ?? ''));
$maxDur     = filter_input(INPUT_GET, 'max_duration', FILTER_VALIDATE_INT) ?: 0;
$typeFilter = trim((string)($_GET['type'] ?? 'all'));

$sql    = 'SELECT * FROM water_activities WHERE is_active = 1';
$params = [];

if ($search !== '') {
    $sql .= ' AND (name LIKE ? OR description LIKE ? OR equipment_included LIKE ?)';
    $like = '%' . $search . '%';
    $params[] = $like;
    $params[] = $like;
    $params[] = $like;
}
if ($maxDur > 0) {
    $sql .= ' AND duration_minutes <= ?';
    $params[] = $maxDur;
}
if ($typeFilter === 'free') {
    $sql .= ' AND price <= 0';
} elseif ($typeFilter === 'paid') {
    $sql .= ' AND price > 0';
}

$sql .= ' ORDER BY price ASC, id ASC';
$stmt = $db->prepare($sql);
$stmt->execute($params);
$activities = $stmt->fetchAll();

$pageTitle = 'Guided Water Activities — ' . APP_NAME;
require_once __DIR__ . '/../includes/header.php';
?>

<div class="container py-5">
  <div class="d-flex flex-wrap justify-content-between align-items-end mb-4 gap-3">
    <div>
      <span class="kb-eyebrow">Lagoon Excursions &amp; Clinics</span>
      <h1 class="h2 mb-1">Guided Water Activities</h1>
      <p class="mb-0 kb-text-ink">
        Add guided kayaking, coral sanctuary snorkeling, outrigger sailing, or freediving clinics to any floating cottage stay.
      </p>
    </div>
    <a href="<?= e(BASE_URL) ?>/guest/cottages.php" class="kb-btn-primary">
      <i class="bi bi-calendar-plus"></i> Book Cottage &amp; Add Activities
    </a>
  </div>

  <!-- Search & Duration Filter -->
  <form method="GET" action="" class="kb-card p-3 mb-4">
    <div class="row g-2 align-items-end">
      <div class="col-md-5">
        <label class="form-label small fw-bold mb-1" for="q">Search Activity or Equipment</label>
        <input type="text" class="form-control" id="q" name="q"
               value="<?= e($search) ?>" placeholder="e.g., kayak, snorkel, banana boat, sunset, jetski..." />
      </div>
      <div class="col-md-3">
        <label class="form-label small fw-bold mb-1" for="max_duration">Session Duration</label>
        <select class="form-select" id="max_duration" name="max_duration">
          <option value="0" <?= $maxDur === 0 ? 'selected' : '' ?>>All durations</option>
          <option value="60" <?= $maxDur === 60 ? 'selected' : '' ?>>Up to 60 minutes</option>
          <option value="90" <?= $maxDur === 90 ? 'selected' : '' ?>>Up to 90 minutes</option>
          <option value="120" <?= $maxDur === 120 ? 'selected' : '' ?>>Up to 120 minutes</option>
        </select>
      </div>
      <div class="col-md-2">
        <label class="form-label small fw-bold mb-1" for="type">Activity Type</label>
        <select class="form-select" id="type" name="type">
          <option value="all" <?= $typeFilter === 'all' ? 'selected' : '' ?>>All Types</option>
          <option value="free" <?= $typeFilter === 'free' ? 'selected' : '' ?>>Free / Included</option>
          <option value="paid" <?= $typeFilter === 'paid' ? 'selected' : '' ?>>Paid Rentals</option>
        </select>
      </div>
      <div class="col-md-2 d-flex gap-2">
        <button type="submit" class="kb-btn-primary flex-grow-1">Filter</button>
        <?php if ($search !== '' || $maxDur > 0 || $typeFilter !== 'all'): ?>
          <a href="<?= e(BASE_URL) ?>/public/activities.php" class="kb-btn-outline px-2" title="Clear"><i class="bi bi-x-lg"></i></a>
        <?php endif; ?>
      </div>
    </div>
  </form>

  <div class="row g-4">
    <?php if (!empty($activities)): ?>
      <?php foreach ($activities as $act): ?>
        <div class="col-md-6">
          <div class="kb-card p-4 h-100 d-flex flex-column justify-content-between">
            <div>
              <div class="d-flex justify-content-between align-items-start gap-2 mb-2">
                <div class="d-flex flex-wrap gap-1">
                  <span class="kb-chip"><i class="bi bi-clock"></i> <?= (int)$act['duration_minutes'] ?> mins</span>
                  <span class="kb-chip"><i class="bi bi-people"></i> Max <?= (int)$act['max_participants'] ?> guests</span>
                  <span class="kb-chip">Ages <?= (int)($act['min_age'] ?? 6) ?>+</span>
                  <?php if (!empty($act['requires_lifeguard'])): ?>
                    <span class="kb-chip"><i class="bi bi-shield-check text-success"></i> Lifeguard Guide Included</span>
                  <?php endif; ?>
                </div>
                <div class="text-end kb-num">
                  <?php if ((float)$act['price'] <= 0): ?>
                    <span class="badge bg-success text-white px-2 py-1 fw-bold fs-6"><i class="bi bi-gift-fill me-1"></i>FREE / Included</span>
                  <?php else: ?>
                    <strong class="fs-5 kb-text-navy"><?= formatPrice($act['price']) ?></strong>
                  <?php endif; ?>
                </div>
              </div>

              <h2 class="h4 mt-2 mb-2"><?= e($act['name']) ?></h2>
              <p class="small mb-3 kb-text-ink">
                <?= e($act['description']) ?>
              </p>

              <?php if (!empty($act['equipment_included'])): ?>
                <div class="kb-inset p-3 mb-3 small">
                  <strong>Equipment Provided:</strong> <?= e($act['equipment_included']) ?>
                </div>
              <?php endif; ?>
            </div>

            <div class="pt-3 border-top d-flex justify-content-between align-items-center">
              <span class="small text-muted">Available daily during cottage stays</span>
              <a href="<?= e(BASE_URL) ?>/guest/cottages.php?activity_id=<?= (int)$act['id'] ?>" class="kb-btn-outline btn-sm">
                Reserve with Cottage &rarr;
              </a>
            </div>
          </div>
        </div>
      <?php endforeach; ?>
    <?php else: ?>
      <div class="col-12">
        <div class="kb-card p-0 overflow-hidden">
          <div class="kb-empty py-5">
            <span class="kb-empty-icon"><i class="bi bi-water" aria-hidden="true"></i></span>
            <p class="kb-empty-title mb-1">No water activities matched your search</p>
            <p class="kb-empty-hint mb-3">Try a different keyword or broaden the session duration filter.</p>
            <a href="<?= e(BASE_URL) ?>/public/activities.php" class="kb-btn-primary">Show All Activities</a>
          </div>
        </div>
      </div>
    <?php endif; ?>
  </div>
</div>

<?php require_once __DIR__ . '/../includes/footer.php'; ?>

