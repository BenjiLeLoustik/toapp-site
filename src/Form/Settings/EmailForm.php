<?php

declare(strict_types=1);

namespace App\Form\Settings;

use App\Form\RegisterForm;
use NeoPHP\Component\Form\Contract\AbstractForm;
use NeoPHP\Component\Form\Model\FormBuilder;
use NeoPHP\Component\Form\Type\EmailType;
use NeoPHP\Component\Form\Type\PasswordType;
use NeoPHP\Component\Validator\Constraint\Email;
use NeoPHP\Component\Validator\Constraint\Length;
use NeoPHP\Component\Validator\Constraint\NotBlank;

class EmailForm extends AbstractForm
{
    public function buildForm(FormBuilder $builder, array $options): void
    {
        $builder
            ->add('email', EmailType::class, [
                'label' => 'settings.email.new',
                'attr' => [
                    'autocomplete' => 'email',
                    'maxlength' => RegisterForm::EMAIL_MAX_LENGTH,
                ],
                'constraints' => [
                    new NotBlank('register.email.blank'),
                    new Email('register.email.invalid'),
                    new Length(max: RegisterForm::EMAIL_MAX_LENGTH, maxMessage: 'register.email.too_long'),
                ],
            ])
            ->add('currentPassword', PasswordType::class, [
                'label' => 'settings.security.current_password',
                'attr' => [
                    'autocomplete' => 'current-password',
                ],
                'constraints' => [
                    new NotBlank('settings.current_password.blank'),
                ],
            ]);
    }

    public function configureOptions(): array
    {
        return [
            'csrf_token_id' => 'settings_email',
        ];
    }
}
