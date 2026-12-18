<?php

declare(strict_types=1);

namespace App\Repository;

use App\Entity\User;
use App\Entity\UserNotification;
use DateTimeImmutable;
use NeoPHP\Package\Orm\Contract\AbstractRepository;

class UserNotificationRepository extends AbstractRepository
{
    protected string $entityClass = UserNotification::class;

    public function findLatest(User $user, int $limit): array
    {
        return $this->findBy(['user' => $user], ['createdAt' => 'DESC', 'id' => 'DESC'], $limit);
    }

    public function findOneForUser(int $id, User $user): ?UserNotification
    {
        return $this->findOneBy(['id' => $id, 'user' => $user]);
    }

    public function countUnread(User $user): int
    {
        return (int) $this->getOrm()->getConnection()->fetchOne(
            'SELECT COUNT(*) FROM user_notification WHERE user_id = ? AND read_at IS NULL',
            [$user->getId()],
        );
    }

    public function markAllRead(User $user): void
    {
        $this->getOrm()->getConnection()->executeStatement(
            'UPDATE user_notification SET read_at = ? WHERE user_id = ? AND read_at IS NULL',
            [(new DateTimeImmutable())->format('Y-m-d H:i:s'), $user->getId()],
        );
    }

    public function deleteOlderThan(DateTimeImmutable $date): int
    {
        return $this->getOrm()->getConnection()->executeStatement(
            'DELETE FROM user_notification WHERE created_at < ?',
            [$date->format('Y-m-d H:i:s')],
        );
    }
}
