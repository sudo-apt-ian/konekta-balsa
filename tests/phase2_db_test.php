<?php
/**
 * ============================================================
 * WAVERESERVE — Phase 2 Database & Domain Integrity Tests
 * ============================================================
 * Run from workspace root:
 *   d:\xampp\php\php.exe tests/phase2_db_test.php
 * ============================================================
 */

declare(strict_types=1);

require_once __DIR__ . '/../config/database.php';
require_once __DIR__ . '/../config/constants.php';
require_once __DIR__ . '/../includes/functions.php';

$passed = 0;
$failed = 0;

function assertTrue(bool $condition, string $label): void
{
    global $passed, $failed;
    if ($condition) {
        echo "  [PASS] {$label}\n";
        $passed++;
    } else {
        echo "  [FAIL] {$label}\n";
        $failed++;
    }
}

echo "============================================================\n";
echo "WAVERESERVE — Phase 2 Database Verification Suite\n";
echo "============================================================\n\n";

$db = db();

// ── Test 1: All 27 tables exist ──────────────────────────────
echo "1. Schema Completeness (27 Tables)\n";
$expectedTables = [
    'users', 'trainee_profiles', 'researcher_profiles', 'password_resets', 'login_attempts',
    'cottages', 'cottage_images', 'amenities', 'cottage_amenities', 'cottage_blackouts',
    'water_activities', 'reservations', 'reservation_activities', 'reservation_status_history',
    'training_programs', 'training_schedules', 'trainee_enrollments', 'enrollment_assessments', 'certificates',
    'research_reservations', 'research_documents', 'payments',
    'message_threads', 'messages', 'notifications', 'system_settings', 'activity_logs',
];

$stmtTables = $db->query('SHOW TABLES');
$existingTables = $stmtTables->fetchAll(PDO::FETCH_COLUMN);

assertTrue(count($existingTables) >= 27, 'At least 27 core tables exist in konekta_balsa_db (found ' . count($existingTables) . ')');
$missing = array_diff($expectedTables, $existingTables);
assertTrue(empty($missing), 'All 27 expected tables are present' . (empty($missing) ? '' : ' (missing: ' . implode(', ', $missing) . ')'));

// ── Test 2: All 5 Role Accounts & password_verify() ──────────
echo "\n2. Role Accounts & Bcrypt Password Verification\n";
$expectedLogins = [
    ['email' => 'admin@konekta.test',       'password' => 'Admin123!',    'role' => 'admin'],
    ['email' => 'staff@konekta.test',       'password' => 'Staff123!',    'role' => 'staff'],
    ['email' => 'client1@konekta.test',     'password' => 'Client123!',   'role' => 'guest'],
    ['email' => 'client2@konekta.test',     'password' => 'Client456!',   'role' => 'guest'],
    ['email' => 'trainee1@konekta.test',    'password' => 'Trainee123!',  'role' => 'trainee'],
    ['email' => 'trainee2@konekta.test',    'password' => 'Trainee456!',  'role' => 'trainee'],
    ['email' => 'researcher1@konekta.test', 'password' => 'Research123!', 'role' => 'researcher'],
    ['email' => 'researcher2@konekta.test', 'password' => 'Research456!', 'role' => 'researcher'],
];

$stmtUser = $db->prepare('SELECT id, role, password_hash, is_active FROM users WHERE email = ?');
foreach ($expectedLogins as $acc) {
    $stmtUser->execute([$acc['email']]);
    $u = $stmtUser->fetch();
    $ok = $u && $u['role'] === $acc['role'] && (int)$u['is_active'] === 1 && password_verify($acc['password'], $u['password_hash']);
    assertTrue($ok, "Account {$acc['email']} ({$acc['role']}) verifies with password_verify()");
}

