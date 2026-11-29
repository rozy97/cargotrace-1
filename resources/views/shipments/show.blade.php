@extends('layouts.app')

@section('title', $shipment->shipment_number)
@section('page-title', "Shipment {$shipment->shipment_number}")

@push('styles')
<link rel="stylesheet" href="https://unpkg.com/leaflet@1.9.4/dist/leaflet.css" crossorigin=""/>
<style>
    .leaflet-container { font-family: 'Plus Jakarta Sans', sans-serif; z-index: 10; }
</style>
@endpush

@section('content')
<div class="space-y-6">
    <!-- Top Summary Header & Action Bar -->
    <div class="bg-white rounded-2xl border border-slate-200 p-6 shadow-sm">
        <div class="flex flex-wrap items-start justify-between gap-4">
            <div>
                <div class="flex flex-wrap items-center gap-3">
                    <span class="font-mono text-2xl font-bold text-slate-900">{{ $shipment->shipment_number }}</span>
                    @if($shipment->current_status === 'IN_TRANSIT')
                        <span class="inline-flex items-center gap-1.5 px-3 py-1 rounded-full text-xs font-bold bg-blue-50 text-blue-700">
                            <span class="w-2 h-2 rounded-full bg-blue-600 animate-pulse"></span>
                            IN_TRANSIT
                        </span>
                    @elseif($shipment->current_status === 'DELIVERED')
                        <span class="inline-flex items-center px-3 py-1 rounded-full text-xs font-bold bg-emerald-50 text-emerald-700">DELIVERED (LOCKED)</span>
                    @else
                        <span class="inline-flex items-center px-3 py-1 rounded-full text-xs font-bold bg-slate-100 text-slate-700">{{ $shipment->current_status }}</span>
                    @endif

                    @if($shipment->is_delayed)
                        <span class="inline-flex items-center gap-1.5 px-3 py-1 rounded-full text-xs font-bold
                            {{ $shipment->delay_severity === 'HIGH' ? 'bg-rose-100 text-rose-700' : 'bg-amber-100 text-amber-700' }}">
                            @if($shipment->delay_severity === 'HIGH')
                                <span class="w-2 h-2 rounded-full bg-rose-600 animate-pulse"></span>
                            @endif
                            DELAYED +{{ number_format($shipment->delay_hours, 1) }}h ({{ $shipment->delay_severity }})
                        </span>
                    @endif
                </div>
                <p class="text-sm text-slate-500 mt-1.5">
                    <span class="font-semibold text-slate-700">{{ $shipment->originLocation->name }} ({{ $shipment->originLocation->code }})</span>
                    →
                    <span class="font-semibold text-slate-700">{{ $shipment->destinationLocation->name }} ({{ $shipment->destinationLocation->code }})</span>
                    • Carrier: <span class="font-semibold text-slate-700">{{ $shipment->carrier->name }}</span>
                    • Customer: <span class="font-semibold text-slate-700">{{ $shipment->customer->company_name ?? $shipment->customer->name }}</span>
                </p>
                <div class="mt-2 inline-flex items-center gap-2 px-3 py-1 rounded-lg bg-slate-100 text-xs text-slate-700">
                    <span class="font-semibold text-slate-500">Current Location:</span>
                    <span class="font-mono font-semibold text-indigo-700">{{ $shipment->latestTrackingEvent?->location_name ?? $shipment->originLocation->name }}</span>
                </div>
            </div>

            @if(auth()->user()->isAdmin() || auth()->user()->isOperator())
                <div class="flex flex-wrap items-center gap-2">
                    <button type="button" onclick="openModal('tracking-modal')" class="px-3.5 py-2 rounded-lg bg-indigo-600 hover:bg-indigo-700 text-white text-xs font-semibold shadow-sm transition">
                        + Add Tracking Event
                    </button>
                    <button type="button" onclick="openModal('exception-modal')" class="px-3.5 py-2 rounded-lg bg-rose-600 hover:bg-rose-700 text-white text-xs font-semibold shadow-sm transition">
                        ! Report Exception
                    </button>
                    <a href="{{ route('shipments.edit', $shipment) }}" class="px-3.5 py-2 rounded-lg border border-slate-300 hover:bg-slate-50 text-slate-700 text-xs font-semibold transition">
                        Edit ETA / Info
                    </a>
                    @if(auth()->user()->isAdmin())
                        <button type="button" onclick="openModal('override-modal')" class="px-3.5 py-2 rounded-lg bg-slate-900 hover:bg-slate-800 text-white text-xs font-semibold transition">
                            Admin Override
                        </button>
                    @endif
                </div>
            @endif
        </div>

        <!-- Visual Horizontal Lifecycle Stepper -->
        @php
            $statuses = \App\Models\Shipment::STATUSES;
            $currentIndex = array_search($shipment->current_status, $statuses, true);
        @endphp
        <div class="mt-6 pt-5 border-t border-slate-100">
            <div class="grid grid-cols-5 gap-2">
                @foreach($statuses as $idx => $st)
                    @php
                        $isDone = $idx < $currentIndex || ($shipment->current_status === 'DELIVERED' && $idx === $currentIndex);
                        $isCurrent = $idx === $currentIndex && $shipment->current_status !== 'DELIVERED';
                    @endphp
                    <div class="relative">
                        <div class="h-1.5 rounded-full {{ $isDone ? 'bg-emerald-500' : ($isCurrent ? 'bg-indigo-600' : 'bg-slate-200') }}"></div>
                        <div class="mt-2 flex items-center gap-1.5">
                            <span class="text-[11px] font-mono font-bold {{ $isDone ? 'text-emerald-700' : ($isCurrent ? 'text-indigo-700' : 'text-slate-400') }}">
                                {{ $st }}
                            </span>
                        </div>
                    </div>
                @endforeach
            </div>
        </div>
    </div>

    <!-- Split Screen Layout -->
    <div class="grid grid-cols-1 xl:grid-cols-12 gap-6 items-start">
        <!-- Left Column (7 cols): ETA Rule, Weather, Items, Exceptions, Timeline -->
        <div class="xl:col-span-7 space-y-6">
            <!-- Deterministic ETA & Weather Cards -->
            <div class="grid grid-cols-1 md:grid-cols-2 gap-4">
                <!-- ETA & Delay Card -->
                <div class="bg-white rounded-2xl border border-slate-200 p-5 shadow-sm">
                    <div class="flex items-center justify-between mb-3">
                        <h3 class="text-xs font-bold uppercase tracking-wider text-slate-500">Deterministic ETA & Delay Rule</h3>
                        <span class="px-2 py-0.5 rounded text-[10px] font-mono font-bold {{ $shipment->is_delayed ? 'bg-amber-100 text-amber-800' : 'bg-emerald-100 text-emerald-800' }}">
                            {{ $shipment->delay_severity }}
                        </span>
                    </div>
                    <div class="space-y-2 text-xs">
                        <div class="flex justify-between">
                            <span class="text-slate-500">Expected Arrival (SLA):</span>
                            <span class="font-mono font-semibold text-slate-800">{{ $shipment->expected_arrival_at->format('Y-m-d H:i') }}</span>
                        </div>
                        <div class="flex justify-between">
                            <span class="text-slate-500">Estimated Arrival (ETA):</span>
                            <span class="font-mono font-semibold text-slate-800">{{ $shipment->estimated_arrival_at->format('Y-m-d H:i') }}</span>
                        </div>
                        <div class="pt-2 border-t border-slate-100 text-slate-600 leading-relaxed">
                            {{ $shipment->delay_reason ?? 'On schedule.' }}
                        </div>
                    </div>
                </div>

                <!-- Live Operational Weather Context (Open-Meteo) -->
                <div class="bg-white rounded-2xl border border-slate-200 p-5 shadow-sm">
                    <div class="flex items-center justify-between mb-3">
                        <h3 class="text-xs font-bold uppercase tracking-wider text-slate-500">Live Operational Weather Context</h3>
                        <span class="text-[10px] font-mono text-slate-400">Open-Meteo</span>
                    </div>
                    @if($weather['available'] ?? false)
                        <div class="text-xs font-semibold text-slate-700 mb-2">{{ $weatherLocationLabel }}</div>
                        <div class="flex items-baseline gap-4">
                            <div class="text-2xl font-extrabold text-slate-900">{{ $weather['temperature_c'] }}°C</div>
                            <div class="text-xs text-slate-600">
                                <div class="font-semibold">{{ $weather['condition'] }}</div>
                                <div class="font-mono">Wind: {{ $weather['wind_speed_kmh'] }} km/h</div>
                            </div>
                        </div>
                        <p class="mt-3 pt-2 border-t border-slate-100 text-[11px] text-slate-400 italic">
                            {{ $weather['note'] }}
                        </p>
                    @else
                        <div class="py-4">
                            <span class="inline-flex items-center gap-1.5 px-3 py-1.5 rounded-lg bg-slate-100 text-slate-600 text-xs font-medium">
                                {{ $weather['message'] ?? 'Weather data temporarily unavailable' }}
                            </span>
                        </div>
                    @endif
                </div>
            </div>

            <!-- Cargo Items -->
            <div class="bg-white rounded-2xl border border-slate-200 shadow-sm overflow-hidden">
                <div class="px-5 py-3.5 border-b border-slate-200 flex items-center justify-between">
                    <h3 class="text-xs font-bold uppercase tracking-wider text-slate-600">Cargo Manifest ({{ $shipment->items->count() }} items)</h3>
                    <span class="font-mono text-xs text-slate-500">{{ number_format($shipment->total_weight_kg, 1) }} kg • {{ number_format($shipment->total_volume_cbm, 2) }} CBM</span>
                </div>
                <table class="w-full text-left text-xs">
                    <thead class="bg-slate-50 text-slate-500 border-b border-slate-200">
                        <tr>
                            <th class="px-5 py-2.5">SKU</th>
                            <th class="px-5 py-2.5">Description</th>
                            <th class="px-5 py-2.5">HS Code</th>
                            <th class="px-5 py-2.5 text-right">Qty</th>
                            <th class="px-5 py-2.5 text-right">Weight (kg)</th>
                        </tr>
                    </thead>
                    <tbody class="divide-y divide-slate-100">
                        @forelse($shipment->items as $item)
                            <tr>
                                <td class="px-5 py-2.5 font-mono font-semibold text-slate-800">{{ $item->sku }}</td>
                                <td class="px-5 py-2.5 text-slate-600">{{ $item->description }}</td>
                                <td class="px-5 py-2.5 font-mono text-slate-500">{{ $item->hs_code ?? '—' }}</td>
                                <td class="px-5 py-2.5 text-right font-mono">{{ $item->quantity }}</td>
                                <td class="px-5 py-2.5 text-right font-mono">{{ number_format($item->weight_kg, 1) }}</td>
                            </tr>
                        @empty
                            <tr><td colspan="5" class="px-5 py-4 text-center text-slate-400">No itemized cargo manifest recorded.</td></tr>
                        @endforelse
                    </tbody>
                </table>
            </div>

            <!-- Exceptions List -->
            @if($shipment->exceptions->isNotEmpty())
                <div class="bg-white rounded-2xl border border-slate-200 p-5 shadow-sm space-y-3">
                    <h3 class="text-xs font-bold uppercase tracking-wider text-slate-600">Shipment Exceptions ({{ $shipment->exceptions->count() }})</h3>
                    @foreach($shipment->exceptions as $ex)
                        <div class="p-4 rounded-xl border {{ $ex->status === 'RESOLVED' ? 'bg-slate-50 border-slate-200' : 'bg-rose-50/70 border-rose-200' }}">
                            <div class="flex flex-wrap items-center justify-between gap-2">
                                <div class="flex items-center gap-2">
                                    <span class="px-2 py-0.5 rounded text-[10px] font-bold bg-rose-600 text-white">{{ $ex->severity }}</span>
                                    <span class="font-mono text-xs font-bold text-slate-800">{{ $ex->type }}</span>
                                    <span class="text-xs font-semibold text-slate-900">— {{ $ex->title }}</span>
                                </div>
                                <div class="flex items-center gap-2">
                                    <span class="px-2 py-0.5 rounded-full text-[11px] font-bold {{ $ex->status === 'RESOLVED' ? 'bg-emerald-100 text-emerald-700' : 'bg-amber-100 text-amber-800' }}">{{ $ex->status }}</span>
                                    @if((auth()->user()->isAdmin() || auth()->user()->isOperator()) && $ex->status !== 'RESOLVED')
                                        <button type="button" onclick="openResolveModal({{ $ex->id }}, '{{ $ex->status }}')"
                                                class="px-2.5 py-1 rounded bg-slate-900 text-white text-[11px] font-semibold">
                                            Update / Resolve
                                        </button>
                                    @endif
                                </div>
                            </div>
                            <p class="text-xs text-slate-600 mt-1.5">{{ $ex->description }}</p>
                            @if($ex->resolution_notes)
                                <p class="text-xs text-emerald-700 mt-1.5 font-medium">Resolution: {{ $ex->resolution_notes }}</p>
                            @endif
                        </div>
                    @endforeach
                </div>
            @endif

            <!-- Vertical Chronological Tracking Timeline (Append-Only) -->
            <div class="bg-white rounded-2xl border border-slate-200 p-6 shadow-sm">
                <h3 class="text-xs font-bold uppercase tracking-wider text-slate-600 mb-5">Chronological Tracking Timeline</h3>
                <div class="relative pl-6 border-l-2 border-slate-200 space-y-6">
                    @foreach($shipment->trackingEvents as $event)
                        @php $isEx = $event->status === 'EXCEPTION_LOGGED'; @endphp
                        <div class="relative">
                            <span class="absolute -left-[31px] top-1 w-3.5 h-3.5 rounded-full border-2 border-white shadow
                                {{ $isEx ? 'bg-rose-600' : ($event->status === 'DELIVERED' ? 'bg-emerald-500' : 'bg-indigo-600') }}">
                            </span>
                            <div class="p-3.5 rounded-xl border {{ $isEx ? 'bg-rose-50 border-rose-200' : 'bg-slate-50/70 border-slate-200' }}">
                                <div class="flex flex-wrap items-center justify-between gap-2">
                                    <span class="px-2 py-0.5 rounded text-[11px] font-mono font-bold {{ $isEx ? 'bg-rose-600 text-white' : 'bg-indigo-100 text-indigo-800' }}">
                                        {{ $event->status }}
                                    </span>
                                    <span class="font-mono text-[11px] text-slate-500">{{ $event->occurred_at->format('Y-m-d H:i') }} UTC</span>
                                </div>
                                <div class="text-xs font-semibold text-slate-800 mt-2">{{ $event->location_name }}</div>
                                <p class="text-xs text-slate-600 mt-1">{{ $event->description }}</p>
                                @if($event->latitude && $event->longitude)
                                    <div class="text-[10px] font-mono text-slate-400 mt-1.5">
                                        Coords: {{ $event->latitude }}, {{ $event->longitude }} • By {{ $event->creator->name ?? 'System' }}
                                    </div>
                                @endif
                            </div>
                        </div>
                    @endforeach
                </div>
            </div>
        </div>

        <!-- Right Column (5 cols): Sticky Interactive Leaflet Map -->
        <div class="xl:col-span-5 xl:sticky xl:top-20 space-y-4">
            <div class="bg-white rounded-2xl border border-slate-200 p-4 shadow-sm">
                <div class="flex flex-wrap items-center justify-between gap-2 mb-3">
                    <div>
                        <h3 class="text-xs font-bold uppercase tracking-wider text-slate-600">Live Corridor Map</h3>
                        <p class="text-[11px] text-slate-400">Green: Origin • Blue: Checkpoints • Red: Destination</p>
                    </div>
                    <div class="flex items-center gap-1.5">
                        <button type="button" onclick="fitRouteBounds()" class="px-2.5 py-1 rounded bg-slate-100 hover:bg-slate-200 text-[11px] font-semibold text-slate-700">Fit Route</button>
                        <button type="button" onclick="focusOrigin()" class="px-2.5 py-1 rounded bg-emerald-50 hover:bg-emerald-100 text-[11px] font-semibold text-emerald-700">Origin</button>
                        <button type="button" onclick="focusDestination()" class="px-2.5 py-1 rounded bg-rose-50 hover:bg-rose-100 text-[11px] font-semibold text-rose-700">Dest</button>
                    </div>
                </div>
                <div id="shipment-map" class="w-full h-[460px] rounded-xl border border-slate-200"></div>
            </div>
        </div>
    </div>
