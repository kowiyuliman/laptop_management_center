<script setup>
import { ref, computed } from 'vue';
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
});

// Modal State
const showDeployModal = ref(false);
const action = ref('set'); // 'set' | 'disable'
const timeoutMinutes = ref(5);
const customMinutes = ref('');
const deviceSearch = ref('');

const deployForm = useForm({
    action: 'set',
    timeout_minutes: 5,
    target_type: props.rooms.length > 0 ? 'room' : 'all',
    target_room_number: props.rooms.length > 0 ? props.rooms[0].number : '',
    target_group_ids: [],
    target_device_ids: [],
});

const openModal = (act, mins = 5) => {
    action.value = act;
    deployForm.action = act;
    if (act === 'set') {
        timeoutMinutes.value = mins;
        customMinutes.value = '';
        deployForm.timeout_minutes = mins;
    } else {
        timeoutMinutes.value = 0;
        deployForm.timeout_minutes = 0;
    }
    showDeployModal.value = true;
};

const setPreset = (mins) => {
    timeoutMinutes.value = mins;
    customMinutes.value = '';
    deployForm.timeout_minutes = mins;
};

const onCustomMinutesInput = (val) => {
    const parsed = parseInt(val, 10);
    if (!isNaN(parsed) && parsed > 0) {
        timeoutMinutes.value = parsed;
        deployForm.timeout_minutes = parsed;
    }
};

const submitDeploy = () => {
    deployForm.action = action.value;
    deployForm.timeout_minutes = action.value === 'disable' ? 0 : timeoutMinutes.value;
    deployForm.post('/screen-locks/deploy', {
        onSuccess: () => {
            showDeployModal.value = false;
        },
    });
};

