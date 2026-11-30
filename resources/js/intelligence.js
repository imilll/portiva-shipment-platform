/**
 * PORTIVA Global Intelligence Frontend Controller
 * Supports dedicated Currency, Global News, and Global Weather pages.
 */
const escapeHtml = (value) =>
    String(value ?? '').replace(/[&<>"']/g, (char) => ({
        '&': '&amp;',
        '<': '&lt;',
        '>': '&gt;',
        '"': '&quot;',
        "'": '&#39;',
    }[char]));

const safeExternalUrl = (url) => {
    if (!url) return null;
    try {
        const parsed = new URL(String(url).trim());
        if (parsed.protocol === 'http:' || parsed.protocol === 'https:') {
            return parsed.toString();
        }
    } catch {
        return null;
    }
    return null;
};

const formatDateTime = (iso) => {
    if (!iso) return 'N/A';
    const d = new Date(iso);
    if (Number.isNaN(d.getTime())) return String(iso);
    return new Intl.DateTimeFormat('en-GB', {
        day: '2-digit',
        month: 'short',
        year: 'numeric',
        hour: '2-digit',
        minute: '2-digit',
    }).format(d);
};

const formatNumber = (num, maxDecimals = 4) => {
    if (num === null || num === undefined || Number.isNaN(Number(num))) return '—';
    const value = Number(num);
    const abs = Math.abs(value);
    const decimals = abs >= 1000 ? 2 : abs >= 1 ? Math.min(4, maxDecimals) : Math.min(6, maxDecimals + 2);
    return new Intl.NumberFormat('en-US', {
        minimumFractionDigits: 0,
        maximumFractionDigits: decimals,
    }).format(value);
};

const weatherSvg = (iconKey, sizeClass = 'h-10 w-10') => {
    const icons = {
        'clear-day': `<svg class="${sizeClass} text-amber-500" fill="none" stroke="currentColor" viewBox="0 0 24 24"><circle cx="12" cy="12" r="4.5" stroke-width="1.8"/><path stroke-linecap="round" stroke-width="1.8" d="M12 2.5v2.2M12 19.3v2.2M4.9 4.9l1.6 1.6M17.5 17.5l1.6 1.6M2.5 12h2.2M19.3 12h2.2M4.9 19.1l1.6-1.6M17.5 6.5l1.6-1.6"/></svg>`,
        'clear-night': `<svg class="${sizeClass} text-indigo-500" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="1.8" d="M20.354 15.354A9 9 0 018.646 3.646 9.003 9.003 0 0012 21a9.003 9.003 0 008.354-5.646z"/></svg>`,
        'partly-cloudy-day': `<svg class="${sizeClass} text-amber-500" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="1.8" d="M12 3v1.5M5.6 5.6l1.1 1.1M3 12h1.5M18.4 5.6l-1.1 1.1M9.5 10a3.5 3.5 0 016.3-1.5"/><path stroke-linecap="round" stroke-linejoin="round" stroke-width="1.8" class="text-slate-500" d="M7.5 19h9a3.5 3.5 0 00.4-6.98 4.5 4.5 0 00-8.65-1.18A3 3 0 007.5 19z"/></svg>`,
        'partly-cloudy-night': `<svg class="${sizeClass} text-slate-500" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="1.8" d="M7.5 19h9a3.5 3.5 0 00.4-6.98 4.5 4.5 0 00-8.65-1.18A3 3 0 007.5 19z"/></svg>`,
        'cloudy': `<svg class="${sizeClass} text-slate-500" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="1.8" d="M6.5 19h10a4 4 0 00.5-7.97A5 5 0 007.3 9.7 3.5 3.5 0 006.5 19z"/></svg>`,
        'fog': `<svg class="${sizeClass} text-slate-400" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="1.8" d="M4 10h16M3 14h18M5 18h14M7 7a5 5 0 0110 0"/></svg>`,
        'drizzle': `<svg class="${sizeClass} text-sky-500" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="1.8" d="M6.5 15h10a4 4 0 00.5-7.97A5 5 0 007.3 5.7 3.5 3.5 0 006.5 15zM9 18l-1 2M13 18l-1 2M17 18l-1 2"/></svg>`,
        'rain': `<svg class="${sizeClass} text-blue-600" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="1.8" d="M6.5 15h10a4 4 0 00.5-7.97A5 5 0 007.3 5.7 3.5 3.5 0 006.5 15zM8.5 18l-1.5 3M12.5 18l-1.5 3M16.5 18l-1.5 3"/></svg>`,
        'snow': `<svg class="${sizeClass} text-cyan-500" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="1.8" d="M6.5 14.5h10a4 4 0 00.5-7.97A5 5 0 007.3 5.2 3.5 3.5 0 006.5 14.5zM9 18h.01M12 19.5h.01M15 18h.01M10.5 21h.01M13.5 21h.01"/></svg>`,
        'thunderstorm': `<svg class="${sizeClass} text-amber-600" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="1.8" d="M6.5 15h10a4 4 0 00.5-7.97A5 5 0 007.3 5.7 3.5 3.5 0 006.5 15zM13 15l-2 4h3l-2 4"/></svg>`,
    };
    return icons[iconKey] || icons['partly-cloudy-day'];
};

const freshnessBadge = (freshness, usingStaleCache = false, fromCache = false) => {
    if (usingStaleCache || freshness === 'stale') {
        return `<span class="inline-flex items-center gap-1 rounded-full border border-amber-200 bg-amber-50 px-2.5 py-0.5 text-[11px] font-semibold text-amber-800"><span class="h-1.5 w-1.5 rounded-full bg-amber-500"></span>Stale / Cached</span>`;
    }
    if (freshness === 'delayed' || freshness === 'delayed_tier') {
        const label = fromCache ? 'Delayed Tier · Cached' : 'Delayed Tier';
        return `<span class="inline-flex items-center gap-1 rounded-full border border-sky-200 bg-sky-50 px-2.5 py-0.5 text-[11px] font-semibold text-sky-800"><span class="h-1.5 w-1.5 rounded-full bg-sky-500"></span>${label}</span>`;
    }
    if (freshness === 'fresh') {
        const label = fromCache ? 'Fresh · Cached' : 'Fresh';
        return `<span class="inline-flex items-center gap-1 rounded-full border border-emerald-200 bg-emerald-50 px-2.5 py-0.5 text-[11px] font-semibold text-emerald-700"><span class="h-1.5 w-1.5 rounded-full bg-emerald-500"></span>${label}</span>`;
    }
    return `<span class="inline-flex items-center gap-1 rounded-full border border-red-200 bg-red-50 px-2.5 py-0.5 text-[11px] font-semibold text-red-700"><span class="h-1.5 w-1.5 rounded-full bg-red-500"></span>Unavailable</span>`;
};

