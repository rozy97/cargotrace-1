@extends('layouts.app')

@section('title', 'Notifications')
@section('page-title', 'In-App Notifications')

@section('content')
<div class="max-w-4xl bg-white rounded-2xl border border-slate-200 shadow-sm overflow-hidden">
    <div class="px-6 py-4 border-b border-slate-200 flex items-center justify-between">
        <div>
            <h2 class="text-sm font-bold text-slate-900">All Notifications</h2>
            <p class="text-xs text-slate-500">Status updates, delay alerts, and shipment exceptions</p>
        </div>
        <form method="POST" action="{{ route('notifications.read-all') }}">
            @csrf
            <button type="submit" class="px-3.5 py-1.5 rounded-lg bg-slate-900 text-white text-xs font-semibold">Mark All Read</button>
        </form>
    </div>

    <div class="divide-y divide-slate-100">
        @forelse($notifications as $notif)
            <div class="p-5 flex flex-wrap items-center justify-between gap-4 {{ $notif->read_at ? 'bg-white' : 'bg-indigo-50/40' }}">
                <div class="space-y-1">
                    <div class="flex items-center gap-2">
                        <span class="px-2 py-0.5 rounded text-[10px] font-mono font-bold {{ $notif->type === 'EXCEPTION_ALERT' ? 'bg-rose-100 text-rose-700' : ($notif->type === 'DELAY_ALERT' ? 'bg-amber-100 text-amber-800' : 'bg-indigo-100 text-indigo-700') }}">
                            {{ $notif->type }}
                        </span>
                        <span class="text-sm font-bold text-slate-900">{{ $notif->title }}</span>
                        @if(!$notif->read_at)
                            <span class="w-2 h-2 rounded-full bg-indigo-600"></span>
                        @endif
                    </div>
                    <p class="text-xs text-slate-600">{{ $notif->message }}</p>
                    <div class="text-[11px] font-mono text-slate-400">{{ $notif->created_at->format('Y-m-d H:i') }}</div>
                </div>
                <div class="flex items-center gap-3">
                    @if($notif->shipment_id)
                        <a href="{{ route('shipments.show', $notif->shipment_id) }}" class="text-xs font-semibold text-indigo-600 hover:underline">View Shipment →</a>
                    @endif
                    @if(!$notif->read_at)
                        <form method="POST" action="{{ route('notifications.read', $notif) }}">
                            @csrf
                            <button type="submit" class="px-3 py-1.5 rounded-lg border border-slate-300 text-xs font-semibold text-slate-700 hover:bg-slate-50">Mark as read</button>
                        </form>
                    @endif
                </div>
            </div>
        @empty
            <div class="p-8 text-center text-sm text-slate-500">No notifications yet.</div>
        @endforelse
    </div>

    @if($notifications->hasPages())
        <div class="p-4 border-t border-slate-100">{{ $notifications->links() }}</div>
    @endif
</div>
@endsection
