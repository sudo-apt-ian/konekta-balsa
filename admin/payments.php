<?php
/**
 * ============================================================
 * WAVERESERVE — Admin Payments & Down Payment Ledger (Module 12)
 * ============================================================
 * Full verification, rejection, and refund workflow for
 * cottage reservations, lifeguard enrollments, and research fees.
 * Synchronizes `reservations`, `trainee_enrollments`, and
 * `research_reservations` payment totals atomically.
 * ============================================================
 */
require_once __DIR__ . '/../config/session.php';
require_once __DIR__ . '/../config/database.php';
require_once __DIR__ . '/../config/constants.php';
require_once __DIR__ . '/../includes/functions.php';
require_once __DIR__ . '/../includes/auth.php';
require_once __DIR__ . '/../includes/services/payment_service.php';

requireRole(ROLE_ADMIN);

$currentAdmin = currentUser();
$adminId      = (int)$currentAdmin['id'];
$db           = db();

/**
 * Synchronize enrollment or research payment totals after a payment status change.
 */
function syncSecondaryTargetTotals(PDO $db, ?int $enrollmentId, ?int $researchId): void
{
    if ($enrollmentId) {
        $stmtEnr = $db->prepare(
            'SELECT te.id, tp.fee
             FROM trainee_enrollments te
             JOIN training_schedules ts ON ts.id = te.schedule_id
             JOIN training_programs tp ON tp.id = ts.program_id
             WHERE te.id = ? LIMIT 1'
        );
        $stmtEnr->execute([$enrollmentId]);
        $enr = $stmtEnr->fetch();
        if ($enr) {
            $stmtSum = $db->prepare(
                "SELECT COALESCE(SUM(CASE WHEN status = 'verified' AND payment_type != 'refund' THEN amount ELSE 0 END), 0)
                 FROM payments WHERE enrollment_id = ?"
            );
            $stmtSum->execute([$enrollmentId]);
            $paid = round((float)$stmtSum->fetchColumn(), 2);
            $fee  = (float)$enr['fee'];
            $pStat = $paid <= 0 ? 'unpaid' : ($paid >= $fee ? 'paid' : 'partial');
            $db->prepare('UPDATE trainee_enrollments SET amount_paid = ?, payment_status = ? WHERE id = ?')
               ->execute([$paid, $pStat, $enrollmentId]);
        }
    }

    if ($researchId) {
        $stmtRes = $db->prepare('SELECT id, fee, payment_status FROM research_reservations WHERE id = ? LIMIT 1');
        $stmtRes->execute([$researchId]);
        $rr = $stmtRes->fetch();
        if ($rr && $rr['payment_status'] !== 'waived') {
            $stmtSum = $db->prepare(
                "SELECT COALESCE(SUM(CASE WHEN status = 'verified' AND payment_type != 'refund' THEN amount ELSE 0 END), 0)
                 FROM payments WHERE research_id = ?"
            );
            $stmtSum->execute([$researchId]);
            $paid = round((float)$stmtSum->fetchColumn(), 2);
            $fee  = (float)$rr['fee'];
            $pStat = $paid <= 0 ? 'unpaid' : ($paid >= $fee ? 'paid' : 'partial');
            $db->prepare('UPDATE research_reservations SET amount_paid = ?, payment_status = ? WHERE id = ?')
               ->execute([$paid, $pStat, $researchId]);
        }
    }
}