// ── Test 3: Reservation Overlap & Adjacent Boundary Rules ────
echo "\n3. Cottage Overlap & Adjacent Date Boundary Rules\n";
// Seed reservation #1 is defined relative to CURDATE(), but a long-lived
// database keeps the dates from the original seed run. Re-anchor the fixture
// inside a transaction so the boundary maths is always deterministic.
$db->beginTransaction();
try {
    $in5  = (new DateTimeImmutable('+5 days'))->format('Y-m-d');
    $in6  = (new DateTimeImmutable('+6 days'))->format('Y-m-d');
    $in7  = (new DateTimeImmutable('+7 days'))->format('Y-m-d');
    $in9  = (new DateTimeImmutable('+9 days'))->format('Y-m-d');
    $in3  = (new DateTimeImmutable('+3 days'))->format('Y-m-d');

    $db->prepare("UPDATE reservations SET check_in = ?, check_out = ? WHERE id = 1")
       ->execute([$in5, $in7]);

    assertTrue(!isCottageAvailable(1, $in5, $in7), 'Exact same date range (CURDATE+5 to +7) on Cottage #1 is blocked');
    assertTrue(!isCottageAvailable(1, $in6, $in9), 'Partial overlap inside existing stay (CURDATE+6 to +9) on Cottage #1 is blocked');
    assertTrue(isCottageAvailable(1, $in5, $in7, 1), 'Excluding self (reservation #1) allows editing same dates');
    assertTrue(isCottageAvailable(1, $in7, $in9), 'Adjacent check-in on existing check-out day (CURDATE+7 to +9) is ALLOWED');
    assertTrue(isCottageAvailable(1, $in3, $in5), 'Adjacent check-out on existing check-in day (CURDATE+3 to +5) is ALLOWED');
    $db->rollBack();
} catch (Throwable $e) {
    $db->rollBack();
    assertTrue(false, 'Overlap boundary test threw unexpected error: ' . $e->getMessage());
}

// ── Test 4: Maintenance Blackout Enforcement ─────────────────
echo "\n4. Cottage Maintenance Blackout Enforcement\n";
// Re-anchor blackout #1 to CURDATE()+25..+28 for the same reason as Test 3.
$db->beginTransaction();
try {
    $bStart = (new DateTimeImmutable('+26 days'))->format('Y-m-d');
    $bEnd   = (new DateTimeImmutable('+27 days'))->format('Y-m-d');
    $bAfter = (new DateTimeImmutable('+28 days'))->format('Y-m-d');
    $bAfterEnd = (new DateTimeImmutable('+30 days'))->format('Y-m-d');
    $bFixtureStart = (new DateTimeImmutable('+25 days'))->format('Y-m-d');
    $bFixtureEnd   = (new DateTimeImmutable('+28 days'))->format('Y-m-d');

    $db->prepare("UPDATE cottage_blackouts SET start_date = ?, end_date = ? WHERE id = 1")
       ->execute([$bFixtureStart, $bFixtureEnd]);

    assertTrue(!isCottageAvailable(5, $bStart, $bEnd), 'Dates inside maintenance blackout on Cottage #5 are blocked');
    assertTrue(isCottageAvailable(5, $bAfter, $bAfterEnd), 'Dates starting on blackout end_date on Cottage #5 are ALLOWED');
    $db->rollBack();
} catch (Throwable $e) {
    $db->rollBack();
    assertTrue(false, 'Blackout test threw unexpected error: ' . $e->getMessage());
}

// ── Test 5: Stale Hold Expiration ────────────────────────────
echo "\n5. Stale Pending Reservation Hold Expiration\n";
$db->beginTransaction();
try {
    $staleIn  = (new DateTimeImmutable('+40 days'))->format('Y-m-d');
    $staleOut = (new DateTimeImmutable('+42 days'))->format('Y-m-d');
    $stmtIns = $db->prepare(
        "INSERT INTO reservations
            (reference_code, user_id, cottage_id, booking_type, check_in, check_out, guests_count,
             cottage_subtotal, total_amount, down_payment_required, balance, status, hold_expires_at)
         VALUES ('KB-TEST-STALE', 3, 3, 'overnight', ?, ?, 2, 6400, 6400, 3200, 6400, 'pending', DATE_SUB(NOW(), INTERVAL 2 HOUR))"
    );
    $stmtIns->execute([$staleIn, $staleOut]);
    $staleId = (int)$db->lastInsertId();

    $availAfterExpiry = isCottageAvailable(3, $staleIn, $staleOut);
    $stmtCheckStatus = $db->prepare('SELECT status FROM reservations WHERE id = ?');
    $stmtCheckStatus->execute([$staleId]);
    $newStatus = $stmtCheckStatus->fetchColumn();

    assertTrue($availAfterExpiry === true, 'isCottageAvailable() frees cottage when unpaid pending hold has expired');
    assertTrue($newStatus === 'cancelled', 'Expired hold status automatically transitions to cancelled');
    $db->rollBack();
} catch (Throwable $e) {
    $db->rollBack();
    assertTrue(false, 'Stale hold test threw unexpected error: ' . $e->getMessage());
}

