@extends('layouts.app')

@section('title', 'Tracking')
@section('page-title', 'Global Tracking Timeline')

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
    <!-- Live Corridor Map -->
    <div class="bg-white rounded-2xl border border-slate-200 p-6 shadow-sm">
        <div class="flex flex-wrap items-center justify-between gap-3 mb-4">
            <div>
                <div class="flex items-center gap-2">
                    <h2 class="text-sm font-bold text-slate-900">Live Global Shipment Map</h2>
                    <span class="inline-flex items-center gap-1 px-2 py-0.5 rounded-full bg-emerald-50 text-emerald-700 text-[10px] font-bold">
                        <span class="w-1.5 h-1.5 rounded-full bg-emerald-500 animate-pulse"></span>
                        LIVE
                    </span>
                </div>
                <p class="text-xs text-slate-500">Auto-refreshes every 15s • <span id="tracking-map-updated">Updated {{ now()->format('H:i:s') }}</span></p>
            </div>
            <div class="flex items-center gap-2">
                <select id="tracking-map-scope" class="px-3 py-1.5 rounded-lg border border-slate-300 text-xs bg-white text-slate-700 font-medium">
                    <option value="all">All Corridors</option>
                    <option value="active">In Transit / Picked Up</option>
                    <option value="delayed">Delayed Only</option>
                </select>
                <button type="button" id="tracking-map-refresh" class="px-3 py-1.5 rounded-lg border border-slate-300 hover:bg-slate-50 text-xs font-semibold text-slate-700">Refresh</button>
            </div>
        </div>
        <div id="tracking-live-map" class="h-80 w-full rounded-xl border border-slate-200 z-10"></div>
    </div>
    <!-- Filter & Quick Jump -->
    <form method="GET" action="{{ route('tracking.index') }}" class="bg-white rounded-2xl border border-slate-200 p-5 shadow-sm flex flex-wrap items-end justify-between gap-4">
        <div class="flex flex-wrap items-end gap-3 flex-1">
            <div class="min-w-[220px] flex-1">
                <label class="block text-[11px] font-semibold uppercase tracking-wider text-slate-500 mb-1">Search Shipment # / Location / Description</label>
                <input type="text" name="search" value="{{ request('search') }}" placeholder="e.g. CT-2026 or Singapore"
                       class="w-full px-3 py-2 rounded-lg border border-slate-300 text-sm focus:ring-2 focus:ring-indigo-500 outline-none">
            </div>
            <div>
                <label class="block text-[11px] font-semibold uppercase tracking-wider text-slate-500 mb-1">Status</label>
                <select name="status" class="px-3 py-2 rounded-lg border border-slate-300 text-sm bg-white">
                    <option value="">All Statuses</option>
                    @foreach($statuses as $st)
                        <option value="{{ $st }}" @selected(request('status') === $st)>{{ $st }}</option>
                    @endforeach
                </select>
            </div>
        </div>
        <div class="flex items-center gap-2">
            <a href="{{ route('tracking.index') }}" class="px-3.5 py-2 rounded-lg border border-slate-300 text-xs font-semibold text-slate-600 hover:bg-slate-50">Reset</a>
            <button type="submit" class="px-4 py-2 rounded-lg bg-slate-900 hover:bg-slate-800 text-white text-xs font-semibold">Filter Events</button>
        </div>
    </form>

    <!-- Active Shipments Quick Links -->
    <div class="bg-white rounded-2xl border border-slate-200 p-5 shadow-sm">
        <h2 class="text-xs font-bold uppercase tracking-wider text-slate-500 mb-3">Quick Jump to Shipment Map & Timeline</h2>
        <div class="flex flex-wrap gap-2">
            @forelse($activeShipments as $ship)
                <a href="{{ route('shipments.show', $ship) }}"
                   class="inline-flex items-center gap-2 px-3 py-1.5 rounded-lg border border-slate-200 hover:border-indigo-300 hover:bg-indigo-50/50 text-xs transition">
                    <span class="font-mono font-bold text-indigo-600">{{ $ship->shipment_number }}</span>
                    <span class="text-slate-500">{{ $ship->originLocation->code }} → {{ $ship->destinationLocation->code }}</span>
                    <span class="px-1.5 py-0.5 rounded text-[10px] font-semibold bg-slate-100 text-slate-700">{{ $ship->current_status }}</span>
                </a>
            @empty
                <span class="text-xs text-slate-500">No shipments available.</span>
            @endforelse
        </div>
    </div>

    <!-- Chronological Events Table -->
    <div class="bg-white rounded-2xl border border-slate-200 shadow-sm overflow-hidden">
        <div class="px-6 py-4 border-b border-slate-200">
            <h2 class="text-sm font-bold text-slate-900">Recorded Tracking Events (Append-Only)</h2>
            <p class="text-xs text-slate-500">Historical movement checkpoints ordered from newest to oldest</p>
        </div>
        <div class="overflow-x-auto">
            <table class="w-full text-left border-collapse">
                <thead>
                    <tr class="bg-slate-50 border-b border-slate-200 text-[11px] font-bold uppercase tracking-wider text-slate-500">
                        <th class="px-5 py-3">Occurred At</th>
                        <th class="px-5 py-3">Shipment #</th>
                        <th class="px-5 py-3">Status</th>
                        <th class="px-5 py-3">Location</th>
                        <th class="px-5 py-3">Description</th>
                        <th class="px-5 py-3">Recorded By</th>
                    </tr>
                </thead>
                <tbody class="divide-y divide-slate-100 text-sm">
                    @forelse($events as $event)
                        <tr class="hover:bg-slate-50">
                            <td class="px-5 py-3.5 font-mono text-xs text-slate-600">{{ $event->occurred_at->format('Y-m-d H:i') }}</td>
                            <td class="px-5 py-3.5">
                                <a href="{{ route('shipments.show', $event->shipment_id) }}" class="font-mono font-semibold text-indigo-600 hover:underline">
                                    {{ $event->shipment->shipment_number }}
                                </a>
                            </td>
                            <td class="px-5 py-3.5">
                                <span class="px-2 py-0.5 rounded-md text-[11px] font-bold uppercase bg-blue-50 text-blue-700">{{ $event->status }}</span>
                            </td>
                            <td class="px-5 py-3.5 text-slate-700">{{ $event->location_name }}</td>
                            <td class="px-5 py-3.5 text-slate-600 max-w-md">{{ $event->description }}</td>
                            <td class="px-5 py-3.5 text-xs text-slate-500">{{ $event->creator?->name ?? 'System' }}</td>
                        </tr>
                    @empty
                        <tr>
                            <td colspan="6" class="px-6 py-8 text-center text-sm text-slate-500">No tracking events found.</td>
                        </tr>
                    @endforelse
                </tbody>
            </table>
        </div>
        <div class="p-4 border-t border-slate-100">{{ $events->links() }}</div>
    </div>
