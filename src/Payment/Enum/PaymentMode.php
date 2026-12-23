<?php

declare(strict_types=1);

namespace App\Payment\Enum;

use App\Shared\Enum\TranslatableEnumInterface;
use App\Shared\Enum\TranslatableEnumTrait;

enum PaymentMode: string implements TranslatableEnumInterface
{
    use TranslatableEnumTrait;

    case Live = 'live';
    case Test = 'test';

    public static function of(bool $live): self
    {
        return $live ? self::Live : self::Test;
    }

    public function isLive(): bool
    {
        return $this === self::Live;
    }
}
