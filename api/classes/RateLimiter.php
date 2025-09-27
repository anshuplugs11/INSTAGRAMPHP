<?php
class RateLimiter {
    private $database;
    private $memoryCache = [];
    private $cacheTimeout = 300; // 5 minutes
    
    public function __construct($database) {
        $this->database = $database;
    }
    
    public function canMakeRequest($username = null) {
        $key = $username ? "user_$username" : 'global';
        $now = time();
        
        // Check memory cache first
        if (isset($this->memoryCache[$key]) && 
            ($now - $this->memoryCache[$key]['timestamp']) < $this->cacheTimeout) {
            $data = $this->memoryCache[$key]['data'];
        } else {
            // Load from database
            $data = $this->database->getRateLimitData($key);
            $this->memoryCache[$key] = [
                'data' => $data,
                'timestamp' => $now
            ];
        }
        
        // Check minute limit
        if ($data['minute_count'] >= MAX_REQUESTS_PER_MINUTE) {
            return false;
        }
        
        // Check hour limit
        if ($data['hour_count'] >= MAX_REQUESTS_PER_HOUR) {
            return false;
        }
        
        // Check day limit
        if ($data['day_count'] >= MAX_REQUESTS_PER_DAY) {
            return false;
        }
        
        return true;
    }
    
    public function recordRequest($username = null) {
        $key = $username ? "user_$username" : 'global';
        $now = time();
        
        // Update database
        $this->database->incrementRateLimit($key, $now);
        
        // Update memory cache
        if (isset($this->memoryCache[$key])) {
            $this->memoryCache[$key]['data']['minute_count']++;
            $this->memoryCache[$key]['data']['hour_count']++;
            $this->memoryCache[$key]['data']['day_count']++;
            $this->memoryCache[$key]['timestamp'] = $now;
        }
    }
    
    public function getRateLimitStatus($username = null) {
        $key = $username ? "user_$username" : 'global';
        $now = time();
        
        if (isset($this->memoryCache[$key]) && 
            ($now - $this->memoryCache[$key]['timestamp']) < $this->cacheTimeout) {
            $data = $this->memoryCache[$key]['data'];
        } else {
            $data = $this->database->getRateLimitData($key);
            $this->memoryCache[$key] = [
                'data' => $data,
                'timestamp' => $now
            ];
        }
        
        return [
            'minute_remaining' => max(0, MAX_REQUESTS_PER_MINUTE - $data['minute_count']),
            'hour_remaining' => max(0, MAX_REQUESTS_PER_HOUR - $data['hour_count']),
            'day_remaining' => max(0, MAX_REQUESTS_PER_DAY - $data['day_count']),
            'minute_reset' => $data['minute_reset'],
            'hour_reset' => $data['hour_reset'],
            'day_reset' => $data['day_reset']
        ];
    }
    
    public function resetRateLimit($username = null) {
        $key = $username ? "user_$username" : 'global';
        $this->database->resetRateLimit($key);
        
        // Clear from memory cache
        unset($this->memoryCache[$key]);
    }
    
    public function getGlobalStats() {
        $stats = [];
        $keys = ['global'];
        
        // Add user-specific keys from memory cache
        foreach ($this->memoryCache as $key => $data) {
            if (strpos($key, 'user_') === 0) {
                $keys[] = $key;
            }
        }
        
        foreach ($keys as $key) {
            $username = strpos($key, 'user_') === 0 ? substr($key, 5) : null;
            $stats[$key] = $this->getRateLimitStatus($username);
        }
        
        return $stats;
    }
    
    public function clearExpiredData() {
        $this->database->clearExpiredRateLimitData();
        
        // Clear expired memory cache
        $now = time();
        foreach ($this->memoryCache as $key => $data) {
            if (($now - $data['timestamp']) >= $this->cacheTimeout) {
                unset($this->memoryCache[$key]);
            }
        }
    }
    
    public function isUnlimited() {
        // Check if we're in unlimited mode (very high limits)
        return MAX_REQUESTS_PER_MINUTE >= 1000 && 
               MAX_REQUESTS_PER_HOUR >= 50000 && 
               MAX_REQUESTS_PER_DAY >= 1000000;
    }
    
    public function getLimits() {
        return [
            'minute' => MAX_REQUESTS_PER_MINUTE,
            'hour' => MAX_REQUESTS_PER_HOUR,
            'day' => MAX_REQUESTS_PER_DAY,
            'unlimited' => $this->isUnlimited()
        ];
    }
}
?>
