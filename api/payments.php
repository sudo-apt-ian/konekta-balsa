<?php
/**
 * ============================================================
 * WAVERESERVE — Payments Backend API (AJAX)
 * ============================================================
 * Supports:
 * - `record_cash`: On-site verified cash payment recording (Staff & Admin)
 * - `refund_payment`: Partial or full refund processing (Admin only)
 * - `get_ledger`: Returns payment ledger summary for a reservation,
 *                 enrollment, or research project.
 * ============================================================
 */
require_once __DIR__ . '/../config/session.php';
require_once __DIR__ . '/../config/database.php';
require_once __DIR__ . '/../config/constants.php';
require_once __DIR__ . '/../includes/functions.php';
require_once __DIR__ . '/../includes/auth.php';
require_once __DIR__ . '/../includes/services/payment_service.php';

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
$db     = db();

$rawBody = file_get_contents('php://input');
$jsonIn  = [];
if (is_string($rawBody) && trim($rawBody) !== '') {
    $decoded = json_decode($rawBody, true);
    if (is_array($decoded)) {
        $jsonIn = $decoded;
    }
}
$input  = array_merge($_GET, $_POST, $jsonIn);
$action = (string)($input['action'] ?? 'get_ledger');

if (($_SERVER['REQUEST_METHOD'] ?? 'GET') === 'POST') {
    $token = (string)($input['csrf_token'] ?? $_SERVER['HTTP_X_CSRF_TOKEN'] ?? '');
    if (!validateCSRFToken($token)) {
        echo json_encode(['success' => false, 'message' => 'Invalid CSRF token.']);
        return;
    }

    if ($action === 'record_cash') {
        if (!in_array($role, [ROLE_ADMIN, ROLE_STAFF], true)) {
            http_response_code(403);
            echo json_encode(['success' => false, 'message' => 'Only Admin or Staff can record on-site cash payments.']);
            return;
        }

        $res = recordOnsiteCashPayment(
            $userId,
            (string)($input['target_type'] ?? 'reservation'),
            (int)($input['target_id'] ?? 0),
            (float)($input['amount'] ?? 0),
            (string)($input['payment_type'] ?? 'full_payment'),
            isset($input['notes']) ? (string)$input['notes'] : null
        );
        echo json_encode($res);
        return;
    }

    if ($action === 'refund_payment') {
        if ($role !== ROLE_ADMIN) {
            http_response_code(403);
            echo json_encode(['success' => false, 'message' => 'Only Administrators can issue payment refunds.']);
            return;
        }

        $res = processPaymentRefund(
            $userId,
            (int)($input['payment_id'] ?? 0),
            (float)($input['refund_amount'] ?? 0),
            (string)($input['reason'] ?? 'Administrative refund processed.')
        );
        echo json_encode($res);
        return;
    }
}

$resId = !empty($input['reservation_id']) ? (int)$input['reservation_id'] : null;
$enrId = !empty($input['enrollment_id']) ? (int)$input['enrollment_id'] : null;
$rsId  = !empty($input['research_id']) ? (int)$input['research_id'] : null;

// Ownership check (IDOR): only Admin/Staff may read any ledger; everyone else only their own records.
if (!in_array($role, [ROLE_ADMIN, ROLE_STAFF], true)) {
    $ownerSql = null;
    $ownerId  = null;
    if ($resId !== null && $resId > 0) {
        $ownerSql = 'SELECT user_id FROM reservations WHERE id = ? LIMIT 1';
        $ownerId  = $resId;
    } elseif ($enrId !== null && $enrId > 0) {
        $ownerSql = 'SELECT user_id FROM trainee_enrollments WHERE id = ? LIMIT 1';
        $ownerId  = $enrId;
    } elseif ($rsId !== null && $rsId > 0) {
        $ownerSql = 'SELECT user_id FROM research_reservations WHERE id = ? LIMIT 1';
        $ownerId  = $rsId;
    }

    $ownerRow = null;
    if ($ownerSql !== null) {
        $stmtOwn = $db->prepare($ownerSql);
        $stmtOwn->execute([$ownerId]);
        $ownerRow = $stmtOwn->fetch();
    }
    if (!$ownerRow || (int)$ownerRow['user_id'] !== $userId) {
        http_response_code(403);
        echo json_encode(['success' => false, 'message' => 'Access denied to this payment ledger.']);
        return;
    }
}

$ledger = syncTargetPaymentLedger($db, $resId, $enrId, $rsId);

echo json_encode([
    'success' => true,
    'ledger'  => $ledger,
]);

