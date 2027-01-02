<?php

declare(strict_types=1);

namespace App\Form\Admin\MembershipPlan;

use App\Form\Admin\AbstractAdminForm;
use App\Form\Admin\Category\CategoryContentFields;
use NeoPHP\Component\Form\Model\FormBuilder;

class MembershipPlanCreateForm extends AbstractAdminForm
{
    use CategoryContentFields;
    use MembershipPlanSettingsFields;

    public function buildForm(FormBuilder $builder, array $options): void
    {
        $this->addContentFields($builder);
        $this->addSettingsFields($builder, false);
    }
}
