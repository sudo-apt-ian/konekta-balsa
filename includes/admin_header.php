<?php
/**
 * ============================================================
 * WAVERESERVE — Shared Admin Layout Header ("Lagoon Editorial")
 * ============================================================
 * Renders the fixed Deep Ocean Navy sidebar with live counters,
 * top bar, and flash alert container for all /admin/*.php pages.
 * All shell styling lives in assets/css/design.css (.kb-app-*).
 * ============================================================
 */
require_once __DIR__ . '/auth.php';
require_once __DIR__ . '/functions.php';

$adminUser = currentUser();
$adminUid  = isset($adminUser['id']) ? (int)$adminUser['id'] : 0;
$dbAdmin   = db();

$navPendingRes        = (int)$dbAdmin->query("SELECT COUNT(*) FROM reservations WHERE status = 'pending'")->fetchColumn();
$navPendingPay        = (int)$dbAdmin->query("SELECT COUNT(*) FROM payments WHERE status = 'pending'")->fetchColumn();
$navPendingEnroll     = (int)$dbAdmin->query("SELECT COUNT(*) FROM trainee_enrollments WHERE status = 'pending'")->fetchColumn();
$navPendingResearch   = 0;
try {
    $navPendingResearch = (int)$dbAdmin->query("SELECT COUNT(*) FROM research_reservations WHERE status = 'pending'")->fetchColumn();
} catch (Throwable $e) {
    $navPendingResearch = 0;
}
$navUnreadMsgs        = $adminUid > 0 ? getUnreadMessageCount($adminUid) : 0;
$navUnreadNotifs      = $adminUid > 0 ? getUnreadNotificationCount($adminUid) : 0;
$navHiddenReviews     = 0;
try {
    $navHiddenReviews = (int)$dbAdmin->query('SELECT COUNT(*) FROM guest_reviews WHERE is_approved = 0')->fetchColumn();
} catch (Throwable $e) {
    $navHiddenReviews = 0;
}

$currentAdminScript = basename($_SERVER['SCRIPT_NAME'] ?? 'dashboard.php');
$pageTitle          = $pageTitle ?? 'Administration — ' . APP_NAME;
$pageHeading        = $pageHeading ?? 'Sanctuary Administration';
$pageSubheading     = $pageSubheading ?? "Kuya Jessie's Floating Houses Management Console";
?>
<!DOCTYPE html>
<html lang="en">  
<head>
    <meta charset="UTF-8" />
    <meta name="viewport" content="width=device-width, initial-scale=1, viewport-fit=cover" />
    <title><?= e($pageTitle) ?></title>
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
<body class="kb-app">

