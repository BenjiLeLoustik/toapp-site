<?php

declare(strict_types=1);

namespace App\Icon;

use App\Icon\Enum\IconPack;

class IconReference
{
    public const PATTERN = '/^(?:[a-z0-9]+(?:-[a-z0-9]+)*:)?[a-z0-9]+(?:-[a-z0-9]+)*$/';

    public const MAX_LENGTH = 100;

    private const SEPARATOR = ':';

    private function __construct(
        public string $pack,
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
            return new self(IconPack::Lucide->value, $reference);
        }

        [$pack, $name] = explode(self::SEPARATOR, $reference, 2);

        return new self($pack, $name);
    }

    public static function format(string $pack, string $name): string
    {
        return $pack === IconPack::Lucide->value ? $name : $pack . self::SEPARATOR . $name;
    }
}
