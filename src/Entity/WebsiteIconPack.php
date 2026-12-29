<?php

declare(strict_types=1);

namespace App\Entity;

use App\Entity\Trait\EnabledTrait;
use App\Entity\Trait\IdTrait;
use App\Entity\Trait\TimestampableTrait;
use App\Repository\WebsiteIconPackRepository;
use NeoPHP\Package\Orm\Mapping as ORM;

#[ORM\Entity(repository: WebsiteIconPackRepository::class)]
#[ORM\Index(columns: ['slug'], unique: true)]
class WebsiteIconPack
{
    use IdTrait;
    use TimestampableTrait;
    use EnabledTrait;

    #[ORM\Column(length: 40)]
    private string $slug = '';

    #[ORM\Column(length: 100)]
    private string $name = '';

    #[ORM\Column(length: 255, nullable: true)]
    private ?string $source = null;

    #[ORM\Column(length: 30, nullable: true)]
    private ?string $version = null;

    #[ORM\Column(length: 150, nullable: true)]
    private ?string $author = null;

    #[ORM\Column(length: 100, nullable: true)]
    private ?string $license = null;

    #[ORM\Column(length: 255, nullable: true)]
    private ?string $licenseUrl = null;

    #[ORM\Column]
    private int $total = 0;

    #[ORM\Column(type: 'json')]
    private array $samples = [];

    public function isInstalled(): bool
    {
        return $this->source !== null;
    }

    public function getSlug(): string
    {
        return $this->slug;
    }

    public function setSlug(string $slug): static
    {
        $this->slug = $slug;

        return $this;
    }

    public function getName(): string
    {
        return $this->name;
    }

    public function setName(string $name): static
    {
        $this->name = $name;

        return $this;
    }

    public function getSource(): ?string
    {
        return $this->source;
    }

    public function setSource(?string $source): static
    {
        $this->source = $source;

        return $this;
    }

    public function getVersion(): ?string
    {
        return $this->version;
    }

    public function setVersion(?string $version): static
    {
        $this->version = $version;

        return $this;
    }

    public function getAuthor(): ?string
    {
        return $this->author;
    }

    public function setAuthor(?string $author): static
    {
        $this->author = $author;

        return $this;
    }

    public function getLicense(): ?string
    {
        return $this->license;
    }

    public function setLicense(?string $license): static
    {
        $this->license = $license;

        return $this;
    }

    public function getLicenseUrl(): ?string
    {
        return $this->licenseUrl;
    }

    public function setLicenseUrl(?string $licenseUrl): static
    {
        $this->licenseUrl = $licenseUrl;

        return $this;
    }

    public function getTotal(): int
    {
        return $this->total;
    }

    public function setTotal(int $total): static
    {
        $this->total = $total;

        return $this;
    }

    public function getSamples(): array
    {
        return $this->samples;
    }

    public function setSamples(array $samples): static
    {
        $this->samples = $samples;

        return $this;
    }
}
