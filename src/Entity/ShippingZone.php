<?php

declare(strict_types=1);

namespace App\Entity;

use App\Entity\Trait\EnabledTrait;
use App\Entity\Trait\IdTrait;
use App\Entity\Trait\PositionTrait;
use App\Entity\Trait\TimestampableTrait;
use App\Repository\ShippingZoneRepository;
use NeoPHP\Package\Orm\Collection\ArrayCollection;
use NeoPHP\Package\Orm\Contract\CollectionInterface;
use NeoPHP\Package\Orm\Mapping as ORM;

#[ORM\Entity(repository: ShippingZoneRepository::class)]
#[ORM\Index(columns: ['enabled', 'position'])]
class ShippingZone
{
    use IdTrait;
    use TimestampableTrait;
    use PositionTrait;
    use EnabledTrait;

    #[ORM\Column(length: 100)]
    private string $name = '';

    #[ORM\Column(type: 'json')]
    private array $countries = [];

    #[ORM\Column(type: 'json')]
    private array $postalPrefixes = [];

    #[ORM\Column(type: 'json')]
    private array $excludedPrefixes = [];

    #[ORM\Column(nullable: true)]
    private ?int $freeFrom = null;

    #[ORM\Column(length: 100, nullable: true)]
    private ?string $delay = null;

    #[ORM\OneToMany(ShippingRate::class, mappedBy: 'zone', cascade: ['persist', 'remove'], orphanRemoval: true, orderBy: ['maxWeight' => 'ASC'])]
    private CollectionInterface $rates;

    public function __construct()
    {
        $this->rates = new ArrayCollection();
    }

    public function getName(): string
    {
        return $this->name;
    }

    public function setName(string $name): static
    {
        $this->name = trim($name);

        return $this;
    }

    public function getCountries(): array
    {
        return $this->countries;
    }

    public function setCountries(array $countries): static
    {
        $this->countries = array_values($countries);

        return $this;
    }

    public function getPostalPrefixes(): array
    {
        return $this->postalPrefixes;
    }

    public function setPostalPrefixes(array $postalPrefixes): static
    {
        $this->postalPrefixes = array_values($postalPrefixes);

        return $this;
    }

    public function getExcludedPrefixes(): array
    {
        return $this->excludedPrefixes;
    }

    public function setExcludedPrefixes(array $excludedPrefixes): static
    {
        $this->excludedPrefixes = array_values($excludedPrefixes);

        return $this;
    }

    public function getFreeFrom(): ?int
    {
        return $this->freeFrom;
    }

    public function setFreeFrom(?int $freeFrom): static
    {
        $this->freeFrom = $freeFrom;

        return $this;
    }

    public function getDelay(): ?string
    {
        return $this->delay;
    }

    public function setDelay(?string $delay): static
    {
        $this->delay = $delay;

        return $this;
    }

    public function getRates(): CollectionInterface
    {
        return $this->rates;
    }

    public function addRate(ShippingRate $rate): static
    {
        if (!$this->rates->contains($rate)) {
            $this->rates->add($rate);
        }

        $rate->setZone($this);

        return $this;
    }

    public function removeRate(ShippingRate $rate): static
    {
        $this->rates->removeElement($rate);

        return $this;
    }

    public function covers(string $countryCode, string $postalCode): bool
    {
        if (!in_array($countryCode, $this->countries, true)) {
            return false;
        }

        $postalCode = strtoupper(str_replace(' ', '', $postalCode));
        $matches = static fn (string $prefix): bool => str_starts_with($postalCode, $prefix);

        return ($this->postalPrefixes === [] || array_filter($this->postalPrefixes, $matches) !== [])
            && array_filter($this->excludedPrefixes, $matches) === [];
    }

    public function rateFor(int $weight): ?ShippingRate
    {
        $found = null;

        foreach ($this->rates as $rate) {
            if ($rate->getMaxWeight() >= $weight && ($found === null || $rate->getMaxWeight() < $found->getMaxWeight())) {
                $found = $rate;
            }
        }

        return $found;
    }

    public function getMaxWeight(): int
    {
        $weights = array_map(static fn (ShippingRate $rate): int => $rate->getMaxWeight(), iterator_to_array($this->rates, false));

        return $weights === [] ? 0 : max($weights);
    }
}
