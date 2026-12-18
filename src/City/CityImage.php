<?php

declare(strict_types=1);

namespace App\City;

class CityImage
{
    public function __construct(
        public int $id,
        public string $title,
        public string $url,
        public string $source,
        public ?string $author,
        public ?string $license,
    ) {
    }
}
