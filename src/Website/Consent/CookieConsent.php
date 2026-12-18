<?php

declare(strict_types=1);

namespace App\Website\Consent;

use NeoPHP\Component\Cookie\CookieManagerInterface;

class CookieConsent
{
    public const COOKIE = 'cookie_consent';
    public const VERSION = 1;
    public const LIFETIME = 15552000;
    public const EXTERNAL = 'external';
    public const AUDIENCE = 'audience';
    public const CATEGORIES = [self::EXTERNAL, self::AUDIENCE];

    private ?array $choices = null;

    public function __construct(private CookieManagerInterface $cookies)
    {
    }

    public function isDecided(): bool
    {
        return $this->choices() !== [];
    }

    public function allows(string $category): bool
    {
        return ($this->choices()[$category] ?? false) === true;
    }

    public function choices(): array
    {
        if ($this->choices !== null) {
            return $this->choices;
        }

        $data = json_decode((string) $this->cookies->get(self::COOKIE, ''), true);

        if (!is_array($data) || ($data['v'] ?? null) !== self::VERSION) {
            return $this->choices = [];
        }

        $choices = [];

        foreach (self::CATEGORIES as $category) {
            $choices[$category] = ($data[$category] ?? false) === true;
        }

        return $this->choices = $choices;
    }
}