</div>
@endsection

@push('scripts')
<script src="https://unpkg.com/leaflet@1.9.4/dist/leaflet.js"></script>
<script>
    const trackingMap = L.map('tracking-live-map').setView([15, 60], 2);
    L.tileLayer('https://{s}.tile.openstreetmap.org/{z}/{x}/{y}.png', {
        maxZoom: 18,
        attribution: '&copy; OpenStreetMap contributors'
    }).addTo(trackingMap);

    const trackingLayer = L.layerGroup().addTo(trackingMap);

    function renderTrackingMap(shipments, shouldFitBounds = false) {
        trackingLayer.clearLayers();
        const bounds = [];

        shipments.forEach(s => {
            const originLatLng = [s.origin.lat, s.origin.lng];
            const destLatLng = [s.destination.lat, s.destination.lng];
            bounds.push(originLatLng, destLatLng);

            L.circleMarker(originLatLng, { radius: 5, color: '#4f46e5', fillColor: '#4f46e5', fillOpacity: 0.9 })
                .bindPopup(`<strong>${s.shipment_number}</strong> (${s.carrier})<br>Origin: ${s.origin.city} (${s.origin.code})<br><a href="${s.url}">View details →</a>`)
                .addTo(trackingLayer);

            L.circleMarker(destLatLng, { radius: 5, color: '#10b981', fillColor: '#10b981', fillOpacity: 0.9 })
                .bindPopup(`<strong>${s.shipment_number}</strong> (${s.carrier})<br>Destination: ${s.destination.city} (${s.destination.code})<br>ETA: ${s.eta}<br><a href="${s.url}">View details →</a>`)
                .addTo(trackingLayer);

            const traveledPoints = [originLatLng];
            if (Array.isArray(s.waypoints)) {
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
                }).addTo(trackingLayer);
            }

            const lastKnown = traveledPoints[traveledPoints.length - 1];
            L.polyline([lastKnown, destLatLng], {
                color: s.is_delayed ? '#f59e0b' : '#6366f1',
                weight: 2,
                opacity: 0.6,
                dashArray: '5, 5'
            }).addTo(trackingLayer);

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
                        .bindPopup(`<strong>${s.shipment_number}</strong> • ${s.status}<br>${s.current.location}<br>Carrier: ${s.carrier}<br>ETA: ${s.eta}<br><a href="${s.url}">Open shipment →</a>`)
                        .addTo(trackingLayer);
                } else {
                    L.circleMarker(curLatLng, { radius: 5, color: '#0ea5e9', fillColor: '#0ea5e9', fillOpacity: 0.9 })
                        .bindPopup(`<strong>${s.shipment_number}</strong> • ${s.status}<br>${s.current.location}<br><a href="${s.url}">Open shipment →</a>`)
                        .addTo(trackingLayer);
                }
            }
        });

        if (shouldFitBounds && bounds.length > 0) {
            trackingMap.fitBounds(bounds, { padding: [24, 24] });
        }
    }

    renderTrackingMap(@json($mapShipments), true);

    async function refreshTrackingMap(fitBounds = false) {
        const scope = document.getElementById('tracking-map-scope').value;
        try {
            const res = await fetch(`{{ route('dashboard.map-data') }}?scope=${encodeURIComponent(scope)}`, {
                headers: { 'Accept': 'application/json' }
            });
            if (!res.ok) return;
            const payload = await res.json();
            renderTrackingMap(payload.shipments || [], fitBounds);
            document.getElementById('tracking-map-updated').textContent = `Updated ${payload.updated_at}`;
        } catch (err) {
            // Keep existing map state
        }
    }

    document.getElementById('tracking-map-scope').addEventListener('change', () => refreshTrackingMap(true));
    document.getElementById('tracking-map-refresh').addEventListener('click', () => refreshTrackingMap(true));
    setInterval(() => refreshTrackingMap(false), 15000);
</script>
@endpush
