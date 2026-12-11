<?php
/**
 * ============================================================
 * WAVERESERVE — Admin Guest Reviews & Rating Moderation
 * ============================================================
 * Allows Administrators to filter, approve/publish, hide, or
 * permanently delete guest testimonials displayed on index.php.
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

// ── Handle Moderation POST Actions (PRG 303) ─────────────────
if (($_SERVER['REQUEST_METHOD'] ?? 'GET') === 'POST') {
    requireCsrf();
    $action   = (string)($_POST['action'] ?? '');
    $reviewId = (int)($_POST['review_id'] ?? 0);

    if ($reviewId > 0) {
        try {
            if ($action === 'approve_review') {
                $stmt = $db->prepare('UPDATE guest_reviews SET is_approved = 1 WHERE id = ?');
                $stmt->execute([$reviewId]);
                logActivity($adminId, 'admin_approve_review', 'guest_reviews', $reviewId, null, ['is_approved' => 1]);
                setFlash('success', "Review #{$reviewId} is now published on the homepage.");
            } elseif ($action === 'hide_review') {
                $stmt = $db->prepare('UPDATE guest_reviews SET is_approved = 0 WHERE id = ?');
                $stmt->execute([$reviewId]);
                logActivity($adminId, 'admin_hide_review', 'guest_reviews', $reviewId, null, ['is_approved' => 0]);
                setFlash('warning', "Review #{$reviewId} has been hidden from the homepage.");
            } elseif ($action === 'delete_review') {
                $stmt = $db->prepare('DELETE FROM guest_reviews WHERE id = ?');
                $stmt->execute([$reviewId]);
                logActivity($adminId, 'admin_delete_review', 'guest_reviews', $reviewId);
                setFlash('success', "Review #{$reviewId} was permanently deleted.");
            }
        } catch (Throwable $e) {
            error_log('Admin review moderation failed: ' . $e->getMessage());
            setFlash('danger', 'Could not update the review. Make sure the guest_reviews table is imported.');
        }
    }

    $returnFilter = trim((string)($_POST['return_status'] ?? ''));
    $qs = $returnFilter !== '' ? ('?status=' . urlencode($returnFilter)) : '';
    header('Location: ' . BASE_URL . '/admin/reviews.php' . $qs, true, 303);
    exit;
}

// ── Query Filters & Stats ────────────────────────────────────
$statusFilter = trim((string)($_GET['status'] ?? ''));
$ratingFilter = (int)($_GET['rating'] ?? 0);
$search       = trim((string)($_GET['q'] ?? ''));

$tableMissing   = false;
$totalCount     = 0;
$publishedCount = 0;
$hiddenCount    = 0;
$fiveStarCount  = 0;
$avgRating      = 0.0;
$reviews        = [];

try {
    $stats = $db->query(
        'SELECT COUNT(*) AS total_cnt,
                SUM(CASE WHEN is_approved = 1 THEN 1 ELSE 0 END) AS pub_cnt,
                SUM(CASE WHEN is_approved = 0 THEN 1 ELSE 0 END) AS hid_cnt,
                SUM(CASE WHEN rating = 5 THEN 1 ELSE 0 END) AS five_cnt,
                COALESCE(AVG(CASE WHEN is_approved = 1 THEN rating END), 0) AS avg_pub
         FROM guest_reviews'
    )->fetch();

    $totalCount     = (int)($stats['total_cnt'] ?? 0);
    $publishedCount = (int)($stats['pub_cnt'] ?? 0);
    $hiddenCount    = (int)($stats['hid_cnt'] ?? 0);
    $fiveStarCount  = (int)($stats['five_cnt'] ?? 0);
    $avgRating      = round((float)($stats['avg_pub'] ?? 0), 1);

    $where  = [];
    $params = [];

    if ($statusFilter === 'published') {
        $where[] = 'r.is_approved = 1';
    } elseif ($statusFilter === 'hidden') {
        $where[] = 'r.is_approved = 0';
    }

    if ($ratingFilter >= 1 && $ratingFilter <= 5) {
        $where[]  = 'r.rating = ?';
        $params[] = $ratingFilter;
    } elseif ($ratingFilter === -3) {
        $where[] = 'r.rating <= 3';
    }

    if ($search !== '') {
        $where[]  = '(r.guest_name LIKE ? OR r.stay_label LIKE ? OR r.comment LIKE ?)';
        $like     = '%' . $search . '%';
        $params[] = $like;
        $params[] = $like;
        $params[] = $like;
    }

    $sql = 'SELECT r.*, c.name AS cottage_name, u.email AS user_email
            FROM guest_reviews r
            LEFT JOIN cottages c ON c.id = r.cottage_id
            LEFT JOIN users u ON u.id = r.user_id';
    if (!empty($where)) {
        $sql .= ' WHERE ' . implode(' AND ', $where);
    }
    $sql .= ' ORDER BY r.created_at DESC, r.id DESC';

    $stmtList = $db->prepare($sql);
    $stmtList->execute($params);
    $reviews = $stmtList->fetchAll();
} catch (Throwable $e) {
    $tableMissing = true;
}

$pageTitle      = 'Guest Reviews Moderation — ' . APP_NAME;
$pageHeading    = 'Guest Reviews & Star Ratings';
$pageSubheading = 'Moderate customer testimonials displayed on the homepage — approve, hide, or remove spam reviews.';

include __DIR__ . '/../includes/admin_header.php';
?>

<?php if ($tableMissing): ?>
  <div class="alert alert-warning mb-4" role="alert">
    <strong>Database update required:</strong> The <code>guest_reviews</code> table was not found. Import <code>database/migration_add_reviews.sql</code> in phpMyAdmin to enable guest review moderation.
  </div>
<?php endif; ?>

<!-- ═══════ KPI SUMMARY ROW ═══════ -->
<div class="row g-3 mb-4">
  <div class="col-xl-4">
    <div class="kb-stat-box kb-stat--hero h-100">
      <div class="kb-stat-head">
        <div class="kb-stat-label">Published Average Rating</div>
        <i class="bi bi-star-fill kb-stat-icon" aria-hidden="true"></i>
      </div>
      <div class="kb-stat-val kb-tabular">
        <?= $publishedCount > 0 ? number_format($avgRating, 1) : '—' ?><span class="kb-stat-fraction"> / 5.0</span>
      </div>
      <div class="kb-meta d-flex justify-content-between mt-2">
        <span>Live on homepage</span>
        <span><?= $publishedCount ?> published</span>
      </div>
    </div>
  </div>

  <div class="col-xl-8">
    <div class="row g-3 h-100">
      <div class="col-md-4 col-6">
        <div class="kb-stat-box">
          <div class="kb-stat-head">
            <div class="kb-stat-label">Total Reviews</div>
            <i class="bi bi-chat-quote kb-stat-icon" aria-hidden="true"></i>
          </div>
          <div class="kb-stat-val kb-tabular"><?= $totalCount ?></div>
          <div class="kb-meta mt-2">All submitted feedback</div>
        </div>
      </div>

      <div class="col-md-4 col-6">
        <div class="kb-stat-box<?= $hiddenCount === 0 ? ' is-quiet' : '' ?>">
          <div class="kb-stat-head">
            <div class="kb-stat-label">Pending / Hidden</div>
            <i class="bi bi-hourglass-split kb-stat-icon" aria-hidden="true"></i>
          </div>
          <div class="kb-stat-val kb-tabular"><?= $hiddenCount ?></div>
          <div class="kb-meta mt-2">Awaiting approval or hidden</div>
        </div>
      </div>

      <div class="col-md-4 col-12">
        <div class="kb-stat-box">
          <div class="kb-stat-head">
            <div class="kb-stat-label">5-Star Reviews</div>
            <i class="bi bi-award kb-stat-icon" aria-hidden="true"></i>
          </div>
          <div class="kb-stat-val kb-tabular"><?= $fiveStarCount ?></div>
          <div class="kb-meta mt-2">
            <?= $totalCount > 0 ? round(($fiveStarCount / $totalCount) * 100) . '% of all reviews' : 'No reviews yet' ?>
          </div>
        </div>
      </div>
    </div>
  </div>
</div>

<!-- ═══════ FILTER BAR ═══════ -->
<div class="kb-card p-3 mb-4">
  <form method="GET" action="<?= e(BASE_URL) ?>/admin/reviews.php" class="row g-2 align-items-end">
    <div class="col-sm-6 col-lg-4">
      <label for="rev-q" class="kb-label">Search reviews</label>
      <input type="search" id="rev-q" name="q" class="form-control kb-input"
             value="<?= e($search) ?>" placeholder="Guest name, cottage, or keyword..." />
    </div>
    <div class="col-6 col-lg-3">
      <label for="rev-status" class="kb-label">Visibility</label>
      <select id="rev-status" name="status" class="form-select kb-select">
        <option value="" <?= $statusFilter === '' ? 'selected' : '' ?>>All (<?= $totalCount ?>)</option>
        <option value="published" <?= $statusFilter === 'published' ? 'selected' : '' ?>>Published (<?= $publishedCount ?>)</option>
        <option value="hidden" <?= $statusFilter === 'hidden' ? 'selected' : '' ?>>Pending / Hidden (<?= $hiddenCount ?>)</option>
      </select>
    </div>
    <div class="col-6 col-lg-3">
      <label for="rev-rating" class="kb-label">Star Rating</label>
      <select id="rev-rating" name="rating" class="form-select kb-select">
        <option value="0" <?= $ratingFilter === 0 ? 'selected' : '' ?>>All Ratings</option>
        <option value="5" <?= $ratingFilter === 5 ? 'selected' : '' ?>>5 Stars</option>
        <option value="4" <?= $ratingFilter === 4 ? 'selected' : '' ?>>4 Stars</option>
        <option value="-3" <?= $ratingFilter === -3 ? 'selected' : '' ?>>3 Stars &amp; Below</option>
      </select>
    </div>
    <div class="col-12 col-lg-2 d-flex gap-2">
      <button type="submit" class="kb-btn-primary flex-grow-1 justify-content-center">Filter</button>
      <?php if ($statusFilter !== '' || $ratingFilter !== 0 || $search !== ''): ?>
        <a href="<?= e(BASE_URL) ?>/admin/reviews.php" class="kb-btn-outline" title="Clear filters">Reset</a>
      <?php endif; ?>
    </div>
  </form>
</div>

<!-- ═══════ REVIEWS MODERATION TABLE ═══════ -->
<div class="kb-card p-0 overflow-hidden">
  <div class="kb-panel-head">
    <div>
      <span class="kb-eyebrow">Testimonials Ledger</span>
      <h2 class="h6 mb-0">Guest Submissions (<?= count($reviews) ?>)</h2>
    </div>
    <a href="<?= e(BASE_URL) ?>/index.php#testimonials" target="_blank" rel="noopener" class="kb-btn-outline btn-sm py-1 px-2">
      View on Homepage <i class="bi bi-box-arrow-up-right ms-1" aria-hidden="true"></i>
    </a>
  </div>

  <div class="table-responsive">
    <table class="kb-table">
      <thead>
        <tr>
          <th scope="col">Guest &amp; Stay</th>
          <th scope="col">Rating</th>
          <th scope="col">Review Comment</th>
          <th scope="col">Status</th>
          <th scope="col">Submitted</th>
          <th scope="col" class="text-end">Moderation</th>
        </tr>
      </thead>
      <tbody>
        <?php if (empty($reviews)): ?>
          <tr>
            <td colspan="6">
              <div class="kb-empty">
                <span class="kb-empty-icon"><i class="bi bi-chat-heart" aria-hidden="true"></i></span>
                <div class="kb-empty-title">No reviews match this filter</div>
                <div class="kb-empty-hint">Customer reviews submitted from the homepage testimonials section appear here for moderation.</div>
              </div>
            </td>
          </tr>
        <?php else: ?>
          <?php foreach ($reviews as $rev):
            $rId       = (int)$rev['id'];
            $stars     = max(1, min(5, (int)$rev['rating']));
            $published = (int)$rev['is_approved'] === 1;
          ?>
            <tr>
              <td>
                <div class="fw-semibold kb-text-navy"><?= e((string)$rev['guest_name']) ?></div>
                <?php if (!empty($rev['stay_label'])): ?>
                  <div class="small text-muted"><?= e((string)$rev['stay_label']) ?></div>
                <?php endif; ?>
                <?php if (!empty($rev['user_email'])): ?>
                  <div class="small text-muted"><code><?= e((string)$rev['user_email']) ?></code></div>
                <?php endif; ?>
              </td>
              <td class="text-nowrap">
                <div class="kb-stars" aria-label="<?= $stars ?> out of 5 stars">
                  <?php for ($s = 1; $s <= 5; $s++): ?>
                    <i class="bi <?= $s <= $stars ? 'bi-star-fill is-filled' : 'bi-star' ?>" aria-hidden="true"></i>
                  <?php endfor; ?>
                </div>
                <div class="small text-muted kb-tabular mt-1"><?= $stars ?> / 5</div>
              </td>
              <td style="min-width:240px;max-width:420px;">
                <p class="mb-0 small kb-text-ink"><?= e((string)$rev['comment']) ?></p>
              </td>
              <td>
                <?php if ($published): ?>
                  <span class="kb-badge kb-badge-success">Published</span>
                <?php else: ?>
                  <span class="kb-badge kb-badge-secondary">Hidden</span>
                <?php endif; ?>
              </td>
              <td class="small text-muted text-nowrap kb-tabular">
                <?= formatDate((string)$rev['created_at'], 'M d, Y') ?>
              </td>
              <td class="text-end text-nowrap">
                <div class="d-inline-flex gap-1">
                  <?php if ($published): ?>
                    <form method="POST" action="<?= e(BASE_URL) ?>/admin/reviews.php" class="m-0">
                      <?= csrfField() ?>
                      <input type="hidden" name="action" value="hide_review" />
                      <input type="hidden" name="review_id" value="<?= $rId ?>" />
                      <input type="hidden" name="return_status" value="<?= e($statusFilter) ?>" />
                      <button type="submit" class="btn btn-sm btn-outline-secondary" title="Hide from homepage">
                        <i class="bi bi-eye-slash" aria-hidden="true"></i> Hide
                      </button>
                    </form>
                  <?php else: ?>
                    <form method="POST" action="<?= e(BASE_URL) ?>/admin/reviews.php" class="m-0">
                      <?= csrfField() ?>
                      <input type="hidden" name="action" value="approve_review" />
                      <input type="hidden" name="review_id" value="<?= $rId ?>" />
                      <input type="hidden" name="return_status" value="<?= e($statusFilter) ?>" />
                      <button type="submit" class="btn btn-sm btn-outline-success" title="Publish on homepage">
                        <i class="bi bi-check2-circle" aria-hidden="true"></i> Publish
                      </button>
                    </form>
                  <?php endif; ?>

                  <form method="POST" action="<?= e(BASE_URL) ?>/admin/reviews.php" class="m-0"
                        onsubmit="return confirm('Permanently delete this review from <?= e(addslashes((string)$rev['guest_name'])) ?>?');">
                    <?= csrfField() ?>
                    <input type="hidden" name="action" value="delete_review" />
                    <input type="hidden" name="review_id" value="<?= $rId ?>" />
                    <input type="hidden" name="return_status" value="<?= e($statusFilter) ?>" />
                    <button type="submit" class="btn btn-sm btn-outline-danger" title="Delete permanently">
                      <i class="bi bi-trash" aria-hidden="true"></i>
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

<?php include __DIR__ . '/../includes/admin_footer.php'; ?>
