<?php

declare(strict_types=1);

namespace App\Page\Enum;

use App\Icon\Enum\Icon;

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

    public function icon(): Icon
    {
        return match ($this) {
            self::About => Icon::Users,
            self::LegalNotice => Icon::Landmark,
            self::Terms => Icon::ScrollText,
            self::Privacy => Icon::ShieldCheck,
            self::Cookies => Icon::Cookie,
        };
    }
}
