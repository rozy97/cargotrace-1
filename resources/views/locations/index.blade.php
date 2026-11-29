@extends('layouts.app')

@section('title', 'Locations & Ports')
@section('page-title', 'Locations, Ports & Hubs')

@section('content')
<div class="grid grid-cols-1 lg:grid-cols-3 gap-6 items-start">
    <div class="lg:col-span-2 bg-white rounded-2xl border border-slate-200 shadow-sm overflow-hidden">
        <table class="w-full text-left text-sm">
            <thead class="bg-slate-50 border-b border-slate-200 text-[11px] font-bold uppercase tracking-wider text-slate-500">
                <tr>
                    <th class="px-5 py-3.5">Code</th>
                    <th class="px-5 py-3.5">Location</th>
                    <th class="px-5 py-3.5">Type</th>
                    <th class="px-5 py-3.5">Coordinates</th>
                </tr>
            </thead>
            <tbody class="divide-y divide-slate-100">
                @foreach($locations as $loc)
                    <tr>
                        <td class="px-5 py-3.5 font-mono font-bold text-indigo-600">{{ $loc->code }}</td>
                        <td class="px-5 py-3.5">
                            <div class="font-semibold text-slate-900">{{ $loc->name }}</div>
                            <div class="text-xs text-slate-500">{{ $loc->city }}, {{ $loc->country }}</div>
                        </td>
                        <td class="px-5 py-3.5 font-mono text-xs">{{ $loc->type }}</td>
                        <td class="px-5 py-3.5 font-mono text-xs text-slate-600">{{ $loc->latitude }}, {{ $loc->longitude }}</td>
                    </tr>
                @endforeach
            </tbody>
        </table>
        <div class="p-4 border-t border-slate-100">{{ $locations->links() }}</div>
    </div>

    <div class="bg-white rounded-2xl border border-slate-200 p-6 shadow-sm">
        <h2 class="text-sm font-bold text-slate-900 mb-1">Add Location / Port</h2>
        <p class="text-xs text-slate-500 mb-4">Use Nominatim OpenStreetMap to auto-fill coordinates.</p>

        <form method="POST" action="{{ route('locations.store') }}" class="space-y-3.5">
            @csrf
            <div>
                <label class="block text-xs font-semibold text-slate-700 mb-1">Location Name *</label>
                <input id="loc-name" type="text" name="name" required placeholder="e.g. Port of Antwerp" class="w-full px-3 py-2 rounded-lg border border-slate-300 text-sm">
            </div>
            <div class="grid grid-cols-2 gap-3">
                <div>
                    <label class="block text-xs font-semibold text-slate-700 mb-1">UN/LOCODE *</label>
                    <input type="text" name="code" required placeholder="BEANR" class="w-full px-3 py-2 rounded-lg border border-slate-300 text-sm font-mono uppercase">
                </div>
                <div>
                    <label class="block text-xs font-semibold text-slate-700 mb-1">Type *</label>
                    <select name="type" required class="w-full px-3 py-2 rounded-lg border border-slate-300 text-sm bg-white">
                        @foreach($types as $type)
                            <option value="{{ $type }}">{{ $type }}</option>
                        @endforeach
                    </select>
                </div>
            </div>
            <div class="grid grid-cols-2 gap-3">
                <div>
                    <label class="block text-xs font-semibold text-slate-700 mb-1">City *</label>
                    <input id="loc-city" type="text" name="city" required placeholder="Antwerp" class="w-full px-3 py-2 rounded-lg border border-slate-300 text-sm">
                </div>
                <div>
                    <label class="block text-xs font-semibold text-slate-700 mb-1">Country *</label>
                    <input id="loc-country" type="text" name="country" required placeholder="Belgium" class="w-full px-3 py-2 rounded-lg border border-slate-300 text-sm">
                </div>
            </div>

            <div>
                <button type="button" onclick="autoFillCoordinates()" class="w-full py-2 rounded-lg bg-slate-100 hover:bg-indigo-50 text-indigo-700 text-xs font-semibold border border-slate-200 transition">
                    Auto-fill Coordinates (Nominatim OSM)
                </button>
                <div id="geocode-status" class="text-[11px] text-slate-500 mt-1"></div>
            </div>

            <div class="grid grid-cols-2 gap-3">
                <div>
                    <label class="block text-xs font-semibold text-slate-700 mb-1">Latitude *</label>
                    <input id="loc-lat" type="number" step="0.0000001" name="latitude" required class="w-full px-3 py-2 rounded-lg border border-slate-300 text-sm font-mono">
                </div>
                <div>
                    <label class="block text-xs font-semibold text-slate-700 mb-1">Longitude *</label>
                    <input id="loc-lng" type="number" step="0.0000001" name="longitude" required class="w-full px-3 py-2 rounded-lg border border-slate-300 text-sm font-mono">
                </div>
            </div>
            <button type="submit" class="w-full py-2.5 rounded-lg bg-indigo-600 hover:bg-indigo-700 text-white text-xs font-semibold">Save Location</button>
        </form>
    </div>
</div>

<script>
    async function autoFillCoordinates() {
        const city = document.getElementById('loc-city').value.trim();
        const country = document.getElementById('loc-country').value.trim();
        const name = document.getElementById('loc-name').value.trim();
        const query = [city || name, country].filter(Boolean).join(', ');
        const statusEl = document.getElementById('geocode-status');

        if (!query) {
            statusEl.textContent = 'Enter a city or location name first.';
            return;
        }

        statusEl.textContent = 'Querying Nominatim OpenStreetMap...';
        try {
            const res = await fetch(`{{ route('locations.geocode') }}?query=${encodeURIComponent(query)}`);
            const json = await res.json();
            if (json.success && json.data) {
                document.getElementById('loc-lat').value = json.data.latitude;
                document.getElementById('loc-lng').value = json.data.longitude;
                statusEl.textContent = `Resolved: ${json.data.display_name}`;
            } else {
                statusEl.textContent = json.message || 'Not found. Enter manually.';
            }
        } catch (e) {
            statusEl.textContent = 'Geocoding service temporarily unavailable.';
        }
    }
</script>
@endsection
