<?php

declare(strict_types=1);

namespace App\Entity;

use App\Entity\Trait\IdTrait;
use App\Entity\Trait\PostalAddressTrait;
use App\Entity\Trait\TimestampableTrait;
use App\Repository\StoreOrderRepository;
use App\Store\Enum\StoreOrderStatus;
use DateTimeImmutable;
use NeoPHP\Package\Orm\Collection\ArrayCollection;
use NeoPHP\Package\Orm\Contract\CollectionInterface;
use NeoPHP\Package\Orm\Mapping as ORM;

#[ORM\Entity(repository: StoreOrderRepository::class)]
#[ORM\Index(columns: ['reference'], unique: true)]
#[ORM\Index(columns: ['status'])]
class StoreOrder
{
    use IdTrait;
    use TimestampableTrait;
    use PostalAddressTrait;

    #[ORM\Column(length: 20)]
    private string $reference = '';

    #[ORM\ManyToOne(User::class, nullable: false, onDelete: 'CASCADE')]
    private ?User $user = null;

    #[ORM\Column(length: 20)]
    private StoreOrderStatus $status = StoreOrderStatus::Pending;

    #[ORM\Column]
    private int $itemsTotal = 0;

    #[ORM\ManyToOne(StoreCoupon::class, nullable: true, onDelete: 'SET NULL')]
    private ?StoreCoupon $coupon = null;

    #[ORM\Column(length: StoreCoupon::CODE_LENGTH, nullable: true)]
    private ?string $couponCode = null;

    #[ORM\Column]
    private int $discount = 0;

    #[ORM\Column]
    private int $shippingPrice = 0;

    #[ORM\Column]
    private int $weight = 0;

    #[ORM\Column(length: 100, nullable: true)]
    private ?string $zoneName = null;

    #[ORM\Column(length: 100, nullable: true)]
    private ?string $delay = null;

    #[ORM\Column(length: 500, nullable: true)]
    private ?string $comment = null;

    #[ORM\Column(length: 100, nullable: true)]
    private ?string $carrier = null;

    #[ORM\Column(length: 100, nullable: true)]
    private ?string $trackingNumber = null;

    #[ORM\Column(length: 500, nullable: true)]
    private ?string $trackingUrl = null;

    #[ORM\Column(type: 'text', nullable: true)]
    private ?string $digitalContent = null;

    #[ORM\Column(length: 1000, nullable: true)]
    private ?string $cancelNote = null;

    #[ORM\Column(nullable: true)]
    private ?DateTimeImmutable $preparedAt = null;

    #[ORM\Column(nullable: true)]
    private ?DateTimeImmutable $contentSentAt = null;

    #[ORM\Column(nullable: true)]
    private ?DateTimeImmutable $shippedAt = null;

    #[ORM\Column(nullable: true)]
    private ?DateTimeImmutable $deliveredAt = null;

    #[ORM\Column(nullable: true)]
    private ?DateTimeImmutable $cancelledAt = null;

    #[ORM\OneToMany(StoreOrderItem::class, mappedBy: 'order', cascade: ['persist', 'remove'], orphanRemoval: true, orderBy: ['id' => 'ASC'])]
    private CollectionInterface $items;

    public function __construct(string $reference, User $user)
    {
        $this->reference = $reference;
        $this->user = $user;
        $this->items = new ArrayCollection();
    }

    public function getReference(): string
    {
        return $this->reference;
    }

    public function getUser(): ?User
    {
        return $this->user;
    }

    public function getStatus(): StoreOrderStatus
    {
        return $this->status;
    }

    public function getItemsTotal(): int
    {
        return $this->itemsTotal;
    }

    public function getCouponCode(): ?string
    {
        return $this->couponCode;
    }

    public function getDiscount(): int
    {
        return $this->discount;
    }

    public function applyCoupon(StoreCoupon $coupon, int $discount): static
    {
        $this->coupon = $coupon;
        $this->couponCode = $coupon->getCode();
        $this->discount = max(0, min($discount, $this->itemsTotal));

        return $this;
    }

    public function getShippingPrice(): int
    {
        return $this->shippingPrice;
    }

    public function getWeight(): int
    {
        return $this->weight;
    }

    public function getZoneName(): ?string
    {
        return $this->zoneName;
    }

    public function setZoneName(?string $zoneName): static
    {
        $this->zoneName = $zoneName;

        return $this;
    }

    public function getDelay(): ?string
    {
        return $this->delay;
    }

    public function setDelay(?string $delay): static
    {
        $this->delay = $delay;

        return $this;
    }

