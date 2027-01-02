<?php

declare(strict_types=1);

namespace App\Repository;

use App\Entity\Category;
use App\Entity\City;
use App\Entity\Establishment;
use App\Entity\Event;
use App\Entity\EventReservation;
use App\Entity\EventSeries;
use App\Entity\User;
use App\Event\Boost\BoostRanking;
use App\Event\Enum\BoostFormat;
use App\Event\Enum\EventAccess;
use App\Event\Enum\EventReservationStatus;
use App\Event\Enum\EventStatus;
use App\Helper\StringHelper;
use App\Repository\Trait\DailyCountTrait;
use App\Repository\Trait\PeriodSlotTrait;
use App\Website\Period\PeriodSlot;
use DateTimeImmutable;
use NeoPHP\Package\Orm\Contract\AbstractRepository;
use NeoPHP\Package\Orm\Query\QueryBuilder;

class EventRepository extends AbstractRepository
{
    use DailyCountTrait;
    use PeriodSlotTrait;

    private const SERIES_MARGIN = 10;

    private const DISTINCT_EVENTS = 'COUNT(DISTINCT COALESCE(-e.series, e.id))';

    protected string $entityClass = Event::class;

    public function findOneBySlug(string $slug): ?Event
    {
        return $this->createQueryBuilder('e')
            ->leftJoin('e.tickets', 't')
            ->addSelect('t')
            ->where('e.slug = :slug')
            ->andWhere('e.deletedAt IS NULL')
            ->setParameter('slug', $slug)
            ->orderBy('t.position')
            ->getOneOrNullResult();
    }

    public function findUpcomingByCategory(Category $category, ?PeriodSlot $slot = null): array
    {
        return $this->nextDates($this->createListedQueryBuilder('e', $slot)
            ->leftJoin('e.tickets', 't')
            ->addSelect('t')
            ->leftJoin('e.organizer', 'organizer')
            ->addSelect('organizer')
            ->andWhere('e.category = :category')
            ->setParameter('category', $category)
            ->orderBy('e.startsAt')
            ->addOrderBy('t.position')
            ->getResult(), promoted: true);
    }

    public function findByOrganizer(User $user): array
    {
        return $this->createQueryBuilder('e')
            ->leftJoin('e.city', 'city')
            ->addSelect('city')
            ->where('e.organizer = :organizer')
            ->andWhere('e.deletedAt IS NULL')
            ->setParameter('organizer', $user)
            ->orderBy('e.startsAt', 'DESC')
            ->getResult();
    }

    public function findBySeries(EventSeries $series): array
    {
        return $this->findBy(['series' => $series, 'deletedAt' => null], ['startsAt' => 'ASC']);
    }

    public function findFollowing(Event $event): array
    {
        return $this->createQueryBuilder('e')
            ->where('e.series = :series')
            ->andWhere('e.id <> :id')
            ->andWhere('e.startsAt > :startsAt')
            ->andWhere('e.startsAt > :now')
            ->andWhere('e.status <> :cancelled')
            ->andWhere('e.deletedAt IS NULL')
            ->setParameter('series', $event->getSeries())
            ->setParameter('id', $event->getId())
            ->setParameter('startsAt', $event->getStartsAt())
            ->setParameter('now', new DateTimeImmutable())
            ->setParameter('cancelled', EventStatus::Cancelled->value)
            ->orderBy('e.startsAt')
            ->getResult();
    }

    public function findOtherDates(Event $event, int $limit): array
    {
        return $this->createQueryBuilder('e')
            ->where('e.series = :series')
            ->andWhere('e.id <> :id')
            ->andWhere('e.endsAt >= :now')
            ->andWhere('e.status = :status')
            ->andWhere('e.access IN (:accesses)')
            ->andWhere('e.deletedAt IS NULL')
            ->setParameter('series', $event->getSeries())
            ->setParameter('id', $event->getId())
            ->setParameter('now', new DateTimeImmutable())
            ->setParameter('status', EventStatus::Published->value)
            ->setParameter('accesses', array_values(array_unique([EventAccess::Public->value, $event->getAccess()->value])))
            ->orderBy('e.startsAt')
            ->setMaxResults($limit)
            ->getResult();
    }

    public function findAllByOrganizer(User $user): array
    {
        return $this->findBy(['organizer' => $user], ['startsAt' => 'DESC']);
    }

