<?php
/**
 * ============================================================
 * WAVERESERVE — User Profile, Security & History (Module 14)
 * ============================================================
 * Shared across all 5 roles (Admin, Staff, Guest, Trainee,
 * Researcher). Supports personal info updates, avatar upload,
 * role-specific extended profile (trainee/researcher), password
 * changes, and live booking/enrollment/research/payment history.
 * ============================================================
 */
require_once __DIR__ . '/../config/session.php';
require_once __DIR__ . '/../config/database.php';
require_once __DIR__ . '/../config/constants.php';
require_once __DIR__ . '/../includes/functions.php';
require_once __DIR__ . '/../includes/auth.php';

requireRole([ROLE_GUEST, ROLE_STAFF, ROLE_ADMIN, ROLE_TRAINEE, ROLE_RESEARCHER]);

$db   = db();
$user = currentUser(true);
$uid  = (int)$user['id'];
$role = $user['role'];

$errors = [];

if (($_SERVER['REQUEST_METHOD'] ?? 'GET') === 'POST') {
    $action = (string)($_POST['form_action'] ?? '');

    if (!validateCSRFToken((string)($_POST['csrf_token'] ?? ''))) {
        $errors[] = 'Your session expired. Please refresh the page and try again.';
    } elseif ($action === 'update_profile') {
        $firstName = trim((string)($_POST['first_name'] ?? ''));
        $lastName  = trim((string)($_POST['last_name'] ?? ''));
        $phone     = trim((string)($_POST['phone'] ?? ''));
        $address   = trim((string)($_POST['address'] ?? ''));

        if ($firstName === '') $errors[] = 'First name is required.';
        if ($lastName === '')  $errors[] = 'Last name is required.';

        $avatarPath = $user['avatar'] ?? null;
        if (!empty($_FILES['avatar']['name']) && $_FILES['avatar']['error'] !== UPLOAD_ERR_NO_FILE) {
            $upload = handleFileUpload($_FILES['avatar'], 'avatars', ALLOWED_IMAGE_TYPES, AVATAR_MAX_SIZE);
            if ($upload['success']) {
                $avatarPath = $upload['filename'];
            } else {
                $errors[] = $upload['error'] ?? 'Avatar upload failed.';
            }
        }

        if (empty($errors)) {
            try {
                $db->beginTransaction();

                $stmtUpd = $db->prepare(
                    'UPDATE users
                     SET first_name = ?, last_name = ?, phone = ?, address = ?, avatar = ?
                     WHERE id = ?'
                );
                $stmtUpd->execute([
                    $firstName,
                    $lastName,
                    $phone !== '' ? $phone : null,
                    $address !== '' ? $address : null,
                    $avatarPath,
                    $uid,
                ]);

                if ($role === ROLE_TRAINEE) {
                    $birthdate = trim((string)($_POST['birthdate'] ?? ''));
                    $sex       = (string)($_POST['sex'] ?? '');
                    $swimLevel = (string)($_POST['swimming_level'] ?? 'intermediate');
                    $emergName = trim((string)($_POST['emergency_contact_name'] ?? ''));
                    $emergTel  = trim((string)($_POST['emergency_contact_phone'] ?? ''));
                    $medNotes  = trim((string)($_POST['medical_notes'] ?? ''));

                    if (!in_array($sex, ['male', 'female', 'prefer_not_to_say'], true)) {
                        $sex = null;
                    }
                    if (!in_array($swimLevel, ['beginner', 'intermediate', 'advanced', 'competitive'], true)) {
                        $swimLevel = 'intermediate';
                    }

                    $stmtTr = $db->prepare(
                        'INSERT INTO trainee_profiles
                            (user_id, birthdate, sex, swimming_level, emergency_contact_name, emergency_contact_phone, medical_notes)
                         VALUES (?, ?, ?, ?, ?, ?, ?)
                         ON DUPLICATE KEY UPDATE
                            birthdate = VALUES(birthdate),
                            sex = VALUES(sex),
                            swimming_level = VALUES(swimming_level),
                            emergency_contact_name = VALUES(emergency_contact_name),
                            emergency_contact_phone = VALUES(emergency_contact_phone),
                            medical_notes = VALUES(medical_notes)'
                    );
                    $stmtTr->execute([
                        $uid,
                        $birthdate !== '' ? $birthdate : null,
                        $sex,
                        $swimLevel,
                        $emergName !== '' ? $emergName : null,
                        $emergTel !== '' ? $emergTel : null,
                        $medNotes !== '' ? $medNotes : null,
                    ]);
                } elseif ($role === ROLE_RESEARCHER) {
                    $institution = trim((string)($_POST['institution'] ?? ''));
                    $department  = trim((string)($_POST['department'] ?? ''));
                    $program     = trim((string)($_POST['program'] ?? ''));
                    $studentId   = trim((string)($_POST['student_or_faculty_id'] ?? ''));
                    $advName     = trim((string)($_POST['adviser_name'] ?? ''));
                    $advEmail    = trim((string)($_POST['adviser_email'] ?? ''));

                    $stmtRes = $db->prepare(
                        'INSERT INTO researcher_profiles
                            (user_id, institution, department, program, student_or_faculty_id, adviser_name, adviser_email)
                         VALUES (?, ?, ?, ?, ?, ?, ?)
                         ON DUPLICATE KEY UPDATE
                            institution = VALUES(institution),
                            department = VALUES(department),
                            program = VALUES(program),
                            student_or_faculty_id = VALUES(student_or_faculty_id),
                            adviser_name = VALUES(adviser_name),
                            adviser_email = VALUES(adviser_email)'
                    );
                    $stmtRes->execute([
                        $uid,
                        $institution !== '' ? $institution : 'Academic Institution',
                        $department !== '' ? $department : null,
                        $program !== '' ? $program : null,
                        $studentId !== '' ? $studentId : null,
                        $advName !== '' ? $advName : null,
                        $advEmail !== '' ? $advEmail : null,
                    ]);
                }

                $_SESSION['first_name'] = $firstName;
                $_SESSION['last_name']  = $lastName;

                logActivity('Updated user profile', 'users', $uid);
                $db->commit();

                setFlash('success', 'Your profile details have been saved.');
                header('Location: ' . $_SERVER['PHP_SELF']);
                exit;
            } catch (Throwable $e) {
                if ($db->inTransaction()) {
                    $db->rollBack();
                }
                error_log('Profile update error: ' . $e->getMessage());
                $errors[] = 'Could not save your profile right now. Please try again.';
            }
        }
    } elseif ($action === 'change_password') {
        $currentPw = (string)($_POST['current_password'] ?? '');
        $newPw     = (string)($_POST['new_password'] ?? '');
        $confirmPw = (string)($_POST['confirm_password'] ?? '');

        $res = changeUserPassword($uid, $currentPw, $newPw, $confirmPw);
        if ($res['success']) {
            logActivity('Changed account password', 'users', $uid);
            setFlash('success', $res['message']);
            header('Location: ' . $_SERVER['PHP_SELF']);
            exit;
        } else {
            $errors[] = $res['message'];
        }
    }
}

