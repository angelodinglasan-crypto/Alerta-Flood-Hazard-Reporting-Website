<?php

namespace App\Support;

use JsonException;
use RuntimeException;
use UnexpectedValueException;

class CalapanBoundary
{
    private static ?array $geometry = null;

    public static function isWithinAllowedLand(float $latitude, float $longitude): bool
    {
        return self::geometryContains(self::geometry(), $latitude, $longitude);
    }

    /**
     * @return array<string, mixed>
     */
    private static function geometry(): array
    {
        if (self::$geometry !== null) {
            return self::$geometry;
        }

        $contents = file_get_contents(public_path('geojson/calapan-city-boundary.geojson'));

        if ($contents === false) {
            throw new RuntimeException('Unable to read the Calapan City boundary data.');
        }

        try {
            $boundary = json_decode($contents, true, 512, JSON_THROW_ON_ERROR);
        } catch (JsonException $exception) {
            throw new UnexpectedValueException('The Calapan City boundary data is invalid.', previous: $exception);
        }

        if (!isset($boundary['geometry']) || !is_array($boundary['geometry'])) {
            throw new UnexpectedValueException('The Calapan City boundary data is incomplete.');
        }

        return self::$geometry = $boundary['geometry'];
    }

    /**
     * @param  array<string, mixed>  $geometry
     */
    private static function geometryContains(array $geometry, float $latitude, float $longitude): bool
    {
        $polygons = match ($geometry['type'] ?? null) {
            'Polygon' => [$geometry['coordinates'] ?? []],
            'MultiPolygon' => $geometry['coordinates'] ?? [],
            default => throw new UnexpectedValueException('The Calapan City boundary geometry is unsupported.'),
        };

        foreach ($polygons as $rings) {
            if (!isset($rings[0]) || !self::ringContains($rings[0], $latitude, $longitude)) {
                continue;
            }

            $insideHole = false;

            foreach (array_slice($rings, 1) as $hole) {
                if (self::ringContains($hole, $latitude, $longitude)) {
                    $insideHole = true;
                    break;
                }
            }

            if (!$insideHole) {
                return true;
            }
        }

        return false;
    }

    /**
     * @param  array<int, array{0: float, 1: float}>  $ring
     */
    private static function ringContains(array $ring, float $latitude, float $longitude): bool
    {
        $inside = false;
        $pointCount = count($ring);

        for ($i = 0, $j = $pointCount - 1; $i < $pointCount; $j = $i++) {
            [$longitudeI, $latitudeI] = $ring[$i];
            [$longitudeJ, $latitudeJ] = $ring[$j];

            $crossProduct = ($longitude - $longitudeI) * ($latitudeJ - $latitudeI)
                - ($latitude - $latitudeI) * ($longitudeJ - $longitudeI);

            if (
                abs($crossProduct) <= 1.0e-9
                && $longitude >= min($longitudeI, $longitudeJ) - 1.0e-9
                && $longitude <= max($longitudeI, $longitudeJ) + 1.0e-9
                && $latitude >= min($latitudeI, $latitudeJ) - 1.0e-9
                && $latitude <= max($latitudeI, $latitudeJ) + 1.0e-9
            ) {
                return true;
            }

            if (
                (($latitudeI > $latitude) !== ($latitudeJ > $latitude))
                && ($longitude < ($longitudeJ - $longitudeI) * ($latitude - $latitudeI) / ($latitudeJ - $latitudeI) + $longitudeI)
            ) {
                $inside = !$inside;
            }
        }

        return $inside;
    }
}
