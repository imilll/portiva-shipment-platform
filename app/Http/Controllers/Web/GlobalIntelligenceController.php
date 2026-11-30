<?php

namespace App\Http\Controllers\Web;

use App\Http\Controllers\Controller;
use App\Services\CurrencyService;
use App\Services\NewsService;
use App\Services\WeatherService;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Validation\Rule;
use Illuminate\View\View;

class GlobalIntelligenceController extends Controller
{
    public function __construct(
        protected CurrencyService $currencyService,
        protected NewsService $newsService,
        protected WeatherService $weatherService
    ) {}

    /**
     * Redirect legacy /intelligence hub links to the dedicated primary sidebar pages.
     */
    public function index(Request $request): RedirectResponse
    {
        $tab = (string) $request->input('tab', 'currency');
        $query = $request->except('tab');

        return match ($tab) {
            'news' => redirect()->route('news.index', $query),
            'weather' => redirect()->route('weather.index', $query),
            default => redirect()->route('currency.index', $query),
        };
    }

    /**
     * Dedicated Currency page.
     */
    public function currencyPage(Request $request): View
    {
        $base = strtoupper(preg_replace('/[^A-Za-z]/', '', (string) $request->input('base', 'USD')) ?: 'USD');
        if (strlen($base) !== 3) {
            $base = 'USD';
        }
        $target = strtoupper(preg_replace('/[^A-Za-z]/', '', (string) $request->input('to', 'IDR')) ?: 'IDR');
        if (strlen($target) !== 3) {
            $target = 'IDR';
        }
        $amount = is_numeric($request->input('amount')) ? max(0, (float) $request->input('amount')) : 1000.0;

        $currencyRates = $this->currencyService->latestRates($base);
        $currencyConversion = $this->currencyService->convert($base, $target, $amount);

        return view('intelligence.currency', [
            'initialState' => [
                'module' => 'currency',
                'currency' => [
                    'base' => $base,
                    'to' => $target,
                    'amount' => $amount,
                    'rates' => $currencyRates,
                    'conversion' => $currencyConversion,
                    'popular_codes' => (array) config('portiva.currency.popular_codes', []),
                ],
            ],
        ]);
    }

    /**
     * Dedicated Global News page.
     */
    public function newsPage(Request $request): View
    {
        $newsFilters = [
            'category' => $request->input('category', 'world'),
            'country' => $request->input('country', ''),
            'lang' => $request->input('lang', 'en'),
            'q' => $request->input('q', ''),
            'sortby' => $request->input('sortby', 'publishedAt'),
            'page' => max(1, min(NewsService::MAX_PAGE, (int) $request->input('page', 1))),
        ];

        $newsData = $this->newsService->fetchNews($newsFilters);

        return view('intelligence.news', [
            'initialState' => [
                'module' => 'news',
                'news' => [
                    'data' => $newsData,
                    'categories' => NewsService::CATEGORIES,
                    'countries' => NewsService::COUNTRIES,
                    'languages' => NewsService::LANGUAGES,
                ],
            ],
        ]);
    }

    /**
     * Dedicated Global Weather page.
     */
    public function weatherPage(Request $request): View
    {
        $popularCities = (array) config('portiva.intelligence.popular_cities', []);
        $defaultCity = $popularCities[0] ?? [
            'name' => 'Singapore',
            'country' => 'Singapore',
            'latitude' => 1.2897,
            'longitude' => 103.8501,
            'timezone' => 'Asia/Singapore',
        ];

        $lat = is_numeric($request->input('lat'))
            ? max(-90, min(90, (float) $request->input('lat')))
            : (float) $defaultCity['latitude'];
        $lon = is_numeric($request->input('lon'))
            ? max(-180, min(180, (float) $request->input('lon')))
            : (float) $defaultCity['longitude'];
        $cityName = trim((string) $request->input('city', $defaultCity['name'])) ?: $defaultCity['name'];
        $countryName = trim((string) $request->input('country_name', $defaultCity['country'])) ?: $defaultCity['country'];

        $weatherData = $this->weatherService->forecastIntelligence($lat, $lon, $cityName, $countryName);

        return view('intelligence.weather', [
            'initialState' => [
                'module' => 'weather',
                'weather' => [
                    'data' => $weatherData,
                    'popular_cities' => $popularCities,
                ],
            ],
        ]);
    }

