<?php

namespace App\Services;

use App\Services\Support\ExternalApiCache;
use Carbon\Carbon;
use Illuminate\Http\Client\ConnectionException;
use Illuminate\Support\Facades\Log;
use Throwable;

class CurrencyService
{
    public function __construct(
        protected ExternalApiCache $cache
    ) {}

    /**
     * Curated metadata for major international trade & logistics currencies.
     *
     * @return array<string, array{symbol: string, name: string}>
     */
    public function currencyCatalog(): array
    {
        return [
            'USD' => ['symbol' => '$', 'name' => 'US Dollar'],
            'EUR' => ['symbol' => '€', 'name' => 'Euro'],
            'GBP' => ['symbol' => '£', 'name' => 'British Pound Sterling'],
            'IDR' => ['symbol' => 'Rp', 'name' => 'Indonesian Rupiah'],
            'SGD' => ['symbol' => 'S$', 'name' => 'Singapore Dollar'],
            'MYR' => ['symbol' => 'RM', 'name' => 'Malaysian Ringgit'],
            'JPY' => ['symbol' => '¥', 'name' => 'Japanese Yen'],
            'CNY' => ['symbol' => '¥', 'name' => 'Chinese Yuan Renminbi'],
            'AUD' => ['symbol' => 'A$', 'name' => 'Australian Dollar'],
            'AED' => ['symbol' => 'د.إ', 'name' => 'UAE Dirham'],
            'SAR' => ['symbol' => '﷼', 'name' => 'Saudi Riyal'],
            'KRW' => ['symbol' => '₩', 'name' => 'South Korean Won'],
            'INR' => ['symbol' => '₹', 'name' => 'Indian Rupee'],
            'THB' => ['symbol' => '฿', 'name' => 'Thai Baht'],
            'CHF' => ['symbol' => 'CHF', 'name' => 'Swiss Franc'],
            'CAD' => ['symbol' => 'C$', 'name' => 'Canadian Dollar'],
            'HKD' => ['symbol' => 'HK$', 'name' => 'Hong Kong Dollar'],
            'NZD' => ['symbol' => 'NZ$', 'name' => 'New Zealand Dollar'],
            'PHP' => ['symbol' => '₱', 'name' => 'Philippine Peso'],
            'VND' => ['symbol' => '₫', 'name' => 'Vietnamese Dong'],
            'TWD' => ['symbol' => 'NT$', 'name' => 'New Taiwan Dollar'],
            'BRL' => ['symbol' => 'R$', 'name' => 'Brazilian Real'],
            'MXN' => ['symbol' => 'MX$', 'name' => 'Mexican Peso'],
            'ZAR' => ['symbol' => 'R', 'name' => 'South African Rand'],
            'TRY' => ['symbol' => '₺', 'name' => 'Turkish Lira'],
            'SEK' => ['symbol' => 'kr', 'name' => 'Swedish Krona'],
            'NOK' => ['symbol' => 'kr', 'name' => 'Norwegian Krone'],
            'DKK' => ['symbol' => 'kr', 'name' => 'Danish Krone'],
            'PLN' => ['symbol' => 'zł', 'name' => 'Polish Zloty'],
            'EGP' => ['symbol' => 'E£', 'name' => 'Egyptian Pound'],
            'NGN' => ['symbol' => '₦', 'name' => 'Nigerian Naira'],
            'KES' => ['symbol' => 'KSh', 'name' => 'Kenyan Shilling'],
            'ETB' => ['symbol' => 'Br', 'name' => 'Ethiopian Birr'],
            'PKR' => ['symbol' => '₨', 'name' => 'Pakistani Rupee'],
            'BDT' => ['symbol' => '৳', 'name' => 'Bangladeshi Taka'],
            'LKR' => ['symbol' => 'Rs', 'name' => 'Sri Lankan Rupee'],
            'QAR' => ['symbol' => 'QR', 'name' => 'Qatari Riyal'],
            'KWD' => ['symbol' => 'KD', 'name' => 'Kuwaiti Dinar'],
            'OMR' => ['symbol' => 'OMR', 'name' => 'Omani Rial'],
            'RUB' => ['symbol' => '₽', 'name' => 'Russian Ruble'],
            'ILS' => ['symbol' => '₪', 'name' => 'Israeli New Shekel'],
            'CLP' => ['symbol' => 'CLP$', 'name' => 'Chilean Peso'],
            'COP' => ['symbol' => 'COL$', 'name' => 'Colombian Peso'],
            'PEN' => ['symbol' => 'S/', 'name' => 'Peruvian Sol'],
            'ARS' => ['symbol' => 'AR$', 'name' => 'Argentine Peso'],
        ];
    }

