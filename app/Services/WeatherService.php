<?php

namespace App\Services;

use App\Services\Support\ExternalApiCache;
use Carbon\Carbon;
use Illuminate\Http\Client\ConnectionException;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\Log;
use Throwable;

class WeatherService
{
    public function __construct(
        protected ?ExternalApiCache $externalCache = null
    ) {
        $this->externalCache ??= new ExternalApiCache;
    }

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

    /**
     * Search global cities/locations via Open-Meteo Geocoding API.
     *
     * @return array<string, mixed>
     */
    public function searchLocations(string $query, int $count = 8): array
    {
        $query = trim($query);
        if (mb_strlen($query) < 2) {
            return [
                'success' => false,
                'results' => [],
                'provider' => 'open-meteo-geocoding',
                'error' => 'Please enter at least 2 characters to search a city or country.',
            ];
        }

        $cacheKey = 'portiva.intelligence.weather.geo.'.md5(strtolower($query)."|{$count}");
        if ($cached = Cache::get($cacheKey)) {
            return $cached;
        }

        $baseUrl = rtrim((string) config('portiva.weather.geocoding_base_url', 'https://geocoding-api.open-meteo.com/v1'), '/');
        $timeout = (int) config('portiva.weather.timeout', 6);

        try {
            $response = $this->externalCache->httpClient($timeout)->get("{$baseUrl}/search", [
                'name' => $query,
                'count' => min(max($count, 1), 20),
                'language' => 'en',
                'format' => 'json',
            ]);

            if (! $response->successful()) {
                Log::warning('Open-Meteo Geocoding HTTP error', ['status' => $response->status(), 'query' => $query]);

                return [
                    'success' => false,
                    'results' => [],
                    'provider' => 'open-meteo-geocoding',
                    'error' => "Location search service returned HTTP {$response->status()}.",
                ];
            }

            $payload = $response->json();
            $rawResults = is_array($payload['results'] ?? null) ? $payload['results'] : [];
            $results = [];

            foreach ($rawResults as $item) {
                if (! is_array($item) || ! isset($item['latitude'], $item['longitude'], $item['name'])) {
                    continue;
                }

                $parts = array_filter([
                    $item['name'],
                    $item['admin1'] ?? null,
                    $item['country'] ?? null,
                ]);

                $results[] = [
                    'id' => $item['id'] ?? null,
                    'name' => (string) $item['name'],
                    'admin1' => isset($item['admin1']) ? (string) $item['admin1'] : null,
                    'country' => isset($item['country']) ? (string) $item['country'] : null,
                    'country_code' => isset($item['country_code']) ? strtoupper((string) $item['country_code']) : null,
                    'latitude' => round((float) $item['latitude'], 4),
                    'longitude' => round((float) $item['longitude'], 4),
                    'timezone' => isset($item['timezone']) ? (string) $item['timezone'] : 'UTC',
                    'label' => implode(', ', array_unique($parts)),
                ];
            }

            $result = [
                'success' => true,
                'results' => $results,
                'provider' => 'open-meteo-geocoding',
                'error' => null,
            ];

            Cache::put($cacheKey, $result, now()->addMinutes(60));

            return $result;
        } catch (ConnectionException $e) {
            Log::warning('Open-Meteo Geocoding timeout', ['query' => $query, 'message' => $e->getMessage()]);

            return [
                'success' => false,
                'results' => [],
                'provider' => 'open-meteo-geocoding',
                'error' => 'Location search service timed out or was unreachable.',
            ];
        } catch (Throwable $e) {
            Log::warning('Open-Meteo Geocoding error', ['query' => $query, 'message' => $e->getMessage()]);

            return [
                'success' => false,
                'results' => [],
                'provider' => 'open-meteo-geocoding',
                'error' => 'Location search service is temporarily unavailable.',
            ];
        }
    }

    /**
     * Fetch detailed current, hourly, and 7-day weather intelligence for Global Intelligence Center.
     *
     * @return array<string, mixed>
     */
    public function forecastIntelligence(
        float $latitude,
        float $longitude,
        ?string $cityName = null,
        ?string $country = null,
        bool $forceRefresh = false
    ): array {
        $ttl = (int) config('portiva.weather.cache_ttl_minutes', 20);
        $cacheKey = sprintf('portiva.intelligence.weather.%.3f.%.3f', $latitude, $longitude);

        $result = $this->externalCache->rememberWithStaleFallback(
            $cacheKey,
            $ttl,
            $forceRefresh,
            fn (): array => $this->fetchIntelligenceFromOpenMeteo($latitude, $longitude, $cityName, $country)
        );

        if ($cityName !== null && $cityName !== '') {
            $result['location']['name'] = $cityName;
        }
        if ($country !== null && $country !== '') {
            $result['location']['country'] = $country;
        }

        if (! empty($result['location']['timezone'])) {
            try {
                $localNow = Carbon::now($result['location']['timezone']);
                $result['location']['local_time'] = $localNow->toIso8601String();
                $result['location']['local_time_formatted'] = $localNow->format('D, d M Y · H:i');
            } catch (Throwable) {
                // Keep previously computed local_time
            }
        }

        return $result;
    }

