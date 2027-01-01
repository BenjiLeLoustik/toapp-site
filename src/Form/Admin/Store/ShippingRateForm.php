<?php

declare(strict_types=1);

namespace App\Form\Admin\Store;

use App\Form\Admin\AbstractAdminForm;
use NeoPHP\Component\Form\Model\FormBuilder;

class ShippingRateForm extends AbstractAdminForm
{
    use StoreFields;

    public function buildForm(FormBuilder $builder, array $options): void
    {
        $this->kilograms($builder, 'maxWeight', 'store_zone.form.maxWeight', 1000, null, true);
        $this->amount($builder, 'price', 'store_zone.form.price');
    }

    public function configureOptions(): array
    {
        return [
            'translation_domain' => 'admin_messages',
        ];
    }
}
