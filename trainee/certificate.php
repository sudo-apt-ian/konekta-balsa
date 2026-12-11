<?php
/**
 * ============================================================
 * WAVERESERVE — Official Lifeguard Completion Certificate
 * ============================================================
 * Printable academic & maritime credential view for certified
 * trainees, accessible to the trainee, instructors, and admins.
 * ============================================================
 */
require_once __DIR__ . '/../config/session.php';
require_once __DIR__ . '/../config/database.php';
require_once __DIR__ . '/../config/constants.php';
require_once __DIR__ . '/../includes/functions.php';
require_once __DIR__ . '/../includes/auth.php';

requireLogin();

$user   = currentUser();
$userId = (int)$user['id'];
$role   = $user['role'] ?? ROLE_GUEST;
$db     = db();

$enrollmentId = (int)($_GET['enrollment_id'] ?? 0);
$stmt = $db->prepare(
    "SELECT te.*, u.first_name, u.last_name,
            ts.batch_code, ts.start_date, ts.end_date,
            tp.title AS program_title, tp.duration_weeks, tp.certification_type,
            c.certificate_number, c.issued_at, c.valid_until, c.remarks,
            inst.first_name AS inst_first, inst.last_name AS inst_last
     FROM trainee_enrollments te
     JOIN users u ON u.id = te.user_id
     JOIN training_schedules ts ON ts.id = te.schedule_id
     JOIN training_programs tp ON tp.id = ts.program_id
     LEFT JOIN certificates c ON c.enrollment_id = te.id
     LEFT JOIN users inst ON inst.id = ts.instructor_id
     WHERE te.id = ? LIMIT 1"
);
$stmt->execute([$enrollmentId]);
$cert = $stmt->fetch();

if (!$cert || ((int)$cert['user_id'] !== $userId && !in_array($role, [ROLE_ADMIN, ROLE_STAFF], true))) {
    setFlash('danger', 'Certificate record not found or access denied.');
    redirect(BASE_URL . '/trainee/enrollments.php');
}

$certNo = $cert['certificate_number'] ?: ('CERT-KB-' . date('Y') . '-' . str_pad((string)$enrollmentId, 4, '0', STR_PAD_LEFT));
$certVerifyPath = '/public/verify.php?code=' . urlencode($certNo);
$certVerifyUrl  = absoluteAppUrl($certVerifyPath);
if (!preg_match('#^https?://#i', $certVerifyUrl)) {
    $certVerifyUrl = BASE_URL . $certVerifyPath;
}
$pageTitle = 'Certificate ' . $certNo . ' — ' . APP_NAME;
?>
<!DOCTYPE html>
<html lang="en">
<head>
  <meta charset="UTF-8" />
  <meta name="viewport" content="width=device-width, initial-scale=1" />
  <title><?= e($pageTitle) ?></title>
  <link rel="preconnect" href="https://fonts.googleapis.com" />
  <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin />
  <link href="https://fonts.googleapis.com/css2?family=Fraunces:opsz,wght@9..144,400;9..144,600&amp;family=Manrope:wght@400;600;700&amp;display=swap" rel="stylesheet" />
  <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/css/bootstrap.min.css" rel="stylesheet" />
  <link rel="stylesheet" href="https://cdn.jsdelivr.net/npm/bootstrap-icons@1.11.3/font/bootstrap-icons.min.css" />
  <link href="<?= e(ASSETS_URL) ?>/css/design.css?v=<?= e(ASSET_VERSION) ?>" rel="stylesheet" />
