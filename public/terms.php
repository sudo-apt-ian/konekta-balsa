<?php
/**
 * ============================================================
 * KONEKTA BALSA — Terms & Conditions
 * ============================================================
 * Official booking, payment, rebooking, safety, lifeguard
 * schooling, and marine research terms for Kuya Jessie's
 * Floating Houses (Sitio Bulihan, Brgy. Gulod, Calatagan).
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
$minResFee   = (float)getSetting('min_reservation_fee', '2000');

$pageTitle = 'Terms & Conditions — ' . APP_NAME;
$pageDescription = 'Official Terms and Conditions for floating cottage reservations, water activities, lifeguard certification schooling, and marine research access at Kuya Jessie\'s Floating Houses.';
require_once __DIR__ . '/../includes/header.php';
?>

<section class="kb-portal-hero">
  <div class="container">
    <div class="kb-eyebrow kb-eyebrow-sand">Legal &amp; Sanctuary Policies</div>
    <h1 class="h2 mb-2">Terms &amp; Conditions</h1>
    <p class="mb-0 opacity-75">
      Official booking, payment, rebooking, maritime safety, and platform usage policies for <?= e($siteName) ?>.
    </p>
  </div>
</section>

<div class="container py-5">
  <div class="row justify-content-center">
    <div class="col-lg-9">
      <div class="kb-card p-4 p-md-5">
        <div class="d-flex flex-wrap justify-content-between align-items-center gap-2 pb-3 mb-4 border-bottom small text-muted">
          <span><strong>Effective Date:</strong> December 2026</span>
          <span><strong>Platform:</strong> <?= e(APP_NAME) ?> (<?= e($siteName) ?>)</span>
        </div>

        <p class="mb-4">
          By creating an account, browsing, or submitting a reservation through <strong><?= e(APP_NAME) ?></strong>, you agree to comply with and be bound by the following Terms &amp; Conditions governing all floating cottage stays, guided water activities, lifeguard certification schooling, and marine research visits operated by <strong><?= e($siteName) ?></strong> at <?= e($siteAddress) ?>.
        </p>

        <h2 class="h5 mb-2">1. Floating Cottage Reservations &amp; Published Rates</h2>
        <ul class="mb-4">
          <li class="mb-2">All floating cottage reservations are subject to real-time availability, maintenance blackout schedules, and final administrative review.</li>
          <li class="mb-2">Published rates follow official capacity tiers (10 pax below, 12&ndash;15 persons, and 16&ndash;20 persons) for <strong>Day Tour (7:00 AM &ndash; 5:00 PM)</strong> and <strong>Overnight Stay (Day 01 Check-In 2:00 PM / Day 02 Check-Out 12:00 PM)</strong>.</li>
          <li class="mb-2">Per Philippine Coast Guard safety regulations, maximum capacity is strictly <strong>20 guests per floating house</strong>, including children below 5 years old.</li>
        </ul>

        <h2 class="h5 mb-2">2. Reservation Fee, Payments &amp; Anti-Scam Policy</h2>
        <ul class="mb-4">
          <li class="mb-2">A minimum deductible reservation fee of <strong><?= formatPrice($minResFee) ?></strong> is required to lock your requested floating cottage dates. The verified fee is automatically deducted from your final billing, with the remaining balance payable on-site during registration or via approved digital channels.</li>
          <li class="mb-2">To protect guests from fraudulent social media listings in Calatagan, send digital down payments <strong>only</strong> to the official GCash, Maya, or BDO Bank Transfer accounts displayed inside the <?= e(APP_NAME) ?> payment portal under owner <strong>Jesiderio Fronda Delos Reyes</strong>.</li>
          <li class="mb-2">Uploaded proof-of-payment screenshots and reference numbers are manually verified by resort administrators. A booking is officially confirmed only after admin verification and issuance of an official digital payment voucher with a verifiable QR pass.</li>
        </ul>

        <h2 class="h5 mb-2">3. No-Refund, Rebook-Only Cancellation Policy</h2>
        <div class="kb-inset--sand p-3 mb-4 small">
          <strong>Strict No-Refund Policy:</strong> All verified reservation fees and down payments are strictly <strong>non-refundable</strong>. However, guests who need to adjust their trip may self-rebook to another open date at least <strong>48 hours prior to check-in</strong> through their Guest Portal, and their verified deposit will automatically carry over to the new schedule.
        </div>

        <h2 class="h5 mb-2">4. Maritime Safety &amp; Force Majeure (Weather Advisories)</h2>
        <ul class="mb-4">
          <li class="mb-2">All floating cottage stays, kayak excursions, snorkeling trips, and open-water sessions operate under <strong>Philippine Coast Guard</strong> weather and sea-state advisories.</li>
          <li class="mb-2">In the event of a typhoon signal, gale warning, or official Coast Guard suspension of sea travel, <?= e($siteName) ?> reserves the right to reschedule affected bookings at no rebooking penalty to ensure guest and crew safety.</li>
          <li class="mb-2">Guests must follow instructions from assigned boatmen and certified lifeguards, wear provided life vests during boat transfers and water activities, and refrain from damaging coral reefs, seagrass beds, or mangrove sanctuaries.</li>
        </ul>

        <h2 class="h5 mb-2">5. Lifeguard Certification Schooling</h2>
        <ul class="mb-4">
          <li class="mb-2">Lifeguard applicants must provide accurate swimming proficiency and emergency contact information upon registration and comply with batch prerequisites and medical clearance guidelines.</li>
          <li class="mb-2">Certification is awarded only upon completion of required classroom, pool, and open-water practical assessments as graded by certified instructors.</li>
        </ul>

        <h2 class="h5 mb-2">6. Marine Research &amp; Academic Fieldwork</h2>
        <ul class="mb-4">
          <li class="mb-2">Researchers and students must submit truthful study titles, institutional affiliations, team counts, and required supporting proposals or permits prior to site access.</li>
          <li class="mb-2">All fieldwork must adhere to local environmental conservation rules in Sitio Bulihan and Labunusan Sandbar. Destructive sampling without proper government permits is strictly prohibited.</li>
        </ul>

        <h2 class="h5 mb-2">7. Account Security &amp; Acceptable Use</h2>
        <ul class="mb-4">
          <li class="mb-2">Users are responsible for safeguarding their login credentials (including accounts linked via Google OAuth 2.0) and for all activities performed under their account.</li>
          <li class="mb-2">Submitting falsified payment receipts, duplicate transaction references, spam reviews, or attempting unauthorized access to administrative or other users' records will result in immediate account suspension and booking cancellation.</li>
        </ul>

        <h2 class="h5 mb-2">8. Contact &amp; Inquiries</h2>
        <p class="mb-0">
          For questions regarding these Terms &amp; Conditions, please contact <strong><?= e($siteName) ?></strong> at
          <a href="tel:<?= e(preg_replace('/\s+/', '', $sitePhone)) ?>"><?= e($sitePhone) ?></a>,
          email <a href="mailto:<?= e($siteEmail) ?>"><?= e($siteEmail) ?></a>, or message our desk through the
          <a href="<?= e(BASE_URL) ?>/public/contact.php">Contact Page</a>.
          You may also review our <a href="<?= e(BASE_URL) ?>/public/privacy.php">Data Privacy Policy</a>.
        </p>
      </div>
    </div>
  </div>
</div>

<?php require_once __DIR__ . '/../includes/footer.php'; ?>
