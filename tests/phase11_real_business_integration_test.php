<?php
/**
 * ============================================================
 * KUYA JESSIE'S FLOATING HOUSES — Real Business Integration Tests
 * ============================================================
 * Asserts all business requirements:
 * 1. Business Info & Settings (Calatagan address, phones, Google Maps URL)
 * 2. Payment Accounts (GCash, Maya, BDO, minimum ₱2,000 fee logic)
 * 3. 10 Homepage Sections Presence
 * 4. Floating Cottage Reservation Form & Guest Rules (children under 5)
 * 5. Floating Classroom Science Program & Educational Inquiries Module
 * 6. Admin Inquiries & Settings Management
 * ============================================================
 */

declare(strict_types=1);

require_once __DIR__ . '/../config/session.php';
require_once __DIR__ . '/../config/database.php';
require_once __DIR__ . '/../config/constants.php';
require_once __DIR__ . '/../includes/functions.php';
require_once __DIR__ . '/../includes/auth.php';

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
echo "KUYA JESSIE'S FLOATING HOUSES — Real Business Integration Suite\n";
echo "============================================================\n\n";

$db = db();

// ── Test 1: Official Business Information in system_settings ─
echo "1. Official Business Identity & Contact Settings\n";
$siteName       = getSetting('site_name');
$siteAddress    = getSetting('site_address');
$sitePhone      = getSetting('site_phone');
$sitePhoneSec   = getSetting('site_phone_secondary');
$googleMapsUrl  = getSetting('google_maps_url');

assertTrue($siteName === "Kuya Jessie's Floating Houses", "Business Name matches 'Kuya Jessie\'s Floating Houses' (got '{$siteName}')");
assertTrue(str_contains($siteAddress, 'Sitio Bulihan') && str_contains($siteAddress, 'Calatagan, Batangas'), "Address matches 'Sitio Bulihan, Brgy. Gulod, Calatagan, Batangas 4215, Philippines'");
assertTrue($sitePhone === '0949 323 3940', "Primary contact number is '0949 323 3940'");
assertTrue($sitePhoneSec === '0956 886 3232', "Secondary contact number is '0956 886 3232'");
assertTrue($googleMapsUrl === 'https://maps.app.goo.gl/chSz7puER567gU2k7', "Exact Google Maps link configured ('{$googleMapsUrl}')");

// ── Test 2: Official Payment Accounts & ₱2,000 Reservation Fee Logic
echo "\n2. Official Payment Accounts & Reservation Fee Policy\n";
$gcashName   = getSetting('gcash_account_name');
$gcashNo     = getSetting('gcash_account_number');
$mayaName    = getSetting('maya_account_name');
$mayaNo      = getSetting('maya_account_number');
$bdoName     = getSetting('bank_account_name');
$bdoNo       = getSetting('bank_account_number');
$minResFee   = (float)getSetting('min_reservation_fee', '2000.00');

assertTrue($gcashName === 'JESIDERIO D', "GCash recipient name is 'JESIDERIO D'");
assertTrue($gcashNo === '0949 323 3940', "GCash account number is '0949 323 3940'");
assertTrue($mayaName === 'Jesiderio Fronda Delos Reyes', "Maya account name is 'Jesiderio Fronda Delos Reyes'");
assertTrue($mayaNo === '0949 323 3940', "Maya account number is '0949 323 3940'");
assertTrue($bdoName === 'JESIDERIO FRONDA DELOS REYES', "BDO account name is 'JESIDERIO FRONDA DELOS REYES'");
assertTrue($bdoNo === '011820038414', "BDO account number is '011820038414'");
assertTrue($minResFee === 2000.00, "Minimum reservation fee setting is ₱2,000.00");

// Check calculation helper logic
$fee7600 = calculateReservationFee(7600.00);
$fee1500 = calculateReservationFee(1500.00);
$feeZero = calculateReservationFee(0.00);
assertTrue($fee7600 === 2000.00, "₱7,600 stay requires minimum ₱2,000.00 reservation fee (got {$fee7600})");
assertTrue($fee1500 === 1500.00, "₱1,500 day stay reservation fee is capped at ₱1,500.00 (got {$fee1500})");
assertTrue($feeZero === 0.00, "₱0.00 total yields ₱0.00 fee");

