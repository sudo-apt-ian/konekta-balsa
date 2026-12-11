<?php
/**
 * ============================================================
 * WAVERESERVE — Mail Configuration (InfinityFree & Hostinger)
 * ============================================================
 * Copy this file to config/mail.php and fill in EITHER:
 *
 * OPTION A — INFINITYFREE (Recommended for free hosting):
 *   InfinityFree blocks SMTP ports (587/465), so use the free
 *   Brevo HTTPS Email API (300 emails/day, no credit card):
 *   1. Sign up free at https://www.brevo.com
 *   2. Add & verify your Gmail as a Sender in Brevo
 *   3. Go to Settings -> SMTP & API -> API Keys -> Generate key
 *   4. Paste the key into 'brevo_api_key' and your verified
 *      Gmail into 'from_email' below.
 *
 * OPTION B — GMAIL SMTP (Local XAMPP & Hostinger):
 *   1. Turn on 2-Step Verification at https://myaccount.google.com/security
 *   2. Create an App Password at https://myaccount.google.com/apppasswords
 *   3. Paste your Gmail into 'smtp_user' and the 16-char password
 *      into 'smtp_pass' below.
 * ============================================================
 */

return [
    // Option A: Brevo HTTPS API (works on InfinityFree, Hostinger & XAMPP)
    'brevo_api_key'   => '',           // e.g. 'xkeysib-...'

    // Option B: Gmail SMTP (works on XAMPP & Hostinger; blocked on InfinityFree)
    'smtp_host'       => 'smtp.gmail.com',
    'smtp_port'       => 587,          // 587 for TLS (STARTTLS), 465 for SSL
    'smtp_encryption' => 'tls',        // 'tls' or 'ssl'
    'smtp_user'       => '',           // e.g. 'yourgmail@gmail.com'
    'smtp_pass'       => '',           // 16-character Google App Password

    // Sender details (required for Brevo; defaults to smtp_user for SMTP)
    'from_email'      => '',           // e.g. 'yourgmail@gmail.com'
    'from_name'       => 'Konekta Balsa — Kuya Jessie\'s Floating Houses',
    'timeout'         => 15,
];
