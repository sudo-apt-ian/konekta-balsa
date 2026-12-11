<?php
/**
 * ============================================================
 * WAVERESERVE — Payment & Down Payment Backend Service
 * ============================================================
 * Handles payment verification, rejection, on-site cash recording
 * (Admin & Staff), partial/full refunds, and polymorphic balance
 * synchronization across reservations, enrollments, and research.
 * ============================================================
 */
require_once __DIR__ . '/../../config/database.php';
require_once __DIR__ . '/../../config/constants.php';
require_once __DIR__ . '/../functions.php';
require_once __DIR__ . '/notification_service.php';

/**
 * Synchronize payment totals (`amount_paid`, `balance`, `payment_status`)
 * for whichever target (`reservation_id`, `enrollment_id`, or `research_id`)
 * is linked to a payment record.
 *
 * @param PDO      $db
 * @param int|null $reservationId
 * @param int|null $enrollmentId
 * @param int|null $researchId
 * @return array
 */
function syncTargetPaymentLedger(
    PDO $db,
    ?int $reservationId = null,
    ?int $enrollmentId = null,
    ?int $researchId = null
): array {
    if ($reservationId !== null && $reservationId > 0) {
        return syncReservationPaymentTotals($reservationId, $db);
    }

    if ($enrollmentId !== null && $enrollmentId > 0) {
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
                "SELECT
                    COALESCE(SUM(CASE WHEN status = 'verified' AND payment_type != 'refund' THEN amount ELSE 0 END), 0) -
                    COALESCE(SUM(CASE WHEN status IN ('verified', 'refunded') AND payment_type = 'refund' THEN amount ELSE 0 END), 0)
                 FROM payments WHERE enrollment_id = ?"
            );
            $stmtSum->execute([$enrollmentId]);
            $paid  = max(0.0, round((float)$stmtSum->fetchColumn(), 2));
            $fee   = (float)$enr['fee'];
            $pStat = $paid <= 0 ? 'unpaid' : ($paid >= $fee ? 'paid' : 'partial');
            $db->prepare('UPDATE trainee_enrollments SET amount_paid = ?, payment_status = ? WHERE id = ?')
               ->execute([$paid, $pStat, $enrollmentId]);

            return [
                'total_amount'   => $fee,
                'amount_paid'    => $paid,
                'balance'        => max(0.0, round($fee - $paid, 2)),
                'payment_status' => $pStat,
            ];
        }
    }

    if ($researchId !== null && $researchId > 0) {
        $stmtRes = $db->prepare('SELECT id, fee, payment_status FROM research_reservations WHERE id = ? LIMIT 1');
        $stmtRes->execute([$researchId]);
        $rr = $stmtRes->fetch();
        if ($rr && $rr['payment_status'] !== 'waived') {
            $stmtSum = $db->prepare(
                "SELECT
                    COALESCE(SUM(CASE WHEN status = 'verified' AND payment_type != 'refund' THEN amount ELSE 0 END), 0) -
                    COALESCE(SUM(CASE WHEN status IN ('verified', 'refunded') AND payment_type = 'refund' THEN amount ELSE 0 END), 0)
                 FROM payments WHERE research_id = ?"
            );
            $stmtSum->execute([$researchId]);
            $paid  = max(0.0, round((float)$stmtSum->fetchColumn(), 2));
            $fee   = (float)$rr['fee'];
            $pStat = $paid <= 0 ? 'unpaid' : ($paid >= $fee ? 'paid' : 'partial');
            $db->prepare('UPDATE research_reservations SET amount_paid = ?, payment_status = ? WHERE id = ?')
               ->execute([$paid, $pStat, $researchId]);

            return [
                'total_amount'   => $fee,
                'amount_paid'    => $paid,
                'balance'        => max(0.0, round($fee - $paid, 2)),
                'payment_status' => $pStat,
            ];
        }
    }

    return ['total_amount' => 0.0, 'amount_paid' => 0.0, 'balance' => 0.0, 'payment_status' => 'unpaid'];
}

