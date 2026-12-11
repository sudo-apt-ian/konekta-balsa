<?php
/**
 * ============================================================
 * Production Database Credentials (InfinityFree / Hostinger)
 * ============================================================
 * INFINITYFREE SETUP:
 *   1. Open InfinityFree Client Area -> Your Account -> MySQL Databases
 *   2. Create a database (e.g. if0_12345678_wavereserve)
 *   3. Rename/copy this file to config/db_credentials.php
 *   4. Paste your 4 MySQL details from InfinityFree below:
 *        - DB_HOST: e.g. 'sql123.infinityfree.com' (NOT 'localhost'!)
 *        - DB_NAME: e.g. 'if0_12345678_wavereserve'
 *        - DB_USER: e.g. 'if0_12345678'
 *        - DB_PASS: your InfinityFree MySQL / Account password
 *
 * HOSTINGER SETUP:
 *   Use DB_HOST = 'localhost' and your hPanel MySQL credentials
 *   (or set DB_HOST/DB_NAME/DB_USER/DB_PASS as hPanel Environment Variables).
 * ============================================================
 */

define('DB_HOST', 'sqlXXX.infinityfree.com');
define('DB_PORT', '3306');
define('DB_NAME', 'if0_XXXXXXXX_wavereserve');
define('DB_USER', 'if0_XXXXXXXX');
define('DB_PASS', 'YOUR_INFINITYFREE_MYSQL_PASSWORD');
define('DB_CHARSET', 'utf8mb4');