    public function findUpcomingByOrganizer(User $user, int $limit): array
    {
        return $this->nextDates($this->createListedQueryBuilder('e')
            ->andWhere('e.organizer = :organizer')
            ->setParameter('organizer', $user)
            ->orderBy('e.startsAt')
            ->setMaxResults($limit * self::SERIES_MARGIN)
            ->getResult(), $limit);
    }

    public function findUpcomingByEstablishment(Establishment $establishment, int $limit): array
    {
        return $this->nextDates($this->createListedQueryBuilder('e')
            ->andWhere('e.establishment = :establishment')
            ->setParameter('establishment', $establishment)
            ->orderBy('e.startsAt')
            ->setMaxResults($limit * self::SERIES_MARGIN)
            ->getResult(), $limit);
    }

    public function findHeldByEstablishment(Establishment $establishment, int $limit): array
    {
        return $this->createHeldQueryBuilder('e')
            ->leftJoin('e.city', 'city')
            ->addSelect('city')
            ->andWhere('e.establishment = :establishment')
            ->setParameter('establishment', $establishment)
            ->orderBy('e.startsAt', 'DESC')
            ->setMaxResults($limit)
            ->getResult();
    }

    public function countByEstablishment(Establishment $establishment): int
    {
        return (int) $this->createQueryBuilder('e')
            ->select('COUNT(e.id) AS total')
            ->andWhere('e.establishment = :establishment')
            ->andWhere('e.deletedAt IS NULL')
            ->setParameter('establishment', $establishment)
            ->getSingleScalarResult();
    }

    public function countUpcomingByOrganizers(array $ids): array
    {
        if ($ids === []) {
            return [];
        }

        $rows = $this->createListedQueryBuilder('e')
            ->select('e.organizer AS organizer', self::DISTINCT_EVENTS . ' AS total')
            ->andWhere('e.organizer IN (:organizers)')
            ->setParameter('organizers', $ids)
            ->groupBy('e.organizer')
            ->getScalarResult();

        $counts = [];

        foreach ($rows as $row) {
            $counts[(int) $row['organizer']] = (int) $row['total'];
        }

        return $counts;
    }

    public function findHeldByOrganizer(User $user, int $limit): array
    {
        return $this->createHeldQueryBuilder('e')
            ->leftJoin('e.city', 'city')
            ->addSelect('city')
            ->andWhere('e.organizer = :user')
            ->setParameter('user', $user)
            ->orderBy('e.startsAt', 'DESC')
            ->setMaxResults($limit)
            ->getResult();
    }

    public function countHeldByOrganizer(User $user): int
    {
        return (int) $this->createHeldQueryBuilder('e')
            ->select('COUNT(e.id) AS total')
            ->andWhere('e.organizer = :user')
            ->setParameter('user', $user)
            ->getSingleScalarResult();
    }

    public function findAttendedBy(User $user, int $limit): array
    {
        $rows = $this->createAttendedQueryBuilder($user)
            ->select('e.id AS id', 'MAX(e.startsAt) AS held')
            ->groupBy('e.id')
            ->orderBy('held', 'DESC')
            ->setMaxResults($limit)
            ->getScalarResult();

        $ids = array_map('intval', array_column($rows, 'id'));

        return $ids === [] ? [] : $this->findBy(['id' => $ids], ['startsAt' => 'DESC']);
    }

    public function countAttendedBy(User $user): int
    {
        return (int) $this->createAttendedQueryBuilder($user)
            ->select('COUNT(DISTINCT e.id) AS total')
            ->getSingleScalarResult();
    }

    private function createHeldQueryBuilder(string $alias): QueryBuilder
    {
        return $this->createQueryBuilder($alias)
            ->where($alias . '.status = :status')
            ->andWhere($alias . '.deletedAt IS NULL')
            ->andWhere($alias . '.access = :access')
            ->andWhere($alias . '.endsAt < :now')
            ->setParameter('status', EventStatus::Published->value)
            ->setParameter('access', EventAccess::Public->value)
            ->setParameter('now', new DateTimeImmutable());
    }

    private function createAttendedQueryBuilder(User $user): QueryBuilder
    {
        return $this->createHeldQueryBuilder('e')
            ->join(EventReservation::class, 'r', 'r.event = e.id')
            ->andWhere('r.user = :user')
            ->andWhere('e.organizer <> :user')
            ->andWhere('r.status = :confirmed')
            ->setParameter('user', $user)
            ->setParameter('confirmed', EventReservationStatus::Confirmed->value);
    }

