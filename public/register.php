<?php
/**
 * ============================================================
 * WAVERESERVE — Registration Page (Phase 3)
 * ============================================================
 * Supports self-registration for Guest/Client, Lifeguard Trainee,
 * and Researcher/Student, initializing role-specific extended
 * profile records atomically.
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

$registrationEnabled = getSetting('registration_enabled', '1') === '1';
$pageTitle = 'Create Account — ' . APP_NAME;
$errors = [];
$preRole = (string)($_GET['role'] ?? '');
$defaultRole = in_array($preRole, [ROLE_GUEST, ROLE_TRAINEE, ROLE_RESEARCHER], true) ? $preRole : ROLE_GUEST;

$old = [
    'first_name'              => '',
    'last_name'               => '',
    'email'                   => '',
    'phone'                   => '',
    'role'                    => $defaultRole,
    'swimming_level'          => 'intermediate',
    'emergency_contact_name'  => '',
    'emergency_contact_phone' => '',
    'institution'             => '',
    'program'                 => '',
];

if (($_SERVER['REQUEST_METHOD'] ?? 'GET') === 'POST') {
    if (!$registrationEnabled) {
        $errors[] = 'New account registration is currently disabled by the administrator.';
    } elseif (!validateCSRFToken((string)($_POST['csrf_token'] ?? ''))) {
        $errors[] = 'Your form session expired. Please refresh and try again.';
    } else {
        $old['first_name']              = trim((string)($_POST['first_name'] ?? ''));
        $old['last_name']               = trim((string)($_POST['last_name'] ?? ''));
        $old['email']                   = trim(strtolower((string)($_POST['email'] ?? '')));
        $old['phone']                   = trim((string)($_POST['phone'] ?? ''));
        $old['role']                    = (string)($_POST['role'] ?? ROLE_GUEST);
        $old['swimming_level']          = (string)($_POST['swimming_level'] ?? 'intermediate');
        $old['emergency_contact_name']  = trim((string)($_POST['emergency_contact_name'] ?? ''));
        $old['emergency_contact_phone'] = trim((string)($_POST['emergency_contact_phone'] ?? ''));
        $old['institution']             = trim((string)($_POST['institution'] ?? ''));
        $old['program']                 = trim((string)($_POST['program'] ?? ''));

        $password        = (string)($_POST['password'] ?? '');
        $confirmPassword = (string)($_POST['confirm_password'] ?? '');

        if ($old['first_name'] === '') $errors[] = 'First name is required.';
        if ($old['last_name'] === '')  $errors[] = 'Last name is required.';
        if ($old['email'] === '') {
            $errors[] = 'Email address is required.';
        } elseif (!filter_var($old['email'], FILTER_VALIDATE_EMAIL)) {
            $errors[] = 'Please enter a valid email address.';
        }
        if (strlen($password) < 8) {
            $errors[] = 'Password must be at least 8 characters long.';
        }
        if ($password !== $confirmPassword) {
            $errors[] = 'Passwords do not match.';
        }
        if (empty($_POST['agree_terms'])) {
            $errors[] = 'You must agree to the Terms & Conditions and Data Privacy Policy to create an account.';
        }

        // Prevent privilege escalation: only guest, trainee, and researcher allowed
        $allowedRoles = [ROLE_GUEST, ROLE_TRAINEE, ROLE_RESEARCHER];
        if (!in_array($old['role'], $allowedRoles, true)) {
            $old['role'] = ROLE_GUEST;
        }

        $allowedSwimLevels = ['beginner', 'intermediate', 'advanced', 'competitive'];
        if (!in_array($old['swimming_level'], $allowedSwimLevels, true)) {
            $old['swimming_level'] = 'intermediate';
        }

        if (empty($errors)) {
            $db = db();
            $stmtCheck = $db->prepare('SELECT COUNT(*) FROM users WHERE LOWER(email) = ?');
            $stmtCheck->execute([$old['email']]);
            if ((int)$stmtCheck->fetchColumn() > 0) {
                $errors[] = 'An account with this email address already exists.';
            }
        }

        if (empty($errors)) {
            $db = db();
            try {
                $db->beginTransaction();

                $hash = password_hash($password, PASSWORD_DEFAULT);
                $stmtInsert = $db->prepare(
                    'INSERT INTO users (first_name, last_name, email, phone, password_hash, role, is_active, email_verified_at)
                     VALUES (?, ?, ?, ?, ?, ?, 1, NOW())'
                );
                $stmtInsert->execute([
                    $old['first_name'],
                    $old['last_name'],
                    $old['email'],
                    $old['phone'] !== '' ? $old['phone'] : null,
                    $hash,
                    $old['role'],
                ]);

                $userId = (int)$db->lastInsertId();

                ensureRoleExtendedProfile($userId, $old['role'], [
                    'swimming_level'          => $old['swimming_level'],
                    'emergency_contact_name'  => $old['emergency_contact_name'] ?: null,
                    'emergency_contact_phone' => $old['emergency_contact_phone'] ?: null,
                    'institution'             => $old['institution'] ?: 'Academic Institution',
                    'program'                 => $old['program'] ?: null,
                ]);

                createNotification(
                    $userId,
                    NOTIF_SYSTEM,
                    'Welcome to Konekta Balsa!',
                    'Your account is ready. Explore our floating cottages, water activities, and lifeguard schooling batches.',
                    ROLE_DASHBOARDS[$old['role']] ?? BASE_URL
                );

                $db->commit();

                $stmtUser = $db->prepare('SELECT * FROM users WHERE id = ? LIMIT 1');
                $stmtUser->execute([$userId]);
                $newUser = $stmtUser->fetch();

                if ($newUser) {
                    loginUser($newUser);
                    logActivity('User registered (' . $old['role'] . ')', 'users', $userId);
                    setFlash('success', 'Welcome to Konekta Balsa! Your account has been created.');
                    header('Location: ' . (ROLE_DASHBOARDS[$newUser['role']] ?? BASE_URL));
                    exit;
                }
            } catch (Throwable $e) {
                if ($db->inTransaction()) {
                    $db->rollBack();
                }
                error_log('Registration error: ' . $e->getMessage());
                $errors[] = 'We could not complete your registration right now. Please try again.';
            }
        }
    }
}

$roleOptions = [
    ['value' => ROLE_GUEST,      'label' => 'Guest / Client',                'desc' => 'Book floating cottages, guided water activities, and research access', 'icon' => 'bi-house-heart'],
    ['value' => ROLE_TRAINEE,    'label' => 'Lifeguard Applicant / Trainee', 'desc' => 'Apply for open-water lifeguard certification batches',                'icon' => 'bi-life-preserver'],
    ['value' => ROLE_RESEARCHER, 'label' => 'Researcher / Student',          'desc' => 'Submit thesis or field study proposals and reserve research access',  'icon' => 'bi-journal-richtext'],
];

$authHeading     = 'Create your account';
$authLede        = 'Reserve floating cottages, enroll in lifeguard schooling, or schedule marine research access.';
$authDescription = 'Create your Konekta Balsa account — Kuya Jessie\'s Floating Houses';
$authCardClass   = 'kb-auth-card--wide';
$authBackLabel   = 'Resort Home';

$authScripts = <<<'HTML'
<script>
(function () {
  var trainee = document.getElementById('traineeExtra');
  var researcher = document.getElementById('researcherExtra');
  function sync() {
    var checked = document.querySelector('input[name="role"]:checked');
    var role = checked ? checked.value : '';
    if (trainee) trainee.hidden = role !== 'trainee';
    if (researcher) researcher.hidden = role !== 'researcher';
  }
  document.querySelectorAll('input[name="role"]').forEach(function (radio) {
    radio.addEventListener('change', sync);
  });
  sync();
})();
</script>
HTML;

include __DIR__ . '/../includes/auth_header.php';
?>

  <?php if (!$registrationEnabled): ?>
    <div class="alert alert-warning py-2 px-3 mb-3 kb-flash" role="alert">
      <i class="bi bi-exclamation-triangle me-1" aria-hidden="true"></i>
      New account registration is currently disabled by the administrator.
    </div>
  <?php elseif (!empty($errors)): ?>
    <div class="alert alert-danger py-2 px-3 mb-3 kb-flash" role="alert">
      <?php foreach ($errors as $err): ?>
        <div><i class="bi bi-exclamation-circle me-1" aria-hidden="true"></i><?= e($err) ?></div>
      <?php endforeach; ?>
    </div>
  <?php endif; ?>

  <?php if ($registrationEnabled): ?>
  <form method="POST" action="" id="registerForm">
    <?= csrfField() ?>

    <div class="row g-3">
      <div class="col-sm-6">
        <label for="first_name" class="kb-label">First name</label>
        <input type="text" class="form-control kb-input" id="first_name" name="first_name"
               value="<?= e($old['first_name']) ?>" placeholder="Juan" required autocomplete="given-name" />
      </div>
      <div class="col-sm-6">
        <label for="last_name" class="kb-label">Last name</label>
        <input type="text" class="form-control kb-input" id="last_name" name="last_name"
               value="<?= e($old['last_name']) ?>" placeholder="Dela Cruz" required autocomplete="family-name" />
      </div>
    </div>

    <div class="row g-3 mt-1">
      <div class="col-sm-7">
        <label for="email" class="kb-label">Email address</label>
        <input type="email" class="form-control kb-input" id="email" name="email"
               value="<?= e($old['email']) ?>" placeholder="you@example.com" required autocomplete="email" />
      </div>
      <div class="col-sm-5">
        <label for="phone" class="kb-label">Mobile number <span class="text-muted fw-normal">(optional)</span></label>
        <input type="tel" class="form-control kb-input" id="phone" name="phone"
               value="<?= e($old['phone']) ?>" placeholder="0917 000 0000" autocomplete="tel" />
      </div>
    </div>

    <div class="row g-3 mt-1">
      <div class="col-sm-6">
        <label for="password" class="kb-label">Password</label>
        <div class="kb-pw">
          <input type="password" class="form-control kb-input" id="password" name="password"
                 placeholder="At least 8 characters" required minlength="8" autocomplete="new-password" />
          <button type="button" class="kb-pw-toggle" data-pw-toggle
                  aria-controls="password" aria-label="Show password">
            <i class="bi bi-eye" aria-hidden="true"></i>
          </button>
        </div>
      </div>
      <div class="col-sm-6">
        <label for="confirm_password" class="kb-label">Confirm password</label>
        <div class="kb-pw">
          <input type="password" class="form-control kb-input" id="confirm_password" name="confirm_password"
                 placeholder="Re-enter password" required autocomplete="new-password" />
          <button type="button" class="kb-pw-toggle" data-pw-toggle
                  aria-controls="confirm_password" aria-label="Show confirmation password">
            <i class="bi bi-eye" aria-hidden="true"></i>
          </button>
        </div>
      </div>
    </div>

    <fieldset class="mt-4 mb-0">
      <legend class="kb-label d-block w-auto float-none mb-2">Account purpose / role</legend>
      <?php foreach ($roleOptions as $ro):
          $checked = ($old['role'] === $ro['value']) ? 'checked' : '';
      ?>
        <label class="kb-role-option">
          <input type="radio" name="role" value="<?= e($ro['value']) ?>" <?= $checked ?> />
          <span>
            <span class="kb-role-title"><i class="bi <?= $ro['icon'] ?> me-1" aria-hidden="true"></i><?= e($ro['label']) ?></span>
            <span class="kb-role-desc"><?= e($ro['desc']) ?></span>
          </span>
        </label>
      <?php endforeach; ?>
    </fieldset>

    <div id="traineeExtra" class="kb-role-extra">
      <div class="small fw-semibold mb-2">Lifeguard applicant details</div>
      <div class="row g-2">
        <div class="col-sm-4">
          <label for="swimming_level" class="kb-label">Swimming level</label>
          <select class="form-select kb-select" id="swimming_level" name="swimming_level">
            <?php foreach (['beginner' => 'Beginner', 'intermediate' => 'Intermediate', 'advanced' => 'Advanced', 'competitive' => 'Competitive'] as $k => $lbl): ?>
              <option value="<?= $k ?>" <?= $old['swimming_level'] === $k ? 'selected' : '' ?>><?= $lbl ?></option>
            <?php endforeach; ?>
          </select>
        </div>
        <div class="col-sm-4">
          <label for="emergency_contact_name" class="kb-label">Emergency contact</label>
          <input type="text" class="form-control kb-input" id="emergency_contact_name" name="emergency_contact_name"
                 value="<?= e($old['emergency_contact_name']) ?>" placeholder="Full name" />
        </div>
        <div class="col-sm-4">
          <label for="emergency_contact_phone" class="kb-label">Emergency phone</label>
          <input type="tel" class="form-control kb-input" id="emergency_contact_phone" name="emergency_contact_phone"
                 value="<?= e($old['emergency_contact_phone']) ?>" placeholder="0917..." />
        </div>
      </div>
    </div>

    <div id="researcherExtra" class="kb-role-extra" hidden>
      <div class="small fw-semibold mb-2">Academic / Research Affiliation</div>
      <div class="row g-2">
        <div class="col-sm-7">
          <label for="institution" class="kb-label">University / Institution</label>
          <input type="text" class="form-control kb-input" id="institution" name="institution"
                 value="<?= e($old['institution']) ?>" placeholder="e.g., Batangas State University" />
        </div>
        <div class="col-sm-5">
          <label for="program" class="kb-label">Degree / Department <span class="text-muted fw-normal">(optional)</span></label>
          <input type="text" class="form-control kb-input" id="program" name="program"
                 value="<?= e($old['program']) ?>" placeholder="e.g., BS Marine Biology" />
        </div>
      </div>
    </div>

    <div class="form-check mt-3">
      <input class="form-check-input" type="checkbox" id="agree_terms" name="agree_terms" value="1" required
             <?= !empty($_POST['agree_terms']) ? 'checked' : '' ?> />
      <label class="form-check-label small" for="agree_terms">
        I have read and agree to the
        <a href="<?= e(BASE_URL) ?>/public/terms.php" target="_blank" rel="noopener noreferrer">Terms &amp; Conditions</a>
        and
        <a href="<?= e(BASE_URL) ?>/public/privacy.php" target="_blank" rel="noopener noreferrer">Data Privacy Policy</a>.
      </label>
    </div>

    <button type="submit" class="kb-btn-primary w-100 mt-3">Create Account</button>
  </form>

  <?php if (isGoogleOAuthConfigured()): ?>
    <div class="kb-auth-divider" aria-hidden="true"><span>or</span></div>
    <a href="<?= e(BASE_URL) ?>/api/auth/google.php?role=<?= e($old['role']) ?>" class="kb-btn-google w-100">
      <svg width="18" height="18" viewBox="0 0 48 48" aria-hidden="true">
        <path fill="#EA4335" d="M24 9.5c3.54 0 6.71 1.22 9.21 3.6l6.85-6.85C35.9 2.38 30.47 0 24 0 14.62 0 6.51 5.38 2.56 13.22l7.98 6.19C12.43 13.72 17.74 9.5 24 9.5z"/>
        <path fill="#4285F4" d="M46.98 24.55c0-1.57-.15-3.09-.38-4.55H24v9.02h12.94c-.58 2.96-2.26 5.48-4.78 7.18l7.73 6c4.51-4.18 7.09-10.36 7.09-17.65z"/>
        <path fill="#FBBC05" d="M10.53 28.59c-.48-1.45-.76-2.99-.76-4.59s.27-3.14.76-4.59l-7.98-6.19C.92 16.46 0 20.12 0 24c0 3.88.92 7.54 2.56 10.78l7.97-6.19z"/>
        <path fill="#34A853" d="M24 48c6.48 0 11.93-2.13 15.89-5.81l-7.73-6c-2.15 1.45-4.92 2.3-8.16 2.3-6.26 0-11.57-4.22-13.47-9.91l-7.98 6.19C6.51 42.62 14.62 48 24 48z"/>
      </svg>
      Continue with Google
    </a>
  <?php endif; ?>
  <?php endif; ?>

  <p class="kb-auth-switch">
    Already registered?
    <a href="<?= e(BASE_URL) ?>/public/login.php">Sign in</a>
  </p>

<?php include __DIR__ . '/../includes/auth_footer.php'; ?>
