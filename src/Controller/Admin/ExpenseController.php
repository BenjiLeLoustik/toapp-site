<?php

declare(strict_types=1);

namespace App\Controller\Admin;

use App\Access\Enum\AdminPermission;
use App\Controller\AdminBaseController;
use App\Entity\Expense;
use App\Expense\Enum\ExpenseCategory;
use App\Expense\Enum\ExpenseRecurrence;
use App\Expense\ExpenseManager;
use App\Form\Admin\Expense\ExpenseForm;
use App\Repository\ExpenseRepository;
use App\Shared\Pagination\Paginator;
use App\Wallet\Enum\HistoryPeriod;
use App\Wallet\TikoFormatter;
use DateTimeImmutable;
use NeoPHP\Component\Http\Request\Request;
use NeoPHP\Component\Http\Response\Response;
use NeoPHP\Component\Routing\Attribute\Route;
use NeoPHP\Package\Security\Attribute\IsGranted;

#[Route('/expenses', name: 'expense_')]
#[IsGranted(AdminPermission::Expenses->value)]
class ExpenseController extends AdminBaseController
{
    #[Route('', name: 'index', methods: ['GET'])]
    public function index(Request $request, ExpenseRepository $expenses): Response
    {
        $query = trim($request->query->getString('q'));
        $category = ExpenseCategory::tryFrom($request->query->getString('category'));
        $recurrence = ExpenseRecurrence::tryFrom($request->query->getString('recurrence'));
        $period = HistoryPeriod::tryFrom($request->query->getString('period'));
        $page = $this->get(Paginator::class)->paginate(
            $expenses->createSearchQuery($query, $category, $recurrence, $period?->since()),
            $this->pageNumber($request),
            $this->pageSize($request),
        );

        return $this->renderPage('expense/index.html.twig', [
            'rows' => $page->getItems(),
            'page' => $page,
            'query' => $query,
            'category' => $category?->value ?? '',
            'categories' => ExpenseCategory::cases(),
            'recurrence' => $recurrence?->value ?? '',
            'recurrences' => ExpenseRecurrence::cases(),
            'period' => $period?->value ?? '',
            'periods' => HistoryPeriod::cases(),
            'summary' => $this->expenses()->summary(),
            'currency' => TikoFormatter::VALUE_CURRENCY,
        ]);
    }

    #[Route('/create', name: 'create', methods: ['GET', 'POST'])]
    public function create(Request $request): Response
    {
        $form = $this->createForm(ExpenseForm::class, [
            'category' => ExpenseCategory::Production->value,
            'recurrence' => ExpenseRecurrence::Once->value,
            'spentOn' => new DateTimeImmutable('today'),
        ]);

        if ($this->submit($form, $request, fn (array $data): array => $this->expenses()->save(new Expense(), $data))) {
            $this->addFlash('success', 'expense.created');

            return $this->redirectToRoute('admin_expense_index');
        }

        return $this->renderPage('expense/create.html.twig', ['form' => $form]);
    }

    #[Route('/{id}/edit', name: 'edit', methods: ['GET', 'POST'], requirements: ['id' => self::ID_PATTERN])]
    public function edit(Request $request, int $id): Response
    {
        $expense = $this->expenses()->find($id);
        $form = $this->createForm(ExpenseForm::class, $this->expenses()->data($expense));

        if ($this->submit($form, $request, fn (array $data): array => $this->expenses()->save($expense, $data))) {
            $this->addFlash('success', 'expense.saved');

            return $this->redirectToRoute('admin_expense_index');
        }

        return $this->renderPage('expense/edit.html.twig', ['form' => $form, 'expense' => $expense]);
    }

    #[Route('/{id}/delete', name: 'delete', methods: ['POST'], requirements: ['id' => self::ID_PATTERN])]
    public function delete(Request $request, int $id): Response
    {
        return $this->perform(
            $request,
            'expense.deleted',
            fn () => $this->expenses()->delete($this->expenses()->find($id)),
            'admin_expense_index',
        );
    }

    private function expenses(): ExpenseManager
    {
        return $this->get(ExpenseManager::class);
    }
}
