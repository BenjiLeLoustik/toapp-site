<?php

declare(strict_types=1);

namespace App\Controller\Admin;

use App\Access\Enum\AdminPermission;
use App\Contact\ContactSubjectManager;
use App\Controller\AdminBaseController;
use App\Controller\AjaxController;
use App\Entity\ContactSubject;
use App\Form\Admin\ContactSubject\ContactSubjectCreateForm;
use App\Form\Admin\ContactSubject\ContactSubjectEditForm;
use App\Repository\ContactMessageRepository;
use App\Repository\ContactSubjectRepository;
use NeoPHP\Component\Csrf\Attribute\Csrf;
use NeoPHP\Component\Http\Request\Request;
use NeoPHP\Component\Http\Response\Response;
use NeoPHP\Component\Routing\Attribute\Route;
use NeoPHP\Package\Security\Attribute\IsGranted;

#[Route('/contact-subjects', name: 'subject_')]
#[IsGranted(AdminPermission::ContactSubjects->value)]
class ContactSubjectController extends AdminBaseController
{
    #[Route('', name: 'index', methods: ['GET'])]
    public function index(): Response
    {
        return $this->renderPage('subject/index.html.twig', [
            'rows' => $this->get(ContactSubjectRepository::class)->findAllForAdmin(),
            'messageCounts' => $this->get(ContactMessageRepository::class)->countBySubject(),
            'locales' => $this->locales()->all(),
        ]);
    }

    #[Route('/create', name: 'create', methods: ['GET', 'POST'])]
    public function create(Request $request): Response
    {
        $form = $this->createForm(ContactSubjectCreateForm::class, ['icon' => ContactSubject::DEFAULT_ICON, 'enabled' => true]);
        $subject = null;

        if ($this->submit($form, $request, function (array $data) use (&$subject): void {
            $subject = $this->subjects()->create($data);
        })) {
            $this->addFlash('success', 'subject.created');

            return $this->redirectToRoute('admin_subject_edit', ['id' => $subject->getId()]);
        }

        return $this->renderPage('subject/create.html.twig', [
            'form' => $form,
            'locale' => $this->locales()->get($this->locales()->source()),
        ]);
    }

    #[Route('/reorder', name: 'reorder', methods: ['POST'])]
    #[Csrf(AjaxController::CSRF_ID)]
    public function sort(Request $request): Response
    {
        return $this->reorder($request, ContactSubjectRepository::class);
    }

    #[Route('/{id}/edit', name: 'edit', methods: ['GET', 'POST'], requirements: ['id' => self::ID_PATTERN])]
    public function edit(Request $request, int $id): Response
    {
        $subject = $this->subjects()->find($id);
        $form = $this->createForm(ContactSubjectEditForm::class, $this->subjects()->settings($subject));

        if ($this->submit($form, $request, fn (array $data) => $this->subjects()->updateSettings($subject, $data))) {
            $this->addFlash('success', 'subject.saved');

            return $this->redirectToRoute('admin_subject_edit', ['id' => $id]);
        }

        return $this->renderPage('subject/edit.html.twig', [
            'subject' => $subject,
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
            $enabled ? 'subject.shown' : 'subject.hidden',
            fn () => $this->subjects()->setEnabled($this->subjects()->find($id), $enabled),
            'admin_subject_index',
        );
    }

    #[Route('/{id}/delete', name: 'delete', methods: ['POST'], requirements: ['id' => self::ID_PATTERN])]
    public function delete(Request $request, int $id): Response
    {
        return $this->perform(
            $request,
            'subject.deleted',
            fn () => $this->subjects()->delete($this->subjects()->find($id)),
            'admin_subject_index',
        );
    }

    private function subjects(): ContactSubjectManager
    {
        return $this->get(ContactSubjectManager::class);
    }
}