// ── Handle POST Actions ──────────────────────────────────────
if (($_SERVER['REQUEST_METHOD'] ?? 'GET') === 'POST') {
    requireCsrf();
    $action    = $_POST['action'] ?? '';
    $paymentId = (int)($_POST['payment_id'] ?? 0);

    $stmtPay = $db->prepare('SELECT * FROM payments WHERE id = ? LIMIT 1');
    $stmtPay->execute([$paymentId]);
    $pay = $stmtPay->fetch();

    if ($pay) {
        // State machine: only payments that are still awaiting review can be verified or rejected.
        // (Prevents re-verifying rejected/refunded rows and double-processing.)
        if (in_array($action, ['verify_payment', 'reject_payment'], true) && $pay['status'] !== 'pending') {
            setFlash('warning', 'Payment #' . $paymentId . ' is already ' . $pay['status'] . ' and cannot be changed this way.');
            redirect(BASE_URL . '/admin/payments.php');
        }

        if ($action === 'verify_payment') {
            if (paymentWouldOverpay($db, $pay)) {
                setFlash('danger', 'Cannot verify payment #' . $paymentId . ': it would exceed the amount owed on this booking. Reject it or adjust the booking first.');
                redirect(BASE_URL . '/admin/payments.php');
            }

            $db->beginTransaction();
            $verifyStmt = $db->prepare(
                "UPDATE payments
                 SET status = 'verified', verified_by = ?, verified_at = NOW(), rejection_reason = NULL
                 WHERE id = ? AND status = 'pending'"
            );
            $verifyStmt->execute([$adminId, $paymentId]);
            if ($verifyStmt->rowCount() !== 1) {
                $db->rollBack();
                setFlash('warning', 'Payment #' . $paymentId . ' was already processed by someone else.');
                redirect(BASE_URL . '/admin/payments.php');
            }

            if (!empty($pay['reservation_id'])) {
                syncReservationPaymentTotals((int)$pay['reservation_id'], $db);
            } else {
                syncSecondaryTargetTotals(
                    $db,
                    !empty($pay['enrollment_id']) ? (int)$pay['enrollment_id'] : null,
                    !empty($pay['research_id']) ? (int)$pay['research_id'] : null
                );
            }

            createNotification(
                (int)$pay['user_id'],
                NOTIF_PAYMENT,
                'Payment Verified (' . formatPrice((float)$pay['amount']) . ')',
                'Your payment reference ' . ($pay['reference_number'] ?: '#' . $paymentId) . ' has been verified.',
                BASE_URL . '/guest/profile.php'
            );

            logActivity($adminId, 'admin_verify_payment', 'payments', $paymentId, ['status' => $pay['status']], ['status' => 'verified']);
            $db->commit();

            // Send payment verified email to customer if SMTP is configured
            try {
                require_once __DIR__ . '/../includes/mailer.php';
                $stmtPayUser = $db->prepare('SELECT email, first_name FROM users WHERE id = ? LIMIT 1');
                $stmtPayUser->execute([(int)$pay['user_id']]);
                $pu = $stmtPayUser->fetch();
                if ($pu && !empty($pu['email'])) {
                    sendPaymentVerifiedEmail((string)$pu['email'], (string)$pu['first_name'], [
                        'amount_formatted' => formatPrice((float)$pay['amount']),
                        'method_label'     => PAYMENT_METHODS[$pay['payment_method']] ?? strtoupper((string)$pay['payment_method']),
                        'reference_number' => (string)($pay['reference_number'] ?: '#' . $paymentId),
                    ]);
                }
            } catch (Throwable $mailErr) {
                error_log('Payment verified email error: ' . $mailErr->getMessage());
            }

            setFlash('success', 'Verified payment #' . $paymentId . ' (' . formatPrice((float)$pay['amount']) . ').');
        } elseif ($action === 'reject_payment') {
            $reason = mb_substr(trim((string)($_POST['rejection_reason'] ?? '')), 0, 500) ?: 'Unverifiable reference number or receipt.';
            $db->beginTransaction();
            $rejectStmt = $db->prepare(
                "UPDATE payments
                 SET status = 'rejected', verified_by = ?, verified_at = NOW(), rejection_reason = ?
                 WHERE id = ? AND status = 'pending'"
            );
            $rejectStmt->execute([$adminId, $reason, $paymentId]);
            if ($rejectStmt->rowCount() !== 1) {
                $db->rollBack();
                setFlash('warning', 'Payment #' . $paymentId . ' was already processed by someone else.');
                redirect(BASE_URL . '/admin/payments.php');
            }

            if (!empty($pay['reservation_id'])) {
                syncReservationPaymentTotals((int)$pay['reservation_id'], $db);
            } else {
                syncSecondaryTargetTotals(
                    $db,
                    !empty($pay['enrollment_id']) ? (int)$pay['enrollment_id'] : null,
                    !empty($pay['research_id']) ? (int)$pay['research_id'] : null
                );
            }

            createNotification(
                (int)$pay['user_id'],
                NOTIF_PAYMENT,
                'Payment Rejected (' . formatPrice((float)$pay['amount']) . ')',
                'Reason: ' . $reason,
                BASE_URL . '/guest/profile.php'
            );

            logActivity($adminId, 'admin_reject_payment', 'payments', $paymentId, ['status' => $pay['status']], ['status' => 'rejected', 'reason' => $reason]);
            $db->commit();
            setFlash('warning', 'Rejected payment #' . $paymentId . '.');
        } elseif ($action === 'refund_payment') {
            $refundAmt = (float)($_POST['refund_amount'] ?? $pay['amount']);
            $reason    = trim((string)($_POST['refund_reason'] ?? 'Administrative refund processed.'));
            $resRfd    = processPaymentRefund($adminId, $paymentId, $refundAmt, $reason);
            setFlash($resRfd['success'] ? 'info' : 'danger', $resRfd['message']);
        }
    }
    redirect(BASE_URL . '/admin/payments.php');
}