$user     = currentUser(true);
$extended = getExtendedProfile($uid, $role);

// Fetch user's booking / enrollment / research / payment history
$stmtReservations = $db->prepare(
    'SELECT r.id, r.reference_code, r.booking_type, r.check_in, r.check_out, r.guests_count,
            r.total_amount, r.amount_paid, r.balance, r.payment_status, r.status, r.created_at,
            c.name AS cottage_name
     FROM reservations r
     JOIN cottages c ON c.id = r.cottage_id
     WHERE r.user_id = ?
     ORDER BY r.created_at DESC
     LIMIT 20'
);
$stmtReservations->execute([$uid]);
$myReservations = $stmtReservations->fetchAll();

$stmtEnrollments = $db->prepare(
    'SELECT te.id, te.reference_code, te.enrollment_date, te.status, te.payment_status, te.amount_paid,
            te.final_grade, te.certificate_issued, tp.title AS program_title, ts.batch_code,
            ts.start_date, ts.end_date, cert.certificate_number
     FROM trainee_enrollments te
     JOIN training_schedules ts ON ts.id = te.schedule_id
     JOIN training_programs tp ON tp.id = ts.program_id
     LEFT JOIN certificates cert ON cert.enrollment_id = te.id
     WHERE te.user_id = ?
     ORDER BY te.created_at DESC'
);
$stmtEnrollments->execute([$uid]);
$myEnrollments = $stmtEnrollments->fetchAll();

