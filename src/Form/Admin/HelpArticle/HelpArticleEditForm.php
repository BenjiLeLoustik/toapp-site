<?php

declare(strict_types=1);

namespace App\Form\Admin\HelpArticle;

use App\Form\Admin\AbstractAdminForm;
use NeoPHP\Component\Form\Model\FormBuilder;

class HelpArticleEditForm extends AbstractAdminForm
{
    use HelpArticleSettingsFields;

    public function buildForm(FormBuilder $builder, array $options): void
    {
        $this->addSettingsFields($builder);
    }
}