</div>

<!-- Add Tracking Event Modal -->
<div id="tracking-modal" class="hidden fixed inset-0 bg-slate-900/60 backdrop-blur-sm z-50 flex items-center justify-center p-4">
    <div class="bg-white rounded-2xl max-w-lg w-full p-6 shadow-2xl">
        <div class="flex items-center justify-between mb-4">
            <h3 class="text-base font-bold text-slate-900">Record Tracking Event</h3>
            <button type="button" onclick="closeModal('tracking-modal')" class="text-slate-400 hover:text-slate-700 text-lg">&times;</button>
        </div>
        <form method="POST" action="{{ route('shipments.tracking.store', $shipment) }}" class="space-y-4">
            @csrf
            <div class="grid grid-cols-2 gap-3">
                <div>
                    <label class="block text-xs font-semibold text-slate-700 mb-1">Event Status *</label>
                    <select name="status" required class="w-full px-3 py-2 rounded-lg border border-slate-300 text-sm bg-white">
                        @if($shipment->nextStatus())
                            <option value="{{ $shipment->nextStatus() }}">Next: {{ $shipment->nextStatus() }}</option>
                        @endif
                        <option value="{{ $shipment->current_status }}">Checkpoint: {{ $shipment->current_status }}</option>
                    </select>
                </div>
                <div>
                    <label class="block text-xs font-semibold text-slate-700 mb-1">Occurred At *</label>
                    <input type="datetime-local" name="occurred_at" value="{{ now()->format('Y-m-d\TH:i') }}" required class="w-full px-3 py-2 rounded-lg border border-slate-300 text-sm">
                </div>
            </div>
            <div>
                <label class="block text-xs font-semibold text-slate-700 mb-1">Hub / Port Location</label>
                <select name="location_id" class="w-full px-3 py-2 rounded-lg border border-slate-300 text-sm bg-white">
                    <option value="">-- Custom / Manual Coordinates --</option>
                    @foreach($locations as $loc)
                        <option value="{{ $loc->id }}">{{ $loc->code }} — {{ $loc->name }} ({{ $loc->city }})</option>
                    @endforeach
                </select>
            </div>
            <div>
                <label class="block text-xs font-semibold text-slate-700 mb-1">Location Name (if custom)</label>
                <input type="text" name="location_name" placeholder="e.g. Suez Canal Anchorage" class="w-full px-3 py-2 rounded-lg border border-slate-300 text-sm">
            </div>
            <div>
                <label class="block text-xs font-semibold text-slate-700 mb-1">Description *</label>
                <textarea name="description" rows="2" required placeholder="Describe checkpoint progress..." class="w-full px-3 py-2 rounded-lg border border-slate-300 text-sm"></textarea>
            </div>
            <div class="flex justify-end gap-2 pt-2">
                <button type="button" onclick="closeModal('tracking-modal')" class="px-4 py-2 rounded-lg border border-slate-300 text-xs font-semibold">Cancel</button>
                <button type="submit" class="px-4 py-2 rounded-lg bg-indigo-600 text-white text-xs font-semibold">Save Event</button>
            </div>
        </form>
    </div>