    /**
     * @return array<string, mixed>
     */
    protected function fetchIntelligenceFromOpenMeteo(
        float $latitude,
        float $longitude,
        ?string $cityName,
        ?string $country
    ): array {
        $baseUrl = rtrim((string) config('portiva.weather.base_url'), '/');
        $timeout = (int) config('portiva.weather.timeout', 6);
        $provider = (string) config('portiva.weather.provider', 'open_meteo');

        try {
            $response = $this->externalCache->httpClient($timeout)->get("{$baseUrl}/forecast", [
                'latitude' => $latitude,
                'longitude' => $longitude,
                'current' => 'temperature_2m,relative_humidity_2m,apparent_temperature,is_day,precipitation,weather_code,wind_speed_10m,wind_direction_10m',
                'hourly' => 'temperature_2m,precipitation_probability,precipitation,weather_code,wind_speed_10m',
                'daily' => 'weather_code,temperature_2m_max,temperature_2m_min,precipitation_sum,precipitation_probability_max,wind_speed_10m_max,sunrise,sunset',
                'timezone' => 'auto',
                'forecast_days' => 7,
            ]);

            if (! $response->successful()) {
                Log::warning('Open-Meteo Forecast HTTP error', [
                    'status' => $response->status(),
                    'lat' => $latitude,
                    'lon' => $longitude,
                ]);

                return $this->intelligenceUnavailable($provider, $latitude, $longitude, $cityName, $country, "Weather provider returned HTTP {$response->status()}.");
            }

            $payload = $response->json();
            $current = $payload['current'] ?? null;

            if (! is_array($payload) || ! is_array($current) || ! array_key_exists('temperature_2m', $current)) {
                return $this->intelligenceUnavailable($provider, $latitude, $longitude, $cityName, $country, 'Weather provider returned an incomplete forecast payload.');
            }

            $timezone = (string) ($payload['timezone'] ?? 'UTC');
            $localNow = $this->safeCarbonNow($timezone);
            $code = isset($current['weather_code']) ? (int) $current['weather_code'] : null;
            $isDay = (bool) ($current['is_day'] ?? true);
            $windDeg = isset($current['wind_direction_10m']) ? (int) round((float) $current['wind_direction_10m']) : null;

            $hourly = $this->extractHourlyForecast($payload['hourly'] ?? [], $timezone, $localNow);
            $daily = $this->extractDailyForecast($payload['daily'] ?? [], $timezone);

            return [
                'success' => true,
                'available' => true,
                'location' => [
                    'name' => $cityName ?: sprintf('%.2f, %.2f', $latitude, $longitude),
                    'country' => $country,
                    'latitude' => round((float) ($payload['latitude'] ?? $latitude), 4),
                    'longitude' => round((float) ($payload['longitude'] ?? $longitude), 4),
                    'timezone' => $timezone,
                    'timezone_abbreviation' => $payload['timezone_abbreviation'] ?? null,
                    'local_time' => $localNow->toIso8601String(),
                    'local_time_formatted' => $localNow->format('D, d M Y · H:i'),
                ],
                'current' => [
                    'temperature_c' => round((float) $current['temperature_2m'], 1),
                    'apparent_temperature_c' => isset($current['apparent_temperature']) ? round((float) $current['apparent_temperature'], 1) : null,
                    'humidity_percent' => isset($current['relative_humidity_2m']) ? (int) round((float) $current['relative_humidity_2m']) : null,
                    'wind_speed_kmh' => isset($current['wind_speed_10m']) ? round((float) $current['wind_speed_10m'], 1) : null,
                    'wind_direction_deg' => $windDeg,
                    'wind_direction_cardinal' => $this->degreesToCardinal($windDeg),
                    'precipitation_mm' => isset($current['precipitation']) ? round((float) $current['precipitation'], 2) : 0.0,
                    'is_day' => $isDay,
                    'weather_code' => $code,
                    'condition' => $this->describeWmoCode($code),
                    'icon' => $this->wmoIconKey($code, $isDay),
                    'model_time' => $current['time'] ?? $localNow->toIso8601String(),
                ],
                'hourly' => $hourly,
                'daily' => $daily,
                'is_stale' => false,
                'freshness' => 'fresh',
                'provider' => $provider,
                'attribution' => 'Weather data by Open-Meteo.com',
                'attribution_url' => 'https://open-meteo.com/',
                'model_notice' => 'Weather values are numerical weather model outputs for the selected coordinates, not direct ground sensor measurements at every location.',
                'error' => null,
            ];
        } catch (ConnectionException $e) {
            Log::warning('Open-Meteo Forecast timeout', ['message' => $e->getMessage()]);

            return $this->intelligenceUnavailable($provider, $latitude, $longitude, $cityName, $country, 'Weather service timed out or was unreachable.');
        } catch (Throwable $e) {
            Log::warning('Open-Meteo Forecast error', ['message' => $e->getMessage()]);

            return $this->intelligenceUnavailable($provider, $latitude, $longitude, $cityName, $country, 'Weather service is temporarily unavailable.');
        }
    }

