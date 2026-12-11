<?php
/**
 * ============================================================
 * WAVERESERVE — Authentication & Account Security Service
 * ============================================================
 * Provides currentUser(), brute-force login throttling,
 * password reset token lifecycle, and profile/password update
 * helpers for all 5 user roles.
 *
 * Requires: config/session.php, config/database.php,
 *           config/constants.php already loaded.
 * ============================================================
 */

require_once __DIR__ . '/../config/session.php';
require_once __DIR__ . '/../config/database.php';
require_once __DIR__ . '/../config/constants.php';

define('LOGIN_MAX_ATTEMPTS', 5);
define('LOGIN_LOCKOUT_MINUTES', 15);
define('PASSWORD_RESET_EXPIRY_MINUTES', 60);
define('PASSWORD_RESET_CODE_EXPIRY_MINUTES', 15);
define('PASSWORD_RESET_CODE_MAX_ATTEMPTS', 5);
define('PASSWORD_RESET_RESEND_COOLDOWN_SECONDS', 60);

/**
 * Get the full user record for the currently logged-in user.
 * Returns null when not logged in. Caches result per request
 * unless $forceRefresh is true.
 *
 * @param bool $forceRefresh
 * @return array|null  Associative row from the users table
 */
function currentUser(bool $forceRefresh = false): ?array
{
    static $user = false; // false = not fetched yet

    if ($user !== false && !$forceRefresh && is_array($user) && (int)($user['id'] ?? 0) === (int)currentUserId()) {
        return $user;
    }

    if (!isLoggedIn()) {
        if (defined('ALLOW_ALL_ACCESS') && ALLOW_ALL_ACCESS) {
            try {
                $stmt = db()->prepare(
                    "SELECT id, first_name, last_name, email, phone, address, role, avatar, is_active, last_login_at, created_at
                     FROM users WHERE is_active = 1
                     ORDER BY CASE role
                         WHEN 'admin' THEN 0
                         WHEN 'staff' THEN 1
                         WHEN 'guest' THEN 2
                         WHEN 'trainee' THEN 3
                         WHEN 'researcher' THEN 4
                         ELSE 5
                     END, id ASC LIMIT 1"
                );
                $stmt->execute();
                $row = $stmt->fetch();

                if ($row) {
                    $_SESSION['user_id']    = (int)$row['id'];
                    $_SESSION['user_role']  = $row['role'];
                    $_SESSION['first_name'] = $row['first_name'];
                    $_SESSION['last_name']  = $row['last_name'];
                    $user = $row;
                    return $user;
                }
            } catch (Exception $e) {
                error_log('currentUser() dev fallback failed: ' . $e->getMessage());
            }
        }

        $user = null;
        return null;
    }

    try {
        $stmt = db()->prepare(
            'SELECT id, first_name, last_name, email, phone, address, role, avatar, is_active, last_login_at, created_at
             FROM users WHERE id = ? AND is_active = 1 LIMIT 1'
        );
        $stmt->execute([currentUserId()]);
        $row = $stmt->fetch();

        if ($row) {
            $user = $row;
        } else {
            session_destroy();
            $user = null;
        }
    } catch (Exception $e) {
        error_log('currentUser() failed: ' . $e->getMessage());
        $user = null;
    }

    return $user;
}

/**
 * Check whether login attempts for the given email or IP are currently throttled.
 *
 * @param string $email
 * @param string $ip
 * @return array ['throttled' => bool, 'message' => string|null, 'remaining_seconds' => int]
 */
