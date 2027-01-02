<?php

declare(strict_types=1);

namespace App\Controller\Admin;

use App\Access\Enum\AdminPermission;
use App\Controller\AdminBaseController;
use App\Controller\AjaxController;
use App\Entity\MembershipPlan;
use App\Form\Admin\MembershipPlan\MembershipPlanCreateForm;
use App\Form\Admin\MembershipPlan\MembershipPlanEditForm;
use App\Membership\Enum\PlanFeature;
use App\Membership\MembershipPlanManager;
use App\Repository\MembershipPlanRepository;
use App\Repository\MembershipRepository;
use NeoPHP\Component\Csrf\Attribute\Csrf;
use NeoPHP\Component\Http\Request\Request;
use NeoPHP\Component\Http\Response\Response;
use NeoPHP\Component\Routing\Attribute\Route;
use NeoPHP\Package\Security\Attribute\IsGranted;

#[Route('/membership-plans', name: 'plan_')]
#[IsGranted(AdminPermission::MembershipPlans->value)]
class MembershipPlanController extends AdminBaseController
{
    #[Route('', name: 'index', methods: ['GET'])]
    public function index(): Response
    {
        return $this->renderPage('plan/index.html.twig', [
            'rows' => $this->get(MembershipPlanRepository::class)->findAllForAdmin(),
            'memberCounts' => $this->get(MembershipRepository::class)->countByPlan(),
            'locales' => $this->locales()->all(),
        ]);
    }

    #[Route('/create', name: 'create', methods: ['GET', 'POST'])]
    public function create(Request $request): Response
    {
        $form = $this->createForm(MembershipPlanCreateForm::class, ['icon' => MembershipPlan::DEFAULT_ICON, 'enabled' => true]);
        $plan = null;

        if ($this->submit($form, $request, function (array $data) use (&$plan): void {
            $plan = $this->plans()->create($data);
        })) {
            $this->addFlash('success', 'plan.created');

            return $this->redirectToRoute('admin_plan_edit', ['id' => $plan->getId()]);
        }

        return $this->renderPage('plan/create.html.twig', [
            'form' => $form,
            'features' => PlanFeature::cases(),
            'locale' => $this->locales()->get($this->locales()->source()),
        ]);
    }

    #[Route('/reorder', name: 'reorder', methods: ['POST'])]
    #[Csrf(AjaxController::CSRF_ID)]
    public function sort(Request $request): Response
    {
        return $this->reorder($request, MembershipPlanRepository::class);
    }

    #[Route('/{id}/edit', name: 'edit', methods: ['GET', 'POST'], requirements: ['id' => self::ID_PATTERN])]
    public function edit(Request $request, int $id): Response
    {
        $plan = $this->plans()->find($id);
        $form = $this->createForm(MembershipPlanEditForm::class, $this->plans()->settings($plan), ['standard' => $plan->isStandard()]);

        if ($this->submit($form, $request, fn (array $data) => $this->plans()->updateSettings($plan, $data))) {
            $this->addFlash('success', 'plan.saved');

            return $this->redirectToRoute('admin_plan_edit', ['id' => $id]);
        }

        return $this->renderPage('plan/edit.html.twig', [
            'plan' => $plan,
            'form' => $form,
            'features' => PlanFeature::cases(),
            'locales' => $this->locales()->all(),
        ]);
    }

    #[Route('/{id}/delete', name: 'delete', methods: ['POST'], requirements: ['id' => self::ID_PATTERN])]
    public function delete(Request $request, int $id): Response
    {
        return $this->perform(
            $request,
            'plan.deleted',
            fn () => $this->plans()->delete($this->plans()->find($id)),
            'admin_plan_index',
        );
    }

    private function plans(): MembershipPlanManager
    {
        return $this->get(MembershipPlanManager::class);
    }
}
