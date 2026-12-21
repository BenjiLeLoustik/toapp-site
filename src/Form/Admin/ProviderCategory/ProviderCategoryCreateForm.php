<?php

declare(strict_types=1);

namespace App\Form\Admin\ProviderCategory;

use App\Form\Admin\AbstractAdminForm;
use NeoPHP\Component\Form\Model\FormBuilder;

class ProviderCategoryCreateForm extends AbstractAdminForm
{
    use ProviderCategoryContentFields;
    use ProviderCategorySettingsFields;

    public function buildForm(FormBuilder $builder, array $options): void
    {
        $this->addContentFields($builder);
        $this->addSettingsFields($builder);
    }
}
