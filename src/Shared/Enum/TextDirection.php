<?php

declare(strict_types=1);

namespace App\Shared\Enum;

use Locale;

enum TextDirection: string implements TranslatableEnumInterface
{
    use TranslatableEnumTrait;

    private const RIGHT_TO_LEFT_SCRIPTS = ['Arab', 'Hebr', 'Syrc', 'Thaa', 'Nkoo', 'Adlm'];

    private const RIGHT_TO_LEFT_LANGUAGES = ['ar', 'ckb', 'dv', 'fa', 'he', 'ks', 'ps', 'sd', 'syr', 'ug', 'ur', 'yi'];

    case LeftToRight = 'ltr';
    case RightToLeft = 'rtl';

    public static function fromLocale(string $locale): self
    {
        $script = (string) Locale::getScript($locale);

        $rightToLeft = $script !== ''
            ? in_array($script, self::RIGHT_TO_LEFT_SCRIPTS, true)
            : in_array(Locale::getPrimaryLanguage($locale), self::RIGHT_TO_LEFT_LANGUAGES, true);

        return $rightToLeft ? self::RightToLeft : self::LeftToRight;
    }
}
