<?php

declare(strict_types=1);

namespace App\Form\Event;

use App\Event\Enum\EventAccess;
use App\Repository\CategoryRepository;
use NeoPHP\Component\Form\Contract\AbstractForm;
use NeoPHP\Component\Form\Model\FormBuilder;
use NeoPHP\Component\Form\Type\ChoiceType;
use NeoPHP\Component\Form\Type\DateTimeType;
use NeoPHP\Component\Form\Type\FileType;
use NeoPHP\Component\Form\Type\TextareaType;
use NeoPHP\Component\Form\Type\TextType;
use NeoPHP\Component\Validator\Constraint\Image;
use NeoPHP\Component\Validator\Constraint\Length;
use NeoPHP\Component\Validator\Constraint\NotBlank;

class EventInfoForm extends AbstractForm
{
    public const TITLE_MAX_LENGTH = 150;

    public const DESCRIPTION_MIN_LENGTH = 30;

    public const DESCRIPTION_MAX_LENGTH = 5000;

    public const COVER_MAX_SIZE = '5M';

    public const COVER_MIME_TYPES = ['image/jpeg', 'image/png', 'image/webp'];

    public function __construct(
        private CategoryRepository $categories
    ) {
    }

    public function buildForm(FormBuilder $builder, array $options): void
    {
        $accesses = [];

        foreach (EventAccess::cases() as $access) {
            $accesses['event.create.access.' . $access->value . '.label'] = $access->value;
        }

        $builder
            ->add('title', TextType::class, [
                'label' => 'event.create.fields.title',
                'attr' => [
                    'maxlength' => self::TITLE_MAX_LENGTH,
                    'autofocus' => true,
                ],
                'constraints' => [
                    new NotBlank('event_create.title.blank'),
                    new Length(max: self::TITLE_MAX_LENGTH, maxMessage: 'event_create.title.too_long'),
                ],
            ])
            ->add('category', ChoiceType::class, [
                'label' => 'event.create.fields.category',
                'choices' => $this->categoryChoices(),
                'placeholder' => 'event.create.fields.category_placeholder',
                'constraints' => [
                    new NotBlank('event_create.category.blank'),
                ],
            ])
            ->add('description', TextareaType::class, [
                'label' => 'event.create.fields.description',
                'help' => 'event.create.fields.description_help',
                'attr' => [
                    'rows' => 8,
                    'maxlength' => self::DESCRIPTION_MAX_LENGTH,
                ],
                'constraints' => [
                    new NotBlank('event_create.description.blank'),
                    new Length(
                        min: self::DESCRIPTION_MIN_LENGTH,
                        max: self::DESCRIPTION_MAX_LENGTH,
                        minMessage: 'event_create.description.too_short',
                        maxMessage: 'event_create.description.too_long',
                    ),
                ],
            ])
            ->add('cover', FileType::class, [
                'label' => 'event.create.fields.cover',
                'help' => 'event.create.fields.cover_help',
                'mapped' => false,
                'required' => false,
                'attr' => [
                    'accept' => implode(',', self::COVER_MIME_TYPES),
                ],
                'constraints' => [
                    new Image(
                        maxSize: self::COVER_MAX_SIZE,
                        mimeTypes: self::COVER_MIME_TYPES,
                        maxSizeMessage: 'event_create.cover.too_large',
                        mimeTypesMessage: 'event_create.cover.invalid',
                    ),
                ],
            ])
            ->add('startsAt', DateTimeType::class, [
                'label' => 'event.create.fields.starts_at',
                'constraints' => [
                    new NotBlank('event_create.starts_at.blank'),
                ],
            ])
            ->add('endsAt', DateTimeType::class, [
                'label' => 'event.create.fields.ends_at',
                'constraints' => [
                    new NotBlank('event_create.ends_at.blank'),
                ],
            ])
            ->add('access', ChoiceType::class, [
                'label' => 'event.create.fields.access',
                'choices' => $accesses,
                'expanded' => true,
                'constraints' => [
                    new NotBlank('event_create.access.blank'),
                ],
            ]);
    }

    public function configureOptions(): array
    {
        return [
            'csrf_token_id' => 'event_create_info',
        ];
    }

    private function categoryChoices(): array
    {
        $choices = [];

        foreach ($this->categories->findEnabled() as $category) {
            $choices[$category->translate()->getName()] = $category->getId();
        }

        return $choices;
    }
}