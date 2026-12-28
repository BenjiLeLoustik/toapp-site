<?php

declare(strict_types=1);

namespace App\Event\Promo;

use App\Entity\Event;
use App\Entity\EventPromoCode;
use App\Entity\EventReservation;
use App\Event\Promo\Enum\PromoCodeState;
use App\Event\Promo\Enum\PromoCodeType;
use App\Helper\MoneyHelper;
use App\Repository\EventPromoCodeRepository;
use App\Service\FormatContext;
use App\Shared\Exception\BadRequestException;
use App\Shared\Exception\NotFoundException;
use App\Wallet\TikoConverter;
use App\Website\WebsiteContext;
use DateTimeInterface;

class PromoCodeManager
{
    private const DEFAULT_DECIMALS = 2;

    private const END_OF_DAY = [23, 59];

    public function __construct(
        private EventPromoCodeRepository $codes,
        private WebsiteContext $website,
        private FormatContext $format,
        private TikoConverter $tikos,
    ) {
    }

    public function overview(Event $event): array
    {
        $codes = $this->codes->findUsable($event);
        $uses = $this->codes->countUses($codes);

        return array_map(fn (EventPromoCode $code): array => [
            'code' => $code,
            'uses' => $uses[$code->getId()] ?? 0,
            'state' => $this->state($code, $event, $uses[$code->getId()] ?? 0),
        ], $codes);
    }

    public function isOffered(Event $event): bool
    {
        if (!$event->hasPaidPrice()) {
            return false;
        }

        foreach ($this->overview($event) as $row) {
            if ($row['state'] === PromoCodeState::Active) {
                return true;
            }
        }

        return false;
    }

    public function find(Event $event, int $id): EventPromoCode
    {
        foreach ($this->codes->findUsable($event) as $code) {
            if ($code->getId() === $id) {
                return $code;
            }
        }

        throw new NotFoundException('promo_code.not_found');
    }

    public function data(?EventPromoCode $code): array
    {
        if ($code === null) {
            return ['type' => PromoCodeType::Percent->value, 'allDates' => true];
        }

        return [
            'code' => $code->getCode(),
            'type' => $code->getType()->value,
            'value' => $code->isPercent() ? $code->getValue() : (float) MoneyHelper::fromMinor($code->getValue(), $this->decimals($code->getCurrency())),
            'expiresAt' => $this->format->toDisplay($code->getExpiresAt()),
            'maxUses' => $code->getMaxUses(),
            'allDates' => $code->isForAllDates(),
        ];
    }

    public function save(Event $event, array $data, ?EventPromoCode $code = null): void
    {
        $type = PromoCodeType::from($data['type']);
        $known = $this->codes->findOneUsable($event, (string) $data['code']);

        if ($known !== null && $known !== $code) {
            throw new BadRequestException('promo_code.exists');
        }

        if ($type === PromoCodeType::Percent && ($data['value'] > EventPromoCode::RATE_MAX || floor((float) $data['value']) != $data['value'])) {
            throw new BadRequestException('promo_code.rate');
        }

        $code ??= (new EventPromoCode())->setEvent($event);
        $expiresAt = $data['expiresAt'] ?? null;

        $this->codes->save($code
            ->setCode((string) $data['code'])
            ->setDiscount(
                $type,
                $type === PromoCodeType::Percent ? (int) $data['value'] : MoneyHelper::toMinor($data['value'], $this->decimals($event->getCurrency())),
                $event->getCurrency(),
            )
            ->setExpiresAt($expiresAt instanceof DateTimeInterface ? $this->format->toStorage($expiresAt->setTime(...self::END_OF_DAY)) : null)
            ->setMaxUses(($data['maxUses'] ?? null) === null ? null : (int) $data['maxUses'])
            ->setAllDates((bool) ($data['allDates'] ?? false)), true);
    }

    public function toggle(Event $event, int $id): void
    {
        $code = $this->find($event, $id);
        $this->codes->save($code->setEnabled(!$code->isEnabled()), true);
    }

    public function delete(Event $event, int $id): void
    {
        $this->codes->delete($this->find($event, $id), true);
    }

    public function describe(Event $event, string $value): array
    {
        $code = $this->resolve($event, $value);

        return [
            'code' => $code->getCode(),
            'rate' => $code->isPercent() ? $code->getValue() : null,
            'amount' => $code->isPercent() ? 0 : $code->getValue(),
            'tikos' => $code->isPercent() ? 0 : ($this->tikos->convert($code->getValue(), $code->getCurrency()) ?? 0),
        ];
    }

    public function apply(EventReservation $reservation, ?string $value): void
    {
        if (trim((string) $value) !== '') {
            $reservation->applyPromoCode($this->resolve($reservation->getEvent(), $value));
        }
    }

    public function reserve(EventReservation $reservation): void
    {
        $code = $reservation->getPromoCode();

        if ($code !== null) {
            $this->codes->lock($code);
            $this->assertActive($code, $reservation->getEvent());
        }
    }

    private function resolve(Event $event, string $value): EventPromoCode
    {
        $code = $this->codes->findOneUsable($event, $value) ?? throw new BadRequestException('promo_code.invalid');
        $this->assertActive($code, $event);

        return $code;
    }

    private function assertActive(EventPromoCode $code, Event $event): void
    {
        $state = $this->state($code, $event, $this->codes->countUses([$code])[$code->getId()] ?? 0);

        if ($state !== PromoCodeState::Active) {
            throw new BadRequestException(match ($state) {
                PromoCodeState::Expired => 'promo_code.expired',
                PromoCodeState::Exhausted => 'promo_code.exhausted',
                default => 'promo_code.invalid',
            });
        }
    }

    private function state(EventPromoCode $code, Event $event, int $uses): PromoCodeState
    {
        return match (true) {
            !$code->isEnabled() => PromoCodeState::Disabled,
            $code->isExpired() => PromoCodeState::Expired,
            $code->getMaxUses() !== null && $uses >= $code->getMaxUses() => PromoCodeState::Exhausted,
            !$code->isPercent() && $code->getCurrency() !== $event->getCurrency() => PromoCodeState::Currency,
            default => PromoCodeState::Active,
        };
    }

    private function decimals(string $currency): int
    {
        return $this->website->findCurrency($currency)?->getDecimals() ?? self::DEFAULT_DECIMALS;
    }
}
