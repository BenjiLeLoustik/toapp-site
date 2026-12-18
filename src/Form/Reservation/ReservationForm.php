<?php

declare(strict_types=1);

namespace App\Form\Reservation;

use NeoPHP\Component\Form\Contract\AbstractForm;
use NeoPHP\Component\Form\Model\FormBuilder;
use NeoPHP\Component\Form\Type\CollectionType;
use NeoPHP\Component\Form\Type\TextareaType;
use NeoPHP\Component\Validator\Constraint\Count;
use NeoPHP\Component\Validator\Constraint\Length;

class ReservationForm extends AbstractForm
{
    public const MESSAGE_MAX_LENGTH = 1000;

    public function buildForm(FormBuilder $builder, array $options): void
    {
        $event = $options['event'];
        $sharedOptions = $event->getSharedOptions();

        $builder->add('participants', CollectionType::class, [
            'label' => false,
            'entry_type' => ParticipantForm::class,
            'entry_options' => [
                'tickets' => array_values(iterator_to_array($event->getTickets())),
                'extras' => $event->getParticipantOptions(),
                'minimum_age' => $event->getMinimumAge(),
            ],
            'allow_add' => true,
            'allow_delete' => true,
            'constraints' => [
                new Count(
                    min: 1,
                    max: $options['limit'],
                    minMessage: 'reservation.participants.min',
                    maxMessage: 'reservation.participants.max',
                ),
            ],
        ]);

        if ($sharedOptions !== []) {
            $builder->add('extras', ReservationExtrasForm::class, [
                'label' => false,
                'extras' => $sharedOptions,
            ]);
        }

        $builder->add('message', TextareaType::class, [
            'label' => 'reservation.form.message',
            'required' => false,
            'attr' => [
                'rows' => 4,
                'maxlength' => self::MESSAGE_MAX_LENGTH,
            ],
            'constraints' => [
                new Length(max: self::MESSAGE_MAX_LENGTH, maxMessage: 'reservation.message.too_long'),
            ],
        ]);
    }

    public function configureOptions(): array
    {
        return [
            'event' => null,
            'limit' => 1,
            'csrf_token_id' => 'reservation',
        ];
    }
}