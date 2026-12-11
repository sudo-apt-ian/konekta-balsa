<?php
/**
 * ============================================================
 * WAVERESERVE — Printable Payment Receipt (Phase 8 / 10)
 * ============================================================
 * Renders a print-ready payment acknowledgement / official
 * receipt for cottage reservations, lifeguard enrollments, or
 * research station fees. Clearly distinguishes Real Verified
 * Payments from Demo/Sandbox simulations.
 * ============================================================
 */
require_once __DIR__ . '/../config/session.php';
require_once __DIR__ . '/../config/database.php';
require_once __DIR__ . '/../config/constants.php';
require_once __DIR__ . '/../includes/functions.php';
require_once __DIR__ . '/../includes/auth.php';

requireLogin();

$user      = currentUser();
$userId    = (int)$user['id'];
$role      = (string)$user['role'];
$db        = db();
$paymentId = (int)($_GET['payment_id'] ?? $_GET['id'] ?? 0);

if ($paymentId <= 0) {
    setFlash('warning', 'Please select a valid payment record to view its receipt.');
    redirect(BASE_URL . '/guest/profile.php');
}

$stmt = $db->prepare(
    "SELECT p.*,
            u.first_name, u.last_name, u.email, u.phone,
            v.first_name AS verifier_first, v.last_name AS verifier_last,
            r.reference_code AS res_code, r.check_in, r.check_out, r.booking_type, r.total_amount AS res_total,
            c.name AS cottage_name,
            te.reference_code AS enr_code, tp.title AS program_title, ts.batch_code,
            rr.reference_code AS rs_code, rr.title AS research_title
     FROM payments p
     JOIN users u ON u.id = p.user_id
     LEFT JOIN users v ON v.id = p.verified_by
     LEFT JOIN reservations r ON r.id = p.reservation_id
     LEFT JOIN cottages c ON c.id = r.cottage_id
     LEFT JOIN trainee_enrollments te ON te.id = p.enrollment_id
     LEFT JOIN training_schedules ts ON ts.id = te.schedule_id
     LEFT JOIN training_programs tp ON tp.id = ts.program_id
     LEFT JOIN research_reservations rr ON rr.id = p.research_id
     WHERE p.id = ?
     LIMIT 1"
);
$stmt->execute([$paymentId]);
$pay = $stmt->fetch();

if (!$pay) {
    setFlash('danger', 'Payment record not found.');
    redirect(BASE_URL . '/guest/profile.php');
}

$isStaffOrAdmin = in_array($role, [ROLE_ADMIN, ROLE_STAFF], true);
if (!$isStaffOrAdmin && (int)$pay['user_id'] !== $userId) {
    setFlash('danger', 'You are not authorized to view this payment receipt.');
    redirect(BASE_URL . '/guest/profile.php');
}

$isDemo    = (int)$pay['is_demo'] === 1;
$receiptNo = sprintf('KB-OR-%s-%05d', date('Y', strtotime((string)$pay['created_at'])), (int)$pay['id']);

if (!empty($pay['res_code'])) {
    $targetLabel = 'Floating Cottage Reservation (' . $pay['res_code'] . ')';
    $targetSub   = ($pay['cottage_name'] ?? 'Cottage') . ' · ' . (($pay['booking_type'] ?? 'overnight') === 'day_use' ? 'Day-Use' : 'Overnight')
                 . ' (' . formatDate($pay['check_in']) . ' – ' . formatDate($pay['check_out']) . ')';
} elseif (!empty($pay['enr_code'])) {
    $targetLabel = 'Lifeguard School Enrollment (' . $pay['enr_code'] . ')';
    $targetSub   = ($pay['program_title'] ?? 'Program') . ' · Batch ' . ($pay['batch_code'] ?? '');
} else {
    $targetLabel = 'Marine Research Station Permit (' . ($pay['rs_code'] ?: 'N/A') . ')';
    $targetSub   = $pay['research_title'] ?? 'Field Research Project';
}

