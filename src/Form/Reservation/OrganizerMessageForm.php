<?php

declare(strict_types=1);

namespace App\Form\Reservation;

use NeoPHP\Component\Form\Contract\AbstractForm;
use NeoPHP\Component\Form\Model\FormBuilder;
use NeoPHP\Component\Form\Type\TextareaType;
use NeoPHP\Component\Validator\Constraint\Length;
use NeoPHP\Component\Validator\Constraint\NotBlank;

class OrganizerMessageForm extends AbstractForm
{
    private const MIN_LENGTH = 10;

    private const MAX_LENGTH = 2000;

    public function buildForm(FormBuilder $builder, array $options): void
    {
        $builder->add('content', TextareaType::class, [
            'label' => 'reservation.contact.message',
            'attr' => [
                'rows' => 6,
                'minlength' => self::MIN_LENGTH,
                'maxlength' => self::MAX_LENGTH,
            ],
            'constraints' => [
                new NotBlank(),
                new Length(min: self::MIN_LENGTH, max: self::MAX_LENGTH),
            ],
        ]);
    }

    public function configureOptions(): array
    {
        return [
            'csrf_token_id' => 'organizer_message',
        ];
    }
}
