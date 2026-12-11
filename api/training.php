<?php
/**
 * ============================================================
 * WAVERESERVE — Lifeguard Training & Certificate Verification API
 * ============================================================
 * GET:
 * - `?action=verify_certificate&certificate_number=KB-CERT-2026-0001`:
 *   Verifies official lifeguard certificates against the database.
 * - `?action=schedule_slots&schedule_id=1`:
 *   Returns live enrollment count and remaining slots for a batch.
 * POST:
 * - `action=record_assessment`: Records trainee skill assessment
 *   and updates running average grade (Staff/Admin).
 * ============================================================
 */
require_once __DIR__ . '/../config/session.php';
require_once __DIR__ . '/../config/database.php';
require_once __DIR__ . '/../config/constants.php';
require_once __DIR__ . '/../includes/functions.php';
require_once __DIR__ . '/../includes/auth.php';
require_once __DIR__ . '/../includes/services/training_service.php';

if (!headers_sent()) {
    header('Content-Type: application/json; charset=utf-8');
}

$db      = db();
$rawBody = file_get_contents('php://input');
$jsonIn  = [];
if (is_string($rawBody) && trim($rawBody) !== '') {
    $decoded = json_decode($rawBody, true);
    if (is_array($decoded)) {
        $jsonIn = $decoded;
    }
}
$input  = array_merge($_GET, $_POST, $jsonIn);
$action = (string)($input['action'] ?? 'verify_certificate');

if (($_SERVER['REQUEST_METHOD'] ?? 'GET') === 'POST') {
    if (!isLoggedIn()) {
        http_response_code(401);
        echo json_encode(['success' => false, 'message' => 'Authentication required.']);
        return;
    }

    $user   = currentUser();
    $userId = (int)$user['id'];
    $role   = (string)$user['role'];

    if (!in_array($role, [ROLE_ADMIN, ROLE_STAFF], true)) {
        http_response_code(403);
        echo json_encode(['success' => false, 'message' => 'Instructor or Administrator permissions required.']);
        return;
    }

    $token = (string)($input['csrf_token'] ?? $_SERVER['HTTP_X_CSRF_TOKEN'] ?? '');
    if (!validateCSRFToken($token)) {
        echo json_encode(['success' => false, 'message' => 'Invalid CSRF token.']);
        return;
    }

    if ($action === 'record_assessment') {
        $res = recordTraineeAssessment(
            $userId,
            (int)($input['enrollment_id'] ?? 0),
            (string)($input['skill_area'] ?? 'Water Rescue Drill'),
            (float)($input['score'] ?? 0),
            (string)($input['result'] ?? 'pass'),
            isset($input['remarks']) ? (string)$input['remarks'] : null
        );
        echo json_encode($res);
        return;
    }
}

if ($action === 'schedule_slots') {
    $scheduleId = (int)($input['schedule_id'] ?? 0);
    $stmt = $db->prepare(
        'SELECT ts.id, ts.batch_code, ts.status, COALESCE(ts.capacity, tp.max_capacity) AS effective_capacity
         FROM training_schedules ts
         JOIN training_programs tp ON tp.id = ts.program_id
         WHERE ts.id = ? LIMIT 1'
    );
    $stmt->execute([$scheduleId]);
    $sched = $stmt->fetch();
    if (!$sched) {
        echo json_encode(['success' => false, 'message' => 'Training schedule not found.']);
        return;
    }

    $enrolled  = getScheduleEnrolledCount($scheduleId, $db);
    $capacity  = (int)$sched['effective_capacity'];
    $remaining = max(0, $capacity - $enrolled);

    echo json_encode([
        'success'         => true,
        'schedule_id'     => $scheduleId,
        'batch_code'      => $sched['batch_code'],
        'capacity'        => $capacity,
        'enrolled_count'  => $enrolled,
        'remaining_slots' => $remaining,
        'has_slots'       => hasTrainingSlots($scheduleId),
    ]);
    return;
}

// Default GET action: verify_certificate
$certNo = trim((string)($input['certificate_number'] ?? $input['cert_no'] ?? ''));
$cert   = verifyLifeguardCertificate($certNo);

if (!$cert) {
    echo json_encode([
        'success'  => true,
        'verified' => false,
        'message'  => 'No active certificate matches the provided certificate number.',
    ]);
    return;
}

echo json_encode([
    'success'     => true,
    'verified'    => true,
    'certificate' => [
        'certificate_number' => $cert['certificate_number'],
        'holder_name'        => $cert['first_name'] . ' ' . $cert['last_name'],
        'program_title'      => $cert['program_title'],
        'certification_type' => $cert['certification_type'],
        'batch_code'         => $cert['batch_code'],
        'final_grade'        => (float)$cert['final_grade'],
        'issued_at'          => $cert['issued_at'],
    ],
]);

