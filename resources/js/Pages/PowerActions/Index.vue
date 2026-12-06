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
    stats: {
        type: Object,
        default: () => ({}),
    },
});

// Modal State
const showDeployModal = ref(false);
const action = ref('shutdown'); // 'shutdown' | 'restart' | 'cancel_schedule'
const mode = ref('immediate');   // 'immediate' | 'schedule' | 'cancel_schedule'
const countdownSeconds = ref(60);
const scheduledTime = ref('22:00');
const scheduledDays = ref('daily');
const force = ref(true);
const cancelTarget = ref('all');
const customMessage = ref('');
const deviceSearch = ref('');

const deployForm = useForm({
    action: 'shutdown',
    mode: 'immediate',
    countdown_seconds: 60,
    message: '',
    scheduled_time: '22:00',
    scheduled_days: 'daily',
    force: true,
    cancel_target: 'all',
    target_type: props.rooms.length > 0 ? 'room' : 'all',
    target_room_number: props.rooms.length > 0 ? props.rooms[0].number : '',
    target_group_ids: [],
    target_device_ids: [],
});

const defaultMessage = computed(() => {
    const actName = action.value === 'restart' ? 'Restart' : 'Shutdown';
    return `PEMBERITAHUAN IT: Laptop ini dijadwalkan akan ${actName} otomatis dalam ${countdownSeconds.value} detik. Harap segera simpan (save) seluruh pekerjaan Anda.`;
});

const openModal = (initialAction = 'shutdown', initialMode = 'immediate') => {
    action.value = initialAction;
    mode.value = initialMode;
    deployForm.action = initialAction;
    deployForm.mode = initialMode;

    if (initialAction === 'cancel_schedule') {
        mode.value = 'cancel_schedule';
        deployForm.mode = 'cancel_schedule';
        cancelTarget.value = 'all';
        deployForm.cancel_target = 'all';
    }

    customMessage.value = defaultMessage.value;
    showDeployModal.value = true;
};

const setCountdown = (secs) => {
    countdownSeconds.value = secs;
    deployForm.countdown_seconds = secs;
    customMessage.value = defaultMessage.value;
};

const setAction = (act) => {
    action.value = act;
    deployForm.action = act;
    if (act === 'cancel_schedule') {
        mode.value = 'cancel_schedule';
        deployForm.mode = 'cancel_schedule';
    } else if (mode.value === 'cancel_schedule') {
        mode.value = 'immediate';
        deployForm.mode = 'immediate';
    }
    customMessage.value = defaultMessage.value;
};

const setMode = (m) => {
    mode.value = m;
    deployForm.mode = m;
};

