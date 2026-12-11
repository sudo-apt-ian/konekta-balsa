<?php
/**
 * ============================================================
 * WAVERESERVE — Forgot Password Page (6-Digit Email Code)
 * ============================================================
 * Generates a one-time 6-digit verification code (stored as a
 * SHA-256 hash in password_resets, 15-minute expiry) and sends
 * it to the user's email via Gmail SMTP (includes/mailer.php).
 *
 * When running locally on XAMPP without SMTP credentials in
 * config/mail.php yet, passes the code into the local developer
 * preview on reset_password.php (guarded by isLocalDevRequest).
 * ============================================================
 */
require_once __DIR__ . '/../config/session.php';
require_once __DIR__ . '/../config/database.php';
require_once __DIR__ . '/../config/constants.php';
require_once __DIR__ . '/../includes/functions.php';
require_once __DIR__ . '/../includes/auth.php';
require_once __DIR__ . '/../includes/mailer.php';

if (isLoggedIn()) {
    $role = currentUserRole();
    header('Location: ' . (ROLE_DASHBOARDS[$role] ?? BASE_URL));
    exit;
}

$pageTitle = 'Forgot Password — ' . APP_NAME;
$error     = '';
$email     = trim(strtolower((string)($_POST['email'] ?? $_GET['email'] ?? ($_SESSION['_kb_forgot_email'] ?? ''))));
unset($_SESSION['_kb_forgot_email']);

if (($_SERVER['REQUEST_METHOD'] ?? 'GET') === 'POST') {
    if (!validateCSRFToken((string)($_POST['csrf_token'] ?? ''))) {
        $_SESSION['_kb_forgot_email'] = $email;
        setFlash('danger', 'Your session expired. Please try again.');
        header('Location: ' . BASE_URL . '/public/forgot_password.php', true, 303);
        exit;
    } elseif ($email === '' || !isValidEmail($email)) {
        $_SESSION['_kb_forgot_email'] = $email;
        setFlash('danger', 'Please enter a valid email address.');
        header('Location: ' . BASE_URL . '/public/forgot_password.php', true, 303);
        exit;
    } else {
        $result = createPasswordResetCode($email, true);
        $isLocalDev = isLocalDevRequest($_SERVER);

        // Clear any stale dev preview code from a previous attempt
        unset($_SESSION['_kb_local_dev_code'], $_SESSION['_kb_local_dev_mail_error']);

        $_SESSION['_kb_reset_email'] = $email;

        if ($result['created'] && $result['code'] !== null && $result['user'] !== null) {
            $code = $result['code'];
            $user = $result['user'];

            $mailResult = sendPasswordResetCodeEmail(
                $user['email'],
                (string)$user['first_name'],
                $code,
                PASSWORD_RESET_CODE_EXPIRY_MINUTES
            );

            $_SESSION['_kb_reset_cooldown_until'] = time() + PASSWORD_RESET_RESEND_COOLDOWN_SECONDS;

            // SECURITY: never expose the verification code to remote visitors.
            // Only show a local XAMPP preview when browsing from localhost AND SMTP did not send.
            if ($isLocalDev && !$mailResult['sent']) {
                $_SESSION['_kb_local_dev_code'] = $code;
                $_SESSION['_kb_local_dev_mail_error'] = $mailResult['error'] ?? null;
            } elseif (!$mailResult['sent']) {
                error_log('Password reset code email failed for ' . $email . ': ' . ($mailResult['error'] ?? 'unknown error'));
            }

            logActivity('Password reset code requested for ' . $email, 'password_resets');
        } elseif ($result['reason'] === 'cooldown') {
            $_SESSION['_kb_reset_cooldown_until'] = time() + (int)$result['cooldown_remaining'];
        }

        // Always show a neutral message (no account enumeration) and proceed to code entry
        setFlash(
            'success',
            'If an active account matches ' . $email . ', a 6-digit verification code has been sent to your email.'
        );
        header('Location: ' . BASE_URL . '/public/reset_password.php');
        exit;
    }
}

$authHeading     = 'Reset your password';
$authLede        = 'Enter the email address on your account and we will send a 6-digit verification code to your inbox.';
$authDescription = 'Reset your Konekta Balsa password with a 6-digit email verification code';
$authBackHref    = BASE_URL . '/public/login.php';
$authBackLabel   = 'Back to sign in';

include __DIR__ . '/../includes/auth_header.php';
$flash = getFlash();
?>

  <?php if ($flash): ?>
    <div class="alert alert-<?= e($flash['type'] === 'error' ? 'danger' : $flash['type']) ?> py-2 px-3 mb-3 kb-flash" role="alert">
      <i class="bi bi-exclamation-circle me-1" aria-hidden="true"></i><?= e($flash['message']) ?>
    </div>
  <?php endif; ?>

  <?php if ($error): ?>
    <div class="alert alert-danger py-2 px-3 mb-3 kb-flash" role="alert">
      <i class="bi bi-exclamation-circle me-1" aria-hidden="true"></i><?= e($error) ?>
    </div>
  <?php endif; ?>

  <form method="POST" action="">
    <?= csrfField() ?>
    <div class="mb-3">
      <label for="email" class="kb-label">Email address</label>
      <input type="email" class="form-control kb-input" id="email" name="email"
             value="<?= e($email) ?>" placeholder="name@gmail.com" required autofocus autocomplete="email" />
    </div>
    <button type="submit" class="kb-btn-primary w-100">Send verification code</button>
  </form>

  <p class="kb-auth-switch">
    Already have a code?
    <a href="<?= e(BASE_URL) ?>/public/reset_password.php">Enter code</a>
  </p>

  <p class="kb-auth-switch mt-2">
    Remembered it?
    <a href="<?= e(BASE_URL) ?>/public/login.php">Sign in instead</a>
  </p>

<?php include __DIR__ . '/../includes/auth_footer.php'; ?>
