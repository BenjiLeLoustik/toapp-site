<?php

declare(strict_types=1);

namespace App\Form\Admin;

use NeoPHP\Component\Form\Contract\AbstractForm;
use NeoPHP\Component\Form\Model\FormBuilder;
use NeoPHP\Component\Form\Type\CheckboxType;
use NeoPHP\Component\Form\Type\ChoiceType;
use NeoPHP\Component\Form\Type\FileType;
use NeoPHP\Component\Form\Type\TextareaType;
use NeoPHP\Component\Form\Type\TextType;
use NeoPHP\Component\Validator\Constraint\Image;
use NeoPHP\Component\Validator\Constraint\Length;
use NeoPHP\Component\Validator\Constraint\NotBlank;

abstract class AbstractAdminForm extends AbstractForm
{
    public const IMAGE_MAX_SIZE = '5M';

    public const IMAGE_MIME_TYPES = ['image/jpeg', 'image/png', 'image/webp'];

    public function configureOptions(): array
    {
        return [
            'csrf_token_id' => 'admin_form',
            'translation_domain' => 'admin_messages',
            'label' => false,
        ];
    }

    protected function text(FormBuilder $builder, string $name, int $max, bool $required = true, array $options = []): void
    {
        $this->field($builder, $name, TextType::class, $max, $required, $options);
    }

    protected function textarea(FormBuilder $builder, string $name, int $max, int $rows, bool $required = true, array $options = []): void
    {
        $options['attr']['rows'] = $rows;
        $this->field($builder, $name, TextareaType::class, $max, $required, $options);
    }

    protected function checkbox(FormBuilder $builder, string $name, ?string $help = null): void
    {
        $builder->add($name, CheckboxType::class, [
            'label' => 'fields.' . $name,
            'help' => $help,
            'required' => false,
        ]);
    }

    protected function choice(FormBuilder $builder, string $name, array $choices, ?string $placeholder = null): void
    {
        $builder->add($name, ChoiceType::class, [
            'label' => 'fields.' . $name,
            'choices' => $choices,
            'placeholder' => $placeholder,
            'required' => $placeholder === null,
            'constraints' => $placeholder === null ? [new NotBlank('admin.blank')] : [],
        ]);
    }

    protected function image(FormBuilder $builder, string $name = 'image'): void
    {
        $builder->add($name, FileType::class, [
            'label' => 'fields.' . $name,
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

    private function field(FormBuilder $builder, string $name, string $type, int $max, bool $required, array $options): void
    {
        $options['attr']['maxlength'] = $max;
        $constraints = [new Length(max: $max, maxMessage: 'admin.too_long'), ...($options['constraints'] ?? [])];

        if ($required) {
            array_unshift($constraints, new NotBlank('admin.blank'));
        }

        $builder->add($name, $type, [
            'label' => 'fields.' . $name,
            ...$options,
            'required' => $required,
            'constraints' => $constraints,
        ]);
    }
}
