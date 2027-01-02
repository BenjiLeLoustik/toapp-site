<?php

declare(strict_types=1);

namespace App\Form\Admin\Store;

use NeoPHP\Component\Form\Model\FormBuilder;
use NeoPHP\Component\Form\Type\CollectionType;
use NeoPHP\Component\Validator\Constraint\Count;

trait ProductContentFields
{
    public const MAX_SPECS = 30;

    protected function addContentFields(FormBuilder $builder): void
    {
        $this->text($builder, 'name', 150, options: ['label' => 'store_product.form.name']);
        $this->textarea($builder, 'description', 5000, 6, false, ['label' => 'store_product.form.description']);
        $builder->add('specs', CollectionType::class, [
            'label' => false,
            'entry_type' => ProductSpecForm::class,
            'allow_add' => true,
            'allow_delete' => true,
            'required' => false,
            'constraints' => [
                new Count(max: self::MAX_SPECS, maxMessage: 'admin.spec_too_many'),
            ],
        ]);
        $this->textarea($builder, 'details', 5000, 5, false, [
            'label' => 'store_product.form.details',
            'help' => 'store_product.form.details_help',
        ]);
    }
}
