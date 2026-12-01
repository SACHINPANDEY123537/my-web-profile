<?php
/**
 * PDO database connection (singleton).
 * All queries in this project use prepared statements.
 */

require_once dirname(__DIR__) . '/config/config.php';

function db(): PDO
{
    static $pdo = null;

    if ($pdo instanceof PDO) {
        return $pdo;
    }

    $dsn = sprintf(
        'mysql:host=%s;port=%s;dbname=%s;charset=utf8mb4',
        DB_HOST,
        DB_PORT,
        DB_NAME
    );

    $options = [
        PDO::ATTR_ERRMODE            => PDO::ERRMODE_EXCEPTION,
        PDO::ATTR_DEFAULT_FETCH_MODE => PDO::FETCH_ASSOC,
        PDO::ATTR_EMULATE_PREPARES   => false,   // real prepared statements
        PDO::ATTR_STRINGIFY_FETCHES  => false,
    ];

    try {
        $pdo = new PDO($dsn, DB_USER, DB_PASS, $options);
    } catch (PDOException $e) {
        http_response_code(500);
        if (APP_DEBUG) {
            die('Database connection failed: ' . htmlspecialchars($e->getMessage()));
        }
        die(
            '<h1>Database unavailable</h1>' .
            '<p>Could not connect to the database. Check that MySQL is running in XAMPP '
            . 'and that <code>config/config.php</code> has the correct credentials, '
            . 'then import <code>database.sql</code>.</p>'
        );
    }

    return $pdo;
}
