<?php

declare(strict_types=1);

namespace App\Provider\Request\Enum;

enum ServiceRequestParty: string
{
    case Organizer = 'organizer';
    case Provider = 'provider';
    case Team = 'team';

    public function other(): self
    {
        return $this === self::Organizer ? self::Provider : self::Organizer;
    }
}
