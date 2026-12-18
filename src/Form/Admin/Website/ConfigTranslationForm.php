<?php

declare(strict_types=1);

namespace App\Form\Admin\Website;

use App\Form\Admin\AbstractAdminForm;
use NeoPHP\Component\Form\Model\FormBuilder;

class ConfigTranslationForm extends AbstractAdminForm
{
    public function buildForm(FormBuilder $builder, array $options): void
    {
        $this->text($builder, 'slogan', 180, options: ['help' => 'fields.slogan_help']);
        $this->text($builder, 'metaTitle', 70, options: ['help' => 'fields.metaTitle_help']);
        $this->textarea($builder, 'metaDescription', 160, 3, options: ['help' => 'fields.metaDescription_help']);
    }
}
