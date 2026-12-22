<?php

declare(strict_types=1);

namespace App\Entity;

use App\Entity\Trait\IdTrait;
use App\Entity\Trait\TimestampableTrait;
use App\Repository\WalletRepository;
use NeoPHP\Package\Orm\Mapping as ORM;

#[ORM\Entity(repository: WalletRepository::class)]
#[ORM\Index(columns: ['user'], unique: true)]
class Wallet
{
    use IdTrait;
    use TimestampableTrait;

    #[ORM\ManyToOne(User::class, nullable: false, onDelete: 'CASCADE')]
    private ?User $user = null;

    #[ORM\Column]
    private int $balance = 0;

    public function __construct(User $user)
    {
        $this->user = $user;
    }

    public function getUser(): ?User
    {
        return $this->user;
    }

    public function getBalance(): int
    {
        return $this->balance;
    }
}
