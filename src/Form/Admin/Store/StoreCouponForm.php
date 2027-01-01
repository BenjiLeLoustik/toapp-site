<?php

declare(strict_types=1);

namespace App\Form\Admin\Store;

use App\Entity\StoreCoupon;
use App\Form\Admin\AbstractAdminForm;
use App\Store\Coupon\Enum\StoreCouponType;
use App\Store\Coupon\StoreCouponManager;
use NeoPHP\Component\Form\Model\FormBuilder;
use NeoPHP\Component\Form\Type\CheckboxType;
use NeoPHP\Component\Form\Type\ChoiceType;
use NeoPHP\Component\Validator\Constraint\NotBlank;
use NeoPHP\Component\Validator\Constraint\Regex;
use NeoPHP\Package\Translation\TranslationManagerInterface;

class StoreCouponForm extends AbstractAdminForm
{
    use StoreFields;

    private const USES_MAX = 100000;

    public function __construct(
        private StoreCouponManager $coupons,
        private TranslationManagerInterface $translator,
    ) {
    }

    public function buildForm(FormBuilder $builder, array $options): void
    {
        $targets = $this->coupons->targets();
        $types = [];

        foreach (StoreCouponType::cases() as $type) {
            $types['store_coupon.types.' . $type->value] = $type->value;
        }

        $this->text($builder, 'code', StoreCoupon::CODE_LENGTH, options: [
            'label' => 'store_coupon.form.code',
            'help' => 'store_coupon.form.code_help',
            'attr' => ['autocomplete' => 'off', 'autocapitalize' => 'characters', 'spellcheck' => 'false'],
            'constraints' => [new Regex('/^[A-Za-z0-9-]{3,30}$/D', message: 'admin.coupon_code')],
        ]);
        $builder->add('type', ChoiceType::class, [
            'label' => 'store_coupon.form.type',
            'choices' => $types,
            'constraints' => [new NotBlank('admin.blank')],
        ]);
        $this->discountValue($builder, 'store_coupon.form.discountValue', 'store_coupon.form.discountValue_help');
        $builder->add('scope', ChoiceType::class, [
            'label' => 'store_coupon.form.scope',
            'choices' => [
                'store_coupon.scopes.all' => StoreCouponManager::ALL,
                'store_coupon.scopes.selection' => StoreCouponManager::SELECTION,
            ],
            'constraints' => [new NotBlank('admin.blank')],
        ]);
        $builder->add('targets', ChoiceType::class, [
            'label' => $this->translator->translate('store_coupon.form.targets', [], 'admin_messages'),
            'choices' => array_keys($targets),
            'choice_label' => static fn (string $target): string => $targets[$target],
            'multiple' => true,
            'required' => false,
            'translation_domain' => false,
        ]);
        $this->amount($builder, 'minimumAmount', 'store_coupon.form.minimumAmount', 'store_coupon.form.minimumAmount_help', false);
        $this->day($builder, 'startsAt', 'store_coupon.form.startsAt', 'store_coupon.form.startsAt_help');
        $this->day($builder, 'expiresAt', 'store_coupon.form.expiresAt', 'store_coupon.form.expiresAt_help');
        $this->whole($builder, 'maxUses', 'store_coupon.form.maxUses', 1, self::USES_MAX, 'store_coupon.form.maxUses_help');
        $this->whole($builder, 'maxPerUser', 'store_coupon.form.maxPerUser', 1, self::USES_MAX, 'store_coupon.form.maxPerUser_help');

        foreach (['combinable', 'enabled'] as $name) {
            $builder->add($name, CheckboxType::class, [
                'label' => 'store_coupon.form.' . $name,
                'help' => 'store_coupon.form.' . $name . '_help',
                'required' => false,
            ]);
        }
    }
}
