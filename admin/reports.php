<?php
/**
 * ============================================================
 * WAVERESERVE — Admin Reports & Analytics (Module 13)
 * ============================================================
 * Date-range operational and financial analytics across:
 * 1. Verified Real Revenue vs. Demo Mode Volume by channel
 * 2. Floating Cottage Occupancy & Revenue per unit
 * 3. Lifeguard Schooling & Certification metrics per program
 * 4. Marine Research Station proposals & fees
 * 5. CSV Export (`?export=csv`) & Print-ready layout
 * ============================================================
 */
require_once __DIR__ . '/../config/session.php';
require_once __DIR__ . '/../config/database.php';
require_once __DIR__ . '/../config/constants.php';
require_once __DIR__ . '/../includes/functions.php';
require_once __DIR__ . '/../includes/auth.php';

requireRole(ROLE_ADMIN);

$db = db();

$startDate = trim((string)($_GET['start_date'] ?? date('Y-01-01')));
$endDate   = trim((string)($_GET['end_date'] ?? date('Y-12-31')));

// 1. Financial Breakdown by Channel (within date range)
$stmtFin = $db->prepare(
    "SELECT payment_method,
            SUM(CASE WHEN status = 'verified' AND is_demo = 0 AND payment_type != 'refund' THEN amount ELSE 0 END) AS real_verified,
            SUM(CASE WHEN status = 'verified' AND is_demo = 1 AND payment_type != 'refund' THEN amount ELSE 0 END) AS demo_verified,
            SUM(CASE WHEN status = 'pending' THEN amount ELSE 0 END) AS pending_amount,
            COUNT(*) AS tx_count
     FROM payments
     WHERE DATE(created_at) BETWEEN ? AND ? AND is_demo = 0 AND payment_method != 'demo'
     GROUP BY payment_method
     ORDER BY real_verified DESC"
);
$stmtFin->execute([$startDate, $endDate]);
$financialByMethod = $stmtFin->fetchAll();

// 2. Cottage Performance & Occupancy
$cottageReport = $db->query(
    "SELECT c.id, c.name, c.location_spot, c.base_price,
            COUNT(r.id) AS total_bookings,
            SUM(CASE WHEN r.status IN ('confirmed','checked_in','completed') THEN 1 ELSE 0 END) AS confirmed_stays,
            COALESCE(SUM(CASE WHEN r.status IN ('confirmed','checked_in','completed') THEN r.total_amount ELSE 0 END), 0) AS booked_value,
            COALESCE(SUM(r.amount_paid), 0) AS collected_amount
     FROM cottages c
     LEFT JOIN reservations r ON r.cottage_id = c.id
     GROUP BY c.id
     ORDER BY c.sort_order ASC, c.id ASC"
)->fetchAll();

// 3. Lifeguard Schooling & Certifications
$trainingReport = $db->query(
    "SELECT tp.id, tp.title, tp.fee, tp.certification_type,
            COUNT(DISTINCT ts.id) AS batch_count,
            COUNT(te.id) AS total_enrollees,
            SUM(CASE WHEN te.status = 'completed' THEN 1 ELSE 0 END) AS graduates,
            SUM(CASE WHEN te.certificate_issued = 1 THEN 1 ELSE 0 END) AS certs_issued,
            AVG(te.final_grade) AS avg_grade,
            COALESCE(SUM(te.amount_paid), 0) AS tuition_collected
     FROM training_programs tp
     LEFT JOIN training_schedules ts ON ts.program_id = tp.id
     LEFT JOIN trainee_enrollments te ON te.schedule_id = ts.id
     GROUP BY tp.id
     ORDER BY tp.id ASC"
)->fetchAll();

