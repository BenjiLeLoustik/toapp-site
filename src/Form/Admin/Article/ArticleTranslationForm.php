<?php

declare(strict_types=1);

namespace App\Form\Admin\Article;

use App\Form\Admin\AbstractAdminForm;
use NeoPHP\Component\Form\Model\FormBuilder;

class ArticleTranslationForm extends AbstractAdminForm
{
    use ArticleContentFields;

    public function buildForm(FormBuilder $builder, array $options): void
    {
        $this->addContentFields($builder);
    }
}
