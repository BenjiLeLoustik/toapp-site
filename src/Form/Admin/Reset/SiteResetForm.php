<?php

declare(strict_types=1);

namespace App\Form\Admin\Reset;

use App\Form\Admin\AbstractAdminForm;
use NeoPHP\Component\Form\Model\FormBuilder;
use NeoPHP\Component\Form\Type\PasswordType;
use NeoPHP\Component\Validator\Constraint\NotBlank;

class SiteResetForm extends AbstractAdminForm
{
    public function buildForm(FormBuilder $builder, array $options): void
    {
        $this->text($builder, 'siteName', 100, true, [
            'attr' => [
                'autocomplete' => 'off',
            ],
        ]);
        $builder->add('currentPassword', PasswordType::class, [
            'label' => 'fields.currentPassword',
            'attr' => [
                'autocomplete' => 'current-password',
            ],
            'constraints' => [
                new NotBlank('settings.current_password.blank'),
            ],
        ]);
    }
}
