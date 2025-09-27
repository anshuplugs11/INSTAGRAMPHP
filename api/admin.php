<?php
require_once 'config.php';
require_once 'classes/Database.php';
require_once 'classes/ProxyManager.php';
require_once 'classes/RateLimiter.php';

$db = new Database();
$proxyManager = new ProxyManager($db);
$rateLimiter = new RateLimiter($db);

// Handle AJAX requests
if (isset($_GET['action'])) {
    header('Content-Type: application/json');
    
    switch ($_GET['action']) {
        case 'stats':
            $stats = $db->getApiStats(24);
            $proxyStats = $db->getProxyStats();
            $rateLimitStats = $rateLimiter->getGlobalStats();
            
            echo json_encode([
                'api' => $stats,
                'proxies' => $proxyStats,
                'rate_limits' => $rateLimitStats
            ]);
            break;
            
        case 'proxies':
            $proxies = $db->getActiveProxies();
            echo json_encode($proxies);
            break;
            
        case 'clear_cache':
            $db->clearExpiredCache();
            echo json_encode(['success' => true, 'message' => 'Cache cleared']);
            break;
            
        case 'reset_rate_limits':
            $rateLimiter->resetRateLimit();
            echo json_encode(['success' => true, 'message' => 'Rate limits reset']);
            break;
            
        default:
            echo json_encode(['error' => 'Invalid action']);
    }
    exit;
}
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Instagram API Admin Dashboard</title>
    <style>
        * { margin: 0; padding: 0; box-sizing: border-box; }
        body { font-family: -apple-system, BlinkMacSystemFont, 'Segoe UI', Roboto, sans-serif; background: #f5f5f5; }
        .container { max-width: 1200px; margin: 0 auto; padding: 20px; }
        .header { background: #fff; padding: 20px; border-radius: 8px; margin-bottom: 20px; box-shadow: 0 2px 4px rgba(0,0,0,0.1); }
        .grid { display: grid; grid-template-columns: repeat(auto-fit, minmax(300px, 1fr)); gap: 20px; }
        .card { background: #fff; padding: 20px; border-radius: 8px; box-shadow: 0 2px 4px rgba(0,0,0,0.1); }
        .card h3 { margin-bottom: 15px; color: #333; }
        .stat { display: flex; justify-content: space-between; margin-bottom: 10px; padding: 8px 0; border-bottom: 1px solid #eee; }
        .stat:last-child { border-bottom: none; }
        .stat-label { font-weight: 500; color: #666; }
        .stat-value { font-weight: 600; color: #333; }
        .btn { background: #007bff; color: white; border: none; padding: 10px 20px; border-radius: 4px; cursor: pointer; margin: 5px; }
        .btn:hover { background: #0056b3; }
        .btn-danger { background: #dc3545; }
        .btn-danger:hover { background: #c82333; }
        .status { display: inline-block; padding: 4px 8px; border-radius: 4px; font-size: 12px; font-weight: 500; }
        .status.active { background: #d4edda; color: #155724; }
        .status.inactive { background: #f8d7da; color: #721c24; }
        .loading { text-align: center; padding: 20px; color: #666; }
        .error { color: #dc3545; margin-top: 10px; }
        .success { color: #28a745; margin-top: 10px; }
    </style>
</head>
<body>
    <div class="container">
        <div class="header">
            <h1>Instagram API Admin Dashboard</h1>
            <p>Monitor your unlimited rate-limited Instagram profile API</p>
        </div>
        
        <div class="grid">
            <div class="card">
                <h3>API Statistics (24h)</h3>
                <div id="api-stats" class="loading">Loading...</div>
            </div>
            
            <div class="card">
                <h3>Proxy Statistics</h3>
                <div id="proxy-stats" class="loading">Loading...</div>
            </div>
            
            <div class="card">
                <h3>Rate Limiting</h3>
                <div id="rate-limit-stats" class="loading">Loading...</div>
            </div>
            
            <div class="card">
                <h3>Actions</h3>
                <button class="btn" onclick="refreshStats()">Refresh Stats</button>
                <button class="btn btn-danger" onclick="clearCache()">Clear Cache</button>
                <button class="btn btn-danger" onclick="resetRateLimits()">Reset Rate Limits</button>
                <div id="action-result"></div>
            </div>
        </div>
        
        <div class="card" style="margin-top: 20px;">
            <h3>API Usage Examples</h3>
            <div style="background: #f8f9fa; padding: 15px; border-radius: 4px; font-family: monospace; font-size: 14px;">
                <div><strong>Single user:</strong></div>
                <div>GET /api/multi-ig-profile.php?usernames=anshu</div>
                <br>
                <div><strong>Multiple users:</strong></div>
                <div>GET /api/multi-ig-profile.php?usernames=anshu,username2,username3</div>
                <br>
                <div><strong>Response format:</strong></div>
                <div>{<br>
                &nbsp;&nbsp;"success": true,<br>
                &nbsp;&nbsp;"data": [...],<br>
                &nbsp;&nbsp;"errors": [...],<br>
                &nbsp;&nbsp;"timestamp": 1234567890,<br>
                &nbsp;&nbsp;"total_found": 1,<br>
                &nbsp;&nbsp;"total_requested": 1<br>
                }</div>
            </div>
        </div>
    </div>

    <script>
        function refreshStats() {
            loadStats();
        }
        
        function clearCache() {
            fetch('?action=clear_cache')
                .then(response => response.json())
                .then(data => {
                    document.getElementById('action-result').innerHTML = 
                        '<div class="success">Cache cleared successfully!</div>';
                    setTimeout(() => {
                        document.getElementById('action-result').innerHTML = '';
                    }, 3000);
                });
        }
        
        function resetRateLimits() {
            if (confirm('Are you sure you want to reset all rate limits?')) {
                fetch('?action=reset_rate_limits')
                    .then(response => response.json())
                    .then(data => {
                        document.getElementById('action-result').innerHTML = 
                            '<div class="success">Rate limits reset successfully!</div>';
                        setTimeout(() => {
                            document.getElementById('action-result').innerHTML = '';
                        }, 3000);
                    });
            }
        }
        
        function loadStats() {
            fetch('?action=stats')
                .then(response => response.json())
                .then(data => {
                    // API Stats
                    const apiStats = data.api;
                    document.getElementById('api-stats').innerHTML = `
                        <div class="stat">
                            <span class="stat-label">Total Requests:</span>
                            <span class="stat-value">${apiStats.total_requests || 0}</span>
                        </div>
                        <div class="stat">
                            <span class="stat-label">Unique Users:</span>
                            <span class="stat-value">${apiStats.unique_users || 0}</span>
                        </div>
                        <div class="stat">
                            <span class="stat-label">Success Rate:</span>
                            <span class="stat-value">${((apiStats.successful_requests / Math.max(1, apiStats.total_requests)) * 100).toFixed(1)}%</span>
                        </div>
                        <div class="stat">
                            <span class="stat-label">Avg Processing Time:</span>
                            <span class="stat-value">${(apiStats.avg_processing_time || 0).toFixed(2)}s</span>
                        </div>
                    `;
                    
                    // Proxy Stats
                    const proxyStats = data.proxies;
                    document.getElementById('proxy-stats').innerHTML = `
                        <div class="stat">
                            <span class="stat-label">Total Proxies:</span>
                            <span class="stat-value">${proxyStats.total_proxies || 0}</span>
                        </div>
                        <div class="stat">
                            <span class="stat-label">Active Proxies:</span>
                            <span class="stat-value">${proxyStats.active_proxies || 0}</span>
                        </div>
                        <div class="stat">
                            <span class="stat-label">Success Rate:</span>
                            <span class="stat-value">${((proxyStats.avg_success_rate || 0) * 100).toFixed(1)}%</span>
                        </div>
                        <div class="stat">
                            <span class="stat-label">Total Success:</span>
                            <span class="stat-value">${proxyStats.total_success || 0}</span>
                        </div>
                    `;
                    
                    // Rate Limit Stats
                    const rateLimitStats = data.rate_limits;
                    const globalStats = rateLimitStats.global || {};
                    document.getElementById('rate-limit-stats').innerHTML = `
                        <div class="stat">
                            <span class="stat-label">Minute Remaining:</span>
                            <span class="stat-value">${globalStats.minute_remaining || 'Unlimited'}</span>
                        </div>
                        <div class="stat">
                            <span class="stat-label">Hour Remaining:</span>
                            <span class="stat-value">${globalStats.hour_remaining || 'Unlimited'}</span>
                        </div>
                        <div class="stat">
                            <span class="stat-label">Day Remaining:</span>
                            <span class="stat-value">${globalStats.day_remaining || 'Unlimited'}</span>
                        </div>
                        <div class="stat">
                            <span class="stat-label">Mode:</span>
                            <span class="stat-value status active">Unlimited</span>
                        </div>
                    `;
                })
                .catch(error => {
                    console.error('Error loading stats:', error);
                    document.getElementById('api-stats').innerHTML = '<div class="error">Error loading stats</div>';
                });
        }
        
        // Load stats on page load
        loadStats();
        
        // Auto-refresh every 30 seconds
        setInterval(loadStats, 30000);
    </script>
</body>
</html>
