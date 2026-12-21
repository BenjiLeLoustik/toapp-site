<?php

declare(strict_types=1);

namespace App\Provider\Review;

use App\Entity\Provider;
use App\Entity\ProviderReview;
use App\Entity\ServiceRequest;
use App\Entity\User;
use App\Form\Establishment\EstablishmentReviewForm;
use App\Notification\NotificationManager;
use App\Repository\ProviderReviewRepository;
use App\Shared\Exception\BadRequestException;
use App\Shared\Exception\NotFoundException;

class ProviderReviewManager
{
    public const PREVIEW_LIMIT = 6;

    public function __construct(
        private ProviderReviewRepository $reviews,
        private NotificationManager $notifications,
    ) {
    }

    public function overview(Provider $provider, ?User $user, bool $all): array
    {
        $summary = $this->reviews->summary($provider);

        return [
            'summary' => $summary,
            'items' => $this->reviews->findForProvider($provider, $all ? null : self::PREVIEW_LIMIT),
            'canReply' => $provider->isOwnedBy($user),
            'hasMore' => !$all && $summary['total'] > self::PREVIEW_LIMIT,
        ];
    }

    public function save(ServiceRequest $request, User $author, int $rating, ?string $comment): void
    {
        if (!$request->isOrganizedBy($author) || !$request->isReviewable()) {
            throw new BadRequestException('provider_review.forbidden');
        }

        if ($rating < ProviderReview::MIN_RATING || $rating > ProviderReview::MAX_RATING) {
            throw new BadRequestException('profile.invalid_rating');
        }

        $existing = $this->reviews->findOneByRequest($request);
        $review = $existing ?? (new ProviderReview())->setRequest($request);
        $this->reviews->save($review->setRating($rating)->setComment($comment), true);

        if ($existing === null) {
            $this->notifications->providerReviewReceived($review);
        }
    }

    public function reply(Provider $provider, User $user, int $id, string $reply): void
    {
        if (!$provider->isOwnedBy($user)) {
            throw new BadRequestException('establishment_review.reply_forbidden');
        }

        if (mb_strlen($reply) > EstablishmentReviewForm::COMMENT_MAX_LENGTH) {
            throw new BadRequestException('establishment_review.reply_too_long');
        }

        $review = $this->reviews->findOneBy(['id' => $id, 'provider' => $provider])
            ?? throw new NotFoundException('establishment_review.not_found');
        $first = $review->getReply() === null;
        $this->reviews->save($review->setReply($reply), true);

        if ($first && $review->getReply() !== null) {
            $this->notifications->providerReviewReplied($review);
        }
    }

    public function delete(int $id): ProviderReview
    {
        $review = $this->reviews->find($id) ?? throw new NotFoundException('establishment_review.not_found');
        $this->reviews->delete($review, true);

        return $review;
    }
}
