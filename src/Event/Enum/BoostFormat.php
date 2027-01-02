<?php

declare(strict_types=1);

namespace App\Event\Enum;

use App\Shared\Enum\TranslatableEnumInterface;
use App\Shared\Enum\TranslatableEnumTrait;

enum BoostFormat: string implements TranslatableEnumInterface
{
    use TranslatableEnumTrait;

    case Top = 'top';
    case Large = 'large';

    public function icon(): string
    {
        return match ($this) {
            self::Top => 'rocket',
            self::Large => 'maximize-2',
        };
    }
}
