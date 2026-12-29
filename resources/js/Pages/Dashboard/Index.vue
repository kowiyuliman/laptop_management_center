<script setup>
import { computed, ref } from 'vue';
import { Head, Link, router } from '@inertiajs/vue3';
import AuthenticatedLayout from '@/Layouts/AuthenticatedLayout.vue';
import ComplianceTrendChart from '@/Components/ComplianceTrendChart.vue';

const props = defineProps({
    totalDevices: Number,
    onlineDevices: Number,
    offlineDevices: Number,
    onlinePercentage: Number,
    lastSync: Object,
    deployments: Array,
    totalDeployments: Number,
    activeDeployments: Number,
    succeededDeployments: Number,
    failedDeployments: Number,
    recentAudits: Array,
    wallpapersCount: Number,
    profilesCount: Number,
    groupsCount: Number,
    deviceGroups: {
        type: Array,
        default: () => [],
    },
    deviceComplianceMatrix: {
        type: Array,
        default: () => [],
    },
    complianceSummary: {
        type: Object,
        default: () => ({}),
    },
    complianceTrend: {
        type: Object,
        default: () => ({ labels: [], series: [] }),
    },
    complianceScanPendingCount: {
        type: Number,
        default: 0,
    },
});

const matrixSearch = ref('');
const matrixGroupFilter = ref('all');
const matrixRoomFilter = ref('all');
const matrixStatusFilter = ref('all');
const matrixConfigFilter = ref('all');
const currentPage = ref(1);
const perPage = 15;
const scanningAll = ref(false);
const scanningDeviceId = ref(null);

const scanAllOnline = () => {
    if (scanningAll.value) return;
    scanningAll.value = true;
    router.post('/dashboard/scan-all', {}, {
        preserveScroll: true,
        onFinish: () => {
            scanningAll.value = false;
        },
    });
};

const stopComplianceScan = () => {
    router.post('/dashboard/scan-stop', {}, {
        preserveScroll: true,
    });
};

const scanSingleDevice = (deviceId) => {
    if (scanningDeviceId.value !== null) return;
    scanningDeviceId.value = deviceId;
    router.post(`/dashboard/scan/${deviceId}`, {}, {
        preserveScroll: true,
        onFinish: () => {
            scanningDeviceId.value = null;
        },
    });
};

const availableGroups = computed(() => {
    if (Array.isArray(props.deviceGroups) && props.deviceGroups.length > 0) {
        return props.deviceGroups;
    }
    const map = new Map();
    for (const d of props.deviceComplianceMatrix) {
        for (const gName of (d.groups || [])) {
            map.set(gName, (map.get(gName) || 0) + 1);
        }
    }
    return Array.from(map.entries())
        .sort((a, b) => a[0].localeCompare(b[0]))
        .map(([name, count]) => ({ id: name, name, devices_count: count }));
});

const hasUngroupedDevices = computed(() =>
    props.deviceComplianceMatrix.some((d) => !d.groups || d.groups.length === 0)
);

const availableRooms = computed(() => {
    const rooms = new Set();
    for (const d of props.deviceComplianceMatrix) {
        if (d.room_number) rooms.add(d.room_number);
    }
    return Array.from(rooms).sort((a, b) => Number(a) - Number(b));
});

