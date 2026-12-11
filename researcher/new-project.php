<?php
/**
 * ============================================================
 * KONEKTA BALSA — Submit Marine Research Reservation
 * ============================================================
 * Accessible to any logged-in Guest or Researcher. Saves to
 * research_reservations (+ optional research_documents upload),
 * notifies admins, and sends confirmation email.
 * ============================================================
 */
require_once __DIR__ . '/../config/session.php';
require_once __DIR__ . '/../config/database.php';
require_once __DIR__ . '/../config/constants.php';
require_once __DIR__ . '/../includes/functions.php';
require_once __DIR__ . '/../includes/auth.php';
require_once __DIR__ . '/../includes/mailer.php';

requireRole(ROLE_RESEARCHER);

$user = currentUser();
$uid  = (int)$user['id'];
$db   = db();

$cottages = $db->query(
    "SELECT id, name, capacity, location_spot
     FROM cottages
     WHERE status = 'available'
     ORDER BY sort_order ASC, id ASC"
)->fetchAll();

// Prefill affiliation from researcher_profiles if present
$profile = null;
try {
    $stmtProf = $db->prepare('SELECT institution, adviser_name, adviser_email FROM researcher_profiles WHERE user_id = ? LIMIT 1');
    $stmtProf->execute([$uid]);
    $profile = $stmtProf->fetch() ?: null;
} catch (Throwable $e) {
    $profile = null;
}

$researchFee = (float)getSetting('research_access_fee', '1500');
$preCottageId = isset($_GET['cottage_id']) ? (int)$_GET['cottage_id'] : 0;

$errors = [];
$old = [
    'title'              => '',
    'institution'        => (string)($profile['institution'] ?? ''),
    'research_type'      => 'thesis',
    'adviser_name'       => (string)($profile['adviser_name'] ?? ''),
    'adviser_email'      => (string)($profile['adviser_email'] ?? ''),
    'start_date'         => date('Y-m-d', strtotime('+7 days')),
    'end_date'           => date('Y-m-d', strtotime('+8 days')),
    'participants_count' => 3,
    'cottage_id'         => $preCottageId,
    'description'        => '',
    'equipment_needed'   => '',
    'doc_type'           => 'proposal',
    'doc_title'          => '',
];

