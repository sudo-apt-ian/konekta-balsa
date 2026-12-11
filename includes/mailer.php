<?php
/**
 * ============================================================
 * WAVERESERVE — Lightweight Built-in Gmail SMTP Mailer
 * ============================================================
 * Zero-dependency PHP SMTP client with STARTTLS (port 587) and
 * implicit SSL (port 465) support for sending real emails via
 * Gmail SMTP (using a Google App Password) or any standard
 * SMTP server.
 * ============================================================
 */

/**
 * Load mail configuration from environment variables with
 * fallback to config/mail.php.
 *
 * @return array
 */
function getMailConfig(): array
{
    static $cached = null;
    if ($cached !== null) {
        return $cached;
    }

    $fileConfig = [];
    $configFile = __DIR__ . '/../config/mail.php';
    if (is_file($configFile)) {
        $loaded = require $configFile;
        if (is_array($loaded)) {
            $fileConfig = $loaded;
        }
    }

    $env = static function (string $key, $default = '') {
        $val = getenv($key);
        if ($val !== false && $val !== '') {
            return $val;
        }
        if (isset($_SERVER[$key]) && $_SERVER[$key] !== '') {
            return $_SERVER[$key];
        }
        return $default;
    };

    $brevoKey = trim((string)$env('BREVO_API_KEY', (string)($fileConfig['brevo_api_key'] ?? '')));
    $smtpUser = trim((string)$env('SMTP_USER', (string)($fileConfig['smtp_user'] ?? '')));
    // Strip spaces from Google App Passwords (Google displays them in 4-char groups)
    $smtpPass = preg_replace('/\s+/', '', (string)$env('SMTP_PASS', (string)($fileConfig['smtp_pass'] ?? '')));
    $fromEmail = trim((string)$env('MAIL_FROM', (string)($fileConfig['from_email'] ?? '')));
    if ($fromEmail === '' && $smtpUser !== '') {
        $fromEmail = $smtpUser;
    }

    $cached = [
        'brevo_api_key'   => $brevoKey,
        'smtp_host'       => trim((string)$env('SMTP_HOST', (string)($fileConfig['smtp_host'] ?? 'smtp.gmail.com'))),
        'smtp_port'       => (int)$env('SMTP_PORT', (int)($fileConfig['smtp_port'] ?? 587)),
        'smtp_encryption' => strtolower(trim((string)$env('SMTP_ENCRYPTION', (string)($fileConfig['smtp_encryption'] ?? 'tls')))),
        'smtp_user'       => $smtpUser,
        'smtp_pass'       => (string)$smtpPass,
        'from_email'      => $fromEmail,
        'from_name'       => trim((string)$env('MAIL_FROM_NAME', (string)($fileConfig['from_name'] ?? 'Konekta Balsa'))),
        'timeout'         => max(5, (int)($fileConfig['timeout'] ?? 15)),
    ];

    return $cached;
}

/**
 * Whether Brevo HTTPS API credentials have been configured (works on InfinityFree).
 */
function isBrevoConfigured(?array $config = null): bool
{
    $cfg = $config ?? getMailConfig();
    return ($cfg['brevo_api_key'] ?? '') !== ''
        && filter_var((string)($cfg['from_email'] ?? ''), FILTER_VALIDATE_EMAIL) !== false;
}

/**
 * Whether real SMTP credentials have been configured.
 */
function isSmtpConfigured(?array $config = null): bool
{
    $cfg = $config ?? getMailConfig();
    return $cfg['smtp_host'] !== ''
        && $cfg['smtp_port'] > 0
        && $cfg['smtp_user'] !== ''
        && $cfg['smtp_pass'] !== '';
}

/**
 * Whether any real outbound email transport (Brevo HTTPS API or SMTP) is configured.
 */
function isMailConfigured(?array $config = null): bool
{
    return isBrevoConfigured($config) || isSmtpConfigured($config);
}

/**
 * Send a transactional HTML + plain-text email over HTTPS via Brevo API v3.
 * Works on InfinityFree (port 443 allowed even though SMTP ports are blocked).
 */
