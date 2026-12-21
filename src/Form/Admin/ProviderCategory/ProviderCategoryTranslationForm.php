<?php

declare(strict_types=1);

namespace App\Form\Admin\ProviderCategory;

use App\Form\Admin\AbstractAdminForm;
use NeoPHP\Component\Form\Model\FormBuilder;

class ProviderCategoryTranslationForm extends AbstractAdminForm
{
    use ProviderCategoryContentFields;

    public function buildForm(FormBuilder $builder, array $options): void
    {
        $this->addContentFields($builder);
    }
}