// ── Test 3: Live Floating Houses Retrieval (No Invented Names)
echo "\n3. Database Floating Cottages Fleet Retrieval\n";
$cottages = $db->query("SELECT id, name, capacity, base_price, status FROM cottages WHERE status = 'available' ORDER BY sort_order ASC")->fetchAll();
assertTrue(count($cottages) === 6, "Retrieved " . count($cottages) . " active floating houses from MySQL");
$hasBalyena  = false;
$hasBluestar = false;
foreach ($cottages as $c) {
    if (str_contains($c['name'], 'Balyena')) $hasBalyena = true;
    if (str_contains($c['name'], 'Bluestar')) $hasBluestar = true;
}
assertTrue($hasBalyena, "Includes Balyena from database");
assertTrue($hasBluestar, "Includes Bluestar from database");

// ── Test 4: Floating Classroom Science Program & Inquiries Module
echo "\n4. Floating Classroom Science Program & School Inquiry Module\n";
$tableCheck = $db->query("SHOW TABLES LIKE 'educational_inquiries'")->fetchColumn();
assertTrue($tableCheck === 'educational_inquiries', "Table 'educational_inquiries' exists in MySQL");

// Test inquiry creation
$testRef = 'EDU-TEST-' . substr(bin2hex(random_bytes(3)), 0, 6);
$stmtInq = $db->prepare(
    "INSERT INTO educational_inquiries
     (reference_code, school_name, contact_person, contact_number, email,
      participants_count, preferred_date, program_name, purpose_of_visit,
      additional_requirements, status)
     VALUES (?, ?, ?, ?, ?, ?, DATE_ADD(CURDATE(), INTERVAL 14 DAY), ?, ?, ?, 'new')"
);
$okInq = $stmtInq->execute([
    $testRef,
    'De La Salle Lipa - Science Dept',
    'Dr. Carlos Mendoza',
    '09171239988',
    'cmendoza@dlsl.edu.ph',
    60,
    'Watershed Science & Aquatic Communities',
    'Field ecology immersion and mangrove water sampling in Labunusan Mangrove Forest Park.',
    'Life vests for all participants and certified patroller guides.',
]);
assertTrue($okInq, "Educational inquiry inserted successfully with reference '{$testRef}'");

$insertedId = (int)$db->lastInsertId();
$fetchInq   = $db->query("SELECT * FROM educational_inquiries WHERE id = {$insertedId}")->fetch();
assertTrue($fetchInq && $fetchInq['school_name'] === 'De La Salle Lipa - Science Dept', "Inquiry retrieved correctly from MySQL");

// Update status to in_review
$updateOk = $db->prepare("UPDATE educational_inquiries SET status = 'in_review', admin_notes = 'Coordinating with Coach Marco' WHERE id = ?")->execute([$insertedId]);
assertTrue($updateOk, "Administrator can update inquiry status to 'in_review'");

// Test in-app messaging integration for inquiries (Requirement 6)
$stmtThr = $db->prepare(
    "INSERT INTO message_threads (subject, category, client_user_id, assigned_to, inquiry_id, status, staff_last_read_at, last_message_at)
     VALUES (?, 'general', 3, 1, ?, 'open', NOW(), NOW())"
);
$threadOk = $stmtThr->execute(["Floating Classroom Inquiry [{$testRef}] — De La Salle Lipa", $insertedId]);
assertTrue($threadOk, "Created message thread linked to educational inquiry (inquiry_id={$insertedId})");
$testThreadId = (int)$db->lastInsertId();

$msgOk = $db->prepare(
    "INSERT INTO messages (thread_id, sender_id, receiver_id, subject, body, is_read)
     VALUES (?, 1, 3, 'Re: Floating Classroom Inquiry', 'Welcome! We have reserved your preferred date for 60 students.', 0)"
)->execute([$testThreadId]);
assertTrue($msgOk, "Posted administrator response message to coordinator via messaging system");