function sendBrevoMail(
    string $toEmail,
    string $subject,
    string $htmlBody,
    string $textBody,
    ?string $toName = null,
    ?array $overrideConfig = null
): array {
    $cfg = $overrideConfig ?? getMailConfig();
    $toEmail = sanitizeMailHeader($toEmail);

    if (!filter_var($toEmail, FILTER_VALIDATE_EMAIL)) {
        return ['sent' => false, 'method' => 'none', 'error' => 'Invalid recipient email address.'];
    }
    if (!isBrevoConfigured($cfg)) {
        return ['sent' => false, 'method' => 'none', 'error' => 'Brevo API key or sender email is not configured.'];
    }
    if (!function_exists('curl_init')) {
        return ['sent' => false, 'method' => 'brevo', 'error' => 'PHP cURL extension is not available.'];
    }

    $payload = [
        'sender' => [
            'name'  => sanitizeMailHeader($cfg['from_name'] ?: 'Konekta Balsa'),
            'email' => sanitizeMailHeader($cfg['from_email']),
        ],
        'to' => [[
            'email' => $toEmail,
            'name'  => sanitizeMailHeader($toName ?: $toEmail),
        ]],
        'subject'     => sanitizeMailHeader($subject),
        'htmlContent' => $htmlBody,
        'textContent' => $textBody,
    ];

    $ch = curl_init('https://api.brevo.com/v3/smtp/email');
    $curlOpts = [
        CURLOPT_POST           => true,
        CURLOPT_RETURNTRANSFER => true,
        CURLOPT_TIMEOUT        => (int)($cfg['timeout'] ?? 15),
        CURLOPT_HTTPHEADER     => [
            'accept: application/json',
            'content-type: application/json',
            'api-key: ' . $cfg['brevo_api_key'],
        ],
        CURLOPT_POSTFIELDS     => json_encode($payload),
        CURLOPT_SSL_VERIFYPEER => true,
    ];
    $caInfo = (string)ini_get('curl.cainfo');
    if ($caInfo === '') {
        $opensslCa = (string)ini_get('openssl.cafile');
        if ($opensslCa !== '' && is_file($opensslCa)) {
            $curlOpts[CURLOPT_CAINFO] = $opensslCa;
        }
    }
    curl_setopt_array($ch, $curlOpts);

    $resp = curl_exec($ch);
    $httpCode = (int)curl_getinfo($ch, CURLINFO_HTTP_CODE);
    $curlErr = curl_error($ch);
    curl_close($ch);

    if ($resp === false || $curlErr !== '') {
        $err = 'Brevo API connection error: ' . $curlErr;
        error_log('WaveReserve Mailer: ' . $err);
        return ['sent' => false, 'method' => 'brevo', 'error' => $err];
    }

    if ($httpCode >= 200 && $httpCode < 300) {
        return ['sent' => true, 'method' => 'brevo', 'error' => null];
    }

    $err = "Brevo API rejected request (HTTP {$httpCode}): " . substr((string)$resp, 0, 200);
    error_log('WaveReserve Mailer: ' . $err);
    return ['sent' => false, 'method' => 'brevo', 'error' => $err];
}

/**
 * Dispatch an email using the best configured transport:
 *   1. Brevo HTTPS API (works on InfinityFree, Hostinger, XAMPP)
 *   2. Gmail / Standard SMTP (works on Hostinger, XAMPP)
 */
function dispatchAppEmail(
    string $toEmail,
    string $subject,
    string $htmlBody,
    string $textBody,
    ?string $toName = null
): array {
    if (isBrevoConfigured()) {
        return sendBrevoMail($toEmail, $subject, $htmlBody, $textBody, $toName);
    }
    if (isSmtpConfigured()) {
        return sendSmtpMail($toEmail, $subject, $htmlBody, $textBody, $toName);
    }
    return [
        'sent'   => false,
        'method' => 'none',
        'error'  => 'No email provider configured in config/mail.php (set brevo_api_key for InfinityFree or smtp_user/smtp_pass for Gmail SMTP).',
    ];
}

/**
 * Strip CR/LF to prevent email header injection.
 */