// ── KPIs & Filters ───────────────────────────────────────────
$realVerifiedRevenue = getRealVerifiedRevenue($db);
$verifiedCount       = (int)$db->query("SELECT COUNT(*) FROM payments WHERE status = 'verified' AND is_demo = 0 AND payment_type != 'refund'")->fetchColumn();
$pendingCount        = (int)$db->query("SELECT COUNT(*) FROM payments WHERE status = 'pending' AND is_demo = 0")->fetchColumn();

$statusFilter = trim((string)($_GET['status'] ?? ''));

$where  = ['p.is_demo = 0'];
$params = [];
if ($statusFilter !== '' && isset(PAYMENT_STATUS_LABELS[$statusFilter])) {
    $where[]  = 'p.status = ?';
    $params[] = $statusFilter;
}
$whereSql = 'WHERE ' . implode(' AND ', $where);

$stmt = $db->prepare(
    "SELECT p.*, u.first_name, u.last_name, u.email,
            r.reference_code AS res_code,
            te.reference_code AS enr_code,
            rr.reference_code AS rs_code
     FROM payments p
     JOIN users u ON u.id = p.user_id
     LEFT JOIN reservations r ON r.id = p.reservation_id
     LEFT JOIN trainee_enrollments te ON te.id = p.enrollment_id
     LEFT JOIN research_reservations rr ON rr.id = p.research_id
     {$whereSql}
     ORDER BY CASE p.status WHEN 'pending' THEN 0 ELSE 1 END, p.created_at DESC, p.id DESC"
);
$stmt->execute($params);
$payments = $stmt->fetchAll();

$pageTitle      = 'Payments Ledger — ' . APP_NAME;
$pageHeading    = 'Online Payment & Down Payment Ledger';
$pageSubheading = 'Verify GCash, Maya, BDO bank transfer, and on-site cash remittances, manage down payments, and issue official receipts.';

include __DIR__ . '/../includes/admin_header.php';
?>

<!-- KPI Row -->
<div class="row g-3 mb-4">
  <div class="col-md-4">
    <div class="kb-stat-box">
      <div class="kb-stat-label">Verified Revenue</div>
      <div class="kb-stat-val kb-tabular text-success"><?= formatPrice($realVerifiedRevenue) ?></div>
    </div>
  </div>
  <div class="col-md-4">
    <div class="kb-stat-box">
      <div class="kb-stat-label">Verified Payments</div>
      <div class="kb-stat-val kb-tabular"><?= $verifiedCount ?></div>
    </div>
  </div>
  <div class="col-md-4">
    <div class="kb-stat-box">
      <div class="kb-stat-label">Pending Verification Queue</div>
      <div class="kb-stat-val kb-tabular"><?= $pendingCount ?></div>
    </div>
  </div>
</div>

<!-- Filter Bar -->
<div class="kb-card p-3 mb-3 d-flex flex-wrap justify-content-between align-items-center gap-2">
  <div class="d-flex flex-wrap gap-2">
    <a href="<?= e(BASE_URL) ?>/admin/payments.php" class="<?= $statusFilter === '' ? 'kb-btn-primary' : 'kb-btn-outline' ?> btn-sm py-1 px-3">All Payments</a>
    <a href="<?= e(BASE_URL) ?>/admin/payments.php?status=pending" class="<?= $statusFilter === 'pending' ? 'kb-btn-primary' : 'kb-btn-outline' ?> btn-sm py-1 px-3">Pending (<?= $pendingCount ?>)</a>
    <a href="<?= e(BASE_URL) ?>/admin/payments.php?status=verified" class="<?= $statusFilter === 'verified' ? 'kb-btn-primary' : 'kb-btn-outline' ?> btn-sm py-1 px-3">Verified</a>
  </div>
</div>

