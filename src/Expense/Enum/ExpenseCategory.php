<?php

declare(strict_types=1);

namespace App\Expense\Enum;

use App\Icon\Enum\Icon;
use App\Shared\Enum\TranslatableEnumInterface;
use App\Shared\Enum\TranslatableEnumTrait;

enum ExpenseCategory: string implements TranslatableEnumInterface
{
    use TranslatableEnumTrait;

    case Production = 'production';
    case Shipping = 'shipping';
    case Hosting = 'hosting';
    case Marketing = 'marketing';
    case Bank = 'bank';
    case Other = 'other';

    public function icon(): Icon
    {
        return match ($this) {
            self::Production => Icon::Package,
            self::Shipping => Icon::Truck,
            self::Hosting => Icon::Globe,
            self::Marketing => Icon::Rocket,
            self::Bank => Icon::Landmark,
            self::Other => Icon::Receipt,
        };
    }
}
