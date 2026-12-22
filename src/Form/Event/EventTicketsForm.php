<?php

declare(strict_types=1);

namespace App\Form\Event;

use App\Event\Enum\EventPayment;
use App\Website\Currencies;
use App\Website\WebsiteContext;
use NeoPHP\Component\Form\Contract\AbstractForm;
use NeoPHP\Component\Form\Model\FormBuilder;
use NeoPHP\Component\Form\Type\CheckboxType;
use NeoPHP\Component\Form\Type\ChoiceType;
use NeoPHP\Component\Form\Type\CollectionType;
use NeoPHP\Component\Form\Type\IntegerType;
use NeoPHP\Component\Validator\Constraint\Count;
use NeoPHP\Component\Validator\Constraint\NotBlank;
use NeoPHP\Component\Validator\Constraint\Range;

class EventTicketsForm extends AbstractForm
{
    public const CAPACITY_MAX = 100000;

    public const TICKETS_MAX = 10;

    public const MAX_PER_RESERVATION = 50;

    public const MINIMUM_AGE_MAX = 99;

    public function __construct(
        private WebsiteContext $website,
    ) {
    }

    public function buildForm(FormBuilder $builder, array $options): void
    {
        $payments = [];

        foreach (EventPayment::cases() as $payment) {
            $payments['event.create.payment.' . $payment->value . '.label'] = $payment->value;
        }

        $builder->add('payment', ChoiceType::class, [
            'label' => 'event.create.fields.payment',
            'choices' => $payments,
            'expanded' => true,
            'constraints' => [
                new NotBlank('event_create.payment.blank'),
            ],
        ]);

        $this->addCurrency($builder);

        $builder
            ->add('unlimited', CheckboxType::class, [
                'label' => 'event.create.fields.unlimited',
                'required' => false,
            ])
            ->add('capacity', IntegerType::class, [
                'label' => 'event.create.fields.capacity',
                'required' => false,
                'attr' => [
                    'min' => 1,
                    'max' => self::CAPACITY_MAX,
                ],
                'constraints' => [
                    new Range(min: 1, max: self::CAPACITY_MAX, notInRangeMessage: 'event_create.capacity.range'),
                ],
            ])
            ->add('tickets', CollectionType::class, [
                'label' => false,
                'entry_type' => EventTicketForm::class,
                'allow_add' => true,
                'allow_delete' => true,
                'constraints' => [
                    new Count(
                        min: 1,
                        max: self::TICKETS_MAX,
                        minMessage: 'event_create.tickets.min',
                        maxMessage: 'event_create.tickets.max',
                    ),
                ],
            ])
            ->add('maxPerReservation', IntegerType::class, [
                'label' => 'event.create.fields.max_per_reservation',
                'help' => 'event.create.fields.max_per_reservation_help',
                'attr' => [
                    'min' => 1,
                    'max' => self::MAX_PER_RESERVATION,
                ],
                'constraints' => [
                    new NotBlank('event_create.max_per_reservation.blank'),
                    new Range(min: 1, max: self::MAX_PER_RESERVATION, notInRangeMessage: 'event_create.max_per_reservation.range'),
                ],
            ])
            ->add('minimumAge', IntegerType::class, [
                'label' => 'event.create.fields.minimum_age',
                'help' => 'event.create.fields.minimum_age_help',
                'required' => false,
                'attr' => [
                    'min' => 0,
                    'max' => self::MINIMUM_AGE_MAX,
                ],
                'constraints' => [
                    new Range(min: 0, max: self::MINIMUM_AGE_MAX, notInRangeMessage: 'event_create.minimum_age.range'),
                ],
            ]);
    }

    private function addCurrency(FormBuilder $builder): void
    {
        $currencies = $this->website->currencies();

        if (count($currencies) < 2) {
            return;
        }

        $choices = [];

        foreach ($currencies as $currency) {
            $choices[sprintf('%s (%s)', Currencies::name($currency->getCode(), $this->website->locale()?->getCode()), $currency->getCode())] = $currency->getCode();
        }

        $builder->add('currency', ChoiceType::class, [
            'label' => 'event.create.fields.currency',
            'choices' => $choices,
            'constraints' => [
                new NotBlank('event_create.currency.blank'),
            ],
        ]);
    }

    public function configureOptions(): array
    {
        return [
            'csrf_token_id' => 'event_create_tickets',
        ];
    }
}