<?php

declare(strict_types=1);

namespace App\Form\Admin\User;

use App\Form\Admin\AbstractAdminForm;
use App\User\UserLocation;
use NeoPHP\Component\Form\Model\FormBuilder;
use NeoPHP\Component\Form\Type\HiddenType;

class UserEditForm extends AbstractAdminForm
{
    use UserIdentityFields;

    public function __construct(
        private UserLocation $location,
    ) {
    }

    public function buildForm(FormBuilder $builder, array $options): void
    {
        $this->addIdentityFields($builder);
        $this->choice($builder, 'countryCode', $this->location->countries(), 'fields.countryCode_none');
        $builder->add('locality', HiddenType::class, [
            'label' => 'fields.locality',
            'required' => false,
        ]);
        $this->textarea($builder, 'bio', 600, 4, false);
        $this->addRoleField($builder, $options['roles']);
    }
}
