<?php

namespace Tests\Unit;

use App\Services\CurrencyService;
use App\Services\NewsService;
use App\Services\WeatherService;
use Illuminate\Http\Client\ConnectionException;
use Illuminate\Http\Client\Request;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\Config;
use Illuminate\Support\Facades\Http;
use Tests\TestCase;

class GlobalIntelligenceServicesTest extends TestCase
{
    protected function setUp(): void
    {
        parent::setUp();
        Cache::flush();
        Config::set('services.gnews.key', null);
        Config::set('portiva.news.api_key', null);
        Config::set('portiva.intelligence.retry_attempts', 1);
        Config::set('portiva.intelligence.retry_delay_ms', 0);
    }

    public function test_currency_service_fetches_rates_caches_and_converts(): void
    {
        Http::fake([
            'api.exchangerate.dev/v1/latest/USD*' => Http::response([
                'result' => 'success',
                'base' => 'USD',
                'source' => 'live',
                'market_session' => 'open',
                'data_updated_at' => now()->subMinutes(5)->toIso8601String(),
                'delayed_minutes' => 0,
                'stale' => ['EUR' => false, 'IDR' => false],
                'rates' => [
                    'EUR' => 0.92,
                    'GBP' => 0.79,
                    'IDR' => 15800.0,
                    'SGD' => 1.34,
                ],
                'notice' => 'Indicative rates, not for settlement.',
            ], 200),
        ]);

        $service = app(CurrencyService::class);
        $rates = $service->latestRates('USD');

        $this->assertTrue($rates['success']);
        $this->assertTrue($rates['available']);
        $this->assertSame('USD', $rates['base']);
        $this->assertFalse($rates['from_cache']);
        $this->assertFalse($rates['is_stale']);
        $this->assertSame('fresh', $rates['freshness']);
        $this->assertSame(15800.0, $rates['rates']['IDR']);
        $this->assertNotEmpty($rates['popular_currencies']);

        // Second call hits cache (no extra HTTP call)
        $cachedRates = $service->latestRates('USD');
        $this->assertTrue($cachedRates['from_cache']);
        Http::assertSentCount(1);

        // Conversion uses cached USD rates
        $conversion = $service->convert('USD', 'IDR', 100);
        $this->assertTrue($conversion['success']);
        $this->assertSame(1580000.0, $conversion['converted_amount']);
        $this->assertSame('Rp', $conversion['to_symbol']);
        $this->assertStringContainsString('Indicative', $conversion['disclaimer']);
        Http::assertSentCount(1);
    }

    public function test_currency_service_uses_stale_cache_when_provider_fails_after_ttl(): void
    {
        Config::set('portiva.currency.cache_ttl_minutes', 15);

        Http::fake([
            'api.exchangerate.dev/*' => Http::sequence()
                ->push([
                    'result' => 'success',
                    'base' => 'USD',
                    'data_updated_at' => now()->toIso8601String(),
                    'rates' => ['IDR' => 15900.0, 'EUR' => 0.91],
                ], 200)
                ->push(['error' => 'Upstream down'], 503),
        ]);

        $service = app(CurrencyService::class);
        $first = $service->latestRates('USD');
        $this->assertTrue($first['available']);
        $this->assertFalse($first['using_stale_cache']);

        $this->travel(20)->minutes();

        $fallback = $service->latestRates('USD');
        $this->assertTrue($fallback['available']);
        $this->assertTrue($fallback['using_stale_cache']);
        $this->assertTrue($fallback['is_stale']);
        $this->assertSame('stale', $fallback['freshness']);
        $this->assertSame(15900.0, $fallback['rates']['IDR']);
        $this->assertNotEmpty($fallback['last_updated_at']);
    }

    public function test_currency_service_returns_unavailable_without_fake_data_when_no_cache_exists(): void
    {
        Http::fake(fn () => throw new ConnectionException('Network unreachable'));

        $result = app(CurrencyService::class)->latestRates('USD');

        $this->assertFalse($result['success']);
        $this->assertFalse($result['available']);
        $this->assertSame([], $result['rates']);
        $this->assertNotEmpty($result['error']);
    }

