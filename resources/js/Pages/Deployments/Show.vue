<script setup>
import { ref, onMounted, onUnmounted } from 'vue'
import { Head, Link, router } from '@inertiajs/vue3'
import AuthenticatedLayout from '@/Layouts/AuthenticatedLayout.vue'
import Pagination from '@/Components/Pagination.vue'

const props = defineProps({
    deployment: Object,
    items: Object,
    stats: Object,
    filters: Object,
})

const searchQuery = ref(props.filters?.search || '')
let pollTimer = null

onMounted(() => {
    if (
        ['queued', 'running'].includes(props.deployment.status) ||
        (props.stats && props.stats.pending > 0)
    ) {
        pollTimer = setInterval(() => {
            router.reload({
                only: ['deployment', 'items', 'stats'],
                preserveScroll: true,
            })
        }, 5000)
    }
})

onUnmounted(() => {
    if (pollTimer) {
        clearInterval(pollTimer)
    }
})

function formatDateTime(dateStr) {
    if (!dateStr) return '—'
    const d = new Date(dateStr)
    return d.toLocaleDateString('id-ID', {
        day: '2-digit',
        month: 'short',
        year: 'numeric',
        hour: '2-digit',
        minute: '2-digit',
    })
}

function formatTime(dateStr) {
    if (!dateStr) return '—'
    const d = new Date(dateStr)
    return d.toLocaleTimeString('id-ID', {
        hour: '2-digit',
        minute: '2-digit',
        second: '2-digit',
    })
}

function handleSearch() {
    router.get(
        '/deployments/' + props.deployment.id,
        {
            search: searchQuery.value || undefined,
            status: props.filters?.status || undefined,
        },
        {
            preserveState: true,
            preserveScroll: true,
        }
    )
}

function filterByStatus(status) {
    router.get(
        '/deployments/' + props.deployment.id,
        {
            status: status || undefined,
            search: searchQuery.value || undefined,
        },
        {
            preserveState: true,
            preserveScroll: true,
        }
    )
}

function triggerProcessNow() {
    router.post('/deployments/' + props.deployment.id + '/process-now')
}

function triggerCancel() {
    if (confirm('Apakah Anda yakin ingin membatalkan deployment ini? Perangkat yang belum selesai tidak akan diproses.')) {
        router.post('/deployments/' + props.deployment.id + '/cancel')
    }
}

function triggerRetry() {
    router.post('/deployments/' + props.deployment.id + '/retry')
}
</script>

