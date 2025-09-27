<?php
// Database setup script
require_once 'config.php';

try {
    // Create database if it doesn't exist
    $dsn = "mysql:host=" . DB_HOST . ";charset=" . DB_CHARSET;
    $pdo = new PDO($dsn, DB_USER, DB_PASS, [
        PDO::ATTR_ERRMODE => PDO::ERRMODE_EXCEPTION,
        PDO::ATTR_DEFAULT_FETCH_MODE => PDO::FETCH_ASSOC,
    ]);
    
    $pdo->exec("CREATE DATABASE IF NOT EXISTS " . DB_NAME);
    $pdo->exec("USE " . DB_NAME);
    
    echo "Database setup completed successfully!\n";
    echo "Database: " . DB_NAME . "\n";
    echo "Host: " . DB_HOST . "\n";
    echo "User: " . DB_USER . "\n\n";
    
    // Test database connection
    require_once 'classes/Database.php';
    $db = new Database();
    echo "Database connection test: PASSED\n\n";
    
    // Display configuration
    echo "Configuration:\n";
    echo "- Max requests per minute: " . MAX_REQUESTS_PER_MINUTE . "\n";
    echo "- Max requests per hour: " . MAX_REQUESTS_PER_HOUR . "\n";
    echo "- Max requests per day: " . MAX_REQUESTS_PER_DAY . "\n";
    echo "- Cache duration: " . CACHE_DURATION . " seconds\n";
    echo "- Max users per request: " . MAX_USERS_PER_REQUEST . "\n\n";
    
    echo "Setup completed! You can now use the API.\n";
    echo "API Endpoint: /api/multi-ig-profile.php?usernames=username1,username2\n";
    
} catch (Exception $e) {
    echo "Setup failed: " . $e->getMessage() . "\n";
    exit(1);
}
?>
