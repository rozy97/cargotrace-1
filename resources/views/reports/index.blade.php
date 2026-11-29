@extends('layouts.app')

@section('title', 'Reports')
@section('page-title', 'Operational Reports & Exports')

@section('content')
<div class="space-y-6">
    <!-- Export Actions -->
    <div class="bg-white rounded-2xl border border-slate-200 p-6 shadow-sm flex flex-wrap items-center justify-between gap-4">
        <div>
            <h2 class="text-sm font-bold text-slate-900">Export Operational Data (CSV)</h2>
            <p class="text-xs text-slate-500 mt-0.5">Download live, role-scoped shipment and exception datasets for offline analysis.</p>
        </div>
        <div class="flex flex-wrap items-center gap-3">
            <a href="{{ route('shipments.export') }}"
               class="inline-flex items-center gap-2 px-4 py-2 rounded-lg bg-indigo-600 hover:bg-indigo-700 text-white text-xs font-semibold shadow-sm transition">
                <svg class="w-4 h-4" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M4 16v1a3 3 0 003 3h10a3 3 0 003-3v-1m-4-4l-4 4m0 0l-4-4m4 4V4"/></svg>
                Export Shipments CSV
            </a>
            <a href="{{ route('reports.export-exceptions') }}"
               class="inline-flex items-center gap-2 px-4 py-2 rounded-lg border border-slate-300 bg-white hover:bg-slate-50 text-slate-700 text-xs font-semibold transition">
                <svg class="w-4 h-4" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M4 16v1a3 3 0 003 3h10a3 3 0 003-3v-1m-4-4l-4 4m0 0l-4-4m4 4V4"/></svg>
                Export Exceptions CSV
            </a>
        </div>
    </div>

    <!-- KPI Summary -->
    <div class="grid grid-cols-1 sm:grid-cols-2 lg:grid-cols-4 gap-4">
        <div class="bg-white rounded-2xl border border-slate-200 p-5 shadow-sm">
            <div class="text-xs font-semibold uppercase tracking-wider text-slate-500">On-Time Delivery Rate</div>
            <div class="mt-2 text-3xl font-extrabold text-emerald-600">{{ $kpis['on_time_delivery_rate'] }}%</div>
            <div class="mt-1 text-xs text-slate-500">{{ $kpis['delivered'] }} of {{ $kpis['total_shipments'] }} delivered</div>
        </div>
        <div class="bg-white rounded-2xl border border-slate-200 p-5 shadow-sm">
            <div class="text-xs font-semibold uppercase tracking-wider text-slate-500">Overall Delay Rate</div>
            <div class="mt-2 text-3xl font-extrabold text-amber-600">{{ $kpis['delay_rate'] }}%</div>
            <div class="mt-1 text-xs text-slate-500">Average delay: {{ $kpis['avg_delay_hours'] }} hours</div>
        </div>
        <div class="bg-white rounded-2xl border border-slate-200 p-5 shadow-sm">
            <div class="text-xs font-semibold uppercase tracking-wider text-slate-500">Exception Rate</div>
            <div class="mt-2 text-3xl font-extrabold text-rose-600">{{ $kpis['exception_rate'] }}%</div>
            <div class="mt-1 text-xs text-slate-500">{{ $kpis['total_exceptions'] }} total exceptions</div>
        </div>
        <div class="bg-white rounded-2xl border border-slate-200 p-5 shadow-sm">
            <div class="text-xs font-semibold uppercase tracking-wider text-slate-500">Avg Exception Resolution</div>
            <div class="mt-2 text-3xl font-extrabold text-indigo-600">{{ $kpis['avg_exception_resolution_hours'] }}h</div>
            <div class="mt-1 text-xs text-slate-500">{{ $kpis['open_exceptions'] }} currently open</div>
        </div>
    </div>

    <!-- Carrier Performance Breakdown -->
    <div class="bg-white rounded-2xl border border-slate-200 shadow-sm overflow-hidden">
        <div class="px-6 py-4 border-b border-slate-200">
            <h2 class="text-sm font-bold text-slate-900">Carrier Performance Summary</h2>
            <p class="text-xs text-slate-500">On-time vs delayed shipment breakdown per carrier</p>
        </div>
        <div class="overflow-x-auto">
            <table class="w-full text-left border-collapse text-sm">
                <thead>
                    <tr class="bg-slate-50 border-b border-slate-200 text-[11px] font-bold uppercase tracking-wider text-slate-500">
                        <th class="px-5 py-3.5">Carrier</th>
                        <th class="px-5 py-3.5">Total Shipments</th>
                        <th class="px-5 py-3.5">On Time</th>
                        <th class="px-5 py-3.5">Delayed</th>
                        <th class="px-5 py-3.5">Delay Rate</th>
                    </tr>
                </thead>
                <tbody class="divide-y divide-slate-100">
                    @forelse($carrierPerformance as $carrier)
                        <tr>
                            <td class="px-5 py-3.5">
                                <span class="font-mono font-bold text-indigo-600">{{ $carrier['name'] }}</span>
                                <span class="text-slate-700 ml-1">{{ $carrier['full_name'] }}</span>
                            </td>
                            <td class="px-5 py-3.5 font-mono">{{ $carrier['total'] }}</td>
                            <td class="px-5 py-3.5 font-mono text-emerald-600 font-semibold">{{ $carrier['on_time'] }}</td>
                            <td class="px-5 py-3.5 font-mono text-amber-600 font-semibold">{{ $carrier['delayed'] }}</td>
                            <td class="px-5 py-3.5 font-mono font-bold">{{ $carrier['delay_rate'] }}%</td>
                        </tr>
                    @empty
                        <tr>
                            <td colspan="5" class="px-6 py-8 text-center text-slate-500">No carrier performance data available.</td>
                        </tr>
                    @endforelse
                </tbody>
            </table>
        </div>
    </div>
</div>
@endsection
