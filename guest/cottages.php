<?php
/**
 * ============================================================
 * KUYA JESSIE'S FLOATING HOUSES — Cottage Reservation Form
 * ============================================================
 * Professional reservation form implementing official business rules:
 * - Required fields: Full Name, Phone, Floating House (FH),
 *   Reservation Date, Check-in Time, Check-out Time, Number of
 *   Guests (including children below 5 years old), Mode of Down Payment.
 * - Minimum reservation fee: ₱2,000 (deductible from final billing).
 * - Full payment made on-site during registration or upon request.
 * - Admin confirmation required before reservation is confirmed.
 * - Generates booking reference code on submission.
 * ============================================================
 */
require_once __DIR__ . '/../config/session.php';
require_once __DIR__ . '/../config/database.php';
require_once __DIR__ . '/../config/constants.php';
require_once __DIR__ . '/../includes/functions.php';
require_once __DIR__ . '/../includes/auth.php';

requireRole(ROLE_GUEST);

$user   = currentUser();
$userId = (int)$user['id'];
$db     = db();
$errors = [];

expireStaleReservationHolds($db);

$selectedCottageId = (string)($_POST['cottage_id'] ?? $_GET['cottage_id'] ?? '');
$bookingType       = (string)($_POST['booking_type'] ?? $_GET['booking_type'] ?? 'overnight');
if (!in_array($bookingType, ['overnight', 'day_use'], true)) {
    $bookingType = 'overnight';
}
$checkIn         = trim((string)($_POST['check_in'] ?? $_GET['check_in'] ?? date('Y-m-d', strtotime('+2 days'))));
$checkOut        = trim((string)($_POST['check_out'] ?? $_GET['check_out'] ?? date('Y-m-d', strtotime('+3 days'))));
$checkInTime     = trim((string)($_POST['check_in_time'] ?? getSetting('check_in_time', '14:00')));
$checkOutTime    = trim((string)($_POST['check_out_time'] ?? getSetting('check_out_time', '12:00')));
$guestsCount     = (int)($_POST['guests_count'] ?? $_GET['guests'] ?? 4);
$fullName        = trim((string)($_POST['full_name'] ?? trim(($user['first_name'] ?? '') . ' ' . ($user['last_name'] ?? ''))));
$phoneNumber     = trim((string)($_POST['phone_number'] ?? ($user['phone'] ?? '')));
$downPaymentMode = trim((string)($_POST['down_payment_mode'] ?? 'gcash'));
$specialRequests = trim((string)($_POST['special_requests'] ?? ''));

$minResFee = (float)getSetting('min_reservation_fee', '2000.00');

// Fetch active water activities for optional excursion add-ons
$waterActivities = $db->query("SELECT * FROM water_activities WHERE is_active = 1 ORDER BY price ASC")->fetchAll();
$activitiesById  = [];
foreach ($waterActivities as $wa) {
    $activitiesById[(int)$wa['id']] = $wa;
}