    /**
     * Fetch latest indicative exchange rates for a base currency.
     *
     * @return array<string, mixed>
     */
    public function latestRates(string $base = 'USD', bool $forceRefresh = false): array
    {
        $base = strtoupper(trim($base)) ?: (string) config('portiva.currency.default_base', 'USD');
        $ttl = (int) config('portiva.currency.cache_ttl_minutes', 20);
        $cacheKey = "portiva.intelligence.currency.latest.{$base}";

        return $this->cache->rememberWithStaleFallback(
            $cacheKey,
            $ttl,
            $forceRefresh,
            fn (): array => $this->fetchFromProvider($base)
        );
    }

    /**
     * Convert an amount from source currency to target currency using live/cached rates.
     *
     * @return array<string, mixed>
     */
    public function convert(string $from, string $to, float $amount, bool $forceRefresh = false): array
    {
        $from = strtoupper(trim($from));
        $to = strtoupper(trim($to));
        $snapshot = $this->latestRates($from, $forceRefresh);

        if (! ($snapshot['available'] ?? false)) {
            if ($from !== 'USD') {
                $usdSnapshot = $this->latestRates('USD', $forceRefresh);
                if (($usdSnapshot['available'] ?? false) && isset($usdSnapshot['rates'][$from], $usdSnapshot['rates'][$to]) && (float) $usdSnapshot['rates'][$from] > 0) {
                    $crossRate = (float) $usdSnapshot['rates'][$to] / (float) $usdSnapshot['rates'][$from];

                    return $this->buildConversionPayload($from, $to, $amount, $crossRate, $usdSnapshot);
                }
            }

            return [
                'success' => false,
                'available' => false,
                'from' => $from,
                'to' => $to,
                'amount' => $amount,
                'rate' => null,
                'inverse_rate' => null,
                'converted_amount' => null,
                'is_stale' => false,
                'freshness' => 'unavailable',
                'last_updated_at' => null,
                'provider' => (string) config('portiva.currency.provider', 'exchangerate.dev'),
                'disclaimer' => $this->disclaimerText(),
                'error' => $snapshot['error'] ?? 'Currency conversion service is temporarily unavailable.',
            ];
        }

        $rates = $snapshot['rates'] ?? [];
        if ($from === $to) {
            return $this->buildConversionPayload($from, $to, $amount, 1.0, $snapshot);
        }

        if (! isset($rates[$to]) || ! is_numeric($rates[$to])) {
            return [
                'success' => false,
                'available' => false,
                'from' => $from,
                'to' => $to,
                'amount' => $amount,
                'rate' => null,
                'inverse_rate' => null,
                'converted_amount' => null,
                'is_stale' => (bool) ($snapshot['is_stale'] ?? false),
                'freshness' => $snapshot['freshness'] ?? 'unavailable',
                'last_updated_at' => $snapshot['last_updated_at'] ?? null,
                'provider' => $snapshot['provider'] ?? 'exchangerate.dev',
                'disclaimer' => $this->disclaimerText(),
                'error' => "Target currency {$to} is not available for base {$from}.",
            ];
        }

        return $this->buildConversionPayload($from, $to, $amount, (float) $rates[$to], $snapshot);
    }

    /**
     * Filter rates list by search term (code or currency name).
     *
     * @param  array<int, array<string, mixed>>  $currencies
     * @return array<int, array<string, mixed>>
     */
    public function filterCurrencies(array $currencies, ?string $search = null): array
    {
        $needle = strtolower(trim((string) $search));
        if ($needle === '') {
            return $currencies;
        }

        return array_values(array_filter($currencies, function (array $item) use ($needle): bool {
            return str_contains(strtolower((string) $item['code']), $needle)
                || str_contains(strtolower((string) $item['name']), $needle);
        }));
    }

