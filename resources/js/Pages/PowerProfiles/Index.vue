<script setup>
import { ref, computed } from 'vue';
import { Head, router, useForm } from '@inertiajs/vue3';
import AuthenticatedLayout from '@/Layouts/AuthenticatedLayout.vue';

const props = defineProps({
    profiles: {
        type: Array,
        default: () => [],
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

// Modals State
const showCreateModal = ref(false);
const showEditModal = ref(false);
const showDeleteModal = ref(false);
const showDeployModal = ref(false);

const profileToDelete = ref(null);
const selectedProfile = ref(null);
const deviceSearch = ref('');

// Forms
const createForm = useForm({
    name: '',
    description: '',
    ac_screen_timeout: 15,
    ac_sleep_timeout: 30,
    dc_screen_timeout: 5,
    dc_sleep_timeout: 15,
});

const editForm = useForm({
    id: null,
    name: '',
    description: '',
    ac_screen_timeout: 15,
    ac_sleep_timeout: 30,
    dc_screen_timeout: 5,
    dc_sleep_timeout: 15,
});

const deployForm = useForm({
    power_profile_id: null,
    target_type: 'all',
    target_room_number: '',
    target_group_ids: [],
    target_device_ids: [],
});

// Open Modals
const openCreate = () => {
    createForm.reset();
    createForm.clearErrors();
    showCreateModal.value = true;
};

const submitCreate = () => {
    createForm.post('/power-profiles', {
        onSuccess: () => {
            showCreateModal.value = false;
            createForm.reset();
        },
    });
};

const openEdit = (profile) => {
    editForm.clearErrors();
    editForm.id = profile.id;
    editForm.name = profile.name;
    editForm.description = profile.description || '';
    editForm.ac_screen_timeout = profile.ac_screen_timeout;
    editForm.ac_sleep_timeout = profile.ac_sleep_timeout;
    editForm.dc_screen_timeout = profile.dc_screen_timeout;
    editForm.dc_sleep_timeout = profile.dc_sleep_timeout;
    showEditModal.value = true;
};

const submitEdit = () => {
    editForm.put(`/power-profiles/${editForm.id}`, {
        onSuccess: () => {
            showEditModal.value = false;
        },
    });
};

const confirmDelete = (profile) => {
    profileToDelete.value = profile;
    showDeleteModal.value = true;
};

const submitDelete = () => {
    if (!profileToDelete.value) return;
    router.delete(`/power-profiles/${profileToDelete.value.id}`, {
        onSuccess: () => {
            showDeleteModal.value = false;
            profileToDelete.value = null;
        },
    });
};

const duplicateProfile = (id) => {
    router.post(`/power-profiles/${id}/duplicate`);
};

const openDeploy = (profile) => {
    selectedProfile.value = profile;
    deployForm.reset();
    deployForm.power_profile_id = profile.id;
    deployForm.target_type = 'all';
    deployForm.target_room_number = '';
    deployForm.target_group_ids = [];
    deployForm.target_device_ids = [];
    deviceSearch.value = '';
    showDeployModal.value = true;
};

const submitDeploy = () => {
    deployForm.post('/power-profiles/deploy', {
        onSuccess: () => {
            showDeployModal.value = false;
        },
    });
};

// Filtered Devices for Deploy Modal
const filteredDevices = computed(() => {
    if (!deviceSearch.value) return props.devices;
    const q = deviceSearch.value.toLowerCase();
    return props.devices.filter(
        (d) =>
            (d.hostname && d.hostname.toLowerCase().includes(q)) ||
            (d.ip_address && d.ip_address.toLowerCase().includes(q))
    );
});
</script>

<template>
    <AuthenticatedLayout title="Power & Sleep Center">
        <Head title="Power & Sleep Center - Laptop Management Center" />

        <div class="space-y-6 max-w-7xl mx-auto">
            <!-- Header Actions -->
            <div class="flex flex-col sm:flex-row sm:items-center justify-between gap-4">
                <div>
                    <h1 class="text-xl font-bold text-slate-900 tracking-tight">Power & Sleep Center</h1>
                    <p class="text-xs text-slate-500 mt-0.5">Kelola dan terapkan kebijakan penghematan daya (AC & Baterai) pada laptop kantor</p>
                </div>
                <div class="flex items-center gap-3">
                    <button
                        @click="openCreate"
                        type="button"
                        class="inline-flex items-center gap-2 px-4 py-2 bg-blue-600 hover:bg-blue-700 text-white text-xs font-semibold rounded-xl shadow-xs transition"
                    >
                        <svg class="w-4 h-4" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                            <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M12 4v16m8-8H4" />
                        </svg>
                        <span>Buat Profil Baru</span>
                    </button>
                </div>
            </div>

            <!-- Power Profiles Cards Grid -->
            <div class="grid grid-cols-1 md:grid-cols-2 lg:grid-cols-3 gap-6">
                <div
                    v-for="prof in profiles"
                    :key="prof.id"
                    class="bg-white rounded-2xl border border-slate-200/90 shadow-2xs p-6 flex flex-col justify-between hover:border-slate-300 hover:shadow-xs transition"
                >
                    <div class="space-y-4">
                        <div class="flex items-start justify-between gap-3">
                            <div class="min-w-0">
                                <h3 class="font-bold text-slate-900 text-base leading-snug truncate">{{ prof.name }}</h3>
                                <p class="text-xs text-slate-500 mt-1 line-clamp-2">
                                    {{ prof.description || 'Profil daya standar.' }}
                                </p>
                            </div>
                            <span class="px-2.5 py-0.5 rounded-full text-[10px] font-bold uppercase bg-emerald-100 text-emerald-800 shrink-0">
                                Aktif
                            </span>
                        </div>

                        <!-- AC Settings Box -->
                        <div class="p-3.5 bg-slate-50 rounded-xl border border-slate-100 space-y-2">
                            <div class="flex items-center gap-2 text-xs font-bold text-slate-800 pb-1.5 border-b border-slate-200/60">
                                <svg class="w-4 h-4 text-blue-600 shrink-0" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                                    <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M13 10V3L4 14h7v7l9-11h-7z" />
                                </svg>
                                <span>Colokan Listrik (AC Power)</span>
                            </div>
                            <div class="grid grid-cols-2 gap-2 text-xs">
                                <div>
                                    <span class="text-slate-400 block text-[10px]">Screen Off:</span>
                                    <strong class="text-slate-800">
                                        {{ prof.ac_screen_timeout ? prof.ac_screen_timeout + ' Menit' : 'Tidak Pernah' }}
                                    </strong>
                                </div>
                                <div>
                                    <span class="text-slate-400 block text-[10px]">Sleep Timeout:</span>
                                    <strong class="text-slate-800">
                                        {{ prof.ac_sleep_timeout ? prof.ac_sleep_timeout + ' Menit' : 'Tidak Pernah' }}
                                    </strong>
                                </div>
                            </div>
                        </div>

                        <!-- DC (Battery) Settings Box -->
                        <div class="p-3.5 bg-slate-50 rounded-xl border border-slate-100 space-y-2">
                            <div class="flex items-center gap-2 text-xs font-bold text-slate-800 pb-1.5 border-b border-slate-200/60">
                                <svg class="w-4 h-4 text-amber-600 shrink-0" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                                    <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M12 8v4l3 3m6-3a9 9 0 11-18 0 9 9 0 0118 0z" />
                                </svg>
                                <span>Baterai (Battery / DC)</span>
                            </div>
                            <div class="grid grid-cols-2 gap-2 text-xs">
                                <div>
                                    <span class="text-slate-400 block text-[10px]">Screen Off:</span>
                                    <strong class="text-slate-800">
                                        {{ prof.dc_screen_timeout ? prof.dc_screen_timeout + ' Menit' : 'Tidak Pernah' }}
                                    </strong>
                                </div>
                                <div>
                                    <span class="text-slate-400 block text-[10px]">Sleep Timeout:</span>
                                    <strong class="text-slate-800">
                                        {{ prof.dc_sleep_timeout ? prof.dc_sleep_timeout + ' Menit' : 'Tidak Pernah' }}
                                    </strong>
                                </div>
                            </div>
                        </div>
                    </div>

                    <!-- Footer Actions -->
                    <div class="pt-4 mt-5 border-t border-slate-100 flex items-center justify-between gap-2">
                        <div class="flex items-center gap-1.5">
                            <button
                                @click="duplicateProfile(prof.id)"
                                type="button"
                                class="p-2 bg-slate-100 hover:bg-slate-200 text-slate-600 rounded-lg text-xs font-semibold transition"
                                title="Duplikasi Profil"
                            >
                                <svg class="w-4 h-4" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                                    <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M8 16H6a2 2 0 01-2-2V6a2 2 0 012-2h8a2 2 0 012 2v2m-6 12h8a2 2 0 002-2v-8a2 2 0 00-2-2h-8a2 2 0 00-2 2v8a2 2 0 002 2z" />
                                </svg>
                            </button>

                            <button
                                @click="openEdit(prof)"
                                type="button"
                                class="p-2 bg-slate-100 hover:bg-slate-200 text-slate-600 rounded-lg text-xs font-semibold transition"
                                title="Edit Profil"
                            >
                                <svg class="w-4 h-4" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                                    <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M11 5H6a2 2 0 00-2 2v11a2 2 0 002 2h11a2 2 0 002-2v-5m-1.414-9.414a2 2 0 112.828 2.828L11.828 15H9v-2.828l8.586-8.586z" />
                                </svg>
                            </button>

                            <button
                                @click="confirmDelete(prof)"
                                type="button"
                                class="p-2 bg-rose-50 hover:bg-rose-100 text-rose-600 border border-rose-200/80 rounded-lg text-xs font-semibold transition"
                                title="Hapus Profil"
                            >
                                <svg class="w-4 h-4" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                                    <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M19 7l-.867 12.142A2 2 0 0116.138 21H7.862a2 2 0 01-1.995-1.858L5 7m5 4v6m4-6v6m1-10V4a1 1 0 00-1-1h-4a1 1 0 00-1 1v3M4 7h16" />
                                </svg>
                            </button>
                        </div>

                        <button
                            @click="openDeploy(prof)"
                            type="button"
                            class="px-4 py-2 bg-blue-600 hover:bg-blue-700 text-white rounded-xl text-xs font-semibold shadow-2xs transition flex items-center gap-1.5"
                        >
                            <svg class="w-4 h-4" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                                <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M8 7H5a2 2 0 00-2 2v9a2 2 0 002 2h14a2 2 0 002-2V9a2 2 0 00-2-2h-3m-1 4l-3 3m0 0l-3-3m3 3V4" />
                            </svg>
                            <span>Terapkan</span>
                        </button>
                    </div>
                </div>

                <!-- Empty State -->
                <div v-if="profiles.length === 0" class="col-span-full text-center py-16 bg-white rounded-2xl border border-dashed border-slate-300">
                    <p class="text-slate-400 text-sm">Belum ada profil daya yang dibuat.</p>
                    <button
                        @click="openCreate"
                        type="button"
                        class="mt-3 px-4 py-2 bg-blue-600 hover:bg-blue-700 text-white text-xs font-semibold rounded-xl transition"
                    >
                        Buat Profil Pertama
                    </button>
                </div>
            </div>

            <!-- Create Profile Modal -->
            <div
                v-if="showCreateModal"
                class="fixed inset-0 z-50 flex items-center justify-center p-4 bg-slate-900/60 backdrop-blur-xs"
            >
                <div class="bg-white rounded-2xl border border-slate-200 shadow-2xl max-w-lg w-full p-6 space-y-4">
                    <div class="flex items-center justify-between pb-3 border-b border-slate-100">
                        <h3 class="font-bold text-slate-900 text-base">Buat Profil Power & Sleep Baru</h3>
                        <button @click="showCreateModal = false" class="text-slate-400 hover:text-slate-600 text-xl font-bold">&times;</button>
                    </div>

                    <form @submit.prevent="submitCreate" class="space-y-4">
                        <div>
                            <label class="block text-xs font-semibold text-slate-700 uppercase mb-1">Nama Profil</label>
                            <input
                                v-model="createForm.name"
                                type="text"
                                required
                                placeholder="Contoh: Standar Operasional Cabang"
                                class="w-full px-3.5 py-2.5 rounded-xl bg-slate-50 border border-slate-300 text-xs focus:bg-white focus:outline-none focus:ring-2 focus:ring-blue-500"
                            />
                            <p v-if="createForm.errors.name" class="text-rose-600 text-[11px] mt-1">{{ createForm.errors.name }}</p>
                        </div>

                        <div>
                            <label class="block text-xs font-semibold text-slate-700 uppercase mb-1">Deskripsi</label>
                            <textarea
                                v-model="createForm.description"
                                rows="2"
                                placeholder="Tujuan atau peruntukan profil..."
                                class="w-full px-3.5 py-2 rounded-xl bg-slate-50 border border-slate-300 text-xs focus:bg-white focus:outline-none focus:ring-2 focus:ring-blue-500"
                            ></textarea>
                            <p v-if="createForm.errors.description" class="text-rose-600 text-[11px] mt-1">{{ createForm.errors.description }}</p>
                        </div>

                        <!-- AC Settings -->
                        <div class="p-3.5 bg-blue-50/60 rounded-xl border border-blue-100 space-y-3">
                            <p class="text-xs font-bold text-blue-900">Pengaturan Saat Colokan Listrik (AC)</p>
                            <div class="grid grid-cols-2 gap-3">
                                <div>
                                    <label class="block text-[11px] text-slate-600 mb-1">Matikan Layar (Menit):</label>
                                    <input
                                        v-model="createForm.ac_screen_timeout"
                                        type="number"
                                        min="0"
                                        max="720"
                                        required
                                        class="w-full px-3 py-1.5 rounded-lg bg-white border border-slate-300 text-xs font-medium"
                                    />
                                    <span class="text-[10px] text-slate-400">0 = Jangan pernah matikan</span>
                                </div>
                                <div>
                                    <label class="block text-[11px] text-slate-600 mb-1">Sleep Mode (Menit):</label>
                                    <input
                                        v-model="createForm.ac_sleep_timeout"
                                        type="number"
                                        min="0"
                                        max="720"
                                        required
                                        class="w-full px-3 py-1.5 rounded-lg bg-white border border-slate-300 text-xs font-medium"
                                    />
                                    <span class="text-[10px] text-slate-400">0 = Jangan pernah sleep</span>
                                </div>
                            </div>
                        </div>

                        <!-- DC Settings -->
                        <div class="p-3.5 bg-amber-50/60 rounded-xl border border-amber-100 space-y-3">
                            <p class="text-xs font-bold text-amber-900">Pengaturan Saat Menggunakan Baterai (DC)</p>
                            <div class="grid grid-cols-2 gap-3">
                                <div>
                                    <label class="block text-[11px] text-slate-600 mb-1">Matikan Layar (Menit):</label>
                                    <input
                                        v-model="createForm.dc_screen_timeout"
                                        type="number"
                                        min="0"
                                        max="720"
                                        required
                                        class="w-full px-3 py-1.5 rounded-lg bg-white border border-slate-300 text-xs font-medium"
                                    />
                                </div>
                                <div>
                                    <label class="block text-[11px] text-slate-600 mb-1">Sleep Mode (Menit):</label>
                                    <input
                                        v-model="createForm.dc_sleep_timeout"
                                        type="number"
                                        min="0"
                                        max="720"
                                        required
                                        class="w-full px-3 py-1.5 rounded-lg bg-white border border-slate-300 text-xs font-medium"
                                    />
                                </div>
                            </div>
                        </div>

                        <div class="pt-3 flex justify-end gap-3 border-t border-slate-100">
                            <button
                                @click="showCreateModal = false"
                                type="button"
                                class="px-4 py-2 bg-slate-100 text-slate-700 rounded-xl text-xs font-semibold hover:bg-slate-200 transition"
                            >
                                Batal
                            </button>
                            <button
                                :disabled="createForm.processing"
                                type="submit"
                                class="px-4 py-2 bg-blue-600 hover:bg-blue-700 text-white rounded-xl text-xs font-semibold shadow-xs transition"
                            >
                                {{ createForm.processing ? 'Menyimpan...' : 'Simpan Profil' }}
                            </button>
                        </div>
                    </form>
                </div>
            </div>

            <!-- Edit Profile Modal -->
            <div
                v-if="showEditModal"
                class="fixed inset-0 z-50 flex items-center justify-center p-4 bg-slate-900/60 backdrop-blur-xs"
            >
                <div class="bg-white rounded-2xl border border-slate-200 shadow-2xl max-w-lg w-full p-6 space-y-4">
                    <div class="flex items-center justify-between pb-3 border-b border-slate-100">
                        <h3 class="font-bold text-slate-900 text-base">Edit Profil Power & Sleep</h3>
                        <button @click="showEditModal = false" class="text-slate-400 hover:text-slate-600 text-xl font-bold">&times;</button>
                    </div>

                    <form @submit.prevent="submitEdit" class="space-y-4">
                        <div>
                            <label class="block text-xs font-semibold text-slate-700 uppercase mb-1">Nama Profil</label>
                            <input
                                v-model="editForm.name"
                                type="text"
                                required
                                class="w-full px-3.5 py-2.5 rounded-xl bg-slate-50 border border-slate-300 text-xs focus:bg-white focus:outline-none focus:ring-2 focus:ring-blue-500"
                            />
                            <p v-if="editForm.errors.name" class="text-rose-600 text-[11px] mt-1">{{ editForm.errors.name }}</p>
                        </div>

                        <div>
                            <label class="block text-xs font-semibold text-slate-700 uppercase mb-1">Deskripsi</label>
                            <textarea
                                v-model="editForm.description"
                                rows="2"
                                class="w-full px-3.5 py-2 rounded-xl bg-slate-50 border border-slate-300 text-xs focus:bg-white focus:outline-none focus:ring-2 focus:ring-blue-500"
                            ></textarea>
                            <p v-if="editForm.errors.description" class="text-rose-600 text-[11px] mt-1">{{ editForm.errors.description }}</p>
                        </div>

                        <!-- AC Settings -->
                        <div class="p-3.5 bg-blue-50/60 rounded-xl border border-blue-100 space-y-3">
                            <p class="text-xs font-bold text-blue-900">Pengaturan Saat Colokan Listrik (AC)</p>
                            <div class="grid grid-cols-2 gap-3">
                                <div>
                                    <label class="block text-[11px] text-slate-600 mb-1">Matikan Layar (Menit):</label>
                                    <input
                                        v-model="editForm.ac_screen_timeout"
                                        type="number"
                                        min="0"
                                        max="720"
                                        required
                                        class="w-full px-3 py-1.5 rounded-lg bg-white border border-slate-300 text-xs font-medium"
                                    />
                                    <span class="text-[10px] text-slate-400">0 = Jangan pernah matikan</span>
                                </div>
                                <div>
                                    <label class="block text-[11px] text-slate-600 mb-1">Sleep Mode (Menit):</label>
                                    <input
                                        v-model="editForm.ac_sleep_timeout"
                                        type="number"
                                        min="0"
                                        max="720"
                                        required
                                        class="w-full px-3 py-1.5 rounded-lg bg-white border border-slate-300 text-xs font-medium"
                                    />
                                    <span class="text-[10px] text-slate-400">0 = Jangan pernah sleep</span>
                                </div>
                            </div>
                        </div>

                        <!-- DC Settings -->
                        <div class="p-3.5 bg-amber-50/60 rounded-xl border border-amber-100 space-y-3">
                            <p class="text-xs font-bold text-amber-900">Pengaturan Saat Menggunakan Baterai (DC)</p>
                            <div class="grid grid-cols-2 gap-3">
                                <div>
                                    <label class="block text-[11px] text-slate-600 mb-1">Matikan Layar (Menit):</label>
                                    <input
                                        v-model="editForm.dc_screen_timeout"
                                        type="number"
                                        min="0"
                                        max="720"
                                        required
                                        class="w-full px-3 py-1.5 rounded-lg bg-white border border-slate-300 text-xs font-medium"
                                    />
                                </div>
                                <div>
                                    <label class="block text-[11px] text-slate-600 mb-1">Sleep Mode (Menit):</label>
                                    <input
                                        v-model="editForm.dc_sleep_timeout"
                                        type="number"
                                        min="0"
                                        max="720"
                                        required
                                        class="w-full px-3 py-1.5 rounded-lg bg-white border border-slate-300 text-xs font-medium"
                                    />
                                </div>
                            </div>
                        </div>

                        <div class="pt-3 flex justify-end gap-3 border-t border-slate-100">
                            <button
                                @click="showEditModal = false"
                                type="button"
                                class="px-4 py-2 bg-slate-100 text-slate-700 rounded-xl text-xs font-semibold hover:bg-slate-200 transition"
                            >
                                Batal
                            </button>
                            <button
                                :disabled="editForm.processing"
                                type="submit"
                                class="px-4 py-2 bg-blue-600 hover:bg-blue-700 text-white rounded-xl text-xs font-semibold shadow-xs transition"
                            >
                                {{ editForm.processing ? 'Menyimpan...' : 'Simpan Perubahan' }}
                            </button>
                        </div>
                    </form>
                </div>
            </div>

            <!-- Delete Confirmation Modal (User Request #4) -->
            <div
                v-if="showDeleteModal"
                class="fixed inset-0 z-50 flex items-center justify-center p-4 bg-slate-900/60 backdrop-blur-xs"
            >
                <div class="bg-white rounded-2xl border border-slate-200 shadow-2xl max-w-md w-full p-6 space-y-4">
                    <div class="flex items-center gap-3">
                        <div class="w-10 h-10 rounded-xl bg-rose-100 text-rose-600 flex items-center justify-center shrink-0">
                            <svg class="w-5 h-5" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                                <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M19 7l-.867 12.142A2 2 0 0116.138 21H7.862a2 2 0 01-1.995-1.858L5 7m5 4v6m4-6v6m1-10V4a1 1 0 00-1-1h-4a1 1 0 00-1 1v3M4 7h16" />
                            </svg>
                        </div>
                        <div>
                            <h3 class="font-bold text-slate-900 text-base">Hapus Profil Power & Sleep?</h3>
                            <p class="text-xs text-slate-500 mt-0.5">Tindakan ini tidak dapat dibatalkan.</p>
                        </div>
                    </div>

                    <div class="p-3 bg-slate-50 rounded-xl border border-slate-100 text-xs text-slate-700">
                        Apakah Anda yakin ingin menghapus profil <strong class="text-slate-900">"{{ profileToDelete?.name }}"</strong>? Profil ini akan dihapus dari katalog.
                    </div>

                    <div class="pt-3 flex justify-end gap-3 border-t border-slate-100">
                        <button
                            @click="showDeleteModal = false"
                            type="button"
                            class="px-4 py-2 bg-slate-100 text-slate-700 rounded-xl text-xs font-semibold hover:bg-slate-200 transition"
                        >
                            Batal
                        </button>
                        <button
                            @click="submitDelete"
                            type="button"
                            class="px-4 py-2 bg-rose-600 hover:bg-rose-700 text-white rounded-xl text-xs font-semibold shadow-xs transition"
                        >
                            Hapus Profil
                        </button>
                    </div>
                </div>
            </div>

            <!-- Deploy Profile Modal -->
            <div
                v-if="showDeployModal"
                class="fixed inset-0 z-50 flex items-center justify-center p-4 bg-slate-900/60 backdrop-blur-xs"
            >
                <div class="bg-white rounded-2xl border border-slate-200 shadow-2xl max-w-xl w-full p-6 space-y-4">
                    <div class="flex items-center justify-between pb-3 border-b border-slate-100">
                        <div>
                            <h3 class="font-bold text-slate-900 text-base">Terapkan Profil Power ke Laptop</h3>
                            <p class="text-xs text-slate-500 mt-0.5">{{ selectedProfile?.name }}</p>
                        </div>
                        <button @click="showDeployModal = false" class="text-slate-400 hover:text-slate-600 text-xl font-bold">&times;</button>
                    </div>

                    <form @submit.prevent="submitDeploy" class="space-y-4">
                        <div>
                            <label class="block text-xs font-semibold text-slate-700 uppercase mb-2">Pilih Sasaran Target</label>
                            <div class="grid grid-cols-2 sm:grid-cols-4 gap-2">
                                <label
                                    :class="[
                                        'p-2.5 rounded-xl border cursor-pointer transition text-xs flex flex-col items-center justify-center text-center gap-1 select-none',
                                        deployForm.target_type === 'all'
                                            ? 'border-blue-500 bg-blue-50 text-blue-900 font-bold ring-2 ring-blue-500/20'
                                            : 'border-slate-200 bg-slate-50 text-slate-700 hover:bg-slate-100'
                                    ]"
                                >
                                    <input type="radio" value="all" v-model="deployForm.target_type" class="hidden" />
                                    <span>Semua Laptop</span>
                                    <span class="text-[10px] text-slate-500 font-normal">({{ totalDevices }} unit)</span>
                                </label>

                                <label
                                    :class="[
                                        'p-2.5 rounded-xl border cursor-pointer transition text-xs flex flex-col items-center justify-center text-center gap-1 select-none',
                                        deployForm.target_type === 'room'
                                            ? 'border-blue-500 bg-blue-50 text-blue-900 font-bold ring-2 ring-blue-500/20'
                                            : 'border-slate-200 bg-slate-50 text-slate-700 hover:bg-slate-100'
                                    ]"
                                >
                                    <input type="radio" value="room" v-model="deployForm.target_type" class="hidden" />
                                    <span>Per Ruangan</span>
                                    <span class="text-[10px] text-slate-500 font-normal">({{ rooms.length }} ruangan)</span>
                                </label>

                                <label
                                    :class="[
                                        'p-2.5 rounded-xl border cursor-pointer transition text-xs flex flex-col items-center justify-center text-center gap-1 select-none',
                                        deployForm.target_type === 'group'
                                            ? 'border-blue-500 bg-blue-50 text-blue-900 font-bold ring-2 ring-blue-500/20'
                                            : 'border-slate-200 bg-slate-50 text-slate-700 hover:bg-slate-100'
                                    ]"
                                >
                                    <input type="radio" value="group" v-model="deployForm.target_type" class="hidden" />
                                    <span>Grup Divisi</span>
                                    <span class="text-[10px] text-slate-500 font-normal">({{ groups.length }} grup)</span>
                                </label>

                                <label
                                    :class="[
                                        'p-2.5 rounded-xl border cursor-pointer transition text-xs flex flex-col items-center justify-center text-center gap-1 select-none',
                                        deployForm.target_type === 'devices'
                                            ? 'border-blue-500 bg-blue-50 text-blue-900 font-bold ring-2 ring-blue-500/20'
                                            : 'border-slate-200 bg-slate-50 text-slate-700 hover:bg-slate-100'
                                    ]"
                                >
                                    <input type="radio" value="devices" v-model="deployForm.target_type" class="hidden" />
                                    <span>Pilih Per Laptop</span>
                                    <span class="text-[10px] text-slate-500 font-normal">Spesifik unit</span>
                                </label>
                            </div>
                        </div>

                        <!-- Room Selector -->
                        <div v-if="deployForm.target_type === 'room'" class="space-y-2 pt-1">
                            <div class="flex items-center justify-between">
                                <label class="block text-xs font-semibold text-slate-700 uppercase">Pilih Ruangan Target</label>
                                <span class="text-[10px] text-blue-600 font-semibold">Subnet DHCP: 192.168.[Ruangan].x</span>
                            </div>
                            <select
                                v-model="deployForm.target_room_number"
                                required
                                class="w-full py-2.5 px-3 rounded-xl bg-slate-50 border border-slate-300 text-xs font-medium focus:bg-white focus:outline-none focus:ring-2 focus:ring-blue-500"
                            >
                                <option value="">-- Pilih Ruangan Sasaran --</option>
                                <option v-for="r in rooms" :key="r.number" :value="r.number">
                                    Ruangan {{ r.number }} &mdash; {{ r.count }} laptop ({{ r.online_count }} online) &middot; Subnet 192.168.{{ r.number }}.x
                                </option>
                            </select>
                        </div>

                        <!-- Group Selector -->
                        <div v-if="deployForm.target_type === 'group'" class="space-y-2 pt-1">
                            <label class="block text-xs font-semibold text-slate-700 uppercase">Pilih Grup Target</label>
                            <div class="max-h-44 overflow-y-auto space-y-1.5 p-2 bg-slate-50 rounded-xl border border-slate-200">
                                <label
                                    v-for="grp in groups"
                                    :key="grp.id"
                                    class="flex items-center justify-between text-xs text-slate-800 p-2 rounded-lg hover:bg-slate-100 cursor-pointer"
                                >
                                    <div class="flex items-center gap-2">
                                        <input
                                            type="checkbox"
                                            :value="grp.id"
                                            v-model="deployForm.target_group_ids"
                                            class="rounded text-blue-600"
                                        />
                                        <span class="font-medium">{{ grp.name }}</span>
                                    </div>
                                    <span class="text-[11px] text-slate-400 font-mono">{{ grp.devices_count || 0 }} laptop</span>
                                </label>
                            </div>
                        </div>

                        <!-- Device Selector -->
                        <div v-if="deployForm.target_type === 'devices'" class="space-y-2 pt-1">
                            <div class="flex items-center justify-between">
                                <label class="block text-xs font-semibold text-slate-700 uppercase">Cari & Pilih Laptop</label>
                                <span class="text-[10px] text-slate-500">Cari nomor LAP / IP</span>
                            </div>
                            <input
                                v-model="deviceSearch"
                                type="text"
                                placeholder="Ketik nomor LAP-XXXX atau IP..."
                                class="w-full px-3 py-1.5 rounded-xl bg-slate-50 border border-slate-300 text-xs focus:bg-white focus:outline-none focus:ring-1 focus:ring-blue-500"
                            />
                            <div class="max-h-48 overflow-y-auto space-y-1 p-2 bg-slate-50 rounded-xl border border-slate-200">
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

                        <div class="p-3 bg-blue-50/70 border border-blue-200 rounded-xl text-[11px] text-blue-900 flex items-center gap-2">
                            <svg class="w-4 h-4 text-blue-600 shrink-0" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                                <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M13 16h-1v-4h-1m1-4h.01M21 12a9 9 0 11-18 0 9 9 0 0118 0z" />
                            </svg>
                            <span>Sistem akan memvalidasi ulang (read-back) nilai powercfg di Windows dan mendeteksi apakah kebijakan Group Policy menimpa setting ini.</span>
                        </div>

                        <div class="pt-3 flex justify-end gap-3 border-t border-slate-100">
                            <button
                                @click="showDeployModal = false"
                                type="button"
                                class="px-4 py-2 bg-slate-100 text-slate-700 rounded-xl text-xs font-semibold hover:bg-slate-200 transition"
                            >
                                Batal
                            </button>
                            <button
                                :disabled="deployForm.processing"
                                type="submit"
                                class="px-5 py-2 bg-blue-600 hover:bg-blue-700 text-white rounded-xl text-xs font-semibold shadow-xs transition"
                            >
                                {{ deployForm.processing ? 'Memproses...' : 'Mulai Deployment' }}
                            </button>
                        </div>
                    </form>
                </div>
            </div>
        </div>
    </AuthenticatedLayout>
</template>