const filteredMatrix = computed(() => {
    const q = matrixSearch.value.trim().toLowerCase();
    return props.deviceComplianceMatrix.filter((d) => {
        if (q) {
            const matchHost = (d.hostname || '').toLowerCase().includes(q);
            const matchIp = (d.ip_address || '').toLowerCase().includes(q);
            const matchRoom = (d.room_name || '').toLowerCase().includes(q);
            const matchGroup = (d.groups || []).some((g) => String(g).toLowerCase().includes(q));
            if (!matchHost && !matchIp && !matchRoom && !matchGroup) return false;
        }
        if (matrixGroupFilter.value !== 'all') {
            if (matrixGroupFilter.value === 'ungrouped') {
                if (d.groups && d.groups.length > 0) return false;
            } else {
                const targetVal = String(matrixGroupFilter.value);
                const matchById = (d.group_ids || []).some((id) => String(id) === targetVal);
                const matchByName = (d.groups || []).some((g) => String(g) === targetVal);
                if (!matchById && !matchByName) return false;
            }
        }
        if (matrixRoomFilter.value !== 'all' && String(d.room_number || '') !== String(matrixRoomFilter.value)) {
            return false;
        }
        if (matrixStatusFilter.value !== 'all' && d.connection_status !== matrixStatusFilter.value) {
            return false;
        }
        if (matrixConfigFilter.value === 'missing_password' && d.password?.status === 'configured') return false;
        if (matrixConfigFilter.value === 'missing_wallpaper' && d.wallpaper?.status === 'configured') return false;
        if (matrixConfigFilter.value === 'missing_restart' && d.restart_schedule?.status === 'active') return false;
        if (matrixConfigFilter.value === 'missing_shutdown' && d.shutdown_schedule?.status === 'active') return false;
        if (matrixConfigFilter.value === 'missing_lock' && d.screen_lock?.status === 'active') return false;
        if (matrixConfigFilter.value === 'missing_usb' && d.usb_storage?.status === 'blocked') return false;
        return true;
    });
});

const totalPages = computed(() => Math.max(1, Math.ceil(filteredMatrix.value.length / perPage)));
const paginatedMatrix = computed(() => {
    const page = Math.min(currentPage.value, totalPages.value);
    const start = (page - 1) * perPage;
    return filteredMatrix.value.slice(start, start + perPage);
});

const resetFilters = () => {
    matrixSearch.value = '';
    matrixGroupFilter.value = 'all';
    matrixRoomFilter.value = 'all';
    matrixStatusFilter.value = 'all';
    matrixConfigFilter.value = 'all';
    currentPage.value = 1;
};

const badgeClass = (state, type) => {
    if (!state) return 'bg-slate-100 text-slate-500 border-slate-200';
    const s = state.status;
    if (s === 'failed') return 'bg-rose-50 text-rose-700 border-rose-200';
    if (s === 'none') return 'bg-slate-100 text-slate-500 border-slate-200';
    if (type === 'password') {
        if (s === 'configured') return 'bg-emerald-50 text-emerald-700 border-emerald-200';
        if (s === 'cleared') return 'bg-amber-50 text-amber-700 border-amber-200';
    }
    if (type === 'wallpaper') {
        if (s === 'configured') return 'bg-emerald-50 text-emerald-700 border-emerald-200';
        if (s === 'removed') return 'bg-amber-50 text-amber-700 border-amber-200';
    }
    if (type === 'restart' || type === 'shutdown') {
        if (s === 'active') return 'bg-indigo-50 text-indigo-700 border-indigo-200';
        if (s === 'cancelled') return 'bg-slate-100 text-slate-500 border-slate-200';
    }
    if (type === 'screen_lock') {
        if (s === 'active') return 'bg-emerald-50 text-emerald-700 border-emerald-200';
        if (s === 'disabled') return 'bg-amber-50 text-amber-700 border-amber-200';
    }
    if (type === 'usb_storage') {
        if (s === 'blocked') return 'bg-emerald-50 text-emerald-700 border-emerald-200';
        if (s === 'unblocked') return 'bg-amber-50 text-amber-700 border-amber-200';
    }
    return 'bg-slate-100 text-slate-500 border-slate-200';
};

// ApexCharts Donut Chart Options (TailAdmin Style)
const donutSeries = computed(() => [props.onlineDevices || 0, props.offlineDevices || 0]);
const donutOptions = computed(() => ({
    chart: {
        type: 'donut',
        fontFamily: 'Inter, sans-serif',
    },
    colors: ['#10b981', '#94a3b8'],
    labels: ['Online', 'Offline'],
    legend: {
        position: 'bottom',
        fontFamily: 'Inter, sans-serif',
        fontSize: '12px',
    },
    dataLabels: {
        enabled: false,
    },
    stroke: {
        width: 0,
    },
    plotOptions: {
        pie: {
            donut: {
                size: '72%',
                labels: {
                    show: true,
                    total: {
                        show: true,
                        label: 'Total Unit',
                        fontSize: '12px',
                        color: '#64748b',
                        formatter: () => `${props.totalDevices || 0}`
                    }
                }
            }
        }
    }
}));