function sanitizeMailHeader(string $value): string
{
    return trim(str_replace(["\r", "\n", "\0"], '', $value));
}

/**
 * Encode a UTF-8 header value using Base64 MIME encoding if needed.
 */
function encodeMailHeader(string $value): string
{
    $clean = sanitizeMailHeader($value);
    if (preg_match('/[^\x20-\x7E]/', $clean)) {
        return '=?UTF-8?B?' . base64_encode($clean) . '?=';
    }
    return $clean;
}

/**
 * Read a complete (possibly multi-line) SMTP server response.
 *
 * @param resource $socket
 * @return array ['code' => int, 'message' => string]
 */
function smtpReadResponse($socket): array
{
    $data = '';
    $code = 0;

    while (!feof($socket)) {
        $line = fgets($socket, 515);
        if ($line === false) {
            break;
        }
        $data .= $line;
        if (preg_match('/^(\d{3})([ -])/', $line, $m)) {
            $code = (int)$m[1];
            if ($m[2] === ' ') {
                break;
            }
        } else {
            break;
        }
    }

    return ['code' => $code, 'message' => trim($data)];
}

/**
 * Write an SMTP command and validate the expected response code(s).
 *
 * @param resource $socket
 * @param string   $command
 * @param int[]    $expectedCodes
 * @return array ['ok' => bool, 'code' => int, 'message' => string]
 */
function smtpCommand($socket, string $command, array $expectedCodes): array
{
    if (fwrite($socket, $command . "\r\n") === false) {
        return ['ok' => false, 'code' => 0, 'message' => 'Failed to write to SMTP socket.'];
    }
    $resp = smtpReadResponse($socket);
    $resp['ok'] = in_array($resp['code'], $expectedCodes, true);
    return $resp;
}

/**
 * Send a multipart/alternative (HTML + plain text) email via SMTP.
 *
 * @param string      $toEmail
 * @param string      $subject
 * @param string      $htmlBody
 * @param string      $textBody
 * @param string|null $toName
 * @param array|null  $overrideConfig Optional config override for testing
 * @return array ['sent' => bool, 'method' => string, 'error' => string|null]
 */