$stmtResearch = $db->prepare(
    'SELECT rr.id, rr.reference_code, rr.title, rr.institution, rr.research_type,
            rr.start_date, rr.end_date, rr.fee, rr.payment_status, rr.status
     FROM research_reservations rr
     WHERE rr.user_id = ?
     ORDER BY rr.created_at DESC'
);
$stmtResearch->execute([$uid]);
$myResearch = $stmtResearch->fetchAll();

$stmtPayments = $db->prepare(
    'SELECT p.id, p.amount, p.payment_type, p.payment_method, p.is_demo, p.reference_number,
            p.status, p.created_at,
            r.reference_code AS res_ref,
            te.reference_code AS trn_ref,
            rr.reference_code AS rsh_ref
     FROM payments p
     LEFT JOIN reservations r ON r.id = p.reservation_id
     LEFT JOIN trainee_enrollments te ON te.id = p.enrollment_id
     LEFT JOIN research_reservations rr ON rr.id = p.research_id
     WHERE p.user_id = ?
     ORDER BY p.created_at DESC
     LIMIT 20'
);
$stmtPayments->execute([$uid]);
$myPayments = $stmtPayments->fetchAll();

$dashboardUrl = ROLE_DASHBOARDS[$role] ?? BASE_URL;
$roleLabel    = ROLE_LABELS[$role] ?? ucfirst((string)$role);
$displayName  = trim((string)$user['first_name'] . ' ' . (string)$user['last_name']);
$pageTitle    = 'Profile & History — ' . APP_NAME;
include __DIR__ . '/../includes/header.php';
?>

<section class="kb-page-header">
  <div class="container">
    <div class="d-flex flex-wrap justify-content-between align-items-end gap-3">
      <div class="d-flex align-items-center gap-3">
        <img src="<?= e(avatarUrl($user['avatar'] ?? null)) ?>" alt=""
             class="kb-avatar kb-avatar--lg" width="72" height="72" />
        <div>
          <span class="kb-eyebrow kb-eyebrow-sand"><?= e($roleLabel) ?> Account</span>
          <h1 class="display-6 mb-1"><?= e($displayName) ?></h1>
          <p class="mb-0">Keep your contact details current, review your booking ledger, and manage account security.</p>
        </div>
      </div>
      <a href="<?= e($dashboardUrl) ?>" class="btn btn-outline-light">
        <i class="bi bi-arrow-left me-1" aria-hidden="true"></i>Back to Dashboard
      </a>
    </div>
  </div>
</section>

