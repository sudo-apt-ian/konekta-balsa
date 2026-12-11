<?php
/**
 * ============================================================
 * WAVERESERVE — Public QR Check-In Pass & Credential Verifier
 * ============================================================
 * Verifies booking references (KB-...), payment receipts
 * (KB-OR-...), lifeguard enrollments (TRN-...), and official
 * lifeguard certificates (KB-CERT-...) scanned via QR code at
 * the Sitio Bulihan pier staging area.
 *
 * Privacy: never exposes private email, phone, or home address.
 * ============================================================
 */
require_once __DIR__ . '/../config/session.php';
require_once __DIR__ . '/../config/database.php';
require_once __DIR__ . '/../config/constants.php';
require_once __DIR__ . '/../includes/functions.php';
require_once __DIR__ . '/../includes/auth.php';

$db      = db();
$code    = strtoupper(trim((string)($_GET['code'] ?? '')));
$record  = null;
$recType = null;

/**
 * Mask surname for public check-in passes (e.g., "Juan Dela Cruz" -> "Juan D.").
 */
function maskGuestDisplayName(string $first, string $last): string
{
    $first = trim($first);
    $last  = trim($last);
    if ($last === '') {
        return $first ?: 'Guest';
    }
    return trim($first . ' ' . strtoupper(mb_substr($last, 0, 1)) . '.');
}

if ($code !== '') {
    // 1. Check Floating Cottage Reservations
    $stmtRes = $db->prepare(
        'SELECT r.reference_code, r.booking_type, r.check_in, r.check_out, r.guests_count,
                r.total_amount, r.amount_paid, r.balance, r.payment_status, r.status,
                c.name AS cottage_name, c.location_spot,
                u.first_name, u.last_name
         FROM reservations r
         JOIN cottages c ON c.id = r.cottage_id
         JOIN users u ON u.id = r.user_id
         WHERE UPPER(r.reference_code) = ?
         LIMIT 1'
    );
    $stmtRes->execute([$code]);
    $row = $stmtRes->fetch();
    if ($row) {
        $record  = $row;
        $recType = 'reservation';
    }

    // 2. Check Official Lifeguard Certificates
    if (!$record) {
        $stmtCert = $db->prepare(
            'SELECT c.certificate_number, c.issued_at, c.valid_until,
                    te.reference_code AS enrollment_code, te.final_grade, te.status AS enrollment_status,
                    ts.batch_code, tp.title AS program_title, tp.certification_type, tp.duration_weeks,
                    u.first_name, u.last_name,
                    inst.first_name AS inst_first, inst.last_name AS inst_last
             FROM certificates c
             JOIN trainee_enrollments te ON te.id = c.enrollment_id
             JOIN training_schedules ts ON ts.id = te.schedule_id
             JOIN training_programs tp ON tp.id = ts.program_id
             JOIN users u ON u.id = te.user_id
             LEFT JOIN users inst ON inst.id = ts.instructor_id
             WHERE UPPER(c.certificate_number) = ?
             LIMIT 1'
        );
        $stmtCert->execute([$code]);
        $row = $stmtCert->fetch();
        if ($row) {
            $record  = $row;
            $recType = 'certificate';
        }
    }

    // 3. Check Lifeguard Trainee Enrollments (including generated CERT-KB-YYYY-XXXX fallback)
    if (!$record) {
        if (preg_match('/^CERT-KB-\d{4}-(\d+)$/', $code, $m)) {
            $stmtEnr = $db->prepare(
                'SELECT te.reference_code, te.status, te.payment_status, te.final_grade, te.certificate_issued,
                        ts.batch_code, ts.start_date, ts.end_date, ts.location,
                        tp.title AS program_title, tp.certification_type,
                        u.first_name, u.last_name
                 FROM trainee_enrollments te
                 JOIN training_schedules ts ON ts.id = te.schedule_id
                 JOIN training_programs tp ON tp.id = ts.program_id
                 JOIN users u ON u.id = te.user_id
                 WHERE te.id = ? LIMIT 1'
            );
            $stmtEnr->execute([(int)$m[1]]);
        } else {
            $stmtEnr = $db->prepare(
                'SELECT te.reference_code, te.status, te.payment_status, te.final_grade, te.certificate_issued,
                        ts.batch_code, ts.start_date, ts.end_date, ts.location,
                        tp.title AS program_title, tp.certification_type,
                        u.first_name, u.last_name
                 FROM trainee_enrollments te
                 JOIN training_schedules ts ON ts.id = te.schedule_id
                 JOIN training_programs tp ON tp.id = ts.program_id
                 JOIN users u ON u.id = te.user_id
                 WHERE UPPER(te.reference_code) = ? LIMIT 1'
            );
            $stmtEnr->execute([$code]);
        }
        $row = $stmtEnr->fetch();
        if ($row) {
            $record  = $row;
            $recType = 'enrollment';
        }
    }

    // 4. Check Payment Receipt Numbers (KB-OR-YYYY-00001)
    if (!$record && preg_match('/^KB-OR-\d{4}-(\d+)$/', $code, $m)) {
        $stmtPay = $db->prepare(
            'SELECT p.id, p.amount, p.payment_method, p.payment_type, p.status, p.created_at, p.verified_at, p.is_demo,
                    u.first_name, u.last_name,
                    r.reference_code AS res_code, c.name AS cottage_name
             FROM payments p
             JOIN users u ON u.id = p.user_id
             LEFT JOIN reservations r ON r.id = p.reservation_id
             LEFT JOIN cottages c ON c.id = r.cottage_id
             WHERE p.id = ? LIMIT 1'
        );
        $stmtPay->execute([(int)$m[1]]);
        $row = $stmtPay->fetch();
        if ($row) {
            $record  = $row;
            $recType = 'payment';
        }
    }
}

