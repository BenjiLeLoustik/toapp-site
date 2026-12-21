<?php

declare(strict_types=1);

namespace App\Form\Provider;

use NeoPHP\Component\Form\Contract\AbstractForm;
use NeoPHP\Component\Form\Model\FormBuilder;
use NeoPHP\Component\Form\Type\EmailType;
use NeoPHP\Component\Form\Type\TelType;
use NeoPHP\Component\Form\Type\UrlType;
use NeoPHP\Component\Validator\Constraint\Email;
use NeoPHP\Component\Validator\Constraint\Length;
use NeoPHP\Component\Validator\Constraint\Regex;
use NeoPHP\Component\Validator\Constraint\Url;

class ProviderContactForm extends AbstractForm
{
    public const URL_MAX_LENGTH = 255;

    private const PHONE_PATTERN = '/^\+?[0-9\s().-]{6,25}$/';

    public function buildForm(FormBuilder $builder, array $options): void
    {
        $builder
            ->add('phone', TelType::class, [
                'label' => 'establishment.fields.phone',
                'required' => false,
                'attr' => [
                    'autocomplete' => 'tel',
                    'maxlength' => 30,
                ],
                'constraints' => [
                    new Regex(self::PHONE_PATTERN, message: 'establishment.phone.invalid'),
                ],
            ])
            ->add('email', EmailType::class, [
                'label' => 'establishment.fields.email',
                'required' => false,
                'attr' => [
                    'maxlength' => 180,
                ],
                'constraints' => [
                    new Email(message: 'establishment.email.invalid'),
                    new Length(max: 180, maxMessage: 'establishment.text.too_long'),
                ],
            ]);

        foreach (['website' => 'https://', 'instagram' => 'https://instagram.com/', 'facebook' => 'https://facebook.com/'] as $field => $placeholder) {
            $builder->add($field, UrlType::class, [
                'label' => 'establishment.fields.' . $field,
                'required' => false,
                'attr' => [
                    'maxlength' => self::URL_MAX_LENGTH,
                    'placeholder' => $placeholder,
                ],
                'constraints' => [
                    new Url(message: 'establishment.url.invalid'),
                    new Length(max: self::URL_MAX_LENGTH, maxMessage: 'establishment.text.too_long'),
                ],
            ]);
        }
    }

    public function configureOptions(): array
    {
        return [
            'csrf_token_id' => 'provider_contact',
        ];
    }
}
