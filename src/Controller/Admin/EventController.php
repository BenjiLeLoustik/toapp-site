<?php

declare(strict_types=1);

namespace App\Controller\Admin;

use App\Access\Enum\AdminPermission;
use App\Controller\AdminBaseController;
use App\Event\Enum\EventStatus;
use App\Event\EventCanceller;
use App\Event\EventEditor;
use App\Event\EventManager;
use App\Event\EventSummary;
use App\Memory\MemoryModeration;
use App\Repository\EventReportRepository;
use App\Repository\EventRepository;
use App\Repository\EventReservationRepository;
use App\Shared\Pagination\Paginator;
use App\Shared\Exception\RuntimeException;
use NeoPHP\Component\Form\Contract\FormInterface;
use NeoPHP\Component\Http\Request\Request;
use NeoPHP\Component\Http\Response\Response;
use NeoPHP\Component\Routing\Attribute\Route;
use NeoPHP\Package\Security\Attribute\IsGranted;

#[Route('/events', name: 'event_')]
#[IsGranted(AdminPermission::Events->value)]
class EventController extends AdminBaseController
{
    private const STEP_PATTERN = '[1-4]';

    #[Route('', name: 'index', methods: ['GET'])]
    public function index(Request $request): Response
    {
        $query = trim($request->query->getString('q'));
        $status = EventStatus::tryFrom($request->query->getString('status'));
        $page = $this->get(Paginator::class)->paginate(
            $this->get(EventRepository::class)->createSearchQuery($query, $status),
            $this->pageNumber($request),
            $this->pageSize($request),
        );

        return $this->renderPage('event/index.html.twig', [
            'rows' => $page->getItems(),
            'page' => $page,
            'query' => $query,
            'status' => $status?->value ?? '',
            'statuses' => EventStatus::cases(),
        ]);
    }

    #[Route('/{id}', name: 'show', methods: ['GET'], requirements: ['id' => self::ID_PATTERN])]
    public function show(int $id): Response
    {
        $event = $this->events()->get($id);
        $reservations = $this->get(EventReservationRepository::class)->findByEvent($event);

        return $this->renderPage('event/show.html.twig', [
            'event' => $event,
            'reservations' => $reservations,
            'summary' => new EventSummary($reservations),
            'deletable' => $this->events()->canDelete($event),
            'reports' => $this->get(EventReportRepository::class)->findByEvent($event),
        ]);
    }

    #[Route('/{id}/memories', name: 'memories', methods: ['GET'], requirements: ['id' => self::ID_PATTERN])]
    public function memories(Request $request, int $id): Response
    {
        $event = $this->events()->get($id);
        $filter = in_array($request->query->getString('filter'), MemoryModeration::FILTERS, true) ? $request->query->getString('filter') : '';
        $sort = in_array($request->query->getString('sort'), MemoryModeration::SORTS, true) ? $request->query->getString('sort') : MemoryModeration::SORT_RECENT;
        $query = trim($request->query->getString('q'));

        return $this->renderPage('event/memories.html.twig', [
            'event' => $event,
            'filter' => $filter,
            'filters' => MemoryModeration::FILTERS,
            'sort' => $sort,
            'sorts' => MemoryModeration::SORTS,
            'query' => $query,
            ...$this->get(MemoryModeration::class)->overview($event, $this->pageNumber($request), $filter, $query, $sort),
        ]);
    }

    #[Route('/{id}/memories/toggle', name: 'memories_toggle', methods: ['POST'], requirements: ['id' => self::ID_PATTERN])]
    public function toggleMemories(Request $request, int $id): Response
    {
        $event = $this->events()->get($id);

        return $this->perform(
            $request,
            $event->hasMemories() ? 'event.memories.disabled' : 'event.memories.enabled',
            fn () => $this->get(MemoryModeration::class)->toggle($event),
            'admin_event_memories',
            ['id' => $id],
        );
    }

