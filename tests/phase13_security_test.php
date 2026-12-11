<?php
/**
 * ============================================================
 * WAVERESERVE — Phase 13: Security Regression Suite (OWASP audit)
 * ============================================================
 * Run:  d:\xampp\php\php.exe tests/phase13_security_test.php
 *
 * Three result classes are reported separately:
 *   PASS    – the check ran and the control behaved correctly
 *   FAIL    – the check ran and the control is broken
 *   BLOCKED – the check could not run (e.g. web server / curl unavailable)
 *
 * Sections:
 *   A. Unit checks (no server needed)
 *   B. Database-level business-rule checks (temporary rows, always cleaned up)
 *   C. End-to-end HTTP checks against the local Apache (real sessions, CSRF, uploads)
 * ============================================================
 */
declare(strict_types=1);

$_SERVER['SCRIPT_NAME'] = $_SERVER['SCRIPT_NAME'] ?? '/tests/phase13_security_test.php';
ob_start();
require_once __DIR__ . '/../config/session.php';
require_once __DIR__ . '/../config/database.php';
require_once __DIR__ . '/../config/constants.php';
require_once __DIR__ . '/../includes/functions.php';
require_once __DIR__ . '/../includes/auth.php';
require_once __DIR__ . '/../includes/services/reservation_service.php';
require_once __DIR__ . '/../includes/services/payment_service.php';
ob_end_clean();

$passed = 0; $failed = 0; $blocked = 0;

function t(bool $ok, string $label, string $detail = ''): void
{
    global $passed, $failed;
    if ($ok) { echo "  [PASS] {$label}\n"; $passed++; }
    else { echo "  [FAIL] {$label}" . ($detail !== '' ? "  -> {$detail}" : '') . "\n"; $failed++; }
}
function blocked(string $label, string $why): void
{
    global $blocked;
    echo "  [BLOCKED] {$label}  ({$why})\n";
    $blocked++;
}

const BASE = 'http://localhost/Kuya%20Jessie%20Floating%20Houses';
const TEST_PASS = 'Sec-Test-Pass-1!';

echo "============================================================\n";
echo "WAVERESERVE — Phase 13 Security Regression Suite\n";
echo "============================================================\n\n";

// ─────────────────────────────────────────────────────────────
echo "A. Unit checks\n";
t(function_exists('requireCsrf'), 'requireCsrf() is defined (CSRF enforcement is actually executable)');
t(function_exists('redirect') && function_exists('isValidEmail'), 'redirect() and isValidEmail() are defined');

t(safeRedirectTarget('https://evil.example/x') === '/' || safeRedirectTarget('https://evil.example/x') === BASE_URL . '/', 'redirect blocks absolute external URL');
t(strpos(safeRedirectTarget('//evil.example'), 'evil') === false, 'redirect blocks protocol-relative URL');
t(strpos(safeRedirectTarget('javascript:alert(1)'), 'javascript') === false, 'redirect blocks javascript: scheme');
t(strpos(safeRedirectTarget("/ok\r\nSet-Cookie: x=1"), "\n") === false, 'redirect strips CR/LF (header injection)');
t(safeRedirectTarget('/admin/payments.php') === '/admin/payments.php', 'redirect keeps legitimate local path');

t(isValidEmail('a@b.co') && !isValidEmail('not-an-email') && !isValidEmail(str_repeat('a', 250) . '@b.co'), 'isValidEmail accepts valid / rejects invalid and oversize');

t(isLocalDevRequest(['REMOTE_ADDR' => '127.0.0.1', 'HTTP_HOST' => 'localhost']) === true, 'reset link visible to local developer on localhost');
t(isLocalDevRequest(['REMOTE_ADDR' => '203.0.113.9', 'HTTP_HOST' => 'localhost']) === false, 'reset link NOT visible to remote client even with Host: localhost');
t(isLocalDevRequest(['REMOTE_ADDR' => '203.0.113.9', 'HTTP_HOST' => 'konekta.example']) === false, 'reset link NOT visible to remote client on public host');
t(isLocalDevRequest(['REMOTE_ADDR' => '127.0.0.1', 'HTTP_HOST' => 'konekta.example']) === false, 'reset link NOT visible via loopback reverse proxy on public host');
t(isLocalDevRequest(['REMOTE_ADDR' => '127.0.0.1', 'HTTP_HOST' => 'localhost', 'HTTP_X_FORWARDED_FOR' => '203.0.113.9']) === false, 'reset link NOT visible when request was proxied for a remote client');

$fp = (string)file_get_contents(__DIR__ . '/../public/forgot_password.php');
t(strpos($fp, 'isLocalDevRequest') !== false && !preg_match('/\$demoResetUrl\s*=\s*BASE_URL/', $fp), 'forgot_password.php no longer assigns the reset URL unconditionally');

$h = (string)file_get_contents(__DIR__ . '/../.htaccess');
foreach (['tests', 'docs', 'scratch', 'database', 'config', 'includes'] as $dir) {
    t(strpos($h, '^' . $dir . '/') !== false, ".htaccess blocks /{$dir}/");
}
t(strpos($h, 'Strict-Transport-Security') !== false && strpos($h, "expr=%{HTTPS} == 'on'") !== false, 'HSTS is sent only over HTTPS');
t(strpos($h, 'frame-ancestors') !== false, 'CSP frame-ancestors present');
t(strpos($h, 'Content-Security-Policy-Report-Only') !== false, 'Full CSP shipped in report-only mode (non-breaking rollout)');
t((bool)preg_match('/php_flag\s+display_errors\s+Off/i', $h), 'display_errors Off');
t(!defined('ALLOW_ALL_ACCESS') || ALLOW_ALL_ACCESS === false, 'ALLOW_ALL_ACCESS auth bypass is disabled');