const filteredDevices = computed(() => {
    if (!deviceSearch.value) return props.devices;
    const q = deviceSearch.value.toLowerCase();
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
    <AuthenticatedLayout title="Kebijakan Kunci Layar Otomatis">
        <Head title="Kebijakan Kunci Layar Otomatis - Laptop Management Center" />

        <div class="space-y-6 max-w-7xl mx-auto">
            <!-- Header Actions -->
            <div class="flex flex-col lg:flex-row lg:items-center lg:justify-between gap-4">
                <div>
                    <h1 class="text-xl font-bold text-slate-900 tracking-tight flex items-center gap-2">
                        <svg class="w-6 h-6 text-blue-600" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                            <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M12 15v2m-6 4h12a2 2 0 002-2v-6a2 2 0 00-2-2H6a2 2 0 00-2 2v6a2 2 0 002 2zm10-10V7a4 4 0 00-8 0v4h8z" />
                        </svg>
                        <span>Kebijakan Kunci Layar Otomatis (Screen Lock Policy)</span>
                    </h1>
                    <p class="text-xs text-slate-500 mt-1">
                        Atur durasi idle laptop sebelum layar otomatis terkunci (Lock Workstation) tanpa membuat perangkat sleep. Laptop tetap online dan tugas background tidak terhenti.
                    </p>
                </div>
                <div class="flex items-center gap-2 flex-wrap">
                    <button
                        @click="openModal('set', 5)"
                        type="button"
                        class="inline-flex items-center gap-1.5 px-3.5 py-2.5 bg-blue-600 hover:bg-blue-700 text-white rounded-xl text-xs font-semibold shadow-xs transition"
                    >
                        <svg class="w-4 h-4" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                            <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M12 8v4l3 3m6-3a9 9 0 11-18 0 9 9 0 0118 0z" />
                        </svg>
                        <span>Atur Waktu Auto-Lock</span>
                    </button>

                    <button
                        @click="openModal('disable', 0)"
                        type="button"
                        class="inline-flex items-center gap-1.5 px-3.5 py-2.5 bg-rose-50 hover:bg-rose-100 text-rose-700 border border-rose-200 rounded-xl text-xs font-semibold shadow-xs transition"
                    >
                        <svg class="w-4 h-4" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                            <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M18.364 18.364A9 9 0 005.636 5.636m12.728 12.728A9 9 0 015.636 5.636m12.728 12.728L5.636 5.636" />
                        </svg>
                        <span>Hapus / Reset Waktu Lock</span>
                    </button>
                </div>
            </div>

            <!-- Deployments Table -->
            <div class="bg-white rounded-2xl border border-slate-200/90 shadow-2xs overflow-hidden">
                <div class="p-5 border-b border-slate-100 flex items-center justify-between">
                    <div>
                        <h2 class="text-sm font-bold text-slate-900 tracking-tight">Riwayat Deployment Kebijakan Kunci Layar</h2>
                        <p class="text-xs text-slate-400 mt-0.5">Daftar operasi penerapan durasi kunci otomatis maupun penonaktifan yang telah dikirim ke perangkat.</p>
                    </div>
                    <Link href="/deployments" class="text-xs font-semibold text-blue-600 hover:text-blue-500">
                        Lihat Semua Deployment &rarr;
                    </Link>
                </div>

                <div class="overflow-x-auto">
                    <table class="w-full text-left text-xs">
                        <thead>
                            <tr class="bg-slate-50/80 text-slate-500 font-semibold border-b border-slate-100 text-[11px] uppercase tracking-wider">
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
                            <tr
                                v-for="dep in recentDeployments.data"
                                :key="dep.id"
                                class="hover:bg-slate-50/60 transition"
                            >
                                <td class="py-3.5 px-5">
                                    <div class="flex items-center gap-2.5">
                                        <div
                                            :class="[
                                                'p-2 rounded-xl shrink-0',
                                                dep.payload?.action === 'disable' ? 'bg-rose-50 text-rose-600' : 'bg-blue-50 text-blue-600'
                                            ]"
                                        >
                                            <svg v-if="dep.payload?.action === 'disable'" class="w-4 h-4" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                                                <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M18.364 18.364A9 9 0 005.636 5.636m12.728 12.728A9 9 0 015.636 5.636m12.728 12.728L5.636 5.636" />
                                            </svg>
                                            <svg v-else class="w-4 h-4" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                                                <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M12 15v2m-6 4h12a2 2 0 002-2v-6a2 2 0 00-2-2H6a2 2 0 00-2 2v6a2 2 0 002 2zm10-10V7a4 4 0 00-8 0v4h8z" />
                                            </svg>
                                        </div>
                                        <div class="min-w-0">
                                            <div class="font-bold text-slate-900 truncate">{{ dep.title }}</div>
                                            <div class="text-[11px] text-slate-400 font-mono mt-0.5">
                                                <template v-if="dep.payload?.action === 'disable'">
                                                    Auto-Lock Nonaktif (0 Menit)
                                                </template>
                                                <template v-else>
                                                    Idle Limit: {{ dep.payload?.timeout_minutes || 0 }} Menit ({{ (dep.payload?.timeout_minutes || 0) * 60 }} Detik)
                                                </template>
                                            </div>
                                        </div>
                                    </div>
                                </td>

                                <td class="py-3.5 px-4 whitespace-nowrap">
                                    <span
                                        v-if="dep.payload?.action === 'disable'"
                                        class="px-2 py-0.5 rounded text-[10px] font-semibold bg-rose-50 text-rose-700 border border-rose-200"
                                    >
                                        Nonaktifkan
                                    </span>
                                    <span
                                        v-else
                                        class="px-2 py-0.5 rounded text-[10px] font-semibold bg-blue-50 text-blue-700 border border-blue-200"
                                    >
                                        Atur {{ dep.payload?.timeout_minutes }} Menit
                                    </span>
                                </td>

                                <td class="py-3.5 px-4 whitespace-nowrap">
                                    <span class="capitalize font-medium text-slate-800">{{ dep.target_type }}</span>
                                    <span v-if="dep.target_type === 'room'" class="text-[10px] text-blue-600 block">Ruangan</span>
                                </td>

                                <td class="py-3.5 px-4 whitespace-nowrap">
                                    <span class="font-medium text-slate-800">{{ dep.creator?.name || 'System' }}</span>
                                </td>

                                <td class="py-3.5 px-4 whitespace-nowrap">
                                    <div class="flex items-center gap-1.5">
                                        <span
                                            v-if="dep.status === 'succeeded'"
                                            class="inline-flex items-center gap-1 text-emerald-700 font-semibold text-[11px]"
                                        >
                                            <span class="w-1.5 h-1.5 rounded-full bg-emerald-500"></span> Sukses ({{ dep.succeeded_items }}/{{ dep.total_items }})
                                        </span>
                                        <span
                                            v-else-if="dep.status === 'running'"
                                            class="inline-flex items-center gap-1 text-blue-700 font-semibold text-[11px] animate-pulse"
                                        >
                                            <span class="w-1.5 h-1.5 rounded-full bg-blue-500"></span> Memproses...
                                        </span>
                                        <span
                                            v-else-if="dep.status === 'failed'"
                                            class="inline-flex items-center gap-1 text-rose-700 font-semibold text-[11px]"
                                        >
                                            <span class="w-1.5 h-1.5 rounded-full bg-rose-500"></span> Gagal ({{ dep.failed_items }})
                                        </span>
                                        <span
                                            v-else
                                            class="inline-flex items-center gap-1 text-slate-600 text-[11px]"
                                        >
                                            <span class="w-1.5 h-1.5 rounded-full bg-slate-400"></span> {{ dep.status }}
                                        </span>
                                    </div>
                                </td>

                                <td class="py-3.5 px-4 text-slate-400 text-[11px] whitespace-nowrap">
                                    {{ formatTimeAgo(dep.created_at) }}
                                </td>

                                <td class="py-3.5 px-5 text-right whitespace-nowrap">
                                    <Link
                                        :href="`/deployments/${dep.id}`"
                                        class="p-1.5 hover:bg-slate-100 rounded-lg text-slate-500 hover:text-slate-800 transition inline-block"
                                        title="Lihat Detail Deployment"
                                    >
                                        <svg class="w-4 h-4" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                                            <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M9 5l7 7-7 7" />
                                        </svg>
                                    </Link>
                                </td>
                            </tr>

                            <tr v-if="!recentDeployments.data || recentDeployments.data.length === 0">
                                <td colspan="7" class="py-12 text-center text-slate-400">
                                    Belum ada riwayat deployment kebijakan kunci layar.
                                </td>
                            </tr>
                        </tbody>
                    </table>
                </div>

                <div v-if="recentDeployments.total > 10" class="p-4 border-t border-slate-100 flex items-center justify-between">
                    <div class="text-xs text-slate-500">
                        Menampilkan <span class="font-semibold">{{ recentDeployments.from || 0 }}</span> sampai
                        <span class="font-semibold">{{ recentDeployments.to || 0 }}</span> dari
                        <span class="font-semibold">{{ recentDeployments.total || 0 }}</span> deployment
                    </div>
                    <Pagination :links="recentDeployments.links" />
                </div>
            </div>

            <!-- Modal Atur / Hapus Kunci Layar -->
            <div
                v-if="showDeployModal"
                class="fixed inset-0 z-50 flex items-center justify-center p-4 bg-slate-900/60 backdrop-blur-xs"
            >
                <div class="bg-white rounded-2xl border border-slate-200 shadow-2xl max-w-xl w-full p-6 space-y-5 max-h-[90vh] overflow-y-auto">
                    <div class="flex items-center justify-between pb-3 border-b border-slate-100">
                        <div>
                            <h3 class="font-bold text-slate-900 text-base flex items-center gap-2">
                                <svg class="w-5 h-5 text-blue-600" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                                    <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M12 15v2m-6 4h12a2 2 0 002-2v-6a2 2 0 00-2-2H6a2 2 0 00-2 2v6a2 2 0 002 2zm10-10V7a4 4 0 00-8 0v4h8z" />
                                </svg>
                                <span>{{ action === 'set' ? 'Atur Waktu Kunci Layar Otomatis' : 'Hapus / Nonaktifkan Auto-Lock' }}</span>
                            </h3>
                            <p class="text-xs text-slate-500 mt-0.5">Kebijakan akan dikirimkan langsung ke laptop melalui MeshCentral Agent.</p>
                        </div>
                        <button @click="showDeployModal = false" class="text-slate-400 hover:text-slate-600 text-xl font-bold">&times;</button>
                    </div>

                    <!-- Mode Tabs Switcher -->
                    <div class="grid grid-cols-2 gap-1 bg-slate-100 p-1 rounded-xl text-xs font-semibold">
                        <button
                            type="button"
                            @click="openModal('set', timeoutMinutes || 5)"
                            :class="[
                                'py-2 px-3 rounded-lg transition text-center flex items-center justify-center gap-1.5',
                                action === 'set' ? 'bg-white text-blue-700 shadow-xs' : 'text-slate-600 hover:text-slate-900'
                            ]"
                        >
                            <svg class="w-4 h-4" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                                <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M12 8v4l3 3m6-3a9 9 0 11-18 0 9 9 0 0118 0z" />
                            </svg>
                            <span>Atur Waktu Lock (Aktifkan)</span>
                        </button>
                        <button
                            type="button"
                            @click="openModal('disable', 0)"
                            :class="[
                                'py-2 px-3 rounded-lg transition text-center flex items-center justify-center gap-1.5',
                                action === 'disable' ? 'bg-white text-rose-700 shadow-xs' : 'text-slate-600 hover:text-slate-900'
                            ]"
                        >
                            <svg class="w-4 h-4" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                                <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M18.364 18.364A9 9 0 005.636 5.636m12.728 12.728A9 9 0 015.636 5.636m12.728 12.728L5.636 5.636" />
                            </svg>
                            <span>Hapus / Nonaktifkan Lock</span>
                        </button>
                    </div>

                    <form @submit.prevent="submitDeploy" class="space-y-4">
                        <!-- SECTION 1: Waktu (Jika Set) -->
                        <div v-if="action === 'set'" class="space-y-3">
                            <label class="block text-xs font-semibold text-slate-700 uppercase">1. Pilih Durasi Idle Sebelum Terkunci</label>
                            
                            <div class="grid grid-cols-5 gap-2">
                                <button
                                    v-for="mins in [3, 5, 10, 15, 30]"
                                    :key="mins"
                                    type="button"
                                    @click="setPreset(mins)"
                                    :class="[
                                        'py-2.5 px-2 rounded-xl border text-center transition font-semibold text-xs flex flex-col items-center gap-0.5 select-none',
                                        timeoutMinutes === mins && !customMinutes
                                            ? 'border-blue-500 bg-blue-50 text-blue-800 ring-2 ring-blue-500/20'
                                            : 'border-slate-200 bg-slate-50 text-slate-700 hover:bg-slate-100'
                                    ]"
                                >
                                    <span class="text-sm font-bold">{{ mins }}</span>
                                    <span class="text-[10px] text-slate-500">Menit</span>
                                </button>
                            </div>

                            <div class="p-3 bg-slate-50 border border-slate-200 rounded-xl space-y-1.5">
                                <label class="block text-[11px] font-semibold text-slate-700">Atau Masukkan Waktu Kustom (Menit):</label>
                                <div class="flex items-center gap-2">
                                    <input
                                        type="number"
                                        min="1"
                                        max="1440"
                                        v-model="customMinutes"
                                        @input="onCustomMinutesInput($event.target.value)"
                                        placeholder="Contoh: 7 / 20 / 45"
                                        class="w-full px-3 py-2 rounded-xl bg-white border border-slate-300 text-xs focus:outline-none focus:ring-2 focus:ring-blue-500"
                                    />
                                    <span class="text-xs text-slate-500 font-medium shrink-0">Menit</span>
                                </div>
                            </div>

                            <div class="p-3 bg-blue-50 border border-blue-200 rounded-xl flex items-center justify-between text-xs text-blue-950">
                                <span class="font-semibold">Durasi Auto-Lock yang akan Diterapkan:</span>
                                <span class="px-2.5 py-1 bg-white border border-blue-300 rounded-lg font-bold font-mono text-blue-700">
                                    {{ timeoutMinutes }} Menit ({{ timeoutMinutes * 60 }} Detik)
                                </span>
                            </div>
                        </div>

                        <!-- SECTION 1B: Disable Confirmation -->
                        <div v-if="action === 'disable'" class="space-y-2">
                            <div class="p-3.5 bg-rose-50 border border-rose-200 rounded-xl text-xs text-rose-900 space-y-1.5">
                                <div class="font-bold flex items-center gap-1.5 text-rose-700">
                                    <svg class="w-4 h-4" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                                        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M12 9v2m0 4h.01m-6.938 4h13.856c1.54 0 2.502-1.667 1.732-3L13.732 4c-.77-1.333-2.694-1.333-3.464 0L3.34 16c-.77 1.333.192 3 1.732 3z" />
                                    </svg>
                                    <span>Konfirmasi Penonaktifan Kunci Layar Otomatis</span>
                                </div>
                                <p class="text-[11px] leading-relaxed">
                                    Kebijakan <em>Machine Inactivity Limit</em> pada laptop sasaran akan disetel ke <strong>0 (Disabled)</strong>. Layar laptop tidak akan pernah mengunci otomatis saat ditinggal idle.
                                </p>
                            </div>
                        </div>

                        <!-- SECTION 2: Sasaran Target -->
                        <div class="space-y-3 pt-2 border-t border-slate-100">
                            <label class="block text-xs font-semibold text-slate-700 uppercase">2. Sasaran Target Laptop</label>
                            <div class="grid grid-cols-2 sm:grid-cols-4 gap-2">
                                <label
                                    :class="[
                                        'p-2.5 rounded-xl border cursor-pointer transition text-xs flex flex-col items-center text-center gap-1 select-none',
                                        deployForm.target_type === 'room'
                                            ? 'border-blue-500 bg-blue-50 text-blue-900 font-bold ring-2 ring-blue-500/20'
                                            : 'border-slate-200 bg-slate-50 text-slate-700 hover:bg-slate-100'
                                    ]"
                                >
                                    <input type="radio" value="room" v-model="deployForm.target_type" class="hidden" />
                                    <span>Per Ruangan</span>
                                    <span class="text-[10px] text-slate-500 font-normal">Subnet IP</span>
                                </label>

                                <label
                                    :class="[
                                        'p-2.5 rounded-xl border cursor-pointer transition text-xs flex flex-col items-center text-center gap-1 select-none',
                                        deployForm.target_type === 'group'
                                            ? 'border-blue-500 bg-blue-50 text-blue-900 font-bold ring-2 ring-blue-500/20'
                                            : 'border-slate-200 bg-slate-50 text-slate-700 hover:bg-slate-100'
                                    ]"
                                >
                                    <input type="radio" value="group" v-model="deployForm.target_type" class="hidden" />
                                    <span>Per Grup</span>
                                    <span class="text-[10px] text-slate-500 font-normal">Departemen</span>
                                </label>

                                <label
                                    :class="[
                                        'p-2.5 rounded-xl border cursor-pointer transition text-xs flex flex-col items-center text-center gap-1 select-none',
                                        deployForm.target_type === 'devices'
                                            ? 'border-blue-500 bg-blue-50 text-blue-900 font-bold ring-2 ring-blue-500/20'
                                            : 'border-slate-200 bg-slate-50 text-slate-700 hover:bg-slate-100'
                                    ]"
                                >
                                    <input type="radio" value="devices" v-model="deployForm.target_type" class="hidden" />
                                    <span>Pilih Laptop</span>
                                    <span class="text-[10px] text-slate-500 font-normal">Manual</span>
                                </label>

                                <label
                                    :class="[
                                        'p-2.5 rounded-xl border cursor-pointer transition text-xs flex flex-col items-center text-center gap-1 select-none',
                                        deployForm.target_type === 'all'
                                            ? 'border-blue-500 bg-blue-50 text-blue-900 font-bold ring-2 ring-blue-500/20'
                                            : 'border-slate-200 bg-slate-50 text-slate-700 hover:bg-slate-100'
                                    ]"
                                >
                                    <input type="radio" value="all" v-model="deployForm.target_type" class="hidden" />
                                    <span>Semua Laptop</span>
                                    <span class="text-[10px] text-slate-500 font-normal">{{ totalDevices }} unit</span>
                                </label>
                            </div>

                            <!-- Target: Per Ruangan -->
                            <div v-if="deployForm.target_type === 'room'" class="p-3 bg-slate-50 border border-slate-200 rounded-xl space-y-1.5">
                                <label class="block text-[11px] font-semibold text-slate-700">Pilih Ruangan Kantor:</label>
                                <select
                                    v-model="deployForm.target_room_number"
                                    required
                                    class="w-full px-3 py-2 rounded-xl bg-white border border-slate-300 text-xs focus:ring-2 focus:ring-blue-500"
                                >
                                    <option v-for="r in rooms" :key="r.number" :value="r.number">
                                        {{ r.name }} — {{ r.count }} laptop ({{ r.online_count }} online) [IP 192.168.{{ r.number }}.x]
                                    </option>
                                </select>
                            </div>

                            <!-- Target: Per Grup -->
                            <div v-if="deployForm.target_type === 'group'" class="p-3 bg-slate-50 border border-slate-200 rounded-xl space-y-1.5 max-h-40 overflow-y-auto">
                                <p class="text-[11px] font-semibold text-slate-600 mb-1">Centang Grup Sasaran:</p>
                                <label
                                    v-for="grp in groups"
                                    :key="grp.id"
                                    class="flex items-center justify-between text-xs text-slate-700 p-1.5 rounded-lg hover:bg-slate-100 cursor-pointer"
                                >
                                    <span>{{ grp.name }}</span>
                                    <input
                                        type="checkbox"
                                        :value="grp.id"
                                        v-model="deployForm.target_group_ids"
                                        class="rounded text-blue-600 focus:ring-blue-500"
                                    />
                                </label>
                            </div>

                            <!-- Target: Pilih Laptop Tertentu -->
                            <div v-if="deployForm.target_type === 'devices'" class="p-3 bg-slate-50 border border-slate-200 rounded-xl space-y-2">
                                <input
                                    type="text"
                                    v-model="deviceSearch"
                                    placeholder="Cari nama laptop atau IP..."
                                    class="w-full px-3 py-1.5 rounded-lg bg-white border border-slate-300 text-xs focus:outline-none focus:ring-1 focus:ring-blue-500"
                                />
                                <div class="max-h-40 overflow-y-auto space-y-1">
                                    <label
                                        v-for="dev in filteredDevices"
                                        :key="dev.id"
                                        class="flex items-center justify-between text-xs text-slate-800 p-1.5 rounded-lg hover:bg-slate-100 cursor-pointer transition"
                                    >
                                        <div class="flex items-center gap-2 min-w-0">
                                            <input
                                                type="checkbox"
                                                :value="dev.id"
                                                v-model="deployForm.target_device_ids"
                                                class="rounded text-blue-600 focus:ring-blue-500"
                                            />
                                            <span class="font-medium truncate text-slate-800">{{ dev.hostname }}</span>
                                        </div>
                                        <div class="flex items-center gap-2 text-[10px] shrink-0 ml-2">
                                            <span class="font-mono text-slate-400">{{ dev.ip_address || '—' }}</span>
                                            <span
                                                v-if="dev.connection_status === 'online'"
                                                class="inline-flex items-center px-1.5 py-0.5 rounded text-[9px] font-semibold bg-emerald-100 text-emerald-700"
                                            >
                                                Online
                                            </span>
                                            <span
                                                v-else
                                                class="inline-flex items-center px-1.5 py-0.5 rounded text-[9px] font-semibold bg-slate-200 text-slate-600"
                                            >
                                                Offline
                                            </span>
                                        </div>
                                    </label>
                                </div>
                            </div>
                        </div>

                        <!-- Footer Buttons -->
                        <div class="pt-3 flex justify-end gap-3 border-t border-slate-100">
                            <button
                                @click="showDeployModal = false"
                                type="button"
                                class="px-4 py-2 bg-slate-100 text-slate-700 rounded-xl text-xs font-semibold hover:bg-slate-200 transition"
                            >
                                Batal
                            </button>
                            
                            <button
                                v-if="action === 'set'"
                                :disabled="deployForm.processing"
                                type="submit"
                                class="px-4 py-2 bg-blue-600 hover:bg-blue-700 text-white rounded-xl text-xs font-semibold shadow-xs transition"
                            >
                                {{ deployForm.processing ? 'Memproses...' : 'Terapkan Auto-Lock Sekarang' }}
                            </button>
                            <button
                                v-else
                                :disabled="deployForm.processing"
                                type="submit"
                                class="px-4 py-2 bg-rose-600 hover:bg-rose-700 text-white rounded-xl text-xs font-semibold shadow-xs transition"
                            >
                                {{ deployForm.processing ? 'Memproses...' : 'Hapus / Matikan Auto-Lock' }}
                            </button>
                        </div>
                    </form>
                </div>
            </div>
        </div>
    </AuthenticatedLayout>
</template>

