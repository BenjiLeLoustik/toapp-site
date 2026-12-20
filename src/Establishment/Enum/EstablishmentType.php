<?php

declare(strict_types=1);

namespace App\Establishment\Enum;

enum EstablishmentType: string
{
    case Bar = 'bar';
    case Pub = 'pub';
    case CocktailBar = 'cocktail_bar';
    case WineBar = 'wine_bar';
    case Nightclub = 'nightclub';
    case Restaurant = 'restaurant';
    case Cafe = 'cafe';
    case ConcertHall = 'concert_hall';
    case Theatre = 'theatre';
    case Cinema = 'cinema';
    case Gallery = 'gallery';
    case Hotel = 'hotel';
    case Sports = 'sports';
    case Venue = 'venue';
    case Other = 'other';

    public function label(): string
    {
        return 'establishment.types.' . $this->value;
    }

    public function icon(): string
    {
        return match ($this) {
            self::Bar => 'beer',
            self::Pub => 'beer',
            self::CocktailBar => 'martini',
            self::WineBar => 'wine',
            self::Nightclub => 'disc-3',
            self::Restaurant => 'utensils',
            self::Cafe => 'coffee',
            self::ConcertHall => 'music',
            self::Theatre => 'drama',
            self::Cinema => 'clapperboard',
            self::Gallery => 'frame',
            self::Hotel => 'bed-double',
            self::Sports => 'dumbbell',
            self::Venue => 'building-2',
            self::Other => 'store',
        };
    }
}
