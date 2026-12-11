<?php
/**
 * ============================================================
 * WAVERESERVE — Live Reports & Analytics Backend API
 * ============================================================
 * Returns JSON analytics from MySQL for Admin/Staff reporting:
 * - Real verified revenue vs. demo volume
 * - Cottage performance & occupancy breakdown
 * - Lifeguard training batch enrollment & completion metrics
 * - Research reservation status breakdown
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

if (!isLoggedIn() || !hasRole([ROLE_ADMIN, ROLE_STAFF])) {
    http_response_code(403);
    echo json_encode(['success' => false, 'message' => 'Administrator or Staff authorization required.']);
    return;
}

$db = db();

$realRevenue = getRealVerifiedRevenue($db);
$demoVolume  = (float)$db->query(
    "SELECT COALESCE(SUM(CASE WHEN status = 'verified' AND is_demo = 1 AND payment_type != 'refund' THEN amount ELSE 0 END), 0) FROM payments"
)->fetchColumn();

$cottageMetrics = $db->query(
    "SELECT c.id, c.name, c.capacity, c.status,
            COUNT(r.id) AS total_bookings,
            COALESCE(SUM(CASE WHEN r.status NOT IN ('cancelled','no_show') THEN r.total_amount ELSE 0 END), 0) AS booked_value
     FROM cottages c
     LEFT JOIN reservations r ON r.cottage_id = c.id
     GROUP BY c.id
     ORDER BY c.sort_order ASC, c.id ASC"
)->fetchAll();

$trainingMetrics = $db->query(
    "SELECT tp.id, tp.title, tp.certification_type,
            COUNT(te.id) AS total_enrollments,
            SUM(CASE WHEN te.status = 'completed' THEN 1 ELSE 0 END) AS completed_count
     FROM training_programs tp
     LEFT JOIN training_schedules ts ON ts.program_id = tp.id
     LEFT JOIN trainee_enrollments te ON te.schedule_id = ts.id
     GROUP BY tp.id
     ORDER BY tp.id ASC"
)->fetchAll();

$researchMetrics = $db->query(
    'SELECT status, COUNT(*) AS total FROM research_reservations GROUP BY status'
)->fetchAll();

$educationalMetrics = $db->query(
    "SELECT status, COUNT(*) AS count, COALESCE(SUM(participants_count), 0) AS total_students FROM educational_inquiries GROUP BY status"
)->fetchAll();

echo json_encode([
    'success'               => true,
    'real_verified_revenue' => $realRevenue,
    'demo_simulated_volume' => round($demoVolume, 2),
    'cottages'              => $cottageMetrics,
    'training_programs'     => $trainingMetrics,
    'research_by_status'    => $researchMetrics,
    'educational_inquiries' => $educationalMetrics,
]);

