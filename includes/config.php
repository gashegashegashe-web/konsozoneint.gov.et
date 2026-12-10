<?php
/**
 * Konso Zone Innovation and Technology Office
 * System Configuration File
 * Compatible with XAMPP, cPanel, Plesk, Apache, LiteSpeed & Nginx
 */

// Prevent direct execution if outside application
if (session_status() === PHP_SESSION_NONE) {
    ini_set('session.cookie_httponly', 1);
    ini_set('session.use_only_cookies', 1);
    ini_set('session.use_strict_mode', 1);
    ini_set('session.cookie_samesite', 'Lax');
    $isHttps = !empty($_SERVER['HTTPS']) && $_SERVER['HTTPS'] !== 'off';
    session_set_cookie_params([
        'httponly' => true,
        'secure' => $isHttps,
        'samesite' => 'Lax',
        'path' => '/'
    ]);
    session_start();
}

require_once __DIR__ . '/language.php';

// ----------------------------------------------------
// DATABASE CREDENTIALS (XAMPP Default vs Production)
// ----------------------------------------------------
$appEnvironment = strtolower(trim((string) (getenv('APP_ENV') ?: 'development')));
$serverName = strtolower((string) ($_SERVER['SERVER_NAME'] ?? ''));
$isLocalDevelopment = in_array($serverName, ['localhost', '127.0.0.1'], true)
    || (PHP_SAPI === 'cli' && $serverName === '');
if ($appEnvironment === 'production') {
    $isLocalDevelopment = false;
}

$databaseHost = getenv('DB_HOST');
$databaseName = getenv('DB_NAME');
$databaseUser = getenv('DB_USER');
$databasePassword = getenv('DB_PASS');
// For hosts without environment variables, set the production values in this array on the server.
$databaseConfig = [
    'host' => is_string($databaseHost) ? $databaseHost : '',
    'name' => is_string($databaseName) ? $databaseName : '',
    'user' => is_string($databaseUser) ? $databaseUser : '',
    'password' => is_string($databasePassword) ? $databasePassword : '',
];

if ($isLocalDevelopment) {
    $databaseConfig['host'] = $databaseConfig['host'] !== '' ? $databaseConfig['host'] : '127.0.0.1';
    $databaseConfig['name'] = $databaseConfig['name'] !== '' ? $databaseConfig['name'] : 'konso_karat_innovation_db';
    $databaseConfig['user'] = $databaseConfig['user'] !== '' ? $databaseConfig['user'] : 'root';
} else {
    $missingDatabaseSettings = [];
    foreach (['host', 'name', 'user', 'password'] as $setting) {
        if ($databaseConfig[$setting] === '') {
            $missingDatabaseSettings[] = 'DB_' . strtoupper($setting);
        }
    }
    if ($databaseConfig['user'] === 'root') {
        $missingDatabaseSettings[] = 'a dedicated non-root DB_USER';
    }
    if ($missingDatabaseSettings !== []) {
        error_log('Production database configuration is incomplete or unsafe: ' . implode(', ', $missingDatabaseSettings));
        http_response_code(500);
        exit('The portal is temporarily unavailable due to a server configuration issue.');
    }
}

define('DB_HOST', $databaseConfig['host']);
define('DB_NAME', $databaseConfig['name']);
define('DB_USER', $databaseConfig['user']);
define('DB_PASS', $databaseConfig['password']);
define('DB_CHARSET', 'utf8mb4');

// ----------------------------------------------------
// APPLICATION PATHS & URLS
// ----------------------------------------------------
// Detect the application URL when hosted at the domain root or in a subdirectory.
$protocol = (!empty($_SERVER['HTTPS']) && $_SERVER['HTTPS'] !== 'off' || (isset($_SERVER['SERVER_PORT']) && $_SERVER['SERVER_PORT'] == 443)) ? "https://" : "http://";
$host = $_SERVER['SERVER_NAME'] ?? 'localhost';
$serverPort = (int)($_SERVER['SERVER_PORT'] ?? 0);
if ($serverPort !== 0 && !in_array($serverPort, [80, 443], true)) {
    $host .= ':' . $serverPort;
}
$scriptDir = str_replace('\\', '/', dirname($_SERVER['SCRIPT_NAME']));
$basePath = preg_replace('#/admin$#', '', $scriptDir);
$basePath = rtrim($basePath, '/');

define('BASE_URL', $protocol . $host . $basePath . '/');
define('ADMIN_URL', BASE_URL . 'admin/');
define('UPLOADS_URL', BASE_URL . 'uploads/');
define('ROOT_PATH', dirname(__DIR__) . '/');
define('UPLOADS_PATH', ROOT_PATH . 'uploads/');

// ----------------------------------------------------
// INSTITUTIONAL METADATA
// ----------------------------------------------------
define('APP_NAME_EN', 'Konso Zone Innovation Technology Office');
define('APP_NAME_AM', 'ኮንሶ ዞን ኢኖቬሽንና ቴክኖሎጂ ጽ/ቤት');
define('APP_SHORT_NAME', 'KZIT Department');
define('ORG_LOCATION', 'Konso Zone, South Ethiopia Regional State');
define('REGIONAL_BUREAU_NAME', 'South Ethiopia Regional State Innovation & Technology Bureau');
define('REGIONAL_BUREAU_URL', 'https://seitb.gov.et/');
define('NATIONAL_MINT_NAME', 'Federal Democratic Republic of Ethiopia Ministry of Innovation and Technology (MInT)');
define('NATIONAL_MINT_URL', 'http://www.mint.gov.et/');
define('OFFICE_FACEBOOK_URL', 'https://www.facebook.com/profile.php?id=61596765226934');
define('OFFICE_TELEGRAM_URL', 'https://t.me/kzInTD');
define('OFFICE_WEBSITE_URL', 'https://konsozoneint.gov.et/');

// ----------------------------------------------------
// SYSTEM SETTINGS
// ----------------------------------------------------
define('DEFAULT_LANG', 'en'); // 'en' or 'am'
define('MAX_UPLOAD_SIZE', 10 * 1024 * 1024); // 10MB
define('ALLOWED_IMAGE_EXT', ['jpg', 'jpeg', 'png', 'webp', 'gif']);
define('ALLOWED_DOC_EXT', ['pdf', 'doc', 'docx', 'zip', 'xlsx']);

// Error Reporting: Show in development, log in production
ini_set('display_errors', 0);
ini_set('log_errors', 1);
error_reporting(E_ALL);
