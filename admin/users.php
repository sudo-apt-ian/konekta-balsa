<?php
/**
 * ============================================================
 * WAVERESERVE — Admin User Management (Module 3)
 * ============================================================
 * Supports searching, filtering by role/status, creating new
 * accounts across all 5 roles (provisioning extended profiles),
 * editing user details/roles, resetting passwords, unlocking
 * throttled accounts, and toggling active status safely.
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

    if ($action === 'create_user') {
        $firstName = trim($_POST['first_name'] ?? '');
        $lastName  = trim($_POST['last_name'] ?? '');
        $email     = strtolower(trim($_POST['email'] ?? ''));
        $phone     = trim($_POST['phone'] ?? '');
        $role      = $_POST['role'] ?? ROLE_GUEST;
        $password  = $_POST['password'] ?? '';

        if ($firstName === '' || $lastName === '' || !isValidEmail($email) || strlen($password) < 8) {
            setFlash('danger', 'Please provide valid name, email, and a password of at least 8 characters.');
        } elseif (!in_array($role, ALL_ROLES, true)) {
            setFlash('danger', 'Invalid role selected.');
        } else {
            $stmtChk = $db->prepare('SELECT id FROM users WHERE email = ? LIMIT 1');
            $stmtChk->execute([$email]);
            if ($stmtChk->fetch()) {
                setFlash('danger', 'An account with that email address already exists.');
            } else {
                $hash = password_hash($password, PASSWORD_DEFAULT);
                $stmtIns = $db->prepare(
                    'INSERT INTO users (first_name, last_name, email, phone, password_hash, role, is_active, email_verified_at)
                     VALUES (?, ?, ?, ?, ?, ?, 1, NOW())'
                );
                $stmtIns->execute([$firstName, $lastName, $email, $phone ?: null, $hash, $role]);
                $newUserId = (int)$db->lastInsertId();

                ensureRoleExtendedProfile($newUserId, $role, $_POST);
                logActivity($adminId, 'admin_create_user', 'users', $newUserId, null, [
                    'email' => $email,
                    'role'  => $role,
                ]);
                setFlash('success', "Account created for {$firstName} {$lastName} ({$role}).");
            }
        }
        redirect(BASE_URL . '/admin/users.php');
    }

    if ($action === 'update_user') {
        $targetId  = (int)($_POST['user_id'] ?? 0);
        $firstName = trim($_POST['first_name'] ?? '');
        $lastName  = trim($_POST['last_name'] ?? '');
        $email     = strtolower(trim($_POST['email'] ?? ''));
        $phone     = trim($_POST['phone'] ?? '');
        $role      = $_POST['role'] ?? ROLE_GUEST;
        $newPass   = $_POST['new_password'] ?? '';

        if ($targetId <= 0 || $firstName === '' || $lastName === '' || !isValidEmail($email) || !in_array($role, ALL_ROLES, true)) {
            setFlash('danger', 'Invalid user update parameters.');
            redirect(BASE_URL . '/admin/users.php');
        }

        // Prevent admin from demoting their own account
        if ($targetId === $adminId && $role !== ROLE_ADMIN) {
            setFlash('warning', 'You cannot remove Administrator privileges from your own active account.');
            redirect(BASE_URL . '/admin/users.php');
        }

        // Check email uniqueness
        $stmtChk = $db->prepare('SELECT id FROM users WHERE email = ? AND id != ? LIMIT 1');
        $stmtChk->execute([$email, $targetId]);
        if ($stmtChk->fetch()) {
            setFlash('danger', 'Another account is already using that email address.');
            redirect(BASE_URL . '/admin/users.php');
        }

        if ($newPass !== '') {
            if (strlen($newPass) < 8) {
                setFlash('danger', 'New password must be at least 8 characters.');
                redirect(BASE_URL . '/admin/users.php');
            }
            $hash = password_hash($newPass, PASSWORD_DEFAULT);
            $stmtUpd = $db->prepare(
                'UPDATE users SET first_name = ?, last_name = ?, email = ?, phone = ?, role = ?, password_hash = ?, failed_login_count = 0, locked_until = NULL WHERE id = ?'
            );
            $stmtUpd->execute([$firstName, $lastName, $email, $phone ?: null, $role, $hash, $targetId]);
        } else {
            $stmtUpd = $db->prepare(
                'UPDATE users SET first_name = ?, last_name = ?, email = ?, phone = ?, role = ? WHERE id = ?'
            );
            $stmtUpd->execute([$firstName, $lastName, $email, $phone ?: null, $role, $targetId]);
        }

        ensureRoleExtendedProfile($targetId, $role, $_POST);
        logActivity($adminId, 'admin_update_user', 'users', $targetId, null, [
            'email' => $email,
            'role'  => $role,
            'password_reset' => ($newPass !== ''),
        ]);
        setFlash('success', "Updated user account #{$targetId} ({$firstName} {$lastName}).");
        redirect(BASE_URL . '/admin/users.php');
    }

    if ($action === 'toggle_active') {
        $targetId = (int)($_POST['user_id'] ?? 0);
        if ($targetId === $adminId) {
            setFlash('warning', 'You cannot deactivate your own Administrator account.');
            redirect(BASE_URL . '/admin/users.php');
        }
        $stmtCur = $db->prepare('SELECT is_active, email FROM users WHERE id = ? LIMIT 1');
        $stmtCur->execute([$targetId]);
        $targetRow = $stmtCur->fetch();
        if ($targetRow) {
            $newState = ((int)$targetRow['is_active'] === 1) ? 0 : 1;
            $db->prepare('UPDATE users SET is_active = ? WHERE id = ?')->execute([$newState, $targetId]);
            logActivity($adminId, $newState ? 'admin_activate_user' : 'admin_deactivate_user', 'users', $targetId);
            setFlash('success', 'Account status updated for ' . $targetRow['email'] . '.');
        }
        redirect(BASE_URL . '/admin/users.php');
    }

    if ($action === 'unlock_user') {
        $targetId = (int)($_POST['user_id'] ?? 0);
        $db->prepare('UPDATE users SET failed_login_count = 0, locked_until = NULL WHERE id = ?')->execute([$targetId]);
        logActivity($adminId, 'admin_unlock_user', 'users', $targetId);
        setFlash('success', "Cleared login lockout for user #{$targetId}.");
        redirect(BASE_URL . '/admin/users.php');
    }
}

// ── Filters & Query ──────────────────────────────────────────
$search     = trim($_GET['search'] ?? '');
$roleFilter = trim($_GET['role'] ?? '');
$statusFilter = trim($_GET['status'] ?? '');
$editUserId = isset($_GET['edit']) ? (int)$_GET['edit'] : 0;

$where  = [];
$params = [];

if ($search !== '') {
    $where[]  = '(u.first_name LIKE ? OR u.last_name LIKE ? OR u.email LIKE ? OR u.phone LIKE ?)';
    $like     = '%' . $search . '%';
    $params[] = $like;
    $params[] = $like;
    $params[] = $like;
    $params[] = $like;
}
if ($roleFilter !== '' && in_array($roleFilter, ALL_ROLES, true)) {
    $where[]  = 'u.role = ?';
    $params[] = $roleFilter;
}
if ($statusFilter === 'active') {
    $where[] = 'u.is_active = 1';
} elseif ($statusFilter === 'inactive') {
    $where[] = 'u.is_active = 0';
} elseif ($statusFilter === 'locked') {
    $where[] = 'u.locked_until IS NOT NULL AND u.locked_until > NOW()';
}

$sql = 'SELECT u.* FROM users u';
if (!empty($where)) {
    $sql .= ' WHERE ' . implode(' AND ', $where);
}
$sql .= ' ORDER BY u.id ASC';

$stmtUsers = $db->prepare($sql);
$stmtUsers->execute($params);
$users = $stmtUsers->fetchAll();

$editingUser = null;
if ($editUserId > 0) {
    $stmtEdit = $db->prepare('SELECT * FROM users WHERE id = ? LIMIT 1');
    $stmtEdit->execute([$editUserId]);
    $editingUser = $stmtEdit->fetch() ?: null;
}

$pageTitle      = 'User Management — ' . APP_NAME;
$pageHeading    = 'User Accounts & Role Access';
$pageSubheading = 'Manage Administrator, Lifeguard Staff, Guest, and Lifeguard Trainee accounts.';

include __DIR__ . '/../includes/admin_header.php';
?>

<div class="row g-4">
  <!-- Left Column: Filter + Accounts Table -->
  <div class="col-lg-8">
    <div class="kb-card p-3 mb-3">
      <form method="GET" action="<?= e(BASE_URL) ?>/admin/users.php" class="row g-2 align-items-end">
        <div class="col-sm-5">
          <label class="kb-label">Search Name, Email, or Phone</label>
          <input type="text" name="search" class="form-control kb-input" value="<?= e($search) ?>" placeholder="e.g. guest@email.com" />
        </div>
        <div class="col-sm-3">
          <label class="kb-label">Role</label>
          <select name="role" class="form-select kb-select">
            <option value="">All Roles</option>
            <?php foreach (ROLE_LABELS as $rKey => $rLabel): if ($rKey === ROLE_RESEARCHER) continue; ?>
              <option value="<?= e($rKey) ?>" <?= $roleFilter === $rKey ? 'selected' : '' ?>><?= e($rLabel) ?></option>
            <?php endforeach; ?>
          </select>
        </div>
        <div class="col-sm-2">
          <label class="kb-label">Status</label>
          <select name="status" class="form-select kb-select">
            <option value="">All</option>
            <option value="active" <?= $statusFilter === 'active' ? 'selected' : '' ?>>Active</option>
            <option value="inactive" <?= $statusFilter === 'inactive' ? 'selected' : '' ?>>Inactive</option>
            <option value="locked" <?= $statusFilter === 'locked' ? 'selected' : '' ?>>Locked</option>
          </select>
        </div>
        <div class="col-sm-2 d-flex gap-1">
          <button type="submit" class="kb-btn-primary w-100 justify-content-center py-2">Filter</button>
          <?php if ($search !== '' || $roleFilter !== '' || $statusFilter !== ''): ?>
            <a href="<?= e(BASE_URL) ?>/admin/users.php" class="kb-btn-outline py-2 px-2" title="Reset"><i class="bi bi-x-lg"></i></a>
          <?php endif; ?>
        </div>
      </form>
    </div>

    <div class="kb-card p-0 overflow-hidden">
      <div class="p-3 border-bottom d-flex justify-content-between align-items-center">
        <span class="fw-semibold small"><?= count($users) ?> Account(s) Found</span>
        <?php if ($editingUser): ?>
          <a href="<?= e(BASE_URL) ?>/admin/users.php" class="kb-btn-outline btn-sm py-1 px-2">
            <i class="bi bi-plus-lg"></i> Switch to New User Form
          </a>
        <?php endif; ?>
      </div>
      <div class="table-responsive">
        <table class="kb-table">
          <thead>
            <tr>
              <th>ID</th>
              <th>Account Holder</th>
              <th>Role</th>
              <th>Status</th>
              <th>Last Login</th>
              <th class="text-end">Actions</th>
            </tr>
          </thead>
          <tbody>
            <?php if (empty($users)): ?>
              <tr><td colspan="6" class="text-center py-4 text-muted">No user accounts match the selected filter.</td></tr>
            <?php else: ?>
              <?php foreach ($users as $u):
                $isLocked = !empty($u['locked_until']) && strtotime($u['locked_until']) > time();
              ?>
                <tr>
                  <td class="kb-tabular text-muted">#<?= (int)$u['id'] ?></td>
                  <td>
                    <div class="fw-semibold kb-text-navy"><?= e($u['first_name'] . ' ' . $u['last_name']) ?></div>
                    <div class="small text-muted"><?= e($u['email']) ?><?= !empty($u['phone']) ? ' · ' . e($u['phone']) : '' ?></div>
                  </td>
                  <td>
                    <span class="kb-badge kb-badge-info"><?= e(ROLE_LABELS[$u['role']] ?? $u['role']) ?></span>
                  </td>
                  <td>
                    <?php if ($isLocked): ?>
                      <span class="kb-badge kb-badge-danger">Locked</span>
                    <?php elseif ((int)$u['is_active'] === 1): ?>
                      <span class="kb-badge kb-badge-success">Active</span>
                    <?php else: ?>
                      <span class="kb-badge kb-badge-secondary">Deactivated</span>
                    <?php endif; ?>
                  </td>
                  <td class="small text-muted">
                    <?= !empty($u['last_login_at']) ? timeAgo($u['last_login_at']) : 'Never' ?>
                  </td>
                  <td class="text-end">
                    <div class="d-inline-flex gap-1">
                      <a href="<?= e(BASE_URL) ?>/admin/users.php?edit=<?= (int)$u['id'] ?>" class="kb-btn-outline btn-sm py-1 px-2" title="Edit User">
                        <i class="bi bi-pencil"></i>
                      </a>
                      <?php if ($isLocked): ?>
                        <form method="POST" action="<?= e(BASE_URL) ?>/admin/users.php" class="d-inline">
                          <?= csrfField() ?>
                          <input type="hidden" name="action" value="unlock_user" />
                          <input type="hidden" name="user_id" value="<?= (int)$u['id'] ?>" />
                          <button type="submit" class="btn btn-sm btn-warning py-1 px-2" title="Unlock Account">
                            <i class="bi bi-unlock"></i>
                          </button>
                        </form>
                      <?php endif; ?>
                      <?php if ((int)$u['id'] !== $adminId): ?>
                        <form method="POST" action="<?= e(BASE_URL) ?>/admin/users.php" class="d-inline">
                          <?= csrfField() ?>
                          <input type="hidden" name="action" value="toggle_active" />
                          <input type="hidden" name="user_id" value="<?= (int)$u['id'] ?>" />
                          <button type="submit" class="btn btn-sm <?= (int)$u['is_active'] === 1 ? 'btn-outline-danger' : 'btn-outline-success' ?> py-1 px-2"
                                  title="<?= (int)$u['is_active'] === 1 ? 'Deactivate Account' : 'Activate Account' ?>">
                            <i class="bi <?= (int)$u['is_active'] === 1 ? 'bi-person-slash' : 'bi-person-check' ?>"></i>
                          </button>
                        </form>
                      <?php endif; ?>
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

  <!-- Right Column: Create / Edit User Form -->
  <div class="col-lg-4">
    <div class="kb-card p-4">
      <span class="kb-eyebrow"><?= $editingUser ? 'Modify Account #' . (int)$editingUser['id'] : 'Provision Account' ?></span>
      <h2 class="h5 mb-3"><?= $editingUser ? 'Edit User Account' : 'Create New User' ?></h2>

      <form method="POST" action="<?= e(BASE_URL) ?>/admin/users.php">
        <?= csrfField() ?>
        <input type="hidden" name="action" value="<?= $editingUser ? 'update_user' : 'create_user' ?>" />
        <?php if ($editingUser): ?>
          <input type="hidden" name="user_id" value="<?= (int)$editingUser['id'] ?>" />
        <?php endif; ?>

        <div class="row g-2 mb-3">
          <div class="col-6">
            <label class="kb-label">First Name *</label>
            <input type="text" name="first_name" class="form-control kb-input" required value="<?= e($editingUser['first_name'] ?? '') ?>" />
          </div>
          <div class="col-6">
            <label class="kb-label">Last Name *</label>
            <input type="text" name="last_name" class="form-control kb-input" required value="<?= e($editingUser['last_name'] ?? '') ?>" />
          </div>
        </div>

        <div class="mb-3">
          <label class="kb-label">Email Address *</label>
          <input type="email" name="email" class="form-control kb-input" required value="<?= e($editingUser['email'] ?? '') ?>" />
        </div>

        <div class="mb-3">
          <label class="kb-label">Phone Number</label>
          <input type="text" name="phone" class="form-control kb-input" value="<?= e($editingUser['phone'] ?? '') ?>" placeholder="09XX-XXX-XXXX" />
        </div>

        <div class="mb-3">
          <label class="kb-label">System Role *</label>
          <select name="role" class="form-select kb-select" required>
            <?php foreach (ROLE_LABELS as $rKey => $rLabel): if ($rKey === ROLE_RESEARCHER && ($editingUser['role'] ?? '') !== ROLE_RESEARCHER) continue; ?>
              <option value="<?= e($rKey) ?>" <?= ($editingUser['role'] ?? ROLE_GUEST) === $rKey ? 'selected' : '' ?>>
                <?= e($rLabel) ?>
              </option>
            <?php endforeach; ?>
          </select>
        </div>

        <?php if ($editingUser): ?>
          <div class="mb-3">
            <label class="kb-label">Reset Password (Optional)</label>
            <input type="password" name="new_password" class="form-control kb-input" minlength="8" placeholder="Leave blank to keep existing password" />
          </div>
        <?php else: ?>
          <div class="mb-3">
            <label class="kb-label">Initial Password (min. 8 chars) *</label>
            <input type="password" name="password" class="form-control kb-input" minlength="8" required placeholder="At least 8 characters" />
          </div>
        <?php endif; ?>

        <div class="d-grid gap-2">
          <button type="submit" class="kb-btn-primary justify-content-center">
            <i class="bi <?= $editingUser ? 'bi-check2-circle' : 'bi-person-plus' ?>"></i>
            <?= $editingUser ? 'Save Account Changes' : 'Create User Account' ?>
          </button>
          <?php if ($editingUser): ?>
            <a href="<?= e(BASE_URL) ?>/admin/users.php" class="kb-btn-outline justify-content-center">Cancel Editing</a>
          <?php endif; ?>
        </div>
      </form>
    </div>
  </div>
</div>

<?php include __DIR__ . '/../includes/admin_footer.php'; ?>
