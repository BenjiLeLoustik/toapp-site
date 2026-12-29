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
    private const API_URL = 'https://api.stripe.com/';

    private const API_VERSION = '2026-12-16.endive';

    private const DASHBOARD_URL = 'https://dashboard.stripe.com/%s%s/%s';

    private const KEY_PATTERN = '/^(?:sk|rk)_(live|test)_\w+$/';

    private const WEBHOOK_PATTERN = '/^whsec_\S+$/';

    private const PAYMENT_ERRORS = ['default' => 'shop.payment_unavailable'];

    private const PAYOUT_ERRORS = ['default' => 'withdrawal.stripe', 'balance_insufficient' => 'withdrawal.balance'];

    private const TIMEOUT = 20;

    private const BALANCE_TIMEOUT = 5;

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
        return $this->dashboard('payments', $payment, $live);
    }

    public function transferUrl(string $transfer, bool $live): string
    {
        return $this->dashboard('connect/transfers', $transfer, $live);
    }

    public function accountUrl(string $account, bool $live): string
    {
        return $this->dashboard('connect/accounts', $account, $live);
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

    public function findSession(PaymentMode $mode, string $payment): ?array
    {
        $data = $this->call($mode, 'GET', 'checkout/sessions?' . http_build_query(['payment_intent' => $payment, 'limit' => 1]));

        return is_array($data['data'][0] ?? null) ? $data['data'][0] : null;
    }

    public function paymentFee(PaymentMode $mode, string $payment): ?int
    {
        $data = $this->call($mode, 'GET', 'payment_intents/' . rawurlencode($payment) . '?' . http_build_query([
            'expand' => ['latest_charge.balance_transaction'],
        ]));
        $transaction = $data['latest_charge']['balance_transaction'] ?? null;

        if (!is_array($transaction) || !isset($transaction['fee'])) {
            return null;
        }

        $rate = (float) ($transaction['exchange_rate'] ?? 0);

        return (int) round((int) $transaction['fee'] / ($rate > 0 ? $rate : 1));
    }

    public function expireSession(PaymentMode $mode, string $id): array
    {
        return $this->call($mode, 'POST', 'checkout/sessions/' . rawurlencode($id) . '/expire');
    }

    public function balance(PaymentMode $mode, string $currency): array
    {
        $data = $this->call($mode, 'GET', 'balance', ['timeout' => self::BALANCE_TIMEOUT], self::PAYOUT_ERRORS);
        $balance = [];

        foreach (['available', 'pending'] as $type) {
            $amounts = array_column($data[$type] ?? [], 'amount', 'currency');
            $balance[$type] = (int) ($amounts[strtolower($currency)] ?? 0);
        }

        return $balance;
    }

    public function createAccount(PaymentMode $mode, string $email, string $country): array
    {
        return $this->core($mode, 'POST', 'accounts', [
            'contact_email' => $email,
            'identity' => ['country' => $country],
            'dashboard' => 'express',
            'defaults' => [
                'responsibilities' => [
                    'fees_collector' => 'application',
                    'losses_collector' => 'application',
                ],
            ],
            'configuration' => [
                'recipient' => [
                    'capabilities' => ['stripe_balance' => ['stripe_transfers' => ['requested' => true]]],
                ],
            ],
        ]);
    }

    public function account(PaymentMode $mode, string $id): array
    {
        return $this->core($mode, 'GET', 'accounts/' . rawurlencode($id) . '?' . http_build_query([
            'include' => ['configuration.recipient', 'requirements'],
        ]));
    }

    public function accountLink(PaymentMode $mode, string $id, string $refreshUrl, string $returnUrl): array
    {
        return $this->core($mode, 'POST', 'account_links', [
            'account' => $id,
            'use_case' => [
                'type' => 'account_onboarding',
                'account_onboarding' => [
                    'refresh_url' => $refreshUrl,
                    'return_url' => $returnUrl,
                ],
            ],
        ]);
    }

    public function loginLink(PaymentMode $mode, string $id): array
    {
        return $this->call($mode, 'POST', 'accounts/' . rawurlencode($id) . '/login_links', [], self::PAYOUT_ERRORS);
    }

    public function createTransfer(PaymentMode $mode, array $parameters, string $idempotencyKey): array
    {
        return $this->call($mode, 'POST', 'transfers', [
            'body' => $parameters,
            'headers' => ['Idempotency-Key' => $idempotencyKey],
        ], self::PAYOUT_ERRORS);
    }

    public function findTransfer(PaymentMode $mode, string $account, string $group): ?array
    {
        $data = $this->call($mode, 'GET', 'transfers?' . http_build_query([
            'destination' => $account,
            'transfer_group' => $group,
            'limit' => 1,
        ]), [], self::PAYOUT_ERRORS);

        return is_array($data['data'][0] ?? null) ? $data['data'][0] : null;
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

    private function core(PaymentMode $mode, string $method, string $path, ?array $data = null): array
    {
        return $this->request($mode, $method, 'v2/core/' . $path, [
            'headers' => ['Stripe-Version' => self::API_VERSION],
            ...($data === null ? [] : ['json' => $data]),
        ], self::PAYOUT_ERRORS);
    }

    private function dashboard(string $section, string $id, bool $live): string
    {
        return sprintf(self::DASHBOARD_URL, $live ? '' : 'test/', $section, rawurlencode($id));
    }

    private function call(PaymentMode $mode, string $method, string $path, array $options = [], array $errors = self::PAYMENT_ERRORS): array
    {
        return $this->request($mode, $method, 'v1/' . $path, $options, $errors);
    }

    private function request(PaymentMode $mode, string $method, string $path, array $options, array $errors): array
    {
        if (!$this->isConfigured($mode)) {
            throw new RuntimeException($errors['default']);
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

            throw new RuntimeException($errors['default'], [], $exception);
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

            throw new RuntimeException($errors[(string) ($error['code'] ?? '')] ?? $errors['default']);
        }

        return $data;
    }
}
