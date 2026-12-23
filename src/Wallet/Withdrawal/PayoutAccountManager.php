<?php

declare(strict_types=1);

namespace App\Wallet\Withdrawal;

use App\Entity\PayoutAccount;
use App\Entity\User;
use App\Payment\Enum\PaymentMode;
use App\Payment\StripeClient;
use App\Repository\PayoutAccountRepository;
use App\Repository\WalletRepository;
use App\Shared\Exception\AppException;
use App\Shared\Exception\NotFoundException;
use App\Shared\Exception\RuntimeException;
use App\Wallet\Shop\ShopPayment;
use App\Website\WebsiteContext;
use NeoPHP\Component\Logger\Contract\LoggerInterface;
use NeoPHP\Component\Routing\RoutingManagerInterface;
use NeoPHP\Package\Orm\Contract\EntityManagerInterface;

class PayoutAccountManager
{
    private const DEFAULT_COUNTRY = 'FR';

    private const BLOCKING = ['currently_due', 'past_due'];

    private const ACTIVE = 'active';

    public function __construct(
        private EntityManagerInterface $entityManager,
        private PayoutAccountRepository $accounts,
        private WalletRepository $wallets,
        private StripeClient $stripe,
        private ShopPayment $payment,
        private RoutingManagerInterface $routing,
        private WebsiteContext $website,
        private LoggerInterface $logger,
    ) {
    }

    public function find(User $user): ?PayoutAccount
    {
        return $this->accounts->findOneForUser($user, $this->payment->isLive());
    }

    public function current(User $user): ?PayoutAccount
    {
        $account = $this->find($user);

        if ($account !== null && !$account->isReady()) {
            try {
                $this->refresh($account);
            } catch (AppException) {
                return $account;
            }
        }

        return $account;
    }

    public function country(User $user): string
    {
        return $user->getCountryCode() ?? $this->website->defaultCountry()?->getCode() ?? self::DEFAULT_COUNTRY;
    }

    public function start(User $user): string
    {
        $account = $this->entityManager->transactional(function () use ($user): PayoutAccount {
            $this->wallets->lockUser($user);
            $account = $this->find($user);

            if ($account === null) {
                $created = $this->stripe->createAccount($this->payment->mode(), (string) $user->getEmail(), $this->country($user));
                $account = new PayoutAccount($user, $this->payment->isLive(), $this->read($created, 'id'));
                $this->accounts->save($account);
            }

            return $account;
        });

        return $this->onboarding($account);
    }

    public function resume(User $user): string
    {
        return $this->onboarding($this->get($user));
    }

    public function dashboard(User $user): string
    {
        $account = $this->get($user);

        return $this->read($this->stripe->loginLink($this->mode($account), $account->getAccountId()), 'url');
    }

    public function refresh(PayoutAccount $account): void
    {
        $data = $this->stripe->account($this->mode($account), $account->getAccountId());
        $capabilities = $data['configuration']['recipient']['capabilities']['stripe_balance'] ?? [];
        $deadline = $data['requirements']['summary']['minimum_deadline']['status'] ?? null;
        $this->accounts->save($account->update(
            !in_array($deadline, self::BLOCKING, true),
            ($capabilities['stripe_transfers']['status'] ?? null) === self::ACTIVE
                && ($capabilities['payouts']['status'] ?? self::ACTIVE) === self::ACTIVE,
        ), true);

        if (!$account->isReady()) {
            $this->logger->info(sprintf(
                'The payout account %d is not ready: transfers %s, payouts %s, requirements %s.',
                $account->getId(),
                $this->describe($capabilities['stripe_transfers'] ?? null),
                $this->describe($capabilities['payouts'] ?? null),
                $deadline ?? 'none',
            ));
        }
    }

    public function forget(User $user): void
    {
        foreach ($this->accounts->findBy(['user' => $user]) as $account) {
            $this->accounts->delete($account);
        }

        $this->entityManager->flush();
    }

    private function describe(?array $capability): string
    {
        $codes = array_column($capability['status_details'] ?? [], 'code');

        return ($capability['status'] ?? 'unknown') . ($codes === [] ? '' : ' (' . implode(', ', $codes) . ')');
    }

    private function get(User $user): PayoutAccount
    {
        return $this->find($user) ?? throw new NotFoundException('withdrawal.account_missing');
    }

    private function mode(PayoutAccount $account): PaymentMode
    {
        return PaymentMode::of($account->isLive());
    }

    private function onboarding(PayoutAccount $account): string
    {
        return $this->read($this->stripe->accountLink(
            $this->mode($account),
            $account->getAccountId(),
            $this->routing->generate('wallet_payout_resume', [], true),
            $this->routing->generate('wallet_payout_return', [], true),
        ), 'url');
    }

    private function read(array $data, string $key): string
    {
        $value = $data[$key] ?? null;

        return is_string($value) && $value !== '' ? $value : throw new RuntimeException('withdrawal.stripe');
    }
}
