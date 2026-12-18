<?php

declare(strict_types=1);

namespace App\Review\Enum;

enum TrustLevel: string
{
    case Unknown = 'unknown';
    case Unconfirmed = 'unconfirmed';
    case Risky = 'risky';
    case Average = 'average';
    case Trusted = 'trusted';

    private const REQUIRED_AUTHORS = 3;

    private const AVERAGE_SCORE = 40;

    private const TRUSTED_SCORE = 70;

    public static function of(?int $score, int $authors): self
    {
        return match (true) {
            $score === null => self::Unknown,
            $authors < self::REQUIRED_AUTHORS => self::Unconfirmed,
            $score < self::AVERAGE_SCORE => self::Risky,
            $score < self::TRUSTED_SCORE => self::Average,
            default => self::Trusted,
        };
    }

    public function icon(): string
    {
        return match ($this) {
            self::Unknown, self::Unconfirmed => 'shield',
            self::Risky => 'shield-alert',
            self::Average => 'shield-half',
            self::Trusted => 'shield-check',
        };
    }
}