    public function test_currency_service_uses_live_effective_at_over_older_market_daily_timestamp(): void
    {
        $liveIso = now()->subMinutes(10)->toIso8601String();

        Http::fake([
            'api.exchangerate.dev/v1/latest/USD*' => Http::response([
                'result' => 'success',
                'base' => 'USD',
                'source' => 'market_daily',
                'data_updated_at' => now()->subDays(4)->toIso8601String(),
                'delayed_minutes' => 15,
                'sources' => ['IDR' => 'live', 'XPF' => 'market_daily'],
                'effective_at' => ['IDR' => $liveIso, 'XPF' => now()->subDays(4)->toIso8601String()],
                'stale' => ['IDR' => false, 'XPF' => true],
                'rates' => ['IDR' => 16000.0, 'XPF' => 110.0],
            ], 200),
        ]);

        $conversion = app(CurrencyService::class)->convert('USD', 'IDR', 10);

        $this->assertTrue($conversion['available']);
        $this->assertFalse($conversion['is_stale']);
        $this->assertSame('fresh', $conversion['freshness']);
        $this->assertSame($liveIso, $conversion['last_updated_at']);
    }

    public function test_news_service_reads_api_key_from_services_gnews_config_and_fetches_all_categories(): void
    {
        Config::set('services.gnews.key', 'services-gnews-secret-key');
        Config::set('portiva.news.api_key', null);

        Http::fake([
            'gnews.io/api/v4/*' => Http::response([
                'totalArticles' => 12,
                'articles' => [
                    [
                        'id' => 'cat-art-1',
                        'title' => 'Global Maritime Category Update',
                        'description' => 'International corridor analysis.',
                        'url' => 'https://news.example.com/category-article',
                        'image' => 'https://cdn.example.com/thumb.jpg',
                        'publishedAt' => '2026-11-30T06:00:00Z',
                        'lang' => 'en',
                        'source' => ['name' => 'Global Wire', 'country' => 'us'],
                    ],
                ],
            ], 200),
        ]);

        $service = app(NewsService::class);

        foreach (['world', 'business', 'technology', 'economy', 'science', 'sports'] as $category) {
            $result = $service->fetchNews(['category' => $category, 'lang' => 'en']);
            $this->assertTrue($result['configured'], "Category {$category} should be configured");
            $this->assertTrue($result['available'], "Category {$category} should be available");
            $this->assertCount(1, $result['articles']);
            $this->assertTrue($result['articles'][0]['has_image']);
            $this->assertSame('https://cdn.example.com/thumb.jpg', $result['articles'][0]['image']);
            $expectedEndpoint = $category === 'economy' ? 'search' : 'top-headlines';
            $this->assertSame($expectedEndpoint, $result['endpoint_used']);
            $this->assertStringNotContainsString('services-gnews-secret-key', json_encode($result));
        }

        Http::assertSent(fn (Request $request): bool => $request->hasHeader('X-Api-Key', 'services-gnews-secret-key')
            && ! str_contains($request->url(), 'services-gnews-secret-key'));
    }

    public function test_news_service_requires_api_key_and_does_not_generate_dummy_articles(): void
    {
        Config::set('portiva.news.api_key', '');
        Http::fake();

        $result = app(NewsService::class)->fetchNews(['category' => 'world']);

        $this->assertFalse($result['configured']);
        $this->assertFalse($result['available']);
        $this->assertSame('not_configured', $result['error_code']);
        $this->assertSame([], $result['articles']);
        Http::assertNothingSent();
    }

