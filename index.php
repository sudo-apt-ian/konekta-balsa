<?php
/**
 * ============================================================
 * KUYA JESSIE'S FLOATING HOUSES — Official Homepage
 * ============================================================
 * Premium tropical resort landing page for Kuya Jessie's Floating
 * Houses in Sitio Bulihan, Brgy. Gulod, Calatagan, Batangas.
 *
 * 10 Official Sections:
 *  1. Hero Section – Kuya Jessie's Floating Houses
 *  2. About the Floating Houses
 *  3. Floating Cottage Showcase (Live Database Query)
 *  4. Water Activities
 *  5. Lifeguard Certification School
 *  6. Reservation Process
 *  7. Payment Methods
 *  8. Location and Google Maps
 *  9. Contact Information
 * 10. Footer
 * ============================================================
 */
require_once __DIR__ . '/config/session.php';
require_once __DIR__ . '/config/database.php';
require_once __DIR__ . '/config/constants.php';
require_once __DIR__ . '/includes/functions.php';
require_once __DIR__ . '/includes/auth.php';

$db = db();

// 1. Live statistics from MySQL
$totalCottages   = (int)$db->query("SELECT COUNT(*) FROM cottages WHERE status = 'available'")->fetchColumn();
$totalActivities = (int)$db->query("SELECT COUNT(*) FROM water_activities WHERE is_active = 1")->fetchColumn();

// 2. Active floating cottages from database with amenities
$stmtCottages = $db->query(
    "SELECT c.id, c.name, c.slug, c.location_spot, c.description, c.capacity,
            c.base_price, c.weekend_price, c.day_use_price, c.featured_image,
            (SELECT GROUP_CONCAT(a.name ORDER BY a.id ASC SEPARATOR ' · ')
             FROM cottage_amenities ca
             JOIN amenities a ON a.id = ca.amenity_id
             WHERE ca.cottage_id = c.id) AS amenities_summary
     FROM cottages c
     WHERE c.status = 'available'
     ORDER BY c.sort_order ASC, c.id ASC"
);
$cottages = $stmtCottages->fetchAll();

// 3. Active water activities
$stmtActivities = $db->query(
    "SELECT id, name, slug, description, price, duration_minutes, max_participants, equipment_included, image
     FROM water_activities
     WHERE is_active = 1
     ORDER BY id ASC"
);
$activities = $stmtActivities->fetchAll();

// 4. Guest Testimonials & Star Ratings (with safe fallback if migration not yet applied)
$homeUser = currentUser();
if (($_SERVER['REQUEST_METHOD'] ?? 'GET') === 'POST' && ($_POST['action'] ?? '') === 'submit_review') {
    if (!validateCSRFToken((string)($_POST['csrf_token'] ?? ''))) {
        setFlash('danger', 'Your session expired. Please refresh and try again.');
        header('Location: ' . (BASE_URL ?: '') . '/index.php#testimonials', true, 303);
        exit;
    }

    // Silent honeypot anti-spam trap (bots fill hidden fields; real guests leave it blank)
    if (trim((string)($_POST['website_url'] ?? '')) !== '') {
        setFlash('success', 'Thank you! Your review has been received and is pending verification.');
        header('Location: ' . (BASE_URL ?: '') . '/index.php#testimonials', true, 303);
        exit;
    }

    $lastReviewAt = (int)($_SESSION['_kb_last_review_at'] ?? 0);
    if ((time() - $lastReviewAt) < 60) {
        setFlash('warning', 'Please wait a minute before submitting another review.');
        header('Location: ' . (BASE_URL ?: '') . '/index.php#testimonials', true, 303);
        exit;
    }

    $revName      = trim((string)($_POST['guest_name'] ?? ''));
    $revRating    = (int)($_POST['rating'] ?? 0);
    $revComment   = trim((string)($_POST['comment'] ?? ''));
    $revCottageId = (int)($_POST['cottage_id'] ?? 0);
    $revStayType  = ($_POST['stay_type'] ?? 'overnight') === 'day_use' ? 'Day Tour' : 'Overnight Stay';

    if ($revName === '' && $homeUser) {
        $revName = trim(($homeUser['first_name'] ?? '') . ' ' . ($homeUser['last_name'] ?? ''));
    }
    $revName    = mb_substr($revName, 0, 120);
    $revComment = mb_substr($revComment, 0, 600);

    if ($revName === '' || $revRating < 1 || $revRating > 5 || mb_strlen($revComment) < 10) {
        setFlash('danger', 'Please provide your name, a star rating (1–5), and a short review (at least 10 characters).');
        header('Location: ' . (BASE_URL ?: '') . '/index.php#testimonials', true, 303);
        exit;
    }

    $matchedCottageName = '';
    $validCottageId     = null;
    foreach ($cottages as $c) {
        if ((int)$c['id'] === $revCottageId) {
            $validCottageId     = $revCottageId;
            $matchedCottageName = (string)$c['name'];
            break;
        }
    }
    $stayLabel = $matchedCottageName !== '' ? ($revStayType . ' · ' . $matchedCottageName) : $revStayType;

    try {
        // Hold new guest submissions for admin approval (is_approved = 0) to prevent review spam
        $stmtRevIns = $db->prepare(
            'INSERT INTO guest_reviews (user_id, cottage_id, guest_name, stay_label, rating, comment, is_approved)
             VALUES (?, ?, ?, ?, ?, ?, 0)'
        );
        $stmtRevIns->execute([
            $homeUser ? (int)$homeUser['id'] : null,
            $validCottageId,
            $revName,
            $stayLabel,
            $revRating,
            $revComment,
        ]);
        $newReviewId = (int)$db->lastInsertId();
        $_SESSION['_kb_last_review_at'] = time();

        // Notify Admin to moderate the newly submitted review
        try {
            $adminIds = $db->query("SELECT id FROM users WHERE role = 'admin' AND is_active = 1")->fetchAll(PDO::FETCH_COLUMN);
            foreach ($adminIds as $aid) {
                createNotification(
                    (int)$aid,
                    NOTIF_SYSTEM,
                    'New Guest Review Pending Approval (' . $revRating . '★)',
                    $revName . ' submitted a ' . $revRating . '-star review (' . $stayLabel . '). Approve or hide it in Guest Reviews.',
                    BASE_URL . '/admin/reviews.php?status=hidden'
                );
            }
            if ($homeUser) {
                logActivity((int)$homeUser['id'], 'guest_submit_review', 'guest_reviews', $newReviewId, null, ['rating' => $revRating]);
            }
        } catch (Throwable $notifyErr) {
            error_log('Review admin notification failed: ' . $notifyErr->getMessage());
        }

        setFlash('success', 'Thank you for sharing your ' . $revRating . '-star review! It has been queued for quick admin verification before publishing.');
    } catch (Throwable $e) {
        error_log('Guest review insert failed: ' . $e->getMessage());
        setFlash('danger', 'Could not save your review right now. Please try again later.');
    }
    header('Location: ' . (BASE_URL ?: '') . '/index.php#testimonials', true, 303);
    exit;
}

$reviews       = [];
$reviewCount   = 0;
$averageRating = 0.0;
try {
    $revStats = $db->query(
        'SELECT COUNT(*) AS cnt, COALESCE(AVG(rating), 0) AS avg_rating
         FROM guest_reviews
         WHERE is_approved = 1'
    )->fetch();
    $reviewCount   = (int)($revStats['cnt'] ?? 0);
    $averageRating = round((float)($revStats['avg_rating'] ?? 0), 1);

    $reviews = $db->query(
        'SELECT r.id, r.cottage_id, r.guest_name, r.stay_label, r.rating, r.comment, r.created_at
         FROM guest_reviews r
         WHERE r.is_approved = 1
         ORDER BY r.created_at DESC, r.id DESC
         LIMIT 6'
    )->fetchAll();

    // Ensure every cottage named in a displayed review exists in the active fleet
    // shown on "View All Cottages & Rates"; fall back cleanly if a cottage is unavailable.
    $availableCottageNames = array_map(static fn($c) => (string)$c['name'], $cottages);
    $fallbackPool          = array_values(array_intersect(
        ['Balyena', 'Bluestar', 'Kulapo', 'Dalagang Bukid'],
        $availableCottageNames
    ));
    if (empty($fallbackPool)) {
        $fallbackPool = $availableCottageNames ?: ['Balyena', 'Bluestar', 'Kulapo', 'Dalagang Bukid'];
    }
    $fbIdx = 0;
    foreach ($reviews as &$revItem) {
        $label = (string)($revItem['stay_label'] ?? '');
        if (str_contains($label, '·')) {
            [$stayPart, $cotPart] = array_map('trim', explode('·', $label, 2));
            if ($cotPart !== '' && !in_array($cotPart, $availableCottageNames, true)) {
                $replacement = $fallbackPool[$fbIdx % count($fallbackPool)];
                $fbIdx++;
                $revItem['stay_label'] = $stayPart . ' · ' . $replacement;
            }
        }
    }
    unset($revItem);
} catch (Throwable $e) {
    // Table not migrated yet — degrade gracefully without breaking homepage
    $reviews = [];
}