    public function findUpcomingIds(int $limit, ?PeriodSlot $slot = null): array
    {
        $boosted = $this->nextIds($this->createListedQueryBuilder('e', $slot)
            ->leftJoin('e.organizer', 'organizer')
            ->andWhere('(e.boostedUntil > :now OR organizer.eventFormat = :top)')
            ->setParameter('top', BoostFormat::Top->value)
            ->orderBy('e.startsAt'), $limit);
        $events = $this->nextIds($this->createListedQueryBuilder('e', $slot)->orderBy('e.startsAt'), $limit);

        return array_slice(array_values(BoostRanking::promote($boosted, $events)), 0, $limit);
    }

    public function findUpcomingIdsBetween(DateTimeImmutable $start, DateTimeImmutable $end, int $limit, ?PeriodSlot $slot = null): array
    {
        return array_values($this->nextIds($this->createListedQueryBuilder('e', $slot)
            ->andWhere('e.startsAt < :rangeEnd')
            ->andWhere('e.endsAt >= :rangeStart')
            ->setParameter('rangeStart', $start)
            ->setParameter('rangeEnd', $end)
            ->orderBy('e.startsAt'), $limit));
    }

    public function findForCards(array $ids): array
    {
        if ($ids === []) {
            return [];
        }

        $events = $this->createQueryBuilder('e')
            ->leftJoin('e.tickets', 'ticket')->addSelect('ticket')
            ->leftJoin('e.city', 'city')->addSelect('city')
            ->leftJoin('e.category', 'category')->addSelect('category')
            ->leftJoin('category.translations', 'categoryTranslation')->addSelect('categoryTranslation')
            ->leftJoin('e.organizer', 'organizer')->addSelect('organizer')
            ->leftJoin('organizer.adminRole', 'role')->addSelect('role')
            ->leftJoin('role.translations', 'roleTranslation')->addSelect('roleTranslation')
            ->where('e.id IN (:ids)')
            ->andWhere('e.deletedAt IS NULL')
            ->setParameter('ids', $ids)
            ->getResult();

        $ranks = array_flip(array_values($ids));
        usort($events, static fn (Event $a, Event $b): int => ($ranks[$a->getId()] ?? PHP_INT_MAX) <=> ($ranks[$b->getId()] ?? PHP_INT_MAX));

        return $events;
    }

    public function findUpcoming(int $limit, ?PeriodSlot $slot = null): array
    {
        return $this->createListedQueryBuilder('e', $slot)
            ->orderBy('e.startsAt')
            ->setMaxResults($limit)
            ->getResult();
    }

    public function findUpcomingBetween(DateTimeImmutable $start, DateTimeImmutable $end, int $limit, ?PeriodSlot $slot = null): array
    {
        return $this->createListedQueryBuilder('e', $slot)
            ->andWhere('e.startsAt < :rangeEnd')
            ->andWhere('e.endsAt >= :rangeStart')
            ->setParameter('rangeStart', $start)
            ->setParameter('rangeEnd', $end)
            ->orderBy('e.startsAt')
            ->setMaxResults($limit)
            ->getResult();
    }

    public function countBy(string $field): array
    {
        $rows = $this->createQueryBuilder('e')
            ->select('e.' . $field . ' AS owner', 'COUNT(e.id) AS total')
            ->where('e.deletedAt IS NULL')
            ->groupBy('e.' . $field)
            ->getScalarResult();

        return array_map('intval', array_column($rows, 'total', 'owner'));
    }

    public function createSearchQuery(string $query, ?EventStatus $status): QueryBuilder
    {
        $queryBuilder = $this->createQueryBuilder('e')
            ->leftJoin('e.organizer', 'organizer')
            ->addSelect('organizer')
            ->leftJoin('e.city', 'city')
            ->addSelect('city')
            ->where('e.deletedAt IS NULL')
            ->orderBy('e.startsAt', 'DESC')
            ->addOrderBy('e.id', 'DESC');

        if ($query !== '') {
            $queryBuilder
                ->andWhere('e.title LIKE :query OR city.name LIKE :query OR organizer.email LIKE :query OR CONCAT(organizer.firstName, \' \', organizer.lastName) LIKE :query')
                ->setParameter('query', '%' . StringHelper::escapeLike($query) . '%');
        }

        if ($status !== null) {
            $queryBuilder
                ->andWhere('e.status = :status')
                ->setParameter('status', $status->value);
        }

        return $queryBuilder;
    }

