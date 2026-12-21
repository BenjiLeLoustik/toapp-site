<?php

declare(strict_types=1);

namespace App\Form\Provider;

use App\Form\Establishment\EstablishmentLegalForm;
use NeoPHP\Component\Form\Model\FormBuilder;

class ProviderRequestForm extends EstablishmentLegalForm
{
    public function buildForm(FormBuilder $builder, array $options): void
    {
        ProviderPresentationForm::addIdentityFields($builder, $this->translator, $options['categories']);
        ProviderZoneForm::addZoneFields($builder, false);
        $this->addLegalFields($builder);
    }

    public function configureOptions(): array
    {
        return [
            'csrf_token_id' => 'provider_request',
            'categories' => [],
        ];
    }
}
