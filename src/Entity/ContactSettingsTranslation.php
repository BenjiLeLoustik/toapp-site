<?php

declare(strict_types=1);

namespace App\Entity;

use App\Entity\Trait\IdTrait;
use NeoPHP\Package\Orm\Contract\TranslationInterface;
use NeoPHP\Package\Orm\Mapping as ORM;
use NeoPHP\Package\Orm\Translatable\TranslationTrait;

#[ORM\Entity]
class ContactSettingsTranslation implements TranslationInterface
{
    use IdTrait;
    use TranslationTrait;

    #[ORM\Column(length: 200, nullable: true)]
    private ?string $hoursNote = null;

    #[ORM\Column(length: 150)]
    private string $replySubject = '';

    #[ORM\Column(type: 'text')]
    private string $replyMessage = '';

    public function getHoursNote(): ?string
    {
        return $this->hoursNote;
    }

    public function setHoursNote(?string $hoursNote): static
    {
        $this->hoursNote = trim((string) $hoursNote) ?: null;

        return $this;
    }

    public function getReplySubject(): string
    {
        return $this->replySubject;
    }

    public function setReplySubject(string $replySubject): static
    {
        $this->replySubject = trim($replySubject);

        return $this;
    }

    public function getReplyMessage(): string
    {
        return $this->replyMessage;
    }

    public function setReplyMessage(string $replyMessage): static
    {
        $this->replyMessage = trim($replyMessage);

        return $this;
    }
}
