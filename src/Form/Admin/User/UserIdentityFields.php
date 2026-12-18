<?php

declare(strict_types=1);

namespace App\Form\Admin\User;

use NeoPHP\Component\Form\Model\FormBuilder;
use NeoPHP\Component\Form\Type\EmailType;
use NeoPHP\Component\Validator\Constraint\Email;
use NeoPHP\Component\Validator\Constraint\Length;
use NeoPHP\Component\Validator\Constraint\NotBlank;

trait UserIdentityFields
{
    public function configureOptions(): array
    {
        return [
            ...parent::configureOptions(),
            'roles' => [],
        ];
    }

    protected function addRoleField(FormBuilder $builder, array $roles): void
    {
        if ($roles !== []) {
            $this->choice($builder, 'adminRole', $roles, 'fields.adminRole_none');
        }
    }

    protected function addIdentityFields(FormBuilder $builder): void
    {
        $this->text($builder, 'firstName', 100);
        $this->text($builder, 'lastName', 100);
        $builder->add('email', EmailType::class, [
            'label' => 'fields.email',
            'attr' => [
                'maxlength' => 180,
                'autocomplete' => 'off',
            ],
            'constraints' => [
                new NotBlank('register.email.blank'),
                new Email('register.email.invalid'),
                new Length(max: 180, maxMessage: 'register.email.too_long'),
            ],
        ]);
    }
}
