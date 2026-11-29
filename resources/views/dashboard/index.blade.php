@extends('layouts.app')

@section('title', 'Dashboard')
@section('page-title', 'Logistics Control Tower')

@push('styles')
<link rel="stylesheet" href="https://unpkg.com/leaflet@1.9.4/dist/leaflet.css" />
<style>
    .pulse-marker {
        width: 14px;
        height: 14px;
        border-radius: 9999px;
        background: #2563eb;
        border: 2px solid #ffffff;
        box-shadow: 0 0 0 0 rgba(37, 99, 235, 0.7);
        animation: cargo-pulse 1.8s infinite;
    }
    .pulse-marker.delayed {
        background: #e11d48;
        box-shadow: 0 0 0 0 rgba(225, 29, 72, 0.7);
    }
    @keyframes cargo-pulse {
        0% { box-shadow: 0 0 0 0 rgba(37, 99, 235, 0.65); }
        70% { box-shadow: 0 0 0 10px rgba(37, 99, 235, 0); }
        100% { box-shadow: 0 0 0 0 rgba(37, 99, 235, 0); }
    }
</style>
@endpush

@section('content')
<div class="space-y-6">
    <!-- 5-Card KPI Grid -->
    <div class="grid grid-cols-1 sm:grid-cols-2 lg:grid-cols-5 gap-4">
        <div class="bg-white rounded-2xl border border-slate-200 p-5 shadow-sm">
            <div class="flex items-center justify-between">
                <span class="text-xs font-semibold uppercase tracking-wider text-slate-500">Total Shipments</span>
                <span class="w-8 h-8 rounded-lg bg-indigo-50 text-indigo-600 flex items-center justify-center">
                    <svg class="w-4 h-4" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M20 7l-8-4-8 4m16 0l-8 4m8-4v10l-8 4m0-10L4 7m8 4v10M4 7v10l8 4"/></svg>
                </span>
            </div>
            <div class="mt-3 text-3xl font-extrabold text-slate-900">{{ $kpis['total_shipments'] }}</div>
            <div class="mt-1 text-xs text-slate-500">All tracked corridors</div>
        </div>

        <div class="bg-white rounded-2xl border border-slate-200 p-5 shadow-sm">
            <div class="flex items-center justify-between">
                <span class="text-xs font-semibold uppercase tracking-wider text-slate-500">In Transit</span>
                <span class="inline-flex items-center gap-1.5 px-2 py-0.5 rounded-full bg-blue-50 text-blue-700 text-[11px] font-semibold">
                    <span class="w-2 h-2 rounded-full bg-blue-600 animate-pulse"></span>
                    LIVE
                </span>
            </div>
            <div class="mt-3 text-3xl font-extrabold text-slate-900">{{ $kpis['in_transit'] }}</div>
            <div class="mt-1 text-xs text-slate-500">Active on route</div>
        </div>

        <div class="bg-white rounded-2xl border border-slate-200 p-5 shadow-sm">
            <div class="flex items-center justify-between">
                <span class="text-xs font-semibold uppercase tracking-wider text-slate-500">Delivered</span>
                <span class="w-8 h-8 rounded-lg bg-emerald-50 text-emerald-600 flex items-center justify-center">
                    <svg class="w-4 h-4" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M5 13l4 4L19 7"/></svg>
                </span>
            </div>
            <div class="mt-3 text-3xl font-extrabold text-emerald-600">{{ $kpis['delivered'] }}</div>
            <div class="mt-1 text-xs text-slate-500">On-Time: <span class="font-semibold text-emerald-600">{{ $kpis['on_time_delivery_rate'] }}%</span></div>
        </div>

        <div class="bg-white rounded-2xl border border-slate-200 p-5 shadow-sm">
            <div class="flex items-center justify-between">
                <span class="text-xs font-semibold uppercase tracking-wider text-slate-500">Delayed</span>
                <span class="w-8 h-8 rounded-lg bg-amber-50 text-amber-600 flex items-center justify-center">
                    <svg class="w-4 h-4" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M12 8v4l3 3m6-3a9 9 0 11-18 0 9 9 0 0118 0z"/></svg>
                </span>
            </div>
            <div class="mt-3 text-3xl font-extrabold text-amber-600">{{ $kpis['delayed'] }}</div>
            <div class="mt-1 text-xs text-slate-500">Avg Delay: <span class="font-mono font-semibold">{{ $kpis['avg_delay_hours'] }}h</span></div>
        </div>

        <div class="bg-white rounded-2xl border border-slate-200 p-5 shadow-sm">
            <div class="flex items-center justify-between">
                <span class="text-xs font-semibold uppercase tracking-wider text-slate-500">Open Exceptions</span>
                <span class="w-8 h-8 rounded-lg bg-rose-50 text-rose-600 flex items-center justify-center">
                    <svg class="w-4 h-4" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M12 9v2m0 4h.01m-6.938 4h13.856c1.54 0 2.502-1.667 1.732-3L13.732 4c-.77-1.333-2.694-1.333-3.464 0L3.34 16c-.77 1.333.192 3 1.732 3z"/></svg>
                </span>
            </div>
            <div class="mt-3 text-3xl font-extrabold text-rose-600">{{ $kpis['open_exceptions'] }}</div>
            <div class="mt-1 text-xs text-slate-500">Rate: <span class="font-mono font-semibold">{{ $kpis['exception_rate'] }}%</span> • Res: <span class="font-mono font-semibold">{{ $kpis['avg_exception_resolution_hours'] }}h</span></div>
        </div>
    </div>

    <!-- 3-Column Charts & Map Row -->
    <div class="grid grid-cols-1 lg:grid-cols-3 gap-6">
        <!-- Shipments by Status -->
        <div class="bg-white rounded-2xl border border-slate-200 p-6 shadow-sm">
            <div class="mb-4">
                <h2 class="text-sm font-bold text-slate-900">Shipments by Status</h2>
                <p class="text-xs text-slate-500">Overview of shipments by status</p>
            </div>
            <div class="h-60">
                <canvas id="statusChart"></canvas>
            </div>
        </div>

        <!-- Delay Rate by Carrier (Donut) -->
        <div class="bg-white rounded-2xl border border-slate-200 p-6 shadow-sm">
            <div class="mb-4">
                <h2 class="text-sm font-bold text-slate-900">Delay Rate by Carrier</h2>
                <p class="text-xs text-slate-500">Distribution of delay rates across carriers</p>
            </div>
            <div class="grid grid-cols-1 sm:grid-cols-2 gap-4 items-center">
                <div class="relative h-52 flex items-center justify-center">
                    <canvas id="carrierDelayChart"></canvas>
                    <div class="absolute inset-0 flex flex-col items-center justify-center pointer-events-none">
                        <span class="text-2xl font-extrabold text-slate-900">{{ $kpis['delay_rate'] }}%</span>
                        <span class="text-[10px] font-semibold uppercase tracking-wider text-slate-500 text-center leading-tight">Avg Delay<br>Rate</span>
                    </div>
                </div>
                <div class="space-y-2.5 text-xs">
                    @forelse($carrierPerformance as $idx => $carrier)
                        @php
                            $colors = ['bg-blue-600', 'bg-orange-500', 'bg-slate-600', 'bg-indigo-600', 'bg-emerald-500'];
                            $dotColor = $colors[$idx % count($colors)];
                        @endphp
                        <div class="flex items-center justify-between gap-2">
                            <div class="flex items-center gap-2 min-w-0">
                                <span class="w-2.5 h-2.5 rounded-full flex-shrink-0 {{ $dotColor }}"></span>
                                <span class="text-slate-700 font-medium truncate" title="{{ $carrier['full_name'] }}">{{ $carrier['full_name'] }}</span>
                            </div>
                            <span class="font-mono font-bold text-slate-900">{{ $carrier['delay_rate'] }}%</span>
                        </div>
                    @empty
                        <div class="text-slate-400">No carrier data yet.</div>
                    @endforelse
                </div>
            </div>
        </div>

        <!-- Shipment Map -->
        <div class="bg-white rounded-2xl border border-slate-200 p-6 shadow-sm flex flex-col">
            <div class="flex flex-wrap items-center justify-between gap-2 mb-3">
                <div>
                    <div class="flex items-center gap-2">
                        <h2 class="text-sm font-bold text-slate-900">Shipment Map</h2>
                        <span class="inline-flex items-center gap-1 px-2 py-0.5 rounded-full bg-emerald-50 text-emerald-700 text-[10px] font-bold">
                            <span class="w-1.5 h-1.5 rounded-full bg-emerald-500 animate-pulse"></span>
                            LIVE
                        </span>
                    </div>
                    <p class="text-xs text-slate-500">Real-time routes • <span id="map-updated-at">Updated {{ now()->format('H:i:s') }}</span></p>
                </div>
                <a href="{{ route('tracking.index') }}" class="text-xs font-semibold text-indigo-600 hover:underline">Full Tracking →</a>
            </div>
            <div class="flex items-center justify-between gap-2 mb-2.5">
                <select id="map-scope-filter" class="px-2.5 py-1 rounded-lg border border-slate-200 text-xs bg-slate-50 text-slate-700 font-medium">
                    <option value="all">All Corridors</option>
                    <option value="active">In Transit / Picked Up</option>
                    <option value="delayed">Delayed Only</option>
                </select>
                <button type="button" id="map-refresh-btn" class="inline-flex items-center gap-1 px-2.5 py-1 rounded-lg border border-slate-200 hover:bg-slate-50 text-xs font-semibold text-slate-700 transition">
                    <svg class="w-3.5 h-3.5" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M4 4v5h.582m15.356 2A8.001 8.001 0 004.582 9m0 0H9m11 11v-5h-.581m0 0a8.003 8.003 0 01-15.357-2m15.357 2H15"/></svg>
                    Refresh
                </button>
            </div>
            <div id="dashboard-map" class="h-56 w-full rounded-xl border border-slate-200 z-10"></div>
        </div>
    </div>

    <!-- Recent Shipments Table -->
    <div class="bg-white rounded-2xl border border-slate-200 shadow-sm overflow-hidden">
        <div class="px-6 py-4 border-b border-slate-200 flex flex-wrap items-center justify-between gap-3">
            <div>
                <h2 class="text-sm font-bold text-slate-900">Recent Shipments</h2>
                <p class="text-xs text-slate-500">Live overview of all shipments</p>
            </div>
            <div class="flex flex-wrap items-center gap-2">
                <form method="GET" action="{{ route('dashboard') }}" class="flex items-center gap-2">
                    <select name="status" onchange="this.form.submit()" class="px-3 py-1.5 rounded-lg border border-slate-300 text-xs bg-white text-slate-700 font-medium">
                        <option value="">All Statuses</option>
                        @foreach(\App\Models\Shipment::STATUSES as $st)
                            <option value="{{ $st }}" @selected(($filters['status'] ?? '') === $st)>{{ $st }}</option>
                        @endforeach
                    </select>
                    <select name="delay_status" onchange="this.form.submit()" class="px-3 py-1.5 rounded-lg border border-slate-300 text-xs bg-white text-slate-700 font-medium">
                        <option value="">Filter: All</option>
                        <option value="delayed" @selected(($filters['delay_status'] ?? '') === 'delayed')>Delayed Only</option>
                        <option value="on_time" @selected(($filters['delay_status'] ?? '') === 'on_time')>On Schedule</option>
                    </select>
                </form>
                <a href="{{ route('shipments.export', request()->only(['status', 'delay_status'])) }}"
                   class="inline-flex items-center gap-1.5 px-3 py-1.5 rounded-lg border border-slate-300 bg-white hover:bg-slate-50 text-xs font-semibold text-slate-700 transition">
                    <svg class="w-3.5 h-3.5" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M4 16v1a3 3 0 003 3h10a3 3 0 003-3v-1m-4-4l-4 4m0 0l-4-4m4 4V4"/></svg>
                    Export
                </a>
            </div>
        </div>

        <div class="overflow-x-auto">
            <table class="w-full text-left border-collapse">
                <thead>
                    <tr class="bg-slate-50 border-b border-slate-200 text-[11px] font-bold uppercase tracking-wider text-slate-500">
                        <th class="px-5 py-3">Shipment No</th>
                        <th class="px-5 py-3">Customer</th>
                        <th class="px-5 py-3">Carrier</th>
                        <th class="px-5 py-3">Origin</th>
                        <th class="px-5 py-3">Destination</th>
                        <th class="px-5 py-3">ETA</th>
                        <th class="px-5 py-3">Status</th>
                    </tr>
                </thead>
                <tbody class="divide-y divide-slate-100 text-sm">
                    @forelse($recentShipments as $shipment)
                        <tr class="hover:bg-slate-50 transition">
                            <td class="px-5 py-3.5">
                                <a href="{{ route('shipments.show', $shipment) }}" class="font-mono font-semibold text-indigo-600 hover:underline">
                                    {{ $shipment->shipment_number }}
                                </a>
                            </td>
                            <td class="px-5 py-3.5 text-slate-700">{{ $shipment->customer->name }}</td>
                            <td class="px-5 py-3.5 text-slate-700">{{ $shipment->carrier->name }}</td>
                            <td class="px-5 py-3.5 text-slate-600">{{ $shipment->originLocation->city }} ({{ $shipment->originLocation->code }})</td>
                            <td class="px-5 py-3.5 text-slate-600">{{ $shipment->destinationLocation->city }} ({{ $shipment->destinationLocation->code }})</td>
                            <td class="px-5 py-3.5 font-mono text-xs text-slate-600">
                                {{ ($shipment->estimated_arrival_at ?? $shipment->expected_arrival_at)?->format('Y-m-d') ?? '-' }}
                            </td>
                            <td class="px-5 py-3.5">
                                @if($shipment->is_delayed && $shipment->current_status !== \App\Models\Shipment::STATUS_DELIVERED)
                                    <span class="px-2.5 py-1 rounded-md text-[11px] font-bold uppercase bg-rose-100 text-rose-700">DELAYED</span>
                                @elseif($shipment->current_status === \App\Models\Shipment::STATUS_DELIVERED)
                                    <span class="px-2.5 py-1 rounded-md text-[11px] font-bold uppercase bg-emerald-100 text-emerald-700">DELIVERED</span>
                                @else
                                    <span class="px-2.5 py-1 rounded-md text-[11px] font-bold uppercase bg-blue-100 text-blue-700">{{ str_replace('_', ' ', $shipment->current_status) }}</span>
                                @endif
                            </td>
                        </tr>
                    @empty
                        <tr>
                            <td colspan="7" class="px-6 py-8 text-center text-sm text-slate-500">No shipments match the selected filter.</td>
                        </tr>
                    @endforelse
                </tbody>
            </table>
        </div>
    </div>

    <!-- Priority Exceptions -->
    <div class="bg-white rounded-2xl border border-slate-200 shadow-sm overflow-hidden">
        <div class="px-6 py-4 border-b border-slate-200 flex items-center justify-between">
            <div>
                <h2 class="text-sm font-bold text-slate-900">Priority Exceptions Requiring Attention</h2>
                <p class="text-xs text-slate-500">Ordered by severity (CRITICAL → LOW)</p>
            </div>
            <a href="{{ route('exceptions.index') }}" class="text-xs font-semibold text-indigo-600 hover:underline">Manage All Exceptions →</a>
        </div>

        <div class="divide-y divide-slate-100">
            @forelse($priorityExceptions as $ex)
                <a href="{{ route('shipments.show', $ex->shipment_id) }}" class="block px-6 py-4 hover:bg-slate-50 transition">
                    <div class="flex flex-wrap items-center justify-between gap-4">
                        <div class="flex items-center gap-3 min-w-0">
                            <span class="px-2.5 py-1 rounded-md text-[11px] font-bold uppercase
                                {{ $ex->severity === 'CRITICAL' ? 'bg-rose-100 text-rose-700' : ($ex->severity === 'HIGH' ? 'bg-orange-100 text-orange-700' : 'bg-amber-100 text-amber-700') }}">
                                {{ $ex->severity }}
                            </span>
                            <div class="min-w-0">
                                <div class="text-sm font-semibold text-slate-900 truncate">{{ $ex->title }}</div>
                                <div class="text-xs text-slate-500 mt-0.5">
                                    <span class="font-mono font-semibold text-indigo-600">{{ $ex->shipment->shipment_number }}</span>
                                    • {{ $ex->type }} • {{ $ex->shipment->originLocation->code }} → {{ $ex->shipment->destinationLocation->code }}
                                </div>
                            </div>
                        </div>
                        <div class="flex items-center gap-3">
                            <span class="px-2.5 py-1 rounded-full text-xs font-semibold bg-slate-100 text-slate-700">{{ $ex->status }}</span>
                            <span class="text-xs font-mono text-slate-400">{{ $ex->detected_at->diffForHumans() }}</span>
                        </div>
                    </div>
                </a>
            @empty
                <div class="px-6 py-8 text-center text-sm text-slate-500">No open or investigating exceptions. All corridors operating normally.</div>
            @endforelse
        </div>
    </div>
