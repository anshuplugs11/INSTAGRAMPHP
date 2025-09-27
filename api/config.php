<?php
// Database Configuration
define('DB_HOST', 'localhost');
define('DB_NAME', 'instagram_api');
define('DB_USER', 'root');
define('DB_PASS', '');
define('DB_CHARSET', 'utf8mb4');

// Rate Limiting Configuration
define('MAX_REQUESTS_PER_MINUTE', 1000); // Very high limit for unlimited feel
define('MAX_REQUESTS_PER_HOUR', 50000);
define('MAX_REQUESTS_PER_DAY', 1000000);
define('MAX_USERS_PER_REQUEST', 50);

// Cache Configuration
define('CACHE_DURATION', 3600); // 1 hour cache
define('CACHE_CLEANUP_INTERVAL', 86400); // 24 hours

// Proxy Configuration
define('PROXY_ROTATION_INTERVAL', 10); // Rotate proxy every 10 requests
define('PROXY_TIMEOUT', 30); // 30 seconds timeout
define('PROXY_RETRY_ATTEMPTS', 3);

// Instagram Configuration
define('USER_AGENT', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/120.0.0.0 Safari/537.36');
define('REQUEST_DELAY_MIN', 0.5); // Minimum delay between requests
define('REQUEST_DELAY_MAX', 2.0); // Maximum delay between requests

// API Configuration
define('API_VERSION', '1.0.0');
define('DEBUG_MODE', false);

// Error Reporting
if (DEBUG_MODE) {
    error_reporting(E_ALL);
    ini_set('display_errors', 1);
} else {
    error_reporting(0);
    ini_set('display_errors', 0);
}

// Timezone
date_default_timezone_set('UTC');
?>
