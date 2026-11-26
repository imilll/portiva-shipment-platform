<?php

namespace App\Services;

use Illuminate\Http\Client\ConnectionException;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\Log;
use Throwable;

class WeatherService
{
    /**
     * Fetch current observational weather at given coordinates.
     * Note: Observational checkpoint data only; never claimed as proof of delay.
     *
     * @return array{
     *     success: bool,
     *     available: bool,
     *     temperature_c: float|null,
     *     wind_speed_kmh: float|null,
     *     precipitation_mm: float|null,
     *     weather_code: int|null,
     *     condition: string,
     *     observed_at: string|null,
     *     provider: string,
     *     error: string|null
     * }
     */
    public function currentConditions(float $latitude, float $longitude): array
    {
        $cacheKey = sprintf('portiva.weather.%.2f.%.2f', $latitude, $longitude);

        if ($cached = Cache::get($cacheKey)) {
            return $cached;
        }

        $baseUrl = rtrim((string) config('portiva.weather.base_url'), '/');
        $timeout = (int) config('portiva.weather.timeout', 6);
        $provider = (string) config('portiva.weather.provider', 'open_meteo');

        try {
            $response = Http::timeout($timeout)
                ->acceptJson()
                ->get("{$baseUrl}/forecast", [
                    'latitude' => $latitude,
                    'longitude' => $longitude,
                    'current' => 'temperature_2m,precipitation,weather_code,wind_speed_10m',
                    'timezone' => 'UTC',
                ]);

            if ($response->successful()) {
                $payload = $response->json();
                $current = $payload['current'] ?? null;

                if (is_array($current) && array_key_exists('temperature_2m', $current)) {
                    $code = isset($current['weather_code']) ? (int) $current['weather_code'] : null;

                    $result = [
                        'success' => true,
                        'available' => true,
                        'temperature_c' => (float) $current['temperature_2m'],
                        'wind_speed_kmh' => isset($current['wind_speed_10m']) ? (float) $current['wind_speed_10m'] : null,
                        'precipitation_mm' => isset($current['precipitation']) ? (float) $current['precipitation'] : 0.0,
                        'weather_code' => $code,
                        'condition' => $this->describeWmoCode($code),
                        'observed_at' => $current['time'] ?? now()->toIso8601String(),
                        'provider' => $provider,
                        'error' => null,
                    ];

                    Cache::put($cacheKey, $result, now()->addMinutes(10));

                    return $result;
                }

                return $this->unavailable($provider, 'Weather API returned incomplete payload.');
            }

            Log::warning('Weather API HTTP error', [
                'status' => $response->status(),
                'lat' => $latitude,
                'lon' => $longitude,
            ]);

            return $this->unavailable($provider, "Weather provider HTTP {$response->status()}.");
        } catch (ConnectionException $e) {
            Log::warning('Weather API timeout', ['message' => $e->getMessage()]);

            return $this->unavailable($provider, 'Weather service timed out or was unreachable.');
        } catch (Throwable $e) {
            Log::warning('Weather API error', ['message' => $e->getMessage()]);

            return $this->unavailable($provider, 'Weather service error occurred.');
        }
    }

    protected function unavailable(string $provider, string $error): array
    {
        return [
            'success' => false,
            'available' => false,
            'temperature_c' => null,
            'wind_speed_kmh' => null,
            'precipitation_mm' => null,
            'weather_code' => null,
            'condition' => 'Weather data unavailable',
            'observed_at' => null,
            'provider' => $provider,
            'error' => $error,
        ];
    }

    protected function describeWmoCode(?int $code): string
    {
        return match ($code) {
            0 => 'Clear sky',
            1, 2, 3 => 'Partly cloudy / Overcast',
            45, 48 => 'Fog / Low visibility',
            51, 53, 55, 56, 57 => 'Drizzle',
            61, 63, 65, 66, 67 => 'Rain',
            71, 73, 75, 77 => 'Snowfall',
            80, 81, 82 => 'Rain showers',
            85, 86 => 'Snow showers',
            95, 96, 99 => 'Thunderstorm',
            default => 'Observed conditions',
        };
    }
}
