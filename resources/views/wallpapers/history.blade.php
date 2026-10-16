@extends('layouts.app')

@section('content')
<div class="space-y-6" x-data="{ 
    historyModal: false, 
    selectedDeviceName: '', 
    selectedHistoryItems: [],
    quickDeployModal: false,
    quickApplyTo: 'desktop',
    targetDeviceId: null,
    targetDeviceName: '',
    selectedWallpaperId: null
}">

    <!-- Header Actions & Tabs -->
    <div class="flex flex-col md:flex-row items-start md:items-center justify-between gap-4">
        <div>
            <h1 class="text-xl font-bold text-slate-900 tracking-tight">Riwayat Wallpaper Per Device</h1>
        </div>
        <div class="flex items-center gap-3">
            <a href="{{ route('wallpapers.index') }}" class="px-4 py-2 bg-blue-600 hover:bg-blue-500 text-white text-xs font-semibold rounded-xl shadow-xs transition flex items-center gap-2">
                <svg class="w-4 h-4" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M4 16l4.586-4.586a2 2 0 012.828 0L16 16m-2-2l1.586-1.586a2 2 0 012.828 0L20 14m-6-6h.01M6 20h12a2 2 0 002-2V6a2 2 0 00-2-2H6a2 2 0 00-2 2v12a2 2 0 002 2z"/></svg>
                <span>Katalog Wallpaper</span>
            </a>
        </div>
    </div>

    <!-- Sub-navigation Tabs -->
    <div class="flex items-center gap-2 border-b border-slate-200">
        <a href="{{ route('wallpapers.index') }}" class="px-4 py-2 text-xs font-semibold text-slate-500 hover:text-slate-800 border-b-2 border-transparent transition flex items-center gap-2">
            <svg class="w-4 h-4" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M4 16l4.586-4.586a2 2 0 012.828 0L16 16m-2-2l1.586-1.586a2 2 0 012.828 0L20 14m-6-6h.01M6 20h12a2 2 0 002-2V6a2 2 0 00-2-2H6a2 2 0 00-2 2v12a2 2 0 002 2z"/></svg>
            <span>Katalog Wallpaper</span>
        </a>
        <a href="{{ route('wallpapers.history') }}" class="px-4 py-2 text-xs font-bold border-b-2 border-blue-600 text-blue-600 flex items-center gap-2">
            <svg class="w-4 h-4" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M9 5H7a2 2 0 00-2 2v12a2 2 0 002 2h10a2 2 0 002-2V7a2 2 0 00-2-2h-2M9 5a2 2 0 002 2h2a2 2 0 002-2M9 5a2 2 0 012-2h2a2 2 0 012 2m-3 7h3m-3 4h3m-6-4h.01M9 16h.01"/></svg>
            <span>Riwayat Penggantian Setiap Device</span>
        </a>
    </div>

    <!-- Filter Bar -->
    <div class="bg-white p-4 rounded-2xl border border-slate-200 shadow-xs">
        <form method="GET" action="{{ route('wallpapers.history') }}" class="grid grid-cols-1 md:grid-cols-4 gap-3">
            <div>
                <label class="block text-[11px] font-bold text-slate-500 uppercase mb-1">Cari Laptop / Hostname</label>
                <input type="text" name="search" value="{{ request('search') }}" placeholder="Contoh: LAP-0002, LAP-0229..."
                       class="w-full px-3 py-2 rounded-xl bg-slate-50 border border-slate-300 text-xs focus:bg-white focus:outline-none focus:ring-1 focus:ring-blue-500">
            </div>

            <div>
                <label class="block text-[11px] font-bold text-slate-500 uppercase mb-1">Filter Wallpaper</label>
                <select name="wallpaper_id" class="w-full px-3 py-2 rounded-xl bg-slate-50 border border-slate-300 text-xs focus:bg-white focus:outline-none focus:ring-1 focus:ring-blue-500">
                    <option value="">Semua Wallpaper</option>
                    @foreach ($wallpapers as $wp)
                        <option value="{{ $wp->id }}" {{ request('wallpaper_id') == $wp->id ? 'selected' : '' }}>
                            {{ $wp->name }}
                        </option>
                    @endforeach
                </select>
            </div>

            <div>
                <label class="block text-[11px] font-bold text-slate-500 uppercase mb-1">Grup Divisi</label>
                <select name="group_id" class="w-full px-3 py-2 rounded-xl bg-slate-50 border border-slate-300 text-xs focus:bg-white focus:outline-none focus:ring-1 focus:ring-blue-500">
                    <option value="">Semua Grup</option>
                    @foreach ($groups as $grp)
                        <option value="{{ $grp->id }}" {{ request('group_id') == $grp->id ? 'selected' : '' }}>
                            {{ $grp->name }}
                        </option>
                    @endforeach
                </select>
            </div>

            <div class="flex items-end gap-2">
                <button type="submit" class="flex-1 px-4 py-2 bg-slate-800 hover:bg-slate-700 text-white rounded-xl text-xs font-semibold shadow-xs transition">
                    Terapkan Filter
                </button>
                @if(request()->hasAny(['search', 'wallpaper_id', 'group_id']))
                    <a href="{{ route('wallpapers.history') }}" class="px-3 py-2 bg-slate-100 hover:bg-slate-200 text-slate-600 rounded-xl text-xs font-semibold transition" title="Reset Filter">
                        Reset
                    </a>
                @endif
            </div>
        </form>
    </div>

    <!-- Table of Devices & Active Wallpaper -->
    <div class="bg-white rounded-2xl border border-slate-200 shadow-xs overflow-hidden">
        <div class="p-4 border-b border-slate-100 flex items-center justify-between">
            <h3 class="font-bold text-slate-900 text-sm">Status Wallpaper Terpasang Pada Laptop</h3>
            <span class="text-xs text-slate-400">Menampilkan {{ $devices->total() }} laptop terdaftar</span>
        </div>

        <div class="overflow-x-auto">
            <table class="w-full text-left border-collapse text-xs">
                <thead>
                    <tr class="bg-slate-50/80 border-b border-slate-200 text-[11px] font-bold uppercase tracking-wider text-slate-500">
                        <th class="py-3 px-6">Laptop / Hostname</th>
                        <th class="py-3 px-6">Status Koneksi</th>
                        <th class="py-3 px-6">Wallpaper Aktif Saat Ini</th>
                        <th class="py-3 px-6">Status Sinkronisasi</th>
                        <th class="py-3 px-6">Terakhir Diterapkan</th>
                        <th class="py-3 px-6">Riwayat</th>
                        <th class="py-3 px-6 text-right">Aksi</th>
                    </tr>
                </thead>
                <tbody class="divide-y divide-slate-100">
                    @forelse ($devices as $device)
                        @php
                            $wpState = $device->wallpaperState;
                            $historyItems = $device->deploymentItems;
                            $latestSuccessItem = $historyItems->firstWhere('status', 'succeeded');
                            $activeWallpaper = $latestSuccessItem?->deployment?->wallpaper;
                            $activeWallpaperName = $activeWallpaper?->name 
                                ?? $wpState?->desired_config['name'] 
                                ?? $wpState?->reported_config['current_wallpaper'] 
                                ?? null;
                            $lastAppliedAt = $latestSuccessItem?->finished_at 
                                ?? $wpState?->last_verified_at 
                                ?? null;
                        @endphp
                        <tr class="hover:bg-slate-50/60 transition">
                            <!-- Device Column -->
                            <td class="py-3.5 px-6">
                                <a href="{{ route('devices.show', $device->id) }}" class="font-bold text-slate-900 hover:text-blue-600 block text-sm">
                                    {{ $device->hostname }}
                                </a>
                                <div class="text-[11px] font-mono text-slate-400 mt-0.5">
                                    {{ $device->ip_address ?? '—' }}
                                    @if($device->groups->isNotEmpty())
                                        · <span class="text-slate-500">{{ $device->groups->pluck('name')->join(', ') }}</span>
                                    @endif
                                </div>
                            </td>

                            <!-- Connection Status -->
                            <td class="py-3.5 px-6 whitespace-nowrap">
                                @if($device->connection_status === 'online')
                                    <span class="inline-flex items-center gap-1.5 px-2 py-0.5 rounded-full text-[10px] font-bold bg-emerald-100 text-emerald-800">
                                        <span class="w-1.5 h-1.5 rounded-full bg-emerald-500"></span> Online
                                    </span>
                                @else
                                    <span class="inline-flex items-center gap-1.5 px-2 py-0.5 rounded-full text-[10px] font-semibold bg-slate-100 text-slate-600">
                                        <span class="w-1.5 h-1.5 rounded-full bg-slate-400"></span> Offline
                                    </span>
                                @endif
                            </td>

                            <!-- Active Wallpaper with Preview -->
                            <td class="py-3.5 px-6">
                                @if ($activeWallpaper)
                                    <div class="flex items-center gap-3">
                                        <div class="w-14 h-9 rounded-lg bg-slate-900 overflow-hidden shrink-0 border border-slate-200 shadow-2xs">
                                            <img src="{{ route('wallpapers.preview', $activeWallpaper->id) }}" alt="{{ $activeWallpaper->name }}" class="w-full h-full object-cover">
                                        </div>
                                        <div class="min-w-0">
                                            <span class="font-bold text-slate-900 block truncate">{{ $activeWallpaper->name }}</span>
                                            <span class="text-[10px] text-slate-400 font-mono block">
                                                SHA256: {{ substr($activeWallpaper->sha256, 0, 10) }}...
                                            </span>
                                        </div>
                                    </div>
                                @elseif ($activeWallpaperName)
                                    <div class="flex items-center gap-2">
                                        <div class="w-8 h-8 rounded-lg bg-blue-50 border border-blue-200 text-blue-700 flex items-center justify-center font-bold text-xs shrink-0">
                                            WP
                                        </div>
                                        <div>
                                            <span class="font-semibold text-slate-800 block">{{ $activeWallpaperName }}</span>
                                            <span class="text-[10px] text-slate-400">Tercatat di konfigurasi</span>
                                        </div>
                                    </div>
                                @else
                                    <span class="text-slate-400 italic">Belum ada wallpaper terpasang</span>
                                @endif
                            </td>

                            <!-- Sync Status -->
                            <td class="py-3.5 px-6 whitespace-nowrap">
                                @if($wpState)
                                    <span class="px-2.5 py-0.5 rounded-full text-[10px] font-bold uppercase
                                        @if($wpState->sync_status === 'in_sync') bg-emerald-100 text-emerald-800
                                        @elseif($wpState->sync_status === 'overridden_by_user') bg-purple-100 text-purple-800
                                        @else bg-amber-100 text-amber-800 @endif">
                                        {{ str_replace('_', ' ', $wpState->sync_status) }}
                                    </span>
                                @elseif($activeWallpaper)
                                    <span class="px-2.5 py-0.5 rounded-full text-[10px] font-bold uppercase bg-emerald-100 text-emerald-800">
                                        in sync
                                    </span>
                                @else
                                    <span class="text-slate-400 text-[11px]">—</span>
                                @endif
                            </td>

                            <!-- Last Applied At -->
                            <td class="py-3.5 px-6 whitespace-nowrap">
                                @if($lastAppliedAt)
                                    <span class="font-medium text-slate-700 block">{{ $lastAppliedAt->format('d M Y, H:i') }}</span>
                                    <span class="text-[10px] text-slate-400">{{ $lastAppliedAt->diffForHumans() }}</span>
                                @else
                                    <span class="text-slate-400">—</span>
                                @endif
                            </td>

                            <!-- History Count & Detail Modal Trigger -->
                            <td class="py-3.5 px-6 whitespace-nowrap">
                                @if($historyItems->isNotEmpty())
                                    @php
                                        $serializedHistory = $historyItems->map(function($it) {
                                            $applyTo = $it->deployment?->payload['apply_to'] ?? 'desktop';
                                            $targetText = match($applyTo) {
                                                'lockscreen' => 'Lock Screen',
                                                'both' => 'Desktop & Lock',
                                                default => 'Desktop',
                                            };
                                            return [
                                                'id' => $it->id,
                                                'title' => $it->deployment?->title ?? 'Deployment #' . $it->deployment_id,
                                                'wallpaper_name' => $it->deployment?->wallpaper?->name ?? 'Wallpaper #' . $it->deployment?->wallpaper_id,
                                                'wallpaper_id' => $it->deployment?->wallpaper_id,
                                                'apply_to' => $targetText,
                                                'status' => $it->status,
                                                'finished_at' => $it->finished_at ? $it->finished_at->format('d M Y, H:i') : ($it->created_at ? $it->created_at->format('d M Y, H:i') : '—'),
                                                'creator' => $it->deployment?->creator?->name ?? 'Admin',
                                                'error' => $it->last_error_message,
                                            ];
                                        })->values()->toJson();
                                    @endphp
                                    <button type="button" 
                                            @click="selectedDeviceName = '{{ addslashes($device->hostname) }}'; selectedHistoryItems = {{ $serializedHistory }}; historyModal = true"
                                            class="inline-flex items-center gap-1.5 px-2.5 py-1 bg-slate-100 hover:bg-slate-200 text-slate-700 font-semibold rounded-lg text-xs transition">
                                        <svg class="w-3.5 h-3.5 text-slate-500" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M12 8v4l3 3m6-3a9 9 0 11-18 0 9 9 0 0118 0z"/></svg>
                                        <span>{{ $historyItems->count() }}x Riwayat</span>
                                    </button>
                                @else
                                    <span class="text-slate-400 text-[11px]">0x riwayat</span>
                                @endif
                            </td>

                            <!-- Action -->
                            <td class="py-3.5 px-6 text-right whitespace-nowrap">
                                <div class="flex items-center justify-end gap-1.5">
                                    <button type="button"
                                            @click="targetDeviceId = {{ $device->id }}; targetDeviceName = '{{ addslashes($device->hostname) }}'; quickDeployModal = true"
                                            class="px-2.5 py-1.5 bg-blue-50 hover:bg-blue-100 text-blue-700 border border-blue-200 rounded-lg font-semibold text-xs transition">
                                        Ganti Wallpaper
                                    </button>
                                    <a href="{{ route('devices.show', $device->id) }}" class="p-1.5 bg-slate-100 hover:bg-slate-200 text-slate-600 rounded-lg transition" title="Lihat Detail Laptop">
                                        <svg class="w-3.5 h-3.5" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M9 5l7 7-7 7"/></svg>
                                    </a>
                                </div>
                            </td>
                        </tr>
                    @empty
                        <tr>
                            <td colspan="7" class="text-center py-12 text-slate-400">
                                Tidak ada data laptop yang cocok dengan filter pencarian.
                            </td>
                        </tr>
                    @endforelse
                </tbody>
            </table>
        </div>

        <div class="p-4 border-t border-slate-100">
            {{ $devices->links() }}
        </div>
    </div>

    <!-- Modal Riwayat Kronologis Pergantian Wallpaper -->
    <div x-show="historyModal" x-cloak class="fixed inset-0 z-50 flex items-center justify-center p-4 bg-slate-900/60 backdrop-blur-xs">
        <div @click.away="historyModal = false" class="bg-white rounded-2xl border border-slate-200 shadow-2xl max-w-2xl w-full p-6 space-y-4">
            <div class="flex items-center justify-between pb-3 border-b border-slate-100">
                <div>
                    <h3 class="font-bold text-slate-900 text-base">Riwayat Pergantian Wallpaper</h3>
                    <p class="text-xs text-slate-500 mt-0.5" x-text="'Laptop: ' + selectedDeviceName"></p>
                </div>
                <button @click="historyModal = false" class="text-slate-400 hover:text-slate-600 text-lg">&times;</button>
            </div>

            <!-- Timeline List -->
            <div class="max-h-96 overflow-y-auto space-y-3 pr-1">
                <template x-for="(item, idx) in selectedHistoryItems" :key="item.id">
                    <div class="p-3.5 rounded-xl border border-slate-200/80 bg-slate-50/50 flex items-start justify-between gap-3 hover:bg-slate-50 transition">
                        <div class="flex items-start gap-3">
                            <div class="w-8 h-8 rounded-lg flex items-center justify-center shrink-0 mt-0.5 text-xs font-bold"
                                 :class="item.status === 'succeeded' ? 'bg-emerald-100 text-emerald-800' : (item.status === 'failed' ? 'bg-rose-100 text-rose-800' : 'bg-slate-200 text-slate-700')">
                                <span x-text="idx + 1"></span>
                            </div>
                            <div>
                                <div class="flex items-center gap-2">
                                    <h4 class="font-bold text-slate-900 text-xs" x-text="item.wallpaper_name"></h4>
                                    <span class="text-[9px] px-1.5 py-0.5 rounded bg-blue-50 text-blue-700 font-semibold" x-text="item.apply_to"></span>
                                </div>
                                <p class="text-[11px] text-slate-500 mt-0.5" x-text="'Tugas: ' + item.title"></p>
                                <p class="text-[10px] text-slate-400 mt-0.5" x-text="'Diterapkan oleh: ' + item.creator + ' · ' + item.finished_at"></p>
                                <template x-if="item.error">
                                    <p class="text-[10px] text-rose-600 mt-1 font-mono bg-rose-50 p-1.5 rounded" x-text="'Error: ' + item.error"></p>
                                </template>
                            </div>
                        </div>

                        <span class="px-2 py-0.5 rounded-full text-[10px] font-bold uppercase shrink-0"
                              :class="item.status === 'succeeded' ? 'bg-emerald-100 text-emerald-800' : (item.status === 'failed' ? 'bg-rose-100 text-rose-800' : 'bg-slate-200 text-slate-700')"
                              x-text="item.status">
                        </span>
                    </div>
                </template>
            </div>

            <div class="pt-3 border-t border-slate-100 flex justify-end">
                <button type="button" @click="historyModal = false" class="px-4 py-2 bg-slate-100 text-slate-700 rounded-xl text-xs font-semibold">Tutup</button>
            </div>
        </div>
    </div>

    <!-- Quick Deploy Modal (Khusus Laptop Ini) -->
    <div x-show="quickDeployModal" x-cloak class="fixed inset-0 z-50 flex items-center justify-center p-4 bg-slate-900/60 backdrop-blur-xs">
        <div @click.away="quickDeployModal = false" class="bg-white rounded-2xl border border-slate-200 shadow-2xl max-w-lg w-full p-6 space-y-4">
            <div class="flex items-center justify-between pb-3 border-b border-slate-100">
                <div>
                    <h3 class="font-bold text-slate-900 text-base">Ganti Wallpaper Laptop</h3>
                    <p class="text-xs text-slate-500 mt-0.5" x-text="'Target: ' + targetDeviceName"></p>
                </div>
                <button @click="quickDeployModal = false" class="text-slate-400 hover:text-slate-600">&times;</button>
            </div>

            <form action="{{ route('wallpapers.deploy') }}" method="POST" class="space-y-4">
                @csrf
                <input type="hidden" name="target_type" value="devices">
                <input type="hidden" name="target_device_ids[]" :value="targetDeviceId">

                <div>
                    <label class="block text-xs font-semibold text-slate-700 uppercase mb-2">Terapkan Gambar Ke</label>
                    <div class="grid grid-cols-3 gap-2">
                        <label class="p-2.5 rounded-xl border cursor-pointer transition text-xs flex flex-col items-center justify-center text-center gap-1"
                               :class="quickApplyTo === 'desktop' ? 'border-blue-500 bg-blue-50 text-blue-900 font-bold' : 'border-slate-200 bg-slate-50 text-slate-700'">
                            <input type="radio" name="apply_to" value="desktop" x-model="quickApplyTo" class="hidden">
                            <span class="flex items-center gap-1.5 font-semibold">
                                <svg class="w-3.5 h-3.5 text-blue-600" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M9.75 17L9 20l-1 1h8l-1-1-.75-3M3 13h18M5 17h14a2 2 0 002-2V5a2 2 0 00-2-2H5a2 2 0 00-2 2v10a2 2 0 002 2z"/></svg>
                                Desktop
                            </span>
                            <span class="text-[10px] text-slate-500 font-normal">Latar utama</span>
                        </label>
                        <label class="p-2.5 rounded-xl border cursor-pointer transition text-xs flex flex-col items-center justify-center text-center gap-1"
                               :class="quickApplyTo === 'lockscreen' ? 'border-blue-500 bg-blue-50 text-blue-900 font-bold' : 'border-slate-200 bg-slate-50 text-slate-700'">
                            <input type="radio" name="apply_to" value="lockscreen" x-model="quickApplyTo" class="hidden">
                            <span class="flex items-center gap-1.5 font-semibold">
                                <svg class="w-3.5 h-3.5 text-blue-600" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M12 15v2m-6 4h12a2 2 0 002-2v-6a2 2 0 00-2-2H6a2 2 0 00-2 2v6a2 2 0 002 2zm10-10V7a4 4 0 00-8 0v4h8z"/></svg>
                                Lock Screen
                            </span>
                            <span class="text-[10px] text-slate-500 font-normal">Layar kunci</span>
                        </label>
                        <label class="p-2.5 rounded-xl border cursor-pointer transition text-xs flex flex-col items-center justify-center text-center gap-1"
                               :class="quickApplyTo === 'both' ? 'border-blue-500 bg-blue-50 text-blue-900 font-bold' : 'border-slate-200 bg-slate-50 text-slate-700'">
                            <input type="radio" name="apply_to" value="both" x-model="quickApplyTo" class="hidden">
                            <span class="flex items-center gap-1.5 font-semibold">
                                <svg class="w-3.5 h-3.5 text-blue-600" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M4 5a1 1 0 011-1h14a1 1 0 011 1v2a1 1 0 01-1 1H5a1 1 0 01-1-1V5zM4 13a1 1 0 011-1h6a1 1 0 011 1v6a1 1 0 01-1 1H5a1 1 0 01-1-1v-6zM16 13a1 1 0 011-1h2a1 1 0 011 1v6a1 1 0 01-1 1h-2a1 1 0 01-1-1v-6z"/></svg>
                                Keduanya
                            </span>
                            <span class="text-[10px] text-slate-500 font-normal">Desktop & Lock</span>
                        </label>
                    </div>
                </div>

                <div>
                    <label class="block text-xs font-semibold text-slate-700 uppercase mb-2">Pilih Wallpaper dari Katalog</label>
                    <div class="grid grid-cols-2 gap-3 max-h-60 overflow-y-auto p-1">
                        @foreach ($wallpapers as $wp)
                            <label class="p-2 rounded-xl border cursor-pointer transition flex flex-col gap-1.5"
                                   :class="selectedWallpaperId === {{ $wp->id }} ? 'border-blue-500 bg-blue-50 ring-2 ring-blue-500/20' : 'border-slate-200 bg-slate-50 hover:bg-slate-100/60'">
                                <input type="radio" name="wallpaper_id" value="{{ $wp->id }}" x-model="selectedWallpaperId" required class="hidden">
                                <div class="h-20 w-full rounded-lg bg-slate-900 overflow-hidden">
                                    <img src="{{ route('wallpapers.preview', $wp->id) }}" alt="{{ $wp->name }}" class="w-full h-full object-cover">
                                </div>
                                <span class="font-bold text-xs text-slate-900 truncate">{{ $wp->name }}</span>
                            </label>
                        @endforeach
                    </div>
                </div>

                <div class="pt-3 border-t border-slate-100 flex justify-end gap-3">
                    <button type="button" @click="quickDeployModal = false" class="px-4 py-2 bg-slate-100 text-slate-700 rounded-xl text-xs font-semibold">Batal</button>
                    <button type="submit" class="px-5 py-2 bg-blue-600 hover:bg-blue-500 text-white rounded-xl text-xs font-semibold shadow-xs">Terapkan Sekarang</button>
                </div>
            </form>
        </div>
    </div>

</div>
@endsection

