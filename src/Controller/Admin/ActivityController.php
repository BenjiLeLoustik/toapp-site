<?php

declare(strict_types=1);

namespace App\Controller\Admin;

use App\Access\Enum\AdminPermission;
use App\Activity\ActivityFilter;
use App\Activity\ActivitySubject;
use App\Activity\Enum\ActivityType;
use App\Controller\AdminBaseController;
use App\Entity\AdminActivity;
use App\Log\Enum\LogPeriod;
use App\Repository\AdminActivityRepository;
use App\Repository\AdminRoleRepository;
use App\Shared\Exception\NotFoundException;
use App\Shared\Pagination\Paginator;
use NeoPHP\Component\Http\Request\Request;
use NeoPHP\Component\Http\Response\Response;
use NeoPHP\Component\Routing\Attribute\Route;
use NeoPHP\Package\Security\Attribute\IsGranted;

#[Route('/activity', name: 'activity_')]
#[IsGranted(AdminPermission::Activity->value)]
class ActivityController extends AdminBaseController
{
    #[Route('', name: 'index', methods: ['GET'])]
    public function index(Request $request): Response
    {
        $roles = $this->get(AdminRoleRepository::class)->findAllOrdered();
        $role = $request->query->getString('role');
        $filter = new ActivityFilter(
            trim($request->query->getString('q')),
            ActivityType::tryFrom($request->query->getString('type')),
            AdminPermission::tryFrom('admin.' . $request->query->getString('section')),
            array_values(array_filter($roles, static fn (object $item): bool => (string) $item->getId() === $role))[0] ?? null,
            LogPeriod::tryFrom($request->query->getString('period')),
        );
        $page = $this->get(Paginator::class)->paginate(
            $this->activities()->createSearchQuery($filter),
            $this->pageNumber($request),
            $this->pageSize($request),
        );

        return $this->renderPage('activity/index.html.twig', [
            'rows' => $page->getItems(),
            'page' => $page,
            'filter' => $filter,
            'types' => ActivityType::cases(),
            'sections' => AdminPermission::recorded(),
            'roles' => $roles,
            'periods' => LogPeriod::cases(),
        ]);
    }

    #[Route('/{id}', name: 'show', methods: ['GET'], requirements: ['id' => self::ID_PATTERN])]
    public function show(int $id): Response
    {
        $activity = $this->activities()->find($id) ?? throw new NotFoundException('activity.not_found');

        return $this->renderPage('activity/show.html.twig', [
            'activity' => $activity,
            'route' => $this->subjectRoute($activity),
        ]);
    }

    private function subjectRoute(AdminActivity $activity): ?string
    {
        $subjects = $this->get(ActivitySubject::class);

        return $subjects->find($activity->getSection(), $activity->getSubjectId()) === null
            ? null
            : $subjects->route($activity->getSection());
    }

    private function activities(): AdminActivityRepository
    {
        return $this->get(AdminActivityRepository::class);
    }
}