// 4b. Active Lifeguard Certification programs & open batch count for Homepage Section
$trainingPrograms = [];
$openBatchCount   = 0;
try {
    $trainingPrograms = $db->query(
        'SELECT id, title, description, duration_weeks, fee, certification_type, max_capacity
         FROM training_programs
         WHERE is_active = 1
         ORDER BY id ASC
         LIMIT 3'
    )->fetchAll();
    $openBatchCount = (int)$db->query(
        "SELECT COUNT(*) FROM training_schedules WHERE status IN ('upcoming', 'ongoing')"
    )->fetchColumn();
} catch (Throwable $e) {
    $trainingPrograms = [];
}

// Business & policy settings
$siteName           = getSetting('site_name', "Kuya Jessie's Floating Houses");
$siteAddress        = getSetting('site_address', 'Sitio Bulihan, Brgy. Gulod, Calatagan, Batangas 4215, Philippines');
$sitePhone          = getSetting('site_phone', '0949 323 3940');
$sitePhoneSecondary = getSetting('site_phone_secondary', '0956 886 3232');
$siteEmail          = getSetting('site_email', 'reservations@kuyajessiefloatinghouses.ph');
$googleMapsUrl      = getSetting('google_maps_url', 'https://maps.app.goo.gl/chSz7puER567gU2k7');
$minResFee          = (float)getSetting('min_reservation_fee', '2000.00');
$checkInTime        = getSetting('check_in_time', '14:00');
$checkOutTime       = getSetting('check_out_time', '12:00');
$dayStart           = getSetting('day_use_start_time', '08:00');
$dayEnd             = getSetting('day_use_end_time', '17:00');

// Official Payment Account Details (normalize legacy abbreviated GCash name)
$gcashName   = getSetting('gcash_account_name', 'Jesiderio Fronda Delos Reyes');
if (strcasecmp(trim($gcashName), 'JESIDERIO D') === 0 || trim($gcashName) === '') {
    $gcashName = 'Jesiderio Fronda Delos Reyes';
}
$gcashNumber = getSetting('gcash_account_number', '0949 323 3940');
$mayaName    = getSetting('maya_account_name', 'Jesiderio Fronda Delos Reyes');
$mayaNumber  = getSetting('maya_account_number', '0949 323 3940');
$bankName    = getSetting('bank_name', 'BDO Bank');
$bankAccName = getSetting('bank_account_name', 'Jesiderio Fronda Delos Reyes');
if (strcasecmp(trim($bankAccName), 'JESIDERIO FRONDA DELOS REYES') === 0) {
    $bankAccName = 'Jesiderio Fronda Delos Reyes';
}
$bankAccNo   = getSetting('bank_account_number', '011820038414');

$defaultCheckIn  = date('Y-m-d', strtotime('+2 days'));
$defaultCheckOut = date('Y-m-d', strtotime('+3 days'));

$pageTitle = $siteName . ' — Calatagan, Batangas';
require_once __DIR__ . '/includes/header.php';
?>


<!-- ═══════════════════════════════════════════════════════════════
     SECTION 1: HERO SECTION – KUYA JESSIE'S FLOATING HOUSES
     ═══════════════════════════════════════════════════════════════ -->
