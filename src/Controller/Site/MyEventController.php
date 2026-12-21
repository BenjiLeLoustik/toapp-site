<?php

declare(strict_types=1);

namespace App\Controller\Site;

use App\Controller\BaseController;
use App\Event\EventCanceller;
use App\Event\EventEditor;
use App\Event\EventManager;
use App\Repository\ServiceRequestRepository;
use App\Shared\Exception\AppException;
use App\Shared\Exception\BadRequestException;
use App\Shared\Exception\RuntimeException;
use App\Shared\Translation\ExceptionTranslator;
use Closure;
use NeoPHP\Component\Form\Model\FormError;
use NeoPHP\Component\Http\Request\Request;
use NeoPHP\Component\Http\Response\Response;
use NeoPHP\Component\Routing\Attribute\Route;
use NeoPHP\Package\Security\Attribute\IsGranted;

#[Route('/my-events', name: 'my_event_')]
#[IsGranted('IS_AUTHENTICATED')]
class MyEventController extends BaseController
{
    private const STEP_PATTERN = '[1-4]';

    public const CSRF_ID = 'my_event';

    #[Route('', name: 'index', methods: ['GET'])]
    public function index(): Response
    {
        return $this->renderPage('my_event/index.html.twig', [
            'rows' => $this->events()->overview($this->getUser()),
            'csrfId' => self::CSRF_ID,
        ]);
    }

    #[Route('/{slug}/edit/{step}', name: 'edit', methods: ['GET', 'POST'], requirements: ['slug' => self::SLUG_PATTERN, 'step' => self::STEP_PATTERN])]
    public function edit(Request $request, string $slug, int $step): Response
    {
        $events = $this->events();
        $editor = $this->get(EventEditor::class);
        $event = $events->find($slug, $this->getUser());

        if ($event->isCancelled()) {
            $this->addFlash('danger', $this->errorMessage(new BadRequestException('event.cancelled')));

            return $this->redirectToRoute('my_event_index');
        }

        $form = $this->createForm(EventEditor::STEPS[$step], $editor->data($event, $step), $step === EventEditor::STEP_INFO ? ['organizer' => $event->getOrganizer()] : []);
        $form->handleRequest($request);

        if ($form->isSubmitted() && $form->isValid()) {
            $data = $form->getData();
            $errors = $editor->validate($step, $data, $event);

            foreach ($errors as $field => $message) {
                $form->get($field)->addError(new FormError($message));
            }

            if ($errors === []) {
                $accepted = $this->get(ServiceRequestRepository::class)->countAccepted($event);
                $failed = $events->update($event, $step, $data, $form->has('cover') ? $form->get('cover')->getData() : null);
                $this->addFlash('success', 'my_event.edit.success');

                if ($this->get(ServiceRequestRepository::class)->countAccepted($event) < $accepted) {
                    $this->addFlash('success', 'service_request.reopened');
                }

                if ($failed !== []) {
                    $this->addFlash('danger', $this->errorMessage(new RuntimeException('event.update_not_sent', [
                        'emails' => implode(', ', $failed),
                    ])));
                }

                return $this->redirectToRoute('my_event_edit', ['slug' => $event->getSlug(), 'step' => $step]);
            }
        }

        return $this->renderPage('my_event/edit.html.twig', [
            'event' => $event,
            'form' => $form,
            'step' => $step,
            'steps' => array_keys(EventEditor::STEPS),
            'cover' => $event->getCoverPath(),
            'locality' => $form->has('locality') ? $editor->locality($form->get('locality')->getData()) : null,
        ]);
    }

    #[Route('/{slug}/duplicate', name: 'duplicate', methods: ['POST'], requirements: ['slug' => self::SLUG_PATTERN])]
    public function duplicate(Request $request, string $slug): Response
    {
        $event = $this->events()->find($slug, $this->getUser());

        if (!$this->isCsrfTokenValid(self::CSRF_ID, $request->request->getString('_token'))) {
            $this->addFlash('danger', $this->errorMessage(null));

            return $this->redirectToRoute('my_event_index');
        }

        $copy = $this->events()->duplicate($event);
        $this->addFlash('success', 'my_event.duplicate.success');

        return $this->redirectToRoute('my_event_edit', ['slug' => $copy->getSlug(), 'step' => 1]);
    }

    #[Route('/{slug}/cancel', name: 'cancel', methods: ['POST'], requirements: ['slug' => self::SLUG_PATTERN])]
    public function cancel(Request $request, string $slug): Response
    {
        return $this->perform($request, 'my_event.cancel.success', function () use ($slug): void {
            $this->get(EventCanceller::class)->cancel($this->events()->find($slug, $this->getUser()));
        });
    }

    #[Route('/{slug}/delete', name: 'delete', methods: ['POST'], requirements: ['slug' => self::SLUG_PATTERN])]
    public function delete(Request $request, string $slug): Response
    {
        return $this->perform($request, 'my_event.delete.success', function () use ($slug): void {
            $this->events()->delete($this->events()->find($slug, $this->getUser()));
        });
    }

    private function perform(Request $request, string $success, Closure $action): Response
    {
        if (!$this->isCsrfTokenValid(self::CSRF_ID, $request->request->getString('_token'))) {
            $this->addFlash('danger', $this->errorMessage(null));

            return $this->redirectToRoute('my_event_index');
        }

        try {
            $action();
            $this->addFlash('success', $success);
        } catch (AppException $exception) {
            $this->addFlash('danger', $this->errorMessage($exception));
        }

        return $this->redirectToRoute('my_event_index');
    }

    private function errorMessage(?AppException $exception): string
    {
        return $this->get(ExceptionTranslator::class)->translate($exception);
    }

    private function events(): EventManager
    {
        return $this->get(EventManager::class);
    }
}
