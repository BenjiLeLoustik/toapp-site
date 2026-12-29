<?php

declare(strict_types=1);

namespace App\Form\Admin\Role;

use App\Access\Enum\AdminPermission;
use App\Dashboard\Enum\DashboardWidget;
use App\Icon\IconReference;
use NeoPHP\Component\Form\Model\FormBuilder;
use NeoPHP\Component\Form\Type\ChoiceType;
use NeoPHP\Component\Form\Type\ColorType;
use NeoPHP\Component\Validator\Constraint\NotBlank;
use NeoPHP\Component\Validator\Constraint\Regex;

trait RoleSettingsFields
{
    protected function addSettingsFields(FormBuilder $builder): void
    {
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
        $this->checkbox($builder, 'fullAccess', 'fields.fullAccess_help');
        $builder->add('permissions', ChoiceType::class, [
            'label' => 'fields.permissions',
            'choices' => AdminPermission::grantable(),
            'choice_label' => static fn (AdminPermission $permission): string => 'menu.' . $permission->key(),
            'multiple' => true,
            'expanded' => true,
            'required' => false,
        ]);
        $builder->add('dashboard', ChoiceType::class, [
            'label' => 'fields.dashboard',
            'choices' => DashboardWidget::cases(),
            'choice_label' => static fn (DashboardWidget $widget): string => 'dashboard.widgets.' . $widget->value . '.label',
            'multiple' => true,
            'expanded' => true,
            'required' => false,
        ]);
    }
}
