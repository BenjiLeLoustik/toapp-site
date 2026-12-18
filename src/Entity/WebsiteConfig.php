<?php

declare(strict_types=1);

namespace App\Entity;

use App\Entity\Trait\CompanyTrait;
use App\Entity\Trait\IdTrait;
use App\Entity\Trait\TimestampableTrait;
use App\Repository\WebsiteConfigRepository;
use App\Shared\Enum\DistanceUnit;
use App\Website\Period\Enum\Period;
use App\Website\Period\PeriodRange;
use NeoPHP\Package\Orm\Contract\TranslatableInterface;
use NeoPHP\Package\Orm\Mapping as ORM;
use NeoPHP\Package\Orm\Translatable\TranslatableTrait;

#[ORM\Entity(repository: WebsiteConfigRepository::class)]
class WebsiteConfig implements TranslatableInterface
{
    use CompanyTrait;
    use IdTrait;
    use TimestampableTrait;
    use TranslatableTrait;

    #[ORM\Column(length: 100)]
    private string $name = '';

    #[ORM\Column(length: 64)]
    private string $timezone = 'Europe/Paris';

    #[ORM\Column(length: 2)]
    private DistanceUnit $distanceUnit = DistanceUnit::Kilometer;

    #[ORM\Column(type: 'smallint')]
    private int $searchRadius = 25;

    #[ORM\Column(nullable: true)]
    private ?string $logoPath = null;

    #[ORM\Column(nullable: true)]
    private ?string $faviconPath = null;

    #[ORM\Column]
    private array $periods = [
        'day' => ['start' => '07:00', 'end' => '17:00'],
        'night' => ['start' => '17:00', 'end' => '07:00'],
    ];

    #[ORM\ManyToOne(WebsiteLocale::class, onDelete: 'SET NULL')]
    private ?WebsiteLocale $defaultLocale = null;

    #[ORM\ManyToOne(WebsiteCurrency::class, onDelete: 'SET NULL')]
    private ?WebsiteCurrency $defaultCurrency = null;

    public function getName(): string
    {
        return $this->name;
    }

    public function setName(string $name): static
    {
        $this->name = trim($name);

        return $this;
    }

    public function getTimezone(): string
    {
        return $this->timezone;
    }

    public function setTimezone(string $timezone): static
    {
        $this->timezone = $timezone;

        return $this;
    }

    public function getDistanceUnit(): DistanceUnit
    {
        return $this->distanceUnit;
    }

    public function setDistanceUnit(DistanceUnit $distanceUnit): static
    {
        $this->distanceUnit = $distanceUnit;

        return $this;
    }

    public function getSearchRadius(): int
    {
        return $this->searchRadius;
    }

    public function setSearchRadius(int $searchRadius): static
    {
        $this->searchRadius = max(1, $searchRadius);

        return $this;
    }

    public function getLogoPath(): ?string
    {
        return $this->logoPath;
    }

    public function setLogoPath(?string $logoPath): static
    {
        $this->logoPath = $logoPath;

        return $this;
    }

    public function getFaviconPath(): ?string
    {
        return $this->faviconPath;
    }

    public function setFaviconPath(?string $faviconPath): static
    {
        $this->faviconPath = $faviconPath;

        return $this;
    }

    public function getPeriods(): array
    {
        return $this->periods;
    }

    public function getPeriodRange(Period $period): PeriodRange
    {
        return PeriodRange::fromArray($this->periods[$period->value] ?? $period->defaultRange());
    }

    public function setPeriodRange(Period $period, PeriodRange $range): static
    {
        $this->periods[$period->value] = $range->toArray();

        return $this;
    }

    public function getDefaultLocale(): ?WebsiteLocale
    {
        return $this->defaultLocale;
    }

    public function setDefaultLocale(?WebsiteLocale $defaultLocale): static
    {
        $this->defaultLocale = $defaultLocale;

        return $this;
    }

    public function getDefaultCurrency(): ?WebsiteCurrency
    {
        return $this->defaultCurrency;
    }

    public function setDefaultCurrency(?WebsiteCurrency $defaultCurrency): static
    {
        $this->defaultCurrency = $defaultCurrency;

        return $this;
    }
}