<?php

declare(strict_types=1);

namespace App\Form\Admin\City;

use App\Form\Admin\AbstractAdminForm;
use NeoPHP\Component\Form\Model\FormBuilder;

class CityEditForm extends AbstractAdminForm
{
    public function buildForm(FormBuilder $builder, array $options): void
    {
        $this->checkbox($builder, 'featured', 'fields.featured_help');
        $this->image($builder);
        $this->checkbox($builder, 'removeImage');
    }
}