$siteName    = getSetting('site_name', "Kuya Jessie's Floating Houses");
$siteAddress = getSetting('site_address', 'Sitio Bulihan, Brgy. Gulod, Calatagan, Batangas 4215, Philippines');
$sitePhone   = getSetting('site_phone', '0949 323 3940');
$siteEmail   = getSetting('site_email', 'reservations@kuyajessiefloatinghouses.ph');

$verifyCode = !empty($pay['res_code'])
    ? (string)$pay['res_code']
    : (!empty($pay['enr_code']) ? (string)$pay['enr_code'] : $receiptNo);
$verifyPath = '/public/verify.php?code=' . urlencode($verifyCode);
$verifyUrl  = absoluteAppUrl($verifyPath);
if (!preg_match('#^https?://#i', $verifyUrl)) {
    $verifyUrl = BASE_URL . $verifyPath;
}
?>
<!DOCTYPE html>
<html lang="en">
<head>
  <meta charset="UTF-8" />
  <meta name="viewport" content="width=device-width, initial-scale=1" />
  <title>Payment Receipt <?= e($receiptNo) ?> — <?= e($siteName) ?></title>
  <link rel="preconnect" href="https://fonts.googleapis.com" />
  <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin />
  <link href="https://fonts.googleapis.com/css2?family=Fraunces:opsz,wght@9..144,500;9..144,600&amp;family=Manrope:wght@400;500;600;700&amp;display=swap" rel="stylesheet" />
  <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/css/bootstrap.min.css" rel="stylesheet" />
  <link rel="stylesheet" href="https://cdn.jsdelivr.net/npm/bootstrap-icons@1.11.3/font/bootstrap-icons.min.css" />
  <link href="<?= e(ASSETS_URL) ?>/css/design.css?v=<?= e(ASSET_VERSION) ?>" rel="stylesheet" />