function sendSmtpMail(
    string $toEmail,
    string $subject,
    string $htmlBody,
    string $textBody,
    ?string $toName = null,
    ?array $overrideConfig = null
): array {
    $cfg = $overrideConfig ?? getMailConfig();
    $toEmail = sanitizeMailHeader($toEmail);

    if (!filter_var($toEmail, FILTER_VALIDATE_EMAIL)) {
        return ['sent' => false, 'method' => 'none', 'error' => 'Invalid recipient email address.'];
    }

    if (!isSmtpConfigured($cfg)) {
        return ['sent' => false, 'method' => 'none', 'error' => 'SMTP is not configured yet.'];
    }

    $host       = $cfg['smtp_host'];
    $port       = (int)$cfg['smtp_port'];
    $encryption = $cfg['smtp_encryption'];
    $timeout    = (int)$cfg['timeout'];
    $fromEmail  = sanitizeMailHeader($cfg['from_email'] ?: $cfg['smtp_user']);
    $fromName   = encodeMailHeader($cfg['from_name'] ?: 'Konekta Balsa');

    $transport = ($encryption === 'ssl' ? 'ssl://' : 'tcp://') . $host . ':' . $port;
    $context = stream_context_create([
        'ssl' => [
            'verify_peer'       => true,
            'verify_peer_name'  => true,
            'allow_self_signed' => false,
        ],
    ]);

    $errno = 0;
    $errstr = '';
    $socket = @stream_socket_client($transport, $errno, $errstr, $timeout, STREAM_CLIENT_CONNECT, $context);
    if (!$socket) {
        $err = "SMTP connection failed ({$errno}): {$errstr}";
        error_log('WaveReserve Mailer: ' . $err);
        return ['sent' => false, 'method' => 'smtp', 'error' => $err];
    }

    stream_set_timeout($socket, $timeout);

    try {
        $greeting = smtpReadResponse($socket);
        if ($greeting['code'] !== 220) {
            throw new RuntimeException('Unexpected SMTP greeting: ' . $greeting['message']);
        }

        $ehloHost = preg_replace('/[^a-zA-Z0-9.-]/', '', (string)($_SERVER['SERVER_NAME'] ?? 'localhost')) ?: 'localhost';
        $ehlo = smtpCommand($socket, 'EHLO ' . $ehloHost, [250]);
        if (!$ehlo['ok']) {
            throw new RuntimeException('EHLO failed: ' . $ehlo['message']);
        }

        if ($encryption === 'tls') {
            $starttls = smtpCommand($socket, 'STARTTLS', [220]);
            if (!$starttls['ok']) {
                throw new RuntimeException('STARTTLS failed: ' . $starttls['message']);
            }
            $cryptoMethod = defined('STREAM_CRYPTO_METHOD_TLSv1_2_CLIENT')
                ? (STREAM_CRYPTO_METHOD_TLSv1_2_CLIENT | (defined('STREAM_CRYPTO_METHOD_TLSv1_3_CLIENT') ? STREAM_CRYPTO_METHOD_TLSv1_3_CLIENT : 0))
                : STREAM_CRYPTO_METHOD_TLS_CLIENT;
            if (!@stream_socket_enable_crypto($socket, true, $cryptoMethod)) {
                throw new RuntimeException('Failed to enable TLS encryption on SMTP connection.');
            }
            $ehlo2 = smtpCommand($socket, 'EHLO ' . $ehloHost, [250]);
            if (!$ehlo2['ok']) {
                throw new RuntimeException('Post-TLS EHLO failed: ' . $ehlo2['message']);
            }
        }

        $auth = smtpCommand($socket, 'AUTH LOGIN', [334]);
        if (!$auth['ok']) {
            throw new RuntimeException('AUTH LOGIN rejected: ' . $auth['message']);
        }
        $authUser = smtpCommand($socket, base64_encode($cfg['smtp_user']), [334]);
        if (!$authUser['ok']) {
            throw new RuntimeException('SMTP username rejected: ' . $authUser['message']);
        }
        $authPass = smtpCommand($socket, base64_encode($cfg['smtp_pass']), [235]);
        if (!$authPass['ok']) {
            throw new RuntimeException('SMTP password rejected (check your Google App Password): ' . $authPass['message']);
        }

        $mailFrom = smtpCommand($socket, 'MAIL FROM:<' . $fromEmail . '>', [250]);
        if (!$mailFrom['ok']) {
            throw new RuntimeException('MAIL FROM failed: ' . $mailFrom['message']);
        }

        $rcptTo = smtpCommand($socket, 'RCPT TO:<' . $toEmail . '>', [250, 251]);
        if (!$rcptTo['ok']) {
            throw new RuntimeException('RCPT TO failed: ' . $rcptTo['message']);
        }

        $dataCmd = smtpCommand($socket, 'DATA', [354]);
        if (!$dataCmd['ok']) {
            throw new RuntimeException('DATA command failed: ' . $dataCmd['message']);
        }

        $boundary = 'wr_alt_' . bin2hex(random_bytes(12));
        $toHeader = $toName
            ? encodeMailHeader($toName) . ' <' . $toEmail . '>'
            : '<' . $toEmail . '>';
        $messageId = '<' . bin2hex(random_bytes(12)) . '@' . $ehloHost . '>';

        $headers = [
            'Date: ' . gmdate('D, d M Y H:i:s') . ' +0000',
            'From: ' . $fromName . ' <' . $fromEmail . '>',
            'To: ' . $toHeader,
            'Subject: ' . encodeMailHeader($subject),
            'Message-ID: ' . $messageId,
            'MIME-Version: 1.0',
            'Content-Type: multipart/alternative; boundary="' . $boundary . '"',
        ];

        $body  = "--{$boundary}\r\n";
        $body .= "Content-Type: text/plain; charset=UTF-8\r\n";
        $body .= "Content-Transfer-Encoding: base64\r\n\r\n";
        $body .= chunk_split(base64_encode($textBody), 76, "\r\n") . "\r\n";
        $body .= "--{$boundary}\r\n";
        $body .= "Content-Type: text/html; charset=UTF-8\r\n";
        $body .= "Content-Transfer-Encoding: base64\r\n\r\n";
        $body .= chunk_split(base64_encode($htmlBody), 76, "\r\n") . "\r\n";
        $body .= "--{$boundary}--\r\n";

        $rawMessage = implode("\r\n", $headers) . "\r\n\r\n" . $body;
        // RFC 5321 dot-stuffing
        $rawMessage = preg_replace('/^\./m', '..', $rawMessage);

        $sendData = smtpCommand($socket, $rawMessage . "\r\n.", [250]);
        if (!$sendData['ok']) {
            throw new RuntimeException('SMTP message body rejected: ' . $sendData['message']);
        }

        smtpCommand($socket, 'QUIT', [221]);
        fclose($socket);

        return ['sent' => true, 'method' => 'smtp', 'error' => null];
    } catch (Throwable $e) {
        @fclose($socket);
        error_log('WaveReserve Mailer: ' . $e->getMessage());
        return ['sent' => false, 'method' => 'smtp', 'error' => $e->getMessage()];
    }
}

