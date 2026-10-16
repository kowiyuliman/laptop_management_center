<script setup>
import { ref } from 'vue'
import { Head, useForm } from '@inertiajs/vue3'

const showPassword = ref(false)

const form = useForm({
    username: 'superadmin',
    password: 'password',
})

const clientErrors = ref({
    username: '',
    password: '',
})

const validate = () => {
    let isValid = true
    clientErrors.value.username = ''
    clientErrors.value.password = ''

    if (!form.username || !form.username.trim()) {
        clientErrors.value.username = 'Username wajib diisi.'
        isValid = false
    }

    if (!form.password) {
        clientErrors.value.password = 'Password wajib diisi.'
        isValid = false
    }

    return isValid
}

const submit = () => {
    if (!validate()) {
        return
    }

    form.post('/login', {
        onFinish: () => form.reset('password'),
    })
}
</script>

<template>
    <Head title="Login to LMC — Laptop Management Center" />

    <div class="flex min-h-screen items-center justify-center bg-slate-100/90 p-4 sm:p-6 lg:p-8 font-sans antialiased text-slate-800">
        <!-- Main Split Card Container -->
        <div class="relative flex w-full max-w-[880px] flex-col overflow-hidden rounded-3xl border border-slate-200/90 bg-white shadow-xl shadow-slate-300/40 md:flex-row md:min-h-[500px]">
            
            <!-- Bagian Kiri — Form Login -->
            <div class="flex w-full flex-col justify-center px-8 py-10 sm:px-12 sm:py-12 md:w-1/2 z-10 bg-white">
                <div class="w-full max-w-sm mx-auto">
                    <!-- Judul Utama -->
                    <h1 class="text-2xl font-bold tracking-tight text-slate-900 sm:text-3xl">
                        Login to LMC
                    </h1>
                    <p class="mt-1 text-xs text-slate-400">
                        Sign in to access Laptop Management Center.
                    </p>

                    <!-- Alert Error Backend -->
                    <div
                        v-if="form.errors.username || form.errors.email"
                        class="mt-5 rounded-xl border border-rose-200 bg-rose-50 p-3 text-xs font-medium text-rose-700"
                    >
                        {{ form.errors.username || form.errors.email }}
                    </div>

                    <!-- Form Login -->
                    <form @submit.prevent="submit" class="mt-6 space-y-4">
                        <!-- Input 1: Username -->
                        <div>
                            <div class="relative">
                                <span class="pointer-events-none absolute inset-y-0 left-0 flex items-center pl-3.5 text-slate-400">
                                    <svg class="h-4.5 w-4.5" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                                        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M16 7a4 4 0 11-8 0 4 4 0 018 0zM12 14a7 7 0 00-7 7h14a7 7 0 00-7-7z" />
                                    </svg>
                                </span>
                                <input
                                    id="username"
                                    v-model="form.username"
                                    type="text"
                                    placeholder="Username"
                                    autocomplete="username"
                                    :class="[
                                        'w-full rounded-xl border py-3 pl-10 pr-4 text-sm text-slate-800 placeholder-slate-400 transition focus:outline-hidden focus:ring-2 focus:ring-[#2196F3]/20',
                                        clientErrors.username || form.errors.username ? 'border-rose-300 focus:border-rose-500' : 'border-slate-300 focus:border-[#2196F3]'
                                    ]"
                                />
                            </div>
                            <p v-if="clientErrors.username" class="mt-1 text-xs text-rose-500 font-medium">
                                {{ clientErrors.username }}
                            </p>
                        </div>

                        <!-- Input 2: Password with Show/Hide toggle -->
                        <div>
                            <div class="relative">
                                <span class="pointer-events-none absolute inset-y-0 left-0 flex items-center pl-3.5 text-slate-400">
                                    <svg class="h-4.5 w-4.5" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                                        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M12 15v2m-6 4h12a2 2 0 002-2v-6a2 2 0 00-2-2H6a2 2 0 00-2 2v6a2 2 0 002 2zm10-10V7a4 4 0 00-8 0v4h8z" />
                                    </svg>
                                </span>
                                <input
                                    id="password"
                                    v-model="form.password"
                                    :type="showPassword ? 'text' : 'password'"
                                    placeholder="Password"
                                    autocomplete="current-password"
                                    :class="[
                                        'w-full rounded-xl border py-3 pl-10 pr-11 text-sm text-slate-800 placeholder-slate-400 transition focus:outline-hidden focus:ring-2 focus:ring-[#2196F3]/20',
                                        clientErrors.password || form.errors.password ? 'border-rose-300 focus:border-rose-500' : 'border-slate-300 focus:border-[#2196F3]'
                                    ]"
                                />
                                <!-- Toggle Show/Hide Password Button -->
                                <button
                                    type="button"
                                    @click="showPassword = !showPassword"
                                    class="cursor-pointer absolute inset-y-0 right-0 flex items-center pr-3.5 text-slate-400 transition hover:text-slate-600"
                                    :title="showPassword ? 'Sembunyikan password' : 'Lihat password'"
                                >
                                    <!-- Eye icon (when hidden) -->
                                    <svg v-if="!showPassword" class="h-4.5 w-4.5" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                                        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M15 12a3 3 0 11-6 0 3 3 0 016 0z" />
                                        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M2.458 12C3.732 7.943 7.523 5 12 5c4.478 0 8.268 2.943 9.542 7-1.274 4.057-5.064 7-9.542 7-4.477 0-8.268-2.943-9.542-7z" />
                                    </svg>
                                    <!-- Eye slash icon (when visible) -->
                                    <svg v-else class="h-4.5 w-4.5" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                                        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M13.875 18.825A10.05 10.05 0 0112 19c-4.478 0-8.268-2.943-9.543-7a9.97 9.97 0 011.563-3.029m5.858.908a3 3 0 114.243 4.243M9.878 9.878l4.242 4.242M9.88 9.88l-3.29-3.29m7.532 7.532l3.29 3.29M3 3l18 18" />
                                    </svg>
                                </button>
                            </div>
                            <p v-if="clientErrors.password" class="mt-1 text-xs text-rose-500 font-medium">
                                {{ clientErrors.password }}
                            </p>
                        </div>

                        <!-- Tombol Utama: LOG IN -->
                        <div class="pt-2">
                            <button
                                type="submit"
                                :disabled="form.processing"
                                class="cursor-pointer flex w-full items-center justify-center gap-2 rounded-xl bg-[#2196F3] py-3.5 px-4 text-xs font-bold uppercase tracking-wider text-white shadow-md shadow-blue-500/25 transition duration-200 hover:bg-[#1e88e5] active:scale-[0.99] disabled:opacity-60 disabled:cursor-not-allowed"
                            >
                                <svg v-if="form.processing" class="h-4 w-4 animate-spin text-white" fill="none" viewBox="0 0 24 24">
                                    <circle class="opacity-25" cx="12" cy="12" r="10" stroke="currentColor" stroke-width="4"></circle>
                                    <path class="opacity-75" fill="currentColor" d="M4 12a8 8 0 018-8v8H4z"></path>
                                </svg>
                                <span>{{ form.processing ? 'SIGNING IN...' : 'LOG IN' }}</span>
                            </button>
                        </div>
                    </form>
                </div>
            </div>

            <!-- Bagian Kanan — Branding LMC dengan Bentuk Melengkung Sesuai Desain Referensi -->
            <div class="relative flex w-full flex-col items-center justify-center bg-[#2196F3] p-8 sm:p-12 text-center text-white md:w-1/2 min-h-[340px] md:min-h-[500px] rounded-bl-[140px] md:rounded-bl-[200px] overflow-hidden select-none">
                <!-- Center Branding Content -->
                <div class="relative z-10 flex flex-col items-center justify-center">
                    <!-- Area Khusus Logo LMC (Bisa diganti dengan public/images/lmc-logo.png) -->
                    <div class="flex h-28 w-28 items-center justify-center rounded-3xl bg-white/10 p-3 backdrop-blur-xs border border-white/20 shadow-lg sm:h-32 sm:w-32">
                        <img
                            src="/images/lmc-logo.png"
                            alt="Logo Laptop Management Center"
                            class="h-full w-full object-contain filter drop-shadow-md"
                            @error="$event.target.src = '/images/logo.png'"
                        />
                    </div>

                    <!-- Teks Nama Sistem Tepat di Bawah Logo -->
                    <h2 class="mt-5 text-xl font-bold tracking-tight text-white sm:text-2xl">
                        Laptop Management Center
                    </h2>
                </div>
            </div>

        </div>
    </div>
</template>