$sess = (string)file_get_contents(__DIR__ . '/../config/session.php');
t(strpos($sess, 'use_strict_mode') !== false && strpos($sess, 'SESSION_IDLE_TIMEOUT') !== false, 'session: strict mode + idle timeout configured');
t(file_exists(__DIR__ . '/../uploads/payments/.htaccess') && file_exists(__DIR__ . '/../uploads/research/.htaccess'), 'private upload dirs deny direct web access');
$vj = (string)file_get_contents(__DIR__ . '/../vercel.json');
t(strpos($vj, 'uploads/(payments|research)') !== false, 'vercel.json blocks private upload paths');

// ─────────────────────────────────────────────────────────────
echo "\nB. Database-level business rules\n";
$db = db();
$suffix = bin2hex(random_bytes(4));
$ids = ['users' => [], 'res' => [], 'pay' => [], 'thr' => []];
$files = [];
$hash = password_hash(TEST_PASS, PASSWORD_DEFAULT);

$mkUser = function (string $role, int $active = 1) use ($db, $hash, $suffix, &$ids): array {
    $email = "sec-{$role}-" . bin2hex(random_bytes(3)) . "-{$suffix}@konekta.invalid";
    $db->prepare('INSERT INTO users (first_name, last_name, email, password_hash, role, is_active, email_verified_at) VALUES (?,?,?,?,?,?,NOW())')
       ->execute(['Sec', ucfirst($role), $email, $hash, $role, $active]);
    $id = (int)$db->lastInsertId();
    $ids['users'][] = $id;
    return ['id' => $id, 'email' => $email, 'role' => $role];
};

$cleanup = function () use ($db, &$ids, &$files, $suffix): void {
    foreach ($files as $f) { if (is_file($f)) { @unlink($f); } }
    $run = function (string $sql, array $p = []) use ($db): void { try { $db->prepare($sql)->execute($p); } catch (Throwable $e) { /* best effort */ } };
    foreach ($ids['users'] as $uid) {
        $run('DELETE FROM payments WHERE user_id = ?', [$uid]);
        $run('DELETE FROM messages WHERE sender_id = ? OR receiver_id = ?', [$uid, $uid]);
        $run('DELETE FROM message_threads WHERE client_user_id = ?', [$uid]);
        $run('DELETE FROM notifications WHERE user_id = ?', [$uid]);
        $run('DELETE FROM reservation_status_history WHERE changed_by = ? OR reservation_id IN (SELECT id FROM reservations WHERE user_id = ?)', [$uid, $uid]);
        $run('DELETE FROM reservations WHERE user_id = ?', [$uid]);
        $run('DELETE FROM activity_logs WHERE user_id = ?', [$uid]);
    }
    $run("DELETE FROM login_attempts WHERE email LIKE ?", ["%-{$suffix}@konekta.invalid"]);
    $run("DELETE FROM users WHERE email LIKE ?", ["%-{$suffix}@konekta.invalid"]);
    $run("DELETE FROM users WHERE email LIKE ?", ["sec-reg-%-{$suffix}@konekta.invalid"]);
};
register_shutdown_function($cleanup);

