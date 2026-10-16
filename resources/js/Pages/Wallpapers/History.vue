<script setup>
import { ref, computed } from 'vue';
import { Head, Link, router, useForm } from '@inertiajs/vue3';
import AuthenticatedLayout from '@/Layouts/AuthenticatedLayout.vue';
import Pagination from '@/Components/Pagination.vue';

const props = defineProps({
    devices: {
        type: Object,
        required: true,
    },
    wallpapers: {
        type: Array,
        default: () => [],
    },
    groups: {
        type: Array,
        default: () => [],
    },
    filters: {
        type: Object,
        default: () => ({}),
    },
});

// Modals
const showHistoryModal = ref(false);
const showQuickDeployModal = ref(false);

const selectedDevice = ref(null);
const selectedHistoryItems = ref([]);

// Filter State
const filterForm = ref({
    search: props.filters.search || '',
    wallpaper_id: props.filters.wallpaper_id || '',
    group_id: props.filters.group_id || '',
});

const applyFilters = () => {
    router.get('/wallpapers/history', filterForm.value, {
        preserveState: true,
        preserveScroll: true,
    });
};

const resetFilters = () => {
    filterForm.value = {
        search: '',
        wallpaper_id: '',
        group_id: '',
    };
    router.get('/wallpapers/history');
};

const hasActiveFilters = () => {
    return Object.values(props.filters).some((val) => val !== undefined && val !== null && val !== '');
};

// Quick Deploy Form
const quickDeployForm = useForm({
    wallpaper_id: null,
    apply_to: 'desktop',
    target_type: 'devices',
    target_device_ids: [],
});

const openHistoryModal = (device) => {
    selectedDevice.value = device;
    const items = device.deployment_items || [];
    selectedHistoryItems.value = items.map((it) => {
        const applyTo = it.deployment?.payload?.apply_to || 'desktop';
        const targetText =
            applyTo === 'lockscreen' ? 'Lock Screen' : applyTo === 'both' ? 'Desktop & Lock' : 'Desktop';
        return {
            id: it.id,
            title: it.deployment?.title || `Deployment #${it.deployment_id}`,
            wallpaper_name: it.deployment?.wallpaper?.name || `Wallpaper #${it.deployment?.wallpaper_id}`,
            wallpaper_id: it.deployment?.wallpaper_id,
            apply_to: targetText,
            status: it.status,
            finished_at: it.finished_at ? formatDate(it.finished_at) : it.created_at ? formatDate(it.created_at) : '—',
            creator: it.deployment?.creator?.name || 'Admin',
            error: it.last_error_message,
        };
    });
    showHistoryModal.value = true;
};

const openQuickDeploy = (device) => {
    selectedDevice.value = device;
    quickDeployForm.reset();
    quickDeployForm.wallpaper_id = props.wallpapers.length > 0 ? props.wallpapers[0].id : null;
    quickDeployForm.apply_to = 'desktop';
    quickDeployForm.target_type = 'devices';
    quickDeployForm.target_device_ids = [device.id];
    showQuickDeployModal.value = true;
};

const submitQuickDeploy = () => {
    quickDeployForm.post('/wallpapers/deploy', {
        onSuccess: () => {
            showQuickDeployModal.value = false;
        },
    });
};

const getActiveWallpaper = (device) => {
    const items = device.deployment_items || [];
    const latestSuccess = items.find((it) => it.status === 'succeeded');
    return latestSuccess?.deployment?.wallpaper;
};

const getActiveWallpaperName = (device) => {
    const active = getActiveWallpaper(device);
    if (active) return active.name;
    const state = device.wallpaper_state;
    return state?.desired_config?.name || state?.reported_config?.current_wallpaper || null;
};

const getLastAppliedAt = (device) => {
    const items = device.deployment_items || [];
    const latestSuccess = items.find((it) => it.status === 'succeeded');
    return latestSuccess?.finished_at || device.wallpaper_state?.last_verified_at || null;
};

