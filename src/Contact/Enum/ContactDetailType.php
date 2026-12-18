<?php

declare(strict_types=1);

namespace App\Contact\Enum;

enum ContactDetailType: string
{
    case Phone = 'phone';
    case Email = 'email';
    case Address = 'address';
    case Link = 'link';
    case Text = 'text';

    public function icon(): string
    {
        return match ($this) {
            self::Phone => 'phone',
            self::Email => 'mail',
            self::Address => 'map-pin',
            self::Link => 'link',
            self::Text => 'info',
        };
    }

    public function isTranslatable(): bool
    {
        return $this === self::Link || $this === self::Text;
    }

    public function accepts(string $value): bool
    {
        return match ($this) {
            self::Phone => preg_match('/^(?=(?:.*\d){3})\+?[\d\s().\/-]+$/', $value) === 1,
            self::Email => filter_var($value, FILTER_VALIDATE_EMAIL) !== false,
            self::Link => filter_var($value, FILTER_VALIDATE_URL) !== false && preg_match('#^https?://#i', $value) === 1,
            self::Address, self::Text => $value !== '',
        };
    }

    public function url(string $value): ?string
    {
        return match ($this) {
            self::Phone => 'tel:' . preg_replace('/[^\d+]/', '', str_replace('(0)', '', $value)),
            self::Email => 'mailto:' . $value,
            self::Link => $value,
            self::Address, self::Text => null,
        };
    }

    public function display(string $value): string
    {
        return $this === self::Link ? rtrim((string) preg_replace('#^https?://(?:www\.)?#i', '', $value), '/') : $value;
    }
}
