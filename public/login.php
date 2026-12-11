<?php
/**
 * ============================================================
 * WAVERESERVE — Sign In Page (Phase 3)
 * ============================================================
 * Features brute-force login throttling, CSRF validation,
 * functional 14-day Remember Me cookie, password reset link,
 * and a read-only Academic Evaluation Role Quick-Fill.
 * ============================================================
 */
require_once __DIR__ . '/../config/session.php';
require_once __DIR__ . '/../config/database.php';
require_once __DIR__ . '/../config/constants.php';
require_once __DIR__ . '/../config/google_oauth.php';
require_once __DIR__ . '/../includes/functions.php';
require_once __DIR__ . '/../includes/auth.php';

if (isLoggedIn()) {
    $role = currentUserRole();
    header('Location: ' . (ROLE_DASHBOARDS[$role] ?? BASE_URL));
    exit;
}

$pageTitle = 'Sign In — ' . APP_NAME;
$error = '';
$email = (string)($_SESSION['_kb_login_email'] ?? '');
unset($_SESSION['_kb_login_email']);

if (($_SERVER['REQUEST_METHOD'] ?? 'GET') === 'POST') {
    $email    = trim(strtolower((string)($_POST['email'] ?? '')));
    $password = (string)($_POST['password'] ?? '');
    $remember = !empty($_POST['remember']);
    $ip       = $_SERVER['REMOTE_ADDR'] ?? '127.0.0.1';

    if (!validateCSRFToken((string)($_POST['csrf_token'] ?? ''))) {
        $_SESSION['_kb_login_email'] = $email;
        setFlash('danger', 'Your form session expired. Please try signing in again.');
        header('Location: ' . BASE_URL . '/public/login.php', true, 303);
        exit;
    } else {
        $result = authenticateUser($email, $password, $ip);
        if ($result['success'] && $result['user']) {
            $user = $result['user'];
            loginUser($user);

            if ($remember) {
                $cookieParams = session_get_cookie_params();
                setcookie(
                    session_name(),
                    session_id(),
                    [
                        'expires'  => time() + (14 * 86400),
                        'path'     => $cookieParams['path'] ?: '/',
                        'domain'   => $cookieParams['domain'] ?: '',
                        'secure'   => (bool)$cookieParams['secure'],
                        'httponly' => true,
                        'samesite' => 'Lax',
                    ]
                );
            }

            logActivity('User signed in', 'users', (int)$user['id']);
            $redirect = ROLE_DASHBOARDS[$user['role']] ?? BASE_URL;
            header('Location: ' . $redirect, true, 303);
            exit;
        } else {
            $_SESSION['_kb_login_email'] = $email;
            setFlash('danger', $result['error'] ?? 'Invalid email or password.');
            header('Location: ' . BASE_URL . '/public/login.php', true, 303);
            exit;
        }
    }
}

$authHeading     = 'Welcome back';
$authLede        = 'Sign in to manage your cottage stays and lifeguard training cohorts.';
$authDescription = 'Sign in to Konekta Balsa — Kuya Jessie\'s Floating Houses';
$authBackLabel   = 'Resort Home';

include __DIR__ . '/../includes/auth_header.php';
?>

  <?php if ($error): ?>
    <div class="alert alert-danger py-2 px-3 mb-3 kb-flash" role="alert">
      <i class="bi bi-exclamation-circle me-1" aria-hidden="true"></i><?= e($error) ?>
    </div>
  <?php endif; ?>

  <?php
  $flash = getFlash();
  if ($flash):
  ?>
    <div class="alert alert-<?= e($flash['type']) ?> py-2 px-3 mb-3 kb-flash" role="alert">
      <?= e($flash['message']) ?>
    </div>
  <?php endif; ?>

  <form method="POST" action="" id="loginForm">
    <?= csrfField() ?>

    <div class="mb-3">
      <label for="email" class="kb-label">Email address</label>
      <input type="email" class="form-control kb-input" id="email" name="email"
             value="<?= e($email) ?>" placeholder="name@example.com" required autofocus autocomplete="email" />
    </div>

    <div class="mb-3">
      <div class="d-flex justify-content-between align-items-center">
        <label for="password" class="kb-label mb-1">Password</label>
        <a href="<?= e(BASE_URL) ?>/public/forgot_password.php" class="small fw-semibold">Forgot password?</a>
      </div>
      <div class="kb-pw">
        <input type="password" class="form-control kb-input" id="password" name="password"
               placeholder="Enter your password" required autocomplete="current-password" />
        <button type="button" class="kb-pw-toggle" data-pw-toggle
                aria-controls="password" aria-label="Show password">
          <i class="bi bi-eye" aria-hidden="true"></i>
        </button>
      </div>
    </div>

    <div class="form-check mb-4">
      <input class="form-check-input" type="checkbox" id="remember" name="remember" value="1" />
      <label class="form-check-label small" for="remember">Keep me signed in for 14 days</label>
    </div>

    <button type="submit" class="kb-btn-primary w-100">Sign In</button>
  </form>

  <?php if (isGoogleOAuthConfigured()): ?>
    <div class="kb-auth-divider" aria-hidden="true"><span>or</span></div>
    <a href="<?= e(BASE_URL) ?>/api/auth/google.php" class="kb-btn-google w-100">
      <svg width="18" height="18" viewBox="0 0 48 48" aria-hidden="true">
        <path fill="#EA4335" d="M24 9.5c3.54 0 6.71 1.22 9.21 3.6l6.85-6.85C35.9 2.38 30.47 0 24 0 14.62 0 6.51 5.38 2.56 13.22l7.98 6.19C12.43 13.72 17.74 9.5 24 9.5z"/>
        <path fill="#4285F4" d="M46.98 24.55c0-1.57-.15-3.09-.38-4.55H24v9.02h12.94c-.58 2.96-2.26 5.48-4.78 7.18l7.73 6c4.51-4.18 7.09-10.36 7.09-17.65z"/>
        <path fill="#FBBC05" d="M10.53 28.59c-.48-1.45-.76-2.99-.76-4.59s.27-3.14.76-4.59l-7.98-6.19C.92 16.46 0 20.12 0 24c0 3.88.92 7.54 2.56 10.78l7.97-6.19z"/>
        <path fill="#34A853" d="M24 48c6.48 0 11.93-2.13 15.89-5.81l-7.73-6c-2.15 1.45-4.92 2.3-8.16 2.3-6.26 0-11.57-4.22-13.47-9.91l-7.98 6.19C6.51 42.62 14.62 48 24 48z"/>
      </svg>
      Continue with Google
    </a>
  <?php endif; ?>

  <p class="kb-auth-switch">
    New to Konekta Balsa?
    <a href="<?= e(BASE_URL) ?>/public/register.php">Create an account</a>
  </p>

<?php include __DIR__ . '/../includes/auth_footer.php'; ?>
