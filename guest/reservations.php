<?php
/**
 * ============================================================
 * WAVERESERVE — Guest Reservations & Cancellations (Module 6)
 * ============================================================
 * Displays guest reservations with full pricing breakdown,
 * attached water activities, payment status, direct link to
 * payment submission, and policy-compliant cancellation.
 * ============================================================
 */
require_once __DIR__ . '/../config/session.php';
require_once __DIR__ . '/../config/database.php';
require_once __DIR__ . '/../config/constants.php';
require_once __DIR__ . '/../includes/functions.php';
require_once __DIR__ . '/../includes/auth.php';

requireRole(ROLE_GUEST);

$user   = currentUser();
$userId = (int)$user['id'];
$db     = db();

expireStaleReservationHolds($db);

// ── Handle Guest Rebooking & Cancellation (PRG 303) ──────────
if (($_SERVER['REQUEST_METHOD'] ?? 'GET') === 'POST') {
    requireCsrf();
    $action = $_POST['action'] ?? '';

    if ($action === 'rebook_reservation') {
        $resId       = (int)($_POST['reservation_id'] ?? 0);
        $newCheckIn  = trim((string)($_POST['new_check_in'] ?? ''));
        $newCheckOut = trim((string)($_POST['new_check_out'] ?? ''));
        $rebookNote  = mb_substr(trim((string)($_POST['rebook_reason'] ?? '')), 0, 500);

        $inObj  = DateTimeImmutable::createFromFormat('!Y-m-d', $newCheckIn);
        $today  = new DateTimeImmutable('today');

        if ($resId <= 0 || !$inObj || $inObj->format('Y-m-d') !== $newCheckIn || $inObj < $today) {
            setFlash('danger', 'Please select a valid future Check-In date for rebooking.');
            header('Location: ' . BASE_URL . '/guest/reservations.php', true, 303);
            exit;
        }

        try {
            $db->beginTransaction();

            $stmtRes = $db->prepare('SELECT * FROM reservations WHERE id = ? AND user_id = ? FOR UPDATE');
            $stmtRes->execute([$resId, $userId]);
            $res = $stmtRes->fetch();

            if (!$res) {
                $db->rollBack();
                setFlash('danger', 'Reservation not found.');
            } elseif (!in_array($res['status'], ['pending', 'confirmed'], true)) {
                $db->rollBack();
                setFlash('warning', 'Only pending or confirmed reservations can be rebooked online.');
            } else {
                $bookingType = (string)($res['booking_type'] ?? 'overnight');
                if ($bookingType === 'day_use') {
                    $newCheckOut = $newCheckIn;
                }
                $outObj = DateTimeImmutable::createFromFormat('!Y-m-d', $newCheckOut);

                $rebookHours = max(0, (int)getSetting('cancellation_hours', '48'));
                $origCheckInTs = strtotime($res['check_in'] . ' 14:00:00');
                $hoursUntil    = ($origCheckInTs - time()) / 3600;

                if ($res['status'] === 'confirmed' && $hoursUntil < $rebookHours) {
                    $db->rollBack();
                    setFlash('warning', "Confirmed reservations can only be self-rebooked at least {$rebookHours} hours before check-in. Please message our desk for assistance.");
                } elseif (!$outObj || $outObj->format('Y-m-d') !== $newCheckOut) {
                    $db->rollBack();
                    setFlash('danger', 'Please select a valid Check-Out date.');
                } elseif ($bookingType !== 'day_use' && $outObj <= $inObj) {
                    $db->rollBack();
                    setFlash('danger', 'Check-Out date must be after the Check-In date for overnight stays.');
                } elseif ($bookingType !== 'day_use' && (int)$inObj->diff($outObj)->days > 14) {
                    $db->rollBack();
                    setFlash('danger', 'Online rebooking supports stays up to 14 nights. Message our desk for longer stays.');
                } elseif ($newCheckIn === (string)$res['check_in'] && $newCheckOut === (string)$res['check_out']) {
                    $db->rollBack();
                    setFlash('warning', 'The new dates are identical to your current booking dates.');
                } elseif (!isCottageAvailable((int)$res['cottage_id'], $newCheckIn, $newCheckOut, $resId, $bookingType)) {
                    $db->rollBack();
                    setFlash('danger', 'Sorry, this floating house is already reserved or under maintenance on those dates. Please pick different dates.');
                } else {
                    $stmtCot = $db->prepare('SELECT * FROM cottages WHERE id = ? LIMIT 1');
                    $stmtCot->execute([(int)$res['cottage_id']]);
                    $cottageRow = $stmtCot->fetch();

                    if (!$cottageRow) {
                        $db->rollBack();
                        setFlash('danger', 'Cottage details could not be found.');
                    } else {
                        $newCottageSub = calculateCottageTotal($cottageRow, $newCheckIn, $newCheckOut, $bookingType, (int)$res['guests_count']);
                        $newTotal      = round($newCottageSub + (float)$res['activities_subtotal'], 2);
                        $paidSoFar     = round((float)$res['amount_paid'], 2);
                        $newBalance    = max(0.0, round($newTotal - $paidSoFar, 2));
                        $newDpReq      = calculateReservationFee($newTotal);
                        $newPayStatus  = $paidSoFar <= 0.0 ? 'unpaid' : ($newBalance <= 0.009 ? 'paid' : 'partial');

                        $db->prepare(
                            'UPDATE reservations
                             SET check_in = ?, check_out = ?, cottage_subtotal = ?, total_amount = ?,
                                 down_payment_required = ?, balance = ?, payment_status = ?, updated_at = NOW()
                             WHERE id = ?'
                        )->execute([
                            $newCheckIn,
                            $newCheckOut,
                            $newCottageSub,
                            $newTotal,
                            $newDpReq,
                            $newBalance,
                            $newPayStatus,
                            $resId,
                        ]);

                        $dateSummary = $res['check_in'] . ' → ' . $newCheckIn;
                        if ($bookingType !== 'day_use') {
                            $dateSummary = $res['check_in'] . '–' . $res['check_out'] . ' → ' . $newCheckIn . '–' . $newCheckOut;
                        }
                        $historyNotes = 'Guest rebooked dates (' . $dateSummary . '). Deposit preserved: ' . formatPrice($paidSoFar) . '.'
                            . ($rebookNote !== '' ? ' Note: ' . $rebookNote : '');

                        $db->prepare(
                            'INSERT INTO reservation_status_history (reservation_id, from_status, to_status, changed_by, notes)
                             VALUES (?, ?, ?, ?, ?)'
                        )->execute([$resId, $res['status'], $res['status'], $userId, $historyNotes]);

                        logActivity(
                            $userId,
                            'guest_rebook_reservation',
                            'reservations',
                            $resId,
                            ['check_in' => $res['check_in'], 'check_out' => $res['check_out']],
                            ['check_in' => $newCheckIn, 'check_out' => $newCheckOut, 'note' => $rebookNote]
                        );

                        $adminIds = $db->query("SELECT id FROM users WHERE role = 'admin' AND is_active = 1")->fetchAll(PDO::FETCH_COLUMN);
                        foreach ($adminIds as $aid) {
                            createNotification(
                                (int)$aid,
                                NOTIF_RESERVATION,
                                'Reservation Rebooked (' . $res['reference_code'] . ')',
                                trim(($user['first_name'] ?? '') . ' ' . ($user['last_name'] ?? '')) . ' moved ' . $res['reference_code'] . ' to ' . formatDate($newCheckIn) . '.',
                                BASE_URL . '/admin/reservations.php'
                            );
                        }

                        $db->commit();
                        $depositMsg = $paidSoFar > 0
                            ? ' Your ' . formatPrice($paidSoFar) . ' verified payment carried over automatically.'
                            : '';
                        setFlash('success', 'Reservation ' . $res['reference_code'] . ' has been rebooked to ' . formatDate($newCheckIn) . '.' . $depositMsg);
                    }
                }
            }
        } catch (Throwable $e) {
            if ($db->inTransaction()) {
                $db->rollBack();
            }
            error_log('Guest rebooking error: ' . $e->getMessage());
            setFlash('danger', 'Could not complete your date change right now. Please try again or message our desk.');
        }

        header('Location: ' . BASE_URL . '/guest/reservations.php', true, 303);
        exit;
    }

    if ($action === 'cancel_reservation') {
        $resId  = (int)($_POST['reservation_id'] ?? 0);
        $reason = trim((string)($_POST['cancellation_reason'] ?? ''));
        if ($reason === '') {
            $reason = 'Cancelled by guest.';
        }
        // Cap attacker-supplied text (larged POST bodies must not reach the DB).
        $reason = mb_substr($reason, 0, 500);

        $stmtRes = $db->prepare('SELECT * FROM reservations WHERE id = ? AND user_id = ? LIMIT 1');
        $stmtRes->execute([$resId, $userId]);
        $res = $stmtRes->fetch();

        if (!$res) {
            setFlash('danger', 'Reservation not found.');
        } elseif (!in_array($res['status'], ['pending', 'confirmed'], true)) {
            setFlash('warning', 'Only pending or confirmed reservations can be cancelled online.');
        } else {
            $cancelHours = max(0, (int)getSetting('cancellation_hours', '48'));
            $checkInTs   = strtotime($res['check_in'] . ' 14:00:00');
            $hoursUntil  = ($checkInTs - time()) / 3600;

            if ($res['status'] === 'confirmed' && $hoursUntil < $cancelHours) {
                setFlash('warning', "Confirmed reservations can only be self-cancelled at least {$cancelHours} hours before check-in. Please message our team for assistance.");
            } else {
                $db->beginTransaction();
                $db->prepare(
                    "UPDATE reservations
                     SET status = 'cancelled', cancelled_at = NOW(), cancellation_reason = ?
                     WHERE id = ?"
                )->execute([$reason ?: 'Cancelled by guest.', $resId]);

                $db->prepare(
                    "INSERT INTO reservation_status_history (reservation_id, from_status, to_status, changed_by, notes)
                     VALUES (?, ?, 'cancelled', ?, ?)"
                )->execute([$resId, $res['status'], $userId, $reason ?: 'Cancelled by guest.']);

                logActivity($userId, 'guest_cancel_reservation', 'reservations', $resId, ['status' => $res['status']], ['status' => 'cancelled']);
                $db->commit();
                setFlash('info', 'Reservation ' . $res['reference_code'] . ' has been cancelled.');
            }
        }
        header('Location: ' . BASE_URL . '/guest/reservations.php', true, 303);
        exit;
    }
}

