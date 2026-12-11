<?php
/**
 * ============================================================
 * WAVERESERVE — Live Availability & Price Quote API (AJAX)
 * ============================================================
 * Evaluates cottage availability (overlapping reservations +
 * maintenance blackouts), guest capacity, and computes exact
 * weekday/weekend/holiday or day-use rates plus optional
 * water activity add-ons.
 * ============================================================
 */
require_once __DIR__ . '/../config/session.php';
require_once __DIR__ . '/../config/database.php';
require_once __DIR__ . '/../config/constants.php';
require_once __DIR__ . '/../includes/functions.php';
require_once __DIR__ . '/../includes/auth.php';

if (!headers_sent()) {
    header('Content-Type: application/json; charset=utf-8');
}

$db = db();
expireStaleReservationHolds($db);

// Support both JSON body and query/form parameters
$rawBody = file_get_contents('php://input');
$jsonIn  = [];
if (is_string($rawBody) && trim($rawBody) !== '') {
    $decoded = json_decode($rawBody, true);
    if (is_array($decoded)) {
        $jsonIn = $decoded;
    }
}

$input = array_merge($_GET, $_POST, $jsonIn);

$cottageId   = (int)($input['cottage_id'] ?? 0);
$bookingType = (string)($input['booking_type'] ?? 'overnight');
if (!in_array($bookingType, ['overnight', 'day_use'], true)) {
    $bookingType = 'overnight';
}
$checkIn     = trim((string)($input['check_in'] ?? ''));
$checkOut    = trim((string)($input['check_out'] ?? ''));
$guestsCount = (int)($input['guests_count'] ?? 1);
$activities  = $input['activities'] ?? [];

if ($cottageId <= 0) {
    echo json_encode([
        'success'   => false,
        'available' => false,
        'message'   => 'Please select a floating cottage.',
    ]);
    return;
}

$stmtCot = $db->prepare('SELECT * FROM cottages WHERE id = ? LIMIT 1');
$stmtCot->execute([$cottageId]);
$cottage = $stmtCot->fetch();

if (!$cottage || $cottage['status'] !== 'available') {
    echo json_encode([
        'success'   => true,
        'available' => false,
        'reason'    => 'This floating cottage is currently offline for maintenance.',
        'message'   => 'This floating cottage is currently offline for maintenance.',
    ]);
    return;
}

if ($bookingType === 'day_use' && $checkIn !== '') {
    $checkOut = $checkIn;
}

$startDate = DateTimeImmutable::createFromFormat('!Y-m-d', $checkIn);
$endDate   = DateTimeImmutable::createFromFormat('!Y-m-d', $checkOut);
$today     = new DateTimeImmutable('today');

if (!$startDate || $startDate->format('Y-m-d') !== $checkIn || $startDate < $today) {
    echo json_encode([
        'success'   => false,
        'available' => false,
        'message'   => 'Check-in date must be today or a future date.',
    ]);
    return;
}

if ($bookingType === 'overnight' && (!$endDate || $endDate->format('Y-m-d') !== $checkOut || $endDate <= $startDate)) {
    echo json_encode([
        'success'   => false,
        'available' => false,
        'message'   => 'For overnight stays, check-out date must be after check-in date.',
    ]);
    return;
}

$capacityOk = $guestsCount >= 1 && $guestsCount <= (int)$cottage['capacity'];
$dateOk     = isCottageAvailable($cottageId, $checkIn, $checkOut, null, $bookingType);
$available  = $capacityOk && $dateOk;

$reason = 'Available for instant reservation.';
if (!$capacityOk) {
    $reason = 'Exceeds maximum capacity of ' . (int)$cottage['capacity'] . ' guests for ' . $cottage['name'] . '.';
} elseif (!$dateOk) {
    $reason = 'Selected dates overlap an existing reservation or scheduled maintenance blackout.';
}

$cottageSubtotal    = calculateCottageTotal($cottage, $checkIn, $checkOut, $bookingType, $guestsCount);
$activitiesSubtotal = 0.0;

if (is_array($activities) && !empty($activities)) {
    $stmtAct = $db->prepare('SELECT id, price, max_participants FROM water_activities WHERE id = ? AND is_active = 1 LIMIT 1');
    foreach ($activities as $actItem) {
        $actId  = (int)($actItem['id'] ?? 0);
        $actQty = max(1, (int)($actItem['qty'] ?? 1));
        if ($actId > 0) {
            $stmtAct->execute([$actId]);
            $actRow = $stmtAct->fetch();
            if ($actRow) {
                $qtyClamped = min((int)$actRow['max_participants'], $actQty);
                $activitiesSubtotal += round((float)$actRow['price'] * $qtyClamped, 2);
            }
        }
    }
}

$totalAmount = round($cottageSubtotal + $activitiesSubtotal, 2);
$dpRequired  = calculateReservationFee($totalAmount);
$balanceDue  = max(0.0, round($totalAmount - $dpRequired, 2));
$nights      = $bookingType === 'day_use' ? 0 : max(1, (int)$startDate->diff($endDate)->days);

echo json_encode([
    'success'               => true,
    'available'             => $available,
    'reason'                => $reason,
    'cottage_id'            => $cottageId,
    'cottage_name'          => $cottage['name'],
    'capacity'              => (int)$cottage['capacity'],
    'booking_type'          => $bookingType,
    'check_in'              => $checkIn,
    'check_out'             => $checkOut,
    'nights'                => $nights,
    'cottage_subtotal'      => $cottageSubtotal,
    'activities_subtotal'   => $activitiesSubtotal,
    'total_amount'          => $totalAmount,
    'down_payment_required' => $dpRequired,
    'reservation_fee'       => $dpRequired,
    'balance_due'           => $balanceDue,
    'formatted_cottage'     => formatPrice($cottageSubtotal),
    'formatted_activities'  => formatPrice($activitiesSubtotal),
    'formatted_total'       => formatPrice($totalAmount),
    'formatted_dp'          => formatPrice($dpRequired),
    'formatted_balance'     => formatPrice($balanceDue),
    'payment_notice'        => 'Reservation fee is deductible from the final billing. Full payment is made on-site during registration or upon request.',
]);

