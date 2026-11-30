@extends('layouts.app')

@section('title', 'Currency')
@section('page-title', 'Currency')
@section('page-subtitle', 'Indicative international exchange rates and cross-border freight FX converter')

@section('content')
<div id="global-intelligence-app"
     data-intel-module="currency"
     data-currency-url="{{ route('intelligence.currency') }}"
     data-convert-url="{{ route('intelligence.currency.convert') }}">

    <!-- PORTIVA Inline Notification Toast -->
    <div id="intelligence-toast" class="hidden" role="status" aria-live="polite"></div>

    <!-- Top Action Strip -->
    <div class="mb-6 flex flex-wrap items-center justify-between gap-3 rounded-xl border border-slate-200 bg-[#10243A] px-5 py-4 text-white shadow-xs">
        <div>
            <div class="flex items-center gap-2">
                <span class="inline-flex h-2 w-2 rounded-full bg-[#22B8B5]"></span>
                <p class="text-xs font-semibold uppercase tracking-wider text-[#22B8B5]">Global FX Intelligence</p>
            </div>
            <p class="mt-1 text-xs text-slate-300">
                Backend-cached indicative exchange rates for cross-border shipment planning and landed-cost estimation.
            </p>
        </div>
        <button id="currency-refresh-btn" type="button"
                class="inline-flex items-center gap-2 rounded-lg border border-white/15 bg-white/10 px-3.5 py-2 text-xs font-semibold text-white transition hover:bg-white/20 disabled:opacity-50">
            <svg class="h-3.5 w-3.5" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M4 4v5h.582m15.356 2A8.001 8.001 0 004.582 9m0 0H9m11 11v-5h-.581m0 0a8.003 8.003 0 01-15.357-2m15.357 2H15"/>
            </svg>
            Refresh Rates
        </button>
    </div>

    <section class="space-y-6">
        <div class="grid gap-6 lg:grid-cols-12">
            <!-- Interactive Currency Converter -->
            <div class="rounded-xl border border-slate-200 bg-white p-5 shadow-xs lg:col-span-5">
                <div class="flex items-center justify-between gap-2">
                    <div>
                        <h2 class="text-sm font-bold text-[#10243A]">Interactive FX Converter</h2>
                        <p class="text-xs text-[#718096]">Indicative cross-border trade conversion</p>
                    </div>
                </div>

                <div class="mt-4 space-y-4">
                    <div>
                        <label for="currency-amount" class="block text-[11px] font-semibold uppercase tracking-wider text-[#718096]">Amount</label>
                        <input id="currency-amount" type="number" min="0" step="any" value="{{ $initialState['currency']['amount'] }}"
                               class="mt-1.5 w-full rounded-lg border border-slate-200 bg-[#F3F7FA] px-3.5 py-2.5 font-mono text-sm font-bold text-[#10243A] focus:border-[#22B8B5] focus:bg-white focus:outline-none">
                        <div class="mt-2 flex flex-wrap gap-1.5">
                            @foreach([100, 1000, 10000, 50000] as $preset)
                                <button type="button" data-preset-amount="{{ $preset }}"
                                        class="rounded-md border border-slate-200 bg-slate-50 px-2.5 py-1 font-mono text-[11px] font-semibold text-[#172F4A] hover:border-[#22B8B5]">
                                    {{ number_format($preset) }}
                                </button>
                            @endforeach
                        </div>
                    </div>

                    <div class="grid grid-cols-1 gap-3 sm:grid-cols-11 sm:items-end">
                        <div class="sm:col-span-5">
                            <label for="currency-from" class="block text-[11px] font-semibold uppercase tracking-wider text-[#718096]">From Currency</label>
                            <select id="currency-from"
                                    class="mt-1.5 w-full rounded-lg border border-slate-200 bg-white px-3 py-2 text-xs font-semibold text-[#10243A] focus:border-[#22B8B5] focus:outline-none">
                                <option value="{{ $initialState['currency']['base'] }}">{{ $initialState['currency']['base'] }}</option>
                            </select>
                        </div>

                        <div class="flex justify-center sm:col-span-1">
                            <button id="currency-swap-btn" type="button" title="Swap currencies"
                                    class="flex h-9 w-9 items-center justify-center rounded-lg border border-slate-200 bg-[#F3F7FA] text-sm font-bold text-[#10243A] transition hover:border-[#22B8B5] hover:text-[#117A78]">
                                &#8644;
                            </button>
                        </div>

                        <div class="sm:col-span-5">
                            <label for="currency-to" class="block text-[11px] font-semibold uppercase tracking-wider text-[#718096]">To Currency</label>
                            <select id="currency-to"
                                    class="mt-1.5 w-full rounded-lg border border-slate-200 bg-white px-3 py-2 text-xs font-semibold text-[#10243A] focus:border-[#22B8B5] focus:outline-none">
                                <option value="{{ $initialState['currency']['to'] }}">{{ $initialState['currency']['to'] }}</option>
                            </select>
                        </div>
                    </div>

                    <div id="currency-conversion-result" class="rounded-xl bg-[#10243A] p-4 text-white"></div>

                    <div class="rounded-lg border border-amber-200 bg-amber-50/70 px-3.5 py-2.5 text-[11px] text-amber-900">
                        <strong>Disclaimer:</strong> Rates provided by <a href="https://exchangerate.dev/" target="_blank" rel="noopener noreferrer" class="underline">exchangerate.dev</a> are <strong>indicative exchange rates only</strong>, not bank transaction or settlement quotes.
                    </div>
                </div>
            </div>

            <!-- Popular Trade Currencies -->
            <div class="rounded-xl border border-slate-200 bg-white p-5 shadow-xs lg:col-span-7">
                <div class="flex flex-wrap items-center justify-between gap-2">
                    <div>
                        <h2 class="text-sm font-bold text-[#10243A]">Popular Global &amp; Trade Currencies</h2>
                        <p class="text-xs text-[#718096]">Click any currency card to set it as your conversion target</p>
                    </div>
                    <div id="currency-meta-strip"></div>
                </div>

                <div id="currency-popular-grid" class="mt-4 grid gap-3 sm:grid-cols-2 md:grid-cols-3"></div>
            </div>
        </div>

        <!-- World Currencies Searchable Table -->
        <div class="rounded-xl border border-slate-200 bg-white p-5 shadow-xs">
            <div class="flex flex-wrap items-center justify-between gap-3 border-b border-slate-100 pb-4">
                <div>
                    <h2 class="text-sm font-bold text-[#10243A]">World Exchange Rates Directory</h2>
                    <p class="text-xs text-[#718096]">Search across available currencies relative to selected base currency</p>
                </div>
                <div class="flex flex-wrap items-center gap-2">
                    <select id="currency-base-select" aria-label="Base Currency"
                            class="rounded-lg border border-slate-200 bg-[#F3F7FA] px-3 py-2 text-xs font-semibold text-[#10243A] focus:border-[#22B8B5] focus:outline-none">
                        <option value="{{ $initialState['currency']['base'] }}">{{ $initialState['currency']['base'] }}</option>
                    </select>
                    <input id="currency-search" type="search" placeholder="Search currency code or name..."
                           class="w-60 rounded-lg border border-slate-200 bg-[#F3F7FA] px-3 py-2 text-xs text-[#10243A] placeholder-[#718096] focus:border-[#22B8B5] focus:bg-white focus:outline-none">
                </div>
            </div>

            <div class="mt-3 max-h-[460px] overflow-auto">
                <table class="w-full text-left text-xs">
                    <thead class="sticky top-0 border-b border-slate-200 bg-white text-[11px] uppercase tracking-wider text-[#718096]">
                        <tr>
                            <th class="py-2.5 pl-2">Code</th>
                            <th class="py-2.5">Symbol</th>
                            <th class="py-2.5">Currency Name</th>
                            <th class="py-2.5">Exchange Rate</th>
                            <th class="py-2.5 pr-2 text-right">Action</th>
                        </tr>
                    </thead>
                    <tbody id="currency-rates-tbody" class="divide-y divide-slate-100"></tbody>
                </table>
            </div>
        </div>
    </section>
</div>

<script id="intelligence-initial-state" type="application/json">@json($initialState)</script>
@endsection
