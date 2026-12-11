<?php
/**
 * ============================================================
 * WAVERESERVE — Application Constants
 * ============================================================
 * Centralized constants for paths, roles, statuses, and config.
 * Include this file after session.php in every page.
 * ============================================================
 */

// ── Paths ────────────────────────────────────────────────────
if (!defined('BASE_PATH')) {
    define('BASE_PATH', dirname(__DIR__));
}

// Robust BASE_URL detection (works on local XAMPP subfolder, Hostinger root domain, or Hostinger subdirectories)
if (!defined('BASE_URL')) {
    $envBaseUrl = getenv('BASE_URL');
    if ($envBaseUrl !== false && $envBaseUrl !== '') {
        $baseUrl = rtrim($envBaseUrl, '/');
    } else {
        $scriptName = str_replace('\\', '/', $_SERVER['SCRIPT_NAME'] ?? '/index.php');
        $docRoot    = !empty($_SERVER['DOCUMENT_ROOT']) ? str_replace('\\', '/', realpath($_SERVER['DOCUMENT_ROOT']) ?: $_SERVER['DOCUMENT_ROOT']) : '';
        $realBase   = str_replace('\\', '/', realpath(BASE_PATH) ?: BASE_PATH);

        if (!empty($docRoot) && str_starts_with($realBase, $docRoot)) {
            $sub     = substr($realBase, strlen($docRoot));
            $sub     = '/' . trim($sub, '/');
            $baseUrl = ($sub === '/') ? '' : $sub;
        } else {
            // Regex fallback based on script directory structure
            if (preg_match('#^(.*?)/(?:public|admin|guest|staff|researcher|trainee|account|api|tests)(?:/.*)?/[^/]+\.php$#i', $scriptName, $matches)) {
                $baseUrl = rtrim($matches[1], '/');
            } elseif (preg_match('#^(.*?)/[^/]+\.php$#', $scriptName, $matches)) {
                $baseUrl = rtrim($matches[1], '/');
            } else {
                $dir     = dirname($scriptName);
                $baseUrl = ($dir === '/' || $dir === '\\') ? '' : rtrim($dir, '/');
            }
        }
    }
    define('BASE_URL', $baseUrl);
}

if (!defined('ASSETS_URL')) {
    define('ASSETS_URL', BASE_URL . '/assets');
}
if (!defined('UPLOADS_PATH')) {
    define('UPLOADS_PATH', BASE_PATH . '/uploads');
}
if (!defined('UPLOADS_URL')) {
    define('UPLOADS_URL', BASE_URL . '/uploads');
}

// ── Application Info ─────────────────────────────────────────
if (!defined('APP_NAME')) {
    define('APP_NAME', 'Konekta Balsa');
}
if (!defined('APP_TAGLINE')) {
    define('APP_TAGLINE', 'Floating Cottage Reservation, Lifeguard Schooling & Marine Research');
}
if (!defined('APP_VERSION')) {
    define('APP_VERSION', '1.0.0');
}
/** Bump when assets/css/design.css or assets/js/main.js change (cache-bust) */
if (!defined('ASSET_VERSION')) {
    define('ASSET_VERSION', '2.4.14');
}
if (!defined('APP_DESCRIPTION')) {
    define('APP_DESCRIPTION', 'Official reservation, training, and marine research platform for Kuya Jessie\'s Floating Houses in Calatagan, Batangas. Book floating cottages, water activities, lifeguard certification, and research station access.');
}

// Development override: keep false in normal app use.
// Set to true only for temporary testing when you intentionally want to bypass auth.
if (!defined('ALLOW_ALL_ACCESS')) {
    define('ALLOW_ALL_ACCESS', false);
}

// Demo checkout mode: disabled by default for production safety.
// Set environment variable ALLOW_DEMO_PAYMENT=1 only if you intentionally want simulated checkout.
if (!defined('ALLOW_DEMO_PAYMENT')) {
    define('ALLOW_DEMO_PAYMENT', getenv('ALLOW_DEMO_PAYMENT') === '1');
}

if (!defined('DEFAULT_TIMEZONE')) {
    define('DEFAULT_TIMEZONE', 'Asia/Manila');
}
date_default_timezone_set(DEFAULT_TIMEZONE);

// ── User Roles ───────────────────────────────────────────────
define('ROLE_ADMIN', 'admin');
define('ROLE_STAFF', 'staff');
define('ROLE_GUEST', 'guest');
define('ROLE_TRAINEE', 'trainee');
define('ROLE_RESEARCHER', 'researcher');

define('ALL_ROLES', [
    ROLE_ADMIN,
    ROLE_STAFF,
    ROLE_GUEST,
    ROLE_TRAINEE,
    ROLE_RESEARCHER,
]);

// Role labels for display
define('ROLE_LABELS', [
    ROLE_ADMIN      => 'Administrator',
    ROLE_STAFF      => 'Staff / Instructor',
    ROLE_GUEST      => 'Guest / Client',
    ROLE_TRAINEE    => 'Lifeguard Trainee',
    ROLE_RESEARCHER => 'Researcher / Student',
]);

// Dashboard paths per role
define('ROLE_DASHBOARDS', [
    ROLE_ADMIN      => BASE_URL . '/admin/dashboard.php',
    ROLE_STAFF      => BASE_URL . '/staff/dashboard.php',
    ROLE_GUEST      => BASE_URL . '/guest/dashboard.php',
    ROLE_TRAINEE    => BASE_URL . '/trainee/dashboard.php',
    ROLE_RESEARCHER => BASE_URL . '/researcher/dashboard.php',
]);

