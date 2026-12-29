<?php

declare(strict_types=1);

namespace App\Form\Admin\Icon;

use App\Form\Admin\AbstractAdminForm;
use NeoPHP\Component\Form\Model\FormBuilder;

class IconEditForm extends AbstractAdminForm
{
    use IconFields;

    public function buildForm(FormBuilder $builder, array $options): void
    {
        $this->addIconFields($builder);
    }
}
