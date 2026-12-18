<?php

declare(strict_types=1);

namespace App\Form\Admin\Role;

use NeoPHP\Component\Form\Model\FormBuilder;

trait RoleContentFields
{
    protected function addContentFields(FormBuilder $builder): void
    {
        $this->text($builder, 'name', 60);
        $this->textarea($builder, 'description', 255, 2, false);
    }
}