// ── Reservation Statuses ─────────────────────────────────────
define('STATUS_PENDING', 'pending');
define('STATUS_CONFIRMED', 'confirmed');
define('STATUS_CHECKED_IN', 'checked_in');
define('STATUS_COMPLETED', 'completed');
define('STATUS_CANCELLED', 'cancelled');
define('STATUS_NO_SHOW', 'no_show');

define('RESERVATION_STATUS_LABELS', [
    STATUS_PENDING    => 'Pending',
    STATUS_CONFIRMED  => 'Confirmed',
    STATUS_CHECKED_IN => 'Checked In',
    STATUS_COMPLETED  => 'Completed',
    STATUS_CANCELLED  => 'Cancelled',
    STATUS_NO_SHOW    => 'No Show',
]);

define('RESERVATION_STATUS_COLORS', [
    STATUS_PENDING    => 'warning',
    STATUS_CONFIRMED  => 'info',
    STATUS_CHECKED_IN => 'primary',
    STATUS_COMPLETED  => 'success',
    STATUS_CANCELLED  => 'danger',
    STATUS_NO_SHOW    => 'secondary',
]);

// ── Payment Constants ────────────────────────────────────────
define('PAYMENT_PENDING', 'pending');
define('PAYMENT_VERIFIED', 'verified');
define('PAYMENT_REJECTED', 'rejected');
define('PAYMENT_REFUNDED', 'refunded');

define('PAYMENT_STATUS_LABELS', [
    PAYMENT_PENDING  => 'Pending Verification',
    PAYMENT_VERIFIED => 'Verified',
    PAYMENT_REJECTED => 'Rejected',
    PAYMENT_REFUNDED => 'Refunded',
]);

define('PAYMENT_STATUS_COLORS', [
    PAYMENT_PENDING  => 'warning',
    PAYMENT_VERIFIED => 'success',
    PAYMENT_REJECTED => 'danger',
    PAYMENT_REFUNDED => 'secondary',
]);

define('PAYMENT_METHODS', [
    'gcash'         => 'GCash',
    'maya'          => 'Maya',
    'bank_transfer' => 'BDO Bank Transfer',
    'cash'          => 'Cash / On-Site',
    'demo'          => 'Demo Payment',
]);

// ── Cottage Statuses ─────────────────────────────────────────
define('COTTAGE_STATUS_LABELS', [
    'available'   => 'Available',
    'maintenance' => 'Maintenance',
    'retired'     => 'Retired',
]);

define('COTTAGE_STATUS_COLORS', [
    'available'   => 'success',
    'maintenance' => 'warning',
    'retired'     => 'secondary',
]);

// ── Training Constants ───────────────────────────────────────
define('ENROLLMENT_STATUSES', [
    'pending'   => 'Pending Approval',
    'approved'  => 'Approved',
    'active'    => 'Active',
    'completed' => 'Completed',
    'dropped'   => 'Dropped',
    'rejected'  => 'Rejected',
]);

define('ENROLLMENT_STATUS_COLORS', [
    'pending'   => 'warning',
    'approved'  => 'info',
    'active'    => 'primary',
    'completed' => 'success',
    'dropped'   => 'secondary',
    'rejected'  => 'danger',
]);

define('SCHEDULE_STATUSES', [
    'upcoming'  => 'Upcoming',
    'ongoing'   => 'Ongoing',
    'completed' => 'Completed',
    'cancelled' => 'Cancelled',
]);

// ── Research Constants ───────────────────────────────────────
define('RESEARCH_TYPES', [
    'thesis'       => 'Thesis',
    'dissertation' => 'Dissertation',
    'field_study'  => 'Field Study',
    'survey'       => 'Survey',
    'other'        => 'Other',
]);

define('RESEARCH_STATUS_LABELS', [
    'pending'   => 'Pending Review',
    'approved'  => 'Approved',
    'ongoing'   => 'Ongoing',
    'completed' => 'Completed',
    'rejected'  => 'Rejected',
    'cancelled' => 'Cancelled',
]);

define('RESEARCH_STATUS_COLORS', [
    'pending'   => 'warning',
    'approved'  => 'info',
    'ongoing'   => 'primary',
    'completed' => 'success',
    'rejected'  => 'danger',
    'cancelled' => 'secondary',
]);

// ── Upload Limits ────────────────────────────────────────────
define('MAX_FILE_SIZE', 5 * 1024 * 1024); // 5MB
define('ALLOWED_IMAGE_TYPES', ['image/jpeg', 'image/png', 'image/webp']);   // SVG excluded: XSS risk
define('ALLOWED_IMAGE_EXT', ['jpg', 'jpeg', 'png', 'webp']);
define('ALLOWED_DOC_EXT', ['pdf', 'doc', 'docx', 'jpg', 'jpeg', 'png']);
define('AVATAR_MAX_SIZE', 2 * 1024 * 1024); // 2MB

// ── Pagination ───────────────────────────────────────────────
define('ITEMS_PER_PAGE', 10);

// ── Date/Time Formats ────────────────────────────────────────
define('DATE_DISPLAY', 'M d, Y');
define('DATETIME_DISPLAY', 'M d, Y h:i A');
define('DATE_INPUT', 'Y-m-d');
define('TIME_DISPLAY', 'h:i A');

// ── Notification Types ───────────────────────────────────────
define('NOTIF_RESERVATION', 'reservation');
define('NOTIF_PAYMENT', 'payment');
define('NOTIF_TRAINING', 'training');
define('NOTIF_RESEARCH', 'research');
define('NOTIF_MESSAGE', 'message');
define('NOTIF_SYSTEM', 'system');