/**
 * Record an on-site verified cash payment at the pier or sanctuary desk
 * (usable by both Admin and Staff/Instructor roles).
 *
 * @param int         $actorId
 * @param string      $targetType  'reservation' | 'enrollment' | 'research'
 * @param int         $targetId
 * @param float       $amount
 * @param string      $paymentType 'down_payment' | 'full_payment' | 'balance'
 * @param string|null $notes
 * @return array
 */
function recordOnsiteCashPayment(
    int $actorId,
    string $targetType,
    int $targetId,
    float $amount,
    string $paymentType = 'full_payment',
    ?string $notes = null
): array {
    $db = db();
    $amount = round($amount, 2);
    if ($amount <= 0) {
        return ['success' => false, 'message' => 'Cash payment amount must be greater than zero.'];
    }

    if (!in_array($paymentType, ['down_payment', 'full_payment', 'balance'], true)) {
        $paymentType = 'full_payment';
    }

    $resId    = null;
    $enrId    = null;
    $rsId     = null;
    $clientId = 0;
    $refCode  = '';

    if ($targetType === 'reservation') {
        $stmt = $db->prepare('SELECT id, user_id, reference_code FROM reservations WHERE id = ? LIMIT 1');
        $stmt->execute([$targetId]);
        $row = $stmt->fetch();
        if (!$row) return ['success' => false, 'message' => 'Reservation not found.'];
        $resId    = (int)$row['id'];
        $clientId = (int)$row['user_id'];
        $refCode  = (string)$row['reference_code'];
    } elseif ($targetType === 'enrollment') {
        $stmt = $db->prepare('SELECT id, user_id, reference_code FROM trainee_enrollments WHERE id = ? LIMIT 1');
        $stmt->execute([$targetId]);
        $row = $stmt->fetch();
        if (!$row) return ['success' => false, 'message' => 'Trainee enrollment not found.'];
        $enrId    = (int)$row['id'];
        $clientId = (int)$row['user_id'];
        $refCode  = (string)$row['reference_code'];
    } elseif ($targetType === 'research') {
        $stmt = $db->prepare('SELECT id, user_id, reference_code FROM research_reservations WHERE id = ? LIMIT 1');
        $stmt->execute([$targetId]);
        $row = $stmt->fetch();
        if (!$row) return ['success' => false, 'message' => 'Research project not found.'];
        $rsId     = (int)$row['id'];
        $clientId = (int)$row['user_id'];
        $refCode  = (string)$row['reference_code'];
    } else {
        return ['success' => false, 'message' => 'Invalid payment target type.'];
    }

    $cashRef = 'CASH-' . date('ymd') . '-' . strtoupper(substr(bin2hex(random_bytes(2)), 0, 4));
    $ownTx   = !$db->inTransaction();
    if ($ownTx) {
        $db->beginTransaction();
    }

    try {
        $stmtIns = $db->prepare(
            "INSERT INTO payments
             (reservation_id, enrollment_id, research_id, user_id, amount, payment_type,
              payment_method, is_demo, reference_number, status, verified_by, verified_at, notes)
             VALUES (?, ?, ?, ?, ?, ?, 'cash', 0, ?, 'verified', ?, NOW(), ?)"
        );
        $stmtIns->execute([
            $resId,
            $enrId,
            $rsId,
            $clientId,
            $amount,
            $paymentType,
            $cashRef,
            $actorId,
            $notes ?: 'On-site cash payment recorded at pier desk.',
        ]);
        $paymentId = (int)$db->lastInsertId();

        $ledger = syncTargetPaymentLedger($db, $resId, $enrId, $rsId);

        createNotification(
            $clientId,
            NOTIF_PAYMENT,
            'Cash Payment Recorded (' . formatPrice($amount) . ')',
            "Official cash receipt {$cashRef} recorded for {$refCode}.",
            BASE_URL . '/account/receipt.php?payment_id=' . $paymentId
        );

        logActivity($actorId, 'record_onsite_cash_payment', 'payments', $paymentId, null, [
            'target_type'      => $targetType,
            'target_id'        => $targetId,
            'amount'           => $amount,
            'reference_number' => $cashRef,
        ]);

        if ($ownTx) {
            $db->commit();
        }

        return [
            'success'          => true,
            'payment_id'       => $paymentId,
            'reference_number' => $cashRef,
            'ledger'           => $ledger,
            'message'          => "Recorded verified cash payment {$cashRef} (" . formatPrice($amount) . ").",
        ];
    } catch (Throwable $e) {
        if ($ownTx && $db->inTransaction()) {
            $db->rollBack();
        }
        error_log('recordOnsiteCashPayment failed: ' . $e->getMessage());
        return ['success' => false, 'message' => 'Could not record cash payment.'];
    }
}

