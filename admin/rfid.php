<?php
/**
 * ============================================================
 * KONEKTA BALSA — IoT RFID Pier Check-In Management
 * ============================================================
 * Native Lagoon Editorial console for registering ESP32 RFID
 * cards, optionally linking them to floating cottage stays,
 * monitoring live ESP32 connectivity and tap activity (PH time),
 * exporting CSV logs, and managing ESP32 setup credentials.
 * ============================================================
 */
require_once __DIR__ . '/../config/session.php';
require_once __DIR__ . '/../config/database.php';
require_once __DIR__ . '/../config/constants.php';
require_once __DIR__ . '/../includes/functions.php';
require_once __DIR__ . '/../includes/auth.php';
require_once __DIR__ . '/../includes/rfid_helper.php';

requireRole([ROLE_ADMIN, ROLE_STAFF]);

$db = db();
ensureRfidTables($db);

// Active upcoming/ongoing reservations for optional RFID card linking
$activeReservations = $db->query(
    "SELECT r.id, r.reference_code, r.check_in, r.check_out, r.status,
            u.first_name, u.last_name, c.name AS cottage_name
     FROM reservations r
     JOIN users u ON u.id = r.user_id
     JOIN cottages c ON c.id = r.cottage_id
     WHERE r.status IN ('confirmed', 'checked_in', 'pending')
     ORDER BY r.check_in ASC, r.id DESC
     LIMIT 60"
)->fetchAll();

$deviceApiKey = getRfidDeviceApiKey();
$maskedApiKey = strlen($deviceApiKey) > 8
    ? substr($deviceApiKey, 0, 4) . str_repeat('•', max(8, strlen($deviceApiKey) - 8)) . substr($deviceApiKey, -4)
    : str_repeat('•', strlen($deviceApiKey));

$scheme = (!empty($_SERVER['HTTPS']) && $_SERVER['HTTPS'] !== 'off')
    || (($_SERVER['HTTP_X_FORWARDED_PROTO'] ?? '') === 'https')
    ? 'https'
    : 'http';
$host = $_SERVER['HTTP_HOST'] ?? 'konektabalsa.site';
$apiBaseUrl = $scheme . '://' . $host . BASE_URL . '/api';

$pageTitle      = 'RFID Pier Check-In — ' . APP_NAME;
$pageHeading    = 'IoT RFID Pier Check-In';
$pageSubheading = 'Register ESP32 RFID guest passes, link floating cottage stays, and monitor live pier taps in Philippine time.';

include __DIR__ . '/../includes/admin_header.php';
?>

<style>
  .rfid-dot {
    display: inline-block;
    width: 9px;
    height: 9px;
    border-radius: 50%;
    vertical-align: middle;
  }
  .rfid-dot-online {
    background-color: #198754;
    box-shadow: 0 0 0 0 rgba(25, 135, 84, 0.55);
    animation: rfidPulse 1.8s infinite;
  }
  .rfid-dot-offline {
    background-color: #adb5bd;
  }
  @keyframes rfidPulse {
    0%   { box-shadow: 0 0 0 0 rgba(25, 135, 84, 0.55); }
    70%  { box-shadow: 0 0 0 7px rgba(25, 135, 84, 0); }
    100% { box-shadow: 0 0 0 0 rgba(25, 135, 84, 0); }
  }
  #rfidTapToast {
    position: fixed;
    top: 1.25rem;
    right: 1.25rem;
    z-index: 1080;
    min-width: 280px;
    max-width: 380px;
    box-shadow: 0 12px 30px rgba(10, 34, 57, 0.18);
    border-radius: 10px;
    transition: opacity 0.25s ease, transform 0.25s ease;
  }
  details.rfid-setup-details > summary {
    list-style: none;
    cursor: pointer;
  }
  details.rfid-setup-details > summary::-webkit-details-marker {
    display: none;
  }
  details.rfid-setup-details[open] .rfid-chevron {
    transform: rotate(180deg);
  }
  .rfid-chevron {
    transition: transform 0.2s ease;
  }
</style>

