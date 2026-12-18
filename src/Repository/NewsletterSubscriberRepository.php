<?php

declare(strict_types=1);

namespace App\Repository;

use App\Entity\NewsletterSubscriber;
use App\Helper\StringHelper;
use App\Repository\Trait\DailyCountTrait;
use DateTimeImmutable;
use NeoPHP\Package\Orm\Contract\AbstractRepository;
use NeoPHP\Package\Orm\Query\QueryBuilder;

class NewsletterSubscriberRepository extends AbstractRepository
{
    use DailyCountTrait;

    protected string $entityClass = NewsletterSubscriber::class;

    public function findOneByEmail(string $email): ?NewsletterSubscriber
    {
        return $this->findOneBy(['email' => NewsletterSubscriber::normalize($email)]);
    }

    public function findOneByToken(string $token): ?NewsletterSubscriber
    {
        return $this->findOneBy(['token' => $token]);
    }

    public function countActive(): int
    {
        return $this->count(['unsubscribedAt' => null]);
    }

    public function findDigestRecipients(DateTimeImmutable $since, int $limit): array
    {
        return $this->createQueryBuilder('s')
            ->leftJoin('s.locality', 'l')->addSelect('l')
            ->where('s.unsubscribedAt IS NULL')
            ->andWhere('s.createdAt < :since')
            ->andWhere('s.digestSentAt IS NULL OR s.digestSentAt < :since')
            ->setParameter('since', $since)
            ->orderBy('s.id')
            ->setMaxResults($limit)
            ->getResult();
    }

    public function countCreatedByDay(DateTimeImmutable $since): array
    {
        return $this->countByDay($this->createQueryBuilder('s'), 's.createdAt', 's.id', $since);
    }

    public function countActiveByLocale(): array
    {
        $rows = $this->createQueryBuilder('s')
            ->select('s.locale AS locale', 'COUNT(s.id) AS total')
            ->where('s.unsubscribedAt IS NULL')
            ->groupBy('s.locale')
            ->orderBy('total', 'DESC')
            ->getScalarResult();

        return array_map('intval', array_column($rows, 'total', 'locale'));
    }

    public function countSince(string $sourceHash, DateTimeImmutable $since): int
    {
        return (int) $this->createQueryBuilder('s')
            ->select('COUNT(s.id) AS total')
            ->where('s.sourceHash = :hash')
            ->andWhere('s.createdAt >= :since')
            ->setParameter('hash', $sourceHash)
            ->setParameter('since', $since)
            ->getSingleScalarResult();
    }

    public function createSearchQuery(string $query, string $filter): QueryBuilder
    {
        $queryBuilder = $this->createQueryBuilder('s')->orderBy('s.id', 'DESC');

        if ($query !== '') {
            $queryBuilder
                ->andWhere('s.email LIKE :query')
                ->setParameter('query', '%' . StringHelper::escapeLike($query) . '%');
        }

        return match ($filter) {
            'active' => $queryBuilder->andWhere('s.unsubscribedAt IS NULL'),
            'unsubscribed' => $queryBuilder->andWhere('s.unsubscribedAt IS NOT NULL'),
            default => $queryBuilder,
        };
    }
}
