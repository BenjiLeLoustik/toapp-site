<?php

declare(strict_types=1);

namespace App\Entity;

use App\Entity\Trait\EnabledTrait;
use App\Entity\Trait\IdTrait;
use App\Entity\Trait\PositionTrait;
use App\Entity\Trait\TimestampableTrait;
use App\Repository\WebsiteCurrencyRepository;
use DateTimeImmutable;
use NeoPHP\Package\Orm\Mapping as ORM;

#[ORM\Entity(repository: WebsiteCurrencyRepository::class)]
class WebsiteCurrency
{
    use IdTrait;
    use TimestampableTrait;
    use EnabledTrait;
    use PositionTrait;

    #[ORM\Column(length: 10, unique: true)]
    private string $code = '';

    #[ORM\Column(type: 'smallint')]
    private int $decimals = 2;

    #[ORM\Column(length: 10, nullable: true)]
    private ?string $symbol = null;

    #[ORM\Column(type: 'decimal', precision: 20, scale: 10)]
    private string $rate = '1.0000000000';

    #[ORM\Column(nullable: true)]
    private ?DateTimeImmutable $rateUpdatedAt = null;

    public function getCode(): string
    {
        return $this->code;
    }

    public function setCode(string $code): static
    {
        $this->code = strtoupper(trim($code));

        return $this;
    }

    public function getDecimals(): int
    {
        return $this->decimals;
    }

    public function setDecimals(int $decimals): static
    {
        $this->decimals = max(0, $decimals);

        return $this;
    }

    public function getSymbol(): ?string
    {
        return $this->symbol;
    }

    public function setSymbol(?string $symbol): static
    {
        $symbol = $symbol !== null ? trim($symbol) : null;
        $this->symbol = $symbol !== '' ? $symbol : null;

        return $this;
    }

    public function getRate(): string
    {
        return $this->rate;
    }

    public function setRate(string $rate): static
    {
        $this->rate = $rate;
        $this->rateUpdatedAt = new DateTimeImmutable();

        return $this;
    }

    public function getRateUpdatedAt(): ?DateTimeImmutable
    {
        return $this->rateUpdatedAt;
    }
}