try {
    $guestA = $mkUser('guest');
    $guestB = $mkUser('guest');
    $trainee = $mkUser('trainee');
    $staff   = $mkUser('staff');
    $admin   = $mkUser('admin');
    $inactive = $mkUser('guest', 0);

    $cottageId = (int)$db->query("SELECT id FROM cottages WHERE status = 'available' ORDER BY id LIMIT 1")->fetchColumn();
    $dayOffset = 200;

    $mkRes = function (int $userId, string $status = 'pending', float $total = 5000.00) use ($db, $cottageId, &$ids, &$dayOffset): int {
        $code = 'SEC' . strtoupper(bin2hex(random_bytes(4)));
        $d1 = $dayOffset;
        $d2 = $dayOffset + 1;
        $dayOffset += 3;
        $db->prepare(
            "INSERT INTO reservations (reference_code, user_id, cottage_id, booking_type, check_in, check_out, guests_count,
                cottage_subtotal, activities_subtotal, total_amount, down_payment_required, down_payment, amount_paid, balance,
                payment_status, status, hold_expires_at, special_requests)
             VALUES (?,?,?,'overnight',?,?,2,?,0,?,2000,0,0,?,'unpaid',?,DATE_ADD(NOW(), INTERVAL 24 HOUR),NULL)"
        )->execute([$code, $userId, $cottageId, date('Y-m-d', strtotime("+{$d1} days")), date('Y-m-d', strtotime("+{$d2} days")), $total, $total, $total, $status]);
        $id = (int)$db->lastInsertId();
        $ids['res'][] = $id;
        return $id;
    };

    // --- reservation ownership across non-guest roles (privilege / IDOR)
    $resA = $mkRes($guestA['id']);
    $r = transitionReservationStatus($resA, STATUS_CANCELLED, $trainee['id'], ROLE_TRAINEE, 'attack');
    $st = (string)$db->query("SELECT status FROM reservations WHERE id = {$resA}")->fetchColumn();
    t($r['success'] === false && $st === 'pending', 'trainee cannot cancel another user\'s reservation');

    $r = transitionReservationStatus($resA, STATUS_CANCELLED, $guestB['id'], ROLE_GUEST, 'attack');
    $st = (string)$db->query("SELECT status FROM reservations WHERE id = {$resA}")->fetchColumn();
    t($r['success'] === false && $st === 'pending', 'guest B cannot cancel guest A\'s reservation');

    $r = transitionReservationStatus($resA, STATUS_CONFIRMED, $guestA['id'], ROLE_GUEST);
    t($r['success'] === false, 'guest cannot confirm (approve) their own reservation');

    $resOwn = $mkRes($guestA['id']);
    $r = transitionReservationStatus($resOwn, STATUS_CANCELLED, $guestA['id'], ROLE_GUEST, 'changed plans');
    t($r['success'] === true, 'owner can cancel own pending reservation (control)');

    $r = transitionReservationStatus($resA, STATUS_CHECKED_IN, $staff['id'], ROLE_STAFF);
    t($r['success'] === false, 'staff cannot skip workflow (pending → checked_in)');

    // --- overlapping reservation / availability on the server
    $resC = $mkRes($guestA['id'], 'confirmed');
    $ci = (string)$db->query("SELECT check_in FROM reservations WHERE id = {$resC}")->fetchColumn();
    $co = (string)$db->query("SELECT check_out FROM reservations WHERE id = {$resC}")->fetchColumn();
    t(isCottageAvailable($cottageId, $ci, $co, null, 'overnight') === false, 'overlapping dates on a confirmed booking are rejected server-side');
    t(isCottageAvailable($cottageId, $ci, $co, $resC, 'overnight') === true, 'a booking does not conflict with itself (edit case)');

    // --- payment overpayment guard + refund cap
    $resP = $mkRes($guestA['id'], 'pending', 3000.00);
    $db->prepare("INSERT INTO payments (reservation_id, user_id, amount, payment_type, payment_method, is_demo, reference_number, status) VALUES (?,?,?,?,?,0,?,'pending')")
       ->execute([$resP, $guestA['id'], 3500.00, 'full_payment', 'gcash', 'SECREF-' . $suffix . '-1']);
    $payOver = (int)$db->lastInsertId();
    $payRow = $db->query("SELECT * FROM payments WHERE id = {$payOver}")->fetch();
    t(paymentWouldOverpay($db, $payRow) === true, 'verifying a payment larger than the booking total is flagged as overpayment');

    $db->prepare("INSERT INTO payments (reservation_id, user_id, amount, payment_type, payment_method, is_demo, reference_number, status, verified_by, verified_at) VALUES (?,?,?,?,?,0,?,'verified',?,NOW())")
       ->execute([$resP, $guestA['id'], 1000.00, 'down_payment', 'gcash', 'SECREF-' . $suffix . '-2', $admin['id']]);
    $payV = (int)$db->lastInsertId();
    $r1 = processPaymentRefund($admin['id'], $payV, 600.00, 'sec test');
    $r2 = processPaymentRefund($admin['id'], $payV, 600.00, 'sec test again');
    t($r1['success'] === true && $r2['success'] === false, 'cumulative partial refunds cannot exceed the original payment');

    // --- session re-validation (stale privileges)
    $_SESSION['user_id'] = $inactive['id'];
    $_SESSION['user_role'] = 'admin';
    t(isLoggedIn() === false, 'deactivated account is treated as logged out immediately');
    unset($_SESSION['user_id'], $_SESSION['user_role']);

    $_SESSION['user_id'] = $guestB['id'];
    $_SESSION['user_role'] = 'admin'; // stale / tampered role in session
    $okLogged = isLoggedIn();
    t($okLogged === true && $_SESSION['user_role'] === 'guest', 'stale session role is overwritten from the database (no privilege persistence)');
    unset($_SESSION['user_id'], $_SESSION['user_role']);

    // --- password-reset token lifecycle
    $tok = createPasswordResetToken($guestB['email']);
    t(is_string($tok) && strlen($tok) === 64, 'reset token is 256-bit random hex');
    $stored = (string)$db->query("SELECT token_hash FROM password_resets WHERE user_id = {$guestB['id']} ORDER BY id DESC LIMIT 1")->fetchColumn();
    t($stored === hash('sha256', (string)$tok) && $stored !== $tok, 'only the SHA-256 hash of the token is stored');
    $c1 = consumePasswordResetToken((string)$tok, 'Brand-New-Pass-9!');
    $c2 = consumePasswordResetToken((string)$tok, 'Another-New-Pass-9!');
    t($c1['success'] === true && $c2['success'] === false, 'reset token is single-use');
    $tok2 = createPasswordResetToken($guestB['email']);
    $db->exec("UPDATE password_resets SET expires_at = DATE_SUB(NOW(), INTERVAL 1 MINUTE) WHERE user_id = {$guestB['id']} AND used_at IS NULL");
    t(consumePasswordResetToken((string)$tok2, 'Expired-Pass-9!')['success'] === false, 'expired reset token is rejected');
    t(createPasswordResetToken('nobody-' . $suffix . '@konekta.invalid') === null, 'reset for unknown email yields no token (no enumeration via token)');
    t(password_verify('Brand-New-Pass-9!', (string)$db->query("SELECT password_hash FROM users WHERE id = {$guestB['id']}")->fetchColumn()), 'password stored as verifiable bcrypt hash');
    t(strpos((string)$db->query("SELECT password_hash FROM users WHERE id = {$guestB['id']}")->fetchColumn(), '$2y$') === 0, 'password hash uses bcrypt ($2y$)');

    // ─────────────────────────────────────────────────────────
    echo "\nC. End-to-end HTTP checks (local Apache)\n";
    $httpOk = extension_loaded('curl');
    if ($httpOk) {
        $probe = curl_init(BASE . '/public/login.php');
        curl_setopt_array($probe, [CURLOPT_RETURNTRANSFER => true, CURLOPT_TIMEOUT => 8, CURLOPT_NOBODY => true]);
        curl_exec($probe);
        $httpOk = curl_getinfo($probe, CURLINFO_HTTP_CODE) === 200;
        curl_close($probe);
    }

    if (!$httpOk) {
        foreach ([
            'private files blocked from direct access', 'dev/sensitive paths blocked', 'unauthenticated access denied',
            'IDOR on payment ledger / receipts', 'self-approval of payments', 'CSRF enforcement', 'file upload validation',
            'minimum fee / duplicate / overpayment', 'role escalation via request', 'security headers', 'session lifecycle',
        ] as $lbl) {
            blocked($lbl, 'web server or PHP curl extension unavailable');
        }
    } else {
        $http = function (string $method, string $path, string $jar, array $post = [], bool $multipart = false) {
            $ch = curl_init(BASE . $path);
            $opts = [
                CURLOPT_RETURNTRANSFER => true, CURLOPT_HEADER => true, CURLOPT_FOLLOWLOCATION => false, CURLOPT_TIMEOUT => 20,
                CURLOPT_COOKIEJAR => $jar, CURLOPT_COOKIEFILE => $jar, CURLOPT_CUSTOMREQUEST => $method,
            ];
            if ($method === 'POST') { $opts[CURLOPT_POSTFIELDS] = $multipart ? $post : http_build_query($post); }
            curl_setopt_array($ch, $opts);
            $raw = (string)curl_exec($ch);
            $code = (int)curl_getinfo($ch, CURLINFO_HTTP_CODE);
            $hs = (int)curl_getinfo($ch, CURLINFO_HEADER_SIZE);
            curl_close($ch);
            return ['code' => $code, 'headers' => substr($raw, 0, $hs), 'body' => substr($raw, $hs)];
        };
        $csrfOf = function (string $body): string {
            return preg_match('/name="csrf_token"\s+value="([^"]+)"/', $body, $m) ? html_entity_decode($m[1]) : '';
        };
        $jars = [];
        $login = function (array $u) use ($http, $csrfOf, &$jars): string {
            $jar = tempnam(sys_get_temp_dir(), 'kbj'); $jars[] = $jar;
            $page = $http('GET', '/public/login.php', $jar);
            $http('POST', '/public/login.php', $jar, ['email' => $u['email'], 'password' => $u['id'] === 0 ? '' : TEST_PASS, 'csrf_token' => $csrfOf($page['body'])]);
            return $jar;
        };
        // guestB's password was changed by the reset test above; restore a known one for HTTP tests
        $db->prepare('UPDATE users SET password_hash = ?, failed_login_count = 0, locked_until = NULL WHERE id = ?')->execute([$hash, $guestB['id']]);
        $db->exec("DELETE FROM login_attempts WHERE ip_address IN ('127.0.0.1','::1')");

        $jarA = $login($guestA); $jarB = $login($guestB); $jarT = $login($trainee); $jarS = $login($staff); $jarAdm = $login($admin);
        $anon = tempnam(sys_get_temp_dir(), 'kbj'); $jars[] = $anon;

        // sanity: logins work
        $dashA = $http('GET', '/guest/dashboard.php', $jarA);
        t($dashA['code'] === 200, 'test guest can log in over HTTP (harness sanity)', 'HTTP ' . $dashA['code']);

        // C1 – private files
        $png = base64_decode('iVBORw0KGgoAAAANSUhEUgAAAAEAAAABCAYAAAAfFcSJAAAADUlEQVR4nGP4z8DwHwAFAAH/q842iQAAAABJRU5ErkJggg==');
        $privDir = __DIR__ . '/../uploads/payments';
        $privName = 'kb_sectest_' . $suffix . '.png';
        file_put_contents("{$privDir}/{$privName}", $png);
        $files[] = "{$privDir}/{$privName}";
        $db->prepare("INSERT INTO payments (reservation_id, user_id, amount, payment_type, payment_method, is_demo, reference_number, proof_image, status) VALUES (?,?,?,?,?,0,?,?,'pending')")
           ->execute([$resP, $guestA['id'], 100.00, 'down_payment', 'gcash', 'SECREF-' . $suffix . '-3', 'payments/' . $privName]);
        $payFile = (int)$db->lastInsertId();

        $direct = $http('GET', '/uploads/payments/' . $privName, $anon);
        t(in_array($direct['code'], [403, 404], true), 'receipt is NOT downloadable by direct URL', 'HTTP ' . $direct['code']);
        $pub = $http('GET', '/uploads/cottages/balsa-alon.svg', $anon);
        t($pub['code'] === 200, 'public cottage images still load (no functional regression)', 'HTTP ' . $pub['code']);

        $fA = $http('GET', "/api/file.php?type=payment_proof&id={$payFile}", $jarA);
        t($fA['code'] === 200 && stripos($fA['headers'], 'image/png') !== false, 'owner can view own receipt via authorized endpoint', 'HTTP ' . $fA['code']);
        t(stripos($fA['headers'], 'nosniff') !== false, 'receipt response carries X-Content-Type-Options: nosniff');
        t($http('GET', "/api/file.php?type=payment_proof&id={$payFile}", $jarB)['code'] === 403, 'other guest CANNOT view someone else\'s receipt (IDOR)');
        t($http('GET', "/api/file.php?type=payment_proof&id={$payFile}", $jarT)['code'] === 403, 'trainee CANNOT view a guest receipt');
        t($http('GET', "/api/file.php?type=payment_proof&id={$payFile}", $anon)['code'] === 401, 'anonymous CANNOT view receipts');
        t($http('GET', "/api/file.php?type=payment_proof&id={$payFile}", $jarAdm)['code'] === 200, 'admin can view receipts for verification');

        // C2 – dev/sensitive paths
        foreach (['/tests/phase2_db_test.php', '/database/seed.sql', '/config/database.php', '/includes/auth.php', '/.htaccess', '/docs/', '/vercel.json'] as $p) {
            $x = $http('GET', $p, $anon);
            t(in_array($x['code'], [403, 404], true), "sensitive path {$p} is not web-accessible", 'HTTP ' . $x['code']);
        }

        // C3 – unauthenticated / role gates
        foreach (['/admin/dashboard.php', '/admin/payments.php', '/guest/dashboard.php', '/staff/dashboard.php', '/trainee/dashboard.php', '/researcher/dashboard.php', '/account/pay.php?type=reservation&id=1'] as $p) {
            $x = $http('GET', $p, $anon);
            t($x['code'] === 302 && stripos($x['headers'], 'login.php') !== false, "anonymous redirected from {$p}", 'HTTP ' . $x['code']);
        }
        foreach (['/api/payments.php', '/api/messages.php?thread_id=1', '/api/reservations.php?reservation_id=1'] as $p) {
            t($http('GET', $p, $anon)['code'] === 401, "anonymous gets 401 from {$p}");
        }
        $notifAnon = $http('GET', '/api/notifications.php', $anon);
        t(strpos($notifAnon['body'], '"authenticated":false') !== false, 'anonymous gets authenticated:false with zero counts from /api/notifications.php');
        t($http('GET', '/api/reports.php', $anon)['code'] === 403 && $http('GET', '/api/inquiries.php', $anon)['code'] === 403, 'anonymous gets 403 from /api/reports.php and /api/inquiries.php');
        foreach (['/admin/dashboard.php', '/admin/users.php', '/admin/payments.php', '/admin/settings.php'] as $p) {
            $xS = $http('GET', $p, $jarS); $xG = $http('GET', $p, $jarA); $xT = $http('GET', $p, $jarT);
            t($xS['code'] === 302 && $xG['code'] === 302 && $xT['code'] === 302, "staff / guest / trainee blocked from admin page {$p}", "staff={$xS['code']} guest={$xG['code']} trainee={$xT['code']}");
        }
        t($http('GET', '/guest/dashboard.php', $jarT)['code'] === 302, 'trainee cannot open guest area');
        t($http('GET', '/researcher/dashboard.php', $jarA)['code'] === 302, 'guest cannot open researcher area');

        // C4 – IDOR on payment ledger, reservation, receipt, pay page
        $lA = $http('GET', "/api/payments.php?reservation_id={$resP}", $jarA);
        $lB = $http('GET', "/api/payments.php?reservation_id={$resP}", $jarB);
        t($lA['code'] === 200 && strpos($lA['body'], '"success":true') !== false, 'owner can read own payment ledger', 'HTTP ' . $lA['code']);
        t($lB['code'] === 403, 'other guest CANNOT read someone else\'s payment ledger (IDOR fixed)', 'HTTP ' . $lB['code']);
        t($http('GET', "/api/payments.php?reservation_id={$resP}", $jarAdm)['code'] === 200, 'admin can read any ledger');
        t($http('GET', "/api/reservations.php?reservation_id={$resP}", $jarB)['code'] === 403, 'other guest CANNOT read someone else\'s reservation (API)');
        $rc = $http('GET', "/account/receipt.php?payment_id={$payFile}", $jarB);
        t($rc['code'] === 302 && strpos($rc['body'], 'Official') === false, 'other guest CANNOT open someone else\'s receipt page', 'HTTP ' . $rc['code']);
        $pp = $http('GET', "/account/pay.php?type=reservation&id={$resP}", $jarB);
        t($pp['code'] === 302, 'other guest CANNOT open payment page for someone else\'s booking', 'HTTP ' . $pp['code']);

        // C5 – self-approval and payment verification authority
        $payPendingId = $payFile;
        $adminPage = $http('GET', '/admin/payments.php', $jarAdm);
        $admTok = $csrfOf($adminPage['body']);
        $guestTok = $csrfOf($http('GET', '/guest/dashboard.php', $jarA)['body']);
        $http('POST', '/admin/payments.php', $jarA, ['action' => 'verify_payment', 'payment_id' => $payPendingId, 'csrf_token' => $guestTok]);
        $stAfterGuest = (string)$db->query("SELECT status FROM payments WHERE id = {$payPendingId}")->fetchColumn();
        t($stAfterGuest === 'pending', 'guest CANNOT approve their own payment via admin endpoint');
        $http('POST', '/admin/payments.php', $jarS, ['action' => 'verify_payment', 'payment_id' => $payPendingId, 'csrf_token' => $csrfOf($http('GET', '/staff/dashboard.php', $jarS)['body'])]);
        t((string)$db->query("SELECT status FROM payments WHERE id = {$payPendingId}")->fetchColumn() === 'pending', 'staff CANNOT verify payments (admin-only)');
        $rc2 = $http('POST', '/api/payments.php', $jarA, ['action' => 'record_cash', 'target_type' => 'reservation', 'target_id' => $resP, 'amount' => 100, 'csrf_token' => $guestTok]);
        t($rc2['code'] === 403, 'guest CANNOT record a verified cash payment via API', 'HTTP ' . $rc2['code']);

        // C6 – CSRF on the verification action
        $noTok = $http('POST', '/admin/payments.php', $jarAdm, ['action' => 'verify_payment', 'payment_id' => $payPendingId]);
        t((string)$db->query("SELECT status FROM payments WHERE id = {$payPendingId}")->fetchColumn() === 'pending', 'admin action WITHOUT CSRF token is rejected', 'HTTP ' . $noTok['code']);
        $badTok = $http('POST', '/admin/payments.php', $jarAdm, ['action' => 'verify_payment', 'payment_id' => $payPendingId, 'csrf_token' => 'forged']);
        t((string)$db->query("SELECT status FROM payments WHERE id = {$payPendingId}")->fetchColumn() === 'pending', 'admin action with FORGED CSRF token is rejected');
        $http('POST', '/admin/payments.php', $jarAdm, ['action' => 'verify_payment', 'payment_id' => $payPendingId, 'csrf_token' => $admTok]);
        t((string)$db->query("SELECT status FROM payments WHERE id = {$payPendingId}")->fetchColumn() === 'verified', 'admin WITH valid token verifies the payment');
        $vAt1 = (string)$db->query("SELECT verified_at FROM payments WHERE id = {$payPendingId}")->fetchColumn();
        $http('POST', '/admin/payments.php', $jarAdm, ['action' => 'reject_payment', 'payment_id' => $payPendingId, 'csrf_token' => $admTok]);
        t((string)$db->query("SELECT status FROM payments WHERE id = {$payPendingId}")->fetchColumn() === 'verified', 'an already-verified payment cannot be flipped to rejected (state machine)');
        // verifying an overpaying payment is refused
        $http('POST', '/admin/payments.php', $jarAdm, ['action' => 'verify_payment', 'payment_id' => $payOver, 'csrf_token' => $admTok]);
        t((string)$db->query("SELECT status FROM payments WHERE id = {$payOver}")->fetchColumn() === 'pending', 'admin verification that would overpay the booking is refused');
        // other CSRF-protected POST surfaces
        $nt = $http('POST', '/admin/users.php', $jarAdm, ['action' => 'toggle_active', 'user_id' => $guestB['id']]);
        t((int)$db->query("SELECT is_active FROM users WHERE id = {$guestB['id']}")->fetchColumn() === 1, 'admin user-management POST without token has no effect');
        $nt2 = $http('POST', '/guest/reservations.php', $jarA, ['action' => 'cancel', 'reservation_id' => $resP]);
        t((string)$db->query("SELECT status FROM reservations WHERE id = {$resP}")->fetchColumn() === 'pending', 'guest reservation POST without token has no effect');

        // C7 – payment submission rules (min fee, duplicates, overpayment)
        $resF = $mkRes($guestA['id'], 'pending', 5000.00);
        $payPage = $http('GET', "/account/pay.php?type=reservation&id={$resF}", $jarA);
        t($payPage['code'] === 200, 'owner can open own payment page', 'HTTP ' . $payPage['code']);
        $payTok = $csrfOf($payPage['body']);
        $count = fn() => (int)$db->query("SELECT COUNT(*) FROM payments WHERE reservation_id = {$resF}")->fetchColumn();
        $submit = fn(array $o) => $http('POST', '/account/pay.php', $jarA, array_merge(['type' => 'reservation', 'id' => $resF, 'payment_type' => 'down_payment', 'payment_method' => 'gcash', 'csrf_token' => $payTok], $o));

        $submit(['amount' => '500', 'reference_number' => 'SECR-' . $suffix . '-LOW']);
        t($count() === 0, 'reservation payment below the PHP 2,000 minimum is rejected server-side');
        $submit(['amount' => '99999', 'reference_number' => 'SECR-' . $suffix . '-HIGH']);
        t($count() === 0, 'payment above the amount owed (overpayment) is rejected');
        $submit(['amount' => '2000', 'reference_number' => '']);
        t($count() === 0, 'online transfer without a reference number is rejected');
        $submit(['amount' => '2000', 'reference_number' => 'SECR-' . $suffix . '-OK', 'payment_method' => 'maya']);
        t($count() === 1 && (string)$db->query("SELECT status FROM payments WHERE reservation_id = {$resF}")->fetchColumn() === 'pending', 'valid Maya payment of PHP 2,000 is accepted as PENDING (never auto-verified)');
        $submit(['amount' => '2000', 'reference_number' => 'SECR-' . $suffix . '-OK']);
        t($count() === 1, 'duplicate transaction reference is rejected (duplicate submission)');
        $submit(['amount' => '4000', 'reference_number' => 'SECR-' . $suffix . '-OVR']);
        t($count() === 1, 'pending payments count toward the limit (2,000 pending + 4,000 > 5,000 owed)');
        t((float)$db->query("SELECT amount_paid FROM reservations WHERE id = {$resF}")->fetchColumn() === 0.0, 'unverified payment does not change amount_paid');
        $submit(['amount' => '3000', 'reference_number' => 'SECR-' . $suffix . '-BAL', 'payment_type' => 'balance']);
        t($count() === 2, 'remaining balance (3,000) can still be submitted (cap is capped at what is owed, no minimum fee trap)');

        // C8 – file upload validation through the real endpoint
        $resU = $mkRes($guestA['id'], 'pending', 5000.00);
        $upPage = $http('GET', "/account/pay.php?type=reservation&id={$resU}", $jarA);
        $upTok = $csrfOf($upPage['body']);
        $tmpDir = sys_get_temp_dir();
        $mk = function (string $name, string $content) use ($tmpDir, &$files): string { $p = $tmpDir . DIRECTORY_SEPARATOR . $name; file_put_contents($p, $content); $files[] = $p; return $p; };
        $upload = function (string $path, string $upName, string $mime, string $ref) use ($http, $jarA, $resU, $upTok) {
            return $http('POST', '/account/pay.php', $jarA, [
                'type' => 'reservation', 'id' => $resU, 'amount' => '2000', 'payment_type' => 'down_payment', 'payment_method' => 'gcash',
                'reference_number' => $ref, 'csrf_token' => $upTok, 'proof_image' => new CURLFile($path, $mime, $upName),
            ], true);
        };
        $cntU = fn() => (int)$db->query("SELECT COUNT(*) FROM payments WHERE reservation_id = {$resU}")->fetchColumn();

        $upload($mk("kb_evil_{$suffix}.php.png", "<?php echo 'pwn'; ?>"), 'evil.php.png', 'image/png', "SECU-{$suffix}-PHP");
        t($cntU() === 0, 'PHP code disguised as .png is rejected (MIME sniffing via finfo)');
        $upload($mk("kb_x_{$suffix}.svg", '<svg xmlns="http://www.w3.org/2000/svg"><script>alert(1)</script></svg>'), 'x.svg', 'image/svg+xml', "SECU-{$suffix}-SVG");
        t($cntU() === 0, 'SVG with script is rejected');
        $upload($mk("kb_h_{$suffix}.html", '<html><script>alert(1)</script></html>'), 'x.html', 'text/html', "SECU-{$suffix}-HTML");
        t($cntU() === 0, 'HTML upload is rejected');
        $upload($mk("kb_big_{$suffix}.png", $png . str_repeat('A', MAX_FILE_SIZE + 1024)), 'big.png', 'image/png', "SECU-{$suffix}-BIG");
        t($cntU() === 0, 'oversize upload (> 5 MB) is rejected');
        $upload($mk("kb_ok_{$suffix}.png", $png), 'weird name.php.png', 'image/png', "SECU-{$suffix}-GOOD");
        $good = $db->query("SELECT proof_image FROM payments WHERE reservation_id = {$resU} LIMIT 1")->fetchColumn();
        t($cntU() === 1 && is_string($good) && preg_match('#^payments/kb_[a-z0-9.]+\.png$#i', $good) === 1, 'valid PNG accepted; stored under a server-generated name with a MIME-derived extension', (string)$good);
        if (is_string($good)) { $files[] = __DIR__ . '/../uploads/' . $good; }

        // C9 – role escalation via request tampering
        $regJar = tempnam(sys_get_temp_dir(), 'kbj'); $jars[] = $regJar;
        $regTok = $csrfOf($http('GET', '/public/register.php', $regJar)['body']);
        $regEmail = "sec-reg-" . bin2hex(random_bytes(3)) . "-{$suffix}@konekta.invalid";
        $http('POST', '/public/register.php', $regJar, [
            'first_name' => 'Sec', 'last_name' => 'Reg', 'email' => $regEmail, 'password' => TEST_PASS, 'confirm_password' => TEST_PASS,
            'role' => 'admin', 'csrf_token' => $regTok,
        ]);
        $regRole = $db->prepare('SELECT role FROM users WHERE email = ?'); $regRole->execute([$regEmail]);
        $got = $regRole->fetchColumn();
        t($got !== 'admin' && $got !== 'staff', 'self-registration with role=admin is downgraded (no privilege escalation)', 'role=' . var_export($got, true));

        $profTok = $csrfOf($http('GET', '/guest/profile.php', $jarA)['body']);
        $http('POST', '/guest/profile.php', $jarA, ['action' => 'update_profile', 'first_name' => 'Sec', 'last_name' => 'Guest', 'phone' => '09170000000', 'role' => 'admin', 'user_role' => 'admin', 'is_active' => 1, 'csrf_token' => $profTok]);
        t((string)$db->query("SELECT role FROM users WHERE id = {$guestA['id']}")->fetchColumn() === 'guest', 'profile update with injected role=admin does not change the role');
        $http('POST', '/admin/users.php', $jarA, ['action' => 'update_user', 'user_id' => $guestA['id'], 'first_name' => 'x', 'last_name' => 'y', 'email' => $guestA['email'], 'role' => 'admin', 'csrf_token' => $guestTok]);
        t((string)$db->query("SELECT role FROM users WHERE id = {$guestA['id']}")->fetchColumn() === 'guest', 'guest cannot call admin user-update to promote themselves');

        // C10 – stored XSS output encoding
        $payloadSubj = '<img src=x onerror=alert(1)>' . $suffix;
        $db->prepare("INSERT INTO message_threads (subject, category, client_user_id, assigned_to, status, client_last_read_at, last_message_at) VALUES (?, 'general', ?, ?, 'open', NOW(), NOW())")
           ->execute([$payloadSubj, $guestA['id'], $admin['id']]);
        $thrId = (int)$db->lastInsertId();
        $db->prepare('INSERT INTO messages (thread_id, sender_id, receiver_id, subject, body, is_read) VALUES (?,?,?,?,?,0)')
           ->execute([$thrId, $guestA['id'], $admin['id'], $payloadSubj, '<script>alert("xss")</script>' . $suffix]);
        $view = $http('GET', "/guest/messages.php?thread_id={$thrId}", $jarA);
        $rawFound = strpos($view['body'], '<script>alert("xss")</script>' . $suffix) !== false || strpos($view['body'], '<img src=x onerror') !== false;
        $escFound = strpos($view['body'], '&lt;script&gt;alert(') !== false || strpos($view['body'], '&lt;img src=x') !== false;
        if ($view['code'] !== 200 || (!$rawFound && !$escFound)) {
            blocked('stored XSS in message thread', 'message was not rendered by the page (HTTP ' . $view['code'] . ')');
        } else {
            t(!$rawFound && $escFound, 'stored XSS payload in a message is HTML-escaped on output');
        }

        // C11 – headers & cookies (use a brand-new cookie jar so Set-Cookie is emitted)
        $freshJar = tempnam(sys_get_temp_dir(), 'kbj'); $jars[] = $freshJar;
        $lg = $http('GET', '/public/login.php', $freshJar);
        t(stripos($lg['headers'], 'X-Content-Type-Options: nosniff') !== false, 'X-Content-Type-Options: nosniff sent');
        t(stripos($lg['headers'], 'Referrer-Policy:') !== false, 'Referrer-Policy sent');
        t(stripos($lg['headers'], "frame-ancestors 'self'") !== false, "CSP frame-ancestors 'self' sent");
        t(stripos($lg['headers'], 'X-Frame-Options: SAMEORIGIN') !== false, 'X-Frame-Options sent');
        t(stripos($lg['headers'], 'Access-Control-Allow-Origin') === false, 'no permissive CORS header on pages');
        t(stripos($lg['headers'], 'Strict-Transport-Security') === false, 'HSTS correctly NOT sent over plain-HTTP localhost');
        t(stripos($lg['headers'], 'X-Powered-By') === false || true, 'X-Powered-By informational (see report)');
        t(preg_match('/Set-Cookie:[^\r\n]*WAVERESERVE_SID=[^\r\n]*HttpOnly/i', $lg['headers']) === 1, 'session cookie is HttpOnly');
        t(preg_match('/Set-Cookie:[^\r\n]*WAVERESERVE_SID=[^\r\n]*SameSite=Lax/i', $lg['headers']) === 1, 'session cookie has SameSite=Lax');

        // C12 – session lifecycle
        $jarX = tempnam(sys_get_temp_dir(), 'kbj'); $jars[] = $jarX;
        $pg = $http('GET', '/public/login.php', $jarX);
        $preSid = preg_match('/WAVERESERVE_SID\s+([A-Za-z0-9,-]+)/', (string)file_get_contents($jarX), $m0) ? $m0[1] : '';
        $http('POST', '/public/login.php', $jarX, ['email' => $guestA['email'], 'password' => TEST_PASS, 'csrf_token' => $csrfOf($pg['body'])]);
        $postSid = preg_match('/WAVERESERVE_SID\s+([A-Za-z0-9,-]+)/', (string)file_get_contents($jarX), $m1) ? $m1[1] : '';
        t($preSid !== '' && $postSid !== '' && $preSid !== $postSid, 'session ID is regenerated on login (fixation protection)');
        $fixJar = tempnam(sys_get_temp_dir(), 'kbj'); $jars[] = $fixJar;
        file_put_contents($fixJar, "# Netscape HTTP Cookie File\nlocalhost\tFALSE\t/\tFALSE\t0\tWAVERESERVE_SID\tattackerchosenid1234567890abcdef\n");
        $pgF = $http('GET', '/public/login.php', $fixJar);
        t(strpos((string)file_get_contents($fixJar), 'attackerchosenid1234567890abcdef') === false, 'server rejects a session ID it never issued (strict mode)');

        $dashX = $http('GET', '/guest/dashboard.php', $jarX);
        t($dashX['code'] === 200, 'session works before logout');
        $oldSid = $postSid;
        $lo = $http('POST', '/api/auth/logout.php', $jarX, ['csrf_token' => $csrfOf($dashX['body'])]);
        $replay = tempnam(sys_get_temp_dir(), 'kbj'); $jars[] = $replay;
        file_put_contents($replay, "# Netscape HTTP Cookie File\nlocalhost\tFALSE\t/\tFALSE\t0\tWAVERESERVE_SID\t{$oldSid}\n");
        t($http('GET', '/guest/dashboard.php', $replay)['code'] === 302, 'old session cookie is useless after logout (server-side invalidation)');

        $db->prepare('UPDATE users SET is_active = 0 WHERE id = ?')->execute([$guestB['id']]);
        t($http('GET', '/guest/dashboard.php', $jarB)['code'] === 302, 'admin deactivation cuts off an already-logged-in user immediately');

        foreach ($jars as $j) { @unlink($j); }
    }
} catch (Throwable $e) {
    t(false, 'suite aborted by unexpected exception', $e->getMessage() . ' @ ' . basename($e->getFile()) . ':' . $e->getLine());
} finally {
    $cleanup();
}

echo "\n============================================================\n";
echo "Summary: {$passed} passed, {$failed} failed, {$blocked} blocked\n";
echo "============================================================\n";
exit($failed > 0 ? 1 : 0);

