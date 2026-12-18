<?php

declare(strict_types=1);

namespace App\Entity;

use App\Entity\Trait\IdTrait;
use App\Helper\StringHelper;
use App\Repository\LocalityRepository;
use NeoPHP\Package\Orm\Mapping as ORM;

#[ORM\Entity(repository: LocalityRepository::class)]
#[ORM\Index(columns: ['countryCode', 'search'])]
#[ORM\Index(columns: ['postalCode'])]
class Locality
{
    use IdTrait;

    #[ORM\Column(length: 2)]
    private string $countryCode = '';

    #[ORM\Column(length: 20, nullable: true)]
    private ?string $postalCode = null;

    #[ORM\Column(length: 180)]
    private string $name = '';

    #[ORM\Column(length: 200)]
    private string $search = '';

    #[ORM\Column(length: 100, nullable: true)]
    private ?string $region = null;

    #[ORM\Column(length: 100, nullable: true)]
    private ?string $department = null;

    #[ORM\Column]
    private float $latitude = 0.0;

    #[ORM\Column]
    private float $longitude = 0.0;

    public static function normalize(string $value): string
    {
        return (string) preg_replace('/(^|-)st(e?)(?=-)/', '$1saint$2', StringHelper::slug($value));
    }

    public function getCountryCode(): string
    {
        return $this->countryCode;
    }

    public function getPostalCode(): ?string
    {
        return $this->postalCode;
    }

    public function getName(): string
    {
        return $this->name;
    }

    public function getRegion(): ?string
    {
        return $this->region;
    }

    public function getDepartment(): ?string
    {
        return $this->department;
    }

    public function getArea(): ?string
    {
        return $this->department ?? $this->region;
    }

    public function getLatitude(): float
    {
        return $this->latitude;
    }

    public function getLongitude(): float
    {
        return $this->longitude;
    }

    public function getLabel(): string
    {
        return $this->postalCode === null ? $this->name : sprintf('%s (%s)', $this->name, $this->postalCode);
    }
}