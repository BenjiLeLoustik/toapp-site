<?php

declare(strict_types=1);

namespace App\Form;

use NeoPHP\Component\Form\Contract\AbstractForm;
use NeoPHP\Component\Form\Model\FormBuilder;
use NeoPHP\Component\Form\Type\HiddenType;

class NewsletterLocalityForm extends AbstractForm
{
    public function buildForm(FormBuilder $builder, array $options): void
    {
        $builder->add('locality', HiddenType::class, [
            'label' => 'newsletter.city.label',
            'required' => false,
        ]);
    }

    public function configureOptions(): array
    {
        return [
            'csrf_token_id' => 'newsletter_locality',
            'label' => false,
        ];
    }
}
