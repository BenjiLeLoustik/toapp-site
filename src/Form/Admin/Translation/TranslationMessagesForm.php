<?php

declare(strict_types=1);

namespace App\Form\Admin\Translation;

use App\Form\Admin\AbstractAdminForm;
use NeoPHP\Component\Form\Model\FormBuilder;
use NeoPHP\Component\Form\Type\TextareaType;
use NeoPHP\Component\Validator\Constraint\Length;

class TranslationMessagesForm extends AbstractAdminForm
{
    private const MAX_LENGTH = 5000;

    private const ROWS = 2;

    public static function field(string $key): string
    {
        return 'm' . substr(hash('xxh128', $key), 0, 16);
    }

    public function buildForm(FormBuilder $builder, array $options): void
    {
        foreach ($options['messages'] as $key => $message) {
            $builder->add(self::field((string) $key), TextareaType::class, [
                'label' => false,
                'required' => false,
                'translation_domain' => false,
                'attr' => [
                    'rows' => self::ROWS,
                    'maxlength' => self::MAX_LENGTH,
                ],
                'constraints' => [
                    new Length(max: self::MAX_LENGTH, maxMessage: 'admin.too_long'),
                ],
            ]);
        }
    }

    public function configureOptions(): array
    {
        return [
            ...parent::configureOptions(),
            'messages' => [],
        ];
    }
}
