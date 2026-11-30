<?php

namespace App\Services\Support;

use Carbon\Carbon;
use Illuminate\Http\Client\ConnectionException;
use Illuminate\Http\Client\PendingRequest;
use Illuminate\Http\Client\RequestException;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\Http;
use Throwable;

class ExternalApiCache
{
    /**
     * Build a pre-configured Laravel HTTP client with timeout and safe retry behavior.
     */
    public function httpClient(int $timeout = 6): PendingRequest
    {
        $attempts = max(1, (int) config('portiva.intelligence.retry_attempts', 2));
        $delayMs = max(0, (int) config('portiva.intelligence.retry_delay_ms', 150));

        return Http::timeout($timeout)
            ->acceptJson()
            ->retry(
                $attempts,
                $delayMs,
                fn (Throwable $e): bool => $e instanceof ConnectionException
                    || ($e instanceof RequestException && $e->response?->serverError()),
                throw: false
            );
    }

    /**
     * Cache successful provider responses with stale-while-error fallback.
     *
     * @param  callable(): array<string, mixed>  $fetcher
     * @return array<string, mixed>
     */
    public function rememberWithStaleFallback(
        string $cacheKey,
        int $ttlMinutes,
        bool $forceRefresh,
        callable $fetcher
    ): array {
        $envelope = Cache::get($cacheKey);
        $hasValidEnvelope = is_array($envelope)
            && isset($envelope['payload'], $envelope['expires_at'], $envelope['fetched_at'])
            && is_array($envelope['payload']);

        if (! $forceRefresh && $hasValidEnvelope && now()->lt(Carbon::parse($envelope['expires_at']))) {
            return array_merge($envelope['payload'], [
                'from_cache' => true,
                'using_stale_cache' => false,
                'last_updated_at' => $envelope['payload']['last_updated_at'] ?? $envelope['fetched_at'],
                'fetched_at' => $envelope['fetched_at'],
            ]);
        }

        $result = $fetcher();

        if (($result['success'] ?? false) === true) {
            $fetchedAt = now()->toIso8601String();
            $retentionHours = max(1, (int) config('portiva.intelligence.stale_retention_hours', 24));
            $shouldCache = ($result['cacheable'] ?? true) === true;

            $normalized = array_merge($result, [
                'from_cache' => false,
                'using_stale_cache' => false,
                'fetched_at' => $fetchedAt,
                'last_updated_at' => $result['last_updated_at'] ?? $fetchedAt,
            ]);
            unset($normalized['cacheable']);

            if ($shouldCache) {
                Cache::put($cacheKey, [
                    'payload' => $normalized,
                    'fetched_at' => $fetchedAt,
                    'expires_at' => now()->addMinutes(max(1, $ttlMinutes))->toIso8601String(),
                ], now()->addHours($retentionHours));
            }

            return $normalized;
        }

        if ($hasValidEnvelope) {
            return array_merge($envelope['payload'], [
                'success' => true,
                'available' => true,
                'from_cache' => true,
                'using_stale_cache' => true,
                'is_stale' => true,
                'freshness' => 'stale',
                'fetched_at' => $envelope['fetched_at'],
                'last_updated_at' => $envelope['payload']['last_updated_at'] ?? $envelope['fetched_at'],
                'stale_reason' => $result['error'] ?? 'Live provider temporarily unreachable; displaying last cached snapshot.',
                'error' => $result['error'] ?? null,
            ]);
        }

        return $result;
    }
}
