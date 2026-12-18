<?php

declare(strict_types=1);

namespace App\Entity;

use App\Entity\Trait\IdTrait;
use App\Entity\Trait\TimestampableTrait;
use App\Helper\StringHelper;
use App\Repository\NewsletterSubscriberRepository;
use DateTimeImmutable;
use NeoPHP\Package\Orm\Mapping as ORM;

#[ORM\Entity(repository: NewsletterSubscriberRepository::class)]
#[ORM\Index(columns: ['unsubscribedAt'])]
#[ORM\Index(columns: ['unsubscribedAt', 'digestSentAt'])]
#[ORM\Index(columns: ['sourceHash', 'createdAt'])]
class NewsletterSubscriber
{
    use IdTrait;
    use TimestampableTrait;

    private const TOKEN_BYTES = 32;

    #[ORM\Column(length: 180, unique: true)]
    private string $email = '';

    #[ORM\Column(length: 64, unique: true)]
    private string $token;

    #[ORM\Column(length: 12)]
    private string $locale = '';

    #[ORM\Column(nullable: true)]
    private ?DateTimeImmutable $unsubscribedAt = null;

    #[ORM\Column(length: 64, nullable: true)]
    private ?string $sourceHash = null;

    #[ORM\ManyToOne(Locality::class, nullable: true, onDelete: 'SET NULL')]
    private ?Locality $locality = null;

    #[ORM\Column(nullable: true)]
    private ?DateTimeImmutable $digestSentAt = null;

    public function __construct()
    {
        $this->token = StringHelper::token(self::TOKEN_BYTES);
    }

    public function getEmail(): string
    {
        return $this->email;
    }

    public function setEmail(string $email): static
    {
        $this->email = self::normalize($email);

        return $this;
    }

    public static function normalize(string $email): string
    {
        return mb_strtolower(trim($email));
    }

    public function getToken(): string
    {
        return $this->token;
    }

    public function getLocale(): string
    {
        return $this->locale;
    }

    public function setLocale(string $locale): static
    {
        $this->locale = $locale;

        return $this;
    }

    public function getUnsubscribedAt(): ?DateTimeImmutable
    {
        return $this->unsubscribedAt;
    }

    public function isSubscribed(): bool
    {
        return $this->unsubscribedAt === null;
    }

    public function subscribe(): static
    {
        $this->unsubscribedAt = null;

        return $this;
    }

    public function unsubscribe(): static
    {
        $this->unsubscribedAt ??= new DateTimeImmutable();

        return $this;
    }

    public function getLocality(): ?Locality
    {
        return $this->locality;
    }

    public function setLocality(?Locality $locality): static
    {
        $this->locality = $locality;

        return $this;
    }

    public function getDigestSentAt(): ?DateTimeImmutable
    {
        return $this->digestSentAt;
    }

    public function markDigestSent(): static
    {
        $this->digestSentAt = new DateTimeImmutable();

        return $this;
    }

    public function setSourceHash(?string $sourceHash): static
    {
        $this->sourceHash = $sourceHash;

        return $this;
    }
}
