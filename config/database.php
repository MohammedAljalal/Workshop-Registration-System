<?php
// Database connection settings (supports local XAMPP and Railway / cloud environments)
$dbUrl = getenv('MYSQL_URL') ?: getenv('DATABASE_URL');
if ($dbUrl) {
    $parsed = parse_url($dbUrl);
    define('DB_HOST', $parsed['host'] ?? 'localhost');
    define('DB_PORT', (string)($parsed['port'] ?? 3306));
    define('DB_NAME', ltrim($parsed['path'] ?? '', '/'));
    define('DB_USER', $parsed['user'] ?? 'root');
    define('DB_PASS', $parsed['pass'] ?? '');
} else {
    define('DB_HOST', getenv('MYSQLHOST') ?: getenv('DB_HOST') ?: 'localhost');
    define('DB_PORT', getenv('MYSQLPORT') ?: getenv('DB_PORT') ?: '3306');
    define('DB_NAME', getenv('MYSQLDATABASE') ?: getenv('DB_NAME') ?: 'workshop_registration_system');
    define('DB_USER', getenv('MYSQLUSER') ?: getenv('DB_USER') ?: 'root');
    define('DB_PASS', getenv('MYSQLPASSWORD') ?: getenv('MYSQL_PASSWORD') ?: getenv('DB_PASS') ?: '');
}
define('DB_CHARSET', 'utf8mb4');

// Connect to MySQL using PDO
function getDB(): PDO
{
    static $pdo = null;

    if ($pdo === null) {
        $dsn = sprintf(
            'mysql:host=%s;port=%s;dbname=%s;charset=%s',
            DB_HOST, DB_PORT, DB_NAME, DB_CHARSET
        );

        $options = [
            PDO::ATTR_ERRMODE            => PDO::ERRMODE_EXCEPTION,
            PDO::ATTR_DEFAULT_FETCH_MODE => PDO::FETCH_ASSOC,
            PDO::ATTR_EMULATE_PREPARES   => false,
        ];

        try {
            $pdo = new PDO($dsn, DB_USER, DB_PASS, $options);
            checkAndMigrateDatabase($pdo);
        } catch (PDOException $e) {
            error_log('DB Connection Error: ' . $e->getMessage());
            die(renderDbError());
        }
    }

    return $pdo;
}

// Automatically create tables on fresh cloud deployments like Railway
function checkAndMigrateDatabase(PDO $pdo): void
{
    static $migrated = false;
    if ($migrated) return;
    $migrated = true;

    try {
        $stmt = $pdo->query("SHOW TABLES LIKE 'users'");
        if ($stmt && $stmt->rowCount() === 0) {
            $sqlFile = __DIR__ . '/../database/workshop_registration_system.sql';
            if (file_exists($sqlFile)) {
                $sql = file_get_contents($sqlFile);
                $sql = preg_replace('/CREATE DATABASE.*?;/is', '', $sql);
                $sql = preg_replace('/USE\s+`?[a-zA-Z0-9_]+`?;/is', '', $sql);
                $pdo->exec($sql);
            }
        }
    } catch (Exception $e) {
        error_log('Migration check note: ' . $e->getMessage());
    }
}

// Friendly fallback page when database is down
function renderDbError(): string
{
    return '<!DOCTYPE html><html lang="en"><head><meta charset="UTF-8">
<title>Service Unavailable</title>
<style>body{font-family:sans-serif;display:flex;align-items:center;justify-content:center;min-height:100vh;margin:0;background:#f8f9fa;}
.box{text-align:center;padding:2rem;background:#fff;border-radius:8px;box-shadow:0 2px 8px rgba(0,0,0,.1);}
h2{color:#1a2f4e;}p{color:#555;}</style>
</head><body><div class="box"><h2>Service Unavailable</h2>
<p>Unable to connect to the database. Please try again later.</p></div></body></html>';
}
