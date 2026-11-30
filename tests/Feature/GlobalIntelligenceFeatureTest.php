<?php

namespace Tests\Feature;

use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\Config;
use Illuminate\Support\Facades\Http;
use Laravel\Sanctum\Sanctum;
use Tests\TestCase;

class GlobalIntelligenceFeatureTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();
        Cache::flush();
        Config::set('services.gnews.key', null);
        Config::set('portiva.news.api_key', null);
        Config::set('portiva.intelligence.retry_attempts', 1);
        Config::set('portiva.intelligence.retry_delay_ms', 0);
    }

    protected function fakeAllExternalProviders(): void
    {
        Http::fake([
            'api.exchangerate.dev/*' => Http::response([
                'result' => 'success',
                'base' => 'USD',
                'data_updated_at' => now()->toIso8601String(),
                'rates' => [
                    'USD' => 1.0,
                    'EUR' => 0.92,
                    'GBP' => 0.79,
                    'IDR' => 15850.0,
                    'SGD' => 1.34,
                    'MYR' => 4.45,
                    'JPY' => 152.3,
                    'CNY' => 7.23,
                    'AUD' => 1.53,
                ],
            ], 200),
            'gnews.io/*' => Http::response([
                'totalArticles' => 24,
                'articles' => [
                    [
                        'id' => 'gnews-1',
                        'title' => 'International Shipping Corridors Expand Capacity',
                        'description' => 'Port operators report steady container turnarounds.',
                        'url' => 'https://publisher.example.com/shipping',
                        'image' => 'https://publisher.example.com/img.jpg',
                        'publishedAt' => now()->subHours(2)->toIso8601String(),
                        'lang' => 'en',
                        'source' => [
                            'name' => 'Maritime Dispatch',
                            'url' => 'https://publisher.example.com',
                            'country' => 'sg',
                        ],
                    ],
                    [
                        'id' => 'gnews-2',
                        'title' => 'Global Supply Chain Outlook Update',
                        'description' => 'Logistics firms adjust vessel schedules.',
                        'url' => 'https://publisher.example.com/outlook',
                        'image' => '',
                        'publishedAt' => now()->subHours(3)->toIso8601String(),
                        'lang' => 'en',
                        'source' => [
                            'name' => 'Trade Journal',
                            'url' => 'https://publisher.example.com',
                            'country' => 'us',
                        ],
                    ],
                ],
            ], 200),
            'geocoding-api.open-meteo.com/*' => Http::response([
                'results' => [
                    [
                        'id' => 1,
                        'name' => 'Rotterdam',
                        'country' => 'Netherlands',
                        'country_code' => 'NL',
                        'latitude' => 51.9225,
                        'longitude' => 4.4792,
                        'timezone' => 'Europe/Amsterdam',
                    ],
                ],
            ], 200),
            'api.open-meteo.com/*' => Http::response([
                'latitude' => 1.29,
                'longitude' => 103.85,
                'timezone' => 'Asia/Singapore',
                'current' => [
                    'time' => now()->toIso8601String(),
                    'temperature_2m' => 29.5,
                    'relative_humidity_2m' => 78,
                    'apparent_temperature' => 33.0,
                    'is_day' => 1,
                    'precipitation' => 0.0,
                    'weather_code' => 1,
                    'wind_speed_10m' => 11.4,
                    'wind_direction_10m' => 90,
                ],
                'hourly' => [
                    'time' => [now()->format('Y-m-d\TH:00')],
                    'temperature_2m' => [29.5],
                    'precipitation_probability' => [15],
                    'precipitation' => [0.0],
                    'weather_code' => [1],
                    'wind_speed_10m' => [11.4],
                ],
                'daily' => [
                    'time' => [now()->format('Y-m-d')],
                    'weather_code' => [1],
                    'temperature_2m_max' => [31.0],
                    'temperature_2m_min' => [25.0],
                    'precipitation_sum' => [0.5],
                    'precipitation_probability_max' => [25],
                    'wind_speed_10m_max' => [15.0],
                ],
            ], 200),
        ]);
    }

    public function test_unauthenticated_deactivated_and_unauthorized_role_users_cannot_access_intelligence_pages(): void
    {
        $this->get('/currency')->assertRedirect('/login');
        $this->get('/news')->assertRedirect('/login');
        $this->get('/weather')->assertRedirect('/login');
        $this->get('/intelligence')->assertRedirect('/login');
        $this->getJson('/intelligence/news')->assertStatus(401);
        $this->getJson('/intelligence/currency')->assertStatus(401);
        $this->getJson('/api/intelligence/news')->assertStatus(401);

        $inactive = User::factory()->operator()->create(['is_active' => false]);
        $this->actingAs($inactive)->get('/news')->assertRedirect('/login');

        $invalidRoleUser = User::factory()->create(['role' => 'guest_unknown']);
        $this->actingAs($invalidRoleUser)->get('/news')->assertForbidden();
        $this->actingAs($invalidRoleUser)->get('/currency')->assertForbidden();
        $this->actingAs($invalidRoleUser)->get('/weather')->assertForbidden();
    }

    public function test_all_active_roles_can_access_dedicated_currency_news_and_weather_pages_from_sidebar(): void
    {
        Config::set('portiva.news.api_key', 'top-secret-gnews-token');
        Config::set('portiva.currency.api_key', 'top-secret-fx-token');
        $this->fakeAllExternalProviders();

        foreach ([User::factory()->admin()->create(), User::factory()->operator()->create(), User::factory()->customer()->create()] as $user) {
            // Currency page
            $this->actingAs($user)->get('/currency')
                ->assertOk()
                ->assertSee('Interactive FX Converter')
                ->assertSee('Indicative exchange rates only')
                ->assertSee(route('currency.index'), false)
                ->assertSee(route('news.index'), false)
                ->assertSee(route('weather.index'), false)
                ->assertSee('Dashboard')
                ->assertSee('Shipments')
                ->assertSee('Exceptions')
                ->assertSee('Notifications')
                ->assertDontSee('top-secret-fx-token');

            // Global News page with thumbnail placeholder & GNews notice
            $this->actingAs($user)->get('/news')
                ->assertOk()
                ->assertSee('Global News')
                ->assertSee('100 requests/day quota')
                ->assertSee('images/news-placeholder.svg')
                ->assertSee('International Shipping Corridors Expand Capacity')
                ->assertDontSee('top-secret-gnews-token');

            // Global Weather page
            $this->actingAs($user)->get('/weather')
                ->assertOk()
                ->assertSee('Global Weather')
                ->assertSee('Weather data by Open-Meteo.com');
        }
    }

    public function test_legacy_intelligence_hub_redirects_cleanly_to_dedicated_pages(): void
    {
        $operator = User::factory()->operator()->create();

        $this->actingAs($operator)->get('/intelligence')->assertRedirect(route('currency.index'));
        $this->actingAs($operator)->get('/intelligence?tab=news&category=business')->assertRedirect(route('news.index', ['category' => 'business']));
        $this->actingAs($operator)->get('/intelligence?tab=weather')->assertRedirect(route('weather.index'));
    }

    public function test_internal_endpoints_and_validation_rules_work_properly(): void
    {
        Config::set('portiva.news.api_key', 'top-secret-gnews-token');
        $this->fakeAllExternalProviders();

        $operator = User::factory()->operator()->create();

        // Currency endpoints & validation
        $this->actingAs($operator)
            ->getJson('/intelligence/currency?base=USD&search=IDR')
            ->assertOk()
            ->assertJsonPath('available', true)
            ->assertJsonPath('filtered_currencies.0.code', 'IDR');

        $this->actingAs($operator)
            ->getJson('/intelligence/currency/convert?from=USD&to=IDR&amount=100')
            ->assertOk()
            ->assertJsonPath('converted_amount', 1585000);

        $this->actingAs($operator)
            ->getJson('/intelligence/currency/convert?from=INVALID&to=IDR&amount=-5')
            ->assertStatus(422)
            ->assertJsonValidationErrors(['from', 'amount']);

        // News endpoint, thumbnail parsing, pagination & validation
        foreach (['world', 'business', 'technology', 'economy', 'science', 'sports'] as $category) {
            $this->actingAs($operator)
                ->getJson("/intelligence/news?category={$category}&lang=en&page=1")
                ->assertOk()
                ->assertJsonPath('configured', true)
                ->assertJsonPath('available', true)
                ->assertJsonPath('articles.0.image', 'https://publisher.example.com/img.jpg')
                ->assertJsonPath('articles.0.has_image', true);
        }

        $this->actingAs($operator)
            ->getJson('/intelligence/news?category=world&lang=en&page=1')
            ->assertOk()
            ->assertJsonPath('available', true)
            ->assertJsonPath('page', 1)
            ->assertJsonPath('has_more', true)
            ->assertJsonPath('articles.0.title', 'International Shipping Corridors Expand Capacity')
            ->assertJsonPath('articles.0.image', 'https://publisher.example.com/img.jpg')
            ->assertJsonPath('articles.0.has_image', true)
            ->assertJsonPath('articles.1.image', null)
            ->assertJsonPath('articles.1.has_image', false);

        $this->actingAs($operator)
            ->getJson('/intelligence/news?category=invalid_cat&country=INVALID&page=999')
            ->assertStatus(422)
            ->assertJsonValidationErrors(['category', 'country', 'page']);

        // Weather search & forecast endpoints & validation
        $this->actingAs($operator)
            ->getJson('/intelligence/weather/locations?q=Rotterdam')
            ->assertOk()
            ->assertJsonPath('success', true)
            ->assertJsonPath('results.0.name', 'Rotterdam');

        $this->actingAs($operator)
            ->getJson('/intelligence/weather/locations?q=a')
            ->assertStatus(422)
            ->assertJsonValidationErrors(['q']);

        $this->actingAs($operator)
            ->getJson('/intelligence/weather?lat=1.2897&lon=103.8501&city=Singapore')
            ->assertOk()
            ->assertJsonPath('available', true)
            ->assertJsonPath('current.temperature_c', 29.5);

        $this->actingAs($operator)
            ->getJson('/intelligence/weather?lat=199&lon=-500')
            ->assertStatus(422)
            ->assertJsonValidationErrors(['lat', 'lon']);
    }

    public function test_sanctum_api_intelligence_endpoints_work_for_authenticated_users(): void
    {
        Config::set('portiva.news.api_key', 'top-secret-gnews-token');
        $this->fakeAllExternalProviders();

        $customer = User::factory()->customer()->create();
        Sanctum::actingAs($customer);

        $this->getJson('/api/intelligence/currency/convert?from=USD&to=EUR&amount=50')
            ->assertOk()
            ->assertJsonPath('converted_amount', 46);

        $this->getJson('/api/intelligence/news?category=world&lang=en')
            ->assertOk()
            ->assertJsonPath('available', true)
            ->assertJsonPath('articles.0.title', 'International Shipping Corridors Expand Capacity');

        $this->getJson('/api/intelligence/weather?lat=1.2897&lon=103.8501&city=Singapore')
            ->assertOk()
            ->assertJsonPath('attribution', 'Weather data by Open-Meteo.com');
    }
}
