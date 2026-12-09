<script setup>
import { ref, watch, onUnmounted } from 'vue';
import { usePage } from '@inertiajs/vue3';
import { CheckCircle2, AlertCircle, X } from 'lucide-vue-next';

defineProps({
    wrapperClass: {
        type: String,
        default: '',
    },
});

const page = usePage();

const visible = ref(false);
const message = ref('');
const type = ref('success');

let hideTimer = null;

function show(newType, newMessage) {
    clearTimeout(hideTimer);
    type.value = newType;
    message.value = newMessage;
    visible.value = true;

    hideTimer = setTimeout(() => {
        visible.value = false;
    }, 4000);
}

function dismiss() {
    clearTimeout(hideTimer);
    visible.value = false;
}

watch(
    () => [page.props.flash?.success, page.props.flash?.error],
    ([successMsg, errorMsg]) => {
        if (errorMsg) {
            show('error', errorMsg);
        } else if (successMsg) {
            show('success', successMsg);
        }
    },
    { immediate: true }
);

onUnmounted(() => {
    clearTimeout(hideTimer);
});
</script>

<template>
    <Transition
        enter-active-class="transition ease-out duration-200"
        enter-from-class="opacity-0 -translate-y-2"
        enter-to-class="opacity-100 translate-y-0"
        leave-active-class="transition ease-in duration-200"
        leave-from-class="opacity-100 translate-y-0"
        leave-to-class="opacity-0 -translate-y-2"
    >
        <div v-if="visible && message" :class="wrapperClass">
            <div
                :class="[
                    'px-4 py-3 rounded-2xl text-sm font-medium border flex items-center justify-between gap-3 shadow-xs',
                    type === 'error'
                        ? 'bg-red-50 dark:bg-red-950/70 border-red-200 dark:border-red-800 text-red-700 dark:text-red-300'
                        : 'bg-emerald-50 dark:bg-emerald-950/70 border-emerald-200 dark:border-emerald-800 text-emerald-800 dark:text-emerald-300',
                ]"
            >
                <div class="flex items-center gap-2.5">
                    <AlertCircle v-if="type === 'error'" class="w-4 h-4 shrink-0" />
                    <CheckCircle2 v-else class="w-4 h-4 shrink-0" />
                    <span>{{ message }}</span>
                </div>
                <button
                    type="button"
                    @click="dismiss"
                    aria-label="Tutup notifikasi"
                    class="p-1 rounded-lg opacity-70 hover:opacity-100 transition cursor-pointer shrink-0"
                >
                    <X class="w-4 h-4" />
                </button>
            </div>
        </div>
    </Transition>
</template>
