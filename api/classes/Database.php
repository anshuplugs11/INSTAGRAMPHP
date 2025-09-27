<?php
class Database {
    private $pdo;
    
    public function __construct() {
        $this->connect();
        $this->createTables();
    }
    
    private function connect() {
        try {
            $dsn = "mysql:host=" . DB_HOST . ";dbname=" . DB_NAME . ";charset=" . DB_CHARSET;
            $this->pdo = new PDO($dsn, DB_USER, DB_PASS, [
                PDO::ATTR_ERRMODE => PDO::ERRMODE_EXCEPTION,
                PDO::ATTR_DEFAULT_FETCH_MODE => PDO::FETCH_ASSOC,
                PDO::ATTR_EMULATE_PREPARES => false,
            ]);
        } catch (PDOException $e) {
            throw new Exception("Database connection failed: " . $e->getMessage());
        }
    }
    
    private function createTables() {
        $tables = [
            // Rate limiting table
            "CREATE TABLE IF NOT EXISTS rate_limits (
                id INT AUTO_INCREMENT PRIMARY KEY,
                key_name VARCHAR(255) UNIQUE NOT NULL,
                minute_count INT DEFAULT 0,
                hour_count INT DEFAULT 0,
                day_count INT DEFAULT 0,
                minute_reset TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
                hour_reset TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
                day_reset TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
                created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
                updated_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP
            )",
            
            // Profile cache table
            "CREATE TABLE IF NOT EXISTS profile_cache (
                id INT AUTO_INCREMENT PRIMARY KEY,
                username VARCHAR(255) UNIQUE NOT NULL,
                data LONGTEXT NOT NULL,
                cached_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
                expires_at TIMESTAMP NOT NULL,
                INDEX idx_username (username),
                INDEX idx_expires_at (expires_at)
            )",
            
