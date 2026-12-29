<?php

declare(strict_types=1);

namespace App\Expense;

use App\Entity\Expense;
use App\Expense\Enum\ExpenseCategory;
use App\Expense\Enum\ExpenseRecurrence;
use App\Helper\MoneyHelper;
use App\Repository\ExpenseRepository;
use App\Shared\Exception\NotFoundException;
use App\Wallet\TikoFormatter;
use DateTimeImmutable;

class ExpenseManager
{
    public function __construct(
        private ExpenseRepository $expenses,
    ) {
    }

    public function find(int $id): Expense
    {
        return $this->expenses->find($id) ?? throw new NotFoundException('expense.not_found');
    }

    public function data(Expense $expense): array
    {
        return [
            'name' => $expense->getName(),
            'category' => $expense->getCategory()->value,
            'amount' => MoneyHelper::fromMinor($expense->getAmount(), TikoFormatter::DECIMALS),
            'recurrence' => $expense->getRecurrence()->value,
            'spentOn' => $expense->getSpentOn(),
            'endsOn' => $expense->getEndsOn(),
        ];
    }

    public function save(Expense $expense, array $data): array
    {
        $recurrence = ExpenseRecurrence::from((string) $data['recurrence']);
        $start = $data['spentOn'];
        $end = $recurrence === ExpenseRecurrence::Once ? null : ($data['endsOn'] ?? null);

        if ($end !== null && $end < $start) {
            return ['endsOn' => 'admin.expense_end'];
        }

        $this->expenses->save(
            $expense
                ->setName((string) $data['name'])
                ->setCategory(ExpenseCategory::from((string) $data['category']))
                ->setAmount(MoneyHelper::toMinor($data['amount'], TikoFormatter::DECIMALS))
                ->setRecurrence($recurrence)
                ->setSpentOn($start)
                ->setEndsOn($end),
            true,
        );

        return [];
    }

    public function delete(Expense $expense): void
    {
        $this->expenses->delete($expense, true);
    }

    public function byDay(DateTimeImmutable $until): array
    {
        $days = [];

        foreach ($this->expenses->findAll() as $expense) {
            foreach ($expense->occurrences($until) as $day) {
                $days[$day] = ($days[$day] ?? 0) + $expense->getAmount();
            }
        }

        return $days;
    }

    public function summary(): array
    {
        $today = new DateTimeImmutable('today');
        $days = $this->byDay($today);
        $sum = static fn (string $prefix): int => array_sum(array_filter(
            $days,
            static fn (string $day): bool => str_starts_with($day, $prefix),
            ARRAY_FILTER_USE_KEY,
        ));

        return ['month' => $sum($today->format('Y-m')), 'year' => $sum($today->format('Y-')), 'total' => array_sum($days)];
    }
}
