@extends('layouts.app')

@section('title', 'Audit Logs')
@section('page-title', 'System Audit Trail')

@section('content')
<div class="bg-white rounded-2xl border border-slate-200 shadow-sm overflow-hidden">
    <div class="overflow-x-auto">
        <table class="w-full text-left text-xs">
            <thead class="bg-slate-50 border-b border-slate-200 text-[11px] font-bold uppercase tracking-wider text-slate-500">
                <tr>
                    <th class="px-5 py-3.5">Timestamp</th>
                    <th class="px-5 py-3.5">Actor</th>
                    <th class="px-5 py-3.5">Action</th>
                    <th class="px-5 py-3.5">Entity</th>
                    <th class="px-5 py-3.5">Changes (Old → New)</th>
                    <th class="px-5 py-3.5">IP</th>
                </tr>
            </thead>
            <tbody class="divide-y divide-slate-100">
                @foreach($logs as $log)
                    <tr class="hover:bg-slate-50">
                        <td class="px-5 py-3.5 font-mono text-slate-500 whitespace-nowrap">{{ $log->created_at->format('Y-m-d H:i:s') }}</td>
                        <td class="px-5 py-3.5 font-semibold text-slate-800">{{ $log->user?->name ?? 'System' }}</td>
                        <td class="px-5 py-3.5">
                            <span class="px-2 py-0.5 rounded font-mono font-bold {{ str_contains($log->action, 'OVERRIDE') ? 'bg-rose-100 text-rose-700' : 'bg-indigo-50 text-indigo-700' }}">
                                {{ $log->action }}
                            </span>
                        </td>
                        <td class="px-5 py-3.5 font-mono text-slate-600">{{ class_basename($log->auditable_type) }} #{{ $log->auditable_id }}</td>
                        <td class="px-5 py-3.5 font-mono text-[11px] text-slate-600 max-w-md truncate">
                            @if($log->old_values) <span class="text-rose-600">{{ json_encode($log->old_values) }}</span> → @endif
                            <span class="text-emerald-700">{{ json_encode($log->new_values) }}</span>
                        </td>
                        <td class="px-5 py-3.5 font-mono text-slate-400">{{ $log->ip_address }}</td>
                    </tr>
                @endforeach
            </tbody>
        </table>
    </div>
    <div class="p-4 border-t border-slate-100">{{ $logs->links() }}</div>
</div>
@endsection
