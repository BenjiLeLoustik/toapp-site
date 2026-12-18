<?php

declare(strict_types=1);

namespace App\Website;

use App\Shared\Exception\RuntimeException;
use NeoPHP\Component\HttpClient\Exception\HttpClientException;
use NeoPHP\Component\HttpClient\HttpClientManagerInterface;

class CurrencyRates
{
    private const API_URL = 'https://api.frankfurter.dev/v1/latest';

    private const HEADERS = ['User-Agent' => 'CurrencyRatesFetcher/1.0'];

    private const BASE = 'EUR';

    private const TIMEOUT = 15;

    public function __construct(
        private HttpClientManagerInterface $http,
    ) {
    }

    public function from(string $base): array
    {
        $rates = [self::BASE => 1.0, ...$this->fetch()];

        if (!isset($rates[$base])) {
            throw new RuntimeException('currency.base_not_covered', ['code' => $base]);
        }

        return array_map(static fn (float $rate): float => $rate / $rates[$base], $rates);
    }

    private function fetch(): array
    {
        try {
            $response = $this->http->get(self::API_URL, [
                'query' => ['base' => self::BASE],
                'headers' => self::HEADERS,
                'timeout' => self::TIMEOUT,
            ]);

            if (!$response->isSuccessful()) {
                throw new RuntimeException('currency.unreachable');
            }

            $rates = $response->toArray()['rates'] ?? null;
        } catch (HttpClientException $exception) {
            throw new RuntimeException('currency.unreachable', [], $exception);
        }

        if (!is_array($rates) || $rates === []) {
            throw new RuntimeException('currency.unreachable');
        }

        return array_map('floatval', array_filter($rates, static fn (mixed $rate): bool => is_numeric($rate) && (float) $rate > 0));
    }
}
