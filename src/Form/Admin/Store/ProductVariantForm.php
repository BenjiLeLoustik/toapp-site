<?php

declare(strict_types=1);

namespace App\Form\Admin\Store;

use App\Form\Admin\AbstractAdminForm;
use NeoPHP\Component\Form\Model\FormBuilder;
use NeoPHP\Component\Form\Type\CheckboxType;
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
        $this->text($builder, 'colorHex', 7, false, [
            'label' => 'store_product.variants.color',
            'attr' => ['placeholder' => '#1A1A1A', 'autocomplete' => 'off', 'spellcheck' => 'false', 'data-color-code' => ''],
            'constraints' => [new Regex('/^#?(?:[0-9a-fA-F]{3}|[0-9a-fA-F]{6})$/D', message: 'admin.color_code')],
        ]);
        $this->text($builder, 'size', 40, false, ['label' => 'store_product.variants.size']);
        $this->whole($builder, 'stock', 'store_product.variants.stock', 0, 100000);
        $this->amount($builder, 'price', 'store_product.variants.price', null, false);
        $this->kilograms($builder, 'weight', 'store_product.variants.weight', 100);
        $this->text($builder, 'sku', 60, false, ['label' => 'store_product.variants.sku']);
        $this->discount($builder, true);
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
