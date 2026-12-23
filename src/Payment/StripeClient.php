<?php

declare(strict_types=1);

namespace App\Payment;

use App\Payment\Enum\PaymentMode;
use App\Shared\Exception\RuntimeException;
use NeoPHP\Component\HttpClient\Exception\HttpClientException;
use NeoPHP\Component\HttpClient\HttpClientManagerInterface;
use NeoPHP\Component\Logger\Contract\LoggerInterface;

class StripeClient
{
    private const API_URL = 'https://api.stripe.com/v1/';

    private const DASHBOARD_URL = 'https://dashboard.stripe.com/%spayments/%s';

    private const KEY_PATTERN = '/^(?:sk|rk)_(live|test)_\w+$/';

    private const WEBHOOK_PATTERN = '/^whsec_\S+$/';

    private const TIMEOUT = 20;

    private const SIGNATURE_TOLERANCE = 300;

    private array $keys = [];

    private array $webhookSecrets = [];

    private array $values = [];

    public function __construct(
        private HttpClientManagerInterface $http,
        private LoggerInterface $logger,
        string $secretKey,
        string $webhookSecret,
        string $testSecretKey,
        string $testWebhookSecret,
    ) {
        foreach ([$testSecretKey, $secretKey] as $key) {
            if (preg_match(self::KEY_PATTERN, trim($key), $matches) === 1) {
                $this->keys[$matches[1]] = trim($key);
            }
        }

        $this->values = [
            PaymentMode::Live->value => ['key' => trim($secretKey), 'webhook' => trim($webhookSecret)],
            PaymentMode::Test->value => ['key' => trim($testSecretKey), 'webhook' => trim($testWebhookSecret)],
        ];

        foreach ($this->values as $mode => $values) {
            if (preg_match(self::WEBHOOK_PATTERN, $values['webhook']) === 1) {
                $this->webhookSecrets[$mode] = $values['webhook'];
            }
        }
    }

    public function isConfigured(PaymentMode $mode): bool
    {
        return isset($this->keys[$mode->value]);
    }

    public function keyState(PaymentMode $mode): string
    {
        return $this->state($this->isConfigured($mode), $this->values[$mode->value]['key']);
    }

    public function webhookState(PaymentMode $mode): string
    {
        return $this->state(isset($this->webhookSecrets[$mode->value]), $this->values[$mode->value]['webhook']);
    }

    public function dashboardUrl(string $payment, bool $live): string
    {
        return sprintf(self::DASHBOARD_URL, $live ? '' : 'test/', rawurlencode($payment));
    }

    public function createSession(PaymentMode $mode, array $parameters, string $idempotencyKey): array
    {
        return $this->call($mode, 'POST', 'checkout/sessions', [
            'body' => $parameters,
            'headers' => ['Idempotency-Key' => $idempotencyKey],
        ]);
    }

    public function session(PaymentMode $mode, string $id): array
    {
        return $this->call($mode, 'GET', 'checkout/sessions/' . rawurlencode($id));
    }

    public function expireSession(PaymentMode $mode, string $id): array
    {
        return $this->call($mode, 'POST', 'checkout/sessions/' . rawurlencode($id) . '/expire');
    }

    public function event(string $payload, string $signature): ?array
    {
        if (!$this->isSigned($payload, $signature)) {
            return null;
        }

        $event = json_decode($payload, true);

        return is_array($event) ? $event : null;
    }

    private function state(bool $accepted, string $value): string
    {
        return match (true) {
            $accepted => 'filled',
            $value === '' => 'missing',
            default => 'invalid',
        };
    }

    private function isSigned(string $payload, string $header): bool
    {
        $time = '';
        $signatures = [];

        foreach (explode(',', $header) as $part) {
            [$name, $value] = explode('=', trim($part), 2) + ['', ''];

            if ($name === 't') {
                $time = $value;
            } elseif ($name === 'v1') {
                $signatures[] = $value;
            }
        }

        if (!ctype_digit($time) || abs(time() - (int) $time) > self::SIGNATURE_TOLERANCE) {
            return false;
        }

        foreach ($this->webhookSecrets as $secret) {
            $expected = hash_hmac('sha256', $time . '.' . $payload, $secret);

            foreach ($signatures as $signature) {
                if (hash_equals($expected, $signature)) {
                    return true;
                }
            }
        }

        return false;
    }

    private function call(PaymentMode $mode, string $method, string $path, array $options = []): array
    {
        if (!$this->isConfigured($mode)) {
            throw new RuntimeException('shop.payment_unavailable');
        }

        try {
            $response = $this->http->request($method, self::API_URL . $path, $options + [
                'auth_bearer' => $this->keys[$mode->value],
                'timeout' => self::TIMEOUT,
                'max_redirects' => 0,
            ]);
            $data = $response->toArray(false);
        } catch (HttpClientException $exception) {
            $this->logger->error('Stripe could not be reached: ' . $exception->getMessage());

            throw new RuntimeException('shop.payment_unavailable', [], $exception);
        }

        if (!$response->isSuccessful()) {
            $error = is_array($data['error'] ?? null) ? $data['error'] : [];
            $this->logger->error(sprintf(
                'Stripe refused the request %s %s (%d): %s',
                $method,
                $path,
                $response->getStatusCode(),
                (string) ($error['message'] ?? $error['code'] ?? ''),
            ));

            throw new RuntimeException('shop.payment_unavailable');
        }

        return $data;
    }
}
