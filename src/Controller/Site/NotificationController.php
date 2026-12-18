<?php

declare(strict_types=1);

namespace App\Controller\Site;

use App\Controller\BaseController;
use App\Notification\NotificationInbox;
use App\Shared\Translation\ExceptionTranslator;
use NeoPHP\Component\Http\Request\Request;
use NeoPHP\Component\Http\Response\Response;
use NeoPHP\Component\Routing\Attribute\Route;
use NeoPHP\Package\Security\Attribute\IsGranted;

#[Route('/notifications', name: 'notification_')]
#[IsGranted('IS_AUTHENTICATED')]
class NotificationController extends BaseController
{
    public const CSRF_ID = 'notifications';

    #[Route('', name: 'index', methods: ['GET'])]
    public function index(): Response
    {
        return $this->renderPage('notification/index.html.twig', [
            'notifications' => $this->inbox()->latest($this->getUser()),
            'unread' => $this->inbox()->unread($this->getUser()),
            'csrfId' => self::CSRF_ID,
        ]);
    }

    #[Route('/{id}', name: 'open', methods: ['GET'], requirements: ['id' => '\d+'])]
    public function open(int $id): Response
    {
        $url = $this->inbox()->open($this->getUser(), $id);

        return $url === null || !str_starts_with($url, '/') || str_starts_with($url, '//')
            ? $this->redirectToRoute('notification_index')
            : $this->redirect($url);
    }

    #[Route('/read', name: 'read', methods: ['POST'])]
    public function read(Request $request): Response
    {
        if (!$this->isCsrfTokenValid(self::CSRF_ID, $request->request->getString('_token'))) {
            $this->addFlash('danger', $this->get(ExceptionTranslator::class)->translate(null));
        } else {
            $this->inbox()->readAll($this->getUser());
        }

        $referer = (string) $request->headers->get('Referer', '');

        return $referer !== '' && parse_url($referer, PHP_URL_HOST) === $request->getHost()
            ? $this->redirect($referer)
            : $this->redirectToRoute('notification_index');
    }

    private function inbox(): NotificationInbox
    {
        return $this->get(NotificationInbox::class);
    }
}
