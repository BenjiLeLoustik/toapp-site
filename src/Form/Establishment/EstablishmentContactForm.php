<?php

declare(strict_types=1);

namespace App\Form\Establishment;

use NeoPHP\Component\Form\Contract\AbstractForm;
use NeoPHP\Component\Form\Model\FormBuilder;
use NeoPHP\Component\Form\Type\EmailType;
use NeoPHP\Component\Form\Type\HiddenType;
use NeoPHP\Component\Form\Type\TelType;
use NeoPHP\Component\Form\Type\TextType;
use NeoPHP\Component\Form\Type\UrlType;
use NeoPHP\Component\Validator\Constraint\Email;
use NeoPHP\Component\Validator\Constraint\Length;
use NeoPHP\Component\Validator\Constraint\NotBlank;
use NeoPHP\Component\Validator\Constraint\Regex;
use NeoPHP\Component\Validator\Constraint\Url;

class EstablishmentContactForm extends AbstractForm
{
    public const TEXT_MAX_LENGTH = 150;

    public const POSTAL_CODE_MAX_LENGTH = 12;

    public const URL_MAX_LENGTH = 255;

    private const PHONE_PATTERN = '/^\+?[0-9\s().-]{6,25}$/';

    public static function addAddressFields(FormBuilder $builder): void
    {
        $builder
            ->add('locality', HiddenType::class, [
                'label' => 'establishment.fields.city',
                'error_bubbling' => false,
                'constraints' => [
                    new NotBlank('establishment.city.blank'),
                ],
            ])
            ->add('postalCode', TextType::class, [
                'label' => 'establishment.fields.postal_code',
                'attr' => [
                    'autocomplete' => 'postal-code',
                    'maxlength' => self::POSTAL_CODE_MAX_LENGTH,
                ],
                'constraints' => [
                    new NotBlank('establishment.postal_code.blank'),
                    new Length(max: self::POSTAL_CODE_MAX_LENGTH, maxMessage: 'establishment.text.too_long'),
                ],
            ])
            ->add('address', TextType::class, [
                'label' => 'establishment.fields.address',
                'attr' => [
                    'autocomplete' => 'street-address',
                    'maxlength' => self::TEXT_MAX_LENGTH,
                ],
                'constraints' => [
                    new NotBlank('establishment.address.blank'),
                    new Length(max: self::TEXT_MAX_LENGTH, maxMessage: 'establishment.text.too_long'),
                ],
            ]);
    }

    public function buildForm(FormBuilder $builder, array $options): void
    {
        self::addAddressFields($builder);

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
            'csrf_token_id' => 'establishment_contact',
        ];
    }
}
