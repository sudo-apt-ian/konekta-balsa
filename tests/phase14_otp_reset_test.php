<?php
/**
 * ============================================================
 * WAVERESERVE — 6-Digit Email Password Reset Verification Suite
 * ============================================================
 * Run from workspace root:
 *   php tests/phase14_otp_reset_test.php
 * ============================================================
 */

declare(strict_types=1);

require_once __DIR__ . '/../config/session.php';
require_once __DIR__ . '/../config/database.php';
require_once __DIR__ . '/../config/constants.php';
require_once __DIR__ . '/../includes/functions.php';
require_once __DIR__ . '/../includes/auth.php';
require_once __DIR__ . '/../includes/mailer.php';

$passed = 0;
$failed = 0;

function otpAssert(bool $condition, string $label): void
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
echo "WAVERESERVE — 6-Digit Email Password Reset Verification\n";
echo "============================================================\n\n";

$db        = db();
$testEmail = 'client2@konekta.test';
$testIp    = '10.88.88.88';

// Clean prior test state
$db->prepare('DELETE FROM login_attempts WHERE email = ? OR email = ? OR ip_address = ?')
   ->execute([$testEmail, 'otp_reset:' . $testEmail, $testIp]);
$db->prepare('UPDATE password_resets SET used_at = NOW() WHERE user_id = (SELECT id FROM users WHERE email = ?) AND used_at IS NULL')
   ->execute([$testEmail]);

echo "1. 6-Digit Code Generation & Hashing\n";
$unknown = createPasswordResetCode('doesnotexist@konekta.invalid');
otpAssert($unknown['created'] === false && $unknown['reason'] === 'not_found', 'Unknown email returns not_found with no code');

$created = createPasswordResetCode($testEmail, true);
otpAssert($created['created'] === true && preg_match('/^\d{6}$/', (string)$created['code']) === 1, 'Creates a valid 6-digit numeric code');

$userId = (int)$created['user']['id'];
$code   = (string)$created['code'];
$storedHash = (string)$db->query("SELECT token_hash FROM password_resets WHERE user_id = {$userId} AND used_at IS NULL ORDER BY id DESC LIMIT 1")->fetchColumn();
otpAssert($storedHash === hashPasswordResetCode($userId, $code) && $storedHash !== $code, 'Stores domain-separated SHA-256 hash instead of plaintext code');

echo "\n2. Resend Cooldown Enforcement\n";
$cooldown = createPasswordResetCode($testEmail, true);
otpAssert($cooldown['created'] === false && $cooldown['reason'] === 'cooldown' && $cooldown['cooldown_remaining'] > 0, 'Immediate resend is blocked by 60-second cooldown');

echo "\n3. Brute-Force Protection (Max 5 Wrong Guesses)\n";
$wrongCode = ($code === '000000') ? '111111' : '000000';
for ($i = 1; $i <= 4; $i++) {
    $bad = consumePasswordResetCode($testEmail, $wrongCode, 'TempPass123!', $testIp);
    otpAssert($bad['success'] === false, "Wrong code attempt #{$i} is rejected");
}
$fifth = consumePasswordResetCode($testEmail, $wrongCode, 'TempPass123!', $testIp);
otpAssert($fifth['success'] === false && str_contains($fifth['message'], 'Too many'), '5th wrong guess invalidates active code');

// Even the real code must now fail after 5 wrong guesses
$afterLock = consumePasswordResetCode($testEmail, $code, 'TempPass123!', $testIp);
otpAssert($afterLock['success'] === false, 'Original code is rejected after max attempts reached');

echo "\n4. Valid Code Consumption, Replay Prevention & Password Update\n";
$fresh = createPasswordResetCode($testEmail, false);
otpAssert($fresh['created'] === true, 'Fresh 6-digit code issued and attempt counter reset');

$freshCode = (string)$fresh['code'];
$okReset   = consumePasswordResetCode($testEmail, $freshCode, 'OtpResetPass9!', $testIp);
otpAssert($okReset['success'] === true, 'Valid 6-digit code resets password successfully');

$replay = consumePasswordResetCode($testEmail, $freshCode, 'AnotherPass9!', $testIp);
otpAssert($replay['success'] === false, 'Replaying a used 6-digit code is rejected');

$loginNew = authenticateUser($testEmail, 'OtpResetPass9!', $testIp);
otpAssert($loginNew['success'] === true, 'Customer signs in with newly reset password');

// Restore original demo password
$restored = changeUserPassword((int)$loginNew['user']['id'], 'OtpResetPass9!', 'Client456!', 'Client456!');
otpAssert($restored['success'] === true, 'Restored original demo password for test account');

echo "\n5. Mailer Helpers & Header Injection Protection\n";
otpAssert(sanitizeMailHeader("Test\r\nBcc: evil@example.com") === 'TestBcc: evil@example.com', 'sanitizeMailHeader() strips CR/LF injection');
$cfg = getMailConfig();
otpAssert($cfg['smtp_host'] === 'smtp.gmail.com' && $cfg['smtp_port'] === 587, 'Default mail config targets Gmail SMTP on port 587');

// Clean up test login_attempts
$db->prepare('DELETE FROM login_attempts WHERE ip_address = ? OR email = ?')
   ->execute([$testIp, 'otp_reset:' . $testEmail]);

echo "\n============================================================\n";
echo "Summary: {$passed} passed, {$failed} failed\n";
echo "============================================================\n";

exit($failed > 0 ? 1 : 0);
