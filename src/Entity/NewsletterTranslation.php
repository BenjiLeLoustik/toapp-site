<?php

declare(strict_types=1);

namespace App\Entity;

use App\Entity\Trait\IdTrait;
use App\Repository\NewsletterTranslationRepository;
use NeoPHP\Package\Orm\Contract\TranslationInterface;
use NeoPHP\Package\Orm\Mapping as ORM;
use NeoPHP\Package\Orm\Translatable\TranslationTrait;

#[ORM\Entity(repository: NewsletterTranslationRepository::class)]
class NewsletterTranslation implements TranslationInterface
{
    use IdTrait;
    use TranslationTrait;

    #[ORM\Column(length: 150)]
    private string $subject = '';

    #[ORM\Column(length: 200, nullable: true)]
    private ?string $preheader = null;

    #[ORM\Column(type: 'text')]
    private string $content = '';

    public function getSubject(): string
    {
        return $this->subject;
    }

    public function setSubject(string $subject): static
    {
        $this->subject = trim(preg_replace('/\s+/u', ' ', $subject) ?? '');

        return $this;
    }

    public function getPreheader(): ?string
    {
        return $this->preheader;
    }

    public function setPreheader(?string $preheader): static
    {
        $preheader = trim((string) $preheader);
        $this->preheader = $preheader === '' ? null : $preheader;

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
}
