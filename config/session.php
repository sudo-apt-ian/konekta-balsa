<?php
/**
 * ============================================================
 * WAVERESERVE — Session Configuration
 * ============================================================
 * Secure session setup. Include at the very top of every page,
 * before any output.
 * ============================================================
 */

// Session lifetime policy (seconds)
if (!defined('SESSION_IDLE_TIMEOUT')) {
    define('SESSION_IDLE_TIMEOUT', 2 * 60 * 60);       // 2 hours of inactivity
}
if (!defined('SESSION_ABSOLUTE_TIMEOUT')) {
    define('SESSION_ABSOLUTE_TIMEOUT', 12 * 60 * 60);  // 12 hours since login
}

// Only configure if session hasn't started yet
if (session_status() === PHP_SESSION_NONE) {

    // Secure when served over HTTPS directly or through a TLS-terminating proxy (e.g. Vercel)
    $kbIsHttps = (!empty($_SERVER['HTTPS']) && $_SERVER['HTTPS'] !== 'off')
        || (strtolower((string)($_SERVER['HTTP_X_FORWARDED_PROTO'] ?? '')) === 'https');

    // Reject attacker-supplied session IDs that the server never issued; cookies only
    ini_set('session.use_strict_mode', '1');
    ini_set('session.use_only_cookies', '1');
    ini_set('session.use_trans_sid', '0');

    // Session cookie parameters
    session_set_cookie_params([
        'lifetime' => 0,               // Until browser closes
        'path'     => '/',
        'domain'   => '',
        'secure'   => $kbIsHttps,       // Auto-detect HTTPS
        'httponly'  => true,            // Prevent JS access to session cookie
        'samesite' => 'Lax',
    ]);

    // Session name (avoid default PHPSESSID)
    session_name('WAVERESERVE_SID');

    // Fallback session save path when default (e.g., D:\xampp\tmp) is not writable in CLI/cloud
    $kbSavePath = session_save_path();
    if ($kbSavePath === '' || !@is_dir($kbSavePath) || !@is_writable($kbSavePath)) {
        session_save_path(sys_get_temp_dir());
    }

    // Start session
    session_start();

    // Idle / absolute expiry: drop the authenticated state of stale sessions
    if (!empty($_SESSION['user_id'])) {
        $now      = time();
        $lastSeen = (int)($_SESSION['_kb_last_activity'] ?? $now);
        $loginAt  = (int)($_SESSION['_kb_login_at'] ?? $now);
        if (($now - $lastSeen) > SESSION_IDLE_TIMEOUT || ($now - $loginAt) > SESSION_ABSOLUTE_TIMEOUT) {
            $_SESSION = [];
            if (!headers_sent()) {
                session_regenerate_id(true);
            }
        } else {
            $_SESSION['_kb_last_activity'] = $now;
        }
    }

    // Regenerate session ID periodically to prevent fixation
    if (!isset($_SESSION['_kb_created'])) {
        $_SESSION['_kb_created'] = time();
    } elseif (time() - $_SESSION['_kb_created'] > 1800) {
        // Regenerate every 30 minutes
        session_regenerate_id(true);
        $_SESSION['_kb_created'] = time();
    }
}

/**
 * Set a flash message (survives one redirect).
 *
 * @param string $type    Message type: success, danger, warning, info
 * @param string $message The message text
 */
function setFlash(string $type, string $message): void
{
    $_SESSION['_kb_flash'] = [
        'type'    => $type,
        'message' => $message,
    ];
}

/**
 * Get and clear the flash message.
 *
 * @return array|null  ['type' => '...', 'message' => '...'] or null
 */
function getFlash(): ?array
{
    if (isset($_SESSION['_kb_flash'])) {
        $flash = $_SESSION['_kb_flash'];
        unset($_SESSION['_kb_flash']);
        return $flash;
    }
    return null;
}

/**
 * Check if a user is logged in.
 *
 * @return bool
 */
function isLoggedIn(): bool
{
    if (empty($_SESSION['user_id'])) {
        return false;
    }

    // The session only stores an id/role snapshot. Re-validate it against the database once per
    // request so deactivated accounts lose access immediately and role changes take effect
    // without waiting for the user to log out (prevents stale-privilege use).
    static $verified = [];
    $uid = (int)$_SESSION['user_id'];

    if (!function_exists('db')) {
        return true; // database layer not loaded in this context; cannot re-validate
    }

    if (!array_key_exists($uid, $verified)) {
        try {
            $stmt = db()->prepare('SELECT role, is_active, first_name, last_name FROM users WHERE id = ? LIMIT 1');
            $stmt->execute([$uid]);
            $row = $stmt->fetch();
            if (!$row || (int)$row['is_active'] !== 1) {
                $verified[$uid] = false;
            } else {
                $_SESSION['user_role']  = $row['role'];
                $_SESSION['first_name'] = $row['first_name'];
                $_SESSION['last_name']  = $row['last_name'];
                $verified[$uid] = true;
            }
        } catch (Throwable $e) {
            error_log('isLoggedIn() revalidation failed: ' . $e->getMessage());
            $verified[$uid] = false; // fail closed
        }
    }

    if ($verified[$uid] === false) {
        unset($_SESSION['user_id'], $_SESSION['user_role'], $_SESSION['first_name'], $_SESSION['last_name']);
        return false;
    }

    return true;
}

