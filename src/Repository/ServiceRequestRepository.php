<?php

declare(strict_types=1);

namespace App\Repository;

use App\Entity\Event;
use App\Entity\Provider;
use App\Entity\ServiceRequest;
use App\Entity\User;
use App\Helper\StringHelper;
use App\Provider\Request\Enum\ServiceRequestStatus;
use App\Repository\Trait\DailyCountTrait;
use DateTimeImmutable;
use NeoPHP\Package\Orm\Contract\AbstractRepository;
use NeoPHP\Package\Orm\Query\QueryBuilder;

class ServiceRequestRepository extends AbstractRepository
{
    use DailyCountTrait;

    protected string $entityClass = ServiceRequest::class;

    public function findOneByReference(string $reference): ?ServiceRequest
    {
        return $this->findOneBy(['reference' => strtoupper($reference)]);
    }

    public function referenceExists(string $reference): bool
    {
        return $this->count(['reference' => $reference]) > 0;
    }

    public function countByDayForProvider(Provider $provider, DateTimeImmutable $since): array
    {
        return $this->countByDay(
            $this->createQueryBuilder('r')->where('r.provider = :provider')->setParameter('provider', $provider),
            'r.createdAt',
            'r.id',
            $since,
        );
    }

    public function findByEvent(Event $event): array
    {
        return $this->createListQuery()
            ->where('r.event = :event')
            ->setParameter('event', $event)
            ->orderBy('r.id', 'DESC')
            ->getResult();
    }

    public function findByOrganizer(User $organizer): array
    {
        return $this->createListQuery()
            ->where('r.organizer = :organizer')
            ->setParameter('organizer', $organizer)
            ->orderBy('r.id', 'DESC')
            ->getResult();
    }

    public function findByProvider(Provider $provider): array
    {
        return $this->createListQuery()
            ->where('r.provider = :provider')
            ->setParameter('provider', $provider)
            ->orderBy('r.id', 'DESC')
            ->getResult();
    }

    public function findOpenByEvent(Event $event): array
    {
        return $this->findBy(['event' => $event, 'status' => ServiceRequestStatus::open()]);
    }

    public function findToReview(DateTimeImmutable $now, DateTimeImmutable $since, int $limit): array
    {
        return $this->createQueryBuilder('r')
            ->where('r.status = :accepted')
            ->andWhere('r.reviewRequestedAt IS NULL')
            ->andWhere('r.provider IS NOT NULL')
            ->andWhere('r.organizer IS NOT NULL')
            ->andWhere('r.endsAt < :now')
            ->andWhere('r.endsAt >= :since')
            ->setParameter('accepted', ServiceRequestStatus::Accepted->value)
            ->setParameter('now', $now)
            ->setParameter('since', $since)
            ->setMaxResults($limit)
            ->getResult();
    }

    public function findUpcomingByProvider(Provider $provider): array
    {
        return $this->createQueryBuilder('r')
            ->where('r.provider = :provider')
            ->andWhere('r.status IN (:statuses)')
            ->andWhere('r.startsAt > :now')
            ->setParameter('provider', $provider)
            ->setParameter('statuses', $this->openValues())
            ->setParameter('now', new DateTimeImmutable())
            ->getResult();
    }

    public function hasOpen(Event $event, Provider $provider): bool
    {
        return $this->count(['event' => $event, 'provider' => $provider, 'status' => ServiceRequestStatus::open()]) > 0;
    }

    public function countAccepted(Event $event): int
    {
        return $this->count(['event' => $event, 'status' => ServiceRequestStatus::Accepted]);
    }

    public function countOpen(Event $event): int
    {
        return $this->count(['event' => $event, 'status' => ServiceRequestStatus::open()]);
    }

    public function countToAnswer(User $owner): int
    {
        return (int) $this->createQueryBuilder('r')
            ->select('COUNT(r.id) AS total')
            ->join('r.provider', 'p')
            ->where('p.owner = :owner')
            ->andWhere('r.status = :pending')
            ->andWhere('r.startsAt > :now')
            ->setParameter('owner', $owner)
            ->setParameter('pending', ServiceRequestStatus::Pending->value)
            ->setParameter('now', new DateTimeImmutable())
            ->getSingleScalarResult();
    }

    public function findBookedSlots(array $providerIds, DateTimeImmutable $startsAt, DateTimeImmutable $endsAt, ?int $except = null): array
    {
        if ($providerIds === []) {
            return [];
        }

        $query = $this->createQueryBuilder('r')
            ->select('r.provider AS provider', 'r.startsAt AS starts', 'r.endsAt AS ends')
            ->where('r.provider IN (:providers)')
            ->andWhere('r.status = :accepted')
            ->andWhere('r.startsAt < :endsAt')
            ->andWhere('r.endsAt > :startsAt')
            ->setParameter('providers', $providerIds)
            ->setParameter('accepted', ServiceRequestStatus::Accepted->value)
            ->setParameter('startsAt', $startsAt)
            ->setParameter('endsAt', $endsAt);

        if ($except !== null) {
            $query->andWhere('r.id != :except')->setParameter('except', $except);
        }

        return $query->getScalarResult();
    }

    public function createSearchQuery(string $query, ?ServiceRequestStatus $status, ?int $category): QueryBuilder
    {
        $queryBuilder = $this->createListQuery()
            ->leftJoin('r.organizer', 'u')
            ->addSelect('u')
            ->orderBy('r.id', 'DESC');

        if ($query !== '') {
            $queryBuilder
                ->andWhere('r.reference LIKE :query OR r.eventTitle LIKE :query OR r.providerName LIKE :query OR u.email LIKE :query OR CONCAT(u.firstName, \' \', u.lastName) LIKE :query')
                ->setParameter('query', '%' . StringHelper::escapeLike($query) . '%');
        }

        if ($status !== null) {
            $queryBuilder
                ->andWhere('r.status = :status')
                ->setParameter('status', $status->value);
        }

        if ($category !== null) {
            $queryBuilder
                ->andWhere('r.category = :category')
                ->setParameter('category', $category);
        }

        return $queryBuilder;
    }

    private function createListQuery(): QueryBuilder
    {
        return $this->createQueryBuilder('r')
            ->leftJoin('r.event', 'e')
            ->addSelect('e')
            ->leftJoin('r.provider', 'p')
            ->addSelect('p');
    }

    private function openValues(): array
    {
        return array_map(static fn (ServiceRequestStatus $status): string => $status->value, ServiceRequestStatus::open());
    }
}
