<?php

declare(strict_types=1);

namespace App\Repository;

use App\Contact\Enum\ContactEntryType;
use App\Contact\Enum\ContactStatus;
use App\Entity\ContactMessage;
use App\Entity\ContactSubject;
use App\Helper\StringHelper;
use DateTimeImmutable;
use NeoPHP\Package\Orm\Contract\AbstractRepository;
use NeoPHP\Package\Orm\Query\QueryBuilder;

class ContactMessageRepository extends AbstractRepository
{
    protected string $entityClass = ContactMessage::class;

    public function createSearchQuery(string $query, ?ContactStatus $status, ?ContactSubject $subject): QueryBuilder
    {
        $queryBuilder = $this->createQueryBuilder('m')
            ->leftJoin('m.subject', 's')
            ->addSelect('s')
            ->orderBy('m.id', 'DESC');

        if ($query !== '') {
            $queryBuilder
                ->andWhere('m.name LIKE :query OR m.email LIKE :query OR m.message LIKE :query OR m.subjectDetail LIKE :query')
                ->setParameter('query', '%' . StringHelper::escapeLike($query) . '%');
        }

        if ($status !== null) {
            $queryBuilder
                ->andWhere('m.status = :status')
                ->setParameter('status', $status->value);
        }

        if ($subject !== null) {
            $queryBuilder
                ->andWhere('m.subject = :subject')
                ->setParameter('subject', $subject);
        }

        return $queryBuilder;
    }

    public function findOthers(ContactMessage $message, int $limit): array
    {
        return array_slice(array_values(array_filter(
            $this->findBy(['email' => $message->getEmail()], ['id' => 'DESC'], $limit + 1),
            static fn (ContactMessage $other): bool => $other->getId() !== $message->getId(),
        )), 0, $limit);
    }

    public function countBySubject(): array
    {
        $rows = $this->createQueryBuilder('m')
            ->select('m.subject AS subject', 'COUNT(m.id) AS total')
            ->where('m.subject IS NOT NULL')
            ->groupBy('m.subject')
            ->getScalarResult();

        return array_map('intval', array_column($rows, 'total', 'subject'));
    }

    public function hasAutoReplySince(string $email, DateTimeImmutable $since): bool
    {
        return (int) $this->createQueryBuilder('m')
            ->select('COUNT(m.id)')
            ->join('m.entries', 'e')
            ->where('m.email = :email')
            ->andWhere('e.type = :type')
            ->andWhere('e.createdAt >= :since')
            ->setParameter('email', $email)
            ->setParameter('type', ContactEntryType::AutoReply->value)
            ->setParameter('since', $since)
            ->getSingleScalarResult() > 0;
    }

    public function countPending(): int
    {
        return $this->count(['status' => ContactStatus::Pending]);
    }

    public function countSince(string $sourceHash, DateTimeImmutable $since): int
    {
        return (int) $this->createQueryBuilder('m')
            ->select('COUNT(m.id) AS total')
            ->where('m.sourceHash = :hash')
            ->andWhere('m.createdAt >= :since')
            ->setParameter('hash', $sourceHash)
            ->setParameter('since', $since)
            ->getSingleScalarResult();
    }
}
