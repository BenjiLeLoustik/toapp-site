<?php

declare(strict_types=1);

namespace App\Form\Admin\Website;

use App\Form\Admin\AbstractAdminForm;
use NeoPHP\Component\Form\Model\FormBuilder;

class MaintenanceTranslationForm extends AbstractAdminForm
{
    use MaintenanceContentFields;

    public function buildForm(FormBuilder $builder, array $options): void
    {
        $this->addContentFields($builder);
    }
}
