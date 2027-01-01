<?php

declare(strict_types=1);

namespace App\Form\Admin\Store;

use App\Repository\ProductCategoryRepository;
use App\Store\CartManager;
use App\Store\Enum\ProductType;
use NeoPHP\Component\Form\Model\FormBuilder;
use NeoPHP\Component\Form\Type\CheckboxType;
use NeoPHP\Component\Form\Type\ChoiceType;
use NeoPHP\Component\Form\Type\NumberType;
use NeoPHP\Component\Validator\Constraint\NotBlank;
use NeoPHP\Package\Translation\TranslationManagerInterface;

trait ProductSettingsFields
{
    use StoreFields;

    public function __construct(
        private ProductCategoryRepository $categories,
        private TranslationManagerInterface $translator,
    ) {
    }

    protected function addSettingsFields(FormBuilder $builder): void
    {
        $types = [];
        $categories = [];

        foreach (ProductType::cases() as $type) {
            $types['store_product.types.' . $type->value] = $type->value;
        }

        foreach ($this->categories->findAllForAdmin() as $category) {
            $categories[$category->getId()] = $category->getName();
        }

        $builder->add('type', ChoiceType::class, [
            'label' => 'store_product.form.type',
            'help' => 'store_product.form.type_help',
            'choices' => $types,
            'constraints' => [new NotBlank('admin.blank')],
        ]);
        $builder->add('category', ChoiceType::class, [
            'label' => $this->translator->translate('store_product.form.category', [], 'admin_messages'),
            'choices' => array_keys($categories),
            'choice_label' => static fn (int $id): string => $categories[$id],
            'placeholder' => $this->translator->translate('store_product.form.no_category', [], 'admin_messages'),
            'required' => false,
            'translation_domain' => false,
        ]);
        $this->amount($builder, 'price', 'store_product.form.price', 'store_product.form.price_help');
        $this->whole($builder, 'maxPerOrder', 'store_product.form.maxPerOrder', 1, CartManager::MAX_QUANTITY, 'store_product.form.maxPerOrder_help');
        $this->kilograms($builder, 'weight', 'store_product.form.weight', 100, 'store_product.form.weight_help');

        foreach (['length', 'width', 'height'] as $name) {
            $builder->add($name, NumberType::class, [
                'label' => 'store_product.form.' . $name,
                'required' => false,
                'scale' => 1,
                'html5' => true,
                'attr' => ['min' => 0.1, 'max' => 1000, 'step' => 0.1],
                'constraints' => $this->rules(0.1, 1000, 'admin.store_number', false),
            ]);
        }

        $this->discount($builder);
        $builder
            ->add('featured', CheckboxType::class, [
                'label' => 'store_product.form.featured',
                'help' => 'store_product.form.featured_help',
                'required' => false,
            ])
            ->add('enabled', CheckboxType::class, [
                'label' => 'store_product.form.enabled',
                'help' => 'store_product.form.enabled_help',
                'required' => false,
            ]);
    }
}
