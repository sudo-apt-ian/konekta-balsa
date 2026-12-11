<?php
/**
 * ============================================================
 * KONEKTA BALSA — My Research Reservations
 * ============================================================
 * Lists the logged-in user's marine research reservations,
 * displays admin review notes, allows uploading additional
 * supporting documents, and cancelling pending requests.
 * ============================================================
 */
require_once __DIR__ . '/../config/session.php';
require_once __DIR__ . '/../config/database.php';
require_once __DIR__ . '/../config/constants.php';
require_once __DIR__ . '/../includes/functions.php';
require_once __DIR__ . '/../includes/auth.php';

requireRole(ROLE_RESEARCHER);

$user = currentUser();
$uid  = (int)$user['id'];
$db   = db();

// Handle POST actions: cancel pending request OR upload extra document
if (($_SERVER['REQUEST_METHOD'] ?? 'GET') === 'POST') {
    if (!validateCSRFToken((string)($_POST['csrf_token'] ?? ''))) {
        setFlash('danger', 'Your form session expired. Please refresh and try again.');
        redirect(BASE_URL . '/researcher/projects.php');
    }

    $action     = (string)($_POST['action'] ?? '');
    $researchId = (int)($_POST['research_id'] ?? 0);

    $stmtOwn = $db->prepare('SELECT * FROM research_reservations WHERE id = ? AND user_id = ? LIMIT 1');
    $stmtOwn->execute([$researchId, $uid]);
    $project = $stmtOwn->fetch();

    if (!$project) {
        setFlash('danger', 'Research reservation not found.');
        redirect(BASE_URL . '/researcher/projects.php');
    }

    if ($action === 'cancel') {
        if ($project['status'] !== 'pending') {
            setFlash('warning', 'Only pending research reservations can be cancelled directly. Please message the admin for approved requests.');
        } else {
            $stmtCancel = $db->prepare("UPDATE research_reservations SET status = 'cancelled', updated_at = NOW() WHERE id = ? AND user_id = ?");
            $stmtCancel->execute([$researchId, $uid]);
            logActivity($uid, 'research_cancelled', 'research_reservations', $researchId, null, ['reference_code' => $project['reference_code'], 'status' => 'cancelled']);
            setFlash('success', 'Research reservation ' . $project['reference_code'] . ' has been cancelled.');
        }
        redirect(BASE_URL . '/researcher/projects.php');
    }

    if ($action === 'upload_doc') {
        if (in_array($project['status'], ['cancelled', 'rejected'], true)) {
            setFlash('warning', 'Cannot upload documents to a cancelled or rejected request.');
            redirect(BASE_URL . '/researcher/projects.php');
        }

        $docType  = (string)($_POST['doc_type'] ?? 'other');
        $docTitle = trim((string)($_POST['doc_title'] ?? ''));
        $allowedDocTypes = ['proposal', 'endorsement_letter', 'ethics_clearance', 'school_id', 'final_output', 'other'];
        if (!in_array($docType, $allowedDocTypes, true)) {
            $docType = 'other';
        }

        if (empty($_FILES['document']['name'])) {
            setFlash('danger', 'Please choose a file to upload.');
            redirect(BASE_URL . '/researcher/projects.php');
        }

        $upload = handleUpload($_FILES['document'], UPLOADS_PATH . '/research', ALLOWED_DOC_EXT);
        if (!$upload['ok']) {
            setFlash('danger', 'Upload failed: ' . ($upload['error'] ?? 'Invalid file.'));
            redirect(BASE_URL . '/researcher/projects.php');
        }

        $finalTitle = $docTitle !== '' ? $docTitle : basename((string)$_FILES['document']['name']);
        $stmtDoc = $db->prepare(
            'INSERT INTO research_documents (research_id, doc_type, title, file_path, uploaded_by) VALUES (?, ?, ?, ?, ?)'
        );
        $stmtDoc->execute([$researchId, $docType, mb_substr($finalTitle, 0, 200), $upload['filename'], $uid]);
        logActivity($uid, 'research_doc_uploaded', 'research_reservations', $researchId, null, ['reference_code' => $project['reference_code'], 'doc_type' => $docType]);
        setFlash('success', 'Document uploaded to ' . $project['reference_code'] . '.');
        redirect(BASE_URL . '/researcher/projects.php');
    }
}

