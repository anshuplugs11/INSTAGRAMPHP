<?php
class ProxyManager {
    private $database;
    private $proxies = [];
    private $currentProxyIndex = 0;
    private $requestCount = 0;
    private $proxyStats = [];
    
    public function __construct($database) {
        $this->database = $database;
        $this->loadProxies();
    }
    
    private function loadProxies() {
        // Load proxies from database
        $this->proxies = $this->database->getActiveProxies();
        
        // If no proxies in database, load from config file
        if (empty($this->proxies)) {
            $this->loadProxiesFromConfig();
        }
        
        // Shuffle proxies for better distribution
        shuffle($this->proxies);
    }
    
    private function loadProxiesFromConfig() {
        // Load proxies from proxies.txt file
        $proxyFile = __DIR__ . '/../proxies.txt';
        if (file_exists($proxyFile)) {
            $lines = file($proxyFile, FILE_IGNORE_NEW_LINES | FILE_SKIP_EMPTY_LINES);
            foreach ($lines as $line) {
                $proxy = trim($line);
                if ($this->isValidProxy($proxy)) {
                    $this->proxies[] = [
                        'proxy' => $proxy,
                        'type' => 'residential',
                        'status' => 'active',
                        'success_count' => 0,
                        'fail_count' => 0,
                        'last_used' => null
                    ];
                }
            }
        }
        
        // Save to database
        foreach ($this->proxies as $proxy) {
            $this->database->addProxy($proxy);
        }
    }
    
    private function isValidProxy($proxy) {
        // Validate proxy format: ip:port:username:password or ip:port
        $parts = explode(':', $proxy);
        return count($parts) >= 2 && filter_var($parts[0], FILTER_VALIDATE_IP) && is_numeric($parts[1]);
    }
    
    public function getNextProxy() {
        if (empty($this->proxies)) {
            return null;
        }
        
        // Rotate proxy every PROXY_ROTATION_INTERVAL requests
        if ($this->requestCount % PROXY_ROTATION_INTERVAL === 0) {
            $this->currentProxyIndex = ($this->currentProxyIndex + 1) % count($this->proxies);
        }
        
        $this->requestCount++;
        return $this->proxies[$this->currentProxyIndex];
    }
    
    public function markProxySuccess($proxy) {
        $this->updateProxyStats($proxy, 'success');
    }
    
    public function markProxyFailure($proxy) {
        $this->updateProxyStats($proxy, 'failure');
    }
    
    private function updateProxyStats($proxy, $result) {
        $proxyString = is_array($proxy) ? $proxy['proxy'] : $proxy;
        
        if (!isset($this->proxyStats[$proxyString])) {
            $this->proxyStats[$proxyString] = ['success' => 0, 'failure' => 0];
        }
        
        $this->proxyStats[$proxyString][$result]++;
        
        // Update in database
        $this->database->updateProxyStats($proxyString, $result);
    }
    
    public function getProxyStats() {
        return $this->proxyStats;
    }
    
    public function getBestProxies($limit = 10) {
        // Return proxies sorted by success rate
        $sortedProxies = $this->proxies;
        usort($sortedProxies, function($a, $b) {
            $aRate = $a['success_count'] / max(1, $a['success_count'] + $a['fail_count']);
            $bRate = $b['success_count'] / max(1, $b['success_count'] + $b['fail_count']);
            return $bRate <=> $aRate;
        });
        
        return array_slice($sortedProxies, 0, $limit);
    }
    
    public function refreshProxies() {
        $this->loadProxies();
    }
    
    public function addProxy($proxyData) {
        if ($this->isValidProxy($proxyData['proxy'])) {
            $this->proxies[] = $proxyData;
            $this->database->addProxy($proxyData);
            return true;
        }
        return false;
    }
    
    public function removeProxy($proxyString) {
        $this->proxies = array_filter($this->proxies, function($proxy) use ($proxyString) {
            return $proxy['proxy'] !== $proxyString;
        });
        $this->database->removeProxy($proxyString);
    }
    
    public function getProxyCount() {
        return count($this->proxies);
    }
    
    public function getActiveProxyCount() {
        return count(array_filter($this->proxies, function($proxy) {
            return $proxy['status'] === 'active';
        }));
    }
}
?>