const submitDeploy = () => {
    deployForm.action = action.value;
    deployForm.mode = mode.value;
    deployForm.countdown_seconds = countdownSeconds.value;
    deployForm.scheduled_time = scheduledTime.value;
    deployForm.scheduled_days = scheduledDays.value;
    deployForm.force = force.value;
    deployForm.cancel_target = cancelTarget.value;
    deployForm.message = customMessage.value || defaultMessage.value;

    deployForm.post('/power-actions/deploy', {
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
    <AuthenticatedLayout title="Jadwal Restart & Shutdown">
        <Head title="Jadwal Restart & Shutdown - Laptop Management Center" />

        <div class="space-y-6 max-w-7xl mx-auto">
            <!-- Header Section -->
            <div class="flex flex-col lg:flex-row lg:items-center lg:justify-between gap-4">
                <div>
                    <h1 class="text-xl font-bold text-slate-900 tracking-tight flex items-center gap-2">
                        <svg class="w-6 h-6 text-blue-600" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                            <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M12 8v4l3 3m6-3a9 9 0 11-18 0 9 9 0 0118 0z" />
                        </svg>
                        <span>Jadwal Restart & Shutdown Otomatis</span>
                    </h1>
                    <p class="text-xs text-slate-500 mt-1">
                        Kelola jadwal mati/restart rutin harian, eksekusi masal jarak jauh, countdown toleransi, dan pesan resmi peringatan Windows.
                    </p>
                </div>

                <!-- Action Button Trigger Pills -->
                <div class="flex flex-wrap items-center gap-2.5">
                    <button
                        @click="openModal('shutdown', 'immediate')"
                        type="button"
                        class="px-4 py-2 bg-rose-600 hover:bg-rose-700 text-white text-xs font-semibold rounded-xl shadow-xs transition inline-flex items-center gap-2 cursor-pointer"
                    >
                        <svg class="w-4 h-4" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                            <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M18.364 5.636a9 9 0 010 12.728m0 0l-2.829-2.829m2.829 2.829L21 21M15.536 8.464a5 5 0 010 7.072m0 0l-2.829-2.829m-4.243 2.829a4.978 4.978 0 01-1.414-2.83m-1.414 5.658a9 9 0 01-2.167-9.238m7.824-2.167a1 1 0 111.414 1.414m-1.414-1.414L3 3" />
                        </svg>
                        <span>Shutdown Masal</span>
                    </button>

                    <button
                        @click="openModal('restart', 'immediate')"
                        type="button"
                        class="px-4 py-2 bg-blue-600 hover:bg-blue-700 text-white text-xs font-semibold rounded-xl shadow-xs transition inline-flex items-center gap-2 cursor-pointer"
                    >
                        <svg class="w-4 h-4" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                            <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M4 4v5h.582m15.356 2A8.001 8.001 0 004.582 9m0 0H9m11 11v-5h-.581m0 0a8.003 8.003 0 01-15.357-2m15.357 2H15" />
                        </svg>
                        <span>Restart Masal</span>
                    </button>

                    <button
                        @click="openModal('shutdown', 'schedule')"
                        type="button"
                        class="px-4 py-2 bg-indigo-600 hover:bg-indigo-700 text-white text-xs font-semibold rounded-xl shadow-xs transition inline-flex items-center gap-2 cursor-pointer"
                    >
                        <svg class="w-4 h-4" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                            <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M8 7V3m8 4V3m-9 8h10M5 21h14a2 2 0 002-2V7a2 2 0 00-2-2H5a2 2 0 00-2 2v12a2 2 0 002 2z" />
                        </svg>
                        <span>Atur Jadwal Rutin</span>
                    </button>

                    <button
                        @click="openModal('cancel_schedule', 'cancel_schedule')"
                        type="button"
                        class="px-3.5 py-2 bg-white hover:bg-slate-50 border border-slate-300 text-slate-700 text-xs font-semibold rounded-xl shadow-2xs transition inline-flex items-center gap-1.5 cursor-pointer"
                        title="Batalkan jadwal rutin atau countdown aktif di laptop target"
                    >
                        <svg class="w-4 h-4 text-slate-500" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                            <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M6 18L18 6M6 6l12 12" />
                        </svg>
                        <span>Hapus / Batalkan Jadwal</span>
                    </button>
                </div>
            </div>

            <!-- Stats Overview Cards -->
            <div class="grid grid-cols-2 md:grid-cols-4 gap-3.5">
                <div class="p-4 rounded-2xl bg-white border border-slate-200/90 shadow-2xs">
                    <span class="block text-[11px] font-bold uppercase tracking-wider text-slate-400">Total Laptop</span>
                    <span class="mt-1 block text-2xl font-extrabold text-slate-900">{{ stats.total_devices || totalDevices }}</span>
                    <span class="mt-0.5 block text-[11px] text-slate-500">Terdaftar di MeshCentral</span>
                </div>

                <div class="p-4 rounded-2xl bg-emerald-50/50 border border-emerald-200 shadow-2xs">
                    <span class="block text-[11px] font-bold uppercase tracking-wider text-emerald-600">Laptop Online</span>
                    <span class="mt-1 block text-2xl font-extrabold text-emerald-700">{{ stats.online_count || 0 }}</span>
                    <span class="mt-0.5 block text-[11px] text-emerald-600/80">Siap menerima perintah</span>
                </div>

                <div class="p-4 rounded-2xl bg-slate-50 border border-slate-200/90 shadow-2xs">
                    <span class="block text-[11px] font-bold uppercase tracking-wider text-slate-500">Laptop Offline</span>
                    <span class="mt-1 block text-2xl font-extrabold text-slate-700">{{ stats.offline_count || 0 }}</span>
                    <span class="mt-0.5 block text-[11px] text-slate-500">Tidak terhubung ke jaringan</span>
                </div>

                <div class="p-4 rounded-2xl bg-indigo-50/50 border border-indigo-200 shadow-2xs">
                    <span class="block text-[11px] font-bold uppercase tracking-wider text-indigo-600">Jadwal Rutin Aktif</span>
                    <span class="mt-1 block text-2xl font-extrabold text-indigo-700">{{ stats.scheduled_count || 0 }}</span>
                    <span class="mt-0.5 block text-[11px] text-indigo-600/80">Memiliki task scheduler lokal</span>
                </div>
            </div>

            <!-- Quick Information Banner -->
            <div class="p-4 rounded-2xl bg-blue-50/70 border border-blue-200 flex flex-col md:flex-row md:items-center justify-between gap-3 text-xs text-blue-900">
                <div class="flex items-start gap-3">
                    <div class="p-2 rounded-xl bg-blue-600 text-white shrink-0 mt-0.5">
                        <svg class="w-4 h-4" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                            <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M13 16h-1v-4h-1m1-4h.01M21 12a9 9 0 11-18 0 9 9 0 0118 0z" />
                        </svg>
                    </div>
                    <div>
                        <h4 class="font-bold text-blue-950">Bagaimana Kontrol Daya Bekerja Aman Bagi Karyawan?</h4>
                        <p class="text-blue-700 mt-0.5">
                            Setiap perintah menyertakan <strong>countdown waktu simpan</strong> (default 60 detik) dan <strong>dialog peringatan resmi Windows</strong>. Karyawan memiliki waktu untuk menyimpan pekerjaan, lalu <strong>Force Flag (/f)</strong> menjamin aplikasi yang hang/tertahan akan ditutup tuntas agar laptop tidak tertinggal menyala.
                        </p>
                    </div>
                </div>
            </div>

            <!-- Recent Deployments Table -->
            <div class="bg-white rounded-2xl border border-slate-200/90 shadow-2xs overflow-hidden">
                <div class="p-4.5 border-b border-slate-100 flex items-center justify-between">
                    <div>
                        <h2 class="text-sm font-bold text-slate-900 tracking-tight">Riwayat Eksekusi Kontrol Daya Terakhir</h2>
                        <p class="text-xs text-slate-500 mt-0.5">Daftar operasi restart, shutdown, dan pengaturan jadwal daya yang pernah dideploy.</p>
                    </div>
                </div>

                <div class="overflow-x-auto">
                    <table class="w-full text-left border-collapse">
                        <thead>
                            <tr class="bg-slate-50/80 border-b border-slate-200 text-[11px] font-bold uppercase tracking-wider text-slate-500">
                                <th class="py-3 px-6">Judul Operasi / Kebijakan</th>
                                <th class="py-3 px-6">Tipe Aksi</th>
                                <th class="py-3 px-6">Target Sasaran</th>
                                <th class="py-3 px-6">Status Eksekusi</th>
                                <th class="py-3 px-6">Rasio Berhasil</th>
                                <th class="py-3 px-6">Waktu Eksekusi</th>
                                <th class="py-3 px-6 text-right">Aksi</th>
                            </tr>
                        </thead>
                        <tbody class="divide-y divide-slate-100 text-xs">
                            <tr v-for="d in recentDeployments.data" :key="d.id" class="hover:bg-slate-50/60 transition">
                                <td class="py-3.5 px-6 font-semibold text-slate-900">
                                    {{ d.title }}
                                    <div class="text-[10px] text-slate-400 font-normal">
                                        Dibuat oleh: {{ d.creator?.name || 'Administrator' }}
                                    </div>
                                </td>

                                <td class="py-3.5 px-6">
                                    <span
                                        :class="[
                                            'px-2.5 py-0.5 rounded-full text-[10px] font-bold uppercase',
                                            d.payload?.action === 'restart' ? 'bg-blue-100 text-blue-800' :
                                            d.payload?.action === 'cancel_schedule' ? 'bg-slate-100 text-slate-700' :
                                            'bg-rose-100 text-rose-800'
                                        ]"
                                    >
                                        {{ d.payload?.action === 'restart' ? 'Restart' : (d.payload?.action === 'cancel_schedule' ? 'Batalkan Jadwal' : 'Shutdown') }}
                                    </span>
                                    <span class="block text-[10px] text-slate-400 mt-0.5">
                                        {{ d.payload?.mode === 'schedule' ? ('pk ' + d.payload?.scheduled_time) : (d.payload?.countdown_seconds + 's toleransi') }}
                                    </span>
                                </td>

                                <td class="py-3.5 px-6 capitalize text-slate-600">
                                    {{ d.target_type === 'all' ? 'Semua Laptop' : d.target_type }}
                                </td>

                                <td class="py-3.5 px-6">
                                    <span
                                        :class="[
                                            'px-2.5 py-0.5 rounded-full text-[10px] font-bold uppercase tracking-wider',
                                            d.status === 'succeeded' ? 'bg-emerald-100 text-emerald-800' :
                                            d.status === 'failed' ? 'bg-rose-100 text-rose-800' :
                                            d.status === 'partial' ? 'bg-amber-100 text-amber-800' :
                                            d.status === 'running' ? 'bg-blue-100 text-blue-800 animate-pulse' :
                                            'bg-slate-100 text-slate-700'
                                        ]"
                                    >
                                        {{ d.status }}
                                    </span>
                                </td>

                                <td class="py-3.5 px-6 font-mono text-slate-700">
                                    {{ d.succeeded_items || 0 }} / {{ d.total_items || 0 }} Laptop
                                </td>

                                <td class="py-3.5 px-6 text-slate-500 text-[11px]">
                                    {{ formatTimeAgo(d.created_at) }}
                                </td>

                                <td class="py-3.5 px-6 text-right">
                                    <Link
                                        :href="'/deployments/' + d.id"
                                        class="px-2.5 py-1 bg-slate-100 hover:bg-slate-200 text-slate-700 text-xs font-semibold rounded-lg transition"
                                    >
                                        Lihat Detail
                                    </Link>
                                </td>
                            </tr>

                            <tr v-if="!recentDeployments.data || recentDeployments.data.length === 0">
                                <td colspan="7" class="py-12 text-center text-slate-400">
                                    Belum ada riwayat operasi kontrol daya. Silakan gunakan tombol di atas untuk memulai.
                                </td>
                            </tr>
                        </tbody>
                    </table>
                </div>

                <div v-if="recentDeployments.links && recentDeployments.links.length > 3" class="p-4 border-t border-slate-100">
                    <Pagination :links="recentDeployments.links" />
                </div>
            </div>
        </div>

        <!-- DEPLOY POWER ACTION MODAL -->
        <div v-if="showDeployModal" class="fixed inset-0 z-50 flex items-center justify-center p-4 bg-slate-900/40 backdrop-blur-xs">
            <div class="bg-white rounded-2xl shadow-xl border border-slate-200 w-full max-w-xl overflow-hidden max-h-[90vh] flex flex-col animate-in fade-in zoom-in-95 duration-150">
                <!-- Modal Header -->
                <div class="px-5 py-4 border-b border-slate-100 flex items-center justify-between shrink-0 bg-slate-50/70">
                    <div>
                        <h3 class="text-sm font-bold text-slate-900">
                            {{ action === 'cancel_schedule' ? 'Batalkan Jadwal & Proses Daya' : (mode === 'schedule' ? 'Atur Jadwal Rutin Otomatis' : 'Eksekusi Kontrol Daya Masal') }}
                        </h3>
                        <p class="text-[11px] text-slate-500 mt-0.5">
                            Konfigurasikan perintah daya dan target perangkat sasaran
                        </p>
                    </div>
                    <button
                        @click="showDeployModal = false"
                        type="button"
                        class="p-1 rounded-lg text-slate-400 hover:text-slate-600 hover:bg-slate-200/60 transition cursor-pointer"
                    >
                        <svg class="w-5 h-5" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                            <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M6 18L18 6M6 6l12 12" />
                        </svg>
                    </button>
                </div>

                <!-- Modal Body Form -->
                <form @submit.prevent="submitDeploy" class="p-5 space-y-4 overflow-y-auto flex-1 text-xs">
                    <!-- Pilihan Aksi: Shutdown / Restart / Cancel Schedule -->
                    <div class="space-y-1.5">
                        <label class="block font-bold text-slate-700">Pilih Aksi Daya</label>
                        <div class="grid grid-cols-3 gap-2">
                            <button
                                @click.prevent="setAction('shutdown')"
                                type="button"
                                :class="[
                                    'py-2 px-3 rounded-xl border text-center font-semibold transition cursor-pointer flex items-center justify-center gap-1.5',
                                    action === 'shutdown' ? 'border-rose-500 bg-rose-50 text-rose-700' : 'border-slate-200 bg-white text-slate-600 hover:bg-slate-50'
                                ]"
                            >
                                <span class="w-2 h-2 rounded-full bg-rose-500"></span>
                                <span>Shutdown</span>
                            </button>

                            <button
                                @click.prevent="setAction('restart')"
                                type="button"
                                :class="[
                                    'py-2 px-3 rounded-xl border text-center font-semibold transition cursor-pointer flex items-center justify-center gap-1.5',
                                    action === 'restart' ? 'border-blue-500 bg-blue-50 text-blue-700' : 'border-slate-200 bg-white text-slate-600 hover:bg-slate-50'
                                ]"
                            >
                                <span class="w-2 h-2 rounded-full bg-blue-500"></span>
                                <span>Restart</span>
                            </button>

                            <button
                                @click.prevent="setAction('cancel_schedule')"
                                type="button"
                                :class="[
                                    'py-2 px-3 rounded-xl border text-center font-semibold transition cursor-pointer flex items-center justify-center gap-1.5',
                                    action === 'cancel_schedule' ? 'border-slate-700 bg-slate-100 text-slate-900' : 'border-slate-200 bg-white text-slate-600 hover:bg-slate-50'
                                ]"
                            >
                                <span class="w-2 h-2 rounded-full bg-slate-400"></span>
                                <span>Batalkan Jadwal</span>
                            </button>
                        </div>
                    </div>

                    <!-- Pilihan Target Pembatalan (Jika Cancel Schedule) -->
                    <div v-if="action === 'cancel_schedule'" class="p-3.5 bg-slate-50 rounded-xl border border-slate-200 space-y-2">
                        <label class="block font-bold text-slate-700">Pilih Jadwal yang Dibatalkan</label>
                        <div class="grid grid-cols-3 gap-2">
                            <button
                                @click.prevent="cancelTarget = 'all'"
                                type="button"
                                :class="[
                                    'py-2 px-2.5 rounded-xl border text-center font-semibold transition cursor-pointer',
                                    cancelTarget === 'all' ? 'border-slate-800 bg-slate-800 text-white' : 'border-slate-200 bg-white text-slate-600 hover:bg-slate-100'
                                ]"
                            >
                                Semua Jadwal
                            </button>
                            <button
                                @click.prevent="cancelTarget = 'restart'"
                                type="button"
                                :class="[
                                    'py-2 px-2.5 rounded-xl border text-center font-semibold transition cursor-pointer',
                                    cancelTarget === 'restart' ? 'border-amber-600 bg-amber-50 text-amber-800' : 'border-slate-200 bg-white text-slate-600 hover:bg-slate-100'
                                ]"
                            >
                                Hanya Restart
                            </button>
                            <button
                                @click.prevent="cancelTarget = 'shutdown'"
                                type="button"
                                :class="[
                                    'py-2 px-2.5 rounded-xl border text-center font-semibold transition cursor-pointer',
                                    cancelTarget === 'shutdown' ? 'border-rose-600 bg-rose-50 text-rose-800' : 'border-slate-200 bg-white text-slate-600 hover:bg-slate-100'
                                ]"
                            >
                                Hanya Shutdown
                            </button>
                        </div>
                        <p class="text-[11px] text-slate-500">
                            Anda dapat membatalkan jadwal Restart saja, Shutdown saja, atau keduanya sekaligus.
                        </p>
                    </div>

                    <!-- Mode Operasional (Hanya jika bukan Cancel) -->
                    <div v-if="action !== 'cancel_schedule'" class="space-y-1.5">
                        <label class="block font-bold text-slate-700">Mode Operasional</label>
                        <div class="grid grid-cols-2 gap-2">
                            <button
                                @click.prevent="setMode('immediate')"
                                type="button"
                                :class="[
                                    'py-2 px-3 rounded-xl border text-center font-semibold transition cursor-pointer',
                                    mode === 'immediate' ? 'border-blue-500 bg-blue-50 text-blue-700' : 'border-slate-200 bg-white text-slate-600 hover:bg-slate-50'
                                ]"
                            >
                                Eksekusi Segera (Sekarang)
                            </button>
                            <button
                                @click.prevent="setMode('schedule')"
                                type="button"
                                :class="[
                                    'py-2 px-3 rounded-xl border text-center font-semibold transition cursor-pointer',
                                    mode === 'schedule' ? 'border-indigo-500 bg-indigo-50 text-indigo-700' : 'border-slate-200 bg-white text-slate-600 hover:bg-slate-50'
                                ]"
                            >
                                Jadwal Rutin Otomatis
                            </button>
                        </div>
                    </div>

                    <!-- Pengaturan Jam Jadwal (Jika Mode Schedule) -->
                    <div v-if="action !== 'cancel_schedule' && mode === 'schedule'" class="p-3.5 bg-indigo-50/60 rounded-xl border border-indigo-200 space-y-3">
                        <div class="grid grid-cols-2 gap-3">
                            <div>
                                <label class="block font-semibold text-slate-700 mb-1">Jam Eksekusi (Format 24 Jam)</label>
                                <input
                                    v-model="scheduledTime"
                                    type="time"
                                    class="w-full px-3 py-1.5 rounded-lg border border-slate-300 bg-white text-xs font-mono font-bold focus:outline-none focus:ring-2 focus:ring-indigo-500"
                                />
                            </div>
                            <div>
                                <label class="block font-semibold text-slate-700 mb-1">Frekuensi Jadwal</label>
                                <select
                                    v-model="scheduledDays"
                                    class="w-full px-3 py-1.5 rounded-lg border border-slate-300 bg-white text-xs focus:outline-none focus:ring-2 focus:ring-indigo-500"
                                >
                                    <option value="daily">Setiap Hari (Senin - Minggu)</option>
                                    <option value="weekdays">Hari Kerja Saja (Senin - Jumat)</option>
                                </select>
                            </div>
                        </div>
                        <p class="text-[11px] text-indigo-700">
                            Jadwal <strong>Restart</strong> dan <strong>Shutdown</strong> berjalan <strong>terpisah</strong> di Windows Task Scheduler, sehingga Anda bisa mengaktifkan keduanya sekaligus (misal: Restart pk 20:00 lalu Shutdown pk 22:00) dan tetap berjalan saat laptop memakai baterai maupun dicas.
                        </p>
                    </div>

                    <!-- Countdown & Toleransi Waktu Simpan -->
                    <div v-if="action !== 'cancel_schedule'" class="space-y-1.5">
                        <div class="flex items-center justify-between">
                            <label class="block font-bold text-slate-700">Waktu Toleransi Countdown (Detik)</label>
                            <span class="font-mono font-bold text-blue-700">{{ countdownSeconds }} Detik</span>
                        </div>
                        <div class="flex gap-2">
                            <button
                                v-for="s in [30, 60, 120, 300]"
                                :key="s"
                                @click.prevent="setCountdown(s)"
                                type="button"
                                :class="[
                                    'py-1 px-3 rounded-lg border text-xs font-semibold transition cursor-pointer',
                                    countdownSeconds === s ? 'border-blue-500 bg-blue-100/70 text-blue-800' : 'border-slate-200 bg-slate-50 text-slate-600 hover:bg-slate-100'
                                ]"
                            >
                                {{ s }} dtk
                            </button>
                        </div>
                    </div>

                    <!-- Force Flag Checkbox -->
                    <div v-if="action !== 'cancel_schedule'" class="flex items-start gap-2.5 p-3 rounded-xl bg-slate-50 border border-slate-200">
                        <input
                            v-model="force"
                            id="force-check"
                            type="checkbox"
                            class="mt-0.5 rounded text-blue-600 focus:ring-blue-500 h-4 w-4 border-slate-300"
                        />
                        <label for="force-check" class="text-xs text-slate-700 cursor-pointer">
                            <strong class="font-semibold text-slate-900">Aktifkan Opsi Force Flag (/f)</strong>
                            <span class="block text-[11px] text-slate-500 mt-0.5">
                                Menutup paksa aplikasi yang hang / tertahan (seperti dialog "Save As") setelah hitung mundur selesai, menjamin laptop mati tuntas.
                            </span>
                        </label>
                    </div>

                    <!-- Pesan Notifikasi Layar Windows -->
                    <div v-if="action !== 'cancel_schedule'" class="space-y-1.5">
                        <label class="block font-bold text-slate-700">Teks Peringatan Resmi di Layar Pengguna</label>
                        <textarea
                            v-model="customMessage"
                            rows="2"
                            maxlength="450"
                            class="w-full p-2.5 rounded-xl border border-slate-300 text-xs focus:outline-none focus:ring-2 focus:ring-blue-500 font-sans"
                            placeholder="Ketik teks pesan IT yang akan muncul di layar..."
                        ></textarea>
                    </div>

                    <!-- Target Scope Selector -->
                    <div class="space-y-2 pt-2 border-t border-slate-100">
                        <label class="block font-bold text-slate-700">Pilih Sasaran Laptop Target</label>
                        <div class="grid grid-cols-4 gap-1.5">
                            <button
                                @click.prevent="deployForm.target_type = 'all'"
                                type="button"
                                :class="[
                                    'py-1.5 px-2 rounded-lg border text-center font-medium transition cursor-pointer text-[11px]',
                                    deployForm.target_type === 'all' ? 'border-blue-500 bg-blue-50 text-blue-700 font-bold' : 'border-slate-200 bg-white text-slate-600 hover:bg-slate-50'
                                ]"
                            >
                                Semua Laptop
                            </button>
                            <button
                                @click.prevent="deployForm.target_type = 'room'"
                                type="button"
                                :class="[
                                    'py-1.5 px-2 rounded-lg border text-center font-medium transition cursor-pointer text-[11px]',
                                    deployForm.target_type === 'room' ? 'border-blue-500 bg-blue-50 text-blue-700 font-bold' : 'border-slate-200 bg-white text-slate-600 hover:bg-slate-50'
                                ]"
                            >
                                Per Ruangan
                            </button>
                            <button
                                @click.prevent="deployForm.target_type = 'group'"
                                type="button"
                                :class="[
                                    'py-1.5 px-2 rounded-lg border text-center font-medium transition cursor-pointer text-[11px]',
                                    deployForm.target_type === 'group' ? 'border-blue-500 bg-blue-50 text-blue-700 font-bold' : 'border-slate-200 bg-white text-slate-600 hover:bg-slate-50'
                                ]"
                            >
                                Per Grup Divisi
                            </button>
                            <button
                                @click.prevent="deployForm.target_type = 'devices'"
                                type="button"
                                :class="[
                                    'py-1.5 px-2 rounded-lg border text-center font-medium transition cursor-pointer text-[11px]',
                                    deployForm.target_type === 'devices' ? 'border-blue-500 bg-blue-50 text-blue-700 font-bold' : 'border-slate-200 bg-white text-slate-600 hover:bg-slate-50'
                                ]"
                            >
                                Laptop Spesifik
                            </button>
                        </div>

                        <!-- Target Option: Room -->
                        <div v-if="deployForm.target_type === 'room'" class="pt-1">
                            <select
                                v-model="deployForm.target_room_number"
                                class="w-full p-2 rounded-xl border border-slate-300 text-xs focus:ring-2 focus:ring-blue-500"
                            >
                                <option v-for="r in rooms" :key="r.number" :value="r.number">
                                    {{ r.name }} ({{ r.count }} laptop terdaftar, {{ r.online_count }} online)
                                </option>
                            </select>
                        </div>

                        <!-- Target Option: Groups -->
                        <div v-if="deployForm.target_type === 'group'" class="pt-1 space-y-1.5 max-h-36 overflow-y-auto border border-slate-200 rounded-xl p-2.5 bg-slate-50">
                            <label
                                v-for="grp in groups"
                                :key="grp.id"
                                class="flex items-center gap-2 p-1.5 rounded-lg hover:bg-white transition cursor-pointer text-xs"
                            >
                                <input
                                    type="checkbox"
                                    :value="grp.id"
                                    v-model="deployForm.target_group_ids"
                                    class="rounded text-blue-600 focus:ring-blue-500"
                                />
                                <span class="font-medium text-slate-800">{{ grp.name }}</span>
                                <span class="text-[10px] text-slate-400">({{ grp.devices_count || 0 }} laptop)</span>
                            </label>
                        </div>

                        <!-- Target Option: Specific Devices -->
                        <div v-if="deployForm.target_type === 'devices'" class="pt-1 space-y-2">
                            <input
                                v-model="deviceSearch"
                                type="text"
                                placeholder="Cari hostname atau IP laptop..."
                                class="w-full px-3 py-1.5 rounded-lg border border-slate-300 text-xs focus:ring-2 focus:ring-blue-500"
                            />
                            <div class="max-h-40 overflow-y-auto border border-slate-200 rounded-xl p-2.5 bg-slate-50 space-y-1">
                                <label
                                    v-for="d in filteredDevices"
                                    :key="d.id"
                                    class="flex items-center justify-between p-1.5 rounded-lg hover:bg-white transition cursor-pointer text-xs"
                                >
                                    <div class="flex items-center gap-2">
                                        <input
                                            type="checkbox"
                                            :value="d.id"
                                            v-model="deployForm.target_device_ids"
                                            class="rounded text-blue-600 focus:ring-blue-500"
                                        />
                                        <span class="font-semibold text-slate-900">{{ d.hostname }}</span>
                                        <span class="font-mono text-[10px] text-slate-500">{{ d.ip_address }}</span>
                                    </div>
                                    <span
                                        :class="[
                                            'px-1.5 py-0.2 rounded text-[10px] font-bold uppercase',
                                            d.connection_status === 'online' ? 'bg-emerald-100 text-emerald-800' : 'bg-slate-200 text-slate-600'
                                        ]"
                                    >
                                        {{ d.connection_status }}
                                    </span>
                                </label>
                            </div>
                            <p class="text-[11px] text-slate-500">
                                Terpilih: <strong>{{ deployForm.target_device_ids.length }}</strong> laptop.
                            </p>
                        </div>
                    </div>

                    <!-- Modal Actions -->
                    <div class="pt-3 border-t border-slate-100 flex items-center justify-end gap-2.5">
                        <button
                            @click="showDeployModal = false"
                            type="button"
                            class="px-4 py-2 border border-slate-300 hover:bg-slate-100 text-slate-700 font-semibold rounded-xl transition cursor-pointer"
                        >
                            Batal
                        </button>
                        <button
                            type="submit"
                            :disabled="deployForm.processing"
                            :class="[
                                'px-5 py-2 text-white font-semibold rounded-xl shadow-xs transition flex items-center gap-2 cursor-pointer',
                                action === 'shutdown' ? 'bg-rose-600 hover:bg-rose-700' :
                                action === 'restart' ? 'bg-blue-600 hover:bg-blue-700' :
                                'bg-slate-800 hover:bg-slate-900'
                            ]"
                        >
                            <svg v-if="deployForm.processing" class="w-4 h-4 animate-spin" fill="none" viewBox="0 0 24 24">
                                <circle class="opacity-25" cx="12" cy="12" r="10" stroke="currentColor" stroke-width="4"></circle>
                                <path class="opacity-75" fill="currentColor" d="M4 12a8 8 0 018-8V0C5.373 0 0 5.373 0 12h4zm2 5.291A7.962 7.962 0 014 12H0c0 3.042 1.135 5.824 3 7.938l3-2.647z"></path>
                            </svg>
                            <span>{{ deployForm.processing ? 'Memproses...' : 'Deploy Perintah Sekarang' }}</span>
                        </button>
                    </div>
                </form>
            </div>
        </div>
    </AuthenticatedLayout>
</template>

