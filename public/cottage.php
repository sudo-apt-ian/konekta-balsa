<?php
/**
 * ============================================================
 * WAVERESERVE — Floating Cottage Detail Page (Phase 4)
 * ============================================================
 * Displays full specifications, mooring location, rate table,
 * amenities, upcoming maintenance windows, and a live date
 * availability & stay quote calculator.
 * ============================================================
 */
require_once __DIR__ . '/../config/session.php';
require_once __DIR__ . '/../config/database.php';
require_once __DIR__ . '/../config/constants.php';
require_once __DIR__ . '/../includes/functions.php';
require_once __DIR__ . '/../includes/auth.php';

$db   = db();
$slug = trim((string)($_GET['slug'] ?? ''));
$id   = filter_input(INPUT_GET, 'id', FILTER_VALIDATE_INT) ?: filter_input(INPUT_GET, 'cottage_id', FILTER_VALIDATE_INT);

if ($slug !== '') {
    $stmt = $db->prepare('SELECT * FROM cottages WHERE slug = ? LIMIT 1');
    $stmt->execute([$slug]);
} elseif ($id) {
    $stmt = $db->prepare('SELECT * FROM cottages WHERE id = ? LIMIT 1');
    $stmt->execute([$id]);
} else {
    $stmt = $db->query('SELECT * FROM cottages ORDER BY sort_order ASC, id ASC LIMIT 1');
}

$cottage = $stmt->fetch();
if (!$cottage) {
    setFlash('warning', 'The requested floating cottage was not found.');
    header('Location: ' . BASE_URL . '/public/cottages.php');
    exit;
}

$cottageId = (int)$cottage['id'];

// Fetch amenities
$stmtAm = $db->prepare(
    'SELECT a.name, a.icon
     FROM cottage_amenities ca
     JOIN amenities a ON a.id = ca.amenity_id
     WHERE ca.cottage_id = ?
     ORDER BY a.id ASC'
);
$stmtAm->execute([$cottageId]);
$amenities = $stmtAm->fetchAll();

// Fetch upcoming maintenance blackouts (next 6 months for visual calendar)
$calendarHorizon = date('Y-m-d', strtotime('+6 months'));
$stmtBlackouts = $db->prepare(
    'SELECT start_date, end_date, reason
     FROM cottage_blackouts
     WHERE cottage_id = ? AND end_date >= CURDATE() AND start_date <= ?
     ORDER BY start_date ASC'
);
$stmtBlackouts->execute([$cottageId, $calendarHorizon]);
$blackouts = $stmtBlackouts->fetchAll();

// Fetch upcoming booked date windows (non-cancelled) for visual monthly calendar
expireStaleReservationHolds($db);
$stmtBooked = $db->prepare(
    "SELECT check_in, check_out, booking_type, status
     FROM reservations
     WHERE cottage_id = ?
       AND status NOT IN ('cancelled', 'no_show')
       AND (CASE WHEN booking_type = 'day_use' OR check_out <= check_in
                 THEN DATE_ADD(check_in, INTERVAL 1 DAY)
                 ELSE check_out END) >= CURDATE()
       AND check_in <= ?
     ORDER BY check_in ASC"
);
$stmtBooked->execute([$cottageId, $calendarHorizon]);
$upcomingBooked = $stmtBooked->fetchAll();

// Compact JSON payload for the interactive monthly availability calendar
$calendarPayload = [
    'today'     => date('Y-m-d'),
    'booked'    => array_map(static function (array $b): array {
        $start = (string)$b['check_in'];
        $type  = (string)($b['booking_type'] ?? 'overnight');
        $end   = (string)$b['check_out'];
        if ($type === 'day_use' || $end <= $start) {
            $end = (new DateTimeImmutable($start))->modify('+1 day')->format('Y-m-d');
        }
        return [
            'start'  => $start,
            'end'    => $end,
            'status' => (string)$b['status'],
        ];
    }, $upcomingBooked),
    'blackouts' => array_map(static function (array $bl): array {
        $start = (string)$bl['start_date'];
        $end   = (string)$bl['end_date'];
        if ($end <= $start) {
            $end = (new DateTimeImmutable($start))->modify('+1 day')->format('Y-m-d');
        }
        return [
            'start'  => $start,
            'end'    => $end,
            'reason' => (string)($bl['reason'] ?: 'Scheduled maintenance'),
        ];
    }, $blackouts),
];