    #[Route('/{id}/memories/posts/{post}/delete', name: 'memory_post_delete', methods: ['POST'], requirements: ['id' => self::ID_PATTERN, 'post' => self::ID_PATTERN])]
    public function deleteMemoryPost(Request $request, int $id, int $post): Response
    {
        return $this->perform(
            $request,
            'event.memories.post_deleted',
            fn () => $this->get(MemoryModeration::class)->removePost($this->events()->get($id), $post),
            'admin_event_memories',
            array_filter(['id' => $id, 'filter' => $request->query->getString('filter'), 'q' => $request->query->getString('q'), 'sort' => $request->query->getString('sort'), 'page' => $request->query->getString('page')]),
        );
    }

    #[Route('/{id}/memories/comments/{comment}/delete', name: 'memory_comment_delete', methods: ['POST'], requirements: ['id' => self::ID_PATTERN, 'comment' => self::ID_PATTERN])]
    public function deleteMemoryComment(Request $request, int $id, int $comment): Response
    {
        return $this->perform(
            $request,
            'event.memories.comment_deleted',
            fn () => $this->get(MemoryModeration::class)->removeComment($this->events()->get($id), $comment),
            'admin_event_memories',
            array_filter(['id' => $id, 'filter' => $request->query->getString('filter'), 'q' => $request->query->getString('q'), 'sort' => $request->query->getString('sort'), 'page' => $request->query->getString('page')]),
        );
    }

    #[Route('/{id}/edit/{step}', name: 'edit', methods: ['GET', 'POST'], requirements: ['id' => self::ID_PATTERN, 'step' => self::STEP_PATTERN])]
    public function edit(Request $request, int $id, int $step): Response
    {
        $event = $this->events()->get($id);

        if ($event->isCancelled()) {
            return $this->redirectToRoute('admin_event_show', ['id' => $id]);
        }

        $editor = $this->get(EventEditor::class);
        $form = $this->createForm(EventEditor::STEPS[$step], $editor->data($event, $step), $step === EventEditor::STEP_INFO ? ['organizer' => $event->getOrganizer()] : []);

        if ($this->submit($form, $request, function (array $data, FormInterface $form) use ($editor, $event, $step): array {
            $errors = $editor->validate($step, $data, $event);

            if ($errors === []) {
                $failed = $this->events()->update($event, $step, $data, $form->has('cover') ? $form->get('cover')->getData() : null);

                if ($failed !== []) {
                    $this->addFlash('danger', $this->errorMessage(new RuntimeException('event.update_not_sent', [
                        'emails' => implode(', ', $failed),
                    ])));
                }
            }

            return $errors;
        })) {
            $this->addFlash('success', 'event.saved');

            return $this->redirectToRoute('admin_event_edit', ['id' => $id, 'step' => $step]);
        }

        return $this->renderPage('event/edit.html.twig', [
            'event' => $event,
            'form' => $form,
            'step' => $step,
            'steps' => array_keys(EventEditor::STEPS),
            'cover' => $event->getCoverPath(),
            'locality' => $form->has('locality') ? $editor->locality($form->get('locality')->getData()) : null,
        ]);
    }

    #[Route('/{id}/cancel', name: 'cancel', methods: ['POST'], requirements: ['id' => self::ID_PATTERN])]
    public function cancel(Request $request, int $id): Response
    {
        return $this->perform(
            $request,
            'event.cancelled',
            fn () => $this->get(EventCanceller::class)->cancel($this->events()->get($id), true),
            'admin_event_show',
            ['id' => $id],
        );
    }

    #[Route('/{id}/delete', name: 'delete', methods: ['POST'], requirements: ['id' => self::ID_PATTERN])]
    public function delete(Request $request, int $id): Response
    {
        return $this->perform(
            $request,
            'event.deleted',
            fn () => $this->events()->delete($this->events()->get($id)),
            'admin_event_index',
        );
    }

    private function events(): EventManager
    {
        return $this->get(EventManager::class);
    }
}
