<?php
/**
 * ============================================================
 * WAVERESERVE — Authenticated Private File / Proof Viewer
 * ============================================================
 * Serves sensitive uploaded files (payment proof receipts,
 * academic research proposals, endorsement letters) only after
 * verifying that the requester is the record owner, Staff,
 * or Administrator.
 * ============================================================
 */
require_once __DIR__ . '/../config/session.php';
require_once __DIR__ . '/../config/database.php';
require_once __DIR__ . '/../config/constants.php';
require_once __DIR__ . '/../includes/functions.php';
require_once __DIR__ . '/../includes/auth.php';

if (!isLoggedIn()) {
    http_response_code(401);
    echo 'Authentication required.';
    return;
}

$user   = currentUser();
$userId = (int)$user['id'];
$role   = (string)$user['role'];
$db     = db();

$type = trim((string)($_GET['type'] ?? ''));
$id   = (int)($_GET['id'] ?? 0);

$relativePath = null;
$ownerId      = 0;

if ($type === 'payment_proof' && $id > 0) {
    $stmt = $db->prepare('SELECT user_id, proof_image FROM payments WHERE id = ? LIMIT 1');
    $stmt->execute([$id]);
    $row = $stmt->fetch();
    if ($row && !empty($row['proof_image'])) {
        $ownerId      = (int)$row['user_id'];
        $relativePath = (string)$row['proof_image'];
    }
} elseif ($type === 'research_doc' && $id > 0) {
    $stmt = $db->prepare(
        'SELECT rr.user_id, rd.file_path
         FROM research_documents rd
         JOIN research_reservations rr ON rr.id = rd.research_id
         WHERE rd.id = ? LIMIT 1'
    );
    $stmt->execute([$id]);
    $row = $stmt->fetch();
    if ($row && !empty($row['file_path'])) {
        $ownerId      = (int)$row['user_id'];
        $relativePath = (string)$row['file_path'];
    }
}

if (!$relativePath) {
    http_response_code(404);
    echo 'Requested document or receipt not found.';
    return;
}

$isStaffOrAdmin = in_array($role, [ROLE_ADMIN, ROLE_STAFF], true);
if (!$isStaffOrAdmin && $ownerId !== $userId) {
    http_response_code(403);
    echo 'You are not authorized to access this document.';
    return;
}

// Prevent path traversal: resolve the real path and require it to sit inside the expected private folder
$privateDir = ($type === 'payment_proof') ? 'payments' : 'research';
$baseReal   = realpath(UPLOADS_PATH . '/' . $privateDir);
$fullPath   = realpath(UPLOADS_PATH . '/' . ltrim(str_replace('\\', '/', $relativePath), '/'));

if ($baseReal === false || $fullPath === false
    || strpos($fullPath, $baseReal . DIRECTORY_SEPARATOR) !== 0
    || !is_file($fullPath) || !is_readable($fullPath)) {
    http_response_code(404);
    echo 'File does not exist on disk.';
    return;
}

$finfo = new finfo(FILEINFO_MIME_TYPE);
$mime  = $finfo->file($fullPath) ?: 'application/octet-stream';

// Only serve known-safe types inline; anything else is forced to download as opaque bytes
$inlineTypes = ['image/jpeg', 'image/png', 'image/webp', 'application/pdf'];
$disposition = in_array($mime, $inlineTypes, true) ? 'inline' : 'attachment';
if ($disposition === 'attachment') {
    $mime = 'application/octet-stream';
}

if (!headers_sent()) {
    header('Content-Type: ' . $mime);
    header('Content-Length: ' . (string)filesize($fullPath));
    header('X-Content-Type-Options: nosniff');
    header("Content-Security-Policy: default-src 'none'; sandbox");
    header('Cache-Control: private, no-store');
    header('Content-Disposition: ' . $disposition . '; filename="' . preg_replace('/[^A-Za-z0-9._-]/', '_', basename($fullPath)) . '"');
}

readfile($fullPath);

