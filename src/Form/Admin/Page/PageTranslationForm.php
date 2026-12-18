<?php

declare(strict_types=1);

namespace App\Form\Admin\Page;

use App\Form\Admin\AbstractAdminForm;
use NeoPHP\Component\Form\Model\FormBuilder;

class PageTranslationForm extends AbstractAdminForm
{
    public function buildForm(FormBuilder $builder, array $options): void
    {
        $this->text($builder, 'title', 100);
        $this->textarea($builder, 'description', 160, 2, options: ['help' => 'fields.page_description_help']);
        $this->textarea($builder, 'content', 60000, 26);
    }
}
