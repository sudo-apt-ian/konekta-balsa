<?php
/**
 * ============================================================
 * WAVERESERVE — Admin Audit Trail (`activity_logs`)
 * ============================================================
 * Searchable, filterable, paginated system activity log joining
 * `users` with JSON diff inspection for security accountability.
 * ============================================================
 */
require_once __DIR__ . '/../config/session.php';
require_once __DIR__ . '/../config/database.php';
require_once __DIR__ . '/../config/constants.php';
require_once __DIR__ . '/../includes/functions.php';
require_once __DIR__ . '/../includes/auth.php';

requireRole(ROLE_ADMIN);

$db = db();

$search      = trim($_GET['search'] ?? '');
$tableFilter = trim($_GET['table'] ?? '');
$page        = max(1, (int)($_GET['page'] ?? 1));
$perPage     = 25;

$where  = [];
$params = [];

if ($search !== '') {
    $where[]  = '(al.action LIKE ? OR u.first_name LIKE ? OR u.last_name LIKE ? OR u.email LIKE ? OR al.ip_address LIKE ?)';
    $like     = '%' . $search . '%';
    $params[] = $like;
    $params[] = $like;
    $params[] = $like;
    $params[] = $like;
    $params[] = $like;
}
if ($tableFilter !== '') {
    $where[]  = 'al.table_name = ?';
    $params[] = $tableFilter;
}

$whereSql = !empty($where) ? (' WHERE ' . implode(' AND ', $where)) : '';

$stmtCnt = $db->prepare("SELECT COUNT(*) FROM activity_logs al LEFT JOIN users u ON u.id = al.user_id {$whereSql}");
$stmtCnt->execute($params);
$totalLogs = (int)$stmtCnt->fetchColumn();

$pagination = paginate($totalLogs, $page, $perPage);

$stmtLogs = $db->prepare(
    "SELECT al.*, u.first_name, u.last_name, u.email, u.role
     FROM activity_logs al
     LEFT JOIN users u ON u.id = al.user_id
     {$whereSql}
     ORDER BY al.created_at DESC, al.id DESC
     LIMIT {$pagination['per_page']} OFFSET {$pagination['offset']}"
);
$stmtLogs->execute($params);
$logs = $stmtLogs->fetchAll();

$tables = $db->query("SELECT DISTINCT table_name FROM activity_logs WHERE table_name IS NOT NULL AND table_name != '' ORDER BY table_name ASC")->fetchAll(PDO::FETCH_COLUMN);

$pageTitle      = 'Audit Trail — ' . APP_NAME;
$pageHeading    = 'Security & Operational Audit Trail';
$pageSubheading = 'Chronological record of authentication events, reservation transitions, payment verifications, and administrative updates.';

include __DIR__ . '/../includes/admin_header.php';
?>

<div class="kb-card p-3 mb-3">
  <form method="GET" action="<?= e(BASE_URL) ?>/admin/activity_log.php" class="row g-2 align-items-end">
    <div class="col-md-6">
      <label class="kb-label">Search Action, Actor Name, Email, or IP</label>
      <input type="text" name="search" class="form-control kb-input" value="<?= e($search) ?>" placeholder="e.g. login_success, verify_payment, admin_update_cottage" />
    </div>
    <div class="col-md-4">
      <label class="kb-label">Target Table</label>
      <select name="table" class="form-select kb-select">
        <option value="">All Tables</option>
        <?php foreach ($tables as $tbl): ?>
          <option value="<?= e($tbl) ?>" <?= $tableFilter === $tbl ? 'selected' : '' ?>><?= e($tbl) ?></option>
        <?php endforeach; ?>
      </select>
    </div>
    <div class="col-md-2 d-flex gap-1">
      <button type="submit" class="kb-btn-primary w-100 justify-content-center py-2">Filter</button>
      <?php if ($search !== '' || $tableFilter !== ''): ?>
        <a href="<?= e(BASE_URL) ?>/admin/activity_log.php" class="kb-btn-outline py-2 px-2" title="Clear"><i class="bi bi-x-lg"></i></a>
      <?php endif; ?>
    </div>
  </form>
</div>

<div class="kb-card p-0 overflow-hidden">
  <div class="p-3 border-bottom d-flex justify-content-between align-items-center">
    <span class="small fw-semibold"><?= $totalLogs ?> Audit Event(s) Recorded</span>
    <span class="small text-muted">Page <?= $pagination['current_page'] ?> of <?= $pagination['total_pages'] ?></span>
  </div>

  <div class="table-responsive">
    <table class="kb-table">
      <thead>
        <tr>
          <th>Timestamp</th>
          <th>Actor</th>
          <th>Action</th>
          <th>Target Record</th>
          <th>Payload Summary</th>
          <th>IP Address</th>
        </tr>
      </thead>
      <tbody>
        <?php if (empty($logs)): ?>
          <tr><td colspan="6" class="text-center py-4 text-muted">No audit events match your filter criteria.</td></tr>
        <?php else: ?>
          <?php foreach ($logs as $log): ?>
            <tr>
              <td class="small kb-tabular text-nowrap"><?= formatDateTime($log['created_at']) ?></td>
              <td>
                <?php if (!empty($log['user_id'])): ?>
                  <div class="fw-semibold small"><?= e($log['first_name'] . ' ' . $log['last_name']) ?></div>
                  <div class="small text-muted"><?= e($log['role'] ?? '') ?></div>
                <?php else: ?>
                  <span class="text-muted small">System / Anonymous</span>
                <?php endif; ?>
              </td>
              <td><code><?= e($log['action']) ?></code></td>
              <td class="small">
                <?php if (!empty($log['table_name'])): ?>
                  <code><?= e($log['table_name']) ?></code><?= $log['record_id'] ? ' #' . (int)$log['record_id'] : '' ?>
                <?php else: ?>
                  <span class="text-muted">—</span>
                <?php endif; ?>
              </td>
              <td class="small kb-cell-code">
                <?php if (!empty($log['new_values'])): ?>
                  <code class="text-truncate d-inline-block kb-code-truncate" title="<?= e($log['new_values']) ?>"><?= e($log['new_values']) ?></code>
                <?php else: ?>
                  <span class="text-muted">—</span>
                <?php endif; ?>
              </td>
              <td class="small kb-tabular text-muted"><?= e($log['ip_address'] ?: '127.0.0.1') ?></td>
            </tr>
          <?php endforeach; ?>
        <?php endif; ?>
      </tbody>
    </table>
  </div>

  <?php if ($pagination['total_pages'] > 1): ?>
    <div class="p-3 border-top">
      <?= renderPagination($pagination, BASE_URL . '/admin/activity_log.php?search=' . urlencode($search) . '&table=' . urlencode($tableFilter)) ?>
    </div>
  <?php endif; ?>
</div>

<?php include __DIR__ . '/../includes/admin_footer.php'; ?>