<template>
    <Head :title="'Detail ' + (deployment.title || ('Deployment #' + deployment.id))" />

    <AuthenticatedLayout>
        <div class="space-y-6">
            <!-- Header & Action Buttons -->
            <div class="flex flex-col gap-4 md:flex-row md:items-center md:justify-between">
                <div class="flex items-center gap-4">
                    <Link
                        href="/deployments"
                        class="rounded-xl border border-slate-200 bg-white p-2 text-slate-500 shadow-xs transition hover:text-slate-900 dark:border-slate-800 dark:bg-slate-900 dark:text-slate-400 dark:hover:text-white"
                    >
                        <svg class="h-4 w-4" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                            <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M10 19l-7-7m0 0l7-7m-7 7h18" />
                        </svg>
                    </Link>
                    <div>
                        <div class="flex items-center gap-3">
                            <h1 class="text-xl font-bold text-slate-900 dark:text-white">
                                {{ deployment.title || ('Deployment #' + deployment.id) }}
                            </h1>
                            <span
                                :class="[
                                    'px-2.5 py-0.5 rounded-full text-xs font-bold uppercase',
                                    deployment.status === 'succeeded' ? 'bg-emerald-100 text-emerald-800 dark:bg-emerald-900/40 dark:text-emerald-300' :
                                    deployment.status === 'failed' ? 'bg-rose-100 text-rose-800 dark:bg-rose-900/40 dark:text-rose-300' :
                                    deployment.status === 'partial' ? 'bg-amber-100 text-amber-800 dark:bg-amber-900/40 dark:text-amber-300' :
                                    deployment.status === 'cancelled' ? 'bg-slate-200 text-slate-700 dark:bg-slate-800 dark:text-slate-400' :
                                    deployment.status === 'running' ? 'bg-blue-100 text-blue-800 animate-pulse dark:bg-blue-900/40 dark:text-blue-300' :
                                    'bg-slate-100 text-slate-700 dark:bg-slate-800 dark:text-slate-300'
                                ]"
                            >
                                {{ deployment.status }}
                            </span>
                        </div>
                        <p class="mt-0.5 text-xs text-slate-500 dark:text-slate-400">
                            Dibuat: {{ formatDateTime(deployment.created_at) }} oleh <strong>{{ deployment.creator?.name || 'Admin' }}</strong>
                            <template v-if="deployment.wallpaper">
                                · Wallpaper: <strong>{{ deployment.wallpaper.name }}</strong>
                                <span
                                    :class="[
                                        'ml-1.5 inline-flex items-center px-2 py-0.5 rounded text-[10px] font-semibold',
                                        deployment.payload?.apply_to === 'lockscreen' ? 'bg-amber-100 text-amber-800 dark:bg-amber-900/40 dark:text-amber-300' :
                                        deployment.payload?.apply_to === 'both' ? 'bg-indigo-100 text-indigo-800 dark:bg-indigo-900/40 dark:text-indigo-300' :
                                        'bg-blue-100 text-blue-800 dark:bg-blue-900/40 dark:text-blue-300'
                                    ]"
                                >
                                    {{
                                        deployment.payload?.apply_to === 'lockscreen' ? 'Lock Screen Saja' :
                                        deployment.payload?.apply_to === 'both' ? 'Desktop & Lock Screen' :
                                        'Desktop Saja'
                                    }}
                                </span>
                            </template>
                            <template v-else-if="deployment.powerProfile">
                                · Profile: <strong>{{ deployment.powerProfile.name }}</strong>
                            </template>
                            <template v-else-if="deployment.type === 'password' && deployment.payload?.username">
                                · Akun Target: <strong>{{ deployment.payload.username }}</strong> ({{ deployment.payload.account_type || 'local' }})
                            </template>
                            <template v-else-if="deployment.type === 'screen_lock'">
                                · Inactivity Limit: <strong>{{ deployment.payload?.inactivity_limit_minutes }} Menit</strong>
                            </template>
                        </p>
                    </div>
                </div>

                <div class="flex flex-wrap items-center gap-2.5">
                    <!-- Export CSV Link -->
                    <a
                        :href="'/reports/export-deployment/' + deployment.id"
                        class="inline-flex items-center gap-1.5 rounded-xl border border-slate-300 bg-white px-3 py-2 text-xs font-semibold text-slate-700 shadow-xs transition hover:bg-slate-50 dark:border-slate-700 dark:bg-slate-800 dark:text-slate-200 dark:hover:bg-slate-700"
                    >
                        <svg class="h-4 w-4 text-slate-500 dark:text-slate-400" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                            <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M12 10v6m0 0l-3-3m3 3l3-3m2 8H7a2 2 0 01-2-2V5a2 2 0 012-2h5.586a1 1 0 01.707.293l5.414 5.414a1 1 0 01.293.707V19a2 2 0 01-2 2z" />
                        </svg>
                        <span>Export CSV</span>
                    </a>

                    <!-- Queue / In-Progress Actions -->
                    <template v-if="['queued', 'running'].includes(deployment.status) || stats.pending > 0">
                        <button
                            @click="triggerProcessNow"
                            type="button"
                            class="inline-flex items-center gap-1.5 rounded-xl bg-blue-600 px-3 py-2 text-xs font-semibold text-white shadow-xs transition hover:bg-blue-500"
                        >
                            <svg class="h-4 w-4" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                                <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M14.752 11.168l-3.197-2.132A1 1 0 0010 9.87v4.263a1 1 0 001.555.832l3.197-2.132a1 1 0 000-1.664z" />
                                <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M21 12a9 9 0 11-18 0 9 9 0 0118 0z" />
                            </svg>
                            <span>Proses Antrean Sekarang</span>
                        </button>

                        <button
                            @click="triggerCancel"
                            type="button"
                            class="inline-flex items-center gap-1.5 rounded-xl bg-rose-600 px-3 py-2 text-xs font-semibold text-white shadow-xs transition hover:bg-rose-500"
                        >
                            <svg class="h-4 w-4" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                                <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M6 18L18 6M6 6l12 12" />
                            </svg>
                            <span>Cancel Deploy</span>
                        </button>
                    </template>

                    <!-- Retry Failed / Offline -->
                    <button
                        v-if="stats.failed > 0 || stats.offline > 0"
                        @click="triggerRetry"
                        type="button"
                        class="inline-flex items-center gap-1.5 rounded-xl bg-amber-600 px-3.5 py-2 text-xs font-semibold text-white shadow-xs transition hover:bg-amber-500"
                    >
                        <svg class="h-4 w-4" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                            <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M4 4v5h.582m15.356 2A8.001 8.001 0 004.582 9m0 0H9m11 11v-5h-.581m0 0a8.003 8.003 0 01-15.357-2m15.357 2H15" />
                        </svg>
                        <span>Coba Ulang Target Gagal ({{ stats.failed + stats.offline }})</span>
                    </button>
                </div>
            </div>

            <!-- Status Feedback Notifications Banner -->
            <div
                v-if="deployment.status === 'succeeded'"
                class="flex items-center justify-between rounded-2xl border border-emerald-200 bg-emerald-50 p-4 text-emerald-900 shadow-xs dark:border-emerald-900/50 dark:bg-emerald-950/40 dark:text-emerald-200"
            >
                <div class="flex items-center gap-3">
                    <div class="flex h-10 w-10 shrink-0 items-center justify-center rounded-xl bg-emerald-500 text-white shadow-xs">
                        <svg class="h-6 w-6" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                            <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M5 13l4 4L19 7" />
                        </svg>
                    </div>
                    <div>
                        <h4 class="text-sm font-bold text-emerald-950 dark:text-emerald-100">
                            Deployment Berhasil 100%!
                        </h4>
                        <p class="text-xs text-emerald-700 dark:text-emerald-300">
                            Semua {{ stats.succeeded }} laptop target telah sukses menerima dan menerapkan konfigurasi tanpa ada kegagalan.
                        </p>
                    </div>
                </div>
                <span class="rounded-full bg-emerald-200/80 px-3 py-1 text-xs font-extrabold uppercase text-emerald-800 dark:bg-emerald-900/80 dark:text-emerald-200">
                    Sukses
                </span>
            </div>

            <div
                v-else-if="deployment.status === 'failed'"
                class="flex items-center justify-between rounded-2xl border border-rose-200 bg-rose-50 p-4 text-rose-900 shadow-xs dark:border-rose-900/50 dark:bg-rose-950/40 dark:text-rose-200"
            >
                <div class="flex items-center gap-3">
                    <div class="flex h-10 w-10 shrink-0 items-center justify-center rounded-xl bg-rose-500 text-white shadow-xs">
                        <svg class="h-6 w-6" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                            <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M6 18L18 6M6 6l12 12" />
                        </svg>
                    </div>
                    <div>
                        <h4 class="text-sm font-bold text-rose-950 dark:text-rose-100">
                            Deployment Mengalami Kegagalan
                        </h4>
                        <p class="text-xs text-rose-700 dark:text-rose-300">
                            Terdapat {{ stats.failed + stats.offline }} laptop yang tidak berhasil. Periksa rincian pesan error pada tabel atau gunakan tombol Coba Ulang di atas.
                        </p>
                    </div>
                </div>
                <span class="rounded-full bg-rose-200/80 px-3 py-1 text-xs font-extrabold uppercase text-rose-800 dark:bg-rose-900/80 dark:text-rose-200">
                    Gagal
                </span>
            </div>

            <div
                v-else-if="deployment.status === 'partial'"
                class="flex items-center justify-between rounded-2xl border border-amber-200 bg-amber-50 p-4 text-amber-900 shadow-xs dark:border-amber-900/50 dark:bg-amber-950/40 dark:text-amber-200"
            >
                <div class="flex items-center gap-3">
                    <div class="flex h-10 w-10 shrink-0 items-center justify-center rounded-xl bg-amber-500 text-white shadow-xs">
                        <svg class="h-6 w-6" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                            <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M12 9v2m0 4h.01m-6.938 4h13.856c1.54 0 2.502-1.667 1.732-3L13.732 4c-.77-1.333-2.694-1.333-3.464 0L3.34 16c-.77 1.333.192 3 1.732 3z" />
                        </svg>
                    </div>
                    <div>
                        <h4 class="text-sm font-bold text-amber-950 dark:text-amber-100">
                            Deployment Sebagian Selesai
                        </h4>
                        <p class="text-xs text-amber-700 dark:text-amber-300">
                            {{ stats.succeeded }} laptop berhasil, namun {{ stats.failed + stats.offline }} laptop gagal/offline. Anda dapat mencoba ulang kapan saja.
                        </p>
                    </div>
                </div>
                <span class="rounded-full bg-amber-200/80 px-3 py-1 text-xs font-extrabold uppercase text-amber-800 dark:bg-amber-900/80 dark:text-amber-200">
                    Sebagian
                </span>
            </div>

            <div
                v-else-if="deployment.status === 'cancelled'"
                class="flex items-center justify-between rounded-2xl border border-slate-300 bg-slate-100 p-4 text-slate-800 shadow-xs dark:border-slate-700 dark:bg-slate-800 dark:text-slate-200"
            >
                <div class="flex items-center gap-3">
                    <div class="flex h-10 w-10 shrink-0 items-center justify-center rounded-xl bg-slate-500 text-white shadow-xs">
                        <svg class="h-6 w-6" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                            <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M18.364 18.364A9 9 0 005.636 5.636m12.728 12.728A9 9 0 015.636 5.636m12.728 12.728L5.636 5.636" />
                        </svg>
                    </div>
                    <div>
                        <h4 class="text-sm font-bold text-slate-900 dark:text-white">
                            Deployment Dibatalkan
                        </h4>
                        <p class="text-xs text-slate-600 dark:text-slate-400">
                            Proses deployment telah dibatalkan oleh administrator. Perangkat yang belum dieksekusi ditandai 'cancelled'.
                        </p>
                    </div>
                </div>
                <span class="rounded-full bg-slate-200 px-3 py-1 text-xs font-extrabold uppercase text-slate-700 dark:bg-slate-700 dark:text-slate-300">
                    Dibatalkan
                </span>
            </div>

            <div
                v-else-if="['queued', 'running'].includes(deployment.status)"
                class="flex items-center justify-between rounded-2xl border border-blue-200 bg-blue-50 p-4 text-blue-900 shadow-xs dark:border-blue-900/50 dark:bg-blue-950/40 dark:text-blue-200"
            >
                <div class="flex items-center gap-3">
                    <div class="flex h-10 w-10 shrink-0 animate-spin items-center justify-center rounded-xl bg-blue-500 text-white shadow-xs">
                        <svg class="h-6 w-6" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                            <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M4 4v5h.582m15.356 2A8.001 8.001 0 004.582 9m0 0H9m11 11v-5h-.581m0 0a8.003 8.003 0 01-15.357-2m15.357 2H15" />
                        </svg>
                    </div>
                    <div>
                        <h4 class="text-sm font-bold text-blue-950 dark:text-blue-100">
                            Deployment Sedang Diproses ({{ stats.pending }} antrean aktif)...
                        </h4>
                        <p class="text-xs text-blue-700 dark:text-blue-300">
                            Halaman ini otomatis diperbarui setiap 5 detik secara live hingga seluruh laptop selesai diproses.
                        </p>
                    </div>
                </div>
                <span class="animate-pulse rounded-full bg-blue-200/80 px-3 py-1 text-xs font-extrabold uppercase text-blue-800 dark:bg-blue-900/80 dark:text-blue-200">
                    Running
                </span>
            </div>

            <!-- Progress Overview Panel -->
            <div class="space-y-4 rounded-2xl border border-slate-200/80 bg-white p-6 shadow-xs dark:border-slate-800 dark:bg-slate-900">
                <div class="flex items-center justify-between text-xs font-semibold text-slate-700 dark:text-slate-300">
                    <span>Overall Execution Progress: <strong>{{ deployment.success_rate }}% Succeeded</strong></span>
                    <span>{{ stats.succeeded }} dari {{ stats.total }} Perangkat Selesai</span>
                </div>

                <div class="flex h-3 w-full overflow-hidden rounded-full bg-slate-100 dark:bg-slate-800">
                    <div
                        class="h-full bg-emerald-500 transition-all duration-500"
                        :style="{ width: (stats.total > 0 ? (stats.succeeded / stats.total) * 100 : 0) + '%' }"
                        title="Succeeded"
                    ></div>
                    <div
                        class="h-full bg-rose-500 transition-all duration-500"
                        :style="{ width: (stats.total > 0 ? (stats.failed / stats.total) * 100 : 0) + '%' }"
                        title="Failed"
                    ></div>
                    <div
                        class="h-full bg-slate-400 transition-all duration-500"
                        :style="{ width: (stats.total > 0 ? (stats.offline / stats.total) * 100 : 0) + '%' }"
                        title="Offline"
                    ></div>
                    <div
                        class="h-full bg-blue-400 transition-all duration-500"
                        :style="{ width: (stats.total > 0 ? (stats.pending / stats.total) * 100 : 0) + '%' }"
                        title="Pending / Running"
                    ></div>
                </div>

                <!-- Metric Stat Cards (Clickable Filters) -->
                <div class="grid grid-cols-2 gap-3 pt-2 md:grid-cols-5">
                    <button
                        @click="filterByStatus('')"
                        type="button"
                        :class="[
                            'p-3 rounded-xl border text-center transition',
                            !filters?.status 
                                ? 'border-blue-500 bg-blue-50/50 dark:border-blue-500/80 dark:bg-blue-950/40' 
                                : 'border-slate-200 bg-slate-50/50 hover:bg-slate-50 dark:border-slate-800 dark:bg-slate-800/40 dark:hover:bg-slate-800'
                        ]"
                    >
                        <span class="block text-[10px] font-bold uppercase text-slate-400 dark:text-slate-500">Total Target</span>
                        <span class="mt-1 block text-xl font-extrabold text-slate-900 dark:text-white">{{ stats.total }}</span>
                    </button>

                    <button
                        @click="filterByStatus('succeeded')"
                        type="button"
                        :class="[
                            'p-3 rounded-xl border text-center transition',
                            filters?.status === 'succeeded' 
                                ? 'border-emerald-500 bg-emerald-100/50 dark:border-emerald-500/80 dark:bg-emerald-950/60' 
                                : 'border-emerald-200 bg-emerald-50/40 hover:bg-emerald-50 dark:border-emerald-900/40 dark:bg-emerald-950/20 dark:hover:bg-emerald-950/40'
                        ]"
                    >
                        <span class="block text-[10px] font-bold uppercase text-emerald-600 dark:text-emerald-400">Berhasil</span>
                        <span class="mt-1 block text-xl font-extrabold text-emerald-700 dark:text-emerald-300">{{ stats.succeeded }}</span>
                    </button>

                    <button
                        @click="filterByStatus('failed')"
                        type="button"
                        :class="[
                            'p-3 rounded-xl border text-center transition',
                            filters?.status === 'failed' 
                                ? 'border-rose-500 bg-rose-100/50 dark:border-rose-500/80 dark:bg-rose-950/60' 
                                : 'border-rose-200 bg-rose-50/40 hover:bg-rose-50 dark:border-rose-900/40 dark:bg-rose-950/20 dark:hover:bg-rose-950/40'
                        ]"
                    >
                        <span class="block text-[10px] font-bold uppercase text-rose-600 dark:text-rose-400">Gagal Eksekusi</span>
                        <span class="mt-1 block text-xl font-extrabold text-rose-700 dark:text-rose-300">{{ stats.failed }}</span>
                    </button>

                    <button
                        @click="filterByStatus('offline')"
                        type="button"
                        :class="[
                            'p-3 rounded-xl border text-center transition',
                            filters?.status === 'offline' 
                                ? 'border-slate-500 bg-slate-200 dark:border-slate-500 dark:bg-slate-700' 
                                : 'border-slate-300 bg-slate-100 hover:bg-slate-200/60 dark:border-slate-700 dark:bg-slate-800 dark:hover:bg-slate-700'
                        ]"
                    >
                        <span class="block text-[10px] font-bold uppercase text-slate-600 dark:text-slate-400">Perangkat Offline</span>
                        <span class="mt-1 block text-xl font-extrabold text-slate-800 dark:text-slate-200">{{ stats.offline }}</span>
                    </button>

                    <button
                        @click="filterByStatus('pending')"
                        type="button"
                        :class="[
                            'p-3 rounded-xl border text-center transition',
                            filters?.status === 'pending' 
                                ? 'border-blue-500 bg-blue-100/50 dark:border-blue-500/80 dark:bg-blue-950/60' 
                                : 'border-blue-200 bg-blue-50/40 hover:bg-blue-50 dark:border-blue-900/40 dark:bg-blue-950/20 dark:hover:bg-blue-950/40'
                        ]"
                    >
                        <span class="block text-[10px] font-bold uppercase text-blue-600 dark:text-blue-400">Antrean / Proses</span>
                        <span class="mt-1 block text-xl font-extrabold text-blue-700 dark:text-blue-300">{{ stats.pending }}</span>
                    </button>
                </div>
            </div>

            <!-- Target Devices Table -->
            <div class="overflow-hidden rounded-2xl border border-slate-200/80 bg-white shadow-xs dark:border-slate-800 dark:bg-slate-900">
                <div class="flex flex-col gap-3 border-b border-slate-100 p-4 sm:flex-row sm:items-center sm:justify-between dark:border-slate-800">
                    <div class="flex items-center gap-2">
                        <h3 class="text-sm font-bold text-slate-900 dark:text-white">
                            Status Rinci Perangkat Target
                        </h3>
                        <span
                            v-if="filters?.status"
                            class="inline-flex items-center gap-1 rounded-md bg-blue-50 px-2 py-0.5 text-[11px] font-medium text-blue-700 dark:bg-blue-950/40 dark:text-blue-300"
                        >
                            Status: {{ filters.status }}
                            <button @click="filterByStatus('')" class="hover:text-blue-900 dark:hover:text-white">&times;</button>
                        </span>
                    </div>

                    <form @submit.prevent="handleSearch" class="flex items-center gap-2">
                        <div class="relative">
                            <input
                                v-model="searchQuery"
                                type="text"
                                placeholder="Cari hostname / IP..."
                                class="rounded-xl border border-slate-300 bg-slate-50 px-3 py-1.5 text-xs text-slate-900 focus:border-blue-500 focus:bg-white focus:outline-hidden dark:border-slate-700 dark:bg-slate-800 dark:text-white dark:focus:border-blue-400"
                            />
                        </div>
                        <button
                            type="submit"
                            class="rounded-xl bg-slate-800 px-3 py-1.5 text-xs font-semibold text-white transition hover:bg-slate-700 dark:bg-slate-700 dark:hover:bg-slate-600"
                        >
                            Cari
                        </button>
                    </form>
                </div>

                <div class="overflow-x-auto">
                    <table class="w-full border-collapse text-left text-xs">
                        <thead>
                            <tr class="border-b border-slate-200 bg-slate-50/80 text-[11px] font-bold uppercase tracking-wider text-slate-500 dark:border-slate-800 dark:bg-slate-800/50 dark:text-slate-400">
                                <th class="py-3 px-6">Laptop / Hostname</th>
                                <th class="py-3 px-6">IP Address</th>
                                <th class="py-3 px-6">Status Eksekusi</th>
                                <th class="py-3 px-6">Percobaan</th>
                                <th class="py-3 px-6">Waktu Mulai</th>
                                <th class="py-3 px-6">Waktu Selesai</th>
                                <th class="py-3 px-6">Pesan / Hasil Error</th>
                            </tr>
                        </thead>
                        <tbody class="divide-y divide-slate-100 dark:divide-slate-800">
                            <tr
                                v-for="item in items.data"
                                :key="item.id"
                                class="transition hover:bg-slate-50/60 dark:hover:bg-slate-800/40"
                            >
                                <td class="py-3 px-6">
                                    <Link
                                        :href="'/devices/' + item.device_id"
                                        class="font-bold text-slate-900 hover:text-blue-600 dark:text-white dark:hover:text-blue-400"
                                    >
                                        {{ item.device?.hostname || ('Device #' + item.device_id) }}
                                    </Link>
                                    <div class="font-mono text-[10px] text-slate-400 dark:text-slate-500">
                                        {{ item.device?.mesh_device_id || '—' }}
                                    </div>
                                </td>

                                <td class="py-3 px-6 font-mono text-slate-700 dark:text-slate-300">
                                    {{ item.device?.ip_address || '—' }}
                                </td>

                                <td class="py-3 px-6">
                                    <span
                                        :class="[
                                            'px-2.5 py-0.5 rounded-full text-[11px] font-bold uppercase',
                                            item.status === 'succeeded' ? 'bg-emerald-100 text-emerald-800 dark:bg-emerald-900/40 dark:text-emerald-300' :
                                            item.status === 'failed' ? 'bg-rose-100 text-rose-800 dark:bg-rose-900/40 dark:text-rose-300' :
                                            item.status === 'offline' ? 'bg-slate-100 text-slate-600 dark:bg-slate-800 dark:text-slate-400' :
                                            item.status === 'cancelled' ? 'bg-slate-200 text-slate-700 dark:bg-slate-800 dark:text-slate-400' :
                                            item.status === 'running' ? 'bg-blue-100 text-blue-800 animate-pulse dark:bg-blue-900/40 dark:text-blue-300' :
                                            'bg-blue-50 text-blue-700 dark:bg-blue-950/40 dark:text-blue-400'
                                        ]"
                                    >
                                        {{ item.status }}
                                    </span>
                                </td>

                                <td class="py-3 px-6 font-mono text-slate-800 dark:text-slate-200">
                                    {{ item.attempt_count }}x
                                </td>

                                <td class="py-3 px-6 text-[11px] text-slate-500 dark:text-slate-400">
                                    {{ formatTime(item.started_at) }}
                                </td>

                                <td class="py-3 px-6 text-[11px] text-slate-500 dark:text-slate-400">
                                    {{ formatTime(item.finished_at) }}
                                </td>

                                <td class="py-3 px-6">
                                    <span
                                        v-if="item.last_error_message"
                                        class="block max-w-xs truncate text-[11px] font-medium text-rose-600 dark:text-rose-400"
                                        :title="item.last_error_message"
                                    >
                                        {{ item.last_error_message }}
                                    </span>
                                    <span
                                        v-else-if="item.status === 'succeeded'"
                                        class="text-[11px] text-emerald-600 dark:text-emerald-400"
                                    >
                                        Sukses terverifikasi.
                                    </span>
                                    <span
                                        v-else
                                        class="text-[11px] text-slate-400 dark:text-slate-500"
                                    >
                                        Menunggu antrean worker...
                                    </span>
                                </td>
                            </tr>

                            <tr v-if="!items.data || items.data.length === 0">
                                <td colspan="7" class="py-12 text-center text-slate-400 dark:text-slate-500">
                                    Tidak ada data perangkat pada kriteria pencarian / filter ini.
                                </td>
                            </tr>
                        </tbody>
                    </table>
                </div>

                <!-- Pagination -->
                <div v-if="items.links && items.links.length > 3" class="border-t border-slate-100 p-4 dark:border-slate-800">
                    <Pagination :links="items.links" />
                </div>
            </div>
        </div>
    </AuthenticatedLayout>
</template>

