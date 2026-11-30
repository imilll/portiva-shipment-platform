import './bootstrap';
import Chart from 'chart.js/auto';
import L from 'leaflet';
import { initGlobalIntelligence } from './intelligence';

window.Chart = Chart;
window.L = L;

/**
 * PORTIVA Interactive Shipment Map Builder
 */
window.PortivaMap = {
    init(containerId, payload) {
        const container = document.getElementById(containerId);
        if (!container || !payload) return null;

        const points = Array.isArray(payload.points) ? payload.points : [];
        const validPoints = points.filter(
            (p) => p.lat !== null && p.lng !== null && !Number.isNaN(Number(p.lat)) && !Number.isNaN(Number(p.lng))
        );

        if (validPoints.length === 0) {
            container.innerHTML = `
                <div class="flex h-full min-h-[320px] flex-col items-center justify-center rounded-lg border border-dashed border-slate-300 bg-slate-50 p-6 text-center">
                    <svg class="mb-2 h-8 w-8 text-slate-400" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="1.5" d="M9 20l-5.447-2.724A1 1 0 013 16.382V5.618a1 1 0 011.447-.894L9 7m0 13l6-3m-6 3V7m6 10l4.553 2.276A1 1 0 0021 18.382V7.618a1 1 0 00-.553-.894L15 4m0 13V4m0 0L9 7"/>
                    </svg>
                    <p class="text-sm font-medium text-[#10243A]">Coordinates Unavailable</p>
                    <p class="mt-1 text-xs text-[#718096]">No geocoded coordinates have been recorded for this route yet.</p>
                </div>`;
            return null;
        }

        const map = L.map(containerId, {
            zoomControl: true,
            scrollWheelZoom: true,
        });

        L.tileLayer(payload.tileUrl || 'https://tile.openstreetmap.org/{z}/{x}/{y}.png', {
            maxZoom: 18,
            attribution: payload.attribution || '&copy; OpenStreetMap contributors',
        }).addTo(map);

        const latLngs = [];

        const makePin = (role, isException) => {
            let bg = '#172F4A';
            let ring = 'rgba(23,47,74,0.22)';
            let size = 14;
            let label = '';

            if (role === 'origin') {
                bg = '#10243A';
                ring = 'rgba(16,36,58,0.25)';
                size = 16;
                label = 'O';
            } else if (role === 'destination') {
                bg = '#10B981';
                ring = 'rgba(16,185,129,0.25)';
                size = 16;
                label = 'D';
            } else if (role === 'current') {
                bg = '#22B8B5';
                ring = 'rgba(34,184,181,0.35)';
                size = 18;
                label = '●';
            } else if (isException) {
                bg = '#EF4444';
                ring = 'rgba(239,68,68,0.3)';
                size = 14;
                label = '!';
            }

            return L.divIcon({
                className: 'portiva-map-marker',
                iconSize: [size + 10, size + 10],
                iconAnchor: [(size + 10) / 2, (size + 10) / 2],
                html: `<div style="width:${size + 10}px;height:${size + 10}px;border-radius:9999px;background:${ring};display:flex;align-items:center;justify-content:center;">
                    <div style="width:${size}px;height:${size}px;border-radius:9999px;background:${bg};border:2px solid #FFFFFF;color:#FFFFFF;font-size:9px;font-weight:700;display:flex;align-items:center;justify-content:center;box-shadow:0 2px 6px rgba(16,36,58,0.35);">${label}</div>
                </div>`,
            });
        };

        const escapeHtml = (str) =>
            String(str ?? '').replace(/[&<>"']/g, (m) => ({
                '&': '&amp;',
                '<': '&lt;',
                '>': '&gt;',
                '"': '&quot;',
                "'": '&#39;',
            }[m]));

        validPoints.forEach((point) => {
            const coord = [Number(point.lat), Number(point.lng)];
            latLngs.push(coord);

            const marker = L.marker(coord, {
                icon: makePin(point.role, Boolean(point.isException)),
            }).addTo(map);

            const popupHtml = `
                <div style="min-width:210px;font-family:Inter,sans-serif;">
                    <div style="display:flex;align-items:center;justify-content:space-between;gap:8px;margin-bottom:4px;">
                        <span style="font-size:10px;font-weight:700;text-transform:uppercase;letter-spacing:0.05em;color:${point.isException ? '#DC2626' : '#22B8B5'};">
                            ${escapeHtml(point.badge || point.role || 'CHECKPOINT')}
                        </span>
                        <span style="font-size:10px;color:#718096;">${escapeHtml(point.timestamp || '')}</span>
                    </div>
                    <div style="font-size:13px;font-weight:600;color:#10243A;margin-bottom:4px;">
                        ${escapeHtml(point.location)}
                    </div>
                    <div style="font-size:12px;color:#475569;line-height:1.4;margin-bottom:6px;">
                        ${escapeHtml(point.description)}
                    </div>
                    <div style="font-size:11px;font-family:monospace;color:#64748B;border-top:1px solid #E2E8F0;padding-top:4px;">
                        Status: <strong>${escapeHtml(point.status)}</strong> &middot; ${Number(point.lat).toFixed(4)}, ${Number(point.lng).toFixed(4)}
                    </div>
                </div>
            `;

            marker.bindPopup(popupHtml);
        });

        // Draw route polyline through recorded checkpoints
        const routeCoords = Array.isArray(payload.routeCoords) && payload.routeCoords.length > 1
            ? payload.routeCoords.map((c) => [Number(c[0]), Number(c[1])])
            : latLngs;

        if (routeCoords.length > 1) {
            L.polyline(routeCoords, {
                color: '#22B8B5',
                weight: 3,
                opacity: 0.85,
                dashArray: payload.isDelivered ? null : '6, 6',
            }).addTo(map);
        }

        if (latLngs.length === 1) {
            map.setView(latLngs[0], 7);
        } else {
            map.fitBounds(L.latLngBounds(latLngs), { padding: [40, 40], maxZoom: 11 });
        }

        return map;
    },
};

