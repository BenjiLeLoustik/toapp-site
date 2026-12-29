<?php

declare(strict_types=1);

namespace App\Entity;

use App\Entity\Trait\IdTrait;
use App\Entity\Trait\TimestampableTrait;
use App\Payment\Enum\PaymentMode;
use App\Repository\ShopSettingsRepository;
use NeoPHP\Package\Orm\Contract\TranslatableInterface;
use NeoPHP\Package\Orm\Mapping as ORM;
use NeoPHP\Package\Orm\Translatable\TranslatableTrait;

#[ORM\Entity(repository: ShopSettingsRepository::class)]
class ShopSettings implements TranslatableInterface
{
    use IdTrait;
    use TimestampableTrait;
    use TranslatableTrait;

    #[ORM\Column]
    private bool $shopOpen = true;

    #[ORM\Column(length: 10)]
    private PaymentMode $paymentMode = PaymentMode::Live;

    #[ORM\Column]
    private bool $withdrawalsOpen = false;

    #[ORM\Column]
    private int $withdrawalMinimum = 1000;

    #[ORM\Column]
    private int $withdrawalFee = 0;

    #[ORM\Column(type: 'smallint')]
    private int $withdrawalDelay = 7;

    #[ORM\Column]
    private bool $boostsOpen = false;

    #[ORM\Column]
    private bool $storeOpen = false;

    #[ORM\Column]
    private int $vatRate = 0;

    #[ORM\Column]
    private int $taxRate = 0;

    public function getVatRate(): int
    {
        return $this->vatRate;
    }

    public function setVatRate(int $vatRate): static
    {
        $this->vatRate = $vatRate;

        return $this;
    }

    public function getTaxRate(): int
    {
        return $this->taxRate;
    }

    public function setTaxRate(int $taxRate): static
    {
        $this->taxRate = $taxRate;

        return $this;
    }

    public function isStoreOpen(): bool
    {
        return $this->storeOpen;
    }

    public function setStoreOpen(bool $storeOpen): static
    {
        $this->storeOpen = $storeOpen;

        return $this;
    }

    public function isBoostsOpen(): bool
    {
        return $this->boostsOpen;
    }

    public function setBoostsOpen(bool $boostsOpen): static
    {
        $this->boostsOpen = $boostsOpen;

        return $this;
    }

    public function isShopOpen(): bool
    {
        return $this->shopOpen;
    }

    public function setShopOpen(bool $shopOpen): static
    {
        $this->shopOpen = $shopOpen;

        return $this;
    }

    public function getPaymentMode(): PaymentMode
    {
        return $this->paymentMode;
    }

    public function setPaymentMode(PaymentMode $paymentMode): static
    {
        $this->paymentMode = $paymentMode;

        return $this;
    }

    public function isWithdrawalsOpen(): bool
    {
        return $this->withdrawalsOpen;
    }

    public function setWithdrawalsOpen(bool $withdrawalsOpen): static
    {
        $this->withdrawalsOpen = $withdrawalsOpen;

        return $this;
    }

    public function getWithdrawalMinimum(): int
    {
        return $this->withdrawalMinimum;
    }

    public function setWithdrawalMinimum(int $withdrawalMinimum): static
    {
        $this->withdrawalMinimum = $withdrawalMinimum;

        return $this;
    }

    public function getWithdrawalDelay(): int
    {
        return $this->withdrawalDelay;
    }

    public function setWithdrawalDelay(int $withdrawalDelay): static
    {
        $this->withdrawalDelay = $withdrawalDelay;

        return $this;
    }

    public function getWithdrawalFee(): int
    {
        return $this->withdrawalFee;
    }

    public function setWithdrawalFee(int $withdrawalFee): static
    {
        $this->withdrawalFee = $withdrawalFee;

        return $this;
    }
}
