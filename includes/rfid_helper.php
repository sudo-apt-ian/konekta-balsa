<?php
/**
 * ============================================================
 * KONEKTA BALSA — IoT RFID Pier Check-In Helper
 * ============================================================
 * Shared helpers for ESP32 RFID endpoints (/api/cards,
 * /api/checkin, /api/checkins) and admin/rfid.php.
 * ============================================================
 */

if (!function_exists('getRfidHeader')) {
    function getRfidHeader(string $headerName): string
    {
        $serverKey = 'HTTP_' . strtoupper(str_replace('-', '_', $headerName));
        if (!empty($_SERVER[$serverKey])) {
            return trim((string)$_SERVER[$serverKey]);
        }
        if (function_exists('getallheaders')) {
            $headers = getallheaders();
            if (is_array($headers)) {
                $target = strtolower($headerName);
                foreach ($headers as $k => $v) {
                    if (strtolower((string)$k) === $target) {
                        return trim((string)$v);
                    }
                }
            }
        }
        return '';
    }
}

if (!function_exists('getRfidDeviceApiKey')) {
    function getRfidDeviceApiKey(): string
    {
        $envKey = getenv('DEVICE_API_KEY');
        if ($envKey !== false && trim($envKey) !== '') {
            return trim($envKey);
        }
        return (string)getSetting('rfid_device_api_key', '0afecad21413fb818bb41f14edde3afe');
    }
}

if (!function_exists('isValidRfidDeviceRequest')) {
    function isValidRfidDeviceRequest(): bool
    {
        $provided = getRfidHeader('x-api-key');
        $expected = getRfidDeviceApiKey();
        return $provided !== '' && $expected !== '' && hash_equals($expected, $provided);
    }
}

if (!function_exists('isValidRfidDashboardRequest')) {
    function isValidRfidDashboardRequest(): bool
    {
        if (function_exists('isLoggedIn') && isLoggedIn()) {
            $role = currentUserRole();
            if (in_array($role, [ROLE_ADMIN, ROLE_STAFF], true)) {
                return true;
            }
        }
        $envDash = getenv('DASHBOARD_KEY');
        if ($envDash !== false && trim($envDash) !== '') {
            $provided = getRfidHeader('x-dashboard-key');
            if ($provided !== '' && hash_equals(trim($envDash), $provided)) {
                return true;
            }
        }
        return false;
    }
}

if (!function_exists('cleanRfidCardName')) {
    /**
     * Match ESP32 OLED & compact JSON parser rules:
     * up to 16 chars, no quotes, backslashes, angle brackets, or control chars.
     */
    function cleanRfidCardName(string $raw): string
    {
        $cleaned = preg_replace('/["\\\\<>&\x00-\x1F]/u', '', $raw) ?? '';
        $cleaned = trim($cleaned);
        return mb_substr($cleaned, 0, 16);
    }
}

if (!function_exists('isValidRfidUid')) {
    function isValidRfidUid(string $uid): bool
    {
        return (bool)preg_match('/^[0-9A-F]{8,20}$/', $uid);
    }
}

