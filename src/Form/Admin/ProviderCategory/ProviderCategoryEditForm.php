<?php

declare(strict_types=1);

namespace App\Form\Admin\ProviderCategory;

use App\Form\Admin\AbstractAdminForm;
use NeoPHP\Component\Form\Model\FormBuilder;

class ProviderCategoryEditForm extends AbstractAdminForm
{
    use ProviderCategorySettingsFields;

    public function buildForm(FormBuilder $builder, array $options): void
    {
        $this->addSettingsFields($builder);
    }
}
