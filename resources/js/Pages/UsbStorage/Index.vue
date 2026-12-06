<script setup>
import { ref, computed, watch } from 'vue';
import { Head, Link, useForm } from '@inertiajs/vue3';
import AuthenticatedLayout from '@/Layouts/AuthenticatedLayout.vue';
import Pagination from '@/Components/Pagination.vue';

const props = defineProps({
    recentDeployments: {
        type: Object,
        required: true,
    },
    groups: {
        type: Array,
        default: () => [],
    },
    devices: {
        type: Array,
        default: () => [],
    },
    totalDevices: {
        type: Number,
        default: 0,
    },
    rooms: {
        type: Array,
        default: () => [],
    },
    stats: {
        type: Object,
        default: () => ({
            total_devices: 0,
            blocked_count: 0,
            unblocked_count: 0,
        }),
    },
});

// View Tabs: 'devices' (Status Laptop Sudah/Belum Diblokir) | 'deployments' (Log Riwayat Deployment)
const activeViewTab = ref('devices');

// Filters for Devices List
const deviceStatusFilter = ref('all'); // 'all' | 'blocked' | 'unblocked'
const deviceRoomFilter = ref('all');
const deviceSearchQuery = ref('');
const deviceCurrentPage = ref(1);
const devicePerPage = ref(15);

// Filter for Deployments List
const deploymentActionFilter = ref('all'); // 'all' | 'block' | 'unblock'

// Modal State
const showDeployModal = ref(false);
const action = ref('block'); // 'block' | 'unblock'
const modalDeviceSearch = ref('');

const deployForm = useForm({
    action: 'block',
    target_type: props.rooms.length > 0 ? 'room' : 'all',
    target_room_number: props.rooms.length > 0 ? props.rooms[0].number : '',
    target_group_ids: props.groups.length > 0 ? [props.groups[0].id] : [],
    target_device_ids: [],
});

const selectedGroupDevicesCount = computed(() => {
    if (deployForm.target_type !== 'group' || !deployForm.target_group_ids?.length) return 0;
    return props.groups
        .filter((g) => deployForm.target_group_ids.includes(g.id))
        .reduce((sum, g) => sum + (g.devices_count || 0), 0);
});

watch(
    () => deployForm.target_type,
    (newType) => {
        if (newType === 'group' && (!deployForm.target_group_ids || deployForm.target_group_ids.length === 0) && props.groups.length > 0) {
            deployForm.target_group_ids = [props.groups[0].id];
        } else if (newType === 'room' && !deployForm.target_room_number && props.rooms.length > 0) {
            deployForm.target_room_number = props.rooms[0].number;
        }
    }
);

const openModal = (act = 'block') => {
    action.value = act;
    deployForm.action = act;
    deployForm.target_type = props.rooms.length > 0 ? 'room' : 'all';
    deployForm.target_room_number = props.rooms.length > 0 ? props.rooms[0].number : '';
    deployForm.target_group_ids = props.groups.length > 0 ? [props.groups[0].id] : [];
    deployForm.target_device_ids = [];
    modalDeviceSearch.value = '';
    deployForm.clearErrors();
    showDeployModal.value = true;
};

const openSingleDeviceModal = (device, act) => {
    action.value = act;
    deployForm.action = act;
    deployForm.target_type = 'devices';
    deployForm.target_device_ids = [device.id];
    deployForm.target_group_ids = [];
    modalDeviceSearch.value = '';
    deployForm.clearErrors();
    showDeployModal.value = true;
};

const submitDeploy = () => {
    deployForm.action = action.value;
    if (deployForm.target_type === 'group' && (!deployForm.target_group_ids || deployForm.target_group_ids.length === 0) && props.groups.length > 0) {
        deployForm.target_group_ids = [props.groups[0].id];
    }
    deployForm.post('/usb-storage/deploy', {
        onSuccess: () => {
            showDeployModal.value = false;
        },
    });
};

// Helper: Check if device currently has USB Storage Blocked
const isDeviceBlocked = (dev) => {
    return dev.usb_storage_state?.desired_config?.action === 'block';
};

// Filtered Devices List for "Status Laptop (Sudah / Belum Diblokir)"
const filteredDeviceList = computed(() => {
    return props.devices.filter((dev) => {
        // Status filter: 'blocked' | 'unblocked'
        if (deviceStatusFilter.value === 'blocked' && !isDeviceBlocked(dev)) {
            return false;
        }
        if (deviceStatusFilter.value === 'unblocked' && isDeviceBlocked(dev)) {
            return false;
        }

        // Room filter
        if (deviceRoomFilter.value !== 'all') {
            if (String(dev.room_number) !== String(deviceRoomFilter.value)) {
                return false;
            }
        }

        // Search query
        if (deviceSearchQuery.value) {
            const q = deviceSearchQuery.value.toLowerCase();
            const matchHost = dev.hostname && dev.hostname.toLowerCase().includes(q);
            const matchIp = dev.ip_address && dev.ip_address.toLowerCase().includes(q);
            if (!matchHost && !matchIp) {
                return false;
            }
        }

        return true;
    });
});

const totalDevicePages = computed(() => {
    return Math.ceil(filteredDeviceList.value.length / devicePerPage.value) || 1;
});

const paginatedDevices = computed(() => {
    const start = (deviceCurrentPage.value - 1) * devicePerPage.value;
    return filteredDeviceList.value.slice(start, start + devicePerPage.value);
});

