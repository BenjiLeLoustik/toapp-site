<?php

declare(strict_types=1);

namespace App\Controller\Admin;

use App\Access\Enum\AdminPermission;
use App\Controller\AdminBaseController;
use App\Controller\AjaxController;
use App\Form\Admin\Locale\LocaleCreateForm;
use App\Form\Admin\Locale\LocaleEditForm;
use App\Repository\WebsiteLocaleRepository;
use App\Website\LocaleManager;
use NeoPHP\Component\Csrf\Attribute\Csrf;
use NeoPHP\Component\Http\Request\Request;
use NeoPHP\Component\Http\Response\Response;
use NeoPHP\Component\Routing\Attribute\Route;
use NeoPHP\Package\Security\Attribute\IsGranted;

#[Route('/locales', name: 'locale_')]
#[IsGranted(AdminPermission::Locales->value)]
class LocaleController extends AdminBaseController
{
    #[Route('', name: 'index', methods: ['GET'])]
    public function index(): Response
    {
        return $this->renderPage('locale/index.html.twig', [
            'rows' => $this->get(WebsiteLocaleRepository::class)->findBy([], ['position' => 'ASC', 'code' => 'ASC']),
            'source' => $this->locales()->source(),
        ]);
    }

    #[Route('/create', name: 'create', methods: ['GET', 'POST'])]
    public function create(Request $request): Response
    {
        $form = $this->createForm(LocaleCreateForm::class, ['enabled' => true]);

        if ($this->submit($form, $request, function (array $data): void {
            $this->localeManager()->create($data);
        })) {
            $this->addFlash('success', 'locale.created');

            return $this->redirectToRoute('admin_locale_index');
        }

        return $this->renderPage('locale/create.html.twig', ['form' => $form]);
    }

    #[Route('/reorder', name: 'reorder', methods: ['POST'])]
    #[Csrf(AjaxController::CSRF_ID)]
    public function sort(Request $request): Response
    {
        return $this->reorder($request, WebsiteLocaleRepository::class);
    }

    #[Route('/{id}/edit', name: 'edit', methods: ['GET', 'POST'], requirements: ['id' => self::ID_PATTERN])]
    public function edit(Request $request, int $id): Response
    {
        $locale = $this->localeManager()->find($id);
        $form = $this->createForm(LocaleEditForm::class, $this->localeManager()->data($locale));

        if ($this->submit($form, $request, fn (array $data) => $this->localeManager()->update($locale, $data))) {
            $this->addFlash('success', 'locale.saved');

            return $this->redirectToRoute('admin_locale_index');
        }

        return $this->renderPage('locale/edit.html.twig', ['form' => $form, 'locale' => $locale]);
    }

    #[Route('/{id}/delete', name: 'delete', methods: ['POST'], requirements: ['id' => self::ID_PATTERN])]
    public function delete(Request $request, int $id): Response
    {
        return $this->perform(
            $request,
            'locale.deleted',
            fn () => $this->localeManager()->delete($this->localeManager()->find($id)),
            'admin_locale_index',
        );
    }

    private function localeManager(): LocaleManager
    {
        return $this->get(LocaleManager::class);
    }
}
