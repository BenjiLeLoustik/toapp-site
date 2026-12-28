<?php

declare(strict_types=1);

namespace App\Wallet\Purchase\Enum;

use App\Shared\Enum\TranslatableEnumInterface;
use App\Shared\Enum\TranslatableEnumTrait;

enum PurchaseIssue: string implements TranslatableEnumInterface
{
    use TranslatableEnumTrait;

    case Refunded = 'refunded';
    case Disputed = 'disputed';
}