$statusRespondedOk = $db->prepare("UPDATE educational_inquiries SET status = 'responded' WHERE id = ?")->execute([$insertedId]);
assertTrue($statusRespondedOk, "Inquiry status transitioned to 'responded'");

// Cleanup test inquiry & thread
$db->prepare("DELETE FROM messages WHERE thread_id = ?")->execute([$testThreadId]);
$db->prepare("DELETE FROM message_threads WHERE id = ?")->execute([$testThreadId]);
$db->prepare("DELETE FROM educational_inquiries WHERE id = ?")->execute([$insertedId]);

// ── Test 5: Page Content & 10 Sections Verification via CLI ───
echo "\n5. Rendering Public & Module Pages via CLI\n";
$phpBin = PHP_BINARY;

// A. index.php 10 Sections
$indexOutput = (string)shell_exec(sprintf('"%s" "%s/index.php" 2>&1', $phpBin, BASE_PATH));
assertTrue(!preg_match('/(Fatal error|Parse error|Warning:|Notice:|Deprecated:)/i', $indexOutput), "index.php executes cleanly with zero PHP errors");
assertTrue(str_contains($indexOutput, "Kuya Jessie's Floating Houses"), "Section 1: Hero contains 'Kuya Jessie\'s Floating Houses'");
assertTrue(str_contains($indexOutput, "Authentic Batangas Floating Hospitality"), "Section 2: About section present");
assertTrue(str_contains($indexOutput, "Official Mooring Fleet"), "Section 3: Floating Cottage Showcase present");
assertTrue(str_contains($indexOutput, "Guided Water Activities"), "Section 4: Water Activities present");
assertTrue(str_contains($indexOutput, "Floating Classroom Science Program"), "Section 5: Floating Classroom present");
assertTrue(str_contains($indexOutput, "Labunusan Mangrove Forest Park"), "Section 5 mentions Labunusan Mangrove Forest Park");
assertTrue(str_contains($indexOutput, "Reservation Process"), "Section 6: Reservation Process present");
assertTrue(str_contains($indexOutput, "Official Payment Methods"), "Section 7: Payment Methods present");
assertTrue(str_contains($indexOutput, "JESIDERIO D"), "Section 7 includes GCash recipient JESIDERIO D");
assertTrue(str_contains($indexOutput, "Find Us in Calatagan"), "Section 8: Location & Google Maps present");
assertTrue(str_contains($indexOutput, "https://maps.app.goo.gl/chSz7puER567gU2k7"), "Section 8 contains exact Google Maps link");
assertTrue(str_contains($indexOutput, "Contact Kuya Jessie's Team"), "Section 9: Contact Information present");
assertTrue(str_contains($indexOutput, "0949 323 3940") && str_contains($indexOutput, "0956 886 3232"), "Section 9 contains both contact phone numbers");
assertTrue(str_contains($indexOutput, "Kuya Jessie's Floating Houses. All rights reserved."), "Section 10: Footer present");

// B. public/contact.php
$contactOutput = (string)shell_exec(sprintf('"%s" "%s/public/contact.php" 2>&1', $phpBin, BASE_PATH));
assertTrue(!preg_match('/(Fatal error|Parse error|Warning:|Notice:|Deprecated:)/i', $contactOutput), "public/contact.php executes cleanly");
assertTrue(str_contains($contactOutput, 'Sitio Bulihan, Brgy. Gulod, Calatagan, Batangas'), "contact.php displays full business address");
assertTrue(str_contains($contactOutput, 'tel:09493233940') && str_contains($contactOutput, 'tel:09568863232'), "contact.php has clickable tel: links for both numbers");
assertTrue(str_contains($contactOutput, 'Get Directions'), "contact.php has prominent Get Directions button");

