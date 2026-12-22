<?php

declare(strict_types=1);

namespace App\Form\Admin\Shop;

use App\Form\Admin\AbstractAdminForm;
use NeoPHP\Component\Form\Model\FormBuilder;

class ShopSettingsTranslationForm extends AbstractAdminForm
{
    public function buildForm(FormBuilder $builder, array $options): void
    {
        $this->text($builder, 'shopTitle', 100, false, ['help' => 'fields.shop_default_help']);
        $this->textarea($builder, 'shopLead', 250, 2, false, ['help' => 'fields.shop_default_help']);
        $this->textarea($builder, 'shopNotice', 300, 3, false, ['help' => 'fields.shopNotice_help']);
        $this->textarea($builder, 'shopClosedMessage', 300, 3, false, ['help' => 'fields.shopClosedMessage_help']);
    }
}
