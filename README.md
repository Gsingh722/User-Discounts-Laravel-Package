# User Discounts Laravel Package

A reusable Laravel package for managing user-level discounts with deterministic stacking and comprehensive audit trails.

## Installation

> **Note**: This package is not published to Packagist. 

### Option 1: Install from Local Path (Recommended for Development)

Add to your Laravel project's `composer.json`:

```json
{
    "repositories": [
        {
            "type": "path",
            "url": "/path/to/user-discount-laravel-package"
        }
    ],
    "require": {
        "gsingh722/user-discounts": "*"
    }
}
```

**Important**: Replace `/path/to/user-discount-laravel-package` with the **absolute path** to this package directory.

Then run:
```bash
composer require gsingh722/user-discounts
php artisan vendor:publish --tag=config
php artisan migrate
```

**Example**: If the package is at `/var/www/assessments/user-discount-laravel-package`, use:
```json
{
    "repositories": [
        {
            "type": "path",
            "url": "/var/www/assessments/user-discount-laravel-package"
        }
    ]
}
```

### Option 2: Install from Git Repository

Add to your Laravel project's `composer.json`:

```json
{
    "repositories": [
        {
            "type": "vcs",
            "url": "https://github.com/Gsingh722/User-Discounts-Laravel-Package.git"
        }
    ],
    "require": {
        "gsingh722/user-discounts": "dev-main"
    }
}
```

Then run:
```bash
composer require gsingh722/user-discounts:dev-main
php artisan vendor:publish --tag=config
php artisan migrate
```

## Features

- Assign and revoke discounts to users
- Deterministic discount stacking
- Usage cap enforcement (per-user and global)
- Automatic audit trail
- Event-driven architecture
- Concurrency-safe discount application
- Configurable stacking order, max percentage cap, and rounding

## Configuration

Publish the configuration file:

```bash
php artisan vendor:publish --tag=config
```

Edit `config/user-discounts.php`:

```php
return [
    'stacking_order' => 'asc', // or 'desc'
    'max_percentage_cap' => 100,
    'rounding' => [
        'mode' => 'half_up', // half_up, half_down, half_even, half_odd, floor, ceil
        'precision' => 2,
    ],
];
```

## Usage

### Assign a Discount

```php
use Gsingh722\UserDiscounts\Services\DiscountService;

$service = app(DiscountService::class);
$userDiscount = $service->assign($userId, $discountId);
```

### Revoke a Discount

```php
$service->revoke($userId, $discountId);
```

### Get Eligible Discounts

```php
$eligible = $service->eligibleFor($userId);
```

### Apply Discounts

```php
$result = $service->apply($userId, 100.00, 'optional-idempotency-key');

// Returns:
// [
//     'original_amount' => 100.00,
//     'discount_amount' => 23.50,
//     'final_amount' => 76.50,
//     'applied_discounts' => [...]
// ]
```

## Events

The package fires the following events:

- `Gsingh722\UserDiscounts\Events\DiscountAssigned`
- `Gsingh722\UserDiscounts\Events\DiscountRevoked`
- `Gsingh722\UserDiscounts\Events\DiscountApplied`

## Testing

```bash
composer test
```

## Troubleshooting

### Package Not Found Error

If you get `Could not find a matching version of package`, make sure:

1. **Path is absolute**: Use full path starting with `/` (e.g., `/var/www/assessments/user-discount-laravel-package`)
2. **Path exists**: Verify the package directory exists: `ls -la /path/to/user-discount-laravel-package/composer.json`
3. **Repository added**: Check `repositories` section is in your Laravel project's `composer.json`
4. **Clear cache**: Run `composer clear-cache` and try again

### Class Not Found Error

If you get `Class "Gsingh722\UserDiscounts\UserDiscountServiceProvider" not found`:

1. Run `composer dump-autoload` in the package directory
2. Run `composer dump-autoload` in your Laravel project
3. Clear Laravel cache: `php artisan config:clear && php artisan cache:clear`
4. Re-discover packages: `php artisan package:discover --ansi`

### Verify Installation

Check if package is installed:
```bash
composer show gsingh722/user-discounts
```

## License

MIT
