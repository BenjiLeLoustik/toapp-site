<?php

declare(strict_types=1);

namespace App\Form\Admin\ContactSubject;

use NeoPHP\Component\Form\Model\FormBuilder;

trait ContactSubjectContentFields
{
    protected function addContentFields(FormBuilder $builder): void
    {
        $this->text($builder, 'name', 60);
    }
}
