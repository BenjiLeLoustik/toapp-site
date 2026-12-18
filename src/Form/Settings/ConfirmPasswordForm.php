<?php

declare(strict_types=1);

namespace App\Form\Settings;

use NeoPHP\Component\Form\Contract\AbstractForm;
use NeoPHP\Component\Form\Model\FormBuilder;
use NeoPHP\Component\Form\Type\PasswordType;
use NeoPHP\Component\Validator\Constraint\NotBlank;

class ConfirmPasswordForm extends AbstractForm
{
    public function buildForm(FormBuilder $builder, array $options): void
    {
        $builder->add('currentPassword', PasswordType::class, [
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
            'csrf_token_id' => 'settings_confirm',
        ];
    }
}
