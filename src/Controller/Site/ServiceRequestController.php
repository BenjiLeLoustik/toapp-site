<?php

declare(strict_types=1);

namespace App\Controller\Site;

use App\Controller\BaseController;
use App\Entity\ServiceRequest;
use App\Entity\User;
use App\Event\EventManager;
use App\Form\Establishment\EstablishmentReviewForm;
use App\Form\Provider\ServiceRequestForm;
use App\Provider\ProviderAvailability;
use App\Provider\ProviderManager;
use App\Provider\ProviderSuggester;
use App\Provider\Request\Enum\ServiceRequestParty;
use App\Provider\Request\ServiceRequestManager;
use App\Provider\Review\ProviderReviewManager;
use App\Repository\ProviderReviewRepository;
use App\Repository\ServiceRequestRepository;
use App\Service\FormatContext;
use App\Shared\Exception\AppException;
use App\Shared\Exception\BadRequestException;
use App\Shared\Translation\ExceptionTranslator;
use Closure;
use NeoPHP\Component\Form\Model\FormError;
use NeoPHP\Component\Http\Request\Request;
use NeoPHP\Component\Http\Response\Response;
use NeoPHP\Component\Routing\Attribute\Route;
use NeoPHP\Package\Security\Attribute\IsGranted;

#[IsGranted('IS_AUTHENTICATED')]
class ServiceRequestController extends BaseController
{
    private const CSRF_ID = 'service_request_action';

    private const CSRF_REVIEW = 'provider_review';

    private const REFERENCE_PATTERN = '[A-Z0-9]{8}';

    #[Route('/requests', name: 'service_request_index', methods: ['GET'])]
    public function index(): Response
    {
        return $this->list(ServiceRequestParty::Organizer);
    }

    #[Route('/requests/received', name: 'service_request_received', methods: ['GET'])]
    public function received(): Response
    {
        return $this->getUser()->isProvider()
            ? $this->list(ServiceRequestParty::Provider)
            : $this->redirectToRoute('service_request_index');
    }

    #[Route('/my-events/{slug}/providers', name: 'my_event_providers', methods: ['GET'], requirements: ['slug' => self::SLUG_PATTERN])]
    public function suggestions(string $slug): Response
    {
        $event = $this->get(EventManager::class)->find($slug, $this->getUser());
        $requests = $this->get(ServiceRequestRepository::class)->findByEvent($event);
        $contacted = [];

        foreach ($requests as $request) {
            if ($request->getProvider() !== null) {
                $contacted[$request->getProvider()->getId()] ??= $request;
            }
        }

        $open = $this->requests()->accepts($event);

        return $this->renderPage('my_event/providers.html.twig', [
            'event' => $event,
            'requests' => $requests,
            'contacted' => $contacted,
            'open' => $open,
            'groups' => $open ? $this->get(ProviderSuggester::class)->suggest($event) : [],
        ]);
    }

