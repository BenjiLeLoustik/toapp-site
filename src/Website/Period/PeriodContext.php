<?php

declare(strict_types=1);

namespace App\Website\Period;

use App\Helper\DateHelper;
use App\Website\Period\Enum\Period;
use App\Website\WebsiteContext;
use DateTimeImmutable;
use DateTimeInterface;
use DateTimeZone;
use NeoPHP\Component\Cookie\CookieManagerInterface;

class PeriodContext
{
    public const AUTO = 'auto';
    public const CHOICE_COOKIE = 'period';
    public const TIMEZONE_COOKIE = 'timezone';

    private const LIFETIME = 31536000;

    public function __construct(
        private WebsiteContext $website,
        private CookieManagerInterface $cookies,
    ) {
    }

    public function chosen(): ?Period
    {
        return Period::tryFrom((string) $this->cookies->get(self::CHOICE_COOKIE, ''));
    }

    public function choose(?Period $period): void
    {
        if ($period === null) {
            $this->cookies->remove(self::CHOICE_COOKIE);

            return;
        }

        $this->cookies->set(self::CHOICE_COOKIE, $period->value, [
            'lifetime' => self::LIFETIME
        ]);
    }

    public function isAuto(): bool
    {
        return $this->chosen() === null;
    }

    public function mode(): string
    {
        return $this->chosen()?->value ?? self::AUTO;
    }

    public function modes(): array
    {
        return [self::AUTO, ...Period::values()];
    }

    public function timezone(): string
    {
        $browser = (string) $this->cookies->get(self::TIMEZONE_COOKIE, '');

        return DateHelper::isValidTimezone($browser)
            ? $browser
            : $this->website->timezone();
    }

    public function now(): DateTimeImmutable
    {
        return new DateTimeImmutable('now', new DateTimeZone($this->timezone()));
    }

    public function current(): Period
    {
        return $this->chosen() ?? $this->at($this->now());
    }

    public function at(DateTimeInterface $date): Period
    {
        foreach (Period::cases() as $period) {
            if ($this->range($period)->contains($date)) {
                return $period;
            }
        }

        return Period::Day;
    }

    public function isDay(): bool
    {
        return $this->current() === Period::Day;
    }

    public function isNight(): bool
    {
        return $this->current() === Period::Night;
    }

    public function range(Period $period): PeriodRange
    {
        return $this->website->config()?->getPeriodRange($period)
            ?? PeriodRange::fromArray($period->defaultRange());
    }

    public function ranges(): array
    {
        $ranges = [];

        foreach (Period::cases() as $period) {
            $ranges[$period->value] = $this->range($period)->toArray();
        }

        return $ranges;
    }
}