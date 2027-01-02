<?php

declare(strict_types=1);

namespace App\Controller\Admin;

use App\Access\Enum\AdminPermission;
use App\Activity\ActivityTracker;
use App\Controller\AdminBaseController;
use App\Entity\User;
use App\Form\Admin\Membership\MembershipForm;
use App\Membership\EventQuota;
use App\Membership\MembershipManager;
use App\Membership\MembershipPlanManager;
use App\Membership\MembershipPlans;
use App\Repository\MembershipPlanRepository;
use App\Repository\MembershipRepository;
use App\Shared\Pagination\Paginator;
use App\User\UserManager;
use DateTimeImmutable;
use NeoPHP\Component\Http\Request\Request;
use NeoPHP\Component\Http\Response\Response;
use NeoPHP\Component\Routing\Attribute\Route;
use NeoPHP\Package\Security\Attribute\IsGranted;

#[Route('/memberships', name: 'membership_')]
#[IsGranted(AdminPermission::Memberships->value)]
class MembershipController extends AdminBaseController
{
    private const STATES = ['renewing', 'ending', 'offered'];

    #[Route('', name: 'index', methods: ['GET'])]
    public function index(Request $request): Response
    {
        $repository = $this->get(MembershipRepository::class);
        $query = trim($request->query->getString('q'));
        $plan = (int) $request->query->getString('plan') ?: null;
        $state = in_array($request->query->getString('state'), self::STATES, true) ? $request->query->getString('state') : '';
        $page = $this->get(Paginator::class)->paginate(
            $repository->createSearchQuery($query, $plan, $state),
            $this->pageNumber($request),
            $this->pageSize($request),
        );

        return $this->renderPage('membership/index.html.twig', [
            'rows' => $page->getItems(),
            'page' => $page,
            'query' => $query,
            'plan' => $plan,
            'state' => $state,
            'states' => self::STATES,
            'plans' => $this->get(MembershipPlanRepository::class)->findAllForAdmin(),
            'members' => array_sum($repository->countByPlan()),
            'income' => $repository->monthlyIncome(),
        ]);
    }

    #[Route('/{id}/edit', name: 'edit', methods: ['GET', 'POST'], requirements: ['id' => self::ID_PATTERN])]
    public function edit(Request $request, int $id): Response
    {
        $user = $this->get(UserManager::class)->find($id);
        $plans = $this->get(MembershipPlans::class);
        $current = $plans->current($user);
        $form = $this->createForm(MembershipForm::class, [
            'plan' => (string) $current->getId(),
            'months' => (string) MembershipForm::UNLIMITED,
        ], ['plans' => $this->choices()]);

        if ($this->submit($form, $request, fn (array $data) => $this->change($user, $data))) {
            $this->addFlash('success', 'membership.saved');

            return $this->redirectToRoute('admin_membership_edit', ['id' => $id]);
        }

        $membership = $plans->membership($user);

        return $this->renderPage('membership/edit.html.twig', [
            'form' => $form,
            'user' => $user,
            'plan' => $current,
            'membership' => $membership,
            'refundable' => $this->get(MembershipManager::class)->refundable($membership),
            'quota' => $this->get(EventQuota::class)->usage($user),
        ]);
    }

    private function change(User $user, array $data): void
    {
        $plan = $this->get(MembershipPlanManager::class)->find((int) $data['plan']);
        $months = (int) $data['months'];
        $previous = $this->get(MembershipPlans::class)->current($user)->translate()?->getName();

        $this->get(MembershipManager::class)->offer(
            $user,
            $plan,
            $months === MembershipForm::UNLIMITED ? null : new DateTimeImmutable(sprintf('+%d months', $months)),
        );
        $this->get(ActivityTracker::class)->note(changes: [
            ['field' => 'plan', 'old' => $previous, 'new' => $plan->translate()?->getName()],
        ]);
    }

    private function choices(): array
    {
        $choices = [];

        foreach ($this->get(MembershipPlanRepository::class)->findAllForAdmin() as $plan) {
            $choices[(string) $plan->translate()?->getName()] = (string) $plan->getId();
        }

        return $choices;
    }
}
