<?php

declare(strict_types=1);

namespace App\Membership;

use App\Entity\Membership;
use App\Entity\MembershipPlan;
use App\Entity\User;
use App\Membership\Enum\PlanFeature;
use App\Repository\MembershipPlanRepository;
use App\Repository\MembershipRepository;

class MembershipPlans
{
    private ?MembershipPlan $standard = null;

    public function __construct(
        private MembershipPlanRepository $plans,
        private MembershipRepository $memberships,
    ) {
    }

    public function membership(User $user): ?Membership
    {
        $membership = $this->memberships->findOneByUser($user);

        return $membership?->isActive() ? $membership : null;
    }

    public function current(User $user): MembershipPlan
    {
        return $this->membership($user)?->getPlan() ?? $this->standard();
    }

    public function standard(): MembershipPlan
    {
        return $this->standard ??= $this->plans->findStandard()
            ?? (new MembershipPlan())->setStandard(true)->setPageLimit(null)->setFeatures(PlanFeature::cases());
    }

    public function allows(?User $user, PlanFeature $feature): bool
    {
        return $user !== null && $this->current($user)->allows($feature);
    }

    public function offered(): array
    {
        return $this->plans->findEnabled();
    }

    public function featuresOf(array $plans): array
    {
        return array_values(array_filter(
            PlanFeature::cases(),
            static fn (PlanFeature $feature): bool => array_filter($plans, static fn (MembershipPlan $plan): bool => $plan->allows($feature)) !== [],
        ));
    }
}
