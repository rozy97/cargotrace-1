@extends('layouts.app')

@section('title', 'Create Shipment')
@section('page-title', 'Create New Shipment')

@section('content')
<form method="POST" action="{{ route('shipments.store') }}" class="max-w-4xl space-y-6">
    @csrf

    <div class="bg-white rounded-2xl border border-slate-200 p-6 shadow-sm space-y-5">
        <h2 class="text-sm font-bold text-slate-900 border-b border-slate-100 pb-3">1. Parties, Carrier & Route</h2>

        <div class="grid grid-cols-1 md:grid-cols-2 gap-4">
            <div>
                <label class="block text-xs font-semibold text-slate-700 mb-1">Customer *</label>
                <select name="customer_id" required class="w-full px-3.5 py-2.5 rounded-lg border border-slate-300 text-sm bg-white">
                    @foreach($customers as $customer)
                        <option value="{{ $customer->id }}" @selected(old('customer_id') == $customer->id)>{{ $customer->name }} ({{ $customer->company_name ?? $customer->email }})</option>
                    @endforeach
                </select>
            </div>
            <div>
                <label class="block text-xs font-semibold text-slate-700 mb-1">Carrier *</label>
                <select name="carrier_id" required class="w-full px-3.5 py-2.5 rounded-lg border border-slate-300 text-sm bg-white">
                    @foreach($carriers as $carrier)
                        <option value="{{ $carrier->id }}" @selected(old('carrier_id') == $carrier->id)>{{ $carrier->code }} — {{ $carrier->name }} ({{ $carrier->mode }})</option>
                    @endforeach
                </select>
            </div>
            <div>
                <label class="block text-xs font-semibold text-slate-700 mb-1">Origin Location *</label>
                <select name="origin_location_id" required class="w-full px-3.5 py-2.5 rounded-lg border border-slate-300 text-sm bg-white">
                    @foreach($locations as $loc)
                        <option value="{{ $loc->id }}" @selected(old('origin_location_id') == $loc->id)>{{ $loc->code }} — {{ $loc->name }} ({{ $loc->country }})</option>
                    @endforeach
                </select>
            </div>
            <div>
                <label class="block text-xs font-semibold text-slate-700 mb-1">Destination Location *</label>
                <select name="destination_location_id" required class="w-full px-3.5 py-2.5 rounded-lg border border-slate-300 text-sm bg-white">
                    @foreach($locations as $loc)
                        <option value="{{ $loc->id }}" @selected(old('destination_location_id') == $loc->id)>{{ $loc->code }} — {{ $loc->name }} ({{ $loc->country }})</option>
                    @endforeach
                </select>
            </div>
        </div>
    </div>

    <div class="bg-white rounded-2xl border border-slate-200 p-6 shadow-sm space-y-5">
        <h2 class="text-sm font-bold text-slate-900 border-b border-slate-100 pb-3">2. Cargo Specifications & Schedule</h2>

        <div class="grid grid-cols-1 md:grid-cols-3 gap-4">
            <div class="md:col-span-3">
                <label class="block text-xs font-semibold text-slate-700 mb-1">Cargo Type / Commodity *</label>
                <input type="text" name="cargo_type" value="{{ old('cargo_type') }}" required placeholder="e.g. Specialty Coffee Beans (20ft FCL)"
                       class="w-full px-3.5 py-2.5 rounded-lg border border-slate-300 text-sm">
            </div>
            <div>
                <label class="block text-xs font-semibold text-slate-700 mb-1">Total Weight (kg) *</label>
                <input type="number" step="0.01" name="total_weight_kg" value="{{ old('total_weight_kg', 1000) }}" required class="w-full px-3.5 py-2.5 rounded-lg border border-slate-300 text-sm">
            </div>
            <div>
                <label class="block text-xs font-semibold text-slate-700 mb-1">Total Volume (CBM) *</label>
                <input type="number" step="0.01" name="total_volume_cbm" value="{{ old('total_volume_cbm', 10) }}" required class="w-full px-3.5 py-2.5 rounded-lg border border-slate-300 text-sm">
            </div>
            <div>
                <label class="block text-xs font-semibold text-slate-700 mb-1">Expected Departure *</label>
                <input type="datetime-local" name="expected_departure_at" value="{{ old('expected_departure_at', now()->addDay()->format('Y-m-d\TH:i')) }}" required class="w-full px-3.5 py-2.5 rounded-lg border border-slate-300 text-sm">
            </div>
            <div>
                <label class="block text-xs font-semibold text-slate-700 mb-1">Expected Arrival (SLA) *</label>
                <input type="datetime-local" name="expected_arrival_at" value="{{ old('expected_arrival_at', now()->addDays(10)->format('Y-m-d\TH:i')) }}" required class="w-full px-3.5 py-2.5 rounded-lg border border-slate-300 text-sm">
            </div>
            <div>
                <label class="block text-xs font-semibold text-slate-700 mb-1">Current Estimated Arrival (ETA)</label>
                <input type="datetime-local" name="estimated_arrival_at" value="{{ old('estimated_arrival_at', now()->addDays(10)->format('Y-m-d\TH:i')) }}" class="w-full px-3.5 py-2.5 rounded-lg border border-slate-300 text-sm">
            </div>
            <div class="md:col-span-3">
                <label class="block text-xs font-semibold text-slate-700 mb-1">Operational Notes</label>
                <textarea name="notes" rows="2" class="w-full px-3.5 py-2 rounded-lg border border-slate-300 text-sm">{{ old('notes') }}</textarea>
            </div>
        </div>
    </div>

    <div class="bg-white rounded-2xl border border-slate-200 p-6 shadow-sm space-y-4">
        <div class="flex items-center justify-between border-b border-slate-100 pb-3">
            <h2 class="text-sm font-bold text-slate-900">3. Cargo Line Items (Optional)</h2>
            <button type="button" onclick="addItemRow()" class="px-3 py-1.5 rounded-lg bg-slate-100 hover:bg-slate-200 text-xs font-semibold text-slate-700">+ Add Item</button>
        </div>
        <div id="items-container" class="space-y-3"></div>
    </div>

    <div class="flex items-center justify-end gap-3">
        <a href="{{ route('shipments.index') }}" class="px-4 py-2.5 rounded-lg border border-slate-300 text-sm font-semibold text-slate-600">Cancel</a>
        <button type="submit" class="px-6 py-2.5 rounded-lg bg-indigo-600 hover:bg-indigo-700 text-white text-sm font-semibold shadow-sm">Create Shipment</button>
    </div>
