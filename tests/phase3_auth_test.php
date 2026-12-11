<?php
/**
 * ============================================================
 * WAVERESERVE — Phase 3 Authentication & Security Tests
 * ============================================================
 * Run from workspace root:
 *   d:\xampp\php\php.exe tests/phase3_auth_test.php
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
echo "WAVERESERVE — Phase 3 Authentication & Role Security Suite\n";
echo "============================================================\n\n";

$db = db();

// Clean any leftover test artifacts
$db->exec("DELETE FROM login_attempts WHERE ip_address = '10.99.99.99'");
$db->exec("UPDATE users SET failed_login_count = 0, locked_until = NULL WHERE email = 'client2@konekta.test'");

// ── Test 1: authenticateUser() across roles ──────────────────
echo "1. Role Authentication via authenticateUser()\n";
$authAdmin = authenticateUser('admin@konekta.test', 'Admin123!', '10.99.99.1');
assertTrue($authAdmin['success'] === true && $authAdmin['user']['role'] === ROLE_ADMIN, 'Admin authenticates via authenticateUser()');

$authTrainee = authenticateUser('trainee1@konekta.test', 'Trainee123!', '10.99.99.2');
assertTrue($authTrainee['success'] === true && $authTrainee['user']['role'] === ROLE_TRAINEE, 'Trainee authenticates via authenticateUser()');

$authResearcher = authenticateUser('researcher1@konekta.test', 'Research123!', '10.99.99.3');
assertTrue($authResearcher['success'] === true && $authResearcher['user']['role'] === ROLE_RESEARCHER, 'Researcher authenticates via authenticateUser()');

// ── Test 2: Brute-Force Login Throttling & Lockout ───────────
echo "\n2. Brute-Force Login Throttling (5 Failed Attempts -> 15m Lockout)\n";
$testEmail = 'client2@konekta.test';
$testIp    = '10.99.99.99';

for ($i = 1; $i <= 4; $i++) {
    $res = authenticateUser($testEmail, 'WrongPass' . $i, $testIp);
}
$throttleAfter4 = isLoginThrottled($testEmail, $testIp);
assertTrue($throttleAfter4['throttled'] === false, 'Not throttled after 4 failed attempts');

$res5 = authenticateUser($testEmail, 'WrongPass5', $testIp);
$throttleAfter5 = isLoginThrottled($testEmail, $testIp);
assertTrue($throttleAfter5['throttled'] === true, 'Account is locked after 5th failed login attempt');

// Even correct password must be denied while locked out
$blockedValid = authenticateUser($testEmail, 'Client456!', $testIp);
assertTrue($blockedValid['success'] === false && str_contains((string)$blockedValid['error'], 'locked'),
    'Correct password is denied while account lockout is active');

// ── Test 3: Password Reset Token Lifecycle & Lockout Clear ───
echo "\n3. Password Reset Token Creation, SHA-256 Hashing & Replay Prevention\n";
$unknownToken = createPasswordResetToken('nonexistent_user@konekta.test');
assertTrue($unknownToken === null, 'createPasswordResetToken() returns null for unknown email');

$rawToken = createPasswordResetToken($testEmail);
assertTrue(is_string($rawToken) && strlen($rawToken) === 64, 'createPasswordResetToken() generates 64-char hex token');

// Ensure plaintext token is NOT stored in DB
$stmtRawCheck = $db->prepare('SELECT COUNT(*) FROM password_resets WHERE token_hash = ?');
$stmtRawCheck->execute([$rawToken]);
assertTrue((int)$stmtRawCheck->fetchColumn() === 0, 'Plaintext reset token is never stored in password_resets');

$verifiedRow = verifyPasswordResetToken($rawToken);
assertTrue($verifiedRow !== null && $verifiedRow['email'] === $testEmail, 'verifyPasswordResetToken() resolves SHA-256 hashed token');

// Consume token to set a new password and clear lockout
$consumeRes = consumePasswordResetToken($rawToken, 'NewClient456!');
assertTrue($consumeRes['success'] === true, 'consumePasswordResetToken() updates password and clears lockout');

// Replaying the same token must fail
$replayRes = consumePasswordResetToken($rawToken, 'AnotherPass123!');
assertTrue($replayRes['success'] === false, 'Replaying a consumed password reset token is rejected');

// Verify user can now log in with new password and lockout is cleared
$loginAfterReset = authenticateUser($testEmail, 'NewClient456!', $testIp);
assertTrue($loginAfterReset['success'] === true, 'User signs in with newly reset password after lockout cleared');

// Restore original demo password using changeUserPassword()
echo "\n4. Password Change Validation (changeUserPassword)\n";
$wrongCurrent = changeUserPassword((int)$loginAfterReset['user']['id'], 'WrongCurrent!', 'Client456!', 'Client456!');
assertTrue($wrongCurrent['success'] === false, 'changeUserPassword() rejects wrong current password');

$shortNew = changeUserPassword((int)$loginAfterReset['user']['id'], 'NewClient456!', 'short', 'short');
assertTrue($shortNew['success'] === false, 'changeUserPassword() rejects password shorter than 8 chars');

$restoredPw = changeUserPassword((int)$loginAfterReset['user']['id'], 'NewClient456!', 'Client456!', 'Client456!');
assertTrue($restoredPw['success'] === true, 'changeUserPassword() restores original demo password when current password matches');

// ── Test 5: Extended Role Profiles & Role Guards ─────────────
echo "\n5. Extended Role Profiles & Role Guard Matrix\n";
$traineeProfile = getExtendedProfile(5, ROLE_TRAINEE);
assertTrue(!empty($traineeProfile) && $traineeProfile['swimming_level'] === 'advanced',
    'getExtendedProfile() retrieves trainee_profiles row for Trainee #5');

$researcherProfile = getExtendedProfile(7, ROLE_RESEARCHER);
assertTrue(!empty($researcherProfile) && str_contains($researcherProfile['institution'], 'UP Marine Science'),
    'getExtendedProfile() retrieves researcher_profiles row for Researcher #7');

// Test session role guards
loginUser($authAdmin['user']);
assertTrue(hasRole(ROLE_ADMIN) === true && hasRole(ROLE_GUEST) === false, 'hasRole() enforces Admin role boundaries');
assertTrue(hasRole([ROLE_ADMIN, ROLE_STAFF]) === true, 'hasRole() supports array of allowed roles');

loginUser($authTrainee['user']);
assertTrue(hasRole(ROLE_TRAINEE) === true && hasRole(ROLE_ADMIN) === false, 'hasRole() enforces Trainee role boundaries');

echo "\n============================================================\n";
echo "Summary: {$passed} passed, {$failed} failed\n";
echo "============================================================\n";

exit($failed > 0 ? 1 : 0);

