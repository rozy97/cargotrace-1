@extends('layouts.app')

@section('title', 'Exceptions')
@section('page-title', 'Exception Management')

@section('content')
<div class="space-y-6">
    <!-- Filter Bar -->
    <form method="GET" action="{{ route('exceptions.index') }}" class="bg-white rounded-2xl border border-slate-200 p-5 shadow-sm">
        <div class="grid grid-cols-1 md:grid-cols-2 lg:grid-cols-5 gap-3">
            <div class="lg:col-span-2">
                <label class="block text-[11px] font-semibold uppercase tracking-wider text-slate-500 mb-1">Search (Shipment # / Title)</label>
                <input type="text" name="search" value="{{ request('search') }}" placeholder="e.g. Customs hold or CT-2026"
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
                <label class="block text-[11px] font-semibold uppercase tracking-wider text-slate-500 mb-1">Severity</label>
                <select name="severity" class="w-full px-3 py-2 rounded-lg border border-slate-300 text-sm bg-white">
                    <option value="">All Severities</option>
                    @foreach($severities as $sev)
                        <option value="{{ $sev }}" @selected(request('severity') === $sev)>{{ $sev }}</option>
                    @endforeach
                </select>
            </div>
            <div>
                <label class="block text-[11px] font-semibold uppercase tracking-wider text-slate-500 mb-1">Type</label>
                <select name="type" class="w-full px-3 py-2 rounded-lg border border-slate-300 text-sm bg-white">
                    <option value="">All Types</option>
                    @foreach($types as $type)
                        <option value="{{ $type }}" @selected(request('type') === $type)>{{ $type }}</option>
                    @endforeach
                </select>
            </div>
        </div>
        <div class="mt-3 pt-3 border-t border-slate-100 flex items-center justify-end gap-2">
            <a href="{{ route('exceptions.index') }}" class="px-3.5 py-2 rounded-lg border border-slate-300 text-xs font-semibold text-slate-600 hover:bg-slate-50">Reset</a>
            <button type="submit" class="px-4 py-2 rounded-lg bg-slate-900 hover:bg-slate-800 text-white text-xs font-semibold">Apply Filters</button>
        </div>
    </form>

    <!-- Exceptions Table -->
    <div class="bg-white rounded-2xl border border-slate-200 shadow-sm overflow-hidden">
        <div class="overflow-x-auto">
            <table class="w-full text-left border-collapse">
                <thead>
                    <tr class="bg-slate-50 border-b border-slate-200 text-[11px] font-bold uppercase tracking-wider text-slate-500">
                        <th class="px-5 py-3.5">Severity</th>
                        <th class="px-5 py-3.5">Shipment #</th>
                        <th class="px-5 py-3.5">Exception</th>
                        <th class="px-5 py-3.5">Status</th>
                        <th class="px-5 py-3.5">Detected</th>
                        @if(auth()->user()->isAdmin() || auth()->user()->isOperator())
                            <th class="px-5 py-3.5 text-right">Update Status</th>
                        @endif
                    </tr>
                </thead>
                <tbody class="divide-y divide-slate-100 text-sm">
                    @forelse($exceptions as $ex)
                        <tr class="hover:bg-slate-50">
                            <td class="px-5 py-3.5">
                                <span class="px-2.5 py-1 rounded-md text-[11px] font-bold uppercase
                                    {{ $ex->severity === 'CRITICAL' ? 'bg-rose-100 text-rose-700' : ($ex->severity === 'HIGH' ? 'bg-orange-100 text-orange-700' : 'bg-amber-100 text-amber-700') }}">
                                    {{ $ex->severity }}
                                </span>
                            </td>
                            <td class="px-5 py-3.5">
                                <a href="{{ route('shipments.show', $ex->shipment_id) }}" class="font-mono font-semibold text-indigo-600 hover:underline">
                                    {{ $ex->shipment->shipment_number }}
                                </a>
                                <div class="text-xs text-slate-500">{{ $ex->shipment->originLocation->code }} → {{ $ex->shipment->destinationLocation->code }}</div>
                            </td>
                            <td class="px-5 py-3.5">
                                <div class="font-semibold text-slate-900">{{ $ex->title }}</div>
                                <div class="text-xs text-slate-500 font-mono">{{ $ex->type }}</div>
                            </td>
                            <td class="px-5 py-3.5">
                                <span class="px-2.5 py-1 rounded-full text-xs font-semibold
                                    {{ $ex->status === 'RESOLVED' ? 'bg-emerald-50 text-emerald-700' : ($ex->status === 'INVESTIGATING' ? 'bg-amber-50 text-amber-700' : 'bg-rose-50 text-rose-700') }}">
                                    {{ $ex->status }}
                                </span>
                            </td>
                            <td class="px-5 py-3.5 font-mono text-xs text-slate-500">{{ $ex->detected_at->format('Y-m-d H:i') }}</td>
                            @if(auth()->user()->isAdmin() || auth()->user()->isOperator())
                                <td class="px-5 py-3.5 text-right">
                                    <form method="POST" action="{{ route('exceptions.update', $ex) }}" class="inline-flex items-center gap-2">
                                        @csrf
                                        @method('PATCH')
                                        <select name="status" class="px-2 py-1 rounded-lg border border-slate-300 text-xs bg-white">
                                            @foreach($statuses as $st)
                                                <option value="{{ $st }}" @selected($ex->status === $st)>{{ $st }}</option>
                                            @endforeach
                                        </select>
                                        <button type="submit" class="px-2.5 py-1 rounded-lg bg-indigo-600 hover:bg-indigo-700 text-white text-xs font-semibold">Save</button>
                                    </form>
                                </td>
                            @endif
                        </tr>
                    @empty
                        <tr>
                            <td colspan="6" class="px-6 py-8 text-center text-sm text-slate-500">No exceptions found matching your filters.</td>
                        </tr>
                    @endforelse
                </tbody>
            </table>
        </div>
        <div class="p-4 border-t border-slate-100">{{ $exceptions->links() }}</div>
    </div>
</div>
@endsection
