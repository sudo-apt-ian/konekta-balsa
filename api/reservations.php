<?php
/**
 * ============================================================
 * WAVERESERVE — Reservations Backend API (AJAX)
 * ============================================================
 * GET: Returns reservation details, water activity add-ons, and
 *      status history for the booking owner, Staff, or Admin.
 * POST: Performs CSRF-protected, role-validated status transitions
 *       (`confirmed`, `checked_in`, `completed`, `cancelled`, `no_show`).
 * ============================================================
 */
require_once __DIR__ . '/../config/session.php';
require_once __DIR__ . '/../config/database.php';
require_once __DIR__ . '/../config/constants.php';
require_once __DIR__ . '/../includes/functions.php';
require_once __DIR__ . '/../includes/auth.php';
require_once __DIR__ . '/../includes/services/reservation_service.php';

if (!headers_sent()) {
    header('Content-Type: application/json; charset=utf-8');
}

if (!isLoggedIn()) {
    http_response_code(401);
    echo json_encode(['success' => false, 'message' => 'Authentication required.']);
    return;
}

$user   = currentUser();
$userId = (int)$user['id'];
$role   = (string)$user['role'];

$rawBody = file_get_contents('php://input');
$jsonIn  = [];
if (is_string($rawBody) && trim($rawBody) !== '') {
    $decoded = json_decode($rawBody, true);
    if (is_array($decoded)) {
        $jsonIn = $decoded;
    }
}
$input         = array_merge($_GET, $_POST, $jsonIn);
$reservationId = (int)($input['reservation_id'] ?? $input['id'] ?? 0);

if (($_SERVER['REQUEST_METHOD'] ?? 'GET') === 'POST') {
    $token = (string)($input['csrf_token'] ?? $_SERVER['HTTP_X_CSRF_TOKEN'] ?? '');
    if (!validateCSRFToken($token)) {
        echo json_encode(['success' => false, 'message' => 'Invalid CSRF token.']);
        return;
    }

    $nextStatus = trim((string)($input['status'] ?? ''));
    $reason     = isset($input['reason']) ? trim((string)$input['reason']) : null;

    $result = transitionReservationStatus($reservationId, $nextStatus, $userId, $role, $reason);
    echo json_encode($result);
    return;
}

if ($reservationId <= 0) {
    echo json_encode(['success' => false, 'message' => 'Valid reservation_id is required.']);
    return;
}

$details = getReservationDetails($reservationId);
if (!$details) {
    echo json_encode(['success' => false, 'message' => 'Reservation not found.']);
    return;
}

$isStaffOrAdmin = in_array($role, [ROLE_ADMIN, ROLE_STAFF], true);
if (!$isStaffOrAdmin && (int)$details['user_id'] !== $userId) {
    http_response_code(403);
    echo json_encode(['success' => false, 'message' => 'Access denied to this reservation.']);
    return;
}

echo json_encode([
    'success'     => true,
    'reservation' => $details,
]);

