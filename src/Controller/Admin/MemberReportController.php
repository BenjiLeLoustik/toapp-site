<?php

declare(strict_types=1);

namespace App\Controller\Admin;

use App\Access\Enum\AdminPermission;
use App\Controller\AdminBaseController;
use App\Profile\Report\Enum\UserReportStatus;
use App\Profile\Report\UserReportManager;
use App\Repository\UserReportRepository;
use App\Shared\Pagination\Paginator;
use NeoPHP\Component\Http\Request\Request;
use NeoPHP\Component\Http\Response\Response;
use NeoPHP\Component\Routing\Attribute\Route;
use NeoPHP\Package\Security\Attribute\IsGranted;

#[Route('/member-reports', name: 'member_report_')]
#[IsGranted(AdminPermission::MemberReports->value)]
class MemberReportController extends AdminBaseController
{
    #[Route('', name: 'index', methods: ['GET'])]
    public function index(Request $request): Response
    {
        $query = trim($request->query->getString('q'));
        $status = UserReportStatus::tryFrom($request->query->getString('status'));
        $page = $this->get(Paginator::class)->paginate(
            $this->get(UserReportRepository::class)->createSearchQuery($query, $status),
            $this->pageNumber($request),
            $this->pageSize($request),
        );

        return $this->renderPage('member_report/index.html.twig', [
            'rows' => $page->getItems(),
            'page' => $page,
            'query' => $query,
            'status' => $status?->value ?? '',
            'statuses' => UserReportStatus::cases(),
        ]);
    }

    #[Route('/{id}', name: 'show', methods: ['GET'], requirements: ['id' => self::ID_PATTERN])]
    public function show(int $id): Response
    {
        $report = $this->reports()->get($id);

        return $this->renderPage('member_report/show.html.twig', [
            'report' => $report,
            'blockable' => $this->reports()->isBlockable($report),
        ]);
    }

    #[Route('/{id}/dismiss', name: 'dismiss', methods: ['POST'], requirements: ['id' => self::ID_PATTERN])]
    public function dismiss(Request $request, int $id): Response
    {
        return $this->perform(
            $request,
            'member_report.dismissed',
            fn () => $this->reports()->dismiss($this->reports()->get($id), $this->getUser()),
            'admin_member_report_show',
            ['id' => $id],
        );
    }

    #[Route('/{id}/handle', name: 'handle', methods: ['POST'], requirements: ['id' => self::ID_PATTERN])]
    public function handle(Request $request, int $id): Response
    {
        return $this->perform(
            $request,
            'member_report.handled',
            fn () => $this->reports()->handle(
                $this->reports()->get($id),
                $request->request->getString('removeReview') !== '',
                $request->request->getString('block') !== '',
                $this->getUser(),
                $request->request->getString('removeMemory') !== '',
            ),
            'admin_member_report_show',
            ['id' => $id],
        );
    }

    private function reports(): UserReportManager
    {
        return $this->get(UserReportManager::class);
    }
}
