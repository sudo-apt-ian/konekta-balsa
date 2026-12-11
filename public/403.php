<?php
/**
 * 403 — Forbidden
 * Served by .htaccess ErrorDocument when a protected path is requested.
 */
require_once __DIR__ . '/../config/session.php';
require_once __DIR__ . '/../config/database.php';
require_once __DIR__ . '/../config/constants.php';
require_once __DIR__ . '/../includes/functions.php';

if (!headers_sent()) {
    http_response_code(403);
    header('X-Robots-Tag: noindex');
}

$pageTitle = 'Access denied — ' . APP_NAME;
require_once __DIR__ . '/../includes/header.php';
?>

<section class="kb-page-header">
  <div class="container">
    <span class="kb-eyebrow kb-eyebrow-sand">Error 403</span>
    <h1 class="display-5 text-white mb-2">This area is off-limits.</h1>
    <p class="mb-0 text-white-50 kb-measure">
      You do not have permission to view this resource, or the link points to a private
      part of the system.
    </p>
  </div>
</section>

<section class="kb-section">
  <div class="container">
    <div class="kb-card p-4 p-md-5 text-center">
      <i class="bi bi-shield-lock display-3 kb-text-ocean" aria-hidden="true"></i>
      <h2 class="h4 mt-3 mb-2">Access denied</h2>
      <p class="text-muted mb-4">
        If you believe this is a mistake, sign in with the correct account or contact the resort administrator.
      </p>
      <div class="d-flex flex-wrap justify-content-center gap-2">
        <a href="<?= e(BASE_URL ?: '/') ?>" class="kb-btn-primary">Back to Home</a>
        <a href="<?= e(BASE_URL) ?>/public/login.php" class="kb-btn-outline">Sign In</a>
      </div>
    </div>
  </div>
</section>

<?php require_once __DIR__ . '/../includes/footer.php'; ?>
