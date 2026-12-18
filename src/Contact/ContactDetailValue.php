<?php

declare(strict_types=1);

namespace App\Contact;

use App\Contact\Enum\ContactDetailType;
use App\Country\CountryManager;
use App\Entity\ContactDetail;
use App\Helper\GeoHelper;
use App\Service\FormatContext;
use App\Shared\Translation\ContentLocales;
use App\Website\WebsiteContext;

class ContactDetailValue
{
    public const CUSTOM_DOMAIN = 'custom';

    private const DEFAULT_COUNTRY = 'FR';

    private const DOMAINS = [
        'gmail.com', 'outlook.com', 'outlook.fr', 'hotmail.com', 'hotmail.fr', 'live.fr', 'yahoo.com', 'yahoo.fr',
        'icloud.com', 'orange.fr', 'wanadoo.fr', 'free.fr', 'sfr.fr', 'laposte.net', 'bbox.fr', 'proton.me',
    ];

    public function __construct(
        private CountryManager $countries,
        private WebsiteContext $website,
        private FormatContext $format,
        private ContentLocales $locales,
    ) {
    }

    public function phoneCountries(): array
    {
        $choices = [];

        foreach (PhoneFormat::countries() as $code => $format) {
            $choices[GeoHelper::countryName($code, $this->format->locale()) . ' (+' . $format['dial'] . ')'] = $code;
        }

        return $choices + ['detail.phone.other' => PhoneFormat::OTHER];
    }

    public function domains(): array
    {
        $own = strtolower(substr((string) strrchr((string) $this->website->contactEmail(), '@'), 1));
        $domains = array_unique(array_filter([$own, ...self::DOMAINS]));

        return array_combine($domains, $domains) + ['detail.email.custom' => self::CUSTOM_DOMAIN];
    }

    public function countries(): array
    {
        return $this->countries->names();
    }

    public function defaults(): array
    {
        $country = $this->country();

        return [
            'phoneCountry' => isset(PhoneFormat::countries()[$country]) ? $country : self::DEFAULT_COUNTRY,
            'emailDomain' => array_key_first($this->domains()),
            'country' => $country,
        ];
    }

    public function fields(ContactDetail $detail): array
    {
        $value = $detail->getValue();
        $data = $detail->getData() ?? [];

        return match ($detail->getType()) {
            ContactDetailType::Phone => [
                'phoneCountry' => $data['country'] ?? PhoneFormat::OTHER,
                'phone' => $data['number'] ?? $value,
            ],
            ContactDetailType::Email => $this->emailFields($value),
            ContactDetailType::Address => [
                'street' => $data['street'] ?? $value,
                'postalCode' => $data['postalCode'] ?? null,
                'city' => $data['city'] ?? null,
                'country' => $data['country'] ?? $this->country(),
            ],
            ContactDetailType::Link => ['link' => $value],
            ContactDetailType::Text => ['text' => $value],
        } + $this->defaults();
    }

    public function errors(array $data): array
    {
        $type = ContactDetailType::from((string) $data['type']);

        if ($type === ContactDetailType::Address) {
            return array_filter([
                'street' => $this->read($data, 'street') === '' ? 'detail.required.street' : null,
                'city' => $this->read($data, 'city') === '' ? 'detail.required.city' : null,
                'country' => $this->read($data, 'country') === '' ? 'detail.required.country' : null,
            ]);
        }

        if ($type === ContactDetailType::Phone && $this->read($data, 'phoneCountry') !== PhoneFormat::OTHER) {
            return PhoneFormat::accepts($this->read($data, 'phoneCountry'), $this->read($data, 'phone'))
                ? []
                : ['phone' => 'detail.invalid.phone'];
        }

        if ($type->accepts($this->text($type, $data))) {
            return [];
        }

        $field = match ($type) {
            ContactDetailType::Phone => 'phone',
            ContactDetailType::Email => $this->read($data, 'emailName') !== '' && $this->read($data, 'emailDomain') === self::CUSTOM_DOMAIN ? 'emailCustom' : 'emailName',
            ContactDetailType::Link => 'link',
            default => 'text',
        };

        return [$field => 'detail.invalid.' . $type->value];
    }

    public function text(ContactDetailType $type, array $data): string
    {
        return match ($type) {
            ContactDetailType::Phone => $this->phone($this->read($data, 'phoneCountry'), $this->read($data, 'phone')),
            ContactDetailType::Email => $this->read($data, 'emailName') . '@' . $this->domain($data),
            ContactDetailType::Address => ContactDetail::formatAddress($this->data($type, $data) ?? [], $this->locales->source()),
            ContactDetailType::Link => $this->read($data, 'link'),
            ContactDetailType::Text => $this->read($data, 'text'),
        };
    }

    public function data(ContactDetailType $type, array $data): ?array
    {
        $country = $this->read($data, 'phoneCountry');

        return match ($type) {
            ContactDetailType::Phone => $country === PhoneFormat::OTHER
                ? null
                : ['country' => $country, 'number' => PhoneFormat::digits($this->read($data, 'phone'))],
            ContactDetailType::Address => [
                'street' => $this->read($data, 'street'),
                'postalCode' => $this->read($data, 'postalCode'),
                'city' => $this->read($data, 'city'),
                'country' => $this->read($data, 'country'),
            ],
            default => null,
        };
    }

    private function phone(string $country, string $number): string
    {
        return match (true) {
            $country === PhoneFormat::OTHER => $number,
            $country === $this->country() => PhoneFormat::national($country, $number),
            default => PhoneFormat::international($country, $number),
        };
    }

    private function emailFields(string $value): array
    {
        [$name, $domain] = explode('@', $value, 2) + ['', ''];
        $known = in_array($domain, $this->domains(), true);

        return [
            'emailName' => $name,
            'emailDomain' => $known ? $domain : self::CUSTOM_DOMAIN,
            'emailCustom' => $known ? null : $domain,
        ];
    }

    private function domain(array $data): string
    {
        $domain = $this->read($data, 'emailDomain');

        return $domain === self::CUSTOM_DOMAIN ? ltrim($this->read($data, 'emailCustom'), '@') : $domain;
    }

    private function country(): string
    {
        return $this->website->defaultCountry()?->getCode() ?? self::DEFAULT_COUNTRY;
    }

    private function read(array $data, string $field): string
    {
        return trim((string) ($data[$field] ?? ''));
    }
}
