<?php
/**
 * ============================================================
 * KUYA JESSIE'S FLOATING HOUSES — Location, Visit Guide & Contact
 * ============================================================
 * Displays authentic business location in Calatagan, Batangas,
 * clickable contact phone links, prominent Google Maps directions,
 * reservation rules (₱2,000 minimum deposit), and official payment channels.
 * ============================================================
 */
require_once __DIR__ . '/../config/session.php';
require_once __DIR__ . '/../config/database.php';
require_once __DIR__ . '/../config/constants.php';
require_once __DIR__ . '/../includes/functions.php';
require_once __DIR__ . '/../includes/auth.php';

$siteName           = getSetting('site_name', "Kuya Jessie's Floating Houses");
$siteEmail          = getSetting('site_email', 'reservations@kuyajessiefloatinghouses.ph');
$sitePhone          = getSetting('site_phone', '0949 323 3940');
$sitePhoneSecondary = getSetting('site_phone_secondary', '0956 886 3232');
$siteAddress        = getSetting('site_address', 'Sitio Bulihan, Brgy. Gulod, Calatagan, Batangas 4215, Philippines');
$googleMapsUrl      = getSetting('google_maps_url', 'https://maps.app.goo.gl/chSz7puER567gU2k7');
$checkInTime        = getSetting('check_in_time', '14:00');
$checkOutTime       = getSetting('check_out_time', '12:00');
$dayStart           = getSetting('day_use_start_time', '08:00');
$dayEnd             = getSetting('day_use_end_time', '17:00');
$minResFee          = (float)getSetting('min_reservation_fee', '2000.00');
$gcashName          = getSetting('gcash_account_name', 'JESIDERIO D');
$gcashNumber        = getSetting('gcash_account_number', '0949 323 3940');
$mayaName           = getSetting('maya_account_name', 'Jesiderio Fronda Delos Reyes');
$mayaNumber         = getSetting('maya_account_number', '0949 323 3940');
$bankName           = getSetting('bank_name', 'BDO Unibank');
$bankAccName        = getSetting('bank_account_name', 'JESIDERIO FRONDA DELOS REYES');
$bankAccNo          = getSetting('bank_account_number', '011820038414');

$pageTitle = 'Location & Contact — ' . $siteName;
require_once __DIR__ . '/../includes/header.php';
?>

<section class="kb-page-header">
  <div class="container">
    <div class="row align-items-end g-3">
      <div class="col-lg-8">
        <div class="kb-eyebrow kb-eyebrow-sand">Calatagan Coastal Sanctuary &middot; Direct Channels</div>
        <h1 class="display-6 text-white mb-2">Visit Guide, House Rules &amp; Contact</h1>
        <p class="mb-0 kb-measure">
          Find your way to Kuya Jessie's Floating Houses in Sitio Bulihan, Brgy. Gulod, Calatagan, Batangas. Connect directly with our team for cottage bookings, water activities, and Lifeguard Certification School enrollments.
        </p>
      </div>
      <div class="col-lg-4 text-lg-end">
        <a href="<?= e($googleMapsUrl) ?>" target="_blank" rel="noopener noreferrer" class="kb-btn-sand kb-btn-lg">
          <i class="bi bi-map-fill" aria-hidden="true"></i> Get Directions on Google Maps
        </a>
      </div>
    </div>
  </div>
</section>