if (($_SERVER['REQUEST_METHOD'] ?? 'GET') === 'POST') {
    requireCsrf();

    $cottageId = (int)$selectedCottageId;
    if ($bookingType === 'day_use') {
        $checkOut = $checkIn;
    }

    $startDate = DateTimeImmutable::createFromFormat('!Y-m-d', $checkIn);
    $endDate   = DateTimeImmutable::createFromFormat('!Y-m-d', $checkOut);
    $today     = new DateTimeImmutable('today');

    if ($fullName === '') {
        $errors[] = 'Please provide your Full Name.';
    }
    if ($phoneNumber === '') {
        $errors[] = 'Please provide a valid Phone Number.';
    }
    if ($cottageId <= 0) {
        $errors[] = 'Please select an available Floating House (FH).';
    }
    if (!$startDate || $startDate->format('Y-m-d') !== $checkIn) {
        $errors[] = 'Please provide a valid reservation check-in date.';
    } elseif ($startDate < $today) {
        $errors[] = 'Check-in date must be today or a future date.';
    }

    if ($bookingType === 'overnight') {
        if (!$endDate || $endDate->format('Y-m-d') !== $checkOut || $endDate <= $startDate) {
            $errors[] = 'For overnight stays, check-out date must be after check-in date.';
        }
    }

    if ($guestsCount < 1) {
        $errors[] = 'Please enter at least 1 guest (including children below 5 years old).';
    }
    if (empty($_POST['agree_terms'])) {
        $errors[] = 'Please agree to the Terms & Conditions (including the no-refund, rebook-only policy) before submitting your reservation.';
    }

    if (!in_array($downPaymentMode, ['gcash', 'maya', 'bank_transfer', 'cash'], true)) {
        $downPaymentMode = 'gcash';
    }

    // Parse selected add-on water activities
    $selectedActivities = [];
    $postedActs = $_POST['activity_ids'] ?? [];
    $postedQty  = $_POST['activity_qty'] ?? [];
    if (is_array($postedActs)) {
        foreach ($postedActs as $actIdRaw) {
            $aId = (int)$actIdRaw;
            if (isset($activitiesById[$aId])) {
                $actRow = $activitiesById[$aId];
                $qty = max(1, min((int)$actRow['max_participants'], (int)($postedQty[$aId] ?? 1)));
                $selectedActivities[] = [
                    'activity' => $actRow,
                    'qty'      => $qty,
                    'subtotal' => round((float)$actRow['price'] * $qty, 2),
                ];
            }
        }
    }

    if (empty($errors)) {
        try {
            $db->beginTransaction();

            $stmtCottage = $db->prepare(
                "SELECT * FROM cottages WHERE id = ? FOR UPDATE"
            );
            $stmtCottage->execute([$cottageId]);
            $cottage = $stmtCottage->fetch();

            if (!$cottage || $cottage['status'] !== 'available') {
                $errors[] = 'The selected Floating House is currently unavailable for reservations.';
            } elseif ($guestsCount > (int)$cottage['capacity']) {
                $errors[] = 'This Floating House accommodates up to ' . (int)$cottage['capacity'] . ' guests (including children below 5 years old).';
            } elseif (!isCottageAvailable((int)$cottage['id'], $checkIn, $checkOut, null, $bookingType)) {
                $errors[] = 'The selected dates overlap an existing booking or scheduled maintenance blackout.';
            } else {
                $cottageSubtotal = calculateCottageTotal($cottage, $checkIn, $checkOut, $bookingType, $guestsCount);
                $activitiesSubtotal = 0.0;
                foreach ($selectedActivities as $item) {
                    $activitiesSubtotal += $item['subtotal'];
                }
                $totalAmount = round($cottageSubtotal + $activitiesSubtotal, 2);

                // Minimum reservation fee rule: ₱2,000 (deductible from final billing)
                $dpRequired = calculateReservationFee($totalAmount);
                $holdHours  = max(1, (int)getSetting('hold_expiry_hours', '24'));
                $holdExpiresAt = (new DateTimeImmutable())->modify("+{$holdHours} hours")->format('Y-m-d H:i:s');
                $referenceCode = generateReferenceCode();

                // Build composite structured requests field preserving full guest contact info
                $structuredNotes = "Guest: {$fullName} | Phone: {$phoneNumber} | Check-in Time: {$checkInTime} | Check-out Time: {$checkOutTime} | Down Payment Mode: " . strtoupper($downPaymentMode);
                if ($specialRequests !== '') {
                    $structuredNotes .= "\nRequests: " . $specialRequests;
                }

                $stmtIns = $db->prepare(
                    "INSERT INTO reservations
                     (reference_code, user_id, cottage_id, booking_type, check_in, check_out, guests_count,
                      cottage_subtotal, activities_subtotal, total_amount, down_payment_required,
                      down_payment, amount_paid, balance, payment_status, status, hold_expires_at, special_requests)
                     VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, 0.00, 0.00, ?, 'unpaid', 'pending', ?, ?)"
                );
                $stmtIns->execute([
                    $referenceCode,
                    $userId,
                    (int)$cottage['id'],
                    $bookingType,
                    $checkIn,
                    $checkOut,
                    $guestsCount,
                    $cottageSubtotal,
                    $activitiesSubtotal,
                    $totalAmount,
                    $dpRequired,
                    $totalAmount,
                    $holdExpiresAt,
                    $structuredNotes,
                ]);
                $reservationId = (int)$db->lastInsertId();

                // Insert selected water activities
                if (!empty($selectedActivities)) {
                    $stmtActIns = $db->prepare(
                        "INSERT INTO reservation_activities
                         (reservation_id, activity_id, scheduled_date, quantity, unit_price, subtotal)
                         VALUES (?, ?, ?, ?, ?, ?)"
                    );
                    foreach ($selectedActivities as $item) {
                        $stmtActIns->execute([
                            $reservationId,
                            (int)$item['activity']['id'],
                            $checkIn,
                            (int)$item['qty'],
                            (float)$item['activity']['price'],
                            (float)$item['subtotal'],
                        ]);
                    }
                }

                // Record initial pending status history
                $db->prepare(
                    "INSERT INTO reservation_status_history (reservation_id, from_status, to_status, changed_by, notes)
                     VALUES (?, NULL, 'pending', ?, ?)"
                )->execute([
                    $reservationId,
                    $userId,
                    'Reservation submitted (' . ($bookingType === 'day_use' ? 'Day-Use' : 'Overnight') . '). Mode: ' . strtoupper($downPaymentMode) . '. Awaiting admin confirmation.',
                ]);

                // Notification to guest
                createNotification(
                    $userId,
                    NOTIF_RESERVATION,
                    'Reservation Submitted (' . $referenceCode . ')',
                    'Your reservation for ' . $cottage['name'] . ' is pending administrator review. Minimum reservation fee: ' . formatPrice($dpRequired) . '.',
                    BASE_URL . '/account/pay.php?type=reservation&id=' . $reservationId
                );

                // Notification to admin
                createNotification(
                    1,
                    NOTIF_RESERVATION,
                    'New Reservation Request (' . $referenceCode . ')',
                    $fullName . ' booked ' . $cottage['name'] . ' for ' . formatDate($checkIn) . ' (Mode: ' . strtoupper($downPaymentMode) . ').',
                    BASE_URL . '/admin/reservations.php'
                );

                logActivity($userId, 'guest_create_reservation', 'reservations', $reservationId, null, [
                    'reference_code'    => $referenceCode,
                    'cottage_id'        => (int)$cottage['id'],
                    'booking_type'      => $bookingType,
                    'check_in'          => $checkIn,
                    'check_out'         => $checkOut,
                    'total_amount'      => $totalAmount,
                    'down_payment_mode' => $downPaymentMode,
                ]);

                $db->commit();

                // Best-effort booking confirmation email (never blocks booking flow)
                try {
                    require_once __DIR__ . '/../includes/mailer.php';
                    if (!empty($user['email'])) {
                        sendBookingReceivedEmail((string)$user['email'], (string)($user['first_name'] ?? 'Guest'), [
                            'reference_code'  => $referenceCode,
                            'cottage_name'    => (string)$cottage['name'],
                            'booking_type'    => $bookingType,
                            'check_in'        => formatDate($checkIn),
                            'check_out'       => formatDate($checkOut),
                            'guests_count'    => $guestsCount,
                            'total_formatted' => formatPrice($totalAmount),
                            'dp_formatted'    => formatPrice($dpRequired),
                        ]);
                    }
                } catch (Throwable $mailErr) {
                    error_log('Booking confirmation email error: ' . $mailErr->getMessage());
                }

                setFlash('success', "Reservation {$referenceCode} submitted successfully! Please submit your deductible reservation fee of " . formatPrice($dpRequired) . " via " . strtoupper($downPaymentMode) . " for admin review and confirmation.");

                if ($downPaymentMode === 'cash') {
                    redirect(BASE_URL . '/guest/reservations.php');
                } else {
                    redirect(BASE_URL . '/account/pay.php?type=reservation&id=' . $reservationId);
                }
            }

            if ($db->inTransaction()) {
                $db->rollBack();
            }
        } catch (Throwable $e) {
            if ($db->inTransaction()) {
                $db->rollBack();
            }
            error_log('Reservation creation failed: ' . $e->getMessage());
            $errors[] = 'Could not complete reservation right now. Please verify your dates and try again.';
        }
    }
}

