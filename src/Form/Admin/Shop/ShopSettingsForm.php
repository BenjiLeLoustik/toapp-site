<?php

declare(strict_types=1);

namespace App\Form\Admin\Shop;

use App\Form\Admin\AbstractAdminForm;
use NeoPHP\Component\Form\Model\FormBuilder;

class ShopSettingsForm extends AbstractAdminForm
{
    public function buildForm(FormBuilder $builder, array $options): void
    {
        $this->checkbox($builder, 'shopOpen', 'fields.shopOpen_help');
    }
}
