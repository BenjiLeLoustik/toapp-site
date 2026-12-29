<?php

declare(strict_types=1);

namespace App\Icon;

use App\Icon\Enum\IconPack;

class IconReference
{
    public const PATTERN = '/^(?:[a-z]+:)?[a-z0-9]+(?:-[a-z0-9]+)*$/';

    public const MAX_LENGTH = 50;

    private const SEPARATOR = ':';

    private function __construct(
        public IconPack $pack,
        public string $name,
    ) {
    }

    public static function parse(string $reference): ?self
    {
        $reference = trim($reference);

        if (preg_match(self::PATTERN, $reference) !== 1) {
            return null;
        }

        if (!str_contains($reference, self::SEPARATOR)) {
            return new self(IconPack::Lucide, $reference);
        }

        [$pack, $name] = explode(self::SEPARATOR, $reference, 2);
        $pack = IconPack::tryFrom($pack);

        return $pack === null ? null : new self($pack, $name);
    }

    public static function format(IconPack $pack, string $name): string
    {
        return $pack === IconPack::Lucide ? $name : $pack->value . self::SEPARATOR . $name;
    }
}
