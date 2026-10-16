<script setup>
import { ref } from 'vue';
import { Head, Link, router } from '@inertiajs/vue3';
import AuthenticatedLayout from '@/Layouts/AuthenticatedLayout.vue';
import Pagination from '@/Components/Pagination.vue';

const props = defineProps({
    devices: {
        type: Object,
        required: true,
    },
    groups: {
        type: Array,
        default: () => [],
    },
    availableRooms: {
        type: Array,
        default: () => [],
    },
    filters: {
        type: Object,
        default: () => ({}),
    },
});

const filterForm = ref({
    search: props.filters.search || '',
    ip: props.filters.ip || '',
    mac: props.filters.mac || '',
    room: props.filters.room || '',
    status: props.filters.status || '',
    group_id: props.filters.group_id || '',
    sort: props.filters.sort || 'hostname',
});

const applyFilters = () => {
    router.get('/devices', filterForm.value, {
        preserveState: true,
        preserveScroll: true,
    });
};

const filterByRoom = (roomNumber) => {
    filterForm.value.room = roomNumber;
    applyFilters();
};

const resetFilters = () => {
    filterForm.value = {
        search: '',
        ip: '',
        mac: '',
        room: '',
        status: '',
        group_id: '',
        sort: 'hostname',
    };
    router.get('/devices');
};

const hasActiveFilters = () => {
    return Object.values(props.filters).some((val) => val !== undefined && val !== null && val !== '');
};

const syncNow = () => {
    router.post('/dashboard/sync');
};

const formatTimeAgo = (dateStr) => {
    if (!dateStr) return '—';
    const date = new Date(dateStr);
    const now = new Date();
    const diffSeconds = Math.floor((now - date) / 1000);
    if (diffSeconds < 60) return `${diffSeconds} dtk lalu`;
    const diffMinutes = Math.floor(diffSeconds / 60);
    if (diffMinutes < 60) return `${diffMinutes} mnt lalu`;
    const diffHours = Math.floor(diffMinutes / 60);
    if (diffHours < 24) return `${diffHours} jam lalu`;
    const diffDays = Math.floor(diffHours / 24);
    return `${diffDays} hari lalu`;
};
</script>