    public function findSearchRows(string $query, ?Category $category, ?array $range, ?array $box, ?PeriodSlot $slot, ?string $countryCode = null): array
    {
        $queryBuilder = $this->createListedQueryBuilder('e', $slot)
            ->leftJoin('e.tickets', 't')
            ->leftJoin('e.organizer', 'organizer')
            ->select(
                'e.id AS id',
                'e.series AS series',
                'e.latitude AS latitude',
                'e.longitude AS longitude',
                'e.currency AS currency',
                'COALESCE(e.boostedUntil > :now, 0) AS boosted',
                'COALESCE(e.highlightedUntil > :now, 0) AS highlighted',
                'organizer.eventFormat AS format',
                'COALESCE(MIN(t.price), 0) AS price',
            )
            ->groupBy('e.id')
            ->orderBy('e.startsAt')
            ->addOrderBy('e.id');

        if ($query !== '') {
            $queryBuilder
                ->andWhere('(e.title LIKE :query OR e.description LIKE :query OR city.name LIKE :query OR (e.venueName LIKE :query AND e.addressVisible = :addressVisible))')
                ->setParameter('addressVisible', true)
                ->setParameter('query', '%' . StringHelper::escapeLike($query) . '%');
        }

        if ($category !== null) {
            $queryBuilder->andWhere('e.category = :category')->setParameter('category', $category);
        }

        if ($range !== null) {
            $queryBuilder
                ->andWhere('e.startsAt < :rangeEnd')
                ->andWhere('e.endsAt >= :rangeStart')
                ->setParameter('rangeStart', $range[0])
                ->setParameter('rangeEnd', $range[1]);
        }

        if ($countryCode !== null) {
            $queryBuilder->andWhere('city.countryCode = :countryCode')->setParameter('countryCode', $countryCode);
        }

        if ($box !== null) {
            $queryBuilder
                ->andWhere('e.latitude >= :minLatitude')
                ->andWhere('e.latitude <= :maxLatitude')
                ->andWhere('e.longitude >= :minLongitude')
                ->andWhere('e.longitude <= :maxLongitude');

            foreach ($box as $name => $value) {
                $queryBuilder->setParameter($name, $value);
            }
        }

        return $queryBuilder->getScalarResult();
    }

    public function findPublishedSince(DateTimeImmutable $since, DateTimeImmutable $until, int $limit): array
    {
        return $this->createListedQueryBuilder('e')
            ->leftJoin('e.tickets', 't')
            ->select(
                'e.id AS id',
                'e.series AS series',
                'e.title AS title',
                'e.slug AS slug',
                'e.description AS description',
                'e.category AS category',
                'e.organizer AS organizer',
                'e.latitude AS latitude',
                'e.longitude AS longitude',
                'e.startsAt AS startsAt',
                'e.endsAt AS endsAt',
                'e.publishedAt AS publishedAt',
                'e.currency AS currency',
                'city.name AS city',
                'COALESCE(MIN(t.price), 0) AS price',
            )
            ->andWhere('e.publishedAt > :since')
            ->andWhere('e.publishedAt <= :until')
            ->setParameter('since', $since)
            ->setParameter('until', $until)
            ->groupBy('e.id')
            ->orderBy('e.startsAt')
            ->addOrderBy('e.id')
            ->setMaxResults($limit)
            ->getScalarResult();
    }

    public function findPins(array $ids): array
    {
        if ($ids === []) {
            return [];
        }

        $rows = $this->createQueryBuilder('e')
            ->select('e.id AS id', 'e.title AS title', 'e.coverPath AS cover', 'e.category AS category')
            ->where('e.id IN (:ids)')
            ->setParameter('ids', $ids)
            ->getScalarResult();

        return array_column($rows, null, 'id');
    }

    public function findPublicSlugs(int $limit): array
    {
        return $this->createListedQueryBuilder('e')
            ->select('e.slug AS slug', 'e.updatedAt AS updatedAt', 'e.createdAt AS createdAt')
            ->orderBy('e.startsAt')
            ->setMaxResults($limit)
            ->getScalarResult();
    }

    public function countUpcomingByCategory(?PeriodSlot $slot = null): array
    {
        $rows = $this->createListedQueryBuilder('e', $slot)
            ->select('e.category AS category', self::DISTINCT_EVENTS . ' AS total')
            ->groupBy('e.category')
            ->getScalarResult();

        $counts = [];

        foreach ($rows as $row) {
            $counts[(int) $row['category']] = (int) $row['total'];
        }

        return $counts;
    }