<section id="top" class="kb-hero">
  <div class="container">
    <div class="row align-items-center g-5">
      <div class="col-lg-7">
        <div class="kb-hero-pill mb-3">
          <i class="bi bi-geo-alt-fill" aria-hidden="true"></i> Calatagan, Batangas &middot; Sitio Bulihan
        </div>
        <h1 class="kb-hero-title mb-3">
          Kuya Jessie's Floating Houses
        </h1>
        <p class="kb-hero-lede mb-4">
          Experience genuine Batangas coastal living aboard hand-crafted bamboo floating houses anchored in calm sanctuary waters. Relax, swim, explore 75 hectares of mangroves, and discover marine wonders with your family.
        </p>

        <div class="d-flex flex-wrap gap-3 align-items-center mb-4">
          <a href="#showcase" class="kb-btn-sand kb-btn-lg">
            <i class="bi bi-calendar-check" aria-hidden="true"></i> Book a Floating House
          </a>
          <a href="<?= e($googleMapsUrl) ?>" target="_blank" rel="noopener noreferrer" class="btn btn-outline-light btn-lg">
            <i class="bi bi-geo-alt-fill" aria-hidden="true"></i> Get Directions
            <span class="visually-hidden">(opens in a new tab)</span>
          </a>
        </div>

        <div class="d-flex flex-wrap gap-4 pt-3 kb-hero-meta small">
          <div><i class="bi bi-shield-check kb-text-sand me-1" aria-hidden="true"></i> Minimum <?= formatPrice($minResFee) ?> reservation fee</div>
          <div><i class="bi bi-check2-circle kb-text-sand me-1" aria-hidden="true"></i> Deductible from final bill</div>
          <div><i class="bi bi-cash-coin kb-text-sand me-1" aria-hidden="true"></i> Full payment on-site</div>
        </div>
      </div>

      <!-- Quick Availability & Reservation Bar -->
      <div class="col-lg-5">
        <div class="kb-booking-card">
          <div class="d-flex align-items-center gap-2 mb-2">
            <span class="kb-badge kb-badge-info">Reserve Online</span>
            <span class="small text-muted">Admin confirmed</span>
          </div>
          <h2 class="h4 mb-3">
            Check Floating Cottage Dates
          </h2>

          <form action="<?= e(BASE_URL) ?>/guest/cottages.php" method="GET">
            <div class="mb-3">
              <label for="home-cottage" class="form-label small fw-semibold text-muted mb-1">Select Floating House</label>
              <select id="home-cottage" name="cottage_id" class="form-select form-select-lg" required>
                <option value="">Choose an available cottage</option>
                <?php foreach ($cottages as $c): ?>
                  <option value="<?= (int)$c['id'] ?>">
                    <?= e($c['name']) ?> (up to <?= (int)$c['capacity'] ?> guests)
                  </option>
                <?php endforeach; ?>
              </select>
            </div>

            <div class="row g-2 mb-3">
              <div class="col-6">
                <label for="home-checkin" class="form-label small fw-semibold text-muted mb-1">Check-in Date</label>
                <input id="home-checkin" type="date" name="check_in" class="form-control" value="<?= e($defaultCheckIn) ?>" min="<?= date('Y-m-d') ?>" required />
              </div>
              <div class="col-6">
                <label for="home-booking-type" class="form-label small fw-semibold text-muted mb-1">Booking Type</label>
                <select id="home-booking-type" name="booking_type" class="form-select">
                  <option value="overnight">Overnight Stay</option>
                  <option value="day_use">Day Tour Only</option>
                </select>
              </div>
            </div>

            <div class="mb-3">
              <label for="home-guests" class="form-label small fw-semibold text-muted mb-1">
                Number of Guests <span class="fw-normal">(including children below 5)</span>
              </label>
              <input id="home-guests" type="number" name="guests" class="form-control" value="4" min="1" max="20" required />
            </div>

            <button type="submit" class="btn btn-primary w-100 py-3 fs-6">
              <i class="bi bi-arrow-right-circle me-1" aria-hidden="true"></i> Proceed to Reservation Form
            </button>
          </form>

          <div class="small text-muted text-center mt-3">
            <i class="bi bi-clock me-1" aria-hidden="true"></i> Check-in <?= e($checkInTime) ?> &middot; Check-out <?= e($checkOutTime) ?>
          </div>
        </div>
      </div>
    </div>

    <!-- ── Interactive Real Photo Carousel ── -->
    <div class="row mt-5 pt-3">
      <div class="col-12">
        <div class="d-flex flex-wrap justify-content-between align-items-end mb-3 gap-2">
          <div>
            <span class="kb-hero-pill mb-2"><i class="bi bi-camera-fill" aria-hidden="true"></i> Authentic Photo Gallery</span>
            <h2 class="h3 mb-1">
              Life Aboard Kuya Jessie's Floating Houses
            </h2>
            <p class="small text-white-50 mb-0">
              Actual photos from our mooring fleet, two-story bamboo balsas, and crystal-clear sanctuary lagoon in Sitio Bulihan, Calatagan.
            </p>
          </div>
          <div class="d-flex align-items-center gap-2">
            <span class="small text-white-50 d-none d-md-inline">8 authentic photos</span>
            <div class="btn-group" role="group" aria-label="Photo slideshow controls">
              <button class="btn btn-sm btn-outline-light kb-tap px-2" type="button" data-bs-target="#kjHomeCarousel" data-bs-slide="prev" aria-label="Previous photo">
                <i class="bi bi-chevron-left" aria-hidden="true"></i>
              </button>
              <button class="btn btn-sm btn-outline-light kb-tap px-2" type="button" data-bs-target="#kjHomeCarousel" data-bs-slide="next" aria-label="Next photo">
                <i class="bi bi-chevron-right" aria-hidden="true"></i>
              </button>
              <button class="btn btn-sm btn-outline-light kb-tap px-2" type="button" id="kjCarouselToggle" aria-controls="kjHomeCarousel">
                <i class="bi bi-play-fill" aria-hidden="true"></i>
                <span class="visually-hidden">Play photo slideshow</span>
              </button>
            </div>
          </div>
        </div>

        <!-- Carousel -->
        <div id="kjHomeCarousel" class="carousel slide carousel-fade kb-carousel" data-bs-interval="4500"
             role="region" aria-roledescription="carousel" aria-label="Photo gallery of Kuya Jessie's floating houses">
          <!-- Indicators -->
          <div class="carousel-indicators mb-3">
            <button type="button" data-bs-target="#kjHomeCarousel" data-bs-slide-to="0" class="active" aria-current="true" aria-label="Photo 1 of 8"></button>
            <button type="button" data-bs-target="#kjHomeCarousel" data-bs-slide-to="1" aria-label="Photo 2 of 8"></button>
            <button type="button" data-bs-target="#kjHomeCarousel" data-bs-slide-to="2" aria-label="Photo 3 of 8"></button>
            <button type="button" data-bs-target="#kjHomeCarousel" data-bs-slide-to="3" aria-label="Photo 4 of 8"></button>
            <button type="button" data-bs-target="#kjHomeCarousel" data-bs-slide-to="4" aria-label="Photo 5 of 8"></button>
            <button type="button" data-bs-target="#kjHomeCarousel" data-bs-slide-to="5" aria-label="Photo 6 of 8"></button>
            <button type="button" data-bs-target="#kjHomeCarousel" data-bs-slide-to="6" aria-label="Photo 7 of 8"></button>
            <button type="button" data-bs-target="#kjHomeCarousel" data-bs-slide-to="7" aria-label="Photo 8 of 8"></button>
          </div>

          <!-- Slides -->
          <div class="carousel-inner">
            <!-- Slide 1: Real Kayak Fleet -->
            <div class="carousel-item active kj-carousel-item">
              <img src="<?= e(ASSETS_URL) ?>/img/carousel/real-kayak-fleet.jpg" class="d-block w-100 h-100 object-fit-cover" alt="Guests in outrigger kayaks with official Kuya Jessie life vests" />
              <div class="carousel-caption kj-carousel-caption">
                <span class="kb-badge kb-badge-warning mb-2">Mooring Fleet &amp; Kayaks</span>
                <h3 class="h4 mb-1">Kuya Jessie's Outrigger Kayaks &amp; Floating Balsa Fleet</h3>
                <p class="small text-white-50 mb-0">Guests enjoying calm shallow lagoon waters with official Kuya Jessie life vests and outrigger kayaks docked at our floating house.</p>
              </div>
            </div>

            <!-- Slide 2: Mangrove Kayaking -->
            <div class="carousel-item kj-carousel-item">
              <img src="<?= e(ASSETS_URL) ?>/img/carousel/real-mangrove-kayak.jpg" class="d-block w-100 h-100 object-fit-cover" alt="Kayaking through the Labunusan mangrove forest river" />
              <div class="carousel-caption kj-carousel-caption">
                <span class="kb-badge kb-badge-warning mb-2">Mangrove Exploration</span>
                <h3 class="h4 mb-1">75-Hectare Labunusan Mangrove Kayak Trail</h3>
                <p class="small text-white-50 mb-0">Serene kayaking through lush mangrove canopies, tidal waterways, and protected conservation channels.</p>
              </div>
            </div>

            <!-- Slide 3: Lifeguard Patrollers -->
            <div class="carousel-item kj-carousel-item">
              <img src="<?= e(ASSETS_URL) ?>/img/carousel/real-lifeguard-patrollers.jpg" class="d-block w-100 h-100 object-fit-cover" alt="Lifeguards reviewing marine life species identification guide" />
              <div class="carousel-caption kj-carousel-caption">
                <span class="kb-badge kb-badge-warning mb-2">Safety &amp; Conservation</span>
                <h3 class="h4 mb-1">Calatagan Reef Patrollers Volunteers</h3>
                <p class="small text-white-50 mb-0">Philippine Life Saving certified patrollers studying marine species identification and maintaining safety across the lagoon.</p>
              </div>
            </div>

            <!-- Slide 5: Scuba Diving -->
            <div class="carousel-item kj-carousel-item">
              <img src="<?= e(ASSETS_URL) ?>/img/carousel/real-reef-scuba.jpg" class="d-block w-100 h-100 object-fit-cover" alt="Scuba diving over coral reef sanctuary" />
              <div class="carousel-caption kj-carousel-caption">
                <span class="kb-badge kb-badge-warning mb-2">Coral Sanctuary</span>
                <h3 class="h4 mb-1">Scuba Diving &amp; Coral Garden Surveys</h3>
                <p class="small text-white-50 mb-0">Surveys of thriving coral reef structures and rich aquatic communities within the Sitio Bulihan marine protected area.</p>
              </div>
            </div>

            <!-- Slide 6: Clownfish & Anemone -->
            <div class="carousel-item kj-carousel-item">
              <img src="<?= e(ASSETS_URL) ?>/img/carousel/real-clownfish-anemone.jpg" class="d-block w-100 h-100 object-fit-cover" alt="Clownfish swimming in sea anemone" />
              <div class="carousel-caption kj-carousel-caption">
                <span class="kb-badge kb-badge-warning mb-2">Marine Biodiversity</span>
                <h3 class="h4 mb-1">Vibrant Sea Anemones &amp; Clownfish Colonies</h3>
                <p class="small text-white-50 mb-0">Flourishing clownfish colonies nesting in sea anemones across the Labunusan coral garden shallows.</p>
              </div>
            </div>

            <!-- Slide 6: Snorkeling Coral Reef -->
            <div class="carousel-item kj-carousel-item">
              <img src="<?= e(ASSETS_URL) ?>/img/carousel/real-coral-reef-fish.jpg" class="d-block w-100 h-100 object-fit-cover" alt="Yellow cornetfish and schools of reef fish" />
              <div class="carousel-caption kj-carousel-caption">
                <span class="kb-badge kb-badge-warning mb-2">Sanctuary Snorkeling</span>
                <h3 class="h4 mb-1">Snorkeling Shallow Reefs &amp; Cornetfish Habitats</h3>
                <p class="small text-white-50 mb-0">Up-close encounters with schools of colorful tropical fish and trumpetfish over pristine reef flats.</p>
              </div>
            </div>

            <!-- Slide 7: Marine Research Field Prep -->
            <div class="carousel-item kj-carousel-item">
              <img src="<?= e(ASSETS_URL) ?>/img/carousel/real-research-field-prep.jpg" class="d-block w-100 h-100 object-fit-cover" alt="Marine researchers preparing waterproof species identification slates and survey gear at Kuya Jessie's base" />
              <div class="carousel-caption kj-carousel-caption">
                <span class="kb-badge kb-badge-warning mb-2">Floating Classroom &amp; Research</span>
                <h3 class="h4 mb-1">University Marine Survey &amp; Field Prep</h3>
                <p class="small text-white-50 mb-0">Visiting researchers and academic teams preparing waterproof species identification guides and coastal survey equipment at our docking base.</p>
              </div>
            </div>

            <!-- Slide 8: Coastal Survey Onboard Briefing -->
            <div class="carousel-item kj-carousel-item">
              <img src="<?= e(ASSETS_URL) ?>/img/carousel/real-coastal-survey-briefing.jpg" class="d-block w-100 h-100 object-fit-cover" alt="Citizen science coastal survey and invertebrate field briefing onboard a floating balsa" />
              <div class="carousel-caption kj-carousel-caption">
                <span class="kb-badge kb-badge-warning mb-2">Citizen Science Onboard</span>
                <h3 class="h4 mb-1">Coastal Survey &amp; Invertebrate Field Briefing</h3>
                <p class="small text-white-50 mb-0">Hands-on marine biodiversity orientation and citizen science field discussions conducted directly aboard Kuya Jessie's floating houses.</p>
              </div>
            </div>
          </div>

          <!-- Controls -->
          <button class="carousel-control-prev" type="button" data-bs-target="#kjHomeCarousel" data-bs-slide="prev" aria-label="Previous slide">
            <span class="carousel-control-prev-icon" aria-hidden="true"></span>
          </button>
          <button class="carousel-control-next" type="button" data-bs-target="#kjHomeCarousel" data-bs-slide="next" aria-label="Next slide">
            <span class="carousel-control-next-icon" aria-hidden="true"></span>
          </button>
        </div>

        <!-- Thumbnail Navigation Strip -->
        <div class="row g-2 mt-2 d-none d-md-flex" role="group" aria-label="Choose a photo">
          <div class="col">
            <button type="button" class="kj-carousel-thumb" data-target-slide="0"
                    aria-label="Show photo 1: Outrigger kayaks and balsa fleet" aria-current="true">
              <img src="<?= e(ASSETS_URL) ?>/img/carousel/real-kayak-fleet.jpg" alt="" />
            </button>
          </div>
          <div class="col">
            <button type="button" class="kj-carousel-thumb" data-target-slide="1"
                    aria-label="Show photo 2: Mangrove kayak trail" aria-current="false">
              <img src="<?= e(ASSETS_URL) ?>/img/carousel/real-mangrove-kayak.jpg" alt="" />
            </button>
          </div>
          <div class="col">
            <button type="button" class="kj-carousel-thumb" data-target-slide="2"
                    aria-label="Show photo 3: Lifeguard reef patrollers" aria-current="false">
              <img src="<?= e(ASSETS_URL) ?>/img/carousel/real-lifeguard-patrollers.jpg" alt="" />
            </button>
          </div>
          <div class="col">
            <button type="button" class="kj-carousel-thumb" data-target-slide="3"
                    aria-label="Show photo 4: Scuba diving over reef sanctuary" aria-current="false">
              <img src="<?= e(ASSETS_URL) ?>/img/carousel/real-reef-scuba.jpg" alt="" />
            </button>
          </div>
          <div class="col">
            <button type="button" class="kj-carousel-thumb" data-target-slide="4"
                    aria-label="Show photo 5: Clownfish and sea anemones" aria-current="false">
              <img src="<?= e(ASSETS_URL) ?>/img/carousel/real-clownfish-anemone.jpg" alt="" />
            </button>
          </div>
          <div class="col">
            <button type="button" class="kj-carousel-thumb" data-target-slide="5"
                    aria-label="Show photo 6: Snorkeling coral reefs" aria-current="false">
              <img src="<?= e(ASSETS_URL) ?>/img/carousel/real-coral-reef-fish.jpg" alt="" />
            </button>
          </div>
          <div class="col">
            <button type="button" class="kj-carousel-thumb" data-target-slide="6"
                    aria-label="Show photo 7: University marine survey field prep" aria-current="false">
              <img src="<?= e(ASSETS_URL) ?>/img/carousel/real-research-field-prep.jpg" alt="" />
            </button>
          </div>
          <div class="col">
            <button type="button" class="kj-carousel-thumb" data-target-slide="7"
                    aria-label="Show photo 8: Coastal survey onboard briefing" aria-current="false">
              <img src="<?= e(ASSETS_URL) ?>/img/carousel/real-coastal-survey-briefing.jpg" alt="" />
            </button>
          </div>
        </div>
      </div>
    </div>
  </div>
