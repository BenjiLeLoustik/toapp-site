<?php

declare(strict_types=1);

namespace App\Activity;

use App\Entity\BoostOffer;
use App\Entity\Expense;
use App\Entity\MembershipPlan;
use App\Entity\Product;
use App\Entity\ProductVariant;
use App\Entity\ShippingRate;
use App\Entity\ShippingZone;
use App\Entity\ShopSettings;
use App\Entity\StoreCoupon;
use App\Entity\TikoPack;
use App\Entity\User;
use App\Helper\MoneyHelper;
use App\Shared\Enum\TranslatableEnumInterface;
use App\Wallet\TikoFormatter;
use BackedEnum;
use DateTimeInterface;

class ActivityChanges
{
    private const MAX_LENGTH = 300;

    private const IGNORED_FIELDS = [
        'data', 'termsAcceptedAt', 'deletedAt', 'remindedAt', 'rateUpdatedAt',
        'createdAt', 'updatedAt', 'position', 'slug', 'roles', 'token', 'sourceHash', 'publicId',
        'decidedAt', 'decidedBy', 'imageAuthor', 'imageLicense', 'imageSource', 'latitude', 'longitude',
    ];

    private const VALUELESS_FIELDS = [
        'password', 'totpSecret', 'backupCodes', 'content', 'message', 'bio', 'periods', 'hours', 'replyMessage', 'preferences',
        'coverPath', 'imagePath', 'avatarPath', 'bannerPath', 'logoPath', 'faviconPath', 'proofPath', 'svg', 'discountValue', 'targets', 'features', 'digitalContent', 'firstName', 'lastName', 'address', 'addressExtra', 'phone',
    ];

    private const AMOUNTS = [
        BoostOffer::class => ['price'],
        MembershipPlan::class => ['price'],
        TikoPack::class => ['tikos', 'price', 'discount'],
        ShopSettings::class => ['withdrawalMinimum', 'withdrawalFee', 'vatRate', 'taxRate'],
        Expense::class => ['amount'],
        Product::class => ['price'],
        ProductVariant::class => ['price'],
        ShippingRate::class => ['price'],
        ShippingZone::class => ['freeFrom'],
        StoreCoupon::class => ['minimumAmount'],
    ];

    private const USER_FIELDS = ['adminRole', 'blockedAt'];

    public function __construct(
        private ActivitySubject $subjects,
    ) {
    }

    public function fromEntity(object $entity, array $changeSet): array
    {
        $changes = [];

        foreach ($changeSet as $field => [$old, $new]) {
            if (in_array($field, self::IGNORED_FIELDS, true)) {
                continue;
            }

            if (in_array($field, self::AMOUNTS[$entity::class] ?? [], true)) {
                $old = $old === null ? null : MoneyHelper::fromMinor((int) $old, TikoFormatter::DECIMALS);
                $new = $new === null ? null : MoneyHelper::fromMinor((int) $new, TikoFormatter::DECIMALS);
            }

            $changes[] = $this->hasVisibleValue($entity, $field)
                ? ['field' => $field, 'old' => $this->normalize($old), 'new' => $this->normalize($new)]
                : $this->valueless($field);
        }

        return $changes;
    }

    public function fromTexts(array $old, array $new): array
    {
        $changes = [];

        foreach ($new as $key => $text) {
            $before = $this->clean((string) ($old[$key] ?? ''));
            $after = $this->clean((string) $text);

            if ($before !== $after) {
                $changes[] = ['field' => (string) $key, 'old' => $this->normalize($before), 'new' => $this->normalize($after)];
            }
        }

        return $changes;
    }

    public function removed(string $field, ?string $author, ?string $text): array
    {
        $parts = array_filter([$author, $this->clean((string) $text)], static fn (?string $part): bool => $part !== null && $part !== '');

        return ['field' => $field, 'old' => $parts === [] ? null : $this->shorten(implode(' · ', $parts)), 'new' => null];
    }

    public function valueless(string $field): array
    {
        return ['field' => $field];
    }

    private function hasVisibleValue(object $entity, string $field): bool
    {
        return $entity instanceof User
            ? in_array($field, self::USER_FIELDS, true)
            : !in_array($field, self::VALUELESS_FIELDS, true);
    }

    private function normalize(mixed $value): mixed
    {
        return match (true) {
            $value === null, $value === '', $value === [] => null,
            is_bool($value), is_int($value), is_float($value) => $value,
            $value instanceof TranslatableEnumInterface => ['enum' => $value->getTranslationKey()],
            $value instanceof BackedEnum => ['value' => (string) $value->value],
            $value instanceof DateTimeInterface => ['date' => $value->format('Y-m-d H:i:s')],
            is_array($value) => ['list' => array_values(array_map(fn (mixed $item): string => $this->shorten($item), $value))],
            is_object($value) => $this->subjects->describe($value),
            default => $this->shorten($value),
        };
    }

    private function shorten(mixed $value): string
    {
        $text = is_scalar($value) ? (string) $value : (string) json_encode($value, JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES);

        return mb_strlen($text) > self::MAX_LENGTH ? mb_substr($text, 0, self::MAX_LENGTH) . '…' : $text;
    }

    private function clean(string $text): string
    {
        return trim(str_replace(["\r\n", "\r"], "\n", $text));
    }
}
