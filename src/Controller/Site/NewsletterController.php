<?php

declare(strict_types=1);

namespace App\Controller\Site;

use App\Controller\BaseController;
use App\Entity\User;
use App\Event\Search\SearchLocation;
use App\Form\NewsletterLocalityForm;
use App\Form\NewsletterSubscribeForm;
use App\Newsletter\SubscriptionManager;
use App\Shared\Exception\AppException;
use App\Shared\Exception\BadRequestException;
use App\Shared\Translation\ExceptionTranslator;
use App\User\UserLocation;
use Closure;
use NeoPHP\Component\Http\Request\Request;
use NeoPHP\Component\Http\Response\Response;
use NeoPHP\Component\Routing\Attribute\Route;

#[Route('/newsletter', name: 'newsletter_')]
class NewsletterController extends BaseController
{
    private const TOKEN_PATTERN = '[a-f0-9]{64}';

    private const ANCHOR = '#newsletter';

    #[Route('', name: 'subscribe', methods: ['POST'])]
    public function subscribe(Request $request): Response
    {
        $form = $this->createForm(NewsletterSubscribeForm::class);
        $form->handleRequest($request);

        $this->attempt('newsletter.subscribed', function () use ($form, $request): void {
            if (!$form->isSubmitted() || !$form->isValid()) {
                throw new BadRequestException('newsletter.email_invalid');
            }

            $data = $form->getData();

            if (trim((string) ($data['subject'] ?? '')) === '') {
                $user = $this->getUser();
                $this->subscriptions()->subscribe(
                    $data['email'],
                    $request->getClientIp(),
                    $this->get(SearchLocation::class)->locality($user instanceof User ? $user : null),
                );
            }
        });

        return $this->redirect($this->generateUrl('home_index') . self::ANCHOR);
    }

    #[Route('/{token}', name: 'show', methods: ['GET'], requirements: ['token' => self::TOKEN_PATTERN])]
    public function show(string $token): Response
    {
        $subscriber = $this->subscriptions()->find($token);

        return $this->renderPage('newsletter/show.html.twig', [
            'subscriber' => $subscriber,
            'localityForm' => $this->createForm(NewsletterLocalityForm::class, [
                'locality' => $subscriber->getLocality() === null ? null : (string) $subscriber->getLocality()->getId(),
            ]),
        ]);
    }

    #[Route('/{token}/city', name: 'locality', methods: ['POST'], requirements: ['token' => self::TOKEN_PATTERN])]
    public function locality(Request $request, string $token): Response
    {
        $subscriber = $this->subscriptions()->find($token);
        $form = $this->createForm(NewsletterLocalityForm::class);
        $form->handleRequest($request);

        $this->attempt('newsletter.city.saved', function () use ($form, $subscriber): void {
            if (!$form->isSubmitted() || !$form->isValid()) {
                throw new BadRequestException('newsletter.city_invalid');
            }

            $id = $form->getData()['locality'] ?? null;
            $locality = $this->get(UserLocation::class)->find($id);

            if ($locality === null && $id !== null && $id !== '') {
                throw new BadRequestException('newsletter.city_invalid');
            }

            $this->subscriptions()->changeLocality($subscriber, $locality);
        });

        return $this->redirectToRoute('newsletter_show', ['token' => $token]);
    }

    #[Route('/{token}', name: 'unsubscribe', methods: ['POST'], requirements: ['token' => self::TOKEN_PATTERN])]
    public function unsubscribe(Request $request, string $token): Response
    {
        $this->subscriptions()->unsubscribe($this->subscriptions()->find($token));

        return $request->request->has('List-Unsubscribe')
            ? new Response('')
            : $this->redirectToRoute('newsletter_show', ['token' => $token]);
    }

    #[Route('/{token}/subscribe', name: 'resubscribe', methods: ['POST'], requirements: ['token' => self::TOKEN_PATTERN])]
    public function resubscribe(string $token): Response
    {
        $this->attempt('newsletter.resubscribed', fn () => $this->subscriptions()->resubscribe($this->subscriptions()->find($token)));

        return $this->redirectToRoute('newsletter_show', ['token' => $token]);
    }

    private function attempt(string $success, Closure $action): void
    {
        try {
            $action();
            $this->addFlash('newsletter_success', $success);
        } catch (AppException $exception) {
            $this->addFlash('newsletter_danger', $this->get(ExceptionTranslator::class)->translate($exception));
        }
    }

    private function subscriptions(): SubscriptionManager
    {
        return $this->get(SubscriptionManager::class);
    }
}
