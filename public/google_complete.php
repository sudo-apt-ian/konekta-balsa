<?php
/**
 * ============================================================
 * KONEKTA BALSA — Complete Google Sign-Up (Role Selection)
 * ============================================================
 * Shown once to first-time Google users so they can choose
 * their role (Guest, Lifeguard Trainee, or Researcher) before
 * their account and extended profile are created.
 * ============================================================
 */
require_once __DIR__ . '/../config/session.php';
require_once __DIR__ . '/../config/database.php';
require_once __DIR__ . '/../config/constants.php';
require_once __DIR__ . '/../includes/functions.php';
require_once __DIR__ . '/../includes/auth.php';

if (isLoggedIn()) {
    $role = currentUserRole();
    header('Location: ' . (ROLE_DASHBOARDS[$role] ?? BASE_URL));
    exit;
}

$pending = $_SESSION['_kb_google_pending'] ?? null;
if (!is_array($pending) || empty($pending['email']) || (time() - (int)($pending['created_at'] ?? 0)) > 900) {
    unset($_SESSION['_kb_google_pending']);
    setFlash('warning', 'Your Google sign-up session expired. Please click Continue with Google again.');
    header('Location: ' . BASE_URL . '/public/login.php', true, 303);
    exit;
}

$preferredRole = (string)($_SESSION['_kb_google_preferred_role'] ?? ROLE_GUEST);
if (!in_array($preferredRole, [ROLE_GUEST, ROLE_TRAINEE, ROLE_RESEARCHER], true)) {
    $preferredRole = ROLE_GUEST;
}

$pageTitle = 'Choose Your Role — ' . APP_NAME;
$errors = [];

$old = [
    'first_name'              => (string)$pending['first_name'],
    'last_name'               => (string)$pending['last_name'],
    'phone'                   => '',
    'role'                    => $preferredRole,
    'swimming_level'          => 'intermediate',
    'emergency_contact_name'  => '',
    'emergency_contact_phone' => '',
    'institution'             => '',
    'program'                 => '',
];