// C. public/floating-classroom.php
$fcOutput = (string)shell_exec(sprintf('"%s" "%s/public/floating-classroom.php" 2>&1', $phpBin, BASE_PATH));
assertTrue(!preg_match('/(Fatal error|Parse error|Warning:|Notice:|Deprecated:)/i', $fcOutput), "public/floating-classroom.php executes cleanly");
assertTrue(str_contains($fcOutput, 'Calatagan Reef Patrollers Volunteers'), "floating-classroom.php mentions Calatagan Reef Patrollers Volunteers");
assertTrue(str_contains($fcOutput, '75 hectares'), "floating-classroom.php mentions 75 hectares of mangrove forest");
assertTrue(str_contains($fcOutput, 'Watershed Science') && str_contains($fcOutput, 'Aquatic Communities') && str_contains($fcOutput, 'Botany'), "floating-classroom.php lists science disciplines");
assertTrue(str_contains($fcOutput, 'Educational Program Inquiry Form'), "floating-classroom.php includes School / University Inquiry Form");

// D. admin/inquiries.php & admin/reports.php (Authenticated as Administrator)
$stmtAdmin = $db->query("SELECT * FROM users WHERE role = 'admin' ORDER BY id ASC LIMIT 1");
$adminUser = $stmtAdmin->fetch();
loginUser($adminUser);

// Ensure there is at least 1 inquiry so inquiry card renders
$testSeedInq = 'EDU-SEED-' . substr(bin2hex(random_bytes(2)), 0, 4);
$db->prepare(
    "INSERT INTO educational_inquiries
     (reference_code, school_name, contact_person, contact_number, email, participants_count, preferred_date, program_name, purpose_of_visit, status)
     VALUES (?, 'Batangas State University', 'Prof. Reyes', '09493233940', 'reyes@bsu.edu.ph', 45, DATE_ADD(CURDATE(), INTERVAL 7 DAY), 'Mangrove Ecology', 'Thesis study', 'new')"
)->execute([$testSeedInq]);
$seedInqId = (int)$db->lastInsertId();

$_GET = [];
$_POST = [];
$_SERVER['REQUEST_METHOD'] = 'GET';
$_SERVER['SCRIPT_NAME'] = '/Kuya Jessie Floating Houses/admin/inquiries.php';
ob_start();
include BASE_PATH . '/admin/inquiries.php';
$inqHtml = (string)ob_get_clean();
assertTrue(!preg_match('/(Fatal error|Parse error)/i', $inqHtml), "admin/inquiries.php renders cleanly without fatal errors");
assertTrue(str_contains($inqHtml, "Respond via In-App Message"), "admin/inquiries.php contains in-app messaging interface");

// E. admin/reports.php Educational Metrics
$_GET = [];
$_POST = [];
$_SERVER['REQUEST_METHOD'] = 'GET';
$_SERVER['SCRIPT_NAME'] = '/Kuya Jessie Floating Houses/admin/reports.php';
ob_start();
include BASE_PATH . '/admin/reports.php';
$repHtml = (string)ob_get_clean();
assertTrue(!preg_match('/(Fatal error|Parse error)/i', $repHtml), "admin/reports.php renders cleanly without fatal errors");
assertTrue(str_contains($repHtml, "Floating Classroom Science Program Inquiries"), "admin/reports.php includes Floating Classroom inquiries section");

// F. api/inquiries.php
$_GET = ['status' => 'new'];
$_POST = [];
$_SERVER['REQUEST_METHOD'] = 'GET';
ob_start();
include BASE_PATH . '/api/inquiries.php';
$apiInqJson = (string)ob_get_clean();
$apiInqData = json_decode($apiInqJson, true);
assertTrue(is_array($apiInqData) && ($apiInqData['success'] ?? false) === true, "api/inquiries.php returns successful JSON response");

// Cleanup seed inquiry
$db->prepare("DELETE FROM educational_inquiries WHERE id = ?")->execute([$seedInqId]);

echo "\n============================================================\n";
echo "Summary: {$passed} passed, {$failed} failed\n";
echo "============================================================\n";

exit($failed > 0 ? 1 : 0);