// ── Handle CSV Export ────────────────────────────────────────
if (($_GET['export'] ?? '') === 'csv' && !headers_sent()) {
    header('Content-Type: text/csv; charset=utf-8');
    header('Content-Disposition: attachment; filename="konekta-balsa-report-' . date('Ymd') . '.csv"');
    $out = fopen('php://output', 'w');

    fputcsv($out, ['KUYA JESSIE\'S FLOATING HOUSES — OPERATIONAL & FINANCIAL REPORT', $startDate . ' to ' . $endDate]);
    fputcsv($out, []);
    fputcsv($out, ['1. COTTAGE OCCUPANCY & REVENUE']);
    fputcsv($out, ['Cottage', 'Anchorage Spot', 'Total Bookings', 'Confirmed/Completed', 'Booked Value (PHP)', 'Verified Collected (PHP)']);
    foreach ($cottageReport as $cr) {
        fputcsv($out, [
            $cr['name'],
            $cr['location_spot'],
            (int)$cr['total_bookings'],
            (int)$cr['confirmed_stays'],
            number_format((float)$cr['booked_value'], 2, '.', ''),
            number_format((float)$cr['collected_amount'], 2, '.', ''),
        ]);
    }

    fputcsv($out, []);
    fputcsv($out, ['2. LIFEGUARD SCHOOLING & CERTIFICATION']);
    fputcsv($out, ['Program', 'Batches', 'Enrollees', 'Graduates', 'Certificates Issued', 'Avg Grade', 'Tuition Collected (PHP)']);
    foreach ($trainingReport as $tr) {
        fputcsv($out, [
            $tr['title'],
            (int)$tr['batch_count'],
            (int)$tr['total_enrollees'],
            (int)$tr['graduates'],
            (int)$tr['certs_issued'],
            $tr['avg_grade'] !== null ? number_format((float)$tr['avg_grade'], 1) : 'N/A',
            number_format((float)$tr['tuition_collected'], 2, '.', ''),
        ]);
    }

    fclose($out);
    exit;
}

$realTotalRevenue   = getRealVerifiedRevenue($db);
$demoTotalVolume    = (float)$db->query("SELECT COALESCE(SUM(amount), 0) FROM payments WHERE status = 'verified' AND is_demo = 1")->fetchColumn();
$totalCertsIssued   = (int)$db->query("SELECT COUNT(*) FROM certificates")->fetchColumn();
$openTrainingBatches = (int)$db->query("SELECT COUNT(*) FROM training_schedules WHERE status IN ('upcoming','ongoing')")->fetchColumn();

$pageTitle      = 'Reports & Analytics — ' . APP_NAME;
$pageHeading    = 'Sanctuary Reports & Operational Analytics';
$pageSubheading = 'Verified financial performance, floating cottage occupancy, and lifeguard schooling graduation metrics.';

include __DIR__ . '/../includes/admin_header.php';
?>

<!-- Date Filter & Export Bar -->
<div class="kb-card p-3 mb-4 d-flex flex-wrap justify-content-between align-items-end gap-3">
  <form method="GET" action="<?= e(BASE_URL) ?>/admin/reports.php" class="d-flex flex-wrap gap-2 align-items-end">
    <div>
      <label class="kb-label">From Date</label>
      <input type="date" name="start_date" class="form-control kb-input" value="<?= e($startDate) ?>" />
    </div>
    <div>
      <label class="kb-label">To Date</label>
      <input type="date" name="end_date" class="form-control kb-input" value="<?= e($endDate) ?>" />
    </div>
    <button type="submit" class="kb-btn-primary py-2 px-3">Apply Range</button>
  </form>

  <div class="d-flex gap-2">
    <a href="<?= e(BASE_URL) ?>/admin/reports.php?export=csv&start_date=<?= urlencode($startDate) ?>&end_date=<?= urlencode($endDate) ?>"
       class="kb-btn-outline py-2 px-3">
      <i class="bi bi-filetype-csv"></i> Export CSV Ledger
    </a>
    <button type="button" onclick="window.print()" class="kb-btn-sand py-2 px-3">
      <i class="bi bi-printer"></i> Print Report
    </button>
  </div>
</div>

<!-- Top Summary KPIs -->
<div class="row g-3 mb-4">
  <div class="col-md-4 col-6">
    <div class="kb-stat-box">
      <div class="kb-stat-label">Verified Revenue</div>
      <div class="kb-stat-val kb-tabular text-success"><?= formatPrice($realTotalRevenue) ?></div>
    </div>
  </div>
  <div class="col-md-4 col-6">
    <div class="kb-stat-box">
      <div class="kb-stat-label">Lifeguard Certificates Issued</div>
      <div class="kb-stat-val kb-tabular"><?= $totalCertsIssued ?></div>
    </div>
  </div>
  <div class="col-md-4 col-12">
    <div class="kb-stat-box">
      <div class="kb-stat-label">Active Training Batches</div>
      <div class="kb-stat-val kb-tabular"><?= $openTrainingBatches ?></div>
    </div>
  </div>
</div>

