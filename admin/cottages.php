<?php
/**
 * ============================================================
 * WAVERESERVE — Admin Cottage & Blackout Management (Module 4)
 * ============================================================
 * Full CRUD for floating cottages (rates for overnight, weekend,
 * day-use, holiday; capacity; anchorage spot; status; image
 * upload; amenities sync) plus maintenance blackout windows.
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

    // 1. Create or Update Cottage
    if ($action === 'save_cottage') {
        $cottageId    = (int)($_POST['cottage_id'] ?? 0);
        $name         = trim($_POST['name'] ?? '');
        $locationSpot = trim($_POST['location_spot'] ?? '');
        $description  = trim($_POST['description'] ?? '');
        $capacity     = max(1, (int)($_POST['capacity'] ?? 10));
        $sizeSqm      = $_POST['size_sqm'] !== '' ? (float)$_POST['size_sqm'] : null;
        $basePrice    = max(0, (float)($_POST['base_price'] ?? 0));
        $weekendPrice = $_POST['weekend_price'] !== '' ? (float)$_POST['weekend_price'] : null;
        $dayUsePrice  = $_POST['day_use_price'] !== '' ? (float)$_POST['day_use_price'] : null;
        $holidayPrice = $_POST['holiday_price'] !== '' ? (float)$_POST['holiday_price'] : null;
        $status       = $_POST['status'] ?? 'available';
        $sortOrder    = (int)($_POST['sort_order'] ?? 0);
        $amenityIds   = isset($_POST['amenities']) && is_array($_POST['amenities'])
            ? array_map('intval', $_POST['amenities'])
            : [];

        if ($name === '' || $basePrice <= 0) {
            setFlash('danger', 'Cottage name and base overnight rate are required.');
            redirect(BASE_URL . '/admin/cottages.php');
        }

        if (!in_array($status, ['available', 'maintenance', 'retired'], true)) {
            $status = 'available';
        }

        // Generate unique slug
        $baseSlug = slugify($name) ?: 'balsa-' . time();
        $slug     = $baseSlug;
        $stmtSlug = $db->prepare('SELECT id FROM cottages WHERE slug = ? AND id != ? LIMIT 1');
        $stmtSlug->execute([$slug, $cottageId]);
        if ($stmtSlug->fetch()) {
            $slug = $baseSlug . '-' . substr((string)time(), -4);
        }

        // Optional image upload
        $uploadedImg = null;
        if (!empty($_FILES['image']['name']) && $_FILES['image']['error'] !== UPLOAD_ERR_NO_FILE) {
            $up = handleUpload($_FILES['image'], 'cottages', ALLOWED_IMAGE_EXT);
            if (!$up['ok']) {
                setFlash('danger', $up['error']);
                redirect(BASE_URL . '/admin/cottages.php');
            }
            $uploadedImg = $up['filename'];
        }

        if ($cottageId > 0) {
            if ($uploadedImg !== null) {
                $stmtUpd = $db->prepare(
                    'UPDATE cottages
                     SET name = ?, slug = ?, description = ?, location_spot = ?, capacity = ?, size_sqm = ?,
                         base_price = ?, weekend_price = ?, day_use_price = ?, holiday_price = ?,
                         featured_image = ?, status = ?, sort_order = ?
                     WHERE id = ?'
                );
                $stmtUpd->execute([
                    $name, $slug, $description ?: null, $locationSpot ?: null, $capacity, $sizeSqm,
                    $basePrice, $weekendPrice, $dayUsePrice, $holidayPrice,
                    $uploadedImg, $status, $sortOrder, $cottageId,
                ]);
            } else {
                $stmtUpd = $db->prepare(
                    'UPDATE cottages
                     SET name = ?, slug = ?, description = ?, location_spot = ?, capacity = ?, size_sqm = ?,
                         base_price = ?, weekend_price = ?, day_use_price = ?, holiday_price = ?,
                         status = ?, sort_order = ?
                     WHERE id = ?'
                );
                $stmtUpd->execute([
                    $name, $slug, $description ?: null, $locationSpot ?: null, $capacity, $sizeSqm,
                    $basePrice, $weekendPrice, $dayUsePrice, $holidayPrice,
                    $status, $sortOrder, $cottageId,
                ]);
            }

            // Sync amenities
            $db->prepare('DELETE FROM cottage_amenities WHERE cottage_id = ?')->execute([$cottageId]);
            $stmtAm = $db->prepare('INSERT INTO cottage_amenities (cottage_id, amenity_id) VALUES (?, ?)');
            foreach ($amenityIds as $aId) {
                if ($aId > 0) {
                    $stmtAm->execute([$cottageId, $aId]);
                }
            }

            logActivity($adminId, 'admin_update_cottage', 'cottages', $cottageId, null, ['name' => $name, 'status' => $status]);
            setFlash('success', "Updated floating cottage: {$name}.");
        } else {
            $imgToSave = $uploadedImg ?: 'balsa-1.svg';
            $stmtIns = $db->prepare(
                'INSERT INTO cottages
                 (name, slug, description, location_spot, capacity, size_sqm, base_price, weekend_price, day_use_price, holiday_price, featured_image, status, sort_order)
                 VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?)'
            );
            $stmtIns->execute([
                $name, $slug, $description ?: null, $locationSpot ?: null, $capacity, $sizeSqm,
                $basePrice, $weekendPrice, $dayUsePrice, $holidayPrice,
                $imgToSave, $status, $sortOrder,
            ]);
            $newCottageId = (int)$db->lastInsertId();

            $stmtAm = $db->prepare('INSERT INTO cottage_amenities (cottage_id, amenity_id) VALUES (?, ?)');
            foreach ($amenityIds as $aId) {
                if ($aId > 0) {
                    $stmtAm->execute([$newCottageId, $aId]);
                }
            }

            logActivity($adminId, 'admin_create_cottage', 'cottages', $newCottageId, null, ['name' => $name]);
            setFlash('success', "Created new floating cottage: {$name}.");
        }
        redirect(BASE_URL . '/admin/cottages.php');
    }

    // 2. Add Maintenance Blackout Window
    if ($action === 'create_blackout') {
        $cottageId = (int)($_POST['cottage_id'] ?? 0);
        $startDate = trim($_POST['start_date'] ?? '');
        $endDate   = trim($_POST['end_date'] ?? '');
        $reason    = trim($_POST['reason'] ?? '');

        if ($cottageId <= 0 || $startDate === '' || $endDate === '' || $reason === '') {
            setFlash('danger', 'Please complete all fields for the maintenance blackout window.');
        } elseif ($endDate < $startDate) {
            setFlash('danger', 'Blackout end date cannot be earlier than start date.');
        } else {
            $stmtBlk = $db->prepare(
                'INSERT INTO cottage_blackouts (cottage_id, start_date, end_date, reason, created_by)
                 VALUES (?, ?, ?, ?, ?)'
            );
            $stmtBlk->execute([$cottageId, $startDate, $endDate, $reason, $adminId]);
            $blkId = (int)$db->lastInsertId();
            logActivity($adminId, 'admin_create_blackout', 'cottage_blackouts', $blkId, null, [
                'cottage_id' => $cottageId,
                'start_date' => $startDate,
                'end_date'   => $endDate,
            ]);
            setFlash('success', 'Maintenance blackout window scheduled.');
        }
        redirect(BASE_URL . '/admin/cottages.php');
    }

    // 3. Delete Maintenance Blackout Window
    if ($action === 'delete_blackout') {
        $blkId = (int)($_POST['blackout_id'] ?? 0);
        if ($blkId > 0) {
            $db->prepare('DELETE FROM cottage_blackouts WHERE id = ?')->execute([$blkId]);
            logActivity($adminId, 'admin_delete_blackout', 'cottage_blackouts', $blkId);
            setFlash('success', 'Maintenance blackout window removed.');
        }
        redirect(BASE_URL . '/admin/cottages.php');
    }
}

// ── Fetch Cottages, Amenities & Blackouts ────────────────────
$cottages = $db->query('SELECT * FROM cottages ORDER BY sort_order ASC, id ASC')->fetchAll();
$amenities = $db->query('SELECT * FROM amenities ORDER BY id ASC')->fetchAll();

// Map cottage_id => array of amenity_ids
$cottageAmenityMap = [];
$stmtCA = $db->query('SELECT cottage_id, amenity_id FROM cottage_amenities');
while ($r = $stmtCA->fetch()) {
    $cottageAmenityMap[(int)$r['cottage_id']][] = (int)$r['amenity_id'];
}

$blackouts = $db->query(
    'SELECT cb.*, c.name AS cottage_name, u.first_name, u.last_name
     FROM cottage_blackouts cb
     JOIN cottages c ON c.id = cb.cottage_id
     LEFT JOIN users u ON u.id = cb.created_by
     ORDER BY cb.start_date DESC'
)->fetchAll();

$editCottageId = isset($_GET['edit']) ? (int)$_GET['edit'] : 0;
$editingCottage = null;
$editingAmenityIds = [];
if ($editCottageId > 0) {
    foreach ($cottages as $c) {
        if ((int)$c['id'] === $editCottageId) {
            $editingCottage = $c;
            $editingAmenityIds = $cottageAmenityMap[$editCottageId] ?? [];
            break;
        }
    }
}

$pageTitle      = 'Cottages & Blackouts — ' . APP_NAME;
$pageHeading    = 'Floating Cottage Fleet & Maintenance Blackouts';
$pageSubheading = 'Manage floating balsa architecture, overnight and day-use rates, amenities, and maintenance schedules.';

include __DIR__ . '/../includes/admin_header.php';
?>

<div class="row g-4">
  <!-- Left Column: Fleet Inventory & Blackouts -->
  <div class="col-lg-8">
    <div class="kb-card p-0 overflow-hidden mb-4">
      <div class="p-3 border-bottom d-flex justify-content-between align-items-center">
        <div>
          <span class="kb-eyebrow">Sanctuary Fleet</span>
          <h2 class="h6 mb-0">Floating Cottages (<?= count($cottages) ?> Units)</h2>
        </div>
        <?php if ($editingCottage): ?>
          <a href="<?= e(BASE_URL) ?>/admin/cottages.php" class="kb-btn-outline btn-sm py-1 px-2">
            <i class="bi bi-plus-lg"></i> Add New Cottage
          </a>
        <?php endif; ?>
      </div>

      <div class="table-responsive">
        <table class="kb-table">
          <thead>
            <tr>
              <th>Cottage &amp; Spot</th>
              <th>Capacity</th>
              <th>Overnight / Wknd</th>
              <th>Day-Use</th>
              <th>Status</th>
              <th class="text-end">Actions</th>
            </tr>
          </thead>
          <tbody>
            <?php foreach ($cottages as $c):
              $cAmCount = count($cottageAmenityMap[(int)$c['id']] ?? []);
            ?>
              <tr>
                <td>
                  <div class="fw-semibold kb-text-navy"><?= e($c['name']) ?></div>
                  <div class="small text-muted">
                    <?= e($c['location_spot'] ?: 'Main Lagoon') ?> · <?= $cAmCount ?> amenities
                  </div>
                </td>
                <td class="kb-tabular"><?= (int)$c['capacity'] ?> pax</td>
                <td class="kb-tabular">
                  <div class="fw-semibold"><?= formatPrice((float)$c['base_price']) ?></div>
                  <div class="small text-muted">Wknd: <?= formatPrice((float)($c['weekend_price'] ?: $c['base_price'])) ?></div>
                </td>
                <td class="kb-tabular">
                  <?= formatPrice((float)($c['day_use_price'] ?: round((float)$c['base_price'] * 0.65, 2))) ?>
                </td>
                <td><?= statusBadge($c['status'], COTTAGE_STATUS_LABELS, COTTAGE_STATUS_COLORS) ?></td>
                <td class="text-end">
                  <div class="d-inline-flex gap-1">
                    <a href="<?= e(BASE_URL) ?>/public/cottage.php?id=<?= (int)$c['id'] ?>" target="_blank" class="kb-btn-outline btn-sm py-1 px-2" title="View Public Page">
                      <i class="bi bi-box-arrow-up-right"></i>
                    </a>
                    <a href="<?= e(BASE_URL) ?>/admin/cottages.php?edit=<?= (int)$c['id'] ?>" class="kb-btn-outline btn-sm py-1 px-2" title="Edit Cottage">
                      <i class="bi bi-pencil"></i>
                    </a>
                  </div>
                </td>
              </tr>
            <?php endforeach; ?>
          </tbody>
        </table>
      </div>
    </div>

    <!-- Maintenance Blackout Schedule -->
    <div class="kb-card p-0 overflow-hidden">
      <div class="p-3 border-bottom">
        <span class="kb-eyebrow">Availability Protection</span>
        <h2 class="h6 mb-0">Scheduled Maintenance &amp; Hull Inspection Blackouts</h2>
      </div>

      <div class="p-3 border-bottom kb-surface-sunken">
        <form method="POST" action="<?= e(BASE_URL) ?>/admin/cottages.php" class="row g-2 align-items-end">
          <?= csrfField() ?>
          <input type="hidden" name="action" value="create_blackout" />
          <div class="col-md-3">
            <label class="kb-label">Cottage *</label>
            <select name="cottage_id" class="form-select kb-select" required>
              <?php foreach ($cottages as $c): ?>
                <option value="<?= (int)$c['id'] ?>"><?= e($c['name']) ?></option>
              <?php endforeach; ?>
            </select>
          </div>
          <div class="col-md-2">
            <label class="kb-label">Start Date *</label>
            <input type="date" name="start_date" class="form-control kb-input" required value="<?= date('Y-m-d', strtotime('+7 days')) ?>" />
          </div>
          <div class="col-md-2">
            <label class="kb-label">End Date *</label>
            <input type="date" name="end_date" class="form-control kb-input" required value="<?= date('Y-m-d', strtotime('+8 days')) ?>" />
          </div>
          <div class="col-md-3">
            <label class="kb-label">Reason *</label>
            <input type="text" name="reason" class="form-control kb-input" required placeholder="Pontoon &amp; mooring inspection" />
          </div>
          <div class="col-md-2">
            <button type="submit" class="kb-btn-primary w-100 justify-content-center py-2">Block Dates</button>
          </div>
        </form>
      </div>

      <div class="table-responsive">
        <table class="kb-table">
          <thead>
            <tr>
              <th>Cottage</th>
              <th>Blackout Window</th>
              <th>Reason</th>
              <th class="text-end">Action</th>
            </tr>
          </thead>
          <tbody>
            <?php if (empty($blackouts)): ?>
              <tr><td colspan="4" class="text-center py-4 text-muted">No maintenance blackouts scheduled.</td></tr>
            <?php else: ?>
              <?php foreach ($blackouts as $b): ?>
                <tr>
                  <td class="fw-semibold"><?= e($b['cottage_name']) ?></td>
                  <td class="kb-tabular small">
                    <?= formatDate($b['start_date']) ?> – <?= formatDate($b['end_date']) ?>
                  </td>
                  <td class="small"><?= e($b['reason']) ?></td>
                  <td class="text-end">
                    <form method="POST" action="<?= e(BASE_URL) ?>/admin/cottages.php" class="d-inline">
                      <?= csrfField() ?>
                      <input type="hidden" name="action" value="delete_blackout" />
                      <input type="hidden" name="blackout_id" value="<?= (int)$b['id'] ?>" />
                      <button type="submit" class="btn btn-sm btn-outline-danger py-1 px-2" title="Remove Blackout">
                        <i class="bi bi-trash"></i>
                      </button>
                    </form>
                  </td>
                </tr>
              <?php endforeach; ?>
            <?php endif; ?>
          </tbody>
        </table>
      </div>
    </div>
  </div>

  <!-- Right Column: Create / Edit Cottage Form -->
  <div class="col-lg-4">
    <div class="kb-card p-4">
      <span class="kb-eyebrow"><?= $editingCottage ? 'Edit Cottage #' . (int)$editingCottage['id'] : 'Add Floating Cottage' ?></span>
      <h2 class="h5 mb-3"><?= $editingCottage ? e($editingCottage['name']) : 'New Floating Cottage' ?></h2>

      <form method="POST" action="<?= e(BASE_URL) ?>/admin/cottages.php" enctype="multipart/form-data">
        <?= csrfField() ?>
        <input type="hidden" name="action" value="save_cottage" />
        <input type="hidden" name="cottage_id" value="<?= (int)($editingCottage['id'] ?? 0) ?>" />

        <div class="mb-3">
          <label class="kb-label">Cottage Name *</label>
          <input type="text" name="name" class="form-control kb-input" required value="<?= e($editingCottage['name'] ?? '') ?>" placeholder="e.g. Balsa Amihan" />
        </div>

        <div class="row g-2 mb-3">
          <div class="col-7">
            <label class="kb-label">Anchorage Spot</label>
            <input type="text" name="location_spot" class="form-control kb-input" value="<?= e($editingCottage['location_spot'] ?? '') ?>" placeholder="North Lagoon Mooring A1" />
          </div>
          <div class="col-5">
            <label class="kb-label">Status</label>
            <select name="status" class="form-select kb-select">
              <?php foreach (COTTAGE_STATUS_LABELS as $sKey => $sLabel): ?>
                <option value="<?= e($sKey) ?>" <?= ($editingCottage['status'] ?? 'available') === $sKey ? 'selected' : '' ?>><?= e($sLabel) ?></option>
              <?php endforeach; ?>
            </select>
          </div>
        </div>

        <div class="row g-2 mb-3">
          <div class="col-4">
            <label class="kb-label">Capacity *</label>
            <input type="number" name="capacity" class="form-control kb-input" min="1" max="100" required value="<?= (int)($editingCottage['capacity'] ?? 12) ?>" />
          </div>
          <div class="col-4">
            <label class="kb-label">Deck (sqm)</label>
            <input type="number" step="0.1" name="size_sqm" class="form-control kb-input" value="<?= e($editingCottage['size_sqm'] ?? '38.0') ?>" />
          </div>
          <div class="col-4">
            <label class="kb-label">Sort Order</label>
            <input type="number" name="sort_order" class="form-control kb-input" value="<?= (int)($editingCottage['sort_order'] ?? 1) ?>" />
          </div>
        </div>

        <div class="row g-2 mb-3">
          <div class="col-6">
            <label class="kb-label">Weekday Overnight (PHP) *</label>
            <input type="number" step="0.01" name="base_price" class="form-control kb-input" required value="<?= e($editingCottage['base_price'] ?? '3500.00') ?>" />
          </div>
          <div class="col-6">
            <label class="kb-label">Weekend Overnight (PHP)</label>
            <input type="number" step="0.01" name="weekend_price" class="form-control kb-input" value="<?= e($editingCottage['weekend_price'] ?? '4200.00') ?>" />
          </div>
          <div class="col-6">
            <label class="kb-label">Day-Use Rate (PHP)</label>
            <input type="number" step="0.01" name="day_use_price" class="form-control kb-input" value="<?= e($editingCottage['day_use_price'] ?? '2500.00') ?>" />
          </div>
          <div class="col-6">
            <label class="kb-label">Holiday Rate (PHP)</label>
            <input type="number" step="0.01" name="holiday_price" class="form-control kb-input" value="<?= e($editingCottage['holiday_price'] ?? '4600.00') ?>" />
          </div>
        </div>

        <div class="mb-3">
          <label class="kb-label">Architectural &amp; Hospitality Description</label>
          <textarea name="description" rows="3" class="form-control kb-textarea"><?= e($editingCottage['description'] ?? '') ?></textarea>
        </div>

        <div class="mb-3">
          <label class="kb-label">Primary Illustration / Photo</label>
          <input type="file" name="image" class="form-control kb-input" accept=".jpg,.jpeg,.png,.webp" />
          <?php if (!empty($editingCottage['featured_image'])): ?>
            <div class="form-text small">Current: <code><?= e($editingCottage['featured_image']) ?></code></div>
          <?php endif; ?>
        </div>

        <div class="mb-3">
          <label class="kb-label">Included Amenities</label>
          <div class="row g-1 p-2 kb-inset kb-scroll-190">
            <?php foreach ($amenities as $am):
              $checked = in_array((int)$am['id'], $editingAmenityIds, true);
            ?>
              <div class="col-6">
                <div class="form-check small">
                  <input class="form-check-input" type="checkbox" name="amenities[]" value="<?= (int)$am['id'] ?>"
                         id="am_<?= (int)$am['id'] ?>" <?= $checked ? 'checked' : '' ?> />
                  <label class="form-check-label" for="am_<?= (int)$am['id'] ?>"><?= e($am['name']) ?></label>
                </div>
              </div>
            <?php endforeach; ?>
          </div>
        </div>

        <div class="d-grid gap-2">
          <button type="submit" class="kb-btn-primary justify-content-center">
            <i class="bi bi-check2-circle"></i> <?= $editingCottage ? 'Update Cottage' : 'Create Cottage' ?>
          </button>
          <?php if ($editingCottage): ?>
            <a href="<?= e(BASE_URL) ?>/admin/cottages.php" class="kb-btn-outline justify-content-center">Cancel Editing</a>
          <?php endif; ?>
        </div>
      </form>
    </div>
  </div>
</div>

<?php include __DIR__ . '/../includes/admin_footer.php'; ?>