if (($_SERVER['REQUEST_METHOD'] ?? 'GET') === 'POST') {
    if (!validateCSRFToken((string)($_POST['csrf_token'] ?? ''))) {
        $errors[] = 'Your form session expired. Please try again.';
    } else {
        $old['first_name']              = trim((string)($_POST['first_name'] ?? $pending['first_name']));
        $old['last_name']               = trim((string)($_POST['last_name'] ?? $pending['last_name']));
        $old['phone']                   = trim((string)($_POST['phone'] ?? ''));
        $old['role']                    = (string)($_POST['role'] ?? ROLE_GUEST);
        $old['swimming_level']          = (string)($_POST['swimming_level'] ?? 'intermediate');
        $old['emergency_contact_name']  = trim((string)($_POST['emergency_contact_name'] ?? ''));
        $old['emergency_contact_phone'] = trim((string)($_POST['emergency_contact_phone'] ?? ''));
        $old['institution']             = trim((string)($_POST['institution'] ?? ''));
        $old['program']                 = trim((string)($_POST['program'] ?? ''));

        if ($old['first_name'] === '') $errors[] = 'First name is required.';
        if ($old['last_name'] === '')  $errors[] = 'Last name is required.';

        // Prevent privilege escalation: only guest, trainee, researcher allowed
        if (!in_array($old['role'], [ROLE_GUEST, ROLE_TRAINEE, ROLE_RESEARCHER], true)) {
            $old['role'] = ROLE_GUEST;
        }
        if (!in_array($old['swimming_level'], ['beginner', 'intermediate', 'advanced', 'competitive'], true)) {
            $old['swimming_level'] = 'intermediate';
        }

        if (empty($errors)) {
            $db    = db();
            $email = strtolower(trim((string)$pending['email']));

            try {
                // Guard against duplicate creation if user submitted twice
                $stmtCheck = $db->prepare('SELECT * FROM users WHERE LOWER(email) = ? LIMIT 1');
                $stmtCheck->execute([$email]);
                $existing = $stmtCheck->fetch();

                if ($existing) {
                    unset($_SESSION['_kb_google_pending'], $_SESSION['_kb_google_preferred_role']);
                    loginUser($existing);
                    header('Location: ' . (ROLE_DASHBOARDS[$existing['role']] ?? BASE_URL), true, 303);
                    exit;
                }

                $db->beginTransaction();

                $randomHash = password_hash(bin2hex(random_bytes(24)), PASSWORD_BCRYPT);
                $stmtInsert = $db->prepare(
                    'INSERT INTO users (first_name, last_name, email, phone, password_hash, role, is_active, email_verified_at)
                     VALUES (?, ?, ?, ?, ?, ?, 1, NOW())'
                );
                $stmtInsert->execute([
                    mb_substr($old['first_name'], 0, 100),
                    mb_substr($old['last_name'], 0, 100),
                    $email,
                    $old['phone'] !== '' ? $old['phone'] : null,
                    $randomHash,
                    $old['role'],
                ]);

                $userId = (int)$db->lastInsertId();

                ensureRoleExtendedProfile($userId, $old['role'], [
                    'swimming_level'          => $old['swimming_level'],
                    'emergency_contact_name'  => $old['emergency_contact_name'] ?: null,
                    'emergency_contact_phone' => $old['emergency_contact_phone'] ?: null,
                    'institution'             => $old['institution'] ?: null,
                    'program'                 => $old['program'] ?: null,
                ]);

                $db->commit();

                unset($_SESSION['_kb_google_pending'], $_SESSION['_kb_google_preferred_role']);

                $newUser = [
                    'id'         => $userId,
                    'first_name' => mb_substr($old['first_name'], 0, 100),
                    'last_name'  => mb_substr($old['last_name'], 0, 100),
                    'email'      => $email,
                    'role'       => $old['role'],
                ];

                loginUser($newUser);
                logActivity('User registered via Google (' . $old['role'] . ')', 'users', $userId);
                setFlash('success', 'Welcome to ' . APP_NAME . '! Your account has been created with Google.');
                header('Location: ' . (ROLE_DASHBOARDS[$old['role']] ?? BASE_URL), true, 303);
                exit;
            } catch (Throwable $e) {
                if ($db->inTransaction()) {
                    $db->rollBack();
                }
                error_log('Google complete registration error: ' . $e->getMessage());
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

$authHeading     = 'Almost there, ' . $old['first_name'] . '!';
$authLede        = 'Choose how you will use Konekta Balsa to finish setting up your Google account.';
$authDescription = 'Complete your Google sign-up — Kuya Jessie\'s Floating Houses';
$authCardClass   = 'kb-auth-card--wide';
$authBackLabel   = 'Back to Sign In';

$authScripts = <<<'HTML'
<script>
(function () {
  var trainee = document.getElementById('traineeExtra');
  var researcher = document.getElementById('researcherExtra');
  function sync() {
    var sel = document.querySelector('input[name="role"]:checked');
    var v = sel ? sel.value : 'guest';
    if (trainee) trainee.hidden = (v !== 'trainee');
    if (researcher) researcher.hidden = (v !== 'researcher');
  }
  document.querySelectorAll('input[name="role"]').forEach(function (r) {
    r.addEventListener('change', sync);
  });
  sync();
})();
</script>
HTML;

include __DIR__ . '/../includes/auth_header.php';
?>

  <div class="alert alert-light border d-flex align-items-center gap-2 py-2 px-3 mb-3 small">
    <i class="bi bi-check-circle-fill text-success" aria-hidden="true"></i>
    <span>Verified Google email: <strong><?= e($pending['email']) ?></strong></span>
  </div>

  <?php if (!empty($errors)): ?>
    <div class="alert alert-danger py-2 px-3 mb-3 kb-flash" role="alert">
      <ul class="mb-0 ps-3">
        <?php foreach ($errors as $err): ?>
          <li><?= e($err) ?></li>
        <?php endforeach; ?>
      </ul>
    </div>
  <?php endif; ?>

  <form method="POST" action="" id="googleCompleteForm">
    <?= csrfField() ?>

    <div class="row g-3">
      <div class="col-sm-4">
        <label for="first_name" class="kb-label">First name</label>
        <input type="text" class="form-control kb-input" id="first_name" name="first_name"
               value="<?= e($old['first_name']) ?>" required />
      </div>
      <div class="col-sm-4">
        <label for="last_name" class="kb-label">Last name</label>
        <input type="text" class="form-control kb-input" id="last_name" name="last_name"
               value="<?= e($old['last_name']) ?>" required />
      </div>
      <div class="col-sm-4">
        <label for="phone" class="kb-label">Phone <span class="text-muted fw-normal">(optional)</span></label>
        <input type="tel" class="form-control kb-input" id="phone" name="phone"
               value="<?= e($old['phone']) ?>" placeholder="0917 000 0000" autocomplete="tel" />
      </div>
    </div>

    <fieldset class="mt-4 mb-0">
      <legend class="kb-label d-block w-auto float-none mb-2">Choose your account purpose / role</legend>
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

    <div id="traineeExtra" class="kb-role-extra" hidden>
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

    <button type="submit" class="kb-btn-primary w-100 mt-4">Complete Sign Up</button>
  </form>

<?php include __DIR__ . '/../includes/auth_footer.php'; ?>