<section class="kb-section">
  <div class="container">
    <?php if (!empty($errors)): ?>
      <div class="alert alert-danger mb-4" role="alert">
        <div class="fw-semibold mb-1"><i class="bi bi-exclamation-circle me-1" aria-hidden="true"></i>Please check the following:</div>
        <ul class="mb-0 small">
          <?php foreach ($errors as $err): ?>
            <li><?= e($err) ?></li>
          <?php endforeach; ?>
        </ul>
      </div>
    <?php endif; ?>

    <div class="row g-4">
      <!-- Left Column: Personal & Extended Role Profile -->
      <div class="col-lg-7">
        <div class="kb-card p-0 overflow-hidden h-100">
          <div class="kb-panel-head">
            <div>
              <span class="kb-eyebrow">Account details</span>
              <h2 class="h6 mb-0">Personal &amp; Role Profile</h2>
            </div>
            <i class="bi bi-person-vcard kb-stat-icon" aria-hidden="true"></i>
          </div>

          <form method="POST" action="" enctype="multipart/form-data" class="p-4">
            <?= csrfField() ?>
            <input type="hidden" name="form_action" value="update_profile" />

            <div class="row g-3">
              <div class="col-sm-6">
                <label class="form-label" for="first_name">First Name</label>
                <input type="text" class="form-control" id="first_name" name="first_name"
                       value="<?= e($user['first_name']) ?>" required autocomplete="given-name" />
              </div>
              <div class="col-sm-6">
                <label class="form-label" for="last_name">Last Name</label>
                <input type="text" class="form-control" id="last_name" name="last_name"
                       value="<?= e($user['last_name']) ?>" required autocomplete="family-name" />
              </div>
              <div class="col-sm-6">
                <label class="form-label" for="profile_email">Email Address</label>
                <input type="email" class="form-control" id="profile_email" value="<?= e($user['email']) ?>"
                       disabled aria-describedby="profile_email_hint" />
                <div class="form-text" id="profile_email_hint">Contact support to change your sign-in email.</div>
              </div>
              <div class="col-sm-6">
                <label class="form-label" for="phone">Mobile Number</label>
                <input type="tel" class="form-control" id="phone" name="phone"
                       value="<?= e($user['phone'] ?? '') ?>" placeholder="0917 000 0000" autocomplete="tel" />
              </div>
              <div class="col-12">
                <label class="form-label" for="address">Home / Mailing Address</label>
                <input type="text" class="form-control" id="address" name="address"
                       value="<?= e($user['address'] ?? '') ?>" placeholder="Street, Barangay, City/Province" autocomplete="street-address" />
              </div>
              <div class="col-12">
                <label class="form-label" for="avatar">Profile Photo <span class="text-muted fw-normal">(JPEG/PNG/WebP, max 2MB)</span></label>
                <input type="file" class="form-control" id="avatar" name="avatar" accept="image/jpeg,image/png,image/webp" />
              </div>
            </div>

            <?php if ($role === ROLE_TRAINEE): ?>
              <hr class="my-4" />
              <h3 class="h6 fw-semibold mb-3"><i class="bi bi-life-preserver me-1" aria-hidden="true"></i>Lifeguard Trainee Details</h3>
              <div class="row g-3">
                <div class="col-sm-4">
                  <label class="form-label" for="birthdate">Birthdate</label>
                  <input type="date" class="form-control" id="birthdate" name="birthdate"
                         value="<?= e($extended['birthdate'] ?? '') ?>" />
                </div>
                <div class="col-sm-4">
                  <label class="form-label" for="sex">Sex</label>
                  <select class="form-select" id="sex" name="sex">
                    <option value="">Select…</option>
                    <?php foreach (['male' => 'Male', 'female' => 'Female', 'prefer_not_to_say' => 'Prefer not to say'] as $k => $lbl): ?>
                      <option value="<?= $k ?>" <?= ($extended['sex'] ?? '') === $k ? 'selected' : '' ?>><?= $lbl ?></option>
                    <?php endforeach; ?>
                  </select>
                </div>
                <div class="col-sm-4">
                  <label class="form-label" for="swimming_level">Swimming Level</label>
                  <select class="form-select" id="swimming_level" name="swimming_level">
                    <?php foreach (['beginner' => 'Beginner', 'intermediate' => 'Intermediate', 'advanced' => 'Advanced', 'competitive' => 'Competitive'] as $k => $lbl): ?>
                      <option value="<?= $k ?>" <?= ($extended['swimming_level'] ?? 'intermediate') === $k ? 'selected' : '' ?>><?= $lbl ?></option>
                    <?php endforeach; ?>
                  </select>
                </div>
                <div class="col-sm-6">
                  <label class="form-label" for="emergency_contact_name">Emergency Contact Name</label>
                  <input type="text" class="form-control" id="emergency_contact_name" name="emergency_contact_name"
                         value="<?= e($extended['emergency_contact_name'] ?? '') ?>" />
                </div>
                <div class="col-sm-6">
                  <label class="form-label" for="emergency_contact_phone">Emergency Contact Phone</label>
                  <input type="tel" class="form-control" id="emergency_contact_phone" name="emergency_contact_phone"
                         value="<?= e($extended['emergency_contact_phone'] ?? '') ?>" />
                </div>
                <div class="col-12">
                  <label class="form-label" for="medical_notes">Medical / Swim Fitness Notes</label>
                  <textarea class="form-control" id="medical_notes" name="medical_notes" rows="2"><?= e($extended['medical_notes'] ?? '') ?></textarea>
                </div>
              </div>
            <?php elseif ($role === ROLE_RESEARCHER): ?>
              <hr class="my-4" />
              <h3 class="h6 fw-semibold mb-3"><i class="bi bi-journal-richtext me-1" aria-hidden="true"></i>Academic &amp; Research Affiliation</h3>
              <div class="row g-3">
                <div class="col-sm-6">
                  <label class="form-label" for="institution">Institution / University</label>
                  <input type="text" class="form-control" id="institution" name="institution"
                         value="<?= e($extended['institution'] ?? '') ?>" required />
                </div>
                <div class="col-sm-6">
                  <label class="form-label" for="department">Department / Lab</label>
                  <input type="text" class="form-control" id="department" name="department"
                         value="<?= e($extended['department'] ?? '') ?>" />
                </div>
                <div class="col-sm-6">
                  <label class="form-label" for="program">Degree / Program</label>
                  <input type="text" class="form-control" id="program" name="program"
                         value="<?= e($extended['program'] ?? '') ?>" />
                </div>
                <div class="col-sm-6">
                  <label class="form-label" for="student_or_faculty_id">Student / Faculty ID</label>
                  <input type="text" class="form-control" id="student_or_faculty_id" name="student_or_faculty_id"
                         value="<?= e($extended['student_or_faculty_id'] ?? '') ?>" />
                </div>
                <div class="col-sm-6">
                  <label class="form-label" for="adviser_name">Thesis / Research Adviser</label>
                  <input type="text" class="form-control" id="adviser_name" name="adviser_name"
                         value="<?= e($extended['adviser_name'] ?? '') ?>" />
                </div>
                <div class="col-sm-6">
                  <label class="form-label" for="adviser_email">Adviser Email</label>
                  <input type="email" class="form-control" id="adviser_email" name="adviser_email"
                         value="<?= e($extended['adviser_email'] ?? '') ?>" />
                </div>
              </div>
            <?php endif; ?>

            <div class="mt-4 pt-3 border-top">
              <button type="submit" class="kb-btn-primary">
                <i class="bi bi-check2" aria-hidden="true"></i>Save Profile Changes
              </button>
            </div>
          </form>
        </div>
      </div>

      <!-- Right Column: Security & Account Summary -->
      <div class="col-lg-5">
        <div class="kb-card p-0 overflow-hidden mb-4">
          <div class="kb-panel-head">
            <div>
              <span class="kb-eyebrow">Security</span>
              <h2 class="h6 mb-0">Change Password</h2>
            </div>
            <i class="bi bi-shield-lock kb-stat-icon" aria-hidden="true"></i>
          </div>
          <form method="POST" action="" class="p-4">
            <?= csrfField() ?>
            <input type="hidden" name="form_action" value="change_password" />
            <div class="mb-3">
              <label class="form-label" for="current_password">Current Password</label>
              <input type="password" class="form-control" id="current_password" name="current_password"
                     required autocomplete="current-password" />
            </div>
            <div class="mb-3">
              <label class="form-label" for="new_password">New Password <span class="text-muted fw-normal">(min. 8 characters)</span></label>
              <input type="password" class="form-control" id="new_password" name="new_password"
                     minlength="8" required autocomplete="new-password" />
            </div>
            <div class="mb-3">
              <label class="form-label" for="confirm_password">Confirm New Password</label>
              <input type="password" class="form-control" id="confirm_password" name="confirm_password"
                     minlength="8" required autocomplete="new-password" />
            </div>
            <button type="submit" class="kb-btn-primary">
              <i class="bi bi-key" aria-hidden="true"></i>Update Password
            </button>
          </form>
        </div>

        <div class="kb-card p-0 overflow-hidden">
          <div class="kb-panel-head">
            <div>
              <span class="kb-eyebrow">Membership</span>
              <h2 class="h6 mb-0">Account Summary</h2>
            </div>
            <i class="bi bi-info-circle kb-stat-icon" aria-hidden="true"></i>
          </div>
          <div class="p-4">
            <div class="kb-inset p-3 mb-3 d-flex align-items-center gap-3">
              <img src="<?= e(avatarUrl($user['avatar'] ?? null)) ?>" alt="" class="kb-avatar" width="40" height="40" />
              <div class="min-w-0">
                <div class="fw-semibold text-truncate"><?= e($displayName) ?></div>
                <div class="small text-muted text-truncate"><?= e($user['email']) ?></div>
              </div>
              <span class="kb-badge kb-badge-secondary ms-auto"><?= e($roleLabel) ?></span>
            </div>
            <dl class="row small mb-0">
              <dt class="col-5 text-muted fw-normal">Assigned Role</dt>
              <dd class="col-7 fw-semibold"><?= e($roleLabel) ?></dd>
              <dt class="col-5 text-muted fw-normal">Account Status</dt>
              <dd class="col-7"><span class="kb-badge kb-badge-success">Active</span></dd>
              <dt class="col-5 text-muted fw-normal">Member Since</dt>
              <dd class="col-7 kb-tabular"><?= formatDate($user['created_at'] ?? null) ?></dd>
              <dt class="col-5 text-muted fw-normal">Last Sign-In</dt>
              <dd class="col-7 kb-tabular"><?= formatDateTime($user['last_login_at'] ?? null) ?></dd>
            </dl>
          </div>
        </div>
      </div>
    </div>

    <?php
    $isTraineeView = ($role === ROLE_TRAINEE);
    $visibleReservations = $isTraineeView ? [] : $myReservations;
    $visibleResearch     = $isTraineeView ? [] : $myResearch;
    $totalVisibleRecords = count($visibleReservations) + count($myEnrollments) + count($visibleResearch) + count($myPayments);
    ?>
    <!-- Booking, Enrollment & Payment History -->
    <div class="d-flex flex-wrap justify-content-between align-items-end gap-2 mt-5 mb-3">
      <div>
        <span class="kb-eyebrow">Ledger</span>
        <h2 class="h4 mb-0"><?= $isTraineeView ? 'My Lifeguard Training &amp; Payment History' : 'My Activity &amp; Booking History' ?></h2>
      </div>
      <span class="small text-muted kb-tabular">
        <?= $totalVisibleRecords ?> record<?= $totalVisibleRecords === 1 ? '' : 's' ?>
      </span>
    </div>

    <?php if (!empty($visibleReservations)): ?>
      <div class="kb-card p-0 overflow-hidden mb-4">
        <div class="kb-panel-head">
          <div>
            <span class="kb-eyebrow">Floating cottages</span>
            <h3 class="h6 mb-0">Cottage Reservations (<?= count($myReservations) ?>)</h3>
          </div>
          <a href="<?= e(BASE_URL) ?>/guest/reservations.php" class="kb-btn-outline">Manage Bookings</a>
        </div>
        <div class="table-responsive">
          <table class="kb-table">
            <thead>
              <tr>
                <th scope="col">Reference</th>
                <th scope="col">Cottage</th>
                <th scope="col">Dates</th>
                <th scope="col">Total</th>
                <th scope="col">Paid (Verified)</th>
                <th scope="col">Balance</th>
                <th scope="col">Status</th>
              </tr>
            </thead>
            <tbody>
              <?php foreach ($myReservations as $res): ?>
                <tr>
                  <td><code><?= e($res['reference_code']) ?></code></td>
                  <td><?= e($res['cottage_name']) ?></td>
                  <td class="small kb-tabular"><?= formatDate($res['check_in']) ?> – <?= formatDate($res['check_out']) ?></td>
                  <td class="kb-tabular"><?= formatPrice($res['total_amount']) ?></td>
                  <td class="kb-tabular"><?= formatPrice($res['amount_paid']) ?></td>
                  <td class="kb-tabular"><?= formatPrice($res['balance']) ?></td>
                  <td><?= statusBadge($res['status'], RESERVATION_STATUS_LABELS, RESERVATION_STATUS_COLORS) ?></td>
                </tr>
              <?php endforeach; ?>
            </tbody>
          </table>
        </div>
      </div>
    <?php endif; ?>

    <?php if (!empty($myEnrollments)): ?>
      <div class="kb-card p-0 overflow-hidden mb-4">
        <div class="kb-panel-head">
          <div>
            <span class="kb-eyebrow">Lifeguard school</span>
            <h3 class="h6 mb-0">Training Enrollments (<?= count($myEnrollments) ?>)</h3>
          </div>
          <a href="<?= e(BASE_URL) ?>/trainee/enrollments.php" class="kb-btn-outline">Open Enrollments</a>
        </div>
        <div class="table-responsive">
          <table class="kb-table">
            <thead>
              <tr>
                <th scope="col">Reference</th>
                <th scope="col">Batch &amp; Program</th>
                <th scope="col">Dates</th>
                <th scope="col">Grade</th>
                <th scope="col">Certificate</th>
                <th scope="col">Status</th>
              </tr>
            </thead>
            <tbody>
              <?php foreach ($myEnrollments as $en): ?>
                <tr>
                  <td><code><?= e($en['reference_code']) ?></code></td>
                  <td>
                    <div class="fw-semibold"><?= e($en['program_title']) ?></div>
                    <div class="small text-muted kb-tabular"><?= e($en['batch_code']) ?></div>
                  </td>
                  <td class="small kb-tabular"><?= formatDate($en['start_date']) ?> – <?= formatDate($en['end_date']) ?></td>
                  <td class="kb-tabular"><?= $en['final_grade'] !== null ? e((string)$en['final_grade']) . '%' : '—' ?></td>
                  <td>
                    <?php if ($en['certificate_number']): ?>
                      <a href="<?= e(BASE_URL) ?>/trainee/certificate.php?enrollment_id=<?= (int)$en['id'] ?>" class="kb-badge kb-badge-success text-decoration-none">
                        <?= e($en['certificate_number']) ?>
                      </a>
                    <?php else: ?>
                      <span class="text-muted">—</span>
                    <?php endif; ?>
                  </td>
                  <td><?= statusBadge((string)$en['status'], ENROLLMENT_STATUSES, ENROLLMENT_STATUS_COLORS) ?></td>
                </tr>
              <?php endforeach; ?>
            </tbody>
          </table>
        </div>
      </div>
    <?php endif; ?>

    <?php if (!empty($visibleResearch)): ?>
      <div class="kb-card p-0 overflow-hidden mb-4">
        <div class="kb-panel-head">
          <div>
            <span class="kb-eyebrow">Marine research</span>
            <h3 class="h6 mb-0">Research &amp; Thesis Reservations (<?= count($myResearch) ?>)</h3>
          </div>
          <a href="<?= e(BASE_URL) ?>/researcher/projects.php" class="kb-btn-outline">Open Research Desk</a>
        </div>
        <div class="table-responsive">
          <table class="kb-table">
            <thead>
              <tr>
                <th scope="col">Reference</th>
                <th scope="col">Title</th>
                <th scope="col">Field Dates</th>
                <th scope="col">Fee</th>
                <th scope="col">Status</th>
              </tr>
            </thead>
            <tbody>
              <?php foreach ($myResearch as $rr): ?>
                <tr>
                  <td><code><?= e($rr['reference_code']) ?></code></td>
                  <td><?= e($rr['title']) ?></td>
                  <td class="small kb-tabular"><?= formatDate($rr['start_date']) ?> – <?= formatDate($rr['end_date']) ?></td>
                  <td class="kb-tabular"><?= formatPrice($rr['fee']) ?></td>
                  <td><?= statusBadge((string)$rr['status'], RESEARCH_STATUS_LABELS, RESEARCH_STATUS_COLORS) ?></td>
                </tr>
              <?php endforeach; ?>
            </tbody>
          </table>
        </div>
      </div>
    <?php endif; ?>

    <?php if (!empty($myPayments)): ?>
      <div class="kb-card p-0 overflow-hidden mb-4">
        <div class="kb-panel-head">
          <div>
            <span class="kb-eyebrow">Remittances</span>
            <h3 class="h6 mb-0">Payment Ledger (<?= count($myPayments) ?>)</h3>
          </div>
          <span class="small text-muted">Verified amounts only reduce your balance</span>
        </div>
        <div class="table-responsive">
          <table class="kb-table">
            <thead>
              <tr>
                <th scope="col">Date</th>
                <th scope="col">For Reference</th>
                <th scope="col">Method</th>
                <th scope="col">Reference #</th>
                <th scope="col">Amount</th>
                <th scope="col">Verification</th>
                <th scope="col" class="text-end">Receipt</th>
              </tr>
            </thead>
            <tbody>
              <?php foreach ($myPayments as $pay): ?>
                <?php $targetRef = $pay['res_ref'] ?: ($pay['trn_ref'] ?: ($pay['rsh_ref'] ?: '—')); ?>
                <tr>
                  <td class="small kb-tabular"><?= formatDateTime($pay['created_at']) ?></td>
                  <td><code><?= e($targetRef) ?></code></td>
                  <td>
                    <?= e(PAYMENT_METHODS[$pay['payment_method']] ?? $pay['payment_method']) ?>
                  </td>
                  <td class="small"><?= e($pay['reference_number'] ?: '—') ?></td>
                  <td class="kb-tabular"><?= formatPrice($pay['amount']) ?></td>
                  <td><?= statusBadge($pay['status'], PAYMENT_STATUS_LABELS, PAYMENT_STATUS_COLORS) ?></td>
                  <td class="text-end">
                    <a href="<?= e(BASE_URL) ?>/account/receipt.php?payment_id=<?= (int)$pay['id'] ?>" class="kb-btn-outline">
                      <i class="bi bi-printer" aria-hidden="true"></i> Receipt
                    </a>
                  </td>
                </tr>
              <?php endforeach; ?>
            </tbody>
          </table>
        </div>
      </div>
    <?php endif; ?>

    <?php if ($totalVisibleRecords === 0): ?>
      <div class="kb-card p-0 overflow-hidden">
        <div class="kb-empty py-5">
          <span class="kb-empty-icon"><i class="bi bi-clock-history" aria-hidden="true"></i></span>
          <p class="kb-empty-title mb-1">No activity yet</p>
          <?php if ($isTraineeView): ?>
            <p class="kb-empty-hint mb-3">Your lifeguard training batch reservations, session enrollments, and tuition payment receipts will appear here.</p>
            <a href="<?= e(BASE_URL) ?>/trainee/enrollments.php" class="kb-btn-primary">
              <i class="bi bi-life-preserver" aria-hidden="true"></i> Browse Lifeguard Training Schedules
            </a>
          <?php else: ?>
            <p class="kb-empty-hint mb-3">Cottage reservations and payment receipts will appear here.</p>
            <a href="<?= e(BASE_URL) ?>/public/cottages.php" class="kb-btn-primary">
              <i class="bi bi-water" aria-hidden="true"></i> Explore the Floating Fleet
            </a>
          <?php endif; ?>
        </div>
      </div>
    <?php endif; ?>
  </div>
</section>

<?php include __DIR__ . '/../includes/footer.php'; ?>
