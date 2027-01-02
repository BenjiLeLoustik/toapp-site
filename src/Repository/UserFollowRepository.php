<?php

declare(strict_types=1);

namespace App\Repository;

use App\Entity\User;
use App\Entity\UserFollow;
use App\Repository\Trait\DailyCountTrait;
use DateTimeImmutable;
use NeoPHP\Package\Orm\Contract\AbstractRepository;

class UserFollowRepository extends AbstractRepository
{
    use DailyCountTrait;

    protected string $entityClass = UserFollow::class;

    public function findFollow(User $follower, User $organizer): ?UserFollow
    {
        return $this->findOneBy(['follower' => $follower, 'organizer' => $organizer]);
    }

    public function countFollowersByDay(User $organizer, DateTimeImmutable $since): array
    {
        return $this->countByDay(
            $this->createQueryBuilder('f')->where('f.organizer = :organizer')->setParameter('organizer', $organizer),
            'f.createdAt',
            'f.follower',
            $since,
        );
    }

    public function countFollowers(User $organizer): int
    {
        return $this->count(['organizer' => $organizer]);
    }

    public function findFollowedBy(User $follower): array
    {
        return $this->createQueryBuilder('f')
            ->innerJoin('f.organizer', 'o')
            ->addSelect('o')
            ->where('f.follower = :follower')
            ->andWhere('o.deletedAt IS NULL')
            ->setParameter('follower', $follower)
            ->orderBy('f.createdAt', 'DESC')
            ->getResult();
    }

    public function findFollowers(User $organizer): array
    {
        $follows = $this->createQueryBuilder('f')
            ->innerJoin('f.follower', 'u')
            ->addSelect('u')
            ->where('f.organizer = :organizer')
            ->andWhere('u.deletedAt IS NULL')
            ->setParameter('organizer', $organizer)
            ->getResult();

        return array_values(array_filter(
            array_map(static fn (UserFollow $follow): User => $follow->getFollower(), $follows),
            static fn (User $user): bool => !$user->isBlocked(),
        ));
    }
}