    public function getComment(): ?string
    {
        return $this->comment;
    }

    public function setComment(?string $comment): static
    {
        $this->comment = $comment;

        return $this;
    }

    public function getCarrier(): ?string
    {
        return $this->carrier;
    }

    public function getTrackingNumber(): ?string
    {
        return $this->trackingNumber;
    }

    public function getTrackingUrl(): ?string
    {
        return $this->trackingUrl;
    }

    public function getDigitalContent(): ?string
    {
        return $this->digitalContent;
    }

    public function getCancelNote(): ?string
    {
        return $this->cancelNote;
    }

    public function getPreparedAt(): ?DateTimeImmutable
    {
        return $this->preparedAt;
    }

    public function getContentSentAt(): ?DateTimeImmutable
    {
        return $this->contentSentAt;
    }

    public function getShippedAt(): ?DateTimeImmutable
    {
        return $this->shippedAt;
    }

    public function getDeliveredAt(): ?DateTimeImmutable
    {
        return $this->deliveredAt;
    }

    public function getCancelledAt(): ?DateTimeImmutable
    {
        return $this->cancelledAt;
    }

    public function getItems(): CollectionInterface
    {
        return $this->items;
    }

    public function addItem(StoreOrderItem $item): static
    {
        $this->items->add($item);
        $item->setOrder($this);
        $this->itemsTotal += $item->getTotal();
        $this->weight += $item->getWeight() * $item->getQuantity();

        return $this;
    }

    public function setShipping(string $zoneName, ?string $delay, int $price): static
    {
        $this->zoneName = $zoneName;
        $this->delay = $delay;
        $this->shippingPrice = $price;

        return $this;
    }

    public function setRecipient(ShippingAddress $address): static
    {
        $this->firstName = $address->getFirstName();
        $this->lastName = $address->getLastName();
        $this->address = $address->getAddress();
        $this->addressExtra = $address->getAddressExtra();
        $this->postalCode = $address->getPostalCode();
        $this->cityName = $address->getCityName();
        $this->countryCode = $address->getCountryCode();
        $this->phone = $address->getPhone();

        return $this;
    }

    public function forgetRecipient(string $name): static
    {
        $this->firstName = $name;
        $this->lastName = '';
        $this->address = '';
        $this->addressExtra = null;
        $this->postalCode = '';
        $this->cityName = '';
        $this->phone = null;
        $this->comment = null;

        return $this;
    }

    public function getTotal(): int
    {
        return $this->itemsTotal - $this->discount + $this->shippingPrice;
    }

    public function getQuantity(): int
    {
        return array_sum(array_map(static fn (StoreOrderItem $item): int => $item->getQuantity(), iterator_to_array($this->items, false)));
    }

    public function hasPhysical(): bool
    {
        foreach ($this->items as $item) {
            if ($item->isPhysical()) {
                return true;
            }
        }

        return false;
    }

    public function hasDigital(): bool
    {
        foreach ($this->items as $item) {
            if (!$item->isPhysical()) {
                return true;
            }
        }

        return false;
    }

    public function isPending(): bool
    {
        return $this->status === StoreOrderStatus::Pending;
    }

    public function isCancelled(): bool
    {
        return $this->status === StoreOrderStatus::Cancelled;
    }

    public function isDelivered(): bool
    {
        return $this->status === StoreOrderStatus::Delivered;
    }

    public function isShipped(): bool
    {
        return $this->status === StoreOrderStatus::Shipped;
    }

    public function isContentMissing(): bool
    {
        return $this->digitalContent === null && $this->hasDigital();
    }

    public function markPreparing(): static
    {
        $this->status = StoreOrderStatus::Preparing;
        $this->preparedAt = new DateTimeImmutable();

        return $this;
    }

    public function markShipped(?string $carrier, ?string $number, ?string $url): static
    {
        $this->status = StoreOrderStatus::Shipped;
        $this->shippedAt ??= new DateTimeImmutable();
        $this->carrier = $carrier;
        $this->trackingNumber = $number;
        $this->trackingUrl = $url;

        return $this;
    }

    public function markDelivered(): static
    {
        $this->status = StoreOrderStatus::Delivered;
        $this->deliveredAt = new DateTimeImmutable();

        return $this;
    }

    public function sendContent(string $content): static
    {
        $this->digitalContent = $content;
        $this->contentSentAt = new DateTimeImmutable();

        return $this;
    }

    public function markCancelled(?string $note): static
    {
        $this->status = StoreOrderStatus::Cancelled;
        $this->cancelNote = $note;
        $this->cancelledAt = new DateTimeImmutable();

        return $this;
    }
}