$stmtList = $db->prepare(
    "SELECT rr.*, c.name AS cottage_name
     FROM research_reservations rr
     LEFT JOIN cottages c ON c.id = rr.cottage_id
     WHERE rr.user_id = ?
     ORDER BY rr.created_at DESC"
);
$stmtList->execute([$uid]);
$projects = $stmtList->fetchAll();

$docsByResearch = [];
if (!empty($projects)) {
    $ids = array_map(static fn($p) => (int)$p['id'], $projects);
    $ph  = implode(',', array_fill(0, count($ids), '?'));
    $stmtDocs = $db->prepare("SELECT * FROM research_documents WHERE research_id IN ({$ph}) ORDER BY created_at DESC");
    $stmtDocs->execute($ids);
    while ($d = $stmtDocs->fetch()) {
        $docsByResearch[(int)$d['research_id']][] = $d;
    }
}

$docTypeLabels = [
    'proposal'           => 'Proposal',
    'endorsement_letter' => 'Endorsement Letter',
    'ethics_clearance'   => 'Ethics Clearance',
    'school_id'          => 'School / Faculty ID',
    'final_output'       => 'Final Output',
    'other'              => 'Document',
];

$pageTitle = 'My Research Reservations — ' . APP_NAME;
include __DIR__ . '/../includes/header.php';
?>

<section class="kb-page-header">
  <div class="container">
    <div class="d-flex flex-wrap justify-content-between align-items-end gap-3">
      <div>
        <span class="kb-eyebrow kb-eyebrow-sand">Marine Research Portal</span>
        <h1 class="display-6 mb-1">My Research Reservations</h1>
        <p class="mb-0">Track approval status, view admin notes, and manage your fieldwork documents.</p>
      </div>
      <div class="d-flex flex-wrap gap-2">
        <a href="<?= e(BASE_URL) ?>/researcher/new-project.php" class="kb-btn-sand">
          <i class="bi bi-calendar2-plus" aria-hidden="true"></i> Submit Research Reservation
        </a>
        <a href="<?= e(BASE_URL) ?>/public/research.php" class="btn btn-outline-light">
          Guidelines
        </a>
      </div>
    </div>
  </div>
</section>