/**
 * Send the 6-digit password reset verification code email to a customer.
 *
 * @param string $toEmail
 * @param string $firstName
 * @param string $code          6-digit numeric verification code
 * @param int    $expiryMinutes
 * @return array ['sent' => bool, 'method' => string, 'error' => string|null]
 */
function sendPasswordResetCodeEmail(
    string $toEmail,
    string $firstName,
    string $code,
    int $expiryMinutes = 15
): array {
    $safeName = htmlspecialchars(trim($firstName) !== '' ? $firstName : 'Guest', ENT_QUOTES, 'UTF-8');
    $safeCode = htmlspecialchars($code, ENT_QUOTES, 'UTF-8');
    $spacedCode = implode(' ', str_split($safeCode));

    $subject = "{$code} is your Konekta Balsa password reset code";

    $textBody = "Hi {$firstName},\r\n\r\n"
        . "We received a request to reset your Konekta Balsa password.\r\n\r\n"
        . "Your 6-digit verification code is:\r\n\r\n"
        . "    {$code}\r\n\r\n"
        . "This code expires in {$expiryMinutes} minutes and can only be used once.\r\n\r\n"
        . "If you did not request a password reset, you can safely ignore this email.\r\n\r\n"
        . "— Konekta Balsa (Kuya Jessie's Floating Houses)\r\n";

    $htmlBody = <<<HTML
<!DOCTYPE html>
<html lang="en">
<head>
  <meta charset="UTF-8" />
  <meta name="viewport" content="width=device-width, initial-scale=1.0" />
  <title>Konekta Balsa Password Reset Code</title>
</head>
<body style="margin:0;padding:0;background-color:#F1F5F9;font-family:-apple-system,BlinkMacSystemFont,'Segoe UI',Roboto,Helvetica,Arial,sans-serif;color:#0F172A;">
  <table role="presentation" width="100%" cellspacing="0" cellpadding="0" style="background-color:#F1F5F9;padding:32px 16px;">
    <tr>
      <td align="center">
        <table role="presentation" width="100%" cellspacing="0" cellpadding="0" style="max-width:520px;background-color:#FFFFFF;border-radius:14px;overflow:hidden;border:1px solid #E2E8F0;">
          <tr>
            <td style="background-color:#0B2340;padding:24px 32px;">
              <div style="font-size:12px;letter-spacing:0.12em;text-transform:uppercase;color:#93C5FD;font-weight:600;margin-bottom:4px;">Kuya Jessie's Floating Houses</div>
              <div style="font-size:22px;font-weight:700;color:#FFFFFF;">Konekta Balsa</div>
            </td>
          </tr>
          <tr>
            <td style="padding:32px;">
              <h1 style="margin:0 0 12px;font-size:20px;font-weight:700;color:#0B2340;">Reset your password</h1>
              <p style="margin:0 0 20px;font-size:15px;line-height:1.6;color:#334155;">
                Hi {$safeName},<br />
                Use the 6-digit verification code below to reset your Konekta Balsa password.
              </p>
              <div style="background-color:#F0F9FF;border:1px solid #BAE6FD;border-radius:10px;padding:20px;text-align:center;margin:24px 0;">
                <div style="font-size:11px;letter-spacing:0.12em;text-transform:uppercase;color:#0369A1;font-weight:600;margin-bottom:8px;">Verification Code</div>
                <div style="font-size:34px;font-weight:700;letter-spacing:0.18em;color:#0B2340;font-family:'Courier New',Courier,monospace;">{$spacedCode}</div>
              </div>
              <p style="margin:0 0 12px;font-size:14px;line-height:1.6;color:#475569;">
                This code expires in <strong>{$expiryMinutes} minutes</strong> and can only be used once.
              </p>
              <p style="margin:0;font-size:13px;line-height:1.6;color:#64748B;">
                If you didn't request this password reset, you can safely ignore this email—your password will remain unchanged.
              </p>
            </td>
          </tr>
          <tr>
            <td style="background-color:#F8FAFC;padding:16px 32px;border-top:1px solid #E2E8F0;font-size:12px;color:#64748B;">
              Konekta Balsa &middot; Sitio Bulihan, Brgy. Gulod, Calatagan, Batangas
            </td>
          </tr>
        </table>
      </td>
    </tr>
  </table>
</body>
</html>
HTML;

    if (isMailConfigured()) {
        return dispatchAppEmail($toEmail, $subject, $htmlBody, $textBody, $firstName);
    }

    // Fallback: on live production servers where PHP mail() is configured by the host
    $isLocal = function_exists('isLocalDevRequest') ? isLocalDevRequest($_SERVER) : false;
    if (!$isLocal && function_exists('defaultMailFrom')) {
        $fromAddr = sanitizeMailHeader(defaultMailFrom());
        $headers  = 'From: ' . $fromAddr . "\r\nContent-Type: text/plain; charset=UTF-8";
        if (@mail($toEmail, $subject, $textBody, $headers)) {
            return ['sent' => true, 'method' => 'mail', 'error' => null];
        }
    }

    return [
        'sent'   => false,
        'method' => 'none',
        'error'  => 'SMTP credentials are not configured in config/mail.php.',
    ];
}

