<?php
/**
 * ============================================================
 * KUYA JESSIE'S FLOATING HOUSES — Official Payment Portal
 * ============================================================
 * Handles customer payment submissions for Cottage Reservations,
 * Lifeguard Training, and Marine Research with official accounts:
 * - GCash: JESIDERIO D (0949 323 3940)
 * - Maya: Jesiderio Fronda Delos Reyes (0949 323 3940)
 * - BDO Bank: JESIDERIO FRONDA DELOS REYES (011820038414)
 *
 * Rules:
 * - Minimum reservation fee: ₱2,000 (deductible from final billing).
 * - Full payment on-site during registration or upon request.
 * - Payments are reviewed and verified by the administrator.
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

$type     = trim((string)($_POST['type'] ?? $_GET['type'] ?? 'reservation'));
$targetId = (int)($_POST['id'] ?? $_GET['id'] ?? 0);

if (!in_array($type, ['reservation', 'enrollment', 'research'], true) || $targetId <= 0) {
    setFlash('warning', 'Invalid payment target specified.');
    redirect(ROLE_DASHBOARDS[$role] ?? BASE_URL);
}

// Fetch target record and compute financials
$targetRecord = null;
$itemTitle    = '';
$refCode      = '';
$totalAmount  = 0.0;
$amountPaid   = 0.0;
$balanceDue   = 0.0;
$dpRequired   = 0.0;
$returnUrl    = ROLE_DASHBOARDS[$role] ?? BASE_URL;

if ($type === 'reservation') {
    $stmt = $db->prepare(
        'SELECT r.*, c.name AS cottage_name
         FROM reservations r JOIN cottages c ON c.id = r.cottage_id
         WHERE r.id = ? AND r.user_id = ? LIMIT 1'
    );
    $stmt->execute([$targetId, $userId]);
    $targetRecord = $stmt->fetch();
    if ($targetRecord) {
        $itemTitle   = 'Floating Cottage Stay — ' . $targetRecord['cottage_name'];
        $refCode     = $targetRecord['reference_code'];
        $totalAmount = (float)$targetRecord['total_amount'];
        $amountPaid  = (float)$targetRecord['amount_paid'];
        $balanceDue  = max(0.0, (float)$targetRecord['balance']);
        $dpRequired  = (float)$targetRecord['down_payment_required'];
        $returnUrl   = BASE_URL . '/guest/reservations.php';
    }
} elseif ($type === 'enrollment') {
    $stmt = $db->prepare(
        'SELECT te.*, tp.title AS program_title, tp.fee, ts.batch_code
         FROM trainee_enrollments te
         JOIN training_schedules ts ON ts.id = te.schedule_id
         JOIN training_programs tp ON tp.id = ts.program_id
         WHERE te.id = ? AND te.user_id = ? LIMIT 1'
    );
    $stmt->execute([$targetId, $userId]);
    $targetRecord = $stmt->fetch();
    if ($targetRecord) {
        $itemTitle   = 'Lifeguard Training — ' . $targetRecord['program_title'] . ' (' . $targetRecord['batch_code'] . ')';
        $refCode     = $targetRecord['reference_code'];
        $totalAmount = (float)$targetRecord['fee'];
        $amountPaid  = (float)$targetRecord['amount_paid'];
        $balanceDue  = max(0.0, round($totalAmount - $amountPaid, 2));
        $dpRequired  = round($totalAmount * 0.50, 2);
        $returnUrl   = BASE_URL . '/trainee/enrollments.php';
    }
} elseif ($type === 'research') {
    $stmt = $db->prepare(
        'SELECT * FROM research_reservations WHERE id = ? AND user_id = ? LIMIT 1'
    );
    $stmt->execute([$targetId, $userId]);
    $targetRecord = $stmt->fetch();
    if ($targetRecord) {
        $itemTitle   = 'Marine Field Station Fee — ' . truncate($targetRecord['title'], 60);
        $refCode     = $targetRecord['reference_code'];
        $totalAmount = (float)$targetRecord['fee'];
        $amountPaid  = (float)$targetRecord['amount_paid'];
        $balanceDue  = max(0.0, round($totalAmount - $amountPaid, 2));
        $dpRequired  = $balanceDue;
        $returnUrl   = BASE_URL . '/researcher/projects.php';
    }
}

if (!$targetRecord) {
    setFlash('danger', 'Target booking or enrollment record not found.');
    redirect(ROLE_DASHBOARDS[$role] ?? BASE_URL);
}

$suggestedAmount = $amountPaid <= 0 && $dpRequired > 0 && $dpRequired < $balanceDue ? $dpRequired : $balanceDue;

// Must be defined BEFORE the POST handler below (it is used for server-side fee enforcement).
$minResFee = (float)getSetting('min_reservation_fee', '2000.00');

$payTargetColumn = ['reservation' => 'reservation_id', 'enrollment' => 'enrollment_id', 'research' => 'research_id'][$type];
$payTargetTable  = ['reservation' => 'reservations', 'enrollment' => 'trainee_enrollments', 'research' => 'research_reservations'][$type];

// ── Handle Payment Submission ────────────────────────────────
if (($_SERVER['REQUEST_METHOD'] ?? 'GET') === 'POST') {
    requireCsrf();

    $amount        = round((float)($_POST['amount'] ?? 0), 2);
    $paymentType   = $_POST['payment_type'] ?? 'down_payment';
    $paymentMethod = $_POST['payment_method'] ?? 'gcash';
    $refNumber     = mb_substr(trim((string)($_POST['reference_number'] ?? '')), 0, 100);
    $notes         = mb_substr(trim((string)($_POST['notes'] ?? '')), 0, 1000);
    $allowDemo     = defined('ALLOW_DEMO_PAYMENT') && ALLOW_DEMO_PAYMENT;
    $isDemo        = ($allowDemo && ($paymentMethod === 'demo' || !empty($_POST['is_demo']))) ? 1 : 0;

    if (!in_array($paymentType, ['down_payment', 'full_payment', 'balance'], true)) {
        $paymentType = 'down_payment';
    }
    $allowedMethods = $allowDemo
        ? ['gcash', 'maya', 'bank_transfer', 'cash', 'demo']
        : ['gcash', 'maya', 'bank_transfer', 'cash'];
    if (!in_array($paymentMethod, $allowedMethods, true)) {
        $paymentMethod = 'gcash';
    }

    // Pending (not yet verified) submissions already reserve part of the balance: they count
    // toward the overpayment limit and block duplicate submissions.
    $stmtPend = $db->prepare(
        "SELECT COALESCE(SUM(amount), 0) FROM payments
         WHERE {$payTargetColumn} = ? AND status = 'pending' AND payment_type != 'refund'"
    );
    $stmtPend->execute([$targetId]);
    $pendingTotal = round((float)$stmtPend->fetchColumn(), 2);
    $remaining    = max(0.0, round($balanceDue - $pendingTotal, 2));

    if ($amount <= 0 || $amount > ($remaining + 0.01)) {
        $msg = $pendingTotal > 0
            ? 'You already have ' . formatPrice($pendingTotal) . ' awaiting verification. You can submit at most ' . formatPrice($remaining) . ' more.'
            : 'Please enter a valid payment amount between ₱1.00 and ' . formatPrice($balanceDue) . '.';
        setFlash('danger', $msg);
        redirect(BASE_URL . "/account/pay.php?type={$type}&id={$targetId}");
    }

    // Enforce ₱2,000 minimum reservation fee for COTTAGE RESERVATIONS only (not training/research),
    // capped at what is actually still owed on the booking.
    if ($type === 'reservation' && $paymentMethod !== 'cash' && $isDemo === 0) {
        $effectiveMin = round(min($minResFee, $remaining), 2);
        if ($amount < ($effectiveMin - 0.01)) {
            setFlash('danger', 'The minimum reservation fee for cottage bookings is ' . formatPrice($effectiveMin) . '. Please enter at least this amount.');
            redirect(BASE_URL . "/account/pay.php?type={$type}&id={$targetId}");
        }
    }

    if ($isDemo === 0 && $paymentMethod !== 'cash' && $refNumber === '') {
        setFlash('danger', 'Please enter your ' . strtoupper($paymentMethod) . ' transaction reference number.');
        redirect(BASE_URL . "/account/pay.php?type={$type}&id={$targetId}");
    }

    // A transfer reference number can back only one live payment (blocks re-use of the same receipt)
    if ($isDemo === 0 && $refNumber !== '') {
        $stmtDupRef = $db->prepare(
            "SELECT id FROM payments WHERE reference_number = ? AND status IN ('pending','verified') AND is_demo = 0 LIMIT 1"
        );
        $stmtDupRef->execute([$refNumber]);
        if ($stmtDupRef->fetchColumn()) {
            setFlash('danger', 'That transaction reference number has already been submitted. If this is a mistake, contact the resort administrator.');
            redirect(BASE_URL . "/account/pay.php?type={$type}&id={$targetId}");
        }
    }

    if ($isDemo === 1 && $refNumber === '') {
        $refNumber = 'DEMO-' . date('YmdHis') . '-' . random_int(100, 999);
    }

    $proofImage = null;
    if (!empty($_FILES['proof_image']['name']) && $_FILES['proof_image']['error'] !== UPLOAD_ERR_NO_FILE) {
        $up = handleUpload($_FILES['proof_image'], 'payments', ALLOWED_IMAGE_EXT);
        if (!$up['ok']) {
            setFlash('danger', $up['error']);
            redirect(BASE_URL . "/account/pay.php?type={$type}&id={$targetId}");
        }
        $proofImage = $up['filename'];
    }

    $resCol = $type === 'reservation' ? $targetId : null;
    $enrCol = $type === 'enrollment'  ? $targetId : null;
    $rsCol  = $type === 'research'    ? $targetId : null;

    // Serialize concurrent submissions (double-click / parallel requests) for this booking:
    // lock the target row, re-check pending totals and reference reuse, then insert atomically.
    $db->beginTransaction();
    try {
        $db->prepare("SELECT id FROM {$payTargetTable} WHERE id = ? AND user_id = ? FOR UPDATE")->execute([$targetId, $userId]);

        $stmtPend->execute([$targetId]);
        $pendingNow = round((float)$stmtPend->fetchColumn(), 2);
        if ($amount > (max(0.0, round($balanceDue - $pendingNow, 2)) + 0.01)) {
            $db->rollBack();
            setFlash('danger', 'A payment for this booking was just submitted. Please wait for administrator verification before paying again.');
            redirect(BASE_URL . "/account/pay.php?type={$type}&id={$targetId}");
        }
        if ($isDemo === 0 && $refNumber !== '') {
            $stmtDupRef->execute([$refNumber]);
            if ($stmtDupRef->fetchColumn()) {
                $db->rollBack();
                setFlash('danger', 'That transaction reference number has already been submitted.');
                redirect(BASE_URL . "/account/pay.php?type={$type}&id={$targetId}");
            }
        }

        $stmtIns = $db->prepare(
            "INSERT INTO payments
             (reservation_id, enrollment_id, research_id, user_id, amount, payment_type,
              payment_method, is_demo, reference_number, proof_image, status, notes)
             VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?, ?, 'pending', ?)"
        );
        $stmtIns->execute([
            $resCol, $enrCol, $rsCol, $userId, $amount, $paymentType,
            $paymentMethod, $isDemo, $refNumber ?: null, $proofImage, $notes ?: null,
        ]);
        $payId = (int)$db->lastInsertId();
        $db->commit();
    } catch (Throwable $e) {
        if ($db->inTransaction()) {
            $db->rollBack();
        }
        error_log('Payment submission failed: ' . $e->getMessage());
        setFlash('danger', 'We could not record your payment right now. Please try again.');
        redirect(BASE_URL . "/account/pay.php?type={$type}&id={$targetId}");
    }

    // Notify Admin
    createNotification(
        1,
        NOTIF_PAYMENT,
        ($isDemo ? '[DEMO] ' : '') . 'Payment Submitted (' . formatPrice($amount) . ')',
        $user['first_name'] . ' ' . $user['last_name'] . ' submitted a ' . strtoupper($paymentMethod) . ' payment for ' . $refCode . ' awaiting admin verification.',
        BASE_URL . '/admin/payments.php'
    );

    logActivity($userId, 'client_submit_payment', 'payments', $payId, null, [
        'type'   => $type,
        'id'     => $targetId,
        'amount' => $amount,
        'method' => $paymentMethod,
        'demo'   => $isDemo,
    ]);

    setFlash('success', 'Payment of ' . formatPrice($amount) . ' (' . strtoupper($paymentMethod) . ') submitted successfully! The administrator will review and verify your remittance.');
    redirect($returnUrl);
}

// Business settings for payment accounts
$gcashName   = getSetting('gcash_account_name', 'Jesiderio Fronda Delos Reyes');
if (strcasecmp(trim($gcashName), 'JESIDERIO D') === 0 || trim($gcashName) === '') {
    $gcashName = 'Jesiderio Fronda Delos Reyes';
}
$gcashNumber = getSetting('gcash_account_number', '0949 323 3940');
$mayaName    = getSetting('maya_account_name', 'Jesiderio Fronda Delos Reyes');
$mayaNumber  = getSetting('maya_account_number', '0949 323 3940');
$bankName    = getSetting('bank_name', 'BDO Bank');
$bankAccName = getSetting('bank_account_name', 'JESIDERIO FRONDA DELOS REYES');
$bankAccNo   = getSetting('bank_account_number', '011820038414');

$pageTitle = 'Submit Payment (' . $refCode . ') — ' . APP_NAME;
include __DIR__ . '/../includes/header.php';
?>

<section class="kb-page-header">
  <div class="container">
    <div class="d-flex flex-wrap justify-content-between align-items-end gap-3">
      <div>
        <span class="kb-eyebrow kb-eyebrow-sand">Kuya Jessie's Floating Houses &middot; Remittance Desk</span>
        <h1 class="display-6 mb-1 text-white">Submit Down Payment or Balance</h1>
        <p class="mb-0 text-white-50">Booking Reference: <code><?= e($refCode) ?></code> &middot; <?= e($itemTitle) ?></p>
      </div>
      <a href="<?= e($returnUrl) ?>" class="btn btn-outline-light">&larr; Back</a>
    </div>
  </div>
</section>

<section class="kb-section">
  <div class="container kb-container--wide">
    <!-- Payment Conditions Banner -->
    <div class="kb-inset p-3 mb-4 d-flex align-items-start gap-3">
      <i class="bi bi-shield-check text-primary fs-3 mt-1"></i>
      <div>
        <h2 class="h6 fw-bold mb-1 kb-text-navy">Official Payment Conditions</h2>
        <ul class="small text-muted mb-0 ps-3 kb-list-relaxed">
          <li>Minimum reservation fee: <strong><?= formatPrice($minResFee) ?></strong>.</li>
          <li>The reservation fee is <strong>fully deductible</strong> from the final billing.</li>
          <li>Full payment is made <strong>on-site during registration</strong> or upon request.</li>
          <li>Payments require <strong>administrator verification</strong> before status updates to Confirmed.</li>
        </ul>
      </div>
    </div>

    <div class="row g-4">
      <!-- Left Column: Payment Instructions (GCash, Maya, BDO) -->
      <div class="col-lg-5">
        <!-- Billing Statement Card -->
        <div class="kb-card p-4 mb-4">
          <span class="kb-eyebrow">Statement Summary</span>
          <h2 class="h5 mb-3"><?= e($refCode) ?></h2>
          <div class="small d-flex justify-content-between mb-1">
            <span class="text-muted">Total Amount:</span>
            <strong class="kb-tabular"><?= formatPrice($totalAmount) ?></strong>
          </div>
          <div class="small d-flex justify-content-between mb-1">
            <span class="text-muted">Verified Amount Paid:</span>
            <strong class="kb-tabular text-success"><?= formatPrice($amountPaid) ?></strong>
          </div>
          <div class="small d-flex justify-content-between mb-1">
            <span class="text-muted">Required Reservation Fee:</span>
            <strong class="kb-tabular text-primary"><?= formatPrice($dpRequired) ?></strong>
          </div>
          <div class="d-flex justify-content-between pt-2 mt-2 border-top fw-bold">
            <span>Remaining Balance Due:</span>
            <span class="kb-tabular text-danger"><?= formatPrice($balanceDue) ?></span>
          </div>
        </div>

        <!-- 4. GCash Payment Experience Box -->
        <div class="kb-card p-4 mb-3">
          <div class="d-flex justify-content-between align-items-center mb-2">
            <span class="kb-badge kb-badge-info fs-6 px-3 py-1">GCASH INSTRUCTIONS</span>
            <span class="small text-muted">Recommended</span>
          </div>
          <p class="small text-muted mb-2">Follow these steps to complete your reservation fee transfer:</p>
          <div class="kb-inset p-3 mb-3">
            <div class="small text-muted">Recipient Name:</div>
            <div class="fw-bold fs-6"><?= e($gcashName) ?></div>
            <div class="small text-muted mt-1">GCash Account Number:</div>
            <div class="d-flex align-items-center justify-content-between gap-2 flex-wrap mt-1">
              <span class="font-monospace fw-bold fs-5 kb-text-ocean kb-tabular"><?= e($gcashNumber) ?></span>
              <button type="button" class="kb-copy-btn"
                      data-copy="<?= e(preg_replace('/\s+/', '', $gcashNumber)) ?>"
                      data-copy-label="GCash number"
                      aria-label="Copy GCash account number">
                <i class="bi bi-copy" aria-hidden="true"></i><span>Copy</span>
              </button>
            </div>
          </div>
          <ol class="small text-muted ps-3 mb-0 kb-list-relaxed">
            <li>Open your GCash App and select <strong>Send Money &gt; Express Send</strong>.</li>
            <li>Enter recipient number <strong><?= e($gcashNumber) ?></strong> (verify name: <strong><?= e($gcashName) ?></strong>).</li>
            <li>Input the reservation fee amount (at least <strong><?= formatPrice($minResFee) ?></strong>).</li>
            <li>Save a screenshot of the completed transfer receipt.</li>
            <li>Enter your GCash <strong>Reference Number</strong> and upload the screenshot on the form.</li>
          </ol>
        </div>

        <!-- Maya & BDO Reference -->
        <div class="kb-card p-4">
          <span class="kb-eyebrow">Alternative Payment Channels</span>
          <div class="mb-3">
            <h3 class="h6 fw-bold mb-1 text-success">Maya</h3>
            <div class="small p-2 kb-inset">
              <div>Name: <strong><?= e($mayaName) ?></strong></div>
              <div class="d-flex align-items-center justify-content-between gap-2 flex-wrap mt-1">
                <span>Number: <strong class="font-monospace kb-tabular"><?= e($mayaNumber) ?></strong></span>
                <button type="button" class="kb-copy-btn"
                        data-copy="<?= e(preg_replace('/\s+/', '', $mayaNumber)) ?>"
                        data-copy-label="Maya number"
                        aria-label="Copy Maya account number">
                  <i class="bi bi-copy" aria-hidden="true"></i><span>Copy</span>
                </button>
              </div>
            </div>
          </div>
          <div>
            <h3 class="h6 fw-bold mb-1 text-warning">BDO Bank</h3>
            <div class="small p-2 kb-inset">
              <div>Account Name: <strong><?= e($bankAccName) ?></strong></div>
              <div class="d-flex align-items-center justify-content-between gap-2 flex-wrap mt-1">
                <span>Account Number: <code class="fw-bold"><?= e($bankAccNo) ?></code></span>
                <button type="button" class="kb-copy-btn"
                        data-copy="<?= e(preg_replace('/\s+/', '', $bankAccNo)) ?>"
                        data-copy-label="BDO account number"
                        aria-label="Copy BDO account number">
                  <i class="bi bi-copy" aria-hidden="true"></i><span>Copy</span>
                </button>
              </div>
            </div>
          </div>
        </div>
      </div>

      <!-- Right Column: Payment Submission Form -->
      <div class="col-lg-7">
        <div class="kb-card p-4">
          <span class="kb-eyebrow">Payment Remittance Form</span>
          <h2 class="h4 mb-3">Record &amp; Verify Payment</h2>

          <form method="POST" action="<?= e(BASE_URL) ?>/account/pay.php" enctype="multipart/form-data">
            <?= csrfField() ?>
            <input type="hidden" name="type" value="<?= e($type) ?>" />
            <input type="hidden" name="id" value="<?= $targetId ?>" />

            <div class="row g-3 mb-3">
              <div class="col-sm-6">
                <label class="kb-label">Payment Tranche *</label>
                <select name="payment_type" id="payTypeSelect" class="form-select kb-select" required>
                  <option value="down_payment" data-amt="<?= $suggestedAmount ?>">Reservation Fee / Down Payment (<?= formatPrice($suggestedAmount) ?>)</option>
                  <option value="full_payment" data-amt="<?= $balanceDue ?>">Full Payment (<?= formatPrice($balanceDue) ?>)</option>
                  <option value="balance" data-amt="<?= $balanceDue ?>">Balance Payment (<?= formatPrice($balanceDue) ?>)</option>
                </select>
              </div>
              <div class="col-sm-6">
                <label class="kb-label">Amount Transferred (PHP) *</label>
                <input type="number" step="0.01" min="1" max="<?= $balanceDue ?>" name="amount" id="payAmountInput"
                       class="form-control kb-input kb-tabular" required value="<?= number_format($suggestedAmount, 2, '.', '') ?>" />
                <span class="small text-muted">Minimum reservation fee: <?= formatPrice($minResFee) ?></span>
              </div>
            </div>

            <div class="mb-3">
              <label class="kb-label">Selected Payment Method *</label>
              <select name="payment_method" id="payMethodSelect" class="form-select kb-select" required>
                <option value="gcash">GCash (Recipient: <?= e($gcashName) ?> &middot; <?= e($gcashNumber) ?>)</option>
                <option value="maya">Maya (Account: <?= e($mayaName) ?> &middot; <?= e($mayaNumber) ?>)</option>
                <option value="bank_transfer">BDO Bank Transfer (Account: <?= e($bankAccNo) ?>)</option>
                <option value="cash">On-Site Cash Payment (During Registration)</option>
              </select>
            </div>

            <div class="mb-3" id="refNumberGroup">
              <label class="kb-label">Transaction Reference Number *</label>
              <input type="text" name="reference_number" id="refNumberInput" class="form-control kb-input"
                     placeholder="e.g. 102938475612 (from GCash / Maya / BDO receipt)" />
              <div class="form-text small">Required for digital payments. Enter the official transaction reference number from your receipt.</div>
            </div>

            <div class="mb-3" id="proofUploadGroup">
              <label class="kb-label">Upload Proof of Payment / Receipt Screenshot</label>
              <input type="file" name="proof_image" class="form-control kb-input" accept=".jpg,.jpeg,.png,.webp" />
              <div class="form-text small">Upload your GCash transfer screenshot or bank deposit slip for rapid admin verification.</div>
            </div>

            <div class="mb-3">
              <label class="kb-label">Additional Payment Notes (Optional)</label>
              <textarea name="notes" rows="2" class="form-control kb-textarea" placeholder="Sender account name, time sent, or special remarks..."></textarea>
            </div>

            <button type="submit" class="kb-btn-primary w-100 justify-content-center py-2 fs-6">
              <i class="bi bi-shield-check me-1"></i> Submit Payment for Admin Verification
            </button>
          </form>
        </div>
      </div>
    </div>
  </div>
</section>

<script>
document.addEventListener('DOMContentLoaded', function () {
  var typeSel = document.getElementById('payTypeSelect');
  var amtInp  = document.getElementById('payAmountInput');
  var methodSel = document.getElementById('payMethodSelect');
  var refInp = document.getElementById('refNumberInput');

  if (typeSel && amtInp) {
    typeSel.addEventListener('change', function () {
      var opt = typeSel.options[typeSel.selectedIndex];
      var amt = opt ? opt.getAttribute('data-amt') : '';
      if (amt) amtInp.value = parseFloat(amt).toFixed(2);
    });
  }

  if (methodSel && refInp) {
    methodSel.addEventListener('change', function () {
      if (methodSel.value === 'cash') {
        refInp.required = false;
      } else {
        refInp.required = true;
      }
    });
  }
});
</script>

<?php include __DIR__ . '/../includes/footer.php'; ?>
