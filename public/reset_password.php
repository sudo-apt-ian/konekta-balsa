<?php
/**
 * ============================================================
 * WAVERESERVE — Reset Password Page (6-Digit Code + Link Support)
 * ============================================================
 * Default flow: verifies and consumes a 6-digit email code
 * (SHA-256 hashed in password_resets, 15-min expiry, max 5 tries)
 * and updates the user's bcrypt password hash.
 *
 * Also remains backward-compatible with legacy ?token=... links.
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

$rawToken    = trim((string)($_GET['token'] ?? $_POST['token'] ?? ''));
$isTokenMode = $rawToken !== '';
$resetRow    = $isTokenMode ? verifyPasswordResetToken($rawToken) : null;

$pageTitle = 'Set New Password — ' . APP_NAME;
$error     = '';
$infoMsg   = '';
$email     = trim(strtolower((string)($_POST['email'] ?? $_GET['email'] ?? ($_SESSION['_kb_reset_email'] ?? ''))));
$codeInput = trim((string)($_POST['code'] ?? ''));

$isLocalDev = isLocalDevRequest($_SERVER);

if (($_SERVER['REQUEST_METHOD'] ?? 'GET') === 'POST') {
    $action = (string)($_POST['action'] ?? 'reset');
    $selfUrl = BASE_URL . '/public/reset_password.php' . ($isTokenMode ? ('?token=' . urlencode($rawToken)) : '');

    if (!validateCSRFToken((string)($_POST['csrf_token'] ?? ''))) {
        setFlash('error', 'Your session expired. Please try again.');
        header('Location: ' . $selfUrl, true, 303);
        exit;
    } elseif ($isTokenMode) {
        // Legacy token-link reset
        $newPassword     = (string)($_POST['password'] ?? '');
        $confirmPassword = (string)($_POST['confirm_password'] ?? '');

        if ($newPassword !== $confirmPassword) {
            setFlash('error', 'New password and confirmation do not match.');
            header('Location: ' . $selfUrl, true, 303);
            exit;
        } else {
            $res = consumePasswordResetToken($rawToken, $newPassword);
            if ($res['success']) {
                if ($resetRow) {
                    logActivity('User reset password via token', 'users', (int)$resetRow['user_id']);
                }
                setFlash('success', $res['message']);
                header('Location: ' . BASE_URL . '/public/login.php', true, 303);
                exit;
            }
            setFlash('error', $res['message']);
            header('Location: ' . $selfUrl, true, 303);
            exit;
        }
    } elseif ($action === 'resend') {
        // Resend 6-digit verification code
        if ($email === '' || !isValidEmail($email)) {
            setFlash('error', 'Please enter a valid email address to resend the code.');
        } else {
            $result = createPasswordResetCode($email, true);
            $_SESSION['_kb_reset_email'] = $email;

            if ($result['reason'] === 'cooldown') {
                $secs = (int)$result['cooldown_remaining'];
                $_SESSION['_kb_reset_cooldown_until'] = time() + $secs;
                setFlash('error', "Please wait {$secs} second(s) before requesting another code.");
            } else {
                unset($_SESSION['_kb_local_dev_code'], $_SESSION['_kb_local_dev_mail_error']);
                if ($result['created'] && $result['code'] !== null && $result['user'] !== null) {
                    $mailResult = sendPasswordResetCodeEmail(
                        $result['user']['email'],
                        (string)$result['user']['first_name'],
                        $result['code'],
                        PASSWORD_RESET_CODE_EXPIRY_MINUTES
                    );
                    $_SESSION['_kb_reset_cooldown_until'] = time() + PASSWORD_RESET_RESEND_COOLDOWN_SECONDS;

                    if ($isLocalDev && !$mailResult['sent']) {
                        $_SESSION['_kb_local_dev_code']       = $result['code'];
                        $_SESSION['_kb_local_dev_mail_error'] = $mailResult['error'] ?? null;
                    }
                    logActivity('Password reset code resent for ' . $email, 'password_resets');
                }
                setFlash('success', 'If an active account matches ' . $email . ', a new 6-digit code has been sent.');
            }
        }
        header('Location: ' . BASE_URL . '/public/reset_password.php', true, 303);
        exit;
    } else {
        // 6-digit code reset
        $newPassword     = (string)($_POST['password'] ?? '');
        $confirmPassword = (string)($_POST['confirm_password'] ?? '');
        $_SESSION['_kb_reset_email'] = $email;

        if ($newPassword !== $confirmPassword) {
            setFlash('error', 'New password and confirmation do not match.');
            header('Location: ' . BASE_URL . '/public/reset_password.php', true, 303);
            exit;
        } else {
            $ip  = (string)($_SERVER['REMOTE_ADDR'] ?? '127.0.0.1');
            $res = consumePasswordResetCode($email, $codeInput, $newPassword, $ip);
            if ($res['success']) {
                unset(
                    $_SESSION['_kb_reset_email'],
                    $_SESSION['_kb_reset_cooldown_until'],
                    $_SESSION['_kb_local_dev_code'],
                    $_SESSION['_kb_local_dev_mail_error']
                );
                if (!empty($res['user_id'])) {
                    logActivity('User reset password via 6-digit email code', 'users', (int)$res['user_id']);
                }
                setFlash('success', $res['message']);
                header('Location: ' . BASE_URL . '/public/login.php', true, 303);
                exit;
            }
            setFlash('error', $res['message']);
            header('Location: ' . BASE_URL . '/public/reset_password.php', true, 303);
            exit;
        }
    }
}

$flash            = getFlash();
$localDevCode     = $isLocalDev ? ($_SESSION['_kb_local_dev_code'] ?? null) : null;
$localDevMailErr  = $isLocalDev ? ($_SESSION['_kb_local_dev_mail_error'] ?? null) : null;
$cooldownRem      = max(0, (int)($_SESSION['_kb_reset_cooldown_until'] ?? 0) - time());

if ($isTokenMode) {
    if ($resetRow) {
        $authHeading = 'Choose a new password';
        $authLede    = 'Setting the new password for ' . $resetRow['email'] . '.';
    } else {
        $authHeading = 'This link is no longer valid';
        $authLede    = 'Reset links expire after one hour and can only be used once.';
    }
} else {
    $authHeading = 'Enter verification code';
    $authLede    = $email !== ''
        ? 'Enter the 6-digit code sent to ' . $email . ' and choose a new password.'
        : 'Enter your email address, the 6-digit code from your inbox, and your new password.';
}

$authDescription = 'Set a new password for your Konekta Balsa account';
$authBackHref    = BASE_URL . '/public/forgot_password.php';
$authBackLabel   = 'Change email';

include __DIR__ . '/../includes/auth_header.php';
?>

  <?php if ($flash): ?>
    <div class="alert alert-<?= $flash['type'] === 'success' ? 'success' : ($flash['type'] === 'error' ? 'danger' : 'info') ?> py-2 px-3 mb-3 kb-flash" role="alert">
      <i class="bi bi-<?= $flash['type'] === 'success' ? 'check-circle' : 'info-circle' ?> me-1" aria-hidden="true"></i><?= e($flash['message']) ?>
    </div>
  <?php endif; ?>

  <?php if ($infoMsg): ?>
    <div class="alert alert-success py-2 px-3 mb-3 kb-flash" role="alert">
      <i class="bi bi-check-circle me-1" aria-hidden="true"></i><?= e($infoMsg) ?>
    </div>
  <?php endif; ?>

  <?php if ($error): ?>
    <div class="alert alert-danger py-2 px-3 mb-3 kb-flash" role="alert">
      <i class="bi bi-exclamation-circle me-1" aria-hidden="true"></i><?= e($error) ?>
    </div>
  <?php endif; ?>

  <?php if ($isTokenMode): ?>
    <?php if (!$resetRow): ?>
      <div class="alert alert-warning py-2 px-3 mb-3 kb-flash" role="alert">
        <i class="bi bi-exclamation-triangle me-1" aria-hidden="true"></i>
        This password reset link is invalid, expired, or has already been used.
      </div>
      <a href="<?= e(BASE_URL) ?>/public/forgot_password.php" class="kb-btn-primary w-100">
        Request a new reset code
      </a>
    <?php else: ?>
      <form method="POST" action="">
        <?= csrfField() ?>
        <input type="hidden" name="token" value="<?= e($rawToken) ?>" />

        <div class="mb-3">
          <label for="password" class="kb-label">New password</label>
          <div class="kb-pw">
            <input type="password" class="form-control kb-input" id="password" name="password"
                   minlength="8" required autofocus autocomplete="new-password" placeholder="At least 8 characters" />
            <button type="button" class="kb-pw-toggle" data-pw-toggle
                    aria-controls="password" aria-label="Show password">
              <i class="bi bi-eye" aria-hidden="true"></i>
            </button>
          </div>
        </div>

        <div class="mb-4">
          <label for="confirm_password" class="kb-label">Confirm new password</label>
          <div class="kb-pw">
            <input type="password" class="form-control kb-input" id="confirm_password" name="confirm_password"
                   minlength="8" required autocomplete="new-password" placeholder="Re-enter password" />
            <button type="button" class="kb-pw-toggle" data-pw-toggle
                    aria-controls="confirm_password" aria-label="Show confirmation password">
              <i class="bi bi-eye" aria-hidden="true"></i>
            </button>
          </div>
        </div>

        <button type="submit" class="kb-btn-primary w-100">Update password</button>
      </form>
    <?php endif; ?>

  <?php else: ?>

    <?php if ($localDevCode): ?>
      <div class="kb-mail-preview mb-3">
        <div class="fw-semibold mb-1">
          <i class="bi bi-envelope-paper me-1" aria-hidden="true"></i>Local XAMPP mail preview (SMTP not configured yet)
        </div>
        <p class="mb-2 text-muted small">
          Add your Gmail &amp; Google App Password in <code>config/mail.php</code> to deliver real emails. For local testing, your 6-digit code is:
        </p>
        <div class="text-center py-2 px-3 rounded border bg-white fw-bold" style="font-size:1.5rem;letter-spacing:0.35em;font-family:monospace;color:#0B2340;">
          <?= e($localDevCode) ?>
        </div>
        <?php if ($localDevMailErr): ?>
          <p class="mt-2 mb-0 text-muted" style="font-size:0.78rem;"><?= e($localDevMailErr) ?></p>
        <?php endif; ?>
      </div>
    <?php endif; ?>

    <form method="POST" action="">
      <?= csrfField() ?>
      <input type="hidden" name="action" value="reset" />

      <div class="mb-3">
        <label for="email" class="kb-label">Email address</label>
        <input type="email" class="form-control kb-input" id="email" name="email"
               value="<?= e($email) ?>" placeholder="name@gmail.com" required autocomplete="email" />
      </div>

      <div class="mb-3">
        <label for="code" class="kb-label">6-digit verification code</label>
        <input type="text" class="form-control kb-input text-center fw-semibold" id="code" name="code"
               value="<?= e($codeInput) ?>"
               inputmode="numeric" pattern="[0-9]{6}" maxlength="6"
               placeholder="000000" required autofocus autocomplete="one-time-code"
               style="font-size:1.25rem;letter-spacing:0.3em;font-family:monospace;" />
        <div class="form-text">Check your Gmail inbox (and Spam folder). Code expires in <?= (int)PASSWORD_RESET_CODE_EXPIRY_MINUTES ?> minutes.</div>
      </div>

      <div class="mb-3">
        <label for="password" class="kb-label">New password</label>
        <div class="kb-pw">
          <input type="password" class="form-control kb-input" id="password" name="password"
                 minlength="8" required autocomplete="new-password" placeholder="At least 8 characters" />
          <button type="button" class="kb-pw-toggle" data-pw-toggle
                  aria-controls="password" aria-label="Show password">
            <i class="bi bi-eye" aria-hidden="true"></i>
          </button>
        </div>
      </div>

      <div class="mb-4">
        <label for="confirm_password" class="kb-label">Confirm new password</label>
        <div class="kb-pw">
          <input type="password" class="form-control kb-input" id="confirm_password" name="confirm_password"
                 minlength="8" required autocomplete="new-password" placeholder="Re-enter password" />
          <button type="button" class="kb-pw-toggle" data-pw-toggle
                  aria-controls="confirm_password" aria-label="Show confirmation password">
            <i class="bi bi-eye" aria-hidden="true"></i>
          </button>
        </div>
      </div>

      <button type="submit" class="kb-btn-primary w-100">Verify code &amp; update password</button>
    </form>

    <form method="POST" action="" class="mt-3 text-center">
      <?= csrfField() ?>
      <input type="hidden" name="action" value="resend" />
      <input type="hidden" name="email" id="resend-email" value="<?= e($email) ?>" />
      <button type="submit" id="kb-resend-btn" class="btn btn-link btn-sm text-decoration-none p-0"
              <?= $cooldownRem > 0 ? 'disabled' : '' ?>>
        <?php if ($cooldownRem > 0): ?>
          Resend code in <span id="kb-resend-timer"><?= (int)$cooldownRem ?></span>s
        <?php else: ?>
          Didn't get the code? Resend verification code
        <?php endif; ?>
      </button>
    </form>

    <?php
    $authScripts = <<<'HTML'
<script>
(function () {
  var codeEl = document.getElementById('code');
  if (codeEl) {
    codeEl.addEventListener('input', function () {
      this.value = this.value.replace(/\D+/g, '').slice(0, 6);
    });
  }
  var emailEl = document.getElementById('email');
  var resendEmailEl = document.getElementById('resend-email');
  if (emailEl && resendEmailEl) {
    emailEl.addEventListener('input', function () {
      resendEmailEl.value = this.value.trim();
    });
  }
  var btn = document.getElementById('kb-resend-btn');
  var timer = document.getElementById('kb-resend-timer');
  if (btn && timer) {
    var left = parseInt(timer.textContent, 10) || 0;
    var iv = setInterval(function () {
      left -= 1;
      if (left <= 0) {
        clearInterval(iv);
        btn.disabled = false;
        btn.textContent = "Didn't get the code? Resend verification code";
      } else {
        timer.textContent = String(left);
      }
    }, 1000);
  }
})();
</script>
HTML;
    ?>
  <?php endif; ?>

<?php include __DIR__ . '/../includes/auth_footer.php'; ?>
