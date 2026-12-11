<?php
/**
 * ============================================================
 * WAVERESERVE — Shared Header Include ("Lagoon Editorial")
 * ============================================================
 * Loads meta tags, Fraunces + Manrope fonts, Bootstrap 5.3.3,
 * Bootstrap Icons, and assets/css/design.css.
 * ============================================================
 */
$pageTitle = $pageTitle ?? APP_NAME . ' — ' . APP_TAGLINE;
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8" />
    <meta http-equiv="X-UA-Compatible" content="IE=edge" />
    <meta name="viewport" content="width=device-width, initial-scale=1" />
    <title><?= e($pageTitle) ?></title>
    <meta name="description" content="<?= e(APP_DESCRIPTION) ?>" />
    <meta name="base-url" content="<?= e(BASE_URL) ?>" />
    <meta name="theme-color" content="#0B2340" />
    <link rel="icon" type="image/png" sizes="96x96" href="<?= e(ASSETS_URL) ?>/img/favicon-96x96.png" />
    <link rel="icon" type="image/svg+xml" href="<?= e(ASSETS_URL) ?>/img/favicon.svg" />
    <link rel="shortcut icon" href="<?= e(BASE_URL) ?>/favicon.ico" />
    <link rel="apple-touch-icon" href="<?= e(ASSETS_URL) ?>/img/favicon-96x96.png" />

    <!-- Google Fonts: Fraunces & Manrope -->
    <link rel="preconnect" href="https://fonts.googleapis.com" />
    <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin />
    <link href="https://fonts.googleapis.com/css2?family=Fraunces:opsz,wght@9..144,400;9..144,500;9..144,600&amp;family=Manrope:wght@400;500;600;700&amp;display=swap" rel="stylesheet" />

    <!-- Bootstrap 5.3.3 CSS & Bootstrap Icons -->
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/css/bootstrap.min.css" rel="stylesheet" />
    <link rel="stylesheet" href="https://cdn.jsdelivr.net/npm/bootstrap-icons@1.11.3/font/bootstrap-icons.min.css" />

    <!-- Lagoon Editorial Design System CSS -->
    <link href="<?= e(ASSETS_URL) ?>/css/design.css?v=<?= e(ASSET_VERSION) ?>" rel="stylesheet" />
</head>
<body class="kb-site">
<a class="kb-skip-link" href="#kb-main">Skip to main content</a>
<?php
$flashBanner = getFlash();
include __DIR__ . '/navbar.php';
?>
<main id="kb-main" class="flex-grow-1" tabindex="-1">
<?php if (!empty($flashBanner)): ?>
  <div class="container mt-3">
    <div class="alert alert-<?= e($flashBanner['type']) ?> alert-dismissible fade show py-2 px-3 mb-0 kb-flash" role="alert">
      <?= e($flashBanner['message']) ?>
      <button type="button" class="btn-close" data-bs-dismiss="alert" aria-label="Close"></button>
    </div>
  </div>
<?php endif; ?>
