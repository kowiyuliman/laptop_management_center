<script setup>
import { ref, computed } from 'vue'
import { Head, useForm, router, Link } from '@inertiajs/vue3'
import AuthenticatedLayout from '@/Layouts/AuthenticatedLayout.vue'
import Pagination from '@/Components/Pagination.vue'

const props = defineProps({
    packages: {
        type: Array,
        default: () => []
    },
    recentDeployments: {
        type: Object,
        default: () => ({ data: [] })
    },
    groups: {
        type: Array,
        default: () => []
    },
    devices: {
        type: Array,
        default: () => []
    },
    totalDevices: {
        type: Number,
        default: 0
    },
    rooms: {
        type: Array,
        default: () => []
    },
    stats: {
        type: Object,
        default: () => ({
            total_packages: 0,
            total_devices: 0,
            online_count: 0,
            offline_count: 0,
            total_deployments: 0
        })
    }
})

// Active Tab: 'catalog' vs 'history'
const activeTab = ref('catalog')

// Filter state for catalog
const searchQuery = ref('')
const selectedCategory = ref('all')

const categories = computed(() => {
    const cats = new Set(props.packages.map(p => p.category || 'General'))
    return ['all', ...Array.from(cats)]
})

const filteredPackages = computed(() => {
    return props.packages.filter(pkg => {
        const q = searchQuery.value.toLowerCase()
        const matchesSearch = !q ||
            pkg.name.toLowerCase().includes(q) ||
            (pkg.package_id && pkg.package_id.toLowerCase().includes(q)) ||
            (pkg.description && pkg.description.toLowerCase().includes(q))
        const matchesCategory = selectedCategory.value === 'all' || pkg.category === selectedCategory.value
        return matchesSearch && matchesCategory
    })
})

// Modals
const showDeployModal = ref(false)
const showPackageModal = ref(false)
const isEditingPackage = ref(false)
const editingPackageId = ref(null)

// Deployment Form
const deployForm = useForm({
    action: 'install', // install, update, uninstall
    app_source_mode: 'catalog', // catalog, custom
    package_id_reference: '',
    name: '',
    source_type: 'winget', // winget, url, installer_file, registry
    package_id: '',
    download_url: '',
    installer_type: 'exe',
    custom_args: '',
    kill_processes: '',
    target_type: 'all', // all, room, group, devices
    target_room_number: '',
    target_group_ids: [],
    target_device_ids: [],
})

// Package CRUD Form
const packageForm = useForm({
    name: '',
    version: 'Latest',
    category: 'General',
    description: '',
    source_type: 'winget',
    package_id: '',
    download_url: '',
    installer_type: 'exe',
    install_args: '--silent --accept-package-agreements --accept-source-agreements',
    uninstall_args: '--silent',
    process_names: '',
    installer_file: null,
})

// Device search for modal
const deviceSearch = ref('')
const filteredModalDevices = computed(() => {
    if (!deviceSearch.value) return props.devices
    const q = deviceSearch.value.toLowerCase()
    return props.devices.filter(d =>
        (d.hostname && d.hostname.toLowerCase().includes(q)) ||
        (d.ip_address && d.ip_address.includes(q))
    )
})

// Select all devices in modal
const allDevicesSelected = computed(() => {
    return props.devices.length > 0 && deployForm.target_device_ids.length === props.devices.length
})

const toggleSelectAllDevices = () => {
    if (allDevicesSelected.value) {
        deployForm.target_device_ids = []
    } else {
        deployForm.target_device_ids = props.devices.map(d => d.id)
    }
}

// Open Deploy Modal
const openDeployModal = (pkg = null, defaultAction = 'install') => {
    deployForm.reset()
    deployForm.clearErrors()
    deployForm.action = defaultAction

    if (pkg) {
        deployForm.app_source_mode = 'catalog'
        deployForm.package_id_reference = pkg.id
        deployForm.name = pkg.name
        deployForm.source_type = pkg.source_type
        deployForm.package_id = pkg.package_id || ''
        deployForm.download_url = pkg.download_url || ''
        deployForm.installer_type = pkg.installer_type || 'exe'
        deployForm.custom_args = defaultAction === 'uninstall' ? (pkg.uninstall_args || '') : (pkg.install_args || '')
        deployForm.kill_processes = pkg.process_names || ''
    } else {
        if (props.packages.length > 0) {
            const first = props.packages[0]
            deployForm.app_source_mode = 'catalog'
            deployForm.package_id_reference = first.id
            deployForm.name = first.name
            deployForm.source_type = first.source_type
            deployForm.package_id = first.package_id || ''
            deployForm.download_url = first.download_url || ''
            deployForm.installer_type = first.installer_type || 'exe'
            deployForm.custom_args = defaultAction === 'uninstall' ? (first.uninstall_args || '') : (first.install_args || '')
            deployForm.kill_processes = first.process_names || ''
        } else {
            deployForm.app_source_mode = 'custom'
            deployForm.package_id_reference = ''
            deployForm.name = ''
        }
    }

    showDeployModal.value = true
}

const onCatalogSelectionChange = () => {
    const selected = props.packages.find(p => p.id === Number(deployForm.package_id_reference))
    if (selected) {
        deployForm.name = selected.name
        deployForm.source_type = selected.source_type
        deployForm.package_id = selected.package_id || ''
        deployForm.download_url = selected.download_url || ''
        deployForm.installer_type = selected.installer_type || 'exe'
        deployForm.custom_args = deployForm.action === 'uninstall' ? (selected.uninstall_args || '') : (selected.install_args || '')
        deployForm.kill_processes = selected.process_names || ''
    }
}

const onSourceTypeChange = () => {
    if (deployForm.source_type === 'winget') {
        deployForm.custom_args = '--silent --accept-package-agreements --accept-source-agreements'
    } else if (deployForm.source_type === 'url') {
        if (deployForm.download_url && deployForm.download_url.toLowerCase().includes('.msi')) {
            deployForm.installer_type = 'msi'
            deployForm.custom_args = '/qn /norestart'
        } else {
            deployForm.installer_type = 'exe'
            deployForm.custom_args = '/S'
        }
    } else if (deployForm.source_type === 'registry') {
        deployForm.custom_args = ''
    }
}