if (!function_exists('ensureRfidTables')) {
    function ensureRfidTables(PDO $db): void
    {
        static $checked = false;
        if ($checked) {
            return;
        }
        $checked = true;

        $db->exec(
            "CREATE TABLE IF NOT EXISTS `rfid_cards` (
                `uid`            VARCHAR(20)  NOT NULL,
                `name`           VARCHAR(16)  NOT NULL DEFAULT '',
                `reservation_id` INT UNSIGNED DEFAULT NULL,
                `registered_by`  INT UNSIGNED DEFAULT NULL,
                `registered_at`  DATETIME     NOT NULL DEFAULT CURRENT_TIMESTAMP,
                PRIMARY KEY (`uid`),
                INDEX `idx_rfid_cards_res` (`reservation_id`)
            ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci"
        );

        $db->exec(
            "CREATE TABLE IF NOT EXISTS `rfid_checkins` (
                `id`             BIGINT UNSIGNED NOT NULL AUTO_INCREMENT,
                `device`         VARCHAR(40)     NOT NULL DEFAULT 'esp32-1',
                `uid`            VARCHAR(20)     NOT NULL,
                `name`           VARCHAR(40)     DEFAULT NULL,
                `reservation_id` INT UNSIGNED    DEFAULT NULL,
                `event`          ENUM('check_in','return','denied') NOT NULL,
                `occurred_at`    DATETIME        NOT NULL DEFAULT CURRENT_TIMESTAMP,
                `received_at`    DATETIME        NOT NULL DEFAULT CURRENT_TIMESTAMP,
                PRIMARY KEY (`id`),
                INDEX `idx_rfid_checkins_occurred` (`occurred_at` DESC),
                INDEX `idx_rfid_checkins_uid` (`uid`),
                INDEX `idx_rfid_checkins_event` (`event`)
            ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci"
        );
    }
}

if (!function_exists('recordRfidDeviceHeartbeat')) {
    /**
     * Records the ESP32's latest sync/tap timestamp in system_settings
     * so admin/rfid.php can display a real-time Online/Offline status.
     */
    function recordRfidDeviceHeartbeat(PDO $db, string $device = 'esp32-1'): void
    {
        try {
            $nowStr = date('Y-m-d H:i:s');
            $dev    = mb_substr(trim($device) ?: 'esp32-1', 0, 40);
            $stmt   = $db->prepare(
                "INSERT INTO system_settings (setting_key, setting_value, setting_group)
                 VALUES (?, ?, 'iot')
                 ON DUPLICATE KEY UPDATE setting_value = VALUES(setting_value)"
            );
            $stmt->execute(['rfid_last_seen_at', $nowStr]);
            $stmt->execute(['rfid_last_device', $dev]);
        } catch (Throwable $e) {
            // Non-fatal: never block ESP32 responses if settings table is unavailable
        }
    }
}

if (!function_exists('getRfidDeviceStatus')) {
    /**
     * Returns live ESP32 connectivity metadata.
     * Online threshold: 35 seconds (ESP32 polls GET /api/cards every 15s).
     */
    function getRfidDeviceStatus(PDO $db): array
    {
        $lastSeen = null;
        $device   = 'esp32-1';
        try {
            $stmt = $db->prepare(
                "SELECT setting_key, setting_value
                 FROM system_settings
                 WHERE setting_key IN ('rfid_last_seen_at', 'rfid_last_device')"
            );
            $stmt->execute();
            foreach ($stmt->fetchAll() as $row) {
                if ($row['setting_key'] === 'rfid_last_seen_at' && trim((string)$row['setting_value']) !== '') {
                    $lastSeen = trim((string)$row['setting_value']);
                } elseif ($row['setting_key'] === 'rfid_last_device' && trim((string)$row['setting_value']) !== '') {
                    $device = trim((string)$row['setting_value']);
                }
            }
        } catch (Throwable $e) {
            // Fall through with defaults
        }

        if ($lastSeen === null) {
            return [
                'online'       => false,
                'device'       => $device,
                'last_seen_at' => null,
                'last_seen_ph' => null,
                'seconds_ago'  => null,
            ];
        }

        $ts = strtotime($lastSeen);
        if (!$ts) {
            return [
                'online'       => false,
                'device'       => $device,
                'last_seen_at' => $lastSeen,
                'last_seen_ph' => $lastSeen,
                'seconds_ago'  => null,
            ];
        }

        $ago = max(0, time() - $ts);
        return [
            'online'       => ($ago <= 35),
            'device'       => $device,
            'last_seen_at' => date('c', $ts),
            'last_seen_ph' => date('M j, Y g:i:s A', $ts),
            'seconds_ago'  => $ago,
        ];
    }
}
