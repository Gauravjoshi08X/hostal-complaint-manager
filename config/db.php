<?php
define('DB_HOST', '127.0.0.1');
define('DB_USER', 'lab');
define('DB_PASS', 'lab');
define('DB_NAME', 'lab');

// Auto-detect base URL — works whether project is at root or in a subfolder
// e.g. http://localhost/hostel-complaint-system  OR  http://localhost
if (!defined('BASE_URL')) {
    $scriptDir  = str_replace('\\', '/', dirname($_SERVER['SCRIPT_NAME']));
    // Walk up from the current script to the project root (where index.php lives)
    $docRoot    = str_replace('\\', '/', realpath(__DIR__ . '/..'));
    $serverRoot = str_replace('\\', '/', realpath($_SERVER['DOCUMENT_ROOT']));
    $subPath    = str_replace($serverRoot, '', $docRoot);
    $subPath    = rtrim($subPath, '/');
    $scheme     = (!empty($_SERVER['HTTPS']) && $_SERVER['HTTPS'] !== 'off') ? 'https' : 'http';
    $host       = $_SERVER['HTTP_HOST'];
    define('BASE_URL', $scheme . '://' . $host . $subPath);
}

function getDB() {
    static $pdo = null;
    if ($pdo === null) {
        try {
            $dsn = "mysql:host=" . DB_HOST . ";dbname=" . DB_NAME . ";charset=utf8mb4";
            $pdo = new PDO($dsn, DB_USER, DB_PASS, [
                PDO::ATTR_ERRMODE            => PDO::ERRMODE_EXCEPTION,
                PDO::ATTR_DEFAULT_FETCH_MODE => PDO::FETCH_ASSOC,
                PDO::ATTR_EMULATE_PREPARES   => false,
            ]);
        } catch (PDOException $e) {
            die(json_encode(['error' => 'Database connection failed.']));
        }
    }
    return $pdo;
}
