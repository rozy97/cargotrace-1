@extends('layouts.app')

@section('title', 'Carriers')
@section('page-title', 'Carrier Management')

@section('content')
<div class="grid grid-cols-1 {{ auth()->user()->isAdmin() ? 'lg:grid-cols-3' : '' }} gap-6 items-start">
    <div class="{{ auth()->user()->isAdmin() ? 'lg:col-span-2' : '' }} bg-white rounded-2xl border border-slate-200 shadow-sm overflow-hidden">
        <table class="w-full text-left text-sm">
            <thead class="bg-slate-50 border-b border-slate-200 text-[11px] font-bold uppercase tracking-wider text-slate-500">
                <tr>
                    <th class="px-5 py-3.5">Code</th>
                    <th class="px-5 py-3.5">Carrier Name</th>
                    <th class="px-5 py-3.5">Mode</th>
                    <th class="px-5 py-3.5">Shipments</th>
                    <th class="px-5 py-3.5">Status</th>
                    @if(auth()->user()->isAdmin())
                        <th class="px-5 py-3.5 text-right">Action</th>
                    @endif
                </tr>
            </thead>
            <tbody class="divide-y divide-slate-100">
                @foreach($carriers as $carrier)
                    <tr>
                        <td class="px-5 py-3.5 font-mono font-bold text-indigo-600">{{ $carrier->code }}</td>
                        <td class="px-5 py-3.5">
                            <div class="font-semibold text-slate-900">{{ $carrier->name }}</div>
                            <div class="text-xs text-slate-500">{{ $carrier->contact_email }}</div>
                        </td>
                        <td class="px-5 py-3.5 font-mono text-xs">{{ $carrier->mode }}</td>
                        <td class="px-5 py-3.5 font-mono text-xs">{{ $carrier->shipments_count }}</td>
                        <td class="px-5 py-3.5">
                            <span class="px-2 py-0.5 rounded-full text-xs font-semibold {{ $carrier->is_active ? 'bg-emerald-50 text-emerald-700' : 'bg-slate-100 text-slate-500' }}">
                                {{ $carrier->is_active ? 'Active' : 'Inactive' }}
                            </span>
                        </td>
                        @if(auth()->user()->isAdmin())
                            <td class="px-5 py-3.5 text-right">
                                <form method="POST" action="{{ route('carriers.toggle', $carrier) }}">
                                    @csrf
                                    @method('PATCH')
                                    <button type="submit" class="text-xs font-semibold text-indigo-600 hover:underline">
                                        {{ $carrier->is_active ? 'Deactivate' : 'Activate' }}
                                    </button>
                                </form>
                            </td>
                        @endif
                    </tr>
                @endforeach
            </tbody>
        </table>
        <div class="p-4 border-t border-slate-100">{{ $carriers->links() }}</div>
    </div>

    @if(auth()->user()->isAdmin())
        <div class="bg-white rounded-2xl border border-slate-200 p-6 shadow-sm">
        <h2 class="text-sm font-bold text-slate-900 mb-4">Add New Carrier</h2>
        <form method="POST" action="{{ route('carriers.store') }}" class="space-y-3.5">
            @csrf
            <div>
                <label class="block text-xs font-semibold text-slate-700 mb-1">Carrier Name *</label>
                <input type="text" name="name" required class="w-full px-3 py-2 rounded-lg border border-slate-300 text-sm">
            </div>
            <div class="grid grid-cols-2 gap-3">
                <div>
                    <label class="block text-xs font-semibold text-slate-700 mb-1">SCAC / Code *</label>
                    <input type="text" name="code" required placeholder="e.g. MSCU" class="w-full px-3 py-2 rounded-lg border border-slate-300 text-sm font-mono uppercase">
                </div>
                <div>
                    <label class="block text-xs font-semibold text-slate-700 mb-1">Mode *</label>
                    <select name="mode" required class="w-full px-3 py-2 rounded-lg border border-slate-300 text-sm bg-white">
                        @foreach($modes as $mode)
                            <option value="{{ $mode }}">{{ $mode }}</option>
                        @endforeach
                    </select>
                </div>
            </div>
            <div>
                <label class="block text-xs font-semibold text-slate-700 mb-1">Contact Email *</label>
                <input type="email" name="contact_email" required class="w-full px-3 py-2 rounded-lg border border-slate-300 text-sm">
            </div>
            <button type="submit" class="w-full py-2.5 rounded-lg bg-indigo-600 hover:bg-indigo-700 text-white text-xs font-semibold">Add Carrier</button>
        </form>
        </div>
    @endif
</div>
@endsection
