<?php

declare(strict_types=1);

namespace App\Form\Establishment;

use NeoPHP\Component\Form\Model\FormBuilder;

class EstablishmentRequestForm extends EstablishmentLegalForm
{
    public function buildForm(FormBuilder $builder, array $options): void
    {
        EstablishmentPresentationForm::addIdentityFields($builder);
        EstablishmentContactForm::addAddressFields($builder);
        $this->addLegalFields($builder);
    }

    public function configureOptions(): array
    {
        return [
            'csrf_token_id' => 'establishment_request',
        ];
    }
}
