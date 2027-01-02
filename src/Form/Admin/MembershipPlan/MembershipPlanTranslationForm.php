<?php

declare(strict_types=1);

namespace App\Form\Admin\MembershipPlan;

use App\Form\Admin\AbstractAdminForm;
use NeoPHP\Component\Form\Model\FormBuilder;

class MembershipPlanTranslationForm extends AbstractAdminForm
{
    use MembershipPlanContentFields;

    public function buildForm(FormBuilder $builder, array $options): void
    {
        $this->addContentFields($builder);
    }
}
