<?php

declare(strict_types=1);

namespace App\Review;

use App\Entity\Event;
use App\Entity\User;
use App\Entity\UserVote;
use App\Notification\NotificationManager;
use App\Profile\Enum\UserVoteType;
use App\Repository\EventAttendanceRepository;
use App\Repository\EventRepository;
use App\Repository\UserRepository;
use App\Repository\UserVoteRepository;
use App\Shared\Exception\BadRequestException;
use App\Shared\Exception\NotFoundException;
use DateTimeImmutable;

class ReviewManager
{
    private const PENDING_PERIOD = '-60 days';

    public function __construct(
        private EventRepository $events,
        private EventAttendanceRepository $attendance,
        private UserRepository $users,
        private UserVoteRepository $votes,
        private NotificationManager $notifications,
    ) {
    }

    public function find(string $slug, User $user): Event
    {
        $event = $this->events->findOneBySlug($slug);

        if ($event === null || !$this->canReview($event, $user)) {
            throw new NotFoundException('event.not_found');
        }

        return $event;
    }

    public function canReview(Event $event, User $user): bool
    {
        return $event->isPublished()
            && !$event->isDeleted()
            && $event->isPast()
            && ($event->isOrganizedBy($user) || in_array($user->getId(), $this->attendance->findAttendeeIds($event), true));
    }

    public function overview(Event $event, User $user): array
    {
        $reviews = [];

        foreach ($this->votes->findBy(['author' => $user, 'event' => $event, 'type' => UserVoteType::Trust]) as $review) {
            $reviews[$review->getTarget()->getId()] = $review;
        }

        return [
            'organizer' => $this->organizer($event, $user),
            'participants' => $this->participants($event, $user),
            'reviews' => $reviews,
        ];
    }

    public function target(Event $event, User $user, string $publicId): User
    {
        foreach (array_filter([$this->organizer($event, $user), ...$this->participants($event, $user)]) as $target) {
            if ($target->getPublicId() === $publicId) {
                return $target;
            }
        }

        throw new NotFoundException('profile.not_found');
    }

    public function review(Event $event, User $author, User $target): ?UserVote
    {
        return $this->votes->findOneBy([
            'author' => $author,
            'target' => $target,
            'event' => $event,
            'type' => UserVoteType::Trust,
        ]);
    }

    public function save(Event $event, User $author, User $target, int $rating, ?string $comment): void
    {
        if ($rating < UserVote::MIN_RATING || $rating > UserVote::MAX_RATING) {
            throw new BadRequestException('profile.invalid_rating');
        }

        $existing = $this->review($event, $author, $target);
        $review = $existing ?? (new UserVote())
            ->setAuthor($author)
            ->setTarget($target)
            ->setEvent($event)
            ->setType(UserVoteType::Trust);

        $this->votes->save($review->setRating($rating)->setComment($comment), true);

        if ($existing === null) {
            $this->notifications->reviewReceived($target, $author);
        }
    }

    public function remove(Event $event, User $author, User $target): void
    {
        $this->votes->delete(
            $this->review($event, $author, $target) ?? throw new NotFoundException('profile.review_not_found'),
            true,
        );
    }

    public function pending(User $user): array
    {
        $ids = $this->attendance->findEventIdsToReview($user, new DateTimeImmutable(self::PENDING_PERIOD));

        return $ids === [] ? [] : $this->events->findBy(['id' => $ids], ['endsAt' => 'DESC']);
    }

    public function commonEvent(?User $user, User $target): ?Event
    {
        if ($user === null || $user->getId() === $target->getId()) {
            return null;
        }

        $own = $this->attendance->findPastEvents($user);

        foreach ($this->attendance->findPastEvents($target) as $id => $organizer) {
            if (isset($own[$id]) && ($target->isAttendanceVisible() || in_array($organizer, [$user->getId(), $target->getId()], true))) {
                return $this->events->find($id);
            }
        }

        return null;
    }

    private function organizer(Event $event, User $user): ?User
    {
        $organizer = $event->getOrganizer();

        return $organizer === null || $organizer->isDeleted() || $event->isOrganizedBy($user) ? null : $organizer;
    }

    private function participants(Event $event, User $user): array
    {
        $ids = array_diff($this->attendance->findAttendeeIds($event), [$user->getId(), $event->getOrganizer()?->getId()]);

        if ($ids === []) {
            return [];
        }

        $participants = $this->users->findBy(['id' => array_values($ids), 'deletedAt' => null], ['firstName' => 'ASC', 'lastName' => 'ASC']);

        return $event->isOrganizedBy($user)
            ? $participants
            : array_values(array_filter($participants, static fn (User $participant): bool => $participant->isAttendanceVisible()));
    }
}
