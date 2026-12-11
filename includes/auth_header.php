<?php
/**
 * ============================================================
 * WAVERESERVE — Shared Auth Shell Header ("Lagoon Editorial")
 * ============================================================
 * Used by public/login.php, register.php, forgot_password.php and
 * reset_password.php. Renders the editorial panel plus the credential
 * card, then opens the card body for the page's own form.
 *
 * Expects (set before include):
 *   $pageTitle      string  document title
 *   $authHeading    string  card <h1>
 *   $authLede       string  one-sentence support line
 * Optional:
 *   $authDescription string meta description
 *   $authCardClass   string  e.g. 'kb-auth-card--wide'
 *   $authBackHref    string  link target (default: resort home)
 *   $authBackLabel   string  link text   (default: 'Resort Home')
 * ============================================================
 */
$authHeading     = $authHeading ?? 'Sign in';
$authLede        = $authLede ?? '';
$authDescription = $authDescription ?? 'Sign in to Konekta Balsa — Kuya Jessie\'s Floating Houses';
$authCardClass   = $authCardClass ?? '';
$authBackHref    = $authBackHref ?? (BASE_URL ?: '/');
$authBackLabel   = $authBackLabel ?? 'Resort Home';
$authHome        = BASE_URL ?: '/';
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8" />
    <meta name="viewport" content="width=device-width, initial-scale=1" />
    <title><?= e($pageTitle) ?></title>
    <meta name="description" content="<?= e($authDescription) ?>" />
    <meta name="base-url" content="<?= e(BASE_URL) ?>" />
    <meta name="theme-color" content="#0B2340" />
    <link rel="icon" type="image/png" sizes="96x96" href="<?= e(ASSETS_URL) ?>/img/favicon-96x96.png" />
    <link rel="icon" type="image/svg+xml" href="<?= e(ASSETS_URL) ?>/img/favicon.svg" />
    <link rel="shortcut icon" href="<?= e(BASE_URL) ?>/favicon.ico" />
    <link rel="apple-touch-icon" href="<?= e(ASSETS_URL) ?>/img/favicon-96x96.png" />

    <link rel="preconnect" href="https://fonts.googleapis.com" />
    <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin />
    <link href="https://fonts.googleapis.com/css2?family=Fraunces:opsz,wght@9..144,400;9..144,500;9..144,600&amp;family=Manrope:wght@400;500;600;700&amp;display=swap" rel="stylesheet" />

    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/css/bootstrap.min.css" rel="stylesheet" />
    <link rel="stylesheet" href="https://cdn.jsdelivr.net/npm/bootstrap-icons@1.11.3/font/bootstrap-icons.min.css" />
    <link href="<?= e(ASSETS_URL) ?>/css/design.css?v=<?= e(ASSET_VERSION) ?>" rel="stylesheet" />
</head>
<body class="kb-auth-body">
<a class="kb-skip-link" href="#kb-auth-main">Skip to the form</a>

<div class="kb-auth">
  <aside class="kb-auth-aside">
    <a href="<?= e($authHome) ?>" class="kb-auth-brand">
      <i class="bi bi-water" aria-hidden="true"></i>
      <span>Konekta Balsa</span>
    </a>

    <div>
      <span class="kb-eyebrow kb-eyebrow-sand">Kuya Jessie's Floating Houses</span>
      <p class="kb-auth-headline">Coastal sanctuary stays and lifeguard schooling.</p>
      <p class="kb-auth-lede">Manage floating cottage reservations and track open-water lifeguard certification batches from one unified platform.</p>
    </div>

    <dl class="kb-auth-facts">
      <div>
        <dt>6 Balsas</dt>
        <dd>Solar-powered lagoon moorings</dd>
      </div>
      <div>
        <dt>Level II</dt>
        <dd>Open-water rescue certification</dd>
      </div>
    </dl>
  </aside>

  <main class="kb-auth-main" id="kb-auth-main" tabindex="-1">
    <div class="kb-auth-card <?= e($authCardClass) ?>">
      <div class="kb-auth-card-head">
        <a href="<?= e($authHome) ?>" class="kb-auth-brand kb-auth-brand--compact">Konekta Balsa</a>
        <a href="<?= e($authBackHref) ?>" class="kb-auth-back">
          <i class="bi bi-arrow-left" aria-hidden="true"></i><?= e($authBackLabel) ?>
        </a>
      </div>

      <h1 class="kb-auth-title"><?= e($authHeading) ?></h1>
      <?php if ($authLede !== ''): ?>
        <p class="kb-auth-sub"><?= e($authLede) ?></p>
      <?php endif; ?>
