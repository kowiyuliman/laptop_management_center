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
});

// Modal State
const showDeployModal = ref(false);
const actionType = ref('reset_default'); // 'reset_default' | 'set' | 'clear'
const showPassword = ref(true);
const copied = ref(false);
const defaultPass = 'mptb1234';
const deviceSearch = ref('');

const deployForm = useForm({
    action_type: 'reset_default',
    account_type: 'user',
    custom_username: '',
    password: 'mptb1234',
    old_password: '',
    max_password_age_days: 30,
    must_change_at_logon: true,
    user_cannot_change_password: false,
    password_never_expires: false,
    target_type: props.rooms.length > 0 ? 'room' : 'all',
    target_room_number: props.rooms.length > 0 ? props.rooms[0].number : '',
    target_group_ids: [],
    target_device_ids: [],
});

const openModal = (type) => {
    actionType.value = type;
    deployForm.action_type = type;
    deployForm.old_password = '';
    if (type === 'reset_default') {
        deployForm.password = defaultPass;
        deployForm.max_password_age_days = 30;
        deployForm.must_change_at_logon = true;
        deployForm.user_cannot_change_password = false;
        deployForm.password_never_expires = (deployForm.account_type === 'administrator');
    } else if (type === 'update_policy') {
        deployForm.password = '';
        deployForm.max_password_age_days = 60;
        deployForm.must_change_at_logon = false;
        deployForm.user_cannot_change_password = false;
        deployForm.password_never_expires = (deployForm.account_type === 'administrator');
    } else if (type === 'unlock') {
        deployForm.password = '';
        deployForm.must_change_at_logon = false;
        deployForm.user_cannot_change_password = false;
        deployForm.password_never_expires = (deployForm.account_type === 'administrator');
    } else if (type === 'clear') {
        deployForm.password = '';
        deployForm.max_password_age_days = 0;
        deployForm.must_change_at_logon = false;
        deployForm.user_cannot_change_password = false;
        deployForm.password_never_expires = true;
    } else {
        if (!deployForm.password || deployForm.password === defaultPass) {
            generateRandomPassword();
        }
        deployForm.max_password_age_days = 30;
        deployForm.must_change_at_logon = false;
        deployForm.user_cannot_change_password = deployForm.account_type === 'user';
        deployForm.password_never_expires = (deployForm.account_type === 'administrator');
    }
    showDeployModal.value = true;
};

// Automatic expiration handling: User = 30 days (never_expires=false), Administrator = never_expires=true
watch(() => deployForm.account_type, (newVal) => {
    if (newVal === 'administrator') {
        deployForm.password_never_expires = true;
        deployForm.user_cannot_change_password = false;
        deployForm.max_password_age_days = 0;
    } else {
        deployForm.password_never_expires = false;
        deployForm.user_cannot_change_password = true;
        if (deployForm.max_password_age_days === 0) {
            deployForm.max_password_age_days = 30;
        }
    }
});

watch(() => deployForm.max_password_age_days, (val) => {
    if (val === 0) {
        deployForm.password_never_expires = true;
    } else {
        deployForm.password_never_expires = false;
    }
});

const generateRandomPassword = () => {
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
    deployForm.password = pass.split('').sort(() => 0.5 - Math.random()).join('');
};

const copyPassword = () => {
    if (!deployForm.password) return;
    navigator.clipboard.writeText(deployForm.password);
    copied.value = true;
    setTimeout(() => {
        copied.value = false;
    }, 2000);
};

const onMustChangeToggle = () => {
    if (deployForm.must_change_at_logon) {
        deployForm.user_cannot_change_password = false;
    }
};

const onUserCannotChangeToggle = () => {
    if (deployForm.user_cannot_change_password) {
        deployForm.must_change_at_logon = false;
    }
};

// Password Complexity Rules Live Validator
const hasMinLength = computed(() => (deployForm.password || '').length >= 8);
const hasLowerCase = computed(() => /[a-z]/.test(deployForm.password || ''));
const hasUpperCase = computed(() => /[A-Z]/.test(deployForm.password || ''));
const hasNumbers = computed(() => /[0-9]/.test(deployForm.password || ''));
const hasSpecialChars = computed(() => /[^a-zA-Z0-9]/.test(deployForm.password || ''));

const complexityCount = computed(() => {
    let count = 0;
    if (hasLowerCase.value) count++;
    if (hasUpperCase.value) count++;
    if (hasNumbers.value) count++;
    if (hasSpecialChars.value) count++;
    return count;
});

const hasComplexity = computed(() => complexityCount.value >= 3);
const isCustomPasswordValid = computed(() => hasMinLength.value && hasComplexity.value);

