<?php

declare(strict_types=1);

namespace App\Form\Admin\Role;

use App\Form\Admin\AbstractAdminForm;
use NeoPHP\Component\Form\Model\FormBuilder;

class RoleCreateForm extends AbstractAdminForm
{
    use RoleContentFields;
    use RoleSettingsFields;

    public function buildForm(FormBuilder $builder, array $options): void
    {
        $this->addContentFields($builder);
        $this->addSettingsFields($builder);
    }
}
