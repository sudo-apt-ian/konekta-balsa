<?php
/**
 * ============================================================
 * WAVERESERVE — Public Floating Cottages Catalog (Phase 4)
 * ============================================================
 * Supports live filtering by check-in/check-out date range,
 * guest count, and stay type (overnight vs. day_use), computing
 * real-time availability (isCottageAvailable) and stay quotes.
 * ============================================================
 */
require_once __DIR__ . '/../config/session.php';
require_once __DIR__ . '/../config/database.php';
require_once __DIR__ . '/../config/constants.php';
require_once __DIR__ . '/../includes/functions.php';
require_once __DIR__ . '/../includes/auth.php';

$db = db();

$checkIn     = trim((string)($_GET['check_in'] ?? ''));
$checkOut    = trim((string)($_GET['check_out'] ?? ''));
$guests      = max(1, (int)($_GET['guests'] ?? 1));
$bookingType = (string)($_GET['booking_type'] ?? 'overnight');
if (!in_array($bookingType, ['overnight', 'day_use'], true)) {
    $bookingType = 'overnight';
}

$hasDateFilter = false;
$dateError     = '';

if ($checkIn !== '' && $checkOut !== '') {
    $dIn  = DateTimeImmutable::createFromFormat('!Y-m-d', $checkIn);
    $dOut = DateTimeImmutable::createFromFormat('!Y-m-d', $checkOut);
    if (!$dIn || !$dOut || $dIn->format('Y-m-d') !== $checkIn || $dOut->format('Y-m-d') !== $checkOut) {
        $dateError = 'Please enter valid check-in and check-out dates.';
    } elseif ($dIn < new DateTimeImmutable('today') || $dOut <= $dIn) {
        $dateError = 'Check-in must be today or later, and check-out must be after check-in.';
    } else {
        $hasDateFilter = true;
    }
}

$stmt = $db->prepare(
    "SELECT c.*,
            (SELECT GROUP_CONCAT(a.name ORDER BY a.id ASC SEPARATOR '|')
             FROM cottage_amenities ca
             JOIN amenities a ON a.id = ca.amenity_id
             WHERE ca.cottage_id = c.id) AS amenity_list
     FROM cottages c
     WHERE c.status = 'available'
       AND c.capacity >= ?
     ORDER BY c.sort_order ASC, c.id ASC"
);
$stmt->execute([$guests]);
$allCottages = $stmt->fetchAll();

$cottages = [];
foreach ($allCottages as $c) {
    $c['is_available_for_dates'] = true;
    $c['quoted_total'] = null;
    if ($hasDateFilter) {
        $c['is_available_for_dates'] = isCottageAvailable((int)$c['id'], $checkIn, $checkOut);
        $c['quoted_total'] = calculateCottageTotal($c, $checkIn, $checkOut, $bookingType, $guests);
    }
    $cottages[] = $c;
}
$packageInclusions = getCottagePackageInclusions();

$pageTitle = 'Floating Cottages & Availability — ' . APP_NAME;
require_once __DIR__ . '/../includes/header.php';
?>

