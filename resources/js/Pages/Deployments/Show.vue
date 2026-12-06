<script setup>
import { ref, computed, watch, onMounted, onUnmounted } from 'vue'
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

const effectiveStatus = computed(() => {
    if (props.stats && props.stats.total > 0 && props.stats.pending === 0) {
        if (props.stats.succeeded === props.stats.total) return 'succeeded'
        if (props.stats.succeeded === 0) return 'failed'
        return 'partial'
    }
    if (props.deployment.status === 'partially_succeeded') return 'partial'
    return props.deployment.status
})

const isProcessing = computed(() => {
    return ['queued', 'running'].includes(props.deployment.status) && (props.stats?.pending > 0)
})

function syncPolling() {
    if (isProcessing.value) {
        if (!pollTimer) {
            pollTimer = setInterval(() => {
                router.reload({
                    only: ['deployment', 'items', 'stats'],
                    preserveScroll: true,
                    onSuccess: (page) => {
                        const curPending = page.props.stats?.pending ?? 0
                        const curStatus = page.props.deployment?.status
                        if (curPending === 0 || !['queued', 'running'].includes(curStatus)) {
                            if (pollTimer) {
                                clearInterval(pollTimer)
                                pollTimer = null
                            }
                        }
                    },
                })
            }, 2500)
        }
    } else {
        if (pollTimer) {
            clearInterval(pollTimer)
            pollTimer = null
        }
    }
}

onMounted(() => {
    syncPolling()
})

watch(() => [props.deployment.status, props.stats?.pending], () => {
    syncPolling()
})