<!-- 1. Cottage Occupancy & Revenue -->
<div class="kb-card p-0 overflow-hidden mb-4">
  <div class="p-3 border-bottom">
    <span class="kb-eyebrow">Hospitality Analytics</span>
    <h2 class="h6 mb-0">1. Floating Cottage Occupancy &amp; Revenue Breakdown</h2>
  </div>
  <div class="table-responsive">
    <table class="kb-table">
      <thead>
        <tr>
          <th>Floating Cottage</th>
          <th>Anchorage Spot</th>
          <th>Total Bookings</th>
          <th>Confirmed / Completed</th>
          <th>Booked Contract Value</th>
          <th>Verified Collected</th>
        </tr>
      </thead>
      <tbody>
        <?php foreach ($cottageReport as $cr): ?>
          <tr>
            <td class="fw-semibold kb-text-navy"><?= e($cr['name']) ?></td>
            <td class="small text-muted"><?= e($cr['location_spot'] ?: 'Main Lagoon') ?></td>
            <td class="kb-tabular"><?= (int)$cr['total_bookings'] ?></td>
            <td class="kb-tabular"><?= (int)$cr['confirmed_stays'] ?></td>
            <td class="kb-tabular"><?= formatPrice((float)$cr['booked_value']) ?></td>
            <td class="kb-tabular fw-semibold text-success"><?= formatPrice((float)$cr['collected_amount']) ?></td>
          </tr>
        <?php endforeach; ?>
      </tbody>
    </table>
  </div>
</div>

<!-- 2. Lifeguard Schooling & Certification -->
<div class="kb-card p-0 overflow-hidden mb-4">
  <div class="p-3 border-bottom">
    <span class="kb-eyebrow">Lifeguard Academy Telemetry</span>
    <h2 class="h6 mb-0">2. Lifeguard Training Programs, Graduation &amp; Certification Metrics</h2>
  </div>
  <div class="table-responsive">
    <table class="kb-table">
      <thead>
        <tr>
          <th>Training Program</th>
          <th>Batches</th>
          <th>Total Enrollees</th>
          <th>Graduates</th>
          <th>Certificates Issued</th>
          <th>Avg Final Grade</th>
          <th>Verified Tuition</th>
        </tr>
      </thead>
      <tbody>
        <?php foreach ($trainingReport as $tr): ?>
          <tr>
            <td>
              <div class="fw-semibold kb-text-navy"><?= e($tr['title']) ?></div>
              <div class="small text-muted"><?= e($tr['certification_type'] ?? '') ?></div>
            </td>
            <td class="kb-tabular"><?= (int)$tr['batch_count'] ?></td>
            <td class="kb-tabular"><?= (int)$tr['total_enrollees'] ?></td>
            <td class="kb-tabular"><?= (int)$tr['graduates'] ?></td>
            <td class="kb-tabular fw-semibold"><?= (int)$tr['certs_issued'] ?></td>
            <td class="kb-tabular"><?= $tr['avg_grade'] !== null ? number_format((float)$tr['avg_grade'], 1) . '%' : '—' ?></td>
            <td class="kb-tabular fw-semibold text-success"><?= formatPrice((float)$tr['tuition_collected']) ?></td>
          </tr>
        <?php endforeach; ?>
      </tbody>
    </table>
  </div>
</div>

<!-- 3. Financial Channel Breakdown -->
<div class="row g-4">
  <div class="col-12">
    <div class="kb-card p-0 overflow-hidden h-100">
      <div class="p-3 border-bottom">
        <span class="kb-eyebrow">Ledger Integrity</span>
        <h2 class="h6 mb-0">3. Payment Channel Breakdown</h2>
      </div>
      <div class="table-responsive">
        <table class="kb-table">
          <thead>
            <tr>
              <th>Channel</th>
              <th>Tx Count</th>
              <th>Verified Revenue</th>
              <th>Pending</th>
            </tr>
          </thead>
          <tbody>
            <?php if (empty($financialByMethod)): ?>
              <tr><td colspan="4" class="text-center py-4 text-muted">No transactions in selected date range.</td></tr>
            <?php else: ?>
              <?php foreach ($financialByMethod as $fm): ?>
                <tr>
                  <td class="fw-semibold text-uppercase small"><?= e(PAYMENT_METHODS[$fm['payment_method']] ?? $fm['payment_method']) ?></td>
                  <td class="kb-tabular"><?= (int)$fm['tx_count'] ?></td>
                  <td class="kb-tabular fw-semibold text-success"><?= formatPrice((float)$fm['real_verified']) ?></td>
                  <td class="kb-tabular text-warning"><?= formatPrice((float)$fm['pending_amount']) ?></td>
                </tr>
              <?php endforeach; ?>
            <?php endif; ?>
          </tbody>
        </table>
      </div>
    </div>
  </div>
</div>

<?php include __DIR__ . '/../includes/admin_footer.php'; ?>

