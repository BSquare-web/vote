<?php
// includes/db.php — PDO database connection (singleton)
require_once __DIR__ . '/config.php';

function getDB(): PDO {
    static $pdo = null;
    if ($pdo === null) {
        $dsn = "mysql:host=" . DB_HOST . ";port=" . DB_PORT . ";dbname=" . DB_NAME . ";charset=utf8mb4";
        $options = [
            PDO::ATTR_ERRMODE            => PDO::ERRMODE_EXCEPTION,
            PDO::ATTR_DEFAULT_FETCH_MODE => PDO::FETCH_ASSOC,
            PDO::ATTR_EMULATE_PREPARES   => false,  // OWASP: Disable emulated prepares
        ];
        try {
            $pdo = new PDO($dsn, DB_USER, DB_PASS, $options);
        } catch (PDOException $e) {
            // OWASP: Never expose DB errors to users
            error_log("DB Connection failed: " . $e->getMessage());
            die(json_encode(['error' => 'Database unavailable. Please try again later.']));
        }
    }
    return $pdo;
}
