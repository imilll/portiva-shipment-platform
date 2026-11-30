@extends('layouts.app')

@section('title', 'Global News')
@section('page-title', 'Global News')
@section('page-subtitle', 'International headlines, trade intelligence, and global market news powered by GNews')

@section('content')
<div id="global-intelligence-app"
     data-intel-module="news"
     data-news-url="{{ route('intelligence.news') }}"
     data-news-placeholder-url="{{ asset('images/news-placeholder.svg') }}">

    <!-- PORTIVA Inline Notification Toast -->
    <div id="intelligence-toast" class="hidden" role="status" aria-live="polite"></div>

    <!-- Top Action Strip -->
    <div class="mb-5 flex flex-wrap items-center justify-between gap-3 rounded-xl border border-slate-200 bg-[#10243A] px-5 py-4 text-white shadow-xs">
        <div>
            <div class="flex items-center gap-2">
                <span class="inline-flex h-2 w-2 rounded-full bg-[#22B8B5]"></span>
                <p class="text-xs font-semibold uppercase tracking-wider text-[#22B8B5]">Global News Intelligence</p>
            </div>
            <p class="mt-1 text-xs text-slate-300">
                International headlines across world affairs, business, technology, economy, science, and sports. Cached server-side to protect API quota.
            </p>
        </div>
        <button id="news-refresh-btn" type="button"
                class="inline-flex items-center gap-2 rounded-lg border border-white/15 bg-white/10 px-3.5 py-2 text-xs font-semibold text-white transition hover:bg-white/20 disabled:opacity-50">
            <svg class="h-3.5 w-3.5" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M4 4v5h.582m15.356 2A8.001 8.001 0 004.582 9m0 0H9m11 11v-5h-.581m0 0a8.003 8.003 0 01-15.357-2m15.357 2H15"/>
            </svg>
            Refresh News
        </button>
    </div>

    <section class="space-y-5">
        <!-- Free Tier & Copyright Transparency Banner -->
        <div class="flex flex-wrap items-center justify-between gap-3 rounded-xl border border-sky-200 bg-sky-50/70 px-4 py-3 text-xs text-sky-900">
            <div class="space-y-0.5">
                <p>
                    <strong class="font-semibold">GNews Provider Notice:</strong>
                    Free plan carries a <strong>100 requests/day quota</strong> (1 request/second) and up to a <strong>12-hour publication delay</strong> (not real-time).
                </p>
                <p class="text-[11px] text-sky-800/90">
                    Headlines, thumbnails, and summaries remain the property of their respective publishers. Click any card to read the original article.
                </p>
            </div>
        </div>

        <!-- Category Pills & Filter Controls -->
        <div class="space-y-4 rounded-xl border border-slate-200 bg-white p-5 shadow-xs">
            <div class="flex flex-wrap items-center gap-2" role="group" aria-label="News Categories">
                @foreach($initialState['news']['categories'] as $slug => $label)
                    <button type="button" data-news-category="{{ $slug }}"
                            class="rounded-lg border border-slate-200 bg-white px-3 py-1.5 text-xs font-semibold text-[#172F4A]">
                        {{ $label }}
                    </button>
                @endforeach
            </div>

            <form id="news-filter-form" class="grid gap-3 md:grid-cols-12">
                <div class="md:col-span-5">
                    <label for="news-search-input" class="sr-only">Search keyword</label>
                    <div class="relative">
                        <input id="news-search-input" type="search" value="{{ $initialState['news']['data']['filters']['keyword'] ?? '' }}"
                               placeholder="Search global news (e.g. maritime, port, inflation, tariff)..."
                               class="w-full rounded-lg border border-slate-200 bg-[#F3F7FA] py-2 pl-9 pr-3.5 text-xs text-[#10243A] placeholder-[#718096] focus:border-[#22B8B5] focus:bg-white focus:outline-none">
                        <svg class="pointer-events-none absolute left-3 top-2.5 h-3.5 w-3.5 text-[#718096]" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                            <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M21 21l-6-6m2-5a7 7 0 11-14 0 7 7 0 0114 0z"/>
                        </svg>
                    </div>
                </div>

                <div class="md:col-span-2">
                    <select id="news-country-select" aria-label="Country Filter"
                            class="w-full rounded-lg border border-slate-200 bg-white px-3 py-2 text-xs text-[#10243A] focus:border-[#22B8B5] focus:outline-none">
                        @foreach($initialState['news']['countries'] as $code => $countryName)
                            <option value="{{ $code }}" @selected(($initialState['news']['data']['filters']['country'] ?? '') === $code)>{{ $countryName }}</option>
                        @endforeach
                    </select>
                </div>

                <div class="md:col-span-2">
                    <select id="news-lang-select" aria-label="Language Filter"
                            class="w-full rounded-lg border border-slate-200 bg-white px-3 py-2 text-xs text-[#10243A] focus:border-[#22B8B5] focus:outline-none">
                        @foreach($initialState['news']['languages'] as $code => $langName)
                            <option value="{{ $code }}" @selected(($initialState['news']['data']['filters']['lang'] ?? 'en') === $code)>{{ $langName }}</option>
                        @endforeach
                    </select>
                </div>

                <div class="md:col-span-1">
                    <select id="news-sort-select" aria-label="Sort Order"
                            class="w-full rounded-lg border border-slate-200 bg-white px-2.5 py-2 text-xs text-[#10243A] focus:border-[#22B8B5] focus:outline-none">
                        <option value="publishedAt" @selected(($initialState['news']['data']['filters']['sortby'] ?? 'publishedAt') === 'publishedAt')>Latest</option>
                        <option value="relevance" @selected(($initialState['news']['data']['filters']['sortby'] ?? 'publishedAt') === 'relevance')>Relevant</option>
                    </select>
                </div>

                <div class="flex gap-2 md:col-span-2">
                    <button type="submit" class="flex-1 rounded-lg bg-[#10243A] px-3 py-2 text-xs font-semibold text-white transition hover:bg-[#172F4A]">
                        Search
                    </button>
                    <button id="news-reset-btn" type="button" class="rounded-lg border border-slate-200 px-3 py-2 text-xs font-semibold text-[#718096] transition hover:bg-slate-50 hover:text-[#10243A]">
                        Reset
                    </button>
                </div>
            </form>

            <div id="news-meta-strip" class="border-t border-slate-100 pt-3"></div>
        </div>

        <!-- News Cards Grid -->
        <div id="news-articles-grid" class="grid gap-5 sm:grid-cols-2 xl:grid-cols-3"></div>

        <!-- Pagination / Load More Bar -->
        <div id="news-pagination-bar" class="hidden flex-col items-center justify-center gap-2 pt-2"></div>
    </section>
</div>

<script id="intelligence-initial-state" type="application/json">@json($initialState)</script>
@endsection