<!-- Live Tap Toast Notification -->
<div id="rfidTapToast" class="d-none p-3 border bg-white" role="alert" aria-live="polite">
  <div class="d-flex align-items-start gap-2">
    <div id="rfidToastIcon" class="fs-5 lh-1 mt-1"></div>
    <div class="flex-grow-1">
      <div class="fw-bold small" id="rfidToastTitle">New RFID Tap</div>
      <div class="small text-muted" id="rfidToastBody"></div>
    </div>
    <button type="button" class="btn-close btn-sm" id="rfidToastClose" aria-label="Close"></button>
  </div>
</div>

<!-- Live ESP32 Device Status & Sound Bar -->
<div class="kb-card p-3 mb-4 d-flex flex-wrap justify-content-between align-items-center gap-3">
  <div class="d-flex align-items-center gap-2">
    <span id="rfidDeviceDot" class="rfid-dot rfid-dot-offline" aria-hidden="true"></span>
    <span class="fw-semibold small" id="rfidDeviceLabel">Checking ESP32 reader status&hellip;</span>
    <span class="small text-muted" id="rfidDeviceSub"></span>
  </div>
  <div class="d-flex align-items-center gap-3">
    <div class="form-check form-switch mb-0 small">
      <input class="form-check-input" type="checkbox" role="switch" id="rfidSoundToggle" checked />
      <label class="form-check-label text-muted" for="rfidSoundToggle">
        <i class="bi bi-volume-up me-1" aria-hidden="true"></i>Tap Chime
      </label>
    </div>
    <span class="badge bg-light text-dark border small" id="rfidLivePulse">
      <i class="bi bi-broadcast text-success me-1" aria-hidden="true"></i>Live 4s
    </span>
  </div>
</div>

<!-- KPI Row -->
<div class="row g-3 mb-4">
  <div class="col-md-3 col-6">
    <div class="kb-stat-box">
      <div class="kb-stat-label">Registered Active Cards</div>
      <div class="kb-stat-val kb-tabular text-primary" id="kpiCards">&mdash;</div>
    </div>
  </div>
  <div class="col-md-3 col-6">
    <div class="kb-stat-box">
      <div class="kb-stat-label">Check-Ins Today</div>
      <div class="kb-stat-val kb-tabular text-success" id="kpiCheckinsToday">&mdash;</div>
    </div>
  </div>
  <div class="col-md-3 col-6">
    <div class="kb-stat-box">
      <div class="kb-stat-label">Cards Returned Today</div>
      <div class="kb-stat-val kb-tabular" id="kpiReturnsToday">&mdash;</div>
    </div>
  </div>
  <div class="col-md-3 col-6">
    <div class="kb-stat-box">
      <div class="kb-stat-label">Waiting to Register</div>
      <div class="kb-stat-val kb-tabular text-warning" id="kpiWaiting">&mdash;</div>
    </div>
  </div>
</div>

<div id="rfidStatusBanner" class="alert d-none py-2 px-3 mb-3 small" role="status"></div>

