@extends('layouts.app')

@section('content')
<div class="space-y-6" x-data="{
    deployModal: false,
    actionType: 'reset_default',
    accountType: 'user',
    customUsername: '',
    targetType: 'room',
    passwordInput: 'mptb1234',
    showPassword: true,
    mustChangeAtLogon: true,
    userCannotChange: false,
    passwordNeverExpires: false,
    deviceSearch: '',
    copied: false,
    defaultPass: 'mptb1234',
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
        this.deployModal = true;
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

    <!-- Top Header & Action Buttons -->
    <div class="flex flex-col lg:flex-row lg:items-center lg:justify-between gap-4">
        <div>
            <h1 class="text-xl font-bold text-slate-900 tracking-tight flex items-center gap-2">
                <svg class="w-6 h-6 text-blue-600" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M15 7a2 2 0 012 2m4 0a6 6 0 01-7.743 5.743L11 17H9v2H7v2H4a1 1 0 01-1-1v-2.586a1 1 0 01.293-.707l5.964-5.964A6 6 0 1121 9z"/></svg>
                <span>Manajemen Sandi Akun Laptop</span>
            </h1>
            <p class="text-xs text-slate-500 mt-1">
                Kelola dan rotasi kata sandi akun lokal Windows terpusat via MeshCentral. Password default kantor: <code class="bg-blue-50 text-blue-700 px-1.5 py-0.5 rounded font-mono font-bold border border-blue-200">mptb1234</code>.
            </p>
        </div>
        <div class="flex items-center gap-2 flex-wrap">
            <!-- Tombol 1: Reset Default (Wajib Ganti Saat Login) -->
            <button @click="setAction('reset_default')"
                    class="inline-flex items-center gap-1.5 px-3.5 py-2.5 bg-blue-600 hover:bg-blue-500 text-white rounded-xl text-xs font-semibold shadow-xs transition">
                <svg class="w-4 h-4" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M4 4v5h.582m15.356 2A8.001 8.001 0 004.582 9m0 0H9m11 11v-5h-.581m0 0a8.003 8.003 0 01-15.357-2m15.357 2H15"/></svg>
                <span>Reset ke Sandi Default (mptb1234)</span>
            </button>

            <!-- Tombol 2: Set Sandi Kustom -->
            <button @click="setAction('set')"
                    class="inline-flex items-center gap-1.5 px-3.5 py-2.5 bg-slate-100 hover:bg-slate-200 text-slate-700 border border-slate-300 rounded-xl text-xs font-semibold shadow-xs transition">
                <svg class="w-4 h-4 text-slate-600" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M15 7a2 2 0 012 2m4 0a6 6 0 01-7.743 5.743L11 17H9v2H7v2H4a1 1 0 01-1-1v-2.586a1 1 0 01.293-.707l5.964-5.964A6 6 0 1121 9z"/></svg>
                <span>Ubah Sandi Baru</span>
            </button>

            <!-- Tombol 3: Hapus Sandi -->
            <button @click="setAction('clear')"
                    class="inline-flex items-center gap-1.5 px-3.5 py-2.5 bg-rose-50 hover:bg-rose-100 text-rose-700 border border-rose-200 rounded-xl text-xs font-semibold shadow-xs transition">
                <svg class="w-4 h-4" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M8 11V7a4 4 0 118 0m-4 8v2m-6 4h12a2 2 0 002-2v-6a2 2 0 00-2-2H6a2 2 0 00-2 2v6a2 2 0 002 2z"/></svg>
                <span>Hapus Sandi</span>
            </button>
        </div>
    </div>

    <!-- Info Cards Section -->
    <div class="grid grid-cols-1 md:grid-cols-3 gap-5">
        <!-- Card 1: Kebijakan Sandi Default -->
        <div class="bg-white rounded-2xl border border-slate-200 p-5 shadow-xs relative overflow-hidden">
            <div class="flex items-center justify-between pb-3 border-b border-slate-100">
                <div class="flex items-center gap-2">
                    <span class="w-2.5 h-2.5 rounded-full bg-blue-500"></span>
                    <h2 class="text-xs font-bold text-slate-900 uppercase">Sandi Default Kantor</h2>
                </div>
                <span class="px-2 py-0.5 rounded-full text-[10px] font-mono font-bold bg-blue-50 text-blue-700 border border-blue-200">
                    mptb1234
                </span>
            </div>
            <div class="mt-3 space-y-2 text-xs text-slate-600">
                <p>Digunakan saat laptop pertama kali diberikan ke karyawan atau saat karyawan lupa kata sandinya.</p>
                <div class="pt-2 border-t border-slate-100 space-y-1.5 text-[11px]">
                    <div class="flex items-center gap-1.5 text-blue-700 font-semibold">
                        <svg class="w-3.5 h-3.5 shrink-0" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M13 16h-1v-4h-1m1-4h.01M21 12a9 9 0 11-18 0 9 9 0 0118 0z"/></svg>
                        <span>Wajib ganti password saat login pertama kali</span>
                    </div>
                    <div class="flex items-center gap-1.5 text-slate-500">
                        <svg class="w-3.5 h-3.5 text-emerald-600 shrink-0" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M5 13l4 4L19 7"/></svg>
                        <span>User memasukkan sandi baru mereka sendiri</span>
                    </div>
                </div>
            </div>
        </div>

        <!-- Card 2: Lupa Password & Reset Instan -->
        <div class="bg-white rounded-2xl border border-slate-200 p-5 shadow-xs relative overflow-hidden">
            <div class="flex items-center justify-between pb-3 border-b border-slate-100">
                <div class="flex items-center gap-2">
                    <span class="w-2.5 h-2.5 rounded-full bg-amber-500"></span>
                    <h2 class="text-xs font-bold text-slate-900 uppercase">Lupa Sandi (Self-Service IT)</h2>
                </div>
                <span class="px-2 py-0.5 rounded-full text-[10px] font-semibold bg-amber-50 text-amber-700 border border-amber-200">
                    1-Click Reset
                </span>
            </div>
            <div class="mt-3 space-y-2 text-xs text-slate-600">
                <p>Jika karyawan lupa password akun <code class="font-mono text-slate-700">User</code>, IT tidak perlu datang ke lokasi secara fisik.</p>
                <div class="pt-2 border-t border-slate-100 space-y-1.5 text-[11px]">
                    <div class="flex items-center gap-1.5 text-slate-700 font-medium">
                        <svg class="w-3.5 h-3.5 text-amber-600 shrink-0" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M4 4v5h.582m15.356 2A8.001 8.001 0 004.582 9m0 0H9m11 11v-5h-.581m0 0a8.003 8.003 0 01-15.357-2m15.357 2H15"/></svg>
                        <span>Reset langsung dari aplikasi LMC via MeshCentral</span>
                    </div>
                    <div class="flex items-center gap-1.5 text-slate-700 font-medium">
                        <svg class="w-3.5 h-3.5 text-amber-600 shrink-0" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M9 12l2 2 4-4m5.618-4.016A11.955 11.955 0 0112 2.944a11.955 11.955 0 01-8.618 3.04A12.02 12.02 0 003 9c0 5.591 3.824 10.29 9 11.622 5.176-1.332 9-6.03 9-11.622 0-1.042-.133-2.052-.382-3.016z"/></svg>
                        <span>Sandi kembali ke default dan user dipaksa ganti baru</span>
                    </div>
                </div>
            </div>
        </div>

        <!-- Card 3: Mode Tanpa Password & Administrator -->
        <div class="bg-white rounded-2xl border border-slate-200 p-5 shadow-xs relative overflow-hidden">
            <div class="flex items-center justify-between pb-3 border-b border-slate-100">
                <div class="flex items-center gap-2">
                    <span class="w-2.5 h-2.5 rounded-full bg-emerald-500"></span>
                    <h2 class="text-xs font-bold text-slate-900 uppercase">Opsi Tanpa Sandi &amp; Admin</h2>
                </div>
                <span class="px-2 py-0.5 rounded-full text-[10px] font-semibold bg-emerald-50 text-emerald-700 border border-emerald-200">
                    Fleksibel
                </span>
            </div>
            <div class="mt-3 space-y-2 text-xs text-slate-600">
                <p>Mendukung penghapusan kata sandi untuk laptop tertentu yang membutuhkan akses langsung tanpa password.</p>
                <div class="pt-2 border-t border-slate-100 space-y-1.5 text-[11px] text-slate-500">
                    <p>&bull; Pengelolaan sandi akun <strong>Administrator</strong> lokal tetap tersedia.</p>
                    <p>&bull; Dukungan filter per ruangan DHCP (192.168.x.x) untuk rotasi massal.</p>
                </div>
            </div>
        </div>
    </div>

    <!-- Riwayat Deployment Sandi -->
    <div class="bg-white rounded-2xl border border-slate-200 shadow-xs overflow-hidden">
        <div class="p-5 border-b border-slate-100 flex items-center justify-between">
            <div>
                <h2 class="text-sm font-bold text-slate-900 tracking-tight">Riwayat Rotasi &amp; Reset Sandi</h2>
                <p class="text-xs text-slate-400 mt-0.5">Daftar operasi pergantian, reset default, atau penghapusan sandi yang telah diajukan ke laptop.</p>
            </div>
            <a href="{{ route('deployments.index') }}" class="text-xs font-semibold text-blue-600 hover:text-blue-500">
                Lihat Semua Deployment &rarr;
            </a>
        </div>

        <div class="overflow-x-auto">
            <table class="w-full text-left text-xs">
                <thead>
                    <tr class="bg-slate-50/80 text-slate-500 font-semibold border-b border-slate-100">
                        <th class="py-3 px-5">Operasi &amp; Akun</th>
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
                            $account = $payload['username'] ?? 'User';
                            $accType = $payload['account_type'] ?? 'user';
                            $act = $payload['action_type'] ?? 'set';
                        @endphp
                        <tr class="hover:bg-slate-50/50 transition">
                            <td class="py-3.5 px-5">
                                <div class="flex items-center gap-2.5">
                                    <div class="p-2 rounded-xl {{ $act === 'clear' ? 'bg-rose-50 text-rose-600' : ($act === 'reset_default' ? 'bg-blue-50 text-blue-600' : 'bg-purple-50 text-purple-600') }}">
                                        @if($act === 'clear')
                                            <svg class="w-4 h-4" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M8 11V7a4 4 0 118 0m-4 8v2m-6 4h12a2 2 0 002-2v-6a2 2 0 00-2-2H6a2 2 0 00-2 2v6a2 2 0 002 2z"/></svg>
                                        @elseif($act === 'reset_default')
                                            <svg class="w-4 h-4" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M4 4v5h.582m15.356 2A8.001 8.001 0 004.582 9m0 0H9m11 11v-5h-.581m0 0a8.003 8.003 0 01-15.357-2m15.357 2H15"/></svg>
                                        @else
                                            <svg class="w-4 h-4" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M15 7a2 2 0 012 2m4 0a6 6 0 01-7.743 5.743L11 17H9v2H7v2H4a1 1 0 01-1-1v-2.586a1 1 0 01.293-.707l5.964-5.964A6 6 0 1121 9z"/></svg>
                                        @endif
                                    </div>
                                    <div>
                                        <div class="font-bold text-slate-900">{{ $dep->title }}</div>
                                        <div class="text-[11px] text-slate-500">
                                            Akun: <span class="font-mono font-semibold text-slate-800">{{ $account }}</span>
                                        </div>
                                    </div>
                                </div>
                            </td>
                            <td class="py-3.5 px-4">
                                @if($act === 'reset_default')
                                    <span class="inline-flex items-center px-2 py-0.5 rounded text-[10px] font-bold bg-blue-50 text-blue-700 border border-blue-200">
                                        Reset Default (mptb1234)
                                    </span>
                                @elseif($act === 'clear')
                                    <span class="inline-flex items-center px-2 py-0.5 rounded text-[10px] font-bold bg-rose-50 text-rose-700 border border-rose-200">
                                        Hapus Sandi
                                    </span>
                                @else
                                    <span class="inline-flex items-center px-2 py-0.5 rounded text-[10px] font-bold bg-purple-50 text-purple-700 border border-purple-200">
                                        Ubah Sandi
                                    </span>
                                @endif
                            </td>
                            <td class="py-3.5 px-4">
                                <span class="capitalize font-medium text-slate-800">
                                    @if($dep->target_type === 'room')
                                        Per Ruangan
                                    @elseif($dep->target_type === 'all')
                                        Semua Laptop
                                    @elseif($dep->target_type === 'group')
                                        Grup Divisi
                                    @else
                                        Spesifik Laptop
                                    @endif
                                </span>
                                <div class="text-[11px] text-slate-400">{{ $dep->total_items }} laptop target</div>
                            </td>
                            <td class="py-3.5 px-4">
                                <div class="font-medium text-slate-800">{{ $dep->creator?->name ?? 'System' }}</div>
                                <div class="text-[10px] text-slate-400">{{ $dep->creator?->email ?? '—' }}</div>
                            </td>
                            <td class="py-3.5 px-4">
                                @if($dep->status === 'succeeded')
                                    <span class="inline-flex items-center gap-1 px-2.5 py-1 rounded-full text-[11px] font-semibold bg-emerald-50 text-emerald-700 border border-emerald-200">
                                        <span class="w-1.5 h-1.5 rounded-full bg-emerald-500"></span>
                                        Selesai ({{ $dep->succeeded_items }}/{{ $dep->total_items }})
                                    </span>
                                @elseif($dep->status === 'partial')
                                    <span class="inline-flex items-center gap-1 px-2.5 py-1 rounded-full text-[11px] font-semibold bg-amber-50 text-amber-700 border border-amber-200">
                                        <span class="w-1.5 h-1.5 rounded-full bg-amber-500"></span>
                                        Sebagian ({{ $dep->succeeded_items }}/{{ $dep->total_items }})
                                    </span>
                                @elseif($dep->status === 'running')
                                    <span class="inline-flex items-center gap-1 px-2.5 py-1 rounded-full text-[11px] font-semibold bg-blue-50 text-blue-700 border border-blue-200">
                                        <span class="w-1.5 h-1.5 rounded-full bg-blue-500 animate-pulse"></span>
                                        Sedang Berjalan
                                    </span>
                                @elseif($dep->status === 'failed')
                                    <span class="inline-flex items-center gap-1 px-2.5 py-1 rounded-full text-[11px] font-semibold bg-rose-50 text-rose-700 border border-rose-200">
                                        <span class="w-1.5 h-1.5 rounded-full bg-rose-500"></span>
                                        Gagal
                                    </span>
                                @else
                                    <span class="inline-flex items-center gap-1 px-2.5 py-1 rounded-full text-[11px] font-semibold bg-slate-100 text-slate-700">
                                        {{ ucfirst($dep->status) }}
                                    </span>
                                @endif
                            </td>
                            <td class="py-3.5 px-4 text-slate-500 text-[11px]">
                                {{ $dep->created_at->format('d M Y, H:i') }}
                            </td>
                            <td class="py-3.5 px-5 text-right">
                                <a href="{{ route('deployments.show', $dep->id) }}"
                                   class="px-3 py-1.5 bg-slate-100 hover:bg-slate-200 text-slate-700 rounded-lg text-xs font-semibold transition">
                                    Detail
                                </a>
                            </td>
                        </tr>
                    @empty
                        <tr>
                            <td colspan="7" class="py-12 text-center text-slate-400">
                                <p class="text-sm">Belum ada riwayat pergantian sandi yang dijalankan.</p>
                            </td>
                        </tr>
                    @endforelse
                </tbody>
            </table>
        </div>

        @if($recentDeployments->hasPages())
            <div class="p-4 border-t border-slate-100">
                {{ $recentDeployments->links() }}
            </div>
        @endif
    </div>

    <!-- Modal Operasi Sandi (Reset Default, Ubah Baru, Hapus) -->
    <div x-show="deployModal" x-cloak class="fixed inset-0 z-50 flex items-center justify-center p-4 bg-slate-900/60 backdrop-blur-xs">
        <div @click.away="deployModal = false" class="bg-white rounded-2xl border border-slate-200 shadow-2xl max-w-xl w-full p-6 space-y-4 max-h-[90vh] overflow-y-auto">
            <div class="flex items-center justify-between pb-3 border-b border-slate-100">
                <div>
                    <h3 class="font-bold text-slate-900 text-base"
                        x-text="actionType === 'reset_default' ? 'Reset ke Sandi Default (mptb1234)' : (actionType === 'clear' ? 'Hapus Sandi Akun (Tanpa Password)' : 'Ubah / Atur Sandi Baru')">
                    </h3>
                    <p class="text-xs text-slate-500">Perintah akan dikirim dan diterapkan via MeshCentral Agent secara background.</p>
                </div>
                <button @click="deployModal = false" class="text-slate-400 hover:text-slate-600 text-lg">&times;</button>
            </div>

            <!-- Tab Pemilih Aksi -->
            <div class="grid grid-cols-3 gap-1.5 p-1 bg-slate-100 rounded-xl text-xs font-semibold">
                <button type="button" @click="setAction('reset_default')"
                        class="py-2 px-3 rounded-lg transition text-center"
                        :class="actionType === 'reset_default' ? 'bg-white text-blue-700 shadow-xs' : 'text-slate-600 hover:text-slate-900'">
                    Reset Default
                </button>
                <button type="button" @click="setAction('set')"
                        class="py-2 px-3 rounded-lg transition text-center"
                        :class="actionType === 'set' ? 'bg-white text-blue-700 shadow-xs' : 'text-slate-600 hover:text-slate-900'">
                    Sandi Kustom
                </button>
                <button type="button" @click="setAction('clear')"
                        class="py-2 px-3 rounded-lg transition text-center"
                        :class="actionType === 'clear' ? 'bg-white text-rose-700 shadow-xs' : 'text-slate-600 hover:text-slate-900'">
                    Hapus Sandi
                </button>
            </div>

            <form action="{{ route('passwords.deploy') }}" method="POST" class="space-y-4">
                @csrf
                <input type="hidden" name="action_type" :value="actionType">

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
                            Kata sandi akun akan di-reset menjadi <strong>mptb1234</strong>. Begitu laptop dinyalakan dan karyawan memasukkan sandi default ini, Windows akan <strong>secara otomatis mewajibkan karyawan mengganti kata sandi</strong> dengan sandi pribadi baru mereka.
                        </p>
                    </div>
                    <label class="flex items-center gap-2 text-xs font-semibold text-slate-800 p-2.5 bg-slate-50 rounded-xl border border-slate-200 cursor-pointer">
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
                            Kata sandi akun Windows akan dikosongkan (blank). Laptop target akan dapat login secara langsung tanpa meminta password saat dinyalakan.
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
                                <span x-text="copied ? 'Tersalin!' : 'Salin Sandi'"></span>
                            </button>
                        </div>
                    </div>

                    <div class="relative">
                        <input :type="showPassword ? 'text' : 'password'"
                               name="password"
                               x-model="passwordInput"
                               :required="actionType === 'set'"
                               placeholder="Masukkan atau generate kata sandi baru..."
                               class="w-full px-3.5 py-2.5 rounded-xl bg-slate-50 border border-slate-300 text-xs font-mono tracking-wider focus:bg-white focus:outline-none focus:ring-2 focus:ring-blue-500 pr-10">
                        <button type="button" @click="showPassword = !showPassword"
                                class="absolute right-3 top-1/2 -translate-y-1/2 text-slate-400 hover:text-slate-600">
                            <svg x-show="!showPassword" class="w-4 h-4" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M15 12a3 3 0 11-6 0 3 3 0 016 0z"/><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M2.458 12C3.732 7.943 7.523 5 12 5c4.478 0 8.268 2.943 9.542 7-1.274 4.057-5.064 7-9.542 7-4.477 0-8.268-2.943-9.542-7z"/></svg>
                            <svg x-show="showPassword" class="w-4 h-4" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M13.875 18.825A10.05 10.05 0 0112 19c-4.478 0-8.268-2.943-9.543-7a9.97 9.97 0 011.563-3.029m5.858.908a3 3 0 114.243 4.243M9.878 9.878l4.242 4.242M9.88 9.88l-3.29-3.29m7.532 7.532l3.29 3.29M3 3l18 18"/></svg>
                        </button>
                    </div>

                    <!-- Security flags (lusrmgr properties) -->
                    <div class="p-3 bg-slate-50 border border-slate-200 rounded-xl space-y-2">
                        <div class="text-[11px] font-bold text-slate-700 uppercase">Pengaturan Keamanan Windows (lusrmgr):</div>
                        <label class="flex items-center gap-2 cursor-pointer text-xs text-slate-700">
                            <input type="checkbox" name="user_cannot_change_password" value="1" x-model="userCannotChange" :disabled="mustChangeAtLogon" class="rounded text-blue-600 focus:ring-blue-500">
                            <span><strong>User cannot change password</strong> (Karyawan tidak bisa ganti password sendiri)</span>
                        </label>
                        <label class="flex items-center gap-2 cursor-pointer text-xs text-slate-700">
                            <input type="checkbox" name="password_never_expires" value="1" x-model="passwordNeverExpires" :disabled="mustChangeAtLogon" class="rounded text-blue-600 focus:ring-blue-500">
                            <span><strong>Password never expires</strong> (Kata sandi tidak pernah kedaluwarsa)</span>
                        </label>
                        <label class="flex items-center gap-2 cursor-pointer text-xs text-slate-700">
                            <input type="checkbox" name="must_change_at_logon" value="1" x-model="mustChangeAtLogon"
                                   @change="if (mustChangeAtLogon) { userCannotChange = false; passwordNeverExpires = false; }" class="rounded text-blue-600 focus:ring-blue-500">
                            <span><strong>User must change password at next logon</strong> (Wajib ganti saat login berikutnya)</span>
                        </label>
                    </div>
                </div>

                <!-- 3. Sasaran Target -->
                <div>
                    <label class="block text-xs font-semibold text-slate-700 uppercase mb-2">3. Pilih Sasaran Laptop Target</label>
                    <div class="grid grid-cols-2 md:grid-cols-4 gap-2">
                        <label class="p-2.5 rounded-xl border cursor-pointer transition text-xs flex flex-col items-center justify-center text-center gap-1"
                               :class="targetType === 'all' ? 'border-blue-500 bg-blue-50 text-blue-900 font-bold' : 'border-slate-200 bg-slate-50 text-slate-700'">
                            <input type="radio" name="target_type" value="all" x-model="targetType" class="hidden">
                            <span>Semua Laptop</span>
                            <span class="text-[10px] text-slate-500 font-normal">({{ $totalDevices }} unit)</span>
                        </label>
                        <label class="p-2.5 rounded-xl border cursor-pointer transition text-xs flex flex-col items-center justify-center text-center gap-1"
                               :class="targetType === 'room' ? 'border-blue-500 bg-blue-50 text-blue-900 font-bold' : 'border-slate-200 bg-slate-50 text-slate-700'">
                            <input type="radio" name="target_type" value="room" x-model="targetType" class="hidden">
                            <span>Per Ruangan</span>
                            <span class="text-[10px] text-slate-500 font-normal">({{ count($rooms) }} ruangan)</span>
                        </label>
                        <label class="p-2.5 rounded-xl border cursor-pointer transition text-xs flex flex-col items-center justify-center text-center gap-1"
                               :class="targetType === 'group' ? 'border-blue-500 bg-blue-50 text-blue-900 font-bold' : 'border-slate-200 bg-slate-50 text-slate-700'">
                            <input type="radio" name="target_type" value="group" x-model="targetType" class="hidden">
                            <span>Grup Divisi</span>
                            <span class="text-[10px] text-slate-500 font-normal">({{ count($groups) }} grup)</span>
                        </label>
                        <label class="p-2.5 rounded-xl border cursor-pointer transition text-xs flex flex-col items-center justify-center text-center gap-1"
                               :class="targetType === 'devices' ? 'border-blue-500 bg-blue-50 text-blue-900 font-bold' : 'border-slate-200 bg-slate-50 text-slate-700'">
                            <input type="radio" name="target_type" value="devices" x-model="targetType" class="hidden">
                            <span>Pilih Per Laptop</span>
                            <span class="text-[10px] text-slate-500 font-normal">Spesifik unit</span>
                        </label>
                    </div>
                </div>

                <!-- Room Selector (Pilih Per Ruangan) -->
                <div x-show="targetType === 'room'" class="space-y-2 pt-1">
                    <div class="flex items-center justify-between">
                        <label class="block text-xs font-semibold text-slate-700 uppercase">Pilih Ruangan Sasaran</label>
                        <span class="text-[10px] text-blue-600 font-semibold">Subnet DHCP: 192.168.[Ruangan].x</span>
                    </div>
                    <select name="target_room_number" :required="targetType === 'room'" class="w-full py-2.5 px-3 rounded-xl bg-slate-50 border border-slate-300 text-xs font-medium focus:bg-white focus:outline-none focus:ring-2 focus:ring-blue-500">
                        <option value="">-- Pilih Ruangan Sasaran --</option>
                        @foreach ($rooms as $r)
                            <option value="{{ $r['number'] }}">
                                Ruangan {{ $r['number'] }} &mdash; {{ $r['count'] }} laptop ({{ $r['online_count'] }} online) &middot; Subnet 192.168.{{ $r['number'] }}.x
                            </option>
                        @endforeach
                    </select>
                </div>

                <!-- Group Selector -->
                <div x-show="targetType === 'group'" class="space-y-2 pt-1">
                    <label class="block text-xs font-semibold text-slate-700 uppercase">Pilih Grup Target</label>
                    <div class="max-h-44 overflow-y-auto space-y-1.5 p-2 bg-slate-50 rounded-xl border border-slate-200">
                        @foreach ($groups as $grp)
                            <label class="flex items-center justify-between text-xs text-slate-800 p-1.5 rounded-lg hover:bg-slate-100 cursor-pointer">
                                <div class="flex items-center gap-2">
                                    <input type="checkbox" name="target_group_ids[]" value="{{ $grp->id }}" class="rounded text-blue-600">
                                    <span class="font-medium">{{ $grp->name }}</span>
                                </div>
                                <span class="text-[11px] text-slate-400 font-mono">{{ $grp->devices_count ?? $grp->devices()->count() }} laptop</span>
                            </label>
                        @endforeach
                    </div>
                </div>

                <!-- Specific Device Selector -->
                <div x-show="targetType === 'devices'" class="space-y-2 pt-1">
                    <div class="flex items-center justify-between">
                        <label class="block text-xs font-semibold text-slate-700 uppercase">Cari &amp; Pilih Laptop</label>
                        <span class="text-[10px] text-slate-500">Cari nomor LAP / IP</span>
                    </div>
                    <input type="text" x-model="deviceSearch" placeholder="Ketik nomor LAP-XXXX atau IP..."
                           class="w-full px-3 py-1.5 rounded-xl bg-slate-50 border border-slate-300 text-xs focus:bg-white focus:outline-none focus:ring-1 focus:ring-blue-500">
                    <div class="max-h-48 overflow-y-auto space-y-1 p-2 bg-slate-50 rounded-xl border border-slate-200">
                        @foreach ($devices as $dev)
                            <label x-show="!deviceSearch || '{{ strtolower(addslashes($dev->hostname)) }}'.includes(deviceSearch.toLowerCase()) || '{{ strtolower($dev->ip_address) }}'.includes(deviceSearch.toLowerCase())"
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

                <div class="pt-3 flex justify-end gap-3 border-t border-slate-100">
                    <button type="button" @click="deployModal = false" class="px-4 py-2 bg-slate-100 text-slate-700 rounded-xl text-xs font-semibold">Batal</button>
                    <button type="submit" class="px-4 py-2 bg-blue-600 hover:bg-blue-500 text-white rounded-xl text-xs font-semibold shadow-xs"
                            x-text="actionType === 'reset_default' ? 'Jadwalkan Reset Default' : (actionType === 'clear' ? 'Jadwalkan Hapus Sandi' : 'Terapkan Sandi Sekarang')">
                    </button>
                </div>
            </form>
        </div>
    </div>

</div>
@endsection