if (($_SERVER['REQUEST_METHOD'] ?? 'GET') === 'POST') {
    if (!validateCSRFToken((string)($_POST['csrf_token'] ?? ''))) {
        $errors[] = 'Your form session expired. Please refresh and try again.';
    } else {
        $old['title']              = trim((string)($_POST['title'] ?? ''));
        $old['institution']        = trim((string)($_POST['institution'] ?? ''));
        $old['research_type']      = (string)($_POST['research_type'] ?? 'thesis');
        $old['adviser_name']       = trim((string)($_POST['adviser_name'] ?? ''));
        $old['adviser_email']      = trim((string)($_POST['adviser_email'] ?? ''));
        $old['start_date']         = trim((string)($_POST['start_date'] ?? ''));
        $old['end_date']           = trim((string)($_POST['end_date'] ?? ''));
        $old['participants_count'] = max(1, min(30, (int)($_POST['participants_count'] ?? 1)));
        $old['cottage_id']         = (int)($_POST['cottage_id'] ?? 0);
        $old['description']        = trim((string)($_POST['description'] ?? ''));
        $old['equipment_needed']   = trim((string)($_POST['equipment_needed'] ?? ''));
        $old['doc_type']           = (string)($_POST['doc_type'] ?? 'proposal');
        $old['doc_title']          = trim((string)($_POST['doc_title'] ?? ''));

        if ($old['title'] === '' || mb_strlen($old['title']) < 5) {
            $errors[] = 'Please enter a descriptive research or study title (at least 5 characters).';
        }
        if ($old['institution'] === '') {
            $errors[] = 'University, school, or organization name is required.';
        }
        if (!array_key_exists($old['research_type'], RESEARCH_TYPES)) {
            $old['research_type'] = 'other';
        }
        if ($old['adviser_email'] !== '' && !isValidEmail($old['adviser_email'])) {
            $errors[] = 'Please enter a valid adviser email address or leave it blank.';
        }

        $today = date('Y-m-d');
        if ($old['start_date'] === '' || !preg_match('/^\d{4}-\d{2}-\d{2}$/', $old['start_date'])) {
            $errors[] = 'Please select a valid fieldwork start date.';
        } elseif ($old['start_date'] < $today) {
            $errors[] = 'Fieldwork start date cannot be in the past.';
        }

        if ($old['end_date'] === '' || !preg_match('/^\d{4}-\d{2}-\d{2}$/', $old['end_date'])) {
            $errors[] = 'Please select a valid fieldwork end date.';
        } elseif ($old['start_date'] !== '' && $old['end_date'] < $old['start_date']) {
            $errors[] = 'End date must be on or after the start date.';
        }

        $cottageIdValue = null;
        if ($old['cottage_id'] > 0) {
            $validCottageIds = array_map(static fn($c) => (int)$c['id'], $cottages);
            if (in_array($old['cottage_id'], $validCottageIds, true)) {
                $cottageIdValue = $old['cottage_id'];
            }
        }

        $allowedDocTypes = ['proposal', 'endorsement_letter', 'ethics_clearance', 'school_id', 'final_output', 'other'];
        if (!in_array($old['doc_type'], $allowedDocTypes, true)) {
            $old['doc_type'] = 'proposal';
        }

        $uploadedFile = null;
        if (!empty($_FILES['document']['name']) && (int)($_FILES['document']['error'] ?? UPLOAD_ERR_NO_FILE) !== UPLOAD_ERR_NO_FILE) {
            $uploadResult = handleUpload($_FILES['document'], UPLOADS_PATH . '/research', ALLOWED_DOC_EXT);
            if (!$uploadResult['ok']) {
                $errors[] = 'Document upload failed: ' . ($uploadResult['error'] ?? 'Invalid file.');
            } else {
                $uploadedFile = $uploadResult['filename'];
            }
        }

        if (empty($errors)) {
            try {
                $db->beginTransaction();

                $refCode = generateResearchCode();
                $stmtInsert = $db->prepare(
                    "INSERT INTO research_reservations
                     (reference_code, user_id, cottage_id, title, institution, adviser_name, adviser_email,
                      research_type, description, start_date, end_date, participants_count, equipment_needed,
                      fee, amount_paid, payment_status, status)
                     VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, 0.00, 'unpaid', 'pending')"
                );
                $stmtInsert->execute([
                    $refCode,
                    $uid,
                    $cottageIdValue,
                    $old['title'],
                    $old['institution'],
                    $old['adviser_name'] !== '' ? $old['adviser_name'] : null,
                    $old['adviser_email'] !== '' ? $old['adviser_email'] : null,
                    $old['research_type'],
                    $old['description'] !== '' ? $old['description'] : null,
                    $old['start_date'],
                    $old['end_date'],
                    $old['participants_count'],
                    $old['equipment_needed'] !== '' ? $old['equipment_needed'] : null,
                    $researchFee,
                ]);

                $researchId = (int)$db->lastInsertId();

                if ($uploadedFile !== null) {
                    $docTitle = $old['doc_title'] !== '' ? $old['doc_title'] : basename((string)$_FILES['document']['name']);
                    $stmtDoc = $db->prepare(
                        "INSERT INTO research_documents (research_id, doc_type, title, file_path, uploaded_by)
                         VALUES (?, ?, ?, ?, ?)"
                    );
                    $stmtDoc->execute([
                        $researchId,
                        $old['doc_type'],
                        mb_substr($docTitle, 0, 200),
                        $uploadedFile,
                        $uid,
                    ]);
                }

                // Notify active admins
                $adminIds = $db->query("SELECT id FROM users WHERE role = 'admin' AND is_active = 1")->fetchAll(PDO::FETCH_COLUMN);
                $researcherFullName = trim(($user['first_name'] ?? '') . ' ' . ($user['last_name'] ?? ''));
                foreach ($adminIds as $aid) {
                    createNotification(
                        (int)$aid,
                        NOTIF_RESEARCH,
                        'New Research Reservation (' . $refCode . ')',
                        $researcherFullName . ' (' . $old['institution'] . ') submitted "' . truncate($old['title'], 80) . '".',
                        BASE_URL . '/admin/research.php'
                    );
                }

                // Confirm to submitter via in-app notification
                createNotification(
                    $uid,
                    NOTIF_RESEARCH,
                    'Research Reservation Received (' . $refCode . ')',
                    'Your marine research request "' . truncate($old['title'], 80) . '" is now pending admin review.',
                    BASE_URL . '/researcher/projects.php'
                );

                logActivity(
                    $uid,
                    'research_submitted',
                    'research_reservations',
                    $researchId,
                    null,
                    ['reference_code' => $refCode, 'title' => $old['title']]
                );

                $db->commit();

                // Best-effort transactional confirmation email
                try {
                    if (!empty($user['email']) && isMailConfigured()) {
                        sendBrandedTransactionalEmail(
                            (string)$user['email'],
                            'Research Reservation Received — ' . $refCode . ' | ' . APP_NAME,
                            'Research Request Received',
                            'Reference ' . $refCode,
                            'Hi ' . ($user['first_name'] ?? 'Researcher') . ', we have received your marine research reservation request for Kuya Jessie\'s Floating Houses.',
                            [
                                'Reference Code' => $refCode,
                                'Study Title'    => $old['title'],
                                'Institution'    => $old['institution'],
                                'Fieldwork Dates'=> formatDate($old['start_date']) . ' to ' . formatDate($old['end_date']),
                                'Team Size'      => $old['participants_count'] . ' researcher(s)',
                                'Access Fee'     => formatPrice($researchFee),
                                'Status'         => 'Pending Admin Review',
                            ],
                            'View My Research Requests',
                            absoluteAppUrl('/researcher/projects.php')
                        );
                    }
                } catch (Throwable $mailEx) {
                    error_log('Research confirmation email skipped: ' . $mailEx->getMessage());
                }

                setFlash('success', 'Research reservation ' . $refCode . ' submitted successfully! Our admin team will review your request shortly.');
                redirect(BASE_URL . '/researcher/projects.php');
            } catch (Throwable $e) {
                if ($db->inTransaction()) {
                    $db->rollBack();
                }
                error_log('Research submission error: ' . $e->getMessage());
                $errors[] = 'Could not submit your research reservation right now. Please verify your details and try again.';
            }
        }
    }
}

