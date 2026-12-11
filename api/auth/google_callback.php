<?php
/**
 * ============================================================
 * KONEKTA BALSA — Google OAuth 2.0 Callback Handler
 * ============================================================
 */
require_once __DIR__ . '/../../config/session.php';
require_once __DIR__ . '/../../config/database.php';
require_once __DIR__ . '/../../config/constants.php';
require_once __DIR__ . '/../../config/google_oauth.php';
require_once __DIR__ . '/../../includes/functions.php';
require_once __DIR__ . '/../../includes/auth.php';

$redirectLogin = static function (string $type, string $msg): void {
    setFlash($type, $msg);
    header('Location: ' . BASE_URL . '/public/login.php', true, 303);
    exit;
};

if (!isGoogleOAuthConfigured()) {
    $redirectLogin('warning', 'Google Sign-In is not configured yet.');
}

// Handle user cancellation or Google error
if (!empty($_GET['error'])) {
    $redirectLogin('info', 'Google sign-in was cancelled.');
}

$code  = trim((string)($_GET['code'] ?? ''));
$state = trim((string)($_GET['state'] ?? ''));

$expectedState = (string)($_SESSION['_kb_google_oauth_state'] ?? '');
$stateAt       = (int)($_SESSION['_kb_google_oauth_state_at'] ?? 0);
unset($_SESSION['_kb_google_oauth_state'], $_SESSION['_kb_google_oauth_state_at']);

if ($code === '' || $state === '' || $expectedState === '' || !hash_equals($expectedState, $state) || (time() - $stateAt) > 600) {
    $redirectLogin('danger', 'Your Google sign-in session expired. Please try again.');
}

if (!function_exists('curl_init')) {
    error_log('Google OAuth error: PHP cURL extension is not enabled.');
    $redirectLogin('danger', 'Google Sign-In is temporarily unavailable. Please use email and password.');
}

$cfg = getGoogleOAuthConfig();

// 1) Exchange authorization code for access token
$ch = curl_init('https://oauth2.googleapis.com/token');
curl_setopt_array($ch, [
    CURLOPT_POST           => true,
    CURLOPT_POSTFIELDS     => http_build_query([
        'code'          => $code,
        'client_id'     => $cfg['client_id'],
        'client_secret' => $cfg['client_secret'],
        'redirect_uri'  => $cfg['redirect_uri'],
        'grant_type'    => 'authorization_code',
    ]),
    CURLOPT_RETURNTRANSFER => true,
    CURLOPT_TIMEOUT        => 15,
    CURLOPT_HTTPHEADER     => ['Content-Type: application/x-www-form-urlencoded'],
]);
$tokenRaw  = curl_exec($ch);
$tokenCode = (int)curl_getinfo($ch, CURLINFO_HTTP_CODE);
$curlErr   = curl_error($ch);
curl_close($ch);

if ($tokenRaw === false || $tokenCode !== 200) {
    error_log('Google OAuth token exchange failed (' . $tokenCode . '): ' . ($curlErr ?: (string)$tokenRaw));
    $redirectLogin('danger', 'Could not complete Google sign-in. Please try again.');
}

$tokenData   = json_decode((string)$tokenRaw, true);
$accessToken = (string)($tokenData['access_token'] ?? '');
if ($accessToken === '') {
    $redirectLogin('danger', 'Google did not return a valid access token.');
}

// 2) Fetch verified user profile from Google OpenID Connect userinfo endpoint
$ch = curl_init('https://openidconnect.googleapis.com/v1/userinfo');
curl_setopt_array($ch, [
    CURLOPT_RETURNTRANSFER => true,
    CURLOPT_TIMEOUT        => 15,
    CURLOPT_HTTPHEADER     => ['Authorization: Bearer ' . $accessToken],
]);
$userRaw  = curl_exec($ch);
$userCode = (int)curl_getinfo($ch, CURLINFO_HTTP_CODE);
curl_close($ch);

if ($userRaw === false || $userCode !== 200) {
    error_log('Google OAuth userinfo failed (' . $userCode . '): ' . (string)$userRaw);
    $redirectLogin('danger', 'Could not retrieve your Google profile. Please try again.');
}

$gUser = json_decode((string)$userRaw, true);
$email = strtolower(trim((string)($gUser['email'] ?? '')));
$emailVerified = !empty($gUser['email_verified']);

if ($email === '' || !filter_var($email, FILTER_VALIDATE_EMAIL) || !$emailVerified) {
    $redirectLogin('danger', 'Your Google account must have a verified email address.');
}

$firstName = trim((string)($gUser['given_name'] ?? ''));
$lastName  = trim((string)($gUser['family_name'] ?? ''));
if ($firstName === '') {
    $fullName  = trim((string)($gUser['name'] ?? 'Guest'));
    $parts     = preg_split('/\s+/', $fullName, 2);
    $firstName = $parts[0] ?? 'Guest';
    $lastName  = $parts[1] ?? '';
}
if ($lastName === '') {
    $lastName = 'Member';
}

try {
    $db = db();

    // 3) Look up existing user by email
    $stmt = $db->prepare('SELECT * FROM users WHERE LOWER(email) = ? LIMIT 1');
    $stmt->execute([$email]);
    $user = $stmt->fetch();

    if ($user) {
        if ((int)$user['is_active'] !== 1) {
            $redirectLogin('danger', 'This account has been deactivated. Please contact the resort administrator.');
        }

        // Mark email verified if not already
        if (empty($user['email_verified_at'])) {
            $db->prepare('UPDATE users SET email_verified_at = NOW() WHERE id = ?')->execute([(int)$user['id']]);
        }

        loginUser($user);
        logActivity('User signed in via Google', 'users', (int)$user['id']);
        $redirect = ROLE_DASHBOARDS[$user['role']] ?? BASE_URL;
        header('Location: ' . $redirect, true, 303);
        exit;
    }

    // 4) New user: redirect to 1-step role selection (Guest / Lifeguard Trainee / Researcher)
    if (getSetting('registration_enabled', '1') !== '1') {
        $redirectLogin('danger', 'New account registration is currently disabled by the administrator.');
    }

    $_SESSION['_kb_google_pending'] = [
        'first_name' => mb_substr($firstName, 0, 100),
        'last_name'  => mb_substr($lastName, 0, 100),
        'email'      => $email,
        'created_at' => time(),
    ];

    header('Location: ' . BASE_URL . '/public/google_complete.php', true, 303);
    exit;
} catch (Throwable $e) {
    error_log('Google OAuth DB error: ' . $e->getMessage());
    $redirectLogin('danger', 'An error occurred while signing in with Google. Please try again.');
}
