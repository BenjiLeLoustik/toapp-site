<?php

declare(strict_types=1);

namespace App\Form\Admin\Country;

use App\Country\CountryManager;
use App\Form\Admin\AbstractAdminForm;
use NeoPHP\Component\Form\Model\FormBuilder;

class CountryCreateForm extends AbstractAdminForm
{
    public function __construct(
        private CountryManager $countries,
    ) {
    }

    public function buildForm(FormBuilder $builder, array $options): void
    {
        $this->choice($builder, 'code', $this->countries->available());
        $this->checkbox($builder, 'enabled');
    }
}
