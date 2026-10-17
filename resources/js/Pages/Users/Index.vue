<script setup>
import { ref, watch } from 'vue';
import { Head, router, useForm, usePage } from '@inertiajs/vue3';
import AuthenticatedLayout from '@/Layouts/AuthenticatedLayout.vue';
import Pagination from '@/Components/Pagination.vue';

const props = defineProps({
    users: {
        type: Object,
        required: true,
    },
    stats: {
        type: Object,
        default: () => ({
            total: 0,
            super_admin: 0,
            it_admin: 0,
            auditor: 0,
            active: 0,
            inactive: 0,
        }),
    },
    roles: {
        type: Array,
        default: () => [],
    },
    filters: {
        type: Object,
        default: () => ({
            search: '',
            role: '',
            status: '',
        }),
    },
});

const page = usePage();
const currentUser = page.props.auth?.user || {};

// Filter States
const search = ref(props.filters.search || '');
const selectedRole = ref(props.filters.role || '');
const selectedStatus = ref(props.filters.status || '');

const applyFilters = () => {
    router.get('/users', {
        search: search.value || undefined,
        role: selectedRole.value || undefined,
        status: selectedStatus.value || undefined,
    }, {
        preserveState: true,
        replace: true,
    });
};

const resetFilters = () => {
    search.value = '';
    selectedRole.value = '';
    selectedStatus.value = '';
    applyFilters();
};

// Modals State
const showCreateModal = ref(false);
const showEditModal = ref(false);
const showDeleteModal = ref(false);
const userToDelete = ref(null);

const showCreatePassword = ref(false);
const showEditPassword = ref(false);

// Forms
const createForm = useForm({
    name: '',
    email: '',
    password: '',
    role: 'it_admin',
    is_active: true,
});

const editForm = useForm({
    id: null,
    name: '',
    email: '',
    password: '',
    role: 'it_admin',
    is_active: true,
});

// Handlers: Create
const openCreate = () => {
    createForm.reset();
    createForm.clearErrors();
    createForm.role = 'it_admin';
    createForm.is_active = true;
    showCreatePassword.value = false;
    showCreateModal.value = true;
};

const submitCreate = () => {
    createForm.post('/users', {
        preserveScroll: true,
        onSuccess: () => {
            showCreateModal.value = false;
            createForm.reset();
        },
    });
};

// Handlers: Edit
const openEdit = (user) => {
    editForm.clearErrors();
    editForm.id = user.id;
    editForm.name = user.name;
    editForm.email = user.email;
    editForm.password = '';
    editForm.role = user.role;
    editForm.is_active = !!user.is_active;
    showEditPassword.value = false;
    showEditModal.value = true;
};

const submitEdit = () => {
    editForm.put(`/users/${editForm.id}`, {
        preserveScroll: true,
        onSuccess: () => {
            showEditModal.value = false;
        },
    });
};

// Handlers: Delete
const confirmDelete = (user) => {
    userToDelete.value = user;
    showDeleteModal.value = true;
};

const submitDelete = () => {
    if (!userToDelete.value) return;
    router.delete(`/users/${userToDelete.value.id}`, {
        preserveScroll: true,
        onSuccess: () => {
            showDeleteModal.value = false;
            userToDelete.value = null;
        },
    });
};

// Helpers
const formatDate = (isoString) => {
    if (!isoString) return '-';
    try {
        const d = new Date(isoString);
        return d.toLocaleDateString('id-ID', {
            day: '2-digit',
            month: 'short',
            year: 'numeric',
            hour: '2-digit',
            minute: '2-digit',
        });
    } catch (e) {
        return isoString;
    }
};

const getRoleMeta = (role) => {
    switch (role) {
        case 'super_admin':
            return {
                label: 'Super Admin',
                bgClass: 'bg-indigo-50 text-indigo-700 border-indigo-200',
                dotClass: 'bg-indigo-500',
            };
        case 'it_admin':
            return {
                label: 'IT Admin',
                bgClass: 'bg-blue-50 text-blue-700 border-blue-200',
                dotClass: 'bg-blue-500',
            };
        case 'auditor':
            return {
                label: 'Auditor',
                bgClass: 'bg-amber-50 text-amber-700 border-amber-200',
                dotClass: 'bg-amber-500',
            };
        default:
            return {
                label: role,
                bgClass: 'bg-slate-100 text-slate-700 border-slate-200',
                dotClass: 'bg-slate-500',
            };
    }
};
</script>

