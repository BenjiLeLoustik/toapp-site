<?php

declare(strict_types=1);

namespace App\Entity;

use App\Entity\Trait\IdTrait;
use App\Repository\UserFollowRepository;
use DateTimeImmutable;
use NeoPHP\Package\Orm\Mapping as ORM;

#[ORM\Entity(repository: UserFollowRepository::class)]
#[ORM\Index(columns: ['follower', 'organizer'], unique: true)]
#[ORM\Index(columns: ['organizer'])]
class UserFollow
{
    use IdTrait;

    #[ORM\ManyToOne(User::class, nullable: false, onDelete: 'CASCADE')]
    private User $follower;

    #[ORM\ManyToOne(User::class, nullable: false, onDelete: 'CASCADE')]
    private User $organizer;

    #[ORM\Column]
    private DateTimeImmutable $createdAt;

    public function __construct(User $follower, User $organizer)
    {
        $this->follower = $follower;
        $this->organizer = $organizer;
        $this->createdAt = new DateTimeImmutable();
    }

    public function getFollower(): User
    {
        return $this->follower;
    }

    public function getOrganizer(): User
    {
        return $this->organizer;
    }

    public function getCreatedAt(): DateTimeImmutable
    {
        return $this->createdAt;
    }
}
