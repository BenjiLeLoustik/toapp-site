<?php

declare(strict_types=1);

namespace App\Store\Coupon\Enum;

use App\Shared\Enum\TranslatableEnumInterface;
use App\Shared\Enum\TranslatableEnumTrait;
use App\Store\Discount\StoreDiscountType;

enum StoreCouponType: string implements TranslatableEnumInterface
{
    use TranslatableEnumTrait;

    case Percent = 'percent';
    case Amount = 'amount';
    case Shipping = 'shipping';

    public function discount(): ?StoreDiscountType
    {
        return StoreDiscountType::tryFrom($this->value);
    }
}
