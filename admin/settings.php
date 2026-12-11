<?php
/**
 * ============================================================
 * WAVERESERVE — Admin System Settings
 * ============================================================
 * Grouped configuration editor for General, Reservation Policy,
 * Payment Accounts (GCash/Bank/Down Payment), Research Policy,
 * and System toggles stored in `system_settings`.
 * ============================================================
 */
require_once __DIR__ . '/../config/session.php';
require_once __DIR__ . '/../config/database.php';
require_once __DIR__ . '/../config/constants.php';
require_once __DIR__ . '/../includes/functions.php';
require_once __DIR__ . '/../includes/auth.php';

requireRole(ROLE_ADMIN);

$currentAdmin = currentUser();
$adminId      = (int)$currentAdmin['id'];
$db           = db();

// ── Handle Settings Update ───────────────────────────────────
if (($_SERVER['REQUEST_METHOD'] ?? 'GET') === 'POST') {
    requireCsrf();
    $action = $_POST['action'] ?? '';

    if ($action === 'save_settings' && isset($_POST['settings']) && is_array($_POST['settings'])) {
        $updatedKeys = [];
        foreach ($_POST['settings'] as $key => $val) {
            $cleanKey = preg_replace('/[^a-z0-9_]/', '', strtolower((string)$key));
            if ($cleanKey === '') {
                continue;
            }
            $stmtGrp = $db->prepare('SELECT setting_group FROM system_settings WHERE setting_key = ? LIMIT 1');
            $stmtGrp->execute([$cleanKey]);
            $grp = $stmtGrp->fetchColumn() ?: 'general';

            setSetting($cleanKey, trim((string)$val), (string)$grp);
            $updatedKeys[] = $cleanKey;
        }

        if (!empty($_POST['new_key']) && trim($_POST['new_key']) !== '') {
            $newKey = preg_replace('/[^a-z0-9_]/', '', strtolower(trim($_POST['new_key'])));
            $newVal = trim($_POST['new_value'] ?? '');
            $newGrp = trim($_POST['new_group'] ?? 'general') ?: 'general';
            if ($newKey !== '') {
                setSetting($newKey, $newVal, $newGrp);
                $updatedKeys[] = $newKey;
            }
        }

        logActivity($adminId, 'admin_update_settings', 'system_settings', null, null, ['keys' => $updatedKeys]);
        setFlash('success', 'System settings updated (' . count($updatedKeys) . ' keys saved).');
        redirect(BASE_URL . '/admin/settings.php');
    }
}

$stmt = $db->query('SELECT setting_key, setting_value, setting_group, updated_at FROM system_settings ORDER BY setting_group ASC, setting_key ASC');
$allSettings = $stmt->fetchAll();

$groupedSettings = [];
foreach ($allSettings as $row) {
    $g = $row['setting_group'] ?: 'general';
    if ($g === 'research') {
        continue;
    }
    $groupedSettings[$g][] = $row;
}

$groupTitles = [
    'general'     => 'General Sanctuary Information',
    'reservation' => 'Cottage Reservation & Hold Policies',
    'payment'     => 'Down Payment & Remittance Accounts',
    'system'      => 'System & Evaluation Mode Controls',
];

$pageTitle      = 'System Settings — ' . APP_NAME;
$pageHeading    = 'Sanctuary Configuration & Policies';
$pageSubheading = 'Configure down payment percentages, GCash/BDO remittance accounts, booking windows, and operational parameters.';

include __DIR__ . '/../includes/admin_header.php';
?>

<form method="POST" action="<?= e(BASE_URL) ?>/admin/settings.php">
  <?= csrfField() ?>
  <input type="hidden" name="action" value="save_settings" />

  <div class="row g-4">
    <?php foreach ($groupedSettings as $groupKey => $items): ?>
      <div class="col-lg-6">
        <div class="kb-card p-4 h-100">
          <span class="kb-eyebrow"><?= e(strtoupper($groupKey)) ?></span>
          <h2 class="h5 mb-3"><?= e($groupTitles[$groupKey] ?? ucfirst($groupKey) . ' Settings') ?></h2>

          <?php foreach ($items as $item):
            $k = $item['setting_key'];
            $v = $item['setting_value'];
            $label = ucwords(str_replace('_', ' ', $k));
          ?>
            <div class="mb-3">
              <div class="d-flex justify-content-between align-items-center mb-1">
                <label class="kb-label mb-0" for="set_<?= e($k) ?>"><?= e($label) ?></label>
                <code class="small text-muted"><?= e($k) ?></code>
              </div>
              <?php if (strlen((string)$v) > 80): ?>
                <textarea class="form-control kb-textarea" id="set_<?= e($k) ?>" name="settings[<?= e($k) ?>]" rows="2"><?= e((string)$v) ?></textarea>
              <?php else: ?>
                <input type="text" class="form-control kb-input" id="set_<?= e($k) ?>" name="settings[<?= e($k) ?>]" value="<?= e((string)$v) ?>" />
              <?php endif; ?>
            </div>
          <?php endforeach; ?>
        </div>
      </div>
    <?php endforeach; ?>

    <!-- Add Custom Setting -->
    <div class="col-lg-6">
      <div class="kb-card p-4 h-100">
        <span class="kb-eyebrow">Extensibility</span>
        <h2 class="h5 mb-3">Add Custom Configuration Key</h2>
        <p class="small text-muted mb-3">Add a new key-value pair to <code>system_settings</code> if required by custom operational policies.</p>

        <div class="mb-3">
          <label class="kb-label">Setting Key (snake_case)</label>
          <input type="text" name="new_key" class="form-control kb-input" placeholder="e.g. emergency_coast_guard_phone" />
        </div>
        <div class="mb-3">
          <label class="kb-label">Setting Value</label>
          <input type="text" name="new_value" class="form-control kb-input" placeholder="Value..." />
        </div>
        <div class="mb-3">
          <label class="kb-label">Group</label>
          <select name="new_group" class="form-select kb-select">
            <option value="general">general</option>
            <option value="reservation">reservation</option>
            <option value="payment">payment</option>
            <option value="system">system</option>
          </select>
        </div>
      </div>
    </div>
  </div>

  <div class="mt-4 d-flex justify-content-end">
    <button type="submit" class="kb-btn-primary px-4 py-2">
      <i class="bi bi-check2-circle"></i> Save All System Settings
    </button>
  </div>
</form>

<?php include __DIR__ . '/../includes/admin_footer.php'; ?>
