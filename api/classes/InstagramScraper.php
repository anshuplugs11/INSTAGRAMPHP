<?php
class InstagramScraper {
    private $proxyManager;
    private $userAgent;
    private $cookies = [];
    
    public function __construct($proxyManager) {
        $this->proxyManager = $proxyManager;
        $this->userAgent = USER_AGENT;
    }
    
    public function getProfile($username) {
        $proxy = $this->proxyManager->getNextProxy();
        $attempts = 0;
        $maxAttempts = PROXY_RETRY_ATTEMPTS;
        
        while ($attempts < $maxAttempts) {
            try {
                $profileData = $this->scrapeProfile($username, $proxy);
                if ($profileData) {
                    $this->proxyManager->markProxySuccess($proxy);
                    return $profileData;
                }
            } catch (Exception $e) {
                if (DEBUG_MODE) {
                    error_log("Scraping attempt $attempts failed: " . $e->getMessage());
                }
            }
            
            $attempts++;
            if ($proxy) {
                $this->proxyManager->markProxyFailure($proxy);
            }
            
            // Get next proxy for retry
            $proxy = $this->proxyManager->getNextProxy();
            
            // Add delay between attempts
            if ($attempts < $maxAttempts) {
                sleep(rand(1, 3));
            }
        }
        
        return null;
    }
    
    private function scrapeProfile($username, $proxy = null) {
        $url = "https://www.instagram.com/$username/";
        
        $ch = curl_init();
        curl_setopt_array($ch, [
            CURLOPT_URL => $url,
            CURLOPT_RETURNTRANSFER => true,
            CURLOPT_FOLLOWLOCATION => true,
            CURLOPT_TIMEOUT => PROXY_TIMEOUT,
            CURLOPT_USERAGENT => $this->userAgent,
            CURLOPT_HTTPHEADER => [
                'Accept: text/html,application/xhtml+xml,application/xml;q=0.9,image/webp,*/*;q=0.8',
                'Accept-Language: en-US,en;q=0.5',
                'Accept-Encoding: gzip, deflate',
                'Connection: keep-alive',
                'Upgrade-Insecure-Requests: 1',
            ],
            CURLOPT_SSL_VERIFYPEER => false,
            CURLOPT_SSL_VERIFYHOST => false,
            CURLOPT_ENCODING => 'gzip,deflate',
            CURLOPT_HTTP_VERSION => CURL_HTTP_VERSION_2_0,
        ]);
        
        // Set proxy if available
        if ($proxy) {
            $proxyString = is_array($proxy) ? $proxy['proxy'] : $proxy;
            $this->setProxy($ch, $proxyString);
        }
        
        // Set cookies
        if (!empty($this->cookies)) {
            curl_setopt($ch, CURLOPT_COOKIE, $this->buildCookieString());
        }
        
        $response = curl_exec($ch);
        $httpCode = curl_getinfo($ch, CURLINFO_HTTP_CODE);
        $error = curl_error($ch);
        curl_close($ch);
        
        if ($error) {
            throw new Exception("cURL Error: $error");
        }
        
        if ($httpCode !== 200) {
            throw new Exception("HTTP Error: $httpCode");
        }
        
        return $this->parseProfileData($response, $username);
    }
    
    private function setProxy($ch, $proxyString) {
        $parts = explode(':', $proxyString);
        
        if (count($parts) >= 2) {
            $ip = $parts[0];
            $port = $parts[1];
            
            curl_setopt($ch, CURLOPT_PROXY, "$ip:$port");
            curl_setopt($ch, CURLOPT_PROXYTYPE, CURLPROXY_HTTP);
            
            // If proxy has authentication
            if (count($parts) >= 4) {
                $username = $parts[2];
                $password = $parts[3];
                curl_setopt($ch, CURLOPT_PROXYUSERPWD, "$username:$password");
            }
        }
    }
    
