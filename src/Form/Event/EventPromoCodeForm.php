<?php

declare(strict_types=1);

namespace App\Form\Event;

use App\Entity\EventPromoCode;
use App\Event\Promo\Enum\PromoCodeType;
use NeoPHP\Component\Form\Contract\AbstractForm;
use NeoPHP\Component\Form\Model\FormBuilder;
use NeoPHP\Component\Form\Type\CheckboxType;
use NeoPHP\Component\Form\Type\ChoiceType;
use NeoPHP\Component\Form\Type\DateType;
use NeoPHP\Component\Form\Type\IntegerType;
use NeoPHP\Component\Form\Type\NumberType;
use NeoPHP\Component\Form\Type\TextType;
use NeoPHP\Component\Validator\Constraint\NotBlank;
use NeoPHP\Component\Validator\Constraint\Range;
use NeoPHP\Component\Validator\Constraint\Regex;

class EventPromoCodeForm extends AbstractForm
{
    private const VALUE_MAX = 10000;

    private const USES_MAX = 100000;

    public function buildForm(FormBuilder $builder, array $options): void
    {
        $types = [];

        foreach (PromoCodeType::cases() as $type) {
            $types['my_event.promo_codes.types.' . $type->value . '.label'] = $type->value;
        }

        $builder
            ->add('code', TextType::class, [
                'label' => 'my_event.promo_codes.fields.code',
                'help' => 'my_event.promo_codes.fields.code_help',
                'attr' => [
                    'maxlength' => EventPromoCode::CODE_LENGTH,
                    'autocomplete' => 'off',
                    'autocapitalize' => 'characters',
                    'spellcheck' => 'false',
                ],
                'constraints' => [
                    new NotBlank('promo_code.code_blank'),
                    new Regex('/^[A-Za-z0-9-]{3,20}$/', message: 'promo_code.code_format'),
                ],
            ])
            ->add('type', ChoiceType::class, [
                'label' => 'my_event.promo_codes.fields.type',
                'choices' => $types,
                'expanded' => true,
                'constraints' => [
                    new NotBlank('promo_code.type_blank'),
                ],
            ])
            ->add('value', NumberType::class, [
                'label' => 'my_event.promo_codes.fields.value',
                'scale' => 2,
                'html5' => true,
                'attr' => [
                    'min' => 0.01,
                    'max' => self::VALUE_MAX,
                    'step' => 'any',
                ],
                'constraints' => [
                    new NotBlank('promo_code.value_blank'),
                    new Range(min: 0.01, max: self::VALUE_MAX, notInRangeMessage: 'promo_code.value_range'),
                ],
            ])
            ->add('expiresAt', DateType::class, [
                'label' => 'my_event.promo_codes.fields.expires_at',
                'help' => 'my_event.promo_codes.fields.expires_at_help',
                'required' => false,
            ])
            ->add('maxUses', IntegerType::class, [
                'label' => 'my_event.promo_codes.fields.max_uses',
                'help' => 'my_event.promo_codes.fields.max_uses_help',
                'required' => false,
                'attr' => [
                    'min' => 1,
                    'max' => self::USES_MAX,
                ],
                'constraints' => [
                    new Range(min: 1, max: self::USES_MAX, notInRangeMessage: 'promo_code.uses_range'),
                ],
            ]);

        if ($options['series']) {
            $builder->add('allDates', CheckboxType::class, [
                'label' => 'my_event.promo_codes.fields.all_dates',
                'help' => 'my_event.promo_codes.fields.all_dates_help',
                'required' => false,
            ]);
        }
    }

    public function configureOptions(): array
    {
        return [
            'csrf_token_id' => 'event_promo_code',
            'series' => false,
        ];
    }
}
