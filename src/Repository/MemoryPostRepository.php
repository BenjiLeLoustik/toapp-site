<?php

declare(strict_types=1);

namespace App\Repository;

use App\Entity\Event;
use App\Entity\MemoryPost;
use App\Entity\User;
use App\Event\Enum\EventReservationStatus;
use App\Event\Enum\EventStatus;
use App\Helper\StringHelper;
use DateTimeImmutable;
use NeoPHP\Package\Orm\Contract\AbstractRepository;
use NeoPHP\Package\Orm\Query\QueryBuilder;

class MemoryPostRepository extends AbstractRepository
{
    private const DATE_FORMAT = 'Y-m-d H:i:s';

    protected string $entityClass = MemoryPost::class;

    public function findFeed(Event $event, ?int $before, int $limit): array
    {
        $query = $this->createQueryBuilder('p')
            ->select('p.id AS id')
            ->where('p.event = :event')
            ->setParameter('event', $event)
            ->orderBy('p.id', 'DESC')
            ->setMaxResults($limit);

        if ($before !== null) {
            $query->andWhere('p.id < :before')->setParameter('before', $before);
        }

        $ids = array_map('intval', array_column($query->getScalarResult(), 'id'));

        return $ids === [] ? [] : $this->findWithMedia($ids);
    }

    public function findOneForEvent(int $id, Event $event): ?MemoryPost
    {
        return $this->findWithMedia([$id], $event)[0] ?? null;
    }

    public function findWithMedia(array $ids, ?Event $event = null): array
    {
        $query = $this->createQueryBuilder('p')
            ->leftJoin('p.author', 'a')
            ->addSelect('a')
            ->leftJoin('p.media', 'm')
            ->addSelect('m')
            ->where('p.id IN (:ids)')
            ->setParameter('ids', $ids)
            ->orderBy('p.id', 'DESC')
            ->addOrderBy('m.position', 'ASC');

        if ($event !== null) {
            $query->andWhere('p.event = :event')->setParameter('event', $event);
        }

        return $query->getResult();
    }

    public function createModerationQuery(Event $event, ?array $ids, string $search, bool $oldest): QueryBuilder
    {
        $query = $this->createQueryBuilder('p')
            ->leftJoin('p.author', 'a')
            ->addSelect('a')
            ->where('p.event = :event')
            ->setParameter('event', $event)
            ->orderBy('p.id', $oldest ? 'ASC' : 'DESC');

        if ($ids !== null) {
            $query->andWhere('p.id IN (:ids)')->setParameter('ids', $ids === [] ? [0] : $ids);
        }

        if ($search !== '') {
            $like = '%' . StringHelper::escapeLike($search) . '%';
            $commented = $this->getOrm()->getConnection()->fetchFirstColumn(
                'SELECT DISTINCT c.post_id FROM memory_comment c JOIN memory_post p ON p.id = c.post_id JOIN user u ON u.id = c.author_id'
                . ' WHERE p.event_id = ? AND (c.content LIKE ? OR CONCAT(u.first_name, \' \', u.last_name) LIKE ?)',
                [$event->getId(), $like, $like],
            );

            $query
                ->andWhere('p.content LIKE :search OR CONCAT(a.firstName, \' \', a.lastName) LIKE :search OR a.email LIKE :search OR p.id IN (:commented)')
                ->setParameter('search', $like)
                ->setParameter('commented', $commented === [] ? [0] : array_map('intval', $commented));
        }

        return $query;
    }

    public function findContributors(Event $event, int $limit): array
    {
        return $this->getOrm()->getConnection()->fetchAllAssociative(
            'SELECT u.id, u.first_name, u.last_name, u.email, SUM(x.posts) AS posts, SUM(x.comments) AS comments FROM ('
            . ' SELECT author_id, COUNT(id) AS posts, 0 AS comments FROM memory_post WHERE event_id = ? GROUP BY author_id'
            . ' UNION ALL SELECT c.author_id, 0, COUNT(c.id) FROM memory_comment c JOIN memory_post p ON p.id = c.post_id WHERE p.event_id = ? GROUP BY c.author_id'
            . ') x JOIN user u ON u.id = x.author_id GROUP BY u.id, u.first_name, u.last_name, u.email ORDER BY SUM(x.posts) + SUM(x.comments) DESC, u.id ASC LIMIT ' . max(1, $limit),
            [$event->getId(), $event->getId()],
        );
    }