// Retrieve active floating cottages directly from database (Never invent cottage names)
$cottages = $db->query(
    "SELECT c.*,
            (SELECT GROUP_CONCAT(a.name ORDER BY a.id SEPARATOR ' · ')
             FROM cottage_amenities ca JOIN amenities a ON a.id = ca.amenity_id
             WHERE ca.cottage_id = c.id) AS amenities_summary
     FROM cottages c
     WHERE c.status = 'available'
     ORDER BY c.sort_order ASC, c.id ASC"
)->fetchAll();

$pageTitle = 'Floating Cottage Reservation — ' . APP_NAME;
include __DIR__ . '/../includes/header.php';
?>

<section class="kb-page-header">
  <div class="container">
    <div class="d-flex flex-wrap justify-content-between align-items-end gap-3">
      <div>
        <span class="kb-eyebrow kb-eyebrow-sand">Kuya Jessie's Floating Houses &middot; Calatagan</span>
        <h1 class="display-6 mb-1 text-white">Reserve Your Floating Cottage</h1>
        <p class="mb-0">
          Submit your cottage reservation details below. Minimum reservation fee: <strong><?= formatPrice($minResFee) ?></strong> (deductible from final billing). Full payment is made on-site during registration.
        </p>
      </div>
      <div class="d-flex gap-2">
        <a href="<?= e(BASE_URL) ?>/guest/reservations.php" class="kb-btn-sand">
          <i class="bi bi-calendar-check"></i> My Reservations
        </a>
      </div>
    </div>
  </div>