</section>

<!-- ═══════════════════════════════════════════════════════════════
     SECTION 2: ABOUT THE FLOATING HOUSES
     ═══════════════════════════════════════════════════════════════ -->
<section class="kb-band kb-band--sand">
  <div class="container">
    <div class="row align-items-center g-5">
      <div class="col-lg-6">
        <span class="kb-eyebrow"><i class="bi bi-house-heart me-1" aria-hidden="true"></i>Our Coastal Heritage</span>
        <h2 class="mb-3">
          Authentic Batangas Floating Hospitality
        </h2>
        <p class="mb-3 text-secondary">
          Nestled along the pristine mangrove lagoon of <strong>Sitio Bulihan, Brgy. Gulod, Calatagan, Batangas</strong>, <strong>Kuya Jessie's Floating Houses</strong> offers a peaceful refuge away from crowded resort beaches.
        </p>
        <p class="mb-4 text-secondary">
          Each floating cottage ("balsa") is carefully engineered from local bamboo and durable pontoons, designed for optimal buoyancy and natural sea-breeze ventilation. Whether you're relaxing on an overwater hammock, grilling fresh seafood with family, or plunging into crystal-clear lagoon waters, Kuya Jessie and his warm team ensure safety, comfort, and memorable coastal moments.
        </p>

        <div class="row g-3 pt-2">
          <div class="col-sm-6">
            <div class="d-flex align-items-center gap-3 p-3 kb-card">
              <div class="kj-feature-icon"><i class="bi bi-water" aria-hidden="true"></i></div>
              <div>
                <h3 class="h6 mb-0 fw-bold">Calm Coral Lagoon</h3>
                <span class="small text-muted">Protected shallow channels</span>
              </div>
            </div>
          </div>
          <div class="col-sm-6">
            <div class="d-flex align-items-center gap-3 p-3 kb-card">
              <div class="kj-feature-icon"><i class="bi bi-life-preserver" aria-hidden="true"></i></div>
              <div>
                <h3 class="h6 mb-0 fw-bold">Water Safety First</h3>
                <span class="small text-muted">PCG life vests for all ages</span>
              </div>
            </div>
          </div>
        </div>
      </div>

      <div class="col-lg-6">
        <div class="p-4 p-md-5 kb-panel-ink">
          <span class="kb-eyebrow kb-eyebrow-sand mb-2">Why Guests Choose Kuya Jessie</span>
          <h3 class="h3 mb-4">A Truly Unique Sanctuary Experience</h3>

          <div class="d-flex gap-3 mb-4">
            <i class="bi bi-shield-check kb-text-sand fs-3" aria-hidden="true"></i>
            <div>
              <h4 class="h6 mb-1 fw-bold">Registered &amp; Safety Inspected</h4>
              <p class="small text-white-50 mb-0">Strict compliance with local maritime safety standards, regular pontoon re-lashing, and coast-guard certified safety equipment.</p>
            </div>
          </div>

          <div class="d-flex gap-3 mb-4">
            <i class="bi bi-tree kb-text-sand fs-3" aria-hidden="true"></i>
            <div>
              <h4 class="h6 mb-1 fw-bold">75-Hectare Mangrove Lagoon</h4>
              <p class="small text-white-50 mb-0">Direct mooring along Sitio Bulihan's calm mangrove channels, ideal for relaxed family stays, swimming, and guided kayak tours.</p>
            </div>
          </div>

          <div class="d-flex gap-3">
            <i class="bi bi-coin kb-text-sand fs-3" aria-hidden="true"></i>
            <div>
              <h4 class="h6 mb-1 fw-bold">Transparent &amp; Fair Pricing</h4>
              <p class="small text-white-50 mb-0">Only a <?= formatPrice($minResFee) ?> deductible reservation fee required; no hidden resort fees. Balance paid on-site during registration.</p>
            </div>
          </div>
        </div>
      </div>
    </div>
  </div>
</section>

<!-- ═══════════════════════════════════════════════════════════════
     SECTION 3: FLOATING COTTAGE SHOWCASE
     ═══════════════════════════════════════════════════════════════ -->
<section id="showcase" class="kb-band kb-band--white">
  <div class="container">
    <div class="d-flex flex-wrap justify-content-between align-items-end mb-4 gap-2">
      <div>
        <span class="kb-eyebrow"><i class="bi bi-houses me-1" aria-hidden="true"></i>Official Mooring Fleet</span>
        <h2 class="mb-0">Available Floating Houses</h2>
      </div>
      <a href="<?= e(BASE_URL) ?>/public/cottages.php" class="btn btn-outline-primary fw-semibold">
        View All Cottages &amp; Rates <i class="bi bi-arrow-right" aria-hidden="true"></i>
      </a>
    </div>

    <?php if (empty($cottages)): ?>
      <div class="kb-empty">
        <span class="kb-empty-icon"><i class="bi bi-house-slash" aria-hidden="true"></i></span>
        <h3 class="kb-empty-title mb-1">No floating houses are listed right now</h3>
        <p class="kb-empty-hint mb-3">The fleet is being updated for the season. Call us and we will confirm an available balsa for your dates.</p>
        <a href="tel:<?= e(preg_replace('/\s+/', '', $sitePhone)) ?>" class="kb-btn-outline">Call <?= e($sitePhone) ?></a>
      </div>
    <?php endif; ?>

    <div class="row g-4">
      <?php foreach ($cottages as $cottage): ?>
        <div class="col-lg-4 col-md-6">
          <div class="kj-card h-100 d-flex flex-column overflow-hidden">
            <div class="position-relative kj-card-media">
              <img src="<?= e(cottageImageUrl($cottage['featured_image'])) ?>"
                   alt="<?= e($cottage['name']) ?>"
                   class="w-100 h-100 object-fit-cover" />
              <div class="position-absolute top-0 start-0 m-3">
                <span class="badge bg-dark bg-opacity-75 py-2 px-3 fw-semibold">
                  <i class="bi bi-people me-1" aria-hidden="true"></i> Up to <?= (int)$cottage['capacity'] ?> guests
                </span>
              </div>
              <div class="position-absolute bottom-0 end-0 m-3">
                <span class="kb-badge kb-badge-warning py-2 px-3 kb-tabular">
                  Daytour ₱<?= number_format((float)($cottage['day_use_price'] ?: 8500), 0) ?>+ &middot; Overnight ₱<?= number_format((float)$cottage['base_price'], 0) ?>+
                </span>
              </div>
            </div>

            <div class="p-4 d-flex flex-column justify-content-between flex-grow-1">
              <div>
                <div class="small text-muted mb-1">
                  <i class="bi bi-geo-alt me-1" aria-hidden="true"></i><?= e($cottage['location_spot'] ?? 'Labunusan Sandbar — Docking Area') ?>
                </div>
                <h3 class="h5 mb-2">
                  <?= e($cottage['name']) ?>
                </h3>
                <p class="small text-muted mb-3">
                  <?= e(getCottageShortDescription($cottage)) ?>
                </p>

                <!-- Key Highlights -->
                <div class="d-flex flex-wrap gap-2 mb-3">
                  <span class="badge bg-light text-secondary border fw-normal py-1 px-2">
                    <i class="bi bi-people me-1 text-primary"></i>Up to <?= (int)$cottage['capacity'] ?> Pax
                  </span>
                  <span class="badge bg-light text-secondary border fw-normal py-1 px-2">
                    <i class="bi bi-water me-1 text-info"></i>2 Kayaks Included
                  </span>
                  <span class="badge bg-light text-secondary border fw-normal py-1 px-2">
                    <i class="bi bi-sun me-1 text-warning"></i>Solar Powered
                  </span>
                  <span class="badge bg-light text-secondary border fw-normal py-1 px-2">
                    <i class="bi bi-compass me-1 text-success"></i>4 Island Tours
                  </span>
                </div>

                <!-- Starting Rates Summary -->
                <div class="p-2 px-3 bg-light rounded border small mb-2 d-flex justify-content-between align-items-center">
                  <div>
                    <span class="text-muted d-block" style="font-size: 0.75rem;">Daytour (7AM–5PM)</span>
                    <strong class="text-primary fs-6">₱<?= number_format((float)($cottage['day_use_price'] ?: 8500), 0) ?></strong>
                    <span class="text-muted" style="font-size: 0.75rem;">/ ≤10 pax</span>
                  </div>
                  <div class="vr my-1"></div>
                  <div>
                    <span class="text-muted d-block" style="font-size: 0.75rem;">Overnight (2PM–12PM)</span>
                    <strong class="text-dark fs-6">₱<?= number_format((float)$cottage['base_price'], 0) ?></strong>
                    <span class="text-muted" style="font-size: 0.75rem;">/ ≤10 pax</span>
                  </div>
                </div>
              </div>

              <div class="pt-3 border-top d-flex gap-2 kj-card-actions">
                <a href="<?= e(BASE_URL) ?>/public/cottage.php?slug=<?= e($cottage['slug']) ?>" class="btn btn-outline-secondary flex-grow-1">
                  Details
                </a>
                <a href="<?= e(BASE_URL) ?>/guest/cottages.php?cottage_id=<?= (int)$cottage['id'] ?>" class="btn btn-primary flex-grow-1 fw-bold">
                  Book Now
                </a>
              </div>
            </div>
          </div>
        </div>
      <?php endforeach; ?>
    </div>
  </div>
