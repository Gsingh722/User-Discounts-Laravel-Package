<?php

namespace Gsingh722\UserDiscounts\Services;

use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Event;
use Gsingh722\UserDiscounts\Events\DiscountAssigned;
use Gsingh722\UserDiscounts\Events\DiscountRevoked;
use Gsingh722\UserDiscounts\Events\DiscountApplied;
use Gsingh722\UserDiscounts\Models\Discount;
use Gsingh722\UserDiscounts\Models\UserDiscount;
use Gsingh722\UserDiscounts\Models\DiscountAudit;
use Carbon\Carbon;

class DiscountService
{
    public function assign(int $userId, int $discountId): UserDiscount
    {
        $discount = Discount::findOrFail($discountId);

        if (!$discount->isActive()) {
            throw new \RuntimeException('Cannot assign inactive or expired discount');
        }

        $userDiscount = UserDiscount::firstOrCreate(
            [
                'user_id' => $userId,
                'discount_id' => $discountId,
            ],
            [
                'assigned_at' => Carbon::now(),
            ]
        );

        if ($userDiscount->wasRecentlyCreated) {
            DiscountAudit::create([
                'user_id' => $userId,
                'discount_id' => $discountId,
                'user_discount_id' => $userDiscount->id,
                'action' => 'assigned',
            ]);

            Event::dispatch(new DiscountAssigned($userDiscount));
        }

        return $userDiscount;
    }

    public function revoke(int $userId, int $discountId): bool
    {
        $userDiscount = UserDiscount::where('user_id', $userId)
            ->where('discount_id', $discountId)
            ->whereNull('revoked_at')
            ->first();

        if (!$userDiscount) {
            return false;
        }

        $userDiscount->update([
            'revoked_at' => Carbon::now(),
        ]);

        DiscountAudit::create([
            'user_id' => $userId,
            'discount_id' => $discountId,
            'user_discount_id' => $userDiscount->id,
            'action' => 'revoked',
        ]);

        Event::dispatch(new DiscountRevoked($userDiscount));

        return true;
    }

    public function eligibleFor(int $userId): array
    {
        $userDiscounts = UserDiscount::where('user_id', $userId)
            ->whereNull('revoked_at')
            ->with('discount')
            ->get();

        $eligible = [];

        foreach ($userDiscounts as $userDiscount) {
            $discount = $userDiscount->discount;

            if (!$discount->isActive()) {
                continue;
            }

            if ($userDiscount->hasReachedUsageLimit()) {
                continue;
            }

            if ($discount->hasReachedTotalUsageLimit()) {
                continue;
            }

            $eligible[] = $userDiscount;
        }

        return $eligible;
    }

