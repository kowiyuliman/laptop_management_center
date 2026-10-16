@extends('layouts.app')

@section('content')
<div class="space-y-6" x-data="{
    passwordModal: false,
    actionType: 'reset_default',
    accountType: 'user',
    customUsername: '',
    passwordInput: 'mptb1234',
    showPassword: true,
    mustChangeAtLogon: true,
    userCannotChange: false,
    passwordNeverExpires: false,
    copied: false,
    defaultPass: 'mptb1234',
    lockModal: false,
    lockAction: 'set',
    lockTimeoutMinutes: 5,
    lockCustomMinutes: '',
    setLockAction(act, mins = 5) {
        this.lockAction = act;
        if (act === 'set') {
            this.lockTimeoutMinutes = mins;
            this.lockCustomMinutes = '';
        } else {
            this.lockTimeoutMinutes = 0;
        }
        this.lockModal = true;
    },
    setLockPreset(mins) {
        this.lockTimeoutMinutes = mins;
        this.lockCustomMinutes = '';
    },
    setLockCustom(val) {
        let parsed = parseInt(val);
        if (!isNaN(parsed) && parsed > 0) {
            this.lockTimeoutMinutes = parsed;
        }
    },
    setAction(type) {
        this.actionType = type;
        if (type === 'reset_default') {
            this.passwordInput = this.defaultPass;
            this.mustChangeAtLogon = true;
            this.userCannotChange = false;
            this.passwordNeverExpires = false;
        } else if (type === 'clear') {
            this.passwordInput = '';
            this.mustChangeAtLogon = false;
            this.userCannotChange = false;
            this.passwordNeverExpires = true;
        } else {
            if (!this.passwordInput || this.passwordInput === this.defaultPass) {
                this.generatePassword();
            }
            this.mustChangeAtLogon = false;
            this.userCannotChange = (this.accountType === 'user');
            this.passwordNeverExpires = true;
        }
        this.passwordModal = true;
    },
    generatePassword() {
        const upper = 'ABCDEFGHJKLMNPQRSTUVWXYZ';
        const lower = 'abcdefghijkmnpqrstuvwxyz';
        const numbers = '23456789';
        const symbols = '!@#$%&*';
        const all = upper + lower + numbers + symbols;
        let pass = '';
        pass += upper[Math.floor(Math.random() * upper.length)];
        pass += lower[Math.floor(Math.random() * lower.length)];
        pass += numbers[Math.floor(Math.random() * numbers.length)];
        pass += symbols[Math.floor(Math.random() * symbols.length)];
        for (let i = 0; i < 8; i++) {
            pass += all[Math.floor(Math.random() * all.length)];
        }
        this.passwordInput = pass.split('').sort(() => 0.5 - Math.random()).join('');
    },
    copyPassword() {
        if (!this.passwordInput) return;
        navigator.clipboard.writeText(this.passwordInput);
        this.copied = true;
        setTimeout(() => this.copied = false, 2000);
    }
}">

    <!-- Back Button & Title -->
    <div class="flex items-center justify-between">
        <div class="flex items-center gap-4">
            <a href="{{ route('devices.index') }}" class="p-2 rounded-xl bg-white border border-slate-200 text-slate-500 hover:text-slate-900 transition shadow-xs">
                <svg class="w-4 h-4" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M10 19l-7-7m0 0l7-7m-7 7h18"/></svg>
            </a>
            <div>
                <h1 class="text-xl font-bold text-slate-900 flex items-center gap-3">
                    <span>{{ $device->hostname }}</span>
                    @if ($device->connection_status === 'online')
                        <span class="inline-flex items-center gap-1.5 px-2.5 py-0.5 rounded-full text-xs font-semibold bg-emerald-100 text-emerald-800">
                            <span class="w-1.5 h-1.5 rounded-full bg-emerald-500"></span> Online
                        </span>
                    @else
                        <span class="inline-flex items-center gap-1.5 px-2.5 py-0.5 rounded-full text-xs font-semibold bg-slate-100 text-slate-600">
                            <span class="w-1.5 h-1.5 rounded-full bg-slate-400"></span> Offline
                        </span>
                    @endif
                </h1>
                <p class="text-xs text-slate-400 font-mono mt-0.5">{{ $device->mesh_device_id }}</p>
            </div>
        </div>

        <div class="flex items-center gap-2 flex-wrap">
            <button @click="setAction('reset_default')"
                    class="inline-flex items-center gap-1.5 px-3.5 py-2 bg-blue-600 hover:bg-blue-500 text-white rounded-xl text-xs font-semibold shadow-xs transition">
                <svg class="w-4 h-4" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M4 4v5h.582m15.356 2A8.001 8.001 0 004.582 9m0 0H9m11 11v-5h-.581m0 0a8.003 8.003 0 01-15.357-2m15.357 2H15"/></svg>
                <span>Reset Sandi Default</span>
            </button>
            <button @click="setAction('set')"
                    class="inline-flex items-center gap-1.5 px-3 py-2 bg-white hover:bg-slate-50 text-slate-700 border border-slate-200 rounded-xl text-xs font-semibold shadow-xs transition">
                <svg class="w-4 h-4 text-slate-500" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M15 7a2 2 0 012 2m4 0a6 6 0 01-7.743 5.743L11 17H9v2H7v2H4a1 1 0 01-1-1v-2.586a1 1 0 01.293-.707l5.964-5.964A6 6 0 1121 9z"/></svg>
                <span>Ubah Sandi Baru</span>
            </button>
            <button @click="setAction('clear')"
                    class="inline-flex items-center gap-1.5 px-3 py-2 bg-rose-50 hover:bg-rose-100 text-rose-700 border border-rose-200 rounded-xl text-xs font-semibold shadow-xs transition" title="Hapus Sandi">
                <svg class="w-4 h-4" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M8 11V7a4 4 0 118 0m-4 8v2m-6 4h12a2 2 0 002-2v-6a2 2 0 00-2-2H6a2 2 0 00-2 2v6a2 2 0 002 2z"/></svg>
                <span>Hapus Sandi</span>
            </button>
        </div>
    </div>

    <!-- Hardware & Telemetry Grid -->
    <div class="grid grid-cols-1 md:grid-cols-4 gap-4">
        <div class="bg-white p-4 rounded-xl border border-slate-200 shadow-xs">
            <p class="text-[11px] font-semibold text-slate-400 uppercase">Sistem Operasi</p>
            <p class="text-sm font-bold text-slate-800 mt-1">{{ $device->os_version ?? $device->os_name }}</p>
        </div>
        <div class="bg-white p-4 rounded-xl border border-slate-200 shadow-xs">
            <p class="text-[11px] font-semibold text-slate-400 uppercase">IP & MAC Address</p>
            <p class="text-sm font-bold text-slate-800 font-mono mt-1">{{ $device->ip_address ?? '—' }}</p>
            <p class="text-[11px] text-slate-400 font-mono">{{ $device->mac_address ?? '—' }}</p>
        </div>
        <div class="bg-white p-4 rounded-xl border border-slate-200 shadow-xs">
            <p class="text-[11px] font-semibold text-slate-400 uppercase">Grup Perangkat</p>
            <div class="mt-1 flex flex-wrap gap-1">
                @forelse ($device->groups as $grp)
                    <span class="px-2 py-0.5 rounded text-xs font-medium bg-blue-50 text-blue-700 border border-blue-200">{{ $grp->name }}</span>
                @empty
                    <span class="text-xs text-slate-400 italic">Tanpa Grup</span>
                @endforelse
            </div>
        </div>
        <div class="bg-white p-4 rounded-xl border border-slate-200 shadow-xs">
            <p class="text-[11px] font-semibold text-slate-400 uppercase">Waktu Terlihat / Sync</p>
            <p class="text-xs font-medium text-slate-800 mt-1">Seen: {{ $device->last_seen_at?->diffForHumans() ?? '—' }}</p>
            <p class="text-[11px] text-slate-400">Sync: {{ $device->last_synced_at?->diffForHumans() ?? '—' }}</p>
        </div>
    </div>

    <!-- Configuration States (PRD Section 2B & 6) -->
    <div class="grid grid-cols-1 lg:grid-cols-3 gap-6">
        <!-- Wallpaper Configuration State -->
        <div class="bg-white p-6 rounded-2xl border border-slate-200 shadow-xs space-y-4">
            @php 
                $wpState = $device->wallpaperState; 
                $latestWpItem = $device->deploymentItems
                    ->filter(fn($it) => $it->deployment?->type === 'wallpaper' && $it->status === 'succeeded')
                    ->sortByDesc('id')
                    ->first();
                $activeWp = $latestWpItem?->deployment?->wallpaper;
            @endphp
            <div class="flex items-center justify-between pb-3 border-b border-slate-100">
                <h3 class="font-bold text-slate-900 text-sm flex items-center gap-2">
                    <svg class="w-4 h-4 text-purple-600" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M4 16l4.586-4.586a2 2 0 012.828 0L16 16m-2-2l1.586-1.586a2 2 0 012.828 0L20 14m-6-6h.01M6 20h12a2 2 0 002-2V6a2 2 0 00-2-2H6a2 2 0 00-2 2v12a2 2 0 002 2z"/></svg>
                    <span>Status Wallpaper Aktif</span>
                </h3>
                @if ($wpState)
                    <span class="px-2 py-0.5 rounded text-xs font-bold uppercase 
                        @if($wpState->sync_status === 'in_sync') bg-emerald-100 text-emerald-800
                        @elseif($wpState->sync_status === 'overridden_by_user') bg-purple-100 text-purple-800
                        @else bg-amber-100 text-amber-800 @endif">
                        {{ str_replace('_', ' ', $wpState->sync_status) }}
                    </span>
                @elseif ($activeWp)
                    <span class="px-2 py-0.5 rounded text-xs font-bold uppercase bg-emerald-100 text-emerald-800">
                        In Sync
                    </span>
                @else
                    <span class="text-xs text-slate-400">Belum Ada Riwayat</span>
                @endif
            </div>

            @if ($activeWp)
                <div class="flex items-center gap-4 p-3 bg-slate-50 rounded-xl border border-slate-200">
                    <div class="w-24 h-16 rounded-lg bg-slate-900 overflow-hidden shrink-0 border border-slate-300 shadow-2xs">
                        <img src="{{ route('wallpapers.preview', $activeWp->id) }}" alt="{{ $activeWp->name }}" class="w-full h-full object-cover">
                    </div>
                    <div class="min-w-0 flex-1">
                        <h4 class="font-bold text-slate-900 text-sm truncate">{{ $activeWp->name }}</h4>
                        <p class="text-[11px] text-slate-500 mt-0.5">Diterapkan: {{ $latestWpItem?->finished_at?->format('d M Y, H:i') ?? '—' }}</p>
                        <p class="text-[10px] text-slate-400 font-mono mt-0.5 truncate">Path: {{ $wpState?->reported_config['applied_path'] ?? 'C:\ProgramData\LMC\Wallpapers' }}</p>
                    </div>
                </div>
            @endif

            <div class="space-y-3 text-xs">
                <div>
                    <span class="text-slate-400 block mb-1">Konfigurasi Target (Desired):</span>
                    <pre class="bg-slate-50 p-2.5 rounded-lg border border-slate-200 font-mono text-[11px] overflow-x-auto text-slate-700">{{ json_encode($wpState?->desired_config, JSON_PRETTY_PRINT) ?: 'Tidak ada target' }}</pre>
                </div>
                <div>
                    <span class="text-slate-400 block mb-1">Kondisi Terlapor (Reported):</span>
                    <pre class="bg-slate-50 p-2.5 rounded-lg border border-slate-200 font-mono text-[11px] overflow-x-auto text-slate-700">{{ json_encode($wpState?->reported_config, JSON_PRETTY_PRINT) ?: 'Belum pernah diverifikasi' }}</pre>
                </div>
            </div>
        </div>

        <!-- Power Profile Configuration State -->
        <div class="bg-white p-6 rounded-2xl border border-slate-200 shadow-xs space-y-4">
            <div class="flex items-center justify-between pb-3 border-b border-slate-100">
                <h3 class="font-bold text-slate-900 text-sm flex items-center gap-2">
                    <svg class="w-4 h-4 text-amber-600" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M13 10V3L4 14h7v7l9-11h-7z"/></svg>
                    <span>Status Power & Sleep Profile</span>
                </h3>
                @php $pwState = $device->powerState; @endphp
                @if ($pwState)
                    <span class="px-2 py-0.5 rounded text-xs font-bold uppercase 
                        @if($pwState->sync_status === 'in_sync') bg-emerald-100 text-emerald-800
                        @elseif($pwState->sync_status === 'overridden_by_policy') bg-rose-100 text-rose-800
                        @else bg-amber-100 text-amber-800 @endif">
                        {{ str_replace('_', ' ', $pwState->sync_status) }}
                    </span>
                @else
                    <span class="text-xs text-slate-400">Belum Ada Riwayat</span>
                @endif
            </div>

            <div class="space-y-3 text-xs">
                <div>
                    <span class="text-slate-400 block mb-1">Konfigurasi Target (Desired):</span>
                    <pre class="bg-slate-50 p-2.5 rounded-lg border border-slate-200 font-mono text-[11px] overflow-x-auto text-slate-700">{{ json_encode($pwState?->desired_config, JSON_PRETTY_PRINT) ?: 'Tidak ada target' }}</pre>
                </div>
                <div>
                    <span class="text-slate-400 block mb-1">Kondisi Terlapor (Reported):</span>
                    <pre class="bg-slate-50 p-2.5 rounded-lg border border-slate-200 font-mono text-[11px] overflow-x-auto text-slate-700">{{ json_encode($pwState?->reported_config, JSON_PRETTY_PRINT) ?: 'Belum pernah diverifikasi' }}</pre>
                </div>
            </div>
        </div>

        <!-- Screen Lock Configuration State -->
        <div class="bg-white p-6 rounded-2xl border border-slate-200 shadow-xs space-y-4">
            <div class="flex items-center justify-between pb-3 border-b border-slate-100">
                <h3 class="font-bold text-slate-900 text-sm flex items-center gap-2">
                    <svg class="w-4 h-4 text-blue-600" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M12 15v2m-6 4h12a2 2 0 002-2v-6a2 2 0 00-2-2H6a2 2 0 00-2 2v6a2 2 0 002 2zm10-10V7a4 4 0 00-8 0v4h8z"/></svg>
                    <span>Kebijakan Kunci Layar (Auto-Lock)</span>
                </h3>
                @php $slState = $device->screenLockState; @endphp
                @if ($slState)
                    <span class="px-2 py-0.5 rounded text-xs font-bold uppercase 
                        @if($slState->sync_status === 'in_sync') bg-emerald-100 text-emerald-800
                        @else bg-amber-100 text-amber-800 @endif">
                        {{ str_replace('_', ' ', $slState->sync_status) }}
                    </span>
                @else
                    <span class="text-xs text-slate-400">Belum Diatur</span>
                @endif
            </div>

            <div class="space-y-3 text-xs">
                <div>
                    <span class="text-slate-400 block mb-1">Target Durasi Idle:</span>
                    @if ($slState && isset($slState->desired_config['timeout_minutes']))
                        <div class="font-bold text-slate-800">
                            @if ($slState->desired_config['timeout_minutes'] > 0)
                                {{ $slState->desired_config['timeout_minutes'] }} Menit ({{ $slState->desired_config['timeout_minutes'] * 60 }} Detik)
                            @else
                                <span class="text-rose-600 font-semibold">Nonaktif (Never Lock)</span>
                            @endif
                        </div>
                    @else
                        <span class="text-slate-400 italic">Belum dikonfigurasi</span>
                    @endif
                </div>
                <div>
                    <span class="text-slate-400 block mb-1">Kondisi Terlapor (Reported):</span>
                    <pre class="bg-slate-50 p-2.5 rounded-lg border border-slate-200 font-mono text-[11px] overflow-x-auto text-slate-700">{{ json_encode($slState?->reported_config, JSON_PRETTY_PRINT) ?: 'Belum diverifikasi' }}</pre>
                </div>
            </div>

            <div class="pt-3 border-t border-slate-100 flex items-center gap-2">
                <button type="button" @click="setLockAction('set', 5)"
                        class="px-3 py-1.5 bg-blue-50 hover:bg-blue-100 text-blue-700 border border-blue-200 rounded-lg text-xs font-semibold transition flex items-center gap-1.5">
                    <svg class="w-3.5 h-3.5" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M12 8v4l3 3m6-3a9 9 0 11-18 0 9 9 0 0118 0z"/></svg>
                    <span>Atur Auto-Lock</span>
                </button>
                <button type="button" @click="setLockAction('disable', 0)"
                        class="px-3 py-1.5 bg-rose-50 hover:bg-rose-100 text-rose-700 border border-rose-200 rounded-lg text-xs font-semibold transition flex items-center gap-1.5">
                    <svg class="w-3.5 h-3.5" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M18.364 18.364A9 9 0 005.636 5.636m12.728 12.728A9 9 0 015.636 5.636m12.728 12.728L5.636 5.636"/></svg>
                    <span>Hapus / Matikan Lock</span>
                </button>
            </div>
        </div>
    </div>

    <!-- Deployment History on this Device -->
    <div class="bg-white rounded-2xl border border-slate-200 shadow-xs p-6">
        <h3 class="font-bold text-slate-900 text-base mb-4">Riwayat Pekerjaan Deployment Pada Laptop Ini</h3>

        <div class="overflow-x-auto">
            <table class="w-full text-left border-collapse text-xs">
                <thead>
                    <tr class="bg-slate-50 border-b border-slate-200 text-slate-500 font-semibold uppercase text-[10px]">
                        <th class="py-2.5 px-4">Tugas Deployment</th>
                        <th class="py-2.5 px-4">Tipe</th>
                        <th class="py-2.5 px-4">Status Hasil</th>
                        <th class="py-2.5 px-4">Percobaan (Attempts)</th>
                        <th class="py-2.5 px-4">Waktu Mulai</th>
                        <th class="py-2.5 px-4">Waktu Selesai</th>
                        <th class="py-2.5 px-4">Pesan Terakhir</th>
                    </tr>
                </thead>
                <tbody class="divide-y divide-slate-100">
                    @forelse ($device->deploymentItems as $item)
                        <tr>
                            <td class="py-3 px-4 font-semibold text-slate-900">
                                <a href="{{ route('deployments.show', $item->deployment_id) }}" class="text-blue-600 hover:underline">
                                    {{ $item->deployment?->title ?? "Deployment #{$item->deployment_id}" }}
                                </a>
                            </td>
                            <td class="py-3 px-4 uppercase text-[11px] text-slate-500">
                                {{ $item->deployment?->type }}
                            </td>
                            <td class="py-3 px-4">
                                <span class="px-2 py-0.5 rounded-full font-semibold uppercase text-[10px]
                                    @if($item->status === 'succeeded') bg-emerald-100 text-emerald-800
                                    @elseif($item->status === 'failed') bg-rose-100 text-rose-800
                                    @elseif($item->status === 'offline') bg-slate-100 text-slate-700
                                    @else bg-blue-100 text-blue-800 @endif">
                                    {{ $item->status }}
                                </span>
                            </td>
                            <td class="py-3 px-4 font-mono">{{ $item->attempt_count }}x</td>
                            <td class="py-3 px-4 text-slate-500">{{ $item->started_at?->format('d/m/Y H:i') ?? '—' }}</td>
                            <td class="py-3 px-4 text-slate-500">{{ $item->finished_at?->format('d/m/Y H:i') ?? '—' }}</td>
                            <td class="py-3 px-4 text-slate-500">
                                {{ $item->last_error_message ?: 'Sukses tanpa error.' }}
                            </td>
                        </tr>
                    @empty
                        <tr>
                            <td colspan="7" class="py-8 text-center text-slate-400">
                                Belum ada deployment yang ditargetkan ke perangkat ini.
                            </td>
                        </tr>
                    @endforelse
                </tbody>
            </table>
        </div>
    </div>

    <!-- Modal Ubah Sandi Laptop Ini -->
    <div x-show="passwordModal" x-cloak class="fixed inset-0 z-50 flex items-center justify-center p-4 bg-slate-900/60 backdrop-blur-xs">
        <div @click.away="passwordModal = false" class="bg-white rounded-2xl border border-slate-200 shadow-2xl max-w-lg w-full p-6 space-y-4 max-h-[90vh] overflow-y-auto">
            <div class="flex items-center justify-between pb-3 border-b border-slate-100">
                <div>
                    <h3 class="font-bold text-slate-900 text-base">Kelola Kata Sandi: {{ $device->hostname }}</h3>
                    <p class="text-xs text-slate-500">Perintah akan dikirim langsung via MeshCentral Agent.</p>
                </div>
                <button @click="passwordModal = false" class="text-slate-400 hover:text-slate-600 text-lg">&times;</button>
            </div>

            <!-- Action Mode Tabs -->
            <div class="grid grid-cols-3 gap-1 bg-slate-100 p-1 rounded-xl text-xs font-semibold">
                <button type="button" @click="setAction('reset_default')"
                        class="py-2 px-2.5 rounded-lg transition text-center"
                        :class="actionType === 'reset_default' ? 'bg-white text-blue-700 shadow-xs' : 'text-slate-600 hover:text-slate-900'">
                    Reset Default
                </button>
                <button type="button" @click="setAction('set')"
                        class="py-2 px-2.5 rounded-lg transition text-center"
                        :class="actionType === 'set' ? 'bg-white text-slate-900 shadow-xs' : 'text-slate-600 hover:text-slate-900'">
                    Sandi Kustom
                </button>
                <button type="button" @click="setAction('clear')"
                        class="py-2 px-2.5 rounded-lg transition text-center"
                        :class="actionType === 'clear' ? 'bg-white text-rose-700 shadow-xs' : 'text-slate-600 hover:text-slate-900'">
                    Hapus Sandi
                </button>
            </div>

            <form action="{{ route('passwords.deploy') }}" method="POST" class="space-y-4">
                @csrf
                <input type="hidden" name="action_type" :value="actionType">
                <input type="hidden" name="target_type" value="devices">
                <input type="hidden" name="target_device_ids[]" value="{{ $device->id }}">

                <!-- 1. Pilih Tipe Akun -->
                <div>
                    <label class="block text-xs font-semibold text-slate-700 uppercase mb-2">1. Akun Windows Sasaran</label>
                    <div class="grid grid-cols-3 gap-2">
                        <label class="p-3 rounded-xl border cursor-pointer transition text-xs flex flex-col items-center justify-center text-center gap-1.5"
                               :class="accountType === 'user' ? 'border-blue-500 bg-blue-50 text-blue-900 font-bold' : 'border-slate-200 bg-slate-50 text-slate-700'">
                            <input type="radio" name="account_type" value="user" x-model="accountType" class="hidden">
                            <span class="flex items-center gap-1">
                                <svg class="w-4 h-4 text-blue-600" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M16 7a4 4 0 11-8 0 4 4 0 018 0zM12 14a7 7 0 00-7 7h14a7 7 0 00-7-7z"/></svg>
                                <span>Akun User</span>
                            </span>
                            <span class="text-[10px] text-slate-500 font-normal">Harian (User)</span>
                        </label>

                        <label class="p-3 rounded-xl border cursor-pointer transition text-xs flex flex-col items-center justify-center text-center gap-1.5"
                               :class="accountType === 'administrator' ? 'border-purple-500 bg-purple-50 text-purple-900 font-bold' : 'border-slate-200 bg-slate-50 text-slate-700'">
                            <input type="radio" name="account_type" value="administrator" x-model="accountType" class="hidden">
                            <span class="flex items-center gap-1">
                                <svg class="w-4 h-4 text-purple-600" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M9 12l2 2 4-4m5.618-4.016A11.955 11.955 0 0112 2.944a11.955 11.955 0 01-8.618 3.04A12.02 12.02 0 003 9c0 5.591 3.824 10.29 9 11.622 5.176-1.332 9-6.03 9-11.622 0-1.042-.133-2.052-.382-3.016z"/></svg>
                                <span>Administrator</span>
                            </span>
                            <span class="text-[10px] text-slate-500 font-normal">Admin Lokal</span>
                        </label>

                        <label class="p-3 rounded-xl border cursor-pointer transition text-xs flex flex-col items-center justify-center text-center gap-1.5"
                               :class="accountType === 'custom' ? 'border-blue-500 bg-blue-50 text-blue-900 font-bold' : 'border-slate-200 bg-slate-50 text-slate-700'">
                            <input type="radio" name="account_type" value="custom" x-model="accountType" class="hidden">
                            <span class="flex items-center gap-1">
                                <svg class="w-4 h-4 text-slate-600" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M10.325 4.317c.426-1.756 2.924-1.756 3.35 0a1.724 1.724 0 002.573 1.066c1.543-.94 3.31.826 2.37 2.37a1.724 1.724 0 001.065 2.572c1.756.426 1.756 2.924 0 3.35a1.724 1.724 0 00-1.066 2.573c.94 1.543-.826 3.31-2.37 2.37a1.724 1.724 0 00-2.572 1.065c-.426 1.756-2.924 1.756-3.35 0a1.724 1.724 0 00-2.573-1.066c-1.543.94-3.31-.826-2.37-2.37a1.724 1.724 0 00-1.065-2.572c-1.756-.426-1.756-2.924 0-3.35a1.724 1.724 0 001.066-2.573c-.94-1.543.826-3.31 2.37-2.37.996.608 2.296.07 2.572-1.065z"/></svg>
                                <span>Akun Lain</span>
                            </span>
                            <span class="text-[10px] text-slate-500 font-normal">Nama Kustom</span>
                        </label>
                    </div>

                    <div x-show="accountType === 'custom'" class="mt-2.5">
                        <label class="block text-[11px] font-semibold text-slate-600 mb-1">Ketik Nama Username Windows:</label>
                        <input type="text" name="custom_username" x-model="customUsername" placeholder="Contoh: Staff1 / Kasir / Operator"
                               class="w-full px-3 py-2 rounded-xl bg-slate-50 border border-slate-300 text-xs focus:bg-white focus:outline-none focus:ring-2 focus:ring-blue-500">
                    </div>
                </div>

                <!-- 2. Detail Sandi Sesuai Action Type -->

                <!-- KASUS A: Reset Default mptb1234 -->
                <div x-show="actionType === 'reset_default'" class="space-y-3">
                    <div class="p-3.5 bg-blue-50 border border-blue-200 rounded-xl space-y-2">
                        <div class="flex items-center justify-between">
                            <span class="text-xs font-bold text-blue-950 uppercase">Sandi Default yang Diterapkan:</span>
                            <code class="px-2.5 py-1 bg-white rounded-lg font-mono font-bold text-blue-700 text-sm border border-blue-300">mptb1234</code>
                        </div>
                        <p class="text-[11px] text-blue-800 leading-relaxed">
                            Kata sandi akun akan di-reset menjadi <strong>mptb1234</strong>. Begitu laptop dinyalakan dan karyawan memasukkan sandi default ini, Windows akan <strong>secara otomatis mewajibkan karyawan mengganti kata sandi</strong> dengan sandi baru mereka.
                        </p>
                    </div>
                    <label class="flex items-center gap-2 text-xs font-semibold text-slate-800 p-2.5 bg-slate-50 rounded-xl border border-slate-200">
                        <input type="checkbox" name="must_change_at_logon" value="1" checked disabled class="rounded text-blue-600">
                        <span>Wajib ganti password saat login pertama (User must change password at next logon)</span>
                    </label>
                </div>

                <!-- KASUS B: Hapus Sandi (Tanpa Sandi) -->
                <div x-show="actionType === 'clear'" class="space-y-2">
                    <div class="p-3.5 bg-rose-50 border border-rose-200 rounded-xl text-xs text-rose-900 space-y-1.5">
                        <div class="font-bold flex items-center gap-1.5 text-rose-700">
                            <svg class="w-4 h-4" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M12 9v2m0 4h.01m-6.938 4h13.856c1.54 0 2.502-1.667 1.732-3L13.732 4c-.77-1.333-2.694-1.333-3.464 0L3.34 16c-.77 1.333.192 3 1.732 3z"/></svg>
                            <span>Konfirmasi Penghapusan Kata Sandi</span>
                        </div>
                        <p class="text-[11px] leading-relaxed">
                            Kata sandi akun Windows pada <strong>{{ $device->hostname }}</strong> akan dikosongkan (blank). Laptop ini akan dapat login secara langsung tanpa meminta password saat dinyalakan.
                        </p>
                    </div>
                </div>

                <!-- KASUS C: Sandi Kustom (Manual) -->
                <div x-show="actionType === 'set'" class="space-y-3">
                    <div class="flex items-center justify-between">
                        <label class="block text-xs font-semibold text-slate-700 uppercase">2. Masukkan Kata Sandi Baru</label>
                        <div class="flex items-center gap-2">
                            <button type="button" @click="generatePassword()" class="text-[11px] font-semibold text-blue-600 hover:text-blue-500 flex items-center gap-1">
                                <svg class="w-3.5 h-3.5" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M4 4v5h.582m15.356 2A8.001 8.001 0 004.582 9m0 0H9m11 11v-5h-.581m0 0a8.003 8.003 0 01-15.357-2m15.357 2H15"/></svg>
                                <span>Generate Acak</span>
                            </button>
                            <span class="text-slate-300">|</span>
                            <button type="button" @click="copyPassword()" class="text-[11px] font-semibold text-slate-600 hover:text-slate-800 flex items-center gap-1">
                                <span x-text="copied ? 'Tersalin!' : 'Salin'"></span>
                            </button>
                        </div>
                    </div>
                    <div class="relative">
                        <input :type="showPassword ? 'text' : 'password'"
                               name="password"
                               x-model="passwordInput"
                               :required="actionType === 'set'"
                               placeholder="Masukkan kata sandi..."
                               class="w-full px-3.5 py-2.5 rounded-xl bg-slate-50 border border-slate-300 text-xs font-mono tracking-wider focus:bg-white focus:outline-none focus:ring-2 focus:ring-blue-500 pr-10">
                        <button type="button" @click="showPassword = !showPassword"
                                class="absolute right-3 top-1/2 -translate-y-1/2 text-slate-400 hover:text-slate-600">
                            <svg x-show="!showPassword" class="w-4 h-4" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M15 12a3 3 0 11-6 0 3 3 0 016 0z"/><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M2.458 12C3.732 7.943 7.523 5 12 5c4.478 0 8.268 2.943 9.542 7-1.274 4.057-5.064 7-9.542 7-4.477 0-8.268-2.943-9.542-7z"/></svg>
                            <svg x-show="showPassword" class="w-4 h-4" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M13.875 18.825A10.05 10.05 0 0112 19c-4.478 0-8.268-2.943-9.543-7a9.97 9.97 0 011.563-3.029m5.858.908a3 3 0 114.243 4.243M9.878 9.878l4.242 4.242M9.88 9.88l-3.29-3.29m7.532 7.532l3.29 3.29M3 3l18 18"/></svg>
                        </button>
                    </div>

                    <!-- Security flags -->
                    <div class="p-3 bg-slate-50 border border-slate-200 rounded-xl space-y-2">
                        <label class="flex items-center gap-2 cursor-pointer text-xs text-slate-700">
                            <input type="checkbox" name="must_change_at_logon" value="1" x-model="mustChangeAtLogon"
                                   :disabled="userCannotChange"
                                   @change="if (mustChangeAtLogon) userCannotChange = false"
                                   class="rounded text-blue-600 focus:ring-blue-500">
                            <span><strong>Wajib ganti password</strong> saat login berikutnya (User must change password at next logon)</span>
                        </label>
                        <label class="flex items-center gap-2 cursor-pointer text-xs text-slate-700">
                            <input type="checkbox" name="user_cannot_change_password" value="1" x-model="userCannotChange"
                                   :disabled="mustChangeAtLogon"
                                   @change="if (userCannotChange) mustChangeAtLogon = false"
                                   class="rounded text-blue-600 focus:ring-blue-500">
                            <span><strong>User cannot change password</strong> (Karyawan tidak bisa ganti)</span>
                        </label>
                        <label class="flex items-center gap-2 cursor-pointer text-xs text-slate-700">
                            <input type="checkbox" name="password_never_expires" value="1" x-model="passwordNeverExpires" class="rounded text-blue-600 focus:ring-blue-500">
                            <span><strong>Password never expires</strong> (Tidak kedaluwarsa)</span>
                        </label>
                    </div>
                </div>

                <div class="pt-3 flex justify-end gap-3 border-t border-slate-100">
                    <button type="button" @click="passwordModal = false" class="px-4 py-2 bg-slate-100 text-slate-700 rounded-xl text-xs font-semibold">Batal</button>
                    
                    <button x-show="actionType === 'reset_default'" type="submit" class="px-4 py-2 bg-blue-600 hover:bg-blue-500 text-white rounded-xl text-xs font-semibold shadow-xs">
                        Reset ke Sandi Default (mptb1234)
                    </button>
                    <button x-show="actionType === 'clear'" type="submit" class="px-4 py-2 bg-rose-600 hover:bg-rose-500 text-white rounded-xl text-xs font-semibold shadow-xs">
                        Hapus Sandi Sekarang
                    </button>
                    <button x-show="actionType === 'set'" type="submit" class="px-4 py-2 bg-slate-900 hover:bg-slate-800 text-white rounded-xl text-xs font-semibold shadow-xs">
                        Terapkan Sandi Kustom
                    </button>
                </div>
            </form>
        </div>
    </div>

    <!-- Modal Atur / Hapus Kunci Layar Laptop Ini -->
    <div x-show="lockModal" x-cloak class="fixed inset-0 z-50 flex items-center justify-center p-4 bg-slate-900/60 backdrop-blur-xs">
        <div @click.away="lockModal = false" class="bg-white rounded-2xl border border-slate-200 shadow-2xl max-w-lg w-full p-6 space-y-4 max-h-[90vh] overflow-y-auto">
            <div class="flex items-center justify-between pb-3 border-b border-slate-100">
                <div>
                    <h3 class="font-bold text-slate-900 text-base" x-text="lockAction === 'set' ? 'Atur Auto-Lock: {{ $device->hostname }}' : 'Matikan Auto-Lock: {{ $device->hostname }}'"></h3>
                    <p class="text-xs text-slate-500">Perintah akan dikirimkan langsung ke perangkat via MeshCentral Agent.</p>
                </div>
                <button @click="lockModal = false" class="text-slate-400 hover:text-slate-600 text-xl font-bold">&times;</button>
            </div>

            <!-- Mode Tabs Switcher -->
            <div class="grid grid-cols-2 gap-1 bg-slate-100 p-1 rounded-xl text-xs font-semibold">
                <button type="button" @click="setLockAction('set', lockTimeoutMinutes || 5)"
                        class="py-2 px-3 rounded-lg transition text-center"
                        :class="lockAction === 'set' ? 'bg-white text-blue-700 shadow-xs' : 'text-slate-600 hover:text-slate-900'">
                    Atur Waktu Lock
                </button>
                <button type="button" @click="setLockAction('disable', 0)"
                        class="py-2 px-3 rounded-lg transition text-center"
                        :class="lockAction === 'disable' ? 'bg-white text-rose-700 shadow-xs' : 'text-slate-600 hover:text-slate-900'">
                    Hapus / Matikan Lock
                </button>
            </div>

            <form action="{{ route('screen-locks.deploy') }}" method="POST" class="space-y-4">
                @csrf
                <input type="hidden" name="action" :value="lockAction">
                <input type="hidden" name="timeout_minutes" :value="lockAction === 'disable' ? 0 : lockTimeoutMinutes">
                <input type="hidden" name="target_type" value="devices">
                <input type="hidden" name="target_device_ids[]" value="{{ $device->id }}">

                <!-- Jika Set: Pilih Durasi -->
                <div x-show="lockAction === 'set'" class="space-y-3">
                    <label class="block text-xs font-semibold text-slate-700 uppercase">Pilih Durasi Idle Sebelum Terkunci</label>
                    <div class="grid grid-cols-5 gap-2">
                        <template x-for="mins in [1, 3, 5, 10, 15]">
                            <button type="button" @click="setLockPreset(mins)"
                                    class="py-2 px-2 rounded-xl border text-center transition font-semibold text-xs flex flex-col items-center"
                                    :class="lockTimeoutMinutes === mins && !lockCustomMinutes ? 'border-blue-500 bg-blue-50 text-blue-800 ring-2 ring-blue-500/20' : 'border-slate-200 bg-slate-50 text-slate-700 hover:bg-slate-100'">
                                <span class="text-sm font-bold" x-text="mins"></span>
                                <span class="text-[10px] text-slate-500">Menit</span>
                            </button>
                        </template>
                    </div>

                    <div class="p-3 bg-slate-50 border border-slate-200 rounded-xl space-y-1.5">
                        <label class="block text-[11px] font-semibold text-slate-700">Atau Masukkan Menit Kustom:</label>
                        <div class="flex items-center gap-2">
                            <input type="number" min="1" max="1440" x-model="lockCustomMinutes" @input="setLockCustom($event.target.value)"
                                   placeholder="Contoh: 20"
                                   class="w-full px-3 py-2 rounded-xl bg-white border border-slate-300 text-xs focus:ring-2 focus:ring-blue-500">
                            <span class="text-xs text-slate-500 shrink-0">Menit</span>
                        </div>
                    </div>

                    <div class="p-3 bg-blue-50 border border-blue-200 rounded-xl flex items-center justify-between text-xs text-blue-950">
                        <span class="font-semibold">Target Durasi Auto-Lock:</span>
                        <span class="px-2.5 py-1 bg-white border border-blue-300 rounded-lg font-bold font-mono text-blue-700" x-text="lockTimeoutMinutes + ' Menit (' + (lockTimeoutMinutes * 60) + ' Detik)'"></span>
                    </div>
                </div>

                <!-- Jika Disable: Konfirmasi -->
                <div x-show="lockAction === 'disable'" class="space-y-2">
                    <div class="p-3.5 bg-rose-50 border border-rose-200 rounded-xl text-xs text-rose-900 space-y-1.5">
                        <div class="font-bold flex items-center gap-1.5 text-rose-700">
                            <svg class="w-4 h-4" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M12 9v2m0 4h.01m-6.938 4h13.856c1.54 0 2.502-1.667 1.732-3L13.732 4c-.77-1.333-2.694-1.333-3.464 0L3.34 16c-.77 1.333.192 3 1.732 3z"/></svg>
                            <span>Konfirmasi Matikan Auto-Lock</span>
                        </div>
                        <p class="text-[11px] leading-relaxed">
                            Laptop <strong>{{ $device->hostname }}</strong> tidak akan pernah mengunci otomatis saat ditinggal idle. Layar akan tetap menyala tanpa auto-lock.
                        </p>
                    </div>
                </div>

                <div class="pt-3 flex justify-end gap-3 border-t border-slate-100">
                    <button type="button" @click="lockModal = false" class="px-4 py-2 bg-slate-100 text-slate-700 rounded-xl text-xs font-semibold">Batal</button>
                    <button x-show="lockAction === 'set'" type="submit" class="px-4 py-2 bg-blue-600 hover:bg-blue-500 text-white rounded-xl text-xs font-semibold shadow-xs">
                        Terapkan Auto-Lock
                    </button>
                    <button x-show="lockAction === 'disable'" type="submit" class="px-4 py-2 bg-rose-600 hover:bg-rose-500 text-white rounded-xl text-xs font-semibold shadow-xs">
                        Hapus / Matikan Auto-Lock
                    </button>
                </div>
            </form>
        </div>
    </div>

</div>
@endsection