    /**
     * @param  array<string, mixed>  $hourlyRaw
     * @return array<int, array<string, mixed>>
     */
    protected function extractHourlyForecast(array $hourlyRaw, string $timezone, Carbon $localNow): array
    {
        $times = $hourlyRaw['time'] ?? [];
        if (! is_array($times) || $times === []) {
            return [];
        }

        $temps = $hourlyRaw['temperature_2m'] ?? [];
        $precipProbs = $hourlyRaw['precipitation_probability'] ?? [];
        $precips = $hourlyRaw['precipitation'] ?? [];
        $codes = $hourlyRaw['weather_code'] ?? [];
        $winds = $hourlyRaw['wind_speed_10m'] ?? [];

        $currentHourBoundary = $localNow->copy()->startOfHour();
        $items = [];

        foreach ($times as $idx => $timeStr) {
            try {
                $dt = Carbon::parse((string) $timeStr, $timezone);
            } catch (Throwable) {
                continue;
            }

            if ($dt->lt($currentHourBoundary)) {
                continue;
            }

            $code = isset($codes[$idx]) ? (int) $codes[$idx] : null;
            $hourInt = (int) $dt->format('G');
            $isDay = $hourInt >= 6 && $hourInt < 18;

            $items[] = [
                'time' => (string) $timeStr,
                'hour_label' => $dt->format('H:i'),
                'day_label' => $dt->isSameDay($localNow) ? 'Today' : $dt->format('D'),
                'temperature_c' => isset($temps[$idx]) ? round((float) $temps[$idx], 1) : null,
                'precipitation_probability' => isset($precipProbs[$idx]) ? (int) round((float) $precipProbs[$idx]) : null,
                'precipitation_mm' => isset($precips[$idx]) ? round((float) $precips[$idx], 2) : null,
                'wind_speed_kmh' => isset($winds[$idx]) ? round((float) $winds[$idx], 1) : null,
                'weather_code' => $code,
                'condition' => $this->describeWmoCode($code),
                'icon' => $this->wmoIconKey($code, $isDay),
            ];

            if (count($items) >= 24) {
                break;
            }
        }

        if ($items === []) {
            foreach (array_slice($times, 0, 24) as $idx => $timeStr) {
                $code = isset($codes[$idx]) ? (int) $codes[$idx] : null;
                $items[] = [
                    'time' => (string) $timeStr,
                    'hour_label' => substr((string) $timeStr, 11, 5) ?: (string) $timeStr,
                    'day_label' => substr((string) $timeStr, 5, 5),
                    'temperature_c' => isset($temps[$idx]) ? round((float) $temps[$idx], 1) : null,
                    'precipitation_probability' => isset($precipProbs[$idx]) ? (int) round((float) $precipProbs[$idx]) : null,
                    'precipitation_mm' => isset($precips[$idx]) ? round((float) $precips[$idx], 2) : null,
                    'wind_speed_kmh' => isset($winds[$idx]) ? round((float) $winds[$idx], 1) : null,
                    'weather_code' => $code,
                    'condition' => $this->describeWmoCode($code),
                    'icon' => $this->wmoIconKey($code, true),
                ];
            }
        }

        return $items;
    }

