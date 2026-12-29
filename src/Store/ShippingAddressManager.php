<?php

declare(strict_types=1);

namespace App\Store;

use App\Entity\ShippingAddress;
use App\Entity\User;
use App\Repository\ShippingAddressRepository;

class ShippingAddressManager
{
    public function __construct(
        private ShippingAddressRepository $addresses,
    ) {
    }

    public function get(User $user): ?ShippingAddress
    {
        return $this->addresses->findOneByUser($user);
    }

    public function data(User $user): array
    {
        $address = $this->get($user);

        if ($address === null) {
            return [
                'firstName' => $user->getFirstName(),
                'lastName' => $user->getLastName(),
                'countryCode' => $user->getCountryCode(),
            ];
        }

        return [
            'firstName' => $address->getFirstName(),
            'lastName' => $address->getLastName(),
            'address' => $address->getAddress(),
            'addressExtra' => $address->getAddressExtra(),
            'postalCode' => $address->getPostalCode(),
            'cityName' => $address->getCityName(),
            'countryCode' => $address->getCountryCode(),
            'phone' => $address->getPhone(),
        ];
    }

    public function save(User $user, array $data): void
    {
        $extra = trim((string) ($data['addressExtra'] ?? ''));
        $phone = trim((string) ($data['phone'] ?? ''));

        $this->addresses->save(
            ($this->get($user) ?? (new ShippingAddress())->setUser($user))
                ->setFirstName((string) $data['firstName'])
                ->setLastName((string) $data['lastName'])
                ->setAddress((string) $data['address'])
                ->setAddressExtra($extra === '' ? null : $extra)
                ->setPostalCode((string) $data['postalCode'])
                ->setCityName((string) $data['cityName'])
                ->setCountryCode((string) $data['countryCode'])
                ->setPhone($phone === '' ? null : $phone),
            true,
        );
    }

    public function forget(User $user): void
    {
        $address = $this->get($user);

        if ($address !== null) {
            $this->addresses->delete($address, true);
        }
    }
}
