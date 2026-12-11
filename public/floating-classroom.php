<?php
/**
 * ============================================================
 * WAVERESERVE — Retired Floating Classroom Route
 * ============================================================
 * The Floating Classroom Science Program has been removed; this
 * platform now focuses on Floating Cottage Reservation and
 * Lifeguard Schooling. Redirects legacy links cleanly.
 * ============================================================
 */
require_once __DIR__ . '/../config/session.php';
require_once __DIR__ . '/../config/constants.php';
require_once __DIR__ . '/../includes/functions.php';

redirect((BASE_URL ?: '') . '/index.php');
