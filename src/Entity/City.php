<?php

declare(strict_types=1);

namespace App\Entity;

use App\Entity\Trait\IdTrait;
use App\Entity\Trait\PositionTrait;
use App\Entity\Trait\TimestampableTrait;
use App\Helper\StringHelper;
use App\Repository\CityRepository;
use NeoPHP\Package\Orm\Mapping as ORM;

#[ORM\Entity(repository: CityRepository::class)]
#[ORM\Index(columns: ['countryCode', 'slug'], unique: true)]
class City
{
    use IdTrait;
    use TimestampableTrait;
    use PositionTrait;

    #[ORM\Column(length: 150)]
    private string $name = '';

    #[ORM\Column(length: 150)]
    private string $slug = '';

    #[ORM\Column(length: 2)]
    private string $countryCode = '';

    #[ORM\Column(nullable: true)]
    private ?string $imagePath = null;

    #[ORM\Column(length: 255, nullable: true)]
    private ?string $imageAuthor = null;

    #[ORM\Column(length: 60, nullable: true)]
    private ?string $imageLicense = null;

    #[ORM\Column(length: 1000, nullable: true)]
    private ?string $imageSource = null;

    #[ORM\Column]
    private bool $featured = false;

    #[ORM\Column(length: 100, nullable: true)]
    private ?string $area = null;

    public static function slugify(string $name): string
    {
        return StringHelper::slug($name) ?: substr(md5(mb_strtolower(trim($name))), 0, 12);
    }

    public function getName(): string
    {
        return $this->name;
    }

    public function setName(string $name): static
    {
        $this->name = StringHelper::ucfirst(trim($name));
        $this->slug = self::slugify($this->name);

        return $this;
    }

    public function getSlug(): string
    {
        return $this->slug;
    }

    public function setSlug(string $slug): static
    {
        $this->slug = self::slugify($slug);

        return $this;
    }

    public function getArea(): ?string
    {
        return $this->area;
    }

    public function setArea(?string $area): static
    {
        $this->area = $area;

        return $this;
    }

    public function getCountryCode(): string
    {
        return $this->countryCode;
    }

    public function setCountryCode(string $countryCode): static
    {
        $this->countryCode = strtoupper($countryCode);

        return $this;
    }

    public function getImagePath(): ?string
    {
        return $this->imagePath;
    }

    public function setImagePath(?string $imagePath): static
    {
        $this->imagePath = $imagePath;

        return $this;
    }

    public function getImageAuthor(): ?string
    {
        return $this->imageAuthor;
    }

    public function getImageLicense(): ?string
    {
        return $this->imageLicense;
    }

    public function getImageSource(): ?string
    {
        return $this->imageSource;
    }

    public function setImageCredit(?string $author, ?string $license, ?string $source): static
    {
        $this->imageAuthor = $author;
        $this->imageLicense = $license;
        $this->imageSource = $source;

        return $this;
    }

    public function isFeatured(): bool
    {
        return $this->featured;
    }

    public function setFeatured(bool $featured): static
    {
        $this->featured = $featured;

        return $this;
    }
}