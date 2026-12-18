<?php

declare(strict_types=1);

namespace App\Page\Enum;

enum PageType: string
{
    case About = 'about';
    case LegalNotice = 'legal-notice';
    case Terms = 'terms';
    case Privacy = 'privacy';
    case Cookies = 'cookies';

    public const PATTERN = 'about|legal-notice|terms|privacy|cookies';

    public function isLegal(): bool
    {
        return $this !== self::About;
    }

    public function icon(): string
    {
        return match ($this) {
            self::About => 'users',
            self::LegalNotice => 'landmark',
            self::Terms => 'scroll-text',
            self::Privacy => 'shield-check',
            self::Cookies => 'cookie',
        };
    }
}