const formatNumber = (num) => new Intl.NumberFormat('id-ID').format(num || 0);

const formatDate = (dateString) => {
    if (!dateString) return '—';
    const date = new Date(dateString);
    return date.toLocaleDateString('id-ID', {
        day: 'numeric',
        month: 'short',
        year: 'numeric',
        hour: '2-digit',
        minute: '2-digit'
    });
};
</script>

<template>
    <Head title="Dashboard Overview" />

    <AuthenticatedLayout title="Dashboard Overview">
        <div class="space-y-6">
            <!-- TailAdmin Metric KPI Cards Grid -->
            <div class="grid grid-cols-1 gap-4 sm:grid-cols-2 lg:grid-cols-4">
                <!-- Total Devices -->
                <div class="rounded-2xl border border-slate-200/80 bg-white p-5 shadow-2xs hover:shadow-sm transition">
                    <div class="flex items-center justify-between">
                        <div>
                            <p class="text-[11px] font-bold uppercase tracking-wider text-slate-500">Total Perangkat</p>
                            <h3 class="mt-2 text-2xl font-black text-slate-900 tracking-tight">{{ formatNumber(totalDevices) }}</h3>
                            <p class="mt-1 text-[11px] text-slate-400">Terdaftar di LMC</p>
                        </div>
                        <div class="flex h-12 w-12 items-center justify-center rounded-xl bg-blue-50 text-blue-600">
                            <svg class="h-6 w-6" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                                <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M9.75 17L9 20l-1 1h8l-1-1-.75-3M3 13h18M5 17h14a2 2 0 002-2V5a2 2 0 00-2-2H5a2 2 0 00-2 2v10a2 2 0 002 2z" />
                            </svg>
                        </div>
                    </div>
                </div>

                <!-- Online Devices -->
                <div class="rounded-2xl border border-slate-200/80 bg-white p-5 shadow-2xs hover:shadow-sm transition">
                    <div class="flex items-center justify-between">
                        <div>
                            <p class="text-[11px] font-bold uppercase tracking-wider text-slate-500">Online</p>
                            <h3 class="mt-2 text-2xl font-black text-emerald-600 tracking-tight">{{ formatNumber(onlineDevices) }}</h3>
                            <p class="mt-1 text-[11px] text-slate-500 font-medium">{{ onlinePercentage }}% aktif terkoneksi</p>
                        </div>
                        <div class="flex h-12 w-12 items-center justify-center rounded-xl bg-emerald-50 text-emerald-600">
                            <svg class="h-6 w-6" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                                <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M5.636 18.364a9 9 0 010-12.728m12.728 0a9 9 0 010 12.728m-9.9-2.828a5 5 0 010-7.07m7.072 0a5 5 0 010 7.07M13 12a1 1 0 11-2 0 1 1 0 012 0z" />
                            </svg>
                        </div>
                    </div>
                </div>

                <!-- Deployments Succeeded -->
                <div class="rounded-2xl border border-slate-200/80 bg-white p-5 shadow-2xs hover:shadow-sm transition">
                    <div class="flex items-center justify-between">
                        <div>
                            <p class="text-[11px] font-bold uppercase tracking-wider text-slate-500">Berhasil</p>
                            <h3 class="mt-2 text-2xl font-black text-blue-600 tracking-tight">{{ formatNumber(succeededDeployments) }}</h3>
                            <p class="mt-1 text-[11px] text-slate-400">Deployment Sukses 100%</p>
                        </div>
                        <div class="flex h-12 w-12 items-center justify-center rounded-xl bg-blue-50 text-blue-600">
                            <svg class="h-6 w-6" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                                <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M9 12l2 2 4-4m6 2a9 9 0 11-18 0 9 9 0 0118 0z" />
                            </svg>
                        </div>
                    </div>
                </div>

                <!-- Gagal / Tertunda -->
                <div class="rounded-2xl border border-slate-200/80 bg-white p-5 shadow-2xs hover:shadow-sm transition">
                    <div class="flex items-center justify-between">
                        <div>
                            <p class="text-[11px] font-bold uppercase tracking-wider text-slate-500">Gagal / Tertunda</p>
                            <h3 class="mt-2 text-2xl font-black text-amber-600 tracking-tight">{{ formatNumber(failedDeployments) }}</h3>
                            <p class="mt-1 text-[11px] text-slate-400">Perlu Dicek / Retry</p>
                        </div>
                        <div class="flex h-12 w-12 items-center justify-center rounded-xl bg-amber-50 text-amber-600">
                            <svg class="h-6 w-6" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                                <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M12 9v2m0 4h.01m-6.938 4h13.856c1.54 0 2.502-1.667 1.732-3L13.732 4c-.77-1.333-2.694-1.333-3.464 0L3.34 16c-.77 1.333.192 3 1.732 3z" />
                            </svg>
                        </div>
                    </div>
                </div>
            </div>

            <!-- Infrastructure Banner (Blue Theme) -->
            <div class="flex flex-col md:flex-row items-start md:items-center justify-between gap-4 rounded-2xl border border-blue-400/30 bg-gradient-to-r from-[#1976D2] to-[#2196F3] p-6 text-white shadow-md shadow-blue-500/10">
                <div class="flex items-center gap-4">
                    <div class="flex h-12 w-12 items-center justify-center rounded-xl border border-white/25 bg-white/20 text-white shrink-0">
                        <svg class="h-6 w-6" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                            <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M5 12h14M5 12a2 2 0 01-2-2V6a2 2 0 012-2h14a2 2 0 012 2v4a2 2 0 01-2 2M5 12a2 2 0 00-2 2v4a2 2 0 002 2h14a2 2 0 002-2v-4a2 2 0 00-2-2m-2-4h.01M17 16h.01" />
                        </svg>
                    </div>
                    <div>
                        <h4 class="flex items-center gap-2 text-sm font-bold">
                            <span>MeshCentral Infrastructure Transport</span>
                            <span class="inline-flex items-center rounded-full border border-white/30 bg-white/20 px-2 py-0.5 text-[10px] font-bold uppercase text-white">
                                OPERATIONAL
                            </span>
                        </h4>
                        <p class="mt-1 text-xs text-blue-100">
                            Sinkronisasi Terakhir: <strong class="text-white">{{ lastSync ? (lastSync.finished_at || 'Baru saja') : 'Belum Pernah' }}</strong> 
                            · Terproses: <strong class="text-white">{{ lastSync?.records_processed || 0 }} unit laptop</strong>
                        </p>
                    </div>
                </div>
                <div class="flex items-center gap-3">
                    <Link 
                        href="/devices" 
                        class="inline-flex items-center gap-1.5 rounded-xl bg-white px-4 py-2 text-xs font-bold text-[#1976D2] transition hover:bg-blue-50 shadow-xs"
                    >
                        <span>Buka Device Inventory</span>
                        <svg class="h-3.5 w-3.5" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                            <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M9 5l7 7-7 7" />
                        </svg>
                    </Link>
                </div>
            </div>

            <!-- Grafik Penerapan Kebijakan Keamanan Pada Laptop -->
            <ComplianceTrendChart
                :trend="complianceTrend"
                :total-devices="totalDevices || 0"
                :online-devices="onlineDevices || 0"
                :scanning-all="scanningAll"
                :scan-pending-count="complianceScanPendingCount || 0"
                @scan-all="scanAllOnline"
                @stop-scan="stopComplianceScan"
            />

            <!-- Matriks Status Konfigurasi Laptop (Detail Per Laptop) -->
            <div class="rounded-2xl border border-slate-200/80 bg-white shadow-2xs overflow-hidden">
                <div class="p-6 border-b border-slate-100 space-y-4">
                    <div>
                        <h3 class="text-sm font-bold text-slate-900">Detail Konfigurasi Per Laptop</h3>
                        <p class="text-xs text-slate-500 mt-0.5">
                            Cari, filter, dan audit kondisi konfigurasi pada masing-masing unit laptop.
                        </p>
                    </div>

                    <!-- Filter Bar -->
                    <div class="grid grid-cols-1 sm:grid-cols-2 lg:grid-cols-6 gap-2.5">
                        <input
                            v-model="matrixSearch"
                            @input="currentPage = 1"
                            type="text"
                            placeholder="Cari hostname, IP, atau grup..."
                            class="lg:col-span-2 px-3.5 py-2 rounded-xl bg-slate-50 border border-slate-200 text-xs focus:bg-white focus:outline-none focus:ring-2 focus:ring-blue-500"
                        />
                        <select
                            v-model="matrixGroupFilter"
                            @change="currentPage = 1"
                            class="px-3 py-2 rounded-xl bg-slate-50 border border-slate-200 text-xs focus:bg-white focus:outline-none focus:ring-2 focus:ring-blue-500"
                        >
                            <option value="all">Semua Grup MeshCentral</option>
                            <option v-for="grp in availableGroups" :key="grp.id" :value="String(grp.id)">
                                {{ grp.name }} ({{ grp.devices_count ?? 0 }})
                            </option>
                            <option v-if="hasUngroupedDevices" value="ungrouped">Tanpa Grup</option>
                        </select>
                        <select
                            v-model="matrixRoomFilter"
                            @change="currentPage = 1"
                            class="px-3 py-2 rounded-xl bg-slate-50 border border-slate-200 text-xs focus:bg-white focus:outline-none focus:ring-2 focus:ring-blue-500"
                        >
                            <option value="all">Semua Ruangan</option>
                            <option v-for="room in availableRooms" :key="room" :value="room">Ruangan {{ room }}</option>
                        </select>
                        <select
                            v-model="matrixStatusFilter"
                            @change="currentPage = 1"
                            class="px-3 py-2 rounded-xl bg-slate-50 border border-slate-200 text-xs focus:bg-white focus:outline-none focus:ring-2 focus:ring-blue-500"
                        >
                            <option value="all">Semua Koneksi</option>
                            <option value="online">Online Saja</option>
                            <option value="offline">Offline Saja</option>
                        </select>
                        <select
                            v-model="matrixConfigFilter"
                            @change="currentPage = 1"
                            class="px-3 py-2 rounded-xl bg-slate-50 border border-slate-200 text-xs focus:bg-white focus:outline-none focus:ring-2 focus:ring-blue-500"
                        >
                            <option value="all">Semua Konfigurasi</option>
                            <option value="missing_password">Belum Pasang Password</option>
                            <option value="missing_wallpaper">Belum Pasang Wallpaper</option>
                            <option value="missing_restart">Belum Jadwal Restart</option>
                            <option value="missing_shutdown">Belum Jadwal Shutdown</option>
                            <option value="missing_lock">Belum Auto Lock</option>
                            <option value="missing_usb">USB Belum Terblokir</option>
                        </select>
                    </div>
                </div>

                <div class="overflow-x-auto">
                    <table class="w-full text-left border-collapse">
                        <thead>
                            <tr class="bg-slate-50/80 border-b border-slate-200 text-[11px] font-bold uppercase tracking-wider text-slate-500">
                                <th class="py-3 px-4">Laptop</th>
                                <th class="py-3 px-3">Koneksi</th>
                                <th class="py-3 px-3">Password</th>
                                <th class="py-3 px-3">Wallpaper</th>
                                <th class="py-3 px-3">Jadwal Restart</th>
                                <th class="py-3 px-3">Jadwal Shutdown</th>
                                <th class="py-3 px-3">Auto Lock</th>
                                <th class="py-3 px-3">Block USB</th>
                                <th class="py-3 px-4 text-right">Audit</th>
                            </tr>
                        </thead>
                        <tbody class="divide-y divide-slate-100 text-xs">
                            <tr v-if="paginatedMatrix.length === 0">
                                <td colspan="9" class="py-10 text-center text-slate-400">
                                    Tidak ada laptop yang sesuai dengan filter.
                                    <button @click="resetFilters" type="button" class="ml-1 text-blue-600 font-semibold hover:underline">Reset Filter</button>
                                </td>
                            </tr>
                            <tr v-for="dev in paginatedMatrix" :key="dev.id" class="hover:bg-slate-50/70 transition">
                                <td class="py-3 px-4">
                                    <Link :href="`/devices/${dev.id}`" class="font-bold text-slate-900 hover:text-blue-600 block">
                                        {{ dev.hostname }}
                                    </Link>
                                    <div class="mt-0.5 flex flex-wrap items-center gap-1.5 text-[11px] text-slate-400">
                                        <span class="font-mono">
                                            {{ dev.ip_address || '—' }}<template v-if="dev.room_name"> · {{ dev.room_name }}</template>
                                        </span>
                                        <span
                                            v-for="grpName in (dev.groups || [])"
                                            :key="grpName"
                                            class="inline-flex items-center rounded bg-blue-50 px-1.5 py-0.5 text-[10px] font-semibold text-blue-700 border border-blue-100"
                                        >
                                            {{ grpName }}
                                        </span>
                                    </div>
                                </td>
                                <td class="py-3 px-3">
                                    <span
                                        :class="[
                                            'inline-flex items-center gap-1.5 px-2 py-0.5 rounded-full text-[10px] font-bold uppercase',
                                            dev.connection_status === 'online' ? 'bg-emerald-100 text-emerald-800' : 'bg-slate-200 text-slate-600'
                                        ]"
                                    >
                                        <span :class="['w-1.5 h-1.5 rounded-full', dev.connection_status === 'online' ? 'bg-emerald-500' : 'bg-slate-400']"></span>
                                        {{ dev.connection_status === 'online' ? 'Online' : 'Offline' }}
                                    </span>
                                </td>
                                <td class="py-3 px-3">
                                    <span :class="['inline-block px-2 py-0.5 rounded-md border text-[11px] font-semibold', badgeClass(dev.password, 'password')]">
                                        {{ dev.password?.label || 'Belum' }}
                                    </span>
                                    <span v-if="dev.password?.detail" class="block text-[10px] text-slate-400 mt-0.5 truncate max-w-[120px]">
                                        {{ dev.password.detail }}
                                    </span>
                                </td>
                                <td class="py-3 px-3">
                                    <span :class="['inline-block px-2 py-0.5 rounded-md border text-[11px] font-semibold', badgeClass(dev.wallpaper, 'wallpaper')]">
                                        {{ dev.wallpaper?.label || 'Belum' }}
                                    </span>
                                    <span v-if="dev.wallpaper?.detail" class="block text-[10px] text-slate-400 mt-0.5 truncate max-w-[120px]">
                                        {{ dev.wallpaper.detail }}
                                    </span>
                                </td>
                                <td class="py-3 px-3">
                                    <span :class="['inline-block px-2 py-0.5 rounded-md border text-[11px] font-semibold', badgeClass(dev.restart_schedule, 'restart')]">
                                        {{ dev.restart_schedule?.label || 'Belum' }}
                                    </span>
                                    <span v-if="dev.restart_schedule?.detail" class="block text-[10px] text-slate-400 mt-0.5">
                                        {{ dev.restart_schedule.detail }}
                                    </span>
                                </td>
                                <td class="py-3 px-3">
                                    <span :class="['inline-block px-2 py-0.5 rounded-md border text-[11px] font-semibold', badgeClass(dev.shutdown_schedule, 'shutdown')]">
                                        {{ dev.shutdown_schedule?.label || 'Belum' }}
                                    </span>
                                    <span v-if="dev.shutdown_schedule?.detail" class="block text-[10px] text-slate-400 mt-0.5">
                                        {{ dev.shutdown_schedule.detail }}
                                    </span>
                                </td>
                                <td class="py-3 px-3">
                                    <span :class="['inline-block px-2 py-0.5 rounded-md border text-[11px] font-semibold', badgeClass(dev.screen_lock, 'screen_lock')]">
                                        {{ dev.screen_lock?.label || 'Belum' }}
                                    </span>
                                </td>
                                <td class="py-3 px-3">
                                    <span :class="['inline-block px-2 py-0.5 rounded-md border text-[11px] font-semibold', badgeClass(dev.usb_storage, 'usb_storage')]">
                                        {{ dev.usb_storage?.label || 'Belum' }}
                                    </span>
                                </td>
                                <td class="py-3 px-4 text-right">
                                    <button
                                        @click="scanSingleDevice(dev.id)"
                                        :disabled="dev.connection_status !== 'online' || scanningDeviceId !== null"
                                        type="button"
                                        class="inline-flex items-center gap-1 px-2.5 py-1 rounded-lg border border-slate-200 bg-white hover:bg-slate-50 text-[11px] font-semibold text-slate-700 disabled:opacity-40 disabled:cursor-not-allowed transition cursor-pointer"
                                        :title="dev.connection_status === 'online' ? 'Scan kondisi aktual di Windows' : 'Laptop sedang offline'"
                                    >
                                        <svg :class="['w-3 h-3 text-blue-600', scanningDeviceId === dev.id ? 'animate-spin' : '']" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                                            <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M4 4v5h.582m15.356 2A8.001 8.001 0 004.582 9m0 0H9m11 11v-5h-.581m0 0a8.003 8.003 0 01-15.357-2m15.357 2H15" />
                                        </svg>
                                        <span>{{ scanningDeviceId === dev.id ? '...' : 'Scan' }}</span>
                                    </button>
                                </td>
                            </tr>
                        </tbody>
                    </table>
                </div>

                <!-- Pagination Footer -->
                <div class="px-6 py-3 border-t border-slate-100 bg-slate-50/50 flex flex-col sm:flex-row sm:items-center sm:justify-between gap-2 text-xs text-slate-500">
                    <span>
                        Menampilkan <strong>{{ paginatedMatrix.length }}</strong> dari <strong>{{ filteredMatrix.length }}</strong> laptop
                    </span>
                    <div v-if="totalPages > 1" class="flex items-center gap-1.5">
                        <button
                            @click="currentPage = Math.max(1, currentPage - 1)"
                            :disabled="currentPage <= 1"
                            type="button"
                            class="px-2.5 py-1 rounded-lg border border-slate-200 bg-white text-slate-700 font-semibold disabled:opacity-40 hover:bg-slate-50 transition"
                        >
                            &laquo; Prev
                        </button>
                        <span class="px-2 font-semibold text-slate-700">Hal {{ currentPage }} / {{ totalPages }}</span>
                        <button
                            @click="currentPage = Math.min(totalPages, currentPage + 1)"
                            :disabled="currentPage >= totalPages"
                            type="button"
                            class="px-2.5 py-1 rounded-lg border border-slate-200 bg-white text-slate-700 font-semibold disabled:opacity-40 hover:bg-slate-50 transition"
                        >
                            Next &raquo;
                        </button>
                    </div>
                </div>
            </div>

            <!-- Two-Column Grid: Deployments & Timeline -->
            <div class="grid grid-cols-1 lg:grid-cols-3 gap-6">
                <!-- Recent Deployments (2 Columns) -->
                <div class="lg:col-span-2 rounded-2xl border border-slate-200/80 bg-white p-6 shadow-2xs">
                    <div class="flex items-center justify-between border-b border-slate-100 pb-4 mb-4">
                        <div>
                            <h3 class="text-sm font-bold text-slate-900">Deployment Terbaru</h3>
                            <p class="text-xs text-slate-500 mt-0.5">Status pekerjaan konfigurasi massal pada laptop Windows</p>
                        </div>
                        <Link href="/deployments" class="text-xs font-semibold text-blue-600 hover:text-blue-700">
                            Lihat Semua &rarr;
                        </Link>
                    </div>

                    <div v-if="!deployments || deployments.length === 0" class="py-12 text-center text-xs text-slate-400">
                        Belum ada deployment yang dijalankan. Mulai melalui 
                        <Link href="/wallpapers" class="text-blue-600 font-semibold underline">Wallpaper Center</Link> atau 
                        <Link href="/power-profiles" class="text-blue-600 font-semibold underline">Power & Sleep</Link>.
                    </div>

                    <div v-else class="space-y-3">
                        <div 
                            v-for="dep in deployments" 
                            :key="dep.id" 
                            class="rounded-xl border border-slate-200/80 bg-slate-50/50 p-4 transition hover:border-blue-300 hover:bg-slate-50"
                        >
                            <div class="mb-2 flex items-center justify-between gap-2">
                                <div class="flex items-center gap-2">
                                    <span 
                                        :class="[
                                            'rounded px-2 py-0.5 text-[9px] font-bold uppercase',
                                            dep.type === 'wallpaper' ? 'bg-purple-100 text-purple-700' : 'bg-amber-100 text-amber-700'
                                        ]"
                                    >
                                        {{ dep.type ? dep.type.replace('_', ' ') : 'Task' }}
                                    </span>
                                    <h4 class="text-xs font-bold text-slate-900 truncate">{{ dep.title }}</h4>
                                </div>
                                <span 
                                    :class="[
                                        'rounded-full px-2.5 py-0.5 text-[10px] font-bold uppercase',
                                        dep.status === 'succeeded' ? 'bg-emerald-100 text-emerald-800' :
                                        dep.status === 'failed' ? 'bg-rose-100 text-rose-800' :
                                        dep.status === 'running' ? 'bg-blue-100 text-blue-800 animate-pulse' :
                                        'bg-slate-200 text-slate-700'
                                    ]"
                                >
                                    {{ dep.status }}
                                </span>
                            </div>

                            <!-- Progress Bar -->
                            <div class="space-y-1.5">
                                <div class="flex justify-between text-[11px] font-medium text-slate-500">
                                    <span>Target: {{ dep.target_count || 0 }} laptop</span>
                                    <span>{{ dep.succeeded_count || 0 }} Sukses · {{ dep.failed_count || 0 }} Gagal ({{ dep.success_rate || 0 }}%)</span>
                                </div>
                                <div class="h-2 w-full overflow-hidden rounded-full bg-slate-200">
                                    <div 
                                        class="h-full rounded-full bg-blue-600 transition-all duration-500"
                                        :style="{ width: `${dep.success_rate || 0}%` }"
                                    ></div>
                                </div>
                            </div>

                            <div class="mt-3 flex items-center justify-between border-t border-slate-200/50 pt-2 text-[10px] text-slate-400">
                                <span>Dibuat: {{ formatDate(dep.created_at) }} oleh {{ dep.creator?.name || 'Admin' }}</span>
                                <Link :href="`/deployments/${dep.id}`" class="font-semibold text-blue-600 hover:underline">
                                    Monitor Rinci &rarr;
                                </Link>
                            </div>
                        </div>
                    </div>
                </div>

                <!-- Recent Audit Trail (1 Column) -->
                <div class="rounded-2xl border border-slate-200/80 bg-white p-6 shadow-2xs">
                    <div class="flex items-center justify-between border-b border-slate-100 pb-4 mb-4">
                        <div>
                            <h3 class="text-sm font-bold text-slate-900">Audit Aktivitas</h3>
                            <p class="text-xs text-slate-500 mt-0.5">Jejak perubahan & persetujuan</p>
                        </div>
                        <Link href="/reports" class="text-xs font-semibold text-blue-600 hover:text-blue-700">
                            Audit &rarr;
                        </Link>
                    </div>

                    <div v-if="!recentAudits || recentAudits.length === 0" class="py-12 text-center text-xs text-slate-400">
                        Belum ada aktivitas tercatat.
                    </div>

                    <div v-else class="flow-root">
                        <ul class="-mb-6">
                            <li v-for="(audit, index) in recentAudits" :key="audit.id" class="relative pb-5">
                                <span 
                                    v-if="index !== recentAudits.length - 1" 
                                    class="absolute left-4 top-4 -ml-px h-full w-0.5 bg-slate-200" 
                                    aria-hidden="true"
                                ></span>
                                <div class="relative flex items-start space-x-3">
                                    <div class="flex h-8 w-8 shrink-0 items-center justify-center rounded-full border border-slate-200 bg-slate-100 text-xs font-bold text-slate-600 uppercase">
                                        {{ audit.action ? audit.action.charAt(0) : 'A' }}
                                    </div>
                                    <div class="min-w-0 flex-1">
                                        <p class="text-xs font-semibold text-slate-900 truncate">{{ audit.action }}</p>
                                        <p class="text-[11px] text-slate-500">Oleh {{ audit.user?.name || 'System' }}</p>
                                        <p class="mt-0.5 text-[10px] text-slate-400">{{ formatDate(audit.created_at) }}</p>
                                    </div>
                                </div>
                            </li>
                        </ul>
                    </div>
                </div>
            </div>
        </div>
    </AuthenticatedLayout>
</template>