    private function parseProfileData($html, $username) {
        // Extract JSON data from script tags
        preg_match('/window\._sharedData\s*=\s*({.+?});/', $html, $matches);
        
        if (empty($matches[1])) {
            // Try alternative pattern
            preg_match('/"ProfilePage":\[{"user":({.+?})\}\]/', $html, $matches);
        }
        
        if (empty($matches[1])) {
            throw new Exception("Could not extract profile data");
        }
        
        $data = json_decode($matches[1], true);
        
        if (!$data) {
            throw new Exception("Invalid JSON data");
        }
        
        return $this->formatProfileData($data, $username);
    }
    
    private function formatProfileData($data, $username) {
        $profile = [
            'username' => $username,
            'full_name' => $data['full_name'] ?? '',
            'biography' => $data['biography'] ?? '',
            'external_url' => $data['external_url'] ?? '',
            'profile_pic_url' => $data['profile_pic_url'] ?? '',
            'profile_pic_url_hd' => $data['profile_pic_url_hd'] ?? '',
            'is_private' => $data['is_private'] ?? false,
            'is_verified' => $data['is_verified'] ?? false,
            'is_business' => $data['is_business'] ?? false,
            'is_business_category' => $data['is_business_category'] ?? '',
            'followers_count' => $data['edge_followed_by']['count'] ?? 0,
            'following_count' => $data['edge_follow']['count'] ?? 0,
            'media_count' => $data['edge_owner_to_timeline_media']['count'] ?? 0,
            'has_channel' => $data['has_channel'] ?? false,
            'highlight_reel_count' => $data['highlight_reel_count'] ?? 0,
            'has_ar_effects' => $data['has_ar_effects'] ?? false,
            'has_clips' => $data['has_clips'] ?? false,
            'has_guides' => $data['has_guides'] ?? false,
            'has_channel' => $data['has_channel'] ?? false,
            'requested_by_viewer' => $data['requested_by_viewer'] ?? false,
            'blocked_by_viewer' => $data['blocked_by_viewer'] ?? false,
            'restricted_by_viewer' => $data['restricted_by_viewer'] ?? false,
            'country_block' => $data['country_block'] ?? false,
            'scraped_at' => time(),
            'scraped_at_formatted' => date('Y-m-d H:i:s')
        ];
        
        // Add recent posts if available
        if (isset($data['edge_owner_to_timeline_media']['edges'])) {
            $profile['recent_posts'] = array_slice(
                array_map(function($post) {
                    return [
                        'id' => $post['node']['id'] ?? '',
                        'shortcode' => $post['node']['shortcode'] ?? '',
                        'thumbnail_url' => $post['node']['thumbnail_src'] ?? '',
                        'display_url' => $post['node']['display_url'] ?? '',
                        'is_video' => $post['node']['is_video'] ?? false,
                        'video_url' => $post['node']['video_url'] ?? '',
                        'likes_count' => $post['node']['edge_liked_by']['count'] ?? 0,
                        'comments_count' => $post['node']['edge_media_to_comment']['count'] ?? 0,
                        'taken_at_timestamp' => $post['node']['taken_at_timestamp'] ?? 0,
                        'taken_at_formatted' => isset($post['node']['taken_at_timestamp']) ? 
                            date('Y-m-d H:i:s', $post['node']['taken_at_timestamp']) : ''
                    ];
                }, $data['edge_owner_to_timeline_media']['edges']),
                0, 12 // Limit to 12 recent posts
            );
        }
        
        return $profile;
    }
    
    private function buildCookieString() {
        $cookies = [];
        foreach ($this->cookies as $name => $value) {
            $cookies[] = "$name=$value";
        }
        return implode('; ', $cookies);
    }
    
    public function setCookies($cookies) {
        $this->cookies = $cookies;
    }
    
    public function addCookie($name, $value) {
        $this->cookies[$name] = $value;
    }
    
    public function clearCookies() {
        $this->cookies = [];
    }
    
    public function getCookies() {
        return $this->cookies;
    }
    
    public function setUserAgent($userAgent) {
        $this->userAgent = $userAgent;
    }
    
    public function getUserAgent() {
        return $this->userAgent;
    }
}
?>
