@extends('layouts.app')

@section('content')
<div class="space-y-6">

    <!-- Header & Action Buttons -->
    <div class="flex flex-col md:flex-row items-start md:items-center justify-between gap-4">
        <div class="flex items-center gap-4">
            <a href="{{ route('deployments.index') }}" class="p-2 rounded-xl bg-white border border-slate-200 text-slate-500 hover:text-slate-900 transition shadow-xs">
                <svg class="w-4 h-4" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M10 19l-7-7m0 0l7-7m-7 7h18"/></svg>
            </a>
            <div>
                <div class="flex items-center gap-3">
                    <h1 class="text-xl font-bold text-slate-900">{{ $deployment->title }}</h1>
                    <span class="px-2.5 py-0.5 rounded-full text-xs font-bold uppercase
                        @if($deployment->status === 'succeeded') bg-emerald-100 text-emerald-800
                        @elseif($deployment->status === 'failed') bg-rose-100 text-rose-800
                        @elseif($deployment->status === 'partial') bg-amber-100 text-amber-800
                        @elseif($deployment->status === 'running') bg-blue-100 text-blue-800 animate-pulse
                        @else bg-slate-100 text-slate-700 @endif">
                        {{ $deployment->status }}
                    </span>
                </div>
                <p class="text-xs text-slate-500 mt-0.5">
                    Dibuat: {{ $deployment->created_at->format('d M Y, H:i') }} oleh <strong>{{ $deployment->creator?->name ?? 'Admin' }}</strong>
                    @if ($deployment->wallpaper)
                        · Wallpaper: <strong>{{ $deployment->wallpaper->name }}</strong>
                        @php
                            $targetMode = $deployment->payload['apply_to'] ?? 'desktop';
                        @endphp
                        <span class="inline-flex items-center px-2 py-0.5 rounded text-[10px] font-semibold
                            @if($targetMode === 'lockscreen') bg-amber-100 text-amber-800
                            @elseif($targetMode === 'both') bg-indigo-100 text-indigo-800
                            @else bg-blue-100 text-blue-800 @endif">
                            @if($targetMode === 'lockscreen') Lock Screen Saja
                            @elseif($targetMode === 'both') Desktop & Lock Screen
                            @else Desktop Saja @endif
                        </span>
                    @elseif ($deployment->powerProfile)
                        · Profile: <strong>{{ $deployment->powerProfile->name }}</strong>
                    @elseif ($deployment->type === 'password' && !empty($deployment->payload['username']))
                        · Akun Target: <strong>{{ $deployment->payload['username'] }}</strong> ({{ $deployment->payload['account_type'] ?? 'local' }})
                    @endif
                </p>
            </div>
        </div>

        <div class="flex items-center gap-3 flex-wrap">
            <a href="{{ route('reports.export-deployment', $deployment->id) }}" class="px-3 py-2 bg-white hover:bg-slate-50 border border-slate-300 text-slate-700 text-xs font-semibold rounded-xl shadow-xs transition flex items-center gap-2">
                <svg class="w-4 h-4 text-slate-500" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M12 10v6m0 0l-3-3m3 3l3-3m2 8H7a2 2 0 01-2-2V5a2 2 0 012-2h5.586a1 1 0 01.707.293l5.414 5.414a1 1 0 01.293.707V19a2 2 0 01-2 2z"/></svg>
                <span>Export CSV</span>
            </a>

            @if (in_array($deployment->status, ['queued', 'running']) || $stats['pending'] > 0)
                <form action="{{ route('deployments.process-now', $deployment->id) }}" method="POST">
                    @csrf
                    <button type="submit" class="px-3 py-2 bg-blue-600 hover:bg-blue-500 text-white text-xs font-semibold rounded-xl shadow-xs transition flex items-center gap-2">
                        <svg class="w-4 h-4" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M14.752 11.168l-3.197-2.132A1 1 0 0010 9.87v4.263a1 1 0 001.555.832l3.197-2.132a1 1 0 000-1.664z"/><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M21 12a9 9 0 11-18 0 9 9 0 0118 0z"/></svg>
                        <span>Proses Antrean Sekarang</span>
                    </button>
                </form>

                <form action="{{ route('deployments.cancel', $deployment->id) }}" method="POST" onsubmit="return confirm('Apakah Anda yakin ingin membatalkan deployment ini? Perangkat yang belum selesai tidak akan diproses.');">
                    @csrf
                    <button type="submit" class="px-3 py-2 bg-rose-600 hover:bg-rose-500 text-white text-xs font-semibold rounded-xl shadow-xs transition flex items-center gap-2">
                        <svg class="w-4 h-4" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M6 18L18 6M6 6l12 12"/></svg>
                        <span>Cancel Deploy</span>
                    </button>
                </form>
            @endif

            @if ($stats['failed'] > 0 || $stats['offline'] > 0)
                <form action="{{ route('deployments.retry', $deployment->id) }}" method="POST">
                    @csrf
                    <button type="submit" class="px-4 py-2 bg-amber-600 hover:bg-amber-500 text-white text-xs font-semibold rounded-xl shadow-xs transition flex items-center gap-2">
                        <svg class="w-4 h-4" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M4 4v5h.582m15.356 2A8.001 8.001 0 004.582 9m0 0H9m11 11v-5h-.581m0 0a8.003 8.003 0 01-15.357-2m15.357 2H15"/></svg>
                        <span>Coba Ulang Target Gagal ({{ $stats['failed'] + $stats['offline'] }})</span>
                    </button>
                </form>
            @endif
        </div>
    </div>

    <!-- Status Feedback Notifications Banner -->
    @if ($deployment->status === 'succeeded')
        <div class="p-4 rounded-2xl bg-emerald-50 border border-emerald-200 text-emerald-900 flex items-center justify-between shadow-xs">
            <div class="flex items-center gap-3">
                <div class="w-10 h-10 rounded-xl bg-emerald-500 text-white flex items-center justify-center shrink-0 shadow-xs">
                    <svg class="w-6 h-6" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M5 13l4 4L19 7"/></svg>
                </div>
                <div>
                    <h4 class="font-bold text-sm text-emerald-950">Deployment Berhasil 100%!</h4>
                    <p class="text-xs text-emerald-700">Semua {{ $stats['succeeded'] }} laptop target telah sukses menerima dan menerapkan konfigurasi tanpa ada kegagalan.</p>
                </div>
            </div>
            <span class="px-3 py-1 rounded-full bg-emerald-200/80 text-emerald-800 text-xs font-extrabold uppercase">Sukses</span>
        </div>
    @elseif ($deployment->status === 'failed')
        <div class="p-4 rounded-2xl bg-rose-50 border border-rose-200 text-rose-900 flex items-center justify-between shadow-xs">
            <div class="flex items-center gap-3">
                <div class="w-10 h-10 rounded-xl bg-rose-500 text-white flex items-center justify-center shrink-0 shadow-xs">
                    <svg class="w-6 h-6" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M6 18L18 6M6 6l12 12"/></svg>
                </div>
                <div>
                    <h4 class="font-bold text-sm text-rose-950">Deployment Mengalami Kegagalan</h4>
                    <p class="text-xs text-rose-700">Terdapat {{ $stats['failed'] + $stats['offline'] }} laptop yang tidak berhasil. Periksa rincian pesan error pada tabel atau gunakan tombol Coba Ulang di atas.</p>
                </div>
            </div>
            <span class="px-3 py-1 rounded-full bg-rose-200/80 text-rose-800 text-xs font-extrabold uppercase">Gagal</span>
        </div>
    @elseif ($deployment->status === 'partial')
        <div class="p-4 rounded-2xl bg-amber-50 border border-amber-200 text-amber-900 flex items-center justify-between shadow-xs">
            <div class="flex items-center gap-3">
                <div class="w-10 h-10 rounded-xl bg-amber-500 text-white flex items-center justify-center shrink-0 shadow-xs">
                    <svg class="w-6 h-6" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M12 9v2m0 4h.01m-6.938 4h13.856c1.54 0 2.502-1.667 1.732-3L13.732 4c-.77-1.333-2.694-1.333-3.464 0L3.34 16c-.77 1.333.192 3 1.732 3z"/></svg>
                </div>
                <div>
                    <h4 class="font-bold text-sm text-amber-950">Deployment Sebagian Selesai</h4>
                    <p class="text-xs text-amber-700">{{ $stats['succeeded'] }} laptop berhasil, namun {{ $stats['failed'] + $stats['offline'] }} laptop gagal/offline. Anda dapat mencoba ulang kapan saja.</p>
                </div>
            </div>
            <span class="px-3 py-1 rounded-full bg-amber-200/80 text-amber-800 text-xs font-extrabold uppercase">Sebagian</span>
        </div>
    @elseif ($deployment->status === 'cancelled')
        <div class="p-4 rounded-2xl bg-slate-100 border border-slate-300 text-slate-800 flex items-center justify-between shadow-xs">
            <div class="flex items-center gap-3">
                <div class="w-10 h-10 rounded-xl bg-slate-500 text-white flex items-center justify-center shrink-0 shadow-xs">
                    <svg class="w-6 h-6" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M18.364 18.364A9 9 0 005.636 5.636m12.728 12.728A9 9 0 015.636 5.636m12.728 12.728L5.636 5.636"/></svg>
                </div>
                <div>
                    <h4 class="font-bold text-sm text-slate-900">Deployment Dibatalkan</h4>
                    <p class="text-xs text-slate-600">Proses deployment telah dibatalkan oleh administrator. Perangkat yang belum dieksekusi ditandai 'cancelled'.</p>
                </div>
            </div>
            <span class="px-3 py-1 rounded-full bg-slate-200 text-slate-700 text-xs font-extrabold uppercase">Dibatalkan</span>
        </div>
    @elseif (in_array($deployment->status, ['queued', 'running']))
        <div class="p-4 rounded-2xl bg-blue-50 border border-blue-200 text-blue-900 flex items-center justify-between shadow-xs">
            <div class="flex items-center gap-3">
                <div class="w-10 h-10 rounded-xl bg-blue-500 text-white flex items-center justify-center shrink-0 shadow-xs animate-spin">
                    <svg class="w-6 h-6" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M4 4v5h.582m15.356 2A8.001 8.001 0 004.582 9m0 0H9m11 11v-5h-.581m0 0a8.003 8.003 0 01-15.357-2m15.357 2H15"/></svg>
                </div>
                <div>
                    <h4 class="font-bold text-sm text-blue-950">Deployment Sedang Diproses ({{ $stats['pending'] }} antrean aktif)...</h4>
                    <p class="text-xs text-blue-700">Halaman ini akan otomatis diperbarui setiap 5 detik hingga seluruh laptop selesai diproses. Anda juga dapat klik <strong>Proses Antrean Sekarang</strong> atau <strong>Cancel Deploy</strong>.</p>
                </div>
            </div>
            <span class="px-3 py-1 rounded-full bg-blue-200/80 text-blue-800 text-xs font-extrabold uppercase animate-pulse">Running</span>
        </div>
        <script>
            setTimeout(function() {
                window.location.reload();
            }, 5000);
        </script>
    @endif
    </div>

    <!-- Progress Overview Panel -->
    <div class="bg-white p-6 rounded-2xl border border-slate-200/80 shadow-xs space-y-4">
        <div class="flex items-center justify-between text-xs font-semibold text-slate-700">
            <span>Overall Execution Progress: <strong>{{ $deployment->success_rate }}% Succeeded</strong></span>
            <span>{{ $stats['succeeded'] }} dari {{ $stats['total'] }} Perangkat Selesai</span>
        </div>

        <div class="w-full bg-slate-100 h-3 rounded-full overflow-hidden flex">
            <div class="bg-emerald-500 h-full transition-all duration-500" style="width: {{ $stats['total'] > 0 ? ($stats['succeeded'] / $stats['total']) * 100 : 0 }}%" title="Succeeded"></div>
            <div class="bg-rose-500 h-full transition-all duration-500" style="width: {{ $stats['total'] > 0 ? ($stats['failed'] / $stats['total']) * 100 : 0 }}%" title="Failed"></div>
            <div class="bg-slate-400 h-full transition-all duration-500" style="width: {{ $stats['total'] > 0 ? ($stats['offline'] / $stats['total']) * 100 : 0 }}%" title="Offline"></div>
            <div class="bg-blue-400 h-full transition-all duration-500" style="width: {{ $stats['total'] > 0 ? ($stats['pending'] / $stats['total']) * 100 : 0 }}%" title="Pending / Running"></div>
        </div>

        <!-- Metric Stat Badges -->
        <div class="grid grid-cols-2 md:grid-cols-5 gap-3 pt-2">
            <a href="{{ route('deployments.show', $deployment->id) }}" class="p-3 rounded-xl border border-slate-200 bg-slate-50/50 hover:bg-slate-50 text-center transition">
                <span class="text-[10px] uppercase font-bold text-slate-400 block">Total Target</span>
                <span class="text-xl font-extrabold text-slate-900 mt-1 block">{{ $stats['total'] }}</span>
            </a>
            <a href="{{ route('deployments.show', [$deployment->id, 'status' => 'succeeded']) }}" class="p-3 rounded-xl border border-emerald-200 bg-emerald-50/40 hover:bg-emerald-50 text-center transition">
                <span class="text-[10px] uppercase font-bold text-emerald-600 block">Berhasil</span>
                <span class="text-xl font-extrabold text-emerald-700 mt-1 block">{{ $stats['succeeded'] }}</span>
            </a>
            <a href="{{ route('deployments.show', [$deployment->id, 'status' => 'failed']) }}" class="p-3 rounded-xl border border-rose-200 bg-rose-50/40 hover:bg-rose-50 text-center transition">
                <span class="text-[10px] uppercase font-bold text-rose-600 block">Gagal Eksekusi</span>
                <span class="text-xl font-extrabold text-rose-700 mt-1 block">{{ $stats['failed'] }}</span>
            </a>
            <a href="{{ route('deployments.show', [$deployment->id, 'status' => 'offline']) }}" class="p-3 rounded-xl border border-slate-300 bg-slate-100 hover:bg-slate-200/60 text-center transition">
                <span class="text-[10px] uppercase font-bold text-slate-600 block">Perangkat Offline</span>
                <span class="text-xl font-extrabold text-slate-800 mt-1 block">{{ $stats['offline'] }}</span>
            </a>
            <a href="{{ route('deployments.show', [$deployment->id, 'status' => 'pending']) }}" class="p-3 rounded-xl border border-blue-200 bg-blue-50/40 hover:bg-blue-50 text-center transition">
                <span class="text-[10px] uppercase font-bold text-blue-600 block">Antrean / Proses</span>
                <span class="text-xl font-extrabold text-blue-700 mt-1 block">{{ $stats['pending'] }}</span>
            </a>
        </div>
    </div>

    <!-- Target Devices Table -->
    <div class="bg-white rounded-2xl border border-slate-200/80 shadow-xs overflow-hidden">
        <div class="p-4 border-b border-slate-100 flex items-center justify-between">
            <h3 class="font-bold text-slate-900 text-sm">Status Rinci Perangkat Target</h3>
            <form method="GET" action="{{ route('deployments.show', $deployment->id) }}" class="flex items-center gap-2">
                <input type="text" name="search" value="{{ request('search') }}" placeholder="Cari hostname / IP..."
                       class="px-3 py-1.5 rounded-lg border border-slate-300 text-xs focus:outline-none focus:ring-1 focus:ring-blue-500">
                <button type="submit" class="px-3 py-1.5 bg-slate-800 text-white rounded-lg text-xs font-semibold">Cari</button>
            </form>
        </div>

        <div class="overflow-x-auto">
            <table class="w-full text-left border-collapse text-xs">
                <thead>
                    <tr class="bg-slate-50/80 border-b border-slate-200 text-[11px] font-bold uppercase tracking-wider text-slate-500">
                        <th class="py-3 px-6">Laptop / Hostname</th>
                        <th class="py-3 px-6">IP Address</th>
                        <th class="py-3 px-6">Status Eksekusi</th>
                        <th class="py-3 px-6">Percobaan</th>
                        <th class="py-3 px-6">Waktu Mulai</th>
                        <th class="py-3 px-6">Waktu Selesai</th>
                        <th class="py-3 px-6">Pesan / Hasil Error</th>
                    </tr>
                </thead>
                <tbody class="divide-y divide-slate-100">
                    @forelse ($items as $item)
                        <tr class="hover:bg-slate-50/60 transition">
                            <td class="py-3 px-6">
                                <a href="{{ route('devices.show', $item->device_id) }}" class="font-bold text-slate-900 hover:text-blue-600">
                                    {{ $item->device?->hostname }}
                                </a>
                                <div class="text-[10px] text-slate-400 font-mono">{{ $item->device?->mesh_device_id }}</div>
                            </td>
                            <td class="py-3 px-6 font-mono text-slate-700">
                                {{ $item->device?->ip_address ?? '—' }}
                            </td>
                            <td class="py-3 px-6">
                                <span class="px-2.5 py-0.5 rounded-full text-[11px] font-bold uppercase
                                    @if($item->status === 'succeeded') bg-emerald-100 text-emerald-800
                                    @elseif($item->status === 'failed') bg-rose-100 text-rose-800
                                    @elseif($item->status === 'offline') bg-slate-100 text-slate-600
                                    @elseif($item->status === 'cancelled') bg-slate-200 text-slate-700
                                    @elseif($item->status === 'running') bg-blue-100 text-blue-800 animate-pulse
                                    @else bg-blue-50 text-blue-700 @endif">
                                    {{ $item->status }}
                                </span>
                            </td>
                            <td class="py-3 px-6 font-mono text-slate-800">
                                {{ $item->attempt_count }}x
                            </td>
                            <td class="py-3 px-6 text-slate-500 text-[11px]">
                                {{ $item->started_at?->format('H:i:s') ?? '—' }}
                            </td>
                            <td class="py-3 px-6 text-slate-500 text-[11px]">
                                {{ $item->finished_at?->format('H:i:s') ?? '—' }}
                            </td>
                            <td class="py-3 px-6">
                                @if ($item->last_error_message)
                                    <span class="text-rose-600 font-medium text-[11px] block max-w-xs truncate" title="{{ $item->last_error_message }}">
                                        {{ $item->last_error_message }}
                                    </span>
                                @elseif ($item->status === 'succeeded')
                                    <span class="text-emerald-600 text-[11px]">Sukses terverifikasi.</span>
                                @else
                                    <span class="text-slate-400 text-[11px]">Menunggu antrean worker...</span>
                                @endif
                            </td>
                        </tr>
                    @empty
                        <tr>
                            <td colspan="7" class="py-12 text-center text-slate-400">
                                Tidak ada data perangkat pada filter status ini.
                            </td>
                        </tr>
                    @endforelse
                </tbody>
            </table>
        </div>

        <div class="p-4 border-t border-slate-100">
            {{ $items->links() }}
        </div>
    </div>

</div>
@endsection