const formatDate = (dateStr) => {
    if (!dateStr) return '—';
    const d = new Date(dateStr);
    return d.toLocaleString('id-ID', {
        day: '2-digit',
        month: 'short',
        year: 'numeric',
        hour: '2-digit',
        minute: '2-digit',
    });
};

const formatTimeAgo = (dateStr) => {
    if (!dateStr) return '';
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
    <AuthenticatedLayout title="Riwayat Wallpaper Per Device">
        <Head title="Riwayat Wallpaper Per Device - Laptop Management Center" />

        <div class="space-y-6 max-w-7xl mx-auto">
            <!-- Header Actions -->
            <div class="flex flex-col sm:flex-row sm:items-center justify-between gap-4">
                <div>
                    <h1 class="text-xl font-bold text-slate-900 tracking-tight">Riwayat Wallpaper Per Device</h1>
                    <p class="text-xs text-slate-500 mt-0.5">Pantau wallpaper yang sedang aktif, status sinkronisasi, dan riwayat pergantian pada setiap laptop</p>
                </div>
                <div class="flex items-center gap-3">
                    <Link
                        href="/wallpapers"
                        class="px-4 py-2 bg-blue-600 hover:bg-blue-700 text-white text-xs font-semibold rounded-xl shadow-xs transition inline-flex items-center gap-2"
                    >
                        <svg class="w-4 h-4" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                            <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M4 16l4.586-4.586a2 2 0 012.828 0L16 16m-2-2l1.586-1.586a2 2 0 012.828 0L20 14m-6-6h.01M6 20h12a2 2 0 002-2V6a2 2 0 00-2-2H6a2 2 0 00-2 2v12a2 2 0 002 2z" />
                        </svg>
                        <span>Katalog Wallpaper</span>
                    </Link>
                </div>
            </div>

            <!-- Sub-navigation Tabs -->
            <div class="flex items-center gap-2 border-b border-slate-200">
                <Link
                    href="/wallpapers"
                    class="px-4 py-2.5 text-xs font-semibold text-slate-500 hover:text-slate-800 border-b-2 border-transparent transition flex items-center gap-2"
                >
                    <svg class="w-4 h-4" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M4 16l4.586-4.586a2 2 0 012.828 0L16 16m-2-2l1.586-1.586a2 2 0 012.828 0L20 14m-6-6h.01M6 20h12a2 2 0 002-2V6a2 2 0 00-2-2H6a2 2 0 00-2 2v12a2 2 0 002 2z" />
                    </svg>
                    <span>Katalog Wallpaper</span>
                </Link>
                <Link
                    href="/wallpapers/history"
                    class="px-4 py-2.5 text-xs font-bold border-b-2 border-blue-600 text-blue-600 flex items-center gap-2 transition"
                >
                    <svg class="w-4 h-4" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M9 5H7a2 2 0 00-2 2v12a2 2 0 002 2h10a2 2 0 002-2V7a2 2 0 00-2-2h-2M9 5a2 2 0 002 2h2a2 2 0 002-2M9 5a2 2 0 012-2h2a2 2 0 012 2m-3 7h3m-3 4h3m-6-4h.01M9 16h.01" />
                    </svg>
                    <span>Riwayat Penggantian Setiap Device</span>
                </Link>
            </div>

            <!-- Filter Bar -->
            <div class="bg-white p-4.5 rounded-2xl border border-slate-200/90 shadow-2xs">
                <form @submit.prevent="applyFilters" class="grid grid-cols-1 md:grid-cols-4 gap-3">
                    <div>
                        <label class="block text-[11px] font-bold text-slate-500 uppercase mb-1">Cari Laptop / Hostname</label>
                        <input
                            v-model="filterForm.search"
                            type="text"
                            placeholder="Contoh: LAP-0002..."
                            class="w-full px-3 py-2 rounded-xl bg-slate-50 border border-slate-300 text-xs focus:bg-white focus:outline-none focus:ring-1 focus:ring-blue-500"
                        />
                    </div>

                    <div>
                        <label class="block text-[11px] font-bold text-slate-500 uppercase mb-1">Filter Wallpaper</label>
                        <select
                            v-model="filterForm.wallpaper_id"
                            class="w-full px-3 py-2 rounded-xl bg-slate-50 border border-slate-300 text-xs focus:bg-white focus:outline-none focus:ring-1 focus:ring-blue-500"
                        >
                            <option value="">Semua Wallpaper</option>
                            <option v-for="wp in wallpapers" :key="wp.id" :value="wp.id">
                                {{ wp.name }}
                            </option>
                        </select>
                    </div>

                    <div>
                        <label class="block text-[11px] font-bold text-slate-500 uppercase mb-1">Grup Divisi</label>
                        <select
                            v-model="filterForm.group_id"
                            class="w-full px-3 py-2 rounded-xl bg-slate-50 border border-slate-300 text-xs focus:bg-white focus:outline-none focus:ring-1 focus:ring-blue-500"
                        >
                            <option value="">Semua Grup</option>
                            <option v-for="grp in groups" :key="grp.id" :value="grp.id">
                                {{ grp.name }}
                            </option>
                        </select>
                    </div>

                    <div class="flex items-end gap-2">
                        <button
                            type="submit"
                            class="flex-1 px-4 py-2 bg-slate-900 hover:bg-slate-800 text-white rounded-xl text-xs font-semibold shadow-2xs transition"
                        >
                            Terapkan Filter
                        </button>
                        <button
                            v-if="hasActiveFilters()"
                            @click="resetFilters"
                            type="button"
                            class="px-3 py-2 bg-slate-100 hover:bg-slate-200 text-slate-600 rounded-xl text-xs font-semibold transition"
                            title="Reset Filter"
                        >
                            Reset
                        </button>
                    </div>
                </form>
            </div>

            <!-- Table of Devices & Active Wallpaper -->
            <div class="bg-white rounded-2xl border border-slate-200/90 shadow-2xs overflow-hidden">
                <div class="p-4 border-b border-slate-100 flex items-center justify-between">
                    <h3 class="font-bold text-slate-900 text-sm">Status Wallpaper Terpasang Pada Laptop</h3>
                    <span class="text-xs text-slate-400">Menampilkan {{ devices.total?.toLocaleString() || 0 }} laptop terdaftar</span>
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
                            <tr
                                v-for="device in devices.data"
                                :key="device.id"
                                class="hover:bg-slate-50/60 transition"
                            >
                                <!-- Laptop / Hostname -->
                                <td class="py-3.5 px-6">
                                    <Link :href="`/devices/${device.id}`" class="font-bold text-slate-900 hover:text-blue-600 block text-sm">
                                        {{ device.hostname }}
                                    </Link>
                                    <div class="text-[11px] font-mono text-slate-400 mt-0.5">
                                        {{ device.ip_address || '—' }}
                                        <template v-if="device.groups && device.groups.length > 0">
                                            · <span class="text-slate-500">{{ device.groups.map(g => g.name).join(', ') }}</span>
                                        </template>
                                    </div>
                                </td>

                                <!-- Connection Status -->
                                <td class="py-3.5 px-6 whitespace-nowrap">
                                    <span
                                        v-if="device.connection_status === 'online'"
                                        class="inline-flex items-center gap-1.5 px-2 py-0.5 rounded-full text-[10px] font-bold bg-emerald-100 text-emerald-800"
                                    >
                                        <span class="w-1.5 h-1.5 rounded-full bg-emerald-500"></span> Online
                                    </span>
                                    <span
                                        v-else
                                        class="inline-flex items-center gap-1.5 px-2 py-0.5 rounded-full text-[10px] font-semibold bg-slate-100 text-slate-600"
                                    >
                                        <span class="w-1.5 h-1.5 rounded-full bg-slate-400"></span> Offline
                                    </span>
                                </td>

                                <!-- Active Wallpaper Thumbnail -->
                                <td class="py-3.5 px-6">
                                    <div v-if="getActiveWallpaper(device)" class="flex items-center gap-3">
                                        <div class="w-14 h-9 rounded-lg bg-slate-900 overflow-hidden shrink-0 border border-slate-200 shadow-2xs">
                                            <img
                                                :src="`/wallpapers/${getActiveWallpaper(device).id}/preview`"
                                                :alt="getActiveWallpaper(device).name"
                                                class="w-full h-full object-cover"
                                            />
                                        </div>
                                        <div class="min-w-0">
                                            <span class="font-bold text-slate-900 block truncate">{{ getActiveWallpaper(device).name }}</span>
                                            <span class="text-[10px] text-slate-400 font-mono block">
                                                SHA256: {{ getActiveWallpaper(device).sha256 ? getActiveWallpaper(device).sha256.substring(0, 10) + '...' : '—' }}
                                            </span>
                                        </div>
                                    </div>
                                    <div v-else-if="getActiveWallpaperName(device)" class="flex items-center gap-2">
                                        <div class="w-8 h-8 rounded-lg bg-blue-50 border border-blue-200 text-blue-700 flex items-center justify-center font-bold text-xs shrink-0">
                                            WP
                                        </div>
                                        <div>
                                            <span class="font-semibold text-slate-800 block">{{ getActiveWallpaperName(device) }}</span>
                                            <span class="text-[10px] text-slate-400">Tercatat di konfigurasi</span>
                                        </div>
                                    </div>
                                    <span v-else class="text-slate-400 italic">Belum ada wallpaper terpasang</span>
                                </td>

                                <!-- Sync Status -->
                                <td class="py-3.5 px-6 whitespace-nowrap">
                                    <span
                                        v-if="device.wallpaper_state"
                                        :class="[
                                            'px-2.5 py-0.5 rounded-full text-[10px] font-bold uppercase',
                                            device.wallpaper_state.sync_status === 'in_sync'
                                                ? 'bg-emerald-100 text-emerald-800'
                                                : device.wallpaper_state.sync_status === 'overridden_by_user'
                                                ? 'bg-purple-100 text-purple-800'
                                                : 'bg-amber-100 text-amber-800'
                                        ]"
                                    >
                                        {{ device.wallpaper_state.sync_status?.replace('_', ' ') }}
                                    </span>
                                    <span
                                        v-else-if="getActiveWallpaper(device)"
                                        class="px-2.5 py-0.5 rounded-full text-[10px] font-bold uppercase bg-emerald-100 text-emerald-800"
                                    >
                                        in sync
                                    </span>
                                    <span v-else class="text-slate-400 text-[11px]">—</span>
                                </td>

                                <!-- Last Applied At -->
                                <td class="py-3.5 px-6 whitespace-nowrap">
                                    <div v-if="getLastAppliedAt(device)">
                                        <span class="font-medium text-slate-700 block">{{ formatDate(getLastAppliedAt(device)) }}</span>
                                        <span class="text-[10px] text-slate-400">{{ formatTimeAgo(getLastAppliedAt(device)) }}</span>
                                    </div>
                                    <span v-else class="text-slate-400">—</span>
                                </td>

                                <!-- History Count -->
                                <td class="py-3.5 px-6 whitespace-nowrap">
                                    <button
                                        v-if="device.deployment_items && device.deployment_items.length > 0"
                                        @click="openHistoryModal(device)"
                                        type="button"
                                        class="inline-flex items-center gap-1.5 px-2.5 py-1 bg-slate-100 hover:bg-slate-200 text-slate-700 font-semibold rounded-lg text-xs transition"
                                    >
                                        <svg class="w-3.5 h-3.5 text-slate-500" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                                            <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M12 8v4l3 3m6-3a9 9 0 11-18 0 9 9 0 0118 0z" />
                                        </svg>
                                        <span>{{ device.deployment_items.length }}x Riwayat</span>
                                    </button>
                                    <span v-else class="text-slate-400 text-[11px]">0x riwayat</span>
                                </td>

                                <!-- Action -->
                                <td class="py-3.5 px-6 text-right whitespace-nowrap">
                                    <div class="flex items-center justify-end gap-1.5">
                                        <button
                                            @click="openQuickDeploy(device)"
                                            type="button"
                                            class="px-2.5 py-1.5 bg-blue-50 hover:bg-blue-100 text-blue-700 border border-blue-200 rounded-lg font-semibold text-xs transition"
                                        >
                                            Ganti Wallpaper
                                        </button>
                                        <Link
                                            :href="`/devices/${device.id}`"
                                            class="p-1.5 bg-slate-100 hover:bg-slate-200 text-slate-600 rounded-lg transition"
                                            title="Lihat Detail Laptop"
                                        >
                                            <svg class="w-3.5 h-3.5" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                                                <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M9 5l7 7-7 7" />
                                            </svg>
                                        </Link>
                                    </div>
                                </td>
                            </tr>

                            <!-- Empty Row -->
                            <tr v-if="!devices.data || devices.data.length === 0">
                                <td colspan="7" class="text-center py-12 text-slate-400">
                                    Tidak ada data laptop yang cocok dengan filter pencarian.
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

            <!-- Modal Riwayat Kronologis Pergantian Wallpaper -->
            <div
                v-if="showHistoryModal"
                class="fixed inset-0 z-50 flex items-center justify-center p-4 bg-slate-900/60 backdrop-blur-xs"
            >
                <div class="bg-white rounded-2xl border border-slate-200 shadow-2xl max-w-2xl w-full p-6 space-y-4 max-h-[90vh] overflow-y-auto">
                    <div class="flex items-center justify-between pb-3 border-b border-slate-100">
                        <div>
                            <h3 class="font-bold text-slate-900 text-base">Riwayat Pergantian Wallpaper</h3>
                            <p class="text-xs text-slate-500 mt-0.5">Laptop: {{ selectedDevice?.hostname }}</p>
                        </div>
                        <button @click="showHistoryModal = false" class="text-slate-400 hover:text-slate-600 text-xl font-bold">&times;</button>
                    </div>

                    <!-- Timeline List -->
                    <div class="max-h-96 overflow-y-auto space-y-3 pr-1">
                        <div
                            v-for="(item, idx) in selectedHistoryItems"
                            :key="item.id"
                            class="p-3.5 rounded-xl border border-slate-200/80 bg-slate-50/50 flex items-start justify-between gap-3 hover:bg-slate-50 transition"
                        >
                            <div class="flex items-start gap-3 min-w-0">
                                <div
                                    :class="[
                                        'w-8 h-8 rounded-lg flex items-center justify-center shrink-0 mt-0.5 text-xs font-bold',
                                        item.status === 'succeeded'
                                            ? 'bg-emerald-100 text-emerald-800'
                                            : item.status === 'failed'
                                            ? 'bg-rose-100 text-rose-800'
                                            : 'bg-slate-200 text-slate-700'
                                    ]"
                                >
                                    <span>{{ idx + 1 }}</span>
                                </div>
                                <div class="min-w-0">
                                    <div class="flex items-center gap-2 flex-wrap">
                                        <h4 class="font-bold text-slate-900 text-xs">{{ item.wallpaper_name }}</h4>
                                        <span class="text-[9px] px-1.5 py-0.5 rounded bg-blue-50 text-blue-700 font-semibold">
                                            {{ item.apply_to }}
                                        </span>
                                    </div>
                                    <p class="text-[11px] text-slate-500 mt-0.5">Tugas: {{ item.title }}</p>
                                    <p class="text-[10px] text-slate-400 mt-0.5">Diterapkan oleh: {{ item.creator }} · {{ item.finished_at }}</p>
                                    <p v-if="item.error" class="text-[10px] text-rose-600 mt-1 font-mono bg-rose-50 p-1.5 rounded">
                                        Error: {{ item.error }}
                                    </p>
                                </div>
                            </div>

                            <span
                                :class="[
                                    'px-2 py-0.5 rounded-full text-[10px] font-bold uppercase shrink-0',
                                    item.status === 'succeeded'
                                        ? 'bg-emerald-100 text-emerald-800'
                                        : item.status === 'failed'
                                        ? 'bg-rose-100 text-rose-800'
                                        : 'bg-slate-200 text-slate-700'
                                ]"
                            >
                                {{ item.status }}
                            </span>
                        </div>

                        <div v-if="selectedHistoryItems.length === 0" class="text-center py-8 text-slate-400 text-xs">
                            Belum ada riwayat deployment wallpaper pada perangkat ini.
                        </div>
                    </div>

                    <div class="pt-3 border-t border-slate-100 flex justify-end">
                        <button
                            @click="showHistoryModal = false"
                            type="button"
                            class="px-4 py-2 bg-slate-100 text-slate-700 rounded-xl text-xs font-semibold hover:bg-slate-200 transition"
                        >
                            Tutup
                        </button>
                    </div>
                </div>
            </div>

            <!-- Quick Deploy Modal (Khusus Laptop Ini) -->
            <div
                v-if="showQuickDeployModal"
                class="fixed inset-0 z-50 flex items-center justify-center p-4 bg-slate-900/60 backdrop-blur-xs"
            >
                <div class="bg-white rounded-2xl border border-slate-200 shadow-2xl max-w-lg w-full p-6 space-y-4 max-h-[90vh] overflow-y-auto">
                    <div class="flex items-center justify-between pb-3 border-b border-slate-100">
                        <div>
                            <h3 class="font-bold text-slate-900 text-base">Ganti Wallpaper Laptop</h3>
                            <p class="text-xs text-slate-500 mt-0.5">Target: {{ selectedDevice?.hostname }}</p>
                        </div>
                        <button @click="showQuickDeployModal = false" class="text-slate-400 hover:text-slate-600 text-xl font-bold">&times;</button>
                    </div>

                    <form @submit.prevent="submitQuickDeploy" class="space-y-4">
                        <div>
                            <label class="block text-xs font-semibold text-slate-700 uppercase mb-2">Terapkan Gambar Ke</label>
                            <div class="grid grid-cols-3 gap-2">
                                <label
                                    :class="[
                                        'p-2.5 rounded-xl border cursor-pointer transition text-xs flex flex-col items-center justify-center text-center gap-1 select-none',
                                        quickDeployForm.apply_to === 'desktop'
                                            ? 'border-blue-500 bg-blue-50 text-blue-900 font-bold ring-2 ring-blue-500/20'
                                            : 'border-slate-200 bg-slate-50 text-slate-700 hover:bg-slate-100'
                                    ]"
                                >
                                    <input type="radio" value="desktop" v-model="quickDeployForm.apply_to" class="hidden" />
                                    <span class="flex items-center gap-1.5 font-semibold">
                                        <svg class="w-3.5 h-3.5 text-blue-600" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                                            <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M9.75 17L9 20l-1 1h8l-1-1-.75-3M3 13h18M5 17h14a2 2 0 002-2V5a2 2 0 00-2-2H5a2 2 0 00-2 2v10a2 2 0 002 2z" />
                                        </svg>
                                        Desktop
                                    </span>
                                    <span class="text-[10px] text-slate-500 font-normal">Latar utama</span>
                                </label>

                                <label
                                    :class="[
                                        'p-2.5 rounded-xl border cursor-pointer transition text-xs flex flex-col items-center justify-center text-center gap-1 select-none',
                                        quickDeployForm.apply_to === 'lockscreen'
                                            ? 'border-blue-500 bg-blue-50 text-blue-900 font-bold ring-2 ring-blue-500/20'
                                            : 'border-slate-200 bg-slate-50 text-slate-700 hover:bg-slate-100'
                                    ]"
                                >
                                    <input type="radio" value="lockscreen" v-model="quickDeployForm.apply_to" class="hidden" />
                                    <span class="flex items-center gap-1.5 font-semibold">
                                        <svg class="w-3.5 h-3.5 text-blue-600" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                                            <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M12 15v2m-6 4h12a2 2 0 002-2v-6a2 2 0 00-2-2H6a2 2 0 00-2 2v6a2 2 0 002 2zm10-10V7a4 4 0 00-8 0v4h8z" />
                                        </svg>
                                        Lock Screen
                                    </span>
                                    <span class="text-[10px] text-slate-500 font-normal">Layar kunci</span>
                                </label>

                                <label
                                    :class="[
                                        'p-2.5 rounded-xl border cursor-pointer transition text-xs flex flex-col items-center justify-center text-center gap-1 select-none',
                                        quickDeployForm.apply_to === 'both'
                                            ? 'border-blue-500 bg-blue-50 text-blue-900 font-bold ring-2 ring-blue-500/20'
                                            : 'border-slate-200 bg-slate-50 text-slate-700 hover:bg-slate-100'
                                    ]"
                                >
                                    <input type="radio" value="both" v-model="quickDeployForm.apply_to" class="hidden" />
                                    <span class="flex items-center gap-1.5 font-semibold">
                                        <svg class="w-3.5 h-3.5 text-blue-600" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                                            <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M4 5a1 1 0 011-1h14a1 1 0 011 1v2a1 1 0 01-1 1H5a1 1 0 01-1-1V5zM4 13a1 1 0 011-1h6a1 1 0 011 1v6a1 1 0 01-1 1H5a1 1 0 01-1-1v-6zM16 13a1 1 0 011-1h2a1 1 0 011 1v6a1 1 0 01-1 1h-2a1 1 0 01-1-1v-6z" />
                                        </svg>
                                        Keduanya
                                    </span>
                                    <span class="text-[10px] text-slate-500 font-normal">Desktop & Lock</span>
                                </label>
                            </div>
                        </div>

                        <div>
                            <label class="block text-xs font-semibold text-slate-700 uppercase mb-2">Pilih Wallpaper dari Katalog</label>
                            <div class="grid grid-cols-2 gap-3 max-h-60 overflow-y-auto p-1">
                                <label
                                    v-for="wp in wallpapers"
                                    :key="wp.id"
                                    :class="[
                                        'p-2 rounded-xl border cursor-pointer transition flex flex-col gap-1.5 select-none',
                                        quickDeployForm.wallpaper_id === wp.id
                                            ? 'border-blue-500 bg-blue-50 ring-2 ring-blue-500/20'
                                            : 'border-slate-200 bg-slate-50 hover:bg-slate-100/60'
                                    ]"
                                >
                                    <input
                                        type="radio"
                                        :value="wp.id"
                                        v-model="quickDeployForm.wallpaper_id"
                                        class="hidden"
                                    />
                                    <div class="h-20 w-full rounded-lg bg-slate-900 overflow-hidden">
                                        <img :src="`/wallpapers/${wp.id}/preview`" :alt="wp.name" class="w-full h-full object-cover" />
                                    </div>
                                    <span class="font-bold text-xs text-slate-900 truncate">{{ wp.name }}</span>
                                </label>
                            </div>
                        </div>

                        <div class="pt-3 border-t border-slate-100 flex justify-end gap-3">
                            <button
                                @click="showQuickDeployModal = false"
                                type="button"
                                class="px-4 py-2 bg-slate-100 text-slate-700 rounded-xl text-xs font-semibold hover:bg-slate-200 transition"
                            >
                                Batal
                            </button>
                            <button
                                :disabled="quickDeployForm.processing || !quickDeployForm.wallpaper_id"
                                type="submit"
                                class="px-5 py-2 bg-blue-600 hover:bg-blue-700 text-white rounded-xl text-xs font-semibold shadow-xs transition"
                            >
                                {{ quickDeployForm.processing ? 'Memproses...' : 'Terapkan Sekarang' }}
                            </button>
                        </div>
                    </form>
                </div>
            </div>
        </div>
    </AuthenticatedLayout>
</template>

