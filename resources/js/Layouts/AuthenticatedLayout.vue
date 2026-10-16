<script setup>
import { ref, computed } from 'vue';
import { Link, usePage, router } from '@inertiajs/vue3';

const props = defineProps({
    title: {
        type: String,
        default: 'Dashboard'
    }
});

const page = usePage();
const sidebarOpen = ref(false);
const user = computed(() => page.props.auth?.user || { name: 'Administrator', role: 'super_admin' });
const flash = computed(() => page.props.flash || {});

const isCurrent = (path) => {
    const url = page.url;
    if (path === '/dashboard') {
        return url === '/' || url === '/dashboard';
    }
    return url.startsWith(path);
};

const triggerSync = () => {
    router.post('/dashboard/sync');
};

const logout = () => {
    router.post('/logout');
};
</script>

<template>
    <div class="flex h-screen overflow-hidden bg-slate-50 font-sans text-slate-800 antialiased">
        <!-- Sidebar Backdrop for Mobile -->
        <div 
            v-if="sidebarOpen" 
            @click="sidebarOpen = false" 
            class="fixed inset-0 z-40 bg-slate-900/60 backdrop-blur-xs lg:hidden"
        ></div>

        <!-- Sidebar (TailAdmin Styled) -->
        <aside 
            :class="[
                'fixed inset-y-0 left-0 z-50 flex w-64 flex-col bg-slate-900 border-r border-slate-800 transition-transform duration-300 ease-in-out lg:static lg:translate-x-0 shrink-0 select-none',
                sidebarOpen ? 'translate-x-0' : '-translate-x-full'
            ]"
        >
            <!-- Brand Header -->
            <div class="flex h-16 items-center gap-3 border-b border-slate-800/80 bg-slate-950/60 px-6">
                <div class="flex h-9 w-9 items-center justify-center rounded-xl bg-blue-600 text-white font-bold shadow-md shadow-blue-500/20">
                    <svg class="h-5 w-5" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M9.75 17L9 20l-1 1h8l-1-1-.75-3M3 13h18M5 17h14a2 2 0 002-2V5a2 2 0 00-2-2H5a2 2 0 00-2 2v10a2 2 0 002 2z" />
                    </svg>
                </div>
                <div class="min-w-0 flex-1">
                    <h1 class="text-sm font-semibold tracking-wide text-white leading-tight">Laptop Mgmt</h1>
                    <p class="text-[11px] font-medium text-slate-400">Management Center</p>
                </div>
                <button 
                    @click="sidebarOpen = false" 
                    class="rounded-lg p-1 text-slate-400 hover:bg-slate-800 hover:text-white lg:hidden"
                >
                    <svg class="h-5 w-5" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M6 18L18 6M6 6l12 12" />
                    </svg>
                </button>
            </div>

            <!-- Navigation Links -->
            <nav class="flex-1 space-y-1.5 overflow-y-auto px-3 py-4 text-xs">
                <!-- Group: Overview -->
                <div class="px-3 pt-1 pb-1 text-[10px] font-bold uppercase tracking-wider text-slate-400">
                    Ringkasan
                </div>

                <Link 
                    href="/dashboard" 
                    :class="[
                        'flex items-center gap-3 rounded-xl px-3 py-2.5 font-medium transition',
                        isCurrent('/dashboard') 
                            ? 'bg-blue-600 text-white shadow-sm shadow-blue-600/30 font-semibold' 
                            : 'text-slate-300 hover:bg-slate-800 hover:text-white'
                    ]"
                >
                    <svg class="h-4.5 w-4.5 shrink-0" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M4 6a2 2 0 012-2h2a2 2 0 012 2v2a2 2 0 01-2 2H6a2 2 0 01-2-2V6zM14 6a2 2 0 012-2h2a2 2 0 012 2v2a2 2 0 01-2 2h-2a2 2 0 01-2-2V6zM4 16a2 2 0 012-2h2a2 2 0 012 2v2a2 2 0 01-2 2H6a2 2 0 01-2-2v-2zM14 16a2 2 0 012-2h2a2 2 0 012 2v2a2 2 0 01-2 2h-2a2 2 0 01-2-2v-2z" />
                    </svg>
                    <span>Dashboard Overview</span>
                </Link>

                <Link 
                    href="/devices" 
                    :class="[
                        'flex items-center gap-3 rounded-xl px-3 py-2.5 font-medium transition',
                        isCurrent('/devices') 
                            ? 'bg-blue-600 text-white shadow-sm shadow-blue-600/30 font-semibold' 
                            : 'text-slate-300 hover:bg-slate-800 hover:text-white'
                    ]"
                >
                    <svg class="h-4.5 w-4.5 shrink-0" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M9.75 17L9 20l-1 1h8l-1-1-.75-3M3 13h18M5 17h14a2 2 0 002-2V5a2 2 0 00-2-2H5a2 2 0 00-2 2v10a2 2 0 002 2z" />
                    </svg>
                    <span>Device Inventory</span>
                </Link>

                <!-- Group: Kebijakan & Personalisasi -->
                <div class="px-3 pt-4 pb-1 text-[10px] font-bold uppercase tracking-wider text-slate-400">
                    Konfigurasi Laptop
                </div>

                <Link 
                    href="/wallpapers" 
                    :class="[
                        'flex items-center gap-3 rounded-xl px-3 py-2.5 font-medium transition',
                        isCurrent('/wallpapers') 
                            ? 'bg-blue-600 text-white shadow-sm shadow-blue-600/30 font-semibold' 
                            : 'text-slate-300 hover:bg-slate-800 hover:text-white'
                    ]"
                >
                    <svg class="h-4.5 w-4.5 shrink-0" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M4 16l4.586-4.586a2 2 0 012.828 0L16 16m-2-2l1.586-1.586a2 2 0 012.828 0L20 14m-6-6h.01M6 20h12a2 2 0 002-2V6a2 2 0 00-2-2H6a2 2 0 00-2 2v12a2 2 0 002 2z" />
                    </svg>
                    <span>Wallpaper & Lock Screen</span>
                </Link>

                <Link 
                    href="/power-profiles" 
                    :class="[
                        'flex items-center gap-3 rounded-xl px-3 py-2.5 font-medium transition',
                        isCurrent('/power-profiles') 
                            ? 'bg-blue-600 text-white shadow-sm shadow-blue-600/30 font-semibold' 
                            : 'text-slate-300 hover:bg-slate-800 hover:text-white'
                    ]"
                >
                    <svg class="h-4.5 w-4.5 shrink-0" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M13 10V3L4 14h7v7l9-11h-7z" />
                    </svg>
                    <span>Power & Sleep Center</span>
                </Link>

                <Link 
                    href="/screen-locks" 
                    :class="[
                        'flex items-center gap-3 rounded-xl px-3 py-2.5 font-medium transition',
                        isCurrent('/screen-locks') 
                            ? 'bg-blue-600 text-white shadow-sm shadow-blue-600/30 font-semibold' 
                            : 'text-slate-300 hover:bg-slate-800 hover:text-white'
                    ]"
                >
                    <svg class="h-4.5 w-4.5 shrink-0" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M12 15v2m-6 4h12a2 2 0 002-2v-6a2 2 0 00-2-2H6a2 2 0 00-2 2v6a2 2 0 002 2zm10-10V7a4 4 0 00-8 0v4h8z" />
                    </svg>
                    <span>Screen Lock Policy</span>
                </Link>

                <Link 
                    href="/passwords" 
                    :class="[
                        'flex items-center gap-3 rounded-xl px-3 py-2.5 font-medium transition',
                        isCurrent('/passwords') 
                            ? 'bg-blue-600 text-white shadow-sm shadow-blue-600/30 font-semibold' 
                            : 'text-slate-300 hover:bg-slate-800 hover:text-white'
                    ]"
                >
                    <svg class="h-4.5 w-4.5 shrink-0" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M15 7a2 2 0 012 2m4 0a6 6 0 01-7.743 5.743L11 17H9v2H7v2H4a1 1 0 01-1-1v-2.586a1 1 0 01.293-.707l5.964-5.964A6 6 0 1121 9z" />
                    </svg>
                    <span>Password Management</span>
                </Link>

                <!-- Group: Operasional -->
                <div class="px-3 pt-4 pb-1 text-[10px] font-bold uppercase tracking-wider text-slate-400">
                    Operasional & Log
                </div>

                <Link 
                    href="/deployments" 
                    :class="[
                        'flex items-center gap-3 rounded-xl px-3 py-2.5 font-medium transition',
                        isCurrent('/deployments') 
                            ? 'bg-blue-600 text-white shadow-sm shadow-blue-600/30 font-semibold' 
                            : 'text-slate-300 hover:bg-slate-800 hover:text-white'
                    ]"
                >
                    <svg class="h-4.5 w-4.5 shrink-0" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M8 7H5a2 2 0 00-2 2v9a2 2 0 002 2h14a2 2 0 002-2V9a2 2 0 00-2-2h-3m-1 4l-3 3m0 0l-3-3m3 3V4" />
                    </svg>
                    <span>Deployment Center</span>
                </Link>

                <Link 
                    href="/reports" 
                    :class="[
                        'flex items-center gap-3 rounded-xl px-3 py-2.5 font-medium transition',
                        isCurrent('/reports') 
                            ? 'bg-blue-600 text-white shadow-sm shadow-blue-600/30 font-semibold' 
                            : 'text-slate-300 hover:bg-slate-800 hover:text-white'
                    ]"
                >
                    <svg class="h-4.5 w-4.5 shrink-0" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M9 17v-2m3 2v-4m3 4v-6m2 10H7a2 2 0 01-2-2V5a2 2 0 012-2h5.586a1 1 0 01.707.293l5.414 5.414a1 1 0 01.293.707V19a2 2 0 01-2 2z" />
                    </svg>
                    <span>Audit & Reports</span>
                </Link>
            </nav>

            <!-- User Profile & Logout in Sidebar Footer -->
            <div class="border-t border-slate-800 bg-slate-950/60 p-3">
                <div class="flex items-center justify-between">
                    <div class="flex items-center gap-3 min-w-0">
                        <div class="flex h-8 w-8 items-center justify-center rounded-lg bg-slate-800 border border-slate-700 text-xs font-bold text-white uppercase shrink-0">
                            {{ user.name ? user.name.charAt(0) : 'A' }}
                        </div>
                        <div class="min-w-0 flex-1">
                            <p class="truncate text-xs font-semibold text-white">{{ user.name }}</p>
                            <p class="truncate text-[10px] text-slate-400 capitalize">{{ user.role ? user.role.replace('_', ' ') : 'Administrator' }}</p>
                        </div>
                    </div>
                    <button 
                        @click="logout" 
                        title="Keluar / Logout"
                        class="rounded-lg p-1.5 text-slate-400 hover:bg-rose-500/10 hover:text-rose-400 transition"
                    >
                        <svg class="h-4 w-4" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                            <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M17 16l4-4m0 0l-4-4m4 4H7m6 4v1a3 3 0 01-3 3H6a3 3 0 01-3-3V7a3 3 0 013-3h4a3 3 0 013 3v1" />
                        </svg>
                    </button>
                </div>
            </div>
        </aside>

        <!-- Main Content Area -->
        <div class="flex flex-1 flex-col overflow-hidden bg-slate-50">
            <!-- Top App Bar (TailAdmin Header) -->
            <header class="flex h-16 shrink-0 items-center justify-between border-b border-slate-200 bg-white px-6 shadow-2xs">
                <div class="flex items-center gap-4">
                    <button 
                        @click="sidebarOpen = true" 
                        class="rounded-xl border border-slate-200 p-2 text-slate-600 hover:bg-slate-50 lg:hidden"
                    >
                        <svg class="h-5 w-5" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                            <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M4 6h16M4 12h16M4 18h16" />
                        </svg>
                    </button>

                    <div>
                        <h2 class="text-base font-bold tracking-tight text-slate-900">{{ title }}</h2>
                    </div>
                </div>

                <div class="flex items-center gap-3">
                    <!-- Sync MeshCentral Button -->
                    <button 
                        @click="triggerSync" 
                        class="inline-flex items-center gap-2 rounded-xl border border-slate-300 bg-white px-3 py-1.5 text-xs font-semibold text-slate-700 shadow-2xs hover:bg-slate-50 transition"
                    >
                        <svg class="h-3.5 w-3.5 text-slate-500" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                            <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M4 4v5h.582m15.356 2A8.001 8.001 0 004.582 9m0 0H9m11 11v-5h-.581m0 0a8.003 8.003 0 01-15.357-2m15.357 2H15" />
                        </svg>
                        <span>Sync MeshCentral</span>
                    </button>

                    <div class="hidden sm:block h-4 w-px bg-slate-200"></div>

                    <div class="hidden sm:flex items-center gap-1.5 text-xs text-slate-500">
                        <span>Transport:</span>
                        <span class="inline-flex items-center px-2 py-0.5 rounded text-[10px] font-bold uppercase bg-emerald-100 text-emerald-800">
                            Active
                        </span>
                    </div>
                </div>
            </header>

            <!-- Flash Alert Messages -->
            <div v-if="flash.success" class="mx-6 mt-4 flex items-center gap-3 rounded-xl border border-emerald-200 bg-emerald-50 p-4 text-xs font-semibold text-emerald-800 shadow-2xs">
                <svg class="h-4.5 w-4.5 shrink-0 text-emerald-600" fill="currentColor" viewBox="0 0 20 20">
                    <path fill-rule="evenodd" d="M10 18a8 8 0 100-16 8 8 0 000 16zm3.707-9.293a1 1 0 00-1.414-1.414L9 10.586 7.707 9.293a1 1 0 00-1.414 1.414l2 2a1 1 0 001.414 0l4-4z" clip-rule="evenodd" />
                </svg>
                <span class="flex-1">{{ flash.success }}</span>
            </div>

            <div v-if="flash.error" class="mx-6 mt-4 flex items-center gap-3 rounded-xl border border-rose-200 bg-rose-50 p-4 text-xs font-semibold text-rose-800 shadow-2xs">
                <svg class="h-4.5 w-4.5 shrink-0 text-rose-600" fill="currentColor" viewBox="0 0 20 20">
                    <path fill-rule="evenodd" d="M18 10a8 8 0 11-16 0 8 8 0 0116 0zm-7 4a1 1 0 11-2 0 1 1 0 012 0zm-1-9a1 1 0 00-1 1v4a1 1 0 102 0V6a1 1 0 00-1-1z" clip-rule="evenodd" />
                </svg>
                <span class="flex-1">{{ flash.error }}</span>
            </div>

            <!-- Page Body Slot -->
            <main class="flex-1 overflow-y-auto p-6 md:p-8">
                <slot />
            </main>
        </div>
    </div>
</template>

