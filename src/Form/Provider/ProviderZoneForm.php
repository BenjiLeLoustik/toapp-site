<?php

declare(strict_types=1);

namespace App\Form\Provider;

use App\Entity\Provider;
use App\Form\Establishment\EstablishmentContactForm;
use NeoPHP\Component\Form\Contract\AbstractForm;
use NeoPHP\Component\Form\Model\FormBuilder;
use NeoPHP\Component\Form\Type\IntegerType;
use NeoPHP\Component\Validator\Constraint\NotBlank;
use NeoPHP\Component\Validator\Constraint\Range;

class ProviderZoneForm extends AbstractForm
{
    public const RADIUS_PRESETS = [10, 25, 50, 100, 200, 500];

    public static function addZoneFields(FormBuilder $builder, bool $capacity = true): void
    {
        EstablishmentContactForm::addAddressFields($builder);

        $builder->add('radius', IntegerType::class, [
            'label' => 'provider.fields.radius',
            'help' => 'provider.fields.radius_help',
            'attr' => [
                'min' => 1,
                'max' => Provider::MAX_RADIUS,
                'step' => 1,
                'inputmode' => 'numeric',
            ],
            'constraints' => [
                new NotBlank('provider.radius.blank'),
                new Range(min: 1, max: Provider::MAX_RADIUS, notInRangeMessage: 'provider.radius.range'),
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
        self::addZoneFields($builder);
    }

    public function configureOptions(): array
    {
        return [
            'csrf_token_id' => 'provider_zone',
        ];
    }
}
