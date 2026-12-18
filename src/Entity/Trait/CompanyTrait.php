<?php

declare(strict_types=1);

namespace App\Entity\Trait;

use NeoPHP\Package\Orm\Mapping as ORM;

trait CompanyTrait
{
    #[ORM\Column(length: 150, nullable: true)]
    private ?string $companyName = null;

    #[ORM\Column(length: 100, nullable: true)]
    private ?string $companyLegalForm = null;

    #[ORM\Column(length: 50, nullable: true)]
    private ?string $companyCapital = null;

    #[ORM\Column(length: 20, nullable: true)]
    private ?string $companySiret = null;

    #[ORM\Column(length: 100, nullable: true)]
    private ?string $companyRegister = null;

    #[ORM\Column(length: 20, nullable: true)]
    private ?string $companyVat = null;

    #[ORM\Column(length: 300, nullable: true)]
    private ?string $companyAddress = null;

    #[ORM\Column(length: 30, nullable: true)]
    private ?string $companyPhone = null;

    #[ORM\Column(length: 150, nullable: true)]
    private ?string $publicationDirector = null;

    #[ORM\Column(length: 150, nullable: true)]
    private ?string $hostName = null;

    #[ORM\Column(length: 300, nullable: true)]
    private ?string $hostAddress = null;

    #[ORM\Column(length: 30, nullable: true)]
    private ?string $hostPhone = null;

    public function getCompanyName(): ?string
    {
        return $this->companyName;
    }

    public function setCompanyName(?string $companyName): static
    {
        $this->companyName = $companyName;

        return $this;
    }

    public function getCompanyLegalForm(): ?string
    {
        return $this->companyLegalForm;
    }

    public function setCompanyLegalForm(?string $companyLegalForm): static
    {
        $this->companyLegalForm = $companyLegalForm;

        return $this;
    }

    public function getCompanyCapital(): ?string
    {
        return $this->companyCapital;
    }

    public function setCompanyCapital(?string $companyCapital): static
    {
        $this->companyCapital = $companyCapital;

        return $this;
    }

    public function getCompanySiret(): ?string
    {
        return $this->companySiret;
    }

    public function setCompanySiret(?string $companySiret): static
    {
        $this->companySiret = $companySiret;

        return $this;
    }

    public function getCompanyRegister(): ?string
    {
        return $this->companyRegister;
    }

    public function setCompanyRegister(?string $companyRegister): static
    {
        $this->companyRegister = $companyRegister;

        return $this;
    }

    public function getCompanyVat(): ?string
    {
        return $this->companyVat;
    }

    public function setCompanyVat(?string $companyVat): static
    {
        $this->companyVat = $companyVat;

        return $this;
    }

    public function getCompanyAddress(): ?string
    {
        return $this->companyAddress;
    }

    public function setCompanyAddress(?string $companyAddress): static
    {
        $this->companyAddress = $companyAddress;

        return $this;
    }

    public function getCompanyPhone(): ?string
    {
        return $this->companyPhone;
    }

    public function setCompanyPhone(?string $companyPhone): static
    {
        $this->companyPhone = $companyPhone;

        return $this;
    }

    public function getPublicationDirector(): ?string
    {
        return $this->publicationDirector;
    }

    public function setPublicationDirector(?string $publicationDirector): static
    {
        $this->publicationDirector = $publicationDirector;

        return $this;
    }

    public function getHostName(): ?string
    {
        return $this->hostName;
    }

    public function setHostName(?string $hostName): static
    {
        $this->hostName = $hostName;

        return $this;
    }

    public function getHostAddress(): ?string
    {
        return $this->hostAddress;
    }

    public function setHostAddress(?string $hostAddress): static
    {
        $this->hostAddress = $hostAddress;

        return $this;
    }

    public function getHostPhone(): ?string
    {
        return $this->hostPhone;
    }

    public function setHostPhone(?string $hostPhone): static
    {
        $this->hostPhone = $hostPhone;

        return $this;
    }
}