    public function apply(int $userId, float $originalAmount, ?string $idempotencyKey = null): array
    {
        return DB::transaction(function () use ($userId, $originalAmount, $idempotencyKey) {
            if ($idempotencyKey) {
                $existingAudit = DiscountAudit::where('user_id', $userId)
                    ->where('action', 'applied')
                    ->where('idempotency_key', $idempotencyKey)
                    ->where('original_amount', $originalAmount)
                    ->first();

                if ($existingAudit) {
                    $appliedDiscounts = DiscountAudit::where('user_id', $userId)
                        ->where('action', 'applied')
                        ->where('idempotency_key', $idempotencyKey)
                        ->where('original_amount', $originalAmount)
                        ->get()
                        ->map(function ($audit) {
                            return [
                                'discount_id' => $audit->discount_id,
                                'discount_code' => $audit->discount->code,
                                'discount_amount' => $audit->discount_amount,
                            ];
                        })
                        ->toArray();

                    $totalDiscount = DiscountAudit::where('user_id', $userId)
                        ->where('action', 'applied')
                        ->where('idempotency_key', $idempotencyKey)
                        ->where('original_amount', $originalAmount)
                        ->sum('discount_amount');

                    return [
                        'original_amount' => $originalAmount,
                        'discount_amount' => $totalDiscount,
                        'final_amount' => $originalAmount - $totalDiscount,
                        'applied_discounts' => $appliedDiscounts,
                    ];
                }
            }

            $eligibleDiscounts = $this->eligibleFor($userId);

            if (empty($eligibleDiscounts)) {
                return [
                    'original_amount' => $originalAmount,
                    'discount_amount' => 0,
                    'final_amount' => $originalAmount,
                    'applied_discounts' => [],
                ];
            }

            $stackingOrder = config('user-discounts.stacking_order', 'asc');
            usort($eligibleDiscounts, function ($a, $b) use ($stackingOrder) {
                $priorityA = $a->discount->stacking_priority;
                $priorityB = $b->discount->stacking_priority;

                if ($stackingOrder === 'desc') {
                    return $priorityB <=> $priorityA;
                }

                return $priorityA <=> $priorityB;
            });

            $currentAmount = $originalAmount;
            $totalDiscountAmount = 0;
            $appliedDiscounts = [];
            $maxPercentageCap = config('user-discounts.max_percentage_cap', 100);
            $totalPercentage = 0;

            foreach ($eligibleDiscounts as $userDiscount) {
                $discount = $userDiscount->discount;

                $userDiscountLock = UserDiscount::lockForUpdate()
                    ->where('id', $userDiscount->id)
                    ->first();

                if (!$userDiscountLock || $userDiscountLock->isRevoked()) {
                    continue;
                }

                if ($userDiscountLock->hasReachedUsageLimit()) {
                    continue;
                }

                $discountLock = Discount::lockForUpdate()
                    ->where('id', $discount->id)
                    ->first();

                if (!$discountLock || !$discountLock->isActive()) {
                    continue;
                }

                if ($discountLock->hasReachedTotalUsageLimit()) {
                    continue;
                }

                $discountValue = 0;

                if ($discount->type === 'percentage') {
                    $percentage = min($discount->value, $maxPercentageCap - $totalPercentage);
                    if ($percentage > 0) {
                        $discountValue = ($currentAmount * $percentage) / 100;
                        $totalPercentage += $percentage;
                    }
                } else {
                    $discountValue = min($discount->value, $currentAmount);
                }

                if ($discountValue > 0) {
                    $roundingMode = config('user-discounts.rounding.mode', 'half_up');
                    $precision = config('user-discounts.rounding.precision', 2);

                    $discountValue = match ($roundingMode) {
                        'half_up' => round($discountValue, $precision, PHP_ROUND_HALF_UP),
                        'half_down' => round($discountValue, $precision, PHP_ROUND_HALF_DOWN),
                        'half_even' => round($discountValue, $precision, PHP_ROUND_HALF_EVEN),
                        'half_odd' => round($discountValue, $precision, PHP_ROUND_HALF_ODD),
                        'floor' => floor($discountValue * pow(10, $precision)) / pow(10, $precision),
                        'ceil' => ceil($discountValue * pow(10, $precision)) / pow(10, $precision),
                        default => round($discountValue, $precision, PHP_ROUND_HALF_UP),
                    };

                    $currentAmount -= $discountValue;
                    $totalDiscountAmount += $discountValue;

                    $userDiscountLock->increment('usage_count');
                    $discountLock->increment('current_total_usage');

                    $audit = DiscountAudit::create([
                        'user_id' => $userId,
                        'discount_id' => $discount->id,
                        'user_discount_id' => $userDiscountLock->id,
                        'action' => 'applied',
                        'original_amount' => $originalAmount,
                        'discount_amount' => $discountValue,
                        'final_amount' => $originalAmount - $totalDiscountAmount,
                        'idempotency_key' => $idempotencyKey,
                        'metadata' => $idempotencyKey ? ['idempotency_key' => $idempotencyKey] : null,
                    ]);

                    Event::dispatch(new DiscountApplied($audit));

                    $appliedDiscounts[] = [
                        'discount_id' => $discount->id,
                        'discount_code' => $discount->code,
                        'discount_amount' => $discountValue,
                    ];
                }
            }

            $finalAmount = max(0, $originalAmount - $totalDiscountAmount);

            return [
                'original_amount' => $originalAmount,
                'discount_amount' => $totalDiscountAmount,
                'final_amount' => $finalAmount,
                'applied_discounts' => $appliedDiscounts,
            ];
        });
    }
}
