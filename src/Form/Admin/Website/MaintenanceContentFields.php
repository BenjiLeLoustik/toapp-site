<?php

declare(strict_types=1);

namespace App\Form\Admin\Website;

use NeoPHP\Component\Form\Model\FormBuilder;

trait MaintenanceContentFields
{
    protected function addContentFields(FormBuilder $builder): void
    {
        $this->text($builder, 'title', 150);
        $this->textarea($builder, 'message', 2000, 4);
    }
}
