<?php
/**
 * ============================================================
 * KONEKTA BALSA — Google OAuth 2.0 Sign-In Initiation
 * ============================================================
 */
require_once __DIR__ . '/../../config/session.php';
require_once __DIR__ . '/../../config/database.php';
require_once __DIR__ . '/../../config/constants.php';
require_once __DIR__ . '/../../config/google_oauth.php';
require_once __DIR__ . '/../../includes/functions.php';
require_once __DIR__ . '/../../includes/auth.php';

if (isLoggedIn()) {
    $role = currentUserRole();
    header('Location: ' . (ROLE_DASHBOARDS[$role] ?? BASE_URL));
    exit;
}

if (!isGoogleOAuthConfigured()) {
    setFlash('warning', 'Google Sign-In is not configured yet. Please sign in with your email and password.');
    header('Location: ' . BASE_URL . '/public/login.php', true, 303);
    exit;
}

$cfg   = getGoogleOAuthConfig();
$state = bin2hex(random_bytes(24));

$_SESSION['_kb_google_oauth_state']    = $state;
$_SESSION['_kb_google_oauth_state_at'] = time();

$reqRole = trim((string)($_GET['role'] ?? ''));
if (in_array($reqRole, [ROLE_GUEST, ROLE_TRAINEE, ROLE_RESEARCHER], true)) {
    $_SESSION['_kb_google_preferred_role'] = $reqRole;
}

$params = [
    'client_id'     => $cfg['client_id'],
    'redirect_uri'  => $cfg['redirect_uri'],
    'response_type' => 'code',
    'scope'         => 'openid email profile',
    'state'         => $state,
    'access_type'   => 'online',
    'prompt'        => 'select_account',
];

$authUrl = 'https://accounts.google.com/o/oauth2/v2/auth?' . http_build_query($params);
header('Location: ' . $authUrl, true, 302);
exit;