    public function findUpcomingByCity(City $city, ?PeriodSlot $slot = null): array
    {
        return $this->nextDates($this->createListedQueryBuilder('e', $slot)
            ->leftJoin('e.tickets', 't')
            ->addSelect('t')
            ->leftJoin('e.organizer', 'organizer')
            ->addSelect('organizer')
            ->andWhere('e.city = :city')
            ->setParameter('city', $city)
            ->orderBy('e.startsAt')
            ->addOrderBy('t.position')
            ->getResult(), promoted: true);
    }

    public function countUpcomingByCity(?PeriodSlot $slot = null): array
    {
        $rows = $this->createListedQueryBuilder('e', $slot)
            ->select('e.city AS cityId', self::DISTINCT_EVENTS . ' AS total')
            ->groupBy('e.city')
            ->getScalarResult();

        $counts = [];

        foreach ($rows as $row) {
            $counts[(int) $row['cityId']] = (int) $row['total'];
        }

        return $counts;
    }

    private function nextIds(QueryBuilder $queryBuilder, int $limit): array
    {
        $rows = $queryBuilder
            ->select('e.id AS id', 'e.series AS series')
            ->setMaxResults($limit * self::SERIES_MARGIN)
            ->getScalarResult();
        $ids = [];

        foreach ($rows as $row) {
            $ids[$row['series'] === null ? 'e' . $row['id'] : 's' . $row['series']] ??= (int) $row['id'];
        }

        return array_slice($ids, 0, $limit, true);
    }

    private function nextDates(array $events, ?int $limit = null, bool $promoted = false): array
    {
        $dates = [];
        $boosted = [];

        foreach ($events as $event) {
            $series = $event->getSeries()?->getId();
            $key = $series === null ? 'e' . $event->getId() : 's' . $series;
            $dates[$key] ??= $event;

            if ($promoted && $event->isSponsored()) {
                $boosted[$key] ??= $event;
            }
        }

        return array_slice(array_values(BoostRanking::promote($boosted, $dates)), 0, $limit);
    }

    private function createListedQueryBuilder(string $alias, ?PeriodSlot $slot = null): QueryBuilder
    {
        $queryBuilder = $this->createQueryBuilder($alias)
            ->leftJoin($alias . '.city', 'city')
            ->addSelect('city')
            ->andWhere($alias . '.status = :status')
            ->andWhere($alias . '.deletedAt IS NULL')
            ->andWhere($alias . '.access = :access')
            ->andWhere($alias . '.endsAt >= :now')
            ->setParameter('status', EventStatus::Published->value)
            ->setParameter('access', EventAccess::Public->value)
            ->setParameter('now', new DateTimeImmutable());

        return $this->startingIn($queryBuilder, $alias . '.startsAt', $slot);
    }

    public function lock(Event $event): void
    {
        $this->orm->getConnection()->fetchOne(
            'SELECT `id` FROM `event` WHERE `id` = :id FOR UPDATE',
            ['id' => $event->getId()]
        );
    }

    public function countPublishedSince(User $user, DateTimeImmutable $since): int
    {
        return (int) $this->getOrm()->getConnection()->fetchOne(
            'SELECT COUNT(*) FROM (SELECT MIN(`published_at`) AS `first` FROM `event`'
            . ' WHERE `organizer_id` = :user AND `published_at` IS NOT NULL'
            . " GROUP BY COALESCE(CONCAT('s', `series_id`), CONCAT('e', `id`))) AS `publications` WHERE `first` >= :since",
            ['user' => $user->getId(), 'since' => $since->format('Y-m-d H:i:s')],
        );
    }

    public function isSeriesPublished(EventSeries $series): bool
    {
        return (int) $this->createQueryBuilder('e')
            ->select('COUNT(e.id) AS total')
            ->where('e.series = :series')
            ->andWhere('e.publishedAt IS NOT NULL')
            ->setParameter('series', $series)
            ->getSingleScalarResult() > 0;
    }

    public function countPublishedByDay(DateTimeImmutable $since): array
    {
        $queryBuilder = $this->createQueryBuilder('e')
            ->where('e.status = :status')
            ->setParameter('status', EventStatus::Published->value);

        return $this->countByDay($queryBuilder, 'e.publishedAt', 'e.id', $since);
    }

    public function countPublished(): int
    {
        return $this->count(['status' => EventStatus::Published, 'deletedAt' => null]);
    }
}
