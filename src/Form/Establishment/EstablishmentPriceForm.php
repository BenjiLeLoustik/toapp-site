<?php

declare(strict_types=1);

namespace App\Form\Establishment;

use NeoPHP\Component\Form\Contract\AbstractForm;
use NeoPHP\Component\Form\Model\FormBuilder;
use NeoPHP\Component\Form\Type\NumberType;
use NeoPHP\Component\Form\Type\TextType;
use NeoPHP\Component\Validator\Constraint\Length;
use NeoPHP\Component\Validator\Constraint\NotBlank;
use NeoPHP\Component\Validator\Constraint\Range;
use NeoPHP\Package\Translation\TranslationManagerInterface;

class EstablishmentPriceForm extends AbstractForm
{
    public const SECTION_MAX_LENGTH = 80;

    public const NAME_MAX_LENGTH = 100;

    public const DESCRIPTION_MAX_LENGTH = 200;

    public const PRICE_MAX = 100000;

    public function __construct(
        protected TranslationManagerInterface $translator,
    ) {
    }

    public function buildForm(FormBuilder $builder, array $options): void
    {
        $builder
            ->add('section', TextType::class, [
                'label' => 'establishment.fields.price_section',
                'required' => false,
                'attr' => [
                    'maxlength' => self::SECTION_MAX_LENGTH,
                    'autocomplete' => 'off',
                    'placeholder' => $this->translator->translate('establishment.fields.price_section_placeholder'),
                ],
                'constraints' => [
                    new Length(max: self::SECTION_MAX_LENGTH, maxMessage: 'establishment.text.too_long'),
                ],
            ])
            ->add('name', TextType::class, [
                'label' => 'establishment.fields.price_name',
                'attr' => [
                    'maxlength' => self::NAME_MAX_LENGTH,
                    'placeholder' => $this->translator->translate('establishment.fields.price_name_placeholder'),
                ],
                'constraints' => [
                    new NotBlank('establishment.prices.name_blank'),
                    new Length(max: self::NAME_MAX_LENGTH, maxMessage: 'establishment.text.too_long'),
                ],
            ])
            ->add('description', TextType::class, [
                'label' => 'establishment.fields.price_description',
                'required' => false,
                'attr' => [
                    'maxlength' => self::DESCRIPTION_MAX_LENGTH,
                ],
                'constraints' => [
                    new Length(max: self::DESCRIPTION_MAX_LENGTH, maxMessage: 'establishment.text.too_long'),
                ],
            ])
            ->add('price', NumberType::class, [
                'label' => 'establishment.fields.price',
                'scale' => 2,
                'html5' => true,
                'attr' => [
                    'min' => 0,
                    'max' => self::PRICE_MAX,
                    'step' => '0.01',
                ],
                'constraints' => [
                    new NotBlank('establishment.prices.price_blank'),
                    new Range(min: 0, max: self::PRICE_MAX, notInRangeMessage: 'establishment.prices.price_range'),
                ],
            ]);
    }
}