</section>

<!-- ═══════════════════════════════════════════════════════════════
     SECTION 4: WATER ACTIVITIES
     ═══════════════════════════════════════════════════════════════ -->
<section id="activities" class="kb-band kb-band--sand">
  <div class="container">
    <div class="d-flex flex-wrap justify-content-between align-items-end mb-4 gap-2">
      <div>
        <span class="kb-eyebrow"><i class="bi bi-water me-1" aria-hidden="true"></i>Lagoon Adventures</span>
        <h2 class="mb-0">Guided Water Activities</h2>
      </div>
      <a href="<?= e(BASE_URL) ?>/public/activities.php" class="btn btn-outline-secondary fw-semibold">
        Explore Activities &rarr;
      </a>
    </div>

    <?php if (empty($activities)): ?>
      <div class="kb-empty">
        <span class="kb-empty-icon"><i class="bi bi-water" aria-hidden="true"></i></span>
        <h3 class="kb-empty-title mb-1">No water activities are scheduled</h3>
        <p class="kb-empty-hint mb-3">Activity schedules change with the tide and season. Call us for what is running during your stay.</p>
        <a href="tel:<?= e(preg_replace('/\s+/', '', $sitePhone)) ?>" class="kb-btn-outline">Call <?= e($sitePhone) ?></a>
      </div>
    <?php endif; ?>

    <div class="row g-4 justify-content-center">
      <?php
      $actCount = count($activities);
      foreach ($activities as $actIdx => $act):
        $isOrphanLast = ($actIdx === $actCount - 1) && ($actCount % 3 === 1);
      ?>
        <div class="<?= $isOrphanLast ? 'col-12' : 'col-md-6 col-lg-4' ?>">
          <?php if ($isOrphanLast): ?>
            <div class="kj-card p-4 h-100 d-flex flex-column flex-md-row align-items-md-center justify-content-md-between gap-4">
              <div class="flex-grow-1">
                <div class="d-flex flex-wrap align-items-center gap-2 mb-2">
                  <span class="kb-badge kb-badge-info kb-tabular"><?= (int)$act['duration_minutes'] ?> mins</span>
                  <?php if ((float)$act['price'] <= 0): ?>
                    <span class="kb-badge kb-badge-success"><i class="bi bi-gift-fill me-1" aria-hidden="true"></i>FREE</span>
                  <?php else: ?>
                    <span class="fw-bold fs-5 kb-tabular"><?= formatPrice($act['price']) ?></span>
                  <?php endif; ?>
                </div>
                <h3 class="h5 mb-2"><?= e($act['name']) ?></h3>
                <p class="small text-muted mb-0"><?= e($act['description']) ?></p>
              </div>
              <div class="pt-3 pt-md-0 ps-md-4 border-top border-md-top-0 kb-orphan-meta small text-muted flex-shrink-0">
                <div class="mb-1"><i class="bi bi-people me-1" aria-hidden="true"></i>Max <?= (int)$act['max_participants'] ?> participants</div>
                <div><i class="bi bi-shield-check me-1 text-success" aria-hidden="true"></i><?= e($act['equipment_included']) ?></div>
              </div>
            </div>
          <?php else: ?>
            <div class="kj-card p-4 h-100 d-flex flex-column justify-content-between">
              <div>
                <div class="d-flex justify-content-between align-items-start mb-2">
                  <span class="kb-badge kb-badge-info kb-tabular"><?= (int)$act['duration_minutes'] ?> mins</span>
                  <?php if ((float)$act['price'] <= 0): ?>
                    <span class="kb-badge kb-badge-success"><i class="bi bi-gift-fill me-1" aria-hidden="true"></i>FREE</span>
                  <?php else: ?>
                    <span class="fw-bold fs-5 kb-tabular"><?= formatPrice($act['price']) ?></span>
                  <?php endif; ?>
                </div>
                <h3 class="h5 mb-2"><?= e($act['name']) ?></h3>
                <p class="small text-muted mb-3"><?= e($act['description']) ?></p>
              </div>
              <div class="pt-3 border-top small text-muted">
                <div><i class="bi bi-people me-1" aria-hidden="true"></i>Max <?= (int)$act['max_participants'] ?> participants</div>
                <div><i class="bi bi-shield-check me-1 text-success" aria-hidden="true"></i><?= e($act['equipment_included']) ?></div>
              </div>
            </div>
          <?php endif; ?>
        </div>
      <?php endforeach; ?>
    </div>
  </div>
</section>

<!-- ═══════════════════════════════════════════════════════════════
     SECTION 5: LIFEGUARD CERTIFICATION SCHOOL
     ═══════════════════════════════════════════════════════════════ -->
<section id="lifeguard-school" class="kb-band kb-band--white">
  <div class="container">
    <div class="d-flex flex-wrap justify-content-between align-items-end mb-4 gap-3">
      <div>
        <span class="kb-eyebrow"><i class="bi bi-life-preserver me-1" aria-hidden="true"></i>Open-Water Rescue Academy</span>
        <h2 class="mb-2">Lifeguard Certification School</h2>
        <p class="text-muted mb-0">Hands-on open-water lifeguarding, Basic Life Support (BLS), CPR, and rescue certification led by certified instructors.</p>
      </div>
      <div class="d-flex flex-wrap gap-2">
        <a href="<?= e(BASE_URL) ?>/public/training.php" class="kb-btn-primary">
          <i class="bi bi-calendar3" aria-hidden="true"></i> View Training Schedules<?= $openBatchCount > 0 ? ' (' . $openBatchCount . ' Open)' : '' ?>
        </a>
        <a href="<?= e(BASE_URL) ?>/public/register.php" class="kb-btn-outline">
          Enroll as Trainee
        </a>
      </div>
    </div>

    <?php if (!empty($trainingPrograms)): ?>
      <div class="row g-4">
        <?php foreach ($trainingPrograms as $prog): ?>
          <div class="col-md-6 col-lg-4">
            <div class="kj-card p-4 h-100 d-flex flex-column justify-content-between">
              <div>
                <div class="d-flex justify-content-between align-items-center gap-2 mb-2">
                  <span class="kb-chip"><i class="bi bi-award" aria-hidden="true"></i> <?= e($prog['certification_type'] ?: 'Certification') ?></span>
                  <span class="kb-chip kb-tabular"><?= (int)$prog['duration_weeks'] ?> Weeks</span>
                </div>
                <h3 class="h5 mb-2"><?= e($prog['title']) ?></h3>
                <p class="small text-muted mb-3"><?= e($prog['description']) ?></p>
              </div>
              <div class="pt-3 border-top d-flex justify-content-between align-items-center kb-tabular">
                <div>
                  <div class="small text-muted">Program Tuition</div>
                  <strong class="fs-5 kb-text-navy"><?= formatPrice((float)$prog['fee']) ?></strong>
                </div>
                <a href="<?= e(BASE_URL) ?>/public/training.php" class="btn btn-outline-secondary btn-sm fw-semibold">
                  View Dates &rarr;
                </a>
              </div>
            </div>
          </div>
        <?php endforeach; ?>
      </div>
    <?php endif; ?>
  </div>
