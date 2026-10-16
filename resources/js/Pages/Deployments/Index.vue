<script setup>
import { Head, Link, router } from '@inertiajs/vue3'
import AuthenticatedLayout from '@/Layouts/AuthenticatedLayout.vue'
import Pagination from '@/Components/Pagination.vue'

defineProps({
    deployments: Object,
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

function cancelDeployment(id) {
    if (confirm('Batalkan deployment #' + id + '? Perangkat yang belum selesai tidak akan diproses.')) {
        router.post('/deployments/' + id + '/cancel')
    }
}
</script>

<template>
    <Head title="Deployment Center" />

    <AuthenticatedLayout>
        <div class="space-y-6">
            <!-- Header & Action Buttons -->
            <div class="flex flex-col gap-4 md:flex-row md:items-center md:justify-between">
                <div>
                    <h1 class="text-xl font-bold tracking-tight text-slate-900 dark:text-white">
                        Deployment Center
                    </h1>
                    <p class="text-xs text-slate-500 dark:text-slate-400">
                        Pantau dan kendalikan pekerjaan konfigurasi massal pada target 500 laptop
                    </p>
                </div>
                <div class="flex flex-wrap items-center gap-2.5">
                    <Link
                        href="/wallpapers"
                        class="inline-flex items-center gap-1.5 rounded-xl bg-purple-600 px-3.5 py-2 text-xs font-semibold text-white shadow-xs transition hover:bg-purple-500"
                    >
                        <svg class="h-3.5 w-3.5" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                            <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M12 4v16m8-8H4" />
                        </svg>
                        <span>Deploy Wallpaper</span>
                    </Link>

                    <Link
                        href="/power-profiles"
                        class="inline-flex items-center gap-1.5 rounded-xl bg-blue-600 px-3.5 py-2 text-xs font-semibold text-white shadow-xs transition hover:bg-blue-500"
                    >
                        <svg class="h-3.5 w-3.5" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                            <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M12 4v16m8-8H4" />
                        </svg>
                        <span>Deploy Power Profile</span>
                    </Link>

                    <Link
                        href="/screen-locks"
                        class="inline-flex items-center gap-1.5 rounded-xl bg-slate-800 px-3.5 py-2 text-xs font-semibold text-white shadow-xs transition hover:bg-slate-700"
                    >
                        <svg class="h-3.5 w-3.5" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                            <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M12 15v2m-6 4h12a2 2 0 002-2v-6a2 2 0 00-2-2H6a2 2 0 00-2 2v6a2 2 0 002 2zm10-10V7a4 4 0 00-8 0v4h8z" />
                        </svg>
                        <span>Kunci Layar</span>
                    </Link>
                </div>
            </div>

            <!-- Deployments Table Card -->
            <div class="overflow-hidden rounded-2xl border border-slate-200/80 bg-white shadow-xs dark:border-slate-800 dark:bg-slate-900">
                <div class="overflow-x-auto">
                    <table class="w-full border-collapse text-left text-xs">
                        <thead>
                            <tr class="border-b border-slate-200 bg-slate-50/80 text-[11px] font-bold uppercase tracking-wider text-slate-500 dark:border-slate-800 dark:bg-slate-800/50 dark:text-slate-400">
                                <th class="py-3 px-6">ID & Judul Tugas</th>
                                <th class="py-3 px-6">Tipe</th>
                                <th class="py-3 px-6">Status Job</th>
                                <th class="py-3 px-6">Progress Keberhasilan</th>
                                <th class="py-3 px-6">Target Laptop</th>
                                <th class="py-3 px-6">Dibuat Oleh</th>
                                <th class="py-3 px-6">Waktu Dibuat</th>
                                <th class="py-3 px-6 text-right">Aksi</th>
                            </tr>
                        </thead>
                        <tbody class="divide-y divide-slate-100 dark:divide-slate-800">
                            <tr
                                v-for="dep in deployments.data"
                                :key="dep.id"
                                class="transition hover:bg-slate-50/60 dark:hover:bg-slate-800/40"
                            >
                                <td class="py-3.5 px-6 font-semibold text-slate-900 dark:text-white">
                                    <Link
                                        :href="'/deployments/' + dep.id"
                                        class="hover:text-blue-600 dark:hover:text-blue-400"
                                    >
                                        {{ dep.title || ('Deployment #' + dep.id) }}
                                    </Link>
                                </td>

                                <td class="py-3.5 px-6">
                                    <span
                                        :class="[
                                            'px-2 py-0.5 rounded text-[10px] font-bold uppercase',
                                            dep.type === 'wallpaper' ? 'bg-purple-100 text-purple-700 dark:bg-purple-900/40 dark:text-purple-300' :
                                            dep.type === 'password' ? 'bg-indigo-100 text-indigo-700 dark:bg-indigo-900/40 dark:text-indigo-300' :
                                            dep.type === 'screen_lock' ? 'bg-slate-100 text-slate-700 dark:bg-slate-800 dark:text-slate-300' :
                                            'bg-amber-100 text-amber-700 dark:bg-amber-900/40 dark:text-amber-300'
                                        ]"
                                    >
                                        {{ dep.type ? dep.type.replace('_', ' ') : '—' }}
                                    </span>
                                </td>

                                <td class="py-3.5 px-6">
                                    <span
                                        :class="[
                                            'px-2.5 py-0.5 rounded-full text-[11px] font-bold uppercase',
                                            dep.status === 'succeeded' ? 'bg-emerald-100 text-emerald-800 dark:bg-emerald-900/40 dark:text-emerald-300' :
                                            dep.status === 'failed' ? 'bg-rose-100 text-rose-800 dark:bg-rose-900/40 dark:text-rose-300' :
                                            dep.status === 'partial' ? 'bg-amber-100 text-amber-800 dark:bg-amber-900/40 dark:text-amber-300' :
                                            dep.status === 'cancelled' ? 'bg-slate-200 text-slate-700 dark:bg-slate-800 dark:text-slate-400' :
                                            dep.status === 'running' ? 'bg-blue-100 text-blue-800 animate-pulse dark:bg-blue-900/40 dark:text-blue-300' :
                                            'bg-blue-50 text-blue-700 dark:bg-blue-950/40 dark:text-blue-400'
                                        ]"
                                    >
                                        {{ dep.status }}
                                    </span>
                                </td>

                                <td class="py-3.5 px-6">
                                    <div class="w-36 space-y-1">
                                        <div class="flex justify-between text-[11px] font-medium text-slate-500 dark:text-slate-400">
                                            <span>{{ dep.succeeded_count }}/{{ dep.target_count }}</span>
                                            <span>{{ dep.success_rate }}%</span>
                                        </div>
                                        <div class="h-1.5 w-full overflow-hidden rounded-full bg-slate-200 dark:bg-slate-700">
                                            <div
                                                class="h-full rounded-full bg-blue-600 transition-all"
                                                :style="{ width: dep.success_rate + '%' }"
                                            ></div>
                                        </div>
                                    </div>
                                </td>

                                <td class="py-3.5 px-6 text-slate-600 dark:text-slate-400">
                                    {{ dep.target_count }} perangkat ({{ dep.target_type }})
                                </td>

                                <td class="py-3.5 px-6 text-slate-600 dark:text-slate-400">
                                    {{ dep.creator?.name || 'Admin' }}
                                </td>

                                <td class="py-3.5 px-6 text-slate-400 dark:text-slate-500">
                                    {{ formatDateTime(dep.created_at) }}
                                </td>

                                <td class="py-3.5 px-6 text-right whitespace-nowrap">
                                    <button
                                        v-if="['queued', 'running'].includes(dep.status)"
                                        @click="cancelDeployment(dep.id)"
                                        type="button"
                                        class="mr-1.5 rounded-lg border border-rose-200 bg-rose-50 px-2.5 py-1.5 text-xs font-semibold text-rose-700 transition hover:bg-rose-100 dark:border-rose-900/50 dark:bg-rose-950/50 dark:text-rose-300"
                                    >
                                        Cancel
                                    </button>
                                    <Link
                                        :href="'/deployments/' + dep.id"
                                        class="inline-block rounded-lg bg-slate-100 px-3 py-1.5 text-xs font-semibold text-slate-700 transition hover:bg-blue-600 hover:text-white dark:bg-slate-800 dark:text-slate-300 dark:hover:bg-blue-600 dark:hover:text-white"
                                    >
                                        Monitor &rarr;
                                    </Link>
                                </td>
                            </tr>

                            <tr v-if="!deployments.data || deployments.data.length === 0">
                                <td colspan="8" class="py-12 text-center text-slate-400 dark:text-slate-500">
                                    Belum ada pekerjaan deployment yang tercatat.
                                </td>
                            </tr>
                        </tbody>
                    </table>
                </div>

                <!-- Pagination -->
                <div v-if="deployments.links && deployments.links.length > 3" class="border-t border-slate-100 p-4 dark:border-slate-800">
                    <Pagination :links="deployments.links" />
                </div>
            </div>
        </div>
    </AuthenticatedLayout>
</template>