    public function countReactionsByPost(array $postIds): array
    {
        if ($postIds === []) {
            return [];
        }

        $marks = implode(',', array_fill(0, count($postIds), '?'));
        $totals = [];

        foreach ($this->getOrm()->getConnection()->fetchAllAssociative(
            'SELECT COALESCE(r.post_id, m.post_id) AS post, COUNT(r.id) AS total FROM memory_reaction r LEFT JOIN memory_media m ON m.id = r.media_id'
            . ' WHERE r.comment_id IS NULL AND COALESCE(r.post_id, m.post_id) IN (' . $marks . ') GROUP BY COALESCE(r.post_id, m.post_id)',
            array_values($postIds),
        ) as $row) {
            $totals[(int) $row['post']] = (int) $row['total'];
        }

        return $totals;
    }

    public function countActivity(Event $event): array
    {
        $connection = $this->getOrm()->getConnection();

        return [
            'comments' => (int) $connection->fetchOne('SELECT COUNT(c.id) FROM memory_comment c JOIN memory_post p ON p.id = c.post_id WHERE p.event_id = ?', [$event->getId()]),
            'reactions' => (int) $connection->fetchOne(
                'SELECT COUNT(r.id) FROM memory_reaction r LEFT JOIN memory_post p ON p.id = r.post_id LEFT JOIN memory_media m ON m.id = r.media_id LEFT JOIN memory_post mp ON mp.id = m.post_id'
                . ' LEFT JOIN memory_comment c ON c.id = r.comment_id LEFT JOIN memory_post cp ON cp.id = c.post_id WHERE COALESCE(p.event_id, mp.event_id, cp.event_id) = ?',
                [$event->getId()],
            ),
        ];
    }

    public function countMedia(Event $event): array
    {
        $row = $this->getOrm()->getConnection()->fetchAssociative(
            'SELECT COUNT(DISTINCT p.id) AS posts, COUNT(m.id) AS media FROM memory_post p LEFT JOIN memory_media m ON m.post_id = p.id WHERE p.event_id = ?',
            [$event->getId()],
        ) ?: [];

        return ['posts' => (int) ($row['posts'] ?? 0), 'media' => (int) ($row['media'] ?? 0)];
    }

    public function findMemberIds(Event $event): array
    {
        $confirmed = 'FROM event_reservation r JOIN event_reservation_participant p ON p.reservation_id = r.id WHERE r.event_id = ? AND r.status = ?';
        $parameters = [$event->getId(), EventReservationStatus::Confirmed->value];

        return array_map('intval', $this->getOrm()->getConnection()->fetchFirstColumn(
            'SELECT r.user_id ' . $confirmed . ' UNION SELECT u.id FROM `user` u WHERE u.deleted_at IS NULL AND u.email IN (SELECT p.email ' . $confirmed . ')',
            [...$parameters, ...$parameters],
        ));
    }

    public function findEventIdsFor(User $user): array
    {
        return array_map('intval', $this->getOrm()->getConnection()->fetchFirstColumn(
            'SELECT e.id FROM event e WHERE e.memories_enabled = 1 AND e.status = ? AND e.deleted_at IS NULL AND e.ends_at < ?'
            . ' AND (e.organizer_id = ? OR e.id IN (SELECT r.event_id FROM event_reservation r JOIN event_reservation_participant p ON p.reservation_id = r.id'
            . ' WHERE r.status = ? AND (r.user_id = ? OR p.email = ?)))'
            . ' ORDER BY e.ends_at DESC',
            [
                EventStatus::Published->value,
                (new DateTimeImmutable())->format(self::DATE_FORMAT),
                $user->getId(),
                EventReservationStatus::Confirmed->value,
                $user->getId(),
                (string) $user->getEmail(),
            ],
        ));
    }

    public function summarize(array $eventIds): array
    {
        if ($eventIds === []) {
            return [];
        }

        $connection = $this->getOrm()->getConnection();
        $placeholders = implode(',', array_fill(0, count($eventIds), '?'));
        $summary = array_fill_keys($eventIds, ['posts' => 0, 'media' => 0, 'lastAt' => null]);

        foreach ($connection->fetchAllAssociative(
            'SELECT p.event_id AS event, COUNT(DISTINCT p.id) AS posts, COUNT(m.id) AS media, MAX(p.created_at) AS last_at FROM memory_post p LEFT JOIN memory_media m ON m.post_id = p.id WHERE p.event_id IN (' . $placeholders . ') GROUP BY p.event_id',
            $eventIds,
        ) as $row) {
            $summary[(int) $row['event']]['posts'] = (int) $row['posts'];
            $summary[(int) $row['event']]['media'] = (int) $row['media'];
            $summary[(int) $row['event']]['lastAt'] = $row['last_at'] ? new DateTimeImmutable((string) $row['last_at']) : null;
        }

        return $summary;
    }
}
