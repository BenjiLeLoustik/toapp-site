<?php

declare(strict_types=1);

namespace App\Entity;

use App\Contact\Enum\ContactStatus;
use App\Entity\Trait\IdTrait;
use App\Entity\Trait\TimestampableTrait;
use App\Repository\ContactMessageRepository;
use NeoPHP\Package\Orm\Collection\ArrayCollection;
use NeoPHP\Package\Orm\Contract\CollectionInterface;
use NeoPHP\Package\Orm\Mapping as ORM;

#[ORM\Entity(repository: ContactMessageRepository::class)]
#[ORM\Index(columns: ['status'])]
#[ORM\Index(columns: ['email'])]
#[ORM\Index(columns: ['sourceHash', 'createdAt'])]
class ContactMessage
{
    use IdTrait;
    use TimestampableTrait;

    #[ORM\ManyToOne(User::class, onDelete: 'SET NULL')]
    private ?User $user = null;

    #[ORM\Column(length: 200)]
    private string $name = '';

    #[ORM\Column(length: 180)]
    private string $email = '';

    #[ORM\ManyToOne(ContactSubject::class, onDelete: 'SET NULL')]
    private ?ContactSubject $subject = null;

    #[ORM\Column(length: 150, nullable: true)]
    private ?string $subjectDetail = null;

    #[ORM\Column(type: 'text')]
    private string $message = '';

    #[ORM\Column(length: 20)]
    private ContactStatus $status = ContactStatus::Pending;

    #[ORM\Column(length: 64, nullable: true)]
    private ?string $sourceHash = null;

    #[ORM\OneToMany(ContactEntry::class, mappedBy: 'message', cascade: ['persist', 'remove'], orphanRemoval: true, orderBy: ['id' => 'DESC'])]
    private CollectionInterface $entries;

    public function __construct()
    {
        $this->entries = new ArrayCollection();
    }

    public function getUser(): ?User
    {
        return $this->user;
    }

    public function setUser(?User $user): static
    {
        $this->user = $user;

        return $this;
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

    public function getEmail(): string
    {
        return $this->email;
    }

    public function setEmail(string $email): static
    {
        $this->email = mb_strtolower(trim($email));

        return $this;
    }

    public function getSubject(): ?ContactSubject
    {
        return $this->subject;
    }

    public function setSubject(?ContactSubject $subject): static
    {
        $this->subject = $subject;

        return $this;
    }

    public function getSubjectDetail(): ?string
    {
        return $this->subjectDetail;
    }

    public function setSubjectDetail(?string $subjectDetail): static
    {
        $this->subjectDetail = trim((string) $subjectDetail) ?: null;

        return $this;
    }

    public function getTopic(): ?string
    {
        return implode(' – ', array_filter([$this->subject?->translate()?->getName(), $this->subjectDetail])) ?: null;
    }

    public function getMessage(): string
    {
        return $this->message;
    }

    public function setMessage(string $message): static
    {
        $this->message = trim($message);

        return $this;
    }

    public function getStatus(): ContactStatus
    {
        return $this->status;
    }

    public function isClosed(): bool
    {
        return $this->status === ContactStatus::Closed;
    }

    public function start(): static
    {
        if ($this->status === ContactStatus::Pending) {
            $this->status = ContactStatus::InProgress;
        }

        return $this;
    }

    public function close(): static
    {
        $this->status = ContactStatus::Closed;

        return $this;
    }

    public function reopen(): static
    {
        $this->status = ContactStatus::InProgress;

        return $this;
    }

    public function setSourceHash(?string $sourceHash): static
    {
        $this->sourceHash = $sourceHash;

        return $this;
    }

    public function getEntries(): CollectionInterface
    {
        return $this->entries;
    }

    public function addEntry(ContactEntry $entry): static
    {
        $this->entries->add($entry->setMessage($this));

        return $this;
    }
}
