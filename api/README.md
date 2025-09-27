# Instagram Profile API with Unlimited Rate Limiting

A robust, high-performance Instagram profile scraper API with unlimited rate limiting using residential proxies.

## Features

- **Unlimited Rate Limiting**: Configured for high-volume requests (1000/min, 50k/hour, 1M/day)
- **Residential Proxy Support**: Automatic proxy rotation and management
- **Intelligent Caching**: 1-hour cache to reduce redundant requests
- **Request Queuing**: Built-in retry mechanisms with exponential backoff
- **Multi-User Support**: Fetch multiple profiles in a single request
- **Real-time Monitoring**: Admin dashboard for statistics and management
- **Database Backend**: MySQL for caching, rate limiting, and logging
- **Error Handling**: Comprehensive error handling and logging

## Installation

### 1. Database Setup

```bash
# Create MySQL database
mysql -u root -p
CREATE DATABASE instagram_api;
```

### 2. Configure Database

Edit `config.php` and update database credentials:

```php
define('DB_HOST', 'localhost');
define('DB_NAME', 'instagram_api');
define('DB_USER', 'your_username');
define('DB_PASS', 'your_password');
```

### 3. Run Setup Script

```bash
php setup.php
```

### 4. Add Residential Proxies

Edit `proxies.txt` and add your residential proxies:

```
# Format: ip:port:username:password or ip:port
192.168.1.100:8080:user:pass
192.168.1.101:8080
proxy.example.com:3128:user2:pass2
```

## Usage

### API Endpoint

```
GET /api/multi-ig-profile.php?usernames=username1,username2,username3
```

### Examples

**Single User:**
```bash
curl "http://yourdomain.com/api/multi-ig-profile.php?usernames=anshu"
```

**Multiple Users:**
```bash
curl "http://yourdomain.com/api/multi-ig-profile.php?usernames=anshu,username2,username3"
```

### Response Format

```json
{
  "success": true,
  "data": [
    {
      "username": "anshu",
      "full_name": "Anshu Kumar",
      "biography": "Software Developer",
      "external_url": "https://example.com",
      "profile_pic_url": "https://...",
      "profile_pic_url_hd": "https://...",
      "is_private": false,
      "is_verified": false,
      "is_business": false,
      "followers_count": 1000,
      "following_count": 500,
      "media_count": 100,
      "recent_posts": [...],
      "scraped_at": 1234567890,
      "scraped_at_formatted": "2024-01-01 12:00:00"
    }
  ],
  "errors": [],
  "timestamp": 1234567890,
  "total_found": 1,
  "total_requested": 1
}
```

## Configuration

### Rate Limiting

Edit `config.php` to adjust rate limits:

```php
define('MAX_REQUESTS_PER_MINUTE', 1000);  // Very high limit
define('MAX_REQUESTS_PER_HOUR', 50000);   // 50k per hour
define('MAX_REQUESTS_PER_DAY', 1000000);  // 1M per day
```

### Caching

```php
define('CACHE_DURATION', 3600);  // 1 hour cache
```

### Proxy Settings

```php
define('PROXY_ROTATION_INTERVAL', 10);  // Rotate every 10 requests
define('PROXY_TIMEOUT', 30);            // 30 seconds timeout
define('PROXY_RETRY_ATTEMPTS', 3);      // 3 retry attempts
```

## Admin Dashboard

Access the admin dashboard at `/api/admin.php` to:

- Monitor API statistics
- View proxy performance
- Check rate limiting status
- Clear cache
- Reset rate limits
- View real-time metrics

## API Classes

### ProxyManager
- Manages residential proxy rotation
- Tracks proxy performance
- Handles proxy failures and retries

### RateLimiter
- Implements unlimited rate limiting
- Memory and database caching
- Per-user and global limits

### InstagramScraper
- Scrapes Instagram profiles
- Handles proxy rotation
- Parses profile data

### Database
- MySQL database operations
- Caching and rate limiting storage
- Logging and statistics

## Database Schema

### Tables Created:
- `rate_limits` - Rate limiting data
- `profile_cache` - Cached profile data
- `proxies` - Proxy management
- `api_logs` - Request logging

## Monitoring

The system includes comprehensive monitoring:

- **Request Logging**: All API requests are logged
- **Proxy Statistics**: Success/failure rates per proxy
- **Rate Limiting**: Real-time rate limit status
- **Performance Metrics**: Processing times and success rates

## Error Handling

- **Proxy Failures**: Automatic retry with different proxies
- **Rate Limiting**: Graceful handling of rate limits
- **Network Issues**: Timeout and retry mechanisms
- **Invalid Data**: Validation and error reporting

## Security

- **Input Validation**: Username validation and sanitization
- **SQL Injection Protection**: Prepared statements
- **Rate Limiting**: Prevents abuse
- **Error Logging**: Comprehensive error tracking

## Performance

- **Caching**: Reduces redundant requests
- **Proxy Rotation**: Distributes load across proxies
- **Database Optimization**: Indexed tables for fast queries
- **Memory Management**: Efficient memory usage

## Troubleshooting

### Common Issues

1. **Database Connection Error**
   - Check database credentials in `config.php`
   - Ensure MySQL is running
   - Run `setup.php` to create tables

2. **Proxy Connection Failed**
   - Verify proxy format in `proxies.txt`
   - Check proxy credentials
   - Ensure proxies are active

3. **Rate Limited**
   - Check rate limit configuration
   - Monitor admin dashboard
   - Reset rate limits if needed

### Debug Mode

Enable debug mode in `config.php`:

```php
define('DEBUG_MODE', true);
```

## License

This project is for educational purposes only. Please respect Instagram's Terms of Service and rate limits.

## Support

For issues and questions:
1. Check the admin dashboard for system status
2. Review error logs
3. Verify proxy configuration
4. Check database connectivity

## Changelog

### v1.0.0
- Initial release
- Unlimited rate limiting
- Residential proxy support
- Admin dashboard
- Comprehensive caching
- Multi-user support
