<?php

declare(strict_types=1);

namespace App\Wallet\Shop;

use App\Entity\TikoPack;
use App\Helper\MoneyHelper;
use App\Repository\TikoPackRepository;
use App\Shared\Exception\NotFoundException;
use App\Shared\Ordering\PositionSorter;
use App\Wallet\Shop\Enum\PackDiscount;
use App\Wallet\TikoFormatter;

class TikoPackManager
{
    public const PRICE_MIN = 100;

    public function __construct(
        private TikoPackRepository $packs,
        private PositionSorter $sorter,
        private TikoFormatter $formatter,
    ) {
    }

    public function find(int $id): TikoPack
    {
        return $this->packs->find($id) ?? throw new NotFoundException('tiko_pack.not_found');
    }

    public function create(array $data): array
    {
        return $this->apply((new TikoPack())->setPosition($this->sorter->next($this->packs)), $data);
    }

    public function data(TikoPack $pack): array
    {
        return [
            'tikos' => (float) MoneyHelper::fromMinor($pack->getTikos(), TikoFormatter::DECIMALS),
            'discountType' => $pack->getDiscountType()?->value,
            'discount' => $pack->getDiscountType() === null ? null : (float) MoneyHelper::fromMinor($pack->getDiscount(), TikoFormatter::DECIMALS),
            'featured' => $pack->isFeatured(),
            'enabled' => $pack->isEnabled(),
        ];
    }

    public function update(TikoPack $pack, array $data): array
    {
        return $this->apply($pack, $data);
    }

    public function delete(TikoPack $pack): void
    {
        $this->packs->delete($pack, true);
    }

    private function apply(TikoPack $pack, array $data): array
    {
        $tikos = $this->formatter->toMinor($data['tikos']);
        $type = PackDiscount::tryFrom((string) ($data['discountType'] ?? ''));
        $discount = $type === null ? 0 : $this->formatter->toMinor($data['discount'] ?? 0);

        if ($type !== null && $discount <= 0) {
            return ['discount' => 'admin.tiko_pack_discount'];
        }

        $price = $type?->apply($tikos, $discount) ?? $tikos;

        if ($price < self::PRICE_MIN) {
            return ['discount' => 'admin.tiko_pack_price'];
        }

        $this->packs->save(
            $pack
                ->setTikos($tikos)
                ->setDiscount($type, $discount)
                ->setPrice($price)
                ->setFeatured((bool) $data['featured'])
                ->setEnabled((bool) $data['enabled']),
            true,
        );

        return [];
    }
}
