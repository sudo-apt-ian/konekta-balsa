<?php
/**
 * ============================================================
 * KONEKTA BALSA — Google OAuth 2.0 Configuration (Sample)
 * ============================================================
 * Copy this file to config/google_oauth.php and fill in your
 * Google Cloud OAuth 2.0 Client ID and Client Secret, or set
 * GOOGLE_CLIENT_ID and GOOGLE_CLIENT_SECRET environment vars.
 * ============================================================
 */

$googleClientId     = trim((string)(getenv('GOOGLE_CLIENT_ID') ?: 'YOUR_GOOGLE_CLIENT_ID'));
$googleClientSecret = trim((string)(getenv('GOOGLE_CLIENT_SECRET') ?: 'YOUR_GOOGLE_CLIENT_SECRET'));

if (!function_exists('getGoogleOAuthConfig')) {
    function getGoogleOAuthConfig(): array
    {
        global $googleClientId, $googleClientSecret;

        $scheme = (!empty($_SERVER['HTTPS']) && $_SERVER['HTTPS'] !== 'off')
            || (($_SERVER['HTTP_X_FORWARDED_PROTO'] ?? '') === 'https')
            ? 'https'
            : 'http';
        $host = $_SERVER['HTTP_HOST'] ?? 'konektabalsa.site';
        $base = defined('BASE_URL') ? BASE_URL : '';

        return [
            'client_id'     => $googleClientId,
            'client_secret' => $googleClientSecret,
            'redirect_uri'  => $scheme . '://' . $host . $base . '/api/auth/google_callback.php',
        ];
    }
}

if (!function_exists('isGoogleOAuthConfigured')) {
    function isGoogleOAuthConfigured(): bool
    {
        $cfg = getGoogleOAuthConfig();
        return $cfg['client_id'] !== ''
            && $cfg['client_secret'] !== ''
            && $cfg['client_id'] !== 'YOUR_GOOGLE_CLIENT_ID'
            && $cfg['client_secret'] !== 'YOUR_GOOGLE_CLIENT_SECRET';
    }
}
