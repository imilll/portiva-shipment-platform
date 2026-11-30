<?php

namespace App\Services;

use App\Services\Support\ExternalApiCache;
use Illuminate\Http\Client\ConnectionException;
use Illuminate\Support\Facades\Log;
use Throwable;

class NewsService
{
    public const MAX_PER_PAGE = 10;

    public const MAX_PAGE = 10;

    public const CATEGORIES = [
        'general' => 'Top Headlines',
        'world' => 'World',
        'business' => 'Business',
        'technology' => 'Technology',
        'economy' => 'Economy',
        'science' => 'Science',
        'sports' => 'Sports',
    ];

    public const COUNTRIES = [
        '' => 'All Countries',
        'us' => 'United States',
        'gb' => 'United Kingdom',
        'id' => 'Indonesia',
        'sg' => 'Singapore',
        'au' => 'Australia',
        'jp' => 'Japan',
        'cn' => 'China',
        'de' => 'Germany',
        'fr' => 'France',
        'in' => 'India',
        'ca' => 'Canada',
        'nl' => 'Netherlands',
        'br' => 'Brazil',
        'es' => 'Spain',
        'it' => 'Italy',
    ];

    public const LANGUAGES = [
        '' => 'All Languages',
        'en' => 'English',
        'id' => 'Indonesian',
        'zh' => 'Chinese',
        'ja' => 'Japanese',
        'de' => 'German',
        'fr' => 'French',
        'es' => 'Spanish',
        'ar' => 'Arabic',
        'nl' => 'Dutch',
        'pt' => 'Portuguese',
        'hi' => 'Hindi',
    ];

    public function __construct(
        protected ExternalApiCache $cache
    ) {}

    /**
     * Fetch international news from GNews API (Top Headlines or Search).
     *
     * @param  array{category?: string|null, country?: string|null, lang?: string|null, q?: string|null, sortby?: string|null, page?: int|string|null}  $filters
     * @return array<string, mixed>
     */
    public function fetchNews(array $filters = [], bool $forceRefresh = false): array
    {
        $apiKey = $this->resolveApiKey();
        $provider = (string) config('portiva.news.provider', 'gnews');

        $category = strtolower(trim((string) ($filters['category'] ?? 'world')));
        if (! array_key_exists($category, self::CATEGORIES)) {
            $category = 'world';
        }

        $country = strtolower(trim((string) ($filters['country'] ?? '')));
        if ($country !== '' && ! array_key_exists($country, self::COUNTRIES)) {
            $country = '';
        }

        $lang = strtolower(trim((string) ($filters['lang'] ?? 'en')));
        if ($lang !== '' && ! array_key_exists($lang, self::LANGUAGES)) {
            $lang = 'en';
        }

        $keyword = trim((string) ($filters['q'] ?? ''));
        $sortby = ($filters['sortby'] ?? 'publishedAt') === 'relevance' ? 'relevance' : 'publishedAt';
        $page = max(1, min(self::MAX_PAGE, (int) ($filters['page'] ?? 1)));

        $normalizedFilters = compact('category', 'country', 'lang', 'keyword', 'sortby', 'page');

        if ($apiKey === '') {
            return [
                'success' => false,
                'configured' => false,
                'available' => false,
                'articles' => [],
                'total_articles' => 0,
                'page' => $page,
                'per_page' => self::MAX_PER_PAGE,
                'has_more' => false,
                'filters' => $normalizedFilters,
                'endpoint_used' => null,
                'is_stale' => false,
                'freshness' => 'unavailable',
                'from_cache' => false,
                'using_stale_cache' => false,
                'fetched_at' => null,
                'last_updated_at' => null,
                'provider' => $provider,
                'delay_notice' => $this->delayNotice(),
                'copyright_notice' => $this->copyrightNotice(),
                'error_code' => 'not_configured',
                'error' => 'GNews API key is not configured. Set GNEWS_API_KEY in your environment.',
            ];
        }

        $ttl = $this->resolveCacheTtlMinutes();
        $cacheHash = md5(json_encode([$category, $country, $lang, $keyword, $sortby, $page]));
        $cacheKey = "portiva.intelligence.news.v2.{$cacheHash}";

        return $this->cache->rememberWithStaleFallback(
            $cacheKey,
            $ttl,
            $forceRefresh,
            fn (): array => $this->fetchFromGNews($apiKey, $provider, $category, $country, $lang, $keyword, $sortby, $page)
        );
    }

