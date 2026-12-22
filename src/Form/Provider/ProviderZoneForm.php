<?php

declare(strict_types=1);

namespace App\Form\Provider;

use App\Entity\Provider;
use App\Form\Establishment\EstablishmentContactForm;
use App\Service\FormatContext;
use App\Shared\Enum\DistanceUnit;
use NeoPHP\Component\Form\Contract\AbstractForm;
use NeoPHP\Component\Form\Model\FormBuilder;
use NeoPHP\Component\Form\Type\IntegerType;
use NeoPHP\Component\Validator\Constraint\NotBlank;
use NeoPHP\Component\Validator\Constraint\Range;

class ProviderZoneForm extends AbstractForm
{
    public const RADIUS_PRESETS = [
        'km' => [10, 25, 50, 100, 200, 500],
        'mi' => [5, 15, 30, 60, 125, 300],
    ];

    public function __construct(
        private FormatContext $format,
    ) {
    }

    public static function addZoneFields(FormBuilder $builder, DistanceUnit $unit, bool $capacity = true): void
    {
        $maxRadius = (int) round($unit->fromKilometers((float) Provider::MAX_RADIUS));

        EstablishmentContactForm::addAddressFields($builder);

        $builder->add('radius', IntegerType::class, [
            'label' => 'provider.fields.radius',
            'help' => 'provider.fields.radius_help',
            'attr' => [
                'min' => 1,
                'max' => $maxRadius,
                'step' => 1,
                'data-unit' => $unit->value,
                'inputmode' => 'numeric',
            ],
            'constraints' => [
                new NotBlank('provider.radius.blank'),
                new Range(min: 1, max: $maxRadius, notInRangeMessage: 'provider.radius.range'),
            ],
        ]);

        if ($capacity) {
            $builder->add('capacity', IntegerType::class, [
                'label' => 'provider.fields.capacity',
                'help' => 'provider.fields.capacity_help',
                'attr' => [
                    'min' => 1,
                    'max' => Provider::MAX_CAPACITY,
                    'inputmode' => 'numeric',
                ],
                'constraints' => [
                    new NotBlank('provider.capacity.blank'),
                    new Range(min: 1, max: Provider::MAX_CAPACITY, notInRangeMessage: 'provider.capacity.range'),
                ],
            ]);
        }
    }

    public function buildForm(FormBuilder $builder, array $options): void
    {
        self::addZoneFields($builder, $this->format->distanceUnit());
    }

    public function configureOptions(): array
    {
        return [
            'csrf_token_id' => 'provider_zone',
        ];
    }
}