function isLoginThrottled(string $email, string $ip): array
{
    $db = db();
    $normalizedEmail = strtolower(trim($email));

    // 1. Check explicit user account lockout
    if ($normalizedEmail !== '') {
        $stmtUser = $db->prepare(
            'SELECT locked_until, TIMESTAMPDIFF(SECOND, NOW(), locked_until) AS rem_sec
             FROM users
             WHERE LOWER(email) = ? AND locked_until IS NOT NULL AND locked_until > NOW()
             LIMIT 1'
        );
        $stmtUser->execute([$normalizedEmail]);
        $lock = $stmtUser->fetch();
        if ($lock) {
            $rem = max(60, (int)$lock['rem_sec']);
            $mins = (int)ceil($rem / 60);
            return [
                'throttled'         => true,
                'message'           => "This account is temporarily locked due to multiple failed sign-in attempts. Please wait {$mins} minute(s) or reset your password.",
                'remaining_seconds' => $rem,
            ];
        }
    }

    // 2. Check recent failed attempts in login_attempts window for this email or IP
    $windowMinutes = LOGIN_LOCKOUT_MINUTES;
    $stmtAttempts = $db->prepare(
        "SELECT COUNT(*) FROM login_attempts
         WHERE (LOWER(email) = ? OR ip_address = ?)
           AND succeeded = 0
           AND attempted_at >= DATE_SUB(NOW(), INTERVAL {$windowMinutes} MINUTE)"
    );
    $stmtAttempts->execute([$normalizedEmail, $ip]);
    $failedCount = (int)$stmtAttempts->fetchColumn();

    if ($failedCount >= LOGIN_MAX_ATTEMPTS) {
        return [
            'throttled'         => true,
            'message'           => 'Too many failed login attempts. Please wait ' . LOGIN_LOCKOUT_MINUTES . ' minutes before trying again.',
            'remaining_seconds' => LOGIN_LOCKOUT_MINUTES * 60,
        ];
    }

    return [
        'throttled'         => false,
        'message'           => null,
        'remaining_seconds' => 0,
    ];
}

/**
 * Record a login attempt and update the user's failed_login_count / locked_until state.
 *
 * @param string $email
 * @param string $ip
 * @param bool   $succeeded
 */
function recordLoginAttempt(string $email, string $ip, bool $succeeded): void
{
    $db = db();
    $normalizedEmail = strtolower(trim($email));

    $stmtLog = $db->prepare(
        'INSERT INTO login_attempts (email, ip_address, succeeded, attempted_at)
         VALUES (?, ?, ?, NOW())'
    );
    $stmtLog->execute([$normalizedEmail, $ip, $succeeded ? 1 : 0]);

    if ($normalizedEmail === '') {
        return;
    }

    if ($succeeded) {
        // Clear failed login counters and recent failed attempt window for this email
        $stmtReset = $db->prepare(
            'UPDATE users
             SET failed_login_count = 0, locked_until = NULL, last_login_at = NOW()
             WHERE LOWER(email) = ?'
        );
        $stmtReset->execute([$normalizedEmail]);

        $stmtClearAttempts = $db->prepare(
            'DELETE FROM login_attempts WHERE LOWER(email) = ? AND succeeded = 0'
        );
        $stmtClearAttempts->execute([$normalizedEmail]);
    } else {
        $lockMins = LOGIN_LOCKOUT_MINUTES;
        $maxAtt   = LOGIN_MAX_ATTEMPTS;
        $stmtFail = $db->prepare(
            "UPDATE users
             SET locked_until = CASE
                     WHEN failed_login_count + 1 >= {$maxAtt} THEN DATE_ADD(NOW(), INTERVAL {$lockMins} MINUTE)
                     ELSE locked_until
                 END,
                 failed_login_count = failed_login_count + 1
             WHERE LOWER(email) = ?"
        );
        $stmtFail->execute([$normalizedEmail]);
    }
}

/**
 * Verify email + password with brute-force throttling protection.
 *
 * @param string $email
 * @param string $password
 * @param string $ip
 * @return array ['success' => bool, 'user' => array|null, 'error' => string|null]
 */
