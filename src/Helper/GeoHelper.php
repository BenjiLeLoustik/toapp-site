<?php

declare(strict_types=1);

namespace App\Helper;

use App\Shared\Enum\DistanceUnit;
use Locale;
use NumberFormatter;

class GeoHelper
{
    public const EARTH_RADIUS_KM = 6371.0088;

    private function __construct()
    {
    }

    public static function distance(
        float $latitudeFrom,
        float $longitudeFrom,
        float $latitudeTo,
        float $longitudeTo
    ): float {
        $deltaLatitude = deg2rad($latitudeTo - $latitudeFrom);
        $deltaLongitude = deg2rad($longitudeTo - $longitudeFrom);

        $a = sin($deltaLatitude / 2) ** 2
            + cos(deg2rad($latitudeFrom)) * cos(deg2rad($latitudeTo)) * sin($deltaLongitude / 2) ** 2;

        return self::EARTH_RADIUS_KM * 2 * atan2(sqrt($a), sqrt(1 - $a));
    }

    public static function boundingBox(float $latitude, float $longitude, float $radiusKm): array
    {
        $deltaLatitude = rad2deg($radiusKm / self::EARTH_RADIUS_KM);
        $deltaLongitude = rad2deg($radiusKm / self::EARTH_RADIUS_KM / max(cos(deg2rad($latitude)), 0.000001));

        return [
            'minLatitude' => max(-90.0, $latitude - $deltaLatitude),
            'maxLatitude' => min(90.0, $latitude + $deltaLatitude),
            'minLongitude' => max(-180.0, $longitude - $deltaLongitude),
            'maxLongitude' => min(180.0, $longitude + $deltaLongitude),
        ];
    }

    public static function formatDistance(
        float $kilometers,
        DistanceUnit $unit = DistanceUnit::Kilometer,
        ?string $locale = null,
        bool $rounded = false
    ): string {
        $formatter = new NumberFormatter($locale ?? Locale::getDefault(), NumberFormatter::DECIMAL);

        if ($unit === DistanceUnit::Kilometer && $kilometers < 1) {
            $formatter->setAttribute(NumberFormatter::MAX_FRACTION_DIGITS, 0);

            return $formatter->format(max(10, round($kilometers * 100) * 10)) . "\u{00A0}m";
        }

        $distance = $unit->fromKilometers($kilometers);
        $formatter->setAttribute(NumberFormatter::MAX_FRACTION_DIGITS, $distance < 10 && !$rounded ? 1 : 0);

        return $formatter->format($distance) . "\u{00A0}" . $unit->value;
    }

    public static function isValidCoordinates(?float $latitude, ?float $longitude): bool
    {
        return $latitude !== null && $longitude !== null
            && $latitude >= -90 && $latitude <= 90
            && $longitude >= -180 && $longitude <= 180;
    }

    public static function countryName(string $code, ?string $locale = null): string
    {
        $code = strtoupper($code);

        return Locale::getDisplayRegion('-' . $code, $locale ?? Locale::getDefault()) ?: $code;
    }
}