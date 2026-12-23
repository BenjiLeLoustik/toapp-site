<?php

declare(strict_types=1);

namespace App\Form\Admin\Shop;

use App\Form\Admin\AbstractAdminForm;
use App\Payment\Enum\PaymentMode;
use NeoPHP\Component\Form\Model\FormBuilder;
use NeoPHP\Component\Form\Type\ChoiceType;
use NeoPHP\Component\Validator\Constraint\NotBlank;

class ShopSettingsForm extends AbstractAdminForm
{
    public function buildForm(FormBuilder $builder, array $options): void
    {
        $modes = [];

        foreach (PaymentMode::cases() as $mode) {
            $modes['shop.payment.modes.' . $mode->value] = $mode->value;
        }

        $this->checkbox($builder, 'shopOpen', 'fields.shopOpen_help');
        $builder->add('paymentMode', ChoiceType::class, [
            'label' => 'fields.paymentMode',
            'choices' => $modes,
            'expanded' => true,
            'constraints' => [new NotBlank('admin.blank')],
        ]);
    }
}
