# Laravel Cache Service

A simple and efficient caching library for Laravel applications that provides an interface for interacting with Redis. This library includes features such as versioned keys, tag-based invalidation, TTL management, ETags, and more.

## Installation

You can install the library via Composer. Run the following command in your Laravel project:

```
composer require szaeem26/laravel-cache-service
```

## Usage

### Setting a Cache Value

```php
use YourVendor\LaravelCacheService\CacheService;

CacheService::set('your_cache_key', $data, $ttl, ['tag1', 'tag2'], 'your-etag');
```

### Getting a Cache Value

```php
$value = CacheService::get('your_cache_key');
```

### Deleting a Cache Key

```php
CacheService::delete('your_cache_key');
```

### Clearing Cache by Tag

```php
CacheService::clearTag('tag1');
```

### Using ETags

To utilize ETags for cache validation, you can retrieve the ETag for a specific key:

```php
$etag = CacheService::getEtag('your_cache_key');
```

### Stale-While-Revalidate

You can implement stale-while-revalidate functionality as follows:

```php
CacheService::swr('your_cache_key', function() {
    // Your logic to fetch fresh data
}, $ttl);
```

## Testing

To run the tests for this library, you can use PHPUnit. Make sure to have PHPUnit installed and run:

```
vendor/bin/phpunit
```

## License

This project is licensed under the MIT License. See the LICENSE file for more details.