/**
 * Render a branded WaveReserve transactional email shell (HTML)
 * and dispatch via SMTP (or fail safely without throwing).
 *
 * @param string $toEmail
 * @param string $toName
 * @param string $subject
 * @param string $heading
 * @param string $introHtml
 * @param array  $rows       Key => value summary pairs
 * @param string $footerNote
 * @param string $textBody
 * @return array ['sent' => bool, 'method' => string, 'error' => string|null]
 */
function sendBrandedTransactionalEmail(
    string $toEmail,
    string $toName,
    string $subject,
    string $heading,
    string $introHtml,
    array $rows,
    string $footerNote,
    string $textBody
): array {
    if (!isMailConfigured()) {
        return ['sent' => false, 'method' => 'none', 'error' => 'Mail provider not configured.'];
    }

    $safeHeading = htmlspecialchars($heading, ENT_QUOTES, 'UTF-8');
    $safeNote    = htmlspecialchars($footerNote, ENT_QUOTES, 'UTF-8');

    $rowsHtml = '';
    foreach ($rows as $label => $value) {
        $l = htmlspecialchars((string)$label, ENT_QUOTES, 'UTF-8');
        $v = htmlspecialchars((string)$value, ENT_QUOTES, 'UTF-8');
        $rowsHtml .= "<tr>"
            . "<td style=\"padding:8px 0;font-size:13px;color:#64748B;border-bottom:1px solid #E2E8F0;\">{$l}</td>"
            . "<td align=\"right\" style=\"padding:8px 0;font-size:14px;font-weight:600;color:#0B2340;border-bottom:1px solid #E2E8F0;\">{$v}</td>"
            . "</tr>";
    }

    $htmlBody = <<<HTML
<!DOCTYPE html>
<html lang="en">
<head>
  <meta charset="UTF-8" />
  <meta name="viewport" content="width=device-width, initial-scale=1.0" />
  <title>{$safeHeading}</title>
</head>
<body style="margin:0;padding:0;background-color:#F1F5F9;font-family:-apple-system,BlinkMacSystemFont,'Segoe UI',Roboto,Helvetica,Arial,sans-serif;color:#0F172A;">
  <table role="presentation" width="100%" cellspacing="0" cellpadding="0" style="background-color:#F1F5F9;padding:32px 16px;">
    <tr>
      <td align="center">
        <table role="presentation" width="100%" cellspacing="0" cellpadding="0" style="max-width:540px;background-color:#FFFFFF;border-radius:14px;overflow:hidden;border:1px solid #E2E8F0;">
          <tr>
            <td style="background-color:#0B2340;padding:24px 32px;">
              <div style="font-size:12px;letter-spacing:0.12em;text-transform:uppercase;color:#E9DCC3;font-weight:600;margin-bottom:4px;">Kuya Jessie's Floating Houses</div>
              <div style="font-size:22px;font-weight:700;color:#FFFFFF;">Konekta Balsa</div>
            </td>
          </tr>
          <tr>
            <td style="padding:32px;">
              <h1 style="margin:0 0 12px;font-size:20px;font-weight:700;color:#0B2340;">{$safeHeading}</h1>
              <p style="margin:0 0 20px;font-size:15px;line-height:1.6;color:#334155;">{$introHtml}</p>
              <table role="presentation" width="100%" cellspacing="0" cellpadding="0" style="background-color:#FAF7F2;border:1px solid #E4DED3;border-radius:10px;padding:12px 18px;margin:20px 0;">
                {$rowsHtml}
              </table>
              <p style="margin:16px 0 0;font-size:13px;line-height:1.6;color:#475569;">{$safeNote}</p>
            </td>
          </tr>
          <tr>
            <td style="background-color:#F8FAFC;padding:16px 32px;border-top:1px solid #E2E8F0;font-size:12px;color:#64748B;">
              Konekta Balsa &middot; Calatagan, Batangas &middot; Sitio Bulihan
            </td>
          </tr>
        </table>
      </td>
    </tr>
  </table>
</body>
</html>
HTML;

    return dispatchAppEmail($toEmail, $subject, $htmlBody, $textBody, $toName);
}