const onDownloadUrlInput = () => {
    if (deployForm.download_url && deployForm.download_url.toLowerCase().includes('.msi')) {
        deployForm.installer_type = 'msi'
        if (deployForm.custom_args === '/S' || deployForm.custom_args.includes('--silent')) {
            deployForm.custom_args = '/qn /norestart'
        }
    } else if (deployForm.download_url && deployForm.download_url.toLowerCase().includes('.exe')) {
        deployForm.installer_type = 'exe'
        if (deployForm.custom_args.includes('--silent') || deployForm.custom_args.includes('/qn')) {
            deployForm.custom_args = '/S'
        }
    }
}

const setCustomMode = () => {
    deployForm.app_source_mode = 'custom'
    deployForm.package_id_reference = ''
    if (deployForm.source_type === 'url') {
        deployForm.custom_args = '/S'
    }
}

const submitDeploy = () => {
    deployForm.clearErrors()

    if (deployForm.app_source_mode === 'catalog' && deployForm.package_id_reference) {
        const selected = props.packages.find(p => p.id === Number(deployForm.package_id_reference))
        if (selected && !deployForm.name) {
            deployForm.name = selected.name
            deployForm.source_type = selected.source_type
            deployForm.package_id = selected.package_id || ''
        }
    }

    deployForm.post('/software/deploy', {
        preserveScroll: true,
        onSuccess: () => {
            showDeployModal.value = false
            deployForm.reset()
        }
    })
}

// Open Package Form Modal (Add / Edit)
const openCreatePackageModal = () => {
    isEditingPackage.value = false
    editingPackageId.value = null
    packageForm.reset()
    packageForm.clearErrors()
    showPackageModal.value = true
}

const openEditPackageModal = (pkg) => {
    isEditingPackage.value = true
    editingPackageId.value = pkg.id
    packageForm.reset()
    packageForm.clearErrors()
    packageForm.name = pkg.name
    packageForm.version = pkg.version || 'Latest'
    packageForm.category = pkg.category || 'General'
    packageForm.description = pkg.description || ''
    packageForm.source_type = pkg.source_type || 'winget'
    packageForm.package_id = pkg.package_id || ''
    packageForm.download_url = pkg.download_url || ''
    packageForm.installer_type = pkg.installer_type || 'exe'
    packageForm.install_args = pkg.install_args || ''
    packageForm.uninstall_args = pkg.uninstall_args || ''
    packageForm.process_names = pkg.process_names || ''
    packageForm.installer_file = null
    showPackageModal.value = true
}

const submitPackage = () => {
    packageForm.clearErrors()

    if (isEditingPackage.value) {
        packageForm.put('/software/packages/' + editingPackageId.value, {
            preserveScroll: true,
            onSuccess: () => {
                showPackageModal.value = false
                packageForm.reset()
            }
        })
    } else {
        packageForm.post('/software/packages', {
            preserveScroll: true,
            onSuccess: () => {
                showPackageModal.value = false
                packageForm.reset()
            }
        })
    }
}

const deletePackage = (pkg) => {
    if (confirm(`Yakin ingin menghapus paket software '${pkg.name}' dari katalog?`)) {
        router.delete('/software/packages/' + pkg.id, {
            preserveScroll: true
        })
    }
}

const formatDateTime = (dt) => {
    if (!dt) return '-'
    const d = new Date(dt)
    return d.toLocaleString('id-ID', {
        day: '2-digit',
        month: 'short',
        year: 'numeric',
        hour: '2-digit',
        minute: '2-digit'
    })
}
</script>