</div>

<!-- Report Exception Modal -->
<div id="exception-modal" class="hidden fixed inset-0 bg-slate-900/60 backdrop-blur-sm z-50 flex items-center justify-center p-4">
    <div class="bg-white rounded-2xl max-w-lg w-full p-6 shadow-2xl">
        <div class="flex items-center justify-between mb-4">
            <h3 class="text-base font-bold text-slate-900">Report Shipment Exception</h3>
            <button type="button" onclick="closeModal('exception-modal')" class="text-slate-400 hover:text-slate-700 text-lg">&times;</button>
        </div>
        <form method="POST" action="{{ route('shipments.exceptions.store', $shipment) }}" class="space-y-4">
            @csrf
            <div class="grid grid-cols-2 gap-3">
                <div>
                    <label class="block text-xs font-semibold text-slate-700 mb-1">Exception Type *</label>
                    <select name="type" required class="w-full px-3 py-2 rounded-lg border border-slate-300 text-sm bg-white">
                        @foreach(\App\Models\ShipmentException::TYPES as $type)
                            <option value="{{ $type }}">{{ $type }}</option>
                        @endforeach
                    </select>
                </div>
                <div>
                    <label class="block text-xs font-semibold text-slate-700 mb-1">Severity *</label>
                    <select name="severity" required class="w-full px-3 py-2 rounded-lg border border-slate-300 text-sm bg-white">
                        @foreach(\App\Models\ShipmentException::SEVERITIES as $sev)
                            <option value="{{ $sev }}">{{ $sev }}</option>
                        @endforeach
                    </select>
                </div>
            </div>
            <div>
                <label class="block text-xs font-semibold text-slate-700 mb-1">Title *</label>
                <input type="text" name="title" required placeholder="Brief summary of the issue" class="w-full px-3 py-2 rounded-lg border border-slate-300 text-sm">
            </div>
            <div>
                <label class="block text-xs font-semibold text-slate-700 mb-1">Description *</label>
                <textarea name="description" rows="3" required class="w-full px-3 py-2 rounded-lg border border-slate-300 text-sm"></textarea>
            </div>
            <div class="flex justify-end gap-2 pt-2">
                <button type="button" onclick="closeModal('exception-modal')" class="px-4 py-2 rounded-lg border border-slate-300 text-xs font-semibold">Cancel</button>
                <button type="submit" class="px-4 py-2 rounded-lg bg-rose-600 text-white text-xs font-semibold">Log Exception</button>
            </div>
        </form>
    </div>
