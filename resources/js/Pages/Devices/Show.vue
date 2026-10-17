<script setup>
import { ref, computed, watch } from 'vue';
import { Head, Link, useForm } from '@inertiajs/vue3';
import AuthenticatedLayout from '@/Layouts/AuthenticatedLayout.vue';

const props = defineProps({
    device: {
        type: Object,
        required: true,
    },
});

// Modals
const showPasswordModal = ref(false);
const showLockModal = ref(false);

// Password Form State
const passwordAction = ref('reset_default'); // reset_default, set, clear
const showPasswordText = ref(true);
const copied = ref(false);

const passwordForm = useForm({
    action_type: 'reset_default',
    account_type: 'user',
    custom_username: '',
    password: 'mptb1234',
    must_change_at_logon: true,
    user_cannot_change_password: false,
    password_never_expires: false,
    target_type: 'devices',
    target_device_ids: [props.device.id],
});

const openPasswordModal = (action) => {
    passwordAction.value = action;
    passwordForm.action_type = action;
    if (action === 'reset_default') {
        passwordForm.password = 'mptb1234';
        passwordForm.must_change_at_logon = true;
        passwordForm.user_cannot_change_password = false;
        passwordForm.password_never_expires = (passwordForm.account_type === 'administrator');
    } else if (action === 'clear') {
        passwordForm.password = '';
        passwordForm.must_change_at_logon = false;
        passwordForm.user_cannot_change_password = false;
        passwordForm.password_never_expires = true;
    } else {
        if (!passwordForm.password || passwordForm.password === 'mptb1234') {
            generateRandomPassword();
        }
        passwordForm.must_change_at_logon = false;
        passwordForm.user_cannot_change_password = passwordForm.account_type === 'user';
        passwordForm.password_never_expires = (passwordForm.account_type === 'administrator');
    }
    showPasswordModal.value = true;
};

