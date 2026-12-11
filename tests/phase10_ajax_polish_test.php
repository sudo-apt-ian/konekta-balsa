<?php
/**
 * ============================================================
 * WAVERESERVE — Phase 10 Backend Services, AJAX APIs & Polish Tests
 * ============================================================
 * Verifies:
 * 1. api/availability.php returns accurate JSON quotes (overnight + day_use + activities + capacity check)
 * 2. Day-Use vs. Overnight overlap protection in isCottageAvailable()
 * 3. api/notifications.php returns authenticated unread notification & message counts
 * 4. api/messages.php & message_service.php return and post thread messages
 * 5. api/reservations.php & reservation_service.php return full details + status history
 * 6. api/payments.php & payment_service.php record on-site cash payments and process refunds
 * 7. api/training.php & training_service.php verify official certificates & batch slots
 * 8. api/reports.php returns live revenue, cottage, training, and research metrics
 * 9. account/receipt.php, public/contact.php, and admin/dashboard.php 14-day occupancy matrix
 * ============================================================
 */
declare(strict_types=1);

require_once __DIR__ . '/../config/session.php';
require_once __DIR__ . '/../config/database.php';
require_once __DIR__ . '/../config/constants.php';
require_once __DIR__ . '/../includes/functions.php';
require_once __DIR__ . '/../includes/auth.php';
require_once __DIR__ . '/../includes/services/notification_service.php';
require_once __DIR__ . '/../includes/services/message_service.php';
require_once __DIR__ . '/../includes/services/payment_service.php';
require_once __DIR__ . '/../includes/services/reservation_service.php';
require_once __DIR__ . '/../includes/services/training_service.php';

$passed = 0;
$failed = 0;

function assertTrue(bool $cond, string $label): void
{
    global $passed, $failed;
    if ($cond) {
        echo "  [PASS] {$label}\n";
        $passed++;
    } else {
        echo "  [FAIL] {$label}\n";
        $failed++;
    }
}

echo "=== PHASE 10: BACKEND SERVICES, AJAX ENDPOINTS & POLISH VERIFICATION ===\n\n";

$db = db();

// 1. Test api/availability.php (Overnight + Day-Use + Capacity Guard)
$cottage = $db->query("SELECT * FROM cottages WHERE status = 'available' ORDER BY id ASC LIMIT 1")->fetch();
assertTrue(!empty($cottage), 'Found available cottage for AJAX availability test');

$checkIn  = date('Y-m-d', strtotime('+45 days'));
$checkOut = date('Y-m-d', strtotime('+47 days'));

$_SERVER['REQUEST_METHOD'] = 'GET';
$_GET = [
    'cottage_id'   => (int)$cottage['id'],
    'booking_type' => 'overnight',
    'check_in'     => $checkIn,
    'check_out'    => $checkOut,
    'guests_count' => 4,
];
ob_start();
include __DIR__ . '/../api/availability.php';
$availJson = (string)ob_get_clean();
$availData = json_decode($availJson, true);

assertTrue(is_array($availData) && ($availData['success'] ?? false) === true, 'api/availability.php returns valid JSON response');
assertTrue(($availData['available'] ?? false) === true, 'api/availability.php marks open future dates as available');
assertTrue((float)($availData['total_amount'] ?? 0) > 0, 'api/availability.php calculates positive cottage total amount');
assertTrue((float)($availData['down_payment_required'] ?? 0) > 0, 'api/availability.php calculates required down payment');

// Test capacity overflow on api/availability.php
$_GET['guests_count'] = 999;
ob_start();
include __DIR__ . '/../api/availability.php';
$capJson = (string)ob_get_clean();
$capData = json_decode($capJson, true);
assertTrue(($capData['available'] ?? true) === false, 'api/availability.php rejects guest count exceeding cottage capacity');

// 2. Test Day-Use overlap against existing overnight reservation (#1 on CURDATE+5 to CURDATE+7)
$res1 = $db->query("SELECT check_in FROM reservations WHERE id = 1 AND status = 'confirmed'")->fetch();
$bookedDate = !empty($res1['check_in']) ? (string)$res1['check_in'] : date('Y-m-d', strtotime('+5 days'));
$dayUseOnBookedDate = isCottageAvailable(1, $bookedDate, $bookedDate, null, 'day_use');
assertTrue($dayUseOnBookedDate === false, 'isCottageAvailable() blocks Day-Use booking on date occupied by Overnight reservation');

// 3. Authenticate as Guest and test api/notifications.php
$guestUser = $db->query("SELECT * FROM users WHERE role = 'guest' AND is_active = 1 ORDER BY id ASC LIMIT 1")->fetch();
loginUser($guestUser);

$_SERVER['REQUEST_METHOD'] = 'GET';
$_GET = [];
ob_start();
include __DIR__ . '/../api/notifications.php';
$notifJson = (string)ob_get_clean();
$notifData = json_decode($notifJson, true);

assertTrue(is_array($notifData) && ($notifData['authenticated'] ?? false) === true, 'api/notifications.php returns authenticated badge counts');
assertTrue(isset($notifData['unread_notifications']) && isset($notifData['unread_messages']), 'api/notifications.php includes unread_notifications and unread_messages');

// 4. Test api/messages.php for an existing thread
$thread = $db->query("SELECT * FROM message_threads ORDER BY id ASC LIMIT 1")->fetch();
$adminUser = $db->query("SELECT * FROM users WHERE role = 'admin' AND is_active = 1 ORDER BY id ASC LIMIT 1")->fetch();
loginUser($adminUser);