</div>

<!-- Resolve Exception Modal -->
<div id="resolve-modal" class="hidden fixed inset-0 bg-slate-900/60 backdrop-blur-sm z-50 flex items-center justify-center p-4">
    <div class="bg-white rounded-2xl max-w-md w-full p-6 shadow-2xl">
        <div class="flex items-center justify-between mb-4">
            <h3 class="text-base font-bold text-slate-900">Update Exception Status</h3>
            <button type="button" onclick="closeModal('resolve-modal')" class="text-slate-400 hover:text-slate-700 text-lg">&times;</button>
        </div>
        <form id="resolve-form" method="POST" action="" class="space-y-4">
            @csrf
            @method('PATCH')
            <div>
                <label class="block text-xs font-semibold text-slate-700 mb-1">Status *</label>
                <select id="resolve-status" name="status" required class="w-full px-3 py-2 rounded-lg border border-slate-300 text-sm bg-white">
                    <option value="INVESTIGATING">INVESTIGATING</option>
                    <option value="RESOLVED">RESOLVED</option>
                </select>
            </div>
            <div>
                <label class="block text-xs font-semibold text-slate-700 mb-1">Resolution Notes</label>
                <textarea name="resolution_notes" rows="3" class="w-full px-3 py-2 rounded-lg border border-slate-300 text-sm" placeholder="Document root cause and resolution steps..."></textarea>
            </div>
            <div class="flex justify-end gap-2">
                <button type="button" onclick="closeModal('resolve-modal')" class="px-4 py-2 rounded-lg border border-slate-300 text-xs font-semibold">Cancel</button>
                <button type="submit" class="px-4 py-2 rounded-lg bg-slate-900 text-white text-xs font-semibold">Save Update</button>
            </div>
        </form>
    </div>
