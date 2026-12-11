<?php
/**
 * ============================================================
 * WAVERESERVE — Phase 6 Verification Test Suite
 * ============================================================
 * Verifies Modules 6, 7, 8, and 9 across all 5 roles:
 * 1. Admin pages (`admin/reservations.php`, `admin/training.php`, `admin/enrollments.php`, `admin/research.php`)
 * 2. Staff pages (`staff/dashboard.php`, `staff/reservations.php`, `staff/training.php`)
 * 3. Guest pages (`guest/dashboard.php`, `guest/cottages.php`, `guest/reservations.php`)
 * 4. Trainee pages (`trainee/dashboard.php`, `trainee/enrollments.php`, `trainee/certificate.php`)
 * 5. Researcher pages (`researcher/dashboard.php`, `researcher/projects.php`)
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
echo "WAVERESERVE — PHASE 6 RESERVATION, SCHOOLING & RESEARCH TEST\n";
echo "============================================================\n\n";

$db = db();

// Helper to switch active session user by role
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

// Note: `includes/header.php` and `includes/footer.php` were included with `require_once` in some files.
// Let's verify each page renders cleanly or check its HTML output.
echo "1. Testing Admin Reservation, Training, Enrollment & Research pages...\n";
$adminUser = loginAsRole($db, ROLE_ADMIN);
assertTrue(!empty($adminUser), 'Logged in as Admin');

$adminTargets = [
    'admin/reservations.php' => ['Floating Cottage Reservations', 'KB-261101-A101'],
    'admin/training.php'     => ['Lifeguard Training Curricula &amp; Batch Schedules', 'Open-Water Lifeguard'],
    'admin/enrollments.php'  => ['Lifeguard Trainee Enrollments, Grading &amp; Certification', 'KB-CERT-2026-0001'],
    'admin/research.php'     => ['Thesis, Dissertation &amp; Field Study Proposals', 'RES-2611-001'],
];

foreach ($adminTargets as $path => $snippets) {
    $html = renderScript($path);
    assertTrue(strlen($html) > 1500, "{$path} rendered (" . strlen($html) . " bytes)");
    foreach ($snippets as $s) {
        assertTrue(strpos($html, $s) !== false, "{$path} contains '{$s}'");
    }
}

echo "\n2. Testing Staff, Guest, Trainee & Researcher pages...\n";
$rolePages = [
    ROLE_STAFF => [
        'staff/dashboard.php'    => ['Instructor &amp; Dockside Console', 'Balyena'],
        'staff/reservations.php' => ['Cottage Arrival &amp; Departure Desk', 'KB-261101-A101'],
        'staff/training.php'     => ['Training Batches &amp; Trainee Grading', 'Scheduled Lifeguard Cohorts'],
    ],
    ROLE_GUEST => [
        'guest/dashboard.php'    => ['Guest Hospitality Portal', 'Total Bookings'],
        'guest/cottages.php'     => ['Reserve Your Floating Cottage', 'Attach Lifeguard-Supervised Water Activities'],
        'guest/reservations.php' => ['My Floating Cottage Reservations', 'KB-261101-A101'],
    ],
    ROLE_TRAINEE => [
        'trainee/dashboard.php'   => ['Lifeguard Schooling Portal', 'My Lifeguard Training Cohorts'],
        'trainee/enrollments.php' => ['My Training Enrollments &amp; Cohorts', 'Available Training Schedules'],
    ],
    ROLE_RESEARCHER => [
        'researcher/dashboard.php' => ['Academic &amp; Ecological Portal', 'My Marine Research Reservations'],
        'researcher/projects.php'  => ['Thesis &amp; Field Study Proposals', 'Submit Research Proposal'],
    ],
];

foreach ($rolePages as $role => $pages) {
    $u = loginAsRole($db, $role);
    assertTrue(!empty($u), "Logged in as {$role}");
    foreach ($pages as $path => $snippets) {
        $html = renderScript($path);
        assertTrue(strlen($html) > 1500, "{$path} rendered (" . strlen($html) . " bytes)");
        foreach ($snippets as $s) {
            assertTrue(strpos($html, $s) !== false, "{$path} contains '{$s}'");
        }
    }
}

echo "\n3. Testing Certificate Printable View (`trainee/certificate.php`)...\n";
loginAsRole($db, ROLE_ADMIN);
$certEnrollId = (int)$db->query("SELECT id FROM trainee_enrollments WHERE certificate_issued = 1 LIMIT 1")->fetchColumn();
assertTrue($certEnrollId > 0, 'Found certified enrollment record #' . $certEnrollId);
$certHtml = renderScript('trainee/certificate.php', ['enrollment_id' => $certEnrollId]);
assertTrue(strpos($certHtml, 'Certificate of Lifeguard Competency') !== false, 'trainee/certificate.php renders official certificate title');
assertTrue(strpos($certHtml, 'KB-CERT-2026-0001') !== false, 'trainee/certificate.php displays certificate number');

echo "\n============================================================\n";
echo "RESULT: {$passed} passed, {$failed} failed\n";
echo "============================================================\n";

exit($failed > 0 ? 1 : 0);
