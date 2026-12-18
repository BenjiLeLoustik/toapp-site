<?php

declare(strict_types=1);

namespace App\Controller\Admin;

use App\Access\Enum\AdminPermission;
use App\Contact\ContactDetailManager;
use App\Controller\AdminBaseController;
use App\Controller\AjaxController;
use App\Form\Admin\ContactDetail\ContactDetailCreateForm;
use App\Form\Admin\ContactDetail\ContactDetailEditForm;
use App\Repository\ContactDetailRepository;
use NeoPHP\Component\Csrf\Attribute\Csrf;
use NeoPHP\Component\Http\Request\Request;
use NeoPHP\Component\Http\Response\Response;
use NeoPHP\Component\Routing\Attribute\Route;
use NeoPHP\Package\Security\Attribute\IsGranted;

#[Route('/contact-details', name: 'detail_')]
#[IsGranted(AdminPermission::ContactDetails->value)]
class ContactDetailController extends AdminBaseController
{
    #[Route('', name: 'index', methods: ['GET'])]
    public function index(): Response
    {
        return $this->renderPage('detail/index.html.twig', [
            'rows' => $this->get(ContactDetailRepository::class)->findAllForAdmin(),
            'locales' => $this->locales()->all(),
        ]);
    }

    #[Route('/create', name: 'create', methods: ['GET', 'POST'])]
    public function create(Request $request): Response
    {
        $form = $this->createForm(ContactDetailCreateForm::class, $this->details()->defaults());
        $detail = null;

        if ($this->submit($form, $request, function (array $data) use (&$detail): array {
            $errors = $this->fieldErrors($data);

            if ($errors === []) {
                $detail = $this->details()->create($data);
            }

            return $errors;
        })) {
            $this->addFlash('success', 'detail.created');

            return $this->redirectToRoute('admin_detail_edit', ['id' => $detail->getId()]);
        }

        return $this->renderPage('detail/create.html.twig', [
            'form' => $form,
            'locale' => $this->locales()->get($this->locales()->source()),
        ]);
    }

    #[Route('/reorder', name: 'reorder', methods: ['POST'])]
    #[Csrf(AjaxController::CSRF_ID)]
    public function sort(Request $request): Response
    {
        return $this->reorder($request, ContactDetailRepository::class);
    }

    #[Route('/{id}/edit', name: 'edit', methods: ['GET', 'POST'], requirements: ['id' => self::ID_PATTERN])]
    public function edit(Request $request, int $id): Response
    {
        $detail = $this->details()->find($id);
        $form = $this->createForm(ContactDetailEditForm::class, $this->details()->settings($detail));

        if ($this->submit($form, $request, function (array $data) use ($detail): array {
            $errors = $this->fieldErrors($data);

            if ($errors === []) {
                $this->details()->updateSettings($detail, $data);
            }

            return $errors;
        })) {
            $this->addFlash('success', 'detail.saved');

            return $this->redirectToRoute('admin_detail_edit', ['id' => $id]);
        }

        return $this->renderPage('detail/edit.html.twig', [
            'detail' => $detail,
            'form' => $form,
            'locales' => $this->locales()->all(),
        ]);
    }

    #[Route('/{id}/toggle', name: 'toggle', methods: ['POST'], requirements: ['id' => self::ID_PATTERN])]
    public function toggle(Request $request, int $id): Response
    {
        $enabled = $request->request->getString('enabled') === '1';

        return $this->perform(
            $request,
            $enabled ? 'detail.shown' : 'detail.hidden',
            fn () => $this->details()->setEnabled($this->details()->find($id), $enabled),
            'admin_detail_index',
        );
    }

    #[Route('/{id}/delete', name: 'delete', methods: ['POST'], requirements: ['id' => self::ID_PATTERN])]
    public function delete(Request $request, int $id): Response
    {
        return $this->perform(
            $request,
            'detail.deleted',
            fn () => $this->details()->delete($this->details()->find($id)),
            'admin_detail_index',
        );
    }

    private function fieldErrors(array $data): array
    {
        return array_map(fn (string $key): string => $this->translate($key, [], 'exception'), $this->details()->errors($data));
    }

    private function details(): ContactDetailManager
    {
        return $this->get(ContactDetailManager::class);
    }
}