// ── Test 6: Training Schedule Capacity Enforcement ───────────
echo "\n6. Lifeguard Training Capacity Enforcement\n";
$db->beginTransaction();
try {
    // Schedule #1 has capacity 12 and 2 enrolled in seed
    assertTrue(hasTrainingSlots(1) === true, 'Schedule #1 (2/12 enrolled) has available slots');

    // Temporarily set Schedule #1 capacity to 2 (equal to current live count)
    $db->exec('UPDATE training_schedules SET capacity = 2 WHERE id = 1');
    assertTrue(hasTrainingSlots(1) === false, 'Schedule #1 blocks enrollment when live count equals capacity (2/2)');

    // Completed schedule #3 must not accept enrollments
    assertTrue(hasTrainingSlots(3) === false, 'Completed Schedule #3 does not report available slots');
    $db->rollBack();
} catch (Throwable $e) {
    $db->rollBack();
    assertTrue(false, 'Training capacity test threw unexpected error: ' . $e->getMessage());
}

// ── Test 7: Verified-Only Payment Balance & Real Revenue ─────
echo "\n7. Payment Balance Synchronization & Demo Revenue Separation\n";
$db->beginTransaction();
try {
    // Reservation #2 has total_amount = 11800.00 and 1 pending payment of 5900.00
    $totalsPending = syncReservationPaymentTotals(2, $db);
    assertTrue($totalsPending['amount_paid'] === 0.0 && $totalsPending['balance'] === 11800.0 && $totalsPending['payment_status'] === 'unpaid',
        'Pending payment (₱5,900) does NOT reduce balance until verified');

    // Verify payment #2
    $db->exec("UPDATE payments SET status = 'verified', verified_by = 1, verified_at = NOW() WHERE id = 2");
    $totalsVerified = syncReservationPaymentTotals(2, $db);
    assertTrue($totalsVerified['amount_paid'] === 5900.0 && $totalsVerified['balance'] === 5900.0 && $totalsVerified['payment_status'] === 'partial',
        'Once payment #2 is verified, amount_paid = ₱5,900, balance = ₱5,900, payment_status = partial');

    // Check real revenue excludes demo payment #5 (₱3,900 is_demo = 1)
    $realRev = getRealVerifiedRevenue($db);
    // Verified non-demo payments now: #1 (4650) + #2 (5900) + #3 (6400) + #4 (12500) + #6 (9200) + #7 (3000) = 41650.00
    assertTrue(abs($realRev - 41650.00) < 0.01, "getRealVerifiedRevenue() sums verified non-demo payments (₱{$realRev}) and excludes demo payments");
    $db->rollBack();
} catch (Throwable $e) {
    $db->rollBack();
    assertTrue(false, 'Payment synchronization test threw unexpected error: ' . $e->getMessage());
}

// ── Test 8: Polymorphic Payments CHECK Constraint ────────────
echo "\n8. Database CHECK Constraints (Polymorphic Payments & Dates)\n";
$zeroTargetRejected = false;
try {
    $db->exec("INSERT INTO payments (reservation_id, enrollment_id, research_id, user_id, amount, payment_type, payment_method, status)
               VALUES (NULL, NULL, NULL, 3, 500.00, 'down_payment', 'cash', 'pending')");
} catch (PDOException $e) {
    $zeroTargetRejected = true;
}
assertTrue($zeroTargetRejected, 'CHECK constraint rejects payment row with 0 targets');

$multiTargetRejected = false;
try {
    $db->exec("INSERT INTO payments (reservation_id, enrollment_id, research_id, user_id, amount, payment_type, payment_method, status)
               VALUES (1, 1, NULL, 3, 500.00, 'down_payment', 'cash', 'pending')");
} catch (PDOException $e) {
    $multiTargetRejected = true;
}
assertTrue($multiTargetRejected, 'CHECK constraint rejects payment row with 2 targets (reservation_id + enrollment_id)');

echo "\n============================================================\n";
echo "Summary: {$passed} passed, {$failed} failed\n";
echo "============================================================\n";

exit($failed > 0 ? 1 : 0);
