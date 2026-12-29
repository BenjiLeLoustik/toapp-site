<?php

declare(strict_types=1);

namespace App\Entity;

use App\Entity\Trait\IdTrait;
use App\Entity\Trait\TimestampableTrait;
use App\Expense\Enum\ExpenseCategory;
use App\Expense\Enum\ExpenseRecurrence;
use App\Repository\ExpenseRepository;
use DateTimeImmutable;
use NeoPHP\Package\Orm\Mapping as ORM;

#[ORM\Entity(repository: ExpenseRepository::class)]
#[ORM\Index(columns: ['spentOn'])]
class Expense
{
    use IdTrait;
    use TimestampableTrait;

    #[ORM\Column(length: 150)]
    private string $name = '';

    #[ORM\Column(length: 20)]
    private ExpenseCategory $category = ExpenseCategory::Other;

    #[ORM\Column]
    private int $amount = 0;

    #[ORM\Column(length: 20)]
    private ExpenseRecurrence $recurrence = ExpenseRecurrence::Once;

    #[ORM\Column(type: 'date_immutable')]
    private ?DateTimeImmutable $spentOn = null;

    #[ORM\Column(type: 'date_immutable', nullable: true)]
    private ?DateTimeImmutable $endsOn = null;

    public function getName(): string
    {
        return $this->name;
    }

    public function setName(string $name): static
    {
        $this->name = trim($name);

        return $this;
    }

    public function getCategory(): ExpenseCategory
    {
        return $this->category;
    }

    public function setCategory(ExpenseCategory $category): static
    {
        $this->category = $category;

        return $this;
    }

    public function getAmount(): int
    {
        return $this->amount;
    }

    public function setAmount(int $amount): static
    {
        $this->amount = max(0, $amount);

        return $this;
    }

    public function getRecurrence(): ExpenseRecurrence
    {
        return $this->recurrence;
    }

    public function setRecurrence(ExpenseRecurrence $recurrence): static
    {
        $this->recurrence = $recurrence;

        return $this;
    }

    public function getSpentOn(): ?DateTimeImmutable
    {
        return $this->spentOn;
    }

    public function setSpentOn(DateTimeImmutable $spentOn): static
    {
        $this->spentOn = $spentOn;

        return $this;
    }

    public function getEndsOn(): ?DateTimeImmutable
    {
        return $this->endsOn;
    }

    public function setEndsOn(?DateTimeImmutable $endsOn): static
    {
        $this->endsOn = $endsOn;

        return $this;
    }

    public function occurrences(DateTimeImmutable $until): array
    {
        $step = $this->recurrence->months();
        $limit = min($until->format('Y-m-d'), $this->endsOn?->format('Y-m-d') ?? '9999-12-31');
        $month = $this->spentOn->modify('first day of this month');
        $day = (int) $this->spentOn->format('j');
        $dates = [];

        for ($date = $this->spentOn->format('Y-m-d'); $date <= $limit; $date = $month->format('Y-m-') . sprintf('%02d', min($day, (int) $month->format('t')))) {
            $dates[] = $date;

            if ($step === 0) {
                break;
            }

            $month = $month->modify(sprintf('+%d months', $step));
        }

        return $dates;
    }
}
