<?php

declare(strict_types=1);

namespace App\Form\Event;

use NeoPHP\Component\Form\Contract\AbstractForm;
use NeoPHP\Component\Form\Model\FormBuilder;
use NeoPHP\Component\Form\Type\CheckboxType;
use NeoPHP\Component\Form\Type\HiddenType;
use NeoPHP\Component\Form\Type\TextType;
use NeoPHP\Component\Validator\Constraint\Length;
use NeoPHP\Component\Validator\Constraint\NotBlank;

class EventLocationForm extends AbstractForm
{
    public const TEXT_MAX_LENGTH = 150;

    public const POSTAL_CODE_MAX_LENGTH = 12;

    public function buildForm(FormBuilder $builder, array $options): void
    {
        $builder
            ->add('venue', TextType::class, [
                'label' => 'event.create.fields.venue',
                'help' => 'event.create.fields.venue_help',
                'required' => false,
                'attr' => [
                    'maxlength' => self::TEXT_MAX_LENGTH,
                    'autofocus' => true,
                ],
                'constraints' => [
                    new Length(max: self::TEXT_MAX_LENGTH, maxMessage: 'event_create.text.too_long'),
                ],
            ])
            ->add('locality', HiddenType::class, [
                'label' => 'event.create.fields.city',
                'error_bubbling' => false,
                'constraints' => [
                    new NotBlank('event_create.city.blank'),
                ],
            ])
            ->add('postalCode', TextType::class, [
                'label' => 'event.create.fields.postal_code',
                'attr' => [
                    'autocomplete' => 'postal-code',
                    'maxlength' => self::POSTAL_CODE_MAX_LENGTH,
                ],
                'constraints' => [
                    new NotBlank('event_create.postal_code.blank'),
                    new Length(max: self::POSTAL_CODE_MAX_LENGTH, maxMessage: 'event_create.postal_code.too_long'),
                ],
            ])
            ->add('address', TextType::class, [
                'label' => 'event.create.fields.address',
                'attr' => [
                    'autocomplete' => 'street-address',
                    'maxlength' => self::TEXT_MAX_LENGTH,
                ],
                'constraints' => [
                    new NotBlank('event_create.address.blank'),
                    new Length(max: self::TEXT_MAX_LENGTH, maxMessage: 'event_create.text.too_long'),
                ],
            ])
            ->add('addressVisible', CheckboxType::class, [
                'label' => 'event.create.fields.address_visible',
                'help' => 'event.create.fields.address_visible_help',
                'required' => false,
            ]);
    }

    public function configureOptions(): array
    {
        return [
            'csrf_token_id' => 'event_create_location',
        ];
    }
}