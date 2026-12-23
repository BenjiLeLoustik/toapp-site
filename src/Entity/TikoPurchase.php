<?php

declare(strict_types=1);

namespace App\Entity;

use App\Entity\Trait\IdTrait;
use App\Entity\Trait\TimestampableTrait;
use App\Repository\TikoPurchaseRepository;
use App\Wallet\Purchase\Enum\PurchaseStatus;
use DateTimeImmutable;
use NeoPHP\Package\Orm\Mapping as ORM;

#[ORM\Entity(repository: TikoPurchaseRepository::class)]
#[ORM\Index(columns: ['reference'], unique: true)]
#[ORM\Index(columns: ['status', 'createdAt'])]
class TikoPurchase
{
    use IdTrait;
    use TimestampableTrait;

    #[ORM\Column(length: 20)]
    private string $reference = '';

    #[ORM\ManyToOne(User::class, nullable: false, onDelete: 'CASCADE')]
    private ?User $user = null;

    #[ORM\Column]
    private int $tikos = 0;

    #[ORM\Column]
    private int $price = 0;

    #[ORM\Column(length: 3)]
    private string $currency = '';

    #[ORM\Column(length: 20)]
    private PurchaseStatus $status = PurchaseStatus::Pending;

    #[ORM\Column]
    private bool $live = false;

    #[ORM\Column(length: 255, nullable: true)]
    private ?string $sessionId = null;

    #[ORM\Column(length: 255, nullable: true)]
    private ?string $paymentId = null;

    #[ORM\Column(nullable: true)]
    private ?DateTimeImmutable $paidAt = null;

    public function __construct(string $reference, User $user, int $tikos, int $price, string $currency, bool $live)
    {
        $this->reference = $reference;
        $this->user = $user;
        $this->tikos = $tikos;
        $this->price = $price;
        $this->currency = $currency;
        $this->live = $live;
    }

    public function getReference(): string
    {
        return $this->reference;
    }

    public function getUser(): ?User
    {
        return $this->user;
    }

    public function getTikos(): int
    {
        return $this->tikos;
    }

    public function getPrice(): int
    {
        return $this->price;
    }

    public function getCurrency(): string
    {
        return $this->currency;
    }

    public function getStatus(): PurchaseStatus
    {
        return $this->status;
    }

    public function isPaid(): bool
    {
        return $this->status === PurchaseStatus::Paid;
    }

    public function isPending(): bool
    {
        return $this->status === PurchaseStatus::Pending;
    }

    public function isLive(): bool
    {
        return $this->live;
    }

    public function getSessionId(): ?string
    {
        return $this->sessionId;
    }

    public function setSessionId(string $sessionId): static
    {
        $this->sessionId = $sessionId;

        return $this;
    }

    public function getPaymentId(): ?string
    {
        return $this->paymentId;
    }

    public function getPaidAt(): ?DateTimeImmutable
    {
        return $this->paidAt;
    }

    public function markPaid(?string $paymentId): static
    {
        $this->status = PurchaseStatus::Paid;
        $this->paymentId = $paymentId;
        $this->paidAt = new DateTimeImmutable();

        return $this;
    }

    public function markExpired(): static
    {
        $this->status = PurchaseStatus::Expired;

        return $this;
    }
}
