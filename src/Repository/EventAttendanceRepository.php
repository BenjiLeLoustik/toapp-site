<?php

declare(strict_types=1);

namespace App\Repository;

use App\Entity\Event;
use App\Entity\User;
use App\Event\Enum\EventReservationStatus;
use App\Event\Enum\EventStatus;
use App\Profile\Enum\UserVoteType;
use DateTimeImmutable;
use NeoPHP\Package\Orm\OrmManagerInterface;

class EventAttendanceRepository
{
    private const DATE_FORMAT = 'Y-m-d H:i:s';

    private const ATTENDED = 'SELECT r.`event_id` FROM `event_reservation` r'
        . ' INNER JOIN `event_reservation_participant` p ON p.`reservation_id` = r.`id`'
        . ' WHERE r.`status` = :confirmed AND p.`checked_in_at` IS NOT NULL AND (r.`user_id` = :user OR p.`email` = :email)';

    private const PAST = 'e.`status` = :published AND e.`deleted_at` IS NULL AND e.`ends_at` < :now';

    public function __construct(
        private OrmManagerInterface $orm,
    ) {
    }

    public function findAttendeeIds(Event $event): array
    {
        return array_map('intval', $this->orm->getConnection()->fetchFirstColumn(
            'SELECT r.`user_id` FROM `event_reservation` r'
            . ' INNER JOIN `event_reservation_participant` p ON p.`reservation_id` = r.`id`'
            . ' WHERE r.`event_id` = :event AND r.`status` = :confirmed AND p.`checked_in_at` IS NOT NULL'
            . ' UNION SELECT u.`id` FROM `event_reservation` r'
            . ' INNER JOIN `event_reservation_participant` p ON p.`reservation_id` = r.`id`'
            . ' INNER JOIN `user` u ON u.`email` = p.`email`'
            . ' WHERE r.`event_id` = :event2 AND r.`status` = :confirmed2 AND p.`checked_in_at` IS NOT NULL',
            [
                'event' => $event->getId(),
                'event2' => $event->getId(),
                'confirmed' => EventReservationStatus::Confirmed->value,
                'confirmed2' => EventReservationStatus::Confirmed->value,
            ],
        ));
    }

    public function findEventIdsToReview(User $user, DateTimeImmutable $since): array
    {
        return array_map('intval', $this->orm->getConnection()->fetchFirstColumn(
            'SELECT e.`id` FROM `event` e'
            . ' INNER JOIN `user` o ON o.`id` = e.`organizer_id` AND o.`deleted_at` IS NULL'
            . ' WHERE ' . self::PAST . ' AND e.`ends_at` >= :since AND e.`organizer_id` <> :organizer'
            . ' AND e.`id` IN (' . self::ATTENDED . ')'
            . ' AND NOT EXISTS (SELECT 1 FROM `user_vote` v WHERE v.`event_id` = e.`id`'
            . ' AND v.`author_id` = :author AND v.`target_id` = e.`organizer_id` AND v.`type` = :type)',
            [
                ...$this->parameters($user),
                'since' => $since->format(self::DATE_FORMAT),
                'organizer' => $user->getId(),
                'author' => $user->getId(),
                'type' => UserVoteType::Trust->value,
            ],
        ));
    }

    public function findPastEvents(User $user): array
    {
        return array_map('intval', $this->orm->getConnection()->fetchAllKeyValue(
            'SELECT e.`id`, e.`organizer_id` FROM `event` e'
            . ' WHERE ' . self::PAST . ' AND (e.`organizer_id` = :organizer OR e.`id` IN (' . self::ATTENDED . '))'
            . ' ORDER BY e.`ends_at` DESC',
            [
                ...$this->parameters($user),
                'organizer' => $user->getId(),
            ],
        ));
    }

    private function parameters(User $user): array
    {
        return [
            'published' => EventStatus::Published->value,
            'now' => (new DateTimeImmutable())->format(self::DATE_FORMAT),
            'confirmed' => EventReservationStatus::Confirmed->value,
            'user' => $user->getId(),
            'email' => $user->getEmail(),
        ];
    }
}
