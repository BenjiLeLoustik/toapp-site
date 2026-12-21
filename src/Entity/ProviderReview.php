<?php

declare(strict_types=1);

namespace App\Entity;

use App\Entity\Trait\IdTrait;
use App\Entity\Trait\TimestampableTrait;
use App\Repository\ProviderReviewRepository;
use DateTimeImmutable;
use NeoPHP\Package\Orm\Mapping as ORM;

#[ORM\Entity(repository: ProviderReviewRepository::class)]
#[ORM\Index(columns: ['request'], unique: true)]
class ProviderReview
{
    use IdTrait;
    use TimestampableTrait;

    public const MIN_RATING = 1;

    public const MAX_RATING = 5;

    #[ORM\ManyToOne(Provider::class, nullable: false, onDelete: 'CASCADE')]
    private ?Provider $provider = null;

    #[ORM\ManyToOne(User::class, nullable: false, onDelete: 'CASCADE')]
    private ?User $author = null;

    #[ORM\ManyToOne(ServiceRequest::class, nullable: false, onDelete: 'CASCADE')]
    private ?ServiceRequest $request = null;

    #[ORM\Column(type: 'smallint')]
    private int $rating = self::MAX_RATING;

    #[ORM\Column(type: 'text', nullable: true)]
    private ?string $comment = null;

    #[ORM\Column(type: 'text', nullable: true)]
    private ?string $reply = null;

    #[ORM\Column(nullable: true)]
    private ?DateTimeImmutable $repliedAt = null;

    public function getProvider(): ?Provider
    {
        return $this->provider;
    }

    public function getAuthor(): ?User
    {
        return $this->author;
    }

    public function getRequest(): ?ServiceRequest
    {
        return $this->request;
    }

    public function setRequest(ServiceRequest $request): static
    {
        $this->request = $request;
        $this->provider = $request->getProvider();
        $this->author = $request->getOrganizer();

        return $this;
    }

    public function getRating(): int
    {
        return $this->rating;
    }

    public function setRating(int $rating): static
    {
        $this->rating = $rating;

        return $this;
    }

    public function getComment(): ?string
    {
        return $this->comment;
    }

    public function setComment(?string $comment): static
    {
        $this->comment = trim((string) $comment) ?: null;

        return $this;
    }

    public function getReply(): ?string
    {
        return $this->reply;
    }

    public function getRepliedAt(): ?DateTimeImmutable
    {
        return $this->repliedAt;
    }

    public function setReply(?string $reply): static
    {
        $this->reply = trim((string) $reply) ?: null;
        $this->repliedAt = $this->reply === null ? null : new DateTimeImmutable();

        return $this;
    }
}