<div class="row g-4">
  <!-- Left Column: Register Card + Waiting Queue + Collapsible ESP32 Setup -->
  <div class="col-lg-5">
    <!-- Register New Card -->
    <div class="kb-card p-4 mb-4">
      <div class="kb-eyebrow mb-1"><i class="bi bi-upc-scan me-1" aria-hidden="true"></i>Card Issuance</div>
      <h2 class="h5 mb-1">Register RFID Card</h2>
      <p class="small text-muted mb-3">
        Type the card UID manually, or tap an unregistered card on the ESP32 reader to register it in one click below.
      </p>

      <form id="rfidAddForm" autocomplete="off">
        <div class="mb-3">
          <label for="rfidNewUid" class="kb-label">Card UID (Hex, 8&ndash;20 chars) *</label>
          <input type="text" id="rfidNewUid" class="form-control kb-input text-uppercase font-monospace"
                 maxlength="20" placeholder="e.g. 04A1B2C3" required />
        </div>

        <div class="mb-3">
          <label for="rfidNewRes" class="kb-label">Link to Floating Cottage Reservation <span class="text-muted fw-normal">(optional)</span></label>
          <select id="rfidNewRes" class="form-select kb-select">
            <option value="">&mdash; Standalone Card (No Reservation Link) &mdash;</option>
            <?php foreach ($activeReservations as $res):
              $guestShort = trim((string)$res['first_name']);
            ?>
              <option value="<?= (int)$res['id'] ?>" data-guest="<?= e($guestShort) ?>">
                <?= e($res['reference_code']) ?> &middot; <?= e($res['first_name'] . ' ' . $res['last_name']) ?> (<?= e($res['cottage_name']) ?>)
              </option>
            <?php endforeach; ?>
          </select>
          <div class="form-text small">
            Linked cards automatically mark confirmed stays as <strong>Checked In</strong> on tap and <strong>Completed</strong> on return.
          </div>
        </div>

        <div class="mb-3">
          <label for="rfidNewName" class="kb-label">OLED Display Name <span class="text-muted fw-normal">(max 16 chars)</span></label>
          <input type="text" id="rfidNewName" class="form-control kb-input"
                 maxlength="16" placeholder="e.g. Ana / Balyena" />
        </div>

        <button type="submit" class="kb-btn-primary w-100 justify-content-center">
          <i class="bi bi-plus-circle me-1" aria-hidden="true"></i> Register Card to ESP32
        </button>
      </form>
    </div>

    <!-- Waiting to be Registered -->
    <div class="kb-card p-4 mb-4">
      <div class="d-flex justify-content-between align-items-center mb-2">
        <div>
          <div class="kb-eyebrow mb-0">Tap-to-Pair Queue</div>
          <h2 class="h6 mb-0">Waiting to be Registered</h2>
        </div>
      </div>
      <div id="rfidWaitingList" class="mt-3">
        <div class="text-muted small py-2">Loading live tap queue&hellip;</div>
      </div>
    </div>

    <!-- Collapsible & Masked ESP32 Hardware Setup Info -->
    <div class="kb-card p-3">
      <details class="rfid-setup-details">
        <summary class="d-flex justify-content-between align-items-center p-1">
          <div>
            <div class="kb-eyebrow mb-0"><i class="bi bi-cpu me-1" aria-hidden="true"></i>Hardware Integration</div>
            <div class="fw-semibold small">ESP32 Firmware Credentials (<code>main.cpp</code>)</div>
          </div>
          <i class="bi bi-chevron-down rfid-chevron text-muted" aria-hidden="true"></i>
        </summary>
        <div class="pt-3 mt-2 border-top">
          <p class="small text-muted mb-2">
            Use these constants in <code>main.cpp</code> to connect your ESP32 RC522 reader:
          </p>
          <pre class="p-3 bg-dark text-light rounded small mb-2 overflow-auto"><code id="rfidSnippetCode">#define API_BASE  "<?= e($apiBaseUrl) ?>"