// Quote calculator inputs
$checkIn     = trim((string)($_GET['check_in'] ?? date('Y-m-d', strtotime('+3 days'))));
$checkOut    = trim((string)($_GET['check_out'] ?? date('Y-m-d', strtotime('+5 days'))));
$guestsCount = max(1, min((int)$cottage['capacity'], (int)($_GET['guests_count'] ?? $_GET['guests'] ?? 10)));
$bookingType = (string)($_GET['booking_type'] ?? 'overnight');
if (!in_array($bookingType, ['overnight', 'day_use'], true)) {
    $bookingType = 'overnight';
}

$isAvailable = isCottageAvailable($cottageId, $checkIn, $checkOut);
$quotedTotal = calculateCottageTotal($cottage, $checkIn, $checkOut, $bookingType, $guestsCount);
$dpRequired  = calculateReservationFee($quotedTotal);
$rateTiers   = getCottageRateTiers($cottage);
$inclusions  = getCottagePackageInclusions();

$pageTitle = $cottage['name'] . ' — ' . APP_NAME;
require_once __DIR__ . '/../includes/header.php';
?>

<div class="container py-5">
  <div class="mb-3">
    <a href="<?= e(BASE_URL) ?>/public/cottages.php" class="small fw-semibold">
      <i class="bi bi-arrow-left me-1"></i>Back to All Floating Cottages
    </a>
  </div>

  <div class="row g-4">
    <!-- Left Column: Visual & Specifications -->
    <div class="col-lg-7">
      <div class="kb-card overflow-hidden mb-4">
        <img src="<?= e(cottageImageUrl($cottage['featured_image'])) ?>"
             alt="<?= e($cottage['name']) ?>"
             class="kb-cover kb-cover--detail" />
        <div class="p-4">
          <div class="d-flex flex-wrap justify-content-between align-items-center gap-2 mb-2">
            <span class="kb-eyebrow mb-0"><i class="bi bi-geo-alt me-1"></i><?= e($cottage['location_spot'] ?? 'Labunusan Sandbar — Docking Area') ?></span>
            <span class="kb-chip"><i class="bi bi-people"></i> Up to <?= (int)$cottage['capacity'] ?> guests (including children below 5)</span>
          </div>
          <h1 class="h2 mb-3"><?= e($cottage['name']) ?></h1>
          <?php
          $rawDesc = trim((string)($cottage['description'] ?? ''));
          $displayDesc = ($rawDesc !== '' && !preg_match('/^DAYTOUR\b/i', $rawDesc))
              ? $rawDesc
              : getCottageShortDescription($cottage);
          ?>
          <p class="mb-4 kb-text-ink">
            <?= e($displayDesc) ?>
          </p>

          <h2 class="h5 mb-3">Published Mooring Rates</h2>
          <div class="table-responsive mb-3">
            <table class="kb-table kb-num">
              <thead>
                <tr>
                  <th scope="col">Guest Capacity Tier</th>
                  <th scope="col">DAYTOUR (7:00 AM – 5:00 PM · 10 Hours)</th>
                  <th scope="col">OVERNIGHT (Day 01 Check-in 2:00 PM / Day 02 Check-out 12:00 PM · 22 Hours Consumables)</th>
                </tr>
              </thead>
              <tbody>
                <?php foreach ($rateTiers['tiers'] as $tier): ?>
                  <tr>
                    <td class="fw-bold"><?= e($tier['label']) ?></td>
                    <td class="fw-semibold kb-text-ocean"><?= formatPrice($tier['daytour']) ?></td>
                    <td class="fw-semibold kb-text-navy"><?= formatPrice($tier['overnight']) ?></td>
                  </tr>
                <?php endforeach; ?>
              </tbody>
            </table>
          </div>

          <div class="kb-inset p-3 mb-4 small">
            <div class="fw-bold mb-1"><i class="bi bi-clock-history me-1 kb-text-ocean"></i>Rate &amp; Schedule Notes:</div>
            <ul class="mb-0 ps-3">
              <li><strong>DAYTOUR:</strong> 7:00 AM to 5:00 PM (10 Hours) &mdash; 10 pax below = <strong>₱8,500.00</strong> &middot; 12–15 persons = <strong>₱10,000.00</strong> &middot; 16–20 persons = <strong>₱12,500.00</strong></li>
              <li><strong>OVERNIGHT:</strong> Day 01 check-in 2:00 PM / Day 02 check-out 12:00 PM (22 Hours Consumables) &mdash; 10 pax below = <strong>₱12,000.00</strong> &middot; 12–15 persons = <strong>₱15,000.00</strong> &middot; 16–20 persons = <strong>₱20,000.00</strong></li>
            </ul>
          </div>

          <!-- Package Inclusions from Official Spec -->
          <div class="row g-3 mb-4">
            <div class="col-md-6">
              <div class="kb-inset p-3 h-100">
                <h2 class="h6 fw-bold mb-2"><i class="bi bi-house-check me-1 kb-text-ocean"></i>What's Inside:</h2>
                <ul class="list-unstyled small mb-0">
                  <?php foreach ($inclusions['whats_inside'] as $item): ?>
                    <li class="mb-1"><i class="bi bi-check2-circle text-success me-1"></i><?= e($item) ?></li>
                  <?php endforeach; ?>
                </ul>
              </div>
            </div>
            <div class="col-md-6">
              <div class="kb-inset p-3 h-100">
                <h2 class="h6 fw-bold mb-2"><i class="bi bi-gift me-1 kb-text-ocean"></i>Freebies Included:</h2>
                <ul class="list-unstyled small mb-0">
                  <?php foreach ($inclusions['freebies'] as $item): ?>
                    <li class="mb-1"><i class="bi bi-check2-circle text-success me-1"></i><?= e($item) ?></li>
                  <?php endforeach; ?>
                </ul>
              </div>
            </div>
            <div class="col-12">
              <div class="kb-inset p-3">
                <h2 class="h6 fw-bold mb-2"><i class="bi bi-compass me-1 kb-text-ocean"></i>Tours Destinations Included:</h2>
                <div class="row g-2 small">
                  <?php foreach ($inclusions['tour_destinations'] as $dest): ?>
                    <div class="col-sm-6">
                      <i class="bi bi-geo-alt-fill text-primary me-1"></i><?= e($dest) ?>
                    </div>
                  <?php endforeach; ?>
                </div>
              </div>
            </div>
          </div>

          <?php if (!empty($amenities)): ?>
            <h2 class="h5 mb-3">Onboard Amenities &amp; Safety Gear</h2>
            <div class="row g-2">
              <?php foreach ($amenities as $am): ?>
                <div class="col-sm-6 col-md-4">
                  <div class="kb-chip w-100 py-2 px-3">
                    <i class="bi <?= e($am['icon'] ?: 'bi-check2-circle') ?> kb-text-ocean"></i>
                    <span><?= e($am['name']) ?></span>
                  </div>
                </div>
              <?php endforeach; ?>
            </div>
          <?php endif; ?>
        </div>
      </div>

      <!-- Interactive Visual Monthly Availability Calendar -->
      <div class="kb-card p-4 mb-4" id="kbAvailabilityCalendar">
        <div class="d-flex flex-wrap justify-content-between align-items-center gap-2 mb-3">
          <div>
            <span class="kb-eyebrow mb-1"><i class="bi bi-calendar3 me-1" aria-hidden="true"></i>Live Availability Calendar</span>
            <h2 class="h5 mb-0" id="kbCalMonthLabel">Monthly Schedule</h2>
          </div>
          <div class="btn-group btn-group-sm" role="group" aria-label="Switch calendar month">
            <button type="button" class="btn btn-outline-secondary" id="kbCalPrev" aria-label="Previous month">
              <i class="bi bi-chevron-left" aria-hidden="true"></i>
            </button>
            <button type="button" class="btn btn-outline-secondary fw-semibold" id="kbCalToday">Today</button>
            <button type="button" class="btn btn-outline-secondary" id="kbCalNext" aria-label="Next month">
              <i class="bi bi-chevron-right" aria-hidden="true"></i>
            </button>
          </div>
        </div>

        <p class="small text-muted mb-3">
          Tap any <strong class="text-success">open</strong> date below to select it as your Check-In date and update your live quote automatically.
        </p>

        <div class="kb-cal-weekdays" aria-hidden="true">
          <span>Sun</span><span>Mon</span><span>Tue</span><span>Wed</span><span>Thu</span><span>Fri</span><span>Sat</span>
        </div>
        <div class="kb-cal-grid" id="kbCalGrid" role="grid" aria-label="Cottage monthly availability calendar"></div>

        <div class="kb-cal-legend mt-3 pt-3 border-top">
          <span><i class="kb-cal-dot kb-cal-dot--open" aria-hidden="true"></i> Open</span>
          <span><i class="kb-cal-dot kb-cal-dot--selected" aria-hidden="true"></i> Selected</span>
          <span><i class="kb-cal-dot kb-cal-dot--booked" aria-hidden="true"></i> Booked</span>
          <span><i class="kb-cal-dot kb-cal-dot--hold" aria-hidden="true"></i> Pending Hold</span>
          <span><i class="kb-cal-dot kb-cal-dot--blackout" aria-hidden="true"></i> Maintenance</span>
        </div>
      </div>

      <?php if (!empty($blackouts) || !empty($upcomingBooked)): ?>
        <div class="kb-card p-4">
          <h2 class="h5 mb-3"><i class="bi bi-calendar-event me-2"></i>Occupied &amp; Scheduled Maintenance Windows</h2>
          <div class="row g-3 small">
            <div class="col-md-6">
              <div class="fw-bold mb-2">Upcoming Reserved Dates</div>
              <?php if (empty($upcomingBooked)): ?>
                <div class="text-muted">No upcoming reservations on record.</div>
              <?php else: ?>
                <ul class="list-unstyled mb-0 kb-num">
                  <?php foreach ($upcomingBooked as $ub): ?>
                    <li class="mb-1">
                      <i class="bi bi-calendar-x text-danger me-1"></i>
                      <?= formatDate($ub['check_in']) ?> &ndash; <?= formatDate($ub['check_out']) ?>
                      <span class="kb-badge kb-badge-secondary ms-1"><?= e(ucfirst($ub['status'])) ?></span>
                    </li>
                  <?php endforeach; ?>
                </ul>
              <?php endif; ?>
            </div>
            <div class="col-md-6">
              <div class="fw-bold mb-2">Maintenance Blackouts</div>
              <?php if (empty($blackouts)): ?>
                <div class="text-muted">No maintenance closures scheduled.</div>
              <?php else: ?>
                <ul class="list-unstyled mb-0 kb-num">
                  <?php foreach ($blackouts as $bl): ?>
                    <li class="mb-1">
                      <i class="bi bi-tools text-warning me-1"></i>
                      <?= formatDate($bl['start_date']) ?> &ndash; <?= formatDate($bl['end_date']) ?>
                      <div class="text-muted"><?= e($bl['reason']) ?></div>
                    </li>
                  <?php endforeach; ?>
                </ul>
              <?php endif; ?>
            </div>
          </div>
        </div>
      <?php endif; ?>
    </div>

    <!-- Right Column: Live Availability & Stay Quote Calculator -->
    <div class="col-lg-5">
      <div class="kb-card p-4 sticky-top kb-sticky-aside">
        <div class="kb-eyebrow">Real-Time Quote &amp; Availability</div>
        <h2 class="h4 mb-3">Check Dates for <?= e($cottage['name']) ?></h2>

        <form method="GET" action="" class="mb-3">
          <input type="hidden" name="slug" value="<?= e($cottage['slug']) ?>" />
          <div class="row g-2 mb-3">
            <div class="col-6">
              <label class="form-label small fw-bold" for="calc_in">Check-In</label>
              <input type="date" class="form-control" id="calc_in" name="check_in"
                     min="<?= e(date('Y-m-d')) ?>" value="<?= e($checkIn) ?>" required />
            </div>
            <div class="col-6">
              <label class="form-label small fw-bold" for="calc_out">Check-Out</label>
              <input type="date" class="form-control" id="calc_out" name="check_out"
                     min="<?= e(date('Y-m-d', strtotime('+1 day'))) ?>" value="<?= e($checkOut) ?>" required />
            </div>
          </div>

          <div class="row g-2 mb-3">
            <div class="col-7">
              <label class="form-label small fw-bold" for="calc_type">Stay Type</label>
              <select class="form-select" id="calc_type" name="booking_type">
                <option value="overnight" <?= $bookingType === 'overnight' ? 'selected' : '' ?>>Overnight (2:00 PM – 12:00 PM)</option>
                <option value="day_use" <?= $bookingType === 'day_use' ? 'selected' : '' ?>>Daytour (7:00 AM – 5:00 PM)</option>
              </select>
            </div>
            <div class="col-5">
              <label class="form-label small fw-bold" for="calc_guests">Guests (Pax)</label>
              <input type="number" class="form-control" id="calc_guests" name="guests_count"
                     min="1" max="<?= (int)$cottage['capacity'] ?>" value="<?= (int)$guestsCount ?>" required />
            </div>
          </div>

          <button type="submit" class="kb-btn-outline w-100">
            <i class="bi bi-calculator"></i> Recalculate Quote &amp; Availability
          </button>
        </form>

        <div class="kb-inset p-3 mb-3 kb-num">
          <div class="d-flex justify-content-between align-items-center mb-2">
            <span class="small fw-semibold">Selected Dates Status</span>
            <?php if ($isAvailable): ?>
              <span id="pubAvailBadge" class="kb-badge kb-badge-success"><i class="bi bi-check-circle me-1"></i>Available</span>
            <?php else: ?>
              <span id="pubAvailBadge" class="kb-badge kb-badge-danger"><i class="bi bi-x-circle me-1"></i>Unavailable</span>
            <?php endif; ?>
          </div>
          <div class="d-flex justify-content-between small mb-1">
            <span class="text-muted">Estimated Cottage Total</span>
            <strong id="pubQuotedTotal" class="fs-5"><?= formatPrice($quotedTotal) ?></strong>
          </div>
          <div class="d-flex justify-content-between small text-primary fw-bold">
            <span>Required Reservation Fee (Deductible)</span>
            <span id="pubDpRequired"><?= formatPrice($dpRequired) ?></span>
          </div>
          <div class="small text-muted mt-2 border-top pt-2 kb-fineprint">
            <i class="bi bi-info-circle me-1"></i> Minimum ₱2,000 reservation fee is deductible from your final billing. Full payment made on-site during registration.
          </div>
        </div>

        <?php
        $bookHref = BASE_URL . '/guest/cottages.php?' . http_build_query([
            'cottage_id'   => $cottageId,
            'check_in'     => $checkIn,
            'check_out'    => $checkOut,
            'booking_type' => $bookingType,
            'guests'       => $guestsCount,
        ]);
        ?>
        <a id="pubProceedBtn" href="<?= e($bookHref) ?>" class="kb-btn-primary w-100 py-2 <?= $isAvailable ? '' : 'd-none' ?>">
          <i class="bi bi-calendar-check"></i> Proceed to Reservation
        </a>
        <div id="pubUnavailAlert" class="alert alert-warning small py-2 mb-0 <?= $isAvailable ? 'd-none' : '' ?>">
          These dates overlap an existing booking or maintenance window. Please pick another date range above.
        </div>
      </div>
    </div>
  </div>
