<?php

declare(strict_types=1);

namespace App\Form\Admin\ContactSubject;

use App\Icon\IconReference;
use NeoPHP\Component\Form\Model\FormBuilder;
use NeoPHP\Component\Validator\Constraint\Regex;

trait ContactSubjectSettingsFields
{
    protected function addSettingsFields(FormBuilder $builder): void
    {
        $this->text($builder, 'icon', IconReference::MAX_LENGTH, options: [
            'attr' => ['data-icon-picker' => ''],
            'constraints' => [new Regex(IconReference::PATTERN, message: 'admin.icon')],
        ]);
        $this->checkbox($builder, 'needsDetail', 'fields.needsDetail_help');
        $this->checkbox($builder, 'enabled', 'fields.subject_enabled_help');
    }
}