</section>

<!-- ═══════════════════════════════════════════════════════════════
     SECTION 5B: MARINE RESEARCH RESERVATION
     ═══════════════════════════════════════════════════════════════ -->
<section id="research-station" class="kb-band kb-band--sand">
  <div class="container">
    <div class="kj-card p-4 p-lg-5">
      <div class="row g-4 align-items-center">
        <div class="col-lg-8">
          <span class="kb-eyebrow"><i class="bi bi-journal-richtext me-1" aria-hidden="true"></i>Marine &amp; Coastal Fieldwork</span>
          <h2 class="mb-2">Marine Research Station Reservations</h2>
          <p class="text-muted mb-3">
            Students, thesis teams, and environmental researchers can reserve marine fieldwork access at Sitio Bulihan —
            including optional floating balsa staging platforms, document submission, and online admin approval.
          </p>
          <div class="d-flex flex-wrap gap-2 small">
            <span class="kb-chip"><i class="bi bi-mortarboard" aria-hidden="true"></i> Thesis &amp; Dissertation</span>
            <span class="kb-chip"><i class="bi bi-clipboard-data" aria-hidden="true"></i> Seagrass &amp; Mangrove Surveys</span>
            <span class="kb-chip"><i class="bi bi-house-door" aria-hidden="true"></i> Optional Floating Base</span>
          </div>
        </div>
        <div class="col-lg-4 d-flex flex-column gap-2 align-items-lg-end">
          <a href="<?= e(isLoggedIn() ? BASE_URL . '/researcher/new-project.php' : BASE_URL . '/public/research.php') ?>" class="kb-btn-primary w-100 w-lg-auto text-center">
            <i class="bi bi-calendar2-plus" aria-hidden="true"></i> Reserve Research Access
          </a>
          <a href="<?= e(BASE_URL) ?>/public/research.php" class="kb-btn-outline w-100 w-lg-auto text-center">
            View Research Guidelines &rarr;
          </a>
        </div>
      </div>
    </div>
  </div>
</section>

<!-- ═══════════════════════════════════════════════════════════════
     SECTION 6: RESERVATION PROCESS
     ═══════════════════════════════════════════════════════════════ -->
<section class="kb-band kb-band--white border-top">
  <div class="container">
    <div class="text-center kb-measure mb-5">
      <span class="kb-eyebrow"><i class="bi bi-list-check me-1" aria-hidden="true"></i>Simple 4-Step Booking</span>
      <h2 class="mb-2">Reservation Process</h2>
      <p class="text-muted mb-0">How to reserve your floating cottage easily and securely</p>
    </div>

    <div class="row g-4">
      <div class="col-md-3">
        <div class="kj-card p-4 h-100 text-center">
          <div class="kj-step-num mb-3" aria-hidden="true">1</div>
          <h3 class="h6 fw-bold mb-2">Select Floating House</h3>
          <p class="small text-muted mb-0">Choose your cottage from our fleet, check-in date, and guest count (including children below 5).</p>
        </div>
      </div>

      <div class="col-md-3">
        <div class="kj-card p-4 h-100 text-center">
          <div class="kj-step-num mb-3" aria-hidden="true">2</div>
          <h3 class="h6 fw-bold mb-2"><?= formatPrice($minResFee) ?> Reservation Fee</h3>
          <p class="small text-muted mb-0">Submit at least <?= formatPrice($minResFee) ?> via GCash, Maya, or BDO. The fee is fully deductible from your final billing.</p>
        </div>
      </div>

      <div class="col-md-3">
        <div class="kj-card p-4 h-100 text-center">
          <div class="kj-step-num mb-3" aria-hidden="true">3</div>
          <h3 class="h6 fw-bold mb-2">Admin Review &amp; Code</h3>
          <p class="small text-muted mb-0">Our admin verifies payment receipt and confirms your booking reference number.</p>
        </div>
      </div>

      <div class="col-md-3">
        <div class="kj-card p-4 h-100 text-center">
          <div class="kj-step-num mb-3" aria-hidden="true">4</div>
          <h3 class="h6 fw-bold mb-2">On-Site Registration</h3>
          <p class="small text-muted mb-0">Arrive at Sitio Bulihan, board your tender boat, and settle your remaining balance upon registration.</p>
        </div>
      </div>
    </div>
  </div>
</section>

<!-- ═══════════════════════════════════════════════════════════════
     SECTION 7: PAYMENT METHODS
     ═══════════════════════════════════════════════════════════════ -->
<section class="kb-band kb-band--sand">
  <div class="container">
    <div class="text-center kb-measure mb-5">
      <span class="kb-eyebrow"><i class="bi bi-wallet2 me-1" aria-hidden="true"></i>Official Remittance Channels</span>
      <h2 class="mb-2">Official Payment Methods</h2>
      <p class="text-muted mb-0">Minimum reservation fee: <strong><?= formatPrice($minResFee) ?></strong> (deductible from final billing). Full payment on-site during registration.</p>
    </div>

    <div class="row g-4 justify-content-center">
      <!-- GCash Card -->
      <div class="col-lg-4 col-md-6">
        <div class="kj-card p-4 h-100">
          <div class="d-flex justify-content-between align-items-center mb-3">
            <span class="kb-badge kb-badge-info fs-6 px-3 py-2">GCASH</span>
            <span class="text-muted small">Instant transfer</span>
          </div>
          <div class="mb-3">
            <div class="small text-muted">Account name</div>
            <div class="fw-bold fs-5"><?= e($gcashName) ?></div>
          </div>
          <div class="mb-3">
            <div class="small text-muted">Account number</div>
            <div class="d-flex align-items-center justify-content-between gap-2 flex-wrap">
              <div class="font-monospace fw-bold fs-4 text-primary kb-tabular"><?= e($gcashNumber) ?></div>
              <button type="button" class="kb-copy-btn"
                      data-copy="<?= e(preg_replace('/\s+/', '', $gcashNumber)) ?>"
                      data-copy-label="GCash number"
                      aria-label="Copy GCash account number">
                <i class="bi bi-copy" aria-hidden="true"></i><span>Copy</span>
              </button>
            </div>
          </div>
          <div class="small text-muted border-top pt-2">
            Send at least <?= formatPrice($minResFee) ?> reservation fee and upload the payment receipt with reference number.
          </div>
        </div>
      </div>

      <!-- Maya Card -->
      <div class="col-lg-4 col-md-6">
        <div class="kj-card p-4 h-100">
          <div class="d-flex justify-content-between align-items-center mb-3">
            <span class="kb-badge kb-badge-success fs-6 px-3 py-2">MAYA</span>
            <span class="text-muted small">Digital wallet</span>
          </div>
          <div class="mb-3">
            <div class="small text-muted">Account name</div>
            <div class="fw-bold fs-5"><?= e($mayaName) ?></div>
          </div>
          <div class="mb-3">
            <div class="small text-muted">Account number</div>
            <div class="d-flex align-items-center justify-content-between gap-2 flex-wrap">
              <div class="font-monospace fw-bold fs-4 text-primary kb-tabular"><?= e($mayaNumber) ?></div>
              <button type="button" class="kb-copy-btn"
                      data-copy="<?= e(preg_replace('/\s+/', '', $mayaNumber)) ?>"
                      data-copy-label="Maya number"
                      aria-label="Copy Maya account number">
                <i class="bi bi-copy" aria-hidden="true"></i><span>Copy</span>
              </button>
            </div>
          </div>
          <div class="small text-muted border-top pt-2">
            Save transaction confirmation screenshot to enter your reference number in the portal.
          </div>
        </div>
      </div>

      <!-- BDO Bank Card -->
      <div class="col-lg-4 col-md-6">
        <div class="kj-card p-4 h-100">
          <div class="d-flex justify-content-between align-items-center mb-3">
            <span class="kb-badge kb-badge-secondary fs-6 px-3 py-2">BDO BANK</span>
            <span class="text-muted small">Bank transfer</span>
          </div>
          <div class="mb-3">
            <div class="small text-muted">Account name</div>
            <div class="fw-bold fs-6"><?= e($bankAccName) ?></div>
          </div>
          <div class="mb-3">
            <div class="small text-muted">Account number</div>
            <div class="d-flex align-items-center justify-content-between gap-2 flex-wrap">
              <div class="font-monospace fw-bold fs-4 text-primary kb-tabular"><?= e($bankAccNo) ?></div>
              <button type="button" class="kb-copy-btn"
                      data-copy="<?= e(preg_replace('/\s+/', '', $bankAccNo)) ?>"
                      data-copy-label="BDO account number"
                      aria-label="Copy BDO account number">
                <i class="bi bi-copy" aria-hidden="true"></i><span>Copy</span>
              </button>
            </div>
          </div>
          <div class="small text-muted border-top pt-2">
            Bank transfers can be made via InstaPay or over-the-counter deposit slip upload.
          </div>
        </div>
      </div>
    </div>
  </div>