</section>

<section class="kb-section">
  <div class="container">
    <?php if (!empty($errors)): ?>
      <div class="alert alert-danger mb-4 kb-flash">
        <strong><i class="bi bi-exclamation-triangle me-1"></i> Please check your reservation details:</strong>
        <ul class="mb-0 mt-1">
          <?php foreach ($errors as $err): ?>
            <li><?= e($err) ?></li>
          <?php endforeach; ?>
        </ul>
      </div>
    <?php endif; ?>

    <div class="row g-4">
      <!-- Left: Official Reservation Form -->
      <div class="col-lg-7">
        <div class="kb-card p-4">
          <div class="d-flex justify-content-between align-items-center mb-2">
            <span class="kb-eyebrow mb-0">Official Booking Form</span>
            <span class="kb-badge kb-badge-warning"><i class="bi bi-shield-lock me-1" aria-hidden="true"></i>Admin Reviewed</span>
          </div>
          <h2 class="h4 mb-3">Reserve Your Floating House (FH)</h2>

          <form method="POST" action="<?= e(BASE_URL) ?>/guest/cottages.php" id="guestBookingForm">
            <?= csrfField() ?>

            <!-- Guest Contact Details -->
            <div class="row g-3 mb-3">
              <div class="col-md-6">
                <label class="kb-label" for="full_name">1. Full Name *</label>
                <input type="text" name="full_name" id="full_name" class="form-control kb-input"
                       value="<?= e($fullName) ?>" required placeholder="e.g. Juan Dela Cruz" />
              </div>
              <div class="col-md-6">
                <label class="kb-label" for="phone_number">2. Phone Number *</label>
                <input type="tel" name="phone_number" id="phone_number" class="form-control kb-input"
                       value="<?= e($phoneNumber) ?>" required placeholder="e.g. 0949 323 3940" />
              </div>
            </div>

            <!-- Floating House Selector (Queried from Database) -->
            <div class="row g-3 mb-3">
              <div class="col-md-7">
                <label class="kb-label" for="cottage_id">3. Floating House (FH) *</label>
                <select name="cottage_id" id="cottage_id" class="form-select kb-select" required>
                  <option value="">— Select Available Floating House —</option>
                  <?php foreach ($cottages as $c):
                    $dayRate = (float)($c['day_use_price'] ?: round((float)$c['base_price'] * 0.65, 2));
                  ?>
                    <option value="<?= (int)$c['id'] ?>"
                            data-capacity="<?= (int)$c['capacity'] ?>"
                            data-base="<?= (float)$c['base_price'] ?>"
                            data-weekend="<?= (float)($c['weekend_price'] ?: $c['base_price']) ?>"
                            data-day="<?= $dayRate ?>"
                            <?= (string)$c['id'] === $selectedCottageId ? 'selected' : '' ?>>
                      <?= e($c['name']) ?> (Max <?= (int)$c['capacity'] ?> guests · <?= formatPrice((float)$c['base_price']) ?>/night)
                    </option>
                  <?php endforeach; ?>
                </select>
              </div>

              <div class="col-md-5">
                <label class="kb-label" for="booking_type">Stay Format *</label>
                <select name="booking_type" id="booking_type" class="form-select kb-select" required>
                  <option value="overnight" <?= $bookingType === 'overnight' ? 'selected' : '' ?>>Overnight Stay</option>
                  <option value="day_use" <?= $bookingType === 'day_use' ? 'selected' : '' ?>>Day Tour Only</option>
                </select>
              </div>
            </div>

            <!-- Dates & Times -->
            <div class="row g-3 mb-3">
              <div class="col-sm-6">
                <label class="kb-label" for="check_in">4. Reservation Date (Check-In) *</label>
                <input type="date" name="check_in" id="check_in" class="form-control kb-input"
                       min="<?= date('Y-m-d') ?>" value="<?= e($checkIn) ?>" required />
              </div>
              <div class="col-sm-6" id="checkOutWrap">
                <label class="kb-label" for="check_out">Check-Out Date *</label>
                <input type="date" name="check_out" id="check_out" class="form-control kb-input"
                       min="<?= date('Y-m-d', strtotime('+1 day')) ?>" value="<?= e($checkOut) ?>" required />
              </div>
            </div>

            <div class="row g-3 mb-3">
              <div class="col-sm-6">
                <label class="kb-label" for="check_in_time">5. Check-In Time *</label>
                <input type="text" name="check_in_time" id="check_in_time" class="form-control kb-input"
                       value="<?= e($checkInTime) ?>" placeholder="14:00" required />
                <span class="small text-muted">Standard overnight check-in: 2:00 PM</span>
              </div>
              <div class="col-sm-6">
                <label class="kb-label" for="check_out_time">6. Check-Out Time *</label>
                <input type="text" name="check_out_time" id="check_out_time" class="form-control kb-input"
                       value="<?= e($checkOutTime) ?>" placeholder="12:00" required />
                <span class="small text-muted">Standard overnight check-out: 12:00 NN</span>
              </div>
            </div>

            <!-- Number of Guests -->
            <div class="mb-3">
              <label class="kb-label" for="guests_count">
                7. Number of Guests (including children below 5 years old) *
              </label>
              <input type="number" name="guests_count" id="guests_count" class="form-control kb-input"
                     min="1" max="30" value="<?= (int)$guestsCount ?>" required />
              <div class="form-text text-danger small">
                <i class="bi bi-info-circle-fill me-1"></i> Per Coast Guard safety limits, all children below 5 years old must be included in the total guest count.
              </div>
            </div>

            <!-- Mode of Down Payment -->
            <fieldset class="mb-3">
              <legend class="kb-label d-block w-auto float-none mb-2">8. Mode of Down Payment *</legend>
              <div class="p-3 border kb-surface">
                <div class="row g-3">
                  <div class="col-sm-6">
                    <div class="form-check">
                      <input class="form-check-input" type="radio" name="down_payment_mode" id="pay_gcash" value="gcash" <?= $downPaymentMode === 'gcash' ? 'checked' : '' ?> />
                      <label class="form-check-label fw-bold" for="pay_gcash">
                        GCash <span class="kb-badge kb-badge-info ms-1">Recommended</span>
                        <span class="small fw-normal text-muted d-block">JESIDERIO D (0949 323 3940)</span>
                      </label>
                    </div>
                  </div>
                  <div class="col-sm-6">
                    <div class="form-check">
                      <input class="form-check-input" type="radio" name="down_payment_mode" id="pay_maya" value="maya" <?= $downPaymentMode === 'maya' ? 'checked' : '' ?> />
                      <label class="form-check-label fw-bold" for="pay_maya">
                        Maya
                        <span class="small fw-normal text-muted d-block">Jesiderio Fronda Delos Reyes</span>
                      </label>
                    </div>
                  </div>
                  <div class="col-sm-6">
                    <div class="form-check">
                      <input class="form-check-input" type="radio" name="down_payment_mode" id="pay_bdo" value="bank_transfer" <?= $downPaymentMode === 'bank_transfer' ? 'checked' : '' ?> />
                      <label class="form-check-label fw-bold" for="pay_bdo">
                        BDO Bank Transfer
                        <span class="small fw-normal text-muted d-block">011820038414 (InstaPay/PESONet)</span>
                      </label>
                    </div>
                  </div>
                  <div class="col-sm-6">
                    <div class="form-check">
                      <input class="form-check-input" type="radio" name="down_payment_mode" id="pay_cash" value="cash" <?= $downPaymentMode === 'cash' ? 'checked' : '' ?> />
                      <label class="form-check-label fw-bold" for="pay_cash">
                        On-Site Payment Request
                        <span class="small fw-normal text-muted d-block">Subject to advance admin approval</span>
                      </label>
                    </div>
                  </div>
                </div>
              </div>
            </fieldset>

            <!-- Optional Water Activities -->
            <div class="border-top pt-3 mt-4 mb-3">
              <span class="kb-eyebrow">Optional Excursions</span>
              <h3 class="h6 mb-2">Attach Lifeguard-Supervised Water Activities</h3>
              <div class="row g-2">
                <?php foreach ($waterActivities as $wa):
                  $aId = (int)$wa['id'];
                ?>
                  <div class="col-12">
                    <div class="p-2 kb-inset d-flex flex-wrap justify-content-between align-items-center gap-2">
                      <div class="form-check mb-0">
                        <input class="form-check-input kb-act-check" type="checkbox"
                               name="activity_ids[]" value="<?= $aId ?>"
                               id="act_<?= $aId ?>" data-price="<?= (float)$wa['price'] ?>" data-id="<?= $aId ?>" />
                        <label class="form-check-label small fw-semibold" for="act_<?= $aId ?>">
                          <?= e($wa['name']) ?>
                          <?php if ((float)$wa['price'] <= 0): ?>
                            <span class="badge bg-success-subtle text-success border border-success-subtle fw-bold ms-1">FREE</span>
                            <span class="text-muted fw-normal">(<?= (int)$wa['duration_minutes'] ?> mins)</span>
                          <?php else: ?>
                            <span class="text-muted fw-normal">(<?= formatPrice((float)$wa['price']) ?> · <?= (int)$wa['duration_minutes'] ?> mins)</span>
                          <?php endif; ?>
                        </label>
                      </div>
                      <div class="d-flex align-items-center gap-2">
                        <label class="small text-muted" for="qty_<?= $aId ?>">Qty:</label>
                        <input type="number" name="activity_qty[<?= $aId ?>]" id="qty_<?= $aId ?>"
                               class="form-control form-control-sm kb-input kb-act-qty kb-qty"
                               min="1" max="<?= (int)$wa['max_participants'] ?>" value="1" />
                      </div>
                    </div>
                  </div>
                <?php endforeach; ?>
              </div>
            </div>

            <div class="mb-3">
              <label class="kb-label" for="special_requests">Special Requests / Mooring &amp; Life Vest Notes</label>
              <textarea name="special_requests" id="special_requests" rows="2" class="form-control kb-textarea"
                        placeholder="Arrival notes, children life vest sizes, senior citizen assistance..."><?= e($specialRequests) ?></textarea>
            </div>

            <!-- Live Availability & Price Quote Summary -->
            <div id="kbLiveQuoteCard" class="p-3 kb-inset mb-3 kb-tabular">
              <div class="d-flex justify-content-between align-items-center mb-2">
                <span class="small fw-semibold">Live Availability &amp; Rate Estimate</span>
                <span id="kbQuoteStatusBadge" class="kb-badge kb-badge-info">Select Floating House</span>
              </div>
              <div id="kbQuoteReason" class="small text-muted mb-2">Choose a Floating House and dates above to calculate quote.</div>
              <div class="d-flex justify-content-between small mb-1">
                <span class="text-muted">Cottage Subtotal:</span>
                <span id="kbQuoteCottage">₱0.00</span>
              </div>
              <div class="d-flex justify-content-between small mb-1">
                <span class="text-muted">Water Activities Add-Ons:</span>
                <span id="kbQuoteActivities">₱0.00</span>
              </div>
              <div class="d-flex justify-content-between small border-top pt-1 mt-1">
                <span class="fw-bold">Total Stay Amount:</span>
                <strong id="kbQuoteTotal" class="fs-6">₱0.00</strong>
              </div>
              <div class="d-flex justify-content-between small text-primary fw-bold mt-1">
                <span>Required Reservation Fee (Deductible):</span>
                <span id="kbQuoteDp" class="fs-6">₱2,000.00</span>
              </div>
              <div class="d-flex justify-content-between small text-muted mt-1">
                <span>Remaining Balance (Payable On-Site):</span>
                <span id="kbQuoteBalance">₱0.00</span>
              </div>
            </div>

            <div class="p-3 kb-inset--sand mb-3">
              <div class="small fw-bold mb-1">
                <i class="bi bi-shield-check me-1 text-primary"></i> Kuya Jessie's Reservation &amp; Payment Rules:
              </div>
              <ul class="small text-muted ps-3 mb-3">
                <li>Minimum reservation fee: <strong><?= formatPrice($minResFee) ?></strong>.</li>
                <li>The reservation fee is <strong>deductible from the final billing</strong>.</li>
                <li>Full payment is made <strong>on-site during registration</strong> or upon request.</li>
                <li>The reservation must be <strong>reviewed and confirmed by the administrator</strong>.</li>
                <li>A unique booking reference number is generated upon submission.</li>
              </ul>
              <div class="form-check mb-3">
                <input class="form-check-input" type="checkbox" id="booking_agree_terms" name="agree_terms" value="1" required
                       <?= !empty($_POST['agree_terms']) ? 'checked' : '' ?> />
                <label class="form-check-label small" for="booking_agree_terms">
                  I agree to Kuya Jessie's
                  <a href="<?= e(BASE_URL) ?>/public/terms.php" target="_blank" rel="noopener noreferrer">Terms &amp; Conditions</a>
                  (including the non-refundable, rebook-only reservation fee policy) and
                  <a href="<?= e(BASE_URL) ?>/public/privacy.php" target="_blank" rel="noopener noreferrer">Data Privacy Policy</a>.
                </label>
              </div>
              <button type="submit" id="kbSubmitResBtn" class="kb-btn-primary w-100 py-2 fs-6">
                <i class="bi bi-calendar2-check me-1"></i> Submit Floating Cottage Reservation
              </button>
            </div>
          </form>
        </div>
      </div>

      <!-- Right: Real Floating Houses Fleet Reference -->
      <div class="col-lg-5">
        <div class="d-flex flex-column gap-3">
          <div class="p-3 bg-light rounded border">
            <h3 class="h6 fw-bold mb-1"><i class="bi bi-house-door me-1 text-primary"></i>Official Floating Cottages</h3>
            <p class="small text-muted mb-0">Directly retrieved from the resort fleet database:</p>
          </div>

          <?php foreach ($cottages as $c):
            $dayRate = (float)($c['day_use_price'] ?: 8500.00);
            $pkgInfo = getCottagePackageInclusions();
          ?>
            <div class="kb-card p-3">
              <div class="d-flex justify-content-between align-items-start gap-2 mb-1">
                <div>
                  <span class="kb-eyebrow"><?= e($c['location_spot'] ?: 'Labunusan Sandbar — Docking Area') ?></span>
                  <h3 class="h6 mb-0"><?= e($c['name']) ?></h3>
                </div>
                <span class="kb-badge kb-badge-info">Up to <?= (int)$c['capacity'] ?> pax</span>
              </div>
              <p class="small text-muted mb-2"><?= e(getCottageShortDescription($c)) ?></p>
              <div class="d-flex flex-wrap gap-1 mb-2">
                <span class="badge bg-light text-secondary border fw-normal">2 Kayaks</span>
                <span class="badge bg-light text-secondary border fw-normal">Solar Power</span>
                <span class="badge bg-light text-secondary border fw-normal">4 Tour Spots</span>
              </div>
              <div class="d-flex flex-wrap justify-content-between align-items-center pt-2 border-top small">
                <div class="kb-tabular">
                  <strong><?= formatPrice((float)$c['base_price']) ?></strong>+ /night ·
                  Daytour: <strong><?= formatPrice($dayRate) ?></strong>+
                </div>
                <button type="button" class="kb-btn-outline btn-sm py-1 px-2 select-cottage-btn" data-id="<?= (int)$c['id'] ?>">
                  Select FH
                </button>
              </div>
            </div>
          <?php endforeach; ?>
        </div>
      </div>
    </div>
  </div>