/**
 * Would verifying this payment push the verified (net of refunds) total above the amount owed?
 *
 * @param PDO   $db
 * @param array $pay  Row from `payments`
 * @return bool  true when verification would overpay the booking
 */
function paymentWouldOverpay(PDO $db, array $pay): bool
{
    if (($pay['payment_type'] ?? '') === 'refund') {
        return false;
    }

    if (!empty($pay['reservation_id'])) {
        $col = 'reservation_id'; $id = (int)$pay['reservation_id'];
        $stmt = $db->prepare('SELECT total_amount FROM reservations WHERE id = ? LIMIT 1');
    } elseif (!empty($pay['enrollment_id'])) {
        $col = 'enrollment_id'; $id = (int)$pay['enrollment_id'];
        $stmt = $db->prepare(
            'SELECT tp.fee FROM trainee_enrollments te
             JOIN training_schedules ts ON ts.id = te.schedule_id
             JOIN training_programs tp ON tp.id = ts.program_id WHERE te.id = ? LIMIT 1'
        );
    } elseif (!empty($pay['research_id'])) {
        $col = 'research_id'; $id = (int)$pay['research_id'];
        $stmt = $db->prepare('SELECT fee FROM research_reservations WHERE id = ? LIMIT 1');
    } else {
        return false;
    }

    $stmt->execute([$id]);
    $owed = $stmt->fetchColumn();
    if ($owed === false || $owed === null) {
        return false;
    }

    $stmtSum = $db->prepare(
        "SELECT COALESCE(SUM(CASE WHEN payment_type != 'refund' AND status IN ('verified','refunded') THEN amount ELSE 0 END), 0)
              - COALESCE(SUM(CASE WHEN payment_type = 'refund' AND status = 'verified' THEN amount ELSE 0 END), 0)
         FROM payments WHERE {$col} = ? AND status != 'rejected' AND status != 'pending'"
    );
    $stmtSum->execute([$id]);
    $alreadyNet = round((float)$stmtSum->fetchColumn(), 2);

    return ($alreadyNet + (float)$pay['amount']) > (round((float)$owed, 2) + 0.01);
}

/**
 * Process a partial or full refund against a verified payment (Admin only).
 *
 * @param int    $adminId
 * @param int    $originalPaymentId
 * @param float  $refundAmount
 * @param string $reason
 * @return array
 */
