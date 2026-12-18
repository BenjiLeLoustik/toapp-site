<?php

declare(strict_types=1);

namespace App\Form\Event;

use NeoPHP\Component\Form\Contract\AbstractForm;
use NeoPHP\Component\Form\Model\FormBuilder;
use NeoPHP\Component\Form\Type\NumberType;
use NeoPHP\Component\Form\Type\TextType;
use NeoPHP\Component\Validator\Constraint\Length;
use NeoPHP\Component\Validator\Constraint\NotBlank;
use NeoPHP\Component\Validator\Constraint\Range;

class EventTicketForm extends AbstractForm
{
    public const NAME_MAX_LENGTH = 100;

    public const DESCRIPTION_MAX_LENGTH = 200;

    public const PRICE_MAX = 10000;

    public function buildForm(FormBuilder $builder, array $options): void
    {
        $builder
            ->add('name', TextType::class, [
                'label' => 'event.create.fields.ticket_name',
                'attr' => [
                    'maxlength' => self::NAME_MAX_LENGTH,
                ],
                'constraints' => [
                    new NotBlank('event_create.ticket.name_blank'),
                    new Length(max: self::NAME_MAX_LENGTH, maxMessage: 'event_create.ticket.name_too_long'),
                ],
            ])
            ->add('description', TextType::class, [
                'label' => 'event.create.fields.ticket_description',
                'required' => false,
                'attr' => [
                    'maxlength' => self::DESCRIPTION_MAX_LENGTH,
                ],
                'constraints' => [
                    new Length(max: self::DESCRIPTION_MAX_LENGTH, maxMessage: 'event_create.ticket.description_too_long'),
                ],
            ])
            ->add('price', NumberType::class, [
                'label' => 'event.create.fields.ticket_price',
                'scale' => 2,
                'html5' => true,
                'attr' => [
                    'min' => 0,
                    'max' => self::PRICE_MAX,
                ],
                'constraints' => [
                    new NotBlank('event_create.ticket.price_blank'),
                    new Range(min: 0, max: self::PRICE_MAX, notInRangeMessage: 'event_create.ticket.price_range'),
                ],
            ]);
    }
}