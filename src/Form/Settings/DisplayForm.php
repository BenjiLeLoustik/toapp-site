<?php

declare(strict_types=1);

namespace App\Form\Settings;

use App\Service\FormatContext;
use App\Settings\Enum\DateFormat;
use App\Settings\Enum\TimeFormat;
use App\Shared\Enum\DistanceUnit;
use App\Website\Currencies;
use App\Website\WebsiteContext;
use DateTimeImmutable;
use DateTimeZone;
use NeoPHP\Component\Form\Contract\AbstractForm;
use NeoPHP\Component\Form\Model\FormBuilder;
use NeoPHP\Component\Form\Type\ChoiceType;
use NeoPHP\Component\Validator\Constraint\NotBlank;

class DisplayForm extends AbstractForm
{
    public const AUTOMATIC_TIMEZONE = 'auto';

    public function __construct(
        private WebsiteContext $website,
        private FormatContext $format,
    ) {
    }

    public function buildForm(FormBuilder $builder, array $options): void
    {
        $fields = [
            'distanceUnit' => ['distance', DistanceUnit::cases()],
            'dateFormat' => ['date', DateFormat::cases()],
            'timeFormat' => ['time', TimeFormat::cases()],
        ];

        foreach ($fields as $field => [$key, $cases]) {
            $choices = [];

            foreach ($cases as $case) {
                $choices['settings.display.' . $key . '.' . $case->value] = $case;
            }

            $builder->add($field, ChoiceType::class, [
                'label' => 'settings.display.' . $key . '.label',
                'choices' => $choices,
                'placeholder' => 'settings.display.' . $key . '.automatic',
                'required' => false,
            ]);
        }

        $builder->add('currency', ChoiceType::class, [
            'label' => 'settings.display.currency.label',
            'choices' => $this->currencies(),
            'constraints' => [
                new NotBlank('settings.currency.blank'),
            ],
        ]);

        $builder->add('timezone', ChoiceType::class, [
            'label' => 'settings.display.timezone.label',
            'choices' => $this->timezones(),
            'constraints' => [
                new NotBlank('settings.timezone.blank'),
            ],
        ]);
    }

    public function configureOptions(): array
    {
        return [
            'csrf_token_id' => 'settings_display',
        ];
    }

    private function currencies(): array
    {
        $choices = [];

        foreach ($this->website->currencies() as $currency) {
            $name = Currencies::name($currency->getCode(), $this->format->locale());
            $choices[sprintf('%s (%s)', $name, $currency->getCode())] = $currency->getCode();
        }

        return $choices;
    }

    private function timezones(): array
    {
        $now = new DateTimeImmutable();
        $choices = ['settings.display.timezone.automatic' => self::AUTOMATIC_TIMEZONE];

        foreach (DateTimeZone::listIdentifiers() as $identifier) {
            $offset = $now->setTimezone(new DateTimeZone($identifier))->format('P');
            $choices[str_replace('_', ' ', $identifier) . ' (UTC' . $offset . ')'] = $identifier;
        }

        return $choices;
    }
}