    public function test_news_service_fetches_headlines_parses_thumbnails_and_caches_without_exposing_key(): void
    {
        Config::set('portiva.news.api_key', 'secret-gnews-test-key');

        Http::fake([
            'gnews.io/api/v4/top-headlines*' => Http::response([
                'totalArticles' => 25,
                'articles' => [
                    [
                        'id' => 'art-valid-thumb',
                        'title' => 'Global Maritime Trade Shows Steady Throughput',
                        'description' => 'Port volume metrics remained resilient across major hubs.',
                        'url' => 'https://news.example.com/maritime-trade',
                        'image' => 'https://cdn.example.com/maritime.jpg',
                        'publishedAt' => '2026-11-30T05:00:00Z',
                        'lang' => 'en',
                        'source' => [
                            'name' => 'Global Trade Wire',
                            'url' => 'https://news.example.com',
                            'country' => 'sg',
                        ],
                    ],
                    [
                        'id' => 'art-missing-thumb',
                        'title' => 'Supply Chain Digitalization Report',
                        'description' => null,
                        'url' => 'https://news.example.com/digital-report',
                        'image' => null,
                        'publishedAt' => null,
                        'source' => [],
                    ],
                    [
                        'id' => 'art-invalid-thumb',
                        'title' => 'Container Rates Stabilize in Q4',
                        'description' => 'Freight index summary.',
                        'url' => 'https://news.example.com/container-rates',
                        'image' => 'javascript:alert(1)',
                        'publishedAt' => '2026-11-30T04:30:00Z',
                        'source' => ['name' => 'Logistics Herald'],
                    ],
                    [
                        'id' => 'art-bad-url-skipped',
                        'title' => 'Should Be Skipped',
                        'url' => 'javascript:void(0)',
                    ],
                ],
            ], 200),
        ]);

        $service = app(NewsService::class);
        $world = $service->fetchNews(['category' => 'world', 'lang' => 'en', 'page' => 1]);

        $this->assertTrue($world['available']);
        $this->assertSame('top-headlines', $world['endpoint_used']);
        $this->assertSame(1, $world['page']);
        $this->assertTrue($world['has_more']);
        $this->assertCount(3, $world['articles']);

        // Valid thumbnail
        $this->assertSame('https://cdn.example.com/maritime.jpg', $world['articles'][0]['image']);
        $this->assertTrue($world['articles'][0]['has_image']);
        $this->assertSame('Global Trade Wire', $world['articles'][0]['source_name']);
        $this->assertSame('SG', $world['articles'][0]['source_country']);

        // Missing thumbnail & nullable fields safely normalized
        $this->assertNull($world['articles'][1]['image']);
        $this->assertFalse($world['articles'][1]['has_image']);
        $this->assertNull($world['articles'][1]['description']);
        $this->assertSame('External Publisher', $world['articles'][1]['source_name']);

        // Malicious/invalid image scheme rejected so frontend uses PORTIVA fallback
        $this->assertNull($world['articles'][2]['image']);
        $this->assertFalse($world['articles'][2]['has_image']);

        // Key sent via X-Api-Key header, never in URL or JSON output
        $this->assertStringNotContainsString('secret-gnews-test-key', json_encode($world));
        Http::assertSent(function (Request $request): bool {
            return $request->hasHeader('X-Api-Key', 'secret-gnews-test-key')
                && ! str_contains($request->url(), 'secret-gnews-test-key');
        });

        // Second call hits cache
        $worldCached = $service->fetchNews(['category' => 'world', 'lang' => 'en', 'page' => 1]);
        $this->assertTrue($worldCached['from_cache']);
        Http::assertSentCount(1);
    }

    public function test_news_service_search_economy_filters_and_pagination(): void
    {
        Config::set('portiva.news.api_key', 'secret-gnews-test-key');

        Http::fake([
            'gnews.io/api/v4/search*' => Http::response([
                'totalArticles' => 18,
                'articles' => [
                    [
                        'id' => 'search-1',
                        'title' => 'Central Banks Monitor Trade Inflation',
                        'description' => 'Macroeconomic policy overview.',
                        'url' => 'https://news.example.com/economy-update',
                        'image' => 'https://cdn.example.com/economy.jpg',
                        'publishedAt' => '2026-11-30T04:00:00Z',
                        'lang' => 'en',
                        'source' => [
                            'name' => 'Finance Daily',
                            'url' => 'https://news.example.com',
                            'country' => 'us',
                        ],
                    ],
                ],
            ], 200),
        ]);

        $service = app(NewsService::class);

        $economy = $service->fetchNews(['category' => 'economy', 'lang' => 'en', 'country' => 'us']);
        $this->assertTrue($economy['available']);
        $this->assertSame('search', $economy['endpoint_used']);
        $this->assertTrue($economy['has_more']);
        $this->assertSame('Central Banks Monitor Trade Inflation', $economy['articles'][0]['title']);

        $keywordSearch = $service->fetchNews([
            'category' => 'technology',
            'q' => 'semiconductor',
            'country' => 'sg',
            'lang' => 'en',
            'sortby' => 'relevance',
            'page' => 2,
        ]);
        $this->assertTrue($keywordSearch['available']);
        $this->assertSame('search', $keywordSearch['endpoint_used']);
        $this->assertSame(2, $keywordSearch['page']);
        $this->assertFalse($keywordSearch['has_more']); // 2 * 10 = 20 >= 18

        Http::assertSent(function (Request $request): bool {
            return str_contains($request->url(), '/search')
                && ($request['q'] ?? null) === 'semiconductor'
                && ($request['country'] ?? null) === 'sg'
                && ($request['sortby'] ?? null) === 'relevance'
                && (int) ($request['page'] ?? 0) === 2;
        });
    }

