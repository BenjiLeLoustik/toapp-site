<?php

namespace App\Helper;

use Transliterator;

class StringHelper
{
    private static ?Transliterator $transliterator = null;

    private function __construct()
    {
    }

    public static function toAscii(string $value): string
    {
        if (class_exists(Transliterator::class)) {
            self::$transliterator ??= Transliterator::create('Any-Latin; Latin-ASCII');
            $ascii = self::$transliterator?->transliterate($value);

            if (is_string($ascii)) {
                return $ascii;
            }
        }

        $ascii = @iconv('UTF-8', 'ASCII//TRANSLIT//IGNORE', $value);

        return is_string($ascii) ? $ascii : $value;
    }

    public static function slug(?string $value, string $separator = '-'): string
    {
        $value = strtolower(self::toAscii(trim((string) $value)));
        $value = preg_replace('/[^a-z0-9]+/', $separator, $value) ?? '';

        return trim($value, $separator);
    }

    public static function escapeLike(string $value): string
    {
        return addcslashes($value, '%_\\');
    }

    public static function truncate(
        ?string $value,
        int $length,
        string $suffix = '...',
        bool $preserveWords = true
    ): string {
        $value = trim((string) $value);

        if (mb_strlen($value) <= $length) {
            return $value;
        }

        $cut = mb_substr($value, 0, max(0, $length - mb_strlen($suffix)));

        if ($preserveWords) {
            $space = mb_strrpos($cut, ' ');

            if ($space !== false && $space > 0) {
                $cut = mb_substr($cut, 0, $space);
            }
        }

        return rtrim($cut, " \t\n\r\0\x0B.,;:!?-") . $suffix;
    }

    public static function excerpt(?string $html, int $length = 160, string $suffix = '...'): string
    {
        $text = html_entity_decode(strip_tags((string) $html), ENT_QUOTES | ENT_HTML5, 'UTF-8');
        $text = preg_replace('/\s+/u', ' ', $text) ?? '';

        return self::truncate($text, $length, $suffix);
    }

    public static function initials(?string $name, int $max = 2): string
    {
        $words = preg_split('/[\s\-]+/u', trim((string) $name), -1, PREG_SPLIT_NO_EMPTY) ?: [];
        $initials = '';

        foreach (array_slice($words, 0, $max) as $word) {
            $initials .= mb_strtoupper(mb_substr($word, 0, 1));
        }

        return $initials;
    }

    public static function ucfirst(string $value): string
    {
        return mb_strtoupper(mb_substr($value, 0, 1)) . mb_substr($value, 1);
    }

    public static function token(int $bytes = 16): string
    {
        return bin2hex(random_bytes(max(1, $bytes)));
    }
}