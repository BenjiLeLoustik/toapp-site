<?php

declare(strict_types=1);

namespace App\Form\Admin\Store;

use App\Form\Admin\AbstractAdminForm;
use NeoPHP\Component\Form\Model\FormBuilder;

class ProductCreateForm extends AbstractAdminForm
{
    use ProductContentFields;
    use ProductSettingsFields;

    public function buildForm(FormBuilder $builder, array $options): void
    {
        $this->addContentFields($builder);
        $this->addSettingsFields($builder);
        $this->whole($builder, 'stock', 'store_product.form.stock', 0, 100000, 'store_product.form.stock_help');
    }
}