    #[Route('/providers/{slug}/request', name: 'service_request_create', methods: ['GET', 'POST'], requirements: ['slug' => self::SLUG_PATTERN])]
    public function create(Request $request, string $slug): Response
    {
        $user = $this->getUser();
        $provider = $this->get(ProviderManager::class)->findVisible($slug, $user, false);

        if ($provider->isOwnedBy($user)) {
            $this->addFlash('danger', $this->errorMessage(new BadRequestException('service_request.own_provider')));

            return $this->redirectToRoute('my_event_index');
        }

        $events = [];

        foreach ($this->requests()->eventsFor($user) as $event) {
            $events[(string) $event->getId()] = $event;
        }

        $categories = [];

        foreach ($provider->getCategoryList() as $category) {
            $categories[(string) $category->getId()] = $category;
        }

        $form = $this->createForm(ServiceRequestForm::class, [
            'event' => $this->preselected($events, $request->query->getString('event')),
            'category' => isset($categories[$request->query->getString('category')]) ? $request->query->getString('category') : (string) array_key_first($categories),
        ], [
            'events' => $this->eventChoices($events),
            'categories' => array_combine(
                array_map(static fn ($category): string => $category->getName(), $categories),
                array_map('strval', array_keys($categories)),
            ),
        ]);
        $form->handleRequest($request);

        if ($form->isSubmitted() && $form->isValid()) {
            $data = $form->getData();
            $event = $events[(string) $data['event']];
            $problem = $this->requests()->problem($provider, $event);

            if ($problem !== null) {
                $form->get('event')->addError(new FormError($this->errorMessage(new BadRequestException($problem))));
            } else {
                try {
                    $created = $this->requests()->create($provider, $event, $categories[(string) $data['category']], $data['message'], $user);
                    $this->addFlash('success', 'service_request.created');

                    return $this->redirectToRoute('service_request_show', ['reference' => $created->getReference()]);
                } catch (AppException $exception) {
                    $form->addError(new FormError($this->errorMessage($exception)));
                }
            }
        }

        $selected = $events[(string) $form->get('event')->getData()] ?? null;

        return $this->renderPage('service_request/create.html.twig', [
            'form' => $form,
            'provider' => $provider,
            'events' => $events,
            'back' => $selected,
        ]);
    }

    #[Route('/requests/{reference}', name: 'service_request_show', methods: ['GET'], requirements: ['reference' => self::REFERENCE_PATTERN])]
    public function show(string $reference): Response
    {
        $serviceRequest = $this->requests()->get($reference, $this->getUser());
        $provider = $serviceRequest->getProvider();
        $event = $serviceRequest->getEvent();
        $received = $serviceRequest->isProvidedBy($this->getUser());
        $this->requests()->markSeen($serviceRequest, $this->getUser());
        $reviewable = !$received && $serviceRequest->isReviewable();
        $review = $this->get(ProviderReviewRepository::class)->findOneByRequest($serviceRequest);

        return $this->renderPage('service_request/show.html.twig', [
            'request' => $serviceRequest,
            'received' => $received,
            'distance' => $provider === null || $event === null ? null : $this->get(ProviderAvailability::class)->distance($provider, $event),
            'free' => !$serviceRequest->isPending() || $this->requests()->isFree($serviceRequest),
            'party' => $serviceRequest->partyOf($this->getUser()),
            'review' => $review,
            'reviewForm' => $reviewable ? $this->createForm(EstablishmentReviewForm::class, $review === null ? null : [
                'rating' => (string) $review->getRating(),
                'comment' => $review->getComment(),
            ], ['csrf_token_id' => self::CSRF_REVIEW]) : null,
            'messageMaxLength' => ServiceRequestManager::MESSAGE_MAX_LENGTH,
            'priceMax' => ServiceRequestManager::PRICE_MAX,
            'csrfId' => self::CSRF_ID,
            'noteMaxLength' => ServiceRequestManager::NOTE_MAX_LENGTH,
        ]);
    }

    #[Route('/requests/{reference}/{action}', name: 'service_request_decide', methods: ['POST'], requirements: ['reference' => self::REFERENCE_PATTERN, 'action' => 'accept|refuse|withdraw|cancel'])]
    public function decide(Request $request, string $reference, string $action): Response
    {
        $note = $request->request->getString('note');

        return $this->perform($request, $reference, 'service_request.done.' . $action, fn (ServiceRequest $serviceRequest, User $user) => match ($action) {
            'accept' => $this->requests()->accept($serviceRequest, $user, $note, $request->request->getString('price')),
            'refuse' => $this->requests()->refuse($serviceRequest, $user, $note),
            'withdraw' => $this->requests()->withdraw($serviceRequest, $user, $note),
            'cancel' => $this->requests()->cancel($serviceRequest, $user, $note),
        });
    }

    #[Route('/requests/{reference}/messages', name: 'service_request_message', methods: ['POST'], requirements: ['reference' => self::REFERENCE_PATTERN])]
    public function message(Request $request, string $reference): Response
    {
        return $this->perform($request, $reference, null, function (ServiceRequest $serviceRequest, User $user) use ($request): void {
            $this->requests()->message($serviceRequest, $user, $request->request->getString('message'));
        }, '#service-discussion');
    }