<template>
    <AuthenticatedLayout title="Device Inventory">
        <Head title="Device Inventory - Laptop Management Center" />

        <div class="space-y-6 max-w-7xl mx-auto">
            <!-- Header Actions -->
            <div class="flex flex-col sm:flex-row sm:items-center justify-between gap-4">
                <div>
                    <h1 class="text-xl font-bold text-slate-900 tracking-tight">Device Inventory</h1>
                    <p class="text-xs text-slate-500 mt-0.5">
                        Kelola {{ devices.total?.toLocaleString() || 0 }} laptop Windows yang terdaftar melalui MeshCentral
                    </p>
                </div>
                <div class="flex items-center gap-3">
                    <a
                        href="/reports/export-devices"
                        class="px-3.5 py-2 bg-white hover:bg-slate-50 border border-slate-300 text-slate-700 text-xs font-semibold rounded-xl shadow-2xs transition inline-flex items-center gap-2"
                    >
                        <svg class="w-4 h-4 text-slate-500" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                            <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M12 10v6m0 0l-3-3m3 3l3-3m2 8H7a2 2 0 01-2-2V5a2 2 0 012-2h5.586a1 1 0 01.707.293l5.414 5.414a1 1 0 01.293.707V19a2 2 0 01-2 2z" />
                        </svg>
                        <span>Export CSV</span>
                    </a>
                    <button
                        @click="syncNow"
                        type="button"
                        class="px-4 py-2 bg-blue-600 hover:bg-blue-700 text-white text-xs font-semibold rounded-xl shadow-xs transition inline-flex items-center gap-2"
                    >
                        <svg class="w-4 h-4" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                            <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M4 4v5h.582m15.356 2A8.001 8.001 0 004.582 9m0 0H9m11 11v-5h-.581m0 0a8.003 8.003 0 01-15.357-2m15.357 2H15" />
                        </svg>
                        <span>Sinkronisasi Sekarang</span>
                    </button>
                </div>
            </div>

            <!-- Filter & Search Bar -->
            <div class="bg-white p-4.5 rounded-2xl border border-slate-200/90 shadow-2xs space-y-3">
                <form @submit.prevent="applyFilters" class="space-y-3">
                    <div class="grid grid-cols-1 md:grid-cols-12 gap-3">
                        <!-- Search Hostname / User / Mesh ID -->
                        <div class="md:col-span-4 relative">
                            <div class="absolute inset-y-0 left-0 pl-3.5 flex items-center pointer-events-none text-slate-400">
                                <svg class="w-4 h-4" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                                    <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M21 21l-6-6m2-5a7 7 0 11-14 0 7 7 0 0114 0z" />
                                </svg>
                            </div>
                            <input
                                v-model="filterForm.search"
                                type="text"
                                placeholder="Cari Hostname, User, Mesh ID..."
                                class="w-full pl-10 pr-3 py-2 rounded-xl bg-slate-50 border border-slate-300 text-xs focus:bg-white focus:outline-none focus:ring-2 focus:ring-blue-500"
                            />
                        </div>

                        <!-- Specific IP Filter -->
                        <div class="md:col-span-4 relative">
                            <div class="absolute inset-y-0 left-0 pl-3 flex items-center pointer-events-none text-slate-400 font-mono text-[11px]">
                                IP:
                            </div>
                            <input
                                v-model="filterForm.ip"
                                type="text"
                                placeholder="Contoh: 192.168.2.18 atau 192.168.13"
                                class="w-full pl-9 pr-3 py-2 rounded-xl bg-slate-50 border border-slate-300 text-xs font-mono focus:bg-white focus:outline-none focus:ring-2 focus:ring-blue-500"
                            />
                        </div>

                        <!-- Specific MAC Filter -->
                        <div class="md:col-span-4 relative">
                            <div class="absolute inset-y-0 left-0 pl-3 flex items-center pointer-events-none text-slate-400 font-mono text-[11px]">
                                MAC:
                            </div>
                            <input
                                v-model="filterForm.mac"
                                type="text"
                                placeholder="Contoh: 00:50:56:..."
                                class="w-full pl-12 pr-3 py-2 rounded-xl bg-slate-50 border border-slate-300 text-xs font-mono focus:bg-white focus:outline-none focus:ring-2 focus:ring-blue-500"
                            />
                        </div>
                    </div>

                    <div class="grid grid-cols-1 sm:grid-cols-2 md:grid-cols-5 gap-3 pt-2.5 border-t border-slate-100">
                        <!-- Room Dropdown -->
                        <div>
                            <select
                                v-model="filterForm.room"
                                class="w-full py-2 px-3 rounded-xl bg-slate-50 border border-slate-300 text-xs focus:bg-white focus:outline-none focus:ring-2 focus:ring-blue-500"
                            >
                                <option value="">Semua Ruangan</option>
                                <option v-for="r in availableRooms" :key="r.number" :value="r.number">
                                    Ruangan {{ r.number }} ({{ r.count }} laptop)
                                </option>
                                <option value="other">Ruangan Lain / Non-DHCP</option>
                            </select>
                        </div>

                        <!-- Status Filter -->
                        <div>
                            <select
                                v-model="filterForm.status"
                                class="w-full py-2 px-3 rounded-xl bg-slate-50 border border-slate-300 text-xs focus:bg-white focus:outline-none focus:ring-2 focus:ring-blue-500"
                            >
                                <option value="">Semua Status Koneksi</option>
                                <option value="online">Hanya Online</option>
                                <option value="offline">Hanya Offline</option>
                            </select>
                        </div>

                        <!-- Group Filter -->
                        <div>
                            <select
                                v-model="filterForm.group_id"
                                class="w-full py-2 px-3 rounded-xl bg-slate-50 border border-slate-300 text-xs focus:bg-white focus:outline-none focus:ring-2 focus:ring-blue-500"
                            >
                                <option value="">Semua Grup Divisi</option>
                                <option v-for="grp in groups" :key="grp.id" :value="grp.id">
                                    {{ grp.name }}
                                </option>
                            </select>
                        </div>

                        <!-- Sort Filter -->
                        <div>
                            <select
                                v-model="filterForm.sort"
                                class="w-full py-2 px-3 rounded-xl bg-slate-50 border border-slate-300 text-xs focus:bg-white focus:outline-none focus:ring-2 focus:ring-blue-500"
                            >
                                <option value="hostname">Urut: Hostname (A-Z)</option>
                                <option value="ip">Urut: IP Address (Numerik)</option>
                                <option value="last_seen">Urut: Terakhir Aktif</option>
                            </select>
                        </div>

                        <!-- Action Buttons -->
                        <div class="flex gap-2">
                            <button
                                type="submit"
                                class="w-full py-2 bg-slate-900 hover:bg-slate-800 text-white text-xs font-semibold rounded-xl transition flex items-center justify-center gap-1.5 shadow-2xs"
                            >
                                <svg class="w-3.5 h-3.5" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                                    <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M3 4a1 1 0 011-1h16a1 1 0 011 1v2.586a1 1 0 01-.293.707l-6.414 6.414a1 1 0 00-.293.707V17l-4 4v-6.586a1 1 0 00-.293-.707L3.293 7.293A1 1 0 013 6.586V4z" />
                                </svg>
                                <span>Terapkan</span>
                            </button>
                            <button
                                v-if="hasActiveFilters()"
                                @click="resetFilters"
                                type="button"
                                class="px-3 py-2 bg-slate-100 hover:bg-slate-200 text-slate-700 text-xs font-semibold rounded-xl transition flex items-center justify-center"
                                title="Reset Semua Filter"
                            >
                                Reset
                            </button>
                        </div>
                    </div>
                </form>
            </div>

            <!-- Devices Table -->
            <div class="bg-white rounded-2xl border border-slate-200/90 shadow-2xs overflow-hidden">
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
                            <tr
                                v-for="dev in devices.data"
                                :key="dev.id"
                                class="hover:bg-slate-50/70 transition"
                            >
                                <!-- Hostname -->
                                <td class="py-3.5 px-6">
                                    <Link :href="`/devices/${dev.id}`" class="font-bold text-slate-900 hover:text-blue-600 block">
                                        {{ dev.hostname }}
                                    </Link>
                                    <div class="text-[11px] text-slate-400 font-mono mt-0.5">{{ dev.mesh_device_id }}</div>
                                </td>

                                <!-- Groups -->
                                <td class="py-3.5 px-6">
                                    <div v-if="dev.groups && dev.groups.length > 0" class="flex flex-wrap gap-1">
                                        <span
                                            v-for="grp in dev.groups"
                                            :key="grp.id"
                                            class="inline-block px-2 py-0.5 rounded text-[11px] font-medium bg-slate-100 text-slate-700 border border-slate-200"
                                        >
                                            {{ grp.name }}
                                        </span>
                                    </div>
                                    <span v-else class="text-slate-400 italic">Tanpa Grup</span>
                                </td>

                                <!-- IP & MAC -->
                                <td class="py-3.5 px-6">
                                    <div class="flex items-center gap-1.5 flex-wrap">
                                        <span class="text-slate-900 font-mono font-semibold">{{ dev.ip_address || '—' }}</span>
                                        <button
                                            v-if="dev.room_number"
                                            @click="filterByRoom(dev.room_number)"
                                            type="button"
                                            class="inline-flex items-center px-1.5 py-0.5 rounded text-[10px] font-bold bg-blue-50 hover:bg-blue-100 text-blue-700 border border-blue-200 transition shadow-2xs"
                                            :title="`Klik untuk filter Ruangan ${dev.room_number}`"
                                        >
                                            R. {{ dev.room_number }}
                                        </button>
                                    </div>
                                    <div class="text-[10px] text-slate-400 font-mono mt-0.5">{{ dev.mac_address || '—' }}</div>
                                </td>

                                <!-- OS -->
                                <td class="py-3.5 px-6 text-slate-600">
                                    {{ dev.os_version || dev.os_name || 'Windows' }}
                                </td>

                                <!-- Connection Status -->
                                <td class="py-3.5 px-6 whitespace-nowrap">
                                    <span
                                        v-if="dev.connection_status === 'online'"
                                        class="inline-flex items-center gap-1.5 px-2 py-0.5 rounded-full text-[11px] font-semibold bg-emerald-100 text-emerald-800"
                                    >
                                        <span class="w-1.5 h-1.5 rounded-full bg-emerald-500"></span>
                                        Online
                                    </span>
                                    <span
                                        v-else
                                        class="inline-flex items-center gap-1.5 px-2 py-0.5 rounded-full text-[11px] font-semibold bg-slate-100 text-slate-600"
                                    >
                                        <span class="w-1.5 h-1.5 rounded-full bg-slate-400"></span>
                                        Offline
                                    </span>
                                    <div class="text-[10px] text-slate-400 mt-0.5">
                                        {{ formatTimeAgo(dev.last_seen_at) }}
                                    </div>
                                </td>

                                <!-- Wallpaper State -->
                                <td class="py-3.5 px-6 whitespace-nowrap">
                                    <template v-if="dev.wallpaper_state">
                                        <span
                                            v-if="dev.wallpaper_state.sync_status === 'in_sync'"
                                            class="px-2 py-0.5 rounded text-[11px] font-medium bg-emerald-50 text-emerald-700 border border-emerald-200"
                                        >
                                            In Sync
                                        </span>
                                        <span
                                            v-else-if="dev.wallpaper_state.sync_status === 'overridden_by_user'"
                                            class="px-2 py-0.5 rounded text-[11px] font-medium bg-purple-50 text-purple-700 border border-purple-200"
                                            title="User mengubah wallpaper secara personal (diizinkan)"
                                        >
                                            Diubah User
                                        </span>
                                        <span
                                            v-else
                                            class="px-2 py-0.5 rounded text-[11px] font-medium bg-amber-50 text-amber-700 border border-amber-200"
                                        >
                                            Pending Sync
                                        </span>
                                    </template>
                                    <span v-else class="text-slate-400">—</span>
                                </td>

                                <!-- Power State -->
                                <td class="py-3.5 px-6 whitespace-nowrap">
                                    <template v-if="dev.power_state">
                                        <span
                                            v-if="dev.power_state.sync_status === 'in_sync'"
                                            class="px-2 py-0.5 rounded text-[11px] font-medium bg-emerald-50 text-emerald-700 border border-emerald-200"
                                        >
                                            Terapkan
                                        </span>
                                        <span
                                            v-else-if="dev.power_state.sync_status === 'overridden_by_policy'"
                                            class="px-2 py-0.5 rounded text-[11px] font-medium bg-rose-50 text-rose-700 border border-rose-200"
                                            title="Group Policy menimpa setting power"
                                        >
                                            GPO Override
                                        </span>
                                        <span
                                            v-else
                                            class="px-2 py-0.5 rounded text-[11px] font-medium bg-amber-50 text-amber-700 border border-amber-200"
                                        >
                                            Pending
                                        </span>
                                    </template>
                                    <span v-else class="text-slate-400">—</span>
                                </td>

                                <!-- Action -->
                                <td class="py-3.5 px-6 text-right whitespace-nowrap">
                                    <Link
                                        :href="`/devices/${dev.id}`"
                                        class="px-2.5 py-1.5 bg-slate-100 hover:bg-blue-600 hover:text-white rounded-lg text-slate-700 font-semibold transition text-xs inline-block"
                                    >
                                        Inspeksi &rarr;
                                    </Link>
                                </td>
                            </tr>

                            <!-- Empty Row -->
                            <tr v-if="!devices.data || devices.data.length === 0">
                                <td colspan="8" class="text-center py-12 text-slate-400">
                                    Tidak ada laptop yang cocok dengan filter pencarian.
                                </td>
                            </tr>
                        </tbody>
                    </table>
                </div>

                <!-- Pagination Component -->
                <div class="p-4 border-t border-slate-100 flex items-center justify-between">
                    <div class="text-xs text-slate-500">
                        Menampilkan <span class="font-semibold">{{ devices.from || 0 }}</span> sampai
                        <span class="font-semibold">{{ devices.to || 0 }}</span> dari
                        <span class="font-semibold">{{ devices.total || 0 }}</span> laptop
                    </div>
                    <Pagination :links="devices.links" />
                </div>
            </div>
        </div>
    </AuthenticatedLayout>
</template>