/**
 * PORTIVA Dashboard Charts Builder
 */
window.PortivaCharts = {
    initStatusChart(canvasId, statusData) {
        const el = document.getElementById(canvasId);
        if (!el || !statusData) return;

        const labels = Object.keys(statusData).map((k) => k.replace(/_/g, ' '));
        const values = Object.values(statusData);
        const colors = ['#94A3B8', '#3B82F6', '#F59E0B', '#22B8B5', '#10B981'];

        new Chart(el, {
            type: 'doughnut',
            data: {
                labels,
                datasets: [{
                    data: values,
                    backgroundColor: colors,
                    borderWidth: 2,
                    borderColor: '#FFFFFF',
                }],
            },
            options: {
                responsive: true,
                maintainAspectRatio: false,
                cutout: '66%',
                plugins: {
                    legend: {
                        position: 'bottom',
                        labels: {
                            boxWidth: 10,
                            padding: 14,
                            color: '#10243A',
                            font: { size: 11, weight: '600' },
                        },
                    },
                },
            },
        });
    },

    initCarrierChart(canvasId, carrierData) {
        const el = document.getElementById(canvasId);
        if (!el || !carrierData) return;

        const labels = Object.keys(carrierData);
        const values = Object.values(carrierData);

        new Chart(el, {
            type: 'bar',
            data: {
                labels,
                datasets: [{
                    label: 'Shipments',
                    data: values,
                    backgroundColor: '#172F4A',
                    hoverBackgroundColor: '#22B8B5',
                    borderRadius: 6,
                    barThickness: 26,
                }],
            },
            options: {
                responsive: true,
                maintainAspectRatio: false,
                plugins: {
                    legend: { display: false },
                },
                scales: {
                    y: {
                        beginAtZero: true,
                        ticks: { stepSize: 1, color: '#718096', font: { size: 11 } },
                        grid: { color: '#E2E8F0' },
                    },
                    x: {
                        ticks: { color: '#10243A', font: { size: 11 } },
                        grid: { display: false },
                    },
                },
            },
        });
    },
};

/**
 * Mobile Sidebar & UI Helpers
 */
document.addEventListener('DOMContentLoaded', () => {
    const toggleBtn = document.getElementById('mobile-menu-toggle');
    const sidebar = document.getElementById('app-sidebar');
    const backdrop = document.getElementById('mobile-sidebar-backdrop');

    if (toggleBtn && sidebar && backdrop) {
        const toggleSidebar = (open) => {
            sidebar.classList.toggle('-translate-x-full', !open);
            backdrop.classList.toggle('hidden', !open);
        };
        toggleBtn.addEventListener('click', () => {
            const isClosed = sidebar.classList.contains('-translate-x-full');
            toggleSidebar(isClosed);
        });
        backdrop.addEventListener('click', () => toggleSidebar(false));
    }

    // Location Geocoding Fetch Helper
    const geocodeBtn = document.getElementById('geocode-lookup-btn');
    if (geocodeBtn) {
        geocodeBtn.addEventListener('click', async () => {
            const name = document.getElementById('loc_name')?.value || '';
            const city = document.getElementById('loc_city')?.value || '';
            const country = document.getElementById('loc_country')?.value || '';
            const query = [name, city, country].filter(Boolean).join(', ');
            const statusEl = document.getElementById('geocode-status');

            if (!query) {
                if (statusEl) statusEl.textContent = 'Enter a city or location name first.';
                return;
            }

            geocodeBtn.disabled = true;
            if (statusEl) statusEl.textContent = 'Resolving coordinates...';

            try {
                const token = document.querySelector('meta[name="csrf-token"]')?.getAttribute('content');
                const res = await fetch(geocodeBtn.dataset.url, {
                    method: 'POST',
                    headers: {
                        'Content-Type': 'application/json',
                        'Accept': 'application/json',
                        'X-CSRF-TOKEN': token || '',
                    },
                    body: JSON.stringify({ query }),
                });
                const data = await res.json();

                if (data.success && data.latitude !== null && data.longitude !== null) {
                    document.getElementById('loc_latitude').value = data.latitude;
                    document.getElementById('loc_longitude').value = data.longitude;
                    if (statusEl) {
                        statusEl.textContent = `Resolved via ${data.provider}: ${data.latitude}, ${data.longitude}`;
                        statusEl.className = 'mt-1 text-xs text-emerald-600';
                    }
                } else {
                    if (statusEl) {
                        statusEl.textContent = data.error || 'Coordinates not found; enter manually.';
                        statusEl.className = 'mt-1 text-xs text-amber-600';
                    }
                }
            } catch {
                if (statusEl) {
                    statusEl.textContent = 'Geocoding service unavailable; enter coordinates manually.';
                    statusEl.className = 'mt-1 text-xs text-amber-600';
                }
            } finally {
                geocodeBtn.disabled = false;
            }
        });
    }

    initGlobalIntelligence();
});
