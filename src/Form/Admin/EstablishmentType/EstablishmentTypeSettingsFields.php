<?php

declare(strict_types=1);

namespace App\Form\Admin\EstablishmentType;

use App\Icon\IconReference;
use NeoPHP\Component\Form\Model\FormBuilder;
use NeoPHP\Component\Validator\Constraint\Regex;

trait EstablishmentTypeSettingsFields
{
    protected function addSettingsFields(FormBuilder $builder): void
    {
        $this->text($builder, 'icon', IconReference::MAX_LENGTH, options: [
            'attr' => ['data-icon-picker' => ''],
            'constraints' => [new Regex(IconReference::PATTERN, message: 'admin.icon')],
        ]);
        $this->checkbox($builder, 'enabled');
    }
}