</form>

<script>
    let itemIdx = 0;
    function addItemRow() {
        const container = document.getElementById('items-container');
        const row = document.createElement('div');
        row.className = 'grid grid-cols-1 md:grid-cols-6 gap-2 p-3 rounded-xl bg-slate-50 border border-slate-200';
        row.innerHTML = `
            <input type="text" name="items[${itemIdx}][sku]" placeholder="SKU" required class="px-2.5 py-1.5 rounded border border-slate-300 text-xs">
            <input type="text" name="items[${itemIdx}][description]" placeholder="Description" required class="md:col-span-2 px-2.5 py-1.5 rounded border border-slate-300 text-xs">
            <input type="number" name="items[${itemIdx}][quantity]" placeholder="Qty" min="1" value="1" required class="px-2.5 py-1.5 rounded border border-slate-300 text-xs">
            <input type="number" step="0.01" name="items[${itemIdx}][weight_kg]" placeholder="Weight kg" required class="px-2.5 py-1.5 rounded border border-slate-300 text-xs">
            <input type="number" step="0.01" name="items[${itemIdx}][volume_cbm]" placeholder="Vol CBM" required class="px-2.5 py-1.5 rounded border border-slate-300 text-xs">
        `;
        container.appendChild(row);
        itemIdx++;
    }
</script>
@endsection
