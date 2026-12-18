<?php

declare(strict_types=1);

namespace App\Form\Admin\User;

use App\Form\Admin\AbstractAdminForm;
use App\Form\RegisterForm;
use NeoPHP\Component\Form\Model\FormBuilder;
use NeoPHP\Component\Form\Type\PasswordType;
use NeoPHP\Component\Validator\Constraint\Length;
use NeoPHP\Component\Validator\Constraint\NotBlank;

class UserCreateForm extends AbstractAdminForm
{
    use UserIdentityFields;

    public function buildForm(FormBuilder $builder, array $options): void
    {
        $this->addIdentityFields($builder);
        $builder->add('password', PasswordType::class, [
            'label' => 'fields.password',
            'help' => 'fields.password_help',
            'attr' => [
                'autocomplete' => 'new-password',
                'minlength' => RegisterForm::PASSWORD_MIN_LENGTH,
            ],
            'constraints' => [
                new NotBlank('register.password.blank'),
                new Length(min: RegisterForm::PASSWORD_MIN_LENGTH, minMessage: 'register.password.too_short'),
            ],
        ]);
        $this->addRoleField($builder, $options['roles']);
    }
}
