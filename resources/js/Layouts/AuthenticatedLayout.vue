<script setup>
import { ref, computed, onMounted } from 'vue';
import { Link, usePage, router } from '@inertiajs/vue3';
import ToastNotification from '@/Components/ToastNotification.vue';

const props = defineProps({
    title: {
        type: String,
        default: 'Dashboard'
    }
});

const page = usePage();
const sidebarOpen = ref(false);
const isSidebarCollapsed = ref(false);
const user = computed(() => page.props.auth?.user || { name: 'Administrator', role: 'super_admin' });

const isLoading = ref(false);
const isSyncing = ref(false);
const showLogoutModal = ref(false);
const isLoggingOut = ref(false);

onMounted(() => {
    try {
        const saved = localStorage.getItem('lmc_sidebar_collapsed');
        if (saved !== null) {
            isSidebarCollapsed.value = saved === 'true';
        }
    } catch (e) {
        // ignore localStorage errors
    }
});

const toggleSidebar = () => {
    if (window.innerWidth < 1024) {
        sidebarOpen.value = !sidebarOpen.value;
    } else {
        isSidebarCollapsed.value = !isSidebarCollapsed.value;
        try {
            localStorage.setItem('lmc_sidebar_collapsed', isSidebarCollapsed.value);
        } catch (e) {
            // ignore
        }
    }
};

router.on('start', () => {
    isLoading.value = true;
});
router.on('finish', () => {
    isLoading.value = false;
    isSyncing.value = false;
});

const isCurrent = (path) => {
    const url = page.url;
    if (path === '/dashboard') {
        return url === '/' || url === '/dashboard';
    }
    return url.startsWith(path);
};

const triggerSync = () => {
    isSyncing.value = true;
    router.post('/dashboard/sync');
};

const openLogoutModal = () => {
    showLogoutModal.value = true;
};

const confirmLogout = () => {
    isLoggingOut.value = true;
    router.post('/logout', {}, {
        onFinish: () => {
            isLoggingOut.value = false;
            showLogoutModal.value = false;
        }
    });
};
</script>

