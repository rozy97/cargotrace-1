@extends('layouts.app')

@section('title', 'Delay & KPI Settings')
@section('page-title', 'System Settings & Delay Rules')

@section('content')
<div class="max-w-2xl bg-white rounded-2xl border border-slate-200 p-6 shadow-sm">
    <h2 class="text-base font-bold text-slate-900">Group Delay Threshold & KPI Configuration</h2>
    <p class="text-xs text-slate-500 mt-1 mb-6">
        Updating these thresholds immediately recalculates delay severity and alert rules for all active shipments and records a <code class="font-mono">CONFIG_UPDATED</code> entry in <code class="font-mono">audit_logs</code>.
    </p>

    @php
        $map = $settings->pluck('value', 'key');
    @endphp

    <form method="POST" action="{{ route('admin.settings.update') }}" class="space-y-4">
        @csrf
        @method('PUT')

        <div>
            <label class="block text-xs font-semibold text-slate-700 mb-1">Group Delay Alert Threshold (Hours)</label>
            <input type="number" step="0.5" name="delay_threshold_hours" value="{{ old('delay_threshold_hours', $map['delay_threshold_hours'] ?? 12) }}" required
                   class="w-full px-3.5 py-2.5 rounded-lg border border-slate-300 text-sm font-mono">
            <p class="text-[11px] text-slate-400 mt-1">Default: 12 hours. Shipments exceeding this threshold trigger a formal DELAY_ALERT notification.</p>
        </div>

        <div class="grid grid-cols-2 gap-4">
            <div>
                <label class="block text-xs font-semibold text-slate-700 mb-1">LOW Severity Max (Hours)</label>
                <input type="number" step="0.5" name="delay_low_max_hours" value="{{ old('delay_low_max_hours', $map['delay_low_max_hours'] ?? 6) }}" required
                       class="w-full px-3.5 py-2.5 rounded-lg border border-slate-300 text-sm font-mono">
            </div>
            <div>
                <label class="block text-xs font-semibold text-slate-700 mb-1">MEDIUM Severity Max (Hours)</label>
                <input type="number" step="0.5" name="delay_medium_max_hours" value="{{ old('delay_medium_max_hours', $map['delay_medium_max_hours'] ?? 24) }}" required
                       class="w-full px-3.5 py-2.5 rounded-lg border border-slate-300 text-sm font-mono">
            </div>
        </div>

        <div>
            <label class="block text-xs font-semibold text-slate-700 mb-1">Primary Group KPI Target</label>
            <select name="group_kpi_target" class="w-full px-3.5 py-2.5 rounded-lg border border-slate-300 text-sm bg-white font-mono">
                @foreach(['on_time_delivery_rate', 'avg_delay_hours', 'avg_exception_resolution_hours'] as $kpi)
                    <option value="{{ $kpi }}" @selected(($map['group_kpi_target'] ?? 'on_time_delivery_rate') === $kpi)>{{ $kpi }}</option>
                @endforeach
            </select>
        </div>

        <div class="pt-3 border-t border-slate-100 flex justify-end">
            <button type="submit" class="px-5 py-2.5 rounded-lg bg-indigo-600 hover:bg-indigo-700 text-white text-sm font-semibold">
                Save & Recalculate Active Shipments
            </button>
        </div>
    </form>
</div>
@endsection
