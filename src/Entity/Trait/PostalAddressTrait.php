<?php

declare(strict_types=1);

namespace App\Entity\Trait;

use NeoPHP\Package\Orm\Mapping as ORM;

trait PostalAddressTrait
{
    #[ORM\Column(length: 100)]
    private string $firstName = '';

    #[ORM\Column(length: 100)]
    private string $lastName = '';

    #[ORM\Column(length: 150)]
    private string $address = '';

    #[ORM\Column(length: 150, nullable: true)]
    private ?string $addressExtra = null;

    #[ORM\Column(length: 12)]
    private string $postalCode = '';

    #[ORM\Column(length: 100)]
    private string $cityName = '';

    #[ORM\Column(length: 2)]
    private string $countryCode = '';

    #[ORM\Column(length: 30, nullable: true)]
    private ?string $phone = null;

    public function getFirstName(): string
    {
        return $this->firstName;
    }

    public function setFirstName(string $firstName): static
    {
        $this->firstName = trim($firstName);

        return $this;
    }

    public function getLastName(): string
    {
        return $this->lastName;
    }

    public function setLastName(string $lastName): static
    {
        $this->lastName = trim($lastName);

        return $this;
    }

    public function getAddress(): string
    {
        return $this->address;
    }

    public function setAddress(string $address): static
    {
        $this->address = trim($address);

        return $this;
    }

    public function getAddressExtra(): ?string
    {
        return $this->addressExtra;
    }

    public function setAddressExtra(?string $addressExtra): static
    {
        $this->addressExtra = $addressExtra;

        return $this;
    }

    public function getPostalCode(): string
    {
        return $this->postalCode;
    }

    public function setPostalCode(string $postalCode): static
    {
        $this->postalCode = trim($postalCode);

        return $this;
    }

    public function getCityName(): string
    {
        return $this->cityName;
    }

    public function setCityName(string $cityName): static
    {
        $this->cityName = trim($cityName);

        return $this;
    }

    public function getCountryCode(): string
    {
        return $this->countryCode;
    }

    public function setCountryCode(string $countryCode): static
    {
        $this->countryCode = trim($countryCode);

        return $this;
    }

    public function getPhone(): ?string
    {
        return $this->phone;
    }

    public function setPhone(?string $phone): static
    {
        $this->phone = $phone;

        return $this;
    }

    public function getRecipientName(): string
    {
        return trim($this->firstName . ' ' . $this->lastName);
    }

    public function getAddressLines(): array
    {
        return array_values(array_filter([
            $this->getRecipientName(),
            $this->address,
            $this->addressExtra,
            trim($this->postalCode . ' ' . $this->cityName),
        ], static fn (?string $line): bool => $line !== null && $line !== ''));
    }
}
