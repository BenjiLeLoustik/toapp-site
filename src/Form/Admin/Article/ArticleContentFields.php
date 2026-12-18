<?php

declare(strict_types=1);

namespace App\Form\Admin\Article;

use NeoPHP\Component\Form\Model\FormBuilder;

trait ArticleContentFields
{
    protected function addContentFields(FormBuilder $builder): void
    {
        $this->text($builder, 'title', 150);
        $this->textarea($builder, 'excerpt', 300, 3, options: ['help' => 'fields.excerpt_help']);
        $this->textarea($builder, 'content', 50000, 22);
    }
}