function authenticateUser(string $email, string $password, string $ip = '127.0.0.1'): array
{
    $normalizedEmail = strtolower(trim($email));
    if ($normalizedEmail === '' || $password === '') {
        return ['success' => false, 'user' => null, 'error' => 'Please enter both your email address and password.'];
    }

    $throttle = isLoginThrottled($normalizedEmail, $ip);
    if ($throttle['throttled']) {
        return ['success' => false, 'user' => null, 'error' => $throttle['message']];
    }

    $db = db();
    $stmt = $db->prepare('SELECT * FROM users WHERE LOWER(email) = ? LIMIT 1');
    $stmt->execute([$normalizedEmail]);
    $user = $stmt->fetch();

    if (!$user || !password_verify($password, $user['password_hash'])) {
        recordLoginAttempt($normalizedEmail, $ip, false);
        // Check if this failure triggered a lockout
        $postCheck = isLoginThrottled($normalizedEmail, $ip);
        if ($postCheck['throttled']) {
            return ['success' => false, 'user' => null, 'error' => $postCheck['message']];
        }
        return ['success' => false, 'user' => null, 'error' => 'Invalid email address or password.'];
    }

    if ((int)$user['is_active'] !== 1) {
        return ['success' => false, 'user' => null, 'error' => 'Your account has been deactivated. Please contact the resort administrator.'];
    }

    recordLoginAttempt($normalizedEmail, $ip, true);
    return ['success' => true, 'user' => $user, 'error' => null];
}

/**
 * Log a user in by storing their data in the session.
 *
 * @param array $userData  Row from users table
 */
function loginUser(array $userData): void
{
    if (session_status() === PHP_SESSION_ACTIVE && !headers_sent()) {
        session_regenerate_id(true);
    }
    $_SESSION['user_id']     = (int)$userData['id'];
    $_SESSION['user_role']   = $userData['role'];
    $_SESSION['first_name']  = $userData['first_name'];
    $_SESSION['last_name']   = $userData['last_name'];
    $_SESSION['_kb_created']       = time();
    $_SESSION['_kb_login_at']      = time();
    $_SESSION['_kb_last_activity'] = time();
    unset($_SESSION['_kb_csrf_token']); // fresh CSRF token for the authenticated session

    try {
        $stmt = db()->prepare(
            'UPDATE users SET last_login_at = NOW(), failed_login_count = 0, locked_until = NULL WHERE id = ?'
        );
        $stmt->execute([$userData['id']]);
    } catch (Exception $e) {
        error_log('loginUser last_login update failed: ' . $e->getMessage());
    }
}

/**
 * Log the current user out and destroy the session.
 */
function logoutUser(): void
{
    $_SESSION = [];
    if (ini_get('session.use_cookies')) {
        $p = session_get_cookie_params();
        setcookie(
            session_name(),
            '',
            time() - 42000,
            $p['path'],
            $p['domain'],
            $p['secure'],
            $p['httponly']
        );
    }
    if (session_status() === PHP_SESSION_ACTIVE) {
        session_destroy();
    }
}

/**
 * Is this request a developer browsing from the same machine (loopback client AND localhost host)?
 * Used to decide whether the password-reset link may be shown on screen (XAMPP convenience).
 * A remote visitor can never satisfy the loopback REMOTE_ADDR check.
 *
 * @param array $server $_SERVER-like array
 */
function isLocalDevRequest(array $server): bool
{
    $remoteIp = (string)($server['REMOTE_ADDR'] ?? '');
    $hostOnly = strtolower((string)preg_replace('/:\d+$/', '', (string)($server['HTTP_HOST'] ?? '')));
    return in_array($remoteIp, ['127.0.0.1', '::1'], true)
        && in_array($hostOnly, ['localhost', '127.0.0.1', '[::1]'], true)
        && empty($server['HTTP_X_FORWARDED_FOR']);
}

/**
 * Create a one-time password reset token for an active user email.
 * Returns the raw token (64 hex chars) if the user exists, or null otherwise.
 * Only the SHA-256 hash of the token is stored in the database.
 *
 * @param string $email
 * @return string|null
 */
