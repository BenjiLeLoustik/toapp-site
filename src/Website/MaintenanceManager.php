<?php

declare(strict_types=1);

namespace App\Website;

use App\Entity\WebsiteMaintenance;
use App\Repository\WebsiteMaintenanceRepository;
use App\Service\FormatContext;
use App\Shared\Exception\BadRequestException;
use App\Shared\Exception\NotFoundException;
use App\Shared\Translation\ContentLocales;

class MaintenanceManager
{
    public function __construct(
        private WebsiteMaintenanceRepository $maintenances,
        private ContentLocales $locales,
        private FormatContext $format,
    ) {
    }

    public function find(int $id): WebsiteMaintenance
    {
        return $this->maintenances->find($id) ?? throw new NotFoundException('maintenance.not_found');
    }

    public function create(array $data): WebsiteMaintenance
    {
        $maintenance = new WebsiteMaintenance();
        $this->applySettings($maintenance, $data);
        $this->saveTranslation($maintenance, $this->locales->source(), $data);

        return $maintenance;
    }

    public function settings(WebsiteMaintenance $maintenance): array
    {
        return [
            'enabled' => $maintenance->isEnabled(),
            'startsAt' => $this->format->toDisplay($maintenance->getStartsAt()),
            'endsAt' => $this->format->toDisplay($maintenance->getEndsAt()),
            'allowedIps' => implode("\n", $maintenance->getAllowedIps()),
        ];
    }

    public function updateSettings(WebsiteMaintenance $maintenance, array $data): void
    {
        $this->applySettings($maintenance, $data);
        $this->maintenances->save($maintenance, true);
    }

    public function translation(WebsiteMaintenance $maintenance, string $locale): array
    {
        $translation = $maintenance->getTranslation($locale);

        return [
            'title' => $translation?->getTitle(),
            'message' => $translation?->getMessage(),
        ];
    }

    public function saveTranslation(WebsiteMaintenance $maintenance, string $locale, array $data): void
    {
        $maintenance->getOrCreateTranslation($locale)
            ->setTitle($data['title'])
            ->setMessage($data['message']);
        $this->maintenances->save($maintenance, true);
    }

    public function removeTranslation(WebsiteMaintenance $maintenance, string $locale): void
    {
        if ($locale === $this->locales->source()) {
            throw new BadRequestException('locale.source_required');
        }

        $translation = $maintenance->getTranslation($locale) ?? throw new NotFoundException('locale.not_found');
        $maintenance->removeTranslation($translation);
        $this->maintenances->save($maintenance, true);
    }

    public function delete(WebsiteMaintenance $maintenance): void
    {
        $this->maintenances->delete($maintenance, true);
    }

    private function applySettings(WebsiteMaintenance $maintenance, array $data): void
    {
        $startsAt = $this->format->toStorage($data['startsAt'] ?? null);
        $endsAt = $this->format->toStorage($data['endsAt'] ?? null);

        if ($startsAt !== null && $endsAt !== null && $endsAt <= $startsAt) {
            throw new BadRequestException('maintenance.invalid_dates');
        }

        $maintenance
            ->setEnabled((bool) $data['enabled'])
            ->setStartsAt($startsAt)
            ->setEndsAt($endsAt)
            ->setAllowedIps($this->ips((string) ($data['allowedIps'] ?? '')));
    }

    private function ips(string $value): array
    {
        $ips = array_values(array_unique(preg_split('/[\s,]+/', $value, -1, PREG_SPLIT_NO_EMPTY) ?: []));

        foreach ($ips as $ip) {
            [$address, $mask] = explode('/', $ip, 2) + [1 => null];
            $bits = str_contains($address, ':') ? 128 : 32;

            if (filter_var($address, FILTER_VALIDATE_IP) === false || ($mask !== null && (!ctype_digit($mask) || (int) $mask > $bits))) {
                throw new BadRequestException('maintenance.invalid_ip', [
                    'ip' => $ip,
                ]);
            }
        }

        return $ips;
    }
}