#define API_KEY   "<?= e($maskedApiKey) ?>"</code></pre>
          <div class="d-flex flex-wrap gap-2 mb-2">
            <button type="button" id="rfidToggleKeyBtn" class="kb-btn-outline btn-sm py-1 px-2">
              <i class="bi bi-eye me-1" aria-hidden="true"></i>Show Key
            </button>
            <button type="button" id="rfidCopySnippetBtn" class="kb-btn-outline btn-sm py-1 px-2">
              <i class="bi bi-clipboard me-1" aria-hidden="true"></i>Copy Snippet
            </button>
          </div>
          <div class="small text-muted">
            <i class="bi bi-info-circle me-1" aria-hidden="true"></i>
            Polls <code>GET /api/cards</code> every 15s and posts taps to <code>POST /api/checkin</code>. Returned cards auto-unregister.
          </div>
        </div>
      </details>
    </div>
  </div>

  <!-- Right Column: Registered Cards + Filterable Live Activity Log -->
  <div class="col-lg-7">
    <!-- Registered Active Cards -->
    <div class="kb-card p-0 overflow-hidden mb-4">
      <div class="p-3 border-bottom d-flex justify-content-between align-items-center">
        <div>
          <span class="kb-eyebrow">Synced to ESP32</span>
          <h2 class="h6 mb-0">Registered Active Cards</h2>
        </div>
        <button type="button" id="rfidRefreshBtn" class="kb-btn-outline btn-sm py-1 px-2">
          <i class="bi bi-arrow-clockwise me-1" aria-hidden="true"></i>Refresh
        </button>
      </div>
      <div class="table-responsive">
        <table class="kb-table">
          <thead>
            <tr>
              <th>Display Name</th>
              <th>Card UID</th>
              <th>Linked Stay</th>
              <th class="text-end">Action</th>
            </tr>
          </thead>
          <tbody id="rfidCardsBody">
            <tr><td colspan="4" class="text-center py-4 text-muted">Loading registered cards&hellip;</td></tr>
          </tbody>
        </table>
      </div>
    </div>

    <!-- Recent Tap Activity with Search, Filter, Export CSV & Clear Log -->
    <div class="kb-card p-0 overflow-hidden">
      <div class="p-3 border-bottom">
        <div class="d-flex flex-wrap justify-content-between align-items-center gap-2 mb-3">
          <div>
            <span class="kb-eyebrow">Philippine Time (Asia/Manila)</span>
            <h2 class="h6 mb-0">Recent RFID Check-In Activity</h2>
          </div>
          <div class="d-flex flex-wrap gap-2">
            <button type="button" id="rfidExportCsvBtn" class="kb-btn-outline btn-sm py-1 px-2">
              <i class="bi bi-download me-1" aria-hidden="true"></i>Export CSV
            </button>
            <button type="button" id="rfidClearLogBtn" class="btn btn-sm btn-outline-danger py-1 px-2">
              <i class="bi bi-trash me-1" aria-hidden="true"></i>Clear Log
            </button>
          </div>
        </div>
        <div class="row g-2">
          <div class="col-sm-7">
            <input type="search" id="rfidLogSearch" class="form-control form-control-sm kb-input"
                   placeholder="Search guest, card UID, reservation, or device&hellip;" />
          </div>
          <div class="col-sm-5">
            <select id="rfidLogFilter" class="form-select form-select-sm kb-select" aria-label="Filter by event">
              <option value="all">All Events</option>
              <option value="check_in">Checked In</option>
              <option value="return">Returned</option>
              <option value="denied">Denied</option>
            </select>
          </div>
        </div>
      </div>
      <div class="table-responsive">
        <table class="kb-table">
          <thead>
            <tr>
              <th>Guest / Card</th>
              <th>Event</th>
              <th>Device</th>
              <th>Time (PH)</th>
            </tr>
          </thead>
          <tbody id="rfidActivityBody">
            <tr><td colspan="4" class="text-center py-4 text-muted">Loading recent activity&hellip;</td></tr>
          </tbody>
        </table>
      </div>
    </div>
  </div>
</div>

