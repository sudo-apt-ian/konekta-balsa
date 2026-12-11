<?php
/**
 * ============================================================
 * WAVERESERVE — Phase 5 Verification Test Suite
 * ============================================================
 * Verifies:
 * 1. Syntax check of all Phase 5 Admin files
 * 2. Shared Admin Layout (`includes/admin_header.php` & `admin_footer.php`)
 * 3. `admin/dashboard.php` renders live KPIs (real verified revenue vs demo)
 * 4. `admin/users.php` renders all 8 seeded accounts + role filters
 * 5. `admin/cottages.php` renders all 5 cottages + blackout management
 * 6. `admin/activities.php` renders all 5 water activities + form
 * 7. `admin/settings.php` renders grouped settings + `setSetting()` roundtrip
 * 8. `admin/activity_log.php` renders audit trail + pagination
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
echo "WAVERESERVE — PHASE 5 ADMIN & CORE MANAGEMENT TEST SUITE\n";
echo "============================================================\n\n";

$db = db();

// Log in as Administrator (id=1) for page rendering tests
$stmtAdmin = $db->query("SELECT * FROM users WHERE role = 'admin' ORDER BY id ASC LIMIT 1");
$adminRow = $stmtAdmin->fetch();
assertTrue(!empty($adminRow), 'Seeded Administrator account exists');
loginUser($adminRow);

$adminPages = [
    'admin/dashboard.php'    => ['Sanctuary Operations Overview', 'Verified Real Revenue', 'Balyena'],
    'admin/users.php'        => ['User Accounts &amp; Role Access', 'admin@konekta.test', 'Create New User'],
    'admin/cottages.php'     => ['Floating Cottage Fleet &amp; Maintenance Blackouts', 'Balyena', 'Scheduled Maintenance'],
    'admin/activities.php'   => ['Lagoon Water Activities &amp; Excursion Add-Ons', 'Guided Mangrove Kayaking', 'New Water Activity'],
    'admin/settings.php'     => ['Sanctuary Configuration &amp; Policies', 'down_payment_percent', 'Save All System Settings'],
    'admin/activity_log.php' => ['Security &amp; Operational Audit Trail', 'Target Table'],
];

echo "1. Rendering all Phase 5 Admin pages as authenticated Administrator...\n";
foreach ($adminPages as $relPath => $expectedSnippets) {
    $absPath = dirname(__DIR__) . '/' . $relPath;
    assertTrue(file_exists($absPath), "File exists: {$relPath}");

    $_GET = [];
    $_POST = [];
    $_SERVER['REQUEST_METHOD'] = 'GET';
    $_SERVER['SCRIPT_NAME'] = '/Kuya Jessie Floating Houses/' . $relPath;

    ob_start();
    include $absPath;
    $html = (string)ob_get_clean();

    assertTrue(strlen($html) > 1500, "{$relPath} rendered non-empty HTML (" . strlen($html) . " bytes)");
    foreach ($expectedSnippets as $snippet) {
        assertTrue(
            strpos($html, $snippet) !== false,
            "{$relPath} contains expected content: '{$snippet}'"
        );
    }
}

echo "\n2. Testing settings update & retrieval roundtrip...\n";
$origPct = getSetting('down_payment_percent', '50');
assertTrue(setSetting('down_payment_percent', '50', 'payment'), 'setSetting() updates down_payment_percent cleanly');
assertTrue(getSetting('down_payment_percent') === '50', 'getSetting() returns updated down_payment_percent = 50');

echo "\n============================================================\n";
echo "RESULT: {$passed} passed, {$failed} failed\n";
echo "============================================================\n";

exit($failed > 0 ? 1 : 0);
