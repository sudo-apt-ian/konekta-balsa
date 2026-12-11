<?php
/**
 * ============================================================
 * WAVERESERVE — Admin Water Activity Management (Module 5)
 * ============================================================
 * Full CRUD for lifeguard-supervised lagoon water activities
 * (rates, duration, participant limits, age minimums, equipment,
 * lifeguard supervision requirement, and active toggle).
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

// ── Handle POST Actions ──────────────────────────────────────
if (($_SERVER['REQUEST_METHOD'] ?? 'GET') === 'POST') {
    requireCsrf();
    $action = $_POST['action'] ?? '';

    if ($action === 'save_activity') {
        $actId             = (int)($_POST['activity_id'] ?? 0);
        $name              = trim($_POST['name'] ?? '');
        $description       = trim($_POST['description'] ?? '');
        $price             = max(0, (float)($_POST['price'] ?? 0));
        $durationMinutes   = max(15, (int)($_POST['duration_minutes'] ?? 60));
        $maxParticipants   = max(1, (int)($_POST['max_participants'] ?? 10));
        $minAge            = max(1, (int)($_POST['min_age'] ?? 6));
        $requiresLifeguard = isset($_POST['requires_lifeguard']) ? 1 : 0;
        $equipmentIncluded = trim($_POST['equipment_included'] ?? '');
        $isActive          = isset($_POST['is_active']) ? 1 : 0;

        if ($name === '' || $price <= 0) {
            setFlash('danger', 'Activity name and rate are required.');
            redirect(BASE_URL . '/admin/activities.php');
        }

        $baseSlug = slugify($name) ?: 'activity-' . time();
        $slug     = $baseSlug;
        $stmtSlug = $db->prepare('SELECT id FROM water_activities WHERE slug = ? AND id != ? LIMIT 1');
        $stmtSlug->execute([$slug, $actId]);
        if ($stmtSlug->fetch()) {
            $slug = $baseSlug . '-' . substr((string)time(), -4);
        }

        if ($actId > 0) {
            $stmtUpd = $db->prepare(
                'UPDATE water_activities
                 SET name = ?, slug = ?, description = ?, price = ?, duration_minutes = ?,
                     max_participants = ?, min_age = ?, requires_lifeguard = ?, equipment_included = ?, is_active = ?
                 WHERE id = ?'
            );
            $stmtUpd->execute([
                $name, $slug, $description ?: null, $price, $durationMinutes,
                $maxParticipants, $minAge, $requiresLifeguard, $equipmentIncluded ?: null, $isActive, $actId,
            ]);
            logActivity($adminId, 'admin_update_activity', 'water_activities', $actId, null, ['name' => $name]);
            setFlash('success', "Updated water activity: {$name}.");
        } else {
            $stmtIns = $db->prepare(
                'INSERT INTO water_activities
                 (name, slug, description, price, duration_minutes, max_participants, min_age, requires_lifeguard, equipment_included, image, is_active)
                 VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?)'
            );
            $stmtIns->execute([
                $name, $slug, $description ?: null, $price, $durationMinutes,
                $maxParticipants, $minAge, $requiresLifeguard, $equipmentIncluded ?: null, 'activity-kayak.svg', $isActive,
            ]);
            $newActId = (int)$db->lastInsertId();
            logActivity($adminId, 'admin_create_activity', 'water_activities', $newActId, null, ['name' => $name]);
            setFlash('success', "Created water activity: {$name}.");
        }
        redirect(BASE_URL . '/admin/activities.php');
    }

    if ($action === 'toggle_activity') {
        $actId = (int)($_POST['activity_id'] ?? 0);
        $stmtCur = $db->prepare('SELECT is_active, name FROM water_activities WHERE id = ? LIMIT 1');
        $stmtCur->execute([$actId]);
        $row = $stmtCur->fetch();
        if ($row) {
            $newState = ((int)$row['is_active'] === 1) ? 0 : 1;
            $db->prepare('UPDATE water_activities SET is_active = ? WHERE id = ?')->execute([$newState, $actId]);
            logActivity($adminId, 'admin_toggle_activity', 'water_activities', $actId, null, ['is_active' => $newState]);
            setFlash('success', 'Updated availability for ' . $row['name'] . '.');
        }
        redirect(BASE_URL . '/admin/activities.php');
    }
}

$activities = $db->query('SELECT * FROM water_activities ORDER BY id ASC')->fetchAll();

$editId = isset($_GET['edit']) ? (int)$_GET['edit'] : 0;
$editingAct = null;
if ($editId > 0) {
    foreach ($activities as $a) {
        if ((int)$a['id'] === $editId) {
            $editingAct = $a;
            break;
        }
    }
}

$pageTitle      = 'Water Activities — ' . APP_NAME;
$pageHeading    = 'Lagoon Water Activities & Excursion Add-Ons';
$pageSubheading = 'Configure guided kayaking, snorkeling, banana boat tow, paddleboarding, and sunset cruises.';

include __DIR__ . '/../includes/admin_header.php';
?>

<div class="row g-4">
  <div class="col-lg-8">
    <div class="kb-card p-0 overflow-hidden">
      <div class="p-3 border-bottom d-flex justify-content-between align-items-center">
        <div>
          <span class="kb-eyebrow">Excursion Catalog</span>
          <h2 class="h6 mb-0">Configured Water Activities (<?= count($activities) ?>)</h2>
        </div>
        <?php if ($editingAct): ?>
          <a href="<?= e(BASE_URL) ?>/admin/activities.php" class="kb-btn-outline btn-sm py-1 px-2">
            <i class="bi bi-plus-lg"></i> New Activity
          </a>
        <?php endif; ?>
      </div>

      <div class="table-responsive">
        <table class="kb-table">
          <thead>
            <tr>
              <th>Activity &amp; Gear</th>
              <th>Duration &amp; Limits</th>
              <th>Safety</th>
              <th>Rate</th>
              <th>Status</th>
              <th class="text-end">Actions</th>
            </tr>
          </thead>
          <tbody>
            <?php if (empty($activities)): ?>
              <tr><td colspan="6" class="text-center py-4 text-muted">No water activities configured.</td></tr>
            <?php else: ?>
              <?php foreach ($activities as $act): ?>
                <tr>
                  <td>
                    <div class="fw-semibold kb-text-navy"><?= e($act['name']) ?></div>
                    <div class="small text-muted"><?= e($act['equipment_included'] ?: 'Standard safety gear') ?></div>
                  </td>
                  <td class="small kb-tabular">
                    <div><?= (int)$act['duration_minutes'] ?> mins</div>
                    <div class="text-muted">Max <?= (int)$act['max_participants'] ?> pax · Age <?= (int)$act['min_age'] ?>+</div>
                  </td>
                  <td>
                    <?php if ((int)$act['requires_lifeguard'] === 1): ?>
                      <span class="kb-badge kb-badge-info">Lifeguard Required</span>
                    <?php else: ?>
                      <span class="kb-badge kb-badge-secondary">Patrolled Zone</span>
                    <?php endif; ?>
                  </td>
                  <td class="kb-tabular fw-semibold"><?= formatPrice((float)$act['price']) ?></td>
                  <td>
                    <?php if ((int)$act['is_active'] === 1): ?>
                      <span class="kb-badge kb-badge-success">Active</span>
                    <?php else: ?>
                      <span class="kb-badge kb-badge-secondary">Hidden</span>
                    <?php endif; ?>
                  </td>
                  <td class="text-end">
                    <div class="d-inline-flex gap-1">
                      <a href="<?= e(BASE_URL) ?>/admin/activities.php?edit=<?= (int)$act['id'] ?>" class="kb-btn-outline btn-sm py-1 px-2" title="Edit">
                        <i class="bi bi-pencil"></i>
                      </a>
                      <form method="POST" action="<?= e(BASE_URL) ?>/admin/activities.php" class="d-inline">
                        <?= csrfField() ?>
                        <input type="hidden" name="action" value="toggle_activity" />
                        <input type="hidden" name="activity_id" value="<?= (int)$act['id'] ?>" />
                        <button type="submit" class="btn btn-sm <?= (int)$act['is_active'] === 1 ? 'btn-outline-secondary' : 'btn-outline-success' ?> py-1 px-2"
                                title="Toggle Active">
                          <i class="bi <?= (int)$act['is_active'] === 1 ? 'bi-eye-slash' : 'bi-eye' ?>"></i>
                        </button>
                      </form>
                    </div>
                  </td>
                </tr>
              <?php endforeach; ?>
            <?php endif; ?>
          </tbody>
        </table>
      </div>
    </div>
  </div>

  <div class="col-lg-4">
    <div class="kb-card p-4">
      <span class="kb-eyebrow"><?= $editingAct ? 'Edit Activity #' . (int)$editingAct['id'] : 'Create Excursion' ?></span>
      <h2 class="h5 mb-3"><?= $editingAct ? e($editingAct['name']) : 'New Water Activity' ?></h2>

      <form method="POST" action="<?= e(BASE_URL) ?>/admin/activities.php">
        <?= csrfField() ?>
        <input type="hidden" name="action" value="save_activity" />
        <input type="hidden" name="activity_id" value="<?= (int)($editingAct['id'] ?? 0) ?>" />

        <div class="mb-3">
          <label class="kb-label">Activity Title *</label>
          <input type="text" name="name" class="form-control kb-input" required value="<?= e($editingAct['name'] ?? '') ?>" placeholder="e.g. Guided Mangrove Kayaking" />
        </div>

        <div class="row g-2 mb-3">
          <div class="col-6">
            <label class="kb-label">Rate (PHP) *</label>
            <input type="number" step="0.01" name="price" class="form-control kb-input" required value="<?= e($editingAct['price'] ?? '500.00') ?>" />
          </div>
          <div class="col-6">
            <label class="kb-label">Duration (mins) *</label>
            <input type="number" name="duration_minutes" class="form-control kb-input" min="15" required value="<?= (int)($editingAct['duration_minutes'] ?? 60) ?>" />
          </div>
        </div>

        <div class="row g-2 mb-3">
          <div class="col-6">
            <label class="kb-label">Max Participants *</label>
            <input type="number" name="max_participants" class="form-control kb-input" min="1" required value="<?= (int)($editingAct['max_participants'] ?? 10) ?>" />
          </div>
          <div class="col-6">
            <label class="kb-label">Minimum Age *</label>
            <input type="number" name="min_age" class="form-control kb-input" min="1" required value="<?= (int)($editingAct['min_age'] ?? 8) ?>" />
          </div>
        </div>

        <div class="mb-3">
          <label class="kb-label">Equipment Included</label>
          <input type="text" name="equipment_included" class="form-control kb-input" value="<?= e($editingAct['equipment_included'] ?? '') ?>" placeholder="PFDs, Paddles, Dry Bag" />
        </div>

        <div class="mb-3">
          <label class="kb-label">Description</label>
          <textarea name="description" rows="3" class="form-control kb-textarea"><?= e($editingAct['description'] ?? '') ?></textarea>
        </div>

        <div class="mb-3 d-flex flex-column gap-2">
          <div class="form-check">
            <input class="form-check-input" type="checkbox" name="requires_lifeguard" id="reqLg"
                   <?= ((int)($editingAct['requires_lifeguard'] ?? 1) === 1) ? 'checked' : '' ?> />
            <label class="form-check-label small fw-semibold" for="reqLg">Requires Dedicated Lifeguard Escort</label>
          </div>
          <div class="form-check">
            <input class="form-check-input" type="checkbox" name="is_active" id="actActive"
                   <?= ((int)($editingAct['is_active'] ?? 1) === 1) ? 'checked' : '' ?> />
            <label class="form-check-label small fw-semibold" for="actActive">Active &amp; Bookable by Guests</label>
          </div>
        </div>

        <div class="d-grid gap-2">
          <button type="submit" class="kb-btn-primary justify-content-center">
            <i class="bi bi-check2-circle"></i> <?= $editingAct ? 'Save Activity Changes' : 'Create Water Activity' ?>
          </button>
          <?php if ($editingAct): ?>
            <a href="<?= e(BASE_URL) ?>/admin/activities.php" class="kb-btn-outline justify-content-center">Cancel Editing</a>
          <?php endif; ?>
        </div>
      </form>
    </div>
  </div>
</div>

<?php include __DIR__ . '/../includes/admin_footer.php'; ?>
