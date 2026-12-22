<?php

declare(strict_types=1);

namespace App\Entity;

use App\Entity\Trait\EnabledTrait;
use App\Entity\Trait\IdTrait;
use App\Entity\Trait\PositionTrait;
use App\Entity\Trait\TimestampableTrait;
use App\Helper\StringHelper;
use App\Repository\WebsiteLocaleRepository;
use App\Shared\Enum\TextDirection;
use Locale;
use NeoPHP\Package\Orm\Mapping as ORM;

#[ORM\Entity(repository: WebsiteLocaleRepository::class)]
class WebsiteLocale
{
    use IdTrait;
    use TimestampableTrait;
    use EnabledTrait;
    use PositionTrait;

    #[ORM\Column(length: 10, unique: true)]
    private string $code = '';

    #[ORM\Column(length: 3, nullable: true)]
    private ?TextDirection $textDirection = null;

    public function getCode(): string
    {
        return $this->code;
    }

    public function setCode(string $code): static
    {
        $this->code = Locale::canonicalize(trim($code)) ?? trim($code);

        return $this;
    }

    public function getTextDirection(): ?TextDirection
    {
        return $this->textDirection;
    }

    public function setTextDirection(?TextDirection $textDirection): static
    {
        $this->textDirection = $textDirection;

        return $this;
    }

    public function getDirection(): TextDirection
    {
        return $this->textDirection ?? TextDirection::fromLocale($this->code);
    }

    public function getNativeName(): string
    {
        return StringHelper::ucfirst(Locale::getDisplayName($this->code, $this->code));
    }
}