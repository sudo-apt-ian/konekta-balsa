<?php
/**
 * ============================================================
 * WAVERESERVE — Retired Educational Inquiries API
 * ============================================================
 */
http_response_code(410);
header('Content-Type: application/json; charset=utf-8');
echo json_encode([
    'success' => false,
    'message' => 'This endpoint has been retired. Konekta Balsa focuses on Floating Cottage Reservations and Lifeguard Schooling.',
]);
exit;
