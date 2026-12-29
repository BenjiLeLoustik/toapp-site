<?php

declare(strict_types=1);

namespace App\Form\Admin\Store;

use App\Form\Admin\AbstractAdminForm;
use NeoPHP\Component\Form\Model\FormBuilder;
use NeoPHP\Component\Form\Type\CollectionType;
use NeoPHP\Component\Validator\Constraint\Count;

class ProductVariantsForm extends AbstractAdminForm
{
    public const MAX_ITEMS = 60;

    public function buildForm(FormBuilder $builder, array $options): void
    {
        $builder->add('variants', CollectionType::class, [
            'label' => false,
            'entry_type' => ProductVariantForm::class,
            'allow_add' => true,
            'allow_delete' => true,
            'required' => false,
            'constraints' => [
                new Count(min: 1, max: self::MAX_ITEMS, minMessage: 'admin.variant_required', maxMessage: 'admin.variant_too_many'),
            ],
        ]);
    }
}
