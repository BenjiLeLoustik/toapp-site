<?php

declare(strict_types=1);

namespace App\Form\Admin\Store;

use NeoPHP\Component\Form\Model\FormBuilder;

trait ProductContentFields
{
    protected function addContentFields(FormBuilder $builder): void
    {
        $this->text($builder, 'name', 150, options: ['label' => 'store_product.form.name']);
        $this->textarea($builder, 'description', 5000, 6, false, ['label' => 'store_product.form.description']);
        $this->textarea($builder, 'details', 5000, 5, false, [
            'label' => 'store_product.form.details',
            'help' => 'store_product.form.details_help',
        ]);
    }
}
