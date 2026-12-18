<?php

declare(strict_types=1);

namespace App\Form\Admin\ContactSubject;

use NeoPHP\Component\Form\Model\FormBuilder;
use NeoPHP\Component\Validator\Constraint\Regex;

trait ContactSubjectSettingsFields
{
    protected function addSettingsFields(FormBuilder $builder): void
    {
        $this->text($builder, 'icon', 50, options: [
            'attr' => ['data-icon-picker' => ''],
            'constraints' => [new Regex('/^[a-z0-9]+(?:-[a-z0-9]+)*$/', message: 'admin.icon')],
        ]);
        $this->checkbox($builder, 'needsDetail', 'fields.needsDetail_help');
        $this->checkbox($builder, 'enabled', 'fields.subject_enabled_help');
    }
}
