<?php

namespace Gsingh722\UserDiscounts\Tests\Unit;

use Orchestra\Testbench\TestCase;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Schema;
use Illuminate\Database\Schema\Blueprint;
use Gsingh722\UserDiscounts\Services\DiscountService;
use Gsingh722\UserDiscounts\Models\Discount;
use Gsingh722\UserDiscounts\Models\UserDiscount;
use Gsingh722\UserDiscounts\UserDiscountServiceProvider;
use Carbon\Carbon;

class DiscountServiceTest extends TestCase
{
    use RefreshDatabase;

    protected function getPackageProviders($app)
    {
        return [UserDiscountServiceProvider::class];
    }

    protected function getEnvironmentSetUp($app)
    {
        $app['config']->set('database.default', 'testing');
        $app['config']->set('database.connections.testing', [
            'driver' => 'mysql',
            'host' => env('DB_HOST', '127.0.0.1'),
            'port' => env('DB_PORT', '3306'),
            'database' => env('DB_DATABASE', 'sample_bulk_upload_app'),
            'username' => env('DB_USERNAME', ''),
            'password' => env('DB_PASSWORD', ''),
            'charset' => 'utf8mb4',
            'collation' => 'utf8mb4_unicode_ci',
            'prefix' => '',
        ]);
    }

    protected function setUp(): void
    {
        parent::setUp();

        Schema::create('users', function (Blueprint $table) {
            $table->id();
            $table->string('name');
            $table->string('email')->unique();
            $table->timestamps();
        });

        $this->loadMigrationsFrom(__DIR__ . '/../../database/migrations');
        
        config(['auth.providers.users.model' => \Gsingh722\UserDiscounts\Tests\Models\User::class]);
    }

    public function test_apply_discount_respects_usage_cap()
    {
        $service = new DiscountService();
        $userId = 1;

        $discount = Discount::create([
            'code' => 'TEST10',
            'name' => 'Test 10%',
            'type' => 'percentage',
            'value' => 10,
            'is_active' => true,
            'max_usage_per_user' => 2,
        ]);

        $userDiscount = UserDiscount::create([
            'user_id' => $userId,
            'discount_id' => $discount->id,
            'assigned_at' => Carbon::now(),
        ]);

        $result1 = $service->apply($userId, 100.00);
        $this->assertEquals(90.00, $result1['final_amount']);
        $this->assertEquals(10.00, $result1['discount_amount']);
        $this->assertCount(1, $result1['applied_discounts']);

        $userDiscount->refresh();
        $this->assertEquals(1, $userDiscount->usage_count);

        $result2 = $service->apply($userId, 100.00);
        $this->assertEquals(90.00, $result2['final_amount']);
        $this->assertEquals(10.00, $result2['discount_amount']);

        $userDiscount->refresh();
        $this->assertEquals(2, $userDiscount->usage_count);

        $result3 = $service->apply($userId, 100.00);
        $this->assertEquals(100.00, $result3['final_amount']);
        $this->assertEquals(0.00, $result3['discount_amount']);
        $this->assertCount(0, $result3['applied_discounts']);

        $userDiscount->refresh();
        $this->assertEquals(2, $userDiscount->usage_count);
    }

    public function test_apply_discount_ignores_expired_discounts()
    {
        $service = new DiscountService();
        $userId = 1;

        $discount = Discount::create([
            'code' => 'EXPIRED',
            'name' => 'Expired Discount',
            'type' => 'percentage',
            'value' => 20,
            'is_active' => true,
            'expires_at' => Carbon::now()->subDay(),
        ]);

        UserDiscount::create([
            'user_id' => $userId,
            'discount_id' => $discount->id,
            'assigned_at' => Carbon::now(),
        ]);

        $result = $service->apply($userId, 100.00);
        $this->assertEquals(100.00, $result['final_amount']);
        $this->assertEquals(0.00, $result['discount_amount']);
        $this->assertCount(0, $result['applied_discounts']);
    }

    public function test_apply_discount_ignores_inactive_discounts()
    {
        $service = new DiscountService();
        $userId = 1;

        $discount = Discount::create([
            'code' => 'INACTIVE',
            'name' => 'Inactive Discount',
            'type' => 'percentage',
            'value' => 15,
            'is_active' => false,
        ]);

        UserDiscount::create([
            'user_id' => $userId,
            'discount_id' => $discount->id,
            'assigned_at' => Carbon::now(),
        ]);

        $result = $service->apply($userId, 100.00);
        $this->assertEquals(100.00, $result['final_amount']);
        $this->assertEquals(0.00, $result['discount_amount']);
        $this->assertCount(0, $result['applied_discounts']);
    }