<section class="kb-section">
  <div class="container">
    <!-- Top 3 Quick Info Cards -->
    <div class="row g-4 mb-5">
      <!-- Address & Map Card -->
      <div class="col-md-4">
        <div class="kb-card p-4 h-100 d-flex flex-column justify-content-between">
          <div>
            <div class="kb-eyebrow mb-1"><i class="bi bi-geo-alt-fill text-danger me-1"></i>Official Business Address</div>
            <h2 class="h5 mb-2">Calatagan Coastal Pier</h2>
            <p class="mb-3 small">
              <i class="bi bi-pin-map-fill text-danger me-2" aria-hidden="true"></i><strong><?= e($siteAddress) ?></strong>
            </p>
            <p class="small text-muted mb-0">
              Easily accessible via Calatagan town proper. Outrigger boat transfers provide direct access to your reserved floating house.
            </p>
          </div>
          <div class="pt-3 border-top mt-3">
            <a href="<?= e($googleMapsUrl) ?>" target="_blank" rel="noopener noreferrer" class="kb-btn-primary w-100">
              <i class="bi bi-box-arrow-up-right" aria-hidden="true"></i> Open Google Maps Location
            </a>
          </div>
        </div>
      </div>

      <!-- Operating Hours Card -->
      <div class="col-md-4">
        <div class="kb-card p-4 h-100">
          <div class="kb-eyebrow mb-1"><i class="bi bi-clock-history me-1"></i>Cottage &amp; Tour Hours</div>
          <h2 class="h5 mb-2">Check-In &amp; Check-Out</h2>
          <ul class="list-unstyled small mb-3 kb-list-loose">
            <li class="d-flex justify-content-between border-bottom pb-1">
              <span class="text-muted">Overnight Check-In:</span>
              <strong class="kb-tabular"><?= e($checkInTime) ?></strong>
            </li>
            <li class="d-flex justify-content-between border-bottom py-1">
              <span class="text-muted">Overnight Check-Out:</span>
              <strong class="kb-tabular"><?= e($checkOutTime) ?></strong>
            </li>
            <li class="d-flex justify-content-between pt-1">
              <span class="text-muted">Day Tour Window:</span>
              <strong class="kb-tabular"><?= e($dayStart) ?> – <?= e($dayEnd) ?></strong>
            </li>
          </ul>
          <div class="kb-inset p-3 small">
            <i class="bi bi-info-circle-fill text-primary me-1" aria-hidden="true"></i>
            <strong>Reservation Fee:</strong> Minimum <?= formatPrice($minResFee) ?> required to hold dates; deductible from final billing. Remaining balance settled on-site.
          </div>
        </div>
      </div>

      <!-- Contact Numbers Card -->
      <div class="col-md-4">
        <div class="kb-card p-4 h-100 d-flex flex-column justify-content-between">
          <div>
            <div class="kb-eyebrow mb-1"><i class="bi bi-telephone-inbound me-1"></i>Direct Contact Numbers</div>
            <h2 class="h5 mb-2">Kuya Jessie Concierge</h2>
            <p class="small text-muted mb-2">Call or message via SMS/cellular for inquiries, arrivals, and boat transfer timing:</p>
            <ul class="list-unstyled mb-0 kb-list-loose">
              <li>
                <i class="bi bi-telephone-fill me-2 text-success" aria-hidden="true"></i>
                <a href="tel:<?= e(preg_replace('/\s+/', '', $sitePhone)) ?>" class="fw-bold text-decoration-none kb-tabular"><?= e($sitePhone) ?></a>
                <span class="kb-badge kb-badge-secondary ms-1">Smart</span>
              </li>
              <li>
                <i class="bi bi-telephone-fill me-2 text-success" aria-hidden="true"></i>
                <a href="tel:<?= e(preg_replace('/\s+/', '', $sitePhoneSecondary)) ?>" class="fw-bold text-decoration-none kb-tabular"><?= e($sitePhoneSecondary) ?></a>
                <span class="kb-badge kb-badge-secondary ms-1">Globe</span>
              </li>
              <li>
                <i class="bi bi-envelope-fill me-2 text-primary" aria-hidden="true"></i>
                <a href="mailto:<?= e($siteEmail) ?>" class="text-decoration-none text-muted small"><?= e($siteEmail) ?></a>
              </li>
            </ul>
          </div>
          <div class="pt-3 border-top mt-3 d-flex gap-2">
            <a href="tel:<?= e(preg_replace('/\s+/', '', $sitePhone)) ?>" class="kb-btn-outline flex-grow-1">
              <i class="bi bi-telephone" aria-hidden="true"></i> Call Primary
            </a>
            <a href="tel:<?= e(preg_replace('/\s+/', '', $sitePhoneSecondary)) ?>" class="kb-btn-outline flex-grow-1">
              <i class="bi bi-telephone" aria-hidden="true"></i> Call Secondary
            </a>
          </div>
        </div>
      </div>
    </div>

    <!-- ═══════ PROMINENT GOOGLE MAPS SECTION ═══════ -->
    <div class="kb-card mb-5 overflow-hidden">
      <div class="row g-0 align-items-stretch">
        <div class="col-lg-7 p-4 p-lg-5 d-flex flex-column justify-content-between">
          <div>
            <span class="kb-eyebrow"><i class="bi bi-pin-map-fill text-danger me-1" aria-hidden="true"></i>Interactive Map &amp; Directions</span>
            <h2 class="h3 mb-3">Google Maps Location &middot; Calatagan, Batangas</h2>
            <p class="mb-3">
              Kuya Jessie's Floating Houses is anchored in the calm coastal waters off <strong>Sitio Bulihan, Brgy. Gulod, Calatagan, Batangas 4215</strong>.
              Whether traveling via private car, van, or public bus from Manila/Tagaytay, follow our direct navigation pin for smooth arrival.
            </p>

            <div class="kb-inset p-3 mb-3 d-flex align-items-center gap-2">
              <i class="bi bi-geo-alt-fill text-danger fs-3" aria-hidden="true"></i>
              <div>
                <div class="fw-bold">Pin Location:</div>
                <div class="small text-muted"><?= e($siteAddress) ?></div>
              </div>
            </div>

            <h3 class="h6 fw-bold mb-2">How to Get Here:</h3>
            <ul class="small ps-3 text-muted kb-list-loose">
              <li><strong>By Private Vehicle:</strong> From Manila, take SLEX to STAR Tollway, exit at Lipa or Batangas City towards Balayan and Calatagan Highway. Turn towards Brgy. Gulod / Sitio Bulihan.</li>
              <li><strong>By Bus/Public Transit:</strong> Take a DLTB or BSC bus bound for Calatagan from PITX or Pasay. At Calatagan town center, take a local tricycle directly to Sitio Bulihan, Brgy. Gulod.</li>
              <li><strong>Boat Transfer:</strong> Our boatmen meet confirmed guests at the coastal embarkation staging area.</li>
            </ul>
          </div>

          <div class="pt-3 border-top mt-3">
            <a href="<?= e($googleMapsUrl) ?>" target="_blank" rel="noopener noreferrer" class="kb-btn-primary kb-btn-lg">
              <i class="bi bi-arrow-up-right-circle-fill" aria-hidden="true"></i>
              <span>Get Directions to Kuya Jessie's Floating Houses</span>
            </a>
            <span class="ms-3 small text-muted">Opens exact location pin in Google Maps app</span>
          </div>
        </div>

        <div class="col-lg-5 kb-panel-ink kb-panel-ink--tall d-flex flex-column justify-content-center align-items-center text-center p-4">
          <i class="bi bi-compass fs-1 text-warning mb-3" aria-hidden="true"></i>
          <h3 class="h4 mb-2">Calatagan Coastal Destination</h3>
          <p class="small text-white-50 px-3 mb-4">
            Sitio Bulihan, Brgy. Gulod, Calatagan, Batangas 4215, Philippines
          </p>
          <div class="kb-inset p-3 w-100 text-start small mb-4">
            <div class="d-flex justify-content-between mb-1">
              <span class="text-muted">Latitude / Longitude:</span>
              <span class="font-monospace">Calatagan, Batangas</span>
            </div>
            <div class="d-flex justify-content-between mb-1">
              <span class="text-muted">Transfer Boat:</span>
              <span class="text-success fw-bold">Active Daily</span>
            </div>
            <div class="d-flex justify-content-between">
              <span class="text-muted">Mangrove Forest:</span>
              <span class="text-warning">Labunusan (75 ha)</span>
            </div>
          </div>
          <a href="<?= e($googleMapsUrl) ?>" target="_blank" rel="noopener noreferrer" class="kb-btn-sand">
            <i class="bi bi-pin-map-fill" aria-hidden="true"></i> Launch Google Maps Navigation
          </a>
        </div>
      </div>
    </div>

    <!-- Payment Methods Information -->
    <div class="mb-4">
      <span class="kb-eyebrow"><i class="bi bi-wallet2 me-1" aria-hidden="true"></i>Official Payment Channels</span>
      <h2 class="h3 mb-2">Settle Your Reservation Fee</h2>
      <p class="text-muted mb-0">Send your minimum reservation fee to any channel below, then keep the reference number for verification.</p>
    </div>

    <div class="row g-4 mb-5">
      <div class="col-lg-4">
        <div class="kb-card p-4 h-100 d-flex flex-column justify-content-between">
          <div>
            <div class="kb-panel-head px-0 pt-0">
              <h3 class="h5 mb-0">GCash</h3>
              <span class="kb-badge kb-badge-info">Instant</span>
            </div>
            <p class="small text-muted mt-3 mb-3">Recommended for fastest reservation hold confirmation.</p>
            <dl class="kb-row-line small mb-0">
              <div class="d-flex justify-content-between gap-3 py-2">
                <dt class="fw-normal text-muted mb-0">Account Name</dt>
                <dd class="fw-semibold mb-0 text-end"><?= e($gcashName) ?></dd>
              </div>
              <div class="d-flex justify-content-between gap-3 py-2">
                <dt class="fw-normal text-muted mb-0">Account Number</dt>
                <dd class="fw-bold mb-0 text-end kb-tabular"><?= e($gcashNumber) ?></dd>
              </div>
            </dl>
          </div>
          <div class="kb-inset small mt-4">
            <i class="bi bi-receipt me-1" aria-hidden="true"></i>
            Screenshot your transaction receipt and reference number for submission.
          </div>
        </div>
      </div>

      <div class="col-lg-4">
        <div class="kb-card p-4 h-100 d-flex flex-column justify-content-between">
          <div>
            <div class="kb-panel-head px-0 pt-0">
              <h3 class="h5 mb-0">Maya</h3>
              <span class="kb-badge kb-badge-success">Digital Wallet</span>
            </div>
            <p class="small text-muted mt-3 mb-3">Seamless mobile transfer from Maya wallet or Maya Bank.</p>
            <dl class="kb-row-line small mb-0">
              <div class="d-flex justify-content-between gap-3 py-2">
                <dt class="fw-normal text-muted mb-0">Account Name</dt>
                <dd class="fw-semibold mb-0 text-end"><?= e($mayaName) ?></dd>
              </div>
              <div class="d-flex justify-content-between gap-3 py-2">
                <dt class="fw-normal text-muted mb-0">Account Number</dt>
                <dd class="fw-bold mb-0 text-end kb-tabular"><?= e($mayaNumber) ?></dd>
              </div>
            </dl>
          </div>
          <div class="kb-inset small mt-4">
            <i class="bi bi-shield-check me-1" aria-hidden="true"></i>
            Save the Maya reference number for verification by our admin desk.
          </div>
        </div>
      </div>

      <div class="col-lg-4">
        <div class="kb-card p-4 h-100 d-flex flex-column justify-content-between">
          <div>
            <div class="kb-panel-head px-0 pt-0">
              <h3 class="h5 mb-0">BDO Bank</h3>
              <span class="kb-badge kb-badge-warning">Bank Transfer</span>
            </div>
            <p class="small text-muted mt-3 mb-3">Online bank transfer via InstaPay / PESONet or over-the-counter.</p>
            <dl class="kb-row-line small mb-0">
              <div class="d-flex justify-content-between gap-3 py-2">
                <dt class="fw-normal text-muted mb-0">Bank</dt>
                <dd class="fw-semibold mb-0 text-end"><?= e($bankName) ?></dd>
              </div>
              <div class="d-flex justify-content-between gap-3 py-2">
                <dt class="fw-normal text-muted mb-0">Account Name</dt>
                <dd class="fw-semibold mb-0 text-end"><?= e($bankAccName) ?></dd>
              </div>
              <div class="d-flex justify-content-between gap-3 py-2">
                <dt class="fw-normal text-muted mb-0">Account Number</dt>
                <dd class="fw-bold mb-0 text-end kb-tabular"><?= e($bankAccNo) ?></dd>
              </div>
            </dl>
          </div>
          <div class="kb-inset small mt-4">
            <i class="bi bi-upload me-1" aria-hidden="true"></i>
            Upload your deposit slip or digital transfer confirmation.
          </div>
        </div>
      </div>
    </div>

    <!-- Safety & FAQ -->
    <div class="row g-4">
      <div class="col-lg-6">
        <div class="kb-card p-4 h-100">
          <div class="kb-eyebrow">Sanctuary Stewardship</div>
          <h2 class="h4 mb-3">Lagoon Safety &amp; House Rules</h2>
          <ol class="small mb-0 ps-3 kb-list-loose text-muted">
            <li class="mb-2"><strong>Mandatory Life Vest Policy:</strong> All guests must wear coast-guard approved life vests during boat transfers and swimming activities.</li>
            <li class="mb-2"><strong>Guest Capacity &amp; Children:</strong> Total guests—<strong>including children below 5 years old</strong>—must not exceed the cottage's certified capacity.</li>
            <li class="mb-2"><strong>Zero Littering:</strong> Kuya Jessie's Floating Houses is committed to marine preservation. All trash must be kept in designated bins aboard the balsa.</li>
            <li class="mb-2"><strong>Payment Terms:</strong> Minimum reservation fee of <?= formatPrice($minResFee) ?> is deductible from final billing. Balance is paid on-site during registration.</li>
            <li><strong>Weather Safety:</strong> In cases of PCG gale warnings or adverse weather, date reschedules are accommodated without penalty.</li>
          </ol>
        </div>
      </div>

      <div class="col-lg-6">
        <div class="kb-card p-4 h-100">
          <div class="kb-eyebrow">Frequently Asked Questions</div>
          <h2 class="h4 mb-3">Reservations &amp; Visits FAQ</h2>
          <div class="mt-3">
            <details class="kb-faq" open>
              <summary>How does the reservation fee work?</summary>
              <div class="kb-faq-body">
                A minimum reservation fee of <strong><?= formatPrice($minResFee) ?></strong> is required to lock in your booking date. This amount is <strong>fully deductible</strong> from your final billing. The remaining balance is settled on-site upon arrival and registration.
              </div>
            </details>
            <details class="kb-faq">
              <summary>Are children below 5 years old counted as guests?</summary>
              <div class="kb-faq-body">
                Yes, for safety and coast-guard boat capacity limits, <strong>all guests including infants and children below 5 years old</strong> must be included in the total guest count.
              </div>
            </details>
            <details class="kb-faq">
              <summary>How do I enroll in the Lifeguard Certification School?</summary>
              <div class="kb-faq-body">
                View upcoming open-water training batches and day-by-day session schedules on our <a href="<?= e(BASE_URL) ?>/public/training.php" class="fw-semibold">Lifeguard Certification School page</a>, create a Trainee account, and submit your enrollment directly online.
              </div>
            </details>
          </div>
        </div>
      </div>
    </div>
  </div>
</section>

<?php require_once __DIR__ . '/../includes/footer.php'; ?>
