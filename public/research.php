<?php
/**
 * ============================================================
 * KONEKTA BALSA — Marine Research Reservation & Station Access
 * ============================================================
 * Public overview of marine & coastal research opportunities at
 * Kuya Jessie's Floating Houses, available floating platform
 * bases, fee guidelines, and direct reservation CTA.
 * ============================================================
 */
require_once __DIR__ . '/../config/session.php';
require_once __DIR__ . '/../config/database.php';
require_once __DIR__ . '/../config/constants.php';
require_once __DIR__ . '/../includes/functions.php';
require_once __DIR__ . '/../includes/auth.php';

$db = db();
$user = currentUser();
$role = $user['role'] ?? null;

$cottages = $db->query(
    "SELECT id, name, slug, capacity, location_spot, status
     FROM cottages
     WHERE status = 'available'
     ORDER BY sort_order ASC, id ASC"
)->fetchAll();

$researchFee = (float)getSetting('research_access_fee', '1500');
$approvedCount = 0;
try {
    $approvedCount = (int)$db->query(
        "SELECT COUNT(*) FROM research_reservations WHERE status IN ('approved','ongoing','completed')"
    )->fetchColumn();
} catch (Throwable $e) {
    $approvedCount = 0;
}

$isResearcher = isLoggedIn() && $role === ROLE_RESEARCHER;
$reserveHref = $isResearcher
    ? BASE_URL . '/researcher/new-project.php'
    : BASE_URL . '/public/register.php?role=researcher';

$portalHref = $isResearcher
    ? BASE_URL . '/researcher/projects.php'
    : BASE_URL . '/public/login.php?next=' . urlencode(BASE_URL . '/researcher/new-project.php');

$pageTitle = 'Marine Research Reservation — ' . APP_NAME;
$pageDescription = 'Reserve marine fieldwork and research station access at Kuya Jessie\'s Floating Houses in Calatagan, Batangas.';
require_once __DIR__ . '/../includes/header.php';
?>