$pageTitle = 'Submit Research Reservation — ' . APP_NAME;
include __DIR__ . '/../includes/header.php';
?>

<section class="kb-page-header">
  <div class="container">
    <div class="d-flex flex-wrap justify-content-between align-items-end gap-3">
      <div>
        <span class="kb-eyebrow kb-eyebrow-sand">Marine Research Station</span>
        <h1 class="display-6 mb-1">Submit Research Reservation</h1>
        <p class="mb-0">Schedule marine fieldwork at Sitio Bulihan, Calatagan with optional floating balsa staging base.</p>
      </div>
      <div class="d-flex gap-2">
        <a href="<?= e(BASE_URL) ?>/researcher/projects.php" class="btn btn-outline-light">
          <i class="bi bi-folder2-open me-1" aria-hidden="true"></i> My Research Requests
        </a>
      </div>
    </div>
  </div>
</section>

<section class="kb-section">
  <div class="container">
    <div class="row g-4">
      <div class="col-lg-8">
        <div class="kb-card p-4">
          <?php if (!empty($errors)): ?>
            <div class="alert alert-danger py-2 px-3 mb-4" role="alert">
              <div class="fw-semibold mb-1"><i class="bi bi-exclamation-triangle me-1"></i> Please check your submission:</div>
              <ul class="mb-0 ps-3 small">
                <?php foreach ($errors as $err): ?>
                  <li><?= e($err) ?></li>
                <?php endforeach; ?>
              </ul>
            </div>
          <?php endif; ?>

          <form method="POST" action="" enctype="multipart/form-data">
            <?= csrfField() ?>

            <div class="mb-3">
              <label for="title" class="kb-label">Research / Study Title *</label>
              <input type="text" class="form-control kb-input" id="title" name="title"
                     value="<?= e($old['title']) ?>"
                     placeholder="e.g., Seagrass Biomass and Water Quality Assessment at Labunusan Sandbar"
                     maxlength="300" required />
            </div>

            <div class="row g-3 mb-3">
              <div class="col-md-7">
                <label for="institution" class="kb-label">University / School / Organization *</label>
                <input type="text" class="form-control kb-input" id="institution" name="institution"
                       value="<?= e($old['institution']) ?>"
                       placeholder="e.g., Batangas State University — Lobo Campus"
                       maxlength="200" required />
              </div>
              <div class="col-md-5">
                <label for="research_type" class="kb-label">Research Type *</label>
                <select class="form-select kb-select" id="research_type" name="research_type" required>
                  <?php foreach (RESEARCH_TYPES as $k => $lbl): ?>
                    <option value="<?= e($k) ?>" <?= $old['research_type'] === $k ? 'selected' : '' ?>><?= e($lbl) ?></option>
                  <?php endforeach; ?>
                </select>
              </div>
            </div>

            <div class="row g-3 mb-3">
              <div class="col-md-6">
                <label for="adviser_name" class="kb-label">Faculty Adviser / Lead Supervisor <span class="text-muted fw-normal">(optional)</span></label>
                <input type="text" class="form-control kb-input" id="adviser_name" name="adviser_name"
                       value="<?= e($old['adviser_name']) ?>" placeholder="e.g., Dr. Maria Santos" maxlength="150" />
              </div>
              <div class="col-md-6">
                <label for="adviser_email" class="kb-label">Adviser Email <span class="text-muted fw-normal">(optional)</span></label>
                <input type="email" class="form-control kb-input" id="adviser_email" name="adviser_email"
                       value="<?= e($old['adviser_email']) ?>" placeholder="adviser@university.edu.ph" maxlength="255" />
              </div>
            </div>

            <div class="row g-3 mb-3">
              <div class="col-md-4">
                <label for="start_date" class="kb-label">Fieldwork Start Date *</label>
                <input type="date" class="form-control kb-input" id="start_date" name="start_date"
                       value="<?= e($old['start_date']) ?>" min="<?= date('Y-m-d') ?>" required />
              </div>
              <div class="col-md-4">
                <label for="end_date" class="kb-label">Fieldwork End Date *</label>
                <input type="date" class="form-control kb-input" id="end_date" name="end_date"
                       value="<?= e($old['end_date']) ?>" min="<?= date('Y-m-d') ?>" required />
              </div>
              <div class="col-md-4">
                <label for="participants_count" class="kb-label">Team Size (Pax) *</label>
                <input type="number" class="form-control kb-input" id="participants_count" name="participants_count"
                       value="<?= (int)$old['participants_count'] ?>" min="1" max="30" required />
              </div>
            </div>

            <div class="mb-3">
              <label for="cottage_id" class="kb-label">Optional Floating House Base</label>
              <select class="form-select kb-select" id="cottage_id" name="cottage_id">
                <option value="0">None — Shore / Boat Research Access Only</option>
                <?php foreach ($cottages as $c): ?>
                  <option value="<?= (int)$c['id'] ?>" <?= (int)$old['cottage_id'] === (int)$c['id'] ? 'selected' : '' ?>>
                    <?= e($c['name']) ?> (Up to <?= (int)$c['capacity'] ?> pax · <?= e($c['location_spot'] ?: 'Labunusan Sandbar') ?>)
                  </option>
                <?php endforeach; ?>
              </select>
              <div class="form-text">Selecting a floating house requests it as your team's shaded staging base (subject to fleet availability).</div>
            </div>

            <div class="mb-3">
              <label for="description" class="kb-label">Study Abstract / Fieldwork Objectives</label>
              <textarea class="form-control kb-input" id="description" name="description" rows="4"
                        placeholder="Briefly describe your study objectives, sampling sites, and daily schedule..."><?= e($old['description']) ?></textarea>
            </div>

            <div class="mb-4">
              <label for="equipment_needed" class="kb-label">Equipment &amp; Logistics Notes <span class="text-muted fw-normal">(optional)</span></label>
              <textarea class="form-control kb-input" id="equipment_needed" name="equipment_needed" rows="2"
                        placeholder="e.g., Bringing water quality probes, transect lines; requesting boat transfer at 7:00 AM."><?= e($old['equipment_needed']) ?></textarea>
            </div>

            <div class="kb-inset p-3 mb-4">
              <div class="fw-semibold mb-2"><i class="bi bi-paperclip me-1"></i> Supporting Document <span class="text-muted fw-normal">(optional)</span></div>
              <div class="row g-2">
                <div class="col-md-4">
                  <label for="doc_type" class="kb-label">Document Type</label>
                  <select class="form-select kb-select" id="doc_type" name="doc_type">
                    <option value="proposal" <?= $old['doc_type'] === 'proposal' ? 'selected' : '' ?>>Research Proposal</option>
                    <option value="endorsement_letter" <?= $old['doc_type'] === 'endorsement_letter' ? 'selected' : '' ?>>School Endorsement Letter</option>
                    <option value="ethics_clearance" <?= $old['doc_type'] === 'ethics_clearance' ? 'selected' : '' ?>>Ethics / Permit Clearance</option>
                    <option value="school_id" <?= $old['doc_type'] === 'school_id' ? 'selected' : '' ?>>School / Faculty ID</option>
                    <option value="other" <?= $old['doc_type'] === 'other' ? 'selected' : '' ?>>Other Document</option>
                  </select>
                </div>
                <div class="col-md-4">
                  <label for="doc_title" class="kb-label">Document Label</label>
                  <input type="text" class="form-control kb-input" id="doc_title" name="doc_title"
                         value="<?= e($old['doc_title']) ?>" placeholder="e.g., Dean Endorsement Letter" maxlength="200" />
                </div>
                <div class="col-md-4">
                  <label for="document" class="kb-label">File (PDF, DOC/X, JPG, PNG)</label>
                  <input type="file" class="form-control kb-input" id="document" name="document"
                         accept=".pdf,.doc,.docx,.jpg,.jpeg,.png" />
                </div>
              </div>
              <div class="form-text mt-1">Maximum file size: 5 MB. You can also upload additional documents after submission.</div>
            </div>

            <div class="d-flex flex-wrap justify-content-between align-items-center gap-2">
              <a href="<?= e(BASE_URL) ?>/public/research.php" class="kb-btn-outline">Cancel</a>
              <button type="submit" class="kb-btn-primary">
                <i class="bi bi-send-check" aria-hidden="true"></i> Submit Research Reservation
              </button>
            </div>
          </form>
        </div>
      </div>

      <div class="col-lg-4">
        <div class="kb-card p-4 mb-3">
          <span class="kb-eyebrow">Fee &amp; Review Summary</span>
          <h2 class="h5 mb-3">Research Station Access</h2>
          <div class="d-flex justify-content-between align-items-center py-2 border-bottom">
            <span class="small text-muted">Standard Research Fee</span>
            <strong class="kb-num kb-text-navy"><?= formatPrice($researchFee) ?></strong>
          </div>
          <div class="d-flex justify-content-between align-items-center py-2 border-bottom">
            <span class="small text-muted">Review Turnaround</span>
            <span class="small fw-semibold">24–48 hours</span>
          </div>
          <div class="d-flex justify-content-between align-items-center py-2">
            <span class="small text-muted">Initial Status</span>
            <span class="badge bg-warning text-dark">Pending Review</span>
          </div>
          <p class="small text-muted mt-3 mb-0">
            Admin may waive or adjust fees for accredited partner universities and conservation studies. All marine fieldwork follows Philippine Coast Guard weather advisories.
          </p>
        </div>
      </div>
    </div>
  </div>
</section>

<?php include __DIR__ . '/../includes/footer.php'; ?>