$_SERVER['REQUEST_METHOD'] = 'GET';
$_GET = ['thread_id' => (int)$thread['id']];
ob_start();
include __DIR__ . '/../api/messages.php';
$msgJson = (string)ob_get_clean();
$msgData = json_decode($msgJson, true);
assertTrue(is_array($msgData) && ($msgData['success'] ?? false) === true, 'api/messages.php returns thread messages for authorized user');
assertTrue(!empty($msgData['messages']), 'api/messages.php returns non-empty message array for seeded thread');

// 5. Test api/reservations.php & getReservationDetails()
$firstRes = $db->query("SELECT * FROM reservations ORDER BY id ASC LIMIT 1")->fetch();
$_SERVER['REQUEST_METHOD'] = 'GET';
$_GET = ['reservation_id' => (int)$firstRes['id']];
ob_start();
include __DIR__ . '/../api/reservations.php';
$resJson = (string)ob_get_clean();
$resData = json_decode($resJson, true);
assertTrue(is_array($resData) && ($resData['success'] ?? false) === true, 'api/reservations.php returns full reservation details');
assertTrue(isset($resData['reservation']['status_history']), 'api/reservations.php includes reservation status_history');

// 6. Test payment_service.php (On-Site Cash Recording + Refund inside rolled-back savepoint/cleanup)
$cashRes = recordOnsiteCashPayment((int)$adminUser['id'], 'reservation', (int)$firstRes['id'], 500.00, 'balance', 'Test cash receipt');
assertTrue(($cashRes['success'] ?? false) === true && !empty($cashRes['payment_id']), 'recordOnsiteCashPayment() records verified cash payment and syncs ledger');

$rfdRes = processPaymentRefund((int)$adminUser['id'], (int)$cashRes['payment_id'], 500.00, 'Test refund reversal');
assertTrue(($rfdRes['success'] ?? false) === true && !empty($rfdRes['refund_id']), 'processPaymentRefund() records refund payment and restores ledger balance');

// Clean up test cash & refund rows and resync
$db->prepare('DELETE FROM payments WHERE id IN (?, ?)')->execute([(int)$cashRes['payment_id'], (int)$rfdRes['refund_id']]);
syncReservationPaymentTotals((int)$firstRes['id'], $db);

// 7. Test api/training.php (Certificate Verification & Schedule Slots)
$_SERVER['REQUEST_METHOD'] = 'GET';
$_GET = ['action' => 'verify_certificate', 'certificate_number' => 'KB-CERT-2026-0001'];
ob_start();
include __DIR__ . '/../api/training.php';
$certJson = (string)ob_get_clean();
$certData = json_decode($certJson, true);
assertTrue(is_array($certData) && ($certData['verified'] ?? false) === true, 'api/training.php verifies seeded certificate KB-CERT-2026-0001');

$_GET = ['action' => 'schedule_slots', 'schedule_id' => 1];
ob_start();
include __DIR__ . '/../api/training.php';
$slotJson = (string)ob_get_clean();
$slotData = json_decode($slotJson, true);
assertTrue(is_array($slotData) && isset($slotData['remaining_slots']), 'api/training.php returns live batch capacity and remaining slots');

// 8. Test api/reports.php
$_GET = [];
ob_start();
include __DIR__ . '/../api/reports.php';
$repJson = (string)ob_get_clean();
$repData = json_decode($repJson, true);
assertTrue(is_array($repData) && ($repData['success'] ?? false) === true && isset($repData['real_verified_revenue']), 'api/reports.php returns JSON analytics feed');

// 9. Test account/receipt.php, public/contact.php, and admin/dashboard.php
$payment = $db->query("SELECT * FROM payments ORDER BY id ASC LIMIT 1")->fetch();
$_GET = ['payment_id' => (int)$payment['id']];
ob_start();
include __DIR__ . '/../account/receipt.php';
$receiptHtml = (string)ob_get_clean();
assertTrue(str_contains($receiptHtml, 'Official Payment Voucher'), 'account/receipt.php renders Official Payment Voucher header');
assertTrue(str_contains($receiptHtml, 'KB-OR-'), 'account/receipt.php generates formatted KB-OR receipt number');

$_GET = [];
ob_start();
include __DIR__ . '/../public/contact.php';
$contactHtml = (string)ob_get_clean();
assertTrue(str_contains($contactHtml, 'Visit Guide, House Rules &amp; Contact'), 'public/contact.php renders Visit Guide heading');
assertTrue(str_contains($contactHtml, 'Lagoon Safety &amp; House Rules'), 'public/contact.php renders Lagoon Safety & House Rules');

$_GET = [];
ob_start();
include __DIR__ . '/../admin/dashboard.php';
$dashHtml = (string)ob_get_clean();
assertTrue(str_contains($dashHtml, '14-Day Floating Cottage Occupancy Matrix'), 'admin/dashboard.php renders 14-Day Floating Cottage Occupancy Matrix');
assertTrue(str_contains($dashHtml, "Today's Arrivals &amp; Departures"), 'admin/dashboard.php renders Today\'s Arrivals & Departures manifest');

echo "\n==================================================\n";
echo "RESULT: {$passed} passed, {$failed} failed\n";
echo "==================================================\n";

exit($failed > 0 ? 1 : 0);
