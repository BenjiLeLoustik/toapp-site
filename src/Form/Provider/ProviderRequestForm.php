<?php

declare(strict_types=1);

namespace App\Form\Provider;

use App\Form\Establishment\EstablishmentLegalForm;
use App\Service\FormatContext;
use NeoPHP\Component\Form\Model\FormBuilder;
use NeoPHP\Package\Translation\TranslationManagerInterface;

class ProviderRequestForm extends EstablishmentLegalForm
{
    public function __construct(
        TranslationManagerInterface $translator,
        private FormatContext $format,
    ) {
        parent::__construct($translator);
    }

    public function buildForm(FormBuilder $builder, array $options): void
    {
        ProviderPresentationForm::addIdentityFields($builder, $this->translator, $options['categories']);
        ProviderZoneForm::addZoneFields($builder, $this->format->distanceUnit(), false);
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
