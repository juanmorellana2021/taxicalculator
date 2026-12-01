<?php

namespace App\Services;

class DestinationSuggestionService
{
    private const NEARBY_RADIUS_METERS = 5000;
    private const MAX_SUGGESTION_RADIUS_METERS = 35000;

    public function suggest(string $query, float $latitude, float $longitude): array
    {
        if (!function_exists('curl_init')) {
            return ['provider' => 'photon', 'suggestions' => []];
        }

        $query = $this->normalizeGeoapifyQuery($query);

        $keyPath = dirname(__DIR__, 2) . DIRECTORY_SEPARATOR . '.secure';
        $keyContents = @file_get_contents($keyPath);
        $apiKey = is_string($keyContents) ? trim($keyContents) : '';

        if ($apiKey !== '') {
            $geoapifyResults = $this->searchGeoapify($query, $latitude, $longitude, $apiKey);
            if ($geoapifyResults !== null) {
                return [
                    'provider' => 'geoapify',
                    'suggestions' => $this->filterAndSortNearby($geoapifyResults, $latitude, $longitude),
                ];
            }
        }

        return [
            'provider' => 'photon',
            'suggestions' => $this->filterAndSortNearby(
                $this->searchPhoton($query, $latitude, $longitude) ?? [],
                $latitude,
                $longitude
            ),
        ];
    }

    private function searchGeoapify(string $query, float $latitude, float $longitude, string $apiKey): ?array
    {
        $placeQuery = trim($query . ' Cusco');
        $suggestions = $this->fetchGeoapifySuggestions(
            $placeQuery,
            $latitude,
            $longitude,
            $apiKey,
            sprintf('circle:%F,%F,%d', $longitude, $latitude, self::MAX_SUGGESTION_RADIUS_METERS)
        );
        if ($suggestions === null) {
            return null;
        }

        $hasNearbyResult = false;
        foreach ($suggestions as $suggestion) {
            if ($this->distanceMeters($latitude, $longitude, $suggestion['lat'], $suggestion['lon']) <= self::NEARBY_RADIUS_METERS) {
                $hasNearbyResult = true;
                break;
            }
        }

        if (!$hasNearbyResult) {
            $nearbySuggestions = $this->fetchGeoapifySuggestions(
                $placeQuery,
                $latitude,
                $longitude,
                $apiKey,
                sprintf('circle:%F,%F,%d', $longitude, $latitude, self::NEARBY_RADIUS_METERS)
            );
            $suggestions = array_merge($suggestions, $nearbySuggestions ?? []);
        }

        $uniqueSuggestions = [];
        $seen = [];
        foreach ($suggestions as $suggestion) {
            $key = sprintf('%s|%.5f|%.5f', strtolower($suggestion['title']), $suggestion['lat'], $suggestion['lon']);
            if (!isset($seen[$key])) {
                $seen[$key] = true;
                $uniqueSuggestions[] = $suggestion;
            }
        }

        if (count(preg_split('/\s+/', trim($query)) ?: []) === 1) {
            $exactMatches = array_values(array_filter(
                $uniqueSuggestions,
                static fn (array $suggestion): bool => strcasecmp(trim($suggestion['title']), trim($query)) === 0
            ));
            if ($exactMatches !== []) {
                return $exactMatches;
            }
        }

        return $uniqueSuggestions;
    }

    private function filterAndSortNearby(array $suggestions, float $latitude, float $longitude): array
    {
        $suggestions = array_values(array_filter(
            $suggestions,
            fn (array $suggestion): bool => $this->distanceMeters(
                $latitude,
                $longitude,
                $suggestion['lat'],
                $suggestion['lon']
            ) <= self::MAX_SUGGESTION_RADIUS_METERS
        ));

        usort($suggestions, fn (array $first, array $second): int =>
            $this->distanceMeters($latitude, $longitude, $first['lat'], $first['lon'])
            <=> $this->distanceMeters($latitude, $longitude, $second['lat'], $second['lon'])
        );

        return $suggestions;
    }

    private function normalizeGeoapifyQuery(string $query): string
    {
        $query = preg_replace('/\b(?:av\.?|avenida)\b/iu', ' ', $query) ?? $query;
        $query = preg_replace('/\bcapaq\b/iu', 'capac', $query) ?? $query;
        $query = preg_replace('/\b(?:cusco|cuzco|per[uú])\b/iu', ' ', $query) ?? $query;

        return trim(preg_replace('/\s+/', ' ', $query) ?? $query);
    }

