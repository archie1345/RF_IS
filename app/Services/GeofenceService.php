<?php

namespace App\Services;

class GeofenceService
{
    public const STATUS_BRANCH_UNCONFIGURED = 'branch_unconfigured';

    public const STATUS_GPS_UNAVAILABLE = 'gps_unavailable';

    public const STATUS_IN_RANGE = 'in_range';

    public const STATUS_OUT_OF_RANGE = 'out_of_range';

    public function haversineMeters(float $lat1, float $lng1, float $lat2, float $lng2): int
    {
        $earthRadiusMeters = 6371000.0;
        $dLat = deg2rad($lat2 - $lat1);
        $dLng = deg2rad($lng2 - $lng1);

        $a = sin($dLat / 2) ** 2
            + cos(deg2rad($lat1)) * cos(deg2rad($lat2)) * sin($dLng / 2) ** 2;

        $c = 2 * asin(min(1.0, sqrt($a)));

        return (int) round($earthRadiusMeters * $c);
    }

    /**
     * Option B (Soft-Flag): Never blocks check-in; flags out-of-range or missing GPS when branch coordinates exist.
     *
     * @return array{distance_meters: ?int, location_warning: bool, location_status: string}
     */
    public function evaluate(
        ?float $branchLat,
        ?float $branchLng,
        ?int $radiusMeters,
        ?float $scanLat,
        ?float $scanLng,
    ): array {
        if ($branchLat === null || $branchLng === null) {
            return [
                'distance_meters' => null,
                'location_warning' => false,
                'location_status' => self::STATUS_BRANCH_UNCONFIGURED,
            ];
        }

        if ($scanLat === null || $scanLng === null) {
            return [
                'distance_meters' => null,
                'location_warning' => true,
                'location_status' => self::STATUS_GPS_UNAVAILABLE,
            ];
        }

        $distance = $this->haversineMeters($branchLat, $branchLng, $scanLat, $scanLng);
        $allowedRadius = max($radiusMeters ?? 100, 1);

        return [
            'distance_meters' => $distance,
            'location_warning' => $distance > $allowedRadius,
            'location_status' => $distance > $allowedRadius ? self::STATUS_OUT_OF_RANGE : self::STATUS_IN_RANGE,
        ];
    }
}
