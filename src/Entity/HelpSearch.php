<?php

declare(strict_types=1);

namespace App\Entity;

use App\Entity\Trait\IdTrait;
use App\Repository\HelpSearchRepository;
use DateTimeImmutable;
use NeoPHP\Package\Orm\Mapping as ORM;

#[ORM\Entity(repository: HelpSearchRepository::class)]
#[ORM\Index(columns: ['term'], unique: true)]
class HelpSearch
{
    use IdTrait;

    #[ORM\Column(length: 100)]
    private string $term = '';

    #[ORM\Column]
    private int $searches = 0;

    #[ORM\Column]
    private int $results = 0;

    #[ORM\Column]
    private ?DateTimeImmutable $searchedAt = null;

    public function getTerm(): string
    {
        return $this->term;
    }

    public function setTerm(string $term): static
    {
        $this->term = $term;

        return $this;
    }

    public function getSearches(): int
    {
        return $this->searches;
    }

    public function setSearches(int $searches): static
    {
        $this->searches = $searches;

        return $this;
    }

    public function getResults(): int
    {
        return $this->results;
    }

    public function setResults(int $results): static
    {
        $this->results = $results;

        return $this;
    }

    public function getSearchedAt(): ?DateTimeImmutable
    {
        return $this->searchedAt;
    }

    public function setSearchedAt(DateTimeImmutable $searchedAt): static
    {
        $this->searchedAt = $searchedAt;

        return $this;
    }
}
