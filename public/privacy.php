<?php
/**
 * ============================================================
 * KONEKTA BALSA — Data Privacy Policy (RA 10173)
 * ============================================================
 * Explains how Kuya Jessie's Floating Houses collects, stores,
 * protects, and uses personal data under the Philippine Data
 * Privacy Act of 2012 (Republic Act No. 10173).
 * ============================================================
 */
require_once __DIR__ . '/../config/session.php';
require_once __DIR__ . '/../config/database.php';
require_once __DIR__ . '/../config/constants.php';
require_once __DIR__ . '/../includes/functions.php';
require_once __DIR__ . '/../includes/auth.php';

$siteName    = getSetting('site_name', "Kuya Jessie's Floating Houses");
$siteAddress = getSetting('site_address', 'Sitio Bulihan, Brgy. Gulod, Calatagan, Batangas 4215, Philippines');
$sitePhone   = getSetting('site_phone', '0949 323 3940');
$siteEmail   = getSetting('site_email', 'reservations@kuyajessiefloatinghouses.ph');

$pageTitle = 'Data Privacy Policy — ' . APP_NAME;
$pageDescription = 'Data Privacy Policy of Konekta Balsa (Kuya Jessie\'s Floating Houses) in compliance with Republic Act No. 10173 (Philippine Data Privacy Act of 2012).';
require_once __DIR__ . '/../includes/header.php';
?>

<section class="kb-portal-hero">
  <div class="container">
    <div class="kb-eyebrow kb-eyebrow-sand">Republic Act No. 10173</div>
    <h1 class="h2 mb-2">Data Privacy Policy</h1>
    <p class="mb-0 opacity-75">
      How <?= e(APP_NAME) ?> collects, protects, and manages your personal information at <?= e($siteName) ?>.
    </p>
  </div>
</section>

<div class="container py-5">
  <div class="row justify-content-center">
    <div class="col-lg-9">
      <div class="kb-card p-4 p-md-5">
        <div class="d-flex flex-wrap justify-content-between align-items-center gap-2 pb-3 mb-4 border-bottom small text-muted">
          <span><strong>Effective Date:</strong> December 2026</span>
          <span><strong>Compliance:</strong> Philippine Data Privacy Act of 2012 (RA 10173)</span>
        </div>

        <p class="mb-4">
          <strong><?= e($siteName) ?></strong> respects your right to privacy and is committed to protecting the personal data you share through <strong><?= e(APP_NAME) ?></strong> in accordance with Republic Act No. 10173 (Data Privacy Act of 2012) and its Implementing Rules and Regulations.
        </p>

        <h2 class="h5 mb-2">1. Information We Collect</h2>
        <ul class="mb-4">
          <li class="mb-2"><strong>Account &amp; Identity Details:</strong> Full name, email address, optional mobile number, encrypted password hash, or basic profile information provided when signing in via <strong>Google OAuth 2.0</strong>.</li>
          <li class="mb-2"><strong>Reservation &amp; Payment Records:</strong> Selected floating cottage, stay dates, guest count, optional water activities, payment channel (GCash, Maya, BDO, Cash), transaction reference numbers, and uploaded receipt screenshots.</li>
          <li class="mb-2"><strong>Role-Specific Information:</strong> Swimming proficiency and emergency contact details for Lifeguard Trainees, and institutional affiliation, adviser contact, study abstracts, and uploaded proposals/permits for Marine Researchers.</li>
          <li class="mb-2"><strong>Communications &amp; Security Logs:</strong> In-system messages with resort administrators, moderated guest reviews, and security audit logs (login timestamps and IP addresses) used to prevent unauthorized access.</li>
        </ul>

        <h2 class="h5 mb-2">2. How We Use Your Information</h2>
        <ul class="mb-4">
          <li class="mb-2">Process, confirm, and manage floating cottage reservations, lifeguard batch enrollments, and marine research site visits.</li>
          <li class="mb-2">Verify digital payment proofs and generate official printable receipts and QR-verifiable check-in passes (public QR verification displays only booking status and reference code, never your private email or phone number).</li>
          <li class="mb-2">Send transactional emails for 6-digit password reset codes, booking confirmations, status updates, and payment verification notices.</li>
          <li class="mb-2">Maintain safety manifests for Philippine Coast Guard compliance and coordinate on-call boatmen and lifeguards.</li>
        </ul>

        <h2 class="h5 mb-2">3. Data Security &amp; Storage</h2>
        <ul class="mb-4">
          <li class="mb-2">Passwords are never stored in plain text and are protected using industry-standard <strong>bcrypt</strong> hashing. Password reset OTP codes are stored as time-limited SHA-256 hashes.</li>
          <li class="mb-2">All database queries use parameterized <strong>PDO prepared statements</strong>, state-changing forms enforce CSRF tokens, and uploaded payment proofs and research documents are stored in protected server directories accessible only to authorized account owners and resort administrators.</li>
          <li class="mb-2">We do <strong>not</strong> sell, rent, or trade your personal information to third-party marketers.</li>
        </ul>

        <h2 class="h5 mb-2">4. Your Rights Under RA 10173</h2>
        <p class="mb-4">
          As a data subject, you have the right to be informed, access your personal records via your account portal, request correction of inaccurate information, and request deletion or deactivation of your account subject to legal and accounting record-retention obligations.
        </p>

        <h2 class="h5 mb-2">5. Privacy Contact</h2>
        <p class="mb-0">
          For data privacy inquiries or account deletion requests, please contact <strong><?= e($siteName) ?></strong> at
          <a href="mailto:<?= e($siteEmail) ?>"><?= e($siteEmail) ?></a> or
          <a href="tel:<?= e(preg_replace('/\s+/', '', $sitePhone)) ?>"><?= e($sitePhone) ?></a>
          (<?= e($siteAddress) ?>). See also our <a href="<?= e(BASE_URL) ?>/public/terms.php">Terms &amp; Conditions</a>.
        </p>
      </div>
    </div>
  </div>
</div>

<?php require_once __DIR__ . '/../includes/footer.php'; ?>
