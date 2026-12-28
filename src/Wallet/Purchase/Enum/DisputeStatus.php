<?php

declare(strict_types=1);

namespace App\Wallet\Purchase\Enum;

use App\Shared\Enum\TranslatableEnumInterface;
use App\Shared\Enum\TranslatableEnumTrait;

enum DisputeStatus: string implements TranslatableEnumInterface
{
    use TranslatableEnumTrait;

    case Open = 'open';
    case Won = 'won';
    case Lost = 'lost';

    public static function fromStripe(string $status): ?self
    {
        return match ($status) {
            'needs_response', 'under_review' => self::Open,
            'won' => self::Won,
            'lost' => self::Lost,
            default => null,
        };
    }

    public function tone(): string
    {
        return match ($this) {
            self::Open => 'pending',
            self::Won => 'confirmed',
            self::Lost => 'cancelled',
        };
    }
}
