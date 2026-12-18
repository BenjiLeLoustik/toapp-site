<?php

declare(strict_types=1);

namespace App\Controller\Site;

use App\Controller\BaseController;
use App\Event\Report\ReportManager;
use App\Form\Event\EventReportForm;
use App\Repository\EventRepository;
use App\Shared\Exception\AppException;
use App\Shared\Exception\BadRequestException;
use App\Shared\Exception\NotFoundException;
use App\Shared\Translation\ExceptionTranslator;
use NeoPHP\Component\Http\Request\Request;
use NeoPHP\Component\Http\Response\Response;
use NeoPHP\Component\Routing\Attribute\Route;

#[Route('/', name: 'event_report_')]
class EventReportController extends BaseController
{
    #[Route('/events/{slug}/report', name: 'create', methods: ['POST'], requirements: ['slug' => self::SLUG_PATTERN])]
    public function create(Request $request, string $slug): Response
    {
        $event = $this->get(EventRepository::class)->findOneBySlug($slug);
        $user = $this->getUser();

        if ($event === null || !$event->isVisibleTo($user)) {
            throw new NotFoundException('event.not_found');
        }

        $form = $this->createForm(EventReportForm::class, null, ['guest' => $user === null]);
        $form->handleRequest($request);

        try {
            if (!$form->isSubmitted() || !$form->isValid()) {
                throw new BadRequestException('report.invalid');
            }

            $data = $form->getData();

            if (trim((string) ($data['subject'] ?? '')) === '') {
                $this->get(ReportManager::class)->submit($event, $data, $user, $request->getClientIp());
            }

            $this->addFlash('success', 'event.report.sent');
        } catch (AppException $exception) {
            $this->addFlash('danger', $this->get(ExceptionTranslator::class)->translate($exception));
        }

        return $this->redirectToRoute('event_show', ['slug' => $slug]);
    }
}