function createPasswordResetToken(string $email): ?string
{
    $db = db();
    $normalizedEmail = strtolower(trim($email));

    $stmt = $db->prepare('SELECT id, first_name, email FROM users WHERE LOWER(email) = ? AND is_active = 1 LIMIT 1');
    $stmt->execute([$normalizedEmail]);
    $user = $stmt->fetch();

    if (!$user) {
        return null;
    }

    // Invalidate any previous unused tokens for this user
    $stmtInvalidate = $db->prepare('UPDATE password_resets SET used_at = NOW() WHERE user_id = ? AND used_at IS NULL');
    $stmtInvalidate->execute([(int)$user['id']]);

    $rawToken  = bin2hex(random_bytes(32));
    $tokenHash = hash('sha256', $rawToken);
    $expMins   = PASSWORD_RESET_EXPIRY_MINUTES;

    $stmtInsert = $db->prepare(
        "INSERT INTO password_resets (user_id, token_hash, expires_at)
         VALUES (?, ?, DATE_ADD(NOW(), INTERVAL {$expMins} MINUTE))"
    );
    $stmtInsert->execute([(int)$user['id'], $tokenHash]);

    return $rawToken;
}

/**
 * Validate a raw password reset token and return the associated user row if valid.
 *
 * @param string $rawToken
 * @return array|null
 */
function verifyPasswordResetToken(string $rawToken): ?array
{
    $rawToken = trim($rawToken);
    if (strlen($rawToken) < 32) {
        return null;
    }

    $tokenHash = hash('sha256', $rawToken);
    $stmt = db()->prepare(
        'SELECT pr.id AS reset_id, pr.user_id, pr.expires_at,
                u.first_name, u.last_name, u.email, u.role
         FROM password_resets pr
         JOIN users u ON u.id = pr.user_id
         WHERE pr.token_hash = ?
           AND pr.used_at IS NULL
           AND pr.expires_at > NOW()
           AND u.is_active = 1
         LIMIT 1'
    );
    $stmt->execute([$tokenHash]);
    $row = $stmt->fetch();

    return $row ?: null;
}

/**
 * Consume a password reset token and update the user's password.
 *
 * @param string $rawToken
 * @param string $newPassword
 * @return array ['success' => bool, 'message' => string]
 */
function consumePasswordResetToken(string $rawToken, string $newPassword): array
{
    if (strlen($newPassword) < 8) {
        return ['success' => false, 'message' => 'New password must be at least 8 characters long.'];
    }

    $resetRow = verifyPasswordResetToken($rawToken);
    if (!$resetRow) {
        return ['success' => false, 'message' => 'This password reset link is invalid or has expired.'];
    }

    $db = db();
    $db->beginTransaction();
    try {
        $newHash = password_hash($newPassword, PASSWORD_DEFAULT);

        $stmtUser = $db->prepare(
            'UPDATE users
             SET password_hash = ?, failed_login_count = 0, locked_until = NULL
             WHERE id = ?'
        );
        $stmtUser->execute([$newHash, (int)$resetRow['user_id']]);

        $stmtMark = $db->prepare('UPDATE password_resets SET used_at = NOW() WHERE id = ? AND used_at IS NULL');
        $stmtMark->execute([(int)$resetRow['reset_id']]);

        if ($stmtMark->rowCount() !== 1) {
            $db->rollBack();
            return ['success' => false, 'message' => 'This reset token has already been used.'];
        }

        $stmtClearAttempts = $db->prepare('DELETE FROM login_attempts WHERE LOWER(email) = ?');
        $stmtClearAttempts->execute([strtolower($resetRow['email'])]);

        $db->commit();
        return ['success' => true, 'message' => 'Your password has been reset. You may now log in.'];
    } catch (Throwable $e) {
        if ($db->inTransaction()) {
            $db->rollBack();
        }
        error_log('consumePasswordResetToken failed: ' . $e->getMessage());
        return ['success' => false, 'message' => 'Could not reset password right now. Please try again.'];
    }
}

/**
 * Compute the domain-separated SHA-256 hash of a 6-digit password reset code.
 * Scoped to the user ID so codes never collide across accounts or with 64-char links.
 */
function hashPasswordResetCode(int $userId, string $code): string
{
    return hash('sha256', 'otp:' . $userId . ':' . $code);
}