<aside class="kb-app-sidebar" id="kbAdminSidebar" aria-label="Administration navigation">
  <a href="<?= e(BASE_URL) ?>/admin/dashboard.php" class="kb-app-brand">
    <i class="bi bi-water kb-text-sand" aria-hidden="true"></i>
    <span>Konekta Balsa</span>
  </a>

  <nav class="kb-app-nav">
    <div class="kb-app-section">Overview</div>
    <a href="<?= e(BASE_URL) ?>/admin/dashboard.php" class="kb-app-link <?= $currentAdminScript === 'dashboard.php' ? 'active' : '' ?>"<?= $currentAdminScript === 'dashboard.php' ? ' aria-current="page"' : '' ?>>
      <i class="bi bi-speedometer2" aria-hidden="true"></i> Dashboard
    </a>
    <a href="<?= e(BASE_URL) ?>/admin/reports.php" class="kb-app-link <?= $currentAdminScript === 'reports.php' ? 'active' : '' ?>"<?= $currentAdminScript === 'reports.php' ? ' aria-current="page"' : '' ?>>
      <i class="bi bi-bar-chart-line" aria-hidden="true"></i> Reports &amp; Analytics
    </a>

    <div class="kb-app-section">Hospitality &amp; Fleet</div>
    <a href="<?= e(BASE_URL) ?>/admin/reservations.php" class="kb-app-link <?= $currentAdminScript === 'reservations.php' ? 'active' : '' ?>">
      <i class="bi bi-calendar-check" aria-hidden="true"></i> Cottage Reservations
      <?php if ($navPendingRes > 0): ?><span class="kb-app-count" aria-label="<?= $navPendingRes ?> pending"><?= $navPendingRes ?></span><?php endif; ?>
    </a>
    <a href="<?= e(BASE_URL) ?>/admin/cottages.php" class="kb-app-link <?= $currentAdminScript === 'cottages.php' ? 'active' : '' ?>">
      <i class="bi bi-house-door" aria-hidden="true"></i> Cottages &amp; Blackouts
    </a>
    <a href="<?= e(BASE_URL) ?>/admin/rfid.php" class="kb-app-link <?= $currentAdminScript === 'rfid.php' ? 'active' : '' ?>">
      <i class="bi bi-upc-scan" aria-hidden="true"></i> RFID Pier Check-In
    </a>
    <a href="<?= e(BASE_URL) ?>/admin/activities.php" class="kb-app-link <?= $currentAdminScript === 'activities.php' ? 'active' : '' ?>">
      <i class="bi bi-water" aria-hidden="true"></i> Water Activities
    </a>
    <a href="<?= e(BASE_URL) ?>/admin/reviews.php" class="kb-app-link <?= $currentAdminScript === 'reviews.php' ? 'active' : '' ?>">
      <i class="bi bi-star" aria-hidden="true"></i> Guest Reviews
      <?php if ($navHiddenReviews > 0): ?><span class="kb-app-count" aria-label="<?= $navHiddenReviews ?> hidden"><?= $navHiddenReviews ?></span><?php endif; ?>
    </a>

    <div class="kb-app-section">Lifeguard Schooling</div>
    <a href="<?= e(BASE_URL) ?>/admin/training.php" class="kb-app-link <?= $currentAdminScript === 'training.php' ? 'active' : '' ?>">
      <i class="bi bi-life-preserver" aria-hidden="true"></i> Training &amp; Batches
    </a>
    <a href="<?= e(BASE_URL) ?>/admin/enrollments.php" class="kb-app-link <?= $currentAdminScript === 'enrollments.php' ? 'active' : '' ?>">
      <i class="bi bi-person-badge" aria-hidden="true"></i> Enrollments &amp; Certs
      <?php if ($navPendingEnroll > 0): ?><span class="kb-app-count" aria-label="<?= $navPendingEnroll ?> pending"><?= $navPendingEnroll ?></span><?php endif; ?>
    </a>

    <div class="kb-app-section">Marine Research</div>
    <a href="<?= e(BASE_URL) ?>/admin/research.php" class="kb-app-link <?= $currentAdminScript === 'research.php' ? 'active' : '' ?>">
      <i class="bi bi-journal-richtext" aria-hidden="true"></i> Research Reservations
      <?php if ($navPendingResearch > 0): ?><span class="kb-app-count" aria-label="<?= $navPendingResearch ?> pending"><?= $navPendingResearch ?></span><?php endif; ?>
    </a>

    <div class="kb-app-section">Finance &amp; Inbox</div>
    <a href="<?= e(BASE_URL) ?>/admin/payments.php" class="kb-app-link <?= $currentAdminScript === 'payments.php' ? 'active' : '' ?>">
      <i class="bi bi-credit-card" aria-hidden="true"></i> Payments Ledger
      <?php if ($navPendingPay > 0): ?><span class="kb-app-count" aria-label="<?= $navPendingPay ?> pending"><?= $navPendingPay ?></span><?php endif; ?>
    </a>
    <a href="<?= e(BASE_URL) ?>/admin/messages.php" class="kb-app-link <?= $currentAdminScript === 'messages.php' ? 'active' : '' ?>">
      <i class="bi bi-chat-dots" aria-hidden="true"></i> Client Messages
      <span class="kb-app-count kb-unread-msgs <?= $navUnreadMsgs > 0 ? '' : 'd-none' ?>"><?= $navUnreadMsgs ?></span>
    </a>

    <div class="kb-app-section">Administration</div>
    <a href="<?= e(BASE_URL) ?>/admin/users.php" class="kb-app-link <?= $currentAdminScript === 'users.php' ? 'active' : '' ?>">
      <i class="bi bi-people" aria-hidden="true"></i> User Accounts
    </a>
    <a href="<?= e(BASE_URL) ?>/admin/settings.php" class="kb-app-link <?= $currentAdminScript === 'settings.php' ? 'active' : '' ?>">
      <i class="bi bi-gear" aria-hidden="true"></i> System Settings
    </a>
    <a href="<?= e(BASE_URL) ?>/admin/activity_log.php" class="kb-app-link <?= $currentAdminScript === 'activity_log.php' ? 'active' : '' ?>">
      <i class="bi bi-clock-history" aria-hidden="true"></i> Audit Trail
    </a>
    <a href="<?= e(BASE_URL ?: '/') ?>" class="kb-app-link">
      <i class="bi bi-globe2" aria-hidden="true"></i> Public Website
    </a>
  </nav>

  <div class="p-3 border-top kb-sidebar-rule">
    <form method="POST" action="<?= e(BASE_URL) ?>/api/auth/logout.php" class="m-0">
      <?= csrfField() ?>
      <button type="submit" class="btn btn-sm btn-outline-light w-100">
        <i class="bi bi-box-arrow-right me-1" aria-hidden="true"></i> Sign Out
      </button>
    </form>
  </div>
</aside>

<div class="kb-app-scrim" id="kbAdminScrim" hidden></div>

<div class="kb-app-main">
  <header class="kb-app-topbar">
    <div class="d-flex align-items-center gap-2">
      <button type="button" class="kb-icon-btn d-lg-none" id="kbAdminDrawerToggle"
              aria-controls="kbAdminSidebar" aria-expanded="false" aria-label="Open administration menu">
        <i class="bi bi-list" aria-hidden="true"></i>
      </button>
      <div>
        <h1 class="mb-0"><?= e($pageHeading) ?></h1>
        <div class="kb-app-sub mt-1"><?= e($pageSubheading) ?></div>
      </div>
    </div>

    <div class="d-flex align-items-center gap-2">
      <a href="<?= e(BASE_URL) ?>/account/notifications.php" class="kb-icon-btn position-relative" title="Notifications">
        <i class="bi bi-bell" aria-hidden="true"></i>
        <span class="badge bg-warning text-dark ms-1 kb-unread-notifs <?= $navUnreadNotifs > 0 ? '' : 'd-none' ?>"><?= $navUnreadNotifs ?></span>
        <span class="visually-hidden">Notifications</span>
      </a>
      <a href="<?= e(BASE_URL) ?>/guest/profile.php" class="kb-icon-btn">
        <i class="bi bi-person-circle" aria-hidden="true"></i>
        <span><?= e(($adminUser['first_name'] ?? 'Admin') . ' ' . ($adminUser['last_name'] ?? '')) ?></span>
      </a>
    </div>
  </header>

  <?php
  $adminFlash = getFlash();
  if ($adminFlash):
  ?>
    <div class="alert alert-<?= e($adminFlash['type']) ?> alert-dismissible fade show py-2 px-3 mb-4" role="alert">
      <?= e($adminFlash['message']) ?>
      <button type="button" class="btn-close" data-bs-dismiss="alert" aria-label="Close"></button>
    </div>
  <?php endif; ?>