    public function test_news_service_does_not_cache_empty_article_responses(): void
    {
        Config::set('portiva.news.api_key', 'secret-gnews-test-key');

        Http::fake([
            'gnews.io/api/v4/top-headlines*' => Http::sequence()
                ->push(['totalArticles' => 0, 'articles' => []], 200)
                ->push([
                    'totalArticles' => 1,
                    'articles' => [[
                        'id' => 'recovered-1',
                        'title' => 'Recovered International Headline',
                        'url' => 'https://news.example.com/recovered',
                        'source' => ['name' => 'Wire'],
                    ]],
                ], 200),
        ]);

        $service = app(NewsService::class);

        $empty = $service->fetchNews(['category' => 'science', 'lang' => 'en']);
        $this->assertTrue($empty['available']);
        $this->assertSame([], $empty['articles']);
        $this->assertFalse($empty['has_more']);

        // Next call must NOT be stuck on the empty cached response
        $recovered = $service->fetchNews(['category' => 'science', 'lang' => 'en']);
        $this->assertTrue($recovered['available']);
        $this->assertFalse($recovered['from_cache']);
        $this->assertCount(1, $recovered['articles']);
        $this->assertSame('Recovered International Headline', $recovered['articles'][0]['title']);
        Http::assertSentCount(2);
    }

    public function test_news_service_handles_invalid_api_key_401(): void
    {
        Config::set('portiva.news.api_key', 'secret-invalid-key-123');

        Http::fake([
            'gnews.io/*' => Http::response(['errors' => ['Your API key is invalid.']], 401),
        ]);

        $unauth = app(NewsService::class)->fetchNews(['category' => 'world']);
        $this->assertFalse($unauth['available']);
        $this->assertSame('unauthorized', $unauth['error_code']);
        $this->assertStringContainsString('authentication failed', strtolower($unauth['error']));
        $this->assertStringNotContainsString('secret-invalid-key-123', json_encode($unauth));
    }

    public function test_news_service_handles_daily_quota_403_and_rate_limit_429(): void
    {
        Config::set('portiva.news.api_key', 'secret-gnews-test-key');

        Http::fake([
            'gnews.io/*' => Http::sequence()
                ->push(['errors' => ['You have reached your request limit for today.']], 403)
                ->push(['errors' => ['Too many requests per second.']], 429)
                ->push(['errors' => ['Upstream failure']], 503),
        ]);

        $service = app(NewsService::class);

        $quota = $service->fetchNews(['category' => 'business']);
        $this->assertFalse($quota['available']);
        $this->assertSame('rate_limited', $quota['error_code']);
        $this->assertStringContainsString('100 requests/day', $quota['error']);

        $rateLimited = $service->fetchNews(['category' => 'technology']);
        $this->assertFalse($rateLimited['available']);
        $this->assertSame('rate_limited', $rateLimited['error_code']);
        $this->assertStringContainsString('rate limit', strtolower($rateLimited['error']));

        $serverError = $service->fetchNews(['category' => 'sports']);
        $this->assertFalse($serverError['available']);
        $this->assertSame('server_error', $serverError['error_code']);
    }

    public function test_news_service_handles_connection_timeout(): void
    {
        Config::set('portiva.news.api_key', 'secret-gnews-test-key');

        Http::fake(fn () => throw new ConnectionException('cURL error 28: Operation timed out'));

        $timeout = app(NewsService::class)->fetchNews(['category' => 'general']);
        $this->assertFalse($timeout['available']);
        $this->assertSame('timeout', $timeout['error_code']);
        $this->assertStringContainsString('timed out', strtolower($timeout['error']));
    }

