<?php

declare(strict_types=1);

namespace App\Expense\Enum;

use App\Shared\Enum\TranslatableEnumInterface;
use App\Shared\Enum\TranslatableEnumTrait;

enum ExpenseRecurrence: string implements TranslatableEnumInterface
{
    use TranslatableEnumTrait;

    case Once = 'once';
    case Monthly = 'monthly';
    case Yearly = 'yearly';

    public function months(): int
    {
        return match ($this) {
            self::Once => 0,
            self::Monthly => 1,
            self::Yearly => 12,
        };
    }
}
