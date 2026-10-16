<script setup>
import { ref, computed } from 'vue';
import { Head, Link, router, useForm } from '@inertiajs/vue3';
import AuthenticatedLayout from '@/Layouts/AuthenticatedLayout.vue';

const props = defineProps({
    wallpapers: {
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

// Modals
const showUploadModal = ref(false);
const showEditModal = ref(false);
const showDeleteModal = ref(false);
const showDeployModal = ref(false);

const wallpaperToDelete = ref(null);
const selectedWallpaper = ref(null);
const uploadPreviewUrl = ref(null);
const editPreviewUrl = ref(null);
const deviceSearch = ref('');

// Upload Form
const uploadForm = useForm({
    name: '',
    description: '',
    image: null,
});

// Edit Form
const editForm = useForm({
    id: null,
    name: '',
    description: '',
    image: null,
});

// Deploy Form
const deployForm = useForm({
    wallpaper_id: null,
    apply_to: 'desktop',
    target_type: 'all',
    target_room_number: '',
    target_group_ids: [],
    target_device_ids: [],
});

const onUploadFileChange = (e) => {
    const file = e.target.files[0];
    if (file) {
        uploadForm.image = file;
        uploadPreviewUrl.value = URL.createObjectURL(file);
    }
};

const onEditFileChange = (e) => {
    const file = e.target.files[0];
    if (file) {
        editForm.image = file;
        editPreviewUrl.value = URL.createObjectURL(file);
    }
};

const openUpload = () => {
    uploadForm.reset();
    uploadForm.clearErrors();
    uploadPreviewUrl.value = null;
    showUploadModal.value = true;
};

const submitUpload = () => {
    uploadForm.post('/wallpapers', {
        forceFormData: true,
        onSuccess: () => {
            showUploadModal.value = false;
            uploadForm.reset();
            uploadPreviewUrl.value = null;
        },
    });
};

const openEdit = (wp) => {
    editForm.clearErrors();
    editForm.id = wp.id;
    editForm.name = wp.name;
    editForm.description = wp.description || '';
    editForm.image = null;
    editPreviewUrl.value = `/wallpapers/${wp.id}/preview`;
    showEditModal.value = true;
};

const submitEdit = () => {
    // If a new image is provided, send via POST with _method = PUT for multipart
    if (editForm.image) {
        editForm
            .transform((data) => ({
                ...data,
                _method: 'PUT',
            }))
            .post(`/wallpapers/${editForm.id}`, {
                forceFormData: true,
                onSuccess: () => {
                    showEditModal.value = false;
                },
            });
    } else {
        editForm.put(`/wallpapers/${editForm.id}`, {
            onSuccess: () => {
                showEditModal.value = false;
            },
        });
    }
};

const confirmDelete = (wp) => {
    wallpaperToDelete.value = wp;
    showDeleteModal.value = true;
};

const submitDelete = () => {
    if (!wallpaperToDelete.value) return;
    router.delete(`/wallpapers/${wallpaperToDelete.value.id}`, {
        onSuccess: () => {
            showDeleteModal.value = false;
            wallpaperToDelete.value = null;
        },
    });
};

const openDeploy = (wp) => {
    selectedWallpaper.value = wp;
    deployForm.reset();
    deployForm.wallpaper_id = wp.id;
    deployForm.apply_to = 'desktop';
    deployForm.target_type = 'all';
    deployForm.target_room_number = '';
    deployForm.target_group_ids = [];
    deployForm.target_device_ids = [];
    deviceSearch.value = '';
    showDeployModal.value = true;
};

const submitDeploy = () => {
    deployForm.post('/wallpapers/deploy', {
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

const formatFileSize = (bytes) => {
    if (!bytes) return '0 KB';
    return `${(bytes / 1024).toFixed(1)} KB`;
};

const formatDate = (dateStr) => {
    if (!dateStr) return '—';
    const d = new Date(dateStr);
    return d.toLocaleDateString('id-ID', {
        day: '2-digit',
        month: 'short',
        year: 'numeric',
    });
};
</script>

<template>
    <AuthenticatedLayout title="Wallpaper & Lock Screen Center">
        <Head title="Wallpaper & Lock Screen Center - Laptop Management Center" />

        <div class="space-y-6 max-w-7xl mx-auto">
            <!-- Header Actions -->
            <div class="flex flex-col sm:flex-row sm:items-center justify-between gap-4">
                <div>
                    <h1 class="text-xl font-bold text-slate-900 tracking-tight">Wallpaper & Lock Screen Center</h1>
                    <p class="text-xs text-slate-500 mt-0.5">Kelola katalog dan terapkan wallpaper desktop serta gambar lock screen pada laptop kantor</p>
                </div>
                <div class="flex items-center gap-3">
                    <button
                        @click="openUpload"
                        type="button"
                        class="px-4 py-2 bg-blue-600 hover:bg-blue-700 text-white text-xs font-semibold rounded-xl shadow-xs transition inline-flex items-center gap-2"
                    >
                        <svg class="w-4 h-4" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                            <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M12 4v16m8-8H4" />
                        </svg>
                        <span>Upload Wallpaper Baru</span>
                    </button>
                </div>
            </div>

            <!-- Sub-navigation Tabs -->
            <div class="flex items-center gap-2 border-b border-slate-200">
                <Link
                    href="/wallpapers"
                    class="px-4 py-2.5 text-xs font-bold border-b-2 border-blue-600 text-blue-600 flex items-center gap-2 transition"
                >
                    <svg class="w-4 h-4" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M4 16l4.586-4.586a2 2 0 012.828 0L16 16m-2-2l1.586-1.586a2 2 0 012.828 0L20 14m-6-6h.01M6 20h12a2 2 0 002-2V6a2 2 0 00-2-2H6a2 2 0 00-2 2v12a2 2 0 002 2z" />
                    </svg>
                    <span>Katalog Wallpaper</span>
                </Link>
                <Link
                    href="/wallpapers/history"
                    class="px-4 py-2.5 text-xs font-semibold text-slate-500 hover:text-slate-800 border-b-2 border-transparent transition flex items-center gap-2"
                >
                    <svg class="w-4 h-4" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M9 5H7a2 2 0 00-2 2v12a2 2 0 002 2h10a2 2 0 002-2V7a2 2 0 00-2-2h-2M9 5a2 2 0 002 2h2a2 2 0 002-2M9 5a2 2 0 012-2h2a2 2 0 012 2m-3 7h3m-3 4h3m-6-4h.01M9 16h.01" />
                    </svg>
                    <span>Riwayat Penggantian Setiap Device</span>
                </Link>
            </div>

            <!-- Wallpaper Catalog Grid -->
            <div class="grid grid-cols-1 md:grid-cols-2 lg:grid-cols-3 gap-6">
                <div
                    v-for="wp in wallpapers"
                    :key="wp.id"
                    class="bg-white rounded-2xl border border-slate-200/90 shadow-2xs overflow-hidden flex flex-col justify-between hover:border-slate-300 hover:shadow-xs transition"
                >
                    <div>
                        <!-- Image Preview -->
                        <div class="h-44 w-full bg-slate-900 relative overflow-hidden group">
                            <img
                                :src="`/wallpapers/${wp.id}/preview`"
                                :alt="wp.name"
                                class="w-full h-full object-cover group-hover:scale-105 transition duration-300"
                            />
                            <div class="absolute inset-0 bg-gradient-to-t from-black/70 via-transparent to-transparent"></div>
                            <span class="absolute bottom-2.5 left-3 text-[11px] font-mono text-white/90 bg-black/50 px-2 py-0.5 rounded backdrop-blur-xs">
                                {{ formatFileSize(wp.file_size) }} · {{ wp.mime_type?.split('/')[1]?.toUpperCase() || 'IMG' }}
                            </span>
                        </div>

                        <!-- Metadata -->
                        <div class="p-5 space-y-2">
                            <h3 class="font-bold text-slate-900 text-base leading-snug truncate">{{ wp.name }}</h3>
                            <p class="text-xs text-slate-500 line-clamp-2">
                                {{ wp.description || 'Tanpa deskripsi tambahan.' }}
                            </p>

                            <div class="pt-2 text-[10px] text-slate-400 font-mono truncate" :title="`SHA256: ${wp.sha256}`">
                                SHA256: {{ wp.sha256 ? wp.sha256.substring(0, 16) + '...' : '—' }}
                            </div>
                        </div>
                    </div>

                    <!-- Footer & Actions -->
                    <div class="p-5 pt-0 border-t border-slate-100 flex items-center justify-between mt-4">
                        <span class="text-[11px] text-slate-400">{{ formatDate(wp.created_at) }}</span>
                        <div class="flex items-center gap-1.5">
                            <button
                                @click="openDeploy(wp)"
                                type="button"
                                class="px-3 py-1.5 bg-blue-600 hover:bg-blue-700 text-white rounded-xl text-xs font-semibold shadow-2xs transition flex items-center gap-1"
                            >
                                <svg class="w-3.5 h-3.5" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                                    <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M8 7H5a2 2 0 00-2 2v9a2 2 0 002 2h14a2 2 0 002-2V9a2 2 0 00-2-2h-3m-1 4l-3 3m0 0l-3-3m3 3V4" />
                                </svg>
                                <span>Terapkan</span>
                            </button>

                            <button
                                @click="openEdit(wp)"
                                type="button"
                                class="p-2 bg-slate-100 hover:bg-slate-200 text-slate-700 rounded-lg text-xs font-semibold transition"
                                title="Edit Wallpaper"
                            >
                                <svg class="w-3.5 h-3.5" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                                    <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M11 5H6a2 2 0 00-2 2v11a2 2 0 002 2h11a2 2 0 002-2v-5m-1.414-9.414a2 2 0 112.828 2.828L11.828 15H9v-2.828l8.586-8.586z" />
                                </svg>
                            </button>

                            <button
                                @click="confirmDelete(wp)"
                                type="button"
                                class="p-2 bg-rose-50 hover:bg-rose-100 text-rose-600 border border-rose-200/80 rounded-lg text-xs font-semibold transition"
                                title="Hapus Wallpaper"
                            >
                                <svg class="w-3.5 h-3.5" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                                    <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M19 7l-.867 12.142A2 2 0 0116.138 21H7.862a2 2 0 01-1.995-1.858L5 7m5 4v6m4-6v6m1-10V4a1 1 0 00-1-1h-4a1 1 0 00-1 1v3M4 7h16" />
                                </svg>
                            </button>
                        </div>
                    </div>
                </div>

                <!-- Empty State -->
                <div v-if="wallpapers.length === 0" class="col-span-full text-center py-16 bg-white rounded-2xl border border-dashed border-slate-300">
                    <p class="text-slate-400 text-sm">Belum ada wallpaper yang diunggah ke katalog.</p>
                    <button
                        @click="openUpload"
                        type="button"
                        class="mt-3 px-4 py-2 bg-blue-600 hover:bg-blue-700 text-white text-xs font-semibold rounded-xl transition"
                    >
                        Upload Wallpaper Pertama
                    </button>
                </div>
            </div>

            <!-- Upload Wallpaper Modal -->
            <div
                v-if="showUploadModal"
                class="fixed inset-0 z-50 flex items-center justify-center p-4 bg-slate-900/60 backdrop-blur-xs"
            >
                <div class="bg-white rounded-2xl border border-slate-200 shadow-2xl max-w-lg w-full p-6 space-y-4 max-h-[90vh] overflow-y-auto">
                    <div class="flex items-center justify-between pb-3 border-b border-slate-100">
                        <h3 class="font-bold text-slate-900 text-base">Upload Wallpaper Baru</h3>
                        <button @click="showUploadModal = false" class="text-slate-400 hover:text-slate-600 text-xl font-bold">&times;</button>
                    </div>

                    <form @submit.prevent="submitUpload" class="space-y-4">
                        <div>
                            <label class="block text-xs font-semibold text-slate-700 uppercase mb-1">Nama Wallpaper</label>
                            <input
                                v-model="uploadForm.name"
                                type="text"
                                required
                                placeholder="Contoh: Wallpaper HUT Kantor 2026"
                                class="w-full px-3.5 py-2.5 rounded-xl bg-slate-50 border border-slate-300 text-xs focus:bg-white focus:outline-none focus:ring-2 focus:ring-blue-500"
                            />
                            <p v-if="uploadForm.errors.name" class="text-rose-600 text-[11px] mt-1">{{ uploadForm.errors.name }}</p>
                        </div>

                        <div>
                            <label class="block text-xs font-semibold text-slate-700 uppercase mb-1">Deskripsi Singkat</label>
                            <textarea
                                v-model="uploadForm.description"
                                rows="2"
                                placeholder="Catatan atau tujuan wallpaper..."
                                class="w-full px-3.5 py-2 rounded-xl bg-slate-50 border border-slate-300 text-xs focus:bg-white focus:outline-none focus:ring-2 focus:ring-blue-500"
                            ></textarea>
                            <p v-if="uploadForm.errors.description" class="text-rose-600 text-[11px] mt-1">{{ uploadForm.errors.description }}</p>
                        </div>

                        <div>
                            <label class="block text-xs font-semibold text-slate-700 uppercase mb-1">File Gambar (JPG, JPEG, PNG)</label>
                            <input
                                type="file"
                                accept="image/png,image/jpeg,image/jpg"
                                required
                                @change="onUploadFileChange"
                                class="w-full text-xs text-slate-500 file:mr-4 file:py-2 file:px-4 file:rounded-xl file:border-0 file:text-xs file:font-semibold file:bg-blue-50 file:text-blue-700 hover:file:bg-blue-100"
                            />
                            <p class="text-[11px] text-slate-400 mt-1">Disarankan resolusi 1920x1080 atau 2560x1440. Maks 10MB.</p>
                            <p v-if="uploadForm.errors.image" class="text-rose-600 text-[11px] mt-1">{{ uploadForm.errors.image }}</p>
                        </div>

                        <!-- Image Preview -->
                        <div v-if="uploadPreviewUrl" class="rounded-xl overflow-hidden border border-slate-200 h-36 bg-slate-900">
                            <img :src="uploadPreviewUrl" alt="Preview" class="w-full h-full object-cover" />
                        </div>

                        <div class="pt-3 flex justify-end gap-3 border-t border-slate-100">
                            <button
                                @click="showUploadModal = false"
                                type="button"
                                class="px-4 py-2 bg-slate-100 text-slate-700 rounded-xl text-xs font-semibold hover:bg-slate-200 transition"
                            >
                                Batal
                            </button>
                            <button
                                :disabled="uploadForm.processing"
                                type="submit"
                                class="px-4 py-2 bg-blue-600 hover:bg-blue-700 text-white rounded-xl text-xs font-semibold shadow-xs transition"
                            >
                                {{ uploadForm.processing ? 'Mengunggah...' : 'Upload & Simpan' }}
                            </button>
                        </div>
                    </form>
                </div>
            </div>

            <!-- Edit Wallpaper Modal -->
            <div
                v-if="showEditModal"
                class="fixed inset-0 z-50 flex items-center justify-center p-4 bg-slate-900/60 backdrop-blur-xs"
            >
                <div class="bg-white rounded-2xl border border-slate-200 shadow-2xl max-w-lg w-full p-6 space-y-4 max-h-[90vh] overflow-y-auto">
                    <div class="flex items-center justify-between pb-3 border-b border-slate-100">
                        <h3 class="font-bold text-slate-900 text-base">Edit Wallpaper</h3>
                        <button @click="showEditModal = false" class="text-slate-400 hover:text-slate-600 text-xl font-bold">&times;</button>
                    </div>

                    <form @submit.prevent="submitEdit" class="space-y-4">
                        <div>
                            <label class="block text-xs font-semibold text-slate-700 uppercase mb-1">Nama Wallpaper</label>
                            <input
                                v-model="editForm.name"
                                type="text"
                                required
                                class="w-full px-3.5 py-2.5 rounded-xl bg-slate-50 border border-slate-300 text-xs focus:bg-white focus:outline-none focus:ring-2 focus:ring-blue-500"
                            />
                            <p v-if="editForm.errors.name" class="text-rose-600 text-[11px] mt-1">{{ editForm.errors.name }}</p>
                        </div>

                        <div>
                            <label class="block text-xs font-semibold text-slate-700 uppercase mb-1">Deskripsi Singkat</label>
                            <textarea
                                v-model="editForm.description"
                                rows="2"
                                class="w-full px-3.5 py-2 rounded-xl bg-slate-50 border border-slate-300 text-xs focus:bg-white focus:outline-none focus:ring-2 focus:ring-blue-500"
                            ></textarea>
                            <p v-if="editForm.errors.description" class="text-rose-600 text-[11px] mt-1">{{ editForm.errors.description }}</p>
                        </div>

                        <div>
                            <label class="block text-xs font-semibold text-slate-700 uppercase mb-1">Ganti File Gambar (Opsional)</label>
                            <input
                                type="file"
                                accept="image/png,image/jpeg,image/jpg"
                                @change="onEditFileChange"
                                class="w-full text-xs text-slate-500 file:mr-4 file:py-2 file:px-4 file:rounded-xl file:border-0 file:text-xs file:font-semibold file:bg-blue-50 file:text-blue-700 hover:file:bg-blue-100"
                            />
                            <p class="text-[11px] text-slate-400 mt-1">Kosongkan jika hanya ingin mengubah nama atau deskripsi.</p>
                            <p v-if="editForm.errors.image" class="text-rose-600 text-[11px] mt-1">{{ editForm.errors.image }}</p>
                        </div>

                        <!-- Image Preview -->
                        <div v-if="editPreviewUrl" class="rounded-xl overflow-hidden border border-slate-200 h-36 bg-slate-900">
                            <img :src="editPreviewUrl" alt="Preview" class="w-full h-full object-cover" />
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

            <!-- Delete Confirm Modal -->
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
                            <h3 class="font-bold text-slate-900 text-base">Hapus Wallpaper?</h3>
                            <p class="text-xs text-slate-500 mt-0.5">Tindakan ini tidak dapat dibatalkan.</p>
                        </div>
                    </div>

                    <div class="p-3 bg-slate-50 rounded-xl border border-slate-100 text-xs text-slate-700">
                        Apakah Anda yakin ingin menghapus wallpaper <strong class="text-slate-900">"{{ wallpaperToDelete?.name }}"</strong>? File fisik dan riwayat terkait akan dihapus.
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
                            Hapus Sekarang
                        </button>
                    </div>
                </div>
            </div>

            <!-- Deploy Wallpaper Modal (User Option A: Desktop, Lock Screen, Keduanya) -->
            <div
                v-if="showDeployModal"
                class="fixed inset-0 z-50 flex items-center justify-center p-4 bg-slate-900/60 backdrop-blur-xs"
            >
                <div class="bg-white rounded-2xl border border-slate-200 shadow-2xl max-w-xl w-full p-6 space-y-4 max-h-[90vh] overflow-y-auto">
                    <div class="flex items-center justify-between pb-3 border-b border-slate-100">
                        <div>
                            <h3 class="font-bold text-slate-900 text-base">Terapkan Wallpaper ke Laptop</h3>
                            <p class="text-xs text-slate-500 mt-0.5">{{ selectedWallpaper?.name }}</p>
                        </div>
                        <button @click="showDeployModal = false" class="text-slate-400 hover:text-slate-600 text-xl font-bold">&times;</button>
                    </div>

                    <form @submit.prevent="submitDeploy" class="space-y-4">
                        <!-- Apply To: Desktop, Lock Screen, Both -->
                        <div>
                            <label class="block text-xs font-semibold text-slate-700 uppercase mb-2">Terapkan Gambar Ke</label>
                            <div class="grid grid-cols-3 gap-2">
                                <label
                                    :class="[
                                        'p-2.5 rounded-xl border cursor-pointer transition text-xs flex flex-col items-center justify-center text-center gap-1 select-none',
                                        deployForm.apply_to === 'desktop'
                                            ? 'border-blue-500 bg-blue-50 text-blue-900 font-bold ring-2 ring-blue-500/20'
                                            : 'border-slate-200 bg-slate-50 text-slate-700 hover:bg-slate-100'
                                    ]"
                                >
                                    <input type="radio" value="desktop" v-model="deployForm.apply_to" class="hidden" />
                                    <span class="flex items-center gap-1.5 font-semibold">
                                        <svg class="w-3.5 h-3.5 text-blue-600" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                                            <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M9.75 17L9 20l-1 1h8l-1-1-.75-3M3 13h18M5 17h14a2 2 0 002-2V5a2 2 0 00-2-2H5a2 2 0 00-2 2v10a2 2 0 002 2z" />
                                        </svg>
                                        Desktop Saja
                                    </span>
                                    <span class="text-[10px] text-slate-500 font-normal">Latar utama</span>
                                </label>

                                <label
                                    :class="[
                                        'p-2.5 rounded-xl border cursor-pointer transition text-xs flex flex-col items-center justify-center text-center gap-1 select-none',
                                        deployForm.apply_to === 'lockscreen'
                                            ? 'border-blue-500 bg-blue-50 text-blue-900 font-bold ring-2 ring-blue-500/20'
                                            : 'border-slate-200 bg-slate-50 text-slate-700 hover:bg-slate-100'
                                    ]"
                                >
                                    <input type="radio" value="lockscreen" v-model="deployForm.apply_to" class="hidden" />
                                    <span class="flex items-center gap-1.5 font-semibold">
                                        <svg class="w-3.5 h-3.5 text-blue-600" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                                            <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M12 15v2m-6 4h12a2 2 0 002-2v-6a2 2 0 00-2-2H6a2 2 0 00-2 2v6a2 2 0 002 2zm10-10V7a4 4 0 00-8 0v4h8z" />
                                        </svg>
                                        Lock Screen Saja
                                    </span>
                                    <span class="text-[10px] text-slate-500 font-normal">Layar kunci</span>
                                </label>

                                <label
                                    :class="[
                                        'p-2.5 rounded-xl border cursor-pointer transition text-xs flex flex-col items-center justify-center text-center gap-1 select-none',
                                        deployForm.apply_to === 'both'
                                            ? 'border-blue-500 bg-blue-50 text-blue-900 font-bold ring-2 ring-blue-500/20'
                                            : 'border-slate-200 bg-slate-50 text-slate-700 hover:bg-slate-100'
                                    ]"
                                >
                                    <input type="radio" value="both" v-model="deployForm.apply_to" class="hidden" />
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

                        <!-- Target Sasaran -->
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

                        <div class="p-3 bg-amber-50/70 border border-amber-200 rounded-xl text-[11px] text-amber-900">
                            Pekerjaan akan dimasukkan ke antrean LMC dan langsung diproses secara otomatis ke laptop yang dipilih.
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

