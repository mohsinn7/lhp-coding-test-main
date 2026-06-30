<?php

namespace App\Support;

/**
 * Resolves event coordinates into a human-readable "near <city>" label and
 * powers the location filter, without calling out to an external geocoding
 * service. The anchors below mirror the coordinates EventSeeder::CITY_ANCHORS
 * jitters around (±0.5°), so every seeded event sits close to one of them.
 */
class CityDirectory
{
    /**
     * @var list<array{key: string, label: string, country: string, region: string, lat: float, lng: float}>
     */
    private const ANCHORS = [
        // United States
        ['key' => 'new-york', 'label' => 'New York', 'country' => 'United States', 'region' => 'United States', 'lat' => 40.7128, 'lng' => -74.0060],
        ['key' => 'los-angeles', 'label' => 'Los Angeles', 'country' => 'United States', 'region' => 'United States', 'lat' => 34.0522, 'lng' => -118.2437],
        ['key' => 'chicago', 'label' => 'Chicago', 'country' => 'United States', 'region' => 'United States', 'lat' => 41.8781, 'lng' => -87.6298],
        ['key' => 'houston', 'label' => 'Houston', 'country' => 'United States', 'region' => 'United States', 'lat' => 29.7604, 'lng' => -95.3698],
        ['key' => 'phoenix', 'label' => 'Phoenix', 'country' => 'United States', 'region' => 'United States', 'lat' => 33.4484, 'lng' => -112.0740],
        ['key' => 'philadelphia', 'label' => 'Philadelphia', 'country' => 'United States', 'region' => 'United States', 'lat' => 39.9526, 'lng' => -75.1652],
        ['key' => 'san-antonio', 'label' => 'San Antonio', 'country' => 'United States', 'region' => 'United States', 'lat' => 29.4241, 'lng' => -98.4936],
        ['key' => 'san-diego', 'label' => 'San Diego', 'country' => 'United States', 'region' => 'United States', 'lat' => 32.7157, 'lng' => -117.1611],
        ['key' => 'dallas', 'label' => 'Dallas', 'country' => 'United States', 'region' => 'United States', 'lat' => 32.7767, 'lng' => -96.7970],
        ['key' => 'san-jose', 'label' => 'San Jose', 'country' => 'United States', 'region' => 'United States', 'lat' => 37.3382, 'lng' => -121.8863],
        ['key' => 'austin', 'label' => 'Austin', 'country' => 'United States', 'region' => 'United States', 'lat' => 30.2672, 'lng' => -97.7431],
        ['key' => 'san-francisco', 'label' => 'San Francisco', 'country' => 'United States', 'region' => 'United States', 'lat' => 37.7749, 'lng' => -122.4194],
        ['key' => 'seattle', 'label' => 'Seattle', 'country' => 'United States', 'region' => 'United States', 'lat' => 47.6062, 'lng' => -122.3321],
        ['key' => 'denver', 'label' => 'Denver', 'country' => 'United States', 'region' => 'United States', 'lat' => 39.7392, 'lng' => -104.9903],
        ['key' => 'boston', 'label' => 'Boston', 'country' => 'United States', 'region' => 'United States', 'lat' => 42.3601, 'lng' => -71.0589],
        ['key' => 'las-vegas', 'label' => 'Las Vegas', 'country' => 'United States', 'region' => 'United States', 'lat' => 36.1699, 'lng' => -115.1398],
        ['key' => 'miami', 'label' => 'Miami', 'country' => 'United States', 'region' => 'United States', 'lat' => 25.7617, 'lng' => -80.1918],
        ['key' => 'atlanta', 'label' => 'Atlanta', 'country' => 'United States', 'region' => 'United States', 'lat' => 33.7490, 'lng' => -84.3880],
        ['key' => 'washington-dc', 'label' => 'Washington, D.C.', 'country' => 'United States', 'region' => 'United States', 'lat' => 38.9072, 'lng' => -77.0369],
        ['key' => 'nashville', 'label' => 'Nashville', 'country' => 'United States', 'region' => 'United States', 'lat' => 36.1627, 'lng' => -86.7816],
        ['key' => 'portland', 'label' => 'Portland', 'country' => 'United States', 'region' => 'United States', 'lat' => 45.5152, 'lng' => -122.6784],
        ['key' => 'new-orleans', 'label' => 'New Orleans', 'country' => 'United States', 'region' => 'United States', 'lat' => 29.9511, 'lng' => -90.0715],

        // Canada
        ['key' => 'toronto', 'label' => 'Toronto', 'country' => 'Canada', 'region' => 'Canada', 'lat' => 43.6532, 'lng' => -79.3832],
        ['key' => 'montreal', 'label' => 'Montreal', 'country' => 'Canada', 'region' => 'Canada', 'lat' => 45.5019, 'lng' => -73.5674],
        ['key' => 'vancouver', 'label' => 'Vancouver', 'country' => 'Canada', 'region' => 'Canada', 'lat' => 49.2827, 'lng' => -123.1207],
        ['key' => 'calgary', 'label' => 'Calgary', 'country' => 'Canada', 'region' => 'Canada', 'lat' => 51.0447, 'lng' => -114.0719],
        ['key' => 'ottawa', 'label' => 'Ottawa', 'country' => 'Canada', 'region' => 'Canada', 'lat' => 45.4215, 'lng' => -75.6972],
        ['key' => 'edmonton', 'label' => 'Edmonton', 'country' => 'Canada', 'region' => 'Canada', 'lat' => 53.5461, 'lng' => -113.4938],
        ['key' => 'quebec-city', 'label' => 'Quebec City', 'country' => 'Canada', 'region' => 'Canada', 'lat' => 46.8139, 'lng' => -71.2080],
        ['key' => 'winnipeg', 'label' => 'Winnipeg', 'country' => 'Canada', 'region' => 'Canada', 'lat' => 49.8951, 'lng' => -97.1384],

        // Mexico
        ['key' => 'mexico-city', 'label' => 'Mexico City', 'country' => 'Mexico', 'region' => 'Mexico', 'lat' => 19.4326, 'lng' => -99.1332],
        ['key' => 'guadalajara', 'label' => 'Guadalajara', 'country' => 'Mexico', 'region' => 'Mexico', 'lat' => 20.6597, 'lng' => -103.3496],
        ['key' => 'monterrey', 'label' => 'Monterrey', 'country' => 'Mexico', 'region' => 'Mexico', 'lat' => 25.6866, 'lng' => -100.3161],
        ['key' => 'puebla', 'label' => 'Puebla', 'country' => 'Mexico', 'region' => 'Mexico', 'lat' => 19.0414, 'lng' => -98.2063],
        ['key' => 'tijuana', 'label' => 'Tijuana', 'country' => 'Mexico', 'region' => 'Mexico', 'lat' => 32.5149, 'lng' => -117.0382],
        ['key' => 'cancun', 'label' => 'Cancún', 'country' => 'Mexico', 'region' => 'Mexico', 'lat' => 21.1619, 'lng' => -86.8515],
        ['key' => 'merida', 'label' => 'Mérida', 'country' => 'Mexico', 'region' => 'Mexico', 'lat' => 20.9674, 'lng' => -89.5926],

        // Europe
        ['key' => 'london', 'label' => 'London', 'country' => 'United Kingdom', 'region' => 'Europe', 'lat' => 51.5074, 'lng' => -0.1278],
        ['key' => 'paris', 'label' => 'Paris', 'country' => 'France', 'region' => 'Europe', 'lat' => 48.8566, 'lng' => 2.3522],
        ['key' => 'berlin', 'label' => 'Berlin', 'country' => 'Germany', 'region' => 'Europe', 'lat' => 52.5200, 'lng' => 13.4050],
        ['key' => 'madrid', 'label' => 'Madrid', 'country' => 'Spain', 'region' => 'Europe', 'lat' => 40.4168, 'lng' => -3.7038],
        ['key' => 'rome', 'label' => 'Rome', 'country' => 'Italy', 'region' => 'Europe', 'lat' => 41.9028, 'lng' => 12.4964],
        ['key' => 'amsterdam', 'label' => 'Amsterdam', 'country' => 'Netherlands', 'region' => 'Europe', 'lat' => 52.3676, 'lng' => 4.9041],
        ['key' => 'barcelona', 'label' => 'Barcelona', 'country' => 'Spain', 'region' => 'Europe', 'lat' => 41.3851, 'lng' => 2.1734],
        ['key' => 'munich', 'label' => 'Munich', 'country' => 'Germany', 'region' => 'Europe', 'lat' => 48.1351, 'lng' => 11.5820],
        ['key' => 'milan', 'label' => 'Milan', 'country' => 'Italy', 'region' => 'Europe', 'lat' => 45.4642, 'lng' => 9.1900],
        ['key' => 'vienna', 'label' => 'Vienna', 'country' => 'Austria', 'region' => 'Europe', 'lat' => 48.2082, 'lng' => 16.3738],
        ['key' => 'prague', 'label' => 'Prague', 'country' => 'Czech Republic', 'region' => 'Europe', 'lat' => 50.0755, 'lng' => 14.4378],
        ['key' => 'lisbon', 'label' => 'Lisbon', 'country' => 'Portugal', 'region' => 'Europe', 'lat' => 38.7223, 'lng' => -9.1393],
        ['key' => 'dublin', 'label' => 'Dublin', 'country' => 'Ireland', 'region' => 'Europe', 'lat' => 53.3498, 'lng' => -6.2603],
        ['key' => 'copenhagen', 'label' => 'Copenhagen', 'country' => 'Denmark', 'region' => 'Europe', 'lat' => 55.6761, 'lng' => 12.5683],
        ['key' => 'stockholm', 'label' => 'Stockholm', 'country' => 'Sweden', 'region' => 'Europe', 'lat' => 59.3293, 'lng' => 18.0686],
        ['key' => 'oslo', 'label' => 'Oslo', 'country' => 'Norway', 'region' => 'Europe', 'lat' => 59.9139, 'lng' => 10.7522],
        ['key' => 'helsinki', 'label' => 'Helsinki', 'country' => 'Finland', 'region' => 'Europe', 'lat' => 60.1699, 'lng' => 24.9384],
        ['key' => 'brussels', 'label' => 'Brussels', 'country' => 'Belgium', 'region' => 'Europe', 'lat' => 50.8503, 'lng' => 4.3517],
        ['key' => 'zurich', 'label' => 'Zurich', 'country' => 'Switzerland', 'region' => 'Europe', 'lat' => 47.3769, 'lng' => 8.5417],
        ['key' => 'warsaw', 'label' => 'Warsaw', 'country' => 'Poland', 'region' => 'Europe', 'lat' => 52.2297, 'lng' => 21.0122],
        ['key' => 'budapest', 'label' => 'Budapest', 'country' => 'Hungary', 'region' => 'Europe', 'lat' => 47.4979, 'lng' => 19.0402],
        ['key' => 'athens', 'label' => 'Athens', 'country' => 'Greece', 'region' => 'Europe', 'lat' => 37.9838, 'lng' => 23.7275],
        ['key' => 'lyon', 'label' => 'Lyon', 'country' => 'France', 'region' => 'Europe', 'lat' => 45.7640, 'lng' => 4.8357],
        ['key' => 'hamburg', 'label' => 'Hamburg', 'country' => 'Germany', 'region' => 'Europe', 'lat' => 53.5511, 'lng' => 9.9937],
        ['key' => 'manchester', 'label' => 'Manchester', 'country' => 'United Kingdom', 'region' => 'Europe', 'lat' => 53.4808, 'lng' => -2.2426],
        ['key' => 'edinburgh', 'label' => 'Edinburgh', 'country' => 'United Kingdom', 'region' => 'Europe', 'lat' => 55.9533, 'lng' => -3.1883],
        ['key' => 'frankfurt', 'label' => 'Frankfurt', 'country' => 'Germany', 'region' => 'Europe', 'lat' => 50.1109, 'lng' => 8.6821],
        ['key' => 'krakow', 'label' => 'Krakow', 'country' => 'Poland', 'region' => 'Europe', 'lat' => 50.0647, 'lng' => 19.9450],
        ['key' => 'porto', 'label' => 'Porto', 'country' => 'Portugal', 'region' => 'Europe', 'lat' => 41.1579, 'lng' => -8.6291],
        ['key' => 'naples', 'label' => 'Naples', 'country' => 'Italy', 'region' => 'Europe', 'lat' => 40.8518, 'lng' => 14.2681],

        // Global hubs
        ['key' => 'tokyo', 'label' => 'Tokyo', 'country' => 'Japan', 'region' => 'Global', 'lat' => 35.6762, 'lng' => 139.6503],
        ['key' => 'seoul', 'label' => 'Seoul', 'country' => 'South Korea', 'region' => 'Global', 'lat' => 37.5665, 'lng' => 126.9780],
        ['key' => 'singapore', 'label' => 'Singapore', 'country' => 'Singapore', 'region' => 'Global', 'lat' => 1.3521, 'lng' => 103.8198],
        ['key' => 'sydney', 'label' => 'Sydney', 'country' => 'Australia', 'region' => 'Global', 'lat' => -33.8688, 'lng' => 151.2093],
        ['key' => 'melbourne', 'label' => 'Melbourne', 'country' => 'Australia', 'region' => 'Global', 'lat' => -37.8136, 'lng' => 144.9631],
        ['key' => 'dubai', 'label' => 'Dubai', 'country' => 'United Arab Emirates', 'region' => 'Global', 'lat' => 25.2048, 'lng' => 55.2708],
        ['key' => 'sao-paulo', 'label' => 'São Paulo', 'country' => 'Brazil', 'region' => 'Global', 'lat' => -23.5505, 'lng' => -46.6333],
        ['key' => 'buenos-aires', 'label' => 'Buenos Aires', 'country' => 'Argentina', 'region' => 'Global', 'lat' => -34.6037, 'lng' => -58.3816],
    ];

