<script setup>
import { Head, useForm } from '@inertiajs/vue3'

const form = useForm({
    email: 'superadmin@lmc.local',
    password: 'password',
    remember: false,
})

const submit = () => {
    form.post('/login', {
        onFinish: () => form.reset('password'),
    })
}

const setCreds = (email) => {
    form.email = email
    form.password = 'password'
}
</script>

<template>
    <Head title="Sign In — Laptop Management Center" />

    <div class="flex min-h-screen items-center justify-center bg-slate-950 p-6 font-sans text-slate-100 antialiased selection:bg-blue-600 selection:text-white">
        <!-- Subtle Glow Background -->
        <div class="fixed inset-0 overflow-hidden pointer-events-none">
            <div class="absolute -top-40 left-1/2 -translate-x-1/2 h-[500px] w-[600px] rounded-full bg-blue-600/10 blur-[120px]"></div>
        </div>

        <div class="relative w-full max-w-md">
            <!-- Brand Logo & Header -->
            <div class="mb-8 text-center">
                <div class="mb-4 inline-flex h-16 w-16 items-center justify-center rounded-2xl border border-slate-700/80 bg-slate-900/90 p-2.5 shadow-xl shadow-blue-500/10 overflow-hidden">
                    <img src="/images/logo.png" alt="LMC Logo" class="h-full w-full object-contain" />
                </div>
                <h1 class="text-2xl font-black tracking-tight text-white">
                    Laptop Management Center
                </h1>
                <p class="mt-1 text-xs text-slate-400">
                    Enterprise Configuration & Remote Deployment
                </p>
            </div>

            <!-- Login Card -->
            <div class="rounded-2xl border border-slate-800/90 bg-slate-900/80 p-8 shadow-2xl backdrop-blur-md">
                <form @submit.prevent="submit" class="space-y-5">
                    <!-- Email Input -->
                    <div>
                        <label for="email" class="mb-2 block text-xs font-semibold tracking-wider uppercase text-slate-300">
                            Corporate Email
                        </label>
                        <input
                            id="email"
                            v-model="form.email"
                            type="email"
                            required
                            autofocus
                            class="w-full rounded-xl border border-slate-700 bg-slate-950/90 px-4 py-2.5 text-sm text-white placeholder-slate-500 focus:border-blue-500 focus:outline-hidden focus:ring-2 focus:ring-blue-500/30 transition"
                            placeholder="nama@lmc.local"
                        />
                        <p v-if="form.errors.email" class="mt-1.5 text-xs font-medium text-rose-400">
                            {{ form.errors.email }}
                        </p>
                    </div>

                    <!-- Password Input -->
                    <div>
                        <label for="password" class="mb-2 block text-xs font-semibold tracking-wider uppercase text-slate-300">
                            Password
                        </label>
                        <input
                            id="password"
                            v-model="form.password"
                            type="password"
                            required
                            class="w-full rounded-xl border border-slate-700 bg-slate-950/90 px-4 py-2.5 text-sm text-white placeholder-slate-500 focus:border-blue-500 focus:outline-hidden focus:ring-2 focus:ring-blue-500/30 transition"
                            placeholder="••••••••"
                        />
                        <p v-if="form.errors.password" class="mt-1.5 text-xs font-medium text-rose-400">
                            {{ form.errors.password }}
                        </p>
                    </div>

                    <!-- Remember Session -->
                    <div class="flex items-center justify-between text-xs text-slate-400">
                        <label class="flex cursor-pointer items-center gap-2 select-none">
                            <input
                                v-model="form.remember"
                                type="checkbox"
                                class="h-4 w-4 rounded border-slate-700 bg-slate-950 text-blue-600 focus:ring-0 cursor-pointer"
                            />
                            <span>Ingat sesi saya (Remember session)</span>
                        </label>
                    </div>

                    <!-- Submit Button -->
                    <button
                        type="submit"
                        :disabled="form.processing"
                        class="cursor-pointer flex w-full items-center justify-center gap-2 rounded-xl bg-blue-600 py-3 px-4 text-sm font-semibold text-white shadow-lg shadow-blue-600/25 transition hover:bg-blue-500 disabled:opacity-60 disabled:cursor-not-allowed"
                    >
                        <svg v-if="form.processing" class="h-4 w-4 animate-spin text-white" fill="none" viewBox="0 0 24 24">
                            <circle class="opacity-25" cx="12" cy="12" r="10" stroke="currentColor" stroke-width="4"></circle>
                            <path class="opacity-75" fill="currentColor" d="M4 12a8 8 0 018-8v8H4z"></path>
                        </svg>
                        <span>{{ form.processing ? 'Memverifikasi...' : 'Sign In to Dashboard' }}</span>
                    </button>
                </form>

                <!-- Quick Fill Demo Accounts -->
                <div class="mt-8 border-t border-slate-800 pt-6 text-center">
                    <p class="mb-3 text-[11px] font-medium text-slate-400">
                        Quick Fill Akun Demo:
                    </p>
                    <div class="grid grid-cols-3 gap-2">
                        <button
                            type="button"
                            @click="setCreds('superadmin@lmc.local')"
                            class="cursor-pointer rounded-lg border border-slate-700 bg-slate-800/60 px-2 py-1.5 text-[11px] font-medium text-slate-300 transition hover:bg-slate-800 hover:text-white"
                        >
                            Super Admin
                        </button>
                        <button
                            type="button"
                            @click="setCreds('itadmin@lmc.local')"
                            class="cursor-pointer rounded-lg border border-slate-700 bg-slate-800/60 px-2 py-1.5 text-[11px] font-medium text-slate-300 transition hover:bg-slate-800 hover:text-white"
                        >
                            IT Admin
                        </button>
                        <button
                            type="button"
                            @click="setCreds('auditor@lmc.local')"
                            class="cursor-pointer rounded-lg border border-slate-700 bg-slate-800/60 px-2 py-1.5 text-[11px] font-medium text-slate-300 transition hover:bg-slate-800 hover:text-white"
                        >
                            Auditor
                        </button>
                    </div>
                </div>
            </div>

            <!-- Footer -->
            <p class="mt-6 text-center text-xs text-slate-500">
                Laptop Management Center &copy; 2026 · Target 500 Windows Laptops
            </p>
        </div>
    </div>
</template>

