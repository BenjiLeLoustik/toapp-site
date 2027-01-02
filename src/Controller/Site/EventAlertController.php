<?php

declare(strict_types=1);

namespace App\Controller\Site;

use App\Alert\AlertManager;
use App\Controller\BaseController;
use App\Entity\EventAlert;
use App\Event\Search\SearchChoices;
use App\Form\Settings\EventAlertForm;
use App\Shared\Exception\AppException;
use App\Shared\Exception\BadRequestException;
use App\Shared\Translation\ExceptionTranslator;
use App\User\UserLocation;
use Closure;
use NeoPHP\Component\Http\Request\Request;
use NeoPHP\Component\Http\Response\Response;
use NeoPHP\Component\Routing\Attribute\Route;
use NeoPHP\Package\Security\Attribute\IsGranted;

#[Route('/settings/alerts', name: 'settings_')]
#[IsGranted('IS_AUTHENTICATED')]
class EventAlertController extends BaseController
{
    private const CSRF_ID = 'event_alert_action';

    private const ID_PATTERN = '[1-9][0-9]*';

    #[Route('', name: 'alerts', methods: ['GET'])]
    public function index(): Response
    {
        $alerts = $this->alerts()->forUser($this->getUser());

        return $this->renderPage('settings/alerts/index.html.twig', [
            'items' => array_map(fn (EventAlert $alert): array => [
                'alert' => $alert,
                'query' => $this->alerts()->query($alert),
            ], $alerts),
            'categories' => $this->alerts()->categories(),
            'prices' => array_flip($this->get(SearchChoices::class)->prices()),
            'canCreate' => count($alerts) < AlertManager::MAX_PER_USER,
            'max' => AlertManager::MAX_PER_USER,
            'csrfId' => self::CSRF_ID,
        ]);
    }

    #[Route('/new', name: 'alert_create', methods: ['GET', 'POST'])]
    public function create(Request $request): Response
    {
        return $this->form($request, null);
    }

    #[Route('/{id}', name: 'alert_edit', methods: ['GET', 'POST'], requirements: ['id' => self::ID_PATTERN])]
    public function edit(Request $request, int $id): Response
    {
        return $this->form($request, $this->alerts()->get($id, $this->getUser()));
    }

    #[Route('/{id}/toggle', name: 'alert_toggle', methods: ['POST'], requirements: ['id' => self::ID_PATTERN])]
    public function toggle(Request $request, int $id): Response
    {
        return $this->perform($request, $id, 'settings.saved', fn (EventAlert $alert) => $this->alerts()->toggle($alert));
    }

    #[Route('/{id}/delete', name: 'alert_delete', methods: ['POST'], requirements: ['id' => self::ID_PATTERN])]
    public function delete(Request $request, int $id): Response
    {
        return $this->perform($request, $id, 'alert.deleted', fn (EventAlert $alert) => $this->alerts()->delete($alert));
    }

    private function form(Request $request, ?EventAlert $alert): Response
    {
        $manager = $this->alerts();
        $user = $this->getUser();
        $form = $this->createForm(EventAlertForm::class, $alert === null ? $manager->defaults($request->query->all(), $user) : $manager->data($alert));
        $form->handleRequest($request);

        if ($form->isSubmitted() && $form->isValid()) {
            try {
                $manager->save($user, $form->getData(), $alert);
                $this->addFlash('success', 'alert.saved');

                return $this->redirectToRoute('settings_alerts');
            } catch (AppException $exception) {
                $this->addFlash('danger', $this->errorMessage($exception));
            }
        }

        return $this->renderPage('settings/alerts/edit.html.twig', [
            'form' => $form,
            'alert' => $alert,
            'categories' => $manager->categories(),
            'locality' => $this->get(UserLocation::class)->find($form->get('locality')->getData()),
        ]);
    }

    private function perform(Request $request, int $id, string $success, Closure $action): Response
    {
        try {
            if (!$this->isCsrfTokenValid(self::CSRF_ID, $request->request->getString('_token'))) {
                throw new BadRequestException('error.generic');
            }

            $action($this->alerts()->get($id, $this->getUser()));
            $this->addFlash('success', $success);
        } catch (AppException $exception) {
            $this->addFlash('danger', $this->errorMessage($exception));
        }

        return $this->redirectToRoute('settings_alerts');
    }

    private function alerts(): AlertManager
    {
        return $this->get(AlertManager::class);
    }

    private function errorMessage(AppException $exception): string
    {
        return $this->get(ExceptionTranslator::class)->translate($exception);
    }
}