    /** Half-width (degrees) of the bounding box used for the location filter. Comfortably covers the seeder's ±0.5° jitter. */
    private const BOX_HALF_WIDTH = 0.6;

    /**
     * @return list<array{key: string, label: string, country: string, region: string, lat: float, lng: float}>
     */
    public static function all(): array
    {
        return self::ANCHORS;
    }

    /**
     * Nearest-anchor lookup used to render a human-readable location for a
     * given pair of coordinates.
     *
     * @return array{label: string, country: string}
     */
    public static function nearest(?float $lat, ?float $lng): array
    {
        if ($lat === null || $lng === null) {
            return ['label' => 'Location unavailable', 'country' => ''];
        }

        $closest = null;
        $closestDistance = INF;

        foreach (self::ANCHORS as $anchor) {
            $distance = self::haversineKm($lat, $lng, $anchor['lat'], $anchor['lng']);

            if ($distance < $closestDistance) {
                $closestDistance = $distance;
                $closest = $anchor;
            }
        }

        if ($closest === null) {
            return ['label' => 'Location unavailable', 'country' => ''];
        }

        $label = $closestDistance < 5
            ? "{$closest['label']}, {$closest['country']}"
            : "Near {$closest['label']}, {$closest['country']}";

        return ['label' => $label, 'country' => $closest['country']];
    }

    /**
     * @return array{minLat: float, maxLat: float, minLng: float, maxLng: float}|null
     */
    public static function boundingBox(string $key): ?array
    {
        foreach (self::ANCHORS as $anchor) {
            if ($anchor['key'] === $key) {
                return [
                    'minLat' => $anchor['lat'] - self::BOX_HALF_WIDTH,
                    'maxLat' => $anchor['lat'] + self::BOX_HALF_WIDTH,
                    'minLng' => $anchor['lng'] - self::BOX_HALF_WIDTH,
                    'maxLng' => $anchor['lng'] + self::BOX_HALF_WIDTH,
                ];
            }
        }

        return null;
    }

    private static function haversineKm(float $lat1, float $lng1, float $lat2, float $lng2): float
    {
        $earthRadiusKm = 6371.0;

        $latDelta = deg2rad($lat2 - $lat1);
        $lngDelta = deg2rad($lng2 - $lng1);

        $a = sin($latDelta / 2) ** 2
            + cos(deg2rad($lat1)) * cos(deg2rad($lat2)) * sin($lngDelta / 2) ** 2;

        return $earthRadiusKm * 2 * atan2(sqrt($a), sqrt(1 - $a));
    }
}
