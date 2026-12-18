<?php

declare(strict_types=1);

namespace App\Form\Admin\Website;

use NeoPHP\Component\Form\Model\FormBuilder;
use NeoPHP\Component\Form\Type\DateTimeType;

trait MaintenanceSettingsFields
{
    protected function addSettingsFields(FormBuilder $builder): void
    {
        $this->checkbox($builder, 'enabled', 'fields.maintenance_help');

        foreach (['startsAt', 'endsAt'] as $field) {
            $builder->add($field, DateTimeType::class, [
                'label' => 'fields.' . $field,
                'help' => 'fields.' . $field . '_help',
                'required' => false,
            ]);
        }

        $this->textarea($builder, 'allowedIps', 2000, 3, false, ['help' => 'fields.allowedIps_help']);
    }
}
