<?php
/**
 * ============================================================
 * WAVERESERVE — Phase 4 Design System & Public Website Tests
 * ============================================================
 * Run from workspace root:
 *   d:\xampp\php\php.exe tests/phase4_public_test.php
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

function assertTrue(bool $condition, string $label): void
{
    global $passed, $failed;
    if ($condition) {
        echo "  [PASS] {$label}\n";
        $passed++;
    } else {
        echo "  [FAIL] {$label}\n";
        $failed++;
    }
}

echo "============================================================\n";
echo "WAVERESERVE — Phase 4 Design System & Public Site Suite\n";
echo "============================================================\n\n";

$db = db();

// ── Test 1: SVG Illustrations & Placeholders Exist ───────────
echo "1. Resort Illustrations & Placeholder Assets\n";
$requiredAssets = [
    BASE_PATH . '/assets/img/placeholders/default-cottage.svg',
    BASE_PATH . '/assets/img/placeholders/default-avatar.svg',
    BASE_PATH . '/assets/img/cottages/balsa-amihan.svg',
    BASE_PATH . '/assets/img/cottages/balsa-habagat.svg',
    BASE_PATH . '/assets/img/cottages/balsa-tala.svg',
    BASE_PATH . '/assets/img/cottages/balsa-sinag.svg',
    BASE_PATH . '/assets/img/cottages/balsa-alon.svg',
];
foreach ($requiredAssets as $path) {
    assertTrue(file_exists($path) && filesize($path) > 100, 'Asset exists: ' . basename($path));
}

// ── Test 2: Helper URL Resolution for All Seeded Cottages ────
echo "\n2. cottageImageUrl() & Day-Use / Overnight Pricing\n";
$cottages = $db->query('SELECT * FROM cottages ORDER BY id ASC')->fetchAll();
assertTrue(count($cottages) === 6, 'All 6 official floating cottages loaded from MySQL');

foreach ($cottages as $c) {
    $url = cottageImageUrl($c['featured_image']);
    assertTrue(!str_contains($url, 'default-cottage.svg'), "Cottage '{$c['name']}' resolves custom photo URL ({$url})");
}

$overnightQuote = calculateCottageTotal($cottages[0], '2026-12-01', '2026-12-02', 'overnight', 10);
$overnightMid   = calculateCottageTotal($cottages[0], '2026-12-01', '2026-12-02', 'overnight', 14);
$overnightMax   = calculateCottageTotal($cottages[0], '2026-12-01', '2026-12-02', 'overnight', 18);
$dayUseQuote    = calculateCottageTotal($cottages[0], '2026-12-01', '2026-12-02', 'day_use', 10);
$dayUseMid      = calculateCottageTotal($cottages[0], '2026-12-01', '2026-12-02', 'day_use', 14);
$dayUseMax      = calculateCottageTotal($cottages[0], '2026-12-01', '2026-12-02', 'day_use', 18);
assertTrue($overnightQuote === 12000.00, "Balyena 1-night overnight quote (<=10 pax) = ₱12,000.00 (got {$overnightQuote})");
assertTrue($overnightMid === 15000.00, "Balyena 1-night overnight quote (12-15 pax) = ₱15,000.00 (got {$overnightMid})");
assertTrue($overnightMax === 20000.00, "Balyena 1-night overnight quote (16-20 pax) = ₱20,000.00 (got {$overnightMax})");
assertTrue($dayUseQuote === 8500.00, "Balyena 1-day tour quote (<=10 pax) = ₱8,500.00 (got {$dayUseQuote})");
assertTrue($dayUseMid === 10000.00, "Balyena 1-day tour quote (12-15 pax) = ₱10,000.00 (got {$dayUseMid})");
assertTrue($dayUseMax === 12500.00, "Balyena 1-day tour quote (16-20 pax) = ₱12,500.00 (got {$dayUseMax})");

// ── Test 3: Public Pages Render Live DB Data via CLI Subprocess ─
echo "\n3. Public Pages Render Live MySQL Data Without Errors\n";
$pagesToRender = [
    'index.php'                  => 'Balyena',
    'public/cottages.php'        => 'Bluestar',
    'public/cottage.php'         => 'Published Mooring Rates',
    'public/activities.php'      => 'Mangrove &amp; Lagoon Kayak Trail',
    'public/training.php'        => 'OWL-2026-B1',
    'public/research.php'        => 'RES-2611-001',
    'public/login.php'           => 'Welcome back',
    'public/register.php'        => 'Account purpose / role',
    'public/forgot_password.php' => 'Reset your password',
];

$phpBin = PHP_BINARY;
foreach ($pagesToRender as $relPath => $expectedText) {
    $fullPath = BASE_PATH . '/' . $relPath;
    $cmd = sprintf('"%s" "%s" 2>&1', $phpBin, $fullPath);
    $output = (string)shell_exec($cmd);
    $hasFatalOrWarn = preg_match('/(Fatal error|Parse error|Warning:|Notice:|Deprecated:)/i', $output) === 1;
    $containsExpected = str_contains($output, $expectedText);
    assertTrue(!$hasFatalOrWarn && $containsExpected, "Page {$relPath} renders '{$expectedText}' cleanly with zero PHP warnings/errors");
}

echo "\n============================================================\n";
echo "Summary: {$passed} passed, {$failed} failed\n";
echo "============================================================\n";

exit($failed > 0 ? 1 : 0);

