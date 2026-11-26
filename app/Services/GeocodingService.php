<?php

namespace App\Services;

use App\Models\Location;
use Illuminate\Http\Client\ConnectionException;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\Log;
use Throwable;

class GeocodingService
{
    /**
     * Geocode a query string (address, city, country) into coordinates.
     *
     * @return array{
     *     success: bool,
     *     latitude: float|null,
     *     longitude: float|null,
     *     display_name: string|null,
     *     provider: string,
     *     fallback_used: bool,
     *     error: string|null
     * }
     */
    public function geocode(string $query): array
    {
        $query = trim($query);
        if ($query === '') {
            return [
                'success' => false,
                'latitude' => null,
                'longitude' => null,
                'display_name' => null,
                'provider' => (string) config('portiva.geocoding.provider', 'nominatim'),
                'fallback_used' => false,
                'error' => 'Empty geocoding query.',
            ];
        }

        $baseUrl = rtrim((string) config('portiva.geocoding.base_url'), '/');
        $timeout = (int) config('portiva.geocoding.timeout', 6);
        $userAgent = (string) config('portiva.geocoding.user_agent', 'PORTIVA-Shipment-Platform/1.0');
        $apiKey = config('portiva.geocoding.api_key');

        try {
            $params = [
                'q' => $query,
                'format' => 'json',
                'limit' => 1,
            ];

            if (! empty($apiKey)) {
                $params['key'] = $apiKey;
            }

            $response = Http::timeout($timeout)
                ->withHeaders([
                    'User-Agent' => $userAgent,
                    'Accept' => 'application/json',
                ])
                ->get("{$baseUrl}/search", $params);

            if ($response->successful()) {
                $payload = $response->json();

                if (is_array($payload) && isset($payload[0]['lat'], $payload[0]['lon'])) {
                    return [
                        'success' => true,
                        'latitude' => round((float) $payload[0]['lat'], 7),
                        'longitude' => round((float) $payload[0]['lon'], 7),
                        'display_name' => $payload[0]['display_name'] ?? $query,
                        'provider' => (string) config('portiva.geocoding.provider', 'nominatim'),
                        'fallback_used' => false,
                        'error' => null,
                    ];
                }

                return $this->fallbackFromDatabase($query, 'Geocoding service returned no matching coordinates.');
            }

            Log::warning('Geocoding API returned HTTP error', [
                'status' => $response->status(),
                'query' => $query,
            ]);

            return $this->fallbackFromDatabase($query, "Geocoding provider HTTP {$response->status()}.");
        } catch (ConnectionException $e) {
            Log::warning('Geocoding API connection timeout', ['query' => $query, 'message' => $e->getMessage()]);

            return $this->fallbackFromDatabase($query, 'Geocoding provider timed out or was unreachable.');
        } catch (Throwable $e) {
            Log::warning('Geocoding API unexpected error', ['query' => $query, 'message' => $e->getMessage()]);

            return $this->fallbackFromDatabase($query, 'Geocoding provider error occurred.');
        }
    }

    protected function fallbackFromDatabase(string $query, string $reason): array
    {
        $needle = '%'.$query.'%';
        $location = Location::query()
            ->whereNotNull('latitude')
            ->whereNotNull('longitude')
            ->where(function ($q) use ($needle) {
                $q->where('name', 'like', $needle)
                    ->orWhere('city', 'like', $needle)
                    ->orWhere('code', 'like', $needle);
            })
            ->first();

        if ($location) {
            return [
                'success' => true,
                'latitude' => (float) $location->latitude,
                'longitude' => (float) $location->longitude,
                'display_name' => $location->fullLabel(),
                'provider' => 'local_location_fallback',
                'fallback_used' => true,
                'error' => $reason,
            ];
        }

        return [
            'success' => false,
            'latitude' => null,
            'longitude' => null,
            'display_name' => null,
            'provider' => (string) config('portiva.geocoding.provider', 'nominatim'),
            'fallback_used' => true,
            'error' => $reason,
        ];
    }
}
