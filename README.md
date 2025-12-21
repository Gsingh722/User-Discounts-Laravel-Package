# User Discounts Laravel Package

A reusable Laravel package for managing user-level discounts with deterministic stacking and comprehensive audit trails.

## Installation

> **Note**: This package is not published to Packagist. 

### Quick Install (Local Development)

Add to your Laravel project's `composer.json`:

```json
{
    "repositories": [
        {
            "type": "vcs",
            "url": "https://github.com/Gsingh722/User-Discounts-Laravel-Package"
        }
    ],
    "require": {
        "vendor/user-discounts": "dev-main"
    }
}
```

Then run:
```bash
composer require gsingh722/user-discounts
php artisan vendor:publish --tag=config
php artisan migrate
```

### Install from Git Repository

```json
{
    "repositories": [
        {
            "type": "vcs",
            "url": "https://github.com/Gsingh722/User-Discounts-Laravel-Package.git"
        }
    ],
    "require": {
        "vendor/user-discounts": "dev-main"
    }
}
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
use Vendor\UserDiscounts\Services\DiscountService;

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

- `Vendor\UserDiscounts\Events\DiscountAssigned`
- `Vendor\UserDiscounts\Events\DiscountRevoked`
- `Vendor\UserDiscounts\Events\DiscountApplied`

## Testing

```bash
composer test
```

## License

MIT
