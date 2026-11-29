@extends('layouts.app')

@section('title', 'Shipments')
@section('page-title', 'Shipments Directory')

@section('content')
<div class="space-y-5">
    <!-- Multi-Criteria Search & Filter Bar -->
    <form method="GET" action="{{ route('shipments.index') }}" class="bg-white rounded-2xl border border-slate-200 p-5 shadow-sm">
        <div class="grid grid-cols-1 md:grid-cols-3 lg:grid-cols-6 gap-3">
            <div class="lg:col-span-2">
                <label class="block text-[11px] font-semibold uppercase tracking-wider text-slate-500 mb-1">Search (Number / SKU / Cargo)</label>
                <input type="text" name="search" value="{{ request('search') }}" placeholder="e.g. CT-20261120 or COF-GAYO"
                       class="w-full px-3 py-2 rounded-lg border border-slate-300 text-sm focus:ring-2 focus:ring-indigo-500 outline-none">
            </div>

            <div>
                <label class="block text-[11px] font-semibold uppercase tracking-wider text-slate-500 mb-1">Status</label>
                <select name="status" class="w-full px-3 py-2 rounded-lg border border-slate-300 text-sm bg-white">
                    <option value="">All Statuses</option>
                    @foreach($statuses as $st)
                        <option value="{{ $st }}" @selected(request('status') === $st)>{{ $st }}</option>
                    @endforeach
                </select>
            </div>

            <div>
                <label class="block text-[11px] font-semibold uppercase tracking-wider text-slate-500 mb-1">Carrier</label>
                <select name="carrier_id" class="w-full px-3 py-2 rounded-lg border border-slate-300 text-sm bg-white">
                    <option value="">All Carriers</option>
                    @foreach($carriers as $carrier)
                        <option value="{{ $carrier->id }}" @selected((string) request('carrier_id') === (string) $carrier->id)>{{ $carrier->code }} — {{ $carrier->name }}</option>
                    @endforeach
                </select>
            </div>

            <div>
                <label class="block text-[11px] font-semibold uppercase tracking-wider text-slate-500 mb-1">Origin</label>
                <select name="origin_location_id" class="w-full px-3 py-2 rounded-lg border border-slate-300 text-sm bg-white">
                    <option value="">All Origins</option>
                    @foreach($locations as $loc)
                        <option value="{{ $loc->id }}" @selected((string) request('origin_location_id') === (string) $loc->id)>{{ $loc->code }} — {{ $loc->city }}</option>
                    @endforeach
                </select>
            </div>

            <div>
                <label class="block text-[11px] font-semibold uppercase tracking-wider text-slate-500 mb-1">Destination</label>
                <select name="destination_location_id" class="w-full px-3 py-2 rounded-lg border border-slate-300 text-sm bg-white">
                    <option value="">All Destinations</option>
                    @foreach($locations as $loc)
                        <option value="{{ $loc->id }}" @selected((string) request('destination_location_id') === (string) $loc->id)>{{ $loc->code }} — {{ $loc->city }}</option>
                    @endforeach
                </select>
            </div>
        </div>

        <div class="mt-3 pt-3 border-t border-slate-100 flex flex-wrap items-end justify-between gap-3">
            <div class="flex flex-wrap items-center gap-3">
                <div>
                    <label class="block text-[11px] font-semibold uppercase tracking-wider text-slate-500 mb-1">ETA From</label>
                    <input type="date" name="date_from" value="{{ request('date_from') }}" class="px-3 py-1.5 rounded-lg border border-slate-300 text-xs">
                </div>
                <div>
                    <label class="block text-[11px] font-semibold uppercase tracking-wider text-slate-500 mb-1">ETA To</label>
                    <input type="date" name="date_to" value="{{ request('date_to') }}" class="px-3 py-1.5 rounded-lg border border-slate-300 text-xs">
                </div>
                <div>
                    <label class="block text-[11px] font-semibold uppercase tracking-wider text-slate-500 mb-1">Delay Status</label>
                    <select name="delay_status" class="px-3 py-1.5 rounded-lg border border-slate-300 text-xs bg-white">
                        <option value="">All</option>
                        <option value="delayed" @selected(request('delay_status') === 'delayed')>Delayed Only</option>
                        <option value="on_time" @selected(request('delay_status') === 'on_time')>On Schedule</option>
                    </select>
                </div>
                <div>
                    <label class="block text-[11px] font-semibold uppercase tracking-wider text-slate-500 mb-1">Sort By</label>
                    <select name="sort" class="px-3 py-1.5 rounded-lg border border-slate-300 text-xs bg-white">
                        <option value="created_at" @selected(request('sort') === 'created_at')>Newest</option>
                        <option value="expected_arrival_at" @selected(request('sort') === 'expected_arrival_at')>Expected Arrival</option>
                        <option value="delay_hours" @selected(request('sort') === 'delay_hours')>Delay Hours</option>
                        <option value="shipment_number" @selected(request('sort') === 'shipment_number')>Shipment Number</option>
                    </select>
                </div>
            </div>

            <div class="flex items-center gap-2">
                <a href="{{ route('shipments.export', request()->query()) }}" class="px-3.5 py-2 rounded-lg border border-slate-300 bg-white text-xs font-semibold text-slate-700 hover:bg-slate-50">Export CSV</a>
                <a href="{{ route('shipments.index') }}" class="px-3.5 py-2 rounded-lg border border-slate-300 text-xs font-semibold text-slate-600 hover:bg-slate-50">Reset</a>
                <button type="submit" class="px-4 py-2 rounded-lg bg-slate-900 hover:bg-slate-800 text-white text-xs font-semibold transition">Apply Filters</button>
            </div>
        </div>
    </form>

    <!-- Table -->
    <div class="bg-white rounded-2xl border border-slate-200 shadow-sm overflow-hidden">
        <div class="overflow-x-auto">
            <table class="w-full text-left border-collapse">
                <thead>
                    <tr class="bg-slate-50 border-b border-slate-200 text-[11px] font-bold uppercase tracking-wider text-slate-500">
                        <th class="px-5 py-3.5">Shipment #</th>
                        <th class="px-5 py-3.5">Route</th>
                        <th class="px-5 py-3.5">Carrier & Cargo</th>
                        <th class="px-5 py-3.5">Status</th>
                        <th class="px-5 py-3.5">ETA & Delay</th>
                        <th class="px-5 py-3.5 text-right">Actions</th>
                    </tr>
                </thead>
                <tbody class="divide-y divide-slate-100 text-sm">
                    @forelse($shipments as $shipment)
                        <tr class="hover:bg-slate-50/80 transition">
                            <td class="px-5 py-4">
                                <a href="{{ route('shipments.show', $shipment) }}" class="font-mono font-semibold text-indigo-600 hover:underline">
                                    {{ $shipment->shipment_number }}
                                </a>
                                <div class="text-xs text-slate-500 mt-0.5">{{ $shipment->customer->company_name ?? $shipment->customer->name }}</div>
                            </td>
                            <td class="px-5 py-4">
                                <div class="font-mono text-xs font-semibold text-slate-800">
                                    {{ $shipment->originLocation->code }} → {{ $shipment->destinationLocation->code }}
                                </div>
                                <div class="text-xs text-slate-500">{{ $shipment->originLocation->city }} to {{ $shipment->destinationLocation->city }}</div>
                            </td>
                            <td class="px-5 py-4">
                                <div class="text-xs font-semibold text-slate-800">{{ $shipment->carrier->name }} <span class="font-mono text-slate-400">({{ $shipment->carrier->mode }})</span></div>
                                <div class="text-xs text-slate-500 truncate max-w-[220px]">{{ $shipment->cargo_type }}</div>
                            </td>
                            <td class="px-5 py-4">
                                @if($shipment->current_status === 'IN_TRANSIT')
                                    <span class="inline-flex items-center gap-1.5 px-2.5 py-1 rounded-full text-xs font-semibold bg-blue-50 text-blue-700">
                                        <span class="w-1.5 h-1.5 rounded-full bg-blue-600 animate-pulse"></span>
                                        IN_TRANSIT
                                    </span>
                                @elseif($shipment->current_status === 'DELIVERED')
                                    <span class="inline-flex items-center px-2.5 py-1 rounded-full text-xs font-semibold bg-emerald-50 text-emerald-700">DELIVERED</span>
                                @else
                                    <span class="inline-flex items-center px-2.5 py-1 rounded-full text-xs font-semibold bg-slate-100 text-slate-700">{{ $shipment->current_status }}</span>
                                @endif
                            </td>
                            <td class="px-5 py-4">
                                <div class="font-mono text-xs text-slate-700">{{ $shipment->estimated_arrival_at->format('Y-m-d H:i') }}</div>
                                @if($shipment->is_delayed)
                                    <span class="inline-flex items-center gap-1 mt-1 px-2 py-0.5 rounded text-[11px] font-bold
                                        {{ $shipment->delay_severity === 'HIGH' ? 'bg-rose-100 text-rose-700' : ($shipment->delay_severity === 'MEDIUM' ? 'bg-amber-100 text-amber-700' : 'bg-yellow-100 text-yellow-700') }}">
                                        @if($shipment->delay_severity === 'HIGH')
                                            <span class="w-1.5 h-1.5 rounded-full bg-rose-600 animate-pulse"></span>
                                        @endif
                                        +{{ number_format($shipment->delay_hours, 1) }}h ({{ $shipment->delay_severity }})
                                    </span>
                                @else
                                    <span class="text-[11px] font-semibold text-emerald-600">On Schedule</span>
                                @endif
                            </td>
                            <td class="px-5 py-4 text-right whitespace-nowrap">
                                <a href="{{ route('shipments.show', $shipment) }}" class="px-3 py-1.5 rounded-lg bg-indigo-50 hover:bg-indigo-100 text-indigo-700 text-xs font-semibold transition">
                                    Track
                                </a>
                            </td>
                        </tr>
                    @empty
                        <tr>
                            <td colspan="6" class="px-5 py-10 text-center text-sm text-slate-500">No shipments matched your filters.</td>
                        </tr>
                    @endforelse
                </tbody>
            </table>
        </div>

        @if($shipments->hasPages())
            <div class="px-5 py-4 border-t border-slate-200 bg-slate-50">
                {{ $shipments->links() }}
            </div>
        @endif
    </div>
</div>
@endsection
