<?php

declare(strict_types=1);

namespace App\Entity;

use App\Entity\Trait\IdTrait;
use App\Entity\Trait\TimestampableTrait;
use NeoPHP\Package\Orm\Contract\TranslationInterface;
use NeoPHP\Package\Orm\Mapping as ORM;
use NeoPHP\Package\Orm\Translatable\TranslationTrait;

#[ORM\Entity]
class WebsitePageTranslation implements TranslationInterface
{
    use IdTrait;
    use TimestampableTrait;
    use TranslationTrait;

    #[ORM\Column(length: 100)]
    private string $title = '';

    #[ORM\Column(length: 160)]
    private string $description = '';

    #[ORM\Column(type: 'text')]
    private string $content = '';

    public function getTitle(): string
    {
        return $this->title;
    }

    public function setTitle(string $title): static
    {
        $this->title = trim($title);

        return $this;
    }

    public function getDescription(): string
    {
        return $this->description;
    }

    public function setDescription(string $description): static
    {
        $this->description = trim($description);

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
