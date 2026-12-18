<?php

declare(strict_types=1);

namespace App\Form\Admin\Category;

use App\Form\Admin\AbstractAdminForm;
use NeoPHP\Component\Form\Model\FormBuilder;

class CategoryCreateForm extends AbstractAdminForm
{
    use CategoryContentFields;
    use CategorySettingsFields;

    public function buildForm(FormBuilder $builder, array $options): void
    {
        $this->addContentFields($builder);
        $this->addSettingsFields($builder);
    }
}