</section>

<script>
document.addEventListener('DOMContentLoaded', function () {
  var cottageSel  = document.getElementById('cottage_id');
  var bookingType = document.getElementById('booking_type');
  var checkIn     = document.getElementById('check_in');
  var checkOut    = document.getElementById('check_out');
  var guestsInput = document.getElementById('guests_count');
  var checkOutWrap= document.getElementById('checkOutWrap');

  var badgeEl   = document.getElementById('kbQuoteStatusBadge');
  var reasonEl  = document.getElementById('kbQuoteReason');
  var cotEl     = document.getElementById('kbQuoteCottage');
  var actEl     = document.getElementById('kbQuoteActivities');
  var totEl     = document.getElementById('kbQuoteTotal');
  var dpEl      = document.getElementById('kbQuoteDp');
  var balEl     = document.getElementById('kbQuoteBalance');
  var submitBtn = document.getElementById('kbSubmitResBtn');

  async function refreshLiveQuote() {
    if (!cottageSel || !cottageSel.value) return;
    var acts = [];
    document.querySelectorAll('.kb-act-check:checked').forEach(function (chk) {
      var id = chk.getAttribute('data-id');
      var qtyEl = document.getElementById('qty_' + id);
      acts.push({ id: Number(id), qty: Number(qtyEl ? qtyEl.value : 1) });
    });

    var res = await KB.request('<?= e(BASE_URL) ?>/api/availability.php', {
      method: 'POST',
      body: {
        cottage_id: Number(cottageSel.value),
        booking_type: bookingType ? bookingType.value : 'overnight',
        check_in: checkIn ? checkIn.value : '',
        check_out: checkOut ? checkOut.value : '',
        guests_count: Number(guestsInput ? guestsInput.value : 1),
        activities: acts
      }
    });

    if (!res || !res.success) return;
    if (cotEl) cotEl.textContent = res.formatted_cottage || '₱0.00';
    if (actEl) actEl.textContent = res.formatted_activities || '₱0.00';
    if (totEl) totEl.textContent = res.formatted_total || '₱0.00';
    if (dpEl)  dpEl.textContent  = res.formatted_dp || '₱2,000.00';
    if (balEl) balEl.textContent = res.formatted_balance || '₱0.00';
    if (reasonEl) reasonEl.textContent = res.reason || '';

    if (badgeEl) {
      badgeEl.className = 'kb-badge ' + (res.available ? 'kb-badge-success' : 'kb-badge-danger');
      badgeEl.textContent = res.available ? 'Available' : 'Unavailable';
    }
    if (submitBtn) {
      submitBtn.disabled = !res.available;
    }
  }

  function syncBookingType() {
    if (!bookingType || !checkOut) return;
    if (bookingType.value === 'day_use') {
      if (checkOutWrap) checkOutWrap.style.display = 'none';
      checkOut.value = checkIn.value;
      checkOut.required = false;
    } else {
      if (checkOutWrap) checkOutWrap.style.display = '';
      checkOut.required = true;
      if (checkIn.value && checkOut.value <= checkIn.value) {
        var d = new Date(checkIn.value + 'T00:00:00');
        d.setDate(d.getDate() + 1);
        checkOut.value = d.toISOString().slice(0, 10);
      }
    }
    refreshLiveQuote();
  }

  if (cottageSel) cottageSel.addEventListener('change', refreshLiveQuote);
  if (bookingType) bookingType.addEventListener('change', syncBookingType);
  if (checkIn) checkIn.addEventListener('change', function () {
    if (bookingType && bookingType.value === 'day_use') {
      checkOut.value = checkIn.value;
    } else if (checkOut && checkOut.value <= checkIn.value) {
      var d = new Date(checkIn.value + 'T00:00:00');
      d.setDate(d.getDate() + 1);
      checkOut.value = d.toISOString().slice(0, 10);
    }
    refreshLiveQuote();
  });
  if (checkOut) checkOut.addEventListener('change', refreshLiveQuote);
  if (guestsInput) guestsInput.addEventListener('input', refreshLiveQuote);

  document.querySelectorAll('.kb-act-check, .kb-act-qty').forEach(function (el) {
    el.addEventListener('change', refreshLiveQuote);
  });

  document.querySelectorAll('.select-cottage-btn').forEach(function (btn) {
    btn.addEventListener('click', function () {
      var cId = this.getAttribute('data-id');
      if (cottageSel) {
        cottageSel.value = cId;
        refreshLiveQuote();
        window.scrollTo({ top: cottageSel.getBoundingClientRect().top + window.scrollY - 100, behavior: 'smooth' });
      }
    });
  });

  syncBookingType();
});
</script>

<?php require_once __DIR__ . '/../includes/footer.php'; ?>
