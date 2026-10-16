@extends('layouts.app')

@section('content')
<div class="space-y-6">

    <!-- Header Actions -->
    <div class="flex flex-col md:flex-row items-start md:items-center justify-between gap-4">
        <div>
            <h1 class="text-xl font-bold text-slate-900 tracking-tight">Device Inventory</h1>
            <p class="text-xs text-slate-500">Kelola {{ number_format($devices->total()) }} laptop Windows yang terdaftar melalui MeshCentral</p>
        </div>
        <div class="flex items-center gap-3">
            <a href="{{ route('reports.export-devices') }}" class="px-3 py-2 bg-white hover:bg-slate-50 border border-slate-300 text-slate-700 text-xs font-semibold rounded-xl shadow-xs transition flex items-center gap-2">
                <svg class="w-4 h-4 text-slate-500" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M12 10v6m0 0l-3-3m3 3l3-3m2 8H7a2 2 0 01-2-2V5a2 2 0 012-2h5.586a1 1 0 01.707.293l5.414 5.414a1 1 0 01.293.707V19a2 2 0 01-2 2z"/></svg>
                <span>Export CSV</span>
            </a>
            <form action="{{ route('dashboard.sync') }}" method="POST">
                @csrf
                <button type="submit" class="px-4 py-2 bg-blue-600 hover:bg-blue-500 text-white text-xs font-semibold rounded-xl shadow-sm transition flex items-center gap-2">
                    <svg class="w-4 h-4" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M4 4v5h.582m15.356 2A8.001 8.001 0 004.582 9m0 0H9m11 11v-5h-.581m0 0a8.003 8.003 0 01-15.357-2m15.357 2H15"/></svg>
                    <span>Sinkronisasi Sekarang</span>
                </button>
            </form>
        </div>
    </div>

    <!-- Room Quick Pills (DHCP Subnet Ruangan)
    <div class="bg-white p-3.5 rounded-2xl border border-slate-200/80 shadow-xs">
        <div class="flex items-center justify-between mb-2.5 px-1">
            <div class="flex items-center gap-2">
                <span class="w-2.5 h-2.5 rounded-full bg-blue-600 animate-pulse"></span>
                <span class="text-xs font-bold text-slate-800 uppercase tracking-wider">Lokasi Ruangan (DHCP Subnet: 192.168.[Ruangan].x)</span>
            </div>
            @if (request('room'))
                <a href="{{ route('devices.index', request()->except('room', 'page')) }}" class="text-[11px] font-semibold text-rose-600 hover:text-rose-700 flex items-center gap-1 transition">
                    <span>Hapus Filter Ruangan &times;</span>
                </a>
            @endif
        </div>
        <div class="flex items-center gap-2 overflow-x-auto pb-1.5 scrollbar-thin">
            <a href="{{ route('devices.index', request()->except('room', 'page')) }}"
               class="px-3 py-1.5 rounded-xl text-xs font-semibold whitespace-nowrap transition border {{ !request('room') ? 'bg-slate-900 text-white border-slate-900 shadow-xs' : 'bg-slate-50 text-slate-600 border-slate-200 hover:bg-slate-100' }}">
                Semua Ruangan
            </a>
            @foreach ($availableRooms as $r)
                @php $isActive = request('room') == (string)$r['number']; @endphp
                <a href="{{ route('devices.index', array_merge(request()->except('page'), ['room' => $r['number']])) }}"
                   class="px-3 py-1.5 rounded-xl text-xs font-semibold whitespace-nowrap transition border flex items-center gap-1.5 {{ $isActive ? 'bg-blue-600 text-white border-blue-600 shadow-xs' : 'bg-slate-50 text-slate-700 border-slate-200 hover:bg-slate-100' }}">
                    <span>Ruangan {{ $r['number'] }}</span>
                    <span class="px-1.5 py-0.2 rounded-full text-[10px] font-bold {{ $isActive ? 'bg-blue-700 text-blue-100' : 'bg-slate-200 text-slate-700' }}">
                        {{ $r['count'] }}
                    </span>
                    @if ($r['online_count'] > 0)
                        <span class="w-1.5 h-1.5 rounded-full {{ $isActive ? 'bg-emerald-300' : 'bg-emerald-500' }}" title="{{ $r['online_count'] }} laptop online"></span>
                    @endif
                </a>
            @endforeach
        </div>
    </div> -->

    <!-- Filter & Search Bar -->
    <div class="bg-white p-4 rounded-2xl border border-slate-200/80 shadow-xs">
        <form method="GET" action="{{ route('devices.index') }}" class="space-y-3">
            <div class="grid grid-cols-1 md:grid-cols-12 gap-3">
                <!-- Search Hostname / User / Mesh ID -->
                <div class="md:col-span-4 relative">
                    <div class="absolute inset-y-0 left-0 pl-3.5 flex items-center pointer-events-none text-slate-400">
                        <svg class="w-4 h-4" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M21 21l-6-6m2-5a7 7 0 11-14 0 7 7 0 0114 0z"/></svg>
                    </div>
                    <input type="text" name="search" value="{{ request('search') }}" placeholder="Cari Hostname, User, Mesh ID..."
                           class="w-full pl-10 pr-3 py-2 rounded-xl bg-slate-50 border border-slate-300 text-xs focus:bg-white focus:outline-none focus:ring-2 focus:ring-blue-500">
                </div>

                <!-- Specific IP Filter -->
                <div class="md:col-span-4 relative">
                    <div class="absolute inset-y-0 left-0 pl-3 flex items-center pointer-events-none text-slate-400 font-mono text-[11px]">
                        IP:
                    </div>
                    <input type="text" name="ip" value="{{ request('ip') }}" placeholder="Contoh: 192.168.2.18 atau 192.168.13"
                           class="w-full pl-9 pr-3 py-2 rounded-xl bg-slate-50 border border-slate-300 text-xs font-mono focus:bg-white focus:outline-none focus:ring-2 focus:ring-blue-500">
                </div>

                <!-- Specific MAC Filter -->
                <div class="md:col-span-4 relative">
                    <div class="absolute inset-y-0 left-0 pl-3 flex items-center pointer-events-none text-slate-400 font-mono text-[11px]">
                        MAC:
                    </div>
                    <input type="text" name="mac" value="{{ request('mac') }}" placeholder="Contoh: 00:50:56:..."
                           class="w-full pl-12 pr-3 py-2 rounded-xl bg-slate-50 border border-slate-300 text-xs font-mono focus:bg-white focus:outline-none focus:ring-2 focus:ring-blue-500">
                </div>
            </div>

            <div class="grid grid-cols-1 sm:grid-cols-2 md:grid-cols-5 gap-3 pt-2 border-t border-slate-100">
                <!-- Room Dropdown -->
                <div>
                    <select name="room" class="w-full py-2 px-3 rounded-xl bg-slate-50 border border-slate-300 text-xs focus:bg-white focus:outline-none focus:ring-2 focus:ring-blue-500">
                        <option value="">Semua Ruangan</option>
                        @foreach ($availableRooms as $r)
                            <option value="{{ $r['number'] }}" {{ request('room') == (string)$r['number'] ? 'selected' : '' }}>
                                Ruangan {{ $r['number'] }} ({{ $r['count'] }} laptop)
                            </option>
                        @endforeach
                        <option value="other" {{ request('room') === 'other' ? 'selected' : '' }}>Ruangan Lain / Non-DHCP</option>
                    </select>
                </div>

                <!-- Status Filter -->
                <div>
                    <select name="status" class="w-full py-2 px-3 rounded-xl bg-slate-50 border border-slate-300 text-xs focus:bg-white focus:outline-none focus:ring-2 focus:ring-blue-500">
                        <option value="">Semua Status Koneksi</option>
                        <option value="online" {{ request('status') === 'online' ? 'selected' : '' }}>Hanya Online</option>
                        <option value="offline" {{ request('status') === 'offline' ? 'selected' : '' }}>Hanya Offline</option>
                    </select>
                </div>

                <!-- Group Filter -->
                <div>
                    <select name="group_id" class="w-full py-2 px-3 rounded-xl bg-slate-50 border border-slate-300 text-xs focus:bg-white focus:outline-none focus:ring-2 focus:ring-blue-500">
                        <option value="">Semua Grup Divisi</option>
                        @foreach ($groups as $grp)
                            <option value="{{ $grp->id }}" {{ request('group_id') == $grp->id ? 'selected' : '' }}>{{ $grp->name }}</option>
                        @endforeach
                    </select>
                </div>

                <!-- Sort Filter -->
                <div>
                    <select name="sort" class="w-full py-2 px-3 rounded-xl bg-slate-50 border border-slate-300 text-xs focus:bg-white focus:outline-none focus:ring-2 focus:ring-blue-500">
                        <option value="hostname" {{ request('sort', 'hostname') === 'hostname' ? 'selected' : '' }}>Urut: Hostname (A-Z)</option>
                        <option value="ip" {{ request('sort') === 'ip' ? 'selected' : '' }}>Urut: IP Address (Numerik)</option>
                        <option value="last_seen" {{ request('sort') === 'last_seen' ? 'selected' : '' }}>Urut: Terakhir Aktif</option>
                    </select>
                </div>

                <!-- Action Buttons -->
                <div class="flex gap-2">
                    <button type="submit" class="w-full py-2 bg-slate-900 hover:bg-slate-800 text-white text-xs font-semibold rounded-xl transition flex items-center justify-center gap-1.5 shadow-xs">
                        <svg class="w-3.5 h-3.5" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M3 4a1 1 0 011-1h16a1 1 0 011 1v2.586a1 1 0 01-.293.707l-6.414 6.414a1 1 0 00-.293.707V17l-4 4v-6.586a1 1 0 00-.293-.707L3.293 7.293A1 1 0 013 6.586V4z"/></svg>
                        <span>Terapkan</span>
                    </button>
                    @if (request()->hasAny(['search', 'ip', 'mac', 'room', 'status', 'group_id', 'sort']))
                        <a href="{{ route('devices.index') }}" class="px-3 py-2 bg-slate-100 hover:bg-slate-200 text-slate-700 text-xs font-semibold rounded-xl transition flex items-center justify-center" title="Reset Semua Filter">
                            Reset
                        </a>
                    @endif
                </div>
            </div>
        </form>
    </div>

    <!-- Devices Table -->
    <div class="bg-white rounded-2xl border border-slate-200/80 shadow-xs overflow-hidden">
        <div class="overflow-x-auto">
            <table class="w-full text-left border-collapse">
                <thead>
                    <tr class="bg-slate-50/80 border-b border-slate-200 text-[11px] font-bold uppercase tracking-wider text-slate-500">
                        <th class="py-3 px-6">Perangkat / Hostname</th>
                        <th class="py-3 px-6">Grup</th>
                        <th class="py-3 px-6">IP & MAC</th>
                        <th class="py-3 px-6">Sistem Operasi</th>
                        <th class="py-3 px-6">Koneksi</th>
                        <th class="py-3 px-6">Wallpaper State</th>
                        <th class="py-3 px-6">Power State</th>
                        <th class="py-3 px-6 text-right">Tindakan</th>
                    </tr>
                </thead>
                <tbody class="divide-y divide-slate-100 text-xs">
                    @forelse ($devices as $dev)
                        <tr class="hover:bg-slate-50/60 transition">
                            <td class="py-3.5 px-6">
                                <div class="font-bold text-slate-900">{{ $dev->hostname }}</div>
                                <div class="text-[11px] text-slate-400 font-mono">{{ $dev->mesh_device_id }}</div>
                            </td>
                            <td class="py-3.5 px-6">
                                @forelse ($dev->groups as $grp)
                                    <span class="inline-block px-2 py-0.5 rounded text-[11px] font-medium bg-slate-100 text-slate-700 border border-slate-200">
                                        {{ $grp->name }}
                                    </span>
                                @empty
                                    <span class="text-slate-400 italic">Tanpa Grup</span>
                                @endforelse
                            </td>
                            <td class="py-3.5 px-6">
                                <div class="flex items-center gap-1.5 flex-wrap">
                                    <span class="text-slate-900 font-mono font-semibold">{{ $dev->ip_address ?? '—' }}</span>
                                    @if ($dev->room_number)
                                        <a href="{{ route('devices.index', array_merge(request()->except('page'), ['room' => $dev->room_number])) }}"
                                           class="inline-flex items-center px-1.5 py-0.5 rounded text-[10px] font-bold bg-blue-50 hover:bg-blue-100 text-blue-700 border border-blue-200 transition shadow-2xs"
                                           title="Klik untuk filter hanya Ruangan {{ $dev->room_number }}">
                                            R. {{ $dev->room_number }}
                                        </a>
                                    @endif
                                </div>
                                <div class="text-[10px] text-slate-400 font-mono mt-0.5">{{ $dev->mac_address ?? '—' }}</div>
                            </td>
                            <td class="py-3.5 px-6 text-slate-600">
                                {{ $dev->os_version ?? $dev->os_name }}
                            </td>
                            <td class="py-3.5 px-6">
                                @if ($dev->connection_status === 'online')
                                    <span class="inline-flex items-center gap-1.5 px-2 py-0.5 rounded-full text-[11px] font-semibold bg-emerald-100 text-emerald-800">
                                        <span class="w-1.5 h-1.5 rounded-full bg-emerald-500"></span>
                                        Online
                                    </span>
                                @else
                                    <span class="inline-flex items-center gap-1.5 px-2 py-0.5 rounded-full text-[11px] font-semibold bg-slate-100 text-slate-600">
                                        <span class="w-1.5 h-1.5 rounded-full bg-slate-400"></span>
                                        Offline
                                    </span>
                                @endif
                                <div class="text-[10px] text-slate-400 mt-0.5">
                                    {{ $dev->last_seen_at ? $dev->last_seen_at->diffForHumans() : '—' }}
                                </div>
                            </td>
                            <td class="py-3.5 px-6">
                                @php $wpState = $dev->wallpaperState; @endphp
                                @if ($wpState)
                                    @if ($wpState->sync_status === 'in_sync')
                                        <span class="px-2 py-0.5 rounded text-[11px] font-medium bg-emerald-50 text-emerald-700 border border-emerald-200">In Sync</span>
                                    @elseif ($wpState->sync_status === 'overridden_by_user')
                                        <span class="px-2 py-0.5 rounded text-[11px] font-medium bg-purple-50 text-purple-700 border border-purple-200" title="User mengubah wallpaper secara personal (diizinkan)">Diubah User</span>
                                    @else
                                        <span class="px-2 py-0.5 rounded text-[11px] font-medium bg-amber-50 text-amber-700 border border-amber-200">Pending Sync</span>
                                    @endif
                                @else
                                    <span class="text-slate-400">—</span>
                                @endif
                            </td>
                            <td class="py-3.5 px-6">
                                @php $pwState = $dev->powerState; @endphp
                                @if ($pwState)
                                    @if ($pwState->sync_status === 'in_sync')
                                        <span class="px-2 py-0.5 rounded text-[11px] font-medium bg-emerald-50 text-emerald-700 border border-emerald-200">Terapkan</span>
                                    @elseif ($pwState->sync_status === 'overridden_by_policy')
                                        <span class="px-2 py-0.5 rounded text-[11px] font-medium bg-rose-50 text-rose-700 border border-rose-200" title="Group Policy menimpa setting power">GPO Override</span>
                                    @else
                                        <span class="px-2 py-0.5 rounded text-[11px] font-medium bg-amber-50 text-amber-700 border border-amber-200">Pending</span>
                                    @endif
                                @else
                                    <span class="text-slate-400">—</span>
                                @endif
                            </td>
                            <td class="py-3.5 px-6 text-right">
                                <a href="{{ route('devices.show', $dev->id) }}" class="px-2.5 py-1.5 bg-slate-100 hover:bg-blue-600 hover:text-white rounded-lg text-slate-700 font-semibold transition text-xs">
                                    Inspeksi &rarr;
                                </a>
                            </td>
                        </tr>
                    @empty
                        <tr>
                            <td colspan="8" class="text-center py-12 text-slate-400">
                                Tidak ada laptop yang cocok dengan filter pencarian.
                            </td>
                        </tr>
                    @endforelse
                </tbody>
            </table>
        </div>

        <!-- Pagination -->
        <div class="p-4 border-t border-slate-100">
            {{ $devices->links() }}
        </div>
    </div>

</div>
@endsection

