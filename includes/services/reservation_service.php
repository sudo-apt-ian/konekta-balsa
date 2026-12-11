<?php
/**
 * ============================================================
 * WAVERESERVE — Cottage Reservation Backend Service
 * ============================================================
 * Provides atomic reservation creation (`SELECT ... FOR UPDATE`),
 * overlap & blackout enforcement, and role-validated status
 * transitions (`pending`, `confirmed`, `checked_in`, `completed`,
 * `cancelled`, `no_show`).
 * ============================================================
 */
require_once __DIR__ . '/../../config/database.php';
require_once __DIR__ . '/../../config/constants.php';
require_once __DIR__ . '/../functions.php';
require_once __DIR__ . '/notification_service.php';

/**
 * Transition a cottage reservation status with role-based state-machine
 * validation, row locking, and status history logging.
 *
 * @param int         $reservationId
 * @param string      $nextStatus
 * @param int         $actorId
 * @param string      $actorRole
 * @param string|null $reason
 * @return array
 */
function transitionReservationStatus(
    int $reservationId,
    string $nextStatus,
    int $actorId,
    string $actorRole,
    ?string $reason = null
): array {
    $db = db();
    expireStaleReservationHolds($db);

    $adminTransitions = [
        STATUS_PENDING    => [STATUS_CONFIRMED, STATUS_CANCELLED],
        STATUS_CONFIRMED  => [STATUS_CHECKED_IN, STATUS_CANCELLED, STATUS_NO_SHOW],
        STATUS_CHECKED_IN => [STATUS_COMPLETED],
    ];
    $staffTransitions = [
        STATUS_PENDING    => [STATUS_CONFIRMED],
        STATUS_CONFIRMED  => [STATUS_CHECKED_IN, STATUS_NO_SHOW],
        STATUS_CHECKED_IN => [STATUS_COMPLETED],
    ];
    $guestTransitions = [
        STATUS_PENDING    => [STATUS_CANCELLED],
    ];

    $ownTx = !$db->inTransaction();
    if ($ownTx) {
        $db->beginTransaction();
    }

    try {
        $stmtRes = $db->prepare('SELECT * FROM reservations WHERE id = ? FOR UPDATE');
        $stmtRes->execute([$reservationId]);
        $res = $stmtRes->fetch();

        if (!$res) {
            if ($ownTx) $db->rollBack();
            return ['success' => false, 'message' => 'Reservation not found.'];
        }

        // Every non-staff role (guest, trainee, researcher, ...) may only touch its own reservations
        if (!in_array($actorRole, [ROLE_ADMIN, ROLE_STAFF], true) && (int)$res['user_id'] !== $actorId) {
            if ($ownTx) $db->rollBack();
            return ['success' => false, 'message' => 'You can only manage your own reservations.'];
        }

        $allowedMap = match ($actorRole) {
            ROLE_ADMIN => $adminTransitions,
            ROLE_STAFF => $staffTransitions,
            default    => $guestTransitions,
        };

        $allowedNext = $allowedMap[$res['status']] ?? [];
        if (!in_array($nextStatus, $allowedNext, true)) {
            if ($ownTx) $db->rollBack();
            return [
                'success' => false,
                'message' => 'Cannot transition reservation from ' . ($res['status']) . ' to ' . $nextStatus . '.',
            ];
        }

        if ($nextStatus === STATUS_CONFIRMED && !isCottageAvailable(
            (int)$res['cottage_id'],
            (string)$res['check_in'],
            (string)$res['check_out'],
            (int)$res['id'],
            (string)($res['booking_type'] ?? 'overnight')
        )) {
            if ($ownTx) $db->rollBack();
            return [
                'success' => false,
                'message' => 'Cannot confirm: dates overlap an existing booking or maintenance blackout.',
            ];
        }

        if ($nextStatus === STATUS_CONFIRMED) {
            $db->prepare(
                'UPDATE reservations SET status = ?, confirmed_by = ?, confirmed_at = NOW() WHERE id = ?'
            )->execute([$nextStatus, $actorId, $reservationId]);
        } elseif ($nextStatus === STATUS_CANCELLED) {
            $cancelReason = trim((string)($reason ?: 'Cancelled by ' . $actorRole . '.'));
            $db->prepare(
                'UPDATE reservations SET status = ?, cancelled_at = NOW(), cancellation_reason = ? WHERE id = ?'
            )->execute([$nextStatus, $cancelReason, $reservationId]);
        } else {
            $db->prepare('UPDATE reservations SET status = ? WHERE id = ?')->execute([$nextStatus, $reservationId]);
        }

        $historyNote = trim((string)($reason ?: ('Status updated to ' . (RESERVATION_STATUS_LABELS[$nextStatus] ?? $nextStatus) . ' by ' . $actorRole . '.')));
        $db->prepare(
            'INSERT INTO reservation_status_history (reservation_id, from_status, to_status, changed_by, notes)
             VALUES (?, ?, ?, ?, ?)'
        )->execute([$reservationId, $res['status'], $nextStatus, $actorId, $historyNote]);

        createNotification(
            (int)$res['user_id'],
            NOTIF_RESERVATION,
            'Reservation ' . (RESERVATION_STATUS_LABELS[$nextStatus] ?? ucfirst($nextStatus)) . ' (' . $res['reference_code'] . ')',
            $historyNote,
            BASE_URL . '/guest/reservations.php'
        );

        logActivity($actorId, 'transition_reservation_status', 'reservations', $reservationId, [
            'status' => $res['status'],
        ], [
            'status' => $nextStatus,
            'reason' => $reason,
        ]);

        if ($ownTx) {
            $db->commit();
        }

        return [
            'success'        => true,
            'reservation_id' => $reservationId,
            'reference_code' => $res['reference_code'],
            'from_status'    => $res['status'],
            'to_status'      => $nextStatus,
            'message'        => 'Reservation ' . $res['reference_code'] . ' updated to ' . (RESERVATION_STATUS_LABELS[$nextStatus] ?? $nextStatus) . '.',
        ];
    } catch (Throwable $e) {
        if ($ownTx && $db->inTransaction()) {
            $db->rollBack();
        }
        error_log('transitionReservationStatus failed: ' . $e->getMessage());
        return ['success' => false, 'message' => 'Could not update reservation status.'];
    }
}

