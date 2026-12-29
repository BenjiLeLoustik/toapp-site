<?php

declare(strict_types=1);

namespace App\Form\Admin\TaskSpace;

use App\Form\Admin\AbstractAdminForm;
use App\Icon\IconReference;
use NeoPHP\Component\Form\Model\FormBuilder;
use NeoPHP\Component\Form\Type\ColorType;
use NeoPHP\Component\Validator\Constraint\NotBlank;
use NeoPHP\Component\Validator\Constraint\Regex;

class TaskSpaceForm extends AbstractAdminForm
{
    public const NAME_MAX_LENGTH = 60;

    public const DESCRIPTION_MAX_LENGTH = 255;

    public function buildForm(FormBuilder $builder, array $options): void
    {
        $this->text($builder, 'name', self::NAME_MAX_LENGTH);
        $this->text($builder, 'icon', IconReference::MAX_LENGTH, options: [
            'attr' => ['data-icon-picker' => ''],
            'constraints' => [new Regex(IconReference::PATTERN, message: 'admin.icon')],
        ]);
        $builder->add('color', ColorType::class, [
            'label' => 'fields.color',
            'constraints' => [
                new NotBlank('admin.blank'),
                new Regex('/^#[0-9a-fA-F]{6}$/D', message: 'admin.color'),
            ],
        ]);
        $this->text($builder, 'description', self::DESCRIPTION_MAX_LENGTH, false);
    }
}