export function initGlobalIntelligence() {
    const root = document.getElementById('global-intelligence-app');
    if (!root) return;

    const stateEl = document.getElementById('intelligence-initial-state');
    if (!stateEl) return;

    let initialState = {};
    try {
        initialState = JSON.parse(stateEl.textContent || '{}');
    } catch {
        return;
    }

    const activeModule = root.dataset.intelModule || initialState.module || 'currency';
    const placeholderImageUrl = root.dataset.newsPlaceholderUrl || '/images/news-placeholder.svg';

    const endpoints = {
        currency: root.dataset.currencyUrl,
        convert: root.dataset.convertUrl,
        news: root.dataset.newsUrl,
        weatherLocations: root.dataset.weatherLocationsUrl,
        weather: root.dataset.weatherUrl,
    };

    // Toast Notification (PORTIVA alert style)
    let toastTimer = null;
    const showToast = (type, message) => {
        const toast = document.getElementById('intelligence-toast');
        if (!toast) return;
        const styles = {
            success: 'border-emerald-200 bg-emerald-50 text-emerald-800',
            warning: 'border-amber-200 bg-amber-50 text-amber-800',
            error: 'border-red-200 bg-red-50 text-red-800',
        };
        toast.className = `mb-5 flex items-center justify-between gap-3 rounded-xl border px-4 py-3 text-xs font-medium shadow-xs ${styles[type] || styles.success}`;
        toast.innerHTML = `<span>${escapeHtml(message)}</span><button type="button" class="text-[11px] font-bold opacity-70 hover:opacity-100" aria-label="Dismiss">&times;</button>`;
        toast.classList.remove('hidden');
        toast.querySelector('button')?.addEventListener('click', () => toast.classList.add('hidden'));
        clearTimeout(toastTimer);
        toastTimer = setTimeout(() => toast.classList.add('hidden'), 5000);
    };

    const fetchJson = async (url, params = {}) => {
        const targetUrl = new URL(url, window.location.origin);
        Object.entries(params).forEach(([k, v]) => {
            if (v !== null && v !== undefined && v !== '') {
                targetUrl.searchParams.set(k, String(v));
            }
        });

        const res = await fetch(targetUrl.toString(), {
            headers: {
                Accept: 'application/json',
                'X-Requested-With': 'XMLHttpRequest',
            },
        });
        const data = await res.json();
        if (!res.ok) {
            throw new Error(data.message || `Request failed with HTTP ${res.status}`);
        }
        return data;
    };

    // ========================
    // MODULE 1: CURRENCY
    // ========================
    if (activeModule === 'currency') {
        const currencyState = {
            base: initialState.currency?.base || 'USD',
            to: initialState.currency?.to || 'IDR',
            amount: Number(initialState.currency?.amount ?? 1000),
            search: '',
            ratesPayload: initialState.currency?.rates || {},
            conversionPayload: initialState.currency?.conversion || {},
            popularCodes: initialState.currency?.popular_codes || [],
        };

        const populateCurrencySelects = () => {
            const currencies = currencyState.ratesPayload?.currencies || [];
            const fromSel = document.getElementById('currency-from');
            const toSel = document.getElementById('currency-to');
            const baseSel = document.getElementById('currency-base-select');
            if (!currencies.length) return;

            const buildOptions = (selected) =>
                currencies
                    .map((c) => `<option value="${escapeHtml(c.code)}" ${c.code === selected ? 'selected' : ''}>${escapeHtml(c.code)} — ${escapeHtml(c.name)} (${escapeHtml(c.symbol)})</option>`)
                    .join('');

            if (fromSel) fromSel.innerHTML = buildOptions(currencyState.base);
            if (toSel) toSel.innerHTML = buildOptions(currencyState.to);
            if (baseSel) baseSel.innerHTML = buildOptions(currencyState.base);
        };

        const renderCurrencyModule = () => {
            const ratesData = currencyState.ratesPayload;
            const convData = currencyState.conversionPayload;

            const metaEl = document.getElementById('currency-meta-strip');
            if (metaEl) {
                if (ratesData?.available) {
                    const staleAlert = ratesData.using_stale_cache
                        ? `<span class="font-medium text-amber-700">${escapeHtml(ratesData.stale_reason || 'Showing cached snapshot.')}</span>`
                        : '';
                    metaEl.innerHTML = `
                        <div class="flex flex-wrap items-center gap-2">
                            ${freshnessBadge(ratesData.freshness, ratesData.using_stale_cache, ratesData.from_cache)}
                            <span class="text-xs text-[#718096]">Source: <strong class="text-[#10243A]">${escapeHtml(ratesData.provider || 'exchangerate.dev')}</strong></span>
                            <span class="text-xs text-[#718096]">&middot; Last Updated: <strong class="font-mono text-[#10243A]">${escapeHtml(formatDateTime(ratesData.last_updated_at))}</strong></span>
                            ${ratesData.delayed_minutes ? `<span class="rounded bg-slate-100 px-2 py-0.5 text-[11px] text-[#718096]">Feed delay: ~${escapeHtml(ratesData.delayed_minutes)}m</span>` : ''}
                            ${staleAlert}
                        </div>
                    `;
                } else {
                    metaEl.innerHTML = `
                        <div class="flex items-center gap-2 text-xs text-red-700">
                            ${freshnessBadge('unavailable')}
                            <span>${escapeHtml(ratesData?.error || 'Currency provider unavailable.')}</span>
                        </div>
                    `;
                }
            }

            const convBox = document.getElementById('currency-conversion-result');
            if (convBox) {
                if (convData?.available) {
                    convBox.innerHTML = `
                        <div class="flex flex-wrap items-center justify-between gap-2">
                            <span class="text-[11px] font-semibold uppercase tracking-wider text-slate-300">Indicative Conversion Output</span>
                            ${freshnessBadge(convData.freshness, convData.using_stale_cache, convData.from_cache)}
                        </div>
                        <div class="mt-2 font-mono text-2xl font-bold text-white sm:text-3xl">
                            ${escapeHtml(convData.to_symbol || '')} ${escapeHtml(formatNumber(convData.converted_amount, 4))}
                            <span class="text-base font-semibold text-[#22B8B5]">${escapeHtml(convData.to)}</span>
                        </div>
                        <p class="mt-1 text-xs text-slate-300">
                            ${escapeHtml(formatNumber(convData.amount, 2))} ${escapeHtml(convData.from)} &rarr; 1 ${escapeHtml(convData.from)} = <span class="font-mono font-semibold text-white">${escapeHtml(formatNumber(convData.rate, 6))}</span> ${escapeHtml(convData.to)}
                            &middot; Inverse: <span class="font-mono">1 ${escapeHtml(convData.to)} = ${escapeHtml(formatNumber(convData.inverse_rate, 6))} ${escapeHtml(convData.from)}</span>
                        </p>
                        <p class="mt-2 text-[11px] text-slate-400">Last updated: ${escapeHtml(formatDateTime(convData.last_updated_at))}</p>
                    `;
                } else {
                    convBox.innerHTML = `
                        <p class="text-sm font-semibold text-amber-300">Conversion Unavailable</p>
                        <p class="mt-1 text-xs text-slate-300">${escapeHtml(convData?.error || 'Unable to compute rate while exchange provider is unreachable.')}</p>
                    `;
                }
            }

            const popularGrid = document.getElementById('currency-popular-grid');
            if (popularGrid) {
                const popular = ratesData?.popular_currencies || [];
                if (!ratesData?.available) {
                    popularGrid.innerHTML = `<div class="col-span-full rounded-xl border border-dashed border-slate-300 bg-slate-50 p-6 text-center text-xs text-[#718096]">Exchange rate data is currently unavailable. Click Refresh Rates to retry.</div>`;
                } else if (popular.length === 0) {
                    popularGrid.innerHTML = `<div class="col-span-full rounded-xl border border-dashed border-slate-300 bg-slate-50 p-6 text-center text-xs text-[#718096]">No popular currencies returned by provider.</div>`;
                } else {
                    popularGrid.innerHTML = popular
                        .map((c) => `
                            <button type="button" data-select-target-currency="${escapeHtml(c.code)}"
                                class="group flex flex-col justify-between rounded-xl border ${c.code === currencyState.to ? 'border-[#22B8B5] bg-[#E8F9F8]/60' : 'border-slate-200 bg-white hover:border-[#22B8B5]'} p-3.5 text-left transition shadow-2xs">
                                <div class="flex items-center justify-between gap-2">
                                    <span class="font-mono text-sm font-bold text-[#10243A]">${escapeHtml(c.code)}</span>
                                    <span class="rounded bg-slate-100 px-1.5 py-0.5 font-mono text-[11px] font-semibold text-[#172F4A]">${escapeHtml(c.symbol)}</span>
                                </div>
                                <p class="mt-1 truncate text-[11px] text-[#718096]">${escapeHtml(c.name)}</p>
                                <p class="mt-2 font-mono text-base font-bold text-[#10243A]">${escapeHtml(formatNumber(c.rate, 4))}</p>
                            </button>
                        `)
                        .join('');

                    popularGrid.querySelectorAll('[data-select-target-currency]').forEach((btn) => {
                        btn.addEventListener('click', () => {
                            currencyState.to = btn.dataset.selectTargetCurrency;
                            const toSel = document.getElementById('currency-to');
                            if (toSel) toSel.value = currencyState.to;
                            runCurrencyConversion(false);
                        });
                    });
                }
            }

            const tableBody = document.getElementById('currency-rates-tbody');
            if (tableBody) {
                const all = ratesData?.currencies || [];
                const needle = currencyState.search.trim().toLowerCase();
                const filtered = needle
                    ? all.filter((c) => c.code.toLowerCase().includes(needle) || c.name.toLowerCase().includes(needle))
                    : all;

                if (!ratesData?.available) {
                    tableBody.innerHTML = `<tr><td colspan="5" class="py-8 text-center text-xs text-[#718096]">Live currency provider unavailable. No fake rates are displayed.</td></tr>`;
                } else if (filtered.length === 0) {
                    tableBody.innerHTML = `<tr><td colspan="5" class="py-8 text-center text-xs text-[#718096]">No currencies matched "<span class="font-semibold text-[#10243A]">${escapeHtml(currencyState.search)}</span>".</td></tr>`;
                } else {
                    tableBody.innerHTML = filtered
                        .map((c) => `
                            <tr class="hover:bg-slate-50/80">
                                <td class="py-3 pl-2">
                                    <span class="font-mono text-xs font-bold text-[#10243A]">${escapeHtml(c.code)}</span>
                                    ${c.is_popular ? '<span class="ml-1.5 rounded bg-[#E8F9F8] px-1.5 py-0.5 text-[10px] font-semibold text-[#117A78]">Popular</span>' : ''}
                                </td>
                                <td class="py-3 font-mono text-xs text-[#172F4A]">${escapeHtml(c.symbol)}</td>
                                <td class="py-3 text-xs text-[#10243A]">${escapeHtml(c.name)}</td>
                                <td class="py-3 font-mono text-xs font-semibold text-[#10243A]">${escapeHtml(formatNumber(c.rate, 6))}</td>
                                <td class="py-3 pr-2 text-right">
                                    <button type="button" data-row-convert="${escapeHtml(c.code)}" class="rounded-md border border-slate-200 px-2.5 py-1 text-[11px] font-semibold text-[#172F4A] transition hover:border-[#22B8B5] hover:text-[#117A78]">
                                        Use Target
                                    </button>
                                </td>
                            </tr>
                        `)
                        .join('');

                    tableBody.querySelectorAll('[data-row-convert]').forEach((btn) => {
                        btn.addEventListener('click', () => {
                            currencyState.to = btn.dataset.rowConvert;
                            const toSel = document.getElementById('currency-to');
                            if (toSel) toSel.value = currencyState.to;
                            runCurrencyConversion(false);
                        });
                    });
                }
            }
        };

        let convertTimer = null;
        const runCurrencyConversion = async (forceRefresh = false) => {
            const amountInput = document.getElementById('currency-amount');
            const fromSel = document.getElementById('currency-from');
            const toSel = document.getElementById('currency-to');
            const refreshBtn = document.getElementById('currency-refresh-btn');

            currencyState.amount = Math.max(0, Number(amountInput?.value || 0));
            currencyState.base = fromSel?.value || currencyState.base;
            currencyState.to = toSel?.value || currencyState.to;

            if (forceRefresh && refreshBtn) refreshBtn.disabled = true;

            try {
                const [ratesRes, convRes] = await Promise.all([
                    fetchJson(endpoints.currency, { base: currencyState.base, refresh: forceRefresh ? 1 : 0 }),
                    fetchJson(endpoints.convert, {
                        from: currencyState.base,
                        to: currencyState.to,
                        amount: currencyState.amount,
                        refresh: forceRefresh ? 1 : 0,
                    }),
                ]);
                currencyState.ratesPayload = ratesRes;
                currencyState.conversionPayload = convRes;
                populateCurrencySelects();
                renderCurrencyModule();
                if (forceRefresh) {
                    showToast(
                        ratesRes.using_stale_cache ? 'warning' : 'success',
                        ratesRes.using_stale_cache
                            ? 'Exchange provider unreachable; showing cached rates.'
                            : 'Exchange rates refreshed.'
                    );
                }
            } catch (err) {
                showToast('error', err.message || 'Failed to update exchange rates.');
            } finally {
                if (refreshBtn) refreshBtn.disabled = false;
            }
        };

        document.getElementById('currency-amount')?.addEventListener('input', () => {
            clearTimeout(convertTimer);
            convertTimer = setTimeout(() => runCurrencyConversion(false), 300);
        });
        document.getElementById('currency-from')?.addEventListener('change', () => {
            const baseSel = document.getElementById('currency-base-select');
            if (baseSel) baseSel.value = document.getElementById('currency-from').value;
            runCurrencyConversion(false);
        });
        document.getElementById('currency-to')?.addEventListener('change', () => runCurrencyConversion(false));
        document.getElementById('currency-base-select')?.addEventListener('change', (e) => {
            const fromSel = document.getElementById('currency-from');
            if (fromSel) fromSel.value = e.target.value;
            runCurrencyConversion(false);
        });
        document.getElementById('currency-swap-btn')?.addEventListener('click', () => {
            const fromSel = document.getElementById('currency-from');
            const toSel = document.getElementById('currency-to');
            if (!fromSel || !toSel) return;
            const prevFrom = fromSel.value;
            fromSel.value = toSel.value;
            toSel.value = prevFrom;
            const baseSel = document.getElementById('currency-base-select');
            if (baseSel) baseSel.value = fromSel.value;
            runCurrencyConversion(false);
        });
        document.querySelectorAll('[data-preset-amount]').forEach((btn) => {
            btn.addEventListener('click', () => {
                const amountInput = document.getElementById('currency-amount');
                if (amountInput) {
                    amountInput.value = btn.dataset.presetAmount;
                    runCurrencyConversion(false);
                }
            });
        });
        document.getElementById('currency-search')?.addEventListener('input', (e) => {
            currencyState.search = e.target.value || '';
            renderCurrencyModule();
        });
        document.getElementById('currency-refresh-btn')?.addEventListener('click', () => runCurrencyConversion(true));

        populateCurrencySelects();
        renderCurrencyModule();
        return;
    }

    // ========================
    // MODULE 2: GLOBAL NEWS
    // ========================
    if (activeModule === 'news') {
        const initialPayload = initialState.news?.data || {};
        const newsState = {
            payload: initialPayload,
            articles: Array.isArray(initialPayload.articles) ? [...initialPayload.articles] : [],
            page: Number(initialPayload.page || 1),
            hasMore: Boolean(initialPayload.has_more),
            totalArticles: Number(initialPayload.total_articles || 0),
            isLoading: false,
            isLoadingMore: false,
            filters: {
                category: initialPayload.filters?.category || 'world',
                country: initialPayload.filters?.country || '',
                lang: initialPayload.filters?.lang || 'en',
                q: initialPayload.filters?.keyword || '',
                sortby: initialPayload.filters?.sortby || 'publishedAt',
            },
        };

        const renderNewsSkeleton = () => {
            const grid = document.getElementById('news-articles-grid');
            const paginationBar = document.getElementById('news-pagination-bar');
            if (paginationBar) {
                paginationBar.classList.add('hidden');
                paginationBar.innerHTML = '';
            }
            if (!grid) return;
            grid.innerHTML = Array.from({ length: 6 })
                .map(() => `
                    <div class="animate-pulse overflow-hidden rounded-xl border border-slate-200 bg-white">
                        <div class="aspect-[16/9] w-full bg-slate-200"></div>
                        <div class="space-y-3 p-4">
                            <div class="flex items-center justify-between gap-2">
                                <div class="h-3 w-28 rounded bg-slate-200"></div>
                                <div class="h-3 w-20 rounded bg-slate-200"></div>
                            </div>
                            <div class="h-4 w-full rounded bg-slate-200"></div>
                            <div class="h-4 w-4/5 rounded bg-slate-200"></div>
                            <div class="h-3 w-full rounded bg-slate-100"></div>
                            <div class="h-3 w-5/6 rounded bg-slate-100"></div>
                            <div class="pt-2">
                                <div class="h-9 w-full rounded-lg bg-slate-200"></div>
                            </div>
                        </div>
                    </div>
                `)
                .join('');
        };

        const buildNewsCardHtml = (article) => {
            const articleUrl = safeExternalUrl(article?.url);
            const imgUrl = safeExternalUrl(article?.image);
            const thumbSrc = imgUrl || placeholderImageUrl;
            const isFallback = !imgUrl;
            const title = article?.title || 'Untitled Article';
            const summary = article?.description || 'Summary not provided by publisher. Open the original article to read in full.';
            const sourceName = article?.source_name || 'External Publisher';
            const category = article?.category || 'World';
            const publishedLabel = formatDateTime(article?.published_at);

            const innerHtml = `
                <div class="relative aspect-[16/9] w-full overflow-hidden bg-[#10243A]">
                    <img src="${escapeHtml(thumbSrc)}"
                         alt="${escapeHtml(title)}"
                         loading="lazy"
                         decoding="async"
                         referrerpolicy="no-referrer"
                         data-news-thumb="${isFallback ? 'fallback' : 'remote'}"
                         class="h-full w-full object-cover transition duration-300 group-hover:scale-[1.03]">
                    <div class="pointer-events-none absolute inset-x-0 top-0 h-16 bg-gradient-to-b from-[#0B1929]/60 to-transparent"></div>
                    <div class="absolute left-3 top-3 flex flex-wrap gap-1.5">
                        <span class="rounded-md bg-[#10243A]/90 px-2.5 py-0.5 text-[10px] font-semibold uppercase tracking-wider text-white shadow-2xs backdrop-blur-xs">${escapeHtml(category)}</span>
                        ${article?.source_country ? `<span class="rounded-md bg-white/95 px-2 py-0.5 font-mono text-[10px] font-bold text-[#10243A]">${escapeHtml(article.source_country)}</span>` : ''}
                        ${article?.lang ? `<span class="rounded-md bg-[#22B8B5]/95 px-2 py-0.5 font-mono text-[10px] font-bold uppercase text-[#10243A]">${escapeHtml(article.lang)}</span>` : ''}
                    </div>
                </div>
                <div class="flex flex-1 flex-col p-4">
                    <div class="flex items-center justify-between gap-2 text-[11px] text-[#718096]">
                        <span class="truncate font-semibold text-[#172F4A]">${escapeHtml(sourceName)}</span>
                        <span class="shrink-0 font-mono">${escapeHtml(publishedLabel)}</span>
                    </div>
                    <h3 class="mt-2 line-clamp-2 text-sm font-bold leading-snug text-[#10243A] transition group-hover:text-[#117A78]">${escapeHtml(title)}</h3>
                    <p class="mt-2 line-clamp-3 flex-1 text-xs leading-relaxed text-[#718096]">${escapeHtml(summary)}</p>
                    <div class="mt-4 border-t border-slate-100 pt-3">
                        <span class="inline-flex w-full items-center justify-center gap-1.5 rounded-lg bg-[#10243A] px-3 py-2 text-xs font-semibold text-white transition group-hover:bg-[#172F4A]">
                            Read Full Article
                            <svg class="h-3.5 w-3.5 text-[#22B8B5] transition group-hover:translate-x-0.5 group-hover:-translate-y-0.5" fill="none" stroke="currentColor" viewBox="0 0 24 24" aria-hidden="true">
                                <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M10 6H6a2 2 0 00-2 2v10a2 2 0 002 2h10a2 2 0 002-2v-4M14 4h6m0 0v6m0-6L10 14"/>
                            </svg>
                        </span>
                    </div>
                </div>
            `;

            if (articleUrl) {
                return `
                    <a href="${escapeHtml(articleUrl)}"
                       target="_blank"
                       rel="noopener noreferrer"
                       class="group flex h-full flex-col overflow-hidden rounded-xl border border-slate-200 bg-white shadow-xs transition duration-200 hover:-translate-y-0.5 hover:border-[#22B8B5] hover:shadow-md focus:outline-none focus:ring-2 focus:ring-[#22B8B5]">
                        <article class="flex h-full flex-col">
                            ${innerHtml}
                        </article>
                    </a>
                `;
            }

            return `
                <article class="group flex h-full flex-col overflow-hidden rounded-xl border border-slate-200 bg-white shadow-xs">
                    ${innerHtml}
                </article>
            `;
        };

        const bindThumbnailFallbacks = (container) => {
            container.querySelectorAll('img[data-news-thumb="remote"]').forEach((img) => {
                const applyFallback = () => {
                    if (img.dataset.fallbackApplied === 'true') return;
                    img.dataset.fallbackApplied = 'true';
                    img.dataset.newsThumb = 'fallback';
                    img.src = placeholderImageUrl;
                };
                img.addEventListener('error', applyFallback, { once: true });
                if (img.complete && img.naturalWidth === 0) {
                    applyFallback();
                }
            });
        };

        const renderPaginationBar = () => {
            const bar = document.getElementById('news-pagination-bar');
            if (!bar) return;

            if (!newsState.payload?.available || newsState.articles.length === 0) {
                bar.classList.add('hidden');
                bar.classList.remove('flex');
                bar.innerHTML = '';
                return;
            }

            if (newsState.hasMore) {
                bar.classList.remove('hidden');
                bar.classList.add('flex');
                bar.innerHTML = `
                    <button id="news-load-more-btn" type="button" ${newsState.isLoadingMore ? 'disabled' : ''}
                            class="inline-flex items-center gap-2 rounded-xl border border-slate-200 bg-white px-5 py-2.5 text-xs font-semibold text-[#10243A] shadow-xs transition hover:border-[#22B8B5] hover:bg-[#E8F9F8] disabled:opacity-60">
                        ${newsState.isLoadingMore
                            ? '<span class="inline-block h-3.5 w-3.5 animate-spin rounded-full border-2 border-[#22B8B5] border-t-transparent"></span> Loading More Articles...'
                            : 'Load More Articles'}
                    </button>
                    <p class="text-[11px] text-[#718096]">
                        Showing <strong class="text-[#10243A]">${escapeHtml(newsState.articles.length)}</strong>
                        ${newsState.totalArticles > newsState.articles.length ? ` of <strong class="text-[#10243A]">${escapeHtml(newsState.totalArticles.toLocaleString())}</strong>` : ''}
                        articles &middot; Page ${escapeHtml(newsState.page)} (each page uses 1 GNews API request when uncached)
                    </p>
                `;
                document.getElementById('news-load-more-btn')?.addEventListener('click', () => {
                    loadNews(false, true);
                });
            } else {
                bar.classList.remove('hidden');
                bar.classList.add('flex');
                bar.innerHTML = `
                    <p class="text-[11px] text-[#718096]">
                        Showing all <strong class="text-[#10243A]">${escapeHtml(newsState.articles.length)}</strong> loaded articles for this filter.
                    </p>
                `;
            }
        };

        const renderNewsModule = () => {
            const data = newsState.payload;
            const metaEl = document.getElementById('news-meta-strip');
            const grid = document.getElementById('news-articles-grid');

            document.querySelectorAll('[data-news-category]').forEach((btn) => {
                const active = btn.dataset.newsCategory === newsState.filters.category;
                btn.setAttribute('aria-pressed', active ? 'true' : 'false');
                btn.className = active
                    ? 'rounded-lg bg-[#10243A] px-3 py-1.5 text-xs font-semibold text-white shadow-2xs transition'
                    : 'rounded-lg border border-slate-200 bg-white px-3 py-1.5 text-xs font-semibold text-[#172F4A] transition hover:border-[#22B8B5] hover:text-[#10243A]';
            });

            if (metaEl) {
                if (data?.configured === false) {
                    metaEl.innerHTML = `
                        <div class="flex flex-wrap items-center gap-2 text-xs text-amber-800">
                            ${freshnessBadge('unavailable')}
                            <span class="font-medium">GNews API key is not configured in the server environment.</span>
                        </div>
                    `;
                } else if (data?.available) {
                    metaEl.innerHTML = `
                        <div class="flex flex-wrap items-center gap-2 text-xs text-[#718096]">
                            ${freshnessBadge(data.freshness || 'delayed_tier', data.using_stale_cache, data.from_cache)}
                            <span>Source: <strong class="text-[#10243A]">GNews (${escapeHtml(data.endpoint_used || 'top-headlines')})</strong></span>
                            <span>&middot; Last Updated: <strong class="font-mono text-[#10243A]">${escapeHtml(formatDateTime(data.fetched_at || data.last_updated_at))}</strong></span>
                            <span>&middot; Showing <strong class="text-[#10243A]">${escapeHtml(newsState.articles.length)}</strong> articles</span>
                            ${data.using_stale_cache ? `<span class="font-medium text-amber-700">${escapeHtml(data.stale_reason)}</span>` : ''}
                        </div>
                    `;
                } else {
                    metaEl.innerHTML = `
                        <div class="flex flex-wrap items-center gap-2 text-xs text-red-700">
                            ${freshnessBadge('unavailable')}
                            <span>${escapeHtml(data?.error || 'News service unavailable.')}</span>
                        </div>
                    `;
                }
            }

            if (!grid) return;

            if (data?.configured === false) {
                grid.innerHTML = `
                    <div class="col-span-full rounded-xl border border-amber-200 bg-amber-50/80 p-6">
                        <div class="flex flex-wrap items-start justify-between gap-4">
                            <div>
                                <h3 class="text-sm font-bold text-[#10243A]">GNews API Configuration Required</h3>
                                <p class="mt-1 text-xs text-[#172F4A]">
                                    PORTIVA proxies GNews requests through Laravel so your API key stays protected on the server.
                                    Set <code class="rounded bg-white px-1.5 py-0.5 font-mono">GNEWS_API_KEY</code> in your server <code class="rounded bg-white px-1.5 py-0.5 font-mono">.env</code> file and refresh the config cache.
                                </p>
                            </div>
                            <button type="button" data-news-retry class="rounded-lg bg-[#10243A] px-3.5 py-2 text-xs font-semibold text-white transition hover:bg-[#172F4A]">
                                Retry Connection
                            </button>
                        </div>
                    </div>
                `;
                grid.querySelector('[data-news-retry]')?.addEventListener('click', () => loadNews(true, false));
                renderPaginationBar();
                return;
            }

            if (!data?.available) {
                grid.innerHTML = `
                    <div class="col-span-full rounded-xl border border-red-200 bg-red-50/70 p-6 text-center">
                        <p class="text-sm font-bold text-red-800">Unable to Load International News</p>
                        <p class="mx-auto mt-1 max-w-xl text-xs text-red-700">${escapeHtml(data?.error || 'Unable to reach GNews provider.')}</p>
                        <button type="button" data-news-retry class="mt-4 inline-flex items-center gap-1.5 rounded-lg bg-[#10243A] px-4 py-2 text-xs font-semibold text-white transition hover:bg-[#172F4A]">
                            Try Again
                        </button>
                    </div>
                `;
                grid.querySelector('[data-news-retry]')?.addEventListener('click', () => loadNews(true, false));
                renderPaginationBar();
                return;
            }

            if (newsState.articles.length === 0) {
                grid.innerHTML = `
                    <div class="col-span-full rounded-xl border border-dashed border-slate-300 bg-white p-10 text-center">
                        <p class="text-sm font-semibold text-[#10243A]">No matching news articles found</p>
                        <p class="mt-1 text-xs text-[#718096]">Try clearing the search keyword, selecting All Countries or All Languages, or switching category.</p>
                        <button type="button" data-news-empty-reset class="mt-4 rounded-lg border border-slate-200 bg-[#F3F7FA] px-4 py-2 text-xs font-semibold text-[#10243A] transition hover:border-[#22B8B5]">
                            Reset Filters
                        </button>
                    </div>
                `;
                grid.querySelector('[data-news-empty-reset]')?.addEventListener('click', resetNewsFilters);
                renderPaginationBar();
                return;
            }

            grid.innerHTML = newsState.articles.map(buildNewsCardHtml).join('');
            bindThumbnailFallbacks(grid);
            renderPaginationBar();
        };

        const loadNews = async (forceRefresh = false, appendNextPage = false) => {
            if (newsState.isLoading || newsState.isLoadingMore) return;

            const targetPage = appendNextPage ? newsState.page + 1 : 1;
            const refreshBtn = document.getElementById('news-refresh-btn');

            if (appendNextPage) {
                newsState.isLoadingMore = true;
                renderPaginationBar();
            } else {
                newsState.isLoading = true;
                if (refreshBtn) refreshBtn.disabled = true;
                renderNewsSkeleton();
            }

            try {
                const payload = await fetchJson(endpoints.news, {
                    category: newsState.filters.category,
                    country: newsState.filters.country,
                    lang: newsState.filters.lang,
                    q: newsState.filters.q,
                    sortby: newsState.filters.sortby,
                    page: targetPage,
                    refresh: forceRefresh ? 1 : 0,
                });

                newsState.payload = payload;

                if (payload.available) {
                    const incoming = Array.isArray(payload.articles) ? payload.articles : [];
                    if (appendNextPage) {
                        const existingKeys = new Set(newsState.articles.map((a) => a.id || a.url));
                        const uniqueIncoming = incoming.filter((a) => !existingKeys.has(a.id || a.url));
                        newsState.articles = [...newsState.articles, ...uniqueIncoming];
                    } else {
                        newsState.articles = incoming;
                    }
                    newsState.page = Number(payload.page || targetPage);
                    newsState.hasMore = Boolean(payload.has_more);
                    newsState.totalArticles = Number(payload.total_articles || newsState.articles.length);
                } else if (!appendNextPage) {
                    newsState.articles = [];
                    newsState.page = 1;
                    newsState.hasMore = false;
                    newsState.totalArticles = 0;
                } else {
                    showToast('warning', payload.error || 'Could not load additional articles.');
                }

                renderNewsModule();

                if (forceRefresh) {
                    showToast(
                        payload.available ? (payload.using_stale_cache ? 'warning' : 'success') : 'warning',
                        payload.available
                            ? (payload.using_stale_cache ? 'Provider unreachable; displaying cached news.' : 'Global News feed updated.')
                            : (payload.error || 'News refresh unavailable.')
                    );
                }
            } catch (err) {
                if (!appendNextPage) {
                    newsState.payload = { configured: true, available: false, error: err.message };
                    newsState.articles = [];
                    newsState.hasMore = false;
                    renderNewsModule();
                }
                showToast('error', err.message || 'Failed to fetch news.');
            } finally {
                newsState.isLoading = false;
                newsState.isLoadingMore = false;
                if (refreshBtn) refreshBtn.disabled = false;
                renderPaginationBar();
            }
        };

        const syncFiltersFromInputs = () => {
            newsState.filters.q = document.getElementById('news-search-input')?.value.trim() || '';
            newsState.filters.country = document.getElementById('news-country-select')?.value || '';
            newsState.filters.lang = document.getElementById('news-lang-select')?.value || '';
            newsState.filters.sortby = document.getElementById('news-sort-select')?.value || 'publishedAt';
        };

        const resetNewsFilters = () => {
            newsState.filters = { category: 'world', country: '', lang: 'en', q: '', sortby: 'publishedAt' };
            const qIn = document.getElementById('news-search-input');
            const cSel = document.getElementById('news-country-select');
            const lSel = document.getElementById('news-lang-select');
            const sSel = document.getElementById('news-sort-select');
            if (qIn) qIn.value = '';
            if (cSel) cSel.value = '';
            if (lSel) lSel.value = 'en';
            if (sSel) sSel.value = 'publishedAt';
            loadNews(false, false);
        };

        document.querySelectorAll('[data-news-category]').forEach((btn) => {
            btn.addEventListener('click', () => {
                newsState.filters.category = btn.dataset.newsCategory;
                syncFiltersFromInputs();
                loadNews(false, false);
            });
        });

        document.getElementById('news-filter-form')?.addEventListener('submit', (e) => {
            e.preventDefault();
            syncFiltersFromInputs();
            loadNews(false, false);
        });

        ['news-country-select', 'news-lang-select', 'news-sort-select'].forEach((id) => {
            document.getElementById(id)?.addEventListener('change', () => {
                syncFiltersFromInputs();
                loadNews(false, false);
            });
        });

        document.getElementById('news-reset-btn')?.addEventListener('click', resetNewsFilters);
        document.getElementById('news-refresh-btn')?.addEventListener('click', () => loadNews(true, false));

        renderNewsModule();
        return;
    }

    // ========================
    // MODULE 3: GLOBAL WEATHER
    // ========================
    if (activeModule === 'weather') {
        const weatherState = {
            payload: initialState.weather?.data || {},
            popularCities: initialState.weather?.popular_cities || [],
            chart: null,
        };

        const renderWeatherChart = () => {
            const canvas = document.getElementById('weatherHourlyChart');
            if (!canvas || !window.Chart) return;
            const hourly = (weatherState.payload?.hourly || []).slice(0, 16);
            if (weatherState.chart) {
                weatherState.chart.destroy();
                weatherState.chart = null;
            }
            if (!hourly.length) return;

            weatherState.chart = new window.Chart(canvas, {
                type: 'line',
                data: {
                    labels: hourly.map((h) => h.hour_label),
                    datasets: [
                        {
                            label: 'Temperature (°C)',
                            data: hourly.map((h) => h.temperature_c),
                            borderColor: '#22B8B5',
                            backgroundColor: 'rgba(34, 184, 181, 0.14)',
                            fill: true,
                            tension: 0.35,
                            yAxisID: 'y',
                        },
                        {
                            label: 'Precip Prob (%)',
                            data: hourly.map((h) => h.precipitation_probability ?? 0),
                            borderColor: '#10243A',
                            backgroundColor: 'rgba(16, 36, 58, 0.15)',
                            type: 'bar',
                            borderRadius: 4,
                            yAxisID: 'y1',
                        },
                    ],
                },
                options: {
                    responsive: true,
                    maintainAspectRatio: false,
                    interaction: { mode: 'index', intersect: false },
                    plugins: {
                        legend: {
                            position: 'bottom',
                            labels: { boxWidth: 10, font: { size: 11 } },
                        },
                    },
                    scales: {
                        y: {
                            position: 'left',
                            title: { display: true, text: '°C', font: { size: 10 } },
                            grid: { color: '#E2E8F0' },
                        },
                        y1: {
                            position: 'right',
                            min: 0,
                            max: 100,
                            title: { display: true, text: '%', font: { size: 10 } },
                            grid: { display: false },
                        },
                    },
                },
            });
        };

        const renderWeatherModule = () => {
            const w = weatherState.payload;
            const currentCard = document.getElementById('weather-current-card');
            const hourlyStrip = document.getElementById('weather-hourly-strip');
            const dailyList = document.getElementById('weather-daily-list');

            if (currentCard) {
                if (w?.available && w.current) {
                    currentCard.innerHTML = `
                        <div class="flex flex-wrap items-start justify-between gap-4">
                            <div>
                                <div class="flex flex-wrap items-center gap-2">
                                    <h3 class="text-xl font-bold text-[#10243A]">${escapeHtml(w.location?.name)}${w.location?.country ? `, ${escapeHtml(w.location.country)}` : ''}</h3>
                                    ${freshnessBadge(w.freshness, w.using_stale_cache, w.from_cache)}
                                </div>
                                <p class="mt-1 font-mono text-xs text-[#718096]">
                                    ${escapeHtml(w.location?.latitude)}, ${escapeHtml(w.location?.longitude)} &middot; ${escapeHtml(w.location?.timezone || 'UTC')}
                                </p>
                                <p class="mt-1 text-xs font-semibold text-[#172F4A]">
                                    Local Time: <span class="font-mono">${escapeHtml(w.location?.local_time_formatted || 'N/A')}</span>
                                </p>
                            </div>
                            <div class="flex items-center gap-3 rounded-xl bg-[#F3F7FA] px-4 py-3">
                                ${weatherSvg(w.current.icon, 'h-12 w-12')}
                                <div>
                                    <p class="font-mono text-3xl font-bold text-[#10243A]">${escapeHtml(w.current.temperature_c)}&deg;C</p>
                                    <p class="text-xs font-semibold text-[#172F4A]">${escapeHtml(w.current.condition)}</p>
                                </div>
                            </div>
                        </div>

                        <div class="mt-5 grid grid-cols-2 gap-3 sm:grid-cols-4">
                            <div class="rounded-lg bg-[#F3F7FA] p-3">
                                <p class="text-[10px] font-semibold uppercase text-[#718096]">Feels Like (Model)</p>
                                <p class="mt-1 font-mono text-base font-bold text-[#10243A]">${escapeHtml(w.current.apparent_temperature_c ?? '—')}&deg;C</p>
                            </div>
                            <div class="rounded-lg bg-[#F3F7FA] p-3">
                                <p class="text-[10px] font-semibold uppercase text-[#718096]">Humidity</p>
                                <p class="mt-1 font-mono text-base font-bold text-[#10243A]">${escapeHtml(w.current.humidity_percent ?? '—')}%</p>
                            </div>
                            <div class="rounded-lg bg-[#F3F7FA] p-3">
                                <p class="text-[10px] font-semibold uppercase text-[#718096]">Wind</p>
                                <p class="mt-1 font-mono text-base font-bold text-[#10243A]">${escapeHtml(w.current.wind_speed_kmh ?? '—')} <span class="text-xs">km/h ${escapeHtml(w.current.wind_direction_cardinal || '')}</span></p>
                            </div>
                            <div class="rounded-lg bg-[#F3F7FA] p-3">
                                <p class="text-[10px] font-semibold uppercase text-[#718096]">Precipitation</p>
                                <p class="mt-1 font-mono text-base font-bold text-[#10243A]">${escapeHtml(w.current.precipitation_mm ?? 0)} <span class="text-xs">mm</span></p>
                            </div>
                        </div>

                        <div class="mt-4 flex flex-wrap items-center justify-between gap-2 border-t border-slate-100 pt-3 text-[11px] text-[#718096]">
                            <span>Updated: <strong class="font-mono text-[#10243A]">${escapeHtml(formatDateTime(w.last_updated_at || w.fetched_at))}</strong></span>
                            <span>${w.using_stale_cache ? `<span class="font-semibold text-amber-700">${escapeHtml(w.stale_reason)}</span>` : 'Model output via Open-Meteo'}</span>
                        </div>
                    `;
                } else {
                    currentCard.innerHTML = `
                        <div class="rounded-lg border border-red-200 bg-red-50 p-5 text-center">
                            <p class="text-sm font-bold text-red-800">Weather Forecast Unavailable</p>
                            <p class="mt-1 text-xs text-red-700">${escapeHtml(w?.error || 'Open-Meteo weather provider is temporarily unreachable.')}</p>
                        </div>
                    `;
                }
            }

            if (hourlyStrip) {
                const hourly = (w?.hourly || []).slice(0, 12);
                if (!hourly.length) {
                    hourlyStrip.innerHTML = `<p class="text-xs text-[#718096]">Hourly forecast data unavailable.</p>`;
                } else {
                    hourlyStrip.innerHTML = hourly
                        .map((h) => `
                            <div class="min-w-[88px] shrink-0 rounded-lg border border-slate-200 bg-[#F3F7FA]/70 p-2.5 text-center">
                                <p class="font-mono text-[11px] font-semibold text-[#172F4A]">${escapeHtml(h.hour_label)}</p>
                                <div class="my-1.5 flex justify-center">${weatherSvg(h.icon, 'h-6 w-6')}</div>
                                <p class="font-mono text-sm font-bold text-[#10243A]">${escapeHtml(h.temperature_c)}&deg;</p>
                                <p class="mt-0.5 text-[10px] text-sky-700">${escapeHtml(h.precipitation_probability ?? 0)}% rain</p>
                            </div>
                        `)
                        .join('');
                }
            }

            if (dailyList) {
                const daily = w?.daily || [];
                if (!daily.length) {
                    dailyList.innerHTML = `<p class="text-xs text-[#718096]">Multi-day forecast data unavailable.</p>`;
                } else {
                    dailyList.innerHTML = daily
                        .map((d) => `
                            <div class="flex flex-wrap items-center justify-between gap-3 rounded-lg border border-slate-100 bg-[#F3F7FA]/60 px-3.5 py-2.5 text-xs">
                                <div class="flex min-w-[140px] items-center gap-2.5">
                                    ${weatherSvg(d.icon, 'h-6 w-6 shrink-0')}
                                    <div>
                                        <p class="font-semibold text-[#10243A]">${escapeHtml(d.day_label)}</p>
                                        <p class="text-[11px] text-[#718096]">${escapeHtml(d.condition)}</p>
                                    </div>
                                </div>
                                <div class="flex items-center gap-4 text-[11px] text-[#718096]">
                                    <span>Rain: <strong class="font-mono text-sky-700">${escapeHtml(d.precipitation_probability_max ?? 0)}%</strong> (${escapeHtml(d.precipitation_sum_mm ?? 0)} mm)</span>
                                    <span class="hidden sm:inline">Wind: <strong class="font-mono text-[#10243A]">${escapeHtml(d.wind_speed_max_kmh ?? '—')}</strong> km/h</span>
                                </div>
                                <div class="font-mono text-xs font-bold text-[#10243A]">
                                    <span class="text-[#718096]">${escapeHtml(d.temp_min_c)}&deg;</span> / <span>${escapeHtml(d.temp_max_c)}&deg;C</span>
                                </div>
                            </div>
                        `)
                        .join('');
                }
            }

            renderWeatherChart();
        };

        const loadWeatherForLocation = async (lat, lon, city, country = '', forceRefresh = false) => {
            const refreshBtn = document.getElementById('weather-refresh-btn');
            if (forceRefresh && refreshBtn) refreshBtn.disabled = true;

            try {
                const payload = await fetchJson(endpoints.weather, {
                    lat,
                    lon,
                    city,
                    country,
                    refresh: forceRefresh ? 1 : 0,
                });
                weatherState.payload = payload;
                renderWeatherModule();
                if (forceRefresh) {
                    showToast(
                        payload.available ? 'success' : 'warning',
                        payload.available ? `Weather updated for ${city}.` : (payload.error || 'Weather refresh unavailable.')
                    );
                }
            } catch (err) {
                showToast('error', err.message || 'Failed to load weather data.');
            } finally {
                if (refreshBtn) refreshBtn.disabled = false;
            }
        };

        document.querySelectorAll('[data-popular-city]').forEach((btn) => {
            btn.addEventListener('click', () => {
                loadWeatherForLocation(
                    btn.dataset.lat,
                    btn.dataset.lon,
                    btn.dataset.city,
                    btn.dataset.country || '',
                    false
                );
            });
        });

        const citySearchInput = document.getElementById('weather-city-search');
        const cityDropdown = document.getElementById('weather-city-results');
        let citySearchTimer = null;

        const runCitySearch = async (query) => {
            if (!cityDropdown) return;
            if (query.trim().length < 2) {
                cityDropdown.classList.add('hidden');
                cityDropdown.innerHTML = '';
                return;
            }
            cityDropdown.classList.remove('hidden');
            cityDropdown.innerHTML = `<div class="px-3 py-2 text-xs text-[#718096]">Searching cities...</div>`;

            try {
                const res = await fetchJson(endpoints.weatherLocations, { q: query.trim() });
                const results = res.results || [];
                if (!res.success) {
                    cityDropdown.innerHTML = `<div class="px-3 py-2 text-xs text-red-600">${escapeHtml(res.error || 'Search unavailable.')}</div>`;
                    return;
                }
                if (!results.length) {
                    cityDropdown.innerHTML = `<div class="px-3 py-2 text-xs text-[#718096]">No matching cities found for "${escapeHtml(query)}".</div>`;
                    return;
                }
                cityDropdown.innerHTML = results
                    .map((loc) => `
                        <button type="button" data-pick-city
                            data-lat="${escapeHtml(loc.latitude)}"
                            data-lon="${escapeHtml(loc.longitude)}"
                            data-name="${escapeHtml(loc.name)}"
                            data-country="${escapeHtml(loc.country || '')}"
                            class="flex w-full items-center justify-between gap-2 border-b border-slate-100 px-3 py-2.5 text-left text-xs transition last:border-b-0 hover:bg-[#F3F7FA]">
                            <div>
                                <p class="font-semibold text-[#10243A]">${escapeHtml(loc.label)}</p>
                                <p class="font-mono text-[10px] text-[#718096]">${escapeHtml(loc.latitude)}, ${escapeHtml(loc.longitude)} &middot; ${escapeHtml(loc.timezone)}</p>
                            </div>
                            <span class="rounded bg-slate-100 px-1.5 py-0.5 font-mono text-[10px] font-bold text-[#172F4A]">${escapeHtml(loc.country_code || '')}</span>
                        </button>
                    `)
                    .join('');

                cityDropdown.querySelectorAll('[data-pick-city]').forEach((item) => {
                    item.addEventListener('click', () => {
                        cityDropdown.classList.add('hidden');
                        if (citySearchInput) citySearchInput.value = item.dataset.name;
                        loadWeatherForLocation(item.dataset.lat, item.dataset.lon, item.dataset.name, item.dataset.country, false);
                    });
                });
            } catch (err) {
                cityDropdown.innerHTML = `<div class="px-3 py-2 text-xs text-red-600">${escapeHtml(err.message)}</div>`;
            }
        };

        citySearchInput?.addEventListener('input', (e) => {
            clearTimeout(citySearchTimer);
            citySearchTimer = setTimeout(() => runCitySearch(e.target.value), 320);
        });

        document.getElementById('weather-search-form')?.addEventListener('submit', (e) => {
            e.preventDefault();
            runCitySearch(citySearchInput?.value || '');
        });

        document.addEventListener('click', (e) => {
            if (cityDropdown && !cityDropdown.contains(e.target) && e.target !== citySearchInput) {
                cityDropdown.classList.add('hidden');
            }
        });

        document.getElementById('weather-refresh-btn')?.addEventListener('click', () => {
            const loc = weatherState.payload?.location;
            if (loc?.latitude !== undefined && loc?.longitude !== undefined) {
                loadWeatherForLocation(loc.latitude, loc.longitude, loc.name, loc.country || '', true);
            }
        });

        renderWeatherModule();
    }
}