<section class="kb-section">
  <div class="container">
    <?php if (empty($projects)): ?>
      <div class="kb-card">
        <div class="kb-empty">
          <span class="kb-empty-icon"><i class="bi bi-journal-richtext" aria-hidden="true"></i></span>
          <h2 class="kb-empty-title mb-1">No research reservations found</h2>
          <p class="kb-empty-hint mb-3">Submit your first marine research reservation to coordinate fieldwork dates and station access.</p>
          <a href="<?= e(BASE_URL) ?>/researcher/new-project.php" class="kb-btn-primary">
            <i class="bi bi-calendar2-plus" aria-hidden="true"></i> Submit Research Reservation
          </a>
        </div>
      </div>
    <?php else: ?>
      <div class="d-flex flex-column gap-4">
        <?php foreach ($projects as $proj):
            $pid  = (int)$proj['id'];
            $docs = $docsByResearch[$pid] ?? [];
            $canModify = !in_array($proj['status'], ['cancelled', 'rejected'], true);
        ?>
          <div class="kb-card p-4">
            <div class="d-flex flex-wrap justify-content-between align-items-start gap-2 mb-3">
              <div>
                <div class="d-flex flex-wrap align-items-center gap-2 mb-1">
                  <span class="kb-chip kb-num"><?= e($proj['reference_code']) ?></span>
                  <span class="kb-chip"><?= e(RESEARCH_TYPES[$proj['research_type']] ?? ucfirst((string)$proj['research_type'])) ?></span>
                  <?= statusBadge((string)$proj['status'], RESEARCH_STATUS_LABELS, RESEARCH_STATUS_COLORS) ?>
                </div>
                <h2 class="h4 mb-1"><?= e($proj['title']) ?></h2>
                <div class="small text-muted">
                  <?= e($proj['institution'] ?: 'Independent Researcher') ?>
                  <?php if (!empty($proj['adviser_name'])): ?>
                    &middot; Adviser: <?= e($proj['adviser_name']) ?>
                  <?php endif; ?>
                </div>
              </div>
              <div class="text-md-end kb-num">
                <div class="small text-muted">Access Fee</div>
                <strong class="fs-5 kb-text-navy"><?= formatPrice((float)$proj['fee']) ?></strong>
                <div class="small text-muted text-capitalize">Payment: <?= e($proj['payment_status']) ?></div>
              </div>
            </div>

            <div class="row g-3 small mb-3">
              <div class="col-sm-4">
                <div class="text-muted">Fieldwork Dates</div>
                <div class="fw-semibold kb-num"><?= e(formatDate($proj['start_date'])) ?> &ndash; <?= e(formatDate($proj['end_date'])) ?></div>
              </div>
              <div class="col-sm-4">
                <div class="text-muted">Team Size</div>
                <div class="fw-semibold"><?= (int)$proj['participants_count'] ?> researcher(s)</div>
              </div>
              <div class="col-sm-4">
                <div class="text-muted">Floating Base</div>
                <div class="fw-semibold"><?= e($proj['cottage_name'] ?: 'Shore / Boat Access Only') ?></div>
              </div>
            </div>

            <?php if (!empty($proj['description'])): ?>
              <div class="small text-muted mb-3"><?= nl2br(e($proj['description'])) ?></div>
            <?php endif; ?>

            <?php if (!empty($proj['admin_notes'])): ?>
              <div class="alert alert-info py-2 px-3 small mb-3">
                <strong><i class="bi bi-chat-left-text me-1"></i> Admin Notes:</strong>
                <?= nl2br(e($proj['admin_notes'])) ?>
              </div>
            <?php endif; ?>

            <!-- Supporting Documents -->
            <div class="border-top pt-3 mt-3">
              <div class="d-flex flex-wrap justify-content-between align-items-center gap-2 mb-2">
                <div class="small fw-semibold"><i class="bi bi-paperclip me-1"></i> Supporting Documents (<?= count($docs) ?>)</div>
                <?php if ($proj['status'] === 'pending'): ?>
                  <form method="POST" action="" class="m-0" onsubmit="return confirm('Cancel research reservation <?= e($proj['reference_code']) ?>?');">
                    <?= csrfField() ?>
                    <input type="hidden" name="action" value="cancel" />
                    <input type="hidden" name="research_id" value="<?= $pid ?>" />
                    <button type="submit" class="btn btn-outline-danger btn-sm">Cancel Request</button>
                  </form>
                <?php endif; ?>
              </div>

              <?php if (!empty($docs)): ?>
                <ul class="list-unstyled small mb-3 d-flex flex-wrap gap-2">
                  <?php foreach ($docs as $d): ?>
                    <li>
                      <a href="<?= e(UPLOADS_URL . '/research/' . rawurlencode($d['file_path'])) ?>" target="_blank" rel="noopener noreferrer"
                         class="btn btn-outline-secondary btn-sm">
                        <i class="bi bi-file-earmark-arrow-down me-1"></i>
                        <?= e($docTypeLabels[$d['doc_type']] ?? 'Document') ?>: <?= e($d['title']) ?>
                      </a>
                    </li>
                  <?php endforeach; ?>
                </ul>
              <?php endif; ?>

              <?php if ($canModify): ?>
                <form method="POST" action="" enctype="multipart/form-data" class="row g-2 align-items-end">
                  <?= csrfField() ?>
                  <input type="hidden" name="action" value="upload_doc" />
                  <input type="hidden" name="research_id" value="<?= $pid ?>" />
                  <div class="col-md-3">
                    <select class="form-select form-select-sm" name="doc_type">
                      <?php foreach ($docTypeLabels as $dk => $dl): ?>
                        <option value="<?= e($dk) ?>"><?= e($dl) ?></option>
                      <?php endforeach; ?>
                    </select>
                  </div>
                  <div class="col-md-3">
                    <input type="text" class="form-control form-control-sm" name="doc_title" placeholder="Document label (optional)" maxlength="200" />
                  </div>
                  <div class="col-md-4">
                    <input type="file" class="form-control form-control-sm" name="document" accept=".pdf,.doc,.docx,.jpg,.jpeg,.png" required />
                  </div>
                  <div class="col-md-2">
                    <button type="submit" class="btn btn-sm btn-outline-primary w-100">Upload</button>
                  </div>
                </form>
              <?php endif; ?>
            </div>
          </div>
        <?php endforeach; ?>
      </div>
    <?php endif; ?>
  </div>
</section>

<?php include __DIR__ . '/../includes/footer.php'; ?>
