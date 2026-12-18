<?php

declare(strict_types=1);

namespace App\Form\Review;

use App\Entity\UserVote;
use NeoPHP\Component\Form\Contract\AbstractForm;
use NeoPHP\Component\Form\Model\FormBuilder;
use NeoPHP\Component\Form\Type\ChoiceType;
use NeoPHP\Component\Form\Type\TextareaType;
use NeoPHP\Component\Validator\Constraint\Length;
use NeoPHP\Component\Validator\Constraint\NotBlank;

class ReviewForm extends AbstractForm
{
    public const COMMENT_MAX_LENGTH = 300;

    public function buildForm(FormBuilder $builder, array $options): void
    {
        $ratings = [];

        foreach (range(UserVote::MIN_RATING, UserVote::MAX_RATING) as $rating) {
            $ratings['review.ratings.' . $rating] = (string) $rating;
        }

        $builder
            ->add('rating', ChoiceType::class, [
                'label' => 'review.form.rating',
                'choices' => $ratings,
                'expanded' => true,
                'constraints' => [
                    new NotBlank('profile.rating.blank'),
                ],
            ])
            ->add('comment', TextareaType::class, [
                'label' => 'review.form.comment',
                'required' => false,
                'attr' => [
                    'rows' => 4,
                    'maxlength' => self::COMMENT_MAX_LENGTH,
                ],
                'constraints' => [
                    new Length(max: self::COMMENT_MAX_LENGTH, maxMessage: 'profile.comment.too_long'),
                ],
            ]);
    }

    public function configureOptions(): array
    {
        return [
            'csrf_token_id' => 'event_review',
        ];
    }
}
