<?php

declare(strict_types=1);

namespace App\Form\Event;

use NeoPHP\Component\Form\Contract\AbstractForm;
use NeoPHP\Component\Form\Model\FormBuilder;
use NeoPHP\Component\Form\Type\TextareaType;
use NeoPHP\Component\Validator\Constraint\NotBlank;

class EventInvitationForm extends AbstractForm
{
    public function buildForm(FormBuilder $builder, array $options): void
    {
        $builder->add('emails', TextareaType::class, [
            'label' => 'my_event.invitation.emails',
            'help' => 'my_event.invitation.emails_help',
            'attr' => [
                'rows' => 4,
                'spellcheck' => 'false',
            ],
            'constraints' => [
                new NotBlank('invitation.emails'),
            ],
        ]);
    }

    public function configureOptions(): array
    {
        return [
            'csrf_token_id' => 'event_invitation',
        ];
    }
}
