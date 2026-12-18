<?php

declare(strict_types=1);

namespace App\Form\Settings;

use App\Form\RegisterForm;
use NeoPHP\Component\Form\Contract\AbstractForm;
use NeoPHP\Component\Form\Model\FormBuilder;
use NeoPHP\Component\Form\Type\PasswordType;
use NeoPHP\Component\Form\Type\RepeatedType;
use NeoPHP\Component\Validator\Constraint\Length;
use NeoPHP\Component\Validator\Constraint\NotBlank;

class PasswordForm extends AbstractForm
{
    public function buildForm(FormBuilder $builder, array $options): void
    {
        $builder
            ->add('currentPassword', PasswordType::class, [
                'label' => 'settings.security.current_password',
                'attr' => [
                    'autocomplete' => 'current-password',
                ],
                'constraints' => [
                    new NotBlank('settings.current_password.blank'),
                ],
            ])
            ->add('password', RepeatedType::class, [
                'type' => PasswordType::class,
                'invalid_message' => 'register.password.mismatch',
                'first_options' => [
                    'label' => 'settings.security.new_password',
                    'help' => 'security.register.password_hint',
                    'attr' => [
                        'autocomplete' => 'new-password',
                        'minlength' => RegisterForm::PASSWORD_MIN_LENGTH,
                    ],
                ],
                'second_options' => [
                    'label' => 'security.register.password_confirm',
                    'attr' => [
                        'autocomplete' => 'new-password',
                    ],
                ],
                'constraints' => [
                    new NotBlank('register.password.blank'),
                    new Length(min: RegisterForm::PASSWORD_MIN_LENGTH, minMessage: 'register.password.too_short'),
                ],
            ]);
    }

    public function configureOptions(): array
    {
        return [
            'csrf_token_id' => 'settings_password',
        ];
    }
}
