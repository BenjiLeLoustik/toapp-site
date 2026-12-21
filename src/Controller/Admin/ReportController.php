<?php

declare(strict_types=1);

namespace App\Controller\Admin;

use App\Access\Enum\AdminPermission;
use App\Controller\AdminBaseController;
use App\Entity\EventReport;
use App\Event\Report\Enum\ReportDecision;
use App\Event\Report\Enum\ReportParty;
use App\Event\Report\Enum\ReportStatus;
use App\Event\Report\ReportManager;
use App\Form\Admin\Report\ReportDecisionForm;
use App\Form\Admin\Report\ReportMessageForm;
use App\Repository\EventReportRepository;
use App\Shared\Exception\RuntimeException;
use App\Shared\Pagination\Paginator;
use Closure;
use NeoPHP\Component\Form\Contract\FormInterface;
use NeoPHP\Component\Http\Request\Request;
use NeoPHP\Component\Http\Response\Response;
use NeoPHP\Component\Routing\Attribute\Route;
use NeoPHP\Package\Security\Attribute\IsGranted;

#[Route('/reports', name: 'report_')]
#[IsGranted(AdminPermission::Reports->value)]
class ReportController extends AdminBaseController
{
    #[Route('', name: 'index', methods: ['GET'])]
    public function index(Request $request): Response
    {
        $query = trim($request->query->getString('q'));
        $status = ReportStatus::tryFrom($request->query->getString('status'));
        $page = $this->get(Paginator::class)->paginate(
            $this->reports()->createSearchQuery($query, $status),
            $this->pageNumber($request),
            $this->pageSize($request),
        );

        return $this->renderPage('report/index.html.twig', [
            'rows' => $page->getItems(),
            'page' => $page,
            'query' => $query,
            'status' => $status?->value ?? '',
            'statuses' => ReportStatus::cases(),
        ]);
    }

    #[Route('/{id}', name: 'show', methods: ['GET'], requirements: ['id' => self::ID_PATTERN])]
    public function show(int $id): Response
    {
        $report = $this->manager()->get($id);

        return $this->page($report, $this->messageForm($report), $this->decisionForm($report));
    }

    #[Route('/{id}/message', name: 'message', methods: ['POST'], requirements: ['id' => self::ID_PATTERN])]
    public function message(Request $request, int $id): Response
    {
        $report = $this->manager()->get($id);
        $form = $this->messageForm($report);

        return $this->process($request, $report, $form, 'report.message.sent', fn (array $data) => $this->manager()->contact(
            $report,
            ReportParty::from($data['recipient']),
            $data['content'],
            $this->getUser(),
        )) ?? $this->page($report, $form, $this->decisionForm($report));
    }

    #[Route('/{id}/decision', name: 'decision', methods: ['POST'], requirements: ['id' => self::ID_PATTERN])]
    public function decision(Request $request, int $id): Response
    {
        $report = $this->manager()->get($id);
        $form = $this->decisionForm($report);

        return $this->process($request, $report, $form, 'report.decision.saved', fn (array $data) => $this->manager()->decide(
            $report,
            $data,
            $this->getUser(),
        )) ?? $this->page($report, $this->messageForm($report), $form);
    }

    #[Route('/{id}/reopen', name: 'reopen', methods: ['POST'], requirements: ['id' => self::ID_PATTERN])]
    public function reopen(Request $request, int $id): Response
    {
        return $this->perform(
            $request,
            'report.reopened',
            fn () => $this->manager()->reopen($this->manager()->get($id), $this->getUser()),
            'admin_report_show',
            ['id' => $id],
        );
    }

    private function process(Request $request, EventReport $report, FormInterface $form, string $success, Closure $action): ?Response
    {
        $saved = $this->submit($form, $request, function (array $data) use ($action, $success): array {
            try {
                $action($data);
                $this->addFlash('success', $success);
            } catch (RuntimeException $exception) {
                $this->addFlash('danger', $this->errorMessage($exception));
            }

            return [];
        });

        return $saved ? $this->redirectToRoute('admin_report_show', ['id' => $report->getId()]) : null;
    }

    private function page(EventReport $report, FormInterface $messageForm, FormInterface $decisionForm): Response
    {
        $organizer = $report->getOrganizer();
        $reporter = $report->getReporter();

        return $this->renderPage('report/show.html.twig', [
            'report' => $report,
            'messageForm' => $messageForm,
            'decisionForm' => $decisionForm,
            'parties' => ReportParty::cases(),
            'decisions' => array_filter(
                ReportDecision::cases(),
                fn (ReportDecision $decision): bool => $decision !== ReportDecision::Cancelled || $this->manager()->isCancellable($report),
            ),
            'notices' => $this->notices($report),
            'others' => $this->reports()->findOthersOpen($report),
            'received' => $organizer === null ? null : $this->reports()->countReceivedBy($organizer),
            'sent' => $reporter === null ? null : $this->reports()->countSentBy($reporter),
            'contactEmail' => $this->website()->replyEmail(),
        ]);
    }

    private function notices(EventReport $report): array
    {
        $notices = [];

        foreach ([ReportParty::Reporter, ReportParty::Organizer] as $party) {
            foreach (ReportDecision::cases() as $decision) {
                $notices[$party->value][$decision->value] = $this->manager()->notice($report, $party, $decision);
            }
        }

        return $notices;
    }

    private function messageForm(EventReport $report): FormInterface
    {
        return $this->createForm(ReportMessageForm::class, ['recipient' => ReportParty::Reporter->value], [
            'organizer' => $report->getOrganizer() !== null,
        ]);
    }

    private function decisionForm(EventReport $report): FormInterface
    {
        return $this->createForm(ReportDecisionForm::class, ['notifyReporter' => true, 'notifyOrganizer' => true], [
            'cancellable' => $this->manager()->isCancellable($report),
            'blockable' => $this->manager()->isBlockable($report),
            'organizer' => $report->getOrganizer() !== null,
            'others' => $this->reports()->findOthersOpen($report) !== [],
        ]);
    }

    private function manager(): ReportManager
    {
        return $this->get(ReportManager::class);
    }

    private function reports(): EventReportRepository
    {
        return $this->get(EventReportRepository::class);
    }
}
