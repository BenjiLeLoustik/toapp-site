<?php

declare(strict_types=1);

namespace App\Form\Admin\MembershipPlan;

use NeoPHP\Component\Form\Model\FormBuilder;

trait MembershipPlanContentFields
{
    protected function addContentFields(FormBuilder $builder): void
    {
        $this->text($builder, 'name', 100);
        $this->textarea($builder, 'description', 255, 3, false);
        $this->textarea($builder, 'advantages', 1000, 4, false, [
            'label' => 'plan.form.advantages',
            'help' => 'plan.form.advantages_help',
        ]);
    }
}
