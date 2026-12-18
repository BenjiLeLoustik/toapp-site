<?php

declare(strict_types=1);

namespace App\Entity;

use App\Contact\Enum\ContactEntryType;
use App\Entity\Trait\IdTrait;
use App\Entity\Trait\TimestampableTrait;
use NeoPHP\Package\Orm\Mapping as ORM;

#[ORM\Entity]
class ContactEntry
{
    use IdTrait;
    use TimestampableTrait;

    #[ORM\ManyToOne(ContactMessage::class, inversedBy: 'entries', nullable: false, onDelete: 'CASCADE')]
    private ?ContactMessage $message = null;

    #[ORM\ManyToOne(User::class, onDelete: 'SET NULL')]
    private ?User $author = null;

    #[ORM\Column(length: 20)]
    private ContactEntryType $type = ContactEntryType::Note;

    #[ORM\Column(type: 'text')]
    private string $content = '';

    #[ORM\Column]
    private bool $sent = true;

    public function getMessage(): ?ContactMessage
    {
        return $this->message;
    }

    public function setMessage(ContactMessage $message): static
    {
        $this->message = $message;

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

    public function getType(): ContactEntryType
    {
        return $this->type;
    }

    public function setType(ContactEntryType $type): static
    {
        $this->type = $type;

        return $this;
    }

    public function getContent(): string
    {
        return $this->content;
    }

    public function setContent(string $content): static
    {
        $this->content = trim($content);

        return $this;
    }

    public function isSent(): bool
    {
        return $this->sent;
    }

    public function setSent(bool $sent): static
    {
        $this->sent = $sent;

        return $this;
    }
}
