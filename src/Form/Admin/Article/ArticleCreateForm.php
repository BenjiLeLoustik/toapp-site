<?php

declare(strict_types=1);

namespace App\Form\Admin\Article;

use App\Form\Admin\AbstractAdminForm;
use NeoPHP\Component\Form\Model\FormBuilder;

class ArticleCreateForm extends AbstractAdminForm
{
    use ArticleContentFields;
    use ArticleSettingsFields;

    public function buildForm(FormBuilder $builder, array $options): void
    {
        $this->addContentFields($builder);
        $this->addSettingsFields($builder);
    }
}
