<?php

declare(strict_types=1);

namespace App\Membership;

use App\Entity\MembershipPlan;
use App\Event\Enum\BoostFormat;
use App\Helper\MoneyHelper;
use App\Repository\MembershipPlanRepository;
use App\Repository\MembershipRepository;
use App\Shared\Exception\BadRequestException;
use App\Shared\Exception\NotFoundException;
use App\Shared\Ordering\PositionSorter;
use App\Shared\Translation\ContentLocales;
use App\Wallet\TikoFormatter;

class MembershipPlanManager
{
    public function __construct(
        private MembershipPlanRepository $plans,
        private MembershipRepository $memberships,
        private ContentLocales $locales,
        private PositionSorter $sorter,
        private TikoFormatter $formatter,
    ) {
    }

    public function find(int $id): MembershipPlan
    {
        return $this->plans->find($id) ?? throw new NotFoundException('membership.not_found');
    }

    public function create(array $data): MembershipPlan
    {
        $plan = (new MembershipPlan())->setPosition($this->sorter->next($this->plans));

        $this->applyTranslation($plan, $this->locales->source(), $data);
        $this->updateSettings($plan, $data);

        return $plan;
    }

    public function settings(MembershipPlan $plan): array
    {
        return [
            'icon' => $plan->getIcon(),
            'price' => (float) MoneyHelper::fromMinor($plan->getPrice(), TikoFormatter::DECIMALS),
            'eventLimit' => $plan->getEventLimit(),
            'pageLimit' => $plan->getPageLimit(),
            'eventFormat' => $plan->getEventFormat()?->value,
            'features' => $plan->getFeatures(),
            'featured' => $plan->isFeatured(),
            'enabled' => $plan->isEnabled(),
        ];
    }

    public function updateSettings(MembershipPlan $plan, array $data): void
    {
        $plan
            ->setIcon((string) $data['icon'])
            ->setEventLimit(($data['eventLimit'] ?? null) === null ? null : (int) $data['eventLimit'])
            ->setPageLimit(($data['pageLimit'] ?? null) === null ? null : (int) $data['pageLimit'])
            ->setEventFormat(BoostFormat::tryFrom((string) ($data['eventFormat'] ?? '')))
            ->setFeatures($data['features'] ?? [])
            ->setPrice($plan->isStandard() ? 0 : $this->formatter->toMinor($data['price']))
            ->setFeatured(!$plan->isStandard() && $data['featured'])
            ->setEnabled($plan->isStandard() || $data['enabled']);

        $this->plans->save($plan, true);
        $this->memberships->syncEventFormats();
    }

    public function translation(MembershipPlan $plan, string $locale): array
    {
        $translation = $plan->getTranslation($locale);

        return [
            'name' => $translation?->getName(),
            'description' => $translation?->getDescription(),
            'advantages' => $translation?->getAdvantages(),
        ];
    }

    public function saveTranslation(MembershipPlan $plan, string $locale, array $data): void
    {
        $this->applyTranslation($plan, $locale, $data);
        $this->plans->save($plan, true);
    }

    public function removeTranslation(MembershipPlan $plan, string $locale): void
    {
        if ($locale === $this->locales->source()) {
            throw new BadRequestException('locale.source_required');
        }

        $plan->removeTranslation($plan->getTranslation($locale) ?? throw new NotFoundException('locale.not_found'));
        $this->plans->save($plan, true);
    }

    public function delete(MembershipPlan $plan): void
    {
        if ($plan->isStandard()) {
            throw new BadRequestException('membership.standard');
        }

        if ($this->memberships->count(['plan' => $plan]) > 0) {
            throw new BadRequestException('membership.in_use');
        }

        $this->plans->delete($plan, true);
    }

    private function applyTranslation(MembershipPlan $plan, string $locale, array $data): void
    {
        $plan->getOrCreateTranslation($locale)
            ->setName((string) $data['name'])
            ->setDescription($data['description'] ?? null)
            ->setAdvantages($data['advantages'] ?? null);
    }
}
