<?php

declare(strict_types=1);

namespace App\Event\Boost;

use App\Entity\BoostOffer;
use App\Event\Enum\BoostFormat;
use App\Helper\MoneyHelper;
use App\Repository\BoostOfferRepository;
use App\Shared\Exception\NotFoundException;
use App\Shared\Ordering\PositionSorter;
use App\Wallet\TikoFormatter;

class BoostOfferManager
{
    public function __construct(
        private BoostOfferRepository $offers,
        private PositionSorter $sorter,
        private TikoFormatter $formatter,
    ) {
    }

    public function find(int $id): BoostOffer
    {
        return $this->offers->find($id) ?? throw new NotFoundException('boost.offer_not_found');
    }

    public function create(array $data): void
    {
        $this->update((new BoostOffer())->setPosition($this->sorter->next($this->offers)), $data);
    }

    public function data(BoostOffer $offer): array
    {
        return [
            'format' => $offer->getFormat()->value,
            'days' => $offer->getDays(),
            'price' => (float) MoneyHelper::fromMinor($offer->getPrice(), TikoFormatter::DECIMALS),
            'enabled' => $offer->isEnabled(),
        ];
    }

    public function update(BoostOffer $offer, array $data): void
    {
        $this->offers->save(
            $offer
                ->setFormat(BoostFormat::from((string) $data['format']))
                ->setDays((int) $data['days'])
                ->setPrice($this->formatter->toMinor($data['price']))
                ->setEnabled((bool) $data['enabled']),
            true,
        );
    }

    public function delete(BoostOffer $offer): void
    {
        $this->offers->delete($offer, true);
    }
}
