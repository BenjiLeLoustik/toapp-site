<?php

declare(strict_types=1);

namespace App\Entity;

use App\Entity\Trait\IdTrait;
use App\Entity\Trait\TimestampableTrait;
use App\Repository\MembershipRepository;
use DateTimeImmutable;
use NeoPHP\Package\Orm\Mapping as ORM;

#[ORM\Entity(repository: MembershipRepository::class)]
#[ORM\Index(columns: ['user'], unique: true)]
#[ORM\Index(columns: ['endsAt'])]
class Membership
{
    use IdTrait;
    use TimestampableTrait;

    private const RENEWAL_MARGIN = '-1 day';

    #[ORM\ManyToOne(User::class, nullable: false, onDelete: 'CASCADE')]
    private ?User $user = null;

    #[ORM\ManyToOne(MembershipPlan::class, nullable: false)]
    private ?MembershipPlan $plan = null;

    #[ORM\Column]
    private int $price = 0;

    #[ORM\Column(length: 20, nullable: true)]
    private ?string $reference = null;

    #[ORM\Column]
    private bool $renewing = false;

    #[ORM\Column]
    private DateTimeImmutable $startsAt;

    #[ORM\Column(nullable: true)]
    private ?DateTimeImmutable $endsAt = null;

    #[ORM\Column(nullable: true)]
    private ?DateTimeImmutable $remindedAt = null;

    public function __construct(User $user)
    {
        $this->user = $user;
        $this->startsAt = new DateTimeImmutable();
    }

    public function getUser(): ?User
    {
        return $this->user;
    }

    public function getPlan(): ?MembershipPlan
    {
        return $this->plan;
    }

    public function getPrice(): int
    {
        return $this->price;
    }

    public function getReference(): ?string
    {
        return $this->reference;
    }

    public function isRenewing(): bool
    {
        return $this->renewing;
    }

    public function setRenewing(bool $renewing): static
    {
        $this->renewing = $renewing;

        return $this;
    }

    public function getStartsAt(): DateTimeImmutable
    {
        return $this->startsAt;
    }

    public function getEndsAt(): ?DateTimeImmutable
    {
        return $this->endsAt;
    }

    public function isPaid(): bool
    {
        return $this->reference !== null;
    }

    public function isActive(): bool
    {
        return $this->endsAt === null || $this->endsAt > new DateTimeImmutable($this->renewing ? self::RENEWAL_MARGIN : 'now');
    }

    public function markReminded(): static
    {
        $this->remindedAt = new DateTimeImmutable();

        return $this;
    }

    public function pay(MembershipPlan $plan, int $price, string $reference, DateTimeImmutable $startsAt, DateTimeImmutable $endsAt): static
    {
        $this->plan = $plan;
        $this->price = $price;
        $this->reference = $reference;
        $this->renewing = true;
        $this->startsAt = $startsAt;
        $this->endsAt = $endsAt;
        $this->remindedAt = null;

        return $this;
    }

    public function offer(MembershipPlan $plan, ?DateTimeImmutable $endsAt): static
    {
        $this->plan = $plan;
        $this->price = 0;
        $this->reference = null;
        $this->renewing = false;
        $this->startsAt = new DateTimeImmutable();
        $this->endsAt = $endsAt;
        $this->remindedAt = null;

        return $this;
    }

    public function unusedAmount(DateTimeImmutable $now): int
    {
        if (!$this->isPaid() || $this->endsAt === null || $this->endsAt <= $now) {
            return 0;
        }

        $length = $this->endsAt->getTimestamp() - $this->startsAt->getTimestamp();
        $left = $this->endsAt->getTimestamp() - max($now->getTimestamp(), $this->startsAt->getTimestamp());

        return $length <= 0 ? 0 : intdiv($this->price * $left, $length);
    }
}
