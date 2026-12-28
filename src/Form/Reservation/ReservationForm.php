<?php

declare(strict_types=1);

namespace App\Form\Reservation;

use App\Entity\EventPromoCode;
use App\Event\Enum\EventPayment;
use NeoPHP\Component\Form\Contract\AbstractForm;
use NeoPHP\Component\Form\Model\FormBuilder;
use NeoPHP\Component\Form\Type\ChoiceType;
use NeoPHP\Component\Form\Type\CollectionType;
use NeoPHP\Component\Form\Type\HiddenType;
use NeoPHP\Component\Form\Type\TextType;
use NeoPHP\Component\Form\Type\TextareaType;
use NeoPHP\Component\Validator\Constraint\Count;
use NeoPHP\Component\Validator\Constraint\Length;
use NeoPHP\Component\Validator\Constraint\NotBlank;
use NeoPHP\Component\Validator\Constraint\Regex;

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

        if ($options['tikos'] && $event->hasPaidPrice()) {
            $this->addPayment($builder, $event->getPayment());
        }

        if ($options['promo']) {
            $builder->add('promoCode', TextType::class, [
                'label' => 'reservation.promo.label',
                'required' => false,
                'attr' => [
                    'maxlength' => EventPromoCode::CODE_LENGTH,
                    'autocomplete' => 'off',
                    'autocapitalize' => 'characters',
                    'spellcheck' => 'false',
                    'data-booking-promo-input' => '',
                ],
                'constraints' => [
                    new Length(max: EventPromoCode::CODE_LENGTH, maxMessage: 'promo_code.code_format'),
                ],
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

    private function addPayment(FormBuilder $builder, EventPayment $payment): void
    {
        if ($payment === EventPayment::Both) {
            $builder->add('payment', ChoiceType::class, [
                'label' => 'reservation.payment.title',
                'choices' => [
                    'reservation.payment.on_site.label' => EventPayment::OnSite->value,
                    'reservation.payment.tiko.label' => EventPayment::Tiko->value,
                ],
                'expanded' => true,
                'constraints' => [
                    new NotBlank('reservation.payment.blank'),
                ],
            ]);
        }

        $builder->add('tikoTotal', HiddenType::class, [
            'required' => false,
            'attr' => ['data-booking-tiko-total' => ''],
            'constraints' => [
                new Regex('/^\d{1,10}$/', message: 'reservation.payment.blank'),
            ],
        ]);
    }

    public function configureOptions(): array
    {
        return [
            'event' => null,
            'limit' => 1,
            'tikos' => false,
            'promo' => false,
            'csrf_token_id' => 'reservation',
        ];
    }
}