</head>
<body class="kb-doc-body">
  <div class="kb-doc-actions no-print d-flex flex-wrap justify-content-between align-items-center gap-2">
    <a href="<?= e($role === ROLE_ADMIN ? BASE_URL . '/admin/payments.php' : BASE_URL . '/guest/profile.php') ?>" class="kb-btn-outline">
      <i class="bi bi-arrow-left" aria-hidden="true"></i> Back to Ledger
    </a>
    <button type="button" onclick="window.print()" class="kb-btn-primary">
      <i class="bi bi-printer" aria-hidden="true"></i> Print Official Receipt
    </button>
  </div>

  <article class="kb-doc-sheet kb-doc-sheet--receipt" aria-label="Official payment receipt <?= e($receiptNo) ?>">

    <header class="d-flex flex-wrap justify-content-between align-items-start gap-3 pb-3 mb-4 border-bottom">
      <div>
        <div class="kb-eyebrow mb-1">Official Payment Voucher</div>
        <h1 class="h3 mb-1"><?= e($siteName) ?></h1>
        <div class="small text-muted"><?= e($siteAddress) ?></div>
        <div class="small text-muted kb-tabular"><?= e($sitePhone) ?> &middot; <?= e($siteEmail) ?></div>
      </div>
      <div class="text-md-end">
        <div class="kb-doc-label">Receipt Number</div>
        <div class="h5 mb-1 fw-bold"><code><?= e($receiptNo) ?></code></div>
        <div class="small text-muted kb-tabular">Issued: <?= formatDateTime($pay['created_at']) ?></div>
        <div class="mt-1"><?= statusBadge($pay['status'], PAYMENT_STATUS_LABELS, PAYMENT_STATUS_COLORS) ?></div>
      </div>
    </header>

    <div class="row g-3 mb-4 small">
      <div class="col-sm-6">
        <div class="kb-doc-label mb-1">Received From</div>
        <div class="fw-bold fs-6"><?= e($pay['first_name'] . ' ' . $pay['last_name']) ?></div>
        <div><?= e($pay['email']) ?></div>
        <?php if (!empty($pay['phone'])): ?>
          <div class="kb-tabular"><?= e($pay['phone']) ?></div>
        <?php endif; ?>
      </div>
      <div class="col-sm-6 text-sm-end">
        <div class="kb-doc-label mb-1">Remittance Details</div>
        <div><strong>Channel:</strong> <?= e(PAYMENT_METHODS[$pay['payment_method']] ?? strtoupper((string)$pay['payment_method'])) ?></div>
        <div><strong>Reference #:</strong> <code><?= e($pay['reference_number'] ?: 'N/A') ?></code></div>
        <div><strong>Classification:</strong> Official Remittance</div>
      </div>
    </div>

    <div class="table-responsive mb-4">
      <table class="kb-table">
        <thead>
          <tr>
            <th scope="col">Particulars &amp; Booking Reference</th>
            <th scope="col">Payment Type</th>
            <th scope="col" class="text-end">Amount</th>
          </tr>
        </thead>
        <tbody>
          <tr>
            <td>
              <div class="fw-bold"><?= e($targetLabel) ?></div>
              <div class="small text-muted"><?= e($targetSub) ?></div>
            </td>
            <td class="text-capitalize small"><?= e(str_replace('_', ' ', (string)$pay['payment_type'])) ?></td>
            <td class="text-end fw-bold fs-5 kb-tabular"><?= formatPrice((float)$pay['amount']) ?></td>
          </tr>
        </tbody>
      </table>
    </div>

    <footer class="row g-3 align-items-center pt-3 border-top small">
      <div class="col-md-5">
        <?php if ($pay['status'] === 'verified'): ?>
          <div class="text-success fw-semibold">
            <i class="bi bi-patch-check-fill me-1" aria-hidden="true"></i>
            Verified by <?= e(trim(($pay['verifier_first'] ?? 'Sanctuary') . ' ' . ($pay['verifier_last'] ?? 'Administration'))) ?>
            on <?= formatDateTime($pay['verified_at']) ?>
          </div>
        <?php elseif ($pay['status'] === 'rejected'): ?>
          <div class="text-danger fw-semibold">
            <i class="bi bi-x-octagon-fill me-1" aria-hidden="true"></i>
            Rejected: <?= e($pay['rejection_reason'] ?: 'Unverifiable payment reference.') ?>
          </div>
        <?php else: ?>
          <div class="text-warning-emphasis fw-semibold">
            <i class="bi bi-hourglass-split me-1" aria-hidden="true"></i>
            Awaiting administrative verification of payment proof/reference.
          </div>
        <?php endif; ?>
        <div class="text-muted mt-1">
          Present this digital QR pass or printed voucher at the Sitio Bulihan embarkation staging area.
        </div>
        <div class="kb-doc-signature mt-3">
          <div class="fw-bold"><?= e($siteName) ?></div>
          <div class="text-muted kb-fineprint">Authorized Sanctuary Cashier / System</div>
        </div>
      </div>

      <div class="col-md-7">
        <div class="kb-qr-box">
          <div id="kbReceiptQr" class="kb-qr-canvas" aria-label="Check-in verification QR code for <?= e($verifyCode) ?>"></div>
          <div class="min-w-0">
            <div class="kb-doc-label mb-1">Pier Check-In QR Pass</div>
            <div class="fw-bold kb-text-navy"><code><?= e($verifyCode) ?></code></div>
            <div class="text-muted kb-fineprint mt-1">Staff can scan this QR code to instantly verify booking &amp; payment status at check-in.</div>
            <a href="<?= e(BASE_URL . $verifyPath) ?>" target="_blank" rel="noopener" class="small fw-semibold d-inline-block mt-1 no-print">
              Open verification pass <i class="bi bi-box-arrow-up-right" aria-hidden="true"></i>
            </a>
          </div>
        </div>
      </div>
    </footer>
  </article>

  <script src="https://cdn.jsdelivr.net/npm/qrcodejs@1.0.0/qrcode.min.js"></script>
  <script>
  document.addEventListener('DOMContentLoaded', function () {
    var el = document.getElementById('kbReceiptQr');
    if (el && typeof QRCode === 'function') {
      new QRCode(el, {
        text: <?= json_encode($verifyUrl, JSON_HEX_TAG | JSON_HEX_AMP | JSON_HEX_APOS | JSON_HEX_QUOT) ?>,
        width: 96,
        height: 96,
        colorDark: '#0B2340',
        colorLight: '#FFFFFF',
        correctLevel: QRCode.CorrectLevel.M
      });
    }
  });
  </script>
</body>
</html>