<div class="container py-5">
  <div class="d-flex flex-wrap justify-content-between align-items-end mb-4 gap-3">
    <div>
      <span class="kb-eyebrow">The Mooring Fleet</span>
      <h1 class="h2 mb-1">Floating Cottages &amp; Availability</h1>
      <p class="mb-0 kb-text-ink">
        Filter by your preferred dates, group size, and stay type to check real-time mooring availability.
      </p>
    </div>
    <?php if (isLoggedIn() && currentUserRole() === ROLE_GUEST): ?>
      <a href="<?= e(BASE_URL) ?>/guest/reservations.php" class="kb-btn-outline">
        <i class="bi bi-calendar2-check"></i> My Reservations
      </a>
    <?php endif; ?>
  </div>

  <!-- Live Availability Filter Bar -->
  <form method="GET" action="" class="kb-card p-3 p-md-4 mb-4">
    <div class="row g-3 align-items-end">
      <div class="col-md-3 col-sm-6">
        <label for="check_in" class="form-label small fw-bold mb-1">Check-In Date</label>
        <input type="date" class="form-control" id="check_in" name="check_in"
               min="<?= e(date('Y-m-d')) ?>" value="<?= e($checkIn) ?>" />
      </div>
      <div class="col-md-3 col-sm-6">
        <label for="check_out" class="form-label small fw-bold mb-1">Check-Out Date</label>
        <input type="date" class="form-control" id="check_out" name="check_out"
               min="<?= e(date('Y-m-d', strtotime('+1 day'))) ?>" value="<?= e($checkOut) ?>" />
      </div>
      <div class="col-md-2 col-sm-6">
        <label for="guests" class="form-label small fw-bold mb-1">Group Size (Pax)</label>
        <select class="form-select" id="guests" name="guests">
          <?php foreach ([1, 2, 4, 6, 8, 10, 12, 15, 16, 20] as $g): ?>
            <option value="<?= $g ?>" <?= $guests === $g ? 'selected' : '' ?>><?= $g ?>+ guest<?= $g > 1 ? 's' : '' ?></option>
          <?php endforeach; ?>
        </select>
      </div>
      <div class="col-md-2 col-sm-6">
        <label for="booking_type" class="form-label small fw-bold mb-1">Stay Type</label>
        <select class="form-select" id="booking_type" name="booking_type">
          <option value="overnight" <?= $bookingType === 'overnight' ? 'selected' : '' ?>>Overnight (2PM–12PM)</option>
          <option value="day_use" <?= $bookingType === 'day_use' ? 'selected' : '' ?>>Daytour (7AM–5PM)</option>
        </select>
      </div>
      <div class="col-md-2 col-12 d-flex gap-2">
        <button type="submit" class="kb-btn-primary flex-grow-1">
          <i class="bi bi-funnel"></i> Filter
        </button>
        <?php if ($checkIn !== '' || $checkOut !== '' || $guests > 1): ?>
          <a href="<?= e(BASE_URL) ?>/public/cottages.php" class="kb-btn-outline px-2" title="Clear filters">
            <i class="bi bi-x-lg"></i>
          </a>
        <?php endif; ?>
      </div>
    </div>

    <?php if ($dateError): ?>
      <div class="alert alert-warning py-2 px-3 mt-3 mb-0 small">
        <i class="bi bi-exclamation-triangle me-1"></i><?= e($dateError) ?>
      </div>
    <?php elseif ($hasDateFilter): ?>
      <div class="small mt-3 pt-2 border-top kb-text-ink">
        Showing availability for <strong><?= formatDate($checkIn) ?></strong> to <strong><?= formatDate($checkOut) ?></strong>
        (<?= e($bookingType === 'day_use' ? 'Daytour 7AM–5PM' : 'Overnight Stay 2PM–12PM') ?> &middot; <?= $guests ?>+ guests).
      </div>
    <?php endif; ?>
  </form>

  <!-- Cottage Cards -->
  <div class="row g-4">
    <?php if (!empty($cottages)): ?>
      <?php foreach ($cottages as $cottage): ?>
        <?php
        $amenities = !empty($cottage['amenity_list']) ? explode('|', $cottage['amenity_list']) : [];
        $avail     = (bool)$cottage['is_available_for_dates'];
        $rateTiers = getCottageRateTiers($cottage)['tiers'];
        $queryArgs = http_build_query(array_filter([
            'cottage_id'   => (int)$cottage['id'],
            'check_in'     => $checkIn,
            'check_out'    => $checkOut,
            'guests_count' => $guests > 1 ? $guests : null,
            'booking_type' => $bookingType,
        ]));
        ?>
        <div class="col-lg-6">
          <div class="kb-card h-100 d-flex flex-column overflow-hidden">
            <div class="position-relative">
              <img src="<?= e(cottageImageUrl($cottage['featured_image'])) ?>"
                   alt="<?= e($cottage['name']) ?>"
                   class="kb-cover kb-cover--card" />
              <div class="position-absolute top-0 end-0 m-3">
                <?php if ($hasDateFilter): ?>
                  <?php if ($avail): ?>
                    <span class="kb-badge kb-badge-success"><i class="bi bi-check-circle me-1"></i>Available for Selected Dates</span>
                  <?php else: ?>
                    <span class="kb-badge kb-badge-danger"><i class="bi bi-slash-circle me-1"></i>Booked / Maintenance on Dates</span>
                  <?php endif; ?>
                <?php else: ?>
                  <span class="kb-badge kb-badge-ink">
                    Up to <?= (int)$cottage['capacity'] ?> Guests
                  </span>
                <?php endif; ?>
              </div>
            </div>

            <div class="p-4 d-flex flex-column flex-grow-1">
              <div class="small fw-semibold mb-1 kb-text-ocean">
                <i class="bi bi-geo-alt me-1"></i><?= e($cottage['location_spot'] ?? 'Labunusan Sandbar — Docking Area') ?>
                &middot; Capacity: <?= (int)$cottage['capacity'] ?> guests
              </div>
              <h2 class="h4 mb-2"><?= e($cottage['name']) ?></h2>
              <p class="small mb-3 kb-text-ink">
                <?= e(getCottageShortDescription($cottage)) ?>
              </p>

              <!-- Key Inclusions / Highlights -->
              <div class="d-flex flex-wrap gap-2 mb-3">
                <span class="badge bg-light text-secondary border fw-normal py-1 px-2">
                  <i class="bi bi-people me-1 text-primary"></i>Up to <?= (int)$cottage['capacity'] ?> Guests
                </span>
                <span class="badge bg-light text-secondary border fw-normal py-1 px-2">
                  <i class="bi bi-water me-1 text-info"></i>2 Kayaks Included
                </span>
                <span class="badge bg-light text-secondary border fw-normal py-1 px-2">
                  <i class="bi bi-sun me-1 text-warning"></i>Solar Powered
                </span>
                <span class="badge bg-light text-secondary border fw-normal py-1 px-2">
                  <i class="bi bi-compass me-1 text-success"></i>4 Island Tours
                </span>
              </div>

              <?php if (!empty($amenities)): ?>
                <div class="d-flex flex-wrap gap-1 mb-3">
                  <?php foreach (array_slice($amenities, 0, 5) as $am): ?>
                    <span class="kb-chip"><?= e($am) ?></span>
                  <?php endforeach; ?>
                  <?php if (count($amenities) > 5): ?>
                    <span class="kb-chip">+<?= count($amenities) - 5 ?> more</span>
                  <?php endif; ?>
                </div>
              <?php endif; ?>

              <div class="mt-auto pt-3 border-top d-flex flex-wrap justify-content-between align-items-center gap-3">
                <div class="kb-num">
                  <?php if ($hasDateFilter && $cottage['quoted_total'] !== null): ?>
                    <div class="small text-muted">Quoted Total (<?= e($bookingType === 'day_use' ? 'Daytour' : 'Overnight') ?>)</div>
                    <strong class="fs-5 kb-text-navy"><?= formatPrice($cottage['quoted_total']) ?></strong>
                  <?php else: ?>
                    <div class="small text-muted">Starting Rates (10 pax below)</div>
                    <strong class="fs-5 kb-text-navy"><?= formatPrice($cottage['day_use_price'] ?: 8500) ?></strong>
                    <span class="small text-muted">Daytour</span>
                    &middot;
                    <strong class="fs-6 kb-text-ocean"><?= formatPrice($cottage['base_price']) ?></strong>
                    <span class="small text-muted">Overnight</span>
                  <?php endif; ?>
                </div>

                <div class="d-flex gap-2">
                  <a href="<?= e(BASE_URL) ?>/public/cottage.php?slug=<?= e($cottage['slug']) ?>&amp;<?= e($queryArgs) ?>" class="kb-btn-outline">
                    Details
                  </a>
                  <?php if ($avail): ?>
                    <a href="<?= e(BASE_URL) ?>/guest/cottages.php?<?= e($queryArgs) ?>" class="kb-btn-primary">
                      Reserve Now
                    </a>
                  <?php else: ?>
                    <a href="<?= e(BASE_URL) ?>/public/cottage.php?slug=<?= e($cottage['slug']) ?>" class="btn btn-secondary btn-sm disabled" aria-disabled="true">
                      Unavailable
                    </a>
                  <?php endif; ?>
                </div>
              </div>
            </div>
          </div>
        </div>
      <?php endforeach; ?>
    <?php else: ?>
      <div class="col-12">
        <div class="kb-card p-0 overflow-hidden">
          <div class="kb-empty py-5">
            <span class="kb-empty-icon"><i class="bi bi-house-door" aria-hidden="true"></i></span>
            <p class="kb-empty-title mb-1">No cottages match your current filter</p>
            <p class="kb-empty-hint mb-3">Try lowering the minimum guest capacity or selecting different dates.</p>
            <a href="<?= e(BASE_URL) ?>/public/cottages.php" class="kb-btn-primary">Reset Filters</a>
          </div>
        </div>
      </div>
    <?php endif; ?>
  </div>
</div>

<?php require_once __DIR__ . '/../includes/footer.php'; ?>
