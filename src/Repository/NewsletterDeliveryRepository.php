<?php

declare(strict_types=1);

namespace App\Repository;

use App\Entity\Newsletter;
use App\Entity\NewsletterDelivery;
use App\Newsletter\Enum\DeliveryStatus;
use NeoPHP\Package\Orm\Contract\AbstractRepository;

class NewsletterDeliveryRepository extends AbstractRepository
{
    protected string $entityClass = NewsletterDelivery::class;

    public function enqueue(Newsletter $newsletter): int
    {
        return $this->orm->getConnection()->executeStatement(
            'INSERT IGNORE INTO `newsletter_delivery` (`status`, `newsletter_id`, `subscriber_id`)
                SELECT :status, :newsletter, `id` FROM `newsletter_subscriber` WHERE `unsubscribed_at` IS NULL',
            ['status' => DeliveryStatus::Pending->value, 'newsletter' => $newsletter->getId()],
        );
    }

    public function retryFailed(Newsletter $newsletter): int
    {
        return $this->orm->getConnection()->executeStatement(
            'UPDATE `newsletter_delivery` SET `status` = :pending WHERE `newsletter_id` = :newsletter AND `status` = :failed',
            [
                'pending' => DeliveryStatus::Pending->value,
                'failed' => DeliveryStatus::Failed->value,
                'newsletter' => $newsletter->getId(),
            ],
        );
    }

    public function findPending(Newsletter $newsletter, int $limit): array
    {
        return $this->createQueryBuilder('d')
            ->leftJoin('d.subscriber', 's')
            ->addSelect('s')
            ->where('d.newsletter = :newsletter')
            ->andWhere('d.status = :status')
            ->setParameter('newsletter', $newsletter)
            ->setParameter('status', DeliveryStatus::Pending->value)
            ->orderBy('d.id')
            ->setMaxResults($limit)
            ->getResult();
    }

    public function countByStatus(Newsletter $newsletter): array
    {
        return $this->countAllByStatus()[$newsletter->getId()] ?? self::emptyCounts();
    }

    public function countAllByStatus(): array
    {
        $rows = $this->createQueryBuilder('d')
            ->select('d.newsletter AS newsletter', 'd.status AS status', 'COUNT(d.id) AS total')
            ->groupBy('d.newsletter', 'd.status')
            ->getScalarResult();
        $counts = [];

        foreach ($rows as $row) {
            $id = (int) $row['newsletter'];
            $counts[$id] ??= self::emptyCounts();
            $counts[$id][(string) $row['status']] = (int) $row['total'];
            $counts[$id]['total'] += (int) $row['total'];
        }

        return $counts;
    }

    public function lock(Newsletter $newsletter): bool
    {
        return (int) $this->orm->getConnection()->fetchOne('SELECT GET_LOCK(:name, 0)', ['name' => $this->lockName($newsletter)]) === 1;
    }

    public function unlock(Newsletter $newsletter): void
    {
        $this->orm->getConnection()->fetchOne('SELECT RELEASE_LOCK(:name)', ['name' => $this->lockName($newsletter)]);
    }

    private function lockName(Newsletter $newsletter): string
    {
        return sprintf('%s.newsletter.%d', (string) $this->orm->getConnection()->getDatabase(), (int) $newsletter->getId());
    }

    private static function emptyCounts(): array
    {
        return ['pending' => 0, 'sent' => 0, 'failed' => 0, 'total' => 0];
    }
}