<template>
    <Head title="User Management - LMC" />

    <AuthenticatedLayout title="User Management">
        <div class="space-y-6">
            <!-- Header Section -->
            <div class="flex flex-col gap-4 sm:flex-row sm:items-center sm:justify-between">
                <div>
                    <h1 class="text-xl font-bold tracking-tight text-slate-900 sm:text-2xl">
                        Manajemen Pengguna & Hak Akses
                    </h1>
                    <p class="mt-1 text-xs text-slate-500 sm:text-sm">
                        Kelola akun pengguna, peran otorisasi, dan status akses administrator sistem LMC.
                    </p>
                </div>

                <div class="flex items-center gap-2">
                    <button
                        @click="openCreate"
                        class="inline-flex items-center gap-2 rounded-xl bg-[#2196F3] px-4 py-2.5 text-xs font-semibold text-white shadow-sm hover:bg-[#1976D2] active:scale-95 transition cursor-pointer"
                    >
                        <svg class="h-4 w-4" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                            <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M12 4v16m8-8H4" />
                        </svg>
                        <span>Tambah Pengguna Baru</span>
                    </button>
                </div>
            </div>

            <!-- Metric Cards -->
            <div class="grid grid-cols-2 gap-3 sm:grid-cols-3 lg:grid-cols-5">
                <div class="rounded-2xl border border-slate-200/80 bg-white p-4 shadow-xs">
                    <div class="flex items-center justify-between">
                        <span class="text-xs font-medium text-slate-500">Total Pengguna</span>
                        <div class="flex h-8 w-8 items-center justify-center rounded-xl bg-blue-50 text-blue-600">
                            <svg class="h-4 w-4" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                                <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M17 20h5v-2a3 3 0 00-5.356-1.857M17 20H7m10 0v-2c0-.656-.126-1.283-.356-1.857M7 20H2v-2a3 3 0 015.356-1.857M7 20v-2c0-.656.126-1.283.356-1.857m0 0a5.002 5.002 0 019.288 0M15 7a3 3 0 11-6 0 3 3 0 016 0zm6 3a2 2 0 11-4 0 2 2 0 014 0zM7 10a2 2 0 11-4 0 2 2 0 014 0z" />
                            </svg>
                        </div>
                    </div>
                    <p class="mt-2 text-2xl font-black text-slate-900">{{ stats.total }}</p>
                    <p class="text-[11px] text-slate-400 mt-0.5">{{ stats.active }} pengguna aktif</p>
                </div>

                <div class="rounded-2xl border border-indigo-100 bg-indigo-50/40 p-4 shadow-xs">
                    <div class="flex items-center justify-between">
                        <span class="text-xs font-medium text-indigo-700">Super Admin</span>
                        <div class="flex h-8 w-8 items-center justify-center rounded-xl bg-indigo-100 text-indigo-600">
                            <svg class="h-4 w-4" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                                <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M9 12l2 2 4-4m5.618-4.016A11.955 11.955 0 0112 2.944a11.955 11.955 0 01-8.618 3.04A12.02 12.02 0 003 9c0 5.591 3.824 10.29 9 11.622 5.176-1.332 9-6.03 9-11.622 0-1.042-.133-2.052-.382-3.016z" />
                            </svg>
                        </div>
                    </div>
                    <p class="mt-2 text-2xl font-black text-indigo-900">{{ stats.super_admin }}</p>
                    <p class="text-[11px] text-indigo-500 mt-0.5">Akses penuh sistem</p>
                </div>

                <div class="rounded-2xl border border-blue-100 bg-blue-50/40 p-4 shadow-xs">
                    <div class="flex items-center justify-between">
                        <span class="text-xs font-medium text-blue-700">IT Admin</span>
                        <div class="flex h-8 w-8 items-center justify-center rounded-xl bg-blue-100 text-blue-600">
                            <svg class="h-4 w-4" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                                <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M10.325 4.317c.426-1.756 2.924-1.756 3.35 0a1.724 1.724 0 002.573 1.066c1.543-.94 3.31.826 2.37 2.37a1.724 1.724 0 001.065 2.572c1.756.426 1.756 2.924 0 3.35a1.724 1.724 0 00-1.066 2.573c.94 1.543-.826 3.31-2.37 2.37a1.724 1.724 0 00-2.572 1.065c-.426 1.756-2.924 1.756-3.35 0a1.724 1.724 0 00-2.573-1.066c-1.543.94-3.31-.826-2.37-2.37a1.724 1.724 0 00-1.065-2.572c-1.756-.426-1.756-2.924 0-3.35a1.724 1.724 0 001.066-2.573c-.94-1.543.826-3.31 2.37-2.37.996.608 2.296.07 2.572-1.065z" />
                                <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M15 12a3 3 0 11-6 0 3 3 0 016 0z" />
                            </svg>
                        </div>
                    </div>
                    <p class="mt-2 text-2xl font-black text-blue-900">{{ stats.it_admin }}</p>
                    <p class="text-[11px] text-blue-500 mt-0.5">Operasional laptop</p>
                </div>

                <div class="rounded-2xl border border-amber-100 bg-amber-50/40 p-4 shadow-xs">
                    <div class="flex items-center justify-between">
                        <span class="text-xs font-medium text-amber-700">Auditor</span>
                        <div class="flex h-8 w-8 items-center justify-center rounded-xl bg-amber-100 text-amber-600">
                            <svg class="h-4 w-4" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                                <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M9 17v-2m3 2v-4m3 4v-6m2 10H7a2 2 0 01-2-2V5a2 2 0 012-2h5.586a1 1 0 01.707.293l5.414 5.414a1 1 0 01.293.707V19a2 2 0 01-2 2z" />
                            </svg>
                        </div>
                    </div>
                    <p class="mt-2 text-2xl font-black text-amber-900">{{ stats.auditor }}</p>
                    <p class="text-[11px] text-amber-500 mt-0.5">Read-only audit</p>
                </div>

                <div class="col-span-2 sm:col-span-1 rounded-2xl border border-emerald-100 bg-emerald-50/40 p-4 shadow-xs">
                    <div class="flex items-center justify-between">
                        <span class="text-xs font-medium text-emerald-700">Status Aktif</span>
                        <div class="flex h-8 w-8 items-center justify-center rounded-xl bg-emerald-100 text-emerald-600">
                            <svg class="h-4 w-4" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                                <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M5 13l4 4L19 7" />
                            </svg>
                        </div>
                    </div>
                    <p class="mt-2 text-2xl font-black text-emerald-900">{{ stats.active }}</p>
                    <p class="text-[11px] text-emerald-600 mt-0.5">{{ stats.inactive }} akun nonaktif</p>
                </div>
            </div>

            <!-- Filters & Search Bar -->
            <div class="rounded-2xl border border-slate-200/80 bg-white p-4 shadow-xs">
                <div class="flex flex-col gap-3 lg:flex-row lg:items-center lg:justify-between">
                    <div class="flex flex-1 flex-col gap-3 sm:flex-row sm:items-center">
                        <!-- Search Input -->
                        <div class="relative flex-1">
                            <div class="pointer-events-none absolute inset-y-0 left-0 flex items-center pl-3 text-slate-400">
                                <svg class="h-4 w-4" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                                    <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M21 21l-6-6m2-5a7 7 0 11-14 0 7 7 0 0114 0z" />
                                </svg>
                            </div>
                            <input
                                v-model="search"
                                @keyup.enter="applyFilters"
                                type="text"
                                placeholder="Cari nama atau email pengguna..."
                                class="w-full rounded-xl border border-slate-200 pl-9 pr-4 py-2 text-xs text-slate-800 placeholder-slate-400 focus:border-[#2196F3] focus:ring-2 focus:ring-[#2196F3]/20 transition"
                            />
                        </div>

                        <!-- Role Filter -->
                        <select
                            v-model="selectedRole"
                            @change="applyFilters"
                            class="rounded-xl border border-slate-200 px-3 py-2 text-xs text-slate-700 focus:border-[#2196F3] focus:ring-2 focus:ring-[#2196F3]/20 transition cursor-pointer"
                        >
                            <option value="">Semua Peran / Role</option>
                            <option value="super_admin">Super Administrator</option>
                            <option value="it_admin">IT Operations Admin</option>
                            <option value="auditor">IT Security Auditor</option>
                        </select>

                        <!-- Status Filter -->
                        <select
                            v-model="selectedStatus"
                            @change="applyFilters"
                            class="rounded-xl border border-slate-200 px-3 py-2 text-xs text-slate-700 focus:border-[#2196F3] focus:ring-2 focus:ring-[#2196F3]/20 transition cursor-pointer"
                        >
                            <option value="">Semua Status</option>
                            <option value="active">Aktif</option>
                            <option value="inactive">Nonaktif</option>
                        </select>
                    </div>

                    <div class="flex items-center gap-2">
                        <button
                            @click="applyFilters"
                            class="rounded-xl bg-slate-900 px-4 py-2 text-xs font-medium text-white hover:bg-slate-800 transition cursor-pointer"
                        >
                            Terapkan
                        </button>
                        <button
                            v-if="search || selectedRole || selectedStatus"
                            @click="resetFilters"
                            class="rounded-xl border border-slate-200 bg-white px-3 py-2 text-xs font-medium text-slate-600 hover:bg-slate-50 transition cursor-pointer"
                        >
                            Reset
                        </button>
                    </div>
                </div>
            </div>

            <!-- Users Table Card -->
            <div class="overflow-hidden rounded-2xl border border-slate-200/80 bg-white shadow-xs">
                <div class="overflow-x-auto">
                    <table class="w-full text-left text-xs text-slate-600">
                        <thead class="border-b border-slate-100 bg-slate-50/75 text-[11px] font-bold uppercase tracking-wider text-slate-500">
                            <tr>
                                <th class="px-5 py-3.5">Pengguna</th>
                                <th class="px-5 py-3.5">Peran / Role</th>
                                <th class="px-5 py-3.5">Status Akun</th>
                                <th class="px-5 py-3.5">Terdaftar Sejak</th>
                                <th class="px-5 py-3.5 text-right">Aksi</th>
                            </tr>
                        </thead>
                        <tbody class="divide-y divide-slate-100">
                            <tr
                                v-for="u in users.data"
                                :key="u.id"
                                class="hover:bg-slate-50/60 transition"
                            >
                                <!-- User Info -->
                                <td class="px-5 py-3.5">
                                    <div class="flex items-center gap-3">
                                        <div class="flex h-9 w-9 shrink-0 items-center justify-center rounded-xl bg-gradient-to-tr from-[#1976D2] to-[#2196F3] text-xs font-bold text-white shadow-xs uppercase">
                                            {{ u.name ? u.name.charAt(0) : 'U' }}
                                        </div>
                                        <div class="min-w-0">
                                            <div class="flex items-center gap-2">
                                                <p class="font-semibold text-slate-900 truncate">{{ u.name }}</p>
                                                <span
                                                    v-if="u.id === currentUser.id"
                                                    class="inline-flex items-center rounded-md bg-blue-50 px-1.5 py-0.5 text-[10px] font-semibold text-blue-700 border border-blue-200"
                                                >
                                                    Anda
                                                </span>
                                            </div>
                                            <p class="text-[11px] text-slate-400 truncate">{{ u.email }}</p>
                                        </div>
                                    </div>
                                </td>

                                <!-- Role -->
                                <td class="px-5 py-3.5 whitespace-nowrap">
                                    <span
                                        :class="[
                                            'inline-flex items-center gap-1.5 rounded-full border px-2.5 py-1 text-[11px] font-semibold',
                                            getRoleMeta(u.role).bgClass
                                        ]"
                                    >
                                        <span :class="['h-1.5 w-1.5 rounded-full', getRoleMeta(u.role).dotClass]"></span>
                                        {{ getRoleMeta(u.role).label }}
                                    </span>
                                </td>

                                <!-- Status -->
                                <td class="px-5 py-3.5 whitespace-nowrap">
                                    <span
                                        v-if="u.is_active"
                                        class="inline-flex items-center gap-1.5 rounded-full bg-emerald-50 border border-emerald-200 px-2.5 py-1 text-[11px] font-medium text-emerald-700"
                                    >
                                        <span class="h-1.5 w-1.5 rounded-full bg-emerald-500 animate-pulse"></span>
                                        Aktif
                                    </span>
                                    <span
                                        v-else
                                        class="inline-flex items-center gap-1.5 rounded-full bg-slate-100 border border-slate-200 px-2.5 py-1 text-[11px] font-medium text-slate-500"
                                    >
                                        <span class="h-1.5 w-1.5 rounded-full bg-slate-400"></span>
                                        Nonaktif
                                    </span>
                                </td>

                                <!-- Registered At -->
                                <td class="px-5 py-3.5 whitespace-nowrap text-slate-500 text-[11px]">
                                    {{ formatDate(u.created_at) }}
                                </td>

                                <!-- Actions -->
                                <td class="px-5 py-3.5 text-right whitespace-nowrap">
                                    <div class="flex items-center justify-end gap-1.5">
                                        <!-- Edit Button -->
                                        <button
                                            @click="openEdit(u)"
                                            class="inline-flex items-center gap-1 rounded-lg border border-slate-200 bg-white px-2.5 py-1.5 text-xs font-medium text-slate-700 hover:bg-slate-50 hover:text-blue-600 transition cursor-pointer"
                                            title="Edit Data Pengguna"
                                        >
                                            <svg class="h-3.5 w-3.5" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                                                <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M11 5H6a2 2 0 00-2 2v11a2 2 0 002 2h11a2 2 0 002-2v-5m-1.414-9.414a2 2 0 112.828 2.828L11.828 15H9v-2.828l8.586-8.586z" />
                                            </svg>
                                            <span>Edit</span>
                                        </button>

                                        <!-- Delete Button -->
                                        <button
                                            v-if="u.id !== currentUser.id"
                                            @click="confirmDelete(u)"
                                            class="inline-flex items-center gap-1 rounded-lg border border-rose-200 bg-rose-50/50 px-2.5 py-1.5 text-xs font-medium text-rose-700 hover:bg-rose-100 hover:text-rose-800 transition cursor-pointer"
                                            title="Hapus Pengguna"
                                        >
                                            <svg class="h-3.5 w-3.5" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                                                <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M19 7l-.867 12.142A2 2 0 0116.138 21H7.862a2 2 0 01-1.995-1.858L5 7m5 4v6m4-6v6m1-10V4a1 1 0 00-1-1h-4a1 1 0 00-1 1v3M4 7h16" />
                                            </svg>
                                            <span>Hapus</span>
                                        </button>
                                        <span
                                            v-else
                                            class="inline-block rounded-lg px-2.5 py-1.5 text-[11px] text-slate-400 italic"
                                            title="Akun Anda yang sedang aktif tidak dapat dihapus"
                                        >
                                            Terkunci
                                        </span>
                                    </div>
                                </td>
                            </tr>

                            <!-- Empty State -->
                            <tr v-if="users.data.length === 0">
                                <td colspan="5" class="py-12 text-center">
                                    <div class="mx-auto flex h-12 w-12 items-center justify-center rounded-2xl bg-slate-100 text-slate-400">
                                        <svg class="h-6 w-6" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                                            <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M12 4.354a4 4 0 110 5.292M15 21H3v-1a6 6 0 0112 0v1zm0 0h6v-1a6 6 0 00-9-5.197M13 7a4 4 0 11-8 0 4 4 0 018 0z" />
                                        </svg>
                                    </div>
                                    <p class="mt-3 text-sm font-semibold text-slate-800">Tidak ada pengguna ditemukan</p>
                                    <p class="text-xs text-slate-400 mt-0.5">Coba sesuaikan kata kunci pencarian atau filter yang dipilih.</p>
                                </td>
                            </tr>
                        </tbody>
                    </table>
                </div>

                <!-- Pagination Footer -->
                <div class="border-t border-slate-100 bg-slate-50/50 px-5 py-3 flex items-center justify-between">
                    <p class="text-xs text-slate-500">
                        Menampilkan <span class="font-semibold text-slate-700">{{ users.from || 0 }}</span> - <span class="font-semibold text-slate-700">{{ users.to || 0 }}</span> dari <span class="font-semibold text-slate-700">{{ users.total || 0 }}</span> pengguna
                    </p>
                    <Pagination :links="users.links" />
                </div>
            </div>
        </div>

        <!-- ================= MODAL: TAMBAH PENGGUNA ================= -->
        <div
            v-if="showCreateModal"
            class="fixed inset-0 z-50 flex items-center justify-center p-4 bg-slate-900/60 backdrop-blur-xs transition-opacity"
        >
            <div class="w-full max-w-lg rounded-3xl bg-white p-6 shadow-2xl border border-slate-100 transform transition-all">
                <div class="flex items-center justify-between border-b border-slate-100 pb-4">
                    <div class="flex items-center gap-3">
                        <div class="flex h-10 w-10 items-center justify-center rounded-2xl bg-blue-50 text-[#2196F3]">
                            <svg class="h-5 w-5" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                                <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M18 9v3m0 0v3m0-3h3m-3 0h-3m-2-5a4 4 0 11-8 0 4 4 0 018 0zM3 20a6 6 0 0112 0v1H3v-1z" />
                            </svg>
                        </div>
                        <div>
                            <h2 class="text-base font-bold text-slate-900">Tambah Pengguna Baru</h2>
                            <p class="text-xs text-slate-400">Buat akun pengelola baru untuk sistem LMC</p>
                        </div>
                    </div>
                    <button
                        @click="showCreateModal = false"
                        class="rounded-xl p-1.5 text-slate-400 hover:bg-slate-100 hover:text-slate-600 transition cursor-pointer"
                    >
                        <svg class="h-5 w-5" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                            <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M6 18L18 6M6 6l12 12" />
                        </svg>
                    </button>
                </div>

                <form @submit.prevent="submitCreate" class="mt-5 space-y-4">
                    <!-- Nama Lengkap -->
                    <div>
                        <label class="block text-xs font-semibold text-slate-700">Nama Lengkap</label>
                        <input
                            v-model="createForm.name"
                            type="text"
                            placeholder="Contoh: Budi Santoso"
                            class="mt-1.5 w-full rounded-xl border border-slate-200 px-3.5 py-2 text-xs text-slate-800 placeholder-slate-400 focus:border-[#2196F3] focus:ring-2 focus:ring-[#2196F3]/20 transition"
                            required
                        />
                        <p v-if="createForm.errors.name" class="mt-1 text-xs text-rose-500 font-medium">{{ createForm.errors.name }}</p>
                    </div>

                    <!-- Email -->
                    <div>
                        <label class="block text-xs font-semibold text-slate-700">Alamat Email / Username</label>
                        <input
                            v-model="createForm.email"
                            type="email"
                            placeholder="Contoh: budi@lmc.local"
                            class="mt-1.5 w-full rounded-xl border border-slate-200 px-3.5 py-2 text-xs text-slate-800 placeholder-slate-400 focus:border-[#2196F3] focus:ring-2 focus:ring-[#2196F3]/20 transition"
                            required
                        />
                        <p v-if="createForm.errors.email" class="mt-1 text-xs text-rose-500 font-medium">{{ createForm.errors.email }}</p>
                    </div>

                    <!-- Role -->
                    <div>
                        <label class="block text-xs font-semibold text-slate-700">Peran Otorisasi (Role)</label>
                        <select
                            v-model="createForm.role"
                            class="mt-1.5 w-full rounded-xl border border-slate-200 px-3.5 py-2 text-xs text-slate-800 focus:border-[#2196F3] focus:ring-2 focus:ring-[#2196F3]/20 transition cursor-pointer"
                            required
                        >
                            <option
                                v-for="r in roles"
                                :key="r.value"
                                :value="r.value"
                            >
                                {{ r.label }} — {{ r.description }}
                            </option>
                        </select>
                        <p v-if="createForm.errors.role" class="mt-1 text-xs text-rose-500 font-medium">{{ createForm.errors.role }}</p>
                    </div>

                    <!-- Password -->
                    <div>
                        <label class="block text-xs font-semibold text-slate-700">Kata Sandi Awal</label>
                        <div class="relative mt-1.5">
                            <input
                                v-model="createForm.password"
                                :type="showCreatePassword ? 'text' : 'password'"
                                placeholder="Minimal 8 karakter"
                                class="w-full rounded-xl border border-slate-200 px-3.5 py-2 pr-10 text-xs text-slate-800 placeholder-slate-400 focus:border-[#2196F3] focus:ring-2 focus:ring-[#2196F3]/20 transition"
                                required
                            />
                            <button
                                type="button"
                                @click="showCreatePassword = !showCreatePassword"
                                class="absolute inset-y-0 right-0 flex items-center pr-3 text-slate-400 hover:text-slate-600 cursor-pointer"
                            >
                                <svg v-if="!showCreatePassword" class="h-4 w-4" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                                    <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M15 12a3 3 0 11-6 0 3 3 0 016 0z" />
                                    <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M2.458 12C3.732 7.943 7.523 5 12 5c4.478 0 8.268 2.943 9.542 7-1.274 4.057-5.064 7-9.542 7-4.477 0-8.268-2.943-9.542-7z" />
                                </svg>
                                <svg v-else class="h-4 w-4" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                                    <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M13.875 18.825A10.05 10.05 0 0112 19c-4.478 0-8.268-2.943-9.543-7a9.97 9.97 0 011.563-3.029m5.858.908a3 3 0 114.243 4.243M9.878 9.878l4.242 4.242M9.88 9.88l-3.29-3.29m7.532 7.532l3.29 3.29M3 3l18 18" />
                                </svg>
                            </button>
                        </div>
                        <p v-if="createForm.errors.password" class="mt-1 text-xs text-rose-500 font-medium">{{ createForm.errors.password }}</p>
                    </div>

                    <!-- Status Switch -->
                    <div class="flex items-center justify-between rounded-xl border border-slate-100 bg-slate-50/70 p-3">
                        <div>
                            <span class="text-xs font-semibold text-slate-800">Status Akun Aktif</span>
                            <p class="text-[11px] text-slate-400">Pengguna dapat langsung masuk jika berstatus aktif</p>
                        </div>
                        <label class="relative inline-flex items-center cursor-pointer">
                            <input
                                type="checkbox"
                                v-model="createForm.is_active"
                                class="sr-only peer"
                            />
                            <div class="w-9 h-5 bg-slate-200 peer-focus:outline-hidden rounded-full peer peer-checked:after:translate-x-full peer-checked:after:border-white after:content-[''] after:absolute after:top-[2px] after:left-[2px] after:bg-white after:border-slate-300 after:border after:rounded-full after:h-4 after:w-4 after:transition-all peer-checked:bg-[#2196F3]"></div>
                        </label>
                    </div>

                    <!-- Buttons -->
                    <div class="flex items-center justify-end gap-2.5 pt-3 border-t border-slate-100">
                        <button
                            type="button"
                            @click="showCreateModal = false"
                            class="rounded-xl border border-slate-200 bg-white px-4 py-2 text-xs font-medium text-slate-600 hover:bg-slate-50 transition cursor-pointer"
                        >
                            Batal
                        </button>
                        <button
                            type="submit"
                            :disabled="createForm.processing"
                            class="inline-flex items-center gap-2 rounded-xl bg-[#2196F3] px-5 py-2 text-xs font-semibold text-white shadow-sm hover:bg-[#1976D2] transition disabled:opacity-50 cursor-pointer"
                        >
                            <svg v-if="createForm.processing" class="h-3.5 w-3.5 animate-spin" viewBox="0 0 24 24">
                                <circle class="opacity-25" cx="12" cy="12" r="10" stroke="currentColor" stroke-width="4" fill="none" />
                                <path class="opacity-75" fill="currentColor" d="M4 12a8 8 0 018-8v8H4z" />
                            </svg>
                            <span>Simpan Pengguna</span>
                        </button>
                    </div>
                </form>
            </div>
        </div>

        <!-- ================= MODAL: EDIT PENGGUNA ================= -->
        <div
            v-if="showEditModal"
            class="fixed inset-0 z-50 flex items-center justify-center p-4 bg-slate-900/60 backdrop-blur-xs transition-opacity"
        >
            <div class="w-full max-w-lg rounded-3xl bg-white p-6 shadow-2xl border border-slate-100 transform transition-all">
                <div class="flex items-center justify-between border-b border-slate-100 pb-4">
                    <div class="flex items-center gap-3">
                        <div class="flex h-10 w-10 items-center justify-center rounded-2xl bg-blue-50 text-[#2196F3]">
                            <svg class="h-5 w-5" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                                <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M11 5H6a2 2 0 00-2 2v11a2 2 0 002 2h11a2 2 0 002-2v-5m-1.414-9.414a2 2 0 112.828 2.828L11.828 15H9v-2.828l8.586-8.586z" />
                            </svg>
                        </div>
                        <div>
                            <h2 class="text-base font-bold text-slate-900">Perbarui Data Pengguna</h2>
                            <p class="text-xs text-slate-400">Edit informasi, peran, atau kata sandi akun</p>
                        </div>
                    </div>
                    <button
                        @click="showEditModal = false"
                        class="rounded-xl p-1.5 text-slate-400 hover:bg-slate-100 hover:text-slate-600 transition cursor-pointer"
                    >
                        <svg class="h-5 w-5" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                            <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M6 18L18 6M6 6l12 12" />
                        </svg>
                    </button>
                </div>

                <form @submit.prevent="submitEdit" class="mt-5 space-y-4">
                    <!-- Nama Lengkap -->
                    <div>
                        <label class="block text-xs font-semibold text-slate-700">Nama Lengkap</label>
                        <input
                            v-model="editForm.name"
                            type="text"
                            class="mt-1.5 w-full rounded-xl border border-slate-200 px-3.5 py-2 text-xs text-slate-800 placeholder-slate-400 focus:border-[#2196F3] focus:ring-2 focus:ring-[#2196F3]/20 transition"
                            required
                        />
                        <p v-if="editForm.errors.name" class="mt-1 text-xs text-rose-500 font-medium">{{ editForm.errors.name }}</p>
                    </div>

                    <!-- Email -->
                    <div>
                        <label class="block text-xs font-semibold text-slate-700">Alamat Email / Username</label>
                        <input
                            v-model="editForm.email"
                            type="email"
                            class="mt-1.5 w-full rounded-xl border border-slate-200 px-3.5 py-2 text-xs text-slate-800 placeholder-slate-400 focus:border-[#2196F3] focus:ring-2 focus:ring-[#2196F3]/20 transition"
                            required
                        />
                        <p v-if="editForm.errors.email" class="mt-1 text-xs text-rose-500 font-medium">{{ editForm.errors.email }}</p>
                    </div>

                    <!-- Role -->
                    <div>
                        <label class="block text-xs font-semibold text-slate-700">Peran Otorisasi (Role)</label>
                        <select
                            v-model="editForm.role"
                            class="mt-1.5 w-full rounded-xl border border-slate-200 px-3.5 py-2 text-xs text-slate-800 focus:border-[#2196F3] focus:ring-2 focus:ring-[#2196F3]/20 transition cursor-pointer"
                            required
                        >
                            <option
                                v-for="r in roles"
                                :key="r.value"
                                :value="r.value"
                            >
                                {{ r.label }} — {{ r.description }}
                            </option>
                        </select>
                        <p v-if="editForm.errors.role" class="mt-1 text-xs text-rose-500 font-medium">{{ editForm.errors.role }}</p>
                    </div>

                    <!-- Password Baru (Opsional) -->
                    <div>
                        <div class="flex items-center justify-between">
                            <label class="block text-xs font-semibold text-slate-700">Kata Sandi Baru (Opsional)</label>
                            <span class="text-[11px] text-slate-400">Kosongkan jika tidak diubah</span>
                        </div>
                        <div class="relative mt-1.5">
                            <input
                                v-model="editForm.password"
                                :type="showEditPassword ? 'text' : 'password'"
                                placeholder="Biarkan kosong jika tetap menggunakan sandi saat ini"
                                class="w-full rounded-xl border border-slate-200 px-3.5 py-2 pr-10 text-xs text-slate-800 placeholder-slate-400 focus:border-[#2196F3] focus:ring-2 focus:ring-[#2196F3]/20 transition"
                            />
                            <button
                                type="button"
                                @click="showEditPassword = !showEditPassword"
                                class="absolute inset-y-0 right-0 flex items-center pr-3 text-slate-400 hover:text-slate-600 cursor-pointer"
                            >
                                <svg v-if="!showEditPassword" class="h-4 w-4" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                                    <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M15 12a3 3 0 11-6 0 3 3 0 016 0z" />
                                    <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M2.458 12C3.732 7.943 7.523 5 12 5c4.478 0 8.268 2.943 9.542 7-1.274 4.057-5.064 7-9.542 7-4.477 0-8.268-2.943-9.542-7z" />
                                </svg>
                                <svg v-else class="h-4 w-4" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                                    <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M13.875 18.825A10.05 10.05 0 0112 19c-4.478 0-8.268-2.943-9.543-7a9.97 9.97 0 011.563-3.029m5.858.908a3 3 0 114.243 4.243M9.878 9.878l4.242 4.242M9.88 9.88l-3.29-3.29m7.532 7.532l3.29 3.29M3 3l18 18" />
                                </svg>
                            </button>
                        </div>
                        <p v-if="editForm.errors.password" class="mt-1 text-xs text-rose-500 font-medium">{{ editForm.errors.password }}</p>
                    </div>

                    <!-- Status Switch -->
                    <div class="flex items-center justify-between rounded-xl border border-slate-100 bg-slate-50/70 p-3">
                        <div>
                            <span class="text-xs font-semibold text-slate-800">Status Akun Aktif</span>
                            <p class="text-[11px] text-slate-400">
                                <span v-if="editForm.id === currentUser.id" class="text-amber-600 font-medium">
                                    Anda tidak dapat menonaktifkan akun sendiri.
                                </span>
                                <span v-else>Nonaktifkan akun jika ingin mencabut akses tanpa menghapus data</span>
                            </p>
                        </div>
                        <label class="relative inline-flex items-center" :class="{ 'cursor-not-allowed opacity-60': editForm.id === currentUser.id }">
                            <input
                                type="checkbox"
                                v-model="editForm.is_active"
                                :disabled="editForm.id === currentUser.id"
                                class="sr-only peer"
                            />
                            <div class="w-9 h-5 bg-slate-200 peer-focus:outline-hidden rounded-full peer peer-checked:after:translate-x-full peer-checked:after:border-white after:content-[''] after:absolute after:top-[2px] after:left-[2px] after:bg-white after:border-slate-300 after:border after:rounded-full after:h-4 after:w-4 after:transition-all peer-checked:bg-[#2196F3]"></div>
                        </label>
                    </div>

                    <!-- Buttons -->
                    <div class="flex items-center justify-end gap-2.5 pt-3 border-t border-slate-100">
                        <button
                            type="button"
                            @click="showEditModal = false"
                            class="rounded-xl border border-slate-200 bg-white px-4 py-2 text-xs font-medium text-slate-600 hover:bg-slate-50 transition cursor-pointer"
                        >
                            Batal
                        </button>
                        <button
                            type="submit"
                            :disabled="editForm.processing"
                            class="inline-flex items-center gap-2 rounded-xl bg-[#2196F3] px-5 py-2 text-xs font-semibold text-white shadow-sm hover:bg-[#1976D2] transition disabled:opacity-50 cursor-pointer"
                        >
                            <svg v-if="editForm.processing" class="h-3.5 w-3.5 animate-spin" viewBox="0 0 24 24">
                                <circle class="opacity-25" cx="12" cy="12" r="10" stroke="currentColor" stroke-width="4" fill="none" />
                                <path class="opacity-75" fill="currentColor" d="M4 12a8 8 0 018-8v8H4z" />
                            </svg>
                            <span>Simpan Perubahan</span>
                        </button>
                    </div>
                </form>
            </div>
        </div>

        <!-- ================= MODAL: KONFIRMASI HAPUS PENGGUNA ================= -->
        <div
            v-if="showDeleteModal && userToDelete"
            class="fixed inset-0 z-50 flex items-center justify-center p-4 bg-slate-900/60 backdrop-blur-xs transition-opacity"
        >
            <div class="w-full max-w-md rounded-3xl bg-white p-6 shadow-2xl border border-slate-100 transform transition-all text-center">
                <div class="mx-auto flex h-14 w-14 items-center justify-center rounded-2xl bg-rose-50 text-rose-600 border border-rose-100">
                    <svg class="h-7 w-7" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M12 9v2m0 4h.01m-6.938 4h13.856c1.54 0 2.502-1.667 1.732-3L13.732 4c-.77-1.333-2.694-1.333-3.464 0L3.34 16c-.77 1.333.192 3 1.732 3z" />
                    </svg>
                </div>

                <h3 class="mt-4 text-base font-bold text-slate-900">Hapus Pengguna Ini?</h3>
                <p class="mt-1.5 text-xs text-slate-500 leading-relaxed">
                    Apakah Anda yakin ingin menghapus pengguna <span class="font-bold text-slate-800">{{ userToDelete.name }}</span> (<span class="font-medium text-slate-600">{{ userToDelete.email }}</span>)? Tindakan ini tidak dapat dibatalkan.
                </p>

                <div class="mt-6 flex items-center justify-center gap-3">
                    <button
                        type="button"
                        @click="showDeleteModal = false"
                        class="w-full rounded-xl border border-slate-200 bg-white px-4 py-2.5 text-xs font-semibold text-slate-600 hover:bg-slate-50 transition cursor-pointer"
                    >
                        Batal
                    </button>
                    <button
                        type="button"
                        @click="submitDelete"
                        class="w-full rounded-xl bg-rose-600 px-4 py-2.5 text-xs font-semibold text-white shadow-sm hover:bg-rose-700 active:scale-95 transition cursor-pointer"
                    >
                        Ya, Hapus Pengguna
                    </button>
                </div>
            </div>
        </div>
    </AuthenticatedLayout>
</template>

