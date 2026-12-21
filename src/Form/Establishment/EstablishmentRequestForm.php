<?php

declare(strict_types=1);

namespace App\Form\Establishment;

use App\Repository\EstablishmentTypeRepository;
use NeoPHP\Component\Form\Model\FormBuilder;
use NeoPHP\Package\Translation\TranslationManagerInterface;

class EstablishmentRequestForm extends EstablishmentLegalForm
{
    public function __construct(
        TranslationManagerInterface $translator,
        private EstablishmentTypeRepository $types,
    ) {
        parent::__construct($translator);
    }

    public function buildForm(FormBuilder $builder, array $options): void
    {
        EstablishmentPresentationForm::addIdentityFields($builder, $this->translator, EstablishmentPresentationForm::typeChoices($this->types));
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
