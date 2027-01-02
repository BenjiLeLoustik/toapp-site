<?php

declare(strict_types=1);

namespace App\Form\Admin\MembershipPlan;

use App\Form\Admin\AbstractAdminForm;
use NeoPHP\Component\Form\Model\FormBuilder;

class MembershipPlanEditForm extends AbstractAdminForm
{
    use MembershipPlanSettingsFields;

    public function configureOptions(): array
    {
        return ['standard' => false] + parent::configureOptions();
    }

    public function buildForm(FormBuilder $builder, array $options): void
    {
        $this->addSettingsFields($builder, $options['standard']);
    }
}
