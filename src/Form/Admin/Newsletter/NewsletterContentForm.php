<?php

declare(strict_types=1);

namespace App\Form\Admin\Newsletter;

use App\Form\Admin\AbstractAdminForm;
use NeoPHP\Component\Form\Model\FormBuilder;

class NewsletterContentForm extends AbstractAdminForm
{
    public function buildForm(FormBuilder $builder, array $options): void
    {
        $this->text($builder, 'subject', 150);
        $this->text($builder, 'preheader', 200, false, ['help' => 'fields.preheader_help']);
        $this->textarea($builder, 'content', 50000, 22);
    }
}