/**
 * Create a one-time 6-digit numeric password reset code for an active user email.
 * Only the SHA-256 hash of the code is stored in password_resets.
 *
 * @param string $email
 * @param bool   $respectCooldown  Enforce 60-second resend cooldown when true
 * @return array ['created' => bool, 'reason' => string, 'code' => ?string, 'user' => ?array, 'cooldown_remaining' => int]
 */
function createPasswordResetCode(string $email, bool $respectCooldown = true): array
{
    $db = db();
    $normalizedEmail = strtolower(trim($email));

    $stmt = $db->prepare('SELECT id, first_name, last_name, email FROM users WHERE LOWER(email) = ? AND is_active = 1 LIMIT 1');
    $stmt->execute([$normalizedEmail]);
    $user = $stmt->fetch();

    if (!$user) {
        return [
            'created'            => false,
            'reason'             => 'not_found',
            'code'               => null,
            'user'               => null,
            'cooldown_remaining' => 0,
        ];
    }

    $userId = (int)$user['id'];

    if ($respectCooldown) {
        $stmtRecent = $db->prepare(
            'SELECT TIMESTAMPDIFF(SECOND, created_at, NOW()) AS elapsed
             FROM password_resets
             WHERE user_id = ? AND used_at IS NULL AND expires_at > NOW()
             ORDER BY id DESC LIMIT 1'
        );
        $stmtRecent->execute([$userId]);
        $elapsed = $stmtRecent->fetchColumn();
        if ($elapsed !== false && (int)$elapsed < PASSWORD_RESET_RESEND_COOLDOWN_SECONDS) {
            return [
                'created'            => false,
                'reason'             => 'cooldown',
                'code'               => null,
                'user'               => $user,
                'cooldown_remaining' => max(1, PASSWORD_RESET_RESEND_COOLDOWN_SECONDS - (int)$elapsed),
            ];
        }
    }

    // Invalidate any previous unused reset codes/tokens for this user
    $stmtInvalidate = $db->prepare('UPDATE password_resets SET used_at = NOW() WHERE user_id = ? AND used_at IS NULL');
    $stmtInvalidate->execute([$userId]);

    // Clear prior failed OTP guess counters so the fresh code starts with a clean attempt budget
    $otpKey = 'otp_reset:' . $normalizedEmail;
    $stmtClearOtp = $db->prepare('DELETE FROM login_attempts WHERE email = ?');
    $stmtClearOtp->execute([$otpKey]);

    $code     = str_pad((string)random_int(0, 999999), 6, '0', STR_PAD_LEFT);
    $codeHash = hashPasswordResetCode($userId, $code);
    $expMins  = PASSWORD_RESET_CODE_EXPIRY_MINUTES;

    $stmtInsert = $db->prepare(
        "INSERT INTO password_resets (user_id, token_hash, expires_at)
         VALUES (?, ?, DATE_ADD(NOW(), INTERVAL {$expMins} MINUTE))"
    );
    $stmtInsert->execute([$userId, $codeHash]);

    return [
        'created'            => true,
        'reason'             => 'ok',
        'code'               => $code,
        'user'               => $user,
        'cooldown_remaining' => 0,
    ];
}

/**
 * Verify and consume a 6-digit password reset code, updating the user's password.
 * Enforces max 5 failed guesses per code to prevent brute-force guessing.
 *
 * @param string $email
 * @param string $code
 * @param string $newPassword
 * @param string $ip
 * @return array ['success' => bool, 'message' => string, 'user_id' => ?int]
 */
