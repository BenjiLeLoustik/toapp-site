<?php

declare(strict_types=1);

namespace App\Website;

use App\Entity\WebsiteCurrency;
use App\Repository\EventRepository;
use App\Repository\EventReservationRepository;
use App\Repository\WebsiteCurrencyRepository;
use App\Shared\Exception\BadRequestException;
use App\Shared\Exception\NotFoundException;
use App\Shared\Ordering\PositionSorter;

class CurrencyManager
{
    private const RATE_FORMAT = '%.10F';

    public function __construct(
        private WebsiteCurrencyRepository $currencies,
        private EventRepository $events,
        private EventReservationRepository $reservations,
        private CurrencyRates $rates,
        private WebsiteContext $website,
        private PositionSorter $sorter,
    ) {
    }

    public function find(int $id): WebsiteCurrency
    {
        return $this->currencies->find($id) ?? throw new NotFoundException('currency.not_found');
    }

    public function create(array $data): WebsiteCurrency
    {
        $currency = (new WebsiteCurrency())->setCode((string) $data['code']);

        if ($this->currencies->findOneByCode($currency->getCode()) !== null) {
            throw new BadRequestException('currency.already_added');
        }

        $this->apply($currency->setPosition($this->sorter->next($this->currencies)), $data);

        return $currency;
    }

    public function data(WebsiteCurrency $currency): array
    {
        return [
            'symbol' => $currency->getSymbol(),
            'decimals' => $currency->getDecimals(),
            'rate' => $this->readable($currency->getRate()),
            'enabled' => $currency->isEnabled(),
        ];
    }

    public function update(WebsiteCurrency $currency, array $data): void
    {
        if (!$data['enabled'] && $this->isDefault($currency)) {
            throw new BadRequestException('currency.required');
        }

        if ((int) $data['decimals'] !== $currency->getDecimals() && $this->isUsed($currency)) {
            throw new BadRequestException('currency.decimals_in_use');
        }

        $this->apply($currency, $data);
    }

    public function delete(WebsiteCurrency $currency): void
    {
        if ($this->isDefault($currency)) {
            throw new BadRequestException('currency.required');
        }

        if ($this->isUsed($currency)) {
            throw new BadRequestException('currency.in_use');
        }

        $this->currencies->delete($currency, true);
    }

    public function refresh(): array
    {
        $base = $this->website->defaultCurrency() ?? throw new BadRequestException('currency.no_default');
        $rates = $this->rates->from($base->getCode());
        $missing = [];

        foreach ($this->currencies->findAll() as $currency) {
            if (!isset($rates[$currency->getCode()])) {
                $missing[] = $currency->getCode();

                continue;
            }

            $this->currencies->save($currency->setRate(sprintf(self::RATE_FORMAT, $rates[$currency->getCode()])));
        }

        $this->currencies->getOrm()->flush();

        return $missing;
    }

    public function rebase(WebsiteCurrency $base): void
    {
        $divisor = (float) $base->getRate();

        if ($divisor <= 0.0 || $divisor === 1.0) {
            return;
        }

        foreach ($this->currencies->findAll() as $currency) {
            $this->currencies->save($currency->setRate(sprintf(self::RATE_FORMAT, (float) $currency->getRate() / $divisor)));
        }
    }

    public function isDefault(WebsiteCurrency $currency): bool
    {
        return $this->website->defaultCurrency()?->getId() === $currency->getId();
    }

    private function isUsed(WebsiteCurrency $currency): bool
    {
        return $this->events->count(['currency' => $currency->getCode()]) > 0
            || $this->reservations->count(['currency' => $currency->getCode()]) > 0;
    }

    private function apply(WebsiteCurrency $currency, array $data): void
    {
        $rate = $this->isDefault($currency) && $currency->getId() !== null ? '1' : str_replace(',', '.', trim((string) ($data['rate'] ?? '')));

        if ((float) $rate <= 0.0) {
            throw new BadRequestException('currency.invalid_rate');
        }

        if ($this->readable($currency->getRate()) !== $this->readable($rate) || $currency->getId() === null) {
            $currency->setRate($rate);
        }

        $this->currencies->save(
            $currency
                ->setSymbol($data['symbol'] ?? Currencies::symbol($currency->getCode(), $this->website->locale()?->getCode()))
                ->setDecimals((int) $data['decimals'])
                ->setEnabled((bool) $data['enabled']),
            true,
        );
    }

    private function readable(string $rate): string
    {
        return str_contains($rate, '.') ? rtrim(rtrim($rate, '0'), '.') : $rate;
    }
}
