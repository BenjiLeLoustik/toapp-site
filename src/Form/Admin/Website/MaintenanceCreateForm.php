<?php

declare(strict_types=1);

namespace App\Form\Admin\Website;

use App\Form\Admin\AbstractAdminForm;
use NeoPHP\Component\Form\Model\FormBuilder;

class MaintenanceCreateForm extends AbstractAdminForm
{
    use MaintenanceContentFields;
    use MaintenanceSettingsFields;

    public function buildForm(FormBuilder $builder, array $options): void
    {
        $this->addContentFields($builder);
        $this->addSettingsFields($builder);
    }
}