$pageTitle = ($code !== '' ? 'Verify ' . $code : 'Verify Check-In Pass & Certificate') . ' — ' . APP_NAME;
include __DIR__ . '/../includes/header.php';
?>

<section class="kb-page-header">
  <div class="container">
    <span class="kb-eyebrow kb-eyebrow-sand">Pier Verification Registry</span>
    <h1 class="display-6 mb-1 text-white">Booking Pass &amp; Credential Verifier</h1>
    <p class="mb-0">Instant authenticity check for Sitio Bulihan embarkation vouchers and lifeguard certifications.</p>
  </div>
</section>

<section class="kb-section">
  <div class="container kb-container--narrow">
    <!-- Lookup Form -->
    <div class="kb-card p-4 mb-4">
      <form method="GET" action="<?= e(BASE_URL) ?>/public/verify.php" class="row g-2 align-items-end">
        <div class="col-sm-8 col-md-9">
          <label for="verify-code" class="kb-label">Booking Reference, Receipt #, or Certificate #</label>
          <input type="text" id="verify-code" name="code" class="form-control kb-input font-monospace"
                 value="<?= e($code) ?>" placeholder="e.g. KB-261101-A101 or KB-CERT-2026-0001" required />
        </div>
        <div class="col-sm-4 col-md-3">
          <button type="submit" class="kb-btn-primary w-100 justify-content-center">
            <i class="bi bi-qr-code-scan" aria-hidden="true"></i> Verify
          </button>
        </div>
      </form>
    </div>

    <?php if ($code !== '' && !$record): ?>
      <div class="kb-card p-4 p-md-5 text-center border-danger">
        <div class="mb-3 text-danger" style="font-size:2.5rem;"><i class="bi bi-x-octagon-fill" aria-hidden="true"></i></div>
        <h2 class="h4 mb-2">Record Not Found</h2>
        <p class="text-muted mb-0">
          No active booking pass, receipt, or lifeguard certificate matched <code><?= e($code) ?></code>. Please double-check the reference code or contact Kuya Jessie's front desk.
        </p>
      </div>

    <?php elseif ($recType === 'reservation' && $record): ?>
      <?php
      $isValidPass = in_array($record['status'], ['confirmed', 'checked_in', 'completed'], true);
      ?>
      <div class="kb-card p-4 p-md-5">
        <div class="d-flex flex-wrap justify-content-between align-items-start gap-3 pb-3 mb-4 border-bottom">
          <div>
            <span class="kb-badge <?= $isValidPass ? 'kb-badge-success' : 'kb-badge-warning' ?> mb-2">
              <i class="bi <?= $isValidPass ? 'bi-patch-check-fill' : 'bi-hourglass-split' ?> me-1" aria-hidden="true"></i>
              <?= $isValidPass ? 'Verified Boarding Pass' : 'Pending Verification' ?>
            </span>
            <h2 class="h4 mb-1"><?= e($record['cottage_name']) ?></h2>
            <div class="small text-muted">Reference: <code><?= e($record['reference_code']) ?></code></div>
          </div>
          <div>
            <?= statusBadge($record['status'], RESERVATION_STATUS_LABELS, RESERVATION_STATUS_COLORS) ?>
          </div>
        </div>

        <div class="row g-3 small">
          <div class="col-sm-6">
            <div class="kb-inset p-3 h-100">
              <div class="text-muted mb-1">Registered Guest</div>
              <div class="fw-bold fs-6 kb-text-navy"><?= e(maskGuestDisplayName((string)$record['first_name'], (string)$record['last_name'])) ?></div>
              <div class="text-muted mt-1"><?= (int)$record['guests_count'] ?> guest(s) &middot; <?= ($record['booking_type'] ?? 'overnight') === 'day_use' ? 'Day Tour' : 'Overnight Stay' ?></div>
            </div>
          </div>
          <div class="col-sm-6">
            <div class="kb-inset p-3 h-100">
              <div class="text-muted mb-1">Scheduled Dates</div>
              <div class="fw-bold kb-tabular kb-text-navy"><?= formatDate((string)$record['check_in']) ?> &ndash; <?= formatDate((string)$record['check_out']) ?></div>
              <div class="text-muted mt-1"><?= e($record['location_spot'] ?: 'Labunusan Sandbar — Docking Area') ?></div>
            </div>
          </div>
          <div class="col-12">
            <div class="kb-inset p-3 d-flex flex-wrap justify-content-between align-items-center gap-2">
              <div>
                <span class="text-muted me-2">Payment Status:</span>
                <strong class="text-uppercase"><?= e((string)$record['payment_status']) ?></strong>
              </div>
              <div class="kb-tabular">
                <span class="text-muted me-1">Balance on-site:</span>
                <strong class="<?= (float)$record['balance'] > 0 ? 'text-danger' : 'text-success' ?>">
                  <?= formatPrice((float)$record['balance']) ?>
                </strong>
              </div>
            </div>
          </div>
        </div>
      </div>

    <?php elseif ($recType === 'certificate' && $record): ?>
      <div class="kb-card p-4 p-md-5">
        <div class="d-flex flex-wrap justify-content-between align-items-start gap-3 pb-3 mb-4 border-bottom">
          <div>
            <span class="kb-badge kb-badge-success mb-2">
              <i class="bi bi-award-fill me-1" aria-hidden="true"></i> Authentic Lifeguard Certification
            </span>
            <h2 class="h4 mb-1"><?= e($record['first_name'] . ' ' . $record['last_name']) ?></h2>
            <div class="small text-muted">Certificate #: <code><?= e($record['certificate_number']) ?></code></div>
          </div>
          <span class="kb-chip"><i class="bi bi-shield-check" aria-hidden="true"></i> Verified Registry Record</span>
        </div>

        <div class="row g-3 small">
          <div class="col-sm-6">
            <div class="kb-inset p-3 h-100">
              <div class="text-muted mb-1">Program Completed</div>
              <div class="fw-bold kb-text-navy"><?= e($record['program_title']) ?></div>
              <div class="text-muted mt-1"><?= e($record['certification_type'] ?: 'Certified Coastal Lifeguard') ?> &middot; Batch <code><?= e($record['batch_code']) ?></code></div>
            </div>
          </div>
          <div class="col-sm-6">
            <div class="kb-inset p-3 h-100">
              <div class="text-muted mb-1">Validity &amp; Score</div>
              <div class="fw-bold kb-tabular kb-text-navy">Issued <?= formatDate((string)$record['issued_at']) ?></div>
              <div class="text-muted mt-1 kb-tabular">Valid until <?= formatDate((string)$record['valid_until']) ?> &middot; Score <?= number_format((float)($record['final_grade'] ?? 90), 1) ?>%</div>
            </div>
          </div>
        </div>
      </div>

    <?php elseif ($recType === 'enrollment' && $record): ?>
      <div class="kb-card p-4 p-md-5">
        <div class="d-flex flex-wrap justify-content-between align-items-start gap-3 pb-3 mb-4 border-bottom">
          <div>
            <span class="kb-badge kb-badge-info mb-2">
              <i class="bi bi-life-preserver me-1" aria-hidden="true"></i> Lifeguard Training Enrollment
            </span>
            <h2 class="h4 mb-1"><?= e($record['program_title']) ?></h2>
            <div class="small text-muted">Reference: <code><?= e($record['reference_code']) ?></code> &middot; Batch <code><?= e($record['batch_code']) ?></code></div>
          </div>
          <div><?= statusBadge($record['status'], ENROLLMENT_STATUSES, ENROLLMENT_STATUS_COLORS) ?></div>
        </div>
        <div class="kb-inset p-3 small">
          <div><strong>Trainee:</strong> <?= e(maskGuestDisplayName((string)$record['first_name'], (string)$record['last_name'])) ?></div>
          <div class="mt-1 kb-tabular"><strong>Batch Dates:</strong> <?= formatDate((string)$record['start_date']) ?> &ndash; <?= formatDate((string)$record['end_date']) ?></div>
          <div class="mt-1"><strong>Venue:</strong> <?= e($record['location'] ?: 'Lagoon Training Deck') ?></div>
        </div>
      </div>

    <?php elseif ($recType === 'payment' && $record): ?>
      <div class="kb-card p-4 p-md-5">
        <div class="d-flex flex-wrap justify-content-between align-items-start gap-3 pb-3 mb-4 border-bottom">
          <div>
            <span class="kb-badge <?= $record['status'] === 'verified' ? 'kb-badge-success' : 'kb-badge-warning' ?> mb-2">
              <i class="bi bi-receipt me-1" aria-hidden="true"></i> Official Payment Receipt
            </span>
            <h2 class="h4 mb-1 kb-tabular"><?= formatPrice((float)$record['amount']) ?></h2>
            <div class="small text-muted">Receipt #: <code><?= e($code) ?></code></div>
          </div>
          <div><?= statusBadge($record['status'], PAYMENT_STATUS_LABELS, PAYMENT_STATUS_COLORS) ?></div>
        </div>
        <div class="kb-inset p-3 small">
          <div><strong>Payer:</strong> <?= e(maskGuestDisplayName((string)$record['first_name'], (string)$record['last_name'])) ?></div>
          <?php if (!empty($record['res_code'])): ?>
            <div class="mt-1"><strong>Booking:</strong> <code><?= e($record['res_code']) ?></code> (<?= e($record['cottage_name'] ?? 'Floating Cottage') ?>)</div>
          <?php endif; ?>
          <div class="mt-1"><strong>Channel:</strong> <?= e(PAYMENT_METHODS[$record['payment_method']] ?? strtoupper((string)$record['payment_method'])) ?></div>
          <div class="mt-1 kb-tabular"><strong>Recorded:</strong> <?= formatDateTime((string)$record['created_at']) ?></div>
        </div>
      </div>
    <?php endif; ?>
  </div>
</section>

<?php include __DIR__ . '/../includes/footer.php'; ?>
