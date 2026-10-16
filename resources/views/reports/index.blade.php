@extends('layouts.app')

@section('content')
<div class="space-y-6">

    <!-- Header & Export Actions -->
    <div class="flex flex-col md:flex-row items-start md:items-center justify-between gap-4">
        <div>
            <h1 class="text-xl font-bold text-slate-900 tracking-tight">Audit & Laporan</h1>
            <p class="text-xs text-slate-500">Jejak kepatuhan dan audit trail seluruh perubahan konfigurasi pada 500 laptop</p>
        </div>
        <div class="flex items-center gap-3">
            <a href="{{ route('reports.export-devices') }}" class="px-3.5 py-2 bg-white hover:bg-slate-50 border border-slate-300 text-slate-700 text-xs font-semibold rounded-xl shadow-xs transition flex items-center gap-2">
                <svg class="w-4 h-4 text-slate-500" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M12 10v6m0 0l-3-3m3 3l3-3m2 8H7a2 2 0 01-2-2V5a2 2 0 012-2h5.586a1 1 0 01.707.293l5.414 5.414a1 1 0 01.293.707V19a2 2 0 01-2 2z"/></svg>
                <span>Export Perangkat (CSV)</span>
            </a>
            <a href="{{ route('reports.export-audit') }}" class="px-3.5 py-2 bg-slate-900 hover:bg-slate-800 text-white text-xs font-semibold rounded-xl shadow-xs transition flex items-center gap-2">
                <svg class="w-4 h-4 text-slate-300" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M4 16v1a3 3 0 003 3h10a3 3 0 003-3v-1m-4-4l-4 4m0 0l-4-4m4 4V4"/></svg>
                <span>Export Audit Trail (CSV)</span>
            </a>
        </div>
    </div>

    <!-- Search / Filter -->
    <div class="bg-white p-4 rounded-2xl border border-slate-200/80 shadow-xs">
        <form method="GET" action="{{ route('reports.index') }}" class="flex items-center gap-3">
            <div class="flex-1 relative">
                <input type="text" name="action" value="{{ request('action') }}" placeholder="Cari berdasarkan aksi audit (misal: deployment, wallpaper, inventory)..."
                       class="w-full px-4 py-2 rounded-xl bg-slate-50 border border-slate-300 text-xs focus:bg-white focus:outline-none focus:ring-2 focus:ring-blue-500">
            </div>
            <button type="submit" class="px-4 py-2 bg-blue-600 hover:bg-blue-500 text-white text-xs font-semibold rounded-xl transition">
                Filter Audit
            </button>
        </form>
    </div>

    <!-- Audit Table -->
    <div class="bg-white rounded-2xl border border-slate-200/80 shadow-xs overflow-hidden">
        <div class="overflow-x-auto">
            <table class="w-full text-left border-collapse text-xs">
                <thead>
                    <tr class="bg-slate-50/80 border-b border-slate-200 text-[11px] font-bold uppercase tracking-wider text-slate-500">
                        <th class="py-3 px-6">ID</th>
                        <th class="py-3 px-6">Aktor / Admin</th>
                        <th class="py-3 px-6">Aksi (Action)</th>
                        <th class="py-3 px-6">Entitas Target</th>
                        <th class="py-3 px-6">Metadata Perubahan</th>
                        <th class="py-3 px-6">IP Address</th>
                        <th class="py-3 px-6 text-right">Waktu Eksekusi</th>
                    </tr>
                </thead>
                <tbody class="divide-y divide-slate-100">
                    @forelse ($logs as $log)
                        <tr class="hover:bg-slate-50/60 transition">
                            <td class="py-3.5 px-6 font-mono text-slate-400 text-[11px]">#{{ $log->id }}</td>
                            <td class="py-3.5 px-6">
                                <div class="font-bold text-slate-900">{{ $log->user?->name ?? 'System Process' }}</div>
                                <div class="text-[10px] text-slate-400">{{ $log->user?->email }}</div>
                            </td>
                            <td class="py-3.5 px-6">
                                <span class="px-2 py-0.5 rounded text-[11px] font-bold uppercase bg-slate-100 text-slate-800 border border-slate-200 font-mono">
                                    {{ $log->action }}
                                </span>
                            </td>
                            <td class="py-3.5 px-6 text-slate-700">
                                {{ $log->entity_type }} @if($log->entity_id) <span class="font-mono text-slate-400">#{{ $log->entity_id }}</span> @endif
                            </td>
                            <td class="py-3.5 px-6">
                                @if ($log->metadata)
                                    <pre class="bg-slate-50 p-2 rounded-lg border border-slate-200 font-mono text-[10px] max-w-sm overflow-x-auto text-slate-600">{{ json_encode($log->metadata, JSON_PRETTY_PRINT) }}</pre>
                                @else
                                    <span class="text-slate-400 italic">Tidak ada metadata</span>
                                @endif
                            </td>
                            <td class="py-3.5 px-6 font-mono text-slate-500 text-[11px]">
                                {{ $log->ip_address }}
                            </td>
                            <td class="py-3.5 px-6 text-right text-slate-400 text-[11px]">
                                {{ $log->created_at->format('d/m/Y H:i:s') }}
                            </td>
                        </tr>
                    @empty
                        <tr>
                            <td colspan="7" class="py-12 text-center text-slate-400">
                                Belum ada log aktivitas yang tercatat.
                            </td>
                        </tr>
                    @endforelse
                </tbody>
            </table>
        </div>

        <div class="p-4 border-t border-slate-100">
            {{ $logs->links() }}
        </div>
    </div>

</div>
@endsection

