<?php
/**
 * ============================================================
 * WAVERESERVE — Shared Navigation Bar ("Lagoon Editorial")
 * ============================================================
 * Renders role-aware navigation, public links, unread message
 * and notification indicators, and a CSRF-protected logout form.
 * ============================================================
 */
require_once __DIR__ . '/auth.php';
require_once __DIR__ . '/functions.php';

$navUser = currentUser();
$navRole = $navUser['role'] ?? null;
$navUid  = isset($navUser['id']) ? (int)$navUser['id'] : 0;

$navUnreadMsgs   = $navUid > 0 ? getUnreadMessageCount($navUid) : 0;
$navUnreadNotifs = $navUid > 0 ? getUnreadNotificationCount($navUid) : 0;
$currentScript   = $_SERVER['SCRIPT_NAME'] ?? '';
?>
<nav class="navbar navbar-expand-xl navbar-dark kb-navbar sticky-top" aria-label="Primary">
  <div class="container-fluid px-3 px-xl-4 kb-navbar-inner">
    <a class="navbar-brand d-flex align-items-center gap-2 text-nowrap" href="<?= e(BASE_URL ?: '/') ?>">
      <i class="bi bi-water kb-nav-icon" aria-hidden="true"></i>
      <span>Konekta Balsa</span>
    </a>

    <button class="navbar-toggler border-0" type="button" data-bs-toggle="collapse" data-bs-target="#kbNavbarContent"
            aria-controls="kbNavbarContent" aria-expanded="false" aria-label="Toggle navigation">
      <span class="navbar-toggler-icon"></span>
    </button>

    <div class="collapse navbar-collapse" id="kbNavbarContent">
      <ul class="navbar-nav mx-xl-auto mb-2 mb-xl-0 gap-xl-1">
        <?php if (!in_array($navRole, [ROLE_TRAINEE, ROLE_RESEARCHER], true)): ?>
          <li class="nav-item">
            <a class="nav-link <?= str_ends_with($currentScript, '/public/cottages.php') || str_ends_with($currentScript, '/public/cottage.php') ? 'active' : '' ?>"
               <?= str_ends_with($currentScript, '/public/cottages.php') || str_ends_with($currentScript, '/public/cottage.php') ? 'aria-current="page"' : '' ?>
               href="<?= e(BASE_URL) ?>/public/cottages.php">Cottages</a>
          </li>
          <li class="nav-item">
            <a class="nav-link <?= str_ends_with($currentScript, '/public/activities.php') ? 'active' : '' ?>"
               <?= str_ends_with($currentScript, '/public/activities.php') ? 'aria-current="page"' : '' ?>
               href="<?= e(BASE_URL) ?>/public/activities.php">Activities</a>
          </li>
        <?php endif; ?>
        <?php if (!in_array($navRole, [ROLE_GUEST, ROLE_RESEARCHER], true)): ?>
          <li class="nav-item">
            <a class="nav-link <?= str_ends_with($currentScript, '/public/training.php') ? 'active' : '' ?>"
               <?= str_ends_with($currentScript, '/public/training.php') ? 'aria-current="page"' : '' ?>
               href="<?= e(BASE_URL) ?>/public/training.php"><?= $navRole === ROLE_TRAINEE ? 'Training Schedule' : 'Training' ?></a>
          </li>
        <?php endif; ?>
        <?php if (!in_array($navRole, [ROLE_GUEST, ROLE_TRAINEE], true)): ?>
          <li class="nav-item">
            <a class="nav-link <?= str_ends_with($currentScript, '/public/research.php') ? 'active' : '' ?>"
               <?= str_ends_with($currentScript, '/public/research.php') ? 'aria-current="page"' : '' ?>
               href="<?= e(BASE_URL) ?>/public/research.php">Research</a>
          </li>
        <?php endif; ?>
        <li class="nav-item">
          <a class="nav-link <?= str_ends_with($currentScript, '/public/contact.php') ? 'active' : '' ?>"
             <?= str_ends_with($currentScript, '/public/contact.php') ? 'aria-current="page"' : '' ?>
             href="<?= e(BASE_URL) ?>/public/contact.php">Contact</a>
        </li>

        <?php if (isLoggedIn() && $navRole): ?>
          <li class="nav-item ms-xl-1">
            <a class="nav-link fw-semibold kb-nav-link-sand"
               href="<?= e(ROLE_DASHBOARDS[$navRole] ?? BASE_URL) ?>">Dashboard</a>
          </li>

          <?php if ($navRole === ROLE_ADMIN): ?>
            <li class="nav-item dropdown">
              <a class="nav-link dropdown-toggle" href="#" id="adminNavDropdown" role="button" data-bs-toggle="dropdown" aria-expanded="false">
                Manage
              </a>
              <ul class="dropdown-menu shadow-sm border" aria-labelledby="adminNavDropdown">
                <li><a class="dropdown-item" href="<?= e(BASE_URL) ?>/admin/reservations.php"><i class="bi bi-calendar-check me-2"></i>Reservations</a></li>
                <li><a class="dropdown-item" href="<?= e(BASE_URL) ?>/admin/cottages.php"><i class="bi bi-house-door me-2"></i>Cottages & Blackouts</a></li>
                <li><a class="dropdown-item" href="<?= e(BASE_URL) ?>/admin/activities.php"><i class="bi bi-water me-2"></i>Water Activities</a></li>
                <li><a class="dropdown-item" href="<?= e(BASE_URL) ?>/admin/reviews.php"><i class="bi bi-star me-2"></i>Guest Reviews</a></li>
                <li><a class="dropdown-item" href="<?= e(BASE_URL) ?>/admin/training.php"><i class="bi bi-life-preserver me-2"></i>Training & Batches</a></li>
                <li><a class="dropdown-item" href="<?= e(BASE_URL) ?>/admin/enrollments.php"><i class="bi bi-person-badge me-2"></i>Enrollments</a></li>
                <li><a class="dropdown-item" href="<?= e(BASE_URL) ?>/admin/research.php"><i class="bi bi-journal-richtext me-2"></i>Research Reservations</a></li>
                <li><a class="dropdown-item" href="<?= e(BASE_URL) ?>/admin/payments.php"><i class="bi bi-credit-card me-2"></i>Payments & Verification</a></li>
                <li><a class="dropdown-item" href="<?= e(BASE_URL) ?>/admin/users.php"><i class="bi bi-people me-2"></i>Users</a></li>
                <li><a class="dropdown-item" href="<?= e(BASE_URL) ?>/admin/reports.php"><i class="bi bi-bar-chart-line me-2"></i>Reports & Analytics</a></li>
                <li><hr class="dropdown-divider"></li>
                <li><a class="dropdown-item" href="<?= e(BASE_URL) ?>/admin/settings.php"><i class="bi bi-gear me-2"></i>System Settings</a></li>
                <li><a class="dropdown-item" href="<?= e(BASE_URL) ?>/admin/activity_log.php"><i class="bi bi-clock-history me-2"></i>Activity Log</a></li>
              </ul>
            </li>
          <?php elseif ($navRole === ROLE_GUEST): ?>
            <li class="nav-item"><a class="nav-link" href="<?= e(BASE_URL) ?>/guest/cottages.php">Book Stay</a></li>
            <li class="nav-item"><a class="nav-link" href="<?= e(BASE_URL) ?>/guest/reservations.php">My Bookings</a></li>
          <?php elseif ($navRole === ROLE_STAFF): ?>
            <li class="nav-item"><a class="nav-link" href="<?= e(BASE_URL) ?>/staff/reservations.php">Check-Ins</a></li>
            <li class="nav-item"><a class="nav-link" href="<?= e(BASE_URL) ?>/staff/training.php">My Batches</a></li>
          <?php elseif ($navRole === ROLE_TRAINEE): ?>
            <li class="nav-item"><a class="nav-link" href="<?= e(BASE_URL) ?>/trainee/enrollments.php">My Enrollments</a></li>
          <?php elseif ($navRole === ROLE_RESEARCHER): ?>
            <li class="nav-item"><a class="nav-link" href="<?= e(BASE_URL) ?>/researcher/new-project.php">New Research</a></li>
            <li class="nav-item"><a class="nav-link" href="<?= e(BASE_URL) ?>/researcher/projects.php">My Research</a></li>
          <?php endif; ?>
        <?php endif; ?>
      </ul>

      <ul class="navbar-nav ms-xl-0 mb-2 mb-xl-0 align-items-xl-center gap-xl-2">
        <?php if (isLoggedIn() && $navUser): ?>
          <?php
          $msgLink = match ($navRole) {
              ROLE_ADMIN => BASE_URL . '/admin/messages.php',
              ROLE_STAFF => BASE_URL . '/staff/messages.php',
              default    => BASE_URL . '/guest/messages.php',
          };
          ?>
          <li class="nav-item">
            <a class="nav-link position-relative" href="<?= e($msgLink) ?>"
               aria-label="Messages<?= $navUnreadMsgs > 0 ? ', ' . (int)$navUnreadMsgs . ' unread' : '' ?>">
              <i class="bi bi-chat-dots" aria-hidden="true"></i>
              <span class="d-xl-none ms-1">Messages</span>
              <span class="badge bg-danger ms-1 kb-nav-badge kb-unread-msgs <?= $navUnreadMsgs > 0 ? '' : 'd-none' ?>" aria-hidden="true"><?= (int)$navUnreadMsgs ?></span>
            </a>
          </li>
          <li class="nav-item">
            <a class="nav-link position-relative" href="<?= e(BASE_URL) ?>/account/notifications.php"
               aria-label="Notifications<?= $navUnreadNotifs > 0 ? ', ' . (int)$navUnreadNotifs . ' unread' : '' ?>">
              <i class="bi bi-bell" aria-hidden="true"></i>
              <span class="d-xl-none ms-1">Notifications</span>
              <span class="badge bg-warning text-dark ms-1 kb-nav-badge kb-unread-notifs <?= $navUnreadNotifs > 0 ? '' : 'd-none' ?>" aria-hidden="true"><?= (int)$navUnreadNotifs ?></span>
            </a>
          </li>
          <li class="nav-item dropdown">
            <a class="nav-link dropdown-toggle d-flex align-items-center gap-2 kb-user-menu-btn" href="#" id="userNavMenu" role="button" data-bs-toggle="dropdown" aria-expanded="false">
              <i class="bi bi-person-circle" aria-hidden="true"></i>
              <span><?= e($navUser['first_name']) ?><span class="d-none d-xxl-inline"> <?= e($navUser['last_name']) ?></span></span>
            </a>
            <ul class="dropdown-menu dropdown-menu-end shadow-sm border" aria-labelledby="userNavMenu">
              <li class="px-3 py-2 border-bottom">
                <div class="fw-semibold small text-dark"><?= e($navUser['first_name'] . ' ' . $navUser['last_name']) ?></div>
                <div class="small text-muted"><?= e(ROLE_LABELS[$navRole] ?? ucfirst((string)$navRole)) ?></div>
              </li>
              <li><a class="dropdown-item mt-1" href="<?= e(BASE_URL) ?>/guest/profile.php"><i class="bi bi-person-vcard me-2" aria-hidden="true"></i>Profile &amp; History</a></li>
              <li><a class="dropdown-item" href="<?= e(BASE_URL) ?>/account/notifications.php"><i class="bi bi-bell me-2"></i>Notifications</a></li>
              <li><hr class="dropdown-divider"></li>
              <li>
                <form method="POST" action="<?= e(BASE_URL) ?>/api/auth/logout.php" class="m-0">
                  <?= csrfField() ?>
                  <button type="submit" class="dropdown-item text-danger">
                    <i class="bi bi-box-arrow-right me-2"></i>Sign Out
                  </button>
                </form>
              </li>
            </ul>
          </li>
        <?php else: ?>
          <li class="nav-item">
            <a class="nav-link text-nowrap" href="<?= e(BASE_URL) ?>/public/login.php">Sign In</a>
          </li>
          <li class="nav-item">
            <a class="kb-btn-sand text-nowrap" href="<?= e(BASE_URL) ?>/public/register.php">Create Account</a>
          </li>
        <?php endif; ?>
      </ul>
    </div>
  </div>
</nav>
