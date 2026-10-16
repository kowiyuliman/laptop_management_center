<script setup>
import { ref } from 'vue'
import { Head, router } from '@inertiajs/vue3'
import AuthenticatedLayout from '@/Layouts/AuthenticatedLayout.vue'
import Pagination from '@/Components/Pagination.vue'

const props = defineProps({
    logs: Object,
    filters: Object,
})

const actionQuery = ref(props.filters?.action || '')

function formatDateTime(dateStr) {
    if (!dateStr) return '—'
    const d = new Date(dateStr)
    return d.toLocaleDateString('id-ID', {
        day: '2-digit',
        month: 'short',
        year: 'numeric',
        hour: '2-digit',
        minute: '2-digit',
        second: '2-digit',
    })
}

function handleFilter() {
    router.get(
        '/reports',
        {
            action: actionQuery.value || undefined,
        },
        {
            preserveState: true,
            preserveScroll: true,
        }
    )
}

function setQuickFilter(tag) {
    actionQuery.value = tag
    handleFilter()
}
</script>

<template>
    <Head title="Audit & Laporan" />

    <AuthenticatedLayout>
        <div class="space-y-6">
            <!-- Header & Export Actions -->
            <div class="flex flex-col gap-4 md:flex-row md:items-center md:justify-between">
                <div>
                    <h1 class="text-xl font-bold tracking-tight text-slate-900 dark:text-white">
                        Audit & Laporan
                    </h1>
                    <p class="text-xs text-slate-500 dark:text-slate-400">
                        Jejak kepatuhan dan audit trail seluruh perubahan konfigurasi pada 500 laptop
                    </p>
                </div>
                <div class="flex flex-wrap items-center gap-2.5">
                    <a
                        href="/reports/export-devices"
                        class="inline-flex items-center gap-1.5 rounded-xl border border-slate-300 bg-white px-3.5 py-2 text-xs font-semibold text-slate-700 shadow-xs transition hover:bg-slate-50 dark:border-slate-700 dark:bg-slate-800 dark:text-slate-200 dark:hover:bg-slate-700"
                    >
                        <svg class="h-4 w-4 text-slate-500 dark:text-slate-400" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                            <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M12 10v6m0 0l-3-3m3 3l3-3m2 8H7a2 2 0 01-2-2V5a2 2 0 012-2h5.586a1 1 0 01.707.293l5.414 5.414a1 1 0 01.293.707V19a2 2 0 01-2 2z" />
                        </svg>
                        <span>Export Perangkat (CSV)</span>
                    </a>

                    <a
                        href="/reports/export-audit"
                        class="inline-flex items-center gap-1.5 rounded-xl bg-slate-900 px-3.5 py-2 text-xs font-semibold text-white shadow-xs transition hover:bg-slate-800 dark:bg-slate-700 dark:hover:bg-slate-600"
                    >
                        <svg class="h-4 w-4 text-slate-300" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                            <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M4 16v1a3 3 0 003 3h10a3 3 0 003-3v-1m-4-4l-4 4m0 0l-4-4m4 4V4" />
                        </svg>
                        <span>Export Audit Trail (CSV)</span>
                    </a>
                </div>
            </div>

            <!-- Search & Quick Filters -->
            <div class="space-y-3 rounded-2xl border border-slate-200/80 bg-white p-4 shadow-xs dark:border-slate-800 dark:bg-slate-900">
                <form @submit.prevent="handleFilter" class="flex items-center gap-3">
                    <div class="relative flex-1">
                        <input
                            v-model="actionQuery"
                            type="text"
                            placeholder="Cari berdasarkan aksi audit (misal: deployment, wallpaper, inventory, password, screen_lock)..."
                            class="w-full rounded-xl border border-slate-300 bg-slate-50 px-4 py-2 text-xs text-slate-900 focus:border-blue-500 focus:bg-white focus:outline-hidden dark:border-slate-700 dark:bg-slate-800 dark:text-white dark:focus:border-blue-400"
                        />
                    </div>
                    <button
                        type="submit"
                        class="rounded-xl bg-blue-600 px-4 py-2 text-xs font-semibold text-white transition hover:bg-blue-500"
                    >
                        Filter Audit
                    </button>
                </form>

                <!-- Quick tags -->
                <div class="flex flex-wrap items-center gap-1.5 pt-1 text-[11px]">
                    <span class="text-slate-400 dark:text-slate-500">Filter Cepat:</span>
                    <button
                        @click="setQuickFilter('')"
                        type="button"
                        :class="[
                            'px-2.5 py-0.5 rounded-lg font-medium transition',
                            !actionQuery ? 'bg-blue-600 text-white' : 'bg-slate-100 text-slate-600 hover:bg-slate-200 dark:bg-slate-800 dark:text-slate-400 dark:hover:bg-slate-700'
                        ]"
                    >
                        Semua
                    </button>
                    <button
                        @click="setQuickFilter('deployment')"
                        type="button"
                        :class="[
                            'px-2.5 py-0.5 rounded-lg font-medium transition',
                            actionQuery === 'deployment' ? 'bg-blue-600 text-white' : 'bg-slate-100 text-slate-600 hover:bg-slate-200 dark:bg-slate-800 dark:text-slate-400 dark:hover:bg-slate-700'
                        ]"
                    >
                        deployment
                    </button>
                    <button
                        @click="setQuickFilter('wallpaper')"
                        type="button"
                        :class="[
                            'px-2.5 py-0.5 rounded-lg font-medium transition',
                            actionQuery === 'wallpaper' ? 'bg-blue-600 text-white' : 'bg-slate-100 text-slate-600 hover:bg-slate-200 dark:bg-slate-800 dark:text-slate-400 dark:hover:bg-slate-700'
                        ]"
                    >
                        wallpaper
                    </button>
                    <button
                        @click="setQuickFilter('power_profile')"
                        type="button"
                        :class="[
                            'px-2.5 py-0.5 rounded-lg font-medium transition',
                            actionQuery === 'power_profile' ? 'bg-blue-600 text-white' : 'bg-slate-100 text-slate-600 hover:bg-slate-200 dark:bg-slate-800 dark:text-slate-400 dark:hover:bg-slate-700'
                        ]"
                    >
                        power_profile
                    </button>
                    <button
                        @click="setQuickFilter('password')"
                        type="button"
                        :class="[
                            'px-2.5 py-0.5 rounded-lg font-medium transition',
                            actionQuery === 'password' ? 'bg-blue-600 text-white' : 'bg-slate-100 text-slate-600 hover:bg-slate-200 dark:bg-slate-800 dark:text-slate-400 dark:hover:bg-slate-700'
                        ]"
                    >
                        password
                    </button>
                    <button
                        @click="setQuickFilter('screen_lock')"
                        type="button"
                        :class="[
                            'px-2.5 py-0.5 rounded-lg font-medium transition',
                            actionQuery === 'screen_lock' ? 'bg-blue-600 text-white' : 'bg-slate-100 text-slate-600 hover:bg-slate-200 dark:bg-slate-800 dark:text-slate-400 dark:hover:bg-slate-700'
                        ]"
                    >
                        screen_lock
                    </button>
                </div>
            </div>

            <!-- Audit Table Card -->
            <div class="overflow-hidden rounded-2xl border border-slate-200/80 bg-white shadow-xs dark:border-slate-800 dark:bg-slate-900">
                <div class="overflow-x-auto">
                    <table class="w-full border-collapse text-left text-xs">
                        <thead>
                            <tr class="border-b border-slate-200 bg-slate-50/80 text-[11px] font-bold uppercase tracking-wider text-slate-500 dark:border-slate-800 dark:bg-slate-800/50 dark:text-slate-400">
                                <th class="py-3 px-6">ID</th>
                                <th class="py-3 px-6">Aktor / Admin</th>
                                <th class="py-3 px-6">Aksi (Action)</th>
                                <th class="py-3 px-6">Entitas Target</th>
                                <th class="py-3 px-6">Metadata Perubahan</th>
                                <th class="py-3 px-6">IP Address</th>
                                <th class="py-3 px-6 text-right">Waktu Eksekusi</th>
                            </tr>
                        </thead>
                        <tbody class="divide-y divide-slate-100 dark:divide-slate-800">
                            <tr
                                v-for="log in logs.data"
                                :key="log.id"
                                class="transition hover:bg-slate-50/60 dark:hover:bg-slate-800/40"
                            >
                                <td class="py-3.5 px-6 font-mono text-[11px] text-slate-400 dark:text-slate-500">
                                    #{{ log.id }}
                                </td>

                                <td class="py-3.5 px-6">
                                    <div class="font-bold text-slate-900 dark:text-white">
                                        {{ log.user?.name || 'System Process' }}
                                    </div>
                                    <div class="text-[10px] text-slate-400 dark:text-slate-500">
                                        {{ log.user?.email || '—' }}
                                    </div>
                                </td>

                                <td class="py-3.5 px-6">
                                    <span class="rounded border border-slate-200 bg-slate-100 px-2 py-0.5 font-mono text-[11px] font-bold uppercase text-slate-800 dark:border-slate-700 dark:bg-slate-800 dark:text-slate-200">
                                        {{ log.action }}
                                    </span>
                                </td>

                                <td class="py-3.5 px-6 text-slate-700 dark:text-slate-300">
                                    <span>{{ log.entity_type }}</span>
                                    <span v-if="log.entity_id" class="ml-1 font-mono text-slate-400 dark:text-slate-500">
                                        #{{ log.entity_id }}
                                    </span>
                                </td>

                                <td class="py-3.5 px-6">
                                    <pre
                                        v-if="log.metadata && Object.keys(log.metadata).length > 0"
                                        class="max-w-sm overflow-x-auto rounded-lg border border-slate-200 bg-slate-50 p-2 font-mono text-[10px] text-slate-600 dark:border-slate-800 dark:bg-slate-950 dark:text-slate-400"
                                    >{{ JSON.stringify(log.metadata, null, 2) }}</pre>
                                    <span v-else class="italic text-slate-400 dark:text-slate-500">
                                        Tidak ada metadata
                                    </span>
                                </td>

                                <td class="py-3.5 px-6 font-mono text-[11px] text-slate-500 dark:text-slate-400">
                                    {{ log.ip_address || '127.0.0.1' }}
                                </td>

                                <td class="py-3.5 px-6 text-right text-[11px] text-slate-400 dark:text-slate-500">
                                    {{ formatDateTime(log.created_at) }}
                                </td>
                            </tr>

                            <tr v-if="!logs.data || logs.data.length === 0">
                                <td colspan="7" class="py-12 text-center text-slate-400 dark:text-slate-500">
                                    Belum ada log aktivitas yang tercatat sesuai kriteria.
                                </td>
                            </tr>
                        </tbody>
                    </table>
                </div>

                <!-- Pagination -->
                <div v-if="logs.links && logs.links.length > 3" class="border-t border-slate-100 p-4 dark:border-slate-800">
                    <Pagination :links="logs.links" />
                </div>
            </div>
        </div>
    </AuthenticatedLayout>
</template>