</section>

<!-- ═══════════════════════════════════════════════════════════════
     SECTION 8: LOCATION AND GOOGLE MAPS
     ═══════════════════════════════════════════════════════════════ -->
<section id="location" class="kb-band kb-band--white">
  <div class="container">
    <div class="kj-card overflow-hidden">
      <div class="row g-0 align-items-stretch">
        <div class="col-lg-7 p-4 p-lg-5 d-flex flex-column justify-content-between">
          <div>
            <span class="kb-eyebrow"><i class="bi bi-geo-alt-fill me-1" aria-hidden="true"></i>Official Business Location</span>
            <h2 class="mb-3">Find Us in Calatagan</h2>
            <div class="d-flex align-items-start gap-3 p-3 kb-card mb-4">
              <i class="bi bi-pin-map-fill fs-2 mt-1" aria-hidden="true"></i>
              <div>
                <h3 class="h5 mb-1">Kuya Jessie's Floating Houses</h3>
                <p class="mb-0 text-muted"><?= e($siteAddress) ?></p>
              </div>
            </div>
            <p class="small text-muted mb-4">
              Located in Sitio Bulihan, Brgy. Gulod, Calatagan, Batangas 4215, Philippines. We are minutes from Calatagan town proper with easy private car and public commuter access.
            </p>
          </div>

          <div>
            <a href="<?= e($googleMapsUrl) ?>" target="_blank" rel="noopener noreferrer" class="btn btn-primary btn-lg d-inline-flex align-items-center gap-2">
              <i class="bi bi-map-fill" aria-hidden="true"></i> Get Directions on Google Maps
              <span class="visually-hidden">(opens in a new tab)</span>
            </a>
          </div>
        </div>

        <div class="col-lg-5 p-4 p-lg-5 d-flex flex-column justify-content-center text-center kb-panel-ink">
          <i class="bi bi-compass-fill fs-1 kb-text-sand mb-3" aria-hidden="true"></i>
          <h3 class="h4 mb-2">Sitio Bulihan, Brgy. Gulod</h3>
          <p class="small text-white-50 mb-4">Calatagan, Batangas 4215, Philippines</p>
          <div class="kb-ink-inset p-3 rounded text-start small mb-4">
            <div class="mb-2"><strong>Tender boat:</strong> departs from the coastal staging area</div>
            <div class="mb-2"><strong>Mangrove forest:</strong> Labunusan (~75 ha)</div>
            <div><strong>Watershed:</strong> Calatagan marine buffer</div>
          </div>
          <a href="<?= e($googleMapsUrl) ?>" target="_blank" rel="noopener noreferrer" class="kb-btn-sand">
            <i class="bi bi-box-arrow-up-right" aria-hidden="true"></i> Open Location Link
            <span class="visually-hidden">(opens in a new tab)</span>
          </a>
        </div>
      </div>
    </div>
  </div>
</section>

<!-- ═══════════════════════════════════════════════════════════════
     SECTION 8.5: GUEST TESTIMONIALS & STAR RATINGS
     ═══════════════════════════════════════════════════════════════ -->
<section class="kb-band kb-band--white" id="testimonials">
  <div class="container">
    <div class="d-flex flex-wrap justify-content-between align-items-end gap-3 mb-4">
      <div>
        <span class="kb-eyebrow"><i class="bi bi-star-fill me-1" aria-hidden="true"></i>Guest Reviews</span>
        <h2 class="mb-2">What Our Guests Say</h2>
        <p class="text-muted mb-0">Verified stays and day tours aboard Kuya Jessie's Floating Houses in Calatagan.</p>
      </div>

      <div class="d-flex flex-wrap align-items-center gap-3">
        <?php if ($reviewCount > 0): ?>
          <div class="kb-rating-summary" aria-label="Average rating <?= e(number_format($averageRating, 1)) ?> out of 5 from <?= (int)$reviewCount ?> reviews">
            <span class="kb-rating-score kb-tabular"><?= e(number_format($averageRating, 1)) ?></span>
            <div>
              <div class="kb-stars" aria-hidden="true">
                <?php
                $roundedStars = (int)round($averageRating);
                for ($s = 1; $s <= 5; $s++):
                ?>
                  <i class="bi <?= $s <= $roundedStars ? 'bi-star-fill is-filled' : 'bi-star' ?>"></i>
                <?php endfor; ?>
              </div>
              <div class="small text-muted kb-tabular">Based on <?= (int)$reviewCount ?> guest review<?= $reviewCount === 1 ? '' : 's' ?></div>
            </div>
          </div>
        <?php endif; ?>

        <button type="button" class="kb-btn-primary" data-bs-toggle="collapse" data-bs-target="#kbReviewFormCollapse"
                aria-expanded="false" aria-controls="kbReviewFormCollapse">
          <i class="bi bi-pencil-square" aria-hidden="true"></i> Write a Review
        </button>
      </div>
    </div>

    <!-- Collapsible Interactive Review Form -->
    <div class="collapse mb-4" id="kbReviewFormCollapse">
      <div class="kb-card p-4">
        <h3 class="h5 mb-1">Share Your Floating House Experience</h3>
        <p class="small text-muted mb-3">Rate your stay and help other families and groups plan their Batangas getaway.</p>

        <form method="POST" action="<?= e(BASE_URL ?: '') ?>/index.php#testimonials">
          <?= csrfField() ?>
          <input type="hidden" name="action" value="submit_review" />
          <div class="visually-hidden" aria-hidden="true">
            <label for="rev-website">Leave this blank</label>
            <input type="text" id="rev-website" name="website_url" tabindex="-1" autocomplete="off" value="" />
          </div>

          <div class="mb-3">
            <span class="kb-label d-block">Your Star Rating *</span>
            <div class="d-flex flex-wrap align-items-center gap-3">
              <div class="kb-star-picker" role="radiogroup" aria-label="Star rating">
                <?php for ($r = 5; $r >= 1; $r--): ?>
                  <input type="radio" id="kb-star-<?= $r ?>" name="rating" value="<?= $r ?>" <?= $r === 5 ? 'checked' : '' ?> required />
                  <label for="kb-star-<?= $r ?>" title="<?= $r ?> star<?= $r === 1 ? '' : 's' ?>" aria-label="<?= $r ?> star<?= $r === 1 ? '' : 's' ?>">
                    <i class="bi bi-star-fill" aria-hidden="true"></i>
                  </label>
                <?php endfor; ?>
              </div>
              <span class="small fw-semibold kb-text-navy" id="kbStarLabel">5 / 5 — Excellent!</span>
            </div>
          </div>

          <div class="row g-3 mb-3">
            <div class="col-md-4">
              <label for="rev-name" class="kb-label">Your Name *</label>
              <input type="text" id="rev-name" name="guest_name" class="form-control kb-input"
                     value="<?= e($homeUser ? trim(($homeUser['first_name'] ?? '') . ' ' . ($homeUser['last_name'] ?? '')) : '') ?>"
                     placeholder="e.g. Maria Santos" maxlength="120" required />
            </div>
            <div class="col-md-4">
              <label for="rev-cottage" class="kb-label">Floating House</label>
              <select id="rev-cottage" name="cottage_id" class="form-select kb-select">
                <option value="">General Resort Experience</option>
                <?php foreach ($cottages as $c): ?>
                  <option value="<?= (int)$c['id'] ?>"><?= e($c['name']) ?></option>
                <?php endforeach; ?>
              </select>
            </div>
            <div class="col-md-4">
              <label for="rev-stay-type" class="kb-label">Visit Type</label>
              <select id="rev-stay-type" name="stay_type" class="form-select kb-select">
                <option value="overnight">Overnight Stay</option>
                <option value="day_use">Day Tour</option>
              </select>
            </div>
          </div>

          <div class="mb-3">
            <label for="rev-comment" class="kb-label">Your Review *</label>
            <textarea id="rev-comment" name="comment" rows="3" class="form-control kb-textarea"
                      minlength="10" maxlength="600" required
                      placeholder="Tell us what you loved about the floating cottage, staff, food, or island tour..."></textarea>
          </div>

          <div class="d-flex flex-wrap align-items-center justify-content-between gap-2">
            <div class="d-flex flex-wrap gap-2">
              <button type="submit" class="kb-btn-primary">
                <i class="bi bi-send" aria-hidden="true"></i> Submit for Approval
              </button>
              <button type="button" class="kb-btn-outline" data-bs-toggle="collapse" data-bs-target="#kbReviewFormCollapse">
                Cancel
              </button>
            </div>
            <span class="small text-muted"><i class="bi bi-shield-check me-1 text-success" aria-hidden="true"></i>Verified by Kuya Jessie's team before publishing.</span>
          </div>
        </form>
      </div>
    </div>

    <?php if (empty($reviews)): ?>
      <div class="kb-card p-5 text-center">
        <div class="kb-empty-icon mx-auto mb-3"><i class="bi bi-chat-heart" aria-hidden="true"></i></div>
        <h3 class="h5 mb-1">Be the First to Leave a Review</h3>
        <p class="small text-muted mb-0">Stayed with us recently? Click "Write a Review" above to rate your experience.</p>
      </div>
    <?php else: ?>
      <div class="row g-4">
        <?php foreach ($reviews as $rev):
          $revStars = max(1, min(5, (int)$rev['rating']));
          $parts    = preg_split('/\s+/', trim((string)$rev['guest_name'])) ?: [];
          $initials = '';
          foreach (array_slice($parts, 0, 2) as $p) {
              if ($p !== '' && ctype_alpha($p[0])) {
                  $initials .= strtoupper($p[0]);
              }
          }
          if ($initials === '') {
              $initials = 'G';
          }
        ?>
          <div class="col-md-6 col-lg-4">
            <article class="kb-card kb-review-card h-100 p-4 d-flex flex-column">
              <div class="d-flex justify-content-between align-items-center gap-2 mb-3">
                <div class="kb-stars" aria-label="<?= $revStars ?> out of 5 stars">
                  <?php for ($s = 1; $s <= 5; $s++): ?>
                    <i class="bi <?= $s <= $revStars ? 'bi-star-fill is-filled' : 'bi-star' ?>" aria-hidden="true"></i>
                  <?php endfor; ?>
                </div>
                <span class="small text-muted kb-tabular"><?= e(formatDate((string)$rev['created_at'])) ?></span>
              </div>

              <p class="kb-review-quote mb-4 flex-grow-1">
                &ldquo;<?= e((string)$rev['comment']) ?>&rdquo;
              </p>

              <div class="d-flex align-items-center gap-3 pt-3 border-top">
                <div class="kb-review-avatar" aria-hidden="true"><?= e($initials) ?></div>
                <div class="min-w-0">
                  <div class="fw-bold text-truncate"><?= e((string)$rev['guest_name']) ?></div>
                  <?php if (!empty($rev['stay_label'])): ?>
                    <div class="small text-muted text-truncate"><?= e((string)$rev['stay_label']) ?></div>
                  <?php endif; ?>
                </div>
              </div>
            </article>
          </div>
        <?php endforeach; ?>
      </div>
    <?php endif; ?>
  </div>
