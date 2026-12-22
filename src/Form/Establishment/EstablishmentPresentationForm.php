<?php

declare(strict_types=1);

namespace App\Form\Establishment;

use App\Entity\EstablishmentType;
use App\Establishment\Enum\EstablishmentAmenity;
use App\Repository\EstablishmentTypeRepository;
use NeoPHP\Component\Form\Contract\AbstractForm;
use NeoPHP\Component\Form\Model\FormBuilder;
use NeoPHP\Component\Form\Type\CheckboxType;
use NeoPHP\Component\Form\Type\ChoiceType;
use NeoPHP\Component\Form\Type\FileType;
use NeoPHP\Component\Form\Type\IntegerType;
use NeoPHP\Component\Form\Type\TextType;
use NeoPHP\Component\Form\Type\TextareaType;
use NeoPHP\Component\Validator\Constraint\Image;
use NeoPHP\Component\Validator\Constraint\Length;
use NeoPHP\Component\Validator\Constraint\NotBlank;
use NeoPHP\Component\Validator\Constraint\Range;
use NeoPHP\Package\Translation\TranslationManagerInterface;

class EstablishmentPresentationForm extends AbstractForm
{
    public const NAME_MAX_LENGTH = 150;

    public const TAGLINE_MAX_LENGTH = 160;

    public const DESCRIPTION_MAX_LENGTH = 5000;

    public const CAPACITY_MAX = 100000;

    public const IMAGE_MAX_SIZE = '8M';

    public const IMAGE_MIME_TYPES = ['image/jpeg', 'image/png', 'image/webp'];

    public const PRICE_LEVELS = [1, 2, 3, 4];

    public function __construct(
        protected TranslationManagerInterface $translator,
        protected EstablishmentTypeRepository $types,
    ) {
    }

    public static function typeChoices(EstablishmentTypeRepository $repository, ?EstablishmentType $current = null): array
    {
        $types = $repository->findEnabled();

        if ($current !== null && !in_array($current, $types, true)) {
            $types[] = $current;
        }

        $choices = [];

        foreach ($types as $type) {
            $choices[$type->getName()] = (string) $type->getId();
        }

        return $choices;
    }

    public static function addIdentityFields(FormBuilder $builder, TranslationManagerInterface $translator, array $types): void
    {
        $builder
            ->add('name', TextType::class, [
                'label' => 'establishment.fields.name',
                'attr' => [
                    'maxlength' => self::NAME_MAX_LENGTH,
                    'placeholder' => $translator->translate('establishment.fields.name_placeholder'),
                ],
                'constraints' => [
                    new NotBlank('establishment.name.blank'),
                    new Length(max: self::NAME_MAX_LENGTH, maxMessage: 'establishment.text.too_long'),
                ],
            ])
            ->add('type', ChoiceType::class, [
                'label' => 'establishment.fields.type',
                'choices' => $types,
                'placeholder' => 'establishment.fields.type_placeholder',
                'constraints' => [
                    new NotBlank('establishment.type.blank'),
                ],
            ]);
    }

    public function buildForm(FormBuilder $builder, array $options): void
    {
        self::addIdentityFields($builder, $this->translator, self::typeChoices($this->types, $options['type']));

        $amenities = [];

        foreach (EstablishmentAmenity::cases() as $amenity) {
            $amenities[$amenity->label()] = $amenity->value;
        }

        $levels = [];

        foreach (self::PRICE_LEVELS as $level) {
            $label = $this->translator->translate('establishment.price_levels.' . $level);
            $levels[str_repeat($options['price_marker'], $level) . ' · ' . $label] = (string) $level;
        }

        foreach (['logo', 'cover'] as $image) {
            $builder
                ->add($image, FileType::class, [
                    'label' => 'establishment.fields.' . $image,
                    'mapped' => false,
                    'required' => false,
                    'attr' => [
                        'accept' => implode(',', self::IMAGE_MIME_TYPES),
                    ],
                    'constraints' => [
                        new Image(
                            maxSize: self::IMAGE_MAX_SIZE,
                            mimeTypes: self::IMAGE_MIME_TYPES,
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
                'help' => 'establishment.fields.tagline_help',
                'required' => false,
                'attr' => [
                    'maxlength' => self::TAGLINE_MAX_LENGTH,
                    'placeholder' => $this->translator->translate('establishment.fields.tagline_placeholder'),
                ],
                'constraints' => [
                    new Length(max: self::TAGLINE_MAX_LENGTH, maxMessage: 'establishment.text.too_long'),
                ],
            ])
            ->add('description', TextareaType::class, [
                'label' => 'establishment.fields.description',
                'required' => false,
                'attr' => [
                    'rows' => 8,
                    'maxlength' => self::DESCRIPTION_MAX_LENGTH,
                    'placeholder' => $this->translator->translate('establishment.fields.description_placeholder'),
                ],
                'constraints' => [
                    new Length(max: self::DESCRIPTION_MAX_LENGTH, maxMessage: 'establishment.text.too_long'),
                ],
            ])
            ->add('amenities', ChoiceType::class, [
                'label' => 'establishment.fields.amenities',
                'choices' => $amenities,
                'multiple' => true,
                'expanded' => true,
                'required' => false,
            ])
            ->add('capacity', IntegerType::class, [
                'label' => 'establishment.fields.capacity',
                'required' => false,
                'attr' => [
                    'min' => 1,
                    'max' => self::CAPACITY_MAX,
                    'placeholder' => '120',
                ],
                'constraints' => [
                    new Range(min: 1, max: self::CAPACITY_MAX, notInRangeMessage: 'establishment.capacity.range'),
                ],
            ])
            ->add('priceLevel', ChoiceType::class, [
                'label' => 'establishment.fields.price_level',
                'choices' => $levels,
                'placeholder' => 'establishment.fields.price_level_none',
                'required' => false,
            ]);
    }

    public function configureOptions(): array
    {
        return [
            'csrf_token_id' => 'establishment_presentation',
            'type' => null,
            'price_marker' => '',
        ];
    }
}
