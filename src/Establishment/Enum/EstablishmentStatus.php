<?php

declare(strict_types=1);

namespace App\Establishment\Enum;

enum EstablishmentStatus: string
{
    case Pending = 'pending';
    case Approved = 'approved';
    case Rejected = 'rejected';
    case Suspended = 'suspended';

    public function label(): string
    {
        return 'establishment.status.' . $this->value;
    }

    public function icon(): string
    {
        return match ($this) {
            self::Pending => 'hourglass',
            self::Approved => 'badge-check',
            self::Rejected => 'circle-x',
            self::Suspended => 'ban',
        };
    }

    public function tone(): string
    {
        return match ($this) {
            self::Pending => 'pending',
            self::Approved => 'published',
            self::Rejected, self::Suspended => 'refused',
        };
    }
}