/**
 * Send a booking confirmation / request-received email to a customer.
 */
function sendBookingReceivedEmail(string $toEmail, string $firstName, array $details): array
{
    $name     = trim($firstName) !== '' ? $firstName : 'Guest';
    $safeName = htmlspecialchars($name, ENT_QUOTES, 'UTF-8');
    $ref      = (string)($details['reference_code'] ?? '');
    $cottage  = (string)($details['cottage_name'] ?? 'Floating Cottage');
    $checkIn  = (string)($details['check_in'] ?? '');
    $checkOut = (string)($details['check_out'] ?? '');
    $typeLbl  = ($details['booking_type'] ?? 'overnight') === 'day_use' ? 'Day Tour' : 'Overnight Stay';
    $guests   = (int)($details['guests_count'] ?? 1);
    $total    = (string)($details['total_formatted'] ?? '');
    $dpReq    = (string)($details['dp_formatted'] ?? '');

    $subject = "Booking Request Received — {$ref} ({$cottage})";
    $dates   = ($details['booking_type'] ?? 'overnight') === 'day_use'
        ? $checkIn . ' (Day Tour)'
        : $checkIn . ' to ' . $checkOut;

    $rows = [
        'Reference Code'           => $ref,
        'Floating House'           => $cottage,
        'Stay Type'                => $typeLbl,
        'Dates'                    => $dates,
        'Guests'                   => $guests . ' guest(s)',
        'Total Estimated Amount'   => $total,
        'Minimum Reservation Fee'  => $dpReq,
    ];

    $textBody = "Hi {$name},\r\n\r\n"
        . "We received your reservation request for {$cottage}.\r\n"
        . "Reference: {$ref}\r\n"
        . "Dates: {$dates}\r\n"
        . "Guests: {$guests}\r\n"
        . "Total: {$total}\r\n"
        . "Minimum Reservation Fee: {$dpReq}\r\n\r\n"
        . "Please submit your reservation fee in your Konekta Balsa account so our team can confirm your booking.\r\n\r\n"
        . "— Konekta Balsa (Kuya Jessie's Floating Houses)\r\n";

    return sendBrandedTransactionalEmail(
        $toEmail,
        $name,
        $subject,
        'We received your reservation request',
        "Hi {$safeName}, thank you for booking with Kuya Jessie's Floating Houses! Here is a summary of your reservation request:",
        $rows,
        'To secure your dates, please submit your deductible reservation fee through your Konekta Balsa account. You will receive another email once our team confirms your booking.',
        $textBody
    );
}

