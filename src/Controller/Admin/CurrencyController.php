<?php

declare(strict_types=1);

namespace App\Controller\Admin;

use App\Access\Enum\AdminPermission;
use App\Controller\AdminBaseController;
use App\Controller\AjaxController;
use App\Form\Admin\Currency\CurrencyForm;
use App\Repository\WebsiteCurrencyRepository;
use App\Shared\Exception\RuntimeException;
use App\Website\Currencies;
use App\Website\CurrencyManager;
use NeoPHP\Component\Csrf\Attribute\Csrf;
use NeoPHP\Component\Http\Request\Request;
use NeoPHP\Component\Http\Response\Response;
use NeoPHP\Component\Routing\Attribute\Route;
use NeoPHP\Package\Security\Attribute\IsGranted;

#[Route('/currencies', name: 'currency_')]
#[IsGranted(AdminPermission::Currencies->value)]
class CurrencyController extends AdminBaseController
{
    #[Route('', name: 'index', methods: ['GET'])]
    public function index(): Response
    {
        $rows = $this->get(WebsiteCurrencyRepository::class)->findBy([], ['position' => 'ASC', 'code' => 'ASC']);
        $names = [];

        foreach ($rows as $currency) {
            $names[$currency->getCode()] = Currencies::name($currency->getCode(), $this->website()->locale()?->getCode());
        }

        return $this->renderPage('currency/index.html.twig', [
            'rows' => $rows,
            'names' => $names,
            'base' => $this->website()->defaultCurrency(),
        ]);
    }

    #[Route('/create', name: 'create', methods: ['GET', 'POST'])]
    public function create(Request $request): Response
    {
        $form = $this->createForm(CurrencyForm::class, ['enabled' => true, 'decimals' => 2], ['creation' => true]);

        if ($this->submit($form, $request, function (array $data): void {
            $this->currencies()->create($data);
        })) {
            $this->addFlash('success', 'currency.created');

            return $this->redirectToRoute('admin_currency_index');
        }

        return $this->renderPage('currency/create.html.twig', ['form' => $form]);
    }

    #[Route('/reorder', name: 'reorder', methods: ['POST'])]
    #[Csrf(AjaxController::CSRF_ID)]
    public function sort(Request $request): Response
    {
        return $this->reorder($request, WebsiteCurrencyRepository::class);
    }

    #[Route('/refresh', name: 'refresh', methods: ['POST'])]
    public function refresh(Request $request): Response
    {
        return $this->perform($request, 'currency.refreshed', function (): void {
            $missing = $this->currencies()->refresh();

            if ($missing !== []) {
                $this->addFlash('danger', $this->errorMessage(new RuntimeException('currency.not_covered', [
                    'codes' => implode(', ', $missing),
                ])));
            }
        }, 'admin_currency_index');
    }

    #[Route('/{id}/edit', name: 'edit', methods: ['GET', 'POST'], requirements: ['id' => self::ID_PATTERN])]
    public function edit(Request $request, int $id): Response
    {
        $currency = $this->currencies()->find($id);
        $form = $this->createForm(CurrencyForm::class, $this->currencies()->data($currency), [
            'base' => $this->currencies()->isDefault($currency),
        ]);

        if ($this->submit($form, $request, fn (array $data) => $this->currencies()->update($currency, $data))) {
            $this->addFlash('success', 'currency.saved');

            return $this->redirectToRoute('admin_currency_index');
        }

        return $this->renderPage('currency/edit.html.twig', [
            'form' => $form,
            'currency' => $currency,
            'name' => Currencies::name($currency->getCode(), $this->website()->locale()?->getCode()),
        ]);
    }

    #[Route('/{id}/delete', name: 'delete', methods: ['POST'], requirements: ['id' => self::ID_PATTERN])]
    public function delete(Request $request, int $id): Response
    {
        return $this->perform(
            $request,
            'currency.deleted',
            fn () => $this->currencies()->delete($this->currencies()->find($id)),
            'admin_currency_index',
        );
    }

    private function currencies(): CurrencyManager
    {
        return $this->get(CurrencyManager::class);
    }
}
