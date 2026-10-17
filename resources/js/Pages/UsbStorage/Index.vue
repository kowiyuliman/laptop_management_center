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
        default: () => ({
            total_devices: 0,
            blocked_count: 0,
            unblocked_count: 0,
        }),
    },
});

// Modal State
const showDeployModal = ref(false);
const action = ref('block'); // 'block' | 'unblock'
const deviceSearch = ref('');

const deployForm = useForm({
    action: 'block',
    target_type: props.rooms.length > 0 ? 'room' : 'all',
    target_room_number: props.rooms.length > 0 ? props.rooms[0].number : '',
    target_group_ids: [],
    target_device_ids: [],
});

const openModal = (act = 'block') => {
    action.value = act;
    deployForm.action = act;
    deviceSearch.value = '';
    showDeployModal.value = true;
};

const submitDeploy = () => {
    deployForm.action = action.value;
    deployForm.post('/usb-storage/deploy', {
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
    <AuthenticatedLayout title="Proteksi Port & Penyimpanan USB">
        <Head title="Proteksi Port & Penyimpanan USB - Laptop Management Center" />

        <div class="space-y-6 max-w-7xl mx-auto">
            <!-- Header Actions -->
            <div class="flex flex-col lg:flex-row lg:items-center lg:justify-between gap-4">
                <div>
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
                <div class="flex items-center gap-2 flex-wrap">
                    <button
                        @click="openModal('block')"
                        type="button"
                        class="inline-flex items-center gap-1.5 px-3.5 py-2.5 bg-rose-600 hover:bg-rose-700 active:scale-95 text-white rounded-xl text-xs font-semibold shadow-xs transition cursor-pointer"
                    >
                        <svg class="w-4 h-4" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                            <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M12 15v2m-6 4h12a2 2 0 002-2v-6a2 2 0 00-2-2H6a2 2 0 00-2 2v6a2 2 0 002 2zm10-10V7a4 4 0 00-8 0v4h8z" />
                        </svg>
                        <span>Blokir Penyimpanan USB</span>
                    </button>

                    <button
                        @click="openModal('unblock')"
                        type="button"
                        class="inline-flex items-center gap-1.5 px-3.5 py-2.5 bg-emerald-50 hover:bg-emerald-100 text-emerald-700 border border-emerald-200 rounded-xl text-xs font-semibold shadow-xs transition cursor-pointer"
                    >
                        <svg class="w-4 h-4" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                            <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M8 11V7a4 4 0 118 0m-4 8v2m-6 4h12a2 2 0 002-2v-6a2 2 0 00-2-2H6a2 2 0 00-2 2v6a2 2 0 002 2z" />
                        </svg>
                        <span>Buka Blokir (Kembali Normal)</span>
                    </button>
                </div>
            </div>

            <!-- Metric Summary Cards -->
            <div class="grid grid-cols-2 gap-3 sm:grid-cols-4">
                <div class="rounded-2xl border border-slate-200/80 bg-white p-4 shadow-xs">
                    <div class="flex items-center justify-between">
                        <span class="text-xs font-medium text-slate-500">Total Laptop</span>
                        <div class="flex h-8 w-8 items-center justify-center rounded-xl bg-blue-50 text-blue-600">
                            <svg class="h-4 w-4" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                                <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M9.75 17L9 20l-1 1h8l-1-1-.75-3M3 13h18M5 17h14a2 2 0 002-2V5a2 2 0 00-2-2H5a2 2 0 00-2 2v10a2 2 0 002 2z" />
                            </svg>
                        </div>
                    </div>
                    <p class="mt-2 text-2xl font-black text-slate-900">{{ stats.total_devices }}</p>
                    <p class="text-[11px] text-slate-400 mt-0.5">Perangkat terdaftar</p>
                </div>

                <div class="rounded-2xl border border-rose-100 bg-rose-50/40 p-4 shadow-xs">
                    <div class="flex items-center justify-between">
                        <span class="text-xs font-medium text-rose-700">Storage Diblokir</span>
                        <div class="flex h-8 w-8 items-center justify-center rounded-xl bg-rose-100 text-rose-600">
                            <svg class="h-4 w-4" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                                <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M12 15v2m-6 4h12a2 2 0 002-2v-6a2 2 0 00-2-2H6a2 2 0 00-2 2v6a2 2 0 002 2zm10-10V7a4 4 0 00-8 0v4h8z" />
                            </svg>
                        </div>
                    </div>
                    <p class="mt-2 text-2xl font-black text-rose-900">{{ stats.blocked_count }}</p>
                    <p class="text-[11px] text-rose-600 mt-0.5">HDD/Flashdisk mati total</p>
                </div>

                <div class="rounded-2xl border border-emerald-100 bg-emerald-50/40 p-4 shadow-xs">
                    <div class="flex items-center justify-between">
                        <span class="text-xs font-medium text-emerald-700">Storage Normal</span>
                        <div class="flex h-8 w-8 items-center justify-center rounded-xl bg-emerald-100 text-emerald-600">
                            <svg class="h-4 w-4" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                                <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M8 11V7a4 4 0 118 0m-4 8v2m-6 4h12a2 2 0 002-2v-6a2 2 0 00-2-2H6a2 2 0 00-2 2v6a2 2 0 002 2z" />
                            </svg>
                        </div>
                    </div>
                    <p class="mt-2 text-2xl font-black text-emerald-900">{{ stats.unblocked_count }}</p>
                    <p class="text-[11px] text-emerald-600 mt-0.5">Akses penyimpanan terbuka</p>
                </div>

                <div class="rounded-2xl border border-blue-100 bg-blue-50/40 p-4 shadow-xs">
                    <div class="flex items-center justify-between">
                        <span class="text-xs font-medium text-blue-700">Mouse & Keyboard</span>
                        <div class="flex h-8 w-8 items-center justify-center rounded-xl bg-blue-100 text-blue-600">
                            <svg class="h-4 w-4" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                                <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M5 13l4 4L19 7" />
                            </svg>
                        </div>
                    </div>
                    <p class="mt-2 text-2xl font-black text-blue-900">100%</p>
                    <p class="text-[11px] text-blue-600 mt-0.5">Selalu aktif & berfungsi</p>
                </div>
            </div>

            <!-- Educational Security Callout -->
            <div class="rounded-2xl border border-blue-100 bg-gradient-to-r from-blue-50/70 via-indigo-50/50 to-slate-50 p-5 shadow-xs">
                <div class="flex items-start gap-3.5">
                    <div class="flex h-10 w-10 shrink-0 items-center justify-center rounded-xl bg-blue-600 text-white shadow-xs">
                        <svg class="h-5 w-5" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                            <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M13 16h-1v-4h-1m1-4h.01M21 12a9 9 0 11-18 0 9 9 0 0118 0z" />
                        </svg>
                    </div>
                    <div class="text-xs text-slate-700 leading-relaxed">
                        <h3 class="font-bold text-slate-900 text-sm">Bagaimana Cara Kerja Proteksi Port USB LMC?</h3>
                        <p class="mt-1">
                            Sistem Windows memisahkan driver <span class="font-bold text-slate-900">USB Mass Storage (USBSTOR)</span> untuk penyimpanan dan driver <span class="font-bold text-slate-900">HID (Human Interface Device)</span> untuk mouse/keyboard.
                        </p>
                        <ul class="mt-2 space-y-1 list-disc list-inside text-slate-600">
                            <li><span class="font-semibold text-rose-700">Saat Diblokir:</span> Flashdisk, USB Harddisk, SSD Eksternal, dan Card Reader tidak akan dibaca oleh Windows untuk mencegah kebocoran data.</li>
                            <li><span class="font-semibold text-emerald-700">Periferal Aman:</span> Mouse USB, Dongle Wireless Mouse, Keyboard USB, Webcam, dan Printer USB <span class="font-bold text-slate-900">tetap berjalan 100% normal tanpa terganggu sama sekali</span>.</li>
                        </ul>
                    </div>
                </div>
            </div>

            <!-- Deployments Table -->
            <div class="bg-white rounded-2xl border border-slate-200/90 shadow-2xs overflow-hidden">
                <div class="p-5 border-b border-slate-100 flex items-center justify-between">
                    <div>
                        <h2 class="text-sm font-bold text-slate-900 tracking-tight">Riwayat Deployment Kebijakan USB Storage</h2>
                        <p class="text-xs text-slate-400 mt-0.5">Daftar operasi pemblokiran maupun pembukaan blokir yang telah dikirim ke perangkat laptop.</p>
                    </div>
                    <Link href="/deployments" class="text-xs font-semibold text-blue-600 hover:text-blue-500">
                        Lihat Semua Deployment &rarr;
                    </Link>
                </div>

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
                                v-for="dep in recentDeployments.data"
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

                            <tr v-if="recentDeployments.data.length === 0">
                                <td colspan="6" class="py-12 text-center text-slate-400">
                                    Belum ada deployment kebijakan USB Storage. Silakan klik tombol "Blokir Penyimpanan USB" di atas untuk memulai.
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
                        <label class="block text-xs font-semibold text-slate-700 mb-1.5">Pilih Grup Perangkat</label>
                        <div class="space-y-1.5 max-h-36 overflow-y-auto p-2 border border-slate-200 rounded-xl bg-slate-50/50">
                            <label
                                v-for="g in groups"
                                :key="g.id"
                                class="flex items-center gap-2 text-xs text-slate-700 hover:bg-white p-1.5 rounded-lg cursor-pointer transition"
                            >
                                <input
                                    type="checkbox"
                                    :value="g.id"
                                    v-model="deployForm.target_group_ids"
                                    class="rounded border-slate-300 text-blue-600 focus:ring-blue-500"
                                />
                                <span class="font-medium">{{ g.name }}</span>
                                <span class="text-slate-400 text-[11px]">({{ g.devices_count }} perangkat)</span>
                            </label>
                        </div>
                    </div>

                    <!-- Specific Devices Selector -->
                    <div v-if="deployForm.target_type === 'devices'">
                        <label class="block text-xs font-semibold text-slate-700 mb-1.5">Pilih Laptop Sasaran</label>
                        <input
                            v-model="deviceSearch"
                            type="text"
                            placeholder="Cari hostname atau IP..."
                            class="w-full rounded-xl border border-slate-200 px-3 py-1.5 text-xs text-slate-800 placeholder-slate-400 mb-2 focus:border-blue-500 focus:ring-2 focus:ring-blue-500/20 transition"
                        />
                        <div class="space-y-1 max-h-40 overflow-y-auto p-2 border border-slate-200 rounded-xl bg-slate-50/50">
                            <label
                                v-for="d in filteredDevices"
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
                        <p class="text-[11px] text-slate-400 mt-1">Terpilih: {{ deployForm.target_device_ids.length }} perangkat</p>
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

