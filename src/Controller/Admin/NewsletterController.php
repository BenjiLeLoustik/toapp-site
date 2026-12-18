<?php

declare(strict_types=1);

namespace App\Controller\Admin;

use App\Access\Enum\AdminPermission;
use App\Activity\ActivityTracker;
use App\Controller\AdminBaseController;
use App\Controller\AjaxController;
use App\Entity\Newsletter;
use App\Form\Admin\Newsletter\NewsletterContentForm;
use App\Newsletter\NewsletterMailer;
use App\Newsletter\NewsletterManager;
use App\Newsletter\NewsletterSender;
use App\Repository\NewsletterDeliveryRepository;
use App\Repository\NewsletterRepository;
use App\Repository\NewsletterSubscriberRepository;
use App\Shared\Exception\AppException;
use App\Shared\Exception\RuntimeException;
use NeoPHP\Component\Csrf\Attribute\Csrf;
use NeoPHP\Component\Http\Request\Request;
use NeoPHP\Component\Http\Response\Response;
use NeoPHP\Component\Routing\Attribute\Route;
use NeoPHP\Component\Session\SessionManagerInterface;
use NeoPHP\Package\Security\Attribute\IsGranted;

#[Route('/newsletters', name: 'newsletter_')]
#[IsGranted(AdminPermission::Newsletters->value)]
class NewsletterController extends AdminBaseController
{
    #[Route('', name: 'index', methods: ['GET'])]
    public function index(): Response
    {
        return $this->renderPage('newsletter/index.html.twig', [
            'rows' => $this->get(NewsletterRepository::class)->findAllForAdmin(),
            'locales' => $this->locales()->all(),
            'counts' => $this->get(NewsletterDeliveryRepository::class)->countAllByStatus(),
        ]);
    }

    #[Route('/create', name: 'create', methods: ['GET', 'POST'])]
    public function create(Request $request): Response
    {
        $form = $this->createForm(NewsletterContentForm::class);
        $newsletter = null;

        if ($this->submit($form, $request, function (array $data) use (&$newsletter): void {
            $newsletter = $this->newsletters()->create($data, $this->getUser());
        })) {
            $this->addFlash('success', 'newsletter.created');

            return $this->redirectToRoute('admin_newsletter_show', ['id' => $newsletter->getId()]);
        }

        return $this->renderPage('newsletter/create.html.twig', [
            'form' => $form,
            'locale' => $this->locales()->get($this->locales()->source()),
        ]);
    }

    #[Route('/{id}', name: 'show', methods: ['GET'], requirements: ['id' => self::ID_PATTERN])]
    public function show(Request $request, int $id): Response
    {
        $newsletter = $this->newsletters()->find($id);
        $mailer = $this->get(NewsletterMailer::class);
        $locale = $mailer->localeFor($newsletter, $request->query->getString('locale'));

        return $this->renderPage('newsletter/show.html.twig', [
            'newsletter' => $newsletter,
            'locales' => $this->locales()->all(),
            'locale' => $this->locales()->get($locale),
            'translation' => $newsletter->translate($locale),
            'preview' => $mailer->preview($newsletter, $locale),
            'recipients' => $this->recipients($newsletter),
            'progress' => $this->sender()->progress($newsletter),
            'running' => $request->query->getString('run') === '1',
        ]);
    }

    #[Route('/{id}/test', name: 'test', methods: ['POST'], requirements: ['id' => self::ID_PATTERN])]
    public function test(Request $request, int $id): Response
    {
        $locale = $request->request->getString('locale');

        return $this->perform($request, 'newsletter.test.sent', function () use ($id, $locale): void {
            if (!$this->get(NewsletterMailer::class)->test($this->newsletters()->find($id), $locale, (string) $this->getUser()?->getEmail())) {
                throw new RuntimeException('newsletter.test_not_sent');
            }

            $this->get(ActivityTracker::class)->note(locale: $locale === '' ? null : $locale);
        }, 'admin_newsletter_show', array_filter(['id' => $id, 'locale' => $locale]));
    }

    #[Route('/{id}/start', name: 'start', methods: ['POST'], requirements: ['id' => self::ID_PATTERN])]
    public function start(Request $request, int $id): Response
    {
        return $this->perform(
            $request,
            'newsletter.started',
            fn () => $this->sender()->start($this->newsletters()->find($id)),
            'admin_newsletter_show',
            ['id' => $id, 'run' => 1],
        );
    }

    #[Route('/{id}/retry', name: 'retry', methods: ['POST'], requirements: ['id' => self::ID_PATTERN])]
    public function retry(Request $request, int $id): Response
    {
        return $this->perform(
            $request,
            'newsletter.started',
            fn () => $this->sender()->retry($this->newsletters()->find($id)),
            'admin_newsletter_show',
            ['id' => $id, 'run' => 1],
        );
    }

    #[Route('/{id}/send', name: 'send', methods: ['POST'], requirements: ['id' => self::ID_PATTERN])]
    #[Csrf(AjaxController::CSRF_ID)]
    public function send(int $id): Response
    {
        ignore_user_abort(true);
        set_time_limit(0);
        $this->get(SessionManagerInterface::class)->save();

        try {
            return $this->json($this->sender()->sendBatch($this->newsletters()->find($id)));
        } catch (AppException $exception) {
            return $this->json(['error' => $this->errorMessage($exception)], $exception->getStatusCode());
        }
    }

    #[Route('/{id}/delete', name: 'delete', methods: ['POST'], requirements: ['id' => self::ID_PATTERN])]
    public function delete(Request $request, int $id): Response
    {
        return $this->perform(
            $request,
            'newsletter.deleted',
            fn () => $this->newsletters()->delete($this->newsletters()->find($id)),
            'admin_newsletter_index',
        );
    }

    private function recipients(Newsletter $newsletter): array
    {
        $recipients = [];

        foreach ($this->get(NewsletterSubscriberRepository::class)->countActiveByLocale() as $code => $total) {
            $received = $this->get(NewsletterMailer::class)->localeFor($newsletter, (string) $code);
            $recipients[] = [
                'name' => $this->website()->findLocale((string) $code)?->getNativeName() ?? $code,
                'total' => $total,
                'received' => $received === $code ? null : $this->locales()->get($received)->getNativeName(),
            ];
        }

        return $recipients;
    }

    private function newsletters(): NewsletterManager
    {
        return $this->get(NewsletterManager::class);
    }

    private function sender(): NewsletterSender
    {
        return $this->get(NewsletterSender::class);
    }
}