    /**
     * @param  array<string, mixed>  $dailyRaw
     * @return array<int, array<string, mixed>>
     */
    protected function extractDailyForecast(array $dailyRaw, string $timezone): array
    {
        $dates = $dailyRaw['time'] ?? [];
        if (! is_array($dates) || $dates === []) {
            return [];
        }

        $codes = $dailyRaw['weather_code'] ?? [];
        $maxTemps = $dailyRaw['temperature_2m_max'] ?? [];
        $minTemps = $dailyRaw['temperature_2m_min'] ?? [];
        $precipSums = $dailyRaw['precipitation_sum'] ?? [];
        $precipProbs = $dailyRaw['precipitation_probability_max'] ?? [];
        $windMaxs = $dailyRaw['wind_speed_10m_max'] ?? [];
        $sunrises = $dailyRaw['sunrise'] ?? [];
        $sunsets = $dailyRaw['sunset'] ?? [];

        $today = $this->safeCarbonNow($timezone);
        $items = [];

        foreach ($dates as $idx => $dateStr) {
            $code = isset($codes[$idx]) ? (int) $codes[$idx] : null;
            $label = (string) $dateStr;
            try {
                $dt = Carbon::parse((string) $dateStr, $timezone);
                $label = $dt->isSameDay($today) ? 'Today' : $dt->format('D, d M');
            } catch (Throwable) {
                // Keep raw date string
            }

            $items[] = [
                'date' => (string) $dateStr,
                'day_label' => $label,
                'weather_code' => $code,
                'condition' => $this->describeWmoCode($code),
                'icon' => $this->wmoIconKey($code, true),
                'temp_max_c' => isset($maxTemps[$idx]) ? round((float) $maxTemps[$idx], 1) : null,
                'temp_min_c' => isset($minTemps[$idx]) ? round((float) $minTemps[$idx], 1) : null,
                'precipitation_sum_mm' => isset($precipSums[$idx]) ? round((float) $precipSums[$idx], 1) : null,
                'precipitation_probability_max' => isset($precipProbs[$idx]) ? (int) round((float) $precipProbs[$idx]) : null,
                'wind_speed_max_kmh' => isset($windMaxs[$idx]) ? round((float) $windMaxs[$idx], 1) : null,
                'sunrise' => isset($sunrises[$idx]) ? substr((string) $sunrises[$idx], 11, 5) : null,
                'sunset' => isset($sunsets[$idx]) ? substr((string) $sunsets[$idx], 11, 5) : null,
            ];
        }

        return $items;
    }

    protected function safeCarbonNow(string $timezone): Carbon
    {
        try {
            return Carbon::now($timezone);
        } catch (Throwable) {
            return now('UTC');
        }
    }

    protected function degreesToCardinal(?int $degrees): ?string
    {
        if ($degrees === null) {
            return null;
        }

        $directions = ['N', 'NNE', 'NE', 'ENE', 'E', 'ESE', 'SE', 'SSE', 'S', 'SSW', 'SW', 'WSW', 'W', 'WNW', 'NW', 'NNW'];
        $index = (int) round((($degrees % 360) / 22.5)) % 16;

        return $directions[$index];
    }

    protected function wmoIconKey(?int $code, bool $isDay): string
    {
        return match ($code) {
            0 => $isDay ? 'clear-day' : 'clear-night',
            1, 2 => $isDay ? 'partly-cloudy-day' : 'partly-cloudy-night',
            3 => 'cloudy',
            45, 48 => 'fog',
            51, 53, 55, 56, 57 => 'drizzle',
            61, 63, 65, 66, 67, 80, 81, 82 => 'rain',
            71, 73, 75, 77, 85, 86 => 'snow',
            95, 96, 99 => 'thunderstorm',
            default => $isDay ? 'partly-cloudy-day' : 'partly-cloudy-night',
        };
    }

    /**
     * @return array<string, mixed>
     */
    protected function intelligenceUnavailable(
        string $provider,
        float $latitude,
        float $longitude,
        ?string $cityName,
        ?string $country,
        string $error
    ): array {
        return [
            'success' => false,
            'available' => false,
            'location' => [
                'name' => $cityName ?: sprintf('%.2f, %.2f', $latitude, $longitude),
                'country' => $country,
                'latitude' => round($latitude, 4),
                'longitude' => round($longitude, 4),
                'timezone' => null,
                'local_time' => null,
                'local_time_formatted' => null,
            ],
            'current' => null,
            'hourly' => [],
            'daily' => [],
            'is_stale' => false,
            'freshness' => 'unavailable',
            'from_cache' => false,
            'using_stale_cache' => false,
            'fetched_at' => null,
            'last_updated_at' => null,
            'provider' => $provider,
            'attribution' => 'Weather data by Open-Meteo.com',
            'attribution_url' => 'https://open-meteo.com/',
            'model_notice' => 'Weather values are numerical weather model outputs for the selected coordinates, not direct ground sensor measurements at every location.',
            'error' => $error,
        ];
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
