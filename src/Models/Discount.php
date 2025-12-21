<?php

namespace Gsingh722\UserDiscounts\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Carbon\Carbon;

class Discount extends Model
{
    protected $table = 'discounts';

    protected $fillable = [
        'code',
        'name',
        'description',
        'type',
        'value',
        'is_active',
        'starts_at',
        'expires_at',
        'max_usage_per_user',
        'max_total_usage',
        'current_total_usage',
        'stacking_priority',
    ];

    protected $casts = [
        'is_active' => 'boolean',
        'value' => 'decimal:2',
        'starts_at' => 'datetime',
        'expires_at' => 'datetime',
        'max_usage_per_user' => 'integer',
        'max_total_usage' => 'integer',
        'current_total_usage' => 'integer',
        'stacking_priority' => 'integer',
    ];

    public function userDiscounts(): HasMany
    {
        return $this->hasMany(UserDiscount::class);
    }

    public function audits(): HasMany
    {
        return $this->hasMany(DiscountAudit::class);
    }

    public function isExpired(): bool
    {
        if (!$this->expires_at) {
            return false;
        }

        return Carbon::now()->isAfter($this->expires_at);
    }

    public function isActive(): bool
    {
        if (!$this->is_active) {
            return false;
        }

        if ($this->isExpired()) {
            return false;
        }

        if ($this->starts_at && Carbon::now()->isBefore($this->starts_at)) {
            return false;
        }

        return true;
    }

    public function hasReachedTotalUsageLimit(): bool
    {
        if (!$this->max_total_usage) {
            return false;
        }

        return $this->current_total_usage >= $this->max_total_usage;
    }
}
