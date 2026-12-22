<?php

declare(strict_types=1);

namespace App\Entity;

use App\Entity\Trait\IdTrait;
use NeoPHP\Package\Orm\Contract\TranslationInterface;
use NeoPHP\Package\Orm\Mapping as ORM;
use NeoPHP\Package\Orm\Translatable\TranslationTrait;

#[ORM\Entity]
class ShopSettingsTranslation implements TranslationInterface
{
    use IdTrait;
    use TranslationTrait;

    #[ORM\Column(length: 100, nullable: true)]
    private ?string $shopTitle = null;

    #[ORM\Column(length: 250, nullable: true)]
    private ?string $shopLead = null;

    #[ORM\Column(length: 300, nullable: true)]
    private ?string $shopNotice = null;

    #[ORM\Column(length: 300, nullable: true)]
    private ?string $shopClosedMessage = null;

    public function getShopTitle(): ?string
    {
        return $this->shopTitle;
    }

    public function setShopTitle(?string $shopTitle): static
    {
        $this->shopTitle = trim((string) $shopTitle) ?: null;

        return $this;
    }

    public function getShopLead(): ?string
    {
        return $this->shopLead;
    }

    public function setShopLead(?string $shopLead): static
    {
        $this->shopLead = trim((string) $shopLead) ?: null;

        return $this;
    }

    public function getShopNotice(): ?string
    {
        return $this->shopNotice;
    }

    public function setShopNotice(?string $shopNotice): static
    {
        $this->shopNotice = trim((string) $shopNotice) ?: null;

        return $this;
    }

    public function getShopClosedMessage(): ?string
    {
        return $this->shopClosedMessage;
    }

    public function setShopClosedMessage(?string $shopClosedMessage): static
    {
        $this->shopClosedMessage = trim((string) $shopClosedMessage) ?: null;

        return $this;
    }
}
