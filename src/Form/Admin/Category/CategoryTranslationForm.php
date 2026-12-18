<?php

declare(strict_types=1);

namespace App\Form\Admin\Category;

use App\Form\Admin\AbstractAdminForm;
use NeoPHP\Component\Form\Model\FormBuilder;

class CategoryTranslationForm extends AbstractAdminForm
{
    use CategoryContentFields;

    public function buildForm(FormBuilder $builder, array $options): void
    {
        $this->addContentFields($builder);
    }
}
