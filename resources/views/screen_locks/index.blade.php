@extends('layouts.app')

@section('content')
<div class="space-y-6" x-data="{
    deployModal: false,
    action: 'set',
    timeoutMinutes: 5,
    customMinutes: '',
    targetType: 'room',
    targetRoomNumber: '{{ $rooms->first()['number'] ?? '' }}',
    targetGroupIds: [],
    targetDeviceIds: [],
    deviceSearch: '',
    setAction(act, mins = 5) {
        this.action = act;
        if (act === 'set') {
            this.timeoutMinutes = mins;
            this.customMinutes = '';
        } else {
            this.timeoutMinutes = 0;
        }
        this.deployModal = true;
    },
    setPreset(mins) {
        this.timeoutMinutes = mins;
        this.customMinutes = '';
    },
    setCustom(val) {
        let parsed = parseInt(val);
        if (!isNaN(parsed) && parsed > 0) {
            this.timeoutMinutes = parsed;
        }
    }
}">

    <!-- Top Header & Action Buttons -->
    <div class="flex flex-col lg:flex-row lg:items-center lg:justify-between gap-4">
        <div>
            <h1 class="text-xl font-bold text-slate-900 tracking-tight flex items-center gap-2">
                <svg class="w-6 h-6 text-blue-600" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M12 15v2m-6 4h12a2 2 0 002-2v-6a2 2 0 00-2-2H6a2 2 0 00-2 2v6a2 2 0 002 2zm10-10V7a4 4 0 00-8 0v4h8z"/></svg>
                <span>Kebijakan Kunci Layar Otomatis (Screen Lock Policy)</span>
            </h1>
            <!-- <p class="text-xs text-slate-500 mt-1">
                Atur durasi idle laptop sebelum layar otomatis terkunci (Lock Workstation) tanpa membuat perangkat sleep. Laptop tetap online dan tugas background tidak terhenti.
            </p> -->
        </div>
        <div class="flex items-center gap-2 flex-wrap">
            <!-- Tombol 1: Atur Waktu Auto-Lock -->
            <button @click="setAction('set', 5)"
                    class="inline-flex items-center gap-1.5 px-3.5 py-2.5 bg-blue-600 hover:bg-blue-500 text-white rounded-xl text-xs font-semibold shadow-xs transition">
                <svg class="w-4 h-4" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M12 8v4l3 3m6-3a9 9 0 11-18 0 9 9 0 0118 0z"/></svg>
                <span>Atur Waktu Auto-Lock</span>
            </button>

            <!-- Tombol 2: Nonaktifkan / Hapus Auto-Lock -->
            <button @click="setAction('disable', 0)"
                    class="inline-flex items-center gap-1.5 px-3.5 py-2.5 bg-rose-50 hover:bg-rose-100 text-rose-700 border border-rose-200 rounded-xl text-xs font-semibold shadow-xs transition">
                <svg class="w-4 h-4" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M18.364 18.364A9 9 0 005.636 5.636m12.728 12.728A9 9 0 015.636 5.636m12.728 12.728L5.636 5.636"/></svg>
                <span>Hapus / Reset Waktu Lock</span>
            </button>
        </div>
    </div>

    @if ($errors->any())
        <div class="p-4 bg-rose-50 border border-rose-200 rounded-2xl flex items-start gap-3">
            <svg class="w-5 h-5 text-rose-600 shrink-0 mt-0.5" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M12 8v4m0 4h.01M21 12a9 9 0 11-18 0 9 9 0 0118 0z"/></svg>
            <div>
                <h4 class="text-xs font-bold text-rose-900">Gagal Memproses Permintaan</h4>
                <ul class="text-xs text-rose-700 mt-1 list-disc list-inside space-y-0.5">
                    @foreach ($errors->all() as $err)
                        <li>{{ $err }}</li>
                    @endforeach
                </ul>
            </div>
        </div>
    @endif

    @if (session('success'))
        <div class="p-4 bg-emerald-50 border border-emerald-200 rounded-2xl flex items-center gap-3">
            <svg class="w-5 h-5 text-emerald-600 shrink-0" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M5 13l4 4L19 7"/></svg>
            <span class="text-xs font-semibold text-emerald-900">{{ session('success') }}</span>
        </div>
    @endif

    <!-- Info Cards Section -->
    <!-- <div class="grid grid-cols-1 md:grid-cols-3 gap-5"> -->
        <!-- Card 1: Machine Inactivity Limit -->
        <!-- <div class="bg-white rounded-2xl border border-slate-200 p-5 shadow-xs relative overflow-hidden">
            <div class="flex items-center justify-between pb-3 border-b border-slate-100">
                <div class="flex items-center gap-2">
                    <span class="w-2.5 h-2.5 rounded-full bg-blue-500"></span>
                    <h2 class="text-xs font-bold text-slate-900 uppercase">Kunci Layar Otomatis</h2>
                </div>
                <span class="px-2 py-0.5 rounded-full text-[10px] font-semibold bg-blue-50 text-blue-700 border border-blue-200">
                    Windows Native
                </span>
            </div>
            <div class="mt-3 space-y-2 text-xs text-slate-600">
                <p>Mengonfigurasi kebijakan sistem Windows <em>Machine Inactivity Limit</em>. Begitu tidak ada aktivitas mouse/keyboard selama durasi yang ditentukan, layar langsung terkunci.</p>
                <div class="pt-2 border-t border-slate-100 space-y-1.5 text-[11px] text-slate-500">
                    <p>&bull; Karyawan wajib memasukkan sandi kembali untuk membuka sesi.</p>
                    <p>&bull; Mencegah akses fisik saat karyawan meninggalkan meja kerja.</p>
                </div>
            </div>
        </div> -->

        <!-- Card 2: Mesin Tidak Sleep & Tetap Online -->
        <!-- <div class="bg-white rounded-2xl border border-slate-200 p-5 shadow-xs relative overflow-hidden">
            <div class="flex items-center justify-between pb-3 border-b border-slate-100">
                <div class="flex items-center gap-2">
                    <span class="w-2.5 h-2.5 rounded-full bg-emerald-500"></span>
                    <h2 class="text-xs font-bold text-slate-900 uppercase">Tanpa Sleep (Tetap Online)</h2>
                </div>
                <span class="px-2 py-0.5 rounded-full text-[10px] font-semibold bg-emerald-50 text-emerald-700 border border-emerald-200">
                    Always Awake
                </span>
            </div>
            <div class="mt-3 space-y-2 text-xs text-slate-600">
                <p>Layar terkunci tanpa membuat laptop masuk ke mode sleep. Seluruh aktivitas latar belakang tetap bekerja secara normal.</p>
                <div class="pt-2 border-t border-slate-100 space-y-1.5 text-[11px] text-slate-500">
                    <p>&bull; Koneksi WiFi/LAN dan status MeshCentral Agent tetap <strong>Online</strong>.</p>
                    <p>&bull; Proses render, unduhan, dan update tidak terputus di tengah jalan.</p>
                </div>
            </div>
        </div> -->

        <!-- Card 3: Penargetan Fleksibel -->
        <!-- <div class="bg-white rounded-2xl border border-slate-200 p-5 shadow-xs relative overflow-hidden">
            <div class="flex items-center justify-between pb-3 border-b border-slate-100">
                <div class="flex items-center gap-2">
                    <span class="w-2.5 h-2.5 rounded-full bg-purple-500"></span>
                    <h2 class="text-xs font-bold text-slate-900 uppercase">Penargetan Mudah</h2>
                </div>
                <span class="px-2 py-0.5 rounded-full text-[10px] font-semibold bg-purple-50 text-purple-700 border border-purple-200">
                    Multi-Target
                </span>
            </div>
            <div class="mt-3 space-y-2 text-xs text-slate-600">
                <p>Kebijakan kunci layar dapat diterapkan dengan mudah berdasarkan kebutuhan operasional kantor Anda.</p>
                <div class="pt-2 border-t border-slate-100 space-y-1.5 text-[11px] text-slate-500">
                    <p>&bull; <strong>Per Ruangan</strong>: Otomatis mendeteksi IP DHCP (192.168.x.x).</p>
                    <p>&bull; <strong>Per Grup / Laptop Pilihan</strong>: Terapkan ke departemen tertentu.</p>
                </div>
            </div>
        </div>
    </div> -->

    <!-- Riwayat Deployment Kunci Layar -->
    <div class="bg-white rounded-2xl border border-slate-200 shadow-xs overflow-hidden">
        <div class="p-5 border-b border-slate-100 flex items-center justify-between">
            <div>
                <h2 class="text-sm font-bold text-slate-900 tracking-tight">Riwayat Deployment Kebijakan Kunci Layar</h2>
                <!-- <p class="text-xs text-slate-400 mt-0.5">Daftar operasi penerapan durasi kunci otomatis maupun penonaktifan yang telah dikirim ke perangkat.</p> -->
            </div>
            <a href="{{ route('deployments.index') }}" class="text-xs font-semibold text-blue-600 hover:text-blue-500">
                Lihat Semua Deployment &rarr;
            </a>
        </div>

        <div class="overflow-x-auto">
            <table class="w-full text-left text-xs">
                <thead>
                    <tr class="bg-slate-50/80 text-slate-500 font-semibold border-b border-slate-100">
                        <th class="py-3 px-5">Operasi &amp; Durasi</th>
                        <th class="py-3 px-4">Tipe Aksi</th>
                        <th class="py-3 px-4">Sasaran Target</th>
                        <th class="py-3 px-4">Admin Pembuat</th>
                        <th class="py-3 px-4">Status &amp; Progres</th>
                        <th class="py-3 px-4">Waktu</th>
                        <th class="py-3 px-5 text-right">Aksi</th>
                    </tr>
                </thead>
                <tbody class="divide-y divide-slate-100 text-slate-700">
                    @forelse ($recentDeployments as $dep)
                        @php
                            $payload = $dep->payload ?? [];
                            $act = $payload['action'] ?? 'set';
                            $mins = $payload['timeout_minutes'] ?? 0;
                        @endphp
                        <tr class="hover:bg-slate-50/50 transition">
                            <td class="py-3.5 px-5">
                                <div class="flex items-center gap-2.5">
                                    <div class="p-2 rounded-xl {{ $act === 'disable' ? 'bg-rose-50 text-rose-600' : 'bg-blue-50 text-blue-600' }}">
                                        @if($act === 'disable')
                                            <svg class="w-4 h-4" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M18.364 18.364A9 9 0 005.636 5.636m12.728 12.728A9 9 0 015.636 5.636m12.728 12.728L5.636 5.636"/></svg>
                                        @else
                                            <svg class="w-4 h-4" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M12 15v2m-6 4h12a2 2 0 002-2v-6a2 2 0 00-2-2H6a2 2 0 00-2 2v6a2 2 0 002 2zm10-10V7a4 4 0 00-8 0v4h8z"/></svg>
                                        @endif
                                    </div>
                                    <div>
                                        <div class="font-bold text-slate-900">{{ $dep->title }}</div>
                                        <div class="text-[11px] text-slate-400 font-mono">
                                            @if($act === 'disable')
                                                Auto-Lock Nonaktif (0 Menit)
                                            @else
                                                Idle Limit: {{ $mins }} Menit ({{ $mins * 60 }} Detik)
                                            @endif
                                        </div>
                                    </div>
                                </div>
                            </td>
                            <td class="py-3.5 px-4">
                                @if($act === 'disable')
                                    <span class="px-2 py-0.5 rounded text-[10px] font-semibold bg-rose-50 text-rose-700 border border-rose-200">
                                        Nonaktifkan
                                    </span>
                                @else
                                    <span class="px-2 py-0.5 rounded text-[10px] font-semibold bg-blue-50 text-blue-700 border border-blue-200">
                                        Atur {{ $mins }} Menit
                                    </span>
                                @endif
                            </td>
                            <td class="py-3.5 px-4">
                                <span class="capitalize font-medium text-slate-800">{{ $dep->target_type }}</span>
                                @if($dep->target_type === 'room')
                                    <span class="text-[10px] text-blue-600 block">Ruangan</span>
                                @endif
                            </td>
                            <td class="py-3.5 px-4">
                                <span class="font-medium text-slate-800">{{ $dep->creator?->name ?? 'System' }}</span>
                            </td>
                            <td class="py-3.5 px-4">
                                <div class="flex items-center gap-2">
                                    @if($dep->status === 'succeeded')
                                        <span class="inline-flex items-center gap-1 text-emerald-700 font-semibold text-[11px]">
                                            <span class="w-1.5 h-1.5 rounded-full bg-emerald-500"></span> Sukses ({{ $dep->succeeded_items }}/{{ $dep->total_items }})
                                        </span>
                                    @elseif($dep->status === 'running')
                                        <span class="inline-flex items-center gap-1 text-blue-700 font-semibold text-[11px] animate-pulse">
                                            <span class="w-1.5 h-1.5 rounded-full bg-blue-500"></span> Memproses...
                                        </span>
                                    @elseif($dep->status === 'failed')
                                        <span class="inline-flex items-center gap-1 text-rose-700 font-semibold text-[11px]">
                                            <span class="w-1.5 h-1.5 rounded-full bg-rose-500"></span> Gagal ({{ $dep->failed_items }})
                                        </span>
                                    @else
                                        <span class="inline-flex items-center gap-1 text-slate-600 text-[11px]">
                                            <span class="w-1.5 h-1.5 rounded-full bg-slate-400"></span> {{ ucfirst($dep->status) }}
                                        </span>
                                    @endif
                                </div>
                            </td>
                            <td class="py-3.5 px-4 text-slate-400 text-[11px]">
                                {{ $dep->created_at->diffForHumans() }}
                            </td>
                            <td class="py-3.5 px-5 text-right">
                                <a href="{{ route('deployments.show', $dep->id) }}" class="p-1.5 hover:bg-slate-100 rounded-lg text-slate-500 hover:text-slate-800 transition inline-block">
                                    <svg class="w-4 h-4" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M9 5l7 7-7 7"/></svg>
                                </a>
                            </td>
                        </tr>
                    @empty
                        <tr>
                            <td colspan="7" class="py-12 text-center text-slate-400">
                                Belum ada riwayat deployment kebijakan kunci layar.
                            </td>
                        </tr>
                    @endforelse
                </tbody>
            </table>
        </div>

        @if ($recentDeployments->hasPages())
            <div class="p-4 border-t border-slate-100">
                {{ $recentDeployments->links() }}
            </div>
        @endif
    </div>

    <!-- Modal Atur / Hapus Kunci Layar -->
    <div x-show="deployModal" x-cloak class="fixed inset-0 z-50 flex items-center justify-center p-4 bg-slate-900/60 backdrop-blur-xs">
        <div @click.away="deployModal = false" class="bg-white rounded-2xl border border-slate-200 shadow-2xl max-w-xl w-full p-6 space-y-5 max-h-[90vh] overflow-y-auto">
            
            <div class="flex items-center justify-between pb-3 border-b border-slate-100">
                <div>
                    <h3 class="font-bold text-slate-900 text-base flex items-center gap-2">
                        <svg class="w-5 h-5 text-blue-600" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M12 15v2m-6 4h12a2 2 0 002-2v-6a2 2 0 00-2-2H6a2 2 0 00-2 2v6a2 2 0 002 2zm10-10V7a4 4 0 00-8 0v4h8z"/></svg>
                        <span x-text="action === 'set' ? 'Atur Waktu Kunci Layar Otomatis' : 'Hapus / Nonaktifkan Auto-Lock'"></span>
                    </h3>
                    <p class="text-xs text-slate-500">Kebijakan akan dikirimkan langsung ke laptop melalui MeshCentral Agent.</p>
                </div>
                <button @click="deployModal = false" class="text-slate-400 hover:text-slate-600 text-xl font-bold">&times;</button>
            </div>

            <!-- Mode Tabs Switcher -->
            <div class="grid grid-cols-2 gap-1 bg-slate-100 p-1 rounded-xl text-xs font-semibold">
                <button type="button" @click="setAction('set', timeoutMinutes || 5)"
                        class="py-2 px-3 rounded-lg transition text-center flex items-center justify-center gap-1.5"
                        :class="action === 'set' ? 'bg-white text-blue-700 shadow-xs' : 'text-slate-600 hover:text-slate-900'">
                    <svg class="w-4 h-4" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M12 8v4l3 3m6-3a9 9 0 11-18 0 9 9 0 0118 0z"/></svg>
                    <span>Atur Waktu Lock (Aktifkan)</span>
                </button>
                <button type="button" @click="setAction('disable', 0)"
                        class="py-2 px-3 rounded-lg transition text-center flex items-center justify-center gap-1.5"
                        :class="action === 'disable' ? 'bg-white text-rose-700 shadow-xs' : 'text-slate-600 hover:text-slate-900'">
                    <svg class="w-4 h-4" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M18.364 18.364A9 9 0 005.636 5.636m12.728 12.728A9 9 0 015.636 5.636m12.728 12.728L5.636 5.636"/></svg>
                    <span>Hapus / Nonaktifkan Lock</span>
                </button>
            </div>

            <form action="{{ route('screen-locks.deploy') }}" method="POST" class="space-y-4">
                @csrf
                <input type="hidden" name="action" :value="action">
                <input type="hidden" name="timeout_minutes" :value="action === 'disable' ? 0 : timeoutMinutes">

                <!-- SECTION 1: Konfigurasi Waktu (Jika Action = Set) -->
                <div x-show="action === 'set'" class="space-y-3">
                    <label class="block text-xs font-semibold text-slate-700 uppercase">1. Pilih Durasi Idle Sebelum Terkunci</label>
                    
                    <!-- Preset Buttons -->
                    <div class="grid grid-cols-5 gap-2">
                        <template x-for="mins in [3, 5, 10, 15, 30]">
                            <button type="button" @click="setPreset(mins)"
                                    class="py-2.5 px-2 rounded-xl border text-center transition font-semibold text-xs flex flex-col items-center gap-0.5"
                                    :class="timeoutMinutes === mins && !customMinutes ? 'border-blue-500 bg-blue-50 text-blue-800 ring-2 ring-blue-500/20' : 'border-slate-200 bg-slate-50 text-slate-700 hover:bg-slate-100'">
                                <span class="text-sm font-bold" x-text="mins"></span>
                                <span class="text-[10px] text-slate-500">Menit</span>
                            </button>
                        </template>
                    </div>

                    <!-- Custom Minutes Input -->
                    <div class="p-3 bg-slate-50 border border-slate-200 rounded-xl space-y-1.5">
                        <label class="block text-[11px] font-semibold text-slate-700">Atau Masukkan Waktu Kustom (Menit):</label>
                        <div class="flex items-center gap-2">
                            <input type="number" min="1" max="1440" x-model="customMinutes" @input="setCustom($event.target.value)"
                                   placeholder="Contoh: 7 / 20 / 45"
                                   class="w-full px-3 py-2 rounded-xl bg-white border border-slate-300 text-xs focus:outline-none focus:ring-2 focus:ring-blue-500">
                            <span class="text-xs text-slate-500 font-medium shrink-0">Menit</span>
                        </div>
                    </div>

                    <!-- Banner Konfirmasi Durasi Terpilih -->
                    <div class="p-3 bg-blue-50 border border-blue-200 rounded-xl flex items-center justify-between text-xs text-blue-950">
                        <span class="font-semibold">Durasi Auto-Lock yang akan Diterapkan:</span>
                        <span class="px-2.5 py-1 bg-white border border-blue-300 rounded-lg font-bold font-mono text-blue-700" x-text="timeoutMinutes + ' Menit (' + (timeoutMinutes * 60) + ' Detik)'"></span>
                    </div>
                </div>

                <!-- SECTION 1B: Konfirmasi Nonaktifkan (Jika Action = Disable) -->
                <div x-show="action === 'disable'" class="space-y-2">
                    <div class="p-3.5 bg-rose-50 border border-rose-200 rounded-xl text-xs text-rose-900 space-y-1.5">
                        <div class="font-bold flex items-center gap-1.5 text-rose-700">
                            <svg class="w-4 h-4" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M12 9v2m0 4h.01m-6.938 4h13.856c1.54 0 2.502-1.667 1.732-3L13.732 4c-.77-1.333-2.694-1.333-3.464 0L3.34 16c-.77 1.333.192 3 1.732 3z"/></svg>
                            <span>Konfirmasi Penonaktifan Kunci Layar Otomatis</span>
                        </div>
                        <p class="text-[11px] leading-relaxed">
                            Kebijakan <em>Machine Inactivity Limit</em> pada laptop sasaran akan disetel ke <strong>0 (Disabled)</strong>. Layar laptop tidak akan pernah mengunci otomatis saat ditinggal idle.
                        </p>
                    </div>
                </div>

                <!-- SECTION 2: Target Sasaran Deployment -->
                <div class="space-y-3 pt-2 border-t border-slate-100">
                    <label class="block text-xs font-semibold text-slate-700 uppercase">2. Sasaran Target Laptop</label>
                    <div class="grid grid-cols-4 gap-2">
                        <label class="p-2.5 rounded-xl border cursor-pointer transition text-xs flex flex-col items-center text-center gap-1"
                               :class="targetType === 'room' ? 'border-blue-500 bg-blue-50 text-blue-900 font-bold' : 'border-slate-200 bg-slate-50 text-slate-700'">
                            <input type="radio" name="target_type" value="room" x-model="targetType" class="hidden">
                            <span>Per Ruangan</span>
                            <span class="text-[10px] text-slate-500 font-normal">Subnet IP</span>
                        </label>
                        <label class="p-2.5 rounded-xl border cursor-pointer transition text-xs flex flex-col items-center text-center gap-1"
                               :class="targetType === 'group' ? 'border-blue-500 bg-blue-50 text-blue-900 font-bold' : 'border-slate-200 bg-slate-50 text-slate-700'">
                            <input type="radio" name="target_type" value="group" x-model="targetType" class="hidden">
                            <span>Per Grup</span>
                            <span class="text-[10px] text-slate-500 font-normal">Departemen</span>
                        </label>
                        <label class="p-2.5 rounded-xl border cursor-pointer transition text-xs flex flex-col items-center text-center gap-1"
                               :class="targetType === 'devices' ? 'border-blue-500 bg-blue-50 text-blue-900 font-bold' : 'border-slate-200 bg-slate-50 text-slate-700'">
                            <input type="radio" name="target_type" value="devices" x-model="targetType" class="hidden">
                            <span>Pilih Laptop</span>
                            <span class="text-[10px] text-slate-500 font-normal">Manual</span>
                        </label>
                        <label class="p-2.5 rounded-xl border cursor-pointer transition text-xs flex flex-col items-center text-center gap-1"
                               :class="targetType === 'all' ? 'border-blue-500 bg-blue-50 text-blue-900 font-bold' : 'border-slate-200 bg-slate-50 text-slate-700'">
                            <input type="radio" name="target_type" value="all" x-model="targetType" class="hidden">
                            <span>Semua Laptop</span>
                            <span class="text-[10px] text-slate-500 font-normal">{{ $totalDevices }} Perangkat</span>
                        </label>
                    </div>

                    <!-- Target: Per Ruangan (Dropdown) -->
                    <div x-show="targetType === 'room'" class="p-3 bg-slate-50 border border-slate-200 rounded-xl space-y-1.5">
                        <label class="block text-[11px] font-semibold text-slate-700">Pilih Ruangan Kantor:</label>
                        <select name="target_room_number" x-model="targetRoomNumber" class="w-full px-3 py-2 rounded-xl bg-white border border-slate-300 text-xs focus:ring-2 focus:ring-blue-500">
                            @foreach ($rooms as $r)
                                <option value="{{ $r['number'] }}">
                                    {{ $r['name'] }} — {{ $r['count'] }} laptop ({{ $r['online_count'] }} online) [IP 192.168.{{ $r['number'] }}.x]
                                </option>
                            @endforeach
                        </select>
                    </div>

                    <!-- Target: Per Grup -->
                    <div x-show="targetType === 'group'" class="p-3 bg-slate-50 border border-slate-200 rounded-xl space-y-1.5 max-h-40 overflow-y-auto">
                        <p class="text-[11px] font-semibold text-slate-600 mb-1">Centang Grup Sasaran:</p>
                        @foreach ($groups as $grp)
                            <label class="flex items-center justify-between text-xs text-slate-700 p-1.5 rounded-lg hover:bg-slate-100 cursor-pointer">
                                <span>{{ $grp->name }}</span>
                                <input type="checkbox" name="target_group_ids[]" value="{{ $grp->id }}" class="rounded text-blue-600 focus:ring-blue-500">
                            </label>
                        @endforeach
                    </div>

                    <!-- Target: Pilih Laptop Tertentu -->
                    <div x-show="targetType === 'devices'" class="p-3 bg-slate-50 border border-slate-200 rounded-xl space-y-2">
                        <input type="text" x-model="deviceSearch" placeholder="Cari nama laptop atau IP..."
                               class="w-full px-3 py-1.5 rounded-lg bg-white border border-slate-300 text-xs focus:outline-none focus:ring-1 focus:ring-blue-500">
                        <div class="max-h-40 overflow-y-auto space-y-1">
                            @foreach ($devices as $dev)
                                <label x-show="!deviceSearch || '{{ strtolower(addslashes($dev->hostname)) }}'.includes(deviceSearch.toLowerCase()) || '{{ strtolower($dev->ip_address ?? '') }}'.includes(deviceSearch.toLowerCase())"
                                       class="flex items-center justify-between text-xs text-slate-800 p-1.5 rounded-lg hover:bg-slate-100 cursor-pointer transition">
                                    <div class="flex items-center gap-2 min-w-0">
                                        <input type="checkbox" name="target_device_ids[]" value="{{ $dev->id }}" class="rounded text-blue-600 focus:ring-blue-500">
                                        <span class="font-medium truncate text-slate-800">{{ $dev->hostname }}</span>
                                    </div>
                                    <div class="flex items-center gap-2 text-[10px] shrink-0 ml-2">
                                        <span class="font-mono text-slate-400">{{ $dev->ip_address ?? '—' }}</span>
                                        @if($dev->connection_status === 'online')
                                            <span class="inline-flex items-center px-1.5 py-0.5 rounded text-[9px] font-semibold bg-emerald-100 text-emerald-700">Online</span>
                                        @else
                                            <span class="inline-flex items-center px-1.5 py-0.5 rounded text-[9px] font-semibold bg-slate-200 text-slate-600">Offline</span>
                                        @endif
                                    </div>
                                </label>
                            @endforeach
                        </div>
                    </div>
                </div>

                <!-- Footer Buttons -->
                <div class="pt-3 flex justify-end gap-3 border-t border-slate-100">
                    <button type="button" @click="deployModal = false" class="px-4 py-2 bg-slate-100 text-slate-700 rounded-xl text-xs font-semibold">Batal</button>
                    
                    <button x-show="action === 'set'" type="submit" class="px-4 py-2 bg-blue-600 hover:bg-blue-500 text-white rounded-xl text-xs font-semibold shadow-xs">
                        Terapkan Auto-Lock Sekarang
                    </button>
                    <button x-show="action === 'disable'" type="submit" class="px-4 py-2 bg-rose-600 hover:bg-rose-500 text-white rounded-xl text-xs font-semibold shadow-xs">
                        Hapus / Matikan Auto-Lock
                    </button>
                </div>
            </form>
        </div>
    </div>

</div>
@endsection

