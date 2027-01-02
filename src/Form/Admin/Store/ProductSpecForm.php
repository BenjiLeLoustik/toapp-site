<?php

declare(strict_types=1);

namespace App\Form\Admin\Store;

use App\Form\Admin\AbstractAdminForm;
use App\Icon\IconReference;
use NeoPHP\Component\Form\Model\FormBuilder;
use NeoPHP\Component\Validator\Constraint\Regex;

class ProductSpecForm extends AbstractAdminForm
{
    public const DEFAULT_ICON = 'circle-check';

    public function buildForm(FormBuilder $builder, array $options): void
    {
        $this->text($builder, 'icon', IconReference::MAX_LENGTH, false, [
            'label' => 'store_product.specs.icon',
            'attr' => ['data-icon-picker' => ''],
            'constraints' => [new Regex(IconReference::PATTERN, message: 'admin.icon')],
        ]);
        $this->text($builder, 'label', 60, options: ['label' => 'store_product.specs.label']);
        $this->text($builder, 'value', 200, options: ['label' => 'store_product.specs.value']);
    }

    public function configureOptions(): array
    {
        return [
            'translation_domain' => 'admin_messages',
        ];
    }
}
