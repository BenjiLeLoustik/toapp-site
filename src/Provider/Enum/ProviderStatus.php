<?php

declare(strict_types=1);

namespace App\Provider\Enum;

use App\Icon\Enum\Icon;

enum ProviderStatus: string
{
    case Pending = 'pending';
    case Approved = 'approved';
    case Rejected = 'rejected';
    case Suspended = 'suspended';

    public function label(): string
    {
        return 'provider.status.' . $this->value;
    }

    public function icon(): Icon
    {
        return match ($this) {
            self::Pending => Icon::Hourglass,
            self::Approved => Icon::BadgeCheck,
            self::Rejected => Icon::CircleX,
            self::Suspended => Icon::Ban,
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
