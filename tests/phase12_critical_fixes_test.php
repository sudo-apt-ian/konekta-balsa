<?php
/**
 * ============================================================
 * WAVERESERVE — Phase 12: Critical Fixes Regression Tests
 * ============================================================
 * Verifies all fixes from the 2026-11-09 code review:
 *   1. handleUpload() alias exists and returns correct keys
 *   2. SVG banned from ALLOWED_IMAGE_TYPES constant
 *   3. Maya added to payments ENUM (DB)
 *   4. ₱2,000 min fee enforced for reservations only
 *   5. display_errors is Off in .htaccess
 *   6. session.php uses dynamic HTTPS detection
 *   7. admin/cottages.php uses featured_image (not image_main)
 *   8. renderPagination() exists (regression)
 * ============================================================
 */

// Remove the duplicate defines that constants.php also defines
// (they will be defined by the require_once below)
if (!defined('ALLOW_ALL_ACCESS')) define('ALLOW_ALL_ACCESS', true);
if (!defined('BASE_URL')) define('BASE_URL', '');

require_once __DIR__ . '/../config/constants.php';
require_once __DIR__ . '/../config/database.php';
require_once __DIR__ . '/../includes/functions.php';

$tests  = [];
$passed = 0;
$failed = 0;

function test(string $name, bool $condition, string $detail = ''): void
{
    global $tests, $passed, $failed;
    if ($condition) {
        $tests[] = ['PASS', $name, $detail];
        $passed++;
    } else {
        $tests[] = ['FAIL', $name, $detail];
        $failed++;
    }
}

// ── 1. handleUpload() alias ──────────────────────────────────
test(
    'handleUpload() function exists',
    function_exists('handleUpload'),
    'Alias backward-compatible with existing callers in pay.php, cottages.php, researcher/projects.php'
);

// Validate the return shape with a fake $_FILES entry (no real file — just check the rejection path)
$fakeFiles = [
    'name'     => 'test.php',
    'type'     => 'application/x-httpd-php',
    'tmp_name' => '',
    'error'    => UPLOAD_ERR_NO_FILE,
    'size'     => 0,
];
// Signature: handleUpload(array $file, string $uploadDir, array $allowedExts = ALLOWED_IMAGE_EXT)
$result = handleUpload($fakeFiles, sys_get_temp_dir(), ['jpg', 'jpeg', 'png', 'webp']);
test(
    'handleUpload() returns ok key (bool)',
    isset($result['ok']) && is_bool($result['ok']),
    'Return shape: ok=' . var_export($result['ok'] ?? 'missing', true)
);
test(
    'handleUpload() returns filename key',
    array_key_exists('filename', $result),
    'Return shape: filename key present'
);
test(
    'handleUpload() returns error key',
    array_key_exists('error', $result),
    'Return shape: error key present'
);
test(
    'handleUpload() rejects no-file upload gracefully (ok=false)',
    $result['ok'] === false,
    'UPLOAD_ERR_NO_FILE → ok=false, no exception'
);

// ── 2. SVG banned from constants ────────────────────────────
test(
    'ALLOWED_IMAGE_TYPES excludes image/svg+xml',
    !in_array('image/svg+xml', ALLOWED_IMAGE_TYPES, true),
    'Actual: ' . implode(', ', ALLOWED_IMAGE_TYPES)
);
test(
    'ALLOWED_IMAGE_EXT excludes svg',
    !in_array('svg', ALLOWED_IMAGE_EXT, true),
    'Actual: ' . implode(', ', ALLOWED_IMAGE_EXT)
);
test(
    'ALLOWED_IMAGE_TYPES contains image/jpeg',
    in_array('image/jpeg', ALLOWED_IMAGE_TYPES, true),
    'Sanity check for valid types remaining'
);

