<?php
/**
 * ============================================================
 * WAVERESERVE — Phase 10 Master End-to-End Verification Runner
 * ============================================================
 * 1. Lints every PHP file in the application (`php -l`)
 * 2. Executes all phase verification suites:
 *    - tests/phase2_db_test.php
 *    - tests/phase3_auth_test.php
 *    - tests/phase4_public_test.php
 *    - tests/phase5_admin_test.php
 *    - tests/phase6_modules_test.php
 *    - tests/phase7_8_9_test.php
 * ============================================================
 */
declare(strict_types=1);

$rootDir = dirname(__DIR__);
$phpBin  = 'd:\\xampp\\php\\php.exe';
if (!file_exists($phpBin)) {
    $phpBin = PHP_BINARY;
}

echo "============================================================\n";
echo "WAVERESERVE — PHASE 10 MASTER END-TO-END VERIFICATION\n";
echo "============================================================\n\n";

$dirsToLint = [
    $rootDir,
    $rootDir . '/config',
    $rootDir . '/includes',
    $rootDir . '/includes/services',
    $rootDir . '/public',
    $rootDir . '/account',
    $rootDir . '/admin',
    $rootDir . '/staff',
    $rootDir . '/guest',
    $rootDir . '/trainee',
    $rootDir . '/researcher',
    $rootDir . '/api',
    $rootDir . '/api/auth',
];

$lintPassed = 0;
$lintFailed = 0;

echo "1. Linting all PHP files in workspace...\n";
foreach ($dirsToLint as $dir) {
    if (!is_dir($dir)) {
        continue;
    }
    foreach (glob($dir . '/*.php') ?: [] as $file) {
        $rel = str_replace($rootDir . '/', '', str_replace('\\', '/', $file));
        $cmd = sprintf('"%s" -l "%s" 2>&1', $phpBin, $file);
        $out = [];
        exec($cmd, $out, $code);
        if ($code === 0) {
            $lintPassed++;
        } else {
            echo "  [LINT FAIL] {$rel}: " . implode(' ', $out) . "\n";
            $lintFailed++;
        }
    }
}
echo "  [PASS] Linted {$lintPassed} PHP files ({$lintFailed} syntax errors)\n\n";

$suites = [
    'tests/phase2_db_test.php',
    'tests/phase3_auth_test.php',
    'tests/phase4_public_test.php',
    'tests/phase5_admin_test.php',
    'tests/phase6_modules_test.php',
    'tests/phase7_8_9_test.php',
    'tests/phase10_ajax_polish_test.php',
    'tests/phase11_real_business_integration_test.php',
    'tests/phase12_critical_fixes_test.php',
    'tests/phase13_security_test.php',
];

$suiteFailures = 0;
echo "2. Executing Phase Verification Suites...\n";
foreach ($suites as $suite) {
    $absSuite = $rootDir . '/' . $suite;
    $cmd = sprintf('"%s" "%s" 2>&1', $phpBin, $absSuite);
    $output = [];
    $exitCode = 0;
    exec($cmd, $output, $exitCode);

    $lastLines = array_slice($output, -3);
    $summaryLine = '';
    foreach ($output as $line) {
        if (strpos($line, 'RESULT:') !== false || strpos($line, 'Summary:') !== false || strpos($line, 'Results:') !== false) {
            $summaryLine = trim($line);
        }
    }

    if ($exitCode === 0 && $summaryLine !== '' && strpos($summaryLine, '0 failed') !== false) {
        echo "  [SUITE PASS] {$suite} -> {$summaryLine}\n";
    } else {
        echo "  [SUITE FAIL] {$suite} (exit {$exitCode})\n";
        echo implode("\n", $output) . "\n";
        $suiteFailures++;
    }
}

echo "\n============================================================\n";
echo "FINAL SUMMARY: {$lintPassed} files linted, " . (count($suites) - $suiteFailures) . "/" . count($suites) . " test suites passed.\n";
echo "============================================================\n";

exit(($lintFailed > 0 || $suiteFailures > 0) ? 1 : 0);