    /**
     * Resolve the GNews API key from Laravel configuration (services.gnews.key with portiva.news.api_key fallback).
     */
    protected function resolveApiKey(): string
    {
        $fromServices = trim((string) config('services.gnews.key', ''));
        if ($fromServices !== '') {
            return $fromServices;
        }

        return trim((string) config('portiva.news.api_key', ''));
    }

    protected function resolveBaseUrl(): string
    {
        $url = trim((string) (config('services.gnews.base_url') ?: config('portiva.news.base_url', 'https://gnews.io/api/v4')));

        return rtrim($url !== '' ? $url : 'https://gnews.io/api/v4', '/');
    }

    protected function resolveTimeout(): int
    {
        return max(1, (int) (config('services.gnews.timeout') ?: config('portiva.news.timeout', 6)));
    }

    protected function resolveCacheTtlMinutes(): int
    {
        return max(1, (int) (config('services.gnews.cache_ttl_minutes') ?: config('portiva.news.cache_ttl_minutes', 45)));
    }

    /**
     * @return array<string, mixed>
     */
    protected function fetchFromGNews(
        string $apiKey,
        string $provider,
        string $category,
        string $country,
        string $lang,
        string $keyword,
        string $sortby,
        int $page
    ): array {
        $baseUrl = $this->resolveBaseUrl();
        $timeout = $this->resolveTimeout();
        $filters = compact('category', 'country', 'lang', 'keyword', 'sortby', 'page');

        $useSearch = $keyword !== '' || $category === 'economy';
        $endpoint = $useSearch ? 'search' : 'top-headlines';

        $params = [
            'max' => self::MAX_PER_PAGE,
            'page' => $page,
        ];

        if ($lang !== '') {
            $params['lang'] = $lang;
        }
        if ($country !== '') {
            $params['country'] = $country;
        }

        if ($useSearch) {
            $params['q'] = $keyword !== '' ? $keyword : 'economy OR trade OR inflation OR shipping';
            $params['sortby'] = $sortby;
        } else {
            $params['category'] = $category;
        }

        try {
            // Pass API key via X-Api-Key header so the secret never appears in URLs or logs.
            $response = $this->cache->httpClient($timeout)
                ->withHeaders(['X-Api-Key' => $apiKey])
                ->get("{$baseUrl}/{$endpoint}", $params);

            if (! $response->successful()) {
                $status = $response->status();
                $providerErrors = $this->extractProviderErrors($response->json(), $apiKey);

                Log::warning('GNews API HTTP error', [
                    'status' => $status,
                    'endpoint' => $endpoint,
                    'category' => $category,
                    'page' => $page,
                    'provider_errors' => $providerErrors,
                ]);

                [$errorCode, $message] = $this->resolveHttpError($status, $providerErrors);

                return $this->unavailable($provider, $filters, $endpoint, $message, $errorCode);
            }

            $payload = $response->json();
            if (! is_array($payload) || ! isset($payload['articles']) || ! is_array($payload['articles'])) {
                Log::warning('GNews API incomplete payload', [
                    'endpoint' => $endpoint,
                    'category' => $category,
                    'page' => $page,
                ]);

                return $this->unavailable(
                    $provider,
                    $filters,
                    $endpoint,
                    'News provider returned an unexpected or incomplete response payload.',
                    'invalid_payload'
                );
            }

            $articles = [];
            foreach ($payload['articles'] as $item) {
                if (! is_array($item)) {
                    continue;
                }

                $title = trim((string) ($item['title'] ?? ''));
                $articleUrl = $this->sanitizeUrl(is_string($item['url'] ?? null) ? $item['url'] : null);

                if ($title === '' || $articleUrl === null) {
                    continue;
                }

                $source = is_array($item['source'] ?? null) ? $item['source'] : [];
                $sourceName = trim((string) ($source['name'] ?? ''));
                $sourceUrl = $this->sanitizeUrl(is_string($source['url'] ?? null) ? $source['url'] : null);
                $sourceCountry = isset($source['country']) && trim((string) $source['country']) !== ''
                    ? strtoupper(trim((string) $source['country']))
                    : ($country !== '' ? strtoupper($country) : null);

                $description = isset($item['description']) && is_string($item['description'])
                    ? trim($item['description'])
                    : '';

                $imageUrl = $this->sanitizeUrl(is_string($item['image'] ?? null) ? $item['image'] : null);
                $publishedAt = isset($item['publishedAt']) && is_string($item['publishedAt']) && trim($item['publishedAt']) !== ''
                    ? trim($item['publishedAt'])
                    : null;

                $articles[] = [
                    'id' => ! empty($item['id']) ? (string) $item['id'] : md5($articleUrl),
                    'title' => $title,
                    'description' => $description !== '' ? $description : null,
                    'url' => $articleUrl,
                    'image' => $imageUrl,
                    'has_image' => $imageUrl !== null,
                    'published_at' => $publishedAt,
                    'lang' => isset($item['lang']) && trim((string) $item['lang']) !== ''
                        ? strtolower(trim((string) $item['lang']))
                        : ($lang !== '' ? $lang : null),
                    'category' => self::CATEGORIES[$category] ?? ucfirst($category),
                    'category_slug' => $category,
                    'source_name' => $sourceName !== '' ? $sourceName : 'External Publisher',
                    'source_url' => $sourceUrl,
                    'source_country' => $sourceCountry,
                ];
            }

            $totalArticles = (int) ($payload['totalArticles'] ?? count($articles));
            $hasArticles = count($articles) > 0;
            $hasMore = $hasArticles
                && ($page * self::MAX_PER_PAGE) < $totalArticles
                && $page < self::MAX_PAGE;

            return [
                'success' => true,
                'cacheable' => $hasArticles,
                'configured' => true,
                'available' => true,
                'articles' => $articles,
                'total_articles' => $totalArticles,
                'page' => $page,
                'per_page' => self::MAX_PER_PAGE,
                'has_more' => $hasMore,
                'filters' => $filters,
                'endpoint_used' => $endpoint,
                'is_stale' => false,
                'freshness' => 'delayed_tier',
                'provider' => $provider,
                'delay_notice' => $this->delayNotice(),
                'copyright_notice' => $this->copyrightNotice(),
                'error_code' => null,
                'error' => null,
            ];
        } catch (ConnectionException $e) {
            Log::warning('GNews API timeout', [
                'endpoint' => $endpoint,
                'category' => $category,
                'page' => $page,
                'message' => $this->sanitizeForLog($e->getMessage(), $apiKey),
            ]);

            return $this->unavailable(
                $provider,
                $filters,
                $endpoint,
                'News service timed out or could not be reached. Please try again shortly.',
                'timeout'
            );
        } catch (Throwable $e) {
            Log::warning('GNews API unexpected error', [
                'endpoint' => $endpoint,
                'category' => $category,
                'page' => $page,
                'message' => $this->sanitizeForLog($e->getMessage(), $apiKey),
            ]);

            return $this->unavailable(
                $provider,
                $filters,
                $endpoint,
                'News service is temporarily unavailable due to an unexpected error.',
                'unexpected'
            );
        }
    }