</section>

<!-- ═══════════════════════════════════════════════════════════════
     SECTION 9: CONTACT INFORMATION
     ═══════════════════════════════════════════════════════════════ -->
<section id="contact" class="kb-band kb-band--sand">
  <div class="container">
    <div class="row align-items-center g-5">
      <div class="col-lg-6">
        <span class="kb-eyebrow"><i class="bi bi-telephone-inbound me-1" aria-hidden="true"></i>Get in Touch</span>
        <h2 class="mb-3">Contact Kuya Jessie's Team</h2>
        <p class="text-muted mb-4">
          Have questions regarding cottage availability, check-in schedules, weather conditions, or our Lifeguard Certification School? Contact us directly:
        </p>

        <div class="d-flex flex-column gap-3 mb-4">
          <div class="d-flex align-items-center gap-3 p-3 kb-card">
            <i class="bi bi-telephone-fill kb-icon-accent fs-3" aria-hidden="true"></i>
            <div>
              <div class="small text-muted">Primary phone / cellular</div>
              <a href="tel:<?= e(preg_replace('/\s+/', '', $sitePhone)) ?>" class="fw-bold fs-5"><?= e($sitePhone) ?></a>
            </div>
          </div>

          <div class="d-flex align-items-center gap-3 p-3 kb-card">
            <i class="bi bi-telephone-fill kb-icon-accent fs-3" aria-hidden="true"></i>
            <div>
              <div class="small text-muted">Secondary phone</div>
              <a href="tel:<?= e(preg_replace('/\s+/', '', $sitePhoneSecondary)) ?>" class="fw-bold fs-5"><?= e($sitePhoneSecondary) ?></a>
            </div>
          </div>

          <div class="d-flex align-items-center gap-3 p-3 kb-card">
            <i class="bi bi-envelope-fill kb-icon-accent fs-3" aria-hidden="true"></i>
            <div>
              <div class="small text-muted">Official email</div>
              <a href="mailto:<?= e($siteEmail) ?>" class="fw-bold"><?= e($siteEmail) ?></a>
            </div>
          </div>
        </div>
      </div>

      <div class="col-lg-6">
        <div class="kj-card p-4 p-md-5">
          <h3 class="h5 mb-3">Plan Your Visit</h3>
          <ul class="list-unstyled mb-4 small kb-list-loose">
            <li><i class="bi bi-clock-history kb-icon-accent me-2" aria-hidden="true"></i><strong>Overnight Check-In:</strong> <?= e($checkInTime) ?></li>
            <li><i class="bi bi-clock kb-icon-accent me-2" aria-hidden="true"></i><strong>Overnight Check-Out:</strong> <?= e($checkOutTime) ?></li>
            <li><i class="bi bi-sun kb-icon-accent me-2" aria-hidden="true"></i><strong>Day Tour Window:</strong> <?= e($dayStart) ?> – <?= e($dayEnd) ?></li>
            <li><i class="bi bi-wallet2 kb-icon-accent me-2" aria-hidden="true"></i><strong>Reservation Fee:</strong> <?= formatPrice($minResFee) ?> (deductible)</li>
            <li><i class="bi bi-geo-alt-fill kb-icon-accent me-2" aria-hidden="true"></i><strong>Location:</strong> Sitio Bulihan, Brgy. Gulod, Calatagan</li>
          </ul>

          <div class="d-flex flex-wrap gap-2">
            <a href="<?= e(BASE_URL) ?>/public/cottages.php" class="btn btn-primary flex-fill fw-bold kb-tap">
              Book a Cottage
            </a>
            <a href="<?= e(BASE_URL) ?>/public/training.php" class="btn btn-outline-secondary flex-fill fw-bold kb-tap">
              Lifeguard School
            </a>
          </div>
        </div>
      </div>
    </div>
  </div>
</section>

<!-- Carousel: thumbnails, pause control, motion preference -->
<script>
document.addEventListener('DOMContentLoaded', function () {
  const carouselEl = document.getElementById('kjHomeCarousel');
  if (!carouselEl || typeof bootstrap === 'undefined') return;

  const carousel = bootstrap.Carousel.getOrCreateInstance(carouselEl, {
    interval: 4500,
    ride: false,
    touch: true,
  });
  const thumbs = Array.from(document.querySelectorAll('.kj-carousel-thumb'));
  const toggle = document.getElementById('kjCarouselToggle');
  const reduceMotion = window.matchMedia('(prefers-reduced-motion: reduce)');
  let playing = false;

  function setPlaying(next) {
    playing = next;
    if (playing) {
      carousel.cycle();
    } else {
      carousel.pause();
    }

    if (!toggle) return;
    const icon = toggle.querySelector('i');
    const label = toggle.querySelector('.visually-hidden');
    if (icon) icon.className = next ? 'bi bi-pause-fill' : 'bi bi-play-fill';
    if (label) label.textContent = next ? 'Pause photo slideshow' : 'Play photo slideshow';
  }

  thumbs.forEach(function (thumb) {
    thumb.addEventListener('click', function () {
      const slideIdx = parseInt(thumb.getAttribute('data-target-slide'), 10);
      if (!Number.isNaN(slideIdx)) {
        carousel.to(slideIdx);
        // Choosing a specific photo stops the auto-advance.
        setPlaying(false);
      }
    });
  });

  carouselEl.addEventListener('slide.bs.carousel', function (event) {
    thumbs.forEach(function (thumb, idx) {
      thumb.setAttribute('aria-current', idx === event.to ? 'true' : 'false');
    });
  });

  if (toggle) {
    toggle.addEventListener('click', function () {
      setPlaying(!playing);
    });
  }

  setPlaying(!reduceMotion.matches);
  reduceMotion.addEventListener('change', function (e) {
    setPlaying(!e.matches);
  });

  // Interactive star rating label sync
  const starLabels = {
    1: '1 / 5 — Needs Improvement',
    2: '2 / 5 — Fair',
    3: '3 / 5 — Good',
    4: '4 / 5 — Very Good',
    5: '5 / 5 — Excellent!',
  };
  const starLabelEl = document.getElementById('kbStarLabel');
  document.querySelectorAll('.kb-star-picker input[name="rating"]').forEach(function (radio) {
    radio.addEventListener('change', function () {
      if (starLabelEl && starLabels[this.value]) {
        starLabelEl.textContent = starLabels[this.value];
      }
    });
  });
});
</script>

<?php require_once __DIR__ . '/includes/footer.php'; ?>
