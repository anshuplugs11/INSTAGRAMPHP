<?php
// Test script for the Instagram API
require_once 'config.php';

echo "Instagram API Test Script\n";
echo "========================\n\n";

// Test database connection
try {
    require_once 'classes/Database.php';
    $db = new Database();
    echo "✓ Database connection: PASSED\n";
} catch (Exception $e) {
    echo "✗ Database connection: FAILED - " . $e->getMessage() . "\n";
    exit(1);
}

// Test proxy manager
try {
    require_once 'classes/ProxyManager.php';
    $proxyManager = new ProxyManager($db);
    echo "✓ Proxy Manager: PASSED\n";
    echo "  - Total proxies: " . $proxyManager->getProxyCount() . "\n";
    echo "  - Active proxies: " . $proxyManager->getActiveProxyCount() . "\n";
} catch (Exception $e) {
    echo "✗ Proxy Manager: FAILED - " . $e->getMessage() . "\n";
}

// Test rate limiter
try {
    require_once 'classes/RateLimiter.php';
    $rateLimiter = new RateLimiter($db);
    echo "✓ Rate Limiter: PASSED\n";
    echo "  - Can make request: " . ($rateLimiter->canMakeRequest() ? 'YES' : 'NO') . "\n";
    echo "  - Is unlimited: " . ($rateLimiter->isUnlimited() ? 'YES' : 'NO') . "\n";
} catch (Exception $e) {
    echo "✗ Rate Limiter: FAILED - " . $e->getMessage() . "\n";
}

// Test Instagram scraper
try {
    require_once 'classes/InstagramScraper.php';
    $scraper = new InstagramScraper($proxyManager);
    echo "✓ Instagram Scraper: PASSED\n";
} catch (Exception $e) {
    echo "✗ Instagram Scraper: FAILED - " . $e->getMessage() . "\n";
}

// Test API endpoint
echo "\nTesting API Endpoint:\n";
echo "====================\n";

$testUrl = "http://" . $_SERVER['HTTP_HOST'] . dirname($_SERVER['REQUEST_URI']) . "/multi-ig-profile.php?usernames=test";
echo "Test URL: $testUrl\n";

// Test with cURL
$ch = curl_init();
curl_setopt($ch, CURLOPT_URL, $testUrl);
curl_setopt($ch, CURLOPT_RETURNTRANSFER, true);
curl_setopt($ch, CURLOPT_TIMEOUT, 30);
curl_setopt($ch, CURLOPT_FOLLOWLOCATION, true);

$response = curl_exec($ch);
$httpCode = curl_getinfo($ch, CURLINFO_HTTP_CODE);
$error = curl_error($ch);
curl_close($ch);

if ($error) {
    echo "✗ API Test: FAILED - cURL Error: $error\n";
} else {
    echo "✓ API Test: HTTP $httpCode\n";
    
    $data = json_decode($response, true);
    if ($data) {
        echo "  - Response format: VALID JSON\n";
        echo "  - Success: " . ($data['success'] ? 'YES' : 'NO') . "\n";
        if (isset($data['data'])) {
            echo "  - Data count: " . count($data['data']) . "\n";
        }
        if (isset($data['errors'])) {
            echo "  - Errors: " . count($data['errors']) . "\n";
        }
    } else {
        echo "  - Response format: INVALID JSON\n";
        echo "  - Raw response: " . substr($response, 0, 200) . "...\n";
    }
}

echo "\nConfiguration Summary:\n";
echo "=====================\n";
echo "Max requests per minute: " . MAX_REQUESTS_PER_MINUTE . "\n";
echo "Max requests per hour: " . MAX_REQUESTS_PER_HOUR . "\n";
echo "Max requests per day: " . MAX_REQUESTS_PER_DAY . "\n";
echo "Cache duration: " . CACHE_DURATION . " seconds\n";
echo "Max users per request: " . MAX_USERS_PER_REQUEST . "\n";
echo "Debug mode: " . (DEBUG_MODE ? 'ON' : 'OFF') . "\n";

echo "\nNext Steps:\n";
echo "===========\n";
echo "1. Add your residential proxies to proxies.txt\n";
echo "2. Test with real usernames: /api/multi-ig-profile.php?usernames=anshu\n";
echo "3. Monitor via admin dashboard: /api/admin.php\n";
echo "4. Check logs for any issues\n";

echo "\nTest completed!\n";
?>