<template>
    <Head title="Distribusi & Siklus Aplikasi" />

    <AuthenticatedLayout>
        <div class="space-y-6">
            <!-- Header Section (Clean Typography, Responsive) -->
            <div class="flex flex-col gap-4 sm:flex-row sm:items-center sm:justify-between">
                <div>
                    <h1 class="text-2xl font-bold tracking-tight text-slate-900">
                        Distribusi & Siklus Aplikasi
                    </h1>
                    <p class="mt-1 text-sm text-slate-500">
                        Manajemen instalasi baru, penimpaan saat update, dan penghapusan bersih aplikasi secara silent di latar belakang.
                    </p>
                </div>
                <div class="flex flex-wrap items-center gap-2">
                    <button
                        @click="openCreatePackageModal"
                        type="button"
                        class="rounded-xl border border-slate-300 bg-white px-4 py-2 text-xs font-bold text-slate-700 shadow-xs transition hover:bg-slate-50 cursor-pointer"
                    >
                        Tambah Paket Katalog
                    </button>

                    <button
                        @click="openDeployModal(null, 'install')"
                        type="button"
                        class="rounded-xl bg-blue-600 px-4 py-2 text-xs font-bold text-white shadow-xs transition hover:bg-blue-500 cursor-pointer"
                    >
                        Deploy Masal
                    </button>
                </div>
            </div>

            <!-- Stats Overview Cards (Minimalist & Professional) -->
            <div class="grid grid-cols-2 gap-3 sm:grid-cols-2 lg:grid-cols-4">
                <div class="rounded-xl border border-slate-200 bg-white p-4 shadow-xs">
                    <p class="text-xs font-semibold uppercase tracking-wider text-slate-500">Katalog Software</p>
                    <p class="mt-1 text-2xl font-bold text-slate-900">{{ stats.total_packages }}</p>
                    <p class="mt-0.5 text-[11px] text-slate-400">Paket terdaftar</p>
                </div>

                <div class="rounded-xl border border-slate-200 bg-white p-4 shadow-xs">
                    <p class="text-xs font-semibold uppercase tracking-wider text-slate-500">Laptop Online</p>
                    <p class="mt-1 text-2xl font-bold text-emerald-600">{{ stats.online_count }} / {{ stats.total_devices }}</p>
                    <p class="mt-0.5 text-[11px] text-slate-400">Siap menerima perintah</p>
                </div>

                <div class="rounded-xl border border-slate-200 bg-white p-4 shadow-xs">
                    <p class="text-xs font-semibold uppercase tracking-wider text-slate-500">Ruangan Aktif</p>
                    <p class="mt-1 text-2xl font-bold text-purple-600">{{ rooms.length }}</p>
                    <p class="mt-0.5 text-[11px] text-slate-400">Subnet ruangan DHCP</p>
                </div>

                <div class="rounded-xl border border-slate-200 bg-white p-4 shadow-xs">
                    <p class="text-xs font-semibold uppercase tracking-wider text-slate-500">Total Deployment</p>
                    <p class="mt-1 text-2xl font-bold text-indigo-600">{{ stats.total_deployments }}</p>
                    <p class="mt-0.5 text-[11px] text-slate-400">Terekam di sistem</p>
                </div>
            </div>

            <!-- Tab Navigation -->
            <div class="border-b border-slate-200">
                <nav class="flex space-x-6">
                    <button
                        @click="activeTab = 'catalog'"
                        :class="[
                            'pb-3 text-sm font-bold transition border-b-2 cursor-pointer',
                            activeTab === 'catalog'
                                ? 'border-blue-600 text-blue-600'
                                : 'border-transparent text-slate-500 hover:text-slate-800 hover:border-slate-300'
                        ]"
                    >
                        Katalog Software ({{ packages.length }})
                    </button>

                    <button
                        @click="activeTab = 'history'"
                        :class="[
                            'pb-3 text-sm font-bold transition border-b-2 cursor-pointer',
                            activeTab === 'history'
                                ? 'border-blue-600 text-blue-600'
                                : 'border-transparent text-slate-500 hover:text-slate-800 hover:border-slate-300'
                        ]"
                    >
                        Riwayat Deployment ({{ stats.total_deployments }})
                    </button>
                </nav>
            </div>

            <!-- TAB 1: KATALOG SOFTWARE -->
            <div v-if="activeTab === 'catalog'" class="space-y-4">
                <!-- Search & Filters -->
                <div class="flex flex-col gap-3 sm:flex-row sm:items-center sm:justify-between">
                    <div class="max-w-sm flex-1">
                        <input
                            v-model="searchQuery"
                            type="text"
                            placeholder="Cari software atau Package ID..."
                            class="w-full rounded-xl border border-slate-300 bg-white px-3 py-2 text-xs text-slate-800 placeholder:text-slate-400 focus:border-blue-500 focus:ring-1 focus:ring-blue-500"
                        />
                    </div>

                    <!-- Category Filter Buttons -->
                    <div class="flex flex-wrap items-center gap-1.5">
                        <button
                            v-for="cat in categories"
                            :key="cat"
                            @click="selectedCategory = cat"
                            :class="[
                                'rounded-lg px-2.5 py-1 text-xs font-bold transition cursor-pointer capitalize',
                                selectedCategory === cat
                                    ? 'bg-blue-600 text-white'
                                    : 'bg-slate-100 text-slate-700 hover:bg-slate-200'
                            ]"
                        >
                            {{ cat === 'all' ? 'Semua Kategori' : cat }}
                        </button>
                    </div>
                </div>

                <!-- Package Grid Cards -->
                <div v-if="filteredPackages.length > 0" class="grid grid-cols-1 gap-4 md:grid-cols-2 lg:grid-cols-3">
                    <div
                        v-for="pkg in filteredPackages"
                        :key="pkg.id"
                        class="flex flex-col justify-between rounded-xl border border-slate-200 bg-white p-5 shadow-xs transition hover:border-slate-300 hover:shadow-sm"
                    >
                        <div>
                            <div class="flex items-start justify-between gap-2">
                                <div>
                                    <h3 class="text-sm font-bold text-slate-900">{{ pkg.name }}</h3>
                                    <p class="mt-0.5 font-mono text-[11px] text-slate-500">
                                        {{ pkg.package_id || pkg.installer_type?.toUpperCase() || 'Installer' }}
                                    </p>
                                </div>
                                <span class="rounded bg-slate-100 px-2 py-0.5 text-[10px] font-bold text-slate-700 capitalize">
                                    {{ pkg.category }}
                                </span>
                            </div>

                            <p class="mt-2 text-xs text-slate-600 line-clamp-2">
                                {{ pkg.description || 'Tidak ada deskripsi tambahan.' }}
                            </p>

                            <div class="mt-3 flex flex-wrap items-center gap-1.5 text-[10px]">
                                <span class="rounded bg-slate-100 px-2 py-0.5 font-bold text-slate-600 uppercase">
                                    Sumber: {{ pkg.source_type }}
                                </span>
                                <span v-if="pkg.version" class="rounded bg-slate-100 px-2 py-0.5 font-bold text-slate-600">
                                    v{{ pkg.version }}
                                </span>
                            </div>
                        </div>

                        <!-- Card Action Buttons (Clean Text Actions) -->
                        <div class="mt-4 pt-3 border-t border-slate-100 flex items-center justify-between">
                            <div class="flex items-center gap-1.5">
                                <button
                                    @click="openDeployModal(pkg, 'install')"
                                    type="button"
                                    class="rounded-lg bg-emerald-600 px-2.5 py-1 text-xs font-bold text-white transition hover:bg-emerald-500 cursor-pointer"
                                    title="Pasang aplikasi ini ke laptop target"
                                >
                                    Install
                                </button>
                                <button
                                    @click="openDeployModal(pkg, 'update')"
                                    type="button"
                                    class="rounded-lg bg-amber-600 px-2.5 py-1 text-xs font-bold text-white transition hover:bg-amber-500 cursor-pointer"
                                    title="Perbarui versi aplikasi ini ke versi terbaru"
                                >
                                    Update
                                </button>
                                <button
                                    @click="openDeployModal(pkg, 'uninstall')"
                                    type="button"
                                    class="rounded-lg bg-rose-600 px-2.5 py-1 text-xs font-bold text-white transition hover:bg-rose-500 cursor-pointer"
                                    title="Copot/hapus aplikasi ini dari laptop target"
                                >
                                    Uninstall
                                </button>
                            </div>

                            <div class="flex items-center gap-2 text-xs">
                                <button
                                    @click="openEditPackageModal(pkg)"
                                    type="button"
                                    class="font-semibold text-slate-600 hover:text-blue-600 transition cursor-pointer"
                                >
                                    Edit
                                </button>
                                <span class="text-slate-300">|</span>
                                <button
                                    @click="deletePackage(pkg)"
                                    type="button"
                                    class="font-semibold text-rose-600 hover:text-rose-700 transition cursor-pointer"
                                >
                                    Hapus
                                </button>
                            </div>
                        </div>
                    </div>
                </div>

                <!-- Empty State -->
                <div v-else class="rounded-xl border border-slate-200 bg-white p-12 text-center">
                    <p class="text-sm font-bold text-slate-900">Tidak ada paket software ditemukan</p>
                    <p class="mt-1 text-xs text-slate-500">Coba ubah kata kunci pencarian atau buat paket baru dengan tombol di atas.</p>
                </div>
            </div>

            <!-- TAB 2: RIWAYAT DEPLOYMENT -->
            <div v-if="activeTab === 'history'" class="rounded-xl border border-slate-200 bg-white shadow-xs overflow-hidden">
                <div class="overflow-x-auto">
                    <table class="w-full text-left text-xs">
                        <thead class="bg-slate-50 text-[11px] font-bold uppercase tracking-wider text-slate-600 border-b border-slate-200">
                            <tr>
                                <th class="px-4 py-3.5">Deployment Title</th>
                                <th class="px-4 py-3.5">Operasi</th>
                                <th class="px-4 py-3.5">Cakupan Target</th>
                                <th class="px-4 py-3.5">Status & Hasil</th>
                                <th class="px-4 py-3.5">Operator</th>
                                <th class="px-4 py-3.5">Waktu</th>
                                <th class="px-4 py-3.5 text-right">Aksi</th>
                            </tr>
                        </thead>
                        <tbody class="divide-y divide-slate-100 text-slate-700">
                            <tr v-for="dep in recentDeployments.data" :key="dep.id" class="hover:bg-slate-50/80 transition">
                                <td class="px-4 py-3 font-semibold text-slate-900">
                                    {{ dep.title || ('Deployment #' + dep.id) }}
                                </td>
                                <td class="px-4 py-3">
                                    <span
                                        :class="[
                                            'rounded px-2 py-0.5 text-[10px] font-bold uppercase',
                                            dep.payload?.action === 'uninstall' ? 'bg-rose-100 text-rose-800' :
                                            dep.payload?.action === 'update' ? 'bg-amber-100 text-amber-800' :
                                            'bg-emerald-100 text-emerald-800'
                                        ]"
                                    >
                                        {{ dep.payload?.action || 'install' }}
                                    </span>
                                </td>
                                <td class="px-4 py-3 text-slate-600">
                                    <span class="capitalize font-semibold">{{ dep.target_type }}</span>
                                    <span class="text-slate-400"> ({{ dep.total_items }} laptop)</span>
                                </td>
                                <td class="px-4 py-3">
                                    <div class="flex items-center gap-2">
                                        <span
                                            :class="[
                                                'inline-flex items-center px-2 py-0.5 rounded text-[10px] font-bold uppercase',
                                                dep.status === 'succeeded' ? 'bg-emerald-100 text-emerald-800' :
                                                dep.status === 'failed' ? 'bg-rose-100 text-rose-800' :
                                                dep.status === 'running' ? 'bg-blue-100 text-blue-800' :
                                                dep.status === 'partial' ? 'bg-amber-100 text-amber-800' :
                                                'bg-slate-100 text-slate-700'
                                            ]"
                                        >
                                            {{ dep.status }}
                                        </span>
                                        <span class="text-[11px] text-slate-500 font-mono">
                                            {{ dep.succeeded_items }}/{{ dep.total_items }}
                                        </span>
                                    </div>
                                </td>
                                <td class="px-4 py-3 text-slate-600">
                                    {{ dep.creator?.name || 'Admin' }}
                                </td>
                                <td class="px-4 py-3 text-slate-500">
                                    {{ formatDateTime(dep.created_at) }}
                                </td>
                                <td class="px-4 py-3 text-right">
                                    <Link
                                        :href="'/deployments/' + dep.id"
                                        class="rounded border border-slate-300 bg-white px-2.5 py-1 text-xs font-bold text-blue-600 shadow-xs transition hover:bg-blue-50"
                                    >
                                        Detail
                                    </Link>
                                </td>
                            </tr>
                            <tr v-if="recentDeployments.data.length === 0">
                                <td colspan="7" class="px-4 py-8 text-center text-slate-400">
                                    Belum ada riwayat deployment software.
                                </td>
                            </tr>
                        </tbody>
                    </table>
                </div>

                <div v-if="recentDeployments.links && recentDeployments.links.length > 3" class="p-4 border-t border-slate-200">
                    <Pagination :links="recentDeployments.links" />
                </div>
            </div>
        </div>

        <!-- ================================================================= -->
        <!-- MODAL 1: DEPLOY SOFTWARE (Bersih, Responsif, Tanpa Ikon/Emoji)     -->
        <!-- ================================================================= -->
        <div v-if="showDeployModal" class="fixed inset-0 z-50 flex items-center justify-center p-4 bg-slate-900/50 backdrop-blur-xs">
            <div class="relative w-full max-w-2xl max-h-[90vh] flex flex-col rounded-2xl bg-white shadow-2xl">
                <!-- Header -->
                <div class="flex items-center justify-between border-b border-slate-200 px-6 py-4">
                    <div>
                        <h3 class="text-base font-bold text-slate-900">Deploy Software Masal</h3>
                        <p class="text-xs text-slate-500">Berjalan 100% di latar belakang (silent) tanpa dialog di laptop target.</p>
                    </div>
                    <button
                        @click="showDeployModal = false"
                        type="button"
                        class="rounded-lg px-2 py-1 text-xs font-bold text-slate-500 hover:bg-slate-100 hover:text-slate-800 transition cursor-pointer"
                    >
                        Tutup
                    </button>
                </div>

                <!-- Form Body -->
                <form @submit.prevent="submitDeploy" class="flex-1 overflow-y-auto p-6 space-y-5">
                    <!-- Validation Errors -->
                    <div v-if="Object.keys(deployForm.errors).length > 0" class="rounded-xl border border-rose-300 bg-rose-50 p-3.5 text-xs text-rose-800 space-y-1">
                        <p class="font-bold text-rose-900">Periksa kembali isian formulir:</p>
                        <ul class="list-disc list-inside space-y-0.5 text-[11px]">
                            <li v-for="(msg, field) in deployForm.errors" :key="field">
                                {{ msg }}
                            </li>
                        </ul>
                    </div>

                    <!-- 1. Operasi Software (Rule 1, 2, 3, 4) -->
                    <div>
                        <label class="block text-xs font-bold text-slate-700 mb-2">1. Pilih Operasi Software</label>
                        <div class="grid grid-cols-3 gap-2">
                            <button
                                type="button"
                                @click="deployForm.action = 'install'"
                                :class="[
                                    'p-3 rounded-xl border text-center transition cursor-pointer',
                                    deployForm.action === 'install'
                                        ? 'border-emerald-600 bg-emerald-50 text-emerald-900 font-bold ring-2 ring-emerald-500/30'
                                        : 'border-slate-200 bg-white text-slate-700 hover:bg-slate-50'
                                ]"
                            >
                                <p class="text-xs font-bold">INSTALL</p>
                                <p class="text-[10px] text-slate-500 mt-0.5">Pasang baru / timpa jika sudah ada</p>
                            </button>

                            <button
                                type="button"
                                @click="deployForm.action = 'update'"
                                :class="[
                                    'p-3 rounded-xl border text-center transition cursor-pointer',
                                    deployForm.action === 'update'
                                        ? 'border-amber-600 bg-amber-50 text-amber-900 font-bold ring-2 ring-amber-500/30'
                                        : 'border-slate-200 bg-white text-slate-700 hover:bg-slate-50'
                                ]"
                            >
                                <p class="text-xs font-bold">UPDATE</p>
                                <p class="text-[10px] text-slate-500 mt-0.5">Perbarui versi & timpa instalasi</p>
                            </button>

                            <button
                                type="button"
                                @click="deployForm.action = 'uninstall'"
                                :class="[
                                    'p-3 rounded-xl border text-center transition cursor-pointer',
                                    deployForm.action === 'uninstall'
                                        ? 'border-rose-600 bg-rose-50 text-rose-900 font-bold ring-2 ring-rose-500/30'
                                        : 'border-slate-200 bg-white text-slate-700 hover:bg-slate-50'
                                ]"
                            >
                                <p class="text-xs font-bold">UNINSTALL</p>
                                <p class="text-[10px] text-slate-500 mt-0.5">Hapus total beserta shortcut & folder</p>
                            </button>
                        </div>
                    </div>

                    <!-- 2. Pilih Aplikasi -->
                    <div class="space-y-3">
                        <div class="flex items-center justify-between">
                            <label class="block text-xs font-bold text-slate-700">2. Pilih Aplikasi / Sumber</label>
                            <div class="flex items-center gap-2">
                                <button
                                    type="button"
                                    @click="deployForm.app_source_mode = 'catalog'"
                                    :class="[
                                        'px-2.5 py-1 text-xs rounded-lg transition cursor-pointer font-bold',
                                        deployForm.app_source_mode === 'catalog'
                                            ? 'bg-blue-600 text-white'
                                            : 'bg-slate-100 text-slate-700 hover:bg-slate-200'
                                    ]"
                                >
                                    Dari Katalog ({{ packages.length }})
                                </button>
                                <button
                                    type="button"
                                    @click="setCustomMode"
                                    :class="[
                                        'px-2.5 py-1 text-xs rounded-lg transition cursor-pointer font-bold',
                                        deployForm.app_source_mode === 'custom'
                                            ? 'bg-blue-600 text-white'
                                            : 'bg-slate-100 text-slate-700 hover:bg-slate-200'
                                    ]"
                                >
                                    Input Kustom / Direct URL
                                </button>
                            </div>
                        </div>

                        <!-- Dari Katalog -->
                        <div v-if="deployForm.app_source_mode === 'catalog'">
                            <select
                                v-model="deployForm.package_id_reference"
                                @change="onCatalogSelectionChange"
                                class="w-full rounded-xl border border-slate-300 bg-white px-3 py-2 text-xs text-slate-800 focus:border-blue-500 focus:ring-1 focus:ring-blue-500"
                            >
                                <option value="" disabled>-- Pilih Aplikasi dari Katalog --</option>
                                <option v-for="p in packages" :key="p.id" :value="p.id">
                                    {{ p.name }} ({{ p.category }}) — {{ p.package_id || p.source_type.toUpperCase() }}
                                </option>
                            </select>
                        </div>

                        <!-- Input Kustom / Direct URL -->
                        <div v-else class="space-y-3 p-3.5 rounded-xl border border-slate-200 bg-slate-50/70">
                            <div>
                                <label class="block text-[11px] font-bold text-slate-700 mb-1">Nama Aplikasi</label>
                                <input
                                    v-model="deployForm.name"
                                    type="text"
                                    placeholder="Contoh: MicroSIP atau Google Chrome"
                                    class="w-full rounded-lg border border-slate-300 bg-white px-3 py-1.5 text-xs text-slate-800"
                                    required
                                />
                            </div>

                            <div class="grid grid-cols-1 sm:grid-cols-2 gap-3">
                                <div>
                                    <label class="block text-[11px] font-bold text-slate-700 mb-1">Tipe Sumber</label>
                                    <select
                                        v-model="deployForm.source_type"
                                        @change="onSourceTypeChange"
                                        class="w-full rounded-lg border border-slate-300 bg-white px-3 py-1.5 text-xs text-slate-800"
                                    >
                                        <option value="winget">Winget Package ID (Resmi & Otomatis)</option>
                                        <option value="url">Direct Download URL (.exe / .msi)</option>
                                        <option value="registry">Nama Registry (Khusus Uninstall)</option>
                                    </select>
                                </div>

                                <div v-if="deployForm.source_type === 'winget'">
                                    <label class="block text-[11px] font-bold text-slate-700 mb-1">Winget Package ID</label>
                                    <input
                                        v-model="deployForm.package_id"
                                        type="text"
                                        placeholder="Contoh: MicroSIP.MicroSIP"
                                        class="w-full rounded-lg border border-slate-300 bg-white px-3 py-1.5 text-xs text-slate-800 font-mono"
                                    />
                                </div>

                                <div v-else-if="deployForm.source_type === 'url'">
                                    <label class="block text-[11px] font-bold text-slate-700 mb-1">Direct Download URL</label>
                                    <input
                                        v-model="deployForm.download_url"
                                        @input="onDownloadUrlInput"
                                        type="url"
                                        placeholder="https://www.microsip.org/download/MicroSIP-3.22.20.exe"
                                        class="w-full rounded-lg border border-slate-300 bg-white px-3 py-1.5 text-xs text-slate-800 font-mono"
                                    />
                                </div>
                            </div>
                        </div>
                    </div>

                    <!-- 3. Parameter Silent & Anti-Bentrok -->
                    <div class="rounded-xl border border-slate-200 bg-slate-50/50 p-3.5 space-y-3">
                        <p class="text-xs font-bold text-slate-800">Parameter Eksekusi Silent di Latar Belakang</p>

                        <div>
                            <div class="flex items-center justify-between mb-1">
                                <label class="block text-[11px] font-semibold text-slate-700">Argumen Silent Installer</label>
                                <span class="text-[10px] text-slate-400">Pilih opsi cepat:</span>
                            </div>
                            <input
                                v-model="deployForm.custom_args"
                                type="text"
                                placeholder="Contoh: /S atau /VERYSILENT atau /qn"
                                class="w-full rounded-lg border border-slate-300 bg-white px-3 py-1.5 text-xs text-slate-800 font-mono"
                            />
                            <div class="mt-1.5 flex flex-wrap items-center gap-1.5">
                                <button
                                    type="button"
                                    @click="deployForm.custom_args = '/S'"
                                    class="rounded px-2 py-0.5 text-[10px] font-semibold bg-slate-200 hover:bg-slate-300 text-slate-700 cursor-pointer"
                                >
                                    /S (NSIS / MicroSIP)
                                </button>
                                <button
                                    type="button"
                                    @click="deployForm.custom_args = '/VERYSILENT /SUPPRESSMSGBOXES /NORESTART'"
                                    class="rounded px-2 py-0.5 text-[10px] font-semibold bg-slate-200 hover:bg-slate-300 text-slate-700 cursor-pointer"
                                >
                                    /VERYSILENT (InnoSetup)
                                </button>
                                <button
                                    type="button"
                                    @click="deployForm.custom_args = '/qn /norestart'"
                                    class="rounded px-2 py-0.5 text-[10px] font-semibold bg-slate-200 hover:bg-slate-300 text-slate-700 cursor-pointer"
                                >
                                    /qn /norestart (MSI)
                                </button>
                                <button
                                    type="button"
                                    @click="deployForm.custom_args = '--silent --accept-package-agreements --accept-source-agreements'"
                                    class="rounded px-2 py-0.5 text-[10px] font-semibold bg-slate-200 hover:bg-slate-300 text-slate-700 cursor-pointer"
                                >
                                    --silent (Winget)
                                </button>
                            </div>
                        </div>

                        <div>
                            <label class="block text-[11px] font-semibold text-slate-700 mb-1">
                                Tutup Paksa Proses Aplikasi Sebelum Eksekusi (Mencegah File Locked)
                            </label>
                            <input
                                v-model="deployForm.kill_processes"
                                type="text"
                                placeholder="Contoh: microsip atau chrome"
                                class="w-full rounded-lg border border-slate-300 bg-white px-3 py-1.5 text-xs text-slate-800 font-mono"
                            />
                        </div>
                    </div>

                    <!-- 4. Target Laptop -->
                    <div class="space-y-3">
                        <label class="block text-xs font-bold text-slate-700">3. Pilih Sasaran Laptop Target</label>
                        <div class="grid grid-cols-2 gap-2 sm:grid-cols-4">
                            <label
                                :class="[
                                    'flex items-center justify-center p-2.5 rounded-xl border text-xs cursor-pointer transition text-center',
                                    deployForm.target_type === 'all'
                                        ? 'border-blue-600 bg-blue-50 text-blue-700 font-bold'
                                        : 'border-slate-200 bg-white text-slate-700 hover:bg-slate-50'
                                ]"
                            >
                                <input type="radio" v-model="deployForm.target_type" value="all" class="sr-only" />
                                <span>Semua Laptop</span>
                            </label>

                            <label
                                :class="[
                                    'flex items-center justify-center p-2.5 rounded-xl border text-xs cursor-pointer transition text-center',
                                    deployForm.target_type === 'room'
                                        ? 'border-blue-600 bg-blue-50 text-blue-700 font-bold'
                                        : 'border-slate-200 bg-white text-slate-700 hover:bg-slate-50'
                                ]"
                            >
                                <input type="radio" v-model="deployForm.target_type" value="room" class="sr-only" />
                                <span>Per Ruangan</span>
                            </label>

                            <label
                                :class="[
                                    'flex items-center justify-center p-2.5 rounded-xl border text-xs cursor-pointer transition text-center',
                                    deployForm.target_type === 'group'
                                        ? 'border-blue-600 bg-blue-50 text-blue-700 font-bold'
                                        : 'border-slate-200 bg-white text-slate-700 hover:bg-slate-50'
                                ]"
                            >
                                <input type="radio" v-model="deployForm.target_type" value="group" class="sr-only" />
                                <span>Per Grup</span>
                            </label>

                            <label
                                :class="[
                                    'flex items-center justify-center p-2.5 rounded-xl border text-xs cursor-pointer transition text-center',
                                    deployForm.target_type === 'devices'
                                        ? 'border-blue-600 bg-blue-50 text-blue-700 font-bold'
                                        : 'border-slate-200 bg-white text-slate-700 hover:bg-slate-50'
                                ]"
                            >
                                <input type="radio" v-model="deployForm.target_type" value="devices" class="sr-only" />
                                <span>Pilih Laptop</span>
                            </label>
                        </div>

                        <!-- Target Sub-option: Ruangan -->
                        <div v-if="deployForm.target_type === 'room'" class="p-3 bg-slate-50 rounded-xl border border-slate-200">
                            <label class="block text-[11px] font-bold text-slate-700 mb-1">Pilih Ruangan</label>
                            <select
                                v-model="deployForm.target_room_number"
                                class="w-full rounded-lg border border-slate-300 bg-white px-3 py-1.5 text-xs text-slate-800"
                                required
                            >
                                <option value="" disabled>-- Pilih Ruangan Sasaran --</option>
                                <option v-for="r in rooms" :key="r.number" :value="r.number">
                                    {{ r.name }} ({{ r.count }} Laptop, {{ r.online_count }} Online)
                                </option>
                            </select>
                        </div>

                        <!-- Target Sub-option: Grup -->
                        <div v-if="deployForm.target_type === 'group'" class="p-3 bg-slate-50 rounded-xl border border-slate-200">
                            <label class="block text-[11px] font-bold text-slate-700 mb-1">Pilih Grup IT</label>
                            <div class="space-y-1.5 max-h-36 overflow-y-auto">
                                <label v-for="g in groups" :key="g.id" class="flex items-center gap-2 text-xs text-slate-700 cursor-pointer">
                                    <input
                                        type="checkbox"
                                        :value="g.id"
                                        v-model="deployForm.target_group_ids"
                                        class="rounded border-slate-300 text-blue-600 focus:ring-blue-500"
                                    />
                                    <span>{{ g.name }} ({{ g.devices_count || 0 }} laptop)</span>
                                </label>
                            </div>
                        </div>

                        <!-- Target Sub-option: Devices -->
                        <div v-if="deployForm.target_type === 'devices'" class="p-3 bg-slate-50 rounded-xl border border-slate-200 space-y-2">
                            <div class="flex items-center justify-between">
                                <input
                                    v-model="deviceSearch"
                                    type="text"
                                    placeholder="Filter nama laptop atau IP..."
                                    class="rounded-lg border border-slate-300 bg-white px-2.5 py-1 text-xs w-48"
                                />
                                <button
                                    type="button"
                                    @click="toggleSelectAllDevices"
                                    class="text-xs text-blue-600 hover:underline font-bold"
                                >
                                    {{ allDevicesSelected ? 'Batal Pilih Semua' : 'Pilih Semua (' + devices.length + ')' }}
                                </button>
                            </div>

                            <div class="max-h-40 overflow-y-auto divide-y divide-slate-100 border border-slate-200 rounded-lg bg-white">
                                <label
                                    v-for="d in filteredModalDevices"
                                    :key="d.id"
                                    class="flex items-center justify-between px-3 py-1.5 hover:bg-slate-50 cursor-pointer text-xs"
                                >
                                    <div class="flex items-center gap-2">
                                        <input
                                            type="checkbox"
                                            :value="d.id"
                                            v-model="deployForm.target_device_ids"
                                            class="rounded border-slate-300 text-blue-600 focus:ring-blue-500"
                                        />
                                        <span class="font-bold text-slate-800">{{ d.hostname }}</span>
                                        <span class="text-slate-400 font-mono text-[10px]">({{ d.ip_address || 'No IP' }})</span>
                                    </div>
                                    <span
                                        :class="[
                                            'text-[10px] font-bold px-1.5 py-0.5 rounded',
                                            d.connection_status === 'online' ? 'bg-emerald-100 text-emerald-800' : 'bg-slate-100 text-slate-600'
                                        ]"
                                    >
                                        {{ d.connection_status }}
                                    </span>
                                </label>
                            </div>
                        </div>
                    </div>

                    <!-- Modal Actions -->
                    <div class="flex items-center justify-end gap-3 pt-4 border-t border-slate-200">
                        <button
                            type="button"
                            @click="showDeployModal = false"
                            class="rounded-xl border border-slate-300 bg-white px-4 py-2 text-xs font-bold text-slate-700 hover:bg-slate-50 cursor-pointer"
                        >
                            Batal
                        </button>
                        <button
                            type="submit"
                            :disabled="deployForm.processing"
                            class="rounded-xl bg-blue-600 px-5 py-2 text-xs font-bold text-white shadow-xs transition hover:bg-blue-500 disabled:opacity-50 cursor-pointer"
                        >
                            {{ deployForm.processing ? 'Memproses...' : 'Kirim Perintah Deploy' }}
                        </button>
                    </div>
                </form>
            </div>
        </div>

        <!-- ================================================================= -->
        <!-- MODAL 2: TAMBAH / EDIT PAKET KATALOG                              -->
        <!-- ================================================================= -->
        <div v-if="showPackageModal" class="fixed inset-0 z-50 flex items-center justify-center p-4 bg-slate-900/50 backdrop-blur-xs">
            <div class="relative w-full max-w-lg rounded-2xl bg-white shadow-2xl overflow-hidden">
                <div class="flex items-center justify-between border-b border-slate-200 px-6 py-4">
                    <h3 class="text-base font-bold text-slate-900">
                        {{ isEditingPackage ? 'Edit Paket Software' : 'Tambah Paket Software Baru' }}
                    </h3>
                    <button
                        @click="showPackageModal = false"
                        type="button"
                        class="rounded-lg px-2 py-1 text-xs font-bold text-slate-500 hover:bg-slate-100 hover:text-slate-800 transition cursor-pointer"
                    >
                        Tutup
                    </button>
                </div>

                <form @submit.prevent="submitPackage" class="p-6 space-y-4 max-h-[80vh] overflow-y-auto">
                    <!-- Errors -->
                    <div v-if="Object.keys(packageForm.errors).length > 0" class="rounded-xl border border-rose-300 bg-rose-50 p-3.5 text-xs text-rose-800 space-y-1">
                        <p class="font-bold text-rose-900">Periksa isian paket software:</p>
                        <ul class="list-disc list-inside space-y-0.5 text-[11px]">
                            <li v-for="(msg, field) in packageForm.errors" :key="field">
                                {{ msg }}
                            </li>
                        </ul>
                    </div>

                    <div>
                        <label class="block text-xs font-bold text-slate-700 mb-1">Nama Aplikasi</label>
                        <input
                            v-model="packageForm.name"
                            type="text"
                            placeholder="Contoh: MicroSIP atau Google Chrome"
                            class="w-full rounded-xl border border-slate-300 bg-white px-3 py-2 text-xs text-slate-800"
                            required
                        />
                    </div>

                    <div class="grid grid-cols-2 gap-3">
                        <div>
                            <label class="block text-xs font-bold text-slate-700 mb-1">Kategori</label>
                            <input
                                v-model="packageForm.category"
                                type="text"
                                placeholder="VoIP / Browser / Productivity"
                                class="w-full rounded-xl border border-slate-300 bg-white px-3 py-2 text-xs text-slate-800"
                            />
                        </div>
                        <div>
                            <label class="block text-xs font-bold text-slate-700 mb-1">Versi</label>
                            <input
                                v-model="packageForm.version"
                                type="text"
                                placeholder="Latest / 3.22.20"
                                class="w-full rounded-xl border border-slate-300 bg-white px-3 py-2 text-xs text-slate-800"
                            />
                        </div>
                    </div>

                    <div>
                        <label class="block text-xs font-bold text-slate-700 mb-1">Tipe Sumber</label>
                        <select
                            v-model="packageForm.source_type"
                            class="w-full rounded-xl border border-slate-300 bg-white px-3 py-2 text-xs text-slate-800"
                        >
                            <option value="winget">Winget Package ID (Resmi & Praktis)</option>
                            <option value="url">Direct Download URL</option>
                            <option value="installer_file">Upload File Installer (.exe / .msi)</option>
                        </select>
                    </div>

                    <div v-if="packageForm.source_type === 'winget'">
                        <label class="block text-xs font-bold text-slate-700 mb-1">Winget Package ID</label>
                        <input
                            v-model="packageForm.package_id"
                            type="text"
                            placeholder="Contoh: MicroSIP.MicroSIP atau Google.Chrome"
                            class="w-full rounded-xl border border-slate-300 bg-white px-3 py-2 text-xs text-slate-800 font-mono"
                        />
                    </div>

                    <div v-else-if="packageForm.source_type === 'url'">
                        <label class="block text-xs font-bold text-slate-700 mb-1">Direct Download URL</label>
                        <input
                            v-model="packageForm.download_url"
                            type="url"
                            placeholder="https://www.microsip.org/download/MicroSIP-3.22.20.exe"
                            class="w-full rounded-xl border border-slate-300 bg-white px-3 py-2 text-xs text-slate-800 font-mono"
                        />
                    </div>

                    <div v-else-if="packageForm.source_type === 'installer_file'">
                        <label class="block text-xs font-bold text-slate-700 mb-1">File Installer (.exe / .msi)</label>
                        <input
                            type="file"
                            @change="e => packageForm.installer_file = e.target.files[0]"
                            accept=".exe,.msi"
                            class="w-full text-xs text-slate-500 file:mr-4 file:py-2 file:px-4 file:rounded-xl file:border-0 file:text-xs file:font-bold file:bg-blue-50 file:text-blue-700 hover:file:bg-blue-100"
                        />
                    </div>

                    <div>
                        <label class="block text-xs font-bold text-slate-700 mb-1">Nama Proses untuk Force Close (Opsional)</label>
                        <input
                            v-model="packageForm.process_names"
                            type="text"
                            placeholder="Contoh: microsip atau chrome"
                            class="w-full rounded-xl border border-slate-300 bg-white px-3 py-2 text-xs text-slate-800 font-mono"
                        />
                    </div>

                    <div>
                        <label class="block text-xs font-bold text-slate-700 mb-1">Deskripsi Tambahan</label>
                        <textarea
                            v-model="packageForm.description"
                            rows="2"
                            placeholder="Catatan fungsi software..."
                            class="w-full rounded-xl border border-slate-300 bg-white px-3 py-2 text-xs text-slate-800"
                        ></textarea>
                    </div>

                    <div class="flex items-center justify-end gap-3 pt-4 border-t border-slate-200">
                        <button
                            type="button"
                            @click="showPackageModal = false"
                            class="rounded-xl border border-slate-300 bg-white px-4 py-2 text-xs font-bold text-slate-700 hover:bg-slate-50 cursor-pointer"
                        >
                            Batal
                        </button>
                        <button
                            type="submit"
                            :disabled="packageForm.processing"
                            class="rounded-xl bg-blue-600 px-5 py-2 text-xs font-bold text-white shadow-xs transition hover:bg-blue-500 cursor-pointer"
                        >
                            {{ packageForm.processing ? 'Menyimpan...' : 'Simpan Paket' }}
                        </button>
                    </div>
                </form>
            </div>
        </div>
    </AuthenticatedLayout>
</template>
