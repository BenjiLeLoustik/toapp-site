<?php

declare(strict_types=1);

namespace App\Entity;

use App\Country\Enum\LocalitiesState;
use App\Entity\Trait\EnabledTrait;
use App\Entity\Trait\IdTrait;
use App\Entity\Trait\PositionTrait;
use App\Entity\Trait\TimestampableTrait;
use App\Helper\GeoHelper;
use App\Repository\WebsiteCountryRepository;
use DateTimeImmutable;
use NeoPHP\Package\Orm\Mapping as ORM;

#[ORM\Entity(repository: WebsiteCountryRepository::class)]
class WebsiteCountry
{
    use IdTrait;
    use TimestampableTrait;
    use EnabledTrait;
    use PositionTrait;

    private const LOCALITIES_LIFETIME = '-90 days';

    #[ORM\Column(length: 2, unique: true)]
    private string $code = '';

    #[ORM\Column(nullable: true)]
    private ?DateTimeImmutable $localitiesImportedAt = null;

    public function getCode(): string
    {
        return $this->code;
    }

    public function setCode(string $code): static
    {
        $this->code = strtoupper(trim($code));

        return $this;
    }

    public function getLocalitiesImportedAt(): ?DateTimeImmutable
    {
        return $this->localitiesImportedAt;
    }

    public function setLocalitiesImportedAt(?DateTimeImmutable $localitiesImportedAt): static
    {
        $this->localitiesImportedAt = $localitiesImportedAt;

        return $this;
    }

    public function getLocalitiesState(): LocalitiesState
    {
        return match (true) {
            $this->localitiesImportedAt === null => LocalitiesState::Missing,
            $this->localitiesImportedAt < new DateTimeImmutable(self::LOCALITIES_LIFETIME) => LocalitiesState::Outdated,
            default => LocalitiesState::Current,
        };
    }

    public function getName(?string $locale = null): string
    {
        return GeoHelper::countryName($this->code, $locale);
    }
}