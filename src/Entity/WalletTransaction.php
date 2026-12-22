<?php

declare(strict_types=1);

namespace App\Entity;

use App\Entity\Trait\IdTrait;
use App\Repository\WalletTransactionRepository;
use App\Wallet\Enum\WalletTransactionType;
use DateTimeImmutable;
use NeoPHP\Package\Orm\Mapping as ORM;

#[ORM\Entity(repository: WalletTransactionRepository::class)]
#[ORM\Index(columns: ['reference'], unique: true)]
class WalletTransaction
{
    use IdTrait;

    #[ORM\ManyToOne(Wallet::class, nullable: false, onDelete: 'CASCADE')]
    private ?Wallet $wallet = null;

    #[ORM\Column(length: 20)]
    private string $reference = '';

    #[ORM\Column(length: 20)]
    private WalletTransactionType $type = WalletTransactionType::Credit;

    #[ORM\Column]
    private int $amount = 0;

    #[ORM\Column]
    private int $balanceAfter = 0;

    #[ORM\Column(length: 255, nullable: true)]
    private ?string $reason = null;

    #[ORM\ManyToOne(User::class, nullable: true, onDelete: 'SET NULL')]
    private ?User $author = null;

    #[ORM\Column]
    private ?DateTimeImmutable $createdAt = null;

    public function __construct(
        Wallet $wallet,
        string $reference,
        WalletTransactionType $type,
        int $amount,
        int $balanceAfter,
        ?string $reason = null,
        ?User $author = null,
    ) {
        $this->wallet = $wallet;
        $this->reference = $reference;
        $this->type = $type;
        $this->amount = $amount;
        $this->balanceAfter = $balanceAfter;
        $this->reason = $reason;
        $this->author = $author;
        $this->createdAt = new DateTimeImmutable();
    }

    public function getWallet(): ?Wallet
    {
        return $this->wallet;
    }

    public function getReference(): string
    {
        return $this->reference;
    }

    public function getType(): WalletTransactionType
    {
        return $this->type;
    }

    public function getAmount(): int
    {
        return $this->amount;
    }

    public function getBalanceAfter(): int
    {
        return $this->balanceAfter;
    }

    public function getBalanceBefore(): int
    {
        return $this->balanceAfter - $this->amount;
    }

    public function getReason(): ?string
    {
        return $this->reason;
    }

    public function getAuthor(): ?User
    {
        return $this->author;
    }

    public function getCreatedAt(): ?DateTimeImmutable
    {
        return $this->createdAt;
    }
}
