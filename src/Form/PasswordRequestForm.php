<?php

declare(strict_types=1);

namespace App\Form;

use NeoPHP\Component\Form\Contract\AbstractForm;
use NeoPHP\Component\Form\Model\FormBuilder;
use NeoPHP\Component\Form\Type\EmailType;
use NeoPHP\Component\Validator\Constraint\Email;
use NeoPHP\Component\Validator\Constraint\Length;
use NeoPHP\Component\Validator\Constraint\NotBlank;

class PasswordRequestForm extends AbstractForm
{
    public function buildForm(FormBuilder $builder, array $options): void
    {
        $builder->add('email', EmailType::class, [
            'label' => 'security.login.email',
            'attr' => [
                'autocomplete' => 'email',
                'maxlength' => RegisterForm::EMAIL_MAX_LENGTH,
                'autofocus' => true,
            ],
            'constraints' => [
                new NotBlank('register.email.blank'),
                new Email('register.email.invalid'),
                new Length(max: RegisterForm::EMAIL_MAX_LENGTH, maxMessage: 'register.email.too_long'),
            ],
        ]);
    }

    public function configureOptions(): array
    {
        return [
            'csrf_token_id' => 'password_request',
        ];
    }
}