$rebookNoticeHours = max(0, (int)getSetting('cancellation_hours', '48'));

$stmt = $db->prepare(
    "SELECT r.*, c.name AS cottage_name, c.location_spot
     FROM reservations r
     JOIN cottages c ON c.id = r.cottage_id
     WHERE r.user_id = ?
     ORDER BY r.created_at DESC"
);
$stmt->execute([$userId]);
$reservations = $stmt->fetchAll();

// Map reservation_id => attached water activities
$resActivities = [];
if (!empty($reservations)) {
    $ids = array_map(static fn($r) => (int)$r['id'], $reservations);
    $placeholders = implode(',', array_fill(0, count($ids), '?'));
    $stmtRA = $db->prepare(
        "SELECT ra.*, wa.name AS activity_name
         FROM reservation_activities ra
         JOIN water_activities wa ON wa.id = ra.activity_id
         WHERE ra.reservation_id IN ({$placeholders})"
    );
    $stmtRA->execute($ids);
    while ($row = $stmtRA->fetch()) {
        $resActivities[(int)$row['reservation_id']][] = $row;
    }
}

$pageTitle = 'My Cottage Reservations — ' . APP_NAME;
include __DIR__ . '/../includes/header.php';
?>

<section class="kb-page-header">
  <div class="container">
    <div class="d-flex flex-wrap justify-content-between align-items-end gap-3">
      <div>
        <span class="kb-eyebrow kb-eyebrow-sand">Guest Ledger</span>
        <h1 class="display-6 mb-1 text-white">My Floating Cottage Reservations</h1>
        <p class="mb-0">Track reservation confirmations, down payment balances, and attached water excursions.</p>
      </div>
      <div class="d-flex gap-2">
        <a href="<?= e(BASE_URL) ?>/guest/cottages.php" class="kb-btn-sand">
          <i class="bi bi-plus-circle"></i> Book Another Cottage
        </a>
        <a href="<?= e(BASE_URL) ?>/guest/dashboard.php" class="btn btn-outline-light">
          Dashboard
        </a>
      </div>
    </div>
  </div>
