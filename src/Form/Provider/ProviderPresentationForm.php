<?php

declare(strict_types=1);

namespace App\Form\Provider;

use App\Form\Establishment\EstablishmentPresentationForm;
use App\Provider\ProviderManager;
use NeoPHP\Component\Form\Contract\AbstractForm;
use NeoPHP\Component\Form\Model\FormBuilder;
use NeoPHP\Component\Form\Type\CheckboxType;
use NeoPHP\Component\Form\Type\ChoiceType;
use NeoPHP\Component\Form\Type\FileType;
use NeoPHP\Component\Form\Type\TextareaType;
use NeoPHP\Component\Form\Type\TextType;
use NeoPHP\Component\Validator\Constraint\Count;
use NeoPHP\Component\Validator\Constraint\Image;
use NeoPHP\Component\Validator\Constraint\Length;
use NeoPHP\Component\Validator\Constraint\NotBlank;
use NeoPHP\Package\Translation\TranslationManagerInterface;

class ProviderPresentationForm extends AbstractForm
{
    public function __construct(
        protected TranslationManagerInterface $translator,
    ) {
    }

    public static function addIdentityFields(FormBuilder $builder, TranslationManagerInterface $translator, array $categories): void
    {
        $builder
            ->add('name', TextType::class, [
                'label' => 'provider.fields.name',
                'attr' => [
                    'maxlength' => EstablishmentPresentationForm::NAME_MAX_LENGTH,
                    'placeholder' => $translator->translate('provider.fields.name_placeholder'),
                ],
                'constraints' => [
                    new NotBlank('provider.name.blank'),
                    new Length(max: EstablishmentPresentationForm::NAME_MAX_LENGTH, maxMessage: 'establishment.text.too_long'),
                ],
            ])
            ->add('categories', ChoiceType::class, [
                'label' => 'provider.fields.categories',
                'help' => 'provider.fields.categories_help',
                'choices' => $categories,
                'multiple' => true,
                'expanded' => true,
                'translation_domain' => false,
                'constraints' => [
                    new Count(min: 1, max: ProviderManager::MAX_CATEGORIES, minMessage: 'provider.categories.blank', maxMessage: 'provider.categories.too_many'),
                ],
            ]);
    }

    public function buildForm(FormBuilder $builder, array $options): void
    {
        self::addIdentityFields($builder, $this->translator, $options['categories']);

        foreach (['logo', 'cover'] as $image) {
            $builder
                ->add($image, FileType::class, [
                    'label' => 'establishment.fields.' . $image,
                    'mapped' => false,
                    'required' => false,
                    'attr' => [
                        'accept' => implode(',', EstablishmentPresentationForm::IMAGE_MIME_TYPES),
                    ],
                    'constraints' => [
                        new Image(
                            maxSize: EstablishmentPresentationForm::IMAGE_MAX_SIZE,
                            mimeTypes: EstablishmentPresentationForm::IMAGE_MIME_TYPES,
                            maxSizeMessage: 'establishment.image.too_large',
                            mimeTypesMessage: 'establishment.image.invalid',
                        ),
                    ],
                ])
                ->add('remove' . ucfirst($image), CheckboxType::class, [
                    'label' => 'establishment.fields.remove_' . $image,
                    'required' => false,
                ]);
        }

        $builder
            ->add('tagline', TextType::class, [
                'label' => 'establishment.fields.tagline',
                'help' => 'provider.fields.tagline_help',
                'required' => false,
                'attr' => [
                    'maxlength' => EstablishmentPresentationForm::TAGLINE_MAX_LENGTH,
                    'placeholder' => $this->translator->translate('provider.fields.tagline_placeholder'),
                ],
                'constraints' => [
                    new Length(max: EstablishmentPresentationForm::TAGLINE_MAX_LENGTH, maxMessage: 'establishment.text.too_long'),
                ],
            ])
            ->add('description', TextareaType::class, [
                'label' => 'establishment.fields.description',
                'required' => false,
                'attr' => [
                    'rows' => 8,
                    'maxlength' => EstablishmentPresentationForm::DESCRIPTION_MAX_LENGTH,
                    'placeholder' => $this->translator->translate('provider.fields.description_placeholder'),
                ],
                'constraints' => [
                    new Length(max: EstablishmentPresentationForm::DESCRIPTION_MAX_LENGTH, maxMessage: 'establishment.text.too_long'),
                ],
            ]);
    }

    public function configureOptions(): array
    {
        return [
            'csrf_token_id' => 'provider_presentation',
            'categories' => [],
        ];
    }
}
