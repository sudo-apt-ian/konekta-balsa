<?php
/**
 * ============================================================
 * WAVERESERVE — Shared Footer Include ("Lagoon Editorial")
 * ============================================================
 * Pulls live contact and operating details from system_settings.
 * ============================================================
 */
$siteName           = getSetting('site_name', 'Kuya Jessie\'s Floating Houses');
$siteEmail          = getSetting('site_email', 'reservations@kuyajessiefloatinghouses.ph');
$sitePhone          = getSetting('site_phone', '0949 323 3940');
$sitePhoneSecondary = getSetting('site_phone_secondary', '0956 886 3232');
$siteAddress        = getSetting('site_address', 'Sitio Bulihan, Brgy. Gulod, Calatagan, Batangas 4215, Philippines');
$googleMapsUrl      = getSetting('google_maps_url', 'https://maps.app.goo.gl/chSz7puER567gU2k7');
$checkInTime        = getSetting('check_in_time', '14:00');
$checkOutTime       = getSetting('check_out_time', '12:00');
?>
</main><!-- /.flex-grow-1 -->

<footer class="kb-footer mt-auto">
  <div class="container">
    <div class="row g-4">
      <div class="col-lg-4">
        <div class="d-flex align-items-center gap-2 mb-2">
          <i class="bi bi-water kb-nav-icon fs-5" aria-hidden="true"></i>
          <span class="kb-footer-brand">Kuya Jessie's Floating Houses</span>
        </div>
        <p class="small mb-2 kb-footer-copy">
          Floating Cottages, Guided Water Activities, Lifeguard Certification School &amp; Marine Research Station in Calatagan, Batangas.
        </p>
        <div class="small kb-text-sand">
          Overnight Check-In: <?= e($checkInTime) ?> &middot; Check-Out: <?= e($checkOutTime) ?>
        </div>
      </div>

      <div class="col-sm-6 col-lg-4">
        <div class="kb-eyebrow kb-eyebrow-sand mb-2">Explore</div>
        <ul class="list-unstyled small mb-0 kb-footer-list">
          <li><a href="<?= e(BASE_URL) ?>/index.php#top">Resort Overview</a></li>
          <li><a href="<?= e(BASE_URL) ?>/index.php#showcase">Floating Cottages &amp; Availability</a></li>
          <li><a href="<?= e(BASE_URL) ?>/index.php#activities">Guided Water Activities</a></li>
          <li><a href="<?= e(BASE_URL) ?>/index.php#lifeguard-school">Lifeguard Certification School</a></li>
          <li><a href="<?= e(BASE_URL) ?>/public/research.php">Marine Research Reservation</a></li>
          <li><a href="<?= e(BASE_URL) ?>/index.php#testimonials">Guest Reviews</a></li>
          <li><a href="<?= e(BASE_URL) ?>/index.php#contact">Visit Guide, Location &amp; Contact</a></li>
        </ul>
      </div>

      <div class="col-sm-6 col-lg-4">
        <div class="kb-eyebrow kb-eyebrow-sand mb-2">Location &amp; Contact</div>
        <ul class="list-unstyled small mb-0 kb-footer-list">
          <li class="d-flex align-items-start mb-2">
            <i class="bi bi-geo-alt-fill kb-text-sand me-2 mt-1" aria-hidden="true"></i>
            <span><?= e($siteAddress) ?></span>
          </li>
          <li class="mb-1">
            <i class="bi bi-telephone-fill kb-text-sand me-2" aria-hidden="true"></i>
            <a href="tel:<?= e(preg_replace('/\s+/', '', $sitePhone)) ?>" class="fw-semibold"><?= e($sitePhone) ?></a>
            <span class="mx-1">&middot;</span>
            <a href="tel:<?= e(preg_replace('/\s+/', '', $sitePhoneSecondary)) ?>" class="fw-semibold"><?= e($sitePhoneSecondary) ?></a>
          </li>
          <li>
            <i class="bi bi-envelope-fill kb-text-sand me-2" aria-hidden="true"></i>
            <a href="mailto:<?= e($siteEmail) ?>"><?= e($siteEmail) ?></a>
          </li>
        </ul>
        <div class="mt-3">
          <a href="<?= e($googleMapsUrl) ?>" target="_blank" rel="noopener noreferrer" class="kb-btn-sand">
            <i class="bi bi-geo-alt-fill" aria-hidden="true"></i>
            <span>Get Directions</span>
            <span class="visually-hidden">(opens in a new tab)</span>
          </a>
        </div>
      </div>
    </div>

    <hr class="kb-footer-rule" />
    <div class="d-flex flex-wrap justify-content-between align-items-center gap-2 small kb-footer-meta">
      <span>&copy; <?= date('Y') ?> Kuya Jessie's Floating Houses. All rights reserved.</span>
      <span class="d-flex flex-wrap align-items-center gap-2">
        <a href="<?= e(BASE_URL) ?>/public/terms.php">Terms &amp; Conditions</a>
        <span aria-hidden="true">&middot;</span>
        <a href="<?= e(BASE_URL) ?>/public/privacy.php">Privacy Policy</a>
        <span aria-hidden="true">&middot;</span>
        <span>Sitio Bulihan, Brgy. Gulod, Calatagan, Batangas</span>
      </span>
    </div>
  </div>
</footer>

<script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/js/bootstrap.bundle.min.js"></script>
<script src="<?= e(ASSETS_URL) ?>/js/main.js?v=<?= e(ASSET_VERSION) ?>"></script>
<?php if (!empty($pageScripts) && is_array($pageScripts)): ?>
  <?php foreach ($pageScripts as $script): ?>
    <script src="<?= e($script) ?>"></script>
  <?php endforeach; ?>
<?php endif; ?>
</body>
</html>
