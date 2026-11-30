<?php
// Application settings

define('APP_NAME',    'Workshop Registration System');
define('APP_VERSION', '1.0.0');
define('APP_ENV',     'development'); // set to production for live deployment

// Base URL for links and assets (auto-detects local XAMPP and cloud hosting like Railway)
if (!defined('BASE_URL')) {
    $envUrl = getenv('APP_URL') ?: getenv('RAILWAY_PUBLIC_DOMAIN');
    if ($envUrl) {
        if (!str_starts_with($envUrl, 'http://') && !str_starts_with($envUrl, 'https://')) {
            $envUrl = 'https://' . $envUrl;
        }
        define('BASE_URL', rtrim($envUrl, '/'));
    } elseif (isset($_SERVER['HTTP_HOST'])) {
        $isHttps = (!empty($_SERVER['HTTPS']) && $_SERVER['HTTPS'] !== 'off') ||
                   ($_SERVER['SERVER_PORT'] ?? 80) == 443 ||
                   (isset($_SERVER['HTTP_X_FORWARDED_PROTO']) && $_SERVER['HTTP_X_FORWARDED_PROTO'] === 'https');
        $protocol = $isHttps ? 'https' : 'http';

        // Use forwarded host from reverse proxies if available
        $host = $_SERVER['HTTP_X_FORWARDED_HOST'] ?? $_SERVER['HTTP_HOST'];

        // Remove container internal port (e.g. 8080) when behind SSL proxy
        if ($isHttps || isset($_SERVER['HTTP_X_FORWARDED_HOST'])) {
            $hostParts = explode(':', $host);
            $host = $hostParts[0];
        }

        $uri      = $_SERVER['REQUEST_URI'] ?? '';
        $subPath  = str_contains($uri, '/workshop-registration-system') ? '/workshop-registration-system' : '';
        define('BASE_URL', $protocol . '://' . $host . $subPath);
    } else {
        define('BASE_URL', 'http://localhost/workshop-registration-system');
    }
}

// Session timeout (1 hour)
define('SESSION_LIFETIME', 3600);

// Pagination limit
define('ITEMS_PER_PAGE', 10);

// Date and time formats
define('DATE_FORMAT',     'd M Y');
define('DATETIME_FORMAT', 'd M Y, h:i A');
define('TIME_FORMAT',     'h:i A');

// Error reporting
if (APP_ENV === 'development') {
    ini_set('display_errors', 1);
    error_reporting(E_ALL);
} else {
    ini_set('display_errors', 0);
    error_reporting(0);
}