<div class="container py-5">
  <!-- Header & Primary CTA -->
  <div class="d-flex flex-wrap justify-content-between align-items-end mb-4 gap-3">
    <div style="max-width: 720px;">
      <span class="kb-eyebrow"><i class="bi bi-journal-richtext me-1" aria-hidden="true"></i>Coastal &amp; Marine Fieldwork</span>
      <h1 class="h2 mb-2">Marine Research Station &amp; Fieldwork Reservations</h1>
      <p class="mb-0 kb-text-ink">
        Conduct thesis, dissertation, environmental sampling, or coastal field studies in the protected waters of
        Sitio Bulihan, Calatagan, Batangas — with optional floating balsa base access and local boatman coordination.
      </p>
    </div>
    <div class="d-flex flex-wrap gap-2">
      <?php if ($isResearcher): ?>
        <a href="<?= e(BASE_URL) ?>/researcher/new-project.php" class="kb-btn-primary">
          <i class="bi bi-calendar2-plus" aria-hidden="true"></i> Submit Research Reservation
        </a>
        <a href="<?= e(BASE_URL) ?>/researcher/dashboard.php" class="kb-btn-outline">
          <i class="bi bi-speedometer2" aria-hidden="true"></i> Researcher Portal
        </a>
      <?php else: ?>
        <a href="<?= e(BASE_URL) ?>/public/register.php?role=researcher" class="kb-btn-primary">
          <i class="bi bi-person-plus" aria-hidden="true"></i> Register as Researcher
        </a>
        <a href="<?= e($portalHref) ?>" class="kb-btn-outline">
          <i class="bi bi-box-arrow-in-right" aria-hidden="true"></i> Sign In to Research Portal
        </a>
      <?php endif; ?>
    </div>
  </div>

  <!-- Key Highlights Strip -->
  <div class="row g-3 mb-5">
    <div class="col-md-4">
      <div class="kb-card p-4 h-100">
        <span class="kb-chip mb-2"><i class="bi bi-water" aria-hidden="true"></i> Study Sites</span>
        <h2 class="h5 mb-2">Seagrass, Mangrove &amp; Reef Zones</h2>
        <p class="small text-muted mb-0">
          Direct shallow-water access to Labunusan Sandbar, seagrass meadows, mangrove corridors, and coastal reef habitats ideal for ecological surveys and water-quality sampling.
        </p>
      </div>
    </div>
    <div class="col-md-4">
      <div class="kb-card p-4 h-100">
        <span class="kb-chip mb-2"><i class="bi bi-house-door" aria-hidden="true"></i> Optional Base</span>
        <h2 class="h5 mb-2">Floating Balsa Field Platform</h2>
        <p class="small text-muted mb-0">
          Request an optional floating cottage as your shaded staging area for sample sorting, solar-powered equipment charging, and team briefings.
        </p>
      </div>
    </div>
        <div class="col-md-4">
          <div class="kb-card p-4 h-100">
            <span class="kb-chip mb-2"><i class="bi bi-shield-check" aria-hidden="true"></i> Simple Access</span>
            <h2 class="h5 mb-2">Standard Access Fee: <?= formatPrice($researchFee) ?></h2>
            <p class="small text-muted mb-0">
              Open to university students, faculty, NGOs, and independent researchers. Register a dedicated Researcher account to submit proposals and track approvals online.
            </p>
          </div>
        </div>
  </div>

  <!-- Research Types & Guidelines -->
  <div class="row g-4 mb-5">
    <div class="col-lg-7">
      <div class="kb-card p-4 h-100">
        <span class="kb-eyebrow">Supported Research Formats</span>
        <h2 class="h4 mb-3">What You Can Reserve For</h2>
        <div class="row g-3">
          <div class="col-sm-6">
            <div class="kb-inset p-3 h-100">
              <div class="fw-semibold mb-1"><i class="bi bi-mortarboard me-1 kb-text-navy"></i> Undergraduate &amp; Graduate Thesis</div>
              <div class="small text-muted">Multi-day marine biology, environmental science, tourism, or coastal management studies.</div>
            </div>
          </div>
          <div class="col-sm-6">
            <div class="kb-inset p-3 h-100">
              <div class="fw-semibold mb-1"><i class="bi bi-clipboard-data me-1 kb-text-navy"></i> Field Studies &amp; Surveys</div>
              <div class="small text-muted">Water quality testing, biodiversity transects, birdwatching counts, and socio-economic interviews.</div>
            </div>
          </div>
          <div class="col-sm-6">
            <div class="kb-inset p-3 h-100">
              <div class="fw-semibold mb-1"><i class="bi bi-book me-1 kb-text-navy"></i> Dissertation &amp; Institutional Projects</div>
              <div class="small text-muted">Extended or recurring seasonal monitoring with optional floating platform support.</div>
            </div>
          </div>
          <div class="col-sm-6">
            <div class="kb-inset p-3 h-100">
              <div class="fw-semibold mb-1"><i class="bi bi-file-earmark-arrow-up me-1 kb-text-navy"></i> Document Verification</div>
              <div class="small text-muted">Upload your research proposal, school endorsement letter, or ethics clearance directly with your request.</div>
            </div>
          </div>
        </div>
      </div>
    </div>

    <div class="col-lg-5">
      <div class="kb-card p-4 h-100 d-flex flex-column justify-content-between">
        <div>
          <span class="kb-eyebrow">Submission Checklist</span>
          <h2 class="h4 mb-3">How Research Reservation Works</h2>
          <ol class="small text-muted ps-3 mb-0 d-flex flex-column gap-2">
            <li><strong>Create or sign in to a Researcher account</strong> (dedicated portal separate from Guest and Lifeguard Trainee accounts).</li>
            <li><strong>Submit your study details</strong> — project title, institution, adviser info, target dates, team size, and optional floating cottage base.</li>
            <li><strong>Attach supporting documents</strong> (PDF, DOC/DOCX, or photo of your endorsement letter / proposal).</li>
            <li><strong>Admin review &amp; approval</strong> — receive an official reference code (<code>RES-...</code>) and notification once approved.</li>
          </ol>
        </div>

        <div class="pt-3 mt-4 border-top d-flex flex-wrap justify-content-between align-items-center gap-2">
          <div class="small text-muted">
            <?php if ($approvedCount > 0): ?>
              <strong><?= $approvedCount ?></strong> approved study<?= $approvedCount === 1 ? '' : 's' ?> hosted
            <?php else: ?>
              Fast online review by resort administration
            <?php endif; ?>
          </div>
          <a href="<?= e($reserveHref) ?>" class="kb-btn-primary btn-sm">
            Start Application &rarr;
          </a>
        </div>
      </div>
    </div>
  </div>

  <!-- Optional Floating Platform Bases -->
  <?php if (!empty($cottages)): ?>
  <div class="kb-card p-0 overflow-hidden">
    <div class="kb-panel-head">
      <div>
        <span class="kb-eyebrow">Optional Staging Platforms</span>
        <h2 class="h5 mb-0">Available Floating Houses for Research Base</h2>
      </div>
      <span class="small text-muted">Optional — select during submission if your team needs a floating base</span>
    </div>
    <div class="table-responsive">
      <table class="table kb-table mb-0 align-middle">
        <thead>
          <tr>
            <th>Floating House</th>
            <th>Docking Area</th>
            <th>Capacity</th>
            <th class="text-end">Action</th>
          </tr>
        </thead>
        <tbody>
          <?php foreach ($cottages as $c): ?>
            <tr>
              <td class="fw-semibold"><?= e($c['name']) ?></td>
              <td class="small text-muted"><?= e($c['location_spot'] ?: 'Labunusan Sandbar') ?></td>
              <td class="small">Up to <?= (int)$c['capacity'] ?> pax</td>
              <td class="text-end">
                <a href="<?= e($isResearcher ? BASE_URL . '/researcher/new-project.php?cottage_id=' . (int)$c['id'] : BASE_URL . '/public/register.php?role=researcher') ?>"
                   class="btn btn-outline-secondary btn-sm fw-semibold">
                  Request as Base
                </a>
              </td>
            </tr>
          <?php endforeach; ?>
        </tbody>
      </table>
    </div>
  </div>
  <?php endif; ?>
</div>

<?php require_once __DIR__ . '/../includes/footer.php'; ?>
