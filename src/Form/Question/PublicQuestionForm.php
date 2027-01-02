<?php

declare(strict_types=1);

namespace App\Form\Question;

use NeoPHP\Component\Form\Contract\AbstractForm;
use NeoPHP\Component\Form\Model\FormBuilder;
use NeoPHP\Component\Form\Type\TextareaType;
use NeoPHP\Component\Form\Type\TextType;
use NeoPHP\Component\Validator\Constraint\Length;
use NeoPHP\Component\Validator\Constraint\NotBlank;

class PublicQuestionForm extends AbstractForm
{
    private const QUESTION_MAX_LENGTH = 200;

    private const ANSWER_MAX_LENGTH = 2000;

    public function buildForm(FormBuilder $builder, array $options): void
    {
        $builder
            ->add('question', TextType::class, [
                'label' => 'question.fields.question',
                'attr' => ['maxlength' => self::QUESTION_MAX_LENGTH, 'autocomplete' => 'off'],
                'constraints' => [
                    new NotBlank('question.question_blank'),
                    new Length(max: self::QUESTION_MAX_LENGTH, maxMessage: 'question.question_long'),
                ],
            ])
            ->add('answer', TextareaType::class, [
                'label' => 'question.fields.answer',
                'attr' => ['maxlength' => self::ANSWER_MAX_LENGTH, 'rows' => 3],
                'constraints' => [
                    new NotBlank('question.answer_blank'),
                    new Length(max: self::ANSWER_MAX_LENGTH, maxMessage: 'question.answer_long'),
                ],
            ]);
    }
}
