<?php

declare(strict_types=1);

namespace App\Entity;

use App\Audience\Enum\AudienceSubject;
use App\Entity\Trait\IdTrait;
use App\Repository\ContentStatRepository;
use DateTimeImmutable;
use NeoPHP\Package\Orm\Mapping as ORM;

#[ORM\Entity(repository: ContentStatRepository::class)]
#[ORM\Index(columns: ['subject', 'subjectId', 'day'], unique: true)]
#[ORM\Index(columns: ['day'])]
class ContentStat
{
    use IdTrait;

    #[ORM\Column(length: 20)]
    private AudienceSubject $subject = AudienceSubject::Event;

    #[ORM\Column]
    private int $subjectId = 0;

    #[ORM\Column(type: 'date_immutable')]
    private ?DateTimeImmutable $day = null;

    #[ORM\Column]
    private int $views = 0;

    #[ORM\Column]
    private int $shares = 0;

    public function getSubject(): AudienceSubject
    {
        return $this->subject;
    }

    public function setSubject(AudienceSubject $subject): static
    {
        $this->subject = $subject;

        return $this;
    }

    public function getSubjectId(): int
    {
        return $this->subjectId;
    }

    public function setSubjectId(int $subjectId): static
    {
        $this->subjectId = $subjectId;

        return $this;
    }

    public function getDay(): ?DateTimeImmutable
    {
        return $this->day;
    }

    public function setDay(DateTimeImmutable $day): static
    {
        $this->day = $day;

        return $this;
    }

    public function getViews(): int
    {
        return $this->views;
    }

    public function setViews(int $views): static
    {
        $this->views = $views;

        return $this;
    }

    public function getShares(): int
    {
        return $this->shares;
    }

    public function setShares(int $shares): static
    {
        $this->shares = $shares;

        return $this;
    }
}
