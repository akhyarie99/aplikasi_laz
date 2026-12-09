<script setup>
import { computed } from 'vue';
import { usePage } from '@inertiajs/vue3';

const props = defineProps({
    sizeClass: {
        type: String,
        default: 'w-9 h-9',
    },
    src: {
        type: String,
        default: null,
    },
    forceDefault: {
        type: Boolean,
        default: false,
    },
});

const page = usePage();
const logoUrl = computed(() => (props.forceDefault ? null : (props.src || page.props.institution?.logo_url || null)));
const brandName = computed(() => page.props.institution?.brand_name || 'LAZ Al Azhar');
</script>

<template>
    <div :class="[sizeClass, 'shrink-0 inline-flex items-center justify-center overflow-hidden rounded-xl']">
        <img
            v-if="logoUrl"
            :src="logoUrl"
            :alt="brandName"
            class="w-full h-full object-contain"
        />
        <svg v-else viewBox="0 0 64 64" fill="none" xmlns="http://www.w3.org/2000/svg" class="w-full h-full">
            <path
                d="M32 4C23 11 10 18 10 34V54C10 56.2091 11.7909 58 14 58H50C52.2091 58 54 56.2091 54 54V34C54 18 41 11 32 4Z"
                class="fill-blue-700 dark:fill-blue-600"
            />
            <path
                d="M32 10C25 15.5 16 21 16 34V52H48V34C48 21 39 15.5 32 10Z"
                class="fill-white dark:fill-slate-900"
            />
            <path
                d="M21 48C21 41.9249 25.9249 37 32 37C38.0751 37 43 41.9249 43 48H21Z"
                class="fill-amber-400"
            />
            <path
                d="M32 20L33.7 23.8L37.8 24.3L34.7 27.1L35.5 31.2L32 29.2L28.5 31.2L29.3 27.1L26.2 24.3L30.3 23.8L32 20Z"
                class="fill-amber-400"
            />
            <rect x="30.5" y="33" width="3" height="5" rx="1.5" class="fill-blue-700 dark:fill-blue-400" />
        </svg>
    </div>
</template>