    public function test_news_service_handles_quota_and_errors_with_stale_fallback(): void
    {
        Config::set('services.gnews.key', 'secret-gnews-test-key');
        Config::set('services.gnews.cache_ttl_minutes', 30);
        Config::set('portiva.news.cache_ttl_minutes', 30);

        Http::fake([
            'gnews.io/*' => Http::sequence()
                ->push([
                    'totalArticles' => 1,
                    'articles' => [[
                        'title' => 'Cached Headline',
                        'description' => 'Summary',
                        'url' => 'https://news.example.com/1',
                        'publishedAt' => '2026-11-30T03:00:00Z',
                        'source' => ['name' => 'Example Press'],
                    ]],
                ], 200)
                ->push(['errors' => ['Too many requests']], 429),
        ]);

        $service = app(NewsService::class);
        $initial = $service->fetchNews(['category' => 'business']);
        $this->assertTrue($initial['available']);

        $this->travel(35)->minutes();

        $fallback = $service->fetchNews(['category' => 'business']);
        $this->assertTrue($fallback['available']);
        $this->assertTrue($fallback['using_stale_cache']);
        $this->assertSame('Cached Headline', $fallback['articles'][0]['title']);
        $this->assertStringContainsString('100/day', (string) $fallback['stale_reason']);
    }

    public function test_weather_service_searches_cities_and_builds_forecast_intelligence(): void
    {
        Http::fake([
            'geocoding-api.open-meteo.com/v1/search*' => Http::response([
                'results' => [
                    [
                        'id' => 1880252,
                        'name' => 'Singapore',
                        'country' => 'Singapore',
                        'country_code' => 'SG',
                        'admin1' => 'Central Singapore',
                        'latitude' => 1.28967,
                        'longitude' => 103.85007,
                        'timezone' => 'Asia/Singapore',
                    ],
                ],
            ], 200),
            'api.open-meteo.com/v1/forecast*' => Http::response([
                'latitude' => 1.25,
                'longitude' => 103.875,
                'timezone' => 'Asia/Singapore',
                'timezone_abbreviation' => '+08',
                'current' => [
                    'time' => '2026-11-30T14:00',
                    'temperature_2m' => 30.2,
                    'relative_humidity_2m' => 74,
                    'apparent_temperature' => 34.1,
                    'is_day' => 1,
                    'precipitation' => 0.2,
                    'weather_code' => 2,
                    'wind_speed_10m' => 12.6,
                    'wind_direction_10m' => 135,
                ],
                'hourly' => [
                    'time' => ['2026-11-30T14:00', '2026-11-30T15:00'],
                    'temperature_2m' => [30.2, 29.8],
                    'precipitation_probability' => [20, 45],
                    'precipitation' => [0.2, 1.1],
                    'weather_code' => [2, 80],
                    'wind_speed_10m' => [12.6, 14.0],
                ],
                'daily' => [
                    'time' => ['2026-11-30', '2026-12-01'],
                    'weather_code' => [80, 3],
                    'temperature_2m_max' => [31.5, 31.0],
                    'temperature_2m_min' => [25.2, 25.0],
                    'precipitation_sum' => [4.5, 1.2],
                    'precipitation_probability_max' => [65, 30],
                    'wind_speed_10m_max' => [16.5, 13.0],
                    'sunrise' => ['2026-11-30T06:51', '2026-12-01T06:51'],
                    'sunset' => ['2026-11-30T18:55', '2026-12-01T18:55'],
                ],
            ], 200),
        ]);

        $service = app(WeatherService::class);

        $geo = $service->searchLocations('Singapore');
        $this->assertTrue($geo['success']);
        $this->assertCount(1, $geo['results']);
        $this->assertSame('SG', $geo['results'][0]['country_code']);

        $forecast = $service->forecastIntelligence(1.2897, 103.8501, 'Singapore', 'Singapore');
        $this->assertTrue($forecast['available']);
        $this->assertSame(30.2, $forecast['current']['temperature_c']);
        $this->assertSame(74, $forecast['current']['humidity_percent']);
        $this->assertSame('SE', $forecast['current']['wind_direction_cardinal']);
        $this->assertSame('Weather data by Open-Meteo.com', $forecast['attribution']);
        $this->assertNotEmpty($forecast['daily']);
        $this->assertNotEmpty($forecast['location']['local_time_formatted']);
    }
}