onUnmounted(() => {
    if (pollTimer) {
        clearInterval(pollTimer)
        pollTimer = null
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

function retrySingleItem(itemId) {
    router.post(
        '/deployments/' + props.deployment.id + '/items/' + itemId + '/retry',
        {},
        {
            preserveScroll: true,
        }
    )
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
                        class="rounded-xl border border-slate-200 bg-white p-2 text-slate-500 shadow-xs transition hover:text-slate-900"
                    >
                        <svg class="h-4 w-4" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                            <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M10 19l-7-7m0 0l7-7m-7 7h18" />
                        </svg>
                    </Link>
                    <div>
                        <div class="flex items-center gap-3">
                            <h1 class="text-xl font-bold text-slate-900">
                                {{ deployment.title || ('Deployment #' + deployment.id) }}
                            </h1>
                            <span
                                :class="[
                                    'px-2.5 py-0.5 rounded-full text-xs font-bold uppercase',
                                    effectiveStatus === 'succeeded' ? 'bg-emerald-100 text-emerald-800' :
                                    effectiveStatus === 'failed' ? 'bg-rose-100 text-rose-800' :
                                    effectiveStatus === 'partial' ? 'bg-amber-100 text-amber-800' :
                                    effectiveStatus === 'cancelled' ? 'bg-slate-200 text-slate-700' :
                                    effectiveStatus === 'running' ? 'bg-blue-100 text-blue-800 animate-pulse' :
                                    'bg-slate-100 text-slate-700'
                                ]"
                            >
                                {{ effectiveStatus }}
                            </span>
                        </div>
                        <p class="mt-0.5 text-xs text-slate-500">
                            Dibuat: {{ formatDateTime(deployment.created_at) }} oleh <strong>{{ deployment.creator?.name || 'Admin' }}</strong>
                            <template v-if="deployment.wallpaper">
                                · Wallpaper: <strong>{{ deployment.wallpaper.name }}</strong>
                                <span
                                    :class="[
                                        'ml-1.5 inline-flex items-center px-2 py-0.5 rounded text-[10px] font-semibold',
                                        deployment.payload?.apply_to === 'lockscreen' ? 'bg-amber-100 text-amber-800' :
                                        deployment.payload?.apply_to === 'both' ? 'bg-indigo-100 text-indigo-800' :
                                        'bg-blue-100 text-blue-800'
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
                            <template v-else-if="deployment.type === 'usb_storage'">
                                · Storage Port Policy: <strong>{{ deployment.payload?.policy === 'block' ? 'Blokir Penyimpanan Eksternal' : 'Normal (Buka Blokir)' }}</strong>
                            </template>
                            <template v-else-if="deployment.type === 'power_action'">
                                · Aksi Daya: <strong>{{ deployment.payload?.action === 'restart' ? 'Restart' : (deployment.payload?.action === 'cancel_schedule' ? 'Batalkan Jadwal' : 'Shutdown') }}</strong>
                                <span class="ml-1.5 inline-flex items-center px-2 py-0.5 rounded text-[10px] font-semibold bg-blue-100 text-blue-800">
                                    {{ deployment.payload?.mode === 'schedule' ? ('Jadwal: ' + (deployment.payload?.scheduled_days === 'weekdays' ? 'Hari Kerja pk ' : 'Harian pk ') + deployment.payload?.scheduled_time) : ('Segera (Toleransi ' + (deployment.payload?.countdown_seconds || 60) + 's)') }}
                                </span>
                            </template>
                            <template v-else-if="deployment.type === 'software'">
                                · Aplikasi: <strong>{{ deployment.payload?.package_name || deployment.payload?.package_id || 'Software' }}</strong>
                                <span
                                    :class="[
                                        'ml-1.5 inline-flex items-center px-2 py-0.5 rounded text-[10px] font-semibold',
                                        deployment.payload?.action === 'uninstall' ? 'bg-rose-100 text-rose-800' :
                                        deployment.payload?.action === 'update' ? 'bg-amber-100 text-amber-800' :
                                        'bg-emerald-100 text-emerald-800'
                                    ]"
                                >
                                    {{
                                        deployment.payload?.action === 'uninstall' ? 'Pencopotan (Uninstall)' :
                                        deployment.payload?.action === 'update' ? 'Pembaruan (Update)' :
                                        'Pemasangan (Install)'
                                    }}
                                </span>
                                <span class="ml-1 text-slate-500 font-mono text-[10px]">
                                    ({{ (deployment.payload?.source_type || 'winget').toUpperCase() }})
                                </span>
                            </template>
                        </p>
                    </div>
                </div>

                <div class="flex flex-wrap items-center gap-2.5">
                    <!-- Tarik Data Gagal & Offline CSV -->
                    <a
                        v-if="stats.failed > 0 || stats.offline > 0"
                        :href="'/reports/export-deployment/' + deployment.id + '?status=problem'"
                        class="inline-flex items-center gap-1.5 rounded-xl border border-rose-300 bg-rose-50 px-3 py-2 text-xs font-semibold text-rose-800 shadow-xs transition hover:bg-rose-100"
                        title="Tarik daftar laptop yang mengalami gagal eksekusi atau perangkat offline ke format CSV"
                    >
                        <svg class="h-4 w-4 text-rose-600" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                            <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M4 16v1a3 3 0 003 3h10a3 3 0 003-3v-1m-4-4l-4 4m0 0l-4-4m4 4V4" />
                        </svg>
                        <span>Tarik Data Gagal & Offline ({{ stats.failed + stats.offline }})</span>
                    </a>

                    <!-- Export Semua CSV -->
                    <a
                        :href="'/reports/export-deployment/' + deployment.id"
                        class="inline-flex items-center gap-1.5 rounded-xl border border-slate-300 bg-white px-3 py-2 text-xs font-semibold text-slate-700 shadow-xs transition hover:bg-slate-50"
                        title="Export seluruh perangkat target ke format CSV"
                    >
                        <svg class="h-4 w-4 text-slate-500" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                            <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M12 10v6m0 0l-3-3m3 3l3-3m2 8H7a2 2 0 01-2-2V5a2 2 0 012-2h5.586a1 1 0 01.707.293l5.414 5.414a1 1 0 01.293.707V19a2 2 0 01-2 2z" />
                        </svg>
                        <span>Export Semua (CSV)</span>
                    </a>

                    <!-- Queue / In-Progress Actions -->
                    <template v-if="isProcessing">
                        <button
                            @click="triggerProcessNow"
                            type="button"
                            class="cursor-pointer inline-flex items-center gap-1.5 rounded-xl bg-blue-600 px-3 py-2 text-xs font-semibold text-white shadow-xs transition hover:bg-blue-500"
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
                            class="cursor-pointer inline-flex items-center gap-1.5 rounded-xl bg-rose-600 px-3 py-2 text-xs font-semibold text-white shadow-xs transition hover:bg-rose-500"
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
                        class="cursor-pointer inline-flex items-center gap-1.5 rounded-xl bg-amber-600 px-3.5 py-2 text-xs font-semibold text-white shadow-xs transition hover:bg-amber-500"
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
                v-if="effectiveStatus === 'succeeded'"
                class="flex items-center justify-between rounded-2xl border border-emerald-200 bg-emerald-50 p-4 text-emerald-900 shadow-xs"
            >
                <div class="flex items-center gap-3">
                    <div class="flex h-10 w-10 shrink-0 items-center justify-center rounded-xl bg-emerald-500 text-white shadow-xs">
                        <svg class="h-6 w-6" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                            <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M5 13l4 4L19 7" />
                        </svg>
                    </div>
                    <div>
                        <h4 class="text-sm font-bold text-emerald-950">
                            Deployment Berhasil 100%!
                        </h4>
                        <p class="text-xs text-emerald-700">
                            Semua {{ stats.succeeded }} laptop target telah sukses menerima dan menerapkan konfigurasi tanpa ada kegagalan.
                        </p>
                    </div>
                </div>
                <span class="rounded-full bg-emerald-200/80 px-3 py-1 text-xs font-extrabold uppercase text-emerald-800">
                    Sukses
                </span>
            </div>

            <div
                v-else-if="effectiveStatus === 'failed'"
                class="flex flex-col gap-3 rounded-2xl border border-rose-200 bg-rose-50 p-4 text-rose-900 shadow-xs sm:flex-row sm:items-center sm:justify-between"
            >
                <div class="flex items-center gap-3">
                    <div class="flex h-10 w-10 shrink-0 items-center justify-center rounded-xl bg-rose-500 text-white shadow-xs">
                        <svg class="h-6 w-6" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                            <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M6 18L18 6M6 6l12 12" />
                        </svg>
                    </div>
                    <div>
                        <h4 class="text-sm font-bold text-rose-950">
                            Deployment Selesai Dengan Kegagalan
                        </h4>
                        <p class="text-xs text-rose-700">
                            Terdapat {{ stats.failed + stats.offline }} laptop yang terkendala ({{ stats.failed }} gagal eksekusi, {{ stats.offline }} perangkat offline). Anda dapat mengunduh daftar data masalah atau mengulangnya sekarang.
                        </p>
                    </div>
                </div>
                <div class="flex flex-wrap items-center gap-2">
                    <a
                        :href="'/reports/export-deployment/' + deployment.id + '?status=problem'"
                        class="inline-flex items-center gap-1.5 rounded-xl border border-rose-300 bg-white px-3 py-1.5 text-xs font-semibold text-rose-800 shadow-2xs hover:bg-rose-50"
                    >
                        <svg class="h-3.5 w-3.5 text-rose-600" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                            <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M4 16v1a3 3 0 003 3h10a3 3 0 003-3v-1m-4-4l-4 4m0 0l-4-4m4 4V4" />
                        </svg>
                        <span>Tarik Data Masalah</span>
                    </a>
                    <button
                        @click="triggerRetry"
                        type="button"
                        class="cursor-pointer inline-flex items-center gap-1.5 rounded-xl bg-rose-700 px-3 py-1.5 text-xs font-semibold text-white shadow-2xs hover:bg-rose-800"
                    >
                        <svg class="h-3.5 w-3.5" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                            <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M4 4v5h.582m15.356 2A8.001 8.001 0 004.582 9m0 0H9m11 11v-5h-.581m0 0a8.003 8.003 0 01-15.357-2m15.357 2H15" />
                        </svg>
                        <span>Coba Ulang Target</span>
                    </button>
                    <span class="rounded-full bg-rose-200/80 px-3 py-1 text-xs font-extrabold uppercase text-rose-800">
                        Gagal
                    </span>
                </div>
            </div>

            <div
                v-else-if="effectiveStatus === 'partial'"
                class="flex flex-col gap-3 rounded-2xl border border-amber-200 bg-amber-50 p-4 text-amber-900 shadow-xs sm:flex-row sm:items-center sm:justify-between"
            >
                <div class="flex items-center gap-3">
                    <div class="flex h-10 w-10 shrink-0 items-center justify-center rounded-xl bg-amber-500 text-white shadow-xs">
                        <svg class="h-6 w-6" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                            <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M12 9v2m0 4h.01m-6.938 4h13.856c1.54 0 2.502-1.667 1.732-3L13.732 4c-.77-1.333-2.694-1.333-3.464 0L3.34 16c-.77 1.333.192 3 1.732 3z" />
                        </svg>
                    </div>
                    <div>
                        <h4 class="text-sm font-bold text-amber-950">
                            Deployment Selesai Sebagian
                        </h4>
                        <p class="text-xs text-amber-700">
                            {{ stats.succeeded }} laptop sukses, namun terdapat {{ stats.failed + stats.offline }} laptop terkendala ({{ stats.failed }} gagal, {{ stats.offline }} offline).
                        </p>
                    </div>
                </div>
                <div class="flex flex-wrap items-center gap-2">
                    <a
                        :href="'/reports/export-deployment/' + deployment.id + '?status=problem'"
                        class="inline-flex items-center gap-1.5 rounded-xl border border-amber-300 bg-white px-3 py-1.5 text-xs font-semibold text-amber-800 shadow-2xs hover:bg-amber-50"
                    >
                        <svg class="h-3.5 w-3.5 text-amber-600" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                            <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M4 16v1a3 3 0 003 3h10a3 3 0 003-3v-1m-4-4l-4 4m0 0l-4-4m4 4V4" />
                        </svg>
                        <span>Tarik Data Masalah</span>
                    </a>
                    <button
                        @click="triggerRetry"
                        type="button"
                        class="cursor-pointer inline-flex items-center gap-1.5 rounded-xl bg-amber-600 px-3 py-1.5 text-xs font-semibold text-white shadow-2xs hover:bg-amber-700"
                    >
                        <svg class="h-3.5 w-3.5" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                            <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M4 4v5h.582m15.356 2A8.001 8.001 0 004.582 9m0 0H9m11 11v-5h-.581m0 0a8.003 8.003 0 01-15.357-2m15.357 2H15" />
                        </svg>
                        <span>Coba Ulang Target</span>
                    </button>
                    <span class="rounded-full bg-amber-200/80 px-3 py-1 text-xs font-extrabold uppercase text-amber-800">
                        Sebagian
                    </span>
                </div>
            </div>

            <div
                v-else-if="effectiveStatus === 'cancelled'"
                class="flex items-center justify-between rounded-2xl border border-slate-300 bg-slate-100 p-4 text-slate-800 shadow-xs"
            >
                <div class="flex items-center gap-3">
                    <div class="flex h-10 w-10 shrink-0 items-center justify-center rounded-xl bg-slate-500 text-white shadow-xs">
                        <svg class="h-6 w-6" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                            <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M18.364 18.364A9 9 0 005.636 5.636m12.728 12.728A9 9 0 015.636 5.636m12.728 12.728L5.636 5.636" />
                        </svg>
                    </div>
                    <div>
                        <h4 class="text-sm font-bold text-slate-900">
                            Deployment Dibatalkan
                        </h4>
                        <p class="text-xs text-slate-600">
                            Proses deployment telah dibatalkan oleh administrator. Perangkat yang belum dieksekusi ditandai 'cancelled'.
                        </p>
                    </div>
                </div>
                <span class="rounded-full bg-slate-200 px-3 py-1 text-xs font-extrabold uppercase text-slate-700">
                    Dibatalkan
                </span>
            </div>

            <div
                v-else-if="isProcessing"
                class="flex items-center justify-between rounded-2xl border border-blue-200 bg-blue-50 p-4 text-blue-900 shadow-xs"
            >
                <div class="flex items-center gap-3">
                    <div class="flex h-10 w-10 shrink-0 animate-spin items-center justify-center rounded-xl bg-blue-500 text-white shadow-xs">
                        <svg class="h-6 w-6" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                            <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M4 4v5h.582m15.356 2A8.001 8.001 0 004.582 9m0 0H9m11 11v-5h-.581m0 0a8.003 8.003 0 01-15.357-2m15.357 2H15" />
                        </svg>
                    </div>
                    <div>
                        <h4 class="text-sm font-bold text-blue-950">
                            Deployment Sedang Diproses ({{ stats.running > 0 ? stats.running + ' laptop sedang dieksekusi, ' : '' }}{{ Math.max(0, stats.pending - (stats.running || 0)) }} antrean menunggu)...
                        </h4>
                        <p class="text-xs text-blue-700">
                            Halaman ini otomatis diperbarui setiap 2,5 detik secara live hingga seluruh laptop selesai diproses.
                        </p>
                    </div>
                </div>
                <span class="animate-pulse rounded-full bg-blue-200/80 px-3 py-1 text-xs font-extrabold uppercase text-blue-800">
                    Running
                </span>
            </div>

            <!-- Progress Overview Panel -->
            <div class="space-y-4 rounded-2xl border border-slate-200/80 bg-white p-6 shadow-xs">
                <div class="flex items-center justify-between text-xs font-semibold text-slate-700">
                    <span>Overall Execution Progress: <strong>{{ deployment.success_rate }}% Succeeded</strong></span>
                    <span>{{ stats.succeeded }} dari {{ stats.total }} Perangkat Selesai</span>
                </div>

                <div class="flex h-3 w-full overflow-hidden rounded-full bg-slate-100">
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
                            'p-3 rounded-xl border text-center transition cursor-pointer',
                            !filters?.status 
                                ? 'border-blue-500 bg-blue-50/50' 
                                : 'border-slate-200 bg-slate-50/50 hover:bg-slate-50'
                        ]"
                    >
                        <span class="block text-[10px] font-bold uppercase text-slate-400">Total Target</span>
                        <span class="mt-1 block text-xl font-extrabold text-slate-900">{{ stats.total }}</span>
                    </button>

                    <button
                        @click="filterByStatus('succeeded')"
                        type="button"
                        :class="[
                            'p-3 rounded-xl border text-center transition cursor-pointer',
                            filters?.status === 'succeeded' 
                                ? 'border-emerald-500 bg-emerald-100/50' 
                                : 'border-emerald-200 bg-emerald-50/40 hover:bg-emerald-50'
                        ]"
                    >
                        <span class="block text-[10px] font-bold uppercase text-emerald-600">Berhasil</span>
                        <span class="mt-1 block text-xl font-extrabold text-emerald-700">{{ stats.succeeded }}</span>
                    </button>

                    <button
                        @click="filterByStatus('failed')"
                        type="button"
                        :class="[
                            'p-3 rounded-xl border text-center transition cursor-pointer',
                            filters?.status === 'failed' 
                                ? 'border-rose-500 bg-rose-100/50' 
                                : 'border-rose-200 bg-rose-50/40 hover:bg-rose-50'
                        ]"
                    >
                        <span class="block text-[10px] font-bold uppercase text-rose-600">Gagal Eksekusi</span>
                        <span class="mt-1 block text-xl font-extrabold text-rose-700">{{ stats.failed }}</span>
                    </button>

                    <button
                        @click="filterByStatus('offline')"
                        type="button"
                        :class="[
                            'p-3 rounded-xl border text-center transition cursor-pointer',
                            filters?.status === 'offline' 
                                ? 'border-slate-500 bg-slate-200' 
                                : 'border-slate-300 bg-slate-100 hover:bg-slate-200/60'
                        ]"
                    >
                        <span class="block text-[10px] font-bold uppercase text-slate-600">Perangkat Offline</span>
                        <span class="mt-1 block text-xl font-extrabold text-slate-800">{{ stats.offline }}</span>
                    </button>

                    <button
                        @click="filterByStatus('pending')"
                        type="button"
                        :class="[
                            'p-3 rounded-xl border text-center transition cursor-pointer',
                            filters?.status === 'pending' 
                                ? 'border-blue-500 bg-blue-100/50' 
                                : 'border-blue-200 bg-blue-50/40 hover:bg-blue-50'
                        ]"
                    >
                        <span class="block text-[10px] font-bold uppercase text-blue-600">Antrean / Proses</span>
                        <span class="mt-1 block text-xl font-extrabold text-blue-700">{{ stats.pending }}</span>
                    </button>
                </div>
            </div>

            <!-- Target Devices Table -->
            <div class="overflow-hidden rounded-2xl border border-slate-200/80 bg-white shadow-xs">
                <div class="flex flex-col gap-3 border-b border-slate-100 p-4 sm:flex-row sm:items-center sm:justify-between">
                    <div class="flex flex-wrap items-center gap-2">
                        <h3 class="text-sm font-bold text-slate-900">
                            Status Rinci Perangkat Target
                        </h3>
                        <span
                            v-if="filters?.status"
                            class="inline-flex items-center gap-1 rounded-md bg-blue-50 px-2 py-0.5 text-[11px] font-medium text-blue-700"
                        >
                            Filter: {{ filters.status }}
                            <button @click="filterByStatus('')" class="cursor-pointer hover:text-blue-900">&times;</button>
                        </span>
                        <a
                            v-if="filters?.status"
                            :href="'/reports/export-deployment/' + deployment.id + '?status=' + filters.status"
                            class="inline-flex items-center gap-1 rounded-md bg-slate-100 px-2 py-0.5 text-[11px] font-medium text-slate-700 transition hover:bg-slate-200"
                            :title="'Tarik CSV khusus perangkat berstatus ' + filters.status"
                        >
                            <svg class="h-3 w-3 text-slate-500" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                                <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M4 16v1a3 3 0 003 3h10a3 3 0 003-3v-1m-4-4l-4 4m0 0l-4-4m4 4V4" />
                            </svg>
                            <span>Tarik Data {{ filters.status }} (CSV)</span>
                        </a>
                    </div>

                    <form @submit.prevent="handleSearch" class="flex items-center gap-2">
                        <div class="relative">
                            <input
                                v-model="searchQuery"
                                type="text"
                                placeholder="Cari hostname / IP..."
                                class="rounded-xl border border-slate-300 bg-slate-50 px-3 py-1.5 text-xs text-slate-900 focus:border-blue-500 focus:bg-white focus:outline-hidden"
                            />
                        </div>
                        <button
                            type="submit"
                            class="cursor-pointer rounded-xl bg-[#2196F3] px-3 py-1.5 text-xs font-semibold text-white transition hover:bg-[#1e88e5]"
                        >
                            Cari
                        </button>
                    </form>
                </div>

                <div class="overflow-x-auto">
                    <table class="w-full border-collapse text-left text-xs">
                        <thead>
                            <tr class="border-b border-slate-200 bg-slate-50/80 text-[11px] font-bold uppercase tracking-wider text-slate-500">
                                <th class="py-3 px-6">Laptop / Hostname</th>
                                <th class="py-3 px-6">IP Address</th>
                                <th class="py-3 px-6">Status Eksekusi</th>
                                <th class="py-3 px-6">Percobaan</th>
                                <th class="py-3 px-6">Waktu Mulai</th>
                                <th class="py-3 px-6">Waktu Selesai</th>
                                <th class="py-3 px-6">Pesan / Hasil Error</th>
                                <th class="py-3 px-6 text-right">Aksi</th>
                            </tr>
                        </thead>
                        <tbody class="divide-y divide-slate-100">
                            <tr
                                v-for="item in items.data"
                                :key="item.id"
                                class="transition hover:bg-slate-50/60"
                            >
                                <td class="py-3 px-6">
                                    <Link
                                        :href="'/devices/' + item.device_id"
                                        class="font-bold text-slate-900 hover:text-blue-600"
                                    >
                                        {{ item.device?.hostname || ('Device #' + item.device_id) }}
                                    </Link>
                                    <div class="font-mono text-[10px] text-slate-400">
                                        {{ item.device?.mesh_device_id || '—' }}
                                    </div>
                                </td>

                                <td class="py-3 px-6 font-mono text-slate-700">
                                    {{ item.device?.ip_address || '—' }}
                                </td>

                                <td class="py-3 px-6">
                                    <span
                                        :class="[
                                            'inline-flex items-center gap-1.5 px-2.5 py-0.5 rounded-full text-[11px] font-bold uppercase',
                                            item.status === 'succeeded' ? 'bg-emerald-100 text-emerald-800' :
                                            item.status === 'failed' ? 'bg-rose-100 text-rose-800' :
                                            item.status === 'offline' ? 'bg-slate-100 text-slate-600' :
                                            item.status === 'cancelled' ? 'bg-slate-200 text-slate-700' :
                                            item.status === 'running' ? 'bg-blue-100 text-blue-800 animate-pulse' :
                                            'bg-blue-50 text-blue-700'
                                        ]"
                                    >
                                        <svg v-if="item.status === 'running'" class="h-3 w-3 animate-spin text-blue-600 shrink-0" fill="none" viewBox="0 0 24 24">
                                            <circle class="opacity-25" cx="12" cy="12" r="10" stroke="currentColor" stroke-width="4"></circle>
                                            <path class="opacity-75" fill="currentColor" d="M4 12a8 8 0 018-8V0C5.373 0 0 5.373 0 12h4zm2 5.291A7.962 7.962 0 014 12H0c0 3.042 1.135 5.824 3 7.938l3-2.647z"></path>
                                        </svg>
                                        {{ item.status === 'running' ? 'Diproses...' : item.status }}
                                    </span>
                                </td>

                                <td class="py-3 px-6 font-mono text-slate-800">
                                    {{ item.attempt_count }}x
                                </td>

                                <td class="py-3 px-6 text-[11px] text-slate-500">
                                    {{ formatTime(item.started_at) }}
                                </td>

                                <td class="py-3 px-6 text-[11px] text-slate-500">
                                    {{ formatTime(item.finished_at) }}
                                </td>

                                <td class="py-3 px-6">
                                    <span
                                        v-if="item.last_error_message"
                                        class="block max-w-xs truncate text-[11px] font-medium text-rose-600"
                                        :title="item.last_error_message"
                                    >
                                        {{ item.last_error_message }}
                                    </span>
                                    <span
                                        v-else-if="item.status === 'succeeded'"
                                        class="inline-flex items-center gap-1 text-[11px] font-medium text-emerald-600"
                                    >
                                        <span>✓</span> Sukses terverifikasi.
                                    </span>
                                    <span
                                        v-else-if="item.status === 'running'"
                                        class="inline-flex items-center gap-1.5 text-[11px] font-semibold text-blue-600"
                                    >
                                        <span class="inline-block h-1.5 w-1.5 rounded-full bg-blue-600 animate-ping"></span>
                                        Sedang mengeksekusi script via MeshCentral...
                                    </span>
                                    <span
                                        v-else
                                        class="text-[11px] text-slate-400"
                                    >
                                        Menunggu antrean worker...
                                    </span>
                                </td>

                                <td class="py-3 px-6 text-right whitespace-nowrap">
                                    <button
                                        v-if="['failed', 'offline', 'cancelled'].includes(item.status)"
                                        @click="retrySingleItem(item.id)"
                                        type="button"
                                        class="cursor-pointer inline-flex items-center gap-1.5 rounded-lg border border-amber-300 bg-amber-50 px-2.5 py-1 text-[11px] font-semibold text-amber-800 shadow-2xs transition hover:bg-amber-100 hover:border-amber-400"
                                        title="Coba ulang proses khusus untuk laptop ini"
                                    >
                                        <svg class="h-3.5 w-3.5 text-amber-600" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                                            <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M4 4v5h.582m15.356 2A8.001 8.001 0 004.582 9m0 0H9m11 11v-5h-.581m0 0a8.003 8.003 0 01-15.357-2m15.357 2H15" />
                                        </svg>
                                        <span>Coba Ulang</span>
                                    </button>
                                    <span v-else class="text-[11px] text-slate-400">—</span>
                                </td>
                            </tr>

                            <tr v-if="!items.data || items.data.length === 0">
                                <td colspan="8" class="py-12 text-center text-slate-400">
                                    Tidak ada data perangkat pada kriteria pencarian / filter ini.
                                </td>
                            </tr>
                        </tbody>
                    </table>
                </div>

                <!-- Pagination -->
                <div v-if="items.links && items.links.length > 3" class="border-t border-slate-100 p-4">
                    <Pagination :links="items.links" />
                </div>
            </div>
        </div>
    </AuthenticatedLayout>
</template>
