@extends('layouts.app')

@section('title', 'Global Weather')
@section('page-title', 'Global Weather')
@section('page-subtitle', 'Worldwide port & city weather models, hourly trajectory, and 7-day forecast')

@section('content')
<div id="global-intelligence-app"
     data-intel-module="weather"
     data-weather-locations-url="{{ route('intelligence.weather.locations') }}"
     data-weather-url="{{ route('intelligence.weather') }}">

    <!-- PORTIVA Inline Notification Toast -->
    <div id="intelligence-toast" class="hidden" role="status" aria-live="polite"></div>

    <!-- Top Action Strip -->
    <div class="mb-6 flex flex-wrap items-center justify-between gap-3 rounded-xl border border-slate-200 bg-[#10243A] px-5 py-4 text-white shadow-xs">
        <div>
            <div class="flex items-center gap-2">
                <span class="inline-flex h-2 w-2 rounded-full bg-[#22B8B5]"></span>
                <p class="text-xs font-semibold uppercase tracking-wider text-[#22B8B5]">Global Weather Intelligence</p>
            </div>
            <p class="mt-1 text-xs text-slate-300">
                Real-time numerical weather model forecasts for international maritime hubs, airports, and logistics corridors.
            </p>
        </div>
        <button id="weather-refresh-btn" type="button"
                class="inline-flex items-center gap-2 rounded-lg border border-white/15 bg-white/10 px-3.5 py-2 text-xs font-semibold text-white transition hover:bg-white/20 disabled:opacity-50">
            <svg class="h-3.5 w-3.5" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M4 4v5h.582m15.356 2A8.001 8.001 0 004.582 9m0 0H9m11 11v-5h-.581m0 0a8.003 8.003 0 01-15.357-2m15.357 2H15"/>
            </svg>
            Refresh Forecast
        </button>
    </div>

    <section class="space-y-6">
        <!-- City Search & Popular Hubs -->
        <div class="space-y-4 rounded-xl border border-slate-200 bg-white p-5 shadow-xs">
            <div class="flex flex-wrap items-center justify-between gap-3">
                <div>
                    <h2 class="text-sm font-bold text-[#10243A]">Worldwide City &amp; Port Weather Intelligence</h2>
                    <p class="text-xs text-[#718096]">Search any city manually via Open-Meteo Geocoding or select a major global logistics hub</p>
                </div>
            </div>

            <form id="weather-search-form" class="relative max-w-xl">
                <div class="flex gap-2">
                    <input id="weather-city-search" type="search" autocomplete="off"
                           placeholder="Search city or country (e.g. Rotterdam, Surabaya, Tokyo, Dubai)..."
                           class="flex-1 rounded-lg border border-slate-200 bg-[#F3F7FA] px-3.5 py-2.5 text-xs text-[#10243A] placeholder-[#718096] focus:border-[#22B8B5] focus:bg-white focus:outline-none">
                    <button type="submit" class="rounded-lg bg-[#10243A] px-4 py-2 text-xs font-semibold text-white transition hover:bg-[#172F4A]">
                        Search City
                    </button>
                </div>
                <div id="weather-city-results"
                     class="absolute left-0 right-0 top-full z-30 mt-1 hidden max-h-72 overflow-y-auto rounded-xl border border-slate-200 bg-white shadow-lg"></div>
            </form>

            <div>
                <p class="mb-2 text-[11px] font-semibold uppercase tracking-wider text-[#718096]">Popular Hub Cities</p>
                <div class="flex flex-wrap gap-2">
                    @foreach($initialState['weather']['popular_cities'] as $hub)
                        <button type="button"
                                data-popular-city
                                data-city="{{ $hub['name'] }}"
                                data-country="{{ $hub['country'] }}"
                                data-lat="{{ $hub['latitude'] }}"
                                data-lon="{{ $hub['longitude'] }}"
                                class="rounded-lg border border-slate-200 bg-[#F3F7FA] px-3 py-1.5 text-xs font-medium text-[#10243A] transition hover:border-[#22B8B5] hover:bg-[#E8F9F8]">
                            {{ $hub['name'] }}
                        </button>
                    @endforeach
                </div>
            </div>
        </div>

        <!-- Current Conditions + Hourly Chart -->
        <div class="grid gap-6 lg:grid-cols-12">
            <div id="weather-current-card" class="rounded-xl border border-slate-200 bg-white p-5 shadow-xs lg:col-span-6"></div>

            <div class="rounded-xl border border-slate-200 bg-white p-5 shadow-xs lg:col-span-6">
                <div class="mb-3">
                    <h3 class="text-sm font-bold text-[#10243A]">Next 16-Hour Model Trajectory</h3>
                    <p class="text-xs text-[#718096]">Temperature (&deg;C) and precipitation probability (%) in local city time</p>
                </div>
                <div class="h-60">
                    <canvas id="weatherHourlyChart"></canvas>
                </div>
            </div>
        </div>

        <!-- Hourly Strip -->
        <div class="rounded-xl border border-slate-200 bg-white p-5 shadow-xs">
            <h3 class="mb-3 text-sm font-bold text-[#10243A]">Hourly Forecast (Next 12 Hours)</h3>
            <div id="weather-hourly-strip" class="flex gap-3 overflow-x-auto pb-2"></div>
        </div>

        <!-- 7-Day Forecast -->
        <div class="rounded-xl border border-slate-200 bg-white p-5 shadow-xs">
            <h3 class="mb-3 text-sm font-bold text-[#10243A]">7-Day Extended Forecast</h3>
            <div id="weather-daily-list" class="space-y-2"></div>
        </div>

        <!-- Open-Meteo Model Notice & Required Attribution -->
        <div class="flex flex-wrap items-center justify-between gap-2 rounded-xl border border-slate-200 bg-white px-4 py-3 text-xs text-[#718096]">
            <span>
                Weather values are derived from numerical weather prediction models for the selected coordinates, not direct physical sensor measurements at every location.
            </span>
            <a href="https://open-meteo.com/" target="_blank" rel="noopener noreferrer" class="font-semibold text-[#10243A] hover:text-[#22B8B5]">
                Weather data by Open-Meteo.com
            </a>
        </div>
    </section>
</div>

<script id="intelligence-initial-state" type="application/json">@json($initialState)</script>
@endsection
