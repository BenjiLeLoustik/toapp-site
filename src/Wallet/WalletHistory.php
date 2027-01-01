<?php

declare(strict_types=1);

namespace App\Wallet;

use App\Entity\User;
use App\Helper\StringHelper;
use App\Repository\WalletTransactionRepository;
use App\Shared\Pagination\Paginator;
use App\Wallet\Enum\HistoryPeriod;
use App\Wallet\Enum\WalletTransactionType;
use NeoPHP\Component\Http\Request\Request;
use NeoPHP\Package\Translation\TranslationManagerInterface;

class WalletHistory
{
    public function __construct(
        private WalletTransactionRepository $transactions,
        private Paginator $paginator,
        private TranslationManagerInterface $translator,
    ) {
    }

    public function view(User $user, Request $request, int $perPage = Paginator::PER_PAGE): array
    {
        $query = trim($request->query->getString('q'));
        $type = WalletTransactionType::tryFrom($request->query->getString('type'));
        $period = HistoryPeriod::tryFrom($request->query->getString('period'));

        return [
            'page' => $this->paginator->paginate(
                $this->transactions->createFilteredQuery($user, $query, $this->matches($query), $type, $period?->since()),
                (int) $request->query->getString('page', '1'),
                Paginator::size($request, $perPage),
            ),
            'query' => $query,
            'type' => $type?->value ?? '',
            'types' => $this->transactions->types($user),
            'period' => $period?->value ?? '',
            'periods' => HistoryPeriod::cases(),
        ];
    }

    private function matches(string $query): array
    {
        $needle = $this->normalize($query);

        return $needle === '' ? [] : array_values(array_filter(
            WalletTransactionType::cases(),
            fn (WalletTransactionType $type): bool => str_contains(
                $this->normalize($this->translator->translate($type->getTranslationKey(), [], $type->getTranslationDomain())),
                $needle,
            ),
        ));
    }

    private function normalize(string $value): string
    {
        return mb_strtolower(StringHelper::toAscii($value));
    }
}
