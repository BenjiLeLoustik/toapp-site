<?php

namespace App\Entity\Trait;

use DateTimeImmutable;
use NeoPHP\Package\Orm\Mapping as ORM;

trait TimestampableTrait
{
    #[ORM\Column]
    private ?DateTimeImmutable $createdAt = null;

    #[ORM\Column(nullable: true)]
    private ?DateTimeImmutable $updatedAt = null;

    #[ORM\PrePersist]
    private function initializeTimestamps(): void
    {
        $this->createdAt ??= new DateTimeImmutable();
    }

    #[ORM\PreUpdate]
    private function refreshUpdatedAt(): void
    {
        $this->updatedAt = new DateTimeImmutable();
    }

    public function getCreatedAt(): ?DateTimeImmutable
    {
        return $this->createdAt;
    }

    public function getUpdatedAt(): ?DateTimeImmutable
    {
        return $this->updatedAt;
    }

    public function getLastModifiedAt(): ?DateTimeImmutable
    {
        return $this->updatedAt ?? $this->createdAt;
    }
}