function consumePasswordResetCode(string $email, string $code, string $newPassword, string $ip = '127.0.0.1'): array
{
    $normalizedEmail = strtolower(trim($email));
    $cleanCode       = preg_replace('/[\s-]+/', '', trim($code));

    if ($normalizedEmail === '' || !filter_var($normalizedEmail, FILTER_VALIDATE_EMAIL)) {
        return ['success' => false, 'message' => 'Please enter a valid email address.', 'user_id' => null];
    }

    if (!preg_match('/^\d{6}$/', (string)$cleanCode)) {
        return ['success' => false, 'message' => 'Please enter the 6-digit verification code from your email.', 'user_id' => null];
    }

    if (strlen($newPassword) < 8) {
        return ['success' => false, 'message' => 'New password must be at least 8 characters long.', 'user_id' => null];
    }

    $db = db();
    $otpKey = 'otp_reset:' . $normalizedEmail;
    $windowMins = PASSWORD_RESET_CODE_EXPIRY_MINUTES;

    $stmtUser = $db->prepare('SELECT id, email FROM users WHERE LOWER(email) = ? AND is_active = 1 LIMIT 1');
    $stmtUser->execute([$normalizedEmail]);
    $user = $stmtUser->fetch();

    // Check failed OTP attempts within the code validity window
    $stmtFailCount = $db->prepare(
        "SELECT COUNT(*) FROM login_attempts
         WHERE email = ? AND succeeded = 0
           AND attempted_at >= DATE_SUB(NOW(), INTERVAL {$windowMins} MINUTE)"
    );
    $stmtFailCount->execute([$otpKey]);
    $failedAttempts = (int)$stmtFailCount->fetchColumn();

    if ($failedAttempts >= PASSWORD_RESET_CODE_MAX_ATTEMPTS) {
        if ($user) {
            $db->prepare('UPDATE password_resets SET used_at = NOW() WHERE user_id = ? AND used_at IS NULL')
               ->execute([(int)$user['id']]);
        }
        return [
            'success' => false,
            'message' => 'Too many incorrect code attempts. Please request a new verification code.',
            'user_id' => null,
        ];
    }

    if (!$user) {
        $db->prepare('INSERT INTO login_attempts (email, ip_address, succeeded, attempted_at) VALUES (?, ?, 0, NOW())')
           ->execute([$otpKey, $ip]);
        return [
            'success' => false,
            'message' => 'Invalid or expired verification code. Please check your email and try again.',
            'user_id' => null,
        ];
    }

    $userId   = (int)$user['id'];
    $codeHash = hashPasswordResetCode($userId, (string)$cleanCode);

    $stmtReset = $db->prepare(
        'SELECT id FROM password_resets
         WHERE user_id = ? AND token_hash = ? AND used_at IS NULL AND expires_at > NOW()
         LIMIT 1'
    );
    $stmtReset->execute([$userId, $codeHash]);
    $resetId = $stmtReset->fetchColumn();

    if (!$resetId) {
        $db->prepare('INSERT INTO login_attempts (email, ip_address, succeeded, attempted_at) VALUES (?, ?, 0, NOW())')
           ->execute([$otpKey, $ip]);

        if (($failedAttempts + 1) >= PASSWORD_RESET_CODE_MAX_ATTEMPTS) {
            $db->prepare('UPDATE password_resets SET used_at = NOW() WHERE user_id = ? AND used_at IS NULL')
               ->execute([$userId]);
            return [
                'success' => false,
                'message' => 'Too many incorrect code attempts. Please request a new verification code.',
                'user_id' => null,
            ];
        }

        return [
            'success' => false,
            'message' => 'Invalid or expired verification code. Please check your email and try again.',
            'user_id' => null,
        ];
    }

    $db->beginTransaction();
    try {
        $newHash = password_hash($newPassword, PASSWORD_DEFAULT);

        $stmtUpdateUser = $db->prepare(
            'UPDATE users
             SET password_hash = ?, failed_login_count = 0, locked_until = NULL
             WHERE id = ?'
        );
        $stmtUpdateUser->execute([$newHash, $userId]);

        $stmtMark = $db->prepare('UPDATE password_resets SET used_at = NOW() WHERE id = ? AND used_at IS NULL');
        $stmtMark->execute([(int)$resetId]);

        if ($stmtMark->rowCount() !== 1) {
            $db->rollBack();
            return ['success' => false, 'message' => 'This verification code has already been used.', 'user_id' => null];
        }

        $db->prepare('DELETE FROM login_attempts WHERE LOWER(email) = ? OR email = ?')
           ->execute([$normalizedEmail, $otpKey]);

        $db->commit();
        return [
            'success' => true,
            'message' => 'Your password has been reset. You may now sign in with your new password.',
            'user_id' => $userId,
        ];
    } catch (Throwable $e) {
        if ($db->inTransaction()) {
            $db->rollBack();
        }
        error_log('consumePasswordResetCode failed: ' . $e->getMessage());
        return ['success' => false, 'message' => 'Could not reset password right now. Please try again.', 'user_id' => null];
    }
}

