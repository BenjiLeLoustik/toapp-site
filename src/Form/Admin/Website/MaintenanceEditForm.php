<?php

declare(strict_types=1);

namespace App\Form\Admin\Website;

use App\Form\Admin\AbstractAdminForm;
use NeoPHP\Component\Form\Model\FormBuilder;

class MaintenanceEditForm extends AbstractAdminForm
{
    use MaintenanceSettingsFields;

    public function buildForm(FormBuilder $builder, array $options): void
    {
        $this->addSettingsFields($builder);
    }
}
