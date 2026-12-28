<?php

declare(strict_types=1);

namespace App\Form\Event;

use App\Event\Team\Enum\TeamRole;
use NeoPHP\Component\Form\Contract\AbstractForm;
use NeoPHP\Component\Form\Model\FormBuilder;
use NeoPHP\Component\Form\Type\CheckboxType;
use NeoPHP\Component\Form\Type\ChoiceType;
use NeoPHP\Component\Form\Type\EmailType;
use NeoPHP\Component\Validator\Constraint\Email;
use NeoPHP\Component\Validator\Constraint\Length;
use NeoPHP\Component\Validator\Constraint\NotBlank;

class EventCollaboratorForm extends AbstractForm
{
    private const EMAIL_MAX_LENGTH = 180;

    public function buildForm(FormBuilder $builder, array $options): void
    {
        $roles = [];

        foreach (TeamRole::assignable() as $role) {
            $roles['my_event.team.roles.' . $role->value . '.label'] = $role->value;
        }

        $builder
            ->add('email', EmailType::class, [
                'label' => 'my_event.team.fields.email',
                'help' => 'my_event.team.fields.email_help',
                'attr' => [
                    'maxlength' => self::EMAIL_MAX_LENGTH,
                ],
                'constraints' => [
                    new NotBlank('team.email_blank'),
                    new Email('team.email_invalid'),
                    new Length(max: self::EMAIL_MAX_LENGTH, maxMessage: 'team.email_invalid'),
                ],
            ])
            ->add('role', ChoiceType::class, [
                'label' => 'my_event.team.fields.role',
                'choices' => $roles,
                'expanded' => true,
                'constraints' => [
                    new NotBlank('team.role_blank'),
                ],
            ]);

        if ($options['series']) {
            $builder->add('allDates', CheckboxType::class, [
                'label' => 'my_event.team.fields.all_dates',
                'help' => 'my_event.team.fields.all_dates_help',
                'required' => false,
            ]);
        }
    }

    public function configureOptions(): array
    {
        return [
            'csrf_token_id' => 'event_collaborator',
            'series' => false,
        ];
    }
}
