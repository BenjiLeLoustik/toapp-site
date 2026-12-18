<?php

declare(strict_types=1);

namespace App\Settings;

use App\Entity\User;
use App\Form\Settings\DisplayForm;
use App\Helper\DateHelper;
use App\Helper\GeoHelper;
use App\Notification\Enum\NotificationType;
use App\Repository\UserRepository;
use App\Service\FormatContext;
use App\Settings\Enum\DateFormat;
use App\Settings\Enum\TimeFormat;
use App\Shared\Enum\DistanceUnit;
use App\Shared\Exception\BadRequestException;
use App\Website\Currencies;
use App\Website\WebsiteContext;
use NeoPHP\Package\Security\Hasher\UserPasswordHasher;
use NeoPHP\Package\Translation\TranslationManagerInterface;

class SettingsManager
{
    private const EXAMPLE_TIMEZONE = 'UTC';

    private const EXAMPLE_TIME = '18:30';

    private const EXAMPLE_KILOMETERS = 12.0;

    public function __construct(
        private UserRepository $users,
        private UserPasswordHasher $hasher,
        private FormatContext $format,
        private WebsiteContext $website,
        private TranslationManagerInterface $translator,
    ) {
    }

    public function display(User $user): array
    {
        return [
            'distanceUnit' => DistanceUnit::tryFrom((string) $user->getPreference('distanceUnit')),
            'dateFormat' => DateFormat::tryFrom((string) $user->getPreference('dateFormat')),
            'timeFormat' => TimeFormat::tryFrom((string) $user->getPreference('timeFormat')),
            'currency' => ($this->website->findCurrency((string) $user->getPreference('currency')) ?? $this->website->currency())?->getCode(),
            'timezone' => $user->getPreference('timezone') ?? DisplayForm::AUTOMATIC_TIMEZONE,
        ];
    }

    public function displayExamples(): array
    {
        $locale = $this->format->locale();
        $date = date('Y') . '-12-31 ' . self::EXAMPLE_TIME;
        $format = static fn (string $dateStyle, string $timeStyle, ?string $pattern = null): string => DateHelper::format(
            $date,
            $dateStyle,
            $timeStyle,
            $locale,
            self::EXAMPLE_TIMEZONE,
            $pattern,
        );
        $distance = function (DistanceUnit $unit) use ($locale): array {
            $label = GeoHelper::formatDistance(self::EXAMPLE_KILOMETERS, $unit, $locale);

            return [
                'label' => $label,
                'preview' => $this->translator->translate('settings.display.preview.distance', ['distance' => $label]),
            ];
        };
        $examples = [
            'dateFormat' => ['' => ['label' => $format('medium', 'none'), 'preview' => $format('full', 'none')]],
            'timeFormat' => ['' => ['label' => $format('none', 'short'), 'preview' => $format('none', 'short')]],
            'distanceUnit' => ['' => $distance($this->website->distanceUnit())],
        ];

        foreach (DateFormat::cases() as $case) {
            $examples['dateFormat'][$case->value] = [
                'label' => $format('none', 'none', $case->pattern()),
                'preview' => $format('none', 'none', 'EEEE ' . $case->pattern()),
            ];
        }

        foreach (TimeFormat::cases() as $case) {
            $time = $format('none', 'none', $case->pattern());
            $examples['timeFormat'][$case->value] = ['label' => $time, 'preview' => $time];
        }

        foreach (DistanceUnit::cases() as $case) {
            $examples['distanceUnit'][$case->value] = $distance($case);
        }

        return $examples;
    }

    public function currencySymbols(): array
    {
        $symbols = [];

        foreach ($this->website->currencies() as $currency) {
            $symbols[$currency->getCode()] = $currency->getSymbol() ?? Currencies::icon($currency->getCode(), $this->format->locale());
        }

        return $symbols;
    }

    public function updateDisplay(User $user, array $data): void
    {
        $this->users->save($user->setPreferences([
            'distanceUnit' => $data['distanceUnit']?->value,
            'dateFormat' => $data['dateFormat']?->value,
            'timeFormat' => $data['timeFormat']?->value,
            'currency' => $data['currency'] === $this->website->currency()?->getCode() ? null : $data['currency'],
            'timezone' => $data['timezone'] === DisplayForm::AUTOMATIC_TIMEZONE ? null : $data['timezone'],
        ]), true);
    }

    public function notifications(User $user): array
    {
        $notifications = [];

        foreach (NotificationType::cases() as $type) {
            $notifications[$type->value] = $user->wantsNotification($type);
        }

        return $notifications;
    }

    public function updateNotifications(User $user, array $data): void
    {
        $notifications = [];

        foreach (NotificationType::cases() as $type) {
            $notifications[$type->value] = (bool) ($data[$type->value] ?? false);
        }

        $this->users->save($user->setPreferences(['notifications' => $notifications]), true);
    }

    public function updatePassword(User $user, string $currentPassword, string $password): void
    {
        if (!$this->hasher->isPasswordValid($user, $currentPassword)) {
            throw new BadRequestException('settings.wrong_password');
        }

        $this->users->save($user->setPassword($this->hasher->hashPassword($user, $password)), true);
    }
}
