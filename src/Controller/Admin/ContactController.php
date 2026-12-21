<?php

declare(strict_types=1);

namespace App\Controller\Admin;

use App\Access\Enum\AdminPermission;
use App\Contact\ContactManager;
use App\Contact\Enum\ContactEntryType;
use App\Contact\Enum\ContactStatus;
use App\Controller\AdminBaseController;
use App\Form\Admin\Contact\ContactReplyForm;
use App\Repository\ContactMessageRepository;
use App\Repository\ContactSubjectRepository;
use App\Shared\Exception\RuntimeException;
use App\Shared\Pagination\Paginator;
use NeoPHP\Component\Http\Request\Request;
use NeoPHP\Component\Http\Response\Response;
use NeoPHP\Component\Routing\Attribute\Route;
use NeoPHP\Package\Security\Attribute\IsGranted;

#[Route('/contact', name: 'contact_')]
#[IsGranted(AdminPermission::Contacts->value)]
class ContactController extends AdminBaseController
{
    private const OTHERS_LIMIT = 5;

    #[Route('', name: 'index', methods: ['GET'])]
    public function index(Request $request): Response
    {
        $subjects = [];

        foreach ($this->get(ContactSubjectRepository::class)->findAllForAdmin() as $item) {
            $subjects[$item->getId()] = $item;
        }

        $query = trim($request->query->getString('q'));
        $status = ContactStatus::tryFrom($request->query->getString('status'));
        $subject = $subjects[(int) $request->query->getString('subject')] ?? null;
        $page = $this->get(Paginator::class)->paginate(
            $this->messages()->createSearchQuery($query, $status, $subject),
            $this->pageNumber($request),
            $this->pageSize($request),
        );

        return $this->renderPage('contact/index.html.twig', [
            'rows' => $page->getItems(),
            'page' => $page,
            'query' => $query,
            'status' => $status?->value ?? '',
            'statuses' => ContactStatus::cases(),
            'subject' => $subject?->getId() ?? '',
            'subjects' => $subjects,
        ]);
    }

    #[Route('/{id}', name: 'show', methods: ['GET'], requirements: ['id' => self::ID_PATTERN])]
    public function show(Request $request, int $id): Response
    {
        return $this->reply($request, $id);
    }

    #[Route('/{id}/reply', name: 'message', methods: ['POST'], requirements: ['id' => self::ID_PATTERN])]
    public function reply(Request $request, int $id): Response
    {
        $message = $this->contacts()->get($id);
        $form = $this->createForm(ContactReplyForm::class, ['type' => ContactEntryType::Reply->value], [
            'closable' => !$message->isClosed(),
        ]);

        if ($this->submit($form, $request, function (array $data) use ($message): void {
            try {
                $this->contacts()->write($message, $data, $this->getUser());
                $this->addFlash('success', 'contact.reply.saved');
            } catch (RuntimeException $exception) {
                $this->addFlash('danger', $this->errorMessage($exception));
            }
        })) {
            return $this->redirectToRoute('admin_contact_show', ['id' => $id]);
        }

        return $this->renderPage('contact/show.html.twig', [
            'message' => $message,
            'form' => $form,
            'types' => ContactEntryType::WRITABLE,
            'others' => $this->messages()->findOthers($message, self::OTHERS_LIMIT),
            'contactEmail' => $this->website()->replyEmail(),
        ]);
    }

    #[Route('/{id}/close', name: 'close', methods: ['POST'], requirements: ['id' => self::ID_PATTERN])]
    public function close(Request $request, int $id): Response
    {
        return $this->perform(
            $request,
            'contact.closed',
            fn () => $this->contacts()->close($this->contacts()->get($id), $this->getUser()),
            'admin_contact_show',
            ['id' => $id],
        );
    }

    #[Route('/{id}/reopen', name: 'reopen', methods: ['POST'], requirements: ['id' => self::ID_PATTERN])]
    public function reopen(Request $request, int $id): Response
    {
        return $this->perform(
            $request,
            'contact.reopened',
            fn () => $this->contacts()->reopen($this->contacts()->get($id), $this->getUser()),
            'admin_contact_show',
            ['id' => $id],
        );
    }

    #[Route('/{id}/delete', name: 'delete', methods: ['POST'], requirements: ['id' => self::ID_PATTERN])]
    public function delete(Request $request, int $id): Response
    {
        return $this->perform(
            $request,
            'contact.deleted',
            fn () => $this->contacts()->delete($this->contacts()->get($id)),
            'admin_contact_index',
        );
    }

    private function contacts(): ContactManager
    {
        return $this->get(ContactManager::class);
    }

    private function messages(): ContactMessageRepository
    {
        return $this->get(ContactMessageRepository::class);
    }
}