    #[Route('/requests/{reference}/offer', name: 'service_request_offer', methods: ['POST'], requirements: ['reference' => self::REFERENCE_PATTERN])]
    public function offer(Request $request, string $reference): Response
    {
        return $this->perform($request, $reference, 'service_request.done.offer', function (ServiceRequest $serviceRequest, User $user) use ($request): void {
            $this->requests()->offer($serviceRequest, $user, $request->request->getString('price'), $request->request->getString('note'));
        });
    }

    #[Route('/requests/{reference}/review', name: 'service_request_review', methods: ['POST'], requirements: ['reference' => self::REFERENCE_PATTERN])]
    public function review(Request $request, string $reference): Response
    {
        $serviceRequest = $this->requests()->get($reference, $this->getUser());
        $form = $this->createForm(EstablishmentReviewForm::class, null, ['csrf_token_id' => self::CSRF_REVIEW]);
        $form->handleRequest($request);

        return $this->attempt($reference, 'establishment.reviews.flash.saved', function () use ($form, $serviceRequest): void {
            if (!$form->isSubmitted() || !$form->isValid()) {
                throw new BadRequestException('establishment_review.invalid');
            }

            $data = $form->getData();
            $this->get(ProviderReviewManager::class)->save($serviceRequest, $this->getUser(), (int) $data['rating'], $data['comment'] ?? null);
        }, '#service-review');
    }

    private function list(ServiceRequestParty $party): Response
    {
        $user = $this->getUser();
        $unread = [
            'sent' => $this->requests()->unread($user, ServiceRequestParty::Organizer),
            'received' => $user->isProvider() ? $this->requests()->unread($user, ServiceRequestParty::Provider) : [],
        ];
        $received = $party === ServiceRequestParty::Provider;

        return $this->renderPage('service_request/index.html.twig', [
            'requests' => $this->requests()->forUser($user, $party),
            'received' => $received,
            'unread' => $unread[$received ? 'received' : 'sent'],
            'news' => array_map('array_sum', $unread),
        ]);
    }

    private function perform(Request $request, string $reference, ?string $success, Closure $action, string $anchor = ''): Response
    {
        $user = $this->getUser();
        $serviceRequest = $this->requests()->get($reference, $user);

        return $this->attempt($reference, $success, function () use ($request, $serviceRequest, $user, $action): void {
            if (!$this->isCsrfTokenValid(self::CSRF_ID, $request->request->getString('_token'))) {
                throw new BadRequestException('service_request.expired_form');
            }

            $action($serviceRequest, $user);
        }, $anchor);
    }

    private function attempt(string $reference, ?string $success, Closure $action, string $anchor): Response
    {
        try {
            $action();

            if ($success !== null) {
                $this->addFlash('success', $success);
            }
        } catch (AppException $exception) {
            $this->addFlash('danger', $this->errorMessage($exception));
            $anchor = '';
        }

        return $this->redirect($this->generateUrl('service_request_show', ['reference' => $reference]) . $anchor);
    }

    private function eventChoices(array $events): array
    {
        $choices = [];

        foreach ($events as $id => $event) {
            $label = $event->getTitle() . ' · ' . $this->get(FormatContext::class)->format($event->getStartsAt()) . ' · ' . $event->getCityName();
            $choices[isset($choices[$label]) ? $label . ' · ' . $id : $label] = (string) $id;
        }

        return $choices;
    }

    private function preselected(array $events, string $slug): ?string
    {
        foreach ($events as $id => $event) {
            if ($event->getSlug() === $slug) {
                return (string) $id;
            }
        }

        return $events === [] ? null : (string) array_key_first($events);
    }

    private function errorMessage(AppException $exception): string
    {
        return $this->get(ExceptionTranslator::class)->translate($exception);
    }

    private function requests(): ServiceRequestManager
    {
        return $this->get(ServiceRequestManager::class);
    }
}
