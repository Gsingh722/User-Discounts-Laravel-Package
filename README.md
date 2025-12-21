# User Discounts Laravel Package

A reusable Laravel package for managing user-level discounts with deterministic stacking and comprehensive audit trails.

## Installation

> **Note**: This package is not published to Packagist. 

Install from Git Repository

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

The package includes **8 comprehensive unit tests** covering all critical functionality.

### Run Unit Tests

From the package directory:

```bash
cd /var/www/assessments/user-discount-laravel-package
composer test
```

Or directly:
```bash
vendor/bin/phpunit
```

**Expected Output**: `OK (8 tests, 33 assertions)`

### Test Requirements

The tests use **MySQL** database. Make sure:
- MySQL PDO extension is installed: `php-mysql` or `php8.4-mysql`
- MySQL server is running
- Database credentials are configured (or use defaults in test file)

### Test Coverage

The package includes unit tests for:
- ✅ Usage cap enforcement (per-user limits)
- ✅ Expired discount exclusion
- ✅ Inactive discount exclusion
- ✅ Revoked discount exclusion
- ✅ Discount stacking logic
- ✅ Max percentage cap enforcement
- ✅ Fixed amount discounts
- ✅ Idempotency verification

**Test File**: `tests/Unit/DiscountServiceTest.php` (8 test methods)

### Verify Installation

Check if package is installed:
```bash
composer show gsingh722/user-discounts
```