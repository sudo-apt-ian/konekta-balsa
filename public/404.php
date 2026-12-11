<?php
/**
 * 404 — Page Not Found
 * Served by .htaccess ErrorDocument, or directly when a route is missing.
 */
require_once __DIR__ . '/../config/session.php';
require_once __DIR__ . '/../config/database.php';
require_once __DIR__ . '/../config/constants.php';
require_once __DIR__ . '/../includes/functions.php';

if (!headers_sent()) {
    http_response_code(404);
    header('X-Robots-Tag: noindex');
}

$pageTitle = 'Page not found — ' . APP_NAME;
require_once __DIR__ . '/../includes/header.php';
?>

<section class="kb-page-header">
  <div class="container">
    <span class="kb-eyebrow kb-eyebrow-sand">Error 404</span>
    <h1 class="display-5 text-white mb-2">This page drifted out with the tide.</h1>
    <p class="mb-0 text-white-50 kb-measure">
      The page you were looking for does not exist, was moved, or the link is out of date.
    </p>
  </div>
</section>

<section class="kb-section">
  <div class="container">
    <div class="kb-card p-4 p-md-5 text-center">
      <i class="bi bi-compass display-3 kb-text-ocean" aria-hidden="true"></i>
      <h2 class="h4 mt-3 mb-2">Let&rsquo;s get you back to shore</h2>
      <p class="text-muted mb-4">Try one of these instead:</p>
      <div class="d-flex flex-wrap justify-content-center gap-2">
        <a href="<?= e(BASE_URL ?: '/') ?>" class="kb-btn-primary">Back to Home</a>
        <a href="<?= e(BASE_URL) ?>/public/cottages.php" class="kb-btn-outline">Browse Floating Cottages</a>
        <a href="<?= e(BASE_URL) ?>/public/contact.php" class="kb-btn-outline">Contact Us</a>
      </div>
    </div>
  </div>
</section>

<?php require_once __DIR__ . '/../includes/footer.php'; ?>