    /**
     * Validate and normalize an external HTTP/HTTPS URL.
     */
    public function sanitizeUrl(?string $url): ?string
    {
        if ($url === null) {
            return null;
        }

        $trimmed = trim($url);
        if ($trimmed === '' || ! filter_var($trimmed, FILTER_VALIDATE_URL)) {
            return null;
        }

        $parts = parse_url($trimmed);
        $scheme = strtolower((string) ($parts['scheme'] ?? ''));
        $host = (string) ($parts['host'] ?? '');

        if (! in_array($scheme, ['http', 'https'], true) || $host === '') {
            return null;
        }

        return $trimmed;
    }

    /**
     * Extract sanitized error strings from GNews error payloads.
     *
     * @param  mixed  $json
     * @return array<int, string>
     */
    protected function extractProviderErrors(mixed $json, string $apiKey): array
    {
        if (! is_array($json) || ! isset($json['errors'])) {
            return [];
        }

        $errors = [];
        $rawErrors = is_array($json['errors']) ? $json['errors'] : [$json['errors']];

        foreach ($rawErrors as $item) {
            if (is_string($item) && trim($item) !== '') {
                $errors[] = $this->sanitizeForLog(trim($item), $apiKey);
            }
        }

        return array_slice($errors, 0, 3);
    }