<div class="kb-card p-0 overflow-hidden">
  <div class="table-responsive">
    <table class="kb-table">
      <thead>
        <tr>
          <th>ID &amp; Target</th>
          <th>Client</th>
          <th>Channel &amp; Reference</th>
          <th>Amount &amp; Type</th>
          <th>Status</th>
          <th class="text-end">Verification Action</th>
        </tr>
      </thead>
      <tbody>
        <?php if (empty($payments)): ?>
          <tr><td colspan="6" class="text-center py-4 text-muted">No payment records match your filter.</td></tr>
        <?php else: ?>
          <?php foreach ($payments as $p):
            $targetCode = $p['res_code'] ?: ($p['enr_code'] ?: ($p['rs_code'] ?: 'N/A'));
            $targetModule = $p['res_code'] ? 'Cottage Stay' : ($p['enr_code'] ? 'Lifeguard Training' : 'Research Fee');
          ?>
            <tr>
              <td>
                <div class="small text-muted">#<?= (int)$p['id'] ?> · <?= e($targetModule) ?></div>
                <code><?= e($targetCode) ?></code>
              </td>
              <td>
                <div class="fw-semibold"><?= e($p['first_name'] . ' ' . $p['last_name']) ?></div>
                <div class="small text-muted"><?= e($p['email']) ?></div>
              </td>
              <td>
                <span class="text-uppercase fw-semibold small"><?= e(PAYMENT_METHODS[$p['payment_method']] ?? $p['payment_method']) ?></span>
                <div class="small text-muted">
                  <code><?= e($p['reference_number'] ?: 'No Ref') ?></code>
                  <?php if (!empty($p['proof_image'])): ?>
                    &middot; <a href="<?= e(BASE_URL) ?>/api/file.php?type=payment_proof&amp;id=<?= (int)$p['id'] ?>" target="_blank" class="text-decoration-none">Proof</a>
                  <?php endif; ?>
                </div>
              </td>
              <td class="kb-tabular">
                <div class="fw-bold"><?= formatPrice((float)$p['amount']) ?></div>
                <div class="small text-muted"><?= e(str_replace('_', ' ', $p['payment_type'])) ?></div>
              </td>
              <td><?= statusBadge($p['status'], PAYMENT_STATUS_LABELS, PAYMENT_STATUS_COLORS) ?></td>
              <td class="text-end">
                <?php if ($p['status'] === 'pending'): ?>
                  <div class="d-inline-flex gap-1">
                    <form method="POST" action="<?= e(BASE_URL) ?>/admin/payments.php" class="d-inline">
                      <?= csrfField() ?>
                      <input type="hidden" name="action" value="verify_payment" />
                      <input type="hidden" name="payment_id" value="<?= (int)$p['id'] ?>" />
                      <button type="submit" class="btn btn-sm btn-success py-1 px-2" title="Verify Payment">
                        <i class="bi bi-check2-circle"></i> Verify
                      </button>
                    </form>
                    <form method="POST" action="<?= e(BASE_URL) ?>/admin/payments.php" class="d-inline">
                      <?= csrfField() ?>
                      <input type="hidden" name="action" value="reject_payment" />
                      <input type="hidden" name="payment_id" value="<?= (int)$p['id'] ?>" />
                      <input type="hidden" name="rejection_reason" value="Reference number could not be verified." />
                      <button type="submit" class="btn btn-sm btn-outline-danger py-1 px-2" title="Reject Payment">
                        <i class="bi bi-x-circle"></i>
                      </button>
                    </form>
                    <a href="<?= e(BASE_URL) ?>/account/receipt.php?payment_id=<?= (int)$p['id'] ?>" class="kb-btn-outline btn-sm py-1 px-2" title="View / Print Receipt">
                      <i class="bi bi-printer"></i>
                    </a>
                  </div>
                <?php else: ?>
                  <div class="d-inline-flex align-items-center gap-1">
                    <span class="small text-muted me-1"><?= $p['verified_at'] ? formatDate($p['verified_at']) : 'Processed' ?></span>
                    <?php if ($p['status'] === 'verified' && $p['payment_type'] !== 'refund'): ?>
                      <form method="POST" action="<?= e(BASE_URL) ?>/admin/payments.php" class="d-inline">
                        <?= csrfField() ?>
                        <input type="hidden" name="action" value="refund_payment" />
                        <input type="hidden" name="payment_id" value="<?= (int)$p['id'] ?>" />
                        <input type="hidden" name="refund_amount" value="<?= (float)$p['amount'] ?>" />
                        <button type="submit" class="btn btn-sm btn-outline-secondary py-1 px-2" title="Issue Full Refund">
                          <i class="bi bi-arrow-counterclockwise"></i> Refund
                        </button>
                      </form>
                    <?php endif; ?>
                    <a href="<?= e(BASE_URL) ?>/account/receipt.php?payment_id=<?= (int)$p['id'] ?>" class="kb-btn-outline btn-sm py-1 px-2" title="View / Print Official Receipt">
                      <i class="bi bi-printer"></i> Receipt
                    </a>
                  </div>
                <?php endif; ?>
              </td>
            </tr>
          <?php endforeach; ?>
        <?php endif; ?>
      </tbody>
    </table>
  </div>
</div>

<?php include __DIR__ . '/../includes/admin_footer.php'; ?>

