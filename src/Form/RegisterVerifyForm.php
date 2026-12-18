<?php

declare(strict_types=1);

namespace App\Form;

use App\Security\RegistrationManager;
use NeoPHP\Component\Form\Contract\AbstractForm;
use NeoPHP\Component\Form\Model\FormBuilder;
use NeoPHP\Component\Form\Type\TextType;
use NeoPHP\Component\Validator\Constraint\Length;
use NeoPHP\Component\Validator\Constraint\NotBlank;

class RegisterVerifyForm extends AbstractForm
{
    public function buildForm(FormBuilder $builder, array $options): void
    {
        $builder->add('code', TextType::class, [
            'label' => 'security.verify.code',
            'attr' => [
                'class' => 'auth__code',
                'autocomplete' => 'one-time-code',
                'autocapitalize' => 'characters',
                'spellcheck' => 'false',
                'maxlength' => RegistrationManager::CODE_LENGTH,
                'autofocus' => true,
            ],
            'constraints' => [
                new NotBlank('register.code.blank'),
                new Length(exactly: RegistrationManager::CODE_LENGTH, exactMessage: 'register.code.length'),
            ],
        ]);
    }

    public function configureOptions(): array
    {
        return [
            'csrf_token_id' => 'register_verify',
        ];
    }
}