<template>
    <div class="flex h-screen overflow-hidden bg-slate-50 font-sans text-slate-800 antialiased">
        <!-- Sidebar Backdrop for Mobile -->
        <div 
            v-if="sidebarOpen" 
            @click="sidebarOpen = false" 
            class="fixed inset-0 z-40 bg-blue-950/40 backdrop-blur-xs lg:hidden"
        ></div>

        <!-- Sidebar (Vibrant Blue Layout matching Login Page, Collapsible to Icon Rail & Responsive) -->
        <aside 
            :class="[
                'fixed inset-y-0 left-0 z-50 flex flex-col bg-[#2196F3] border-r border-blue-400/20 transition-all duration-300 ease-in-out lg:static shrink-0 select-none shadow-xl lg:shadow-none',
                sidebarOpen ? 'translate-x-0 w-64' : '-translate-x-full lg:translate-x-0',
                isSidebarCollapsed ? 'lg:w-[72px]' : 'lg:w-64'
            ]"
        >
            <!-- Brand Header -->
            <div :class="[
                'flex h-16 items-center border-b border-blue-400/20 bg-[#1976D2]/50 shrink-0 transition-all duration-300',
                isSidebarCollapsed ? 'justify-center px-2' : 'gap-3 px-5'
            ]">
                <!-- Logo with solid white background -->
                <div class="flex h-10 w-10 items-center justify-center rounded-xl bg-white p-1.5 shadow-sm shrink-0 overflow-hidden">
                    <img src="/images/logo.png" alt="LMC Logo" class="h-full w-full object-contain filter drop-shadow-xs" />
                </div>
                <div v-if="!isSidebarCollapsed" class="min-w-0 flex-1 overflow-hidden transition-all duration-200">
                    <h1 class="text-base font-black tracking-wider text-white leading-tight">LMC</h1>
                    <p class="text-[10px] font-medium text-blue-100 tracking-wide truncate">Laptop Management Center</p>
                </div>
                <!-- Close Button (Mobile only) -->
                <button 
                    @click="sidebarOpen = false" 
                    class="rounded-lg p-1 text-white/80 hover:bg-white/15 hover:text-white lg:hidden cursor-pointer ml-auto"
                    title="Tutup Menu"
                >
                    <svg class="h-5 w-5" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M6 18L18 6M6 6l12 12" />
                    </svg>
                </button>
            </div>

            <!-- Navigation Links -->
            <nav class="flex-1 space-y-1.5 overflow-y-auto px-2.5 py-4 text-xs">
                <!-- Group: Overview -->
                <div v-if="!isSidebarCollapsed" class="px-2.5 pt-1 pb-1 text-[10px] font-bold uppercase tracking-wider text-blue-100/80">
                    Ringkasan
                </div>
                <div v-else class="my-2 border-t border-blue-400/20 mx-1"></div>

                <Link 
                    href="/dashboard" 
                    title="Dashboard Overview"
                    :class="[
                        'flex items-center rounded-xl py-2.5 font-medium transition',
                        isSidebarCollapsed ? 'justify-center px-2' : 'gap-3 px-3',
                        isCurrent('/dashboard') 
                            ? 'bg-white text-[#1976D2] shadow-sm font-bold' 
                            : 'text-white/90 hover:bg-white/15 hover:text-white'
                    ]"
                >
                    <svg class="h-5 w-5 shrink-0" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M4 6a2 2 0 012-2h2a2 2 0 012 2v2a2 2 0 01-2 2H6a2 2 0 01-2-2V6zM14 6a2 2 0 012-2h2a2 2 0 012 2v2a2 2 0 01-2 2h-2a2 2 0 01-2-2V6zM4 16a2 2 0 012-2h2a2 2 0 012 2v2a2 2 0 01-2 2H6a2 2 0 01-2-2v-2zM14 16a2 2 0 012-2h2a2 2 0 012 2v2a2 2 0 01-2 2h-2a2 2 0 01-2-2v-2z" />
                    </svg>
                    <span v-if="!isSidebarCollapsed" class="truncate">Dashboard Overview</span>
                </Link>

                <Link 
                    href="/devices" 
                    title="Device Inventory"
                    :class="[
                        'flex items-center rounded-xl py-2.5 font-medium transition',
                        isSidebarCollapsed ? 'justify-center px-2' : 'gap-3 px-3',
                        isCurrent('/devices') 
                            ? 'bg-white text-[#1976D2] shadow-sm font-bold' 
                            : 'text-white/90 hover:bg-white/15 hover:text-white'
                    ]"
                >
                    <svg class="h-5 w-5 shrink-0" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M9.75 17L9 20l-1 1h8l-1-1-.75-3M3 13h18M5 17h14a2 2 0 002-2V5a2 2 0 00-2-2H5a2 2 0 00-2 2v10a2 2 0 002 2z" />
                    </svg>
                    <span v-if="!isSidebarCollapsed" class="truncate">Device Inventory</span>
                </Link>

                <!-- Group: Kebijakan & Personalisasi -->
                <div v-if="!isSidebarCollapsed" class="px-2.5 pt-4 pb-1 text-[10px] font-bold uppercase tracking-wider text-blue-100/80">
                    Konfigurasi Laptop
                </div>
                <div v-else class="my-2 border-t border-blue-400/20 mx-1"></div>

                <Link 
                    href="/wallpapers" 
                    title="Wallpaper & Lock Screen"
                    :class="[
                        'flex items-center rounded-xl py-2.5 font-medium transition',
                        isSidebarCollapsed ? 'justify-center px-2' : 'gap-3 px-3',
                        isCurrent('/wallpapers') 
                            ? 'bg-white text-[#1976D2] shadow-sm font-bold' 
                            : 'text-white/90 hover:bg-white/15 hover:text-white'
                    ]"
                >
                    <svg class="h-5 w-5 shrink-0" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M4 16l4.586-4.586a2 2 0 012.828 0L16 16m-2-2l1.586-1.586a2 2 0 012.828 0L20 14m-6-6h.01M6 20h12a2 2 0 002-2V6a2 2 0 00-2-2H6a2 2 0 00-2 2v12a2 2 0 002 2z" />
                    </svg>
                    <span v-if="!isSidebarCollapsed" class="truncate">Wallpaper & Lock Screen</span>
                </Link>

                <Link 
                    href="/power-profiles" 
                    title="Power & Sleep Center"
                    :class="[
                        'flex items-center rounded-xl py-2.5 font-medium transition',
                        isSidebarCollapsed ? 'justify-center px-2' : 'gap-3 px-3',
                        isCurrent('/power-profiles') 
                            ? 'bg-white text-[#1976D2] shadow-sm font-bold' 
                            : 'text-white/90 hover:bg-white/15 hover:text-white'
                    ]"
                >
                    <svg class="h-5 w-5 shrink-0" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M13 10V3L4 14h7v7l9-11h-7z" />
                    </svg>
                    <span v-if="!isSidebarCollapsed" class="truncate">Power & Sleep Center</span>
                </Link>

                <Link 
                    href="/screen-locks" 
                    title="Screen Lock Policy"
                    :class="[
                        'flex items-center rounded-xl py-2.5 font-medium transition',
                        isSidebarCollapsed ? 'justify-center px-2' : 'gap-3 px-3',
                        isCurrent('/screen-locks') 
                            ? 'bg-white text-[#1976D2] shadow-sm font-bold' 
                            : 'text-white/90 hover:bg-white/15 hover:text-white'
                    ]"
                >
                    <svg class="h-5 w-5 shrink-0" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M12 15v2m-6 4h12a2 2 0 002-2v-6a2 2 0 00-2-2H6a2 2 0 00-2 2v6a2 2 0 002 2zm10-10V7a4 4 0 00-8 0v4h8z" />
                    </svg>
                    <span v-if="!isSidebarCollapsed" class="truncate">Screen Lock Policy</span>
                </Link>

                <Link 
                    href="/passwords" 
                    title="Password Management"
                    :class="[
                        'flex items-center rounded-xl py-2.5 font-medium transition',
                        isSidebarCollapsed ? 'justify-center px-2' : 'gap-3 px-3',
                        isCurrent('/passwords') 
                            ? 'bg-white text-[#1976D2] shadow-sm font-bold' 
                            : 'text-white/90 hover:bg-white/15 hover:text-white'
                    ]"
                >
                    <svg class="h-5 w-5 shrink-0" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M15 7a2 2 0 012 2m4 0a6 6 0 01-7.743 5.743L11 17H9v2H7v2H4a1 1 0 01-1-1v-2.586a1 1 0 01.293-.707l5.964-5.964A6 6 0 1121 9z" />
                    </svg>
                    <span v-if="!isSidebarCollapsed" class="truncate">Password Management</span>
                </Link>

                <Link 
                    href="/usb-storage" 
                    title="USB Storage Protection"
                    :class="[
                        'flex items-center rounded-xl py-2.5 font-medium transition',
                        isSidebarCollapsed ? 'justify-center px-2' : 'gap-3 px-3',
                        isCurrent('/usb-storage') 
                            ? 'bg-white text-[#1976D2] shadow-sm font-bold' 
                            : 'text-white/90 hover:bg-white/15 hover:text-white'
                    ]"
                >
                    <svg class="h-5 w-5 shrink-0" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M9 3v2m6-2v2M9 19v2m6-2v2M5 9H3m2 6H3m18-6h-2m2 6h-2M7 19h10a2 2 0 002-2V7a2 2 0 00-2-2H7a2 2 0 00-2 2v10a2 2 0 002 2zM9 9h6v6H9V9z" />
                    </svg>
                    <span v-if="!isSidebarCollapsed" class="truncate">USB Storage Security</span>
                </Link>

                <Link 
                    href="/power-actions" 
                    title="Jadwal Restart & Shutdown"
                    :class="[
                        'flex items-center rounded-xl py-2.5 font-medium transition',
                        isSidebarCollapsed ? 'justify-center px-2' : 'gap-3 px-3',
                        isCurrent('/power-actions') 
                            ? 'bg-white text-[#1976D2] shadow-sm font-bold' 
                            : 'text-white/90 hover:bg-white/15 hover:text-white'
                    ]"
                >
                    <svg class="h-5 w-5 shrink-0" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M12 8v4l3 3m6-3a9 9 0 11-18 0 9 9 0 0118 0z" />
                    </svg>
                    <span v-if="!isSidebarCollapsed" class="truncate">Jadwal Restart & Shutdown</span>
                </Link>

                <Link 
                    href="/software" 
                    title="Distribusi & Siklus Aplikasi"
                    :class="[
                        'flex items-center rounded-xl py-2.5 font-medium transition',
                        isSidebarCollapsed ? 'justify-center px-2' : 'gap-3 px-3',
                        isCurrent('/software') 
                            ? 'bg-white text-[#1976D2] shadow-sm font-bold' 
                            : 'text-white/90 hover:bg-white/15 hover:text-white'
                    ]"
                >
                    <svg class="h-5 w-5 shrink-0" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M20 7l-8-4-8 4m16 0l-8 4m8-4v10l-8 4m0-10L4 7m8 4v10M4 7v10l8 4" />
                    </svg>
                    <span v-if="!isSidebarCollapsed" class="truncate">Distribusi Aplikasi</span>
                </Link>

                <!-- Group: Operasional -->
                <div v-if="!isSidebarCollapsed" class="px-2.5 pt-4 pb-1 text-[10px] font-bold uppercase tracking-wider text-blue-100/80">
                    Operasional & Log
                </div>
                <div v-else class="my-2 border-t border-blue-400/20 mx-1"></div>

                <Link 
                    href="/deployments" 
                    title="Deployment Center"
                    :class="[
                        'flex items-center rounded-xl py-2.5 font-medium transition',
                        isSidebarCollapsed ? 'justify-center px-2' : 'gap-3 px-3',
                        isCurrent('/deployments') 
                            ? 'bg-white text-[#1976D2] shadow-sm font-bold' 
                            : 'text-white/90 hover:bg-white/15 hover:text-white'
                    ]"
                >
                    <svg class="h-5 w-5 shrink-0" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M8 7H5a2 2 0 00-2 2v9a2 2 0 002 2h14a2 2 0 002-2V9a2 2 0 00-2-2h-3m-1 4l-3 3m0 0l-3-3m3 3V4" />
                    </svg>
                    <span v-if="!isSidebarCollapsed" class="truncate">Deployment Center</span>
                </Link>

                <Link 
                    href="/reports" 
                    title="Audit & Reports"
                    :class="[
                        'flex items-center rounded-xl py-2.5 font-medium transition',
                        isSidebarCollapsed ? 'justify-center px-2' : 'gap-3 px-3',
                        isCurrent('/reports') 
                            ? 'bg-white text-[#1976D2] shadow-sm font-bold' 
                            : 'text-white/90 hover:bg-white/15 hover:text-white'
                    ]"
                >
                    <svg class="h-5 w-5 shrink-0" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M9 17v-2m3 2v-4m3 4v-6m2 10H7a2 2 0 01-2-2V5a2 2 0 012-2h5.586a1 1 0 01.707.293l5.414 5.414a1 1 0 01.293.707V19a2 2 0 01-2 2z" />
                    </svg>
                    <span v-if="!isSidebarCollapsed" class="truncate">Audit & Reports</span>
                </Link>

                <!-- Group: Administrasi & Akses -->
                <div v-if="!isSidebarCollapsed" class="px-2.5 pt-4 pb-1 text-[10px] font-bold uppercase tracking-wider text-blue-100/80">
                    Administrasi & Akses
                </div>
                <div v-else class="my-2 border-t border-blue-400/20 mx-1"></div>

                <Link 
                    href="/users" 
                    title="User Management"
                    :class="[
                        'flex items-center rounded-xl py-2.5 font-medium transition',
                        isSidebarCollapsed ? 'justify-center px-2' : 'gap-3 px-3',
                        isCurrent('/users') 
                            ? 'bg-white text-[#1976D2] shadow-sm font-bold' 
                            : 'text-white/90 hover:bg-white/15 hover:text-white'
                    ]"
                >
                    <svg class="h-5 w-5 shrink-0" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M12 4.354a4 4 0 110 5.292M15 21H3v-1a6 6 0 0112 0v1zm0 0h6v-1a6 6 0 00-9-5.197M13 7a4 4 0 11-8 0 4 4 0 018 0z" />
                    </svg>
                    <span v-if="!isSidebarCollapsed" class="truncate">User Management</span>
                </Link>

                <!-- Group: Sistem & Logout -->
                <div v-if="!isSidebarCollapsed" class="px-2.5 pt-4 pb-1 text-[10px] font-bold uppercase tracking-wider text-blue-100/80">
                    Sesi Sistem
                </div>
                <div v-else class="my-2 border-t border-blue-400/20 mx-1"></div>

                <button 
                    type="button"
                    @click="openLogoutModal" 
                    title="Keluar / Logout"
                    :class="[
                        'w-full flex items-center rounded-xl py-2.5 font-medium text-white/90 hover:bg-rose-500/20 hover:text-white transition cursor-pointer text-left',
                        isSidebarCollapsed ? 'justify-center px-2' : 'gap-3 px-3'
                    ]"
                >
                    <svg class="h-5 w-5 shrink-0 text-white/80" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M17 16l4-4m0 0l-4-4m4 4H7m6 4v1a3 3 0 01-3 3H6a3 3 0 01-3-3V7a3 3 0 013-3h4a3 3 0 013 3v1" />
                    </svg>
                    <span v-if="!isSidebarCollapsed" class="truncate">Keluar / Logout</span>
                </button>
            </nav>

            <!-- User Profile in Sidebar Footer -->
            <div class="border-t border-blue-400/20 bg-[#1976D2]/60 p-2.5 shrink-0 transition-all duration-300">
                <div :class="['flex items-center', isSidebarCollapsed ? 'justify-center' : 'justify-between']">
                    <div 
                        :class="['flex items-center min-w-0', isSidebarCollapsed ? 'justify-center' : 'gap-3']"
                        :title="isSidebarCollapsed ? `${user.name} (${user.role ? user.role.replace('_', ' ') : 'Administrator'})` : undefined"
                    >
                        <div class="flex h-8 w-8 items-center justify-center rounded-lg bg-white text-[#1976D2] border border-blue-200 text-xs font-bold uppercase shrink-0 shadow-2xs">
                            {{ user.name ? user.name.charAt(0) : 'A' }}
                        </div>
                        <div v-if="!isSidebarCollapsed" class="min-w-0 flex-1">
                            <p class="truncate text-xs font-semibold text-white">{{ user.name }}</p>
                            <p class="truncate text-[10px] text-blue-100 capitalize">{{ user.role ? user.role.replace('_', ' ') : 'Administrator' }}</p>
                        </div>
                    </div>
                    <button 
                        v-if="!isSidebarCollapsed"
                        @click="openLogoutModal" 
                        title="Keluar / Logout"
                        class="rounded-lg p-1.5 text-white/80 hover:bg-white/15 hover:text-white transition cursor-pointer"
                    >
                        <svg class="h-4 w-4" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                            <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M17 16l4-4m0 0l-4-4m4 4H7m6 4v1a3 3 0 01-3 3H6a3 3 0 01-3-3V7a3 3 0 013-3h4a3 3 0 013 3v1" />
                        </svg>
                    </button>
                </div>
            </div>
        </aside>

        <!-- Main Content Area (Expands responsively when sidebar is collapsed/hidden) -->
        <div class="flex flex-1 flex-col overflow-hidden bg-slate-50 transition-all duration-300 ease-in-out min-w-0">
            <!-- Top App Bar (Header with Sidebar Toggle) -->
            <header class="flex h-16 shrink-0 items-center justify-between border-b border-slate-200 bg-white px-4 sm:px-6 shadow-2xs">
                <div class="flex items-center gap-3">
                    <!-- Toggle Sidebar Button (Desktop & Mobile) -->
                    <button 
                        @click="toggleSidebar" 
                        class="cursor-pointer rounded-xl border border-slate-200 bg-white p-2 text-slate-600 hover:bg-blue-50 hover:text-blue-600 hover:border-blue-200 transition shadow-2xs"
                        :title="isSidebarCollapsed ? 'Perluas Sidebar' : 'Kecilkan Sidebar (Hanya Ikon)'"
                    >
                        <svg class="h-5 w-5" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                            <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M4 6h16M4 12h16M4 18h16" />
                        </svg>
                    </button>

                    <!-- LMC Brand Logo in top navbar when collapsed or on mobile -->
                    <div v-if="isSidebarCollapsed" class="hidden lg:flex items-center gap-2 mr-1">
                        <div class="flex h-7 w-7 items-center justify-center rounded-lg bg-white p-1 shadow-2xs border border-slate-200 shrink-0">
                            <img src="/images/logo.png" alt="LMC Logo" class="h-full w-full object-contain" />
                        </div>
                        <span class="text-xs font-black text-[#1976D2] tracking-wider">LMC</span>
                        <span class="text-slate-300">/</span>
                    </div>

                    <div class="flex items-center gap-2 lg:hidden">
                        <div class="flex h-7 w-7 items-center justify-center rounded-lg bg-white p-1 shadow-2xs border border-slate-200 shrink-0">
                            <img src="/images/logo.png" alt="LMC Logo" class="h-full w-full object-contain" />
                        </div>
                        <span class="text-xs font-bold text-slate-900 tracking-wider">LMC</span>
                        <span class="text-slate-300">/</span>
                    </div>

                    <div>
                        <h2 class="text-base font-bold tracking-tight text-slate-900">{{ title }}</h2>
                    </div>
                </div>

                <!-- Right Cluster (Shifted to Left to prevent overlapping with spinner / corner notifications) -->
                <div class="flex items-center gap-3 mr-4 sm:mr-12">
                    <!-- Dynamic Responsive Loading Badge -->
                    <Transition
                        enter-active-class="transition duration-200 ease-out"
                        enter-from-class="opacity-0 scale-95"
                        enter-to-class="opacity-100 scale-100"
                        leave-active-class="transition duration-150 ease-in"
                        leave-from-class="opacity-100 scale-100"
                        leave-to-class="opacity-0 scale-95"
                    >
                        <div 
                            v-if="isLoading" 
                            class="flex items-center gap-2 rounded-xl border border-blue-200 bg-blue-50/90 px-2.5 py-1 text-xs font-semibold text-blue-700 shadow-2xs"
                        >
                            <svg class="h-3.5 w-3.5 animate-spin text-blue-600" fill="none" viewBox="0 0 24 24">
                                <circle class="opacity-25" cx="12" cy="12" r="10" stroke="currentColor" stroke-width="4"></circle>
                                <path class="opacity-75" fill="currentColor" d="M4 12a8 8 0 018-8v8H4z"></path>
                            </svg>
                            <span class="hidden sm:inline">Memuat...</span>
                        </div>
                    </Transition>

                    <!-- Sync MeshCentral Button -->
                    <button 
                        @click="triggerSync" 
                        :disabled="isSyncing"
                        class="inline-flex items-center gap-2 rounded-xl border border-slate-300 bg-white px-3 py-1.5 text-xs font-semibold text-slate-700 shadow-2xs hover:bg-slate-50 transition cursor-pointer disabled:opacity-60 disabled:cursor-not-allowed"
                    >
                        <svg :class="['h-3.5 w-3.5 text-slate-500', isSyncing ? 'animate-spin text-blue-600' : '']" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                            <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M4 4v5h.582m15.356 2A8.001 8.001 0 004.582 9m0 0H9m11 11v-5h-.581m0 0a8.003 8.003 0 01-15.357-2m15.357 2H15" />
                        </svg>
                        <span>{{ isSyncing ? 'Menyinkronkan...' : 'Sync MeshCentral' }}</span>
                    </button>

                    <div class="hidden sm:block h-4 w-px bg-slate-200"></div>

                    <!-- Transport Status Badge -->
                    <div class="hidden sm:flex items-center gap-1.5 text-xs text-slate-500">
                        <span>Transport:</span>
                        <span class="inline-flex items-center px-2 py-0.5 rounded text-[10px] font-bold uppercase bg-emerald-100 text-emerald-800">
                            Active
                        </span>
                    </div>
                </div>
            </header>

            <!-- Dynamic 5-Second Toast Notification (Pojok Kanan Atas) -->
            <ToastNotification />

            <!-- Page Body Slot -->
            <main class="flex-1 overflow-y-auto p-6 md:p-8">
                <slot />
            </main>
        </div>

        <!-- Exit / Logout Confirmation Modal -->
        <Teleport to="body">
            <Transition
                enter-active-class="transition duration-200 ease-out"
                enter-from-class="opacity-0"
                enter-to-class="opacity-100"
                leave-active-class="transition duration-150 ease-in"
                leave-from-class="opacity-100"
                leave-to-class="opacity-0"
            >
                <div 
                    v-if="showLogoutModal" 
                    class="fixed inset-0 z-50 flex items-center justify-center p-4 bg-blue-950/40 backdrop-blur-xs"
                    @click.self="showLogoutModal = false"
                >
                    <div class="w-full max-w-sm overflow-hidden rounded-2xl border border-slate-200 bg-white p-6 shadow-2xl space-y-4 text-center">
                        <div class="mx-auto flex h-12 w-12 items-center justify-center rounded-2xl bg-rose-50 text-rose-600">
                            <svg class="h-6 w-6" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                                <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M17 16l4-4m0 0l-4-4m4 4H7m6 4v1a3 3 0 01-3 3H6a3 3 0 01-3-3V7a3 3 0 013-3h4a3 3 0 013 3v1" />
                            </svg>
                        </div>

                        <div>
                            <h3 class="text-base font-bold text-slate-900">Konfirmasi Keluar (Logout)</h3>
                            <p class="mt-1 text-xs text-slate-500 leading-relaxed">
                                Apakah Anda yakin ingin mengakhiri sesi administrator ini dan keluar dari Laptop Management Center?
                            </p>
                        </div>

                        <div class="flex items-center gap-3 pt-2">
                            <button
                                type="button"
                                @click="showLogoutModal = false"
                                :disabled="isLoggingOut"
                                class="flex-1 cursor-pointer rounded-xl border border-slate-300 bg-white px-4 py-2.5 text-xs font-semibold text-slate-700 transition hover:bg-slate-50 disabled:opacity-50"
                            >
                                Batal
                            </button>
                            <button
                                type="button"
                                @click="confirmLogout"
                                :disabled="isLoggingOut"
                                class="flex-1 cursor-pointer flex items-center justify-center gap-2 rounded-xl bg-rose-600 px-4 py-2.5 text-xs font-semibold text-white shadow-xs transition hover:bg-rose-500 disabled:opacity-50"
                            >
                                <svg v-if="isLoggingOut" class="h-3.5 w-3.5 animate-spin text-white" fill="none" viewBox="0 0 24 24">
                                    <circle class="opacity-25" cx="12" cy="12" r="10" stroke="currentColor" stroke-width="4"></circle>
                                    <path class="opacity-75" fill="currentColor" d="M4 12a8 8 0 018-8v8H4z"></path>
                                </svg>
                                <span>{{ isLoggingOut ? 'Mengeluarkan...' : 'Ya, Keluar' }}</span>
                            </button>
                        </div>
                    </div>
                </div>
            </Transition>
        </Teleport>
    </div>
</template>
