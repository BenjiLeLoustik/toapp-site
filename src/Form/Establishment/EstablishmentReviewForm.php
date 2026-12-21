<?php

declare(strict_types=1);

namespace App\Form\Establishment;

use App\Entity\EstablishmentReview;
use NeoPHP\Component\Form\Contract\AbstractForm;
use NeoPHP\Component\Form\Model\FormBuilder;
use NeoPHP\Component\Form\Type\ChoiceType;
use NeoPHP\Component\Form\Type\TextareaType;
use NeoPHP\Component\Validator\Constraint\Length;
use NeoPHP\Component\Validator\Constraint\NotBlank;
use NeoPHP\Package\Translation\TranslationManagerInterface;

class EstablishmentReviewForm extends AbstractForm
{
    public const COMMENT_MAX_LENGTH = 1000;

    public function __construct(
        protected TranslationManagerInterface $translator,
    ) {
    }

    public function buildForm(FormBuilder $builder, array $options): void
    {
        $ratings = [];

        foreach (range(EstablishmentReview::MIN_RATING, EstablishmentReview::MAX_RATING) as $rating) {
            $ratings['review.ratings.' . $rating] = (string) $rating;
        }

        $builder
            ->add('rating', ChoiceType::class, [
                'label' => 'establishment.reviews.form.rating',
                'choices' => $ratings,
                'expanded' => true,
                'constraints' => [
                    new NotBlank('profile.rating.blank'),
                ],
            ])
            ->add('comment', TextareaType::class, [
                'label' => 'establishment.reviews.form.comment',
                'required' => false,
                'attr' => [
                    'rows' => 4,
                    'maxlength' => self::COMMENT_MAX_LENGTH,
                    'placeholder' => $this->translator->translate('establishment.reviews.form.comment_placeholder'),
                ],
                'constraints' => [
                    new Length(max: self::COMMENT_MAX_LENGTH, maxMessage: 'establishment.review.too_long'),
                ],
            ]);
    }

    public function configureOptions(): array
    {
        return [
            'csrf_token_id' => 'establishment_review',
        ];
    }
}