const onDeviceFilterChange = (filterVal) => {
    deviceStatusFilter.value = filterVal;
    deviceCurrentPage.value = 1;
};

const onRoomFilterChange = () => {
    deviceCurrentPage.value = 1;
};

const onSearchInput = () => {
    deviceCurrentPage.value = 1;
};

// Filtered Deployments
const filteredDeployments = computed(() => {
    const items = props.recentDeployments.data || [];
    if (deploymentActionFilter.value === 'all') return items;
    return items.filter((d) => d.payload?.action === deploymentActionFilter.value);
});

// Modal filtered devices for checkbox picker
const modalFilteredDevices = computed(() => {
    if (!modalDeviceSearch.value) return props.devices;
    const q = modalDeviceSearch.value.toLowerCase();
    return props.devices.filter(
        (d) =>
            (d.hostname && d.hostname.toLowerCase().includes(q)) ||
            (d.ip_address && d.ip_address.toLowerCase().includes(q))
    );
});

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
    <AuthenticatedLayout title="Proteksi Port & Penyimpanan USB">
        <Head title="Proteksi Port & Penyimpanan USB - Laptop Management Center" />

        <div class="space-y-6 max-w-7xl mx-auto">
            <!-- Header Actions: Title & Sejajar Responsive Action Buttons -->
            <div class="flex flex-col lg:flex-row lg:items-center lg:justify-between gap-4">
                <div class="max-w-3xl">
                    <h1 class="text-xl font-bold text-slate-900 tracking-tight flex items-center gap-2">
                        <svg class="w-6 h-6 text-blue-600" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                            <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M9 3v2m6-2v2M9 19v2m6-2v2M5 9H3m2 6H3m18-6h-2m2 6h-2M7 19h10a2 2 0 002-2V7a2 2 0 00-2-2H7a2 2 0 00-2 2v10a2 2 0 002 2zM9 9h6v6H9V9z" />
                        </svg>
                        <span>Proteksi Penyimpanan USB (USB Storage Security)</span>
                    </h1>
                    <p class="text-xs text-slate-500 mt-1">
                        Kendalikan izin akses USB Harddisk dan Flashdisk untuk mencegah kebocoran data. Mouse, keyboard, dan perangkat periferal lainnya dijamin tetap berfungsi normal.
                    </p>
                </div>

                <!-- Tombol Blokir & Buka Blokir Dibuat Sejajar dan Responsif -->
                <div class="flex flex-col sm:flex-row items-stretch sm:items-center gap-2.5 shrink-0">
                    <button
                        @click="openModal('block')"
                        type="button"
                        class="inline-flex items-center justify-center gap-1.5 px-4 py-2.5 bg-rose-600 hover:bg-rose-700 active:scale-95 text-white rounded-xl text-xs font-semibold shadow-xs transition cursor-pointer whitespace-nowrap"
                    >
                        <svg class="w-4 h-4 shrink-0" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                            <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M12 15v2m-6 4h12a2 2 0 002-2v-6a2 2 0 00-2-2H6a2 2 0 00-2 2v6a2 2 0 002 2zm10-10V7a4 4 0 00-8 0v4h8z" />
                        </svg>
                        <span>Blokir Penyimpanan USB</span>
                    </button>

                    <button
                        @click="openModal('unblock')"
                        type="button"
                        class="inline-flex items-center justify-center gap-1.5 px-4 py-2.5 bg-emerald-50 hover:bg-emerald-100 active:scale-95 text-emerald-700 border border-emerald-300 rounded-xl text-xs font-semibold shadow-xs transition cursor-pointer whitespace-nowrap"
                    >
                        <svg class="w-4 h-4 shrink-0" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                            <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M8 11V7a4 4 0 118 0m-4 8v2m-6 4h12a2 2 0 002-2v-6a2 2 0 00-2-2H6a2 2 0 00-2 2v6a2 2 0 002 2z" />
                        </svg>
                        <span>Buka Blokir (Kembali Normal)</span>
                    </button>
                </div>
            </div>

            <!-- Metric Summary Cards: Hanya Menampilkan Storage Diblokir dan Storage Normal -->
            <div class="grid grid-cols-1 sm:grid-cols-2 gap-4">
                <!-- Card 1: Storage Diblokir -->
                <div class="rounded-2xl border border-rose-200 bg-rose-50/50 p-5 shadow-xs transition hover:shadow-sm">
                    <div class="flex items-center justify-between">
                        <span class="text-xs font-bold text-rose-700 uppercase tracking-wider">Storage Diblokir</span>
                        <div class="flex h-9 w-9 items-center justify-center rounded-xl bg-rose-100 text-rose-600">
                            <svg class="h-5 w-5" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                                <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M12 15v2m-6 4h12a2 2 0 002-2v-6a2 2 0 00-2-2H6a2 2 0 00-2 2v6a2 2 0 002 2zm10-10V7a4 4 0 00-8 0v4h8z" />
                            </svg>
                        </div>
                    </div>
                    <div class="mt-3 flex items-baseline gap-2">
                        <span class="text-3xl font-black text-rose-900">{{ stats.blocked_count }}</span>
                        <span class="text-xs font-medium text-rose-600">Laptop</span>
                    </div>
                    <p class="text-[11px] text-rose-600/90 mt-1 font-medium">HDD / Flashdisk eksternal mati total (Data Aman)</p>
                </div>

                <!-- Card 2: Storage Normal -->
                <div class="rounded-2xl border border-emerald-200 bg-emerald-50/50 p-5 shadow-xs transition hover:shadow-sm">
                    <div class="flex items-center justify-between">
                        <span class="text-xs font-bold text-emerald-700 uppercase tracking-wider">Storage Normal</span>
                        <div class="flex h-9 w-9 items-center justify-center rounded-xl bg-emerald-100 text-emerald-600">
                            <svg class="h-5 w-5" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                                <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M8 11V7a4 4 0 118 0m-4 8v2m-6 4h12a2 2 0 002-2v-6a2 2 0 00-2-2H6a2 2 0 00-2 2v6a2 2 0 002 2z" />
                            </svg>
                        </div>
                    </div>
                    <div class="mt-3 flex items-baseline gap-2">
                        <span class="text-3xl font-black text-emerald-900">{{ stats.unblocked_count }}</span>
                        <span class="text-xs font-medium text-emerald-600">Laptop</span>
                    </div>
                    <p class="text-[11px] text-emerald-600/90 mt-1 font-medium">Akses penyimpanan massal USB terbuka normal</p>
                </div>
            </div>

            <!-- Tabel Riwayat & Status: Menampilkan Yang Sudah Diblokir dan Belum Diblokir -->
            <div class="bg-white rounded-2xl border border-slate-200/90 shadow-2xs overflow-hidden">
                <!-- Navigation Tabs Header -->
                <div class="p-4 sm:p-5 border-b border-slate-100 flex flex-col sm:flex-row sm:items-center sm:justify-between gap-3 bg-slate-50/60">
                    <div class="flex items-center gap-2">
                        <button
                            type="button"
                            @click="activeViewTab = 'devices'"
                            :class="[
                                'px-3.5 py-2 rounded-xl text-xs font-bold transition flex items-center gap-2 cursor-pointer',
                                activeViewTab === 'devices'
                                    ? 'bg-blue-600 text-white shadow-xs'
                                    : 'bg-white text-slate-600 hover:text-slate-900 border border-slate-200 hover:bg-slate-50'
                            ]"
                        >
                            <svg class="w-4 h-4" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                                <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M9.75 17L9 20l-1 1h8l-1-1-.75-3M3 13h18M5 17h14a2 2 0 002-2V5a2 2 0 00-2-2H5a2 2 0 00-2 2v10a2 2 0 002 2z" />
                            </svg>
                            <span>Daftar Laptop USB</span>
                            <span
                                :class="[
                                    'px-2 py-0.5 rounded-full text-[10px] font-mono font-bold',
                                    activeViewTab === 'devices' ? 'bg-white/20 text-white' : 'bg-slate-100 text-slate-700'
                                ]"
                            >
                                {{ devices.length }}
                            </span>
                        </button>

                        <button
                            type="button"
                            @click="activeViewTab = 'deployments'"
                            :class="[
                                'px-3.5 py-2 rounded-xl text-xs font-bold transition flex items-center gap-2 cursor-pointer',
                                activeViewTab === 'deployments'
                                    ? 'bg-blue-600 text-white shadow-xs'
                                    : 'bg-white text-slate-600 hover:text-slate-900 border border-slate-200 hover:bg-slate-50'
                            ]"
                        >
                            <svg class="w-4 h-4" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                                <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M12 8v4l3 3m6-3a9 9 0 11-18 0 9 9 0 0118 0z" />
                            </svg>
                            <span>Riwayat Log Deployment</span>
                            <span
                                :class="[
                                    'px-2 py-0.5 rounded-full text-[10px] font-mono font-bold',
                                    activeViewTab === 'deployments' ? 'bg-white/20 text-white' : 'bg-slate-100 text-slate-700'
                                ]"
                            >
                                {{ recentDeployments.total || recentDeployments.data?.length || 0 }}
                            </span>
                        </button>
                    </div>

                    <div v-if="activeViewTab === 'deployments'">
                        <Link href="/deployments" class="text-xs font-semibold text-blue-600 hover:text-blue-500">
                            Lihat Semua Riwayat Deployment &rarr;
                        </Link>
                    </div>
                </div>

                <!-- TAB 1: STATUS LAPTOP (SUDAH DIBLOKIR & BELUM DIBLOKIR) -->
                <div v-if="activeViewTab === 'devices'">
                    <!-- Controls Bar: Filter Status, Ruangan & Search -->
                    <div class="p-4 border-b border-slate-100 bg-white flex flex-col md:flex-row md:items-center md:justify-between gap-3">
                        <!-- Filter Status Pills: Semua, Sudah Diblokir, Belum Diblokir -->
                        <div class="flex items-center gap-1.5 flex-wrap">
                            <button
                                type="button"
                                @click="onDeviceFilterChange('all')"
                                :class="[
                                    'px-3 py-1.5 rounded-xl text-xs font-semibold transition cursor-pointer',
                                    deviceStatusFilter === 'all'
                                        ? 'bg-slate-900 text-white'
                                        : 'bg-slate-100 text-slate-600 hover:bg-slate-200'
                                ]"
                            >
                                Semua ({{ devices.length }})
                            </button>

                            <button
                                type="button"
                                @click="onDeviceFilterChange('blocked')"
                                :class="[
                                    'px-3 py-1.5 rounded-xl text-xs font-semibold transition flex items-center gap-1.5 cursor-pointer',
                                    deviceStatusFilter === 'blocked'
                                        ? 'bg-rose-600 text-white shadow-xs'
                                        : 'bg-rose-50 text-rose-700 hover:bg-rose-100 border border-rose-200'
                                ]"
                            >
                                <span class="w-2 h-2 rounded-full bg-rose-500"></span>
                                <span>Sudah Diblokir ({{ stats.blocked_count }})</span>
                            </button>

                            <button
                                type="button"
                                @click="onDeviceFilterChange('unblocked')"
                                :class="[
                                    'px-3 py-1.5 rounded-xl text-xs font-semibold transition flex items-center gap-1.5 cursor-pointer',
                                    deviceStatusFilter === 'unblocked'
                                        ? 'bg-emerald-600 text-white shadow-xs'
                                        : 'bg-emerald-50 text-emerald-700 hover:bg-emerald-100 border border-emerald-200'
                                ]"
                            >
                                <span class="w-2 h-2 rounded-full bg-emerald-500"></span>
                                <span>Belum Diblokir / Normal ({{ stats.unblocked_count }})</span>
                            </button>
                        </div>

                        <!-- Ruangan Filter & Search Input -->
                        <div class="flex items-center gap-2 flex-wrap sm:flex-nowrap">
                            <select
                                v-if="rooms.length > 0"
                                v-model="deviceRoomFilter"
                                @change="onRoomFilterChange"
                                class="rounded-xl border border-slate-200 px-3 py-1.5 text-xs text-slate-700 bg-white focus:border-blue-500 focus:ring-1 focus:ring-blue-500 transition cursor-pointer"
                            >
                                <option value="all">Semua Ruangan</option>
                                <option v-for="r in rooms" :key="r.number" :value="r.number">
                                    {{ r.name }} ({{ r.count }})
                                </option>
                            </select>

                            <div class="relative w-full sm:w-56">
                                <input
                                    v-model="deviceSearchQuery"
                                    @input="onSearchInput"
                                    type="text"
                                    placeholder="Cari laptop atau IP..."
                                    class="w-full rounded-xl border border-slate-200 pl-8 pr-3 py-1.5 text-xs text-slate-800 placeholder-slate-400 focus:border-blue-500 focus:ring-1 focus:ring-blue-500 transition"
                                />
                                <svg class="w-4 h-4 text-slate-400 absolute left-2.5 top-2" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                                    <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M21 21l-6-6m2-5a7 7 0 11-14 0 7 7 0 0114 0z" />
                                </svg>
                            </div>
                        </div>
                    </div>

                    <!-- Devices Table -->
                    <div class="overflow-x-auto">
                        <table class="w-full text-left border-collapse text-xs">
                            <thead>
                                <tr class="border-b border-slate-100 bg-slate-50/75 text-[11px] font-bold text-slate-400 uppercase tracking-wider">
                                    <th class="py-3 px-5">Perangkat Laptop</th>
                                    <th class="py-3 px-4">IP Address & Ruangan</th>
                                    <th class="py-3 px-4">Status Proteksi USB</th>
                                    <th class="py-3 px-4">Kondisi Driver</th>
                                    <th class="py-3 px-4">Waktu Verifikasi</th>
                                    <th class="py-3 px-5 text-right">Aksi Cepat</th>
                                </tr>
                            </thead>
                            <tbody class="divide-y divide-slate-100">
                                <tr
                                    v-for="dev in paginatedDevices"
                                    :key="dev.id"
                                    class="hover:bg-slate-50/80 transition"
                                >
                                    <td class="py-3 px-5">
                                        <div class="flex items-center gap-2">
                                            <span
                                                :class="[
                                                    'w-2 h-2 rounded-full shrink-0',
                                                    dev.connection_status === 'online' ? 'bg-emerald-500' : 'bg-slate-300'
                                                ]"
                                                :title="dev.connection_status"
                                            ></span>
                                            <div>
                                                <Link :href="`/devices/${dev.id}`" class="font-bold text-slate-900 hover:text-blue-600 transition">
                                                    {{ dev.hostname }}
                                                </Link>
                                                <div class="text-[10px] text-slate-400 font-mono">{{ dev.mesh_device_id }}</div>
                                            </div>
                                        </div>
                                    </td>

                                    <td class="py-3 px-4">
                                        <div class="font-mono text-slate-700 font-medium">{{ dev.ip_address || '—' }}</div>
                                        <div class="text-[11px] text-slate-400">{{ dev.room_name || 'Ruangan —' }}</div>
                                    </td>

                                    <td class="py-3 px-4">
                                        <span
                                            v-if="isDeviceBlocked(dev)"
                                            class="inline-flex items-center gap-1.5 px-2.5 py-1 rounded-full text-[11px] font-bold bg-rose-50 text-rose-700 border border-rose-200"
                                        >
                                            <span class="w-1.5 h-1.5 rounded-full bg-rose-600"></span>
                                            Sudah Diblokir
                                        </span>
                                        <span
                                            v-else
                                            class="inline-flex items-center gap-1.5 px-2.5 py-1 rounded-full text-[11px] font-bold bg-emerald-50 text-emerald-700 border border-emerald-200"
                                        >
                                            <span class="w-1.5 h-1.5 rounded-full bg-emerald-600"></span>
                                            Belum Diblokir (Normal)
                                        </span>
                                    </td>

                                    <td class="py-3 px-4">
                                        <div v-if="isDeviceBlocked(dev)" class="space-y-0.5">
                                            <span class="text-[11px] font-mono text-rose-700 font-semibold">USBSTOR: Start = 4 (Mati)</span>
                                            <div class="text-[10px] text-emerald-600 font-medium">✓ Mouse & Keyboard OK</div>
                                        </div>
                                        <div v-else class="space-y-0.5">
                                            <span class="text-[11px] font-mono text-emerald-700 font-semibold">USBSTOR: Start = 3 (Normal)</span>
                                            <div class="text-[10px] text-slate-400">Penyimpanan massal aktif</div>
                                        </div>
                                    </td>

                                    <td class="py-3 px-4 text-slate-500 text-[11px]">
                                        {{ formatTimeAgo(dev.usb_storage_state?.last_verified_at) }}
                                    </td>

                                    <td class="py-3 px-5 text-right whitespace-nowrap">
                                        <div class="inline-flex items-center gap-1.5 justify-end">
                                            <button
                                                v-if="!isDeviceBlocked(dev)"
                                                @click="openSingleDeviceModal(dev, 'block')"
                                                type="button"
                                                class="px-2.5 py-1 rounded-lg bg-rose-50 hover:bg-rose-100 text-rose-700 border border-rose-200 text-xs font-semibold transition cursor-pointer"
                                            >
                                                Blokir USB
                                            </button>
                                            <button
                                                v-else
                                                @click="openSingleDeviceModal(dev, 'unblock')"
                                                type="button"
                                                class="px-2.5 py-1 rounded-lg bg-emerald-50 hover:bg-emerald-100 text-emerald-700 border border-emerald-200 text-xs font-semibold transition cursor-pointer"
                                            >
                                                Buka Blokir
                                            </button>

                                            <Link
                                                :href="`/devices/${dev.id}`"
                                                class="p-1 text-slate-400 hover:text-slate-600 rounded-lg hover:bg-slate-100 transition"
                                                title="Inspeksi Detail"
                                            >
                                                <svg class="w-4 h-4" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                                                    <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M9 5l7 7-7 7" />
                                                </svg>
                                            </Link>
                                        </div>
                                    </td>
                                </tr>

                                <tr v-if="filteredDeviceList.length === 0">
                                    <td colspan="6" class="py-12 text-center text-slate-400">
                                        Tidak ada perangkat laptop yang sesuai dengan filter pencarian.
                                    </td>
                                </tr>
                            </tbody>
                        </table>
                    </div>

                    <!-- Client-Side Pagination for Devices -->
                    <div class="p-4 border-t border-slate-100 flex flex-col sm:flex-row sm:items-center sm:justify-between gap-3 text-xs text-slate-500 bg-slate-50/30">
                        <div>
                            Menampilkan <span class="font-bold text-slate-800">{{ ((deviceCurrentPage - 1) * devicePerPage) + 1 }}</span>
                            - <span class="font-bold text-slate-800">{{ Math.min(deviceCurrentPage * devicePerPage, filteredDeviceList.length) }}</span>
                            dari <span class="font-bold text-slate-800">{{ filteredDeviceList.length }}</span> laptop
                        </div>

                        <div class="flex items-center gap-1 self-center sm:self-auto">
                            <button
                                type="button"
                                :disabled="deviceCurrentPage <= 1"
                                @click="deviceCurrentPage--"
                                class="px-2.5 py-1 rounded-lg border border-slate-200 bg-white hover:bg-slate-50 disabled:opacity-40 disabled:cursor-not-allowed transition cursor-pointer"
                            >
                                &laquo; Sebelumnya
                            </button>

                            <span class="px-3 py-1 font-mono font-semibold text-slate-700">
                                Halaman {{ deviceCurrentPage }} / {{ totalDevicePages }}
                            </span>

                            <button
                                type="button"
                                :disabled="deviceCurrentPage >= totalDevicePages"
                                @click="deviceCurrentPage++"
                                class="px-2.5 py-1 rounded-lg border border-slate-200 bg-white hover:bg-slate-50 disabled:opacity-40 disabled:cursor-not-allowed transition cursor-pointer"
                            >
                                Selanjutnya &raquo;
                            </button>
                        </div>
                    </div>
                </div>

                <!-- TAB 2: RIWAYAT LOG DEPLOYMENT -->
                <div v-else>
                    <!-- Filter Aksi Riwayat Deployment -->
                    <div class="p-4 border-b border-slate-100 bg-white flex items-center gap-2">
                        <span class="text-xs font-semibold text-slate-500 mr-2">Filter Aksi:</span>
                        <button
                            type="button"
                            @click="deploymentActionFilter = 'all'"
                            :class="[
                                'px-3 py-1 rounded-xl text-xs font-semibold transition cursor-pointer',
                                deploymentActionFilter === 'all'
                                    ? 'bg-slate-900 text-white'
                                    : 'bg-slate-100 text-slate-600 hover:bg-slate-200'
                            ]"
                        >
                            Semua Riwayat ({{ recentDeployments.data?.length || 0 }})
                        </button>
                        <button
                            type="button"
                            @click="deploymentActionFilter = 'block'"
                            :class="[
                                'px-3 py-1 rounded-xl text-xs font-semibold transition cursor-pointer',
                                deploymentActionFilter === 'block'
                                    ? 'bg-rose-600 text-white'
                                    : 'bg-rose-50 text-rose-700 hover:bg-rose-100'
                            ]"
                        >
                            Hanya Blokir
                        </button>
                        <button
                            type="button"
                            @click="deploymentActionFilter = 'unblock'"
                            :class="[
                                'px-3 py-1 rounded-xl text-xs font-semibold transition cursor-pointer',
                                deploymentActionFilter === 'unblock'
                                    ? 'bg-emerald-600 text-white'
                                    : 'bg-emerald-50 text-emerald-700 hover:bg-emerald-100'
                            ]"
                        >
                            Hanya Buka Blokir
                        </button>
                    </div>

                    <!-- Deployments Table -->
                    <div class="overflow-x-auto">
                        <table class="w-full text-left border-collapse text-xs">
                            <thead>
                                <tr class="border-b border-slate-100 bg-slate-50/75 text-[11px] font-bold text-slate-400 uppercase tracking-wider">
                                    <th class="py-3 px-5">ID & Tanggal</th>
                                    <th class="py-3 px-5">Aksi Kebijakan</th>
                                    <th class="py-3 px-5">Sasaran Target</th>
                                    <th class="py-3 px-5">Pembuat</th>
                                    <th class="py-3 px-5">Status Eksekusi</th>
                                    <th class="py-3 px-5 text-right">Aksi</th>
                                </tr>
                            </thead>
                            <tbody class="divide-y divide-slate-100">
                                <tr
                                    v-for="dep in filteredDeployments"
                                    :key="dep.id"
                                    class="hover:bg-slate-50/80 transition"
                                >
                                    <td class="py-3 px-5">
                                        <div class="font-mono text-xs font-bold text-slate-900">#DEP-{{ String(dep.id).padStart(4, '0') }}</div>
                                        <div class="text-[11px] text-slate-400 mt-0.5">{{ formatTimeAgo(dep.created_at) }}</div>
                                    </td>

                                    <td class="py-3 px-5">
                                        <div class="flex items-center gap-2">
                                            <span
                                                v-if="dep.payload?.action === 'block'"
                                                class="inline-flex items-center gap-1.5 px-2.5 py-1 rounded-full text-[11px] font-semibold bg-rose-50 text-rose-700 border border-rose-200"
                                            >
                                                <span class="w-1.5 h-1.5 rounded-full bg-rose-500"></span>
                                                Blokir USB Storage
                                            </span>
                                            <span
                                                v-else
                                                class="inline-flex items-center gap-1.5 px-2.5 py-1 rounded-full text-[11px] font-semibold bg-emerald-50 text-emerald-700 border border-emerald-200"
                                            >
                                                <span class="w-1.5 h-1.5 rounded-full bg-emerald-500"></span>
                                                Buka Blokir (Normal)
                                            </span>
                                        </div>
                                        <div class="text-[11px] text-slate-500 mt-1 truncate max-w-xs">{{ dep.title }}</div>
                                    </td>

                                    <td class="py-3 px-5">
                                        <span class="inline-block px-2 py-0.5 bg-slate-100 text-slate-700 rounded-md text-[11px] font-medium capitalize">
                                            {{ dep.target_type === 'all' ? 'Semua Laptop' : (dep.target_type === 'room' ? `Ruangan ${dep.target_room_number}` : dep.target_type) }}
                                        </span>
                                        <span class="text-[11px] text-slate-400 ml-1.5">({{ dep.total_items }} perangkat)</span>
                                    </td>

                                    <td class="py-3 px-5">
                                        <span class="text-xs font-medium text-slate-700">{{ dep.creator?.name || 'Administrator' }}</span>
                                    </td>

                                    <td class="py-3 px-5">
                                        <div class="flex items-center gap-2">
                                            <span
                                                :class="[
                                                    'px-2 py-0.5 rounded-full text-[11px] font-semibold',
                                                    dep.status === 'succeeded' ? 'bg-emerald-50 text-emerald-700 border border-emerald-200' :
                                                    dep.status === 'running' ? 'bg-blue-50 text-blue-700 border border-blue-200' :
                                                    dep.status === 'partially_succeeded' ? 'bg-amber-50 text-amber-700 border border-amber-200' :
                                                    'bg-rose-50 text-rose-700 border border-rose-200'
                                                ]"
                                            >
                                                {{ dep.status === 'succeeded' ? 'Sukses' : (dep.status === 'running' ? 'Berjalan...' : dep.status) }}
                                            </span>
                                            <span class="text-[11px] text-slate-400">({{ dep.succeeded_items }}/{{ dep.total_items }})</span>
                                        </div>
                                    </td>

                                    <td class="py-3 px-5 text-right whitespace-nowrap">
                                        <Link
                                            :href="`/deployments/${dep.id}`"
                                            class="inline-flex items-center gap-1 px-2.5 py-1.5 rounded-lg border border-slate-200 bg-white hover:bg-slate-50 text-slate-700 text-xs font-medium transition shadow-2xs"
                                        >
                                            <span>Pantau</span>
                                            <svg class="w-3.5 h-3.5 text-slate-400" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                                                <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M9 5l7 7-7 7" />
                                            </svg>
                                        </Link>
                                    </td>
                                </tr>

                                <tr v-if="filteredDeployments.length === 0">
                                    <td colspan="6" class="py-12 text-center text-slate-400">
                                        Belum ada riwayat deployment USB Storage pada filter ini.
                                    </td>
                                </tr>
                            </tbody>
                        </table>
                    </div>

                    <div class="p-4 border-t border-slate-100 flex items-center justify-between">
                        <Pagination :links="recentDeployments.links" />
                    </div>
                </div>
            </div>
        </div>

        <!-- ================= DEPLOYMENT MODAL ================= -->
        <div
            v-if="showDeployModal"
            class="fixed inset-0 z-50 flex items-center justify-center p-4 bg-slate-900/60 backdrop-blur-xs transition-opacity"
        >
            <div class="bg-white rounded-3xl max-w-xl w-full p-6 shadow-2xl border border-slate-100 transform transition-all space-y-5">
                <div class="flex items-center justify-between border-b border-slate-100 pb-4">
                    <div class="flex items-center gap-3">
                        <div
                            :class="[
                                'w-10 h-10 rounded-2xl flex items-center justify-center',
                                action === 'block' ? 'bg-rose-50 text-rose-600' : 'bg-emerald-50 text-emerald-600'
                            ]"
                        >
                            <svg v-if="action === 'block'" class="w-5 h-5" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                                <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M12 15v2m-6 4h12a2 2 0 002-2v-6a2 2 0 00-2-2H6a2 2 0 00-2 2v6a2 2 0 002 2zm10-10V7a4 4 0 00-8 0v4h8z" />
                            </svg>
                            <svg v-else class="w-5 h-5" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                                <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M8 11V7a4 4 0 118 0m-4 8v2m-6 4h12a2 2 0 002-2v-6a2 2 0 00-2-2H6a2 2 0 00-2 2v6a2 2 0 002 2z" />
                            </svg>
                        </div>
                        <div>
                            <h3 class="text-base font-bold text-slate-900">
                                {{ action === 'block' ? 'Blokir Penyimpanan USB (HDD & Flashdisk)' : 'Buka Blokir Penyimpanan USB (Kembali Normal)' }}
                            </h3>
                            <p class="text-xs text-slate-400">
                                {{ action === 'block' ? 'Matikan akses drive eksternal tanpa mengganggu mouse/keyboard' : 'Pulihkan akses normal untuk media penyimpanan eksternal' }}
                            </p>
                        </div>
                    </div>
                    <button
                        @click="showDeployModal = false"
                        class="p-1.5 text-slate-400 hover:text-slate-600 rounded-xl hover:bg-slate-100 transition cursor-pointer"
                    >
                        <svg class="w-5 h-5" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                            <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M6 18L18 6M6 6l12 12" />
                        </svg>
                    </button>
                </div>

                <form @submit.prevent="submitDeploy" class="space-y-4">
                    <!-- Action Choice Cards -->
                    <div>
                        <label class="block text-xs font-semibold text-slate-700 mb-2">Pilih Mode Tindakan</label>
                        <div class="grid grid-cols-2 gap-3">
                            <button
                                type="button"
                                @click="action = 'block'"
                                :class="[
                                    'p-3.5 rounded-2xl border text-left transition cursor-pointer flex flex-col justify-between',
                                    action === 'block'
                                        ? 'border-rose-400 bg-rose-50/60 ring-2 ring-rose-500/20 shadow-2xs'
                                        : 'border-slate-200 bg-white hover:bg-slate-50'
                                ]"
                            >
                                <div class="flex items-center justify-between">
                                    <span class="text-xs font-bold text-rose-900">1. Blokir Storage</span>
                                    <span v-if="action === 'block'" class="h-2 w-2 rounded-full bg-rose-600"></span>
                                </div>
                                <p class="text-[11px] text-rose-700 mt-1">HDD & Flashdisk tidak dapat dibaca.</p>
                                <p class="text-[10px] text-emerald-700 font-semibold mt-1">✓ Mouse & keyboard tetap aktif</p>
                            </button>

                            <button
                                type="button"
                                @click="action = 'unblock'"
                                :class="[
                                    'p-3.5 rounded-2xl border text-left transition cursor-pointer flex flex-col justify-between',
                                    action === 'unblock'
                                        ? 'border-emerald-400 bg-emerald-50/60 ring-2 ring-emerald-500/20 shadow-2xs'
                                        : 'border-slate-200 bg-white hover:bg-slate-50'
                                ]"
                            >
                                <div class="flex items-center justify-between">
                                    <span class="text-xs font-bold text-emerald-900">2. Buka Blokir (Normal)</span>
                                    <span v-if="action === 'unblock'" class="h-2 w-2 rounded-full bg-emerald-600"></span>
                                </div>
                                <p class="text-[11px] text-emerald-700 mt-1">Kembali ke setelan bawaan Windows.</p>
                                <p class="text-[10px] text-slate-500 mt-1">HDD & Flashdisk terbaca normal</p>
                            </button>
                        </div>
                    </div>

                    <!-- Target Scope Selector -->
                    <div>
                        <label class="block text-xs font-semibold text-slate-700 mb-1.5">Pilih Target Perangkat</label>
                        <select
                            v-model="deployForm.target_type"
                            class="w-full rounded-xl border border-slate-200 px-3.5 py-2 text-xs text-slate-800 focus:border-blue-500 focus:ring-2 focus:ring-blue-500/20 transition cursor-pointer"
                        >
                            <option value="all">Seluruh Laptop di Inventaris ({{ totalDevices }} perangkat)</option>
                            <option value="room" v-if="rooms.length > 0">Berdasarkan Ruangan (DHCP Subnet)</option>
                            <option value="group" v-if="groups.length > 0">Grup Perangkat Tertentu</option>
                            <option value="devices">Pilih Perangkat Spesifik Manual</option>
                        </select>
                    </div>

                    <!-- Room Selector -->
                    <div v-if="deployForm.target_type === 'room'">
                        <label class="block text-xs font-semibold text-slate-700 mb-1.5">Pilih Ruangan</label>
                        <select
                            v-model="deployForm.target_room_number"
                            class="w-full rounded-xl border border-slate-200 px-3.5 py-2 text-xs text-slate-800 focus:border-blue-500 focus:ring-2 focus:ring-blue-500/20 transition cursor-pointer"
                        >
                            <option
                                v-for="r in rooms"
                                :key="r.number"
                                :value="r.number"
                            >
                                {{ r.name }} ({{ r.count }} perangkat - {{ r.online_count }} online)
                            </option>
                        </select>
                    </div>

                    <!-- Group Selector -->
                    <div v-if="deployForm.target_type === 'group'">
                        <div class="flex items-center justify-between mb-1.5">
                            <label class="block text-xs font-semibold text-slate-700">Pilih Grup Perangkat Sasaran</label>
                            <span class="text-[11px] text-blue-600 font-semibold" v-if="selectedGroupDevicesCount > 0">
                                Total: {{ selectedGroupDevicesCount }} laptop terpilih
                            </span>
                        </div>
                        <div class="space-y-1.5 max-h-40 overflow-y-auto p-2 border border-slate-200 rounded-xl bg-slate-50/50">
                            <label
                                v-for="g in groups"
                                :key="g.id"
                                class="flex items-center justify-between text-xs text-slate-700 hover:bg-white p-2 rounded-lg cursor-pointer transition border border-transparent hover:border-slate-200"
                            >
                                <div class="flex items-center gap-2">
                                    <input
                                        type="checkbox"
                                        :value="g.id"
                                        v-model="deployForm.target_group_ids"
                                        class="rounded border-slate-300 text-blue-600 focus:ring-blue-500"
                                    />
                                    <span class="font-medium text-slate-800">{{ g.name }}</span>
                                </div>
                                <span class="text-slate-500 font-mono text-[11px] font-semibold">({{ g.devices_count }} perangkat)</span>
                            </label>
                        </div>
                        <p v-if="deployForm.errors.target_group_ids" class="text-xs text-rose-600 font-medium mt-1">
                            {{ deployForm.errors.target_group_ids }}
                        </p>
                    </div>

                    <!-- Specific Devices Selector -->
                    <div v-if="deployForm.target_type === 'devices'">
                        <div class="flex items-center justify-between mb-1.5">
                            <label class="block text-xs font-semibold text-slate-700">Pilih Laptop Sasaran</label>
                            <span class="text-[11px] text-blue-600 font-semibold" v-if="deployForm.target_device_ids.length > 0">
                                {{ deployForm.target_device_ids.length }} laptop terpilih
                            </span>
                        </div>
                        <input
                            v-model="modalDeviceSearch"
                            type="text"
                            placeholder="Cari hostname atau IP..."
                            class="w-full rounded-xl border border-slate-200 px-3 py-1.5 text-xs text-slate-800 placeholder-slate-400 mb-2 focus:border-blue-500 focus:ring-2 focus:ring-blue-500/20 transition"
                        />
                        <div class="space-y-1 max-h-40 overflow-y-auto p-2 border border-slate-200 rounded-xl bg-slate-50/50">
                            <label
                                v-for="d in modalFilteredDevices"
                                :key="d.id"
                                class="flex items-center justify-between p-1.5 hover:bg-white rounded-lg cursor-pointer transition text-xs"
                            >
                                <div class="flex items-center gap-2">
                                    <input
                                        type="checkbox"
                                        :value="d.id"
                                        v-model="deployForm.target_device_ids"
                                        class="rounded border-slate-300 text-blue-600 focus:ring-blue-500"
                                    />
                                    <span class="font-semibold text-slate-800">{{ d.hostname }}</span>
                                    <span class="text-slate-400 text-[11px]">({{ d.ip_address || 'No IP' }})</span>
                                </div>
                                <span
                                    :class="[
                                        'w-2 h-2 rounded-full',
                                        d.connection_status === 'online' ? 'bg-emerald-500' : 'bg-slate-300'
                                    ]"
                                    :title="d.connection_status"
                                ></span>
                            </label>
                        </div>
                        <p v-if="deployForm.errors.target_device_ids" class="text-xs text-rose-600 font-medium mt-1">
                            {{ deployForm.errors.target_device_ids }}
                        </p>
                    </div>

                    <!-- Buttons -->
                    <div class="flex items-center justify-end gap-2.5 pt-3 border-t border-slate-100">
                        <button
                            type="button"
                            @click="showDeployModal = false"
                            class="rounded-xl border border-slate-200 bg-white px-4 py-2 text-xs font-medium text-slate-600 hover:bg-slate-50 transition cursor-pointer"
                        >
                            Batal
                        </button>
                        <button
                            type="submit"
                            :disabled="deployForm.processing"
                            :class="[
                                'inline-flex items-center gap-2 rounded-xl px-5 py-2 text-xs font-semibold text-white shadow-sm transition disabled:opacity-50 cursor-pointer',
                                action === 'block' ? 'bg-rose-600 hover:bg-rose-700' : 'bg-emerald-600 hover:bg-emerald-700'
                            ]"
                        >
                            <svg v-if="deployForm.processing" class="h-3.5 w-3.5 animate-spin" viewBox="0 0 24 24">
                                <circle class="opacity-25" cx="12" cy="12" r="10" stroke="currentColor" stroke-width="4" fill="none" />
                                <path class="opacity-75" fill="currentColor" d="M4 12a8 8 0 018-8v8H4z" />
                            </svg>
                            <span>{{ action === 'block' ? 'Terapkan Pemblokiran' : 'Terapkan Buka Blokir' }}</span>
                        </button>
                    </div>
                </form>
            </div>
        </div>
    </AuthenticatedLayout>
</template>
