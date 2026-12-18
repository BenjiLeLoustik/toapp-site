<?php

declare(strict_types=1);

namespace App\Form\Admin\Role;

use App\Form\Admin\AbstractAdminForm;
use NeoPHP\Component\Form\Model\FormBuilder;

class RoleEditForm extends AbstractAdminForm
{
    use RoleSettingsFields;

    public function buildForm(FormBuilder $builder, array $options): void
    {
        $this->addSettingsFields($builder);
    }
}
