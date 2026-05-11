<?php
// ============================================================
//  /config/db.php — PDO Database Connection
// ============================================================

define('DB_HOST', 'localhost');
define('DB_NAME', 'food_system');
define('DB_USER', 'root');       // ← change to your MySQL user
define('DB_PASS', '');           // ← change to your MySQL password
define('DB_CHAR', 'utf8mb4');

/**
 * Returns a singleton PDO instance.
 * Throws a PDOException on connection failure (caught at call site).
 */
function get_pdo(): PDO
{
    static $pdo = null;

    if ($pdo === null) {
        $dsn = sprintf(
            'mysql:host=%s;dbname=%s;charset=%s',
            DB_HOST, DB_NAME, DB_CHAR
        );

        $options = [
            PDO::ATTR_ERRMODE            => PDO::ERRMODE_EXCEPTION,
            PDO::ATTR_DEFAULT_FETCH_MODE => PDO::FETCH_ASSOC,
            PDO::ATTR_EMULATE_PREPARES   => false,
        ];

        $pdo = new PDO($dsn, DB_USER, DB_PASS, $options);
    }

    return $pdo;
}
