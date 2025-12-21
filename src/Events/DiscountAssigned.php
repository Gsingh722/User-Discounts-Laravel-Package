<?php

namespace Gsingh722\UserDiscounts\Events;

use Illuminate\Foundation\Events\Dispatchable;
use Illuminate\Queue\SerializesModels;
use Gsingh722\UserDiscounts\Models\UserDiscount;

class DiscountAssigned
{
    use Dispatchable, SerializesModels;

    public function __construct(
        public UserDiscount $userDiscount
    ) {
    }
}
