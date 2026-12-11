<?php
/**
 * ============================================================
 * WAVERESERVE — Retired Admin Educational Inquiries Route
 * ============================================================
 * The Floating Classroom Science Program has been removed; admin
 * operations now focus on Cottage Reservations and Lifeguard
 * Schooling. Redirects legacy links to the Admin Dashboard.
 * ============================================================
 */
require_once __DIR__ . '/../config/session.php';
require_once __DIR__ . '/../config/database.php';
require_once __DIR__ . '/../config/constants.php';
require_once __DIR__ . '/../includes/functions.php';
require_once __DIR__ . '/../includes/auth.php';

requireRole(ROLE_ADMIN);
redirect(BASE_URL . '/admin/dashboard.php');
