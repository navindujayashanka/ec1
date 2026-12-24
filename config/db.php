<?php


declare(strict_types=1);

if (!defined('NOVAMART_INIT')) {
    define('NOVAMART_INIT', true);
}

$isHttps = (!empty($_SERVER['HTTPS']) && $_SERVER['HTTPS'] !== 'off')
    || (isset($_SERVER['SERVER_PORT']) && (int)$_SERVER['SERVER_PORT'] === 443);
$scheme = $isHttps ? 'https' : 'http';
$host   = $_SERVER['HTTP_HOST'] ?? 'localhost';

$docRoot   = str_replace('\\', '/', realpath($_SERVER['DOCUMENT_ROOT'] ?? '') ?: '');
$appRoot   = str_replace('\\', '/', realpath(dirname(__DIR__)) ?: '');
$basePath  = '';
if ($docRoot !== '' && str_starts_with($appRoot, $docRoot)) {
    $basePath = rtrim(substr($appRoot, strlen($docRoot)), '/');
}
if ($basePath === false) {
    $basePath = '';
}

define('APP_NAME', 'NovaMart');
define('APP_TAGLINE', 'Next-Gen Smart Marketplace');
define('APP_BASE_PATH', $basePath); // e.g. '/ec1'
define('APP_URL', $scheme . '://' . $host . $basePath);
define('APP_ROOT', dirname(__DIR__));
define('UPLOAD_DIR', APP_ROOT . '/assets/uploads');
define('UPLOAD_URL', APP_BASE_PATH . '/assets/uploads');
define('CURRENCY_SYMBOL', 'Rs.');
define('CURRENCY_CODE', 'PKR');

require_once __DIR__ . '/dev_vault.php';
$__dbOverride = dev_load_db_override();

// ── Database credentials ───────────────────────────────────────────────────
// Priority order: encrypted override (set via developer.php) → these defaults.
// Defaults = local XAMPP. For live hosting, use developer.php to save an encrypted override.
define('DB_HOST',    $__dbOverride['host']    ?? '127.0.0.1');
define('DB_PORT',    $__dbOverride['port']    ?? '3306');
define('DB_NAME',    $__dbOverride['dbname']  ?? 'novamart_db');
define('DB_USER',    $__dbOverride['user']    ?? 'root');
define('DB_PASS',    $__dbOverride['pass']    ?? '1234');
define('DB_CHARSET', $__dbOverride['charset'] ?? 'utf8mb4');

define('GEMINI_API_KEY', 'AQ.Ab8RN6Ijo8AiUoy1QIifQyUvNob6PQqfRGI5X8Z_gdAif6Ifkw');
define('GEMINI_MODEL', 'gemini-2.0-flash');
define('DEPLOY_API_KEY', 'eV80th6UmqkqGjtLY2b7IA==');

define('FIREBASE_CONFIG', [
    'apiKey'            => 'AIzaSyBXLQ1bJckG6CauewK4Yv1avgOlv4mo9lw',
    'authDomain'        => 'project263-fcab3.firebaseapp.com',
    'databaseURL'       => 'https://project263-fcab3-default-rtdb.firebaseio.com',
    'projectId'         => 'project263-fcab3',
    'storageBucket'     => 'project263-fcab3.firebasestorage.app',
    'messagingSenderId' => '1021325301498',
    'appId'             => '1:1021325301498:web:46410ca5446909277a9b43',
]);

define('SHIPPING_STANDARD_FEE', 250.00);
define('SHIPPING_EXPRESS_FEE', 550.00);
define('FREE_SHIPPING_THRESHOLD', 5000.00);

error_reporting(E_ALL);
ini_set('display_errors', '0');
ini_set('log_errors', '1');
ini_set('default_charset', 'UTF-8');
@ini_set('mbstring.internal_encoding', 'UTF-8');
setlocale(LC_ALL, 'C');           // force C locale — prevents server regional settings from affecting number_format
date_default_timezone_set('Asia/Karachi');

// Send UTF-8 Content-Type on every HTML request before any output
if (PHP_SAPI !== 'cli' && !headers_sent()) {
    header('Content-Type: text/html; charset=utf-8');
}

foreach (['products', 'payments', 'deliveries', 'avatars'] as $sub) {
    $dir = UPLOAD_DIR . '/' . $sub;
    if (!is_dir($dir)) {
        @mkdir($dir, 0775, true);
    }
}

function db(): PDO
{
    static $pdo = null;
    if ($pdo instanceof PDO) {
        return $pdo;
    }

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
    ];

    try {
        $pdo = new PDO($dsn, DB_USER, DB_PASS, $options);
    } catch (PDOException $e) {
        error_log('Database connection failed: ' . $e->getMessage());
        http_response_code(500);
        if (str_contains($_SERVER['REQUEST_URI'] ?? '', '/api/')) {
            header('Content-Type: application/json; charset=utf-8');
            echo json_encode([
                'ok' => false,
                'error' => 'Database connection failed. Please import database.sql in phpMyAdmin and verify config/db.php.',
            ]);
            exit;
        }
        echo '<!DOCTYPE html><html lang="en"><head><meta charset="UTF-8"><title>Database Setup Required</title>'
            . '<style>body{background:#0b1120;color:#e2e8f0;font-family:system-ui,sans-serif;display:grid;place-items:center;min-height:100vh;margin:0;padding:20px}'
            . '.box{max-width:560px;background:#111827;border:1px solid #1e293b;border-radius:16px;padding:32px;box-shadow:0 20px 50px rgba(0,0,0,.5)}'
            . 'h1{color:#06b6d4;margin-top:0;font-size:1.5rem}code{background:#1e293b;padding:2px 6px;border-radius:6px;color:#f59e0b}</style></head>'
            . '<body><div class="box"><h1>Database Not Connected</h1>'
            . '<p>Could not connect to MySQL database <code>' . htmlspecialchars(DB_NAME) . '</code>.</p>'
            . '<ol><li>Start <strong>Apache</strong> and <strong>MySQL</strong> in XAMPP Control Panel.</li>'
            . '<li>Open <code>http://localhost/phpmyadmin</code> and import <code>database.sql</code>.</li>'
            . '<li>Refresh this page.</li></ol></div></body></html>';
        exit;
    }

    return $pdo;
}
