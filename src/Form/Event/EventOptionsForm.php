<?php

declare(strict_types=1);

namespace App\Form\Event;

use App\Event\Enum\EventStatus;
use App\Provider\ProviderManager;
use NeoPHP\Component\Form\Contract\AbstractForm;
use NeoPHP\Component\Form\Model\FormBuilder;
use NeoPHP\Component\Form\Type\CheckboxType;
use NeoPHP\Component\Form\Type\ChoiceType;
use NeoPHP\Component\Form\Type\CollectionType;
use NeoPHP\Component\Validator\Constraint\NotBlank;

class EventOptionsForm extends AbstractForm
{
    public function __construct(
        private ProviderManager $providers,
    ) {
    }

    public function buildForm(FormBuilder $builder, array $options): void
    {
        $statuses = [];

        foreach ([EventStatus::Draft, EventStatus::Published] as $status) {
            $statuses['event.create.status.' . $status->value . '.label'] = $status->value;
        }

        $builder
            ->add('options', CollectionType::class, [
                'label' => false,
                'entry_type' => EventOptionForm::class,
                'allow_add' => true,
                'allow_delete' => true,
                'required' => false,
            ])
            ->add('needs', ChoiceType::class, [
                'label' => 'event.create.fields.needs',
                'help' => 'event.create.fields.needs_help',
                'choices' => $this->providers->categoryChoices(),
                'multiple' => true,
                'expanded' => true,
                'required' => false,
                'translation_domain' => false,
            ])
            ->add('memories', CheckboxType::class, [
                'label' => 'event.create.fields.memories',
                'help' => 'event.create.fields.memories_help',
                'required' => false,
            ])
            ->add('status', ChoiceType::class, [
                'label' => 'event.create.fields.status',
                'choices' => $statuses,
                'expanded' => true,
                'constraints' => [
                    new NotBlank('event_create.status.blank'),
                ],
            ]);
    }

    public function configureOptions(): array
    {
        return [
            'csrf_token_id' => 'event_create_options',
        ];
    }
}