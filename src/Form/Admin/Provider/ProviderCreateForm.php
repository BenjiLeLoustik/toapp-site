<?php

declare(strict_types=1);

namespace App\Form\Admin\Provider;

use App\Entity\Provider;
use App\Form\Admin\AbstractAdminForm;
use App\Provider\ProviderManager;
use App\Service\FormatContext;
use NeoPHP\Component\Form\Model\FormBuilder;
use NeoPHP\Component\Form\Type\ChoiceType;
use NeoPHP\Component\Form\Type\EmailType;
use NeoPHP\Component\Form\Type\HiddenType;
use NeoPHP\Component\Form\Type\IntegerType;
use NeoPHP\Component\Validator\Constraint\Count;
use NeoPHP\Component\Validator\Constraint\Email;
use NeoPHP\Component\Validator\Constraint\NotBlank;
use NeoPHP\Component\Validator\Constraint\Range;
use NeoPHP\Package\Translation\TranslationManagerInterface;

class ProviderCreateForm extends AbstractAdminForm
{
    public function __construct(
        private TranslationManagerInterface $translator,
        private FormatContext $format,
    ) {
    }

    public function buildForm(FormBuilder $builder, array $options): void
    {
        $this->checkbox($builder, 'internal', 'provider.create.internal_help');
        $this->text($builder, 'name', 150);
        $builder->add('categories', ChoiceType::class, [
            'label' => $this->translator->translate('fields.provider_categories', [], 'admin_messages'),
            'choices' => $options['categories'],
            'multiple' => true,
            'translation_domain' => false,
            'constraints' => [
                new Count(min: 1, max: ProviderManager::MAX_CATEGORIES, minMessage: 'provider.categories.blank', maxMessage: 'provider.categories.too_many'),
            ],
        ]);

        $this->text($builder, 'firstName', 100);
        $this->text($builder, 'lastName', 100);
        $builder->add('email', EmailType::class, [
            'label' => 'fields.email',
            'attr' => ['maxlength' => 180],
            'constraints' => [
                new NotBlank('register.email.blank'),
                new Email('register.email.invalid'),
            ],
        ]);

        $builder
            ->add('locality', HiddenType::class, [
                'label' => 'fields.city',
                'error_bubbling' => false,
                'constraints' => [new NotBlank('admin.blank')],
            ]);
        $this->text($builder, 'postalCode', 12);
        $this->text($builder, 'address', 150);

        $unit = $this->format->distanceUnit();
        $limits = [
            'radius' => [(int) round($unit->fromKilometers((float) Provider::MAX_RADIUS)), 'provider.radius.range', 'radius_help_' . $unit->value],
            'capacity' => [Provider::MAX_CAPACITY, 'provider.capacity.range', 'capacity_help'],
        ];

        foreach ($limits as $name => [$max, $message, $help]) {
            $builder->add($name, IntegerType::class, [
                'label' => 'fields.provider_' . $name,
                'help' => 'provider.create.' . $help,
                'attr' => ['min' => 1, 'max' => $max],
                'constraints' => [
                    new NotBlank('admin.blank'),
                    new Range(min: 1, max: $max, notInRangeMessage: $message),
                ],
            ]);
        }

        $this->checkbox($builder, 'invite', 'provider.create.invite_help');
    }

    public function configureOptions(): array
    {
        return [
            ...parent::configureOptions(),
            'categories' => [],
        ];
    }
}