/**
 * Initialize role-specific profile row if needed (trainee or researcher).
 *
 * @param int    $userId
 * @param string $role
 * @param array  $extra
 */
function ensureRoleExtendedProfile(int $userId, string $role, array $extra = []): void
{
    $db = db();
    if ($role === ROLE_TRAINEE) {
        $stmt = $db->prepare(
            'INSERT INTO trainee_profiles (user_id, swimming_level, emergency_contact_name, emergency_contact_phone)
             VALUES (?, ?, ?, ?)
             ON DUPLICATE KEY UPDATE user_id = VALUES(user_id)'
        );
        $stmt->execute([
            $userId,
            $extra['swimming_level'] ?? 'intermediate',
            $extra['emergency_contact_name'] ?? null,
            $extra['emergency_contact_phone'] ?? null,
        ]);
    } elseif ($role === ROLE_RESEARCHER) {
        $stmt = $db->prepare(
            'INSERT INTO researcher_profiles (user_id, institution, department, program)
             VALUES (?, ?, ?, ?)
             ON DUPLICATE KEY UPDATE user_id = VALUES(user_id)'
        );
        $stmt->execute([
            $userId,
            $extra['institution'] ?? 'Academic Institution',
            $extra['department'] ?? null,
            $extra['program'] ?? null,
        ]);
    }
}

/**
 * Fetch extended role profile (trainee_profiles or researcher_profiles).
 *
 * @param int    $userId
 * @param string $role
 * @return array
 */
function getExtendedProfile(int $userId, string $role): array
{
    $db = db();
    if ($role === ROLE_TRAINEE) {
        $stmt = $db->prepare('SELECT * FROM trainee_profiles WHERE user_id = ? LIMIT 1');
        $stmt->execute([$userId]);
        return $stmt->fetch() ?: [];
    }
    if ($role === ROLE_RESEARCHER) {
        $stmt = $db->prepare('SELECT * FROM researcher_profiles WHERE user_id = ? LIMIT 1');
        $stmt->execute([$userId]);
        return $stmt->fetch() ?: [];
    }
    return [];
}

/**
 * Change a user's password after verifying their current password.
 *
 * @param int    $userId
 * @param string $currentPassword
 * @param string $newPassword
 * @param string $confirmPassword
 * @return array ['success' => bool, 'message' => string]
 */
function changeUserPassword(int $userId, string $currentPassword, string $newPassword, string $confirmPassword): array
{
    if ($currentPassword === '' || $newPassword === '') {
        return ['success' => false, 'message' => 'Please fill in both your current and new password.'];
    }
    if (strlen($newPassword) < 8) {
        return ['success' => false, 'message' => 'New password must be at least 8 characters long.'];
    }
    if ($newPassword !== $confirmPassword) {
        return ['success' => false, 'message' => 'New password and confirmation do not match.'];
    }

    $db = db();
    $stmt = $db->prepare('SELECT password_hash FROM users WHERE id = ? LIMIT 1');
    $stmt->execute([$userId]);
    $hash = $stmt->fetchColumn();

    if (!$hash || !password_verify($currentPassword, $hash)) {
        return ['success' => false, 'message' => 'Your current password is incorrect.'];
    }

    $newHash = password_hash($newPassword, PASSWORD_DEFAULT);
    $update = $db->prepare('UPDATE users SET password_hash = ? WHERE id = ?');
    $update->execute([$newHash, $userId]);

    return ['success' => true, 'message' => 'Your password has been updated successfully.'];
}
