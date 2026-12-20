<?php

declare(strict_types=1);

namespace App\Establishment\Enum;

enum EstablishmentAmenity: string
{
    case Terrace = 'terrace';
    case Wifi = 'wifi';
    case Accessible = 'accessible';
    case CardPayment = 'card_payment';
    case LiveMusic = 'live_music';
    case DanceFloor = 'dance_floor';
    case HappyHour = 'happy_hour';
    case Food = 'food';
    case Vegetarian = 'vegetarian';
    case SportsScreen = 'sports_screen';
    case PrivateRoom = 'private_room';
    case SmokingArea = 'smoking_area';
    case AirConditioning = 'air_conditioning';
    case Parking = 'parking';
    case PublicTransport = 'public_transport';
    case PetsAllowed = 'pets_allowed';

    public function label(): string
    {
        return 'establishment.amenities.' . $this->value;
    }

    public function icon(): string
    {
        return match ($this) {
            self::Terrace => 'umbrella',
            self::Wifi => 'wifi',
            self::Accessible => 'accessibility',
            self::CardPayment => 'credit-card',
            self::LiveMusic => 'mic-vocal',
            self::DanceFloor => 'party-popper',
            self::HappyHour => 'clock-4',
            self::Food => 'utensils-crossed',
            self::Vegetarian => 'leaf',
            self::SportsScreen => 'tv',
            self::PrivateRoom => 'door-closed',
            self::SmokingArea => 'cigarette',
            self::AirConditioning => 'snowflake',
            self::Parking => 'square-parking',
            self::PublicTransport => 'tram-front',
            self::PetsAllowed => 'paw-print',
        };
    }
}
