<?php
/**
 * ============================================================
 * WAVERESERVE — Logout Endpoint (Phase 3)
 * ============================================================
 * Destroys the active session, logs the sign-out event, and
 * redirects cleanly to the Sign In page.
 * ============================================================
 */
require_once __DIR__ . '/../../config/session.php';
require_once __DIR__ . '/../../config/database.php';
require_once __DIR__ . '/../../config/constants.php';
require_once __DIR__ . '/../../includes/functions.php';
require_once __DIR__ . '/../../includes/auth.php';

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $token = (string)($_POST['csrf_token'] ?? '');
    if (!validateCSRFToken($token)) {
        setFlash('warning', 'Session already ended.');
        header('Location: ' . BASE_URL . '/public/login.php');
        exit;
    }
}

if (isLoggedIn()) {
    logActivity('User signed out', 'users', currentUserId());
}

logoutUser();
setFlash('success', 'You have been signed out safely.');
header('Location: ' . BASE_URL . '/public/login.php');
exit;