</div>
@endsection

@push('scripts')
<script src="https://cdn.jsdelivr.net/npm/chart.js@4.4.3/dist/chart.umd.min.js"></script>
<script src="https://unpkg.com/leaflet@1.9.4/dist/leaflet.js"></script>
<script>
    const statusData = @json($statusDistribution);
    new Chart(document.getElementById('statusChart'), {
        type: 'bar',
        data: {
            labels: Object.keys(statusData),
            datasets: [{
                label: 'Shipments',
                data: Object.values(statusData),
                backgroundColor: ['#94a3b8', '#6366f1', '#8b5cf6', '#2563eb', '#10b981'],
                borderRadius: 8,
            }]
        },
        options: {
            responsive: true,
            maintainAspectRatio: false,
            plugins: { legend: { display: false } },
            scales: { y: { beginAtZero: true, ticks: { precision: 0 } } }
        }
    });

    const carrierData = @json($carrierPerformance);
    const delayValues = carrierData.map(c => c.delayed > 0 ? c.delayed : 0);
    const hasDelay = delayValues.some(v => v > 0);
    new Chart(document.getElementById('carrierDelayChart'), {
        type: 'doughnut',
        data: {
            labels: hasDelay ? carrierData.map(c => c.full_name) : ['On Schedule'],
            datasets: [{
                data: hasDelay ? delayValues : [1],
                backgroundColor: hasDelay ? ['#2563eb', '#f97316', '#475569', '#6366f1', '#10b981'] : ['#e2e8f0'],
                borderWidth: 2,
                borderColor: '#ffffff',
            }]
        },
        options: {
            responsive: true,
            maintainAspectRatio: false,
            cutout: '70%',
            plugins: { legend: { display: false } }
        }
    });

    // Dashboard Live Shipment Map
    const initialMapShipments = @json($mapShipments);
    const dashMap = L.map('dashboard-map').setView([15, 60], 2);
    L.tileLayer('https://{s}.tile.openstreetmap.org/{z}/{x}/{y}.png', {
        maxZoom: 18,
        attribution: '&copy; OpenStreetMap contributors'
    }).addTo(dashMap);

    const mapLayer = L.layerGroup().addTo(dashMap);

    function renderDashboardMap(shipments, shouldFitBounds = false) {
        mapLayer.clearLayers();
        const bounds = [];

        shipments.forEach(s => {
            const originLatLng = [s.origin.lat, s.origin.lng];
            const destLatLng = [s.destination.lat, s.destination.lng];
            bounds.push(originLatLng, destLatLng);

            L.circleMarker(originLatLng, { radius: 4, color: '#4f46e5', fillColor: '#4f46e5', fillOpacity: 0.9 })
                .bindPopup(`<strong>${s.shipment_number}</strong> (${s.carrier})<br>Origin: ${s.origin.city} (${s.origin.code})<br><a href="${s.url}">View details →</a>`)
                .addTo(mapLayer);

            L.circleMarker(destLatLng, { radius: 4, color: '#10b981', fillColor: '#10b981', fillOpacity: 0.9 })
                .bindPopup(`<strong>${s.shipment_number}</strong> (${s.carrier})<br>Destination: ${s.destination.city} (${s.destination.code})<br>ETA: ${s.eta}<br><a href="${s.url}">View details →</a>`)
                .addTo(mapLayer);

            const traveledPoints = [originLatLng];
            if (Array.isArray(s.waypoints) && s.waypoints.length > 0) {
                s.waypoints.forEach(wp => {
                    const wpLatLng = [wp.lat, wp.lng];
                    traveledPoints.push(wpLatLng);
                    bounds.push(wpLatLng);
                });
            }

            if (traveledPoints.length > 1) {
                L.polyline(traveledPoints, {
                    color: s.is_delayed ? '#e11d48' : '#2563eb',
                    weight: 2.5,
                    opacity: 0.85,
                }).addTo(mapLayer);
            }

            const lastKnown = traveledPoints[traveledPoints.length - 1];
            L.polyline([lastKnown, destLatLng], {
                color: s.is_delayed ? '#f59e0b' : '#6366f1',
                weight: 2,
                opacity: 0.6,
                dashArray: '5, 5'
            }).addTo(mapLayer);

            if (s.current) {
                const curLatLng = [s.current.lat, s.current.lng];
                const isActive = s.status === 'IN_TRANSIT' || s.status === 'PICKED_UP';
                if (isActive) {
                    const icon = L.divIcon({
                        className: '',
                        html: `<div class="pulse-marker ${s.is_delayed ? 'delayed' : ''}"></div>`,
                        iconSize: [14, 14],
                        iconAnchor: [7, 7],
                    });
                    L.marker(curLatLng, { icon })
                        .bindPopup(`<strong>${s.shipment_number}</strong> • <span style="color:${s.is_delayed ? '#e11d48' : '#2563eb'}">${s.status}</span><br>${s.current.location}<br>Carrier: ${s.carrier}<br>ETA: ${s.eta}<br><a href="${s.url}">Open live timeline →</a>`)
                        .addTo(mapLayer);
                } else {
                    L.circleMarker(curLatLng, { radius: 5, color: '#0ea5e9', fillColor: '#0ea5e9', fillOpacity: 0.9 })
                        .bindPopup(`<strong>${s.shipment_number}</strong> • ${s.status}<br>${s.current.location}<br><a href="${s.url}">Open live timeline →</a>`)
                        .addTo(mapLayer);
                }
            }
        });

        if (shouldFitBounds && bounds.length > 0) {
            dashMap.fitBounds(bounds, { padding: [20, 20] });
        }
    }

    renderDashboardMap(initialMapShipments, true);

    async function refreshDashboardMap(fitBounds = false) {
        const scope = document.getElementById('map-scope-filter').value;
        try {
            const res = await fetch(`{{ route('dashboard.map-data') }}?scope=${encodeURIComponent(scope)}`, {
                headers: { 'Accept': 'application/json' }
            });
            if (!res.ok) return;
            const payload = await res.json();
            renderDashboardMap(payload.shipments || [], fitBounds);
            document.getElementById('map-updated-at').textContent = `Updated ${payload.updated_at}`;
        } catch (err) {
            // Keep existing map state if transient network error occurs
        }
    }

    document.getElementById('map-scope-filter').addEventListener('change', () => refreshDashboardMap(true));
    document.getElementById('map-refresh-btn').addEventListener('click', () => refreshDashboardMap(true));
    setInterval(() => refreshDashboardMap(false), 15000);
</script>
@endpush
