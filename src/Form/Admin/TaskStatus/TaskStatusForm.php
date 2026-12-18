<?php

declare(strict_types=1);

namespace App\Form\Admin\TaskStatus;

use App\Form\Admin\AbstractAdminForm;
use NeoPHP\Component\Form\Model\FormBuilder;
use NeoPHP\Component\Form\Type\ColorType;
use NeoPHP\Component\Validator\Constraint\NotBlank;
use NeoPHP\Component\Validator\Constraint\Regex;

class TaskStatusForm extends AbstractAdminForm
{
    public const NAME_MAX_LENGTH = 60;

    public function buildForm(FormBuilder $builder, array $options): void
    {
        $this->text($builder, 'name', self::NAME_MAX_LENGTH);
        $builder->add('color', ColorType::class, [
            'label' => 'fields.color',
            'constraints' => [
                new NotBlank('admin.blank'),
                new Regex('/^#[0-9a-fA-F]{6}$/D', message: 'admin.color'),
            ],
        ]);
        $this->checkbox($builder, 'closed', 'fields.closed_help');
    }
}
