<?php

declare(strict_types=1);

namespace App\Form\Question;

use NeoPHP\Component\Form\Contract\AbstractForm;
use NeoPHP\Component\Form\Model\FormBuilder;
use NeoPHP\Component\Form\Type\CollectionType;
use NeoPHP\Component\Validator\Constraint\Count;

class PublicQuestionsForm extends AbstractForm
{
    public const MAX_ITEMS = 20;

    public function buildForm(FormBuilder $builder, array $options): void
    {
        $builder->add('questions', CollectionType::class, [
            'label' => false,
            'entry_type' => PublicQuestionForm::class,
            'allow_add' => true,
            'allow_delete' => true,
            'required' => false,
            'constraints' => [
                new Count(max: self::MAX_ITEMS, maxMessage: 'question.too_many'),
            ],
        ]);
    }

    public function configureOptions(): array
    {
        return [
            'csrf_token_id' => 'public_questions',
        ];
    }
}
