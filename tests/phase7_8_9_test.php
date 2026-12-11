<?php
/**
 * ============================================================
 * WAVERESERVE — Phases 7, 8 & 9 Verification Test Suite
 * ============================================================
 * Verifies:
 * 1. Phase 7: Threaded Messaging & Notifications (`guest/messages.php`,
 *    `staff/messages.php`, `admin/messages.php`, `account/notifications.php`)
 * 2. Phase 8: Online Payment & Down Payment Management (`account/pay.php`,
 *    `admin/payments.php`, real vs demo revenue separation)
 * 3. Phase 9: Reports & Analytics (`admin/reports.php`)
 * ============================================================
 */
declare(strict_types=1);

require_once __DIR__ . '/../config/session.php';
require_once __DIR__ . '/../config/database.php';
require_once __DIR__ . '/../config/constants.php';
require_once __DIR__ . '/../includes/functions.php';
require_once __DIR__ . '/../includes/auth.php';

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

echo "============================================================\n";
echo "WAVERESERVE — PHASES 7, 8 & 9 VERIFICATION TEST SUITE\n";
echo "============================================================\n\n";

$db = db();

function loginAsRole(PDO $db, string $role): array
{
    $stmt = $db->prepare('SELECT * FROM users WHERE role = ? AND is_active = 1 ORDER BY id ASC LIMIT 1');
    $stmt->execute([$role]);
    $u = $stmt->fetch();
    if ($u) {
        loginUser($u);
    }
    return $u ?: [];
}

function renderScript(string $relPath, array $get = []): string
{
    $absPath = dirname(__DIR__) . '/' . $relPath;
    $_GET = $get;
    $_POST = [];
    $_SERVER['REQUEST_METHOD'] = 'GET';
    $_SERVER['SCRIPT_NAME'] = '/Kuya Jessie Floating Houses/' . $relPath;

    ob_start();
    include $absPath;
    return (string)ob_get_clean();
}

echo "1. Testing Phase 7 — Threaded Messaging & Notification Center...\n";
loginAsRole($db, ROLE_GUEST);
$guestMsgHtml = renderScript('guest/messages.php');
assertTrue(strlen($guestMsgHtml) > 1500, 'guest/messages.php rendered (' . strlen($guestMsgHtml) . ' bytes)');
assertTrue(strpos($guestMsgHtml, 'Concierge &amp; Instructor Inbox') !== false, 'guest/messages.php contains Concierge & Instructor Inbox');

$notifHtml = renderScript('account/notifications.php');
assertTrue(strlen($notifHtml) > 1500, 'account/notifications.php rendered (' . strlen($notifHtml) . ' bytes)');
assertTrue(strpos($notifHtml, 'Notification Center') !== false, 'account/notifications.php contains Notification Center');

loginAsRole($db, ROLE_STAFF);
$staffMsgHtml = renderScript('staff/messages.php');
assertTrue(strlen($staffMsgHtml) > 1500, 'staff/messages.php rendered (' . strlen($staffMsgHtml) . ' bytes)');
assertTrue(strpos($staffMsgHtml, 'Client &amp; Trainee Message Threads') !== false, 'staff/messages.php contains Client & Trainee Message Threads');

loginAsRole($db, ROLE_ADMIN);
$adminMsgHtml = renderScript('admin/messages.php');
assertTrue(strlen($adminMsgHtml) > 1500, 'admin/messages.php rendered (' . strlen($adminMsgHtml) . ' bytes)');
assertTrue(strpos($adminMsgHtml, 'Client &amp; Trainee Threaded Inbox') !== false, 'admin/messages.php contains Client & Trainee Threaded Inbox');

echo "\n2. Testing Phase 8 — Online Payment & Down Payment Management...\n";
loginAsRole($db, ROLE_GUEST);
$guestResId = (int)$db->query("SELECT id FROM reservations WHERE user_id = 3 ORDER BY id ASC LIMIT 1")->fetchColumn();
assertTrue($guestResId > 0, 'Found guest reservation #' . $guestResId);

$payHtml = renderScript('account/pay.php', ['type' => 'reservation', 'id' => $guestResId]);
assertTrue(strlen($payHtml) > 1500, 'account/pay.php rendered (' . strlen($payHtml) . ' bytes)');
assertTrue(strpos($payHtml, 'Submit Down Payment or Balance') !== false, 'account/pay.php contains Submit Down Payment or Balance');
assertTrue(strpos($payHtml, '[DEMO MODE]') === false && strpos($payHtml, 'GCash') !== false, 'account/pay.php hides Demo Mode Checkout by default and offers real payment channels');

loginAsRole($db, ROLE_ADMIN);
$adminPayHtml = renderScript('admin/payments.php');
assertTrue(strlen($adminPayHtml) > 1500, 'admin/payments.php rendered (' . strlen($adminPayHtml) . ' bytes)');
assertTrue(strpos($adminPayHtml, 'Online Payment &amp; Down Payment Ledger') !== false, 'admin/payments.php contains Online Payment & Down Payment Ledger');
assertTrue(strpos($adminPayHtml, 'Verified Real Revenue (is_demo = 0)') !== false, 'admin/payments.php separates Real Verified Revenue from Demo Volume');

echo "\n3. Testing Phase 9 — Reports & Analytics...\n";
$reportsHtml = renderScript('admin/reports.php');
assertTrue(strlen($reportsHtml) > 1500, 'admin/reports.php rendered (' . strlen($reportsHtml) . ' bytes)');
assertTrue(strpos($reportsHtml, 'Sanctuary Reports &amp; Operational Analytics') !== false, 'admin/reports.php contains Sanctuary Reports & Operational Analytics');
assertTrue(strpos($reportsHtml, '1. Floating Cottage Occupancy &amp; Revenue Breakdown') !== false, 'admin/reports.php renders Cottage Occupancy & Revenue table');
assertTrue(strpos($reportsHtml, '2. Lifeguard Training Programs, Graduation &amp; Certification Metrics') !== false, 'admin/reports.php renders Lifeguard Schooling metrics table');
assertTrue(strpos($reportsHtml, 'Export CSV Ledger') !== false, 'admin/reports.php includes CSV export button');

echo "\n============================================================\n";
echo "RESULT: {$passed} passed, {$failed} failed\n";
echo "============================================================\n";

exit($failed > 0 ? 1 : 0);

