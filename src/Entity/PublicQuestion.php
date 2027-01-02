<?php

declare(strict_types=1);

namespace App\Entity;

use App\Entity\Trait\IdTrait;
use App\Entity\Trait\PositionTrait;
use App\Repository\PublicQuestionRepository;
use NeoPHP\Package\Orm\Mapping as ORM;

#[ORM\Entity(repository: PublicQuestionRepository::class)]
class PublicQuestion
{
    use IdTrait;
    use PositionTrait;

    #[ORM\ManyToOne(Event::class, onDelete: 'CASCADE')]
    private ?Event $event = null;

    #[ORM\ManyToOne(EventSeries::class, onDelete: 'CASCADE')]
    private ?EventSeries $series = null;

    #[ORM\ManyToOne(Establishment::class, onDelete: 'CASCADE')]
    private ?Establishment $establishment = null;

    #[ORM\ManyToOne(Provider::class, onDelete: 'CASCADE')]
    private ?Provider $provider = null;

    #[ORM\Column(length: 200)]
    private string $question = '';

    #[ORM\Column(type: 'text')]
    private string $answer = '';

    public function getEvent(): ?Event
    {
        return $this->event;
    }

    public function setEvent(?Event $event): static
    {
        $this->event = $event;

        return $this;
    }

    public function getSeries(): ?EventSeries
    {
        return $this->series;
    }

    public function setSeries(?EventSeries $series): static
    {
        $this->series = $series;

        return $this;
    }

    public function getEstablishment(): ?Establishment
    {
        return $this->establishment;
    }

    public function setEstablishment(?Establishment $establishment): static
    {
        $this->establishment = $establishment;

        return $this;
    }

    public function getProvider(): ?Provider
    {
        return $this->provider;
    }

    public function setProvider(?Provider $provider): static
    {
        $this->provider = $provider;

        return $this;
    }

    public function getQuestion(): string
    {
        return $this->question;
    }

    public function setQuestion(string $question): static
    {
        $this->question = trim($question);

        return $this;
    }

    public function getAnswer(): string
    {
        return $this->answer;
    }

    public function setAnswer(string $answer): static
    {
        $this->answer = trim($answer);

        return $this;
    }
}
