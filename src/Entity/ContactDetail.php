<?php

declare(strict_types=1);

namespace App\Entity;

use App\Contact\Enum\ContactDetailType;
use App\Contact\PhoneFormat;
use App\Entity\Trait\EnabledTrait;
use App\Entity\Trait\IdTrait;
use App\Entity\Trait\PositionTrait;
use App\Entity\Trait\TimestampableTrait;
use App\Helper\GeoHelper;
use App\Repository\ContactDetailRepository;
use NeoPHP\Package\Orm\Contract\TranslatableInterface;
use NeoPHP\Package\Orm\Mapping as ORM;
use NeoPHP\Package\Orm\Translatable\TranslatableLocale;
use NeoPHP\Package\Orm\Translatable\TranslatableTrait;

#[ORM\Entity(repository: ContactDetailRepository::class)]
#[ORM\Index(columns: ['enabled', 'position'])]
class ContactDetail implements TranslatableInterface
{
    use IdTrait;
    use TimestampableTrait;
    use PositionTrait;
    use EnabledTrait;
    use TranslatableTrait;

    #[ORM\Column(length: 20)]
    private ContactDetailType $type = ContactDetailType::Text;

    #[ORM\Column(length: 500)]
    private string $value = '';

    #[ORM\Column(length: 100, nullable: true)]
    private ?string $icon = null;

    #[ORM\Column(type: 'json', nullable: true)]
    private ?array $data = null;

    public static function formatAddress(array $data, ?string $locale): string
    {
        return implode("\n", array_filter([
            $data['street'] ?? '',
            trim(($data['postalCode'] ?? '') . ' ' . ($data['city'] ?? '')),
            ($data['country'] ?? '') === '' ? '' : GeoHelper::countryName($data['country'], $locale),
        ]));
    }

    public function getData(): ?array
    {
        return $this->data;
    }

    public function setData(?array $data): static
    {
        $this->data = $data;

        return $this;
    }

    public function getType(): ContactDetailType
    {
        return $this->type;
    }

    public function setType(ContactDetailType $type): static
    {
        $this->type = $type;

        return $this;
    }

    public function getValue(): string
    {
        return $this->value;
    }

    public function setValue(string $value): static
    {
        $this->value = trim($value);

        return $this;
    }

    public function getCustomIcon(): ?string
    {
        return $this->icon;
    }

    public function getIcon(): string
    {
        return $this->icon ?? $this->type->icon()->value;
    }

    public function setIcon(?string $icon): static
    {
        $this->icon = trim((string) $icon) ?: null;

        return $this;
    }

    public function getText(): string
    {
        if ($this->type === ContactDetailType::Address && $this->data !== null) {
            return self::formatAddress($this->data, TranslatableLocale::getLocale());
        }

        return $this->type->display($this->localizedValue());
    }

    public function getUrl(): ?string
    {
        if ($this->type === ContactDetailType::Phone && $this->data !== null) {
            return $this->type->url(PhoneFormat::international($this->data['country'], $this->data['number']));
        }

        return $this->type->url($this->localizedValue());
    }

    private function localizedValue(): string
    {
        return $this->translate()?->getValue() ?? $this->value;
    }
}