    public function currencyRates(Request $request): JsonResponse
    {
        $validated = $request->validate([
            'base' => ['nullable', 'string', 'alpha:ascii', 'size:3'],
            'search' => ['nullable', 'string', 'max:50'],
            'refresh' => ['nullable', 'boolean'],
        ]);

        $base = strtoupper((string) ($validated['base'] ?? config('portiva.currency.default_base', 'USD')));
        $refresh = $request->boolean('refresh');
        $payload = $this->currencyService->latestRates($base, $refresh);

        if (! empty($validated['search']) && ! empty($payload['currencies'])) {
            $payload['filtered_currencies'] = $this->currencyService->filterCurrencies(
                $payload['currencies'],
                $validated['search']
            );
        } else {
            $payload['filtered_currencies'] = $payload['currencies'] ?? [];
        }

        return response()->json($payload);
    }

    public function convertCurrency(Request $request): JsonResponse
    {
        $validated = $request->validate([
            'from' => ['required', 'string', 'alpha:ascii', 'size:3'],
            'to' => ['required', 'string', 'alpha:ascii', 'size:3'],
            'amount' => ['required', 'numeric', 'min:0', 'max:1000000000000'],
            'refresh' => ['nullable', 'boolean'],
        ]);

        $result = $this->currencyService->convert(
            $validated['from'],
            $validated['to'],
            (float) $validated['amount'],
            $request->boolean('refresh')
        );

        return response()->json($result);
    }

    public function news(Request $request): JsonResponse
    {
        $validated = $request->validate([
            'category' => ['nullable', 'string', Rule::in(array_keys(NewsService::CATEGORIES))],
            'country' => ['nullable', 'string', 'alpha:ascii', 'size:2'],
            'lang' => ['nullable', 'string', 'alpha:ascii', 'size:2'],
            'q' => ['nullable', 'string', 'max:200'],
            'sortby' => ['nullable', 'string', Rule::in(['publishedAt', 'relevance'])],
            'page' => ['nullable', 'integer', 'min:1', 'max:'.NewsService::MAX_PAGE],
            'refresh' => ['nullable', 'boolean'],
        ]);

        $result = $this->newsService->fetchNews([
            'category' => $validated['category'] ?? 'world',
            'country' => $validated['country'] ?? '',
            'lang' => $validated['lang'] ?? 'en',
            'q' => $validated['q'] ?? '',
            'sortby' => $validated['sortby'] ?? 'publishedAt',
            'page' => (int) ($validated['page'] ?? 1),
        ], $request->boolean('refresh'));

        return response()->json($result);
    }

    public function searchWeatherLocations(Request $request): JsonResponse
    {
        $validated = $request->validate([
            'q' => ['required', 'string', 'min:2', 'max:100'],
            'count' => ['nullable', 'integer', 'min:1', 'max:20'],
        ]);

        $result = $this->weatherService->searchLocations(
            $validated['q'],
            (int) ($validated['count'] ?? 8)
        );

        return response()->json($result);
    }

    public function weather(Request $request): JsonResponse
    {
        $validated = $request->validate([
            'lat' => ['required', 'numeric', 'between:-90,90'],
            'lon' => ['required', 'numeric', 'between:-180,180'],
            'city' => ['nullable', 'string', 'max:120'],
            'country' => ['nullable', 'string', 'max:120'],
            'refresh' => ['nullable', 'boolean'],
        ]);

        $result = $this->weatherService->forecastIntelligence(
            (float) $validated['lat'],
            (float) $validated['lon'],
            $validated['city'] ?? null,
            $validated['country'] ?? null,
            $request->boolean('refresh')
        );

        return response()->json($result);
    }
}