    /**
     * @return array<string, mixed>
     */
    protected function fetchFromProvider(string $base): array
    {
        $baseUrl = rtrim((string) config('portiva.currency.base_url'), '/');
        $timeout = (int) config('portiva.currency.timeout', 6);
        $apiKey = trim((string) config('portiva.currency.api_key', ''));
        $provider = (string) config('portiva.currency.provider', 'exchangerate.dev');

        try {
            $request = $this->cache->httpClient($timeout);
            if ($apiKey !== '') {
                $request = $request->withToken($apiKey);
            }

            $response = $request->get("{$baseUrl}/latest/{$base}");

            if (! $response->successful()) {
                Log::warning('Currency API HTTP error', [
                    'status' => $response->status(),
                    'base' => $base,
                ]);

                return $this->unavailable($base, $provider, "Exchange rate service returned HTTP {$response->status()}.");
            }

            $payload = $response->json();
            if (! is_array($payload) || ! isset($payload['rates']) || ! is_array($payload['rates'])) {
                return $this->unavailable($base, $provider, 'Exchange rate provider returned an incomplete payload.');
            }

            if (($payload['result'] ?? 'success') === 'error') {
                return $this->unavailable($base, $provider, (string) ($payload['error'] ?? 'Exchange rate provider reported an error.'));
            }

            $rawRates = $payload['rates'];
            if (! array_key_exists($base, $rawRates)) {
                $rawRates = array_merge([$base => 1.0], $rawRates);
            }

            $rates = [];
            foreach ($rawRates as $code => $value) {
                $upperCode = strtoupper((string) $code);
                if (is_numeric($value)) {
                    $rates[$upperCode] = (float) $value;
                }
            }

            $rawDataUpdatedAt = $payload['data_updated_at'] ?? $payload['timestamp'] ?? now()->toIso8601String();
            $delayedMinutes = isset($payload['delayed_minutes']) ? (int) $payload['delayed_minutes'] : null;
            $staleMap = is_array($payload['stale'] ?? null) ? $payload['stale'] : [];
            $effectiveMap = is_array($payload['effective_at'] ?? null) ? $payload['effective_at'] : [];
            $sourcesMap = is_array($payload['sources'] ?? null) ? $payload['sources'] : [];

            $dataUpdatedAt = $this->resolveLatestEffectiveAt($effectiveMap, $rawDataUpdatedAt);
            $isStale = $this->determineStaleness($dataUpdatedAt, $payload['stale'] ?? false, $delayedMinutes);
            $freshness = $isStale ? 'stale' : 'fresh';

            $catalog = $this->currencyCatalog();
            $popularCodes = (array) config('portiva.currency.popular_codes', ['USD', 'EUR', 'GBP', 'IDR', 'SGD', 'MYR', 'JPY', 'CNY', 'AUD']);

            $currencies = [];
            $currencyMeta = [];
            foreach ($rates as $code => $rate) {
                $meta = $catalog[$code] ?? ['symbol' => $code, 'name' => $code];
                $itemUpdatedAt = $effectiveMap[$code] ?? $dataUpdatedAt;
                $itemStale = array_key_exists($code, $staleMap)
                    ? (bool) $staleMap[$code]
                    : $this->determineStaleness($itemUpdatedAt, false, $delayedMinutes);

                $entry = [
                    'code' => $code,
                    'symbol' => $meta['symbol'],
                    'name' => $meta['name'],
                    'rate' => $rate,
                    'is_popular' => in_array($code, $popularCodes, true),
                    'is_stale' => $itemStale,
                    'source' => $sourcesMap[$code] ?? ($payload['source'] ?? 'indicative'),
                    'effective_at' => $itemUpdatedAt,
                ];

                $currencies[] = $entry;
                $currencyMeta[$code] = $entry;
            }

            usort($currencies, function (array $a, array $b) use ($popularCodes): int {
                $aIdx = array_search($a['code'], $popularCodes, true);
                $bIdx = array_search($b['code'], $popularCodes, true);
                if ($aIdx !== false && $bIdx !== false) {
                    return $aIdx <=> $bIdx;
                }
                if ($aIdx !== false) {
                    return -1;
                }
                if ($bIdx !== false) {
                    return 1;
                }

                return strcmp($a['code'], $b['code']);
            });

            return [
                'success' => true,
                'available' => true,
                'base' => strtoupper((string) ($payload['base'] ?? $base)),
                'rates' => $rates,
                'currencies' => $currencies,
                'currency_meta' => $currencyMeta,
                'popular_currencies' => array_values(array_filter($currencies, fn (array $c): bool => $c['is_popular'])),
                'source' => $payload['source'] ?? 'indicative',
                'market_session' => $payload['market_session'] ?? null,
                'delayed_minutes' => $delayedMinutes,
                'is_stale' => $isStale,
                'freshness' => $freshness,
                'data_updated_at' => $dataUpdatedAt,
                'last_updated_at' => $dataUpdatedAt,
                'notice' => $payload['notice'] ?? $this->disclaimerText(),
                'disclaimer' => $this->disclaimerText(),
                'provider' => $provider,
                'error' => null,
            ];
        } catch (ConnectionException $e) {
            Log::warning('Currency API timeout', ['base' => $base, 'message' => $e->getMessage()]);

            return $this->unavailable($base, $provider, 'Exchange rate service timed out or was unreachable.');
        } catch (Throwable $e) {
            Log::warning('Currency API unexpected error', ['base' => $base, 'message' => $e->getMessage()]);

            return $this->unavailable($base, $provider, 'Exchange rate service is temporarily unavailable.');
        }
    }

