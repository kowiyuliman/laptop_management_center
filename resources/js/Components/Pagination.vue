<script setup>
import { Link } from '@inertiajs/vue3';

defineProps({
    links: {
        type: Array,
        required: true,
    },
});
</script>

<template>
    <div v-if="links && links.length > 3" class="flex flex-wrap items-center justify-between gap-2 pt-2">
        <div class="flex items-center gap-1">
            <template v-for="(link, key) in links" :key="key">
                <div
                    v-if="link.url === null"
                    class="px-3 py-1.5 text-xs text-slate-400 border border-slate-200 rounded-lg select-none bg-slate-50"
                    v-html="link.label"
                />
                <Link
                    v-else
                    :href="link.url"
                    :class="[
                        'px-3 py-1.5 text-xs font-medium rounded-lg border transition select-none',
                        link.active
                            ? 'bg-blue-600 text-white border-blue-600 shadow-2xs font-semibold'
                            : 'bg-white text-slate-700 border-slate-200 hover:bg-slate-50 hover:text-slate-900'
                    ]"
                    v-html="link.label"
                    preserve-scroll
                />
            </template>
        </div>
    </div>
</template>