</div>

<!-- Admin Special Override Modal -->
@if(auth()->user()->isAdmin())
<div id="override-modal" class="hidden fixed inset-0 bg-slate-900/60 backdrop-blur-sm z-50 flex items-center justify-center p-4">
    <div class="bg-white rounded-2xl max-w-md w-full p-6 shadow-2xl">
        <div class="flex items-center justify-between mb-4">
            <h3 class="text-base font-bold text-slate-900">Administrator Special Status Override</h3>
            <button type="button" onclick="closeModal('override-modal')" class="text-slate-400 hover:text-slate-700 text-lg">&times;</button>
        </div>
        <form method="POST" action="{{ route('shipments.override-status', $shipment) }}" class="space-y-4">
            @csrf
            <div>
                <label class="block text-xs font-semibold text-slate-700 mb-1">Target Status *</label>
                <select name="status" required class="w-full px-3 py-2 rounded-lg border border-slate-300 text-sm bg-white">
                    @foreach(\App\Models\Shipment::STATUSES as $st)
                        <option value="{{ $st }}" @selected($shipment->current_status === $st)>{{ $st }}</option>
                    @endforeach
                </select>
            </div>
            <div>
                <label class="block text-xs font-semibold text-slate-700 mb-1">Mandatory Audit Reason *</label>
                <textarea name="reason" rows="3" required minlength="5" placeholder="Explain why this status override is required..." class="w-full px-3 py-2 rounded-lg border border-slate-300 text-sm"></textarea>
            </div>
            <div class="flex justify-end gap-2">
                <button type="button" onclick="closeModal('override-modal')" class="px-4 py-2 rounded-lg border border-slate-300 text-xs font-semibold">Cancel</button>
                <button type="submit" class="px-4 py-2 rounded-lg bg-slate-900 text-white text-xs font-semibold">Confirm Override</button>
            </div>
        </form>
    </div>
