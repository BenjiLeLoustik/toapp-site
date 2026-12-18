<?php

declare(strict_types=1);

namespace App\Form\Admin\City;

use App\Form\Admin\AbstractAdminForm;
use App\Service\FormatContext;
use App\Website\WebsiteContext;
use NeoPHP\Component\Form\Model\FormBuilder;
use NeoPHP\Component\Form\Type\HiddenType;
use NeoPHP\Component\Validator\Constraint\NotBlank;

class CityCreateForm extends AbstractAdminForm
{
    public function __construct(
        private WebsiteContext $website,
        private FormatContext $format,
    ) {
    }

    public function buildForm(FormBuilder $builder, array $options): void
    {
        $locale = $this->format->locale();
        $countries = [];

        foreach ($this->website->countries() as $country) {
            $countries[$country->getName($locale)] = $country->getCode();
        }

        $this->choice($builder, 'countryCode', $countries);
        $builder->add('locality', HiddenType::class, [
            'label' => 'fields.locality',
            'error_bubbling' => false,
            'constraints' => [
                new NotBlank('event_create.city.blank'),
            ],
        ]);
        $this->checkbox($builder, 'featured', 'fields.featured_help');
        $this->image($builder);
    }
}