</head>
<body class="kb-doc-body">
  <div class="kb-doc-actions no-print d-flex flex-wrap justify-content-between align-items-center gap-2">
    <a href="<?= e(BASE_URL) ?>/trainee/enrollments.php" class="kb-btn-outline">
      <i class="bi bi-arrow-left" aria-hidden="true"></i> Back to Enrollments
    </a>
    <button type="button" onclick="window.print()" class="kb-btn-primary">
      <i class="bi bi-printer" aria-hidden="true"></i> Print / Save as PDF
    </button>
  </div>

  <article class="kb-cert-sheet" aria-label="Certificate of lifeguard competency <?= e($certNo) ?>">
    <div class="kb-cert-eyebrow"><?= e(APP_NAME) ?> &middot; Coastal Lifeguard Schooling Academy</div>
    <h1 class="kb-cert-title">Certificate of Lifeguard Competency</h1>
    <p class="text-muted mb-1">This official maritime credential certifies that</p>

    <div class="kb-cert-recipient"><?= e($cert['first_name'] . ' ' . $cert['last_name']) ?></div>

    <p class="mx-auto mb-0 kb-cert-lede">
      has satisfactorily completed all open-water endurance, tow rescue, spinal management, and CPR/AED assessments required for
      <strong><?= e($cert['program_title']) ?></strong> (<?= (int)$cert['duration_weeks'] ?> Weeks &middot; Batch <code><?= e($cert['batch_code']) ?></code>)
      with a final proficiency score of <strong><?= number_format((float)($cert['final_grade'] ?? 90), 1) ?>%</strong>.
    </p>

    <div class="row g-4 mt-4 pt-4 border-top text-start align-items-center">
      <div class="col-sm-4">
        <div class="kb-doc-label">Certificate Number</div>
        <div class="fw-bold"><code><?= e($certNo) ?></code></div>
        <div class="small text-muted mt-1 kb-tabular">Issued: <?= formatDate($cert['issued_at'] ?? date('Y-m-d')) ?></div>
      </div>
      <div class="col-sm-4">
        <div class="kb-doc-label">Credential Awarded</div>
        <div class="fw-bold"><?= e($cert['certification_type'] ?: 'Certified Coastal Lifeguard') ?></div>
        <div class="small text-muted mt-1 kb-tabular">Valid Until: <?= formatDate($cert['valid_until'] ?? date('Y-m-d', strtotime('+2 years'))) ?></div>
      </div>
      <div class="col-sm-4 text-sm-end">
        <div class="kb-doc-label">Chief Lifeguard Instructor</div>
        <div class="fw-bold"><?= e(trim(($cert['inst_first'] ?? 'Mark') . ' ' . ($cert['inst_last'] ?? 'Santos'))) ?></div>
        <div class="small text-muted mt-1">Kuya Jessie's Floating Houses Registry</div>
      </div>
    </div>

    <div class="kb-qr-box kb-qr-box--cert mt-4 mx-auto">
      <div id="kbCertQr" class="kb-qr-canvas" aria-label="Certificate verification QR code for <?= e($certNo) ?>"></div>
      <div class="text-start">
        <div class="kb-doc-label mb-1">Registry Verification QR</div>
        <div class="fw-semibold small kb-text-navy">Scan to verify authenticity</div>
        <div class="kb-fineprint text-muted">ID: <code><?= e($certNo) ?></code></div>
        <a href="<?= e(BASE_URL . $certVerifyPath) ?>" target="_blank" rel="noopener" class="small fw-semibold d-inline-block mt-1 no-print">
          Verify online <i class="bi bi-box-arrow-up-right" aria-hidden="true"></i>
        </a>
      </div>
    </div>
  </article>

  <script src="https://cdn.jsdelivr.net/npm/qrcodejs@1.0.0/qrcode.min.js"></script>
  <script>
  document.addEventListener('DOMContentLoaded', function () {
    var el = document.getElementById('kbCertQr');
    if (el && typeof QRCode === 'function') {
      new QRCode(el, {
        text: <?= json_encode($certVerifyUrl, JSON_HEX_TAG | JSON_HEX_AMP | JSON_HEX_APOS | JSON_HEX_QUOT) ?>,
        width: 88,
        height: 88,
        colorDark: '#0B2340',
        colorLight: '#FFFFFF',
        correctLevel: QRCode.CorrectLevel.M
      });
    }
  });
  </script>
</body>
</html>
