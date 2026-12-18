<?php

declare(strict_types=1);

namespace App\Entity;

use App\Contact\Enum\AutoReplyMode;
use App\Contact\OpeningHours;
use App\Entity\Trait\IdTrait;
use App\Entity\Trait\TimestampableTrait;
use App\Repository\ContactSettingsRepository;
use NeoPHP\Package\Orm\Contract\TranslatableInterface;
use NeoPHP\Package\Orm\Mapping as ORM;
use NeoPHP\Package\Orm\Translatable\TranslatableTrait;

#[ORM\Entity(repository: ContactSettingsRepository::class)]
class ContactSettings implements TranslatableInterface
{
    use IdTrait;
    use TimestampableTrait;
    use TranslatableTrait;

    #[ORM\Column(length: 180, nullable: true)]
    private ?string $email = null;

    #[ORM\Column]
    private bool $emailVisible = true;

    #[ORM\Column]
    private bool $repliesAllowed = true;

    #[ORM\Column]
    private bool $emailAsSender = false;

    #[ORM\Column]
    private bool $hoursVisible = false;

    #[ORM\Column]
    private array $hours = OpeningHours::DEFAULT;

    #[ORM\Column(length: 20)]
    private AutoReplyMode $autoReply = AutoReplyMode::Never;

    public function getEmail(): ?string
    {
        return $this->email;
    }

    public function setEmail(?string $email): static
    {
        $this->email = trim((string) $email) ?: null;

        return $this;
    }

    public function isEmailVisible(): bool
    {
        return $this->emailVisible;
    }

    public function setEmailVisible(bool $emailVisible): static
    {
        $this->emailVisible = $emailVisible;

        return $this;
    }

    public function isRepliesAllowed(): bool
    {
        return $this->repliesAllowed;
    }

    public function setRepliesAllowed(bool $repliesAllowed): static
    {
        $this->repliesAllowed = $repliesAllowed;

        return $this;
    }

    public function isEmailAsSender(): bool
    {
        return $this->emailAsSender;
    }

    public function setEmailAsSender(bool $emailAsSender): static
    {
        $this->emailAsSender = $emailAsSender;

        return $this;
    }

    public function isHoursVisible(): bool
    {
        return $this->hoursVisible;
    }

    public function setHoursVisible(bool $hoursVisible): static
    {
        $this->hoursVisible = $hoursVisible;

        return $this;
    }

    public function getHours(): OpeningHours
    {
        return new OpeningHours($this->hours);
    }

    public function setHours(array $hours): static
    {
        $this->hours = $hours;

        return $this;
    }

    public function getAutoReply(): AutoReplyMode
    {
        return $this->autoReply;
    }

    public function setAutoReply(AutoReplyMode $autoReply): static
    {
        $this->autoReply = $autoReply;

        return $this;
    }
}
