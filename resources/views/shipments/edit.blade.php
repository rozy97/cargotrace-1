@extends('layouts.app')

@section('title', "Edit {$shipment->shipment_number}")
@section('page-title', "Edit Shipment {$shipment->shipment_number}")

@section('content')
<form method="POST" action="{{ route('shipments.update', $shipment) }}" class="max-w-3xl bg-white rounded-2xl border border-slate-200 p-6 shadow-sm space-y-5">
    @csrf
    @method('PUT')

    <div class="grid grid-cols-1 md:grid-cols-2 gap-4">
        <div>
            <label class="block text-xs font-semibold text-slate-700 mb-1">Carrier</label>
            <select name="carrier_id" class="w-full px-3.5 py-2.5 rounded-lg border border-slate-300 text-sm bg-white">
                @foreach($carriers as $carrier)
                    <option value="{{ $carrier->id }}" @selected($shipment->carrier_id === $carrier->id)>{{ $carrier->code }} — {{ $carrier->name }}</option>
                @endforeach
            </select>
        </div>
        <div>
            <label class="block text-xs font-semibold text-slate-700 mb-1">Cargo Type</label>
            <input type="text" name="cargo_type" value="{{ old('cargo_type', $shipment->cargo_type) }}" required class="w-full px-3.5 py-2.5 rounded-lg border border-slate-300 text-sm">
        </div>
        <div>
            <label class="block text-xs font-semibold text-slate-700 mb-1">Expected Arrival (SLA)</label>
            <input type="datetime-local" name="expected_arrival_at" value="{{ old('expected_arrival_at', $shipment->expected_arrival_at->format('Y-m-d\TH:i')) }}" required class="w-full px-3.5 py-2.5 rounded-lg border border-slate-300 text-sm">
        </div>
        <div>
            <label class="block text-xs font-semibold text-slate-700 mb-1">Estimated Arrival (ETA) — Triggers Delay Recalculation</label>
            <input type="datetime-local" name="estimated_arrival_at" value="{{ old('estimated_arrival_at', $shipment->estimated_arrival_at->format('Y-m-d\TH:i')) }}" required class="w-full px-3.5 py-2.5 rounded-lg border border-slate-300 text-sm">
        </div>
        <div>
            <label class="block text-xs font-semibold text-slate-700 mb-1">Weight (kg)</label>
            <input type="number" step="0.01" name="total_weight_kg" value="{{ old('total_weight_kg', $shipment->total_weight_kg) }}" required class="w-full px-3.5 py-2.5 rounded-lg border border-slate-300 text-sm">
        </div>
        <div>
            <label class="block text-xs font-semibold text-slate-700 mb-1">Volume (CBM)</label>
            <input type="number" step="0.01" name="total_volume_cbm" value="{{ old('total_volume_cbm', $shipment->total_volume_cbm) }}" required class="w-full px-3.5 py-2.5 rounded-lg border border-slate-300 text-sm">
        </div>
        <div class="md:col-span-2">
            <label class="block text-xs font-semibold text-slate-700 mb-1">Notes</label>
            <textarea name="notes" rows="3" class="w-full px-3.5 py-2 rounded-lg border border-slate-300 text-sm">{{ old('notes', $shipment->notes) }}</textarea>
        </div>
    </div>

    <div class="flex items-center justify-end gap-3 pt-3 border-t border-slate-100">
        <a href="{{ route('shipments.show', $shipment) }}" class="px-4 py-2 rounded-lg border border-slate-300 text-sm font-semibold text-slate-600">Cancel</a>
        <button type="submit" class="px-5 py-2 rounded-lg bg-indigo-600 hover:bg-indigo-700 text-white text-sm font-semibold">Save & Recalculate ETA</button>
    </div>
</form>
@endsection
