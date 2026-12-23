<?php

declare(strict_types=1);

namespace App\Entity;

use App\Entity\Trait\IdTrait;
use App\Entity\Trait\TimestampableTrait;
use App\Repository\TikoWithdrawalRepository;
use App\Wallet\Withdrawal\Enum\WithdrawalStatus;
use DateTimeImmutable;
use NeoPHP\Package\Orm\Mapping as ORM;

#[ORM\Entity(repository: TikoWithdrawalRepository::class)]
#[ORM\Index(columns: ['reference'], unique: true)]
#[ORM\Index(columns: ['status'])]
class TikoWithdrawal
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
    private int $fee = 0;

    #[ORM\Column(length: 3)]
    private string $currency = '';

    #[ORM\Column(length: 20)]
    private WithdrawalStatus $status = WithdrawalStatus::Pending;

    #[ORM\Column]
    private bool $live = false;

    #[ORM\Column(length: 255)]
    private string $accountId = '';

    #[ORM\Column(length: 255, nullable: true)]
    private ?string $transferId = null;

    #[ORM\Column(length: 1000, nullable: true)]
    private ?string $note = null;

    #[ORM\ManyToOne(User::class, nullable: true, onDelete: 'SET NULL')]
    private ?User $decidedBy = null;

    #[ORM\Column(nullable: true)]
    private ?DateTimeImmutable $decidedAt = null;

    public function __construct(string $reference, PayoutAccount $account, int $tikos, int $fee, string $currency)
    {
        $this->reference = $reference;
        $this->user = $account->getUser();
        $this->live = $account->isLive();
        $this->accountId = $account->getAccountId();
        $this->tikos = $tikos;
        $this->fee = $fee;
        $this->currency = $currency;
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

    public function getFee(): int
    {
        return $this->fee;
    }

    public function getAmount(): int
    {
        return $this->tikos - $this->fee;
    }

    public function getCurrency(): string
    {
        return $this->currency;
    }

    public function getStatus(): WithdrawalStatus
    {
        return $this->status;
    }

    public function isPending(): bool
    {
        return $this->status === WithdrawalStatus::Pending;
    }

    public function isLive(): bool
    {
        return $this->live;
    }

    public function getAccountId(): string
    {
        return $this->accountId;
    }

    public function getTransferId(): ?string
    {
        return $this->transferId;
    }

    public function getNote(): ?string
    {
        return $this->note;
    }

    public function getDecidedBy(): ?User
    {
        return $this->decidedBy;
    }

    public function getDecidedAt(): ?DateTimeImmutable
    {
        return $this->decidedAt;
    }

    public function markSent(string $transferId, User $author): static
    {
        $this->transferId = $transferId;

        return $this->decide(WithdrawalStatus::Sent, $author);
    }

    public function markRefused(string $note, User $author): static
    {
        $this->note = $note;

        return $this->decide(WithdrawalStatus::Refused, $author);
    }

    private function decide(WithdrawalStatus $status, User $author): static
    {
        $this->status = $status;
        $this->decidedBy = $author;
        $this->decidedAt = new DateTimeImmutable();

        return $this;
    }
}