<script>
(function () {
  var BASE = <?= json_encode(BASE_URL) ?>;
  var CSRF = <?= json_encode(generateCSRFToken()) ?>;
  var API_BASE_RAW = <?= json_encode($apiBaseUrl) ?>;
  var API_KEY_RAW = <?= json_encode($deviceApiKey) ?>;
  var API_KEY_MASKED = <?= json_encode($maskedApiKey) ?>;

  var lastSnapshot = '';
  var lastSeenTapId = null;
  var initialLoadDone = false;
  var toastTimer = null;
  var currentCards = [];
  var currentRows = [];
  var keyRevealed = false;

  var statusBanner = document.getElementById('rfidStatusBanner');
  var waitingEl = document.getElementById('rfidWaitingList');
  var cardsBody = document.getElementById('rfidCardsBody');
  var actBody = document.getElementById('rfidActivityBody');
  var resSelect = document.getElementById('rfidNewRes');
  var nameInput = document.getElementById('rfidNewName');
  var searchInput = document.getElementById('rfidLogSearch');
  var filterSelect = document.getElementById('rfidLogFilter');
  var soundToggle = document.getElementById('rfidSoundToggle');

  // Restore sound preference
  try {
    var savedSound = localStorage.getItem('kb_rfid_sound');
    if (savedSound === 'off') soundToggle.checked = false;
  } catch (e) {}
  soundToggle.addEventListener('change', function () {
    try { localStorage.setItem('kb_rfid_sound', soundToggle.checked ? 'on' : 'off'); } catch (e) {}
  });

  // Auto-fill guest first name when selecting a reservation
  if (resSelect && nameInput) {
    resSelect.addEventListener('change', function () {
      var opt = resSelect.options[resSelect.selectedIndex];
      var guest = opt ? (opt.getAttribute('data-guest') || '') : '';
      if (guest && !nameInput.value.trim()) {
        nameInput.value = guest.slice(0, 16);
      }
    });
  }

  // Masked / Reveal & Copy ESP32 credentials
  var snippetCode = document.getElementById('rfidSnippetCode');
  var toggleKeyBtn = document.getElementById('rfidToggleKeyBtn');
  var copySnippetBtn = document.getElementById('rfidCopySnippetBtn');

  function updateSnippetText() {
    var keyVal = keyRevealed ? API_KEY_RAW : API_KEY_MASKED;
    snippetCode.textContent = '#define API_BASE  "' + API_BASE_RAW + '"\n#define API_KEY   "' + keyVal + '"';
    toggleKeyBtn.innerHTML = keyRevealed
      ? '<i class="bi bi-eye-slash me-1" aria-hidden="true"></i>Hide Key'
      : '<i class="bi bi-eye me-1" aria-hidden="true"></i>Show Key';
  }
  toggleKeyBtn.addEventListener('click', function () {
    keyRevealed = !keyRevealed;
    updateSnippetText();
  });
  copySnippetBtn.addEventListener('click', function () {
    var fullSnippet = '#define API_BASE  "' + API_BASE_RAW + '"\n#define API_KEY   "' + API_KEY_RAW + '"';
    if (navigator.clipboard && navigator.clipboard.writeText) {
      navigator.clipboard.writeText(fullSnippet).then(function () {
        showStatus('ESP32 credentials copied to clipboard.', false);
      });
    }
  });

  function showStatus(msg, isError) {
    if (!msg) {
      statusBanner.classList.add('d-none');
      return;
    }
    statusBanner.className = 'alert py-2 px-3 mb-3 small ' + (isError ? 'alert-danger' : 'alert-success');
    statusBanner.textContent = msg;
  }

  function esc(str) {
    var d = document.createElement('div');
    d.textContent = str == null ? '' : String(str);
    return d.innerHTML;
  }

  function eventBadge(ev) {
    if (ev === 'check_in') return '<span class="kb-badge kb-badge-success">Checked In</span>';
    if (ev === 'return') return '<span class="kb-badge kb-badge-info">Returned</span>';
    return '<span class="kb-badge kb-badge-danger">Denied</span>';
  }

  function playChime(eventType) {
    if (!soundToggle || !soundToggle.checked) return;
    try {
      var AudioCtx = window.AudioContext || window.webkitAudioContext;
      if (!AudioCtx) return;
      var ctx = new AudioCtx();
      var now = ctx.currentTime;
      var osc = ctx.createOscillator();
      var gain = ctx.createGain();
      osc.connect(gain);
      gain.connect(ctx.destination);
      osc.type = 'sine';
      if (eventType === 'denied') {
        osc.frequency.setValueAtTime(320, now);
        osc.frequency.setValueAtTime(240, now + 0.12);
      } else {
        osc.frequency.setValueAtTime(660, now);
        osc.frequency.setValueAtTime(880, now + 0.11);
      }
      gain.gain.setValueAtTime(0.08, now);
      gain.gain.exponentialRampToValueAtTime(0.001, now + 0.28);
      osc.start(now);
      osc.stop(now + 0.29);
    } catch (e) {}
  }

  var toastEl = document.getElementById('rfidTapToast');
  var toastIcon = document.getElementById('rfidToastIcon');
  var toastTitle = document.getElementById('rfidToastTitle');
  var toastBody = document.getElementById('rfidToastBody');
  document.getElementById('rfidToastClose').addEventListener('click', function () {
    toastEl.classList.add('d-none');
  });

  function showTapToast(row) {
    var title = 'RFID Tap Detected';
    var icon = '<i class="bi bi-check-circle-fill text-success"></i>';
    var borderClass = 'border-success';
    if (row.event === 'check_in') {
      title = 'Guest Checked In';
    } else if (row.event === 'return') {
      title = 'RFID Card Returned';
      icon = '<i class="bi bi-arrow-return-left text-info"></i>';
      borderClass = 'border-info';
    } else {
      title = 'Unregistered Card Denied';
      icon = '<i class="bi bi-exclamation-triangle-fill text-danger"></i>';
      borderClass = 'border-danger';
    }
    toastEl.className = 'p-3 border border-2 bg-white ' + borderClass;
    toastIcon.innerHTML = icon;
    toastTitle.textContent = title;
    var who = row.name ? (row.name + ' (' + row.uid + ')') : row.uid;
    var extra = row.reservation_code ? (' · ' + row.reservation_code) : '';
    toastBody.textContent = who + extra + ' — ' + (row.occurred_at_ph || '');
    playChime(row.event);
    clearTimeout(toastTimer);
    toastTimer = setTimeout(function () {
      toastEl.classList.add('d-none');
    }, 6000);
  }

  function renderDeviceStatus(status) {
    var dot = document.getElementById('rfidDeviceDot');
    var label = document.getElementById('rfidDeviceLabel');
    var sub = document.getElementById('rfidDeviceSub');
    if (!status || !status.last_seen_at) {
      dot.className = 'rfid-dot rfid-dot-offline';
      label.textContent = 'ESP32 Reader: Waiting for first sync';
      sub.textContent = '(Power on ESP32 and connect to Wi-Fi)';
      return;
    }
    var dev = status.device || 'esp32-1';
    if (status.online) {
      dot.className = 'rfid-dot rfid-dot-online';
      label.textContent = dev.toUpperCase() + ' Online';
      sub.textContent = '· synced ' + (status.seconds_ago <= 1 ? 'just now' : status.seconds_ago + 's ago');
    } else {
      dot.className = 'rfid-dot rfid-dot-offline';
      label.textContent = dev.toUpperCase() + ' Offline';
      sub.textContent = '· last seen ' + (status.last_seen_ph || '');
    }
  }

  function getFilteredRows() {
    var q = (searchInput.value || '').trim().toLowerCase();
    var ev = filterSelect.value || 'all';
    return currentRows.filter(function (r) {
      if (ev !== 'all' && r.event !== ev) return false;
      if (!q) return true;
      var hay = [r.name, r.uid, r.reservation_code, r.cottage_name, r.device, r.occurred_at_ph]
        .join(' ').toLowerCase();
      return hay.indexOf(q) !== -1;
    });
  }

  function renderActivityTable() {
    var filtered = getFilteredRows();
    if (!filtered.length) {
      actBody.innerHTML = '<tr><td colspan="4" class="text-center py-4 text-muted">' +
        (currentRows.length ? 'No tap records match your filter.' : 'No RFID tap activity recorded yet.') +
        '</td></tr>';
      return;
    }
    actBody.innerHTML = filtered.map(function (r) {
      var sub = r.name ? '<code>' + esc(r.uid) + '</code>' : '';
      if (r.reservation_code) {
        sub += (sub ? ' &middot; ' : '') + '<code>' + esc(r.reservation_code) + '</code>';
      }
      return '<tr>' +
        '<td>' +
          '<div class="fw-semibold">' + esc(r.name || r.uid) + '</div>' +
          (sub ? '<div class="small text-muted">' + sub + '</div>' : '') +
        '</td>' +
        '<td>' + eventBadge(r.event) + '</td>' +
        '<td class="small text-muted"><code>' + esc(r.device) + '</code></td>' +
        '<td class="small kb-tabular">' + esc(r.occurred_at_ph) + '</td>' +
      '</tr>';
    }).join('');
  }

  searchInput.addEventListener('input', renderActivityTable);
  filterSelect.addEventListener('change', renderActivityTable);

  // Export CSV of currently filtered activity log
  document.getElementById('rfidExportCsvBtn').addEventListener('click', function () {
    var rows = getFilteredRows();
    if (!rows.length) {
      showStatus('No activity rows to export.', true);
      return;
    }
    var headers = ['ID', 'Guest / Name', 'Card UID', 'Event', 'Reservation Code', 'Cottage', 'Device', 'Time (PH)'];
    function csvCell(v) {
      var s = v == null ? '' : String(v);
      return '"' + s.replace(/"/g, '""') + '"';
    }
    var lines = [headers.map(csvCell).join(',')];
    rows.forEach(function (r) {
      lines.push([
        r.id, r.name || '', r.uid, r.event, r.reservation_code || '', r.cottage_name || '', r.device, r.occurred_at_ph
      ].map(csvCell).join(','));
    });
    var blob = new Blob([lines.join('\r\n')], { type: 'text/csv;charset=utf-8;' });
    var url = URL.createObjectURL(blob);
    var a = document.createElement('a');
    var todayPh = new Intl.DateTimeFormat('en-CA', { timeZone: 'Asia/Manila' }).format(new Date());
    a.href = url;
    a.download = 'konekta-balsa-rfid-log-' + todayPh + '.csv';
    document.body.appendChild(a);
    a.click();
    document.body.removeChild(a);
    URL.revokeObjectURL(url);
  });

  // Clear Activity Log
  document.getElementById('rfidClearLogBtn').addEventListener('click', async function () {
    if (!confirm('Clear all RFID tap activity logs? Registered active cards will NOT be removed.')) return;
    try {
      var r = await fetch(BASE + '/api/checkins.php', {
        method: 'DELETE',
        headers: { 'X-CSRF-Token': CSRF }
      });
      var data = await r.json().catch(function () { return {}; });
      if (r.ok && data.ok) {
        showStatus('Cleared ' + (data.deleted || 0) + ' tap log record(s).', false);
        lastSnapshot = '';
        await loadData(true);
      } else {
        showStatus(data.error || 'Could not clear tap log.', true);
      }
    } catch (e) {
      showStatus('Network error while clearing log.', true);
    }
  });

  async function registerCard(uid, name, reservationId) {
    try {
      var r = await fetch(BASE + '/api/cards.php', {
        method: 'POST',
        headers: {
          'Content-Type': 'application/json',
          'X-CSRF-Token': CSRF
        },
        body: JSON.stringify({
          uid: uid,
          name: name,
          reservation_id: reservationId ? parseInt(reservationId, 10) : null
        })
      });
      var data = await r.json().catch(function () { return {}; });
      if (r.ok && data.ok) {
        showStatus('Registered card ' + (name ? name + ' (' + uid + ')' : uid) + '. The ESP32 will sync within 15 seconds.', false);
        lastSnapshot = '';
        await loadData(true);
        return true;
      }
      showStatus(data.error || 'Could not register card.', true);
    } catch (e) {
      showStatus('Network error while registering card.', true);
    }
    return false;
  }

  async function unregisterCard(uid) {
    if (!confirm('Unregister card ' + uid + '? Use this when a guest returns their RFID pass.')) return;
    try {
      var r = await fetch(BASE + '/api/cards.php?uid=' + encodeURIComponent(uid), {
        method: 'DELETE',
        headers: { 'X-CSRF-Token': CSRF }
      });
      var data = await r.json().catch(function () { return {}; });
      if (r.ok && data.ok) {
        showStatus('Card ' + uid + ' unregistered.', false);
        lastSnapshot = '';
        await loadData(true);
      } else {
        showStatus(data.error || 'Could not unregister card.', true);
      }
    } catch (e) {
      showStatus('Network error while unregistering card.', true);
    }
  }

  function render(cards, rows, deviceStatus) {
    currentCards = cards;
    currentRows = rows;

    renderDeviceStatus(deviceStatus);

    var regSet = new Set(cards.map(function (c) { return c.uid; }));

    // Compute today's KPIs (Asia/Manila date string)
    var todayPh = new Intl.DateTimeFormat('en-CA', { timeZone: 'Asia/Manila' }).format(new Date());
    var checkinsToday = 0;
    var returnsToday = 0;
    rows.forEach(function (r) {
      var rowDay = (r.occurred_at || '').slice(0, 10);
      if (rowDay === todayPh) {
        if (r.event === 'check_in') checkinsToday++;
        if (r.event === 'return') returnsToday++;
      }
    });

    // Waiting to be registered (denied taps not yet registered)
    var seen = new Set();
    var pending = [];
    rows.forEach(function (r) {
      if (r.event === 'denied' && !regSet.has(r.uid) && !seen.has(r.uid)) {
        seen.add(r.uid);
        pending.push(r);
      }
    });

    document.getElementById('kpiCards').textContent = cards.length;
    document.getElementById('kpiCheckinsToday').textContent = checkinsToday;
    document.getElementById('kpiReturnsToday').textContent = returnsToday;
    document.getElementById('kpiWaiting').textContent = pending.length;

    // Render waiting queue
    if (!pending.length) {
      waitingEl.innerHTML = '<div class="text-muted small py-2">No unregistered cards waiting. Tap a new card on the ESP32 to pair it here.</div>';
    } else {
      waitingEl.innerHTML = pending.map(function (p) {
        return '<div class="kb-inset p-3 mb-2">' +
          '<div class="d-flex justify-content-between align-items-center mb-2">' +
            '<code class="fw-bold">' + esc(p.uid) + '</code>' +
            '<span class="small text-muted">' + esc(p.occurred_at_ph) + '</span>' +
          '</div>' +
          '<div class="d-flex gap-2">' +
            '<input type="text" class="form-control form-control-sm kb-input rfid-wait-name" maxlength="16" placeholder="Guest / Cottage name" data-uid="' + esc(p.uid) + '" />' +
            '<button type="button" class="kb-btn-primary btn-sm py-1 px-3 rfid-wait-btn" data-uid="' + esc(p.uid) + '">Register</button>' +
          '</div>' +
        '</div>';
      }).join('');

      waitingEl.querySelectorAll('.rfid-wait-btn').forEach(function (btn) {
        btn.addEventListener('click', function () {
          var uid = btn.getAttribute('data-uid');
          var inp = waitingEl.querySelector('.rfid-wait-name[data-uid="' + uid + '"]');
          registerCard(uid, inp ? inp.value.trim() : '', null);
        });
      });
    }

    // Render active cards
    if (!cards.length) {
      cardsBody.innerHTML = '<tr><td colspan="4" class="text-center py-4 text-muted">No RFID cards registered yet.</td></tr>';
    } else {
      cardsBody.innerHTML = cards.map(function (c) {
        var stayInfo = c.reservation_code
          ? '<code>' + esc(c.reservation_code) + '</code><div class="small text-muted">' + esc(c.cottage_name || '') + '</div>'
          : '<span class="small text-muted">Standalone</span>';
        return '<tr>' +
          '<td class="fw-semibold">' + esc(c.name || '(no name)') + '</td>' +
          '<td><code>' + esc(c.uid) + '</code></td>' +
          '<td>' + stayInfo + '</td>' +
          '<td class="text-end">' +
            '<button type="button" class="btn btn-sm btn-outline-danger py-1 px-2 rfid-del-btn" data-uid="' + esc(c.uid) + '">Unregister</button>' +
          '</td>' +
        '</tr>';
      }).join('');

      cardsBody.querySelectorAll('.rfid-del-btn').forEach(function (btn) {
        btn.addEventListener('click', function () {
          unregisterCard(btn.getAttribute('data-uid'));
        });
      });
    }

    renderActivityTable();
  }

  async function loadData(force) {
    var active = document.activeElement;
    if (!force && active && (
      active.classList.contains('rfid-wait-name') ||
      active.id === 'rfidNewUid' ||
      active.id === 'rfidNewName'
    )) {
      return;
    }
    try {
      var res = await Promise.all([
        fetch(BASE + '/api/cards.php', { cache: 'no-store' }),
        fetch(BASE + '/api/checkins.php?meta=1', { cache: 'no-store' })
      ]);
      if (!res[0].ok || !res[1].ok) return;
      var cards = await res[0].json();
      var payload = await res[1].json();
      var rows = Array.isArray(payload) ? payload : (payload.rows || []);
      var deviceStatus = Array.isArray(payload) ? null : (payload.device_status || null);

      // Always refresh online/offline indicator even if tap rows didn't change
      renderDeviceStatus(deviceStatus);

      // Trigger live toast + chime when a brand-new tap arrives
      if (rows.length > 0) {
        var newestId = rows[0].id;
        if (initialLoadDone && lastSeenTapId !== null && newestId > lastSeenTapId) {
          showTapToast(rows[0]);
        }
        lastSeenTapId = newestId;
      }
      initialLoadDone = true;

      var snap = JSON.stringify([cards, rows]);
      if (!force && snap === lastSnapshot) return;
      lastSnapshot = snap;
      render(cards, rows, deviceStatus);
    } catch (e) {
      // Silent retry on next 4s poll
    }
  }

  document.getElementById('rfidAddForm').addEventListener('submit', async function (e) {
    e.preventDefault();
    var uid = document.getElementById('rfidNewUid').value.trim().toUpperCase();
    var name = nameInput.value.trim();
    var resId = resSelect.value;
    if (!/^[0-9A-F]{8,20}$/.test(uid)) {
      showStatus('Card UID must be 8 to 20 uppercase hexadecimal characters (0–9, A–F).', true);
      return;
    }
    if (await registerCard(uid, name, resId)) {
      document.getElementById('rfidNewUid').value = '';
      nameInput.value = '';
      resSelect.value = '';
    }
  });

  document.getElementById('rfidRefreshBtn').addEventListener('click', function () {
    loadData(true);
  });

  loadData(true);
  setInterval(function () { loadData(false); }, 4000);
})();
</script>

<?php include __DIR__ . '/../includes/admin_footer.php'; ?>