    public function test_apply_discount_ignores_revoked_discounts()
    {
        $service = new DiscountService();
        $userId = 1;

        $discount = Discount::create([
            'code' => 'REVOKED',
            'name' => 'Revoked Discount',
            'type' => 'percentage',
            'value' => 25,
            'is_active' => true,
        ]);

        $userDiscount = UserDiscount::create([
            'user_id' => $userId,
            'discount_id' => $discount->id,
            'assigned_at' => Carbon::now(),
            'revoked_at' => Carbon::now(),
        ]);

        $result = $service->apply($userId, 100.00);
        $this->assertEquals(100.00, $result['final_amount']);
        $this->assertEquals(0.00, $result['discount_amount']);
        $this->assertCount(0, $result['applied_discounts']);
    }

    public function test_apply_discount_stacking_works_correctly()
    {
        $service = new DiscountService();
        $userId = 1;

        config(['user-discounts.stacking_order' => 'asc']);
        config(['user-discounts.max_percentage_cap' => 100]);

        $discount1 = Discount::create([
            'code' => 'FIRST',
            'name' => 'First 10%',
            'type' => 'percentage',
            'value' => 10,
            'is_active' => true,
            'stacking_priority' => 1,
        ]);

        $discount2 = Discount::create([
            'code' => 'SECOND',
            'name' => 'Second 15%',
            'type' => 'percentage',
            'value' => 15,
            'is_active' => true,
            'stacking_priority' => 2,
        ]);

        UserDiscount::create([
            'user_id' => $userId,
            'discount_id' => $discount1->id,
            'assigned_at' => Carbon::now(),
        ]);

        UserDiscount::create([
            'user_id' => $userId,
            'discount_id' => $discount2->id,
            'assigned_at' => Carbon::now(),
        ]);

        $result = $service->apply($userId, 100.00);
        $this->assertEquals(76.50, $result['final_amount']);
        $this->assertEquals(23.50, $result['discount_amount']);
        $this->assertCount(2, $result['applied_discounts']);
    }

    public function test_apply_discount_respects_max_percentage_cap()
    {
        $service = new DiscountService();
        $userId = 1;

        config(['user-discounts.max_percentage_cap' => 50]);

        $discount1 = Discount::create([
            'code' => 'CAP1',
            'name' => 'Cap 30%',
            'type' => 'percentage',
            'value' => 30,
            'is_active' => true,
            'stacking_priority' => 1,
        ]);

        $discount2 = Discount::create([
            'code' => 'CAP2',
            'name' => 'Cap 25%',
            'type' => 'percentage',
            'value' => 25,
            'is_active' => true,
            'stacking_priority' => 2,
        ]);

        UserDiscount::create([
            'user_id' => $userId,
            'discount_id' => $discount1->id,
            'assigned_at' => Carbon::now(),
        ]);

        UserDiscount::create([
            'user_id' => $userId,
            'discount_id' => $discount2->id,
            'assigned_at' => Carbon::now(),
        ]);

        $result = $service->apply($userId, 100.00);
        $this->assertLessThanOrEqual(50.00, $result['discount_amount']);
    }

    public function test_apply_discount_fixed_amount_works()
    {
        $service = new DiscountService();
        $userId = 1;

        $discount = Discount::create([
            'code' => 'FIXED10',
            'name' => 'Fixed $10',
            'type' => 'fixed',
            'value' => 10.00,
            'is_active' => true,
        ]);

        UserDiscount::create([
            'user_id' => $userId,
            'discount_id' => $discount->id,
            'assigned_at' => Carbon::now(),
        ]);

        $result = $service->apply($userId, 100.00);
        $this->assertEquals(90.00, $result['final_amount']);
        $this->assertEquals(10.00, $result['discount_amount']);
    }

    public function test_apply_discount_is_idempotent_with_same_key()
    {
        $service = new DiscountService();
        $userId = 1;

        $discount = Discount::create([
            'code' => 'IDEMPOTENT',
            'name' => 'Idempotent Test',
            'type' => 'percentage',
            'value' => 10,
            'is_active' => true,
        ]);

        $userDiscount = UserDiscount::create([
            'user_id' => $userId,
            'discount_id' => $discount->id,
            'assigned_at' => Carbon::now(),
        ]);

        $idempotencyKey = 'test-key-123';

        $result1 = $service->apply($userId, 100.00, $idempotencyKey);
        $this->assertEquals(90.00, $result1['final_amount']);
        $this->assertEquals(10.00, $result1['discount_amount']);

        $userDiscount->refresh();
        $discount->refresh();
        $usageAfterFirst = $userDiscount->usage_count;
        $totalUsageAfterFirst = $discount->current_total_usage;

        $result2 = $service->apply($userId, 100.00, $idempotencyKey);
        $this->assertEquals(90.00, $result2['final_amount']);
        $this->assertEquals(10.00, $result2['discount_amount']);

        $userDiscount->refresh();
        $discount->refresh();
        $this->assertEquals($usageAfterFirst, $userDiscount->usage_count, 'Usage count should not increment on idempotent call');
        $this->assertEquals($totalUsageAfterFirst, $discount->current_total_usage, 'Total usage should not increment on idempotent call');
    }
}
