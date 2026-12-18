<?php

declare(strict_types=1);

namespace App\Form\Admin\Task;

use App\Form\Admin\AbstractAdminForm;
use NeoPHP\Component\Form\Model\FormBuilder;

class TaskCommentForm extends AbstractAdminForm
{
    public const CONTENT_MAX_LENGTH = 5000;

    public function buildForm(FormBuilder $builder, array $options): void
    {
        $this->textarea($builder, 'content', self::CONTENT_MAX_LENGTH, 3);
    }
}
