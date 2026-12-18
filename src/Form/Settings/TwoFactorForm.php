<?php

declare(strict_types=1);

namespace App\Form\Settings;

use NeoPHP\Component\Form\Contract\AbstractForm;
use NeoPHP\Component\Form\Model\FormBuilder;
use NeoPHP\Component\Form\Type\TextType;
use NeoPHP\Component\Validator\Constraint\Length;
use NeoPHP\Component\Validator\Constraint\NotBlank;

class TwoFactorForm extends AbstractForm
{
    private const MAX_LENGTH = 30;

    public function buildForm(FormBuilder $builder, array $options): void
    {
        $builder->add('code', TextType::class, [
            'label' => 'settings.two_factor.code',
            'attr' => [
                'autocomplete' => 'one-time-code',
                'spellcheck' => 'false',
                'maxlength' => self::MAX_LENGTH,
                'autofocus' => true,
            ],
            'constraints' => [
                new NotBlank('register.code.blank'),
                new Length(max: self::MAX_LENGTH),
            ],
        ]);
    }

    public function configureOptions(): array
    {
        return [
            'csrf_token_id' => 'two_factor',
        ];
    }
}
