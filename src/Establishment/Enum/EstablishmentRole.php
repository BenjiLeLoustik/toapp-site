<?php

declare(strict_types=1);

namespace App\Establishment\Enum;

enum EstablishmentRole: string
{
    case Owner = 'owner';
    case Manager = 'manager';
    case Employee = 'employee';

    public function label(): string
    {
        return 'establishment.roles.' . $this->value;
    }
}
