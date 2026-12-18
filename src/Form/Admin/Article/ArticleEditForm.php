<?php

declare(strict_types=1);

namespace App\Form\Admin\Article;

use App\Form\Admin\AbstractAdminForm;
use NeoPHP\Component\Form\Model\FormBuilder;

class ArticleEditForm extends AbstractAdminForm
{
    use ArticleSettingsFields;

    public function buildForm(FormBuilder $builder, array $options): void
    {
        $this->addSettingsFields($builder);
        $this->checkbox($builder, 'removeCover');
    }
}
