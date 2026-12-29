<?php

declare(strict_types=1);

namespace App\Form\Admin\Icon;

use App\Form\Admin\AbstractAdminForm;
use App\Icon\Enum\IconPack;
use NeoPHP\Component\Form\Model\FormBuilder;

class IconCreateForm extends AbstractAdminForm
{
    use IconFields;

    public function buildForm(FormBuilder $builder, array $options): void
    {
        $choices = [];

        foreach (IconPack::stored() as $pack) {
            $choices['website_icon.packs.' . $pack->value] = $pack->value;
        }

        $this->choice($builder, 'pack', $choices);
        $this->addIconFields($builder);
    }
}
