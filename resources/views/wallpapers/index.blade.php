@extends('layouts.app')

@section('content')
<div class="space-y-6" x-data="{ 
    uploadModal: false, 
    deployModal: false, 
    editModal: false, 
    editId: null, 
    editName: '', 
    editDescription: '', 
    selectedWallpaperId: null, 
    selectedWallpaperName: '' 
}">

    <!-- Header Actions & Tabs -->
    <div class="flex flex-col md:flex-row items-start md:items-center justify-between gap-4">
        <div>
            <h1 class="text-xl font-bold text-slate-900 tracking-tight">Wallpaper Center</h1>
            <!-- <p class="text-xs text-slate-500">Kelola katalog dan terapkan wallpaper desktop pada laptop Windows kantor</p> -->
        </div>
        <div class="flex items-center gap-3">
            <!-- <a href="{{ route('wallpapers.history') }}" class="px-3.5 py-2 bg-white hover:bg-slate-50 border border-slate-300 text-slate-700 text-xs font-semibold rounded-xl shadow-xs transition flex items-center gap-2">
                <svg class="w-4 h-4 text-slate-500" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M12 8v4l3 3m6-3a9 9 0 11-18 0 9 9 0 0118 0z"/></svg>
                <span>Riwayat Wallpaper Per Device</span>
            </a> -->
            <button @click="uploadModal = true" class="px-4 py-2 bg-blue-600 hover:bg-blue-500 text-white text-xs font-semibold rounded-xl shadow-sm transition flex items-center gap-2">
                <svg class="w-4 h-4" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M12 4v16m8-8H4"/></svg>
                <span>Upload Wallpaper Baru</span>
            </button>
        </div>
    </div>

    <!-- Sub-navigation Tabs -->
    <div class="flex items-center gap-2 border-b border-slate-200">
        <a href="{{ route('wallpapers.index') }}" class="px-4 py-2 text-xs font-bold border-b-2 border-blue-600 text-blue-600 flex items-center gap-2">
            <svg class="w-4 h-4" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M4 16l4.586-4.586a2 2 0 012.828 0L16 16m-2-2l1.586-1.586a2 2 0 012.828 0L20 14m-6-6h.01M6 20h12a2 2 0 002-2V6a2 2 0 00-2-2H6a2 2 0 00-2 2v12a2 2 0 002 2z"/></svg>
            <span>Katalog Wallpaper</span>
        </a>
        <a href="{{ route('wallpapers.history') }}" class="px-4 py-2 text-xs font-semibold text-slate-500 hover:text-slate-800 border-b-2 border-transparent transition flex items-center gap-2">
            <svg class="w-4 h-4" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M9 5H7a2 2 0 00-2 2v12a2 2 0 002 2h10a2 2 0 002-2V7a2 2 0 00-2-2h-2M9 5a2 2 0 002 2h2a2 2 0 002-2M9 5a2 2 0 012-2h2a2 2 0 012 2m-3 7h3m-3 4h3m-6-4h.01M9 16h.01"/></svg>
            <span>Riwayat Penggantian Setiap Device</span>
        </a>
    </div>

    <!-- Policy Banner (PRD Section 2C line 87 & 96) -->
    <!-- <div class="bg-blue-50 border border-blue-200/80 p-4 rounded-2xl flex items-start gap-3 text-xs text-blue-900 shadow-xs">
        <svg class="w-5 h-5 text-blue-600 shrink-0 mt-0.5" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M13 16h-1v-4h-1m1-4h.01M21 12a9 9 0 11-18 0 9 9 0 0118 0z"/></svg>
        <div>
            <p class="font-bold text-blue-950">Kebijakan Wallpaper Fleksibel:</p>
            <p class="mt-0.5 text-blue-800">
                Admin menetapkan wallpaper resmi perusahaan, namun <strong>pengguna laptop tetap diperbolehkan mengganti wallpaper</strong> mereka secara personal. Sistem tidak memaksa wallpaper terkunci dan perubahan oleh pengguna tidak dianggap sebagai status kegagalan.
            </p>
        </div>
    </div> -->

    <!-- Wallpaper Catalog Grid -->
    <div class="grid grid-cols-1 md:grid-cols-3 gap-6">
        @forelse ($wallpapers as $wp)
            <div class="bg-white rounded-2xl border border-slate-200/80 shadow-xs overflow-hidden flex flex-col justify-between hover:shadow-md transition">
                <div>
                    <!-- Image Preview -->
                    <div class="h-44 w-full bg-slate-900 relative overflow-hidden group">
                        <img src="{{ route('wallpapers.preview', $wp->id) }}" alt="{{ $wp->name }}" class="w-full h-full object-cover group-hover:scale-105 transition duration-300">
                        <div class="absolute inset-0 bg-gradient-to-t from-black/60 via-transparent to-transparent"></div>
                        <span class="absolute bottom-2 left-3 text-[11px] font-mono text-white/90 bg-black/40 px-2 py-0.5 rounded backdrop-blur-xs">
                            {{ number_format($wp->file_size / 1024, 1) }} KB · {{ strtoupper(substr($wp->mime_type, 6)) }}
                        </span>
                    </div>

                    <!-- Metadata -->
                    <div class="p-5 space-y-2">
                        <h3 class="font-bold text-slate-900 text-base leading-snug">{{ $wp->name }}</h3>
                        <p class="text-xs text-slate-500 line-clamp-2">{{ $wp->description ?: 'Tanpa deskripsi tambahan.' }}</p>
                        
                        <div class="pt-2 text-[10px] text-slate-400 font-mono truncate" title="SHA256: {{ $wp->sha256 }}">
                            SHA256: {{ substr($wp->sha256, 0, 16) }}...
                        </div>
                    </div>
                </div>

                <!-- Footer & Actions (Terapkan, Edit, Hapus) -->
                <div class="p-5 pt-0 border-t border-slate-100 flex items-center justify-between mt-4">
                    <span class="text-[11px] text-slate-400">{{ $wp->created_at->format('d M Y') }}</span>
                    <div class="flex items-center gap-1.5">
                        <button @click="selectedWallpaperId = {{ $wp->id }}; selectedWallpaperName = '{{ addslashes($wp->name) }}'; deployModal = true"
                                class="px-2.5 py-1.5 bg-blue-600 hover:bg-blue-500 text-white rounded-lg text-xs font-semibold shadow-xs transition flex items-center gap-1">
                            <svg class="w-3.5 h-3.5" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M8 7H5a2 2 0 00-2 2v9a2 2 0 002 2h14a2 2 0 002-2V9a2 2 0 00-2-2h-3m-1 4l-3 3m0 0l-3-3m3 3V4"/></svg>
                            <span>Terapkan</span>
                        </button>

                        <button @click="editId = {{ $wp->id }}; editName = '{{ addslashes($wp->name) }}'; editDescription = '{{ addslashes($wp->description ?? '') }}'; editModal = true"
                                class="p-1.5 bg-slate-100 hover:bg-slate-200 text-slate-700 rounded-lg text-xs font-semibold transition" title="Edit Wallpaper">
                            <svg class="w-3.5 h-3.5" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M11 5H6a2 2 0 00-2 2v11a2 2 0 002 2h11a2 2 0 002-2v-5m-1.414-9.414a2 2 0 112.828 2.828L11.828 15H9v-2.828l8.586-8.586z"/></svg>
                        </button>

                        <form action="{{ route('wallpapers.destroy', $wp->id) }}" method="POST" onsubmit="return confirm('Apakah Anda yakin ingin menghapus wallpaper \'{{ addslashes($wp->name) }}\'?');" class="inline">
                            @csrf
                            @method('DELETE')
                            <button type="submit" class="p-1.5 bg-rose-50 hover:bg-rose-100 text-rose-600 border border-rose-200 rounded-lg text-xs font-semibold transition" title="Hapus Wallpaper">
                                <svg class="w-3.5 h-3.5" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M19 7l-.867 12.142A2 2 0 0116.138 21H7.862a2 2 0 01-1.995-1.858L5 7m5 4v6m4-6v6m1-10V4a1 1 0 00-1-1h-4a1 1 0 00-1 1v3M4 7h16"/></svg>
                            </button>
                        </form>
                    </div>
                </div>
            </div>
        @empty
            <div class="col-span-3 text-center py-16 bg-white rounded-2xl border border-dashed border-slate-300">
                <p class="text-slate-400 text-sm">Belum ada wallpaper yang diunggah ke katalog.</p>
                <button @click="uploadModal = true" class="mt-3 px-4 py-2 bg-blue-600 text-white text-xs font-semibold rounded-xl">
                    Upload Wallpaper Pertama
                </button>
            </div>
        @endforelse
    </div>

    <!-- Upload Wallpaper Modal -->
    <div x-show="uploadModal" x-cloak class="fixed inset-0 z-50 flex items-center justify-center p-4 bg-slate-900/60 backdrop-blur-xs">
        <div @click.away="uploadModal = false" class="bg-white rounded-2xl border border-slate-200 shadow-2xl max-w-lg w-full p-6 space-y-4">
            <div class="flex items-center justify-between pb-3 border-b border-slate-100">
                <h3 class="font-bold text-slate-900 text-base">Upload Wallpaper Baru</h3>
                <button @click="uploadModal = false" class="text-slate-400 hover:text-slate-600">&times;</button>
            </div>

            <form action="{{ route('wallpapers.store') }}" method="POST" enctype="multipart/form-data" class="space-y-4">
                @csrf
                <div>
                    <label class="block text-xs font-semibold text-slate-700 uppercase mb-1">Nama Wallpaper</label>
                    <input type="text" name="name" required placeholder="Contoh: Wallpaper HUT Kantor 2026"
                           class="w-full px-3 py-2 rounded-xl bg-slate-50 border border-slate-300 text-xs focus:bg-white focus:outline-none focus:ring-2 focus:ring-blue-500">
                </div>

                <div>
                    <label class="block text-xs font-semibold text-slate-700 uppercase mb-1">Deskripsi Singkat</label>
                    <textarea name="description" rows="2" placeholder="Catatan atau tujuan wallpaper..."
                              class="w-full px-3 py-2 rounded-xl bg-slate-50 border border-slate-300 text-xs focus:bg-white focus:outline-none focus:ring-2 focus:ring-blue-500"></textarea>
                </div>

                <div>
                    <label class="block text-xs font-semibold text-slate-700 uppercase mb-1">File Gambar (JPG, JPEG, PNG)</label>
                    <input type="file" name="image" accept="image/png,image/jpeg,image/jpg" required
                           class="w-full text-xs text-slate-500 file:mr-4 file:py-2 file:px-4 file:rounded-xl file:border-0 file:text-xs file:font-semibold file:bg-blue-50 file:text-blue-700 hover:file:bg-blue-100">
                    <p class="text-[11px] text-slate-400 mt-1">Disarankan resolusi 1920x1080 atau 2560x1440. Maks 10MB.</p>
                </div>

                <div class="pt-4 flex justify-end gap-3 border-t border-slate-100">
                    <button type="button" @click="uploadModal = false" class="px-4 py-2 bg-slate-100 text-slate-700 rounded-xl text-xs font-semibold">Batal</button>
                    <button type="submit" class="px-4 py-2 bg-blue-600 hover:bg-blue-500 text-white rounded-xl text-xs font-semibold">Upload & Simpan</button>
                </div>
            </form>
        </div>
    </div>

    <!-- Deploy Wallpaper Modal -->
    <div x-show="deployModal" x-cloak class="fixed inset-0 z-50 flex items-center justify-center p-4 bg-slate-900/60 backdrop-blur-xs" x-data="{ targetType: 'all', applyTo: 'desktop', deviceSearch: '' }">
        <div @click.away="deployModal = false" class="bg-white rounded-2xl border border-slate-200 shadow-2xl max-w-xl w-full p-6 space-y-4">
            <div class="flex items-center justify-between pb-3 border-b border-slate-100">
                <div>
                    <h3 class="font-bold text-slate-900 text-base">Terapkan Wallpaper ke Laptop</h3>
                    <p class="text-xs text-slate-500" x-text="selectedWallpaperName"></p>
                </div>
                <button @click="deployModal = false" class="text-slate-400 hover:text-slate-600 text-lg">&times;</button>
            </div>

            <form action="{{ route('wallpapers.deploy') }}" method="POST" class="space-y-4">
                @csrf
                <input type="hidden" name="wallpaper_id" :value="selectedWallpaperId">

                <div>
                    <label class="block text-xs font-semibold text-slate-700 uppercase mb-2">Terapkan Gambar Ke</label>
                    <div class="grid grid-cols-3 gap-2">
                        <label class="p-2.5 rounded-xl border cursor-pointer transition text-xs flex flex-col items-center justify-center text-center gap-1"
                               :class="applyTo === 'desktop' ? 'border-blue-500 bg-blue-50 text-blue-900 font-bold' : 'border-slate-200 bg-slate-50 text-slate-700'">
                            <input type="radio" name="apply_to" value="desktop" x-model="applyTo" class="hidden">
                            <span class="flex items-center gap-1.5 font-semibold">
                                <svg class="w-3.5 h-3.5 text-blue-600" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M9.75 17L9 20l-1 1h8l-1-1-.75-3M3 13h18M5 17h14a2 2 0 002-2V5a2 2 0 00-2-2H5a2 2 0 00-2 2v10a2 2 0 002 2z"/></svg>
                                Desktop Saja
                            </span>
                            <span class="text-[10px] text-slate-500 font-normal">Latar belakang utama</span>
                        </label>
                        <label class="p-2.5 rounded-xl border cursor-pointer transition text-xs flex flex-col items-center justify-center text-center gap-1"
                               :class="applyTo === 'lockscreen' ? 'border-blue-500 bg-blue-50 text-blue-900 font-bold' : 'border-slate-200 bg-slate-50 text-slate-700'">
                            <input type="radio" name="apply_to" value="lockscreen" x-model="applyTo" class="hidden">
                            <span class="flex items-center gap-1.5 font-semibold">
                                <svg class="w-3.5 h-3.5 text-blue-600" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M12 15v2m-6 4h12a2 2 0 002-2v-6a2 2 0 00-2-2H6a2 2 0 00-2 2v6a2 2 0 002 2zm10-10V7a4 4 0 00-8 0v4h8z"/></svg>
                                Lock Screen Saja
                            </span>
                            <span class="text-[10px] text-slate-500 font-normal">Layar kunci / logon</span>
                        </label>
                        <label class="p-2.5 rounded-xl border cursor-pointer transition text-xs flex flex-col items-center justify-center text-center gap-1"
                               :class="applyTo === 'both' ? 'border-blue-500 bg-blue-50 text-blue-900 font-bold' : 'border-slate-200 bg-slate-50 text-slate-700'">
                            <input type="radio" name="apply_to" value="both" x-model="applyTo" class="hidden">
                            <span class="flex items-center gap-1.5 font-semibold">
                                <svg class="w-3.5 h-3.5 text-blue-600" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M4 5a1 1 0 011-1h14a1 1 0 011 1v2a1 1 0 01-1 1H5a1 1 0 01-1-1V5zM4 13a1 1 0 011-1h6a1 1 0 011 1v6a1 1 0 01-1 1H5a1 1 0 01-1-1v-6zM16 13a1 1 0 011-1h2a1 1 0 011 1v6a1 1 0 01-1 1h-2a1 1 0 01-1-1v-6z"/></svg>
                                Keduanya
                            </span>
                            <span class="text-[10px] text-slate-500 font-normal">Desktop & Lock Screen</span>
                        </label>
                    </div>
                </div>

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
                        <span>Wallpaper ini akan diterapkan ke seluruh laptop yang terdeteksi berada di ruangan yang dipilih.</span>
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

                <div class="p-3 bg-amber-50 border border-amber-200 rounded-xl text-[11px] text-amber-800">
                    Pekerjaan akan dimasukkan ke antrean LMC dan langsung diproses secara otomatis ke laptop yang dipilih.
                </div>

                <div class="pt-3 flex justify-end gap-3 border-t border-slate-100">
                    <button type="button" @click="deployModal = false" class="px-4 py-2 bg-slate-100 text-slate-700 rounded-xl text-xs font-semibold">Batal</button>
                    <button type="submit" class="px-5 py-2 bg-blue-600 hover:bg-blue-500 text-white rounded-xl text-xs font-semibold shadow-xs">Mulai Deployment</button>
                </div>
            </form>
        </div>
    </div>

    <!-- Edit Wallpaper Modal -->
    <div x-show="editModal" x-cloak class="fixed inset-0 z-50 flex items-center justify-center p-4 bg-slate-900/60 backdrop-blur-xs">
        <div @click.away="editModal = false" class="bg-white rounded-2xl border border-slate-200 shadow-2xl max-w-lg w-full p-6 space-y-4">
            <div class="flex items-center justify-between pb-3 border-b border-slate-100">
                <h3 class="font-bold text-slate-900 text-base">Edit Wallpaper</h3>
                <button @click="editModal = false" class="text-slate-400 hover:text-slate-600">&times;</button>
            </div>

            <form :action="'{{ url('/wallpapers') }}/' + editId" method="POST" enctype="multipart/form-data" class="space-y-4">
                @csrf
                @method('PUT')

                <div>
                    <label class="block text-xs font-semibold text-slate-700 uppercase mb-1">Nama Wallpaper</label>
                    <input type="text" name="name" x-model="editName" required
                           class="w-full px-3 py-2 rounded-xl bg-slate-50 border border-slate-300 text-xs focus:bg-white focus:outline-none focus:ring-2 focus:ring-blue-500">
                </div>

                <div>
                    <label class="block text-xs font-semibold text-slate-700 uppercase mb-1">Deskripsi Singkat</label>
                    <textarea name="description" x-model="editDescription" rows="2"
                              class="w-full px-3 py-2 rounded-xl bg-slate-50 border border-slate-300 text-xs focus:bg-white focus:outline-none focus:ring-2 focus:ring-blue-500"></textarea>
                </div>

                <div>
                    <label class="block text-xs font-semibold text-slate-700 uppercase mb-1">Ganti File Gambar (Opsional)</label>
                    <input type="file" name="image" accept="image/png,image/jpeg,image/jpg"
                           class="w-full text-xs text-slate-500 file:mr-4 file:py-2 file:px-4 file:rounded-xl file:border-0 file:text-xs file:font-semibold file:bg-blue-50 file:text-blue-700 hover:file:bg-blue-100">
                    <p class="text-[11px] text-slate-400 mt-1">Kosongkan jika hanya ingin mengubah nama atau catatan.</p>
                </div>

                <div class="pt-4 flex justify-end gap-3 border-t border-slate-100">
                    <button type="button" @click="editModal = false" class="px-4 py-2 bg-slate-100 text-slate-700 rounded-xl text-xs font-semibold">Batal</button>
                    <button type="submit" class="px-5 py-2 bg-blue-600 hover:bg-blue-500 text-white rounded-xl text-xs font-semibold shadow-xs">Simpan Perubahan</button>
                </div>
            </form>
        </div>
    </div>

</div>
@endsection

