<?php

declare(strict_types=1);

namespace App\Form\Reservation;

use App\Entity\EventOption;
use App\Entity\EventTicket;
use DateTimeImmutable;
use NeoPHP\Component\Form\Contract\AbstractForm;
use NeoPHP\Component\Form\Model\FormBuilder;
use NeoPHP\Component\Form\Type\ChoiceType;
use NeoPHP\Component\Form\Type\DateType;
use NeoPHP\Component\Form\Type\EmailType;
use NeoPHP\Component\Form\Type\TextType;
use NeoPHP\Component\Validator\Constraint\Email;
use NeoPHP\Component\Validator\Constraint\Length;
use NeoPHP\Component\Validator\Constraint\LessThanOrEqual;
use NeoPHP\Component\Validator\Constraint\NotBlank;

class ParticipantForm extends AbstractForm
{
    public const NAME_MAX_LENGTH = 100;

    public const EMAIL_MAX_LENGTH = 180;

    public function buildForm(FormBuilder $builder, array $options): void
    {
        if (!$options['identity_only']) {
            $builder->add('ticket', ChoiceType::class, [
                'label' => 'reservation.form.ticket',
                'choices' => $options['tickets'],
                'choice_label' => static fn (EventTicket $ticket): string => $ticket->getName(),
                'choice_value' => static fn (?EventTicket $ticket): string => (string) $ticket?->getId(),
                'constraints' => [
                    new NotBlank('reservation.ticket.blank'),
                ],
            ]);
        }

        $builder
            ->add('firstName', TextType::class, [
                'label' => 'security.register.first_name',
                'attr' => [
                    'autocomplete' => 'off',
                    'maxlength' => self::NAME_MAX_LENGTH,
                ],
                'constraints' => [
                    new NotBlank('reservation.first_name.blank'),
                    new Length(max: self::NAME_MAX_LENGTH, maxMessage: 'reservation.name.too_long'),
                ],
            ])
            ->add('lastName', TextType::class, [
                'label' => 'security.register.last_name',
                'attr' => [
                    'autocomplete' => 'off',
                    'maxlength' => self::NAME_MAX_LENGTH,
                ],
                'constraints' => [
                    new NotBlank('reservation.last_name.blank'),
                    new Length(max: self::NAME_MAX_LENGTH, maxMessage: 'reservation.name.too_long'),
                ],
            ])
            ->add('email', EmailType::class, [
                'label' => 'security.login.email',
                'attr' => [
                    'autocomplete' => 'off',
                    'maxlength' => self::EMAIL_MAX_LENGTH,
                    'placeholder' => 'security.login.email_placeholder',
                ],
                'constraints' => [
                    new NotBlank('reservation.email.blank'),
                    new Email('reservation.email.invalid'),
                    new Length(max: self::EMAIL_MAX_LENGTH, maxMessage: 'reservation.email.too_long'),
                ],
            ]);

        if ($options['minimum_age'] !== null) {
            $builder->add('birthDate', DateType::class, [
                'label' => 'reservation.form.birth_date',
                'attr' => [
                    'max' => (new DateTimeImmutable())->format('Y-m-d'),
                ],
                'constraints' => [
                    new NotBlank('reservation.birth_date.blank'),
                    new LessThanOrEqual(new DateTimeImmutable(sprintf('-%d years', $options['minimum_age'])), message: 'reservation.birth_date.too_young'),
                ],
            ]);
        }

        if ($options['extras'] !== []) {
            $builder->add('extras', ChoiceType::class, [
                'label' => 'reservation.form.personal_extras',
                'choices' => $options['extras'],
                'choice_label' => static fn (EventOption $option): string => $option->getName(),
                'choice_value' => static fn (?EventOption $option): string => (string) $option?->getId(),
                'multiple' => true,
                'expanded' => true,
                'required' => false,
            ]);
        }
    }

    public function configureOptions(): array
    {
        return [
            'tickets' => [],
            'extras' => [],
            'minimum_age' => null,
            'identity_only' => false,
        ];
    }
}