    /**
     * Map HTTP status and provider errors to clear user-facing error details.
     *
     * @param  array<int, string>  $providerErrors
     * @return array{0: string, 1: string}
     */
    protected function resolveHttpError(int $status, array $providerErrors): array
    {
        $joined = strtolower(implode(' ', $providerErrors));

        if ($status === 400) {
            return [
                'bad_request',
                'News query or filter parameters were rejected by GNews. Try simplifying your search keywords.',
            ];
        }

        if ($status === 401) {
            return [
                'unauthorized',
                'GNews API authentication failed. Please verify that your GNEWS_API_KEY is valid.',
            ];
        }

        if ($status === 403) {
            if (str_contains($joined, 'limit') || str_contains($joined, 'quota') || str_contains($joined, 'request')) {
                return [
                    'rate_limited',
                    'GNews daily request quota (100 requests/day on free plan) has been reached. Quota resets at 00:00 UTC.',
                ];
            }

            if (str_contains($joined, 'activate') || str_contains($joined, 'verify') || str_contains($joined, 'email')) {
                return [
                    'forbidden',
                    'GNews account activation is required before this API key can fetch articles.',
                ];
            }

            return [
                'forbidden',
                'GNews API access was denied (HTTP 403). Verify your API key status and plan quota.',
            ];
        }

        if ($status === 429) {
            return [
                'rate_limited',
                'GNews rate limit reached (1 request/second or 100/day on free tier). Please wait a moment and try again.',
            ];
        }

        if ($status >= 500) {
            return [
                'server_error',
                "GNews upstream service encountered a server error (HTTP {$status}). Please try again later.",
            ];
        }

        return [
            'http_error',
            "News service returned HTTP {$status}.",
        ];
    }

    /**
     * Strip API keys and token query parameters before logging.
     */
    protected function sanitizeForLog(string $message, string $apiKey): string
    {
        if ($apiKey !== '') {
            $message = str_replace($apiKey, '[REDACTED]', $message);
        }

        return preg_replace('/(apikey|api_key|token)=[^&\s]+/i', '$1=[REDACTED]', $message) ?? $message;
    }

    /**
     * @param  array<string, mixed>  $filters
     * @return array<string, mixed>
     */
    protected function unavailable(
        string $provider,
        array $filters,
        string $endpoint,
        string $error,
        string $errorCode = 'unavailable'
    ): array {
        return [
            'success' => false,
            'configured' => true,
            'available' => false,
            'articles' => [],
            'total_articles' => 0,
            'page' => (int) ($filters['page'] ?? 1),
            'per_page' => self::MAX_PER_PAGE,
            'has_more' => false,
            'filters' => $filters,
            'endpoint_used' => $endpoint,
            'is_stale' => false,
            'freshness' => 'unavailable',
            'from_cache' => false,
            'using_stale_cache' => false,
            'fetched_at' => null,
            'last_updated_at' => null,
            'provider' => $provider,
            'delay_notice' => $this->delayNotice(),
            'copyright_notice' => $this->copyrightNotice(),
            'error_code' => $errorCode,
            'error' => $error,
        ];
    }

    public function delayNotice(): string
    {
        return (string) config('portiva.news.delay_notice', 'GNews free plan has a 100 requests/day limit and up to 12-hour publication delay.');
    }

    public function copyrightNotice(): string
    {
        return 'Headlines and summaries remain the property of their respective publishers. Open the original article to read in full.';
    }
}
