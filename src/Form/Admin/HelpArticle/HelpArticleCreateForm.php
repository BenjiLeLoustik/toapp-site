<?php

declare(strict_types=1);

namespace App\Form\Admin\HelpArticle;

use App\Form\Admin\AbstractAdminForm;
use App\Form\Admin\Article\ArticleContentFields;
use NeoPHP\Component\Form\Model\FormBuilder;

class HelpArticleCreateForm extends AbstractAdminForm
{
    use ArticleContentFields;
    use HelpArticleSettingsFields;

    public function buildForm(FormBuilder $builder, array $options): void
    {
        $this->addContentFields($builder);
        $this->addSettingsFields($builder);
    }
}
