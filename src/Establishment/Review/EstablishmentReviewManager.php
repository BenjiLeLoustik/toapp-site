<?php

declare(strict_types=1);

namespace App\Establishment\Review;

use App\Entity\Establishment;
use App\Entity\EstablishmentReview;
use App\Entity\User;
use App\Notification\NotificationManager;
use App\Repository\EstablishmentReviewRepository;
use App\Shared\Exception\BadRequestException;
use App\Shared\Exception\NotFoundException;

class EstablishmentReviewManager
{
    public const PREVIEW_LIMIT = 6;

    public function __construct(
        private EstablishmentReviewRepository $reviews,
        private NotificationManager $notifications,
    ) {
    }

    public function canReview(Establishment $establishment, ?User $user): bool
    {
        return $user !== null && !$user->isBlocked() && $establishment->isApproved() && !$establishment->isOwnedBy($user);
    }

    public function overview(Establishment $establishment, ?User $user, bool $all): array
    {
        $summary = $this->reviews->summary($establishment);

        return [
            'summary' => $summary,
            'items' => $this->reviews->findForEstablishment($establishment, $all ? null : self::PREVIEW_LIMIT),
            'mine' => $user === null ? null : $this->reviews->findOneByAuthor($establishment, $user),
            'canReview' => $this->canReview($establishment, $user),
            'canReply' => $establishment->isOwnedBy($user),
            'hasMore' => !$all && $summary['total'] > self::PREVIEW_LIMIT,
        ];
    }

    public function find(Establishment $establishment, int $id): EstablishmentReview
    {
        return $this->reviews->findOneBy(['id' => $id, 'establishment' => $establishment])
            ?? throw new NotFoundException('establishment_review.not_found');
    }

    public function save(Establishment $establishment, User $author, int $rating, ?string $comment): void
    {
        if (!$this->canReview($establishment, $author)) {
            throw new BadRequestException('establishment_review.forbidden');
        }

        if ($rating < EstablishmentReview::MIN_RATING || $rating > EstablishmentReview::MAX_RATING) {
            throw new BadRequestException('profile.invalid_rating');
        }

        $existing = $this->reviews->findOneByAuthor($establishment, $author);
        $review = $existing ?? (new EstablishmentReview())
            ->setEstablishment($establishment)
            ->setAuthor($author);

        $this->reviews->save($review->setRating($rating)->setComment($comment), true);

        if ($existing === null) {
            $this->notifications->establishmentReviewReceived($review);
        }
    }

    public function remove(Establishment $establishment, User $author): void
    {
        $this->reviews->delete(
            $this->reviews->findOneByAuthor($establishment, $author) ?? throw new NotFoundException('establishment_review.not_found'),
            true,
        );
    }

    public function reply(Establishment $establishment, User $user, int $id, ?string $reply): void
    {
        if (!$establishment->isOwnedBy($user)) {
            throw new BadRequestException('establishment_review.reply_forbidden');
        }

        $review = $this->find($establishment, $id);
        $first = $review->getReply() === null;
        $this->reviews->save($review->setReply($reply), true);

        if ($first && $review->getReply() !== null) {
            $this->notifications->establishmentReviewReplied($review);
        }
    }

    public function delete(int $id): EstablishmentReview
    {
        $review = $this->reviews->find($id) ?? throw new NotFoundException('establishment_review.not_found');
        $this->reviews->delete($review, true);

        return $review;
    }
}
