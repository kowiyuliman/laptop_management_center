@extends('layouts.app')

@section('content')
<div class="space-y-6" x-data="{ 
    createModal: false, 
    editModal: false, 
    deployModal: false, 
    selectedProfileId: null, 
    selectedProfileName: '',
    editForm: {
        id: null,
        name: '',
        description: '',
        ac_screen_timeout: 15,
        ac_sleep_timeout: 30,
        dc_screen_timeout: 5,
        dc_sleep_timeout: 15
    },
    openEditModal(data) {
        this.editForm = { ...data };
        this.editModal = true;
    }
}">

    <!-- Header Actions -->
    <div class="flex flex-col md:flex-row items-start md:items-center justify-between gap-4">
        <div>
            <h1 class="text-xl font-bold text-slate-900 tracking-tight">Power & Sleep Center</h1>
            <p class="text-xs text-slate-500">Kelola dan terapkan kebijakan penghematan daya (AC & Baterai) pada laptop kantor</p>
        </div>
        <div class="flex items-center gap-3">
            <button @click="createModal = true" class="px-4 py-2 bg-blue-600 hover:bg-blue-500 text-white text-xs font-semibold rounded-xl shadow-sm transition flex items-center gap-2">
                <svg class="w-4 h-4" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M12 4v16m8-8H4"/></svg>
                <span>Buat Profil Baru</span>
            </button>
        </div>
    </div>

    <!-- Power Profiles Cards Grid -->
    <div class="grid grid-cols-1 md:grid-cols-3 gap-6">
        @forelse ($profiles as $prof)
            <div class="bg-white rounded-2xl border border-slate-200/80 shadow-xs p-6 flex flex-col justify-between hover:shadow-md transition">
                <div class="space-y-4">
                    <div class="flex items-start justify-between gap-2">
                        <div>
                            <h3 class="font-bold text-slate-900 text-base leading-snug">{{ $prof->name }}</h3>
                            <p class="text-xs text-slate-500 mt-1 line-clamp-2">{{ $prof->description ?: 'Profil daya standar.' }}</p>
                        </div>
                        <span class="px-2 py-0.5 rounded text-[10px] font-bold uppercase bg-emerald-100 text-emerald-800 shrink-0">
                            Aktif
                        </span>
                    </div>

                    <!-- AC Settings Table -->
                    <div class="p-3 bg-slate-50 rounded-xl border border-slate-100 space-y-2">
                        <div class="flex items-center gap-2 text-xs font-bold text-slate-800 pb-1 border-b border-slate-200/60">
                            <svg class="w-3.5 h-3.5 text-blue-600" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M13 10V3L4 14h7v7l9-11h-7z"/></svg>
                            <span>Colokan Listrik (AC Power)</span>
                        </div>
                        <div class="grid grid-cols-2 gap-2 text-xs">
                            <div>
                                <span class="text-slate-400 block text-[10px]">Screen Off:</span>
                                <strong class="text-slate-800">{{ $prof->ac_screen_timeout ? $prof->ac_screen_timeout . ' Menit' : 'Tidak Pernah' }}</strong>
                            </div>
                            <div>
                                <span class="text-slate-400 block text-[10px]">Sleep Timeout:</span>
                                <strong class="text-slate-800">{{ $prof->ac_sleep_timeout ? $prof->ac_sleep_timeout . ' Menit' : 'Tidak Pernah' }}</strong>
                            </div>
                        </div>
                    </div>

                    <!-- DC (Battery) Settings Table -->
                    <div class="p-3 bg-slate-50 rounded-xl border border-slate-100 space-y-2">
                        <div class="flex items-center gap-2 text-xs font-bold text-slate-800 pb-1 border-b border-slate-200/60">
                            <svg class="w-3.5 h-3.5 text-amber-600" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M12 8v4l3 3m6-3a9 9 0 11-18 0 9 9 0 0118 0z"/></svg>
                            <span>Baterai (Battery / DC)</span>
                        </div>
                        <div class="grid grid-cols-2 gap-2 text-xs">
                            <div>
                                <span class="text-slate-400 block text-[10px]">Screen Off:</span>
                                <strong class="text-slate-800">{{ $prof->dc_screen_timeout ? $prof->dc_screen_timeout . ' Menit' : 'Tidak Pernah' }}</strong>
                            </div>
                            <div>
                                <span class="text-slate-400 block text-[10px]">Sleep Timeout:</span>
                                <strong class="text-slate-800">{{ $prof->dc_sleep_timeout ? $prof->dc_sleep_timeout . ' Menit' : 'Tidak Pernah' }}</strong>
                            </div>
                        </div>
                    </div>
                </div>

                <!-- Footer Actions -->
                <div class="pt-4 mt-4 border-t border-slate-100 flex items-center justify-between gap-2">
                    <div class="flex items-center gap-1.5">
                        <form action="{{ route('power-profiles.duplicate', $prof->id) }}" method="POST" class="inline">
                            @csrf
                            <button type="submit" class="p-1.5 bg-slate-100 hover:bg-slate-200 text-slate-600 rounded-lg text-xs font-semibold transition" title="Duplikasi Profil">
                                <svg class="w-3.5 h-3.5" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M8 16H6a2 2 0 01-2-2V6a2 2 0 012-2h8a2 2 0 012 2v2m-6 12h8a2 2 0 002-2v-8a2 2 0 00-2-2h-8a2 2 0 00-2 2v8a2 2 0 002 2z"/></svg>
                            </button>
                        </form>

                        <button type="button"
                                @click="openEditModal({
                                    id: {{ $prof->id }},
                                    name: '{{ addslashes($prof->name) }}',
                                    description: '{{ addslashes($prof->description ?? '') }}',
                                    ac_screen_timeout: {{ $prof->ac_screen_timeout }},
                                    ac_sleep_timeout: {{ $prof->ac_sleep_timeout }},
                                    dc_screen_timeout: {{ $prof->dc_screen_timeout }},
                                    dc_sleep_timeout: {{ $prof->dc_sleep_timeout }}
                                })"
                                class="p-1.5 bg-slate-100 hover:bg-slate-200 text-slate-600 rounded-lg text-xs font-semibold transition" title="Edit Profil">
                            <svg class="w-3.5 h-3.5" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M11 5H6a2 2 0 00-2 2v11a2 2 0 002 2h11a2 2 0 002-2v-5m-1.414-9.414a2 2 0 112.828 2.828L11.828 15H9v-2.828l8.586-8.586z"/></svg>
                        </button>

                        <form action="{{ route('power-profiles.destroy', $prof->id) }}" method="POST" onsubmit="return confirm('Apakah Anda yakin ingin menghapus profil \'{{ addslashes($prof->name) }}\'? Profil ini akan dihapus dari katalog.');" class="inline">
                            @csrf
                            @method('DELETE')
                            <button type="submit" class="p-1.5 bg-rose-50 hover:bg-rose-100 text-rose-600 border border-rose-200 rounded-lg text-xs font-semibold transition" title="Hapus Profil">
                                <svg class="w-3.5 h-3.5" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M19 7l-.867 12.142A2 2 0 0116.138 21H7.862a2 2 0 01-1.995-1.858L5 7m5 4v6m4-6v6m1-10V4a1 1 0 00-1-1h-4a1 1 0 00-1 1v3M4 7h16"/></svg>
                            </button>
                        </form>
                    </div>

                    <button @click="selectedProfileId = {{ $prof->id }}; selectedProfileName = '{{ addslashes($prof->name) }}'; deployModal = true"
                            class="px-4 py-1.5 bg-blue-600 hover:bg-blue-500 text-white rounded-lg text-xs font-semibold shadow-xs transition flex items-center gap-1.5">
                        <svg class="w-3.5 h-3.5" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M8 7H5a2 2 0 00-2 2v9a2 2 0 002 2h14a2 2 0 002-2V9a2 2 0 00-2-2h-3m-1 4l-3 3m0 0l-3-3m3 3V4"/></svg>
                        <span>Terapkan</span>
                    </button>
                </div>
            </div>
        @empty
            <div class="col-span-3 text-center py-16 bg-white rounded-2xl border border-dashed border-slate-300">
                <p class="text-slate-400 text-sm">Belum ada profil daya yang dibuat.</p>
                <button @click="createModal = true" class="mt-3 px-4 py-2 bg-blue-600 hover:bg-blue-500 text-white text-xs font-semibold rounded-xl transition">
                    Buat Profil Pertama
                </button>
            </div>
        @endforelse
    </div>

    <!-- Create Profile Modal -->
    <div x-show="createModal" x-cloak class="fixed inset-0 z-50 flex items-center justify-center p-4 bg-slate-900/60 backdrop-blur-xs">
        <div @click.away="createModal = false" class="bg-white rounded-2xl border border-slate-200 shadow-2xl max-w-lg w-full p-6 space-y-4">
            <div class="flex items-center justify-between pb-3 border-b border-slate-100">
                <h3 class="font-bold text-slate-900 text-base">Buat Profil Power & Sleep Baru</h3>
                <button @click="createModal = false" class="text-slate-400 hover:text-slate-600">&times;</button>
            </div>

            <form action="{{ route('power-profiles.store') }}" method="POST" class="space-y-4">
                @csrf
                <div>
                    <label class="block text-xs font-semibold text-slate-700 uppercase mb-1">Nama Profil</label>
                    <input type="text" name="name" required placeholder="Contoh: Standar Operasional Cabang"
                           class="w-full px-3 py-2 rounded-xl bg-slate-50 border border-slate-300 text-xs focus:bg-white focus:outline-none focus:ring-2 focus:ring-blue-500">
                </div>

                <div>
                    <label class="block text-xs font-semibold text-slate-700 uppercase mb-1">Deskripsi</label>
                    <textarea name="description" rows="2" placeholder="Tujuan atau peruntukan profil..."
                              class="w-full px-3 py-2 rounded-xl bg-slate-50 border border-slate-300 text-xs focus:bg-white focus:outline-none focus:ring-2 focus:ring-blue-500"></textarea>
                </div>

                <!-- AC Settings -->
                <div class="p-3 bg-blue-50/60 rounded-xl border border-blue-100 space-y-3">
                    <p class="text-xs font-bold text-blue-900">Pengaturan Saat Colokan Listrik (AC)</p>
                    <div class="grid grid-cols-2 gap-3">
                        <div>
                            <label class="block text-[11px] text-slate-600 mb-1">Matikan Layar (Menit):</label>
                            <input type="number" name="ac_screen_timeout" value="15" min="0" max="720" required
                                   class="w-full px-3 py-1.5 rounded-lg bg-white border border-slate-300 text-xs">
                            <span class="text-[10px] text-slate-400">0 = Jangan pernah matikan</span>
                        </div>
                        <div>
                            <label class="block text-[11px] text-slate-600 mb-1">Sleep Mode (Menit):</label>
                            <input type="number" name="ac_sleep_timeout" value="30" min="0" max="720" required
                                   class="w-full px-3 py-1.5 rounded-lg bg-white border border-slate-300 text-xs">
                            <span class="text-[10px] text-slate-400">0 = Jangan pernah sleep</span>
                        </div>
                    </div>
                </div>

                <!-- DC Settings -->
                <div class="p-3 bg-amber-50/60 rounded-xl border border-amber-100 space-y-3">
                    <p class="text-xs font-bold text-amber-900">Pengaturan Saat Menggunakan Baterai (DC)</p>
                    <div class="grid grid-cols-2 gap-3">
                        <div>
                            <label class="block text-[11px] text-slate-600 mb-1">Matikan Layar (Menit):</label>
                            <input type="number" name="dc_screen_timeout" value="5" min="0" max="720" required
                                   class="w-full px-3 py-1.5 rounded-lg bg-white border border-slate-300 text-xs">
                        </div>
                        <div>
                            <label class="block text-[11px] text-slate-600 mb-1">Sleep Mode (Menit):</label>
                            <input type="number" name="dc_sleep_timeout" value="15" min="0" max="720" required
                                   class="w-full px-3 py-1.5 rounded-lg bg-white border border-slate-300 text-xs">
                        </div>
                    </div>
                </div>

                <div class="pt-4 flex justify-end gap-3 border-t border-slate-100">
                    <button type="button" @click="createModal = false" class="px-4 py-2 bg-slate-100 text-slate-700 rounded-xl text-xs font-semibold">Batal</button>
                    <button type="submit" class="px-4 py-2 bg-blue-600 hover:bg-blue-500 text-white rounded-xl text-xs font-semibold">Simpan Profil</button>
                </div>
            </form>
        </div>
    </div>

    <!-- Edit Profile Modal -->
    <div x-show="editModal" x-cloak class="fixed inset-0 z-50 flex items-center justify-center p-4 bg-slate-900/60 backdrop-blur-xs">
        <div @click.away="editModal = false" class="bg-white rounded-2xl border border-slate-200 shadow-2xl max-w-lg w-full p-6 space-y-4">
            <div class="flex items-center justify-between pb-3 border-b border-slate-100">
                <h3 class="font-bold text-slate-900 text-base">Edit Profil Power & Sleep</h3>
                <button @click="editModal = false" class="text-slate-400 hover:text-slate-600">&times;</button>
            </div>

            <form :action="'{{ url('/power-profiles') }}/' + editForm.id" method="POST" class="space-y-4">
                @csrf
                @method('PUT')
                <div>
                    <label class="block text-xs font-semibold text-slate-700 uppercase mb-1">Nama Profil</label>
                    <input type="text" name="name" x-model="editForm.name" required placeholder="Contoh: Standar Operasional Cabang"
                           class="w-full px-3 py-2 rounded-xl bg-slate-50 border border-slate-300 text-xs focus:bg-white focus:outline-none focus:ring-2 focus:ring-blue-500">
                </div>

                <div>
                    <label class="block text-xs font-semibold text-slate-700 uppercase mb-1">Deskripsi</label>
                    <textarea name="description" x-model="editForm.description" rows="2" placeholder="Tujuan atau peruntukan profil..."
                              class="w-full px-3 py-2 rounded-xl bg-slate-50 border border-slate-300 text-xs focus:bg-white focus:outline-none focus:ring-2 focus:ring-blue-500"></textarea>
                </div>

                <!-- AC Settings -->
                <div class="p-3 bg-blue-50/60 rounded-xl border border-blue-100 space-y-3">
                    <p class="text-xs font-bold text-blue-900">Pengaturan Saat Colokan Listrik (AC)</p>
                    <div class="grid grid-cols-2 gap-3">
                        <div>
                            <label class="block text-[11px] text-slate-600 mb-1">Matikan Layar (Menit):</label>
                            <input type="number" name="ac_screen_timeout" x-model="editForm.ac_screen_timeout" min="0" max="720" required
                                   class="w-full px-3 py-1.5 rounded-lg bg-white border border-slate-300 text-xs">
                            <span class="text-[10px] text-slate-400">0 = Jangan pernah matikan</span>
                        </div>
                        <div>
                            <label class="block text-[11px] text-slate-600 mb-1">Sleep Mode (Menit):</label>
                            <input type="number" name="ac_sleep_timeout" x-model="editForm.ac_sleep_timeout" min="0" max="720" required
                                   class="w-full px-3 py-1.5 rounded-lg bg-white border border-slate-300 text-xs">
                            <span class="text-[10px] text-slate-400">0 = Jangan pernah sleep</span>
                        </div>
                    </div>
                </div>

                <!-- DC Settings -->
                <div class="p-3 bg-amber-50/60 rounded-xl border border-amber-100 space-y-3">
                    <p class="text-xs font-bold text-amber-900">Pengaturan Saat Menggunakan Baterai (DC)</p>
                    <div class="grid grid-cols-2 gap-3">
                        <div>
                            <label class="block text-[11px] text-slate-600 mb-1">Matikan Layar (Menit):</label>
                            <input type="number" name="dc_screen_timeout" x-model="editForm.dc_screen_timeout" min="0" max="720" required
                                   class="w-full px-3 py-1.5 rounded-lg bg-white border border-slate-300 text-xs">
                        </div>
                        <div>
                            <label class="block text-[11px] text-slate-600 mb-1">Sleep Mode (Menit):</label>
                            <input type="number" name="dc_sleep_timeout" x-model="editForm.dc_sleep_timeout" min="0" max="720" required
                                   class="w-full px-3 py-1.5 rounded-lg bg-white border border-slate-300 text-xs">
                        </div>
                    </div>
                </div>

                <div class="pt-4 flex justify-end gap-3 border-t border-slate-100">
                    <button type="button" @click="editModal = false" class="px-4 py-2 bg-slate-100 text-slate-700 rounded-xl text-xs font-semibold">Batal</button>
                    <button type="submit" class="px-4 py-2 bg-blue-600 hover:bg-blue-500 text-white rounded-xl text-xs font-semibold shadow-xs">Simpan Perubahan</button>
                </div>
            </form>
        </div>
    </div>

    <!-- Deploy Profile Modal -->
    <div x-show="deployModal" x-cloak class="fixed inset-0 z-50 flex items-center justify-center p-4 bg-slate-900/60 backdrop-blur-xs" x-data="{ targetType: 'all', deviceSearch: '' }">
        <div @click.away="deployModal = false" class="bg-white rounded-2xl border border-slate-200 shadow-2xl max-w-xl w-full p-6 space-y-4">
            <div class="flex items-center justify-between pb-3 border-b border-slate-100">
                <div>
                    <h3 class="font-bold text-slate-900 text-base">Terapkan Profil Power ke Laptop</h3>
                    <p class="text-xs text-slate-500" x-text="selectedProfileName"></p>
                </div>
                <button @click="deployModal = false" class="text-slate-400 hover:text-slate-600 text-lg">&times;</button>
            </div>

            <form action="{{ route('power-profiles.deploy') }}" method="POST" class="space-y-4">
                @csrf
                <input type="hidden" name="power_profile_id" :value="selectedProfileId">

                <div>
                    <label class="block text-xs font-semibold text-slate-700 uppercase mb-2">Pilih Sasaran Target</label>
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
                        <label class="block text-xs font-semibold text-slate-700 uppercase">Pilih Ruangan Target</label>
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
                    <div class="p-2.5 bg-blue-50/70 border border-blue-200 rounded-xl text-[11px] text-blue-900 flex items-center gap-2">
                        <svg class="w-4 h-4 text-blue-600 shrink-0" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M13 16h-1v-4h-1m1-4h.01M21 12a9 9 0 11-18 0 9 9 0 0118 0z"/></svg>
                        <span>Konfigurasi power & sleep ini akan diterapkan ke seluruh laptop yang terdeteksi berada di ruangan yang dipilih.</span>
                    </div>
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

                <!-- Specific Device Selector (Pilih Per Laptop) -->
                <div x-show="targetType === 'devices'" class="space-y-2 pt-1">
                    <div class="flex items-center justify-between">
                        <label class="block text-xs font-semibold text-slate-700 uppercase">Cari & Pilih Laptop</label>
                        <span class="text-[10px] text-slate-500">Cari nomor LAP / nama karyawan</span>
                    </div>
                    <input type="text" x-model="deviceSearch" placeholder="Ketik nomor LAP-XXXX atau nama..."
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

                <div class="p-3 bg-blue-50 border border-blue-200 rounded-xl text-[11px] text-blue-800">
                    Sistem akan memvalidasi ulang (read-back) nilai powercfg di Windows dan mendeteksi apakah kebijakan Group Policy menimpa setting ini.
                </div>

                <div class="pt-3 flex justify-end gap-3 border-t border-slate-100">
                    <button type="button" @click="deployModal = false" class="px-4 py-2 bg-slate-100 text-slate-700 rounded-xl text-xs font-semibold">Batal</button>
                    <button type="submit" class="px-5 py-2 bg-blue-600 hover:bg-blue-500 text-white rounded-xl text-xs font-semibold shadow-xs">Mulai Deployment</button>
                </div>
            </form>
        </div>
    </div>

</div>
@endsection