            // Proxies table
            "CREATE TABLE IF NOT EXISTS proxies (
                id INT AUTO_INCREMENT PRIMARY KEY,
                proxy VARCHAR(255) UNIQUE NOT NULL,
                type VARCHAR(50) DEFAULT 'residential',
                status ENUM('active', 'inactive', 'banned') DEFAULT 'active',
                success_count INT DEFAULT 0,
                fail_count INT DEFAULT 0,
                last_used TIMESTAMP NULL,
                created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
                updated_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
                INDEX idx_status (status),
                INDEX idx_proxy (proxy)
            )",
            
            // API logs table
            "CREATE TABLE IF NOT EXISTS api_logs (
                id INT AUTO_INCREMENT PRIMARY KEY,
                username VARCHAR(255),
                ip_address VARCHAR(45),
                user_agent TEXT,
                request_data TEXT,
                response_data TEXT,
                status_code INT,
                processing_time DECIMAL(10,4),
                created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
                INDEX idx_username (username),
                INDEX idx_created_at (created_at)
            )"
        ];
        
        foreach ($tables as $sql) {
            $this->pdo->exec($sql);
        }
    }
    
    // Rate limiting methods
    public function getRateLimitData($key) {
        $stmt = $this->pdo->prepare("SELECT * FROM rate_limits WHERE key_name = ?");
        $stmt->execute([$key]);
        $data = $stmt->fetch();
        
        if (!$data) {
            // Create new record
            $this->pdo->prepare("INSERT INTO rate_limits (key_name) VALUES (?)")->execute([$key]);
            return [
                'minute_count' => 0,
                'hour_count' => 0,
                'day_count' => 0,
                'minute_reset' => time(),
                'hour_reset' => time(),
                'day_reset' => time()
            ];
        }
        
        $now = time();
        
        // Reset counters if time windows have passed
        if ($now - strtotime($data['minute_reset']) >= 60) {
            $data['minute_count'] = 0;
            $data['minute_reset'] = $now;
        }
        
        if ($now - strtotime($data['hour_reset']) >= 3600) {
            $data['hour_count'] = 0;
            $data['hour_reset'] = $now;
        }
        
        if ($now - strtotime($data['day_reset']) >= 86400) {
            $data['day_count'] = 0;
            $data['day_reset'] = $now;
        }
        
        return $data;
    }
    
    public function incrementRateLimit($key, $timestamp) {
        $stmt = $this->pdo->prepare("
            INSERT INTO rate_limits (key_name, minute_count, hour_count, day_count, minute_reset, hour_reset, day_reset)
            VALUES (?, 1, 1, 1, FROM_UNIXTIME(?), FROM_UNIXTIME(?), FROM_UNIXTIME(?))
            ON DUPLICATE KEY UPDATE
            minute_count = minute_count + 1,
            hour_count = hour_count + 1,
            day_count = day_count + 1,
            updated_at = CURRENT_TIMESTAMP
        ");
        $stmt->execute([$key, $timestamp, $timestamp, $timestamp]);
    }
    
    public function resetRateLimit($key) {
        $stmt = $this->pdo->prepare("DELETE FROM rate_limits WHERE key_name = ?");
        $stmt->execute([$key]);
    }
    
    public function clearExpiredRateLimitData() {
        $stmt = $this->pdo->prepare("
            DELETE FROM rate_limits 
            WHERE updated_at < DATE_SUB(NOW(), INTERVAL 1 DAY)
        ");
        $stmt->execute();
    }
    
    // Profile cache methods
    public function getCachedProfile($username) {
        $stmt = $this->pdo->prepare("
            SELECT * FROM profile_cache 
            WHERE username = ? AND expires_at > NOW()
        ");
        $stmt->execute([$username]);
        $data = $stmt->fetch();
        
        if ($data) {
            $data['data'] = json_decode($data['data'], true);
        }
        
        return $data;
    }
    
    public function cacheProfile($username, $profileData) {
        $data = json_encode($profileData);
        $expiresAt = date('Y-m-d H:i:s', time() + CACHE_DURATION);
        
        $stmt = $this->pdo->prepare("
            INSERT INTO profile_cache (username, data, expires_at)
            VALUES (?, ?, ?)
            ON DUPLICATE KEY UPDATE
            data = VALUES(data),
            cached_at = CURRENT_TIMESTAMP,
            expires_at = VALUES(expires_at)
        ");
        $stmt->execute([$username, $data, $expiresAt]);
    }
    
    public function clearExpiredCache() {
        $stmt = $this->pdo->prepare("DELETE FROM profile_cache WHERE expires_at < NOW()");
        $stmt->execute();
    }
    
    // Proxy methods
    public function getActiveProxies() {
        $stmt = $this->pdo->prepare("SELECT * FROM proxies WHERE status = 'active' ORDER BY RAND()");
        $stmt->execute();
        return $stmt->fetchAll();
    }
    
    public function addProxy($proxyData) {
        $stmt = $this->pdo->prepare("
            INSERT INTO proxies (proxy, type, status, success_count, fail_count)
            VALUES (?, ?, ?, ?, ?)
            ON DUPLICATE KEY UPDATE
            type = VALUES(type),
            status = VALUES(status),
            updated_at = CURRENT_TIMESTAMP
        ");
        $stmt->execute([
            $proxyData['proxy'],
            $proxyData['type'],
            $proxyData['status'],
            $proxyData['success_count'],
            $proxyData['fail_count']
        ]);
    }
    
    public function updateProxyStats($proxy, $result) {
        $field = $result === 'success' ? 'success_count' : 'fail_count';
        $stmt = $this->pdo->prepare("
            UPDATE proxies 
            SET $field = $field + 1, last_used = CURRENT_TIMESTAMP, updated_at = CURRENT_TIMESTAMP
            WHERE proxy = ?
        ");
        $stmt->execute([$proxy]);
    }
    
    public function removeProxy($proxy) {
        $stmt = $this->pdo->prepare("DELETE FROM proxies WHERE proxy = ?");
        $stmt->execute([$proxy]);
    }
    
    public function getProxyStats() {
        $stmt = $this->pdo->prepare("
            SELECT 
                COUNT(*) as total_proxies,
                SUM(CASE WHEN status = 'active' THEN 1 ELSE 0 END) as active_proxies,
                SUM(success_count) as total_success,
                SUM(fail_count) as total_failures,
                AVG(success_count / GREATEST(1, success_count + fail_count)) as avg_success_rate
            FROM proxies
        ");
        $stmt->execute();
        return $stmt->fetch();
    }
    
    // Logging methods
    public function logRequest($username, $ipAddress, $userAgent, $requestData, $responseData, $statusCode, $processingTime) {
        $stmt = $this->pdo->prepare("
            INSERT INTO api_logs (username, ip_address, user_agent, request_data, response_data, status_code, processing_time)
            VALUES (?, ?, ?, ?, ?, ?, ?)
        ");
        $stmt->execute([
            $username,
            $ipAddress,
            $userAgent,
            json_encode($requestData),
            json_encode($responseData),
            $statusCode,
            $processingTime
        ]);
    }
    
    public function getApiStats($hours = 24) {
        $stmt = $this->pdo->prepare("
            SELECT 
                COUNT(*) as total_requests,
                COUNT(DISTINCT username) as unique_users,
                AVG(processing_time) as avg_processing_time,
                SUM(CASE WHEN status_code = 200 THEN 1 ELSE 0 END) as successful_requests,
                SUM(CASE WHEN status_code != 200 THEN 1 ELSE 0 END) as failed_requests
            FROM api_logs 
            WHERE created_at >= DATE_SUB(NOW(), INTERVAL ? HOUR)
        ");
        $stmt->execute([$hours]);
        return $stmt->fetch();
    }
    
    public function cleanup() {
        // Clean up old logs (older than 30 days)
        $stmt = $this->pdo->prepare("DELETE FROM api_logs WHERE created_at < DATE_SUB(NOW(), INTERVAL 30 DAY)");
        $stmt->execute();
        
        // Clean up expired cache
        $this->clearExpiredCache();
        
        // Clean up expired rate limit data
        $this->clearExpiredRateLimitData();
    }
}
?>