</section>

<section class="kb-section">
  <div class="container">
    <?php if (empty($reservations)): ?>
      <div class="kb-card p-5 text-center">
        <h2 class="h4 mb-2">No Cottage Reservations Yet</h2>
        <p class="text-muted mb-4">Explore our floating cottages and reserve an overnight or day-use stay on the lagoon.</p>
        <a href="<?= e(BASE_URL) ?>/guest/cottages.php" class="kb-btn-primary">Browse Floating Cottages</a>
      </div>
    <?php else: ?>
      <div class="kb-inset p-3 mb-4 small d-flex flex-wrap align-items-center justify-content-between gap-2">
        <div>
          <i class="bi bi-arrow-repeat kb-text-ocean me-1" aria-hidden="true"></i>
          <strong>No-Refund, Rebook-Only Policy:</strong> Need to move your trip? Use <strong>Rebook Dates</strong> on any pending or confirmed booking (at least <?= (int)$rebookNoticeHours ?> hours before check-in for confirmed stays) — your verified deposit automatically carries over to your new open dates.
        </div>
      </div>

      <div class="d-flex flex-column gap-3">
        <?php foreach ($reservations as $r):
          $rId = (int)$r['id'];
          $acts = $resActivities[$rId] ?? [];
          $isDayUse = ($r['booking_type'] ?? 'overnight') === 'day_use';
          $canPay = in_array($r['status'], ['pending', 'confirmed', 'checked_in'], true) && (float)$r['balance'] > 0;
          $canModify = in_array($r['status'], ['pending', 'confirmed'], true);
          $canCancel = $canModify;
        ?>
          <article class="kb-card p-4">
            <div class="row g-3 align-items-start">
              <div class="col-lg-4">
                <div class="d-flex align-items-center gap-2 mb-1">
                  <code class="fw-bold"><?= e($r['reference_code']) ?></code>
                  <?= statusBadge($r['status'], RESERVATION_STATUS_LABELS, RESERVATION_STATUS_COLORS) ?>
                  <span class="kb-badge kb-badge-secondary"><?= ($r['booking_type'] ?? 'overnight') === 'day_use' ? 'Day-Use' : 'Overnight' ?></span>
                </div>
                <h2 class="h5 mb-1"><?= e($r['cottage_name']) ?></h2>
                <div class="small text-muted"><?= e($r['location_spot'] ?: 'Main Lagoon') ?> · <?= (int)$r['guests_count'] ?> guests</div>
                <div class="small mt-2">
                  <i class="bi bi-calendar3 me-1"></i>
                  <strong><?= formatDate($r['check_in']) ?></strong>
                  <?php if (($r['booking_type'] ?? 'overnight') === 'day_use'): ?>
                    <span class="text-muted">(08:00 AM – 05:00 PM)</span>
                  <?php else: ?>
                    to <strong><?= formatDate($r['check_out']) ?></strong>
                  <?php endif; ?>
                </div>
              </div>

              <div class="col-lg-4">
                <div class="small fw-semibold mb-1">Rate &amp; Excursion Breakdown</div>
                <div class="small d-flex justify-content-between">
                  <span class="text-muted">Cottage Subtotal:</span>
                  <span class="kb-tabular"><?= formatPrice((float)$r['cottage_subtotal']) ?></span>
                </div>
                <div class="small d-flex justify-content-between">
                  <span class="text-muted">Water Activities:</span>
                  <span class="kb-tabular"><?= formatPrice((float)$r['activities_subtotal']) ?></span>
                </div>
                <div class="small d-flex justify-content-between fw-bold border-top pt-1 mt-1">
                  <span>Total Amount:</span>
                  <span class="kb-tabular"><?= formatPrice((float)$r['total_amount']) ?></span>
                </div>
                <div class="small d-flex justify-content-between mt-1">
                  <span class="text-muted">Verified Paid / Balance:</span>
                  <span class="kb-tabular">
                    <strong class="text-success"><?= formatPrice((float)$r['amount_paid']) ?></strong> /
                    <strong class="text-danger"><?= formatPrice((float)$r['balance']) ?></strong>
                  </span>
                </div>

                <?php if (!empty($acts)): ?>
                  <div class="mt-2 pt-2 border-top small">
                    <span class="text-muted">Add-Ons:</span>
                    <?php foreach ($acts as $a): ?>
                      <span class="kb-badge kb-badge-info me-1"><?= e($a['activity_name']) ?> ×<?= (int)$a['quantity'] ?></span>
                    <?php endforeach; ?>
                  </div>
                <?php endif; ?>
              </div>

              <div class="col-lg-4 text-lg-end">
                <div class="small text-muted mb-2">
                  Required Down Payment: <strong class="kb-tabular"><?= formatPrice((float)$r['down_payment_required']) ?></strong>
                  (<?= e(ucfirst($r['payment_status'])) ?>)
                </div>

                <div class="d-flex flex-wrap gap-2 justify-content-lg-end">
                  <?php if ($canPay): ?>
                    <a href="<?= e(BASE_URL) ?>/account/pay.php?type=reservation&amp;id=<?= $rId ?>" class="kb-btn-primary btn-sm">
                      <i class="bi bi-credit-card"></i> Submit Payment
                    </a>
                  <?php endif; ?>

                  <?php if ($canModify): ?>
                    <button type="button" class="kb-btn-outline btn-sm"
                            data-bs-toggle="collapse" data-bs-target="#rebookPanel<?= $rId ?>"
                            aria-expanded="false" aria-controls="rebookPanel<?= $rId ?>">
                      <i class="bi bi-calendar2-range" aria-hidden="true"></i> Rebook Dates
                    </button>
                  <?php endif; ?>

                  <a href="<?= e(BASE_URL) ?>/guest/messages.php?reservation_id=<?= $rId ?>" class="kb-btn-outline btn-sm">
                    <i class="bi bi-chat-dots"></i> Message Desk
                  </a>

                  <?php if ($canCancel): ?>
                    <form method="POST" action="<?= e(BASE_URL) ?>/guest/reservations.php" class="d-inline"
                          onsubmit="return confirm('Kuya Jessie\'s Floating Houses follows a no-refund, rebook-only policy. You can use Rebook Dates instead to keep your deposit. Still cancel <?= e($r['reference_code']) ?>?');">
                      <?= csrfField() ?>
                      <input type="hidden" name="action" value="cancel_reservation" />
                      <input type="hidden" name="reservation_id" value="<?= $rId ?>" />
                      <input type="hidden" name="cancellation_reason" value="Cancelled by guest via portal." />
                      <button type="submit" class="kb-btn-outline kb-btn-outline-danger btn-sm">
                        Cancel Stay
                      </button>
                    </form>
                  <?php endif; ?>
                </div>
              </div>
            </div>

            <?php if ($canModify): ?>
              <div class="collapse mt-3" id="rebookPanel<?= $rId ?>">
                <div class="kb-rebook-panel p-3">
                  <div class="d-flex flex-wrap justify-content-between align-items-center gap-2 mb-2">
                    <div class="fw-semibold small kb-text-navy">
                      <i class="bi bi-arrow-repeat me-1 kb-text-ocean" aria-hidden="true"></i>
                      Rebook <?= e($r['cottage_name']) ?> (<?= e($r['reference_code']) ?>)
                    </div>
                    <?php if ((float)$r['amount_paid'] > 0): ?>
                      <span class="kb-badge kb-badge-success">Deposit Preserved: <?= formatPrice((float)$r['amount_paid']) ?></span>
                    <?php endif; ?>
                  </div>

                  <form method="POST" action="<?= e(BASE_URL) ?>/guest/reservations.php" class="row g-2 align-items-end">
                    <?= csrfField() ?>
                    <input type="hidden" name="action" value="rebook_reservation" />
                    <input type="hidden" name="reservation_id" value="<?= $rId ?>" />

                    <div class="col-sm-6 col-md-3">
                      <label class="kb-label" for="rb_in_<?= $rId ?>">New Check-In *</label>
                      <input type="date" id="rb_in_<?= $rId ?>" name="new_check_in" class="form-control kb-input"
                             min="<?= e(date('Y-m-d')) ?>" value="<?= e($r['check_in']) ?>" required />
                    </div>

                    <?php if ($isDayUse): ?>
                      <input type="hidden" name="new_check_out" value="<?= e($r['check_in']) ?>" />
                      <div class="col-sm-6 col-md-3">
                        <label class="kb-label">Stay Window</label>
                        <input type="text" class="form-control kb-input" value="Day Tour (7:00 AM – 5:00 PM)" readonly />
                      </div>
                    <?php else: ?>
                      <div class="col-sm-6 col-md-3">
                        <label class="kb-label" for="rb_out_<?= $rId ?>">New Check-Out *</label>
                        <input type="date" id="rb_out_<?= $rId ?>" name="new_check_out" class="form-control kb-input"
                               min="<?= e(date('Y-m-d', strtotime('+1 day'))) ?>" value="<?= e($r['check_out']) ?>" required />
                      </div>
                    <?php endif; ?>

                    <div class="col-md-4">
                      <label class="kb-label" for="rb_reason_<?= $rId ?>">Reason (Optional)</label>
                      <input type="text" id="rb_reason_<?= $rId ?>" name="rebook_reason" class="form-control kb-input"
                             maxlength="200" placeholder="e.g. Moving to next weekend" />
                    </div>

                    <div class="col-md-2 d-grid">
                      <button type="submit" class="kb-btn-primary justify-content-center py-2">
                        Save Dates
                      </button>
                    </div>
                  </form>
                </div>
              </div>
            <?php endif; ?>
          </article>
        <?php endforeach; ?>
      </div>
    <?php endif; ?>
  </div>
</section>

<?php include __DIR__ . '/../includes/footer.php'; ?>
