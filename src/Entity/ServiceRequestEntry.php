<?php

declare(strict_types=1);

namespace App\Entity;

use App\Entity\Trait\IdTrait;
use App\Entity\Trait\TimestampableTrait;
use App\Provider\Request\Enum\ServiceRequestEntryType;
use App\Provider\Request\Enum\ServiceRequestParty;
use App\Repository\ServiceRequestEntryRepository;
use NeoPHP\Package\Orm\Mapping as ORM;

#[ORM\Entity(repository: ServiceRequestEntryRepository::class)]
class ServiceRequestEntry
{
    use IdTrait;
    use TimestampableTrait;

    #[ORM\ManyToOne(ServiceRequest::class, inversedBy: 'entries', nullable: false, onDelete: 'CASCADE')]
    private ?ServiceRequest $request = null;

    #[ORM\ManyToOne(User::class, onDelete: 'SET NULL')]
    private ?User $author = null;

    #[ORM\Column(length: 20, nullable: true)]
    private ?ServiceRequestParty $party = null;

    #[ORM\Column(length: 30)]
    private ServiceRequestEntryType $type = ServiceRequestEntryType::Created;

    #[ORM\Column(type: 'text', nullable: true)]
    private ?string $content = null;

    #[ORM\Column(nullable: true)]
    private ?int $amount = null;

    public function getRequest(): ?ServiceRequest
    {
        return $this->request;
    }

    public function setRequest(ServiceRequest $request): static
    {
        $this->request = $request;

        return $this;
    }

    public function getAuthor(): ?User
    {
        return $this->author;
    }

    public function setAuthor(?User $author): static
    {
        $this->author = $author;

        return $this;
    }

    public function getParty(): ?ServiceRequestParty
    {
        return $this->party;
    }

    public function setParty(?ServiceRequestParty $party): static
    {
        $this->party = $party;

        return $this;
    }

    public function getAmount(): ?int
    {
        return $this->amount;
    }

    public function setAmount(?int $amount): static
    {
        $this->amount = $amount;

        return $this;
    }

    public function getType(): ServiceRequestEntryType
    {
        return $this->type;
    }

    public function setType(ServiceRequestEntryType $type): static
    {
        $this->type = $type;

        return $this;
    }

    public function getContent(): ?string
    {
        return $this->content;
    }

    public function setContent(?string $content): static
    {
        $this->content = trim((string) $content) ?: null;

        return $this;
    }
}