</div>
@endif
@endsection

@push('scripts')
<script src="https://unpkg.com/leaflet@1.9.4/dist/leaflet.js" crossorigin=""></script>
<script>
    function openModal(id) { document.getElementById(id).classList.remove('hidden'); }
    function closeModal(id) { document.getElementById(id).classList.add('hidden'); }
    function openResolveModal(exceptionId, currentStatus) {
        const form = document.getElementById('resolve-form');
        form.action = `/exceptions/${exceptionId}`;
        document.getElementById('resolve-status').value = currentStatus === 'OPEN' ? 'INVESTIGATING' : 'RESOLVED';
        openModal('resolve-modal');
    }

    const origin = {
        lat: {{ $shipment->originLocation->latitude }},
        lng: {{ $shipment->originLocation->longitude }},
        name: @json($shipment->originLocation->name . ' (' . $shipment->originLocation->code . ')')
    };
    const destination = {
        lat: {{ $shipment->destinationLocation->latitude }},
        lng: {{ $shipment->destinationLocation->longitude }},
        name: @json($shipment->destinationLocation->name . ' (' . $shipment->destinationLocation->code . ')')
    };
    @php
        $mapEvents = $shipment->trackingEvents
            ->filter(fn($e) => $e->latitude && $e->longitude)
            ->map(fn($e) => [
                'lat' => $e->latitude,
                'lng' => $e->longitude,
                'status' => $e->status,
                'location' => $e->location_name,
                'time' => $e->occurred_at->format('Y-m-d H:i'),
                'description' => $e->description,
            ])
            ->values();
    @endphp
    const events = @json($mapEvents);

    const map = L.map('shipment-map').setView([origin.lat, origin.lng], 4);
    L.tileLayer('https://{s}.tile.openstreetmap.org/{z}/{x}/{y}.png', {
        maxZoom: 18,
        attribution: '&copy; <a href="https://www.openstreetmap.org/copyright">OpenStreetMap</a> contributors'
    }).addTo(map);

    const createDotIcon = (color) => L.divIcon({
        className: 'custom-marker',
        html: `<div style="width:14px;height:14px;border-radius:9999px;background:${color};border:2.5px solid #fff;box-shadow:0 2px 6px rgba(0,0,0,0.35);"></div>`,
        iconSize: [14, 14],
        iconAnchor: [7, 7]
    });

    const routePoints = [[origin.lat, origin.lng]];

    L.marker([origin.lat, origin.lng], { icon: createDotIcon('#10b981') })
        .addTo(map)
        .bindPopup(`<strong>ORIGIN</strong><br>${origin.name}`);

    events.forEach(ev => {
        routePoints.push([ev.lat, ev.lng]);
        const color = ev.status === 'EXCEPTION_LOGGED' ? '#f59e0b' : '#2563eb';
        L.marker([ev.lat, ev.lng], { icon: createDotIcon(color) })
            .addTo(map)
            .bindPopup(`<strong>${ev.status}</strong><br><small>${ev.time} UTC</small><br>${ev.location}<br><em>${ev.description}</em>`);
    });

    routePoints.push([destination.lat, destination.lng]);
    L.marker([destination.lat, destination.lng], { icon: createDotIcon('#ef4444') })
        .addTo(map)
        .bindPopup(`<strong>DESTINATION</strong><br>${destination.name}`);

    L.polyline(routePoints, { color: '#4f46e5', weight: 3, dashArray: '6, 6', opacity: 0.85 }).addTo(map);

    function fitRouteBounds() {
        map.fitBounds(L.latLngBounds(routePoints), { padding: [40, 40] });
    }
    function focusOrigin() { map.setView([origin.lat, origin.lng], 7); }
    function focusDestination() { map.setView([destination.lat, destination.lng], 7); }

    fitRouteBounds();
</script>
@endpush
