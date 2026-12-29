<?php

declare(strict_types=1);

namespace App\Form\Admin\Store;

use App\Form\Admin\AbstractAdminForm;
use NeoPHP\Component\Form\Model\FormBuilder;
use NeoPHP\Component\Form\Type\CheckboxType;
use NeoPHP\Component\Form\Type\ColorType;
use NeoPHP\Component\Form\Type\HiddenType;
use NeoPHP\Component\Validator\Constraint\Regex;

class ProductVariantForm extends AbstractAdminForm
{
    use StoreFields;

    public function buildForm(FormBuilder $builder, array $options): void
    {
        $builder
            ->add('id', HiddenType::class, ['required' => false])
            ->add('known', HiddenType::class, ['required' => false]);
        $this->text($builder, 'colorName', 60, false, ['label' => 'store_product.variants.color']);
        $builder->add('colorHex', ColorType::class, [
            'label' => 'store_product.variants.hex',
            'required' => false,
            'constraints' => [new Regex('/^#[0-9a-fA-F]{6}$/D', message: 'admin.color')],
        ]);
        $this->text($builder, 'size', 40, false, ['label' => 'store_product.variants.size']);
        $this->whole($builder, 'stock', 'store_product.variants.stock', 0, 100000);
        $this->amount($builder, 'price', 'store_product.variants.price', null, false);
        $this->whole($builder, 'weight', 'store_product.variants.weight', 1, 100000);
        $this->text($builder, 'sku', 60, false, ['label' => 'store_product.variants.sku']);
        $builder->add('enabled', CheckboxType::class, [
            'label' => 'store_product.variants.enabled',
            'required' => false,
        ]);
    }

    public function configureOptions(): array
    {
        return [
            'translation_domain' => 'admin_messages',
        ];
    }
}
