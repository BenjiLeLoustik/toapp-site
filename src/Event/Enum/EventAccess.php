<?php

namespace App\Event\Enum;

use App\Shared\Enum\TranslatableEnumInterface;
use App\Shared\Enum\TranslatableEnumTrait;

enum EventAccess: string implements TranslatableEnumInterface
{
    use TranslatableEnumTrait;

    case Public = 'public';
    case Private = 'private';
    case Invitation = 'invitation';
    case Validation = 'validation';

    public function confirmsReservations(): bool
    {
        return $this !== self::Validation;
    }

    public function isListed(): bool
    {
        return $this === self::Public;
    }
}