// ── 3. Maya in DB ENUM ──────────────────────────────────────
try {
    $db  = db();
    $row = $db->query("SHOW COLUMNS FROM payments LIKE 'payment_method'")->fetch();
    $enumRaw = $row['Type'] ?? '';
    $hasMaya = str_contains($enumRaw, "'maya'");
    test(
        "DB payments.payment_method ENUM includes 'maya'",
        $hasMaya,
        'Column type: ' . $enumRaw
    );
    // Verify other methods still present
    foreach (['cash', 'gcash', 'bank_transfer'] as $method) {
        test(
            "DB payments.payment_method ENUM still has '$method'",
            str_contains($enumRaw, "'{$method}'"),
            'Column type: ' . $enumRaw
        );
    }
} catch (Throwable $e) {
    test('DB connection for ENUM check', false, 'Exception: ' . $e->getMessage());
}

// ── 4. Min reservation fee logic in account/pay.php ─────────
// We can't execute pay.php directly, so we validate the source contains the right guard
$paySrc = file_get_contents(__DIR__ . '/../account/pay.php');
test(
    'account/pay.php has ₱2,000 minimum reservation fee guard',
    str_contains($paySrc, '2000') && str_contains($paySrc, "type === 'reservation'"),
    'Source contains 2000 and reservation type check'
);
test(
    'account/pay.php min fee guard scoped to reservation only (not training/research)',
    str_contains($paySrc, "type === 'reservation'") && !str_contains($paySrc, "type === 'enrollment' && \$amount < 2000"),
    'Fee guard only applies to reservation, not enrollment/research'
);

// ── 5. display_errors Off in .htaccess ──────────────────────
$htaccess = file_get_contents(__DIR__ . '/../.htaccess');
test(
    '.htaccess has php_flag display_errors Off',
    (bool)preg_match('/php_flag\s+display_errors\s+Off/i', $htaccess),
    'Prevents stack traces from leaking to end users'
);
test(
    '.htaccess has php_flag log_errors On',
    (bool)preg_match('/php_flag\s+log_errors\s+On/i', $htaccess),
    'Errors still logged server-side'
);

// ── 6. Session HTTPS detection is dynamic ───────────────────
$sessionSrc = file_get_contents(__DIR__ . '/../config/session.php');
test(
    'config/session.php does NOT hardcode secure => false',
    !str_contains($sessionSrc, "'secure'   => false,"),
    'Hardcoded false removed'
);
test(
    'config/session.php uses dynamic HTTPS detection for secure flag',
    str_contains($sessionSrc, "HTTPS") && str_contains($sessionSrc, "'secure'"),
    'Uses $_SERVER[HTTPS] to auto-detect secure flag'
);

// ── 7. admin/cottages.php uses featured_image column ────────
$cottagesSrc = file_get_contents(__DIR__ . '/../admin/cottages.php');
test(
    'admin/cottages.php does NOT reference image_main in SQL',
    !str_contains($cottagesSrc, 'image_main = ?') && !str_contains($cottagesSrc, 'image_main,'),
    'SQL INSERT/UPDATE now use featured_image'
);
test(
    'admin/cottages.php references featured_image in SQL',
    str_contains($cottagesSrc, 'featured_image = ?') || str_contains($cottagesSrc, 'featured_image,'),
    'Correct DB column name used in queries'
);

// ── 8. renderPagination() regression check ──────────────────
test(
    'renderPagination() function exists (regression)',
    function_exists('renderPagination'),
    'Required by admin/payments.php and similar pages'
);

// ── Output ───────────────────────────────────────────────────
echo "\n";
echo "=================================================================\n";
echo "  Phase 12 — Critical Fixes Regression Tests\n";
echo "=================================================================\n\n";

foreach ($tests as [$status, $name, $detail]) {
    $icon = $status === 'PASS' ? '✅' : '❌';
    echo "  {$icon} [{$status}] {$name}\n";
    if ($detail) {
        echo "         {$detail}\n";
    }
}

echo "\n-----------------------------------------------------------------\n";
echo "  Results: {$passed} passed, {$failed} failed out of " . count($tests) . " tests\n";
echo "-----------------------------------------------------------------\n\n";

exit($failed > 0 ? 1 : 0);