/**
 * Get the current logged-in user's ID.
 *
 * @return int|null
 */
function currentUserId(): ?int
{
    return $_SESSION['user_id'] ?? null;
}

/**
 * Get the current logged-in user's role.
 *
 * @return string|null
 */
function currentUserRole(): ?string
{
    return $_SESSION['user_role'] ?? null;
}

/**
 * Get the current logged-in user's full name.
 *
 * @return string|null
 */
function currentUserName(): ?string
{
    if (isset($_SESSION['first_name'], $_SESSION['last_name'])) {
        return $_SESSION['first_name'] . ' ' . $_SESSION['last_name'];
    }
    return null;
}

/**
 * Check if the current user has a specific role.
 *
 * @param string|array $roles  Role or array of roles to check
 * @return bool
 */
function hasRole(string|array $roles): bool
{
    if (!isLoggedIn()) return false;

    $currentRole = currentUserRole();
    if (is_array($roles)) {
        return in_array($currentRole, $roles, true);
    }
    return $currentRole === $roles;
}

/**
 * Require authentication. Redirects to login if not logged in.
 */
function requireLogin(): void
{
    if (defined('ALLOW_ALL_ACCESS') && ALLOW_ALL_ACCESS) {
        return;
    }

    if (!isLoggedIn()) {
        setFlash('warning', 'Please log in to continue.');
        header('Location: ' . BASE_URL . '/public/login.php');
        exit;
    }
}

/**
 * Require a specific role. Redirects with error if role mismatch.
 *
 * @param string|array $roles  Allowed role(s)
 */
function requireRole(string|array $roles): void
{
    if (defined('ALLOW_ALL_ACCESS') && ALLOW_ALL_ACCESS) {
        return;
    }

    requireLogin();

    if (!hasRole($roles)) {
        setFlash('danger', 'You do not have permission to access that page.');
        $dashboard = ROLE_DASHBOARDS[currentUserRole()] ?? BASE_URL . '/public/login.php';
        header('Location: ' . $dashboard);
        exit;
    }
}

/**
 * Generate a CSRF token and store it in the session.
 *
 * @return string
 */
function generateCSRFToken(): string
{
    if (empty($_SESSION['_kb_csrf_token'])) {
        $_SESSION['_kb_csrf_token'] = bin2hex(random_bytes(32));
    }
    return $_SESSION['_kb_csrf_token'];
}

/**
 * Validate a CSRF token from a form submission.
 *
 * @param string $token  Token from form input
 * @return bool
 */
function validateCSRFToken(string $token): bool
{
    return isset($_SESSION['_kb_csrf_token'])
        && hash_equals($_SESSION['_kb_csrf_token'], $token);
}

/**
 * Enforce CSRF protection on a state-changing request.
 * Accepts the token from the `csrf_token` POST field or the `X-CSRF-Token` header.
 * On failure: JSON 419 for AJAX callers, otherwise flash + redirect back (303).
 * Never returns on failure.
 */
function requireCsrf(): void
{
    $token = (string)($_POST['csrf_token'] ?? $_SERVER['HTTP_X_CSRF_TOKEN'] ?? '');
    if ($token !== '' && validateCSRFToken($token)) {
        return;
    }

    $wantsJson = strtolower((string)($_SERVER['HTTP_X_REQUESTED_WITH'] ?? '')) === 'xmlhttprequest'
        || str_contains((string)($_SERVER['HTTP_ACCEPT'] ?? ''), 'application/json');

    if ($wantsJson) {
        http_response_code(419);
        header('Content-Type: application/json; charset=utf-8');
        echo json_encode(['success' => false, 'message' => 'Invalid or expired security token. Please refresh and try again.']);
        exit;
    }

    setFlash('danger', 'Your session expired or the form could not be verified. Please try again.');
    $back = (string)($_SERVER['REQUEST_URI'] ?? '/');
    if ($back === '' || $back[0] !== '/' || str_starts_with($back, '//')) {
        $back = '/';
    }
    http_response_code(303);
    header('Location: ' . str_replace(["\r", "\n"], '', $back));
    exit;
}

/**
 * Output a hidden CSRF input field for forms.
 *
 * @return string  HTML hidden input
 */
function csrfField(): string
{
    $token = generateCSRFToken();
    return '<input type="hidden" name="csrf_token" value="' . htmlspecialchars($token) . '">';
}
