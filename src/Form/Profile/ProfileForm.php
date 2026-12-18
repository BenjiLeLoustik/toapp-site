<?php

declare(strict_types=1);

namespace App\Form\Profile;

use App\User\UserLocation;
use NeoPHP\Component\Form\Contract\AbstractForm;
use NeoPHP\Component\Form\Model\FormBuilder;
use NeoPHP\Component\Form\Type\CheckboxType;
use NeoPHP\Component\Form\Type\ChoiceType;
use NeoPHP\Component\Form\Type\FileType;
use NeoPHP\Component\Form\Type\HiddenType;
use NeoPHP\Component\Form\Type\TextareaType;
use NeoPHP\Component\Form\Type\TextType;
use NeoPHP\Component\Validator\Constraint\Image;
use NeoPHP\Component\Validator\Constraint\Length;
use NeoPHP\Component\Validator\Constraint\NotBlank;

class ProfileForm extends AbstractForm
{
    public const NAME_MAX_LENGTH = 100;

    public const BIO_MAX_LENGTH = 600;

    public const IMAGE_MAX_SIZE = '5M';

    public const IMAGE_MIME_TYPES = ['image/jpeg', 'image/png', 'image/webp'];

    public function __construct(
        private UserLocation $location,
    ) {
    }

    public function buildForm(FormBuilder $builder, array $options): void
    {
        foreach (['banner', 'avatar'] as $image) {
            $builder->add($image, FileType::class, [
                'label' => 'settings.fields.' . $image,
                'mapped' => false,
                'required' => false,
                'attr' => [
                    'accept' => implode(',', self::IMAGE_MIME_TYPES),
                ],
                'constraints' => [
                    new Image(
                        maxSize: self::IMAGE_MAX_SIZE,
                        mimeTypes: self::IMAGE_MIME_TYPES,
                        maxSizeMessage: 'event_create.cover.too_large',
                        mimeTypesMessage: 'event_create.cover.invalid',
                    ),
                ],
            ]);
        }

        $builder
            ->add('removeBanner', CheckboxType::class, [
                'label' => 'settings.fields.remove_banner',
                'required' => false,
            ])
            ->add('removeAvatar', CheckboxType::class, [
                'label' => 'settings.fields.remove_avatar',
                'required' => false,
            ]);

        foreach (['firstName' => 'first_name', 'lastName' => 'last_name'] as $field => $key) {
            $builder->add($field, TextType::class, [
                'label' => 'security.register.' . $key,
                'attr' => [
                    'maxlength' => self::NAME_MAX_LENGTH,
                ],
                'constraints' => [
                    new NotBlank('profile.' . $key . '.blank'),
                    new Length(max: self::NAME_MAX_LENGTH, maxMessage: 'reservation.name.too_long'),
                ],
            ]);
        }

        $builder
            ->add('countryCode', ChoiceType::class, [
                'label' => 'settings.fields.country',
                'choices' => $this->location->countries(),
                'placeholder' => 'settings.fields.country_none',
                'required' => false,
            ])
            ->add('locality', HiddenType::class, [
                'label' => 'settings.fields.location',
                'required' => false,
            ])
            ->add('bio', TextareaType::class, [
                'label' => 'settings.fields.bio',
                'required' => false,
                'attr' => [
                    'rows' => 5,
                    'maxlength' => self::BIO_MAX_LENGTH,
                ],
                'constraints' => [
                    new Length(max: self::BIO_MAX_LENGTH, maxMessage: 'profile.bio.too_long'),
                ],
            ])
            ->add('attendanceVisible', CheckboxType::class, [
                'label' => 'settings.fields.attendance',
                'required' => false,
            ]);
    }

    public function configureOptions(): array
    {
        return [
            'csrf_token_id' => 'settings_profile',
        ];
    }
}
