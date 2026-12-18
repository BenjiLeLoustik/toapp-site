<?php

declare(strict_types=1);

namespace App\Service;

use App\Entity\User;
use App\Entity\WebsiteCurrency;
use App\Helper\DateHelper;
use App\Settings\Enum\DateFormat;
use App\Settings\Enum\TimeFormat;
use App\Shared\Enum\DistanceUnit;
use App\Website\WebsiteContext;
use Closure;
use DateTimeImmutable;
use DateTimeInterface;
use DateTimeZone;
use NeoPHP\Package\Security\SecurityManagerInterface;
use NeoPHP\Package\Translation\TranslationManagerInterface;

class FormatContext
{
    private const NO_STYLE = 'none';

    private const FULL_STYLE = 'full';

    private const INPUT_FORMAT = 'Y-m-d H:i';

    private bool $forRecipient = false;

    private ?User $recipient = null;

    public function __construct(
        private TranslationManagerInterface $translator,
        private WebsiteContext $website,
        private SecurityManagerInterface $security,
    ) {
    }

    public function forRecipient(?User $recipient, Closure $callback): mixed
    {
        $previous = [$this->forRecipient, $this->recipient];
        [$this->forRecipient, $this->recipient] = [true, $recipient];

        try {
            return $callback();
        } finally {
            [$this->forRecipient, $this->recipient] = $previous;
        }
    }

    public function locale(): string
    {
        return $this->translator->getLocale();
    }

    public function timezone(): string
    {
        $timezone = $this->preference('timezone');

        if (DateHelper::isValidTimezone($timezone)) {
            return $timezone;
        }

        return $this->forRecipient ? $this->website->timezone() : $this->website->period()->timezone();
    }

    public function toStorage(?DateTimeInterface $date): ?DateTimeImmutable
    {
        if ($date === null) {
            return null;
        }

        return (new DateTimeImmutable($date->format(self::INPUT_FORMAT), new DateTimeZone($this->timezone())))
            ->setTimezone(new DateTimeZone(date_default_timezone_get()));
    }

    public function toDisplay(?DateTimeImmutable $date): ?DateTimeImmutable
    {
        return $date?->setTimezone(new DateTimeZone($this->timezone()));
    }

    public function distanceUnit(): DistanceUnit
    {
        return DistanceUnit::tryFrom((string) $this->preference('distanceUnit')) ?? $this->website->distanceUnit();
    }

    public function currency(): ?WebsiteCurrency
    {
        return $this->website->findCurrency((string) $this->preference('currency')) ?? $this->website->currency();
    }

    public function dateStyle(): string
    {
        return 'medium';
    }

    public function timeStyle(): string
    {
        return 'short';
    }

    public function format(
        DateTimeInterface|string|int|null $date,
        ?string $dateStyle = null,
        ?string $timeStyle = null,
        ?string $pattern = null,
        ?string $locale = null,
        ?string $timezone = null,
    ): string {
        $dateStyle ??= $this->dateStyle();
        $timeStyle ??= $this->timeStyle();
        $locale ??= $this->locale();

        return DateHelper::format(
            $date,
            $dateStyle,
            $timeStyle,
            $locale,
            $timezone ?? $this->timezone(),
            $pattern ?? $this->pattern($locale, $dateStyle, $timeStyle),
        );
    }

    private function pattern(string $locale, string $dateStyle, string $timeStyle): ?string
    {
        $date = DateFormat::tryFrom((string) $this->preference('dateFormat'));
        $time = TimeFormat::tryFrom((string) $this->preference('timeFormat'));

        if ($date === null && $time === null) {
            return null;
        }

        $pattern = DateHelper::pattern($locale, $dateStyle, $timeStyle);

        if ($date !== null && $dateStyle !== self::NO_STYLE) {
            $pattern = str_replace(
                DateHelper::pattern($locale, $dateStyle, self::NO_STYLE),
                ($dateStyle === self::FULL_STYLE ? 'EEEE ' : '') . $date->pattern(),
                $pattern
            );
        }

        if ($time !== null && $timeStyle !== self::NO_STYLE) {
            $pattern = str_replace(
                DateHelper::pattern($locale, self::NO_STYLE, $timeStyle),
                $time->pattern(),
                $pattern
            );
        }

        return $pattern;
    }

    private function preference(string $name): ?string
    {
        $user = $this->forRecipient ? $this->recipient : $this->security->getUser();
        $value = $user instanceof User ? $user->getPreference($name) : null;

        return is_string($value) ? $value : null;
    }
}