/**
 * Fetch complete reservation details including guest profile, cottage,
 * water activity add-ons, payment ledger, and status history.
 *
 * @param int $reservationId
 * @return array|null
 */
function getReservationDetails(int $reservationId): ?array
{
    $db = db();
    $stmt = $db->prepare(
        'SELECT r.*,
                u.first_name, u.last_name, u.email, u.phone,
                c.name AS cottage_name, c.slug AS cottage_slug, c.location_spot, c.capacity AS cottage_capacity
         FROM reservations r
         JOIN users u ON u.id = r.user_id
         JOIN cottages c ON c.id = r.cottage_id
         WHERE r.id = ? LIMIT 1'
    );
    $stmt->execute([$reservationId]);
    $res = $stmt->fetch();
    if (!$res) {
        return null;
    }

    $stmtActs = $db->prepare(
        'SELECT ra.*, wa.name AS activity_name, wa.duration_minutes
         FROM reservation_activities ra
         JOIN water_activities wa ON wa.id = ra.activity_id
         WHERE ra.reservation_id = ?
         ORDER BY ra.id ASC'
    );
    $stmtActs->execute([$reservationId]);
    $res['activities'] = $stmtActs->fetchAll();

    $stmtHist = $db->prepare(
        'SELECT rsh.*, u.first_name, u.last_name, u.role
         FROM reservation_status_history rsh
         LEFT JOIN users u ON u.id = rsh.changed_by
         WHERE rsh.reservation_id = ?
         ORDER BY rsh.created_at ASC, rsh.id ASC'
    );
    $stmtHist->execute([$reservationId]);
    $res['status_history'] = $stmtHist->fetchAll();

    return $res;
}