const submitDeploy = () => {
    if (actionType.value === 'set' && !isCustomPasswordValid.value) {
        return;
    }
    deployForm.action_type = actionType.value;
    deployForm.post('/passwords/deploy', {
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
</script>

<template>
    <AuthenticatedLayout title="Manajemen Sandi Akun Laptop">
        <Head title="Manajemen Sandi Akun Laptop - Laptop Management Center" />

        <div class="space-y-6 max-w-7xl mx-auto">
            <!-- Header Actions -->
            <div class="flex flex-col lg:flex-row lg:items-center lg:justify-between gap-4">
                <div>
                    <h1 class="text-xl font-bold text-slate-900 tracking-tight flex items-center gap-2">
                        <svg class="w-6 h-6 text-blue-600" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                            <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M15 7a2 2 0 012 2m4 0a6 6 0 01-7.743 5.743L11 17H9v2H7v2H4a1 1 0 01-1-1v-2.586a1 1 0 01.293-.707l5.964-5.964A6 6 0 1121 9z" />
                        </svg>
                        <span>Manajemen Sandi Akun Laptop</span>
                    </h1>
                    <p class="text-xs text-slate-500 mt-1">
                        Kelola dan rotasi kata sandi akun lokal Windows terpusat via MeshCentral. Password default kantor:
                        <code class="bg-blue-50 text-blue-700 px-1.5 py-0.5 rounded font-mono font-bold border border-blue-200">mptb1234</code>.
                    </p>
                </div>
                <div class="flex items-center gap-2 flex-wrap">
                    <!-- Tombol 1: Reset Default -->
                    <button
                        @click="openModal('reset_default')"
                        type="button"
                        class="inline-flex items-center gap-1.5 px-3.5 py-2.5 bg-blue-600 hover:bg-blue-700 text-white rounded-xl text-xs font-semibold shadow-xs transition"
                    >
                        <svg class="w-4 h-4" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                            <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M4 4v5h.582m15.356 2A8.001 8.001 0 004.582 9m0 0H9m11 11v-5h-.581m0 0a8.003 8.003 0 01-15.357-2m15.357 2H15" />
                        </svg>
                        <span>Reset ke Sandi Default (mptb1234)</span>
                    </button>

                    <!-- Tombol 2: Set Sandi Kustom -->
                    <button
                        @click="openModal('set')"
                        type="button"
                        class="inline-flex items-center gap-1.5 px-3.5 py-2.5 bg-white hover:bg-slate-50 text-slate-700 border border-slate-300 rounded-xl text-xs font-semibold shadow-xs transition"
                    >
                        <svg class="w-4 h-4 text-slate-600" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                            <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M15 7a2 2 0 012 2m4 0a6 6 0 01-7.743 5.743L11 17H9v2H7v2H4a1 1 0 01-1-1v-2.586a1 1 0 01.293-.707l5.964-5.964A6 6 0 1121 9z" />
                        </svg>
                        <span>Ubah Sandi Baru</span>
                    </button>

                    <!-- Tombol 3: Ubah Masa Aktif Saja -->
                    <button
                        @click="openModal('update_policy')"
                        type="button"
                        class="inline-flex items-center gap-1.5 px-3.5 py-2.5 bg-indigo-50 hover:bg-indigo-100 text-indigo-700 border border-indigo-200 rounded-xl text-xs font-semibold shadow-xs transition"
                    >
                        <svg class="w-4 h-4 text-indigo-600" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                            <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M12 8v4l3 3m6-3a9 9 0 11-18 0 9 9 0 0118 0z" />
                        </svg>
                        <span>Ubah Masa Aktif</span>
                    </button>

                    <!-- Tombol 4: Buka Kunci Akun (Unlock Only) -->
                    <button
                        @click="openModal('unlock')"
                        type="button"
                        class="inline-flex items-center gap-1.5 px-3.5 py-2.5 bg-emerald-50 hover:bg-emerald-100 text-emerald-700 border border-emerald-200 rounded-xl text-xs font-semibold shadow-xs transition"
                    >
                        <svg class="w-4 h-4 text-emerald-600" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                            <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M8 11V7a4 4 0 118 0m-4 8v2m-6 4h12a2 2 0 002-2v-6a2 2 0 00-2-2H6a2 2 0 00-2 2v6a2 2 0 002 2z" />
                        </svg>
                        <span>Buka Kunci Akun</span>
                    </button>

                    <!-- Tombol 5: Hapus Sandi -->
                    <button
                        @click="openModal('clear')"
                        type="button"
                        class="inline-flex items-center gap-1.5 px-3.5 py-2.5 bg-rose-50 hover:bg-rose-100 text-rose-700 border border-rose-200 rounded-xl text-xs font-semibold shadow-xs transition"
                    >
                        <svg class="w-4 h-4" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                            <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M8 11V7a4 4 0 118 0m-4 8v2m-6 4h12a2 2 0 002-2v-6a2 2 0 00-2-2H6a2 2 0 00-2 2v6a2 2 0 002 2z" />
                        </svg>
                        <span>Hapus Sandi</span>
                    </button>
                </div>
            </div>

            <!-- Info Cards Section -->
            <div class="grid grid-cols-1 md:grid-cols-3 gap-5">
                <!-- Card 1: Kebijakan Sandi Default -->
                <div class="bg-white rounded-2xl border border-slate-200/90 p-5 shadow-2xs relative overflow-hidden">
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
                                <svg class="w-3.5 h-3.5 shrink-0" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                                    <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M13 16h-1v-4h-1m1-4h.01M21 12a9 9 0 11-18 0 9 9 0 0118 0z" />
                                </svg>
                                <span>Wajib ganti password saat login pertama kali</span>
                            </div>
                            <div class="flex items-center gap-1.5 text-slate-500">
                                <svg class="w-3.5 h-3.5 text-emerald-600 shrink-0" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                                    <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M5 13l4 4L19 7" />
                                </svg>
                                <span>User memasukkan sandi baru mereka sendiri</span>
                            </div>
                        </div>
                    </div>
                </div>

                <!-- Card 2: Lupa Password & Reset Instan -->
                <div class="bg-white rounded-2xl border border-slate-200/90 p-5 shadow-2xs relative overflow-hidden">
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
                                <svg class="w-3.5 h-3.5 text-amber-600 shrink-0" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                                    <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M4 4v5h.582m15.356 2A8.001 8.001 0 004.582 9m0 0H9m11 11v-5h-.581m0 0a8.003 8.003 0 01-15.357-2m15.357 2H15" />
                                </svg>
                                <span>Reset langsung dari aplikasi LMC via MeshCentral</span>
                            </div>
                            <div class="flex items-center gap-1.5 text-slate-700 font-medium">
                                <svg class="w-3.5 h-3.5 text-amber-600 shrink-0" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                                    <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M9 12l2 2 4-4m5.618-4.016A11.955 11.955 0 0112 2.944a11.955 11.955 0 01-8.618 3.04A12.02 12.02 0 003 9c0 5.591 3.824 10.29 9 11.622 5.176-1.332 9-6.03 9-11.622 0-1.042-.133-2.052-.382-3.016z" />
                                </svg>
                                <span>Sandi kembali ke default dan user dipaksa ganti baru</span>
                            </div>
                        </div>
                    </div>
                </div>

                <!-- Card 3: Mode Tanpa Password & Administrator -->
                <div class="bg-white rounded-2xl border border-slate-200/90 p-5 shadow-2xs relative overflow-hidden">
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

            <!-- Deployments Table -->
            <div class="bg-white rounded-2xl border border-slate-200/90 shadow-2xs overflow-hidden">
                <div class="p-5 border-b border-slate-100 flex items-center justify-between">
                    <div>
                        <h2 class="text-sm font-bold text-slate-900 tracking-tight">Riwayat Rotasi &amp; Reset Sandi</h2>
                        <p class="text-xs text-slate-400 mt-0.5">Daftar operasi pergantian, reset default, atau penghapusan sandi yang telah diajukan ke laptop.</p>
                    </div>
                    <Link href="/deployments" class="text-xs font-semibold text-blue-600 hover:text-blue-500">
                        Lihat Semua Deployment &rarr;
                    </Link>
                </div>

                <div class="overflow-x-auto">
                    <table class="w-full text-left text-xs">
                        <thead>
                            <tr class="bg-slate-50/80 text-slate-500 font-semibold border-b border-slate-100 text-[11px] uppercase tracking-wider">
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
                                                dep.payload?.action_type === 'clear'
                                                    ? 'bg-rose-50 text-rose-600'
                                                    : dep.payload?.action_type === 'reset_default'
                                                    ? 'bg-blue-50 text-blue-600'
                                                    : 'bg-purple-50 text-purple-600'
                                            ]"
                                        >
                                            <svg v-if="dep.payload?.action_type === 'clear'" class="w-4 h-4" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                                                <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M8 11V7a4 4 0 118 0m-4 8v2m-6 4h12a2 2 0 002-2v-6a2 2 0 00-2-2H6a2 2 0 00-2 2v6a2 2 0 002 2z" />
                                            </svg>
                                            <svg v-else-if="dep.payload?.action_type === 'reset_default'" class="w-4 h-4" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                                                <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M4 4v5h.582m15.356 2A8.001 8.001 0 004.582 9m0 0H9m11 11v-5h-.581m0 0a8.003 8.003 0 01-15.357-2m15.357 2H15" />
                                            </svg>
                                            <svg v-else class="w-4 h-4" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                                                <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M15 7a2 2 0 012 2m4 0a6 6 0 01-7.743 5.743L11 17H9v2H7v2H4a1 1 0 01-1-1v-2.586a1 1 0 01.293-.707l5.964-5.964A6 6 0 1121 9z" />
                                            </svg>
                                        </div>
                                        <div class="min-w-0">
                                            <div class="font-bold text-slate-900 truncate">{{ dep.title }}</div>
                                            <div class="text-[11px] text-slate-500">
                                                Akun: <span class="font-mono font-semibold text-slate-800">{{ dep.payload?.username || 'User' }}</span>
                                            </div>
                                        </div>
                                    </div>
                                </td>

                                <td class="py-3.5 px-4 whitespace-nowrap">
                                    <span
                                        v-if="dep.payload?.action_type === 'reset_default'"
                                        class="inline-flex items-center px-2 py-0.5 rounded text-[10px] font-bold bg-blue-50 text-blue-700 border border-blue-200"
                                    >
                                        Reset Default (mptb1234)
                                    </span>
                                    <span
                                        v-else-if="dep.payload?.action_type === 'clear'"
                                        class="inline-flex items-center px-2 py-0.5 rounded text-[10px] font-bold bg-rose-50 text-rose-700 border border-rose-200"
                                    >
                                        Hapus Sandi
                                    </span>
                                    <span
                                        v-else
                                        class="inline-flex items-center px-2 py-0.5 rounded text-[10px] font-bold bg-purple-50 text-purple-700 border border-purple-200"
                                    >
                                        Ubah Sandi
                                    </span>
                                </td>

                                <td class="py-3.5 px-4 whitespace-nowrap">
                                    <span class="capitalize font-medium text-slate-800">
                                        <template v-if="dep.target_type === 'room'">Per Ruangan</template>
                                        <template v-else-if="dep.target_type === 'all'">Semua Laptop</template>
                                        <template v-else-if="dep.target_type === 'group'">Grup Divisi</template>
                                        <template v-else>Spesifik Laptop</template>
                                    </span>
                                    <div class="text-[11px] text-slate-400">{{ dep.total_items }} laptop target</div>
                                </td>

                                <td class="py-3.5 px-4 whitespace-nowrap">
                                    <div class="font-medium text-slate-800">{{ dep.creator?.name || 'System' }}</div>
                                </td>

                                <td class="py-3.5 px-4 whitespace-nowrap">
                                    <div class="flex items-center gap-1.5">
                                        <span
                                            v-if="dep.status === 'succeeded'"
                                            class="inline-flex items-center gap-1 px-2.5 py-0.5 rounded-full text-[11px] font-semibold bg-emerald-50 text-emerald-700 border border-emerald-200"
                                        >
                                            <span class="w-1.5 h-1.5 rounded-full bg-emerald-500"></span>
                                            Selesai ({{ dep.succeeded_items }}/{{ dep.total_items }})
                                        </span>
                                        <span
                                            v-else-if="dep.status === 'running'"
                                            class="inline-flex items-center gap-1 px-2.5 py-0.5 rounded-full text-[11px] font-semibold bg-blue-50 text-blue-700 border border-blue-200"
                                        >
                                            <span class="w-1.5 h-1.5 rounded-full bg-blue-500 animate-pulse"></span>
                                            Sedang Berjalan
                                        </span>
                                        <span
                                            v-else-if="dep.status === 'failed'"
                                            class="inline-flex items-center gap-1 px-2.5 py-0.5 rounded-full text-[11px] font-semibold bg-rose-50 text-rose-700 border border-rose-200"
                                        >
                                            <span class="w-1.5 h-1.5 rounded-full bg-rose-500"></span> Gagal
                                        </span>
                                        <span
                                            v-else
                                            class="inline-flex items-center gap-1 px-2.5 py-0.5 rounded-full text-[11px] font-semibold bg-slate-100 text-slate-700"
                                        >
                                            {{ dep.status }}
                                        </span>
                                    </div>
                                </td>

                                <td class="py-3.5 px-4 text-slate-500 text-[11px] whitespace-nowrap">
                                    {{ formatDate(dep.created_at) }}
                                </td>

                                <td class="py-3.5 px-5 text-right whitespace-nowrap">
                                    <Link
                                        :href="`/deployments/${dep.id}`"
                                        class="px-3 py-1.5 bg-slate-100 hover:bg-slate-200 text-slate-700 rounded-lg text-xs font-semibold transition inline-block"
                                    >
                                        Detail
                                    </Link>
                                </td>
                            </tr>

                            <tr v-if="!recentDeployments.data || recentDeployments.data.length === 0">
                                <td colspan="7" class="py-12 text-center text-slate-400">
                                    Belum ada riwayat pergantian sandi yang dijalankan.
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

            <!-- Modal Deploy Sandi -->
            <div
                v-if="showDeployModal"
                class="fixed inset-0 z-50 flex items-center justify-center p-4 bg-blue-950/40 backdrop-blur-xs"
            >
                <div class="bg-white rounded-2xl border border-slate-200 shadow-2xl max-w-xl w-full p-6 space-y-4 max-h-[90vh] overflow-y-auto">
                    <div class="flex items-center justify-between pb-3 border-b border-slate-100">
                        <div>
                            <h3 class="font-bold text-slate-900 text-base">Manajemen Sandi Akun Laptop</h3>
                            <p class="text-xs text-slate-500 mt-0.5">Perintah akan dikirim langsung via MeshCentral Agent.</p>
                        </div>
                        <button @click="showDeployModal = false" class="text-slate-400 hover:text-slate-600 text-xl font-bold">&times;</button>
                    </div>

                    <!-- Mode Switcher Tabs -->
                    <div class="grid grid-cols-2 sm:grid-cols-5 gap-1 bg-slate-100 p-1 rounded-xl text-xs font-semibold">
                        <button
                            type="button"
                            @click="openModal('reset_default')"
                            :class="[
                                'py-2 px-2 rounded-lg transition text-center',
                                actionType === 'reset_default' ? 'bg-white text-blue-700 shadow-xs' : 'text-slate-600 hover:text-slate-900'
                            ]"
                        >
                            Reset Default
                        </button>
                        <button
                            type="button"
                            @click="openModal('set')"
                            :class="[
                                'py-2 px-2 rounded-lg transition text-center',
                                actionType === 'set' ? 'bg-white text-slate-900 shadow-xs' : 'text-slate-600 hover:text-slate-900'
                            ]"
                        >
                            Sandi Kustom
                        </button>
                        <button
                            type="button"
                            @click="openModal('update_policy')"
                            :class="[
                                'py-2 px-2 rounded-lg transition text-center',
                                actionType === 'update_policy' ? 'bg-white text-indigo-700 shadow-xs' : 'text-slate-600 hover:text-slate-900'
                            ]"
                        >
                            Ubah Masa Aktif
                        </button>
                        <button
                            type="button"
                            @click="openModal('unlock')"
                            :class="[
                                'py-2 px-2 rounded-lg transition text-center',
                                actionType === 'unlock' ? 'bg-white text-emerald-700 shadow-xs' : 'text-slate-600 hover:text-slate-900'
                            ]"
                        >
                            Buka Kunci
                        </button>
                        <button
                            type="button"
                            @click="openModal('clear')"
                            :class="[
                                'py-2 px-2 rounded-lg transition text-center',
                                actionType === 'clear' ? 'bg-white text-rose-700 shadow-xs' : 'text-slate-600 hover:text-slate-900'
                            ]"
                        >
                            Hapus Sandi
                        </button>
                    </div>

                    <form @submit.prevent="submitDeploy" class="space-y-4">
                        <!-- 1. Akun Windows Sasaran -->
                        <div>
                            <label class="block text-xs font-semibold text-slate-700 uppercase mb-2">1. Akun Windows Sasaran</label>
                            <div class="grid grid-cols-3 gap-2">
                                <label
                                    :class="[
                                        'p-3 rounded-xl border cursor-pointer transition text-xs flex flex-col items-center justify-center text-center gap-1.5 select-none',
                                        deployForm.account_type === 'user' ? 'border-blue-500 bg-blue-50 text-blue-900 font-bold' : 'border-slate-200 bg-slate-50 text-slate-700'
                                    ]"
                                >
                                    <input type="radio" value="user" v-model="deployForm.account_type" class="hidden" />
                                    <span class="flex items-center gap-1">
                                        <svg class="w-4 h-4 text-blue-600" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                                            <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M16 7a4 4 0 11-8 0 4 4 0 018 0zM12 14a7 7 0 00-7 7h14a7 7 0 00-7-7z" />
                                        </svg>
                                        <span>Akun User</span>
                                    </span>
                                    <span class="text-[10px] text-slate-500 font-normal">Harian (User)</span>
                                </label>

                                <label
                                    :class="[
                                        'p-3 rounded-xl border cursor-pointer transition text-xs flex flex-col items-center justify-center text-center gap-1.5 select-none',
                                        deployForm.account_type === 'administrator' ? 'border-purple-500 bg-purple-50 text-purple-900 font-bold' : 'border-slate-200 bg-slate-50 text-slate-700'
                                    ]"
                                >
                                    <input type="radio" value="administrator" v-model="deployForm.account_type" class="hidden" />
                                    <span class="flex items-center gap-1">
                                        <svg class="w-4 h-4 text-purple-600" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                                            <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M9 12l2 2 4-4m5.618-4.016A11.955 11.955 0 0112 2.944a11.955 11.955 0 01-8.618 3.04A12.02 12.02 0 003 9c0 5.591 3.824 10.29 9 11.622 5.176-1.332 9-6.03 9-11.622 0-1.042-.133-2.052-.382-3.016z" />
                                        </svg>
                                        <span>Administrator</span>
                                    </span>
                                    <span class="text-[10px] text-slate-500 font-normal">Admin Lokal</span>
                                </label>

                                <label
                                    :class="[
                                        'p-3 rounded-xl border cursor-pointer transition text-xs flex flex-col items-center justify-center text-center gap-1.5 select-none',
                                        deployForm.account_type === 'custom' ? 'border-blue-500 bg-blue-50 text-blue-900 font-bold' : 'border-slate-200 bg-slate-50 text-slate-700'
                                    ]"
                                >
                                    <input type="radio" value="custom" v-model="deployForm.account_type" class="hidden" />
                                    <span>Akun Lain</span>
                                    <span class="text-[10px] text-slate-500 font-normal">Nama Kustom</span>
                                </label>
                            </div>

                            <div v-if="deployForm.account_type === 'custom'" class="mt-2.5">
                                <label class="block text-[11px] font-semibold text-slate-600 mb-1">Ketik Nama Username Windows:</label>
                                <input
                                    v-model="deployForm.custom_username"
                                    type="text"
                                    placeholder="Contoh: Staff1 / Kasir"
                                    class="w-full px-3 py-2 rounded-xl bg-slate-50 border border-slate-300 text-xs focus:bg-white focus:outline-none focus:ring-2 focus:ring-blue-500"
                                />
                            </div>
                        </div>

                        <!-- Reset Default Content -->
                        <div v-if="actionType === 'reset_default'" class="space-y-3">
                            <div class="p-3.5 bg-blue-50 border border-blue-200 rounded-xl space-y-2.5">
                                <div class="flex items-center justify-between">
                                    <span class="text-xs font-bold text-blue-950 uppercase">Sandi Default:</span>
                                    <code class="px-2.5 py-1 bg-white rounded-lg font-mono font-bold text-blue-700 text-sm border border-blue-300">mptb1234</code>
                                </div>
                                <p class="text-[11px] text-blue-900 leading-relaxed">
                                    Kata sandi akun akan di-reset menjadi <strong>mptb1234</strong>. Saat pengguna pertama kali masuk ke laptopnya, Windows akan mewajibkan penggantian kata sandi yang memenuhi aturan keamanan:
                                </p>
                                <div class="p-2.5 bg-white rounded-lg border border-blue-200 text-[11px] text-blue-950 space-y-1">
                                    <div class="flex items-center gap-1.5 font-semibold text-blue-900">
                                        <svg class="w-3.5 h-3.5 text-blue-600 shrink-0" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                                            <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M9 12l2 2 4-4m5.618-4.016A11.955 11.955 0 0112 2.944a11.955 11.955 0 01-8.618 3.04A12.02 12.02 0 003 9c0 5.591 3.824 10.29 9 11.622 5.176-1.332 9-6.03 9-11.622 0-1.042-.133-2.052-.382-3.016z" />
                                        </svg>
                                        <span>Ketentuan Sandi Baru Saat Login Pertama:</span>
                                    </div>
                                    <ul class="pl-5 list-disc space-y-0.5 text-slate-700">
                                        <li>Minimal panjang password: <strong>8 karakter</strong></li>
                                        <li>Kombinasi minimal <strong>3 dari 4</strong> jenis karakter: huruf kecil (a-z), huruf besar (A-Z), angka (0-9), dan karakter khusus (.,@#$%^&* dll)</li>
                                        <li>Masa berlaku sandi: <strong>30 Hari</strong> untuk Akun User (Akun Administrator tidak pernah kedaluwarsa)</li>
                                    </ul>
                                </div>
                            </div>

                            <div>
                                <label class="block text-xs font-semibold text-slate-700 mb-1">Masa Berlaku Sandi Baru:</label>
                                <select
                                    v-model="deployForm.max_password_age_days"
                                    class="w-full px-3 py-2 rounded-xl bg-slate-50 border border-slate-300 text-xs font-semibold focus:bg-white focus:outline-none focus:ring-2 focus:ring-blue-500"
                                >
                                    <option :value="30">30 Hari (Standar Keamanan / 1 Bulan)</option>
                                    <option :value="60">60 Hari (2 Bulan)</option>
                                    <option :value="90">90 Hari (3 Bulan)</option>
                                    <option :value="180">180 Hari (6 Bulan)</option>
                                    <option :value="0">Permanen (Tidak Pernah Kedaluwarsa)</option>
                                </select>
                            </div>

                            <label class="flex items-center gap-2 text-xs font-semibold text-slate-800 p-2.5 bg-slate-50 rounded-xl border border-slate-200">
                                <input type="checkbox" checked disabled class="rounded text-blue-600" />
                                <span>Wajib ganti password saat login pertama (User must change password at next logon)</span>
                            </label>
                        </div>

                        <!-- Update Policy Content (Ubah Masa Aktif Saja - Zero Impact) -->
                        <div v-if="actionType === 'update_policy'" class="space-y-3">
                            <div class="p-3.5 bg-indigo-50 border border-indigo-200 rounded-xl space-y-2">
                                <div class="font-bold flex items-center gap-1.5 text-indigo-950 text-xs">
                                    <svg class="w-4 h-4 text-indigo-600 shrink-0" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                                        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M12 8v4l3 3m6-3a9 9 0 11-18 0 9 9 0 0118 0z" />
                                    </svg>
                                    <span>Pembaruan Masa Aktif Tanpa Mengubah Kata Sandi</span>
                                </div>
                                <p class="text-[11px] text-indigo-900 leading-relaxed">
                                    Kebijakan ini hanya memperbarui tanggal kedaluwarsa sistem Windows. <strong>Kata sandi yang sedang digunakan saat ini TIDAK AKAN BERUBAH</strong>. Sesi Google Chrome, email, dan pekerjaan pengguna dijamin 100% aman dan tidak akan ter-logout.
                                </p>
                            </div>

                            <div>
                                <label class="block text-xs font-semibold text-slate-700 uppercase mb-1">
                                    2. Pilih Durasi Masa Aktif Baru
                                </label>
                                <select
                                    v-model="deployForm.max_password_age_days"
                                    class="w-full px-3.5 py-2.5 rounded-xl bg-slate-50 border border-slate-300 text-xs font-semibold focus:bg-white focus:outline-none focus:ring-2 focus:ring-blue-500"
                                >
                                    <option :value="30">30 Hari (Standar Keamanan / 1 Bulan)</option>
                                    <option :value="60">60 Hari (2 Bulan)</option>
                                    <option :value="90">90 Hari (3 Bulan)</option>
                                    <option :value="180">180 Hari (6 Bulan)</option>
                                    <option :value="0">Permanen (Tidak Pernah Kedaluwarsa)</option>
                                </select>
                            </div>
                        </div>

                        <!-- Unlock Account Content (Buka Kunci Akun Saja - Zero Impact) -->
                        <div v-if="actionType === 'unlock'" class="space-y-3">
                            <div class="p-3.5 bg-emerald-50 border border-emerald-200 rounded-xl space-y-2">
                                <div class="font-bold flex items-center gap-1.5 text-emerald-950 text-xs">
                                    <svg class="w-4 h-4 text-emerald-600 shrink-0" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                                        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M8 11V7a4 4 0 118 0m-4 8v2m-6 4h12a2 2 0 002-2v-6a2 2 0 00-2-2H6a2 2 0 00-2 2v6a2 2 0 002 2z" />
                                    </svg>
                                    <span>Pelepasan Status Kunci (Unlock Account Only)</span>
                                </div>
                                <p class="text-[11px] text-emerald-900 leading-relaxed">
                                    Aksi ini akan <strong>membuka akun Windows yang terkunci</strong> (akibat salah ketik kata sandi berulang kali / Caps Lock aktif). <strong>Kata sandi pengguna saat ini TIDAK AKAN DIUBAH</strong>. Sesi Google Chrome, email kantor, dan pekerjaan pengguna dijamin 100% aman dan tidak akan logout.
                                </p>
                            </div>
                        </div>

                        <!-- Clear Password Content -->
                        <div v-if="actionType === 'clear'" class="space-y-2">
                            <div class="p-3.5 bg-rose-50 border border-rose-200 rounded-xl text-xs text-rose-900 space-y-1.5">
                                <div class="font-bold flex items-center gap-1.5 text-rose-700">
                                    <svg class="w-4 h-4" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                                        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M12 9v2m0 4h.01m-6.938 4h13.856c1.54 0 2.502-1.667 1.732-3L13.732 4c-.77-1.333-2.694-1.333-3.464 0L3.34 16c-.77 1.333.192 3 1.732 3z" />
                                    </svg>
                                    <span>Konfirmasi Penghapusan Kata Sandi</span>
                                </div>
                                <p class="text-[11px] leading-relaxed">
                                    Kata sandi akun Windows sasaran akan dikosongkan (blank). Laptop akan dapat langsung login tanpa diminta password.
                                </p>
                            </div>
                        </div>

                        <!-- Set Custom Password Content -->
                        <div v-if="actionType === 'set'" class="space-y-3">
                            <div class="flex items-center justify-between">
                                <label class="block text-xs font-semibold text-slate-700 uppercase">2. Masukkan Kata Sandi Baru</label>
                                <div class="flex items-center gap-2">
                                    <button
                                        type="button"
                                        @click="generateRandomPassword"
                                        class="text-[11px] font-semibold text-blue-600 hover:text-blue-500 flex items-center gap-1"
                                    >
                                        <svg class="w-3.5 h-3.5" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                                            <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M4 4v5h.582m15.356 2A8.001 8.001 0 004.582 9m0 0H9m11 11v-5h-.581m0 0a8.003 8.003 0 01-15.357-2m15.357 2H15" />
                                        </svg>
                                        <span>Generate Acak</span>
                                    </button>
                                    <span class="text-slate-300">|</span>
                                    <button
                                        type="button"
                                        @click="copyPassword"
                                        class="text-[11px] font-semibold text-slate-600 hover:text-slate-800 flex items-center gap-1"
                                    >
                                        <span>{{ copied ? 'Tersalin!' : 'Salin' }}</span>
                                    </button>
                                </div>
                            </div>
                            <div class="relative">
                                <input
                                    :type="showPassword ? 'text' : 'password'"
                                    v-model="deployForm.password"
                                    required
                                    placeholder="Masukkan kata sandi..."
                                    class="w-full px-3.5 py-2.5 rounded-xl bg-slate-50 border border-slate-300 text-xs font-mono tracking-wider focus:bg-white focus:outline-none focus:ring-2 focus:ring-blue-500 pr-10"
                                />
                                <button
                                    type="button"
                                    @click="showPassword = !showPassword"
                                    class="absolute right-3 top-1/2 -translate-y-1/2 text-slate-400 hover:text-slate-600"
                                >
                                    <svg v-if="!showPassword" class="w-4 h-4" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                                        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M15 12a3 3 0 11-6 0 3 3 0 016 0z" />
                                        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M2.458 12C3.732 7.943 7.523 5 12 5c4.478 0 8.268 2.943 9.542 7-1.274 4.057-5.064 7-9.542 7-4.477 0-8.268-2.943-9.542-7z" />
                                    </svg>
                                    <svg v-else class="w-4 h-4" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                                        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M13.875 18.825A10.05 10.05 0 0112 19c-4.478 0-8.268-2.943-9.543-7a9.97 9.97 0 011.563-3.029m5.858.908a3 3 0 114.243 4.243M9.878 9.878l4.242 4.242M9.88 9.88l-3.29-3.29m7.532 7.532l3.29 3.29M3 3l18 18" />
                                    </svg>
                                </button>
                            </div>

                            <div>
                                <label class="block text-xs font-semibold text-slate-700 mb-1">
                                    Kata Sandi Lama (Opsional)
                                </label>
                                <input
                                    type="password"
                                    v-model="deployForm.old_password"
                                    placeholder="Kosongkan jika sebelumnya tanpa password atau password standar..."
                                    class="w-full px-3.5 py-2 rounded-xl bg-slate-50 border border-slate-300 text-xs focus:bg-white focus:outline-none focus:ring-2 focus:ring-blue-500"
                                />
                                <p class="text-[10px] text-slate-500 mt-1">
                                    Jika laptop sebelumnya tidak memiliki password (blank) atau memakai password standar kantor (mptb1234), biarkan kosong. Sistem otomatis mendeteksi agar sesi Chrome/email tidak logout.
                                </p>
                            </div>

                            <!-- Live Password Complexity Validator Checklist -->
                            <div class="p-3 bg-slate-50 border border-slate-200 rounded-xl space-y-2">
                                <div class="flex items-center justify-between">
                                    <span class="text-[11px] font-bold uppercase tracking-wider text-slate-700">Ketentuan Kata Sandi:</span>
                                    <span 
                                        :class="[
                                            'text-[10px] font-bold px-2 py-0.5 rounded-full',
                                            isCustomPasswordValid ? 'bg-emerald-100 text-emerald-800' : 'bg-amber-100 text-amber-800'
                                        ]"
                                    >
                                        {{ isCustomPasswordValid ? 'Memenuhi Ketentuan' : 'Belum Memenuhi' }}
                                    </span>
                                </div>

                                <div class="space-y-1.5 text-xs">
                                    <!-- Rule 1: Min 8 chars -->
                                    <div class="flex items-center gap-2">
                                        <svg v-if="hasMinLength" class="w-4 h-4 text-emerald-600 shrink-0" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                                            <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M5 13l4 4L19 7" />
                                        </svg>
                                        <svg v-else class="w-4 h-4 text-slate-400 shrink-0" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                                            <circle cx="12" cy="12" r="9" stroke-width="2" />
                                        </svg>
                                        <span :class="hasMinLength ? 'text-emerald-700 font-semibold' : 'text-slate-600'">
                                            1. Minimal panjang 8 karakter ({{ (deployForm.password || '').length }}/8)
                                        </span>
                                    </div>

                                    <!-- Rule 2: Minimum Complexity (3 of 4) -->
                                    <div class="space-y-1">
                                        <div class="flex items-center gap-2">
                                            <svg v-if="hasComplexity" class="w-4 h-4 text-emerald-600 shrink-0" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                                                <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M5 13l4 4L19 7" />
                                            </svg>
                                            <svg v-else class="w-4 h-4 text-slate-400 shrink-0" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                                                <circle cx="12" cy="12" r="9" stroke-width="2" />
                                            </svg>
                                            <span :class="hasComplexity ? 'text-emerald-700 font-semibold' : 'text-slate-600'">
                                                2. Kombinasi minimal 3 dari 4 jenis karakter ({{ complexityCount }}/3 terpenuhi):
                                            </span>
                                        </div>

                                        <div class="grid grid-cols-2 gap-1.5 pl-6 pt-0.5">
                                            <div class="flex items-center gap-1.5 text-[11px]" :class="hasLowerCase ? 'text-emerald-700 font-semibold' : 'text-slate-500'">
                                                <span :class="hasLowerCase ? 'bg-emerald-500' : 'bg-slate-300'" class="w-1.5 h-1.5 rounded-full inline-block"></span>
                                                <span>Huruf Kecil (a-z)</span>
                                            </div>
                                            <div class="flex items-center gap-1.5 text-[11px]" :class="hasUpperCase ? 'text-emerald-700 font-semibold' : 'text-slate-500'">
                                                <span :class="hasUpperCase ? 'bg-emerald-500' : 'bg-slate-300'" class="w-1.5 h-1.5 rounded-full inline-block"></span>
                                                <span>Huruf Besar (A-Z)</span>
                                            </div>
                                            <div class="flex items-center gap-1.5 text-[11px]" :class="hasNumbers ? 'text-emerald-700 font-semibold' : 'text-slate-500'">
                                                <span :class="hasNumbers ? 'bg-emerald-500' : 'bg-slate-300'" class="w-1.5 h-1.5 rounded-full inline-block"></span>
                                                <span>Angka (0-9)</span>
                                            </div>
                                            <div class="flex items-center gap-1.5 text-[11px]" :class="hasSpecialChars ? 'text-emerald-700 font-semibold' : 'text-slate-500'">
                                                <span :class="hasSpecialChars ? 'bg-emerald-500' : 'bg-slate-300'" class="w-1.5 h-1.5 rounded-full inline-block"></span>
                                                <span>Karakter khusus (.,@#$%^&* dll)</span>
                                            </div>
                                        </div>
                                    </div>
                                </div>
                            </div>

                            <div class="p-3 bg-slate-50 border border-slate-200 rounded-xl space-y-2">
                                <label class="flex items-center gap-2 cursor-pointer text-xs text-slate-700">
                                    <input
                                        type="checkbox"
                                        v-model="deployForm.must_change_at_logon"
                                        :disabled="deployForm.user_cannot_change_password"
                                        @change="onMustChangeToggle"
                                        class="rounded text-blue-600 focus:ring-blue-500"
                                    />
                                    <span><strong>Wajib ganti password</strong> saat login berikutnya (User must change password at next logon)</span>
                                </label>
                                <label class="flex items-center gap-2 cursor-pointer text-xs text-slate-700">
                                    <input
                                        type="checkbox"
                                        v-model="deployForm.user_cannot_change_password"
                                        :disabled="deployForm.must_change_at_logon"
                                        @change="onUserCannotChangeToggle"
                                        class="rounded text-blue-600 focus:ring-blue-500"
                                    />
                                    <span><strong>User cannot change password</strong> (Karyawan tidak bisa ganti)</span>
                                </label>
                                <!-- Expiration Policy Status & Control -->
                                <div v-if="deployForm.account_type === 'administrator'" class="p-2.5 bg-purple-50 rounded-xl border border-purple-200 text-xs flex items-center justify-between">
                                    <div class="flex items-center gap-2 text-purple-900 font-medium">
                                        <svg class="w-4 h-4 text-purple-600 shrink-0" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                                            <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M9 12l2 2 4-4m5.618-4.016A11.955 11.955 0 0112 2.944a11.955 11.955 0 01-8.618 3.04A12.02 12.02 0 003 9c0 5.591 3.824 10.29 9 11.622 5.176-1.332 9-6.03 9-11.622 0-1.042-.133-2.052-.382-3.016z" />
                                        </svg>
                                        <span>Masa Berlaku Sandi: <strong>Tidak Pernah Kedaluwarsa</strong></span>
                                    </div>
                                    <span class="text-[10px] font-bold text-purple-700 bg-purple-100 px-2 py-0.5 rounded uppercase tracking-wider">Admin</span>
                                </div>
                                <div v-else class="p-2.5 bg-blue-50/70 border border-blue-200 rounded-xl space-y-2 text-xs">
                                    <div class="flex items-center justify-between">
                                        <span class="font-semibold text-blue-950 flex items-center gap-1.5">
                                            <svg class="w-4 h-4 text-blue-600" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                                                <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M12 8v4l3 3m6-3a9 9 0 11-18 0 9 9 0 0118 0z" />
                                            </svg>
                                            <span>Masa Berlaku Kata Sandi:</span>
                                        </span>
                                        <span class="text-[10px] font-bold text-blue-700 bg-blue-100 px-2 py-0.5 rounded-full">
                                            {{ deployForm.max_password_age_days === 0 ? 'Tidak Kedaluwarsa' : deployForm.max_password_age_days + ' Hari' }}
                                        </span>
                                    </div>
                                    <select
                                        v-model="deployForm.max_password_age_days"
                                        class="w-full px-3 py-1.5 rounded-lg bg-white border border-slate-300 text-xs font-semibold focus:outline-none focus:ring-2 focus:ring-blue-500"
                                    >
                                        <option :value="30">30 Hari (Standar Keamanan / 1 Bulan)</option>
                                        <option :value="60">60 Hari (2 Bulan)</option>
                                        <option :value="90">90 Hari (3 Bulan)</option>
                                        <option :value="180">180 Hari (6 Bulan)</option>
                                        <option :value="0">Permanen (Tidak Pernah Kedaluwarsa)</option>
                                    </select>
                                </div>
                            </div>
                        </div>

                        <!-- 2. Target Sasaran -->
                        <div class="space-y-3 pt-2 border-t border-slate-100">
                            <label class="block text-xs font-semibold text-slate-700 uppercase">Target Sasaran Laptop</label>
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
                                v-if="actionType === 'reset_default'"
                                :disabled="deployForm.processing"
                                type="submit"
                                class="px-4 py-2 bg-blue-600 hover:bg-blue-700 text-white rounded-xl text-xs font-semibold shadow-xs transition"
                            >
                                {{ deployForm.processing ? 'Memproses...' : 'Reset ke Sandi Default (mptb1234)' }}
                            </button>
                            <button
                                v-else-if="actionType === 'clear'"
                                :disabled="deployForm.processing"
                                type="submit"
                                class="px-4 py-2 bg-rose-600 hover:bg-rose-700 text-white rounded-xl text-xs font-semibold shadow-xs transition"
                            >
                                {{ deployForm.processing ? 'Memproses...' : 'Hapus Sandi Sekarang' }}
                            </button>
                            <button
                                v-else-if="actionType === 'update_policy'"
                                :disabled="deployForm.processing"
                                type="submit"
                                class="px-4 py-2 bg-indigo-600 hover:bg-indigo-700 text-white rounded-xl text-xs font-semibold shadow-xs transition"
                            >
                                {{ deployForm.processing ? 'Memproses...' : 'Perbarui Masa Aktif Sekarang' }}
                            </button>
                            <button
                                v-else-if="actionType === 'unlock'"
                                :disabled="deployForm.processing"
                                type="submit"
                                class="px-4 py-2 bg-emerald-600 hover:bg-emerald-700 text-white rounded-xl text-xs font-semibold shadow-xs transition"
                            >
                                {{ deployForm.processing ? 'Memproses...' : 'Buka Kunci Akun Sekarang' }}
                            </button>
                            <button
                                v-else
                                :disabled="deployForm.processing || !isCustomPasswordValid"
                                type="submit"
                                class="px-4 py-2 bg-[#2196F3] hover:bg-[#1e88e5] disabled:opacity-50 disabled:cursor-not-allowed text-white rounded-xl text-xs font-semibold shadow-xs transition"
                            >
                                {{ deployForm.processing ? 'Memproses...' : 'Terapkan Sandi Kustom' }}
                            </button>
                        </div>
                    </form>
                </div>
            </div>
        </div>
    </AuthenticatedLayout>
</template>