    /**
     * Pick the newest effective_at timestamp when provider mixes live and market_daily symbols.
     *
     * @param  array<string, mixed>  $effectiveMap
     */
    protected function resolveLatestEffectiveAt(array $effectiveMap, string $fallback): string
    {
        $latestCarbon = null;
        $latestIso = $fallback;

        foreach ($effectiveMap as $ts) {
            if (! is_string($ts) || $ts === '') {
                continue;
            }
            try {
                $parsed = Carbon::parse($ts);
                if ($latestCarbon === null || $parsed->gt($latestCarbon)) {
                    $latestCarbon = $parsed;
                    $latestIso = $ts;
                }
            } catch (Throwable) {
                continue;
            }
        }

        return $latestIso;
    }

    /**
     * @param  mixed  $staleField
     */
    protected function determineStaleness(?string $dataUpdatedAt, mixed $staleField, ?int $delayedMinutes): bool
    {
        if ($staleField === true) {
            return true;
        }

        if (is_array($staleField) && $staleField !== [] && ! in_array(false, $staleField, true)) {
            return true;
        }

        if ($delayedMinutes !== null && $delayedMinutes >= 60) {
            return true;
        }

        if ($dataUpdatedAt !== null) {
            try {
                if (Carbon::parse($dataUpdatedAt)->lt(now()->subMinutes(90))) {
                    return true;
                }
            } catch (Throwable) {
                return false;
            }
        }

        return false;
    }

    /**
     * @param  array<string, mixed>  $snapshot
     * @return array<string, mixed>
     */
    protected function buildConversionPayload(string $from, string $to, float $amount, float $rate, array $snapshot): array
    {
        $catalog = $this->currencyCatalog();
        $fromMeta = $catalog[$from] ?? ['symbol' => $from, 'name' => $from];
        $toMeta = $catalog[$to] ?? ['symbol' => $to, 'name' => $to];
        $targetCurrencyMeta = $snapshot['currency_meta'][$to] ?? null;

        $usingStaleCache = (bool) ($snapshot['using_stale_cache'] ?? false);
        $isStale = $usingStaleCache || (bool) ($targetCurrencyMeta['is_stale'] ?? $snapshot['is_stale'] ?? false);
        $freshness = $isStale ? 'stale' : ($snapshot['freshness'] ?? 'fresh');
        $effectiveAt = $targetCurrencyMeta['effective_at'] ?? $snapshot['data_updated_at'] ?? null;

        return [
            'success' => true,
            'available' => true,
            'from' => $from,
            'from_symbol' => $fromMeta['symbol'],
            'from_name' => $fromMeta['name'],
            'to' => $to,
            'to_symbol' => $toMeta['symbol'],
            'to_name' => $toMeta['name'],
            'amount' => $amount,
            'rate' => round($rate, 6),
            'inverse_rate' => $rate > 0 ? round(1 / $rate, 6) : null,
            'converted_amount' => round($amount * $rate, 4),
            'is_stale' => $isStale,
            'freshness' => $freshness,
            'from_cache' => (bool) ($snapshot['from_cache'] ?? false),
            'using_stale_cache' => $usingStaleCache,
            'data_updated_at' => $effectiveAt,
            'last_updated_at' => $usingStaleCache ? ($snapshot['last_updated_at'] ?? $effectiveAt) : ($effectiveAt ?? $snapshot['last_updated_at'] ?? null),
            'provider' => $snapshot['provider'] ?? 'exchangerate.dev',
            'disclaimer' => $this->disclaimerText(),
            'error' => $snapshot['error'] ?? null,
        ];
    }

    /**
     * @return array<string, mixed>
     */
    protected function unavailable(string $base, string $provider, string $error): array
    {
        return [
            'success' => false,
            'available' => false,
            'base' => $base,
            'rates' => [],
            'currencies' => [],
            'popular_currencies' => [],
            'source' => null,
            'market_session' => null,
            'delayed_minutes' => null,
            'is_stale' => false,
            'freshness' => 'unavailable',
            'data_updated_at' => null,
            'last_updated_at' => null,
            'notice' => $this->disclaimerText(),
            'disclaimer' => $this->disclaimerText(),
            'provider' => $provider,
            'from_cache' => false,
            'using_stale_cache' => false,
            'error' => $error,
        ];
    }

    public function disclaimerText(): string
    {
        return 'Indicative exchange rates only — not bank transaction or settlement rates.';
    }
}
