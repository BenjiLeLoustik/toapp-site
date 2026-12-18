<?php

declare(strict_types=1);

namespace App\Entity;

use App\Entity\Trait\IdTrait;
use App\Entity\Trait\TimestampableTrait;
use App\Repository\WebsiteMaintenanceRepository;
use DateTimeImmutable;
use NeoPHP\Component\Http\Request\Request;
use NeoPHP\Package\Orm\Contract\TranslatableInterface;
use NeoPHP\Package\Orm\Mapping as ORM;
use NeoPHP\Package\Orm\Translatable\TranslatableTrait;

#[ORM\Entity(repository: WebsiteMaintenanceRepository::class)]
#[ORM\Index(columns: ['enabled', 'startsAt', 'endsAt'])]
class WebsiteMaintenance implements TranslatableInterface
{
    use IdTrait;
    use TimestampableTrait;
    use TranslatableTrait;

    #[ORM\Column]
    private bool $enabled = false;

    #[ORM\Column(nullable: true)]
    private ?DateTimeImmutable $startsAt = null;

    #[ORM\Column(nullable: true)]
    private ?DateTimeImmutable $endsAt = null;

    #[ORM\Column]
    private array $allowedIps = [];

    public function isEnabled(): bool
    {
        return $this->enabled;
    }

    public function setEnabled(bool $enabled): static
    {
        $this->enabled = $enabled;

        return $this;
    }

    public function getStartsAt(): ?DateTimeImmutable
    {
        return $this->startsAt;
    }

    public function setStartsAt(?DateTimeImmutable $startsAt): static
    {
        $this->startsAt = $startsAt;

        return $this;
    }

    public function getEndsAt(): ?DateTimeImmutable
    {
        return $this->endsAt;
    }

    public function setEndsAt(?DateTimeImmutable $endsAt): static
    {
        $this->endsAt = $endsAt;

        return $this;
    }

    public function getAllowedIps(): array
    {
        return $this->allowedIps;
    }

    public function setAllowedIps(array $allowedIps): static
    {
        $this->allowedIps = array_values(array_unique(array_filter(array_map('trim', $allowedIps))));

        return $this;
    }

    public function allows(?string $ip): bool
    {
        if ($ip === null || $ip === '') {
            return false;
        }

        foreach ($this->allowedIps as $range) {
            if (is_string($range) && Request::ipMatches($ip, $range)) {
                return true;
            }
        }

        return false;
    }

    public function isActive(?DateTimeImmutable $now = null): bool
    {
        $now ??= new DateTimeImmutable();

        return $this->enabled
            && ($this->startsAt === null || $this->startsAt <= $now)
            && ($this->endsAt === null || $this->endsAt > $now);
    }
}