    private function fetchGeoapifySuggestions(
        string $query,
        float $latitude,
        float $longitude,
        string $apiKey,
        string $filter
    ): ?array {
        $parameters = http_build_query([
            'text' => $query,
            'lang' => 'es',
            'limit' => 8,
            'filter' => $filter,
            'bias' => sprintf('proximity:%F,%F', $longitude, $latitude),
            'format' => 'json',
            'apiKey' => $apiKey,
        ]);
        $data = $this->fetchJson('https://api.geoapify.com/v1/geocode/autocomplete?' . $parameters);
        if ($data === null) {
            return null;
        }

        $suggestions = [];
        foreach (($data['results'] ?? []) as $result) {
            $suggestion = $this->normalizeGeoapifyResult($result);
            if ($suggestion !== null) {
                $suggestions[] = $suggestion;
            }
        }

        return $suggestions;
    }

    private function distanceMeters(float $latitude, float $longitude, float $targetLatitude, float $targetLongitude): float
    {
        $latitudeDelta = deg2rad($targetLatitude - $latitude);
        $longitudeDelta = deg2rad($targetLongitude - $longitude);
        $a = sin($latitudeDelta / 2) ** 2
            + cos(deg2rad($latitude)) * cos(deg2rad($targetLatitude)) * sin($longitudeDelta / 2) ** 2;

        return 6371000 * 2 * asin(min(1, sqrt($a)));
    }

    private function searchPhoton(string $query, float $latitude, float $longitude): ?array
    {
        $parameters = http_build_query([
            'q' => $query . ', Cusco, Peru',
            'lat' => $latitude,
            'lon' => $longitude,
            'limit' => 8,
            'lang' => 'default',
        ]);
        $data = $this->fetchJson('https://photon.komoot.io/api/?' . $parameters);
        if ($data === null) {
            return null;
        }

        $suggestions = [];
        foreach (($data['features'] ?? []) as $feature) {
            $suggestion = $this->normalizePhotonFeature($feature);
            if ($suggestion !== null) {
                $suggestions[] = $suggestion;
            }
        }

        return $suggestions;
    }

    private function fetchJson(string $url): ?array
    {
        $handle = curl_init($url);
        curl_setopt_array($handle, [
            CURLOPT_RETURNTRANSFER => true,
            CURLOPT_HTTPHEADER => [
                'Accept: application/json',
                'User-Agent: AlToqueTaxi/1.0',
            ],
            CURLOPT_CONNECTTIMEOUT => 3,
            CURLOPT_TIMEOUT => 8,
        ]);

        $response = curl_exec($handle);
        $statusCode = (int) curl_getinfo($handle, CURLINFO_HTTP_CODE);
        curl_close($handle);

        if ($response === false || $statusCode < 200 || $statusCode >= 300) {
            return null;
        }

        $data = json_decode($response, true);
        return is_array($data) ? $data : null;
    }

    private function normalizeGeoapifyResult(array $result): ?array
    {
        $title = trim((string) ($result['name'] ?? $result['address_line1'] ?? $result['street'] ?? ''));
        $latitude = $result['lat'] ?? null;
        $longitude = $result['lon'] ?? null;

        if ($title === '' || !is_numeric($latitude) || !is_numeric($longitude)) {
            return null;
        }

        $detail = trim((string) ($result['address_line2'] ?? ''));
        if ($detail === '') {
            $detail = trim((string) ($result['formatted'] ?? ''));
            if (stripos($detail, $title . ', ') === 0) {
                $detail = substr($detail, strlen($title) + 2);
            }
        }

        return [
            'title' => $title,
            'detail' => $detail !== '' ? $detail : 'Cusco, Perú',
            'lat' => (float) $latitude,
            'lon' => (float) $longitude,
        ];
    }

    private function normalizePhotonFeature(array $feature): ?array
    {
        $properties = $feature['properties'] ?? [];
        $coordinates = $feature['geometry']['coordinates'] ?? [];
        $title = trim((string) ($properties['name'] ?? $properties['street'] ?? $properties['city'] ?? ''));

        if ($title === '' || !isset($coordinates[0], $coordinates[1]) || !is_numeric($coordinates[0]) || !is_numeric($coordinates[1])) {
            return null;
        }

        $street = trim((string) ($properties['street'] ?? ''));
        $houseNumber = trim((string) ($properties['housenumber'] ?? ''));
        $detailParts = array_filter([
            $houseNumber !== '' && $street !== '' ? $houseNumber . ' ' . $street : $street,
            $properties['district'] ?? null,
            $properties['city'] ?? null,
            $properties['state'] ?? null,
        ], static fn ($part) => is_string($part) && trim($part) !== '' && strcasecmp(trim($part), $title) !== 0);
        $detailParts = array_values(array_unique($detailParts));

        return [
            'title' => $title,
            'detail' => $detailParts !== [] ? implode(', ', $detailParts) : 'Cusco, Perú',
            'lat' => (float) $coordinates[1],
            'lon' => (float) $coordinates[0],
        ];
    }
}
