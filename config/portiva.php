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
        'api_key' => env('WEATHER_API_KEY'),
        'timeout' => (int) env('EXTERNAL_API_TIMEOUT', 6),
    ],

    'map' => [
        'tile_url' => env('MAP_TILE_URL', 'https://tile.openstreetmap.org/{z}/{x}/{y}.png'),
        'attribution' => '&copy; <a href="https://www.openstreetmap.org/copyright" target="_blank" rel="noopener noreferrer">OpenStreetMap</a> contributors',
    ],
];
