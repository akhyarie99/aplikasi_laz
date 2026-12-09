<script setup>
import { ref } from 'vue';
import { Head, Link } from '@inertiajs/vue3';
import PublicLayout from '@/Layouts/PublicLayout.vue';
import { ArrowLeft, Calendar, Share2, ArrowRight, Check } from 'lucide-vue-next';

const props = defineProps({
    announcement: Object,
});

const copied = ref(false);

async function shareArticle() {
    const shareData = {
        title: props.announcement.title,
        text: props.announcement.excerpt,
        url: window.location.href,
    };

    if (navigator.share) {
        try {
            await navigator.share(shareData);
            return;
        } catch {
            // Fall through to clipboard copy
        }
    }

    navigator.clipboard?.writeText(window.location.href);
    copied.value = true;
    setTimeout(() => {
        copied.value = false;
    }, 2000);
}
</script>

<template>
    <Head :title="announcement.title" />
    <PublicLayout>
        <div class="max-w-4xl mx-auto px-4 sm:px-6 py-6 sm:py-8 space-y-5">
            <Link
                :href="route('public.infos.index')"
                class="inline-flex items-center gap-1.5 text-sm font-bold text-slate-600 dark:text-slate-300 hover:text-blue-600 dark:hover:text-sky-400"
            >
                <ArrowLeft class="w-4 h-4" />
                Kembali ke Info &amp; Kabar
            </Link>

            <article class="bg-white dark:bg-slate-900 rounded-3xl border border-slate-200 dark:border-slate-800 overflow-hidden shadow-xs">
                <div class="relative h-60 sm:h-80 bg-blue-50 dark:bg-slate-800">
                    <img
                        :src="announcement.image_url || '/images/hero-santri.jpg'"
                        :alt="announcement.title"
                        class="w-full h-full object-cover"
                    />
                    <span class="absolute top-4 left-4 px-3 py-1 rounded-full text-xs font-bold bg-white/95 dark:bg-slate-900/90 text-blue-700 dark:text-sky-300 shadow-xs">
                        {{ announcement.category }}
                    </span>
                </div>

                <div class="p-6 sm:p-8 space-y-5">
                    <div class="flex flex-wrap items-center justify-between gap-3">
                        <span class="inline-flex items-center gap-1.5 text-xs text-slate-500 dark:text-slate-400">
                            <Calendar class="w-4 h-4" />
                            {{ announcement.published_at }} WIB
                        </span>
                        <button
                            type="button"
                            @click="shareArticle"
                            class="inline-flex items-center gap-1.5 px-3 py-1.5 rounded-xl bg-slate-100 dark:bg-slate-800 hover:bg-slate-200 text-slate-700 dark:text-slate-200 text-xs font-bold cursor-pointer"
                        >
                            <Check v-if="copied" class="w-3.5 h-3.5 text-emerald-600" />
                            <Share2 v-else class="w-3.5 h-3.5" />
                            {{ copied ? 'Tautan Disalin' : 'Bagikan' }}
                        </button>
                    </div>

                    <h1 class="text-2xl sm:text-3xl font-extrabold text-slate-900 dark:text-white leading-tight">
                        {{ announcement.title }}
                    </h1>

                    <p class="text-sm sm:text-base font-medium text-blue-800 dark:text-sky-300 bg-blue-50/70 dark:bg-slate-800/80 border-l-4 border-blue-600 p-4 rounded-r-xl">
                        {{ announcement.excerpt }}
                    </p>

                    <div class="text-sm sm:text-base text-slate-700 dark:text-slate-300 whitespace-pre-line leading-relaxed">
                        {{ announcement.content }}
                    </div>

                    <div v-if="announcement.cta_url" class="pt-4 border-t border-slate-100 dark:border-slate-800">
                        <Link
                            :href="announcement.cta_url"
                            class="inline-flex items-center gap-2 px-6 py-3.5 rounded-xl bg-blue-600 hover:bg-blue-700 text-white font-bold text-sm shadow-sm transition"
                        >
                            {{ announcement.cta_label || 'Selengkapnya' }}
                            <ArrowRight class="w-4 h-4" />
                        </Link>
                    </div>
                </div>
            </article>
        </div>
    </PublicLayout>
</template>
