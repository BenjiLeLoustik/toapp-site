<?php

declare(strict_types=1);

namespace App\Form;

use NeoPHP\Component\Form\Contract\AbstractForm;
use NeoPHP\Component\Form\Model\FormBuilder;
use NeoPHP\Component\Form\Type\CheckboxType;
use NeoPHP\Component\Form\Type\EmailType;
use NeoPHP\Component\Form\Type\PasswordType;
use NeoPHP\Component\Form\Type\RepeatedType;
use NeoPHP\Component\Form\Type\TextType;
use NeoPHP\Component\Validator\Constraint\Email;
use NeoPHP\Component\Validator\Constraint\IsTrue;
use NeoPHP\Component\Validator\Constraint\Length;
use NeoPHP\Component\Validator\Constraint\NotBlank;

class RegisterForm extends AbstractForm
{
    public const NAME_MAX_LENGTH = 100;

    public const EMAIL_MAX_LENGTH = 180;

    public const PASSWORD_MIN_LENGTH = 8;

    public function buildForm(FormBuilder $builder, array $options): void
    {
        $builder
            ->add('firstName', TextType::class, [
                'label' => 'security.register.first_name',
                'attr' => [
                    'autocomplete' => 'given-name',
                    'maxlength' => self::NAME_MAX_LENGTH,
                    'autofocus' => true
                ],
                'constraints' => [
                    new NotBlank('register.first_name.blank'),
                    new Length(max: self::NAME_MAX_LENGTH, maxMessage: 'register.name.too_long'),
                ],
            ])
            ->add('lastName', TextType::class, [
                'label' => 'security.register.last_name',
                'attr' => [
                    'autocomplete' => 'family-name',
                    'maxlength' => self::NAME_MAX_LENGTH
                ],
                'constraints' => [
                    new NotBlank('register.last_name.blank'),
                    new Length(max: self::NAME_MAX_LENGTH, maxMessage: 'register.name.too_long'),
                ],
            ])
            ->add('email', EmailType::class, [
                'label' => 'security.login.email',
                'attr' => [
                    'autocomplete' => 'email',
                    'maxlength' => self::EMAIL_MAX_LENGTH,
                    'placeholder' => 'security.login.email_placeholder'
                ],
                'constraints' => [
                    new NotBlank('register.email.blank'),
                    new Email('register.email.invalid'),
                    new Length(max: self::EMAIL_MAX_LENGTH, maxMessage: 'register.email.too_long'),
                ],
            ])
            ->add('password', RepeatedType::class, [
                'type' => PasswordType::class,
                'label' => false,
                'invalid_message' => 'register.password.mismatch',
                'first_options' => [
                    'label' => 'security.login.password',
                    'help' => 'security.register.password_hint',
                    'attr' => [
                        'autocomplete' => 'new-password',
                        'minlength' => self::PASSWORD_MIN_LENGTH
                    ],
                ],
                'second_options' => [
                    'label' => 'security.register.password_confirm',
                    'attr' => [
                        'autocomplete' => 'new-password'
                    ],
                ],
                'constraints' => [
                    new NotBlank('register.password.blank'),
                    new Length(min: self::PASSWORD_MIN_LENGTH, minMessage: 'register.password.too_short'),
                ],
            ])
            ->add('terms', CheckboxType::class, [
                'label' => 'security.register.terms',
                'mapped' => false,
                'constraints' => [
                    new IsTrue('register.terms'),
                ],
            ]);
    }

    public function configureOptions(): array
    {
        return [
            'csrf_token_id' => 'register',
            'label' => false,
        ];
    }
}