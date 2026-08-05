<?php
// ============================================================
//  config/database.php — Centralized Database Configuration
// ============================================================

// Database credentials
define('DB_HOST',    '127.0.0.1');
define('DB_NAME',    'startup_db');
define('DB_USER',    'root');
define('DB_PASS',    '');
define('DB_CHARSET', 'utf8mb4');

/**
 * Returns a singleton PDO connection instance.
 * Call getPDO() anywhere after requiring this file.
 */
function getPDO(): PDO
{
    static $pdo = null;

    if ($pdo === null) {
        $dsn     = "mysql:host=" . DB_HOST . ";dbname=" . DB_NAME . ";charset=" . DB_CHARSET;
        $options = [
            PDO::ATTR_ERRMODE            => PDO::ERRMODE_EXCEPTION,
            PDO::ATTR_DEFAULT_FETCH_MODE => PDO::FETCH_ASSOC,
            PDO::ATTR_EMULATE_PREPARES   => false,
        ];

        try {
            $pdo = new PDO($dsn, DB_USER, DB_PASS, $options);
        } catch (PDOException $e) {
            // In production, log the error instead of displaying it
            error_log('DB Connection failed: ' . $e->getMessage());
            die(json_encode([
                'success' => false,
                'message' => 'Database connection failed. Please try again later.',
            ]));
        }
    }

    return $pdo;
}

// Immediately expose $pdo for files that use the variable directly
$pdo = getPDO();