// Automatic expiration handling: User = 30 days (never_expires=false), Administrator = never_expires=true
watch(() => passwordForm.account_type, (newVal) => {
    if (newVal === 'administrator') {
        passwordForm.password_never_expires = true;
        passwordForm.user_cannot_change_password = false;
    } else {
        passwordForm.password_never_expires = false;
        passwordForm.user_cannot_change_password = true;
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
    passwordForm.password = pass.split('').sort(() => 0.5 - Math.random()).join('');
};

const copyPassword = () => {
    if (!passwordForm.password) return;
    navigator.clipboard.writeText(passwordForm.password);
    copied.value = true;
    setTimeout(() => {
        copied.value = false;
    }, 2000);
};

const onMustChangeToggle = () => {
    if (passwordForm.must_change_at_logon) {
        passwordForm.user_cannot_change_password = false;
    }
};

const onUserCannotChangeToggle = () => {
    if (passwordForm.user_cannot_change_password) {
        passwordForm.must_change_at_logon = false;
    }
};

// Password Complexity Rules Live Validator
const hasMinLength = computed(() => (passwordForm.password || '').length >= 8);
const hasLowerCase = computed(() => /[a-z]/.test(passwordForm.password || ''));
const hasUpperCase = computed(() => /[A-Z]/.test(passwordForm.password || ''));
const hasNumbers = computed(() => /[0-9]/.test(passwordForm.password || ''));
const hasSpecialChars = computed(() => /[^a-zA-Z0-9]/.test(passwordForm.password || ''));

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

const submitPassword = () => {
    if (passwordAction.value === 'set' && !isCustomPasswordValid.value) {
        return;
    }
    passwordForm.action_type = passwordAction.value;
    passwordForm.target_type = 'devices';
    passwordForm.target_device_ids = [props.device.id];
    passwordForm.post('/passwords/deploy', {
        onSuccess: () => {
            showPasswordModal.value = false;
        },
    });
};

// Screen Lock Form State
const lockAction = ref('set'); // 'set' or 'disable'
const lockTimeoutMinutes = ref(5);
const lockCustomMinutes = ref('');

const lockForm = useForm({
    action: 'set',
    timeout_minutes: 5,
    target_type: 'devices',
    target_device_ids: [props.device.id],
});

const openLockModal = (action, mins = 5) => {
    lockAction.value = action;
    lockForm.action = action;
    if (action === 'set') {
        lockTimeoutMinutes.value = mins;
        lockCustomMinutes.value = '';
        lockForm.timeout_minutes = mins;
    } else {
        lockTimeoutMinutes.value = 0;
        lockForm.timeout_minutes = 0;
    }
    showLockModal.value = true;
};

const setLockPreset = (mins) => {
    lockTimeoutMinutes.value = mins;
    lockCustomMinutes.value = '';
    lockForm.timeout_minutes = mins;
};

const onCustomMinutesInput = (val) => {
    const parsed = parseInt(val, 10);
    if (!isNaN(parsed) && parsed > 0) {
        lockTimeoutMinutes.value = parsed;
        lockForm.timeout_minutes = parsed;
    }
};

const submitLock = () => {
    lockForm.action = lockAction.value;
    lockForm.timeout_minutes = lockAction.value === 'disable' ? 0 : lockTimeoutMinutes.value;
    lockForm.target_type = 'devices';
    lockForm.target_device_ids = [props.device.id];
    lockForm.post('/screen-locks/deploy', {
        onSuccess: () => {
            showLockModal.value = false;
        },
    });
};

// USB Storage Policy Form State
const showUsbModal = ref(false);
const usbAction = ref('block'); // 'block' or 'unblock'

const usbForm = useForm({
    action: 'block',
    target_type: 'devices',
    target_device_ids: [props.device.id],
});

const openUsbModal = (action) => {
    usbAction.value = action;
    usbForm.action = action;
    showUsbModal.value = true;
};

const submitUsbPolicy = () => {
    usbForm.action = usbAction.value;
    usbForm.target_type = 'devices';
    usbForm.target_device_ids = [props.device.id];
    usbForm.post('/usb-storage/deploy', {
        onSuccess: () => {
            showUsbModal.value = false;
        },
    });
};

// Computed Helpers for Configuration States
const wallpaperState = computed(() => props.device.wallpaper_state);
const powerState = computed(() => props.device.power_state);
const screenLockState = computed(() => props.device.screen_lock_state);
const usbStorageState = computed(() => props.device.usb_storage_state);

const activeWallpaperItem = computed(() => {
    const items = props.device.deployment_items || [];
    return items
        .filter((it) => it.deployment?.type === 'wallpaper' && it.status === 'succeeded')
        .sort((a, b) => b.id - a.id)[0];
});

const activeWallpaper = computed(() => activeWallpaperItem.value?.deployment?.wallpaper);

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
    <AuthenticatedLayout :title="`Inspeksi Perangkat: ${device.hostname}`">
        <Head :title="`${device.hostname} - Device Inventory`" />

        <div class="space-y-6 max-w-7xl mx-auto">
            <!-- Back Button & Header -->
            <div class="flex flex-col sm:flex-row sm:items-center justify-between gap-4">
                <div class="flex items-center gap-3.5">
                    <Link
                        href="/devices"
                        class="p-2 rounded-xl bg-white border border-slate-200 text-slate-500 hover:text-slate-900 transition shadow-2xs"
                    >
                        <svg class="w-4 h-4" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                            <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M10 19l-7-7m0 0l7-7m-7 7h18" />
                        </svg>
                    </Link>
                    <div>
                        <h1 class="text-xl font-bold text-slate-900 flex items-center gap-2.5">
                            <span>{{ device.hostname }}</span>
                            <span
                                v-if="device.connection_status === 'online'"
                                class="inline-flex items-center gap-1.5 px-2.5 py-0.5 rounded-full text-xs font-semibold bg-emerald-100 text-emerald-800"
                            >
                                <span class="w-1.5 h-1.5 rounded-full bg-emerald-500"></span> Online
                            </span>
                            <span
                                v-else
                                class="inline-flex items-center gap-1.5 px-2.5 py-0.5 rounded-full text-xs font-semibold bg-slate-100 text-slate-600"
                            >
                                <span class="w-1.5 h-1.5 rounded-full bg-slate-400"></span> Offline
                            </span>
                        </h1>
                        <p class="text-xs text-slate-400 font-mono mt-0.5">{{ device.mesh_device_id }}</p>
                    </div>
                </div>

                <!-- Quick Action Buttons -->
                <div class="flex items-center gap-2 flex-wrap">
                    <button
                        @click="openPasswordModal('reset_default')"
                        type="button"
                        class="inline-flex items-center gap-1.5 px-3.5 py-2 bg-blue-600 hover:bg-blue-700 text-white rounded-xl text-xs font-semibold shadow-2xs transition"
                    >
                        <svg class="w-4 h-4" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                            <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M4 4v5h.582m15.356 2A8.001 8.001 0 004.582 9m0 0H9m11 11v-5h-.581m0 0a8.003 8.003 0 01-15.357-2m15.357 2H15" />
                        </svg>
                        <span>Reset Sandi Default</span>
                    </button>

                    <button
                        @click="openPasswordModal('set')"
                        type="button"
                        class="inline-flex items-center gap-1.5 px-3 py-2 bg-white hover:bg-slate-50 text-slate-700 border border-slate-200 rounded-xl text-xs font-semibold shadow-2xs transition"
                    >
                        <svg class="w-4 h-4 text-slate-500" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                            <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M15 7a2 2 0 012 2m4 0a6 6 0 01-7.743 5.743L11 17H9v2H7v2H4a1 1 0 01-1-1v-2.586a1 1 0 01.293-.707l5.964-5.964A6 6 0 1121 9z" />
                        </svg>
                        <span>Ubah Sandi Baru</span>
                    </button>

                    <button
                        @click="openPasswordModal('clear')"
                        type="button"
                        class="inline-flex items-center gap-1.5 px-3 py-2 bg-rose-50 hover:bg-rose-100 text-rose-700 border border-rose-200 rounded-xl text-xs font-semibold shadow-2xs transition"
                    >
                        <svg class="w-4 h-4" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                            <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M8 11V7a4 4 0 118 0m-4 8v2m-6 4h12a2 2 0 002-2v-6a2 2 0 00-2-2H6a2 2 0 00-2 2v6a2 2 0 002 2z" />
                        </svg>
                        <span>Hapus Sandi</span>
                    </button>

                    <button
                        @click="openUsbModal(usbStorageState?.desired_config?.action === 'block' ? 'unblock' : 'block')"
                        type="button"
                        class="inline-flex items-center gap-1.5 px-3 py-2 bg-slate-900 hover:bg-slate-800 text-white rounded-xl text-xs font-semibold shadow-2xs transition"
                    >
                        <svg class="w-4 h-4 text-amber-400" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                            <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M12 15v2m-6 4h12a2 2 0 002-2v-6a2 2 0 00-2-2H6a2 2 0 00-2 2v6a2 2 0 002 2zm10-10V7a4 4 0 00-8 0v4h8z" />
                        </svg>
                        <span>{{ usbStorageState?.desired_config?.action === 'block' ? 'Unblock USB' : 'Blokir USB' }}</span>
                    </button>
                </div>
            </div>

            <!-- Hardware & Telemetry Grid -->
            <div class="grid grid-cols-1 sm:grid-cols-2 lg:grid-cols-4 gap-4">
                <div class="bg-white p-4 rounded-xl border border-slate-200 shadow-2xs">
                    <p class="text-[11px] font-semibold text-slate-400 uppercase">Sistem Operasi</p>
                    <p class="text-sm font-bold text-slate-800 mt-1">{{ device.os_version || device.os_name || 'Windows' }}</p>
                </div>
                <div class="bg-white p-4 rounded-xl border border-slate-200 shadow-2xs">
                    <p class="text-[11px] font-semibold text-slate-400 uppercase">IP & MAC Address</p>
                    <p class="text-sm font-bold text-slate-800 font-mono mt-1">{{ device.ip_address || '—' }}</p>
                    <p class="text-[11px] text-slate-400 font-mono">{{ device.mac_address || '—' }}</p>
                </div>
                <div class="bg-white p-4 rounded-xl border border-slate-200 shadow-2xs">
                    <p class="text-[11px] font-semibold text-slate-400 uppercase">Grup Perangkat</p>
                    <div class="mt-1 flex flex-wrap gap-1">
                        <span
                            v-for="grp in device.groups"
                            :key="grp.id"
                            class="px-2 py-0.5 rounded text-xs font-medium bg-blue-50 text-blue-700 border border-blue-200"
                        >
                            {{ grp.name }}
                        </span>
                        <span v-if="!device.groups || device.groups.length === 0" class="text-xs text-slate-400 italic">
                            Tanpa Grup
                        </span>
                    </div>
                </div>
                <div class="bg-white p-4 rounded-xl border border-slate-200 shadow-2xs">
                    <p class="text-[11px] font-semibold text-slate-400 uppercase">Waktu Terlihat / Sync</p>
                    <p class="text-xs font-medium text-slate-800 mt-1">Seen: {{ formatTimeAgo(device.last_seen_at) }}</p>
                    <p class="text-[11px] text-slate-400">Sync: {{ formatTimeAgo(device.last_synced_at) }}</p>
                </div>
            </div>

            <!-- Configuration States Grid -->
            <div class="grid grid-cols-1 md:grid-cols-2 xl:grid-cols-4 gap-6">
                <!-- Wallpaper State -->
                <div class="bg-white p-6 rounded-2xl border border-slate-200 shadow-2xs space-y-4">
                    <div class="flex items-center justify-between pb-3 border-b border-slate-100">
                        <h3 class="font-bold text-slate-900 text-sm flex items-center gap-2">
                            <svg class="w-4 h-4 text-purple-600" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                                <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M4 16l4.586-4.586a2 2 0 012.828 0L16 16m-2-2l1.586-1.586a2 2 0 012.828 0L20 14m-6-6h.01M6 20h12a2 2 0 002-2V6a2 2 0 00-2-2H6a2 2 0 00-2 2v12a2 2 0 002 2z" />
                            </svg>
                            <span>Status Wallpaper Aktif</span>
                        </h3>
                        <span
                            v-if="wallpaperState"
                            :class="[
                                'px-2 py-0.5 rounded text-xs font-bold uppercase',
                                wallpaperState.sync_status === 'in_sync'
                                    ? 'bg-emerald-100 text-emerald-800'
                                    : wallpaperState.sync_status === 'overridden_by_user'
                                    ? 'bg-purple-100 text-purple-800'
                                    : 'bg-amber-100 text-amber-800'
                            ]"
                        >
                            {{ wallpaperState.sync_status?.replace('_', ' ') }}
                        </span>
                        <span v-else-if="activeWallpaper" class="px-2 py-0.5 rounded text-xs font-bold uppercase bg-emerald-100 text-emerald-800">
                            In Sync
                        </span>
                        <span v-else class="text-xs text-slate-400">Belum Ada Riwayat</span>
                    </div>

                    <!-- Active Wallpaper Card Preview -->
                    <div v-if="activeWallpaper" class="flex items-center gap-4 p-3 bg-slate-50 rounded-xl border border-slate-200">
                        <div class="w-24 h-16 rounded-lg bg-slate-900 overflow-hidden shrink-0 border border-slate-300 shadow-2xs">
                            <img :src="`/wallpapers/${activeWallpaper.id}/preview`" :alt="activeWallpaper.name" class="w-full h-full object-cover" />
                        </div>
                        <div class="min-w-0 flex-1">
                            <h4 class="font-bold text-slate-900 text-sm truncate">{{ activeWallpaper.name }}</h4>
                            <p class="text-[11px] text-slate-500 mt-0.5">Diterapkan: {{ formatDate(activeWallpaperItem?.finished_at) }}</p>
                            <p class="text-[10px] text-slate-400 font-mono mt-0.5 truncate">
                                Path: {{ wallpaperState?.reported_config?.applied_path || 'C:\\ProgramData\\LMC\\Wallpapers' }}
                            </p>
                        </div>
                    </div>

                    <div class="space-y-3 text-xs">
                        <div>
                            <span class="text-slate-400 block mb-1">Konfigurasi Target (Desired):</span>
                            <pre class="bg-slate-50 p-2.5 rounded-lg border border-slate-200 font-mono text-[11px] overflow-x-auto text-slate-700">{{ JSON.stringify(wallpaperState?.desired_config, null, 2) || 'Tidak ada target' }}</pre>
                        </div>
                        <div>
                            <span class="text-slate-400 block mb-1">Kondisi Terlapor (Reported):</span>
                            <pre class="bg-slate-50 p-2.5 rounded-lg border border-slate-200 font-mono text-[11px] overflow-x-auto text-slate-700">{{ JSON.stringify(wallpaperState?.reported_config, null, 2) || 'Belum pernah diverifikasi' }}</pre>
                        </div>
                    </div>
                </div>

                <!-- Power State -->
                <div class="bg-white p-6 rounded-2xl border border-slate-200 shadow-2xs space-y-4">
                    <div class="flex items-center justify-between pb-3 border-b border-slate-100">
                        <h3 class="font-bold text-slate-900 text-sm flex items-center gap-2">
                            <svg class="w-4 h-4 text-amber-600" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                                <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M13 10V3L4 14h7v7l9-11h-7z" />
                            </svg>
                            <span>Status Power & Sleep Profile</span>
                        </h3>
                        <span
                            v-if="powerState"
                            :class="[
                                'px-2 py-0.5 rounded text-xs font-bold uppercase',
                                powerState.sync_status === 'in_sync'
                                    ? 'bg-emerald-100 text-emerald-800'
                                    : powerState.sync_status === 'overridden_by_policy'
                                    ? 'bg-rose-100 text-rose-800'
                                    : 'bg-amber-100 text-amber-800'
                            ]"
                        >
                            {{ powerState.sync_status?.replace('_', ' ') }}
                        </span>
                        <span v-else class="text-xs text-slate-400">Belum Ada Riwayat</span>
                    </div>

                    <div class="space-y-3 text-xs">
                        <div>
                            <span class="text-slate-400 block mb-1">Konfigurasi Target (Desired):</span>
                            <pre class="bg-slate-50 p-2.5 rounded-lg border border-slate-200 font-mono text-[11px] overflow-x-auto text-slate-700">{{ JSON.stringify(powerState?.desired_config, null, 2) || 'Tidak ada target' }}</pre>
                        </div>
                        <div>
                            <span class="text-slate-400 block mb-1">Kondisi Terlapor (Reported):</span>
                            <pre class="bg-slate-50 p-2.5 rounded-lg border border-slate-200 font-mono text-[11px] overflow-x-auto text-slate-700">{{ JSON.stringify(powerState?.reported_config, null, 2) || 'Belum pernah diverifikasi' }}</pre>
                        </div>
                    </div>
                </div>

                <!-- Screen Lock Policy -->
                <div class="bg-white p-6 rounded-2xl border border-slate-200 shadow-2xs space-y-4">
                    <div class="flex items-center justify-between pb-3 border-b border-slate-100">
                        <h3 class="font-bold text-slate-900 text-sm flex items-center gap-2">
                            <svg class="w-4 h-4 text-blue-600" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                                <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M12 15v2m-6 4h12a2 2 0 002-2v-6a2 2 0 00-2-2H6a2 2 0 00-2 2v6a2 2 0 002 2zm10-10V7a4 4 0 00-8 0v4h8z" />
                            </svg>
                            <span>Kebijakan Kunci Layar (Auto-Lock)</span>
                        </h3>
                        <span
                            v-if="screenLockState"
                            :class="[
                                'px-2 py-0.5 rounded text-xs font-bold uppercase',
                                screenLockState.sync_status === 'in_sync'
                                    ? 'bg-emerald-100 text-emerald-800'
                                    : 'bg-amber-100 text-amber-800'
                            ]"
                        >
                            {{ screenLockState.sync_status?.replace('_', ' ') }}
                        </span>
                        <span v-else class="text-xs text-slate-400">Belum Diatur</span>
                    </div>

                    <div class="space-y-3 text-xs">
                        <div>
                            <span class="text-slate-400 block mb-1">Target Durasi Idle:</span>
                            <div v-if="screenLockState && screenLockState.desired_config?.timeout_minutes !== undefined" class="font-bold text-slate-800">
                                <span v-if="screenLockState.desired_config.timeout_minutes > 0">
                                    {{ screenLockState.desired_config.timeout_minutes }} Menit ({{ screenLockState.desired_config.timeout_minutes * 60 }} Detik)
                                </span>
                                <span v-else class="text-rose-600 font-semibold">Nonaktif (Never Lock)</span>
                            </div>
                            <span v-else class="text-slate-400 italic">Belum dikonfigurasi</span>
                        </div>
                        <div>
                            <span class="text-slate-400 block mb-1">Kondisi Terlapor (Reported):</span>
                            <pre class="bg-slate-50 p-2.5 rounded-lg border border-slate-200 font-mono text-[11px] overflow-x-auto text-slate-700">{{ JSON.stringify(screenLockState?.reported_config, null, 2) || 'Belum diverifikasi' }}</pre>
                        </div>
                    </div>

                    <div class="pt-3 border-t border-slate-100 flex items-center gap-2">
                        <button
                            @click="openLockModal('set', 5)"
                            type="button"
                            class="px-3 py-1.5 bg-blue-50 hover:bg-blue-100 text-blue-700 border border-blue-200 rounded-lg text-xs font-semibold transition flex items-center gap-1.5"
                        >
                            <svg class="w-3.5 h-3.5" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                                <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M12 8v4l3 3m6-3a9 9 0 11-18 0 9 9 0 0118 0z" />
                            </svg>
                            <span>Atur Auto-Lock</span>
                        </button>
                        <button
                            @click="openLockModal('disable', 0)"
                            type="button"
                            class="px-3 py-1.5 bg-rose-50 hover:bg-rose-100 text-rose-700 border border-rose-200 rounded-lg text-xs font-semibold transition flex items-center gap-1.5"
                        >
                            <svg class="w-3.5 h-3.5" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                                <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M18.364 18.364A9 9 0 005.636 5.636m12.728 12.728A9 9 0 015.636 5.636m12.728 12.728L5.636 5.636" />
                            </svg>
                            <span>Hapus / Matikan Lock</span>
                        </button>
                    </div>
                </div>

                <!-- USB Storage Policy Card -->
                <div class="bg-white p-6 rounded-2xl border border-slate-200 shadow-2xs space-y-4">
                    <div class="flex items-center justify-between pb-3 border-b border-slate-100">
                        <h3 class="font-bold text-slate-900 text-sm flex items-center gap-2">
                            <svg class="w-4 h-4 text-blue-600" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                                <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M8 7v8a2 2 0 002 2h6M8 7V5a2 2 0 012-2h4.586a1 1 0 01.707.293l4.414 4.414a1 1 0 01.293.707V15a2 2 0 01-2 2h-2M8 7H6a2 2 0 00-2 2v10a2 2 0 002 2h8a2 2 0 002-2v-2" />
                            </svg>
                            <span>Proteksi USB Storage</span>
                        </h3>
                        <span
                            v-if="usbStorageState"
                            :class="[
                                'px-2 py-0.5 rounded text-xs font-bold uppercase',
                                usbStorageState.sync_status === 'in_sync'
                                    ? 'bg-emerald-100 text-emerald-800'
                                    : 'bg-amber-100 text-amber-800'
                            ]"
                        >
                            {{ usbStorageState.sync_status?.replace('_', ' ') }}
                        </span>
                        <span v-else class="text-xs text-slate-400">Belum Diatur</span>
                    </div>

                    <div class="space-y-3 text-xs">
                        <div>
                            <span class="text-slate-400 block mb-1">Status Kebijakan:</span>
                            <div v-if="usbStorageState && usbStorageState.desired_config?.action" class="font-bold">
                                <span
                                    v-if="usbStorageState.desired_config.action === 'block'"
                                    class="inline-flex items-center gap-1.5 px-2 py-0.5 rounded-md bg-rose-50 text-rose-700 border border-rose-200 font-semibold"
                                >
                                    <span class="w-1.5 h-1.5 rounded-full bg-rose-600"></span>
                                    Diblokir (Flashdisk & HDD)
                                </span>
                                <span
                                    v-else
                                    class="inline-flex items-center gap-1.5 px-2 py-0.5 rounded-md bg-emerald-50 text-emerald-700 border border-emerald-200 font-semibold"
                                >
                                    <span class="w-1.5 h-1.5 rounded-full bg-emerald-600"></span>
                                    Normal (Akses Penuh)
                                </span>
                            </div>
                            <span v-else class="text-slate-400 italic">Belum dikonfigurasi</span>
                        </div>

                        <div class="p-2.5 bg-blue-50/60 rounded-xl border border-blue-100 text-[11px] text-blue-900 leading-relaxed">
                            <span class="font-semibold text-blue-800 block mb-0.5">Mouse & Keyboard:</span>
                            Tetap berfungsi normal 100%. Hanya media penyimpanan massal USB yang dibatasi.
                        </div>

                        <div>
                            <span class="text-slate-400 block mb-1">Kondisi Terlapor (Reported):</span>
                            <pre class="bg-slate-50 p-2.5 rounded-lg border border-slate-200 font-mono text-[11px] overflow-x-auto text-slate-700">{{ JSON.stringify(usbStorageState?.reported_config, null, 2) || 'Belum diverifikasi' }}</pre>
                        </div>
                    </div>

                    <div class="pt-3 border-t border-slate-100 flex items-center gap-2">
                        <button
                            @click="openUsbModal('block')"
                            type="button"
                            class="px-3 py-1.5 bg-rose-50 hover:bg-rose-100 text-rose-700 border border-rose-200 rounded-lg text-xs font-semibold transition flex items-center gap-1.5"
                        >
                            <svg class="w-3.5 h-3.5" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                                <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M18.364 18.364A9 9 0 005.636 5.636m12.728 12.728A9 9 0 015.636 5.636m12.728 12.728L5.636 5.636" />
                            </svg>
                            <span>Blokir</span>
                        </button>
                        <button
                            @click="openUsbModal('unblock')"
                            type="button"
                            class="px-3 py-1.5 bg-emerald-50 hover:bg-emerald-100 text-emerald-700 border border-emerald-200 rounded-lg text-xs font-semibold transition flex items-center gap-1.5"
                        >
                            <svg class="w-3.5 h-3.5" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                                <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M5 13l4 4L19 7" />
                            </svg>
                            <span>Unblock</span>
                        </button>
                    </div>
                </div>
            </div>

            <!-- Deployment History on this Device -->
            <div class="bg-white rounded-2xl border border-slate-200 shadow-2xs p-6">
                <h3 class="font-bold text-slate-900 text-base mb-4">Riwayat Pekerjaan Deployment Pada Laptop Ini</h3>

                <div class="overflow-x-auto">
                    <table class="w-full text-left border-collapse text-xs">
                        <thead>
                            <tr class="bg-slate-50 border-b border-slate-200 text-slate-500 font-semibold uppercase text-[10px]">
                                <th class="py-2.5 px-4">Tugas Deployment</th>
                                <th class="py-2.5 px-4">Tipe</th>
                                <th class="py-2.5 px-4">Status Hasil</th>
                                <th class="py-2.5 px-4">Percobaan</th>
                                <th class="py-2.5 px-4">Waktu Mulai</th>
                                <th class="py-2.5 px-4">Waktu Selesai</th>
                                <th class="py-2.5 px-4">Pesan Terakhir</th>
                            </tr>
                        </thead>
                        <tbody class="divide-y divide-slate-100">
                            <tr v-for="item in device.deployment_items" :key="item.id">
                                <td class="py-3 px-4 font-semibold text-slate-900">
                                    <Link :href="`/deployments/${item.deployment_id}`" class="text-blue-600 hover:underline">
                                        {{ item.deployment?.title || `Deployment #${item.deployment_id}` }}
                                    </Link>
                                </td>
                                <td class="py-3 px-4 uppercase text-[11px] text-slate-500">
                                    {{ item.deployment?.type }}
                                </td>
                                <td class="py-3 px-4">
                                    <span
                                        :class="[
                                            'px-2 py-0.5 rounded-full font-semibold uppercase text-[10px]',
                                            item.status === 'succeeded'
                                                ? 'bg-emerald-100 text-emerald-800'
                                                : item.status === 'failed'
                                                ? 'bg-rose-100 text-rose-800'
                                                : item.status === 'offline'
                                                ? 'bg-slate-100 text-slate-700'
                                                : 'bg-blue-100 text-blue-800'
                                        ]"
                                    >
                                        {{ item.status }}
                                    </span>
                                </td>
                                <td class="py-3 px-4 font-mono">{{ item.attempt_count || 1 }}x</td>
                                <td class="py-3 px-4 text-slate-500">{{ formatDate(item.started_at) }}</td>
                                <td class="py-3 px-4 text-slate-500">{{ formatDate(item.finished_at) }}</td>
                                <td class="py-3 px-4 text-slate-500">
                                    {{ item.last_error_message || 'Sukses tanpa error.' }}
                                </td>
                            </tr>
                            <tr v-if="!device.deployment_items || device.deployment_items.length === 0">
                                <td colspan="7" class="py-8 text-center text-slate-400">
                                    Belum ada deployment yang ditargetkan ke perangkat ini.
                                </td>
                            </tr>
                        </tbody>
                    </table>
                </div>
            </div>

            <!-- Modal Ubah Sandi Laptop Ini -->
            <div
                v-if="showPasswordModal"
                class="fixed inset-0 z-50 flex items-center justify-center p-4 bg-blue-950/40 backdrop-blur-xs"
            >
                <div class="bg-white rounded-2xl border border-slate-200 shadow-2xl max-w-lg w-full p-6 space-y-4 max-h-[90vh] overflow-y-auto">
                    <div class="flex items-center justify-between pb-3 border-b border-slate-100">
                        <div>
                            <h3 class="font-bold text-slate-900 text-base">Kelola Kata Sandi: {{ device.hostname }}</h3>
                            <p class="text-xs text-slate-500">Perintah akan dikirim langsung via MeshCentral Agent.</p>
                        </div>
                        <button @click="showPasswordModal = false" class="text-slate-400 hover:text-slate-600 text-xl font-bold">&times;</button>
                    </div>

                    <!-- Mode Tabs -->
                    <div class="grid grid-cols-3 gap-1 bg-slate-100 p-1 rounded-xl text-xs font-semibold">
                        <button
                            type="button"
                            @click="openPasswordModal('reset_default')"
                            :class="[
                                'py-2 px-2.5 rounded-lg transition text-center',
                                passwordAction === 'reset_default' ? 'bg-white text-blue-700 shadow-xs' : 'text-slate-600 hover:text-slate-900'
                            ]"
                        >
                            Reset Default
                        </button>
                        <button
                            type="button"
                            @click="openPasswordModal('set')"
                            :class="[
                                'py-2 px-2.5 rounded-lg transition text-center',
                                passwordAction === 'set' ? 'bg-white text-slate-900 shadow-xs' : 'text-slate-600 hover:text-slate-900'
                            ]"
                        >
                            Sandi Kustom
                        </button>
                        <button
                            type="button"
                            @click="openPasswordModal('clear')"
                            :class="[
                                'py-2 px-2.5 rounded-lg transition text-center',
                                passwordAction === 'clear' ? 'bg-white text-rose-700 shadow-xs' : 'text-slate-600 hover:text-slate-900'
                            ]"
                        >
                            Hapus Sandi
                        </button>
                    </div>

                    <form @submit.prevent="submitPassword" class="space-y-4">
                        <!-- 1. Akun Windows Sasaran -->
                        <div>
                            <label class="block text-xs font-semibold text-slate-700 uppercase mb-2">1. Akun Windows Sasaran</label>
                            <div class="grid grid-cols-3 gap-2">
                                <label
                                    :class="[
                                        'p-3 rounded-xl border cursor-pointer transition text-xs flex flex-col items-center justify-center text-center gap-1.5 select-none',
                                        passwordForm.account_type === 'user' ? 'border-blue-500 bg-blue-50 text-blue-900 font-bold' : 'border-slate-200 bg-slate-50 text-slate-700'
                                    ]"
                                >
                                    <input type="radio" value="user" v-model="passwordForm.account_type" class="hidden" />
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
                                        passwordForm.account_type === 'administrator' ? 'border-purple-500 bg-purple-50 text-purple-900 font-bold' : 'border-slate-200 bg-slate-50 text-slate-700'
                                    ]"
                                >
                                    <input type="radio" value="administrator" v-model="passwordForm.account_type" class="hidden" />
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
                                        passwordForm.account_type === 'custom' ? 'border-blue-500 bg-blue-50 text-blue-900 font-bold' : 'border-slate-200 bg-slate-50 text-slate-700'
                                    ]"
                                >
                                    <input type="radio" value="custom" v-model="passwordForm.account_type" class="hidden" />
                                    <span>Akun Lain</span>
                                    <span class="text-[10px] text-slate-500 font-normal">Nama Kustom</span>
                                </label>
                            </div>

                            <div v-if="passwordForm.account_type === 'custom'" class="mt-2.5">
                                <label class="block text-[11px] font-semibold text-slate-600 mb-1">Ketik Nama Username Windows:</label>
                                <input
                                    v-model="passwordForm.custom_username"
                                    type="text"
                                    placeholder="Contoh: Staff1 / Kasir"
                                    class="w-full px-3 py-2 rounded-xl bg-slate-50 border border-slate-300 text-xs focus:bg-white focus:outline-none focus:ring-2 focus:ring-blue-500"
                                />
                            </div>
                        </div>

                        <!-- Reset Default -->
                        <div v-if="passwordAction === 'reset_default'" class="space-y-3">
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
                            <label class="flex items-center gap-2 text-xs font-semibold text-slate-800 p-2.5 bg-slate-50 rounded-xl border border-slate-200">
                                <input type="checkbox" checked disabled class="rounded text-blue-600" />
                                <span>Wajib ganti password saat login pertama (User must change password at next logon)</span>
                            </label>
                        </div>

                        <!-- Clear Password -->
                        <div v-if="passwordAction === 'clear'" class="space-y-2">
                            <div class="p-3.5 bg-rose-50 border border-rose-200 rounded-xl text-xs text-rose-900 space-y-1.5">
                                <div class="font-bold flex items-center gap-1.5 text-rose-700">
                                    <svg class="w-4 h-4" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                                        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M12 9v2m0 4h.01m-6.938 4h13.856c1.54 0 2.502-1.667 1.732-3L13.732 4c-.77-1.333-2.694-1.333-3.464 0L3.34 16c-.77 1.333.192 3 1.732 3z" />
                                    </svg>
                                    <span>Konfirmasi Penghapusan Kata Sandi</span>
                                </div>
                                <p class="text-[11px] leading-relaxed">
                                    Kata sandi akun Windows pada <strong>{{ device.hostname }}</strong> akan dikosongkan (blank). Laptop ini akan dapat login langsung tanpa password.
                                </p>
                            </div>
                        </div>

                        <!-- Set Custom Password -->
                        <div v-if="passwordAction === 'set'" class="space-y-3">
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
                                    :type="showPasswordText ? 'text' : 'password'"
                                    v-model="passwordForm.password"
                                    required
                                    placeholder="Masukkan kata sandi..."
                                    class="w-full px-3.5 py-2.5 rounded-xl bg-slate-50 border border-slate-300 text-xs font-mono tracking-wider focus:bg-white focus:outline-none focus:ring-2 focus:ring-blue-500 pr-10"
                                />
                                <button
                                    type="button"
                                    @click="showPasswordText = !showPasswordText"
                                    class="absolute right-3 top-1/2 -translate-y-1/2 text-slate-400 hover:text-slate-600"
                                >
                                    <svg v-if="!showPasswordText" class="w-4 h-4" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                                        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M15 12a3 3 0 11-6 0 3 3 0 016 0z" />
                                        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M2.458 12C3.732 7.943 7.523 5 12 5c4.478 0 8.268 2.943 9.542 7-1.274 4.057-5.064 7-9.542 7-4.477 0-8.268-2.943-9.542-7z" />
                                    </svg>
                                    <svg v-else class="w-4 h-4" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                                        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M13.875 18.825A10.05 10.05 0 0112 19c-4.478 0-8.268-2.943-9.543-7a9.97 9.97 0 011.563-3.029m5.858.908a3 3 0 114.243 4.243M9.878 9.878l4.242 4.242M9.88 9.88l-3.29-3.29m7.532 7.532l3.29 3.29M3 3l18 18" />
                                    </svg>
                                </button>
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
                                            1. Minimal panjang 8 karakter ({{ (passwordForm.password || '').length }}/8)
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

                            <!-- Security Flags -->
                            <div class="p-3 bg-slate-50 border border-slate-200 rounded-xl space-y-2">
                                <label class="flex items-center gap-2 cursor-pointer text-xs text-slate-700">
                                    <input
                                        type="checkbox"
                                        v-model="passwordForm.must_change_at_logon"
                                        :disabled="passwordForm.user_cannot_change_password"
                                        @change="onMustChangeToggle"
                                        class="rounded text-blue-600 focus:ring-blue-500"
                                    />
                                    <span><strong>Wajib ganti password</strong> saat login berikutnya (User must change password at next logon)</span>
                                </label>
                                <label class="flex items-center gap-2 cursor-pointer text-xs text-slate-700">
                                    <input
                                        type="checkbox"
                                        v-model="passwordForm.user_cannot_change_password"
                                        :disabled="passwordForm.must_change_at_logon"
                                        @change="onUserCannotChangeToggle"
                                        class="rounded text-blue-600 focus:ring-blue-500"
                                    />
                                    <span><strong>User cannot change password</strong> (Karyawan tidak bisa ganti)</span>
                                </label>
                                <!-- Expiration Policy Status & Control -->
                                <div v-if="passwordForm.account_type === 'administrator'" class="p-2.5 bg-purple-50 rounded-xl border border-purple-200 text-xs flex items-center justify-between">
                                    <div class="flex items-center gap-2 text-purple-900 font-medium">
                                        <svg class="w-4 h-4 text-purple-600 shrink-0" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                                            <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M9 12l2 2 4-4m5.618-4.016A11.955 11.955 0 0112 2.944a11.955 11.955 0 01-8.618 3.04A12.02 12.02 0 003 9c0 5.591 3.824 10.29 9 11.622 5.176-1.332 9-6.03 9-11.622 0-1.042-.133-2.052-.382-3.016z" />
                                        </svg>
                                        <span>Masa Berlaku Sandi: <strong>Tidak Pernah Kedaluwarsa</strong></span>
                                    </div>
                                    <span class="text-[10px] font-bold text-purple-700 bg-purple-100 px-2 py-0.5 rounded uppercase tracking-wider">Admin</span>
                                </div>
                                <div v-else class="p-2.5 bg-blue-50/70 border border-blue-200 rounded-xl space-y-1.5 text-xs">
                                    <div class="flex items-center justify-between">
                                        <span class="font-semibold text-blue-950 flex items-center gap-1.5">
                                            <svg class="w-4 h-4 text-blue-600" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                                                <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M12 8v4l3 3m6-3a9 9 0 11-18 0 9 9 0 0118 0z" />
                                            </svg>
                                            <span>Masa Berlaku Kata Sandi User:</span>
                                        </span>
                                        <span class="text-[10px] font-bold text-blue-700 bg-blue-100 px-2 py-0.5 rounded-full">
                                            {{ passwordForm.password_never_expires ? 'Tidak Kedaluwarsa' : '30 Hari' }}
                                        </span>
                                    </div>
                                    <label class="flex items-center gap-2 cursor-pointer text-[11px] text-slate-700 pt-0.5">
                                        <input
                                            type="checkbox"
                                            v-model="passwordForm.password_never_expires"
                                            class="rounded text-blue-600 focus:ring-blue-500"
                                        />
                                        <span>Pengecualian: Sandi tidak pernah kedaluwarsa (Default: rotasi tiap <strong>30 hari</strong>)</span>
                                    </label>
                                </div>
                            </div>
                        </div>

                        <div class="pt-3 flex justify-end gap-3 border-t border-slate-100">
                            <button
                                @click="showPasswordModal = false"
                                type="button"
                                class="px-4 py-2 bg-slate-100 text-slate-700 rounded-xl text-xs font-semibold hover:bg-slate-200 transition"
                            >
                                Batal
                            </button>
                            <button
                                v-if="passwordAction === 'reset_default'"
                                :disabled="passwordForm.processing"
                                type="submit"
                                class="px-4 py-2 bg-blue-600 hover:bg-blue-700 text-white rounded-xl text-xs font-semibold shadow-xs transition"
                            >
                                Reset ke Sandi Default (mptb1234)
                            </button>
                            <button
                                v-else-if="passwordAction === 'clear'"
                                :disabled="passwordForm.processing"
                                type="submit"
                                class="px-4 py-2 bg-rose-600 hover:bg-rose-700 text-white rounded-xl text-xs font-semibold shadow-xs transition"
                            >
                                Hapus Sandi Sekarang
                            </button>
                            <button
                                v-else
                                :disabled="passwordForm.processing || !isCustomPasswordValid"
                                type="submit"
                                class="px-4 py-2 bg-[#2196F3] hover:bg-[#1e88e5] disabled:opacity-50 disabled:cursor-not-allowed text-white rounded-xl text-xs font-semibold shadow-xs transition"
                            >
                                Terapkan Sandi Kustom
                            </button>
                        </div>
                    </form>
                </div>
            </div>

            <!-- Modal Atur / Hapus Kunci Layar Laptop Ini -->
            <div
                v-if="showLockModal"
                class="fixed inset-0 z-50 flex items-center justify-center p-4 bg-blue-950/40 backdrop-blur-xs"
            >
                <div class="bg-white rounded-2xl border border-slate-200 shadow-2xl max-w-lg w-full p-6 space-y-4 max-h-[90vh] overflow-y-auto">
                    <div class="flex items-center justify-between pb-3 border-b border-slate-100">
                        <div>
                            <h3 class="font-bold text-slate-900 text-base">
                                {{ lockAction === 'set' ? `Atur Auto-Lock: ${device.hostname}` : `Matikan Auto-Lock: ${device.hostname}` }}
                            </h3>
                            <p class="text-xs text-slate-500">Perintah akan dikirimkan langsung via MeshCentral Agent.</p>
                        </div>
                        <button @click="showLockModal = false" class="text-slate-400 hover:text-slate-600 text-xl font-bold">&times;</button>
                    </div>

                    <!-- Mode Tabs -->
                    <div class="grid grid-cols-2 gap-1 bg-slate-100 p-1 rounded-xl text-xs font-semibold">
                        <button
                            type="button"
                            @click="openLockModal('set', lockTimeoutMinutes || 5)"
                            :class="[
                                'py-2 px-3 rounded-lg transition text-center',
                                lockAction === 'set' ? 'bg-white text-blue-700 shadow-xs' : 'text-slate-600 hover:text-slate-900'
                            ]"
                        >
                            Atur Waktu Lock
                        </button>
                        <button
                            type="button"
                            @click="openLockModal('disable', 0)"
                            :class="[
                                'py-2 px-3 rounded-lg transition text-center',
                                lockAction === 'disable' ? 'bg-white text-rose-700 shadow-xs' : 'text-slate-600 hover:text-slate-900'
                            ]"
                        >
                            Hapus / Matikan Lock
                        </button>
                    </div>

                    <form @submit.prevent="submitLock" class="space-y-4">
                        <div v-if="lockAction === 'set'" class="space-y-3">
                            <label class="block text-xs font-semibold text-slate-700 uppercase">Pilih Durasi Idle Sebelum Terkunci</label>
                            <div class="grid grid-cols-5 gap-2">
                                <button
                                    v-for="mins in [1, 3, 5, 10, 15]"
                                    :key="mins"
                                    type="button"
                                    @click="setLockPreset(mins)"
                                    :class="[
                                        'py-2 px-2 rounded-xl border text-center transition font-semibold text-xs flex flex-col items-center select-none',
                                        lockTimeoutMinutes === mins && !lockCustomMinutes
                                            ? 'border-blue-500 bg-blue-50 text-blue-800 ring-2 ring-blue-500/20'
                                            : 'border-slate-200 bg-slate-50 text-slate-700 hover:bg-slate-100'
                                    ]"
                                >
                                    <span class="text-sm font-bold">{{ mins }}</span>
                                    <span class="text-[10px] text-slate-500">Menit</span>
                                </button>
                            </div>

                            <div class="p-3 bg-slate-50 border border-slate-200 rounded-xl space-y-1.5">
                                <label class="block text-[11px] font-semibold text-slate-700">Atau Masukkan Menit Kustom:</label>
                                <div class="flex items-center gap-2">
                                    <input
                                        type="number"
                                        min="1"
                                        max="1440"
                                        v-model="lockCustomMinutes"
                                        @input="onCustomMinutesInput($event.target.value)"
                                        placeholder="Contoh: 20"
                                        class="w-full px-3 py-2 rounded-xl bg-white border border-slate-300 text-xs focus:ring-2 focus:ring-blue-500"
                                    />
                                    <span class="text-xs text-slate-500 shrink-0">Menit</span>
                                </div>
                            </div>

                            <div class="p-3 bg-blue-50 border border-blue-200 rounded-xl flex items-center justify-between text-xs text-blue-950">
                                <span class="font-semibold">Target Durasi Auto-Lock:</span>
                                <span class="px-2.5 py-1 bg-white border border-blue-300 rounded-lg font-bold font-mono text-blue-700">
                                    {{ lockTimeoutMinutes }} Menit ({{ lockTimeoutMinutes * 60 }} Detik)
                                </span>
                            </div>
                        </div>

                        <div v-if="lockAction === 'disable'" class="space-y-2">
                            <div class="p-3.5 bg-rose-50 border border-rose-200 rounded-xl text-xs text-rose-900 space-y-1.5">
                                <div class="font-bold flex items-center gap-1.5 text-rose-700">
                                    <svg class="w-4 h-4" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                                        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M12 9v2m0 4h.01m-6.938 4h13.856c1.54 0 2.502-1.667 1.732-3L13.732 4c-.77-1.333-2.694-1.333-3.464 0L3.34 16c-.77 1.333.192 3 1.732 3z" />
                                    </svg>
                                    <span>Konfirmasi Matikan Auto-Lock</span>
                                </div>
                                <p class="text-[11px] leading-relaxed">
                                    Laptop <strong>{{ device.hostname }}</strong> tidak akan pernah mengunci otomatis saat ditinggal idle. Layar akan tetap menyala tanpa auto-lock.
                                </p>
                            </div>
                        </div>

                        <div class="pt-3 flex justify-end gap-3 border-t border-slate-100">
                            <button
                                @click="showLockModal = false"
                                type="button"
                                class="px-4 py-2 bg-slate-100 text-slate-700 rounded-xl text-xs font-semibold hover:bg-slate-200 transition"
                            >
                                Batal
                            </button>
                            <button
                                v-if="lockAction === 'set'"
                                :disabled="lockForm.processing"
                                type="submit"
                                class="px-4 py-2 bg-blue-600 hover:bg-blue-700 text-white rounded-xl text-xs font-semibold shadow-xs transition"
                            >
                                Terapkan Auto-Lock
                            </button>
                            <button
                                v-else
                                :disabled="lockForm.processing"
                                type="submit"
                                class="px-4 py-2 bg-rose-600 hover:bg-rose-700 text-white rounded-xl text-xs font-semibold shadow-xs transition"
                            >
                                Hapus / Matikan Auto-Lock
                            </button>
                        </div>
                    </form>
                </div>
            </div>

            <!-- Modal Kebijakan USB Storage Laptop Ini -->
            <div
                v-if="showUsbModal"
                class="fixed inset-0 z-50 flex items-center justify-center p-4 bg-blue-950/40 backdrop-blur-xs"
            >
                <div class="bg-white rounded-2xl border border-slate-200 shadow-2xl max-w-lg w-full p-6 space-y-4 max-h-[90vh] overflow-y-auto">
                    <div class="flex items-center justify-between pb-3 border-b border-slate-100">
                        <div>
                            <h3 class="font-bold text-slate-900 text-base">Kebijakan Port USB: {{ device.hostname }}</h3>
                            <p class="text-xs text-slate-500">Kendalikan akses penyimpanan port USB secara instan.</p>
                        </div>
                        <button @click="showUsbModal = false" class="text-slate-400 hover:text-slate-600 text-xl font-bold">&times;</button>
                    </div>

                    <!-- Mode Tabs -->
                    <div class="grid grid-cols-2 gap-1 bg-slate-100 p-1 rounded-xl text-xs font-semibold">
                        <button
                            type="button"
                            @click="usbAction = 'block'"
                            :class="[
                                'py-2 px-2.5 rounded-lg transition text-center flex items-center justify-center gap-1.5',
                                usbAction === 'block' ? 'bg-white text-rose-700 shadow-xs' : 'text-slate-600 hover:text-slate-900'
                            ]"
                        >
                            <span class="w-2 h-2 rounded-full bg-rose-500"></span>
                            Blokir Flashdisk / HDD
                        </button>
                        <button
                            type="button"
                            @click="usbAction = 'unblock'"
                            :class="[
                                'py-2 px-2.5 rounded-lg transition text-center flex items-center justify-center gap-1.5',
                                usbAction === 'unblock' ? 'bg-white text-emerald-700 shadow-xs' : 'text-slate-600 hover:text-slate-900'
                            ]"
                        >
                            <span class="w-2 h-2 rounded-full bg-emerald-500"></span>
                            Unblock / Normal
                        </button>
                    </div>

                    <form @submit.prevent="submitUsbPolicy" class="space-y-4">
                        <div v-if="usbAction === 'block'" class="space-y-3">
                            <div class="p-3.5 bg-rose-50 border border-rose-200 rounded-xl text-xs text-rose-950 space-y-2">
                                <div class="font-bold flex items-center gap-1.5 text-rose-700">
                                    <svg class="w-4 h-4" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                                        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M12 9v2m0 4h.01m-6.938 4h13.856c1.54 0 2.502-1.667 1.732-3L13.732 4c-.77-1.333-2.694-1.333-3.464 0L3.34 16c-.77 1.333.192 3 1.732 3z" />
                                    </svg>
                                    <span>Proteksi Anti Pencurian Data</span>
                                </div>
                                <p class="text-[11px] leading-relaxed">
                                    Laptop <strong>{{ device.hostname }}</strong> akan dinonaktifkan driver penyimpanan massal USB (USBSTOR Start = 4 & Removable Storage Policy). Flashdisk, USB HDD, dan SD card reader eksternal tidak akan terbaca di Windows Explorer.
                                </p>
                            </div>

                            <div class="p-3 bg-emerald-50 border border-emerald-200 rounded-xl text-xs text-emerald-950 flex items-start gap-2">
                                <svg class="w-4 h-4 text-emerald-600 shrink-0 mt-0.5" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                                    <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M9 12l2 2 4-4m6 2a9 9 0 11-18 0 9 9 0 0118 0z" />
                                </svg>
                                <div class="text-[11px] leading-relaxed">
                                    <strong>Mouse & Keyboard USB tetap 100% aman:</strong> Perangkat input HID (Human Interface Device) tidak dipengaruhi oleh kebijakan penyimpanan ini.
                                </div>
                            </div>
                        </div>

                        <div v-else class="space-y-3">
                            <div class="p-3.5 bg-emerald-50 border border-emerald-200 rounded-xl text-xs text-emerald-950 space-y-2">
                                <div class="font-bold flex items-center gap-1.5 text-emerald-700">
                                    <svg class="w-4 h-4" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                                        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M5 13l4 4L19 7" />
                                    </svg>
                                    <span>Pulihkan ke Setelan Semula</span>
                                </div>
                                <p class="text-[11px] leading-relaxed">
                                    Driver USBSTOR akan diaktifkan kembali (Start = 3) dan pembatasan removable storage dihapus. Flashdisk dan external harddisk akan kembali dapat dibaca dan ditulis normal seperti bawaan Windows.
                                </p>
                            </div>
                        </div>

                        <div class="pt-3 flex justify-end gap-3 border-t border-slate-100">
                            <button
                                @click="showUsbModal = false"
                                type="button"
                                class="px-4 py-2 bg-slate-100 text-slate-700 rounded-xl text-xs font-semibold hover:bg-slate-200 transition"
                            >
                                Batal
                            </button>
                            <button
                                v-if="usbAction === 'block'"
                                :disabled="usbForm.processing"
                                type="submit"
                                class="px-4 py-2 bg-rose-600 hover:bg-rose-700 text-white rounded-xl text-xs font-semibold shadow-xs transition"
                            >
                                Terapkan Blokir USB
                            </button>
                            <button
                                v-else
                                :disabled="usbForm.processing"
                                type="submit"
                                class="px-4 py-2 bg-emerald-600 hover:bg-emerald-700 text-white rounded-xl text-xs font-semibold shadow-xs transition"
                            >
                                Pulihkan / Unblock Normal
                            </button>
                        </div>
                    </form>
                </div>
            </div>
        </div>
    </AuthenticatedLayout>
</template>
