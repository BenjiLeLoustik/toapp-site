<?php

declare(strict_types=1);

namespace App\Form\Establishment;

use App\Establishment\Enum\EstablishmentRole;
use App\Establishment\EstablishmentProofStorage;
use NeoPHP\Component\Form\Contract\AbstractForm;
use NeoPHP\Component\Form\Model\FormBuilder;
use NeoPHP\Component\Form\Type\CheckboxType;
use NeoPHP\Component\Form\Type\ChoiceType;
use NeoPHP\Component\Form\Type\FileType;
use NeoPHP\Component\Form\Type\TextType;
use NeoPHP\Component\Validator\Constraint\File;
use NeoPHP\Component\Validator\Constraint\IsTrue;
use NeoPHP\Component\Validator\Constraint\Length;
use NeoPHP\Component\Validator\Constraint\NotBlank;
use NeoPHP\Component\Validator\Constraint\NotNull;
use NeoPHP\Component\Validator\Constraint\Regex;
use NeoPHP\Package\Translation\TranslationManagerInterface;

class EstablishmentLegalForm extends AbstractForm
{
    public const LEGAL_NAME_MAX_LENGTH = 150;

    public const VAT_MAX_LENGTH = 20;

    private const SIRET_PATTERN = '/^\s*(?:\d\s*){14}$/';

    private const VAT_PATTERN = '/^[A-Za-z]{2}[0-9A-Za-z\s]{2,18}$/';

    public function __construct(
        protected TranslationManagerInterface $translator,
    ) {
    }

    public function buildForm(FormBuilder $builder, array $options): void
    {
        $this->addLegalFields($builder);
    }

    protected function addLegalFields(FormBuilder $builder): void
    {
        $roles = [];

        foreach (EstablishmentRole::cases() as $role) {
            $roles[$role->label()] = $role->value;
        }

        $builder
            ->add('legalName', TextType::class, [
                'label' => 'establishment.fields.legal_name',
                'help' => 'establishment.fields.legal_name_help',
                'attr' => [
                    'maxlength' => self::LEGAL_NAME_MAX_LENGTH,
                    'autocomplete' => 'organization',
                ],
                'constraints' => [
                    new NotBlank('establishment.legal_name.blank'),
                    new Length(max: self::LEGAL_NAME_MAX_LENGTH, maxMessage: 'establishment.text.too_long'),
                ],
            ])
            ->add('siret', TextType::class, [
                'label' => 'establishment.fields.siret',
                'help' => 'establishment.fields.siret_help',
                'attr' => [
                    'inputmode' => 'numeric',
                    'maxlength' => 20,
                    'placeholder' => '123 456 789 00012',
                ],
                'constraints' => [
                    new NotBlank('establishment.siret.blank'),
                    new Regex(self::SIRET_PATTERN, message: 'establishment.siret.invalid'),
                ],
            ])
            ->add('vatNumber', TextType::class, [
                'label' => 'establishment.fields.vat',
                'required' => false,
                'attr' => [
                    'maxlength' => self::VAT_MAX_LENGTH,
                    'placeholder' => 'FR12345678901',
                ],
                'constraints' => [
                    new Regex(self::VAT_PATTERN, message: 'establishment.vat.invalid'),
                ],
            ])
            ->add('requesterRole', ChoiceType::class, [
                'label' => 'establishment.fields.role',
                'choices' => $roles,
                'expanded' => true,
                'constraints' => [
                    new NotBlank('establishment.role.blank'),
                ],
            ])
            ->add('proof', FileType::class, [
                'label' => 'establishment.fields.proof',
                'help' => 'establishment.fields.proof_help',
                'mapped' => false,
                'attr' => [
                    'accept' => implode(',', array_keys(EstablishmentProofStorage::MIME_TYPES)),
                ],
                'constraints' => [
                    new NotNull('establishment.proof.blank'),
                    new File(
                        maxSize: EstablishmentProofStorage::MAX_SIZE,
                        mimeTypes: array_keys(EstablishmentProofStorage::MIME_TYPES),
                        maxSizeMessage: 'establishment.proof.too_large',
                        mimeTypesMessage: 'establishment.proof.invalid',
                    ),
                ],
            ])
            ->add('certify', CheckboxType::class, [
                'label' => 'establishment.fields.certify',
                'constraints' => [
                    new IsTrue('establishment.certify.required'),
                ],
            ]);
    }

    public function configureOptions(): array
    {
        return [
            'csrf_token_id' => 'establishment_legal',
        ];
    }
}
