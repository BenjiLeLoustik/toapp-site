<?php

declare(strict_types=1);

namespace App\Controller\Site;

use App\Controller\BaseController;
use App\Event\Enum\EventFrequency;
use App\Event\EventManager;
use App\Event\Series\EventSeriesManager;
use App\Form\Event\EventSeriesForm;
use App\Membership\Enum\PlanFeature;
use App\Membership\MembershipPlans;
use App\Shared\Exception\AppException;
use App\Shared\Translation\ExceptionTranslator;
use DateTimeImmutable;
use NeoPHP\Component\Form\Model\FormError;
use NeoPHP\Component\Http\Request\Request;
use NeoPHP\Component\Http\Response\Response;
use NeoPHP\Component\Routing\Attribute\Route;
use NeoPHP\Package\Security\Attribute\IsGranted;

#[Route('/my-events/{slug}/dates', name: 'event_series_', requirements: ['slug' => self::SLUG_PATTERN])]
#[IsGranted('IS_AUTHENTICATED')]
class EventSeriesController extends BaseController
{
    #[Route('', name: 'index', methods: ['GET', 'POST'])]
    public function index(Request $request, string $slug): Response
    {
        $event = $this->get(EventManager::class)->find($slug, $this->getUser());
        $series = $this->get(EventSeriesManager::class);
        $plan = $series->plan($event);
        $form = $this->createForm(EventSeriesForm::class, [
            'frequency' => ($event->getSeries()?->getFrequency() ?? EventFrequency::Weekly)->value,
            'until' => new DateTimeImmutable($plan['presets'][1]['day']),
        ]);
        $form->handleRequest($request);
        $allowed = $this->get(MembershipPlans::class)->allows($event->getOrganizer(), PlanFeature::Dates);

        if ($allowed && $form->isSubmitted() && $form->isValid()) {
            try {
                $data = $form->getData();
                $series->extend($event, EventFrequency::from($data['frequency']), $data['until']);
                $this->addFlash('success', 'my_event.dates.success');

                return $this->redirectToRoute('event_series_index', ['slug' => $slug]);
            } catch (AppException $exception) {
                $form->get('until')->addError(new FormError($this->get(ExceptionTranslator::class)->translate($exception)));
            }
        }

        return $this->renderPage('my_event/dates.html.twig', [
            'event' => $event,
            'form' => $form,
            'plan' => $plan,
            'dates' => $series->dates($event),
            'allowed' => $allowed,
        ]);
    }
}
