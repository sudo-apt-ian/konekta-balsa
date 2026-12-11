<?php
/**
 * ============================================================
 * WAVERESERVE — Database Connection
 * ============================================================
 * PDO connection with prepared statement support.
 * Uses MySQLi-compatible error handling for XAMPP.
 * ============================================================
 */

// Optional custom credentials file (ideal for production / Hostinger deployment)
$customConfigFile = __DIR__ . '/db_credentials.php';
if (file_exists($customConfigFile)) {
    require_once $customConfigFile;
}

// Database credentials (reads custom definitions or environment variables, defaults to local XAMPP)
if (!defined('DB_HOST')) define('DB_HOST', getenv('DB_HOST') ?: 'localhost');
if (!defined('DB_PORT')) define('DB_PORT', getenv('DB_PORT') ?: '3306');
if (!defined('DB_NAME')) define('DB_NAME', getenv('DB_NAME') ?: 'konekta_balsa_db');
if (!defined('DB_USER')) define('DB_USER', getenv('DB_USER') ?: 'root');
if (!defined('DB_PASS')) define('DB_PASS', getenv('DB_PASS') !== false ? getenv('DB_PASS') : '');
if (!defined('DB_CHARSET')) define('DB_CHARSET', 'utf8mb4');
if (!defined('DB_TIMEZONE')) define('DB_TIMEZONE', getenv('DB_TIMEZONE') ?: '+08:00');

/**
 * Get PDO database connection.
 * Returns a singleton PDO instance.
 *
 * @return PDO
 * @throws PDOException on connection failure
 */
function getDBConnection(): PDO
{
    static $pdo = null;

    if ($pdo === null) {
        $dsn = sprintf(
            'mysql:host=%s;port=%s;dbname=%s;charset=%s',
            DB_HOST,
            DB_PORT,
            DB_NAME,
            DB_CHARSET
        );

        $options = [
            PDO::ATTR_ERRMODE            => PDO::ERRMODE_EXCEPTION,
            PDO::ATTR_DEFAULT_FETCH_MODE => PDO::FETCH_ASSOC,
            PDO::ATTR_EMULATE_PREPARES   => false,
            PDO::MYSQL_ATTR_INIT_COMMAND => "SET NAMES utf8mb4 COLLATE utf8mb4_unicode_ci",
        ];

        try {
            $pdo = new PDO($dsn, DB_USER, DB_PASS, $options);
            // Sync MySQL session timezone with PHP's Asia/Manila (+08:00) so
            // CURRENT_TIMESTAMP and NOW() match local Philippine time on any host.
            $tz = preg_match('/^[+-](?:0\d|1[0-4]):[0-5]\d$/', DB_TIMEZONE) ? DB_TIMEZONE : '+08:00';
            $pdo->exec("SET time_zone = '{$tz}'");
        } catch (PDOException $e) {
            // In production, log this instead of displaying
            error_log('WaveReserve DB Error: ' . $e->getMessage());
            die('Database connection failed. Please verify your database settings in config/database.php or config/db_credentials.php and ensure MySQL is running.');
        }
    }

    return $pdo;
}

/**
 * Shortcut: get PDO connection.
 * Usage: $db = db();
 *
 * @return PDO
 */
function db(): PDO
{
    return getDBConnection();
}