/**
 * Send an email when an administrator confirms or cancels a reservation.
 */
function sendReservationStatusEmail(string $toEmail, string $firstName, array $details): array
{
    $name      = trim($firstName) !== '' ? $firstName : 'Guest';
    $safeName  = htmlspecialchars($name, ENT_QUOTES, 'UTF-8');
    $ref       = (string)($details['reference_code'] ?? '');
    $cottage   = (string)($details['cottage_name'] ?? 'Floating Cottage');
    $statusLbl = (string)($details['status_label'] ?? 'Updated');
    $checkIn   = (string)($details['check_in'] ?? '');
    $checkOut  = (string)($details['check_out'] ?? '');
    $note      = (string)($details['note'] ?? '');

    $subject = "Reservation {$statusLbl} — {$ref}";
    $rows = [
        'Reference Code' => $ref,
        'Floating House' => $cottage,
        'Status'         => $statusLbl,
        'Check-in'       => $checkIn,
        'Check-out'      => $checkOut,
    ];
    if ($note !== '') {
        $rows['Resort Note'] = $note;
    }

    $textBody = "Hi {$name},\r\n\r\n"
        . "Your Konekta Balsa reservation {$ref} ({$cottage}) is now {$statusLbl}.\r\n"
        . "Check-in: {$checkIn} | Check-out: {$checkOut}\r\n"
        . ($note !== '' ? "Note: {$note}\r\n" : '')
        . "\r\nSign in to your Konekta Balsa account to view your booking details and receipt.\r\n\r\n"
        . "— Konekta Balsa (Kuya Jessie's Floating Houses)\r\n";

    return sendBrandedTransactionalEmail(
        $toEmail,
        $name,
        $subject,
        "Your reservation is {$statusLbl}",
        "Hi {$safeName}, here is an update on your floating cottage reservation:",
        $rows,
        'You can view your full booking details and balance anytime by signing in to your Konekta Balsa account.',
        $textBody
    );
}

/**
 * Send an email when an administrator verifies a customer's payment receipt.
 */
function sendPaymentVerifiedEmail(string $toEmail, string $firstName, array $details): array
{
    $name     = trim($firstName) !== '' ? $firstName : 'Guest';
    $safeName = htmlspecialchars($name, ENT_QUOTES, 'UTF-8');
    $amount   = (string)($details['amount_formatted'] ?? '');
    $refNum   = (string)($details['reference_number'] ?? '');
    $method   = (string)($details['method_label'] ?? '');

    $subject = "Payment Verified ({$amount}) — Konekta Balsa";
    $rows = [
        'Verified Amount'  => $amount,
        'Payment Channel'  => $method,
        'Reference Number' => $refNum,
        'Status'           => 'Verified',
    ];

    $textBody = "Hi {$name},\r\n\r\n"
        . "Good news! Your payment of {$amount} via {$method} (Ref: {$refNum}) has been verified by our team.\r\n\r\n"
        . "Sign in to your Konekta Balsa account to download or print your official receipt.\r\n\r\n"
        . "— Konekta Balsa (Kuya Jessie's Floating Houses)\r\n";

    return sendBrandedTransactionalEmail(
        $toEmail,
        $name,
        $subject,
        'Your payment has been verified',
        "Hi {$safeName}, thank you! We have verified your payment receipt and updated your booking balance.",
        $rows,
        'Sign in to your Konekta Balsa account to view or print your official payment receipt.',
        $textBody
    );
}
