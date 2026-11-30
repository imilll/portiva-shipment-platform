<?php

return [
    'roles' => [
        'admin' => 'Administrator',
        'operator' => 'Logistics Operator',
        'customer' => 'Customer',
    ],

    'statuses' => [
        'CREATED',
        'BOOKED',
        'PICKED_UP',
        'IN_TRANSIT',
        'DELIVERED',
    ],

    'status_transitions' => [
        'CREATED' => ['BOOKED'],
        'BOOKED' => ['PICKED_UP'],
        'PICKED_UP' => ['IN_TRANSIT'],
        'IN_TRANSIT' => ['DELIVERED'],
        'DELIVERED' => [],
    ],

    'exception_types' => [
        'CUSTOMS_HOLD',
        'WEATHER_DELAY',
        'PORT_CONGESTION',
        'DAMAGED',
        'MISROUTED',
        'DOCUMENTATION_ISSUE',
    ],

    'exception_statuses' => [
        'OPEN',
        'INVESTIGATING',
        'RESOLVED',
    ],

    'exception_severities' => [
        'LOW',
        'MEDIUM',
        'HIGH',
        'CRITICAL',
    ],

    'default_delay_thresholds' => [
        'grace_minutes' => 0,
        'low_max_hours' => 6.0,
        'medium_max_hours' => 24.0,
    ],

    'geocoding' => [
        'provider' => env('GEOCODING_PROVIDER', 'nominatim'),
        'base_url' => env('GEOCODING_BASE_URL', 'https://nominatim.openstreetmap.org'),
        'user_agent' => env('GEOCODING_USER_AGENT', 'PORTIVA-Shipment-Platform/1.0'),
        'api_key' => env('GEOCODING_API_KEY'),
        'timeout' => (int) env('EXTERNAL_API_TIMEOUT', 6),
    ],

    'weather' => [
        'provider' => env('WEATHER_PROVIDER', 'open_meteo'),
        'base_url' => env('WEATHER_BASE_URL', 'https://api.open-meteo.com/v1'),
        'geocoding_base_url' => env('OPEN_METEO_GEOCODING_BASE_URL', 'https://geocoding-api.open-meteo.com/v1'),
        'api_key' => env('WEATHER_API_KEY'),
        'timeout' => (int) env('EXTERNAL_API_TIMEOUT', 6),
        'cache_ttl_minutes' => (int) env('WEATHER_CACHE_TTL_MINUTES', 20),
    ],

    'currency' => [
        'provider' => 'exchangerate.dev',
        'base_url' => env('EXCHANGERATE_BASE_URL', 'https://api.exchangerate.dev/v1'),
        'api_key' => env('EXCHANGERATE_API_KEY'),
        'timeout' => (int) env('EXTERNAL_API_TIMEOUT', 6),
        'cache_ttl_minutes' => (int) env('EXCHANGERATE_CACHE_TTL_MINUTES', 20),
        'default_base' => 'USD',
        'popular_codes' => ['USD', 'EUR', 'GBP', 'IDR', 'SGD', 'MYR', 'JPY', 'CNY', 'AUD', 'AED', 'SAR', 'KRW'],
    ],

    'news' => [
        'provider' => 'gnews',
        'base_url' => env('GNEWS_BASE_URL', 'https://gnews.io/api/v4'),
        'api_key' => env('GNEWS_API_KEY'),
        'timeout' => (int) env('EXTERNAL_API_TIMEOUT', 6),
        'cache_ttl_minutes' => (int) env('GNEWS_CACHE_TTL_MINUTES', 45),
        'daily_quota' => 100,
        'delay_notice' => 'GNews free plan has a 100 requests/day limit and up to 12-hour publication delay.',
    ],

    'intelligence' => [
        'retry_attempts' => 2,
        'retry_delay_ms' => 150,
        'stale_retention_hours' => 24,
        'popular_cities' => [
            ['name' => 'Singapore', 'country' => 'Singapore', 'latitude' => 1.2897, 'longitude' => 103.8501, 'timezone' => 'Asia/Singapore'],
            ['name' => 'Jakarta', 'country' => 'Indonesia', 'latitude' => -6.2146, 'longitude' => 106.8451, 'timezone' => 'Asia/Jakarta'],
            ['name' => 'Rotterdam', 'country' => 'Netherlands', 'latitude' => 51.9225, 'longitude' => 4.4792, 'timezone' => 'Europe/Amsterdam'],
            ['name' => 'Shanghai', 'country' => 'China', 'latitude' => 31.2222, 'longitude' => 121.4581, 'timezone' => 'Asia/Shanghai'],
            ['name' => 'Tokyo', 'country' => 'Japan', 'latitude' => 35.6895, 'longitude' => 139.6917, 'timezone' => 'Asia/Tokyo'],
            ['name' => 'Dubai', 'country' => 'United Arab Emirates', 'latitude' => 25.2769, 'longitude' => 55.2962, 'timezone' => 'Asia/Dubai'],
            ['name' => 'London', 'country' => 'United Kingdom', 'latitude' => 51.5085, 'longitude' => -0.1257, 'timezone' => 'Europe/London'],
            ['name' => 'New York', 'country' => 'United States', 'latitude' => 40.7143, 'longitude' => -74.0060, 'timezone' => 'America/New_York'],
            ['name' => 'Los Angeles', 'country' => 'United States', 'latitude' => 34.0522, 'longitude' => -118.2437, 'timezone' => 'America/Los_Angeles'],
            ['name' => 'Sydney', 'country' => 'Australia', 'latitude' => -33.8678, 'longitude' => 151.2073, 'timezone' => 'Australia/Sydney'],
            ['name' => 'Hamburg', 'country' => 'Germany', 'latitude' => 53.5507, 'longitude' => 9.9930, 'timezone' => 'Europe/Berlin'],
            ['name' => 'Busan', 'country' => 'South Korea', 'latitude' => 35.1028, 'longitude' => 129.0403, 'timezone' => 'Asia/Seoul'],
        ],
    ],

    'map' => [
        'tile_url' => env('MAP_TILE_URL', 'https://tile.openstreetmap.org/{z}/{x}/{y}.png'),
        'attribution' => '&copy; <a href="https://www.openstreetmap.org/copyright" target="_blank" rel="noopener noreferrer">OpenStreetMap</a> contributors',
    ],
];
