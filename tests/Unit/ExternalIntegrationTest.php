<?php

namespace Tests\Unit;

use App\Models\Location;
use App\Services\GeocodingService;
use App\Services\WeatherService;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\Client\ConnectionException;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\Http;
use Tests\TestCase;

class ExternalIntegrationTest extends TestCase
{
    use RefreshDatabase;

    public function test_geocoding_service_parses_valid_response(): void
    {
        Http::fake([
            '*' => Http::response([
                [
                    'lat' => '1.2644000',
                    'lon' => '103.6350000',
                    'display_name' => 'Singapore Port',
                ],
            ], 200),
        ]);

        $result = app(GeocodingService::class)->geocode('Singapore');

        $this->assertTrue($result['success']);
        $this->assertSame(1.2644, $result['latitude']);
        $this->assertSame(103.635, $result['longitude']);
        $this->assertFalse($result['fallback_used']);
    }

    public function test_geocoding_service_falls_back_gracefully_on_http_error_and_timeout(): void
    {
        Location::factory()->create([
            'name' => 'Port of Rotterdam',
            'city' => 'Rotterdam',
            'code' => 'NLRTM',
            'latitude' => 51.9554,
            'longitude' => 4.0063,
        ]);

        Http::fake([
            '*' => Http::response(['error' => 'Service Unavailable'], 503),
        ]);

        $httpErrResult = app(GeocodingService::class)->geocode('Rotterdam');
        $this->assertTrue($httpErrResult['success']);
        $this->assertTrue($httpErrResult['fallback_used']);
        $this->assertSame('local_location_fallback', $httpErrResult['provider']);

        Http::fake(function () {
            throw new ConnectionException('Connection timed out');
        });

        $timeoutResult = app(GeocodingService::class)->geocode('Unknown Place Nowhere');
        $this->assertFalse($timeoutResult['success']);
        $this->assertTrue($timeoutResult['fallback_used']);
        $this->assertNotEmpty($timeoutResult['error']);
    }

    public function test_weather_service_handles_success_and_failures_gracefully(): void
    {
        Cache::flush();

        Http::fake([
            '*' => Http::sequence()
                ->push([
                    'current' => [
                        'time' => '2026-11-26T05:00',
                        'temperature_2m' => 28.4,
                        'wind_speed_10m' => 14.2,
                        'precipitation' => 0.0,
                        'weather_code' => 0,
                    ],
                ], 200)
                ->push([], 500),
        ]);

        $ok = app(WeatherService::class)->currentConditions(1.26, 103.63);
        $this->assertTrue($ok['available']);
        $this->assertSame(28.4, $ok['temperature_c']);
        $this->assertSame('Clear sky', $ok['condition']);

        Cache::flush();

        $fail = app(WeatherService::class)->currentConditions(1.26, 103.63);
        $this->assertFalse($fail['available']);
        $this->assertFalse($fail['success']);
        $this->assertSame('Weather data unavailable', $fail['condition']);
    }
}