</div>

<script>
document.addEventListener('DOMContentLoaded', function () {
  var calcIn = document.getElementById('calc_in');
  var calcOut = document.getElementById('calc_out');
  var calcType = document.getElementById('calc_type');
  var calcGuests = document.getElementById('calc_guests');
  var badge = document.getElementById('pubAvailBadge');
  var totalEl = document.getElementById('pubQuotedTotal');
  var dpEl = document.getElementById('pubDpRequired');
  var proceedBtn = document.getElementById('pubProceedBtn');
  var unavailAlert = document.getElementById('pubUnavailAlert');

  function pad2(n) { return n < 10 ? '0' + n : String(n); }
  function fmtIso(y, m, d) { return y + '-' + pad2(m + 1) + '-' + pad2(d); }
  function addDaysIso(iso, days) {
    var parts = iso.split('-').map(Number);
    var dt = new Date(parts[0], parts[1] - 1, parts[2] + days);
    return fmtIso(dt.getFullYear(), dt.getMonth(), dt.getDate());
  }

  async function updateDetailQuote() {
    if (!calcIn || !calcOut || !calcType) return;
    if (calcType.value === 'day_use') {
      calcOut.value = calcIn.value;
      calcOut.readOnly = true;
    } else {
      calcOut.readOnly = false;
      if (calcIn.value && calcOut.value <= calcIn.value) {
        calcOut.value = addDaysIso(calcIn.value, 1);
      }
    }

    var guestsVal = calcGuests ? Number(calcGuests.value || 10) : 10;
    var res = await KB.request('<?= e(BASE_URL) ?>/api/availability.php', {
      method: 'POST',
      body: {
        cottage_id: <?= (int)$cottageId ?>,
        booking_type: calcType.value,
        check_in: calcIn.value,
        check_out: calcOut.value,
        guests_count: guestsVal
      }
    });
    if (!res || !res.success) return;

    if (totalEl) totalEl.textContent = res.formatted_cottage || '₱0.00';
    if (dpEl) dpEl.textContent = res.formatted_dp || '₱0.00';
    if (badge) {
      badge.className = 'kb-badge ' + (res.available ? 'kb-badge-success' : 'kb-badge-danger');
      badge.innerHTML = res.available
        ? '<i class="bi bi-check-circle me-1"></i>Available'
        : '<i class="bi bi-x-circle me-1"></i>Unavailable';
    }
    if (proceedBtn) {
      var params = new URLSearchParams({
        cottage_id: '<?= (int)$cottageId ?>',
        check_in: calcIn.value,
        check_out: calcOut.value,
        booking_type: calcType.value,
        guests: String(guestsVal)
      });
      proceedBtn.href = '<?= e(BASE_URL) ?>/guest/cottages.php?' + params.toString();
      proceedBtn.classList.toggle('d-none', !res.available);
    }
    if (unavailAlert) {
      unavailAlert.classList.toggle('d-none', !!res.available);
    }
  }

  if (calcIn) calcIn.addEventListener('change', function () { updateDetailQuote(); renderCal(); });
  if (calcOut) calcOut.addEventListener('change', function () { updateDetailQuote(); renderCal(); });
  if (calcType) calcType.addEventListener('change', function () { updateDetailQuote(); renderCal(); });
  if (calcGuests) calcGuests.addEventListener('input', updateDetailQuote);

  // ── Visual Monthly Availability Calendar ────────────────────
  var calData = <?= json_encode($calendarPayload, JSON_UNESCAPED_SLASHES) ?>;
  var calGrid = document.getElementById('kbCalGrid');
  var calLabel = document.getElementById('kbCalMonthLabel');
  var calPrev = document.getElementById('kbCalPrev');
  var calNext = document.getElementById('kbCalNext');
  var calTodayBtn = document.getElementById('kbCalToday');

  var todayParts = calData.today.split('-').map(Number);
  var minYear = todayParts[0], minMonth = todayParts[1] - 1;
  var maxDate = new Date(minYear, minMonth + 5, 1);
  var maxYear = maxDate.getFullYear(), maxMonth = maxDate.getMonth();

  var initParts = (calcIn && calcIn.value ? calcIn.value : calData.today).split('-').map(Number);
  var viewYear = initParts[0] || minYear;
  var viewMonth = (initParts[1] ? initParts[1] - 1 : minMonth);
  if (viewYear < minYear || (viewYear === minYear && viewMonth < minMonth)) {
    viewYear = minYear;
    viewMonth = minMonth;
  }

  function dayState(iso) {
    if (iso < calData.today) return { state: 'past', tip: 'Past date' };
    for (var i = 0; i < calData.blackouts.length; i++) {
      var bl = calData.blackouts[i];
      if (iso >= bl.start && iso < bl.end) {
        return { state: 'blackout', tip: 'Maintenance: ' + bl.reason };
      }
    }
    for (var j = 0; j < calData.booked.length; j++) {
      var bk = calData.booked[j];
      if (iso >= bk.start && iso < bk.end) {
        return bk.status === 'pending'
          ? { state: 'hold', tip: 'Pending reservation hold' }
          : { state: 'booked', tip: 'Already reserved' };
      }
    }
    return { state: 'open', tip: 'Open — tap to choose Check-In' };
  }

  function isSelectedDate(iso) {
    if (!calcIn || !calcIn.value) return false;
    var s = calcIn.value;
    var e = (calcType && calcType.value === 'day_use') ? s : (calcOut && calcOut.value ? calcOut.value : s);
    if (e <= s) return iso === s;
    return iso >= s && iso < e;
  }

  function renderCal() {
    if (!calGrid || !calLabel) return;
    var monthDate = new Date(viewYear, viewMonth, 1);
    calLabel.textContent = monthDate.toLocaleDateString('en-US', { month: 'long', year: 'numeric' });

    if (calPrev) calPrev.disabled = (viewYear === minYear && viewMonth === minMonth);
    if (calNext) calNext.disabled = (viewYear === maxYear && viewMonth === maxMonth);

    var firstDow = monthDate.getDay();
    var daysInMonth = new Date(viewYear, viewMonth + 1, 0).getDate();
    calGrid.innerHTML = '';

    for (var b = 0; b < firstDow; b++) {
      var blank = document.createElement('div');
      blank.className = 'kb-cal-day kb-cal-day--blank';
      blank.setAttribute('aria-hidden', 'true');
      calGrid.appendChild(blank);
    }

    for (var day = 1; day <= daysInMonth; day++) {
      var iso = fmtIso(viewYear, viewMonth, day);
      var info = dayState(iso);
      var sel = isSelectedDate(iso);
      var el = document.createElement('button');
      el.type = 'button';
      el.className = 'kb-cal-day kb-cal-day--' + info.state + (sel ? ' kb-cal-day--selected' : '') + (iso === calData.today ? ' is-today' : '');
      el.textContent = String(day);
      el.title = info.tip;
      el.setAttribute('aria-label', iso + ' — ' + info.tip);

      if (info.state !== 'open') {
        el.disabled = true;
      } else {
        (function (chosenIso) {
          el.addEventListener('click', function () {
            if (!calcIn || !calcOut) return;
            calcIn.value = chosenIso;
            if (calcType && calcType.value === 'day_use') {
              calcOut.value = chosenIso;
            } else {
              calcOut.value = addDaysIso(chosenIso, 1);
            }
            updateDetailQuote();
            renderCal();
          });
        })(iso);
      }
      calGrid.appendChild(el);
    }
  }

  if (calPrev) calPrev.addEventListener('click', function () {
    if (viewYear === minYear && viewMonth === minMonth) return;
    viewMonth--;
    if (viewMonth < 0) { viewMonth = 11; viewYear--; }
    renderCal();
  });
  if (calNext) calNext.addEventListener('click', function () {
    if (viewYear === maxYear && viewMonth === maxMonth) return;
    viewMonth++;
    if (viewMonth > 11) { viewMonth = 0; viewYear++; }
    renderCal();
  });
  if (calTodayBtn) calTodayBtn.addEventListener('click', function () {
    viewYear = minYear;
    viewMonth = minMonth;
    renderCal();
  });

  renderCal();
});
</script>

<?php require_once __DIR__ . '/../includes/footer.php'; ?>

