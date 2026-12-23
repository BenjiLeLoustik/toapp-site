<?php

declare(strict_types=1);

namespace App\Entity;

use App\Entity\Trait\IdTrait;
use App\Entity\Trait\TimestampableTrait;
use App\Repository\PayoutAccountRepository;
use NeoPHP\Package\Orm\Mapping as ORM;

#[ORM\Entity(repository: PayoutAccountRepository::class)]
#[ORM\Index(columns: ['user', 'live'], unique: true)]
class PayoutAccount
{
    use IdTrait;
    use TimestampableTrait;

    #[ORM\ManyToOne(User::class, nullable: false, onDelete: 'CASCADE')]
    private ?User $user = null;

    #[ORM\Column]
    private bool $live = false;

    #[ORM\Column(length: 255)]
    private string $accountId = '';

    #[ORM\Column]
    private bool $submitted = false;

    #[ORM\Column]
    private bool $ready = false;

    public function __construct(User $user, bool $live, string $accountId)
    {
        $this->user = $user;
        $this->live = $live;
        $this->accountId = $accountId;
    }

    public function getUser(): ?User
    {
        return $this->user;
    }

    public function isLive(): bool
    {
        return $this->live;
    }

    public function getAccountId(): string
    {
        return $this->accountId;
    }

    public function isSubmitted(): bool
    {
        return $this->submitted;
    }

    public function isReady(): bool
    {
        return $this->ready;
    }

    public function update(bool $submitted, bool $ready): static
    {
        $this->submitted = $submitted;
        $this->ready = $ready;

        return $this;
    }
}