function processPaymentRefund(
    int $adminId,
    int $originalPaymentId,
    float $refundAmount,
    string $reason = 'Administrative refund processed.'
): array {
    $db = db();
    $stmtOrig = $db->prepare('SELECT * FROM payments WHERE id = ? LIMIT 1');
    $stmtOrig->execute([$originalPaymentId]);
    $orig = $stmtOrig->fetch();

    if (!$orig || $orig['status'] !== 'verified' || $orig['payment_type'] === 'refund') {
        return ['success' => false, 'message' => 'Only verified non-refund payments can be refunded.'];
    }

    $refundAmount = round($refundAmount, 2);
    if ($refundAmount <= 0 || $refundAmount > (float)$orig['amount']) {
        return ['success' => false, 'message' => 'Refund amount must be between ₱0.01 and ' . formatPrice((float)$orig['amount']) . '.'];
    }

    // Cumulative cap: repeated partial refunds can never exceed the original payment
    $stmtPrior = $db->prepare(
        "SELECT COALESCE(SUM(amount), 0) FROM payments
         WHERE payment_type = 'refund' AND status = 'verified' AND notes LIKE ?"
    );
    $stmtPrior->execute(['Refund for payment #' . $originalPaymentId . ':%']);
    $alreadyRefunded = round((float)$stmtPrior->fetchColumn(), 2);
    if (($alreadyRefunded + $refundAmount) > ((float)$orig['amount'] + 0.01)) {
        return ['success' => false, 'message' => 'Refund exceeds the original payment. Already refunded: ' . formatPrice($alreadyRefunded) . '.'];
    }

    $resId  = !empty($orig['reservation_id']) ? (int)$orig['reservation_id'] : null;
    $enrId  = !empty($orig['enrollment_id']) ? (int)$orig['enrollment_id'] : null;
    $rsId   = !empty($orig['research_id']) ? (int)$orig['research_id'] : null;
    $refNo  = 'RFD-' . date('ymd') . '-' . strtoupper(substr(bin2hex(random_bytes(2)), 0, 4));

    $ownTx = !$db->inTransaction();
    if ($ownTx) {
        $db->beginTransaction();
    }

    try {
        if ($refundAmount >= (float)$orig['amount']) {
            $db->prepare("UPDATE payments SET status = 'refunded', notes = CONCAT(COALESCE(notes,''), ' | Refunded: ', ?) WHERE id = ?")
               ->execute([$reason, $originalPaymentId]);
        }

        $stmtIns = $db->prepare(
            "INSERT INTO payments
             (reservation_id, enrollment_id, research_id, user_id, amount, payment_type,
              payment_method, is_demo, reference_number, status, verified_by, verified_at, notes)
             VALUES (?, ?, ?, ?, ?, 'refund', ?, ?, ?, 'verified', ?, NOW(), ?)"
        );
        $stmtIns->execute([
            $resId,
            $enrId,
            $rsId,
            (int)$orig['user_id'],
            $refundAmount,
            $orig['payment_method'],
            (int)$orig['is_demo'],
            $refNo,
            $adminId,
            'Refund for payment #' . $originalPaymentId . ': ' . $reason,
        ]);
        $refundId = (int)$db->lastInsertId();

        $ledger = syncTargetPaymentLedger($db, $resId, $enrId, $rsId);

        createNotification(
            (int)$orig['user_id'],
            NOTIF_PAYMENT,
            'Payment Refund Processed (' . formatPrice($refundAmount) . ')',
            'Reason: ' . $reason,
            BASE_URL . '/account/receipt.php?payment_id=' . $refundId
        );

        logActivity($adminId, 'admin_refund_payment', 'payments', $refundId, ['original_payment_id' => $originalPaymentId], [
            'refund_amount' => $refundAmount,
            'reason'        => $reason,
        ]);

        if ($ownTx) {
            $db->commit();
        }

        return [
            'success'       => true,
            'refund_id'     => $refundId,
            'refund_amount' => $refundAmount,
            'ledger'        => $ledger,
            'message'       => 'Refund ' . $refNo . ' (' . formatPrice($refundAmount) . ') processed.',
        ];
    } catch (Throwable $e) {
        if ($ownTx && $db->inTransaction()) {
            $db->rollBack();
        }
        error_log('processPaymentRefund failed: ' . $e->getMessage());
        return ['success' => false, 'message' => 'Could not process refund.'];
    }
}

