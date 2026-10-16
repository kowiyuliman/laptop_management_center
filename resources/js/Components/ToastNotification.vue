<script setup>
import { ref, watch, onMounted, onUnmounted } from 'vue'
import { usePage } from '@inertiajs/vue3'

const page = usePage()

const isVisible = ref(false)
const notification = ref({
    type: 'success', // 'success' | 'error' | 'info'
    title: '',
    message: '',
})

let timer = null
const progressKey = ref(0)

const dismiss = () => {
    isVisible.value = false
    if (timer) {
        clearTimeout(timer)
        timer = null
    }
}

const showToast = (type, title, message) => {
    if (timer) {
        clearTimeout(timer)
        timer = null
    }

    notification.value = {
        type,
        title: title || (type === 'success' ? 'Sukses' : type === 'error' ? 'Terjadi Kesalahan' : 'Pemberitahuan'),
        message,
    }

    // Force progress bar animation restart
    progressKey.value++
    isVisible.value = true

    // Auto-dismiss after 5000ms (5 seconds)
    timer = setTimeout(() => {
        dismiss()
    }, 5000)
}

// Watch Inertia flash messages
watch(
    () => page.props.flash,
    (flash) => {
        if (!flash) return

        if (flash.success) {
            showToast('success', 'Berhasil', flash.success)
        } else if (flash.error) {
            showToast('error', 'Peringatan', flash.error)
        } else if (flash.info) {
            showToast('info', 'Informasi', flash.info)
        }
    },
    { deep: true, immediate: true }
)

// Expose showToast globally for client actions if needed
onMounted(() => {
    window.$toast = {
        success: (msg, title = 'Berhasil') => showToast('success', title, msg),
        error: (msg, title = 'Gagal') => showToast('error', title, msg),
        info: (msg, title = 'Info') => showToast('info', title, msg),
    }
})

onUnmounted(() => {
    if (timer) clearTimeout(timer)
    if (window.$toast) delete window.$toast
})

defineExpose({
    show: showToast,
    dismiss,
})
</script>

<template>
    <div
        aria-live="assertive"
        class="pointer-events-none fixed inset-0 z-50 flex items-start justify-end p-4 sm:p-5"
    >
        <Transition
            enter-active-class="transform ease-out duration-300 transition"
            enter-from-class="translate-y-2 opacity-0 sm:translate-y-0 sm:translate-x-4"
            enter-to-class="translate-y-0 opacity-100 sm:translate-x-0"
            leave-active-class="transition ease-in duration-200"
            leave-from-class="opacity-100 scale-100"
            leave-to-class="opacity-0 scale-95 sm:translate-x-4"
        >
            <div
                v-if="isVisible"
                :class="[
                    'pointer-events-auto w-full max-w-sm sm:max-w-md overflow-hidden rounded-2xl border bg-white shadow-xl shadow-slate-900/10 transition',
                    notification.type === 'success' ? 'border-emerald-200' :
                    notification.type === 'error' ? 'border-rose-200' :
                    'border-blue-200'
                ]"
            >
                <div class="p-4">
                    <div class="flex items-start gap-3">
                        <!-- Icon -->
                        <div
                            :class="[
                                'flex h-9 w-9 shrink-0 items-center justify-center rounded-xl',
                                notification.type === 'success' ? 'bg-emerald-50 text-emerald-600' :
                                notification.type === 'error' ? 'bg-rose-50 text-rose-600' :
                                'bg-blue-50 text-blue-600'
                            ]"
                        >
                            <svg v-if="notification.type === 'success'" class="h-5 w-5" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                                <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M5 13l4 4L19 7" />
                            </svg>
                            <svg v-else-if="notification.type === 'error'" class="h-5 w-5" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                                <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M12 9v2m0 4h.01m-6.938 4h13.856c1.54 0 2.502-1.667 1.732-3L13.732 4c-.77-1.333-2.694-1.333-3.464 0L3.34 16c-.77 1.333.192 3 1.732 3z" />
                            </svg>
                            <svg v-else class="h-5 w-5" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                                <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M13 16h-1v-4h-1m1-4h.01M21 12a9 9 0 11-18 0 9 9 0 0118 0z" />
                            </svg>
                        </div>

                        <!-- Content -->
                        <div class="min-w-0 flex-1 pt-0.5">
                            <p
                                :class="[
                                    'text-xs font-bold leading-tight',
                                    notification.type === 'success' ? 'text-emerald-950' :
                                    notification.type === 'error' ? 'text-rose-950' :
                                    'text-blue-950'
                                ]"
                            >
                                {{ notification.title }}
                            </p>
                            <p class="mt-1 text-xs text-slate-600 leading-relaxed break-words">
                                {{ notification.message }}
                            </p>
                        </div>

                        <!-- Close Button -->
                        <button
                            @click="dismiss"
                            type="button"
                            class="cursor-pointer shrink-0 rounded-lg p-1 text-slate-400 transition hover:bg-slate-100 hover:text-slate-600"
                            title="Tutup Notifikasi"
                        >
                            <svg class="h-4 w-4" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                                <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M6 18L18 6M6 6l12 12" />
                            </svg>
                        </button>
                    </div>
                </div>

                <!-- 5-Second Linear Progress Bar -->
                <div class="h-1 w-full bg-slate-100 overflow-hidden">
                    <div
                        :key="progressKey"
                        :class="[
                            'h-full progress-countdown',
                            notification.type === 'success' ? 'bg-emerald-500' :
                            notification.type === 'error' ? 'bg-rose-500' :
                            'bg-blue-500'
                        ]"
                    ></div>
                </div>
            </div>
        </Transition>
    </div>
</template>

<style scoped>
.progress-countdown {
    width: 100%;
    animation: countdown 5s linear forwards;
}

@keyframes countdown {
    from {
        width: 100%;
    }
    to {
        width: 0%;
    }
}
</style>

