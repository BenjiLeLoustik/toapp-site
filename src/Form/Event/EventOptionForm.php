<?php

declare(strict_types=1);

namespace App\Form\Event;

use NeoPHP\Component\Form\Contract\AbstractForm;
use NeoPHP\Component\Form\Model\FormBuilder;
use NeoPHP\Component\Form\Type\CheckboxType;
use NeoPHP\Component\Form\Type\IntegerType;
use NeoPHP\Component\Form\Type\NumberType;
use NeoPHP\Component\Form\Type\TextType;
use NeoPHP\Component\Validator\Constraint\Length;
use NeoPHP\Component\Validator\Constraint\NotBlank;
use NeoPHP\Component\Validator\Constraint\Range;
use NeoPHP\Component\Validator\Constraint\Regex;

class EventOptionForm extends AbstractForm
{
    public const NAME_MAX_LENGTH = 80;

    public const DESCRIPTION_MAX_LENGTH = 200;

    public const ICON_MAX_LENGTH = 50;

    public const PRICE_MAX = 10000;

    public const QUANTITY_MAX = 100;

    private const ICON_PATTERN = '/^[a-z0-9]+(?:-[a-z0-9]+)*$/';

    public function buildForm(FormBuilder $builder, array $options): void
    {
        $builder
            ->add('name', TextType::class, [
                'label' => 'event.create.fields.option_name',
                'attr' => [
                    'maxlength' => self::NAME_MAX_LENGTH,
                ],
                'constraints' => [
                    new NotBlank('event_create.option.name_blank'),
                    new Length(max: self::NAME_MAX_LENGTH, maxMessage: 'event_create.option.name_too_long'),
                ],
            ])
            ->add('description', TextType::class, [
                'label' => 'event.create.fields.option_description',
                'required' => false,
                'attr' => [
                    'maxlength' => self::DESCRIPTION_MAX_LENGTH,
                ],
                'constraints' => [
                    new Length(max: self::DESCRIPTION_MAX_LENGTH, maxMessage: 'event_create.option.description_too_long'),
                ],
            ])
            ->add('icon', TextType::class, [
                'label' => 'event.create.fields.option_icon',
                'required' => false,
                'attr' => [
                    'maxlength' => self::ICON_MAX_LENGTH,
                ],
                'constraints' => [
                    new Length(max: self::ICON_MAX_LENGTH, maxMessage: 'event_create.option.icon_invalid'),
                    new Regex(self::ICON_PATTERN, message: 'event_create.option.icon_invalid'),
                ],
            ])
            ->add('price', NumberType::class, [
                'label' => 'event.create.fields.option_price',
                'scale' => 2,
                'html5' => true,
                'attr' => [
                    'min' => 0,
                    'max' => self::PRICE_MAX,
                ],
                'constraints' => [
                    new NotBlank('event_create.option.price_blank'),
                    new Range(min: 0, max: self::PRICE_MAX, notInRangeMessage: 'event_create.option.price_range'),
                ],
            ])
            ->add('perPerson', CheckboxType::class, [
                'label' => 'event.create.fields.option_per_person',
                'required' => false,
            ])
            ->add('max', IntegerType::class, [
                'label' => 'event.create.fields.option_max',
                'required' => false,
                'attr' => [
                    'min' => 1,
                    'max' => self::QUANTITY_MAX,
                ],
                'constraints' => [
                    new Range(min: 1, max: self::QUANTITY_MAX, notInRangeMessage: 'event_create.option.max_range'),
                ],
            ]);
    }
}