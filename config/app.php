<?php
declare(strict_types=1);

// Load a local .env file without requiring Composer or a third-party package.
$envFile = dirname(__DIR__) . '/.env';
if (is_file($envFile) && is_readable($envFile)) {
    $parsed = parse_ini_file($envFile, false, INI_SCANNER_RAW);
    if (is_array($parsed)) {
        foreach ($parsed as $key => $value) {
            if (getenv((string)$key) === false) {
                putenv($key . '=' . $value);
                $_ENV[$key] = $value;
            }
        }
    }
}

function app_env(string $key, string $default = ''): string {
    $value = getenv($key);
    return $value === false ? $default : (string)$value;
}

define('APP_NAME', 'LoyaltyLoop');
define('APP_BASE_URL', rtrim(app_env('APP_BASE_URL', '/customer-loyalty-system'), '/'));
define('APP_KEY', app_env('APP_KEY', 'change-this-development-key-before-deployment'));
define('DB_HOST', app_env('DB_HOST', '127.0.0.1'));
define('DB_PORT', app_env('DB_PORT', '3306'));
define('DB_NAME', app_env('DB_NAME', 'loyalty_rewards'));
define('DB_USER', app_env('DB_USER', 'root'));
define('DB_PASS', app_env('DB_PASS', ''));
date_default_timezone_set('Asia/Kolkata');
