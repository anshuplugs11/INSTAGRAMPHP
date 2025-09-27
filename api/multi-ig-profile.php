<?php
header('Content-Type: application/json');
header('Access-Control-Allow-Origin: *');
header('Access-Control-Allow-Methods: GET, POST, OPTIONS');
header('Access-Control-Allow-Headers: Content-Type, Authorization');

// Handle preflight requests
if ($_SERVER['REQUEST_METHOD'] === 'OPTIONS') {
    http_response_code(200);
    exit();
}

// Configuration
require_once 'config.php';
require_once 'classes/ProxyManager.php';
require_once 'classes/RateLimiter.php';
require_once 'classes/InstagramScraper.php';
require_once 'classes/Database.php';

class MultiIGProfileAPI {
    private $proxyManager;
    private $rateLimiter;
    private $instagramScraper;
    private $database;
    
    public function __construct() {
        $this->database = new Database();
        $this->proxyManager = new ProxyManager($this->database);
        $this->rateLimiter = new RateLimiter($this->database);
        $this->instagramScraper = new InstagramScraper($this->proxyManager);
    }
    
    public function handleRequest() {
        try {
            if ($_SERVER['REQUEST_METHOD'] !== 'GET') {
                throw new Exception('Only GET method is allowed');
            }
            
            $usernames = $_GET['usernames'] ?? '';
            if (empty($usernames)) {
                throw new Exception('usernames parameter is required');
            }
            
            // Parse usernames (comma-separated or single)
            $usernameList = array_map('trim', explode(',', $usernames));
            $usernameList = array_filter($usernameList, function($username) {
                return !empty($username) && preg_match('/^[a-zA-Z0-9._]+$/', $username);
            });
            
            if (empty($usernameList)) {
                throw new Exception('No valid usernames provided');
            }
            
            // Limit to prevent abuse
            if (count($usernameList) > MAX_USERS_PER_REQUEST) {
                throw new Exception('Too many usernames. Maximum ' . MAX_USERS_PER_REQUEST . ' allowed per request');
            }
            
            $results = [];
            $errors = [];
            
            foreach ($usernameList as $username) {
                try {
                    // Check rate limiting
                    if (!$this->rateLimiter->canMakeRequest($username)) {
                        $errors[] = "Rate limited for username: $username";
                        continue;
                    }
                    
                    // Check cache first
                    $cached = $this->database->getCachedProfile($username);
                    if ($cached && (time() - $cached['cached_at']) < CACHE_DURATION) {
                        $results[] = $cached['data'];
                        continue;
                    }
                    
                    // Scrape fresh data
                    $profileData = $this->instagramScraper->getProfile($username);
                    
                    if ($profileData) {
                        // Cache the result
                        $this->database->cacheProfile($username, $profileData);
                        
                        // Update rate limiting
                        $this->rateLimiter->recordRequest($username);
                        
                        $results[] = $profileData;
                    } else {
                        $errors[] = "Failed to fetch profile for: $username";
                    }
                    
                } catch (Exception $e) {
                    $errors[] = "Error for $username: " . $e->getMessage();
                }
            }
            
            $response = [
                'success' => true,
                'data' => $results,
                'errors' => $errors,
                'timestamp' => time(),
                'total_found' => count($results),
                'total_requested' => count($usernameList)
            ];
            
            echo json_encode($response, JSON_PRETTY_PRINT);
            
        } catch (Exception $e) {
            http_response_code(400);
            echo json_encode([
                'success' => false,
                'error' => $e->getMessage(),
                'timestamp' => time()
            ], JSON_PRETTY_PRINT);
        }
    }
}

// Initialize and handle request
$api = new MultiIGProfileAPI();
$api->handleRequest();
?>
