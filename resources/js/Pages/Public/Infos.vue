<script setup>
import { Head, Link, router } from '@inertiajs/vue3';
import PublicLayout from '@/Layouts/PublicLayout.vue';
import { Newspaper, ArrowRight, Calendar } from 'lucide-vue-next';

defineProps({
    announcements: Array,
    categories: Array,
    selectedCategory: String,
});

function selectCategory(cat) {
    router.get(
        route('public.infos.index'),
        { category: cat || undefined },
        { preserveState: true, replace: true }
    );
}
</script>

<template>
    <Head title="Info & Kabar Terkini" />
    <PublicLayout>
        <div class="max-w-6xl mx-auto px-4 sm:px-6 py-6 sm:py-8 space-y-6">
            <div>
                <h1 class="text-xl sm:text-2xl font-extrabold text-slate-900 dark:text-white">Info &amp; Kabar Kebaikan</h1>
                <p class="text-xs sm:text-sm text-slate-500 dark:text-slate-400">
                    Berita penyaluran, agenda kajian, serta pengumuman resmi LAZ Al Azhar Cilacap
                </p>
            </div>

            <div v-if="categories.length > 0" class="flex items-center gap-2 overflow-x-auto pb-1">
                <button
                    type="button"
                    @click="selectCategory('')"
                    :class="[
                        'px-4 py-2 rounded-full text-xs font-bold whitespace-nowrap cursor-pointer transition',
                        !selectedCategory
                            ? 'bg-blue-600 text-white shadow-xs'
                            : 'bg-white dark:bg-slate-900 text-slate-600 dark:text-slate-300 border border-slate-200 dark:border-slate-800',
                    ]"
                >
                    Semua
                </button>
                <button
                    v-for="cat in categories"
                    :key="cat"
                    type="button"
                    @click="selectCategory(cat)"
                    :class="[
                        'px-4 py-2 rounded-full text-xs font-bold whitespace-nowrap cursor-pointer transition',
                        selectedCategory === cat
                            ? 'bg-blue-600 text-white shadow-xs'
                            : 'bg-white dark:bg-slate-900 text-slate-600 dark:text-slate-300 border border-slate-200 dark:border-slate-800',
                    ]"
                >
                    {{ cat }}
                </button>
            </div>

            <div v-if="announcements.length === 0" class="bg-white dark:bg-slate-900 rounded-2xl border border-slate-200 dark:border-slate-800 p-12 text-center space-y-2">
                <Newspaper class="w-10 h-10 text-slate-300 dark:text-slate-600 mx-auto" />
                <p class="text-sm text-slate-500 dark:text-slate-400">Belum ada kabar atau pengumuman terbaru.</p>
            </div>

            <div v-else class="grid grid-cols-1 sm:grid-cols-2 lg:grid-cols-3 gap-5">
                <Link
                    v-for="item in announcements"
                    :key="item.id"
                    :href="route('public.infos.show', item.slug)"
                    class="bg-white dark:bg-slate-900 rounded-2xl border border-slate-200 dark:border-slate-800 overflow-hidden shadow-xs hover:shadow-md transition flex flex-col group"
                >
                    <div class="relative h-44 bg-blue-50 dark:bg-slate-800">
                        <img
                            :src="item.image_url || '/images/hero-santri.jpg'"
                            :alt="item.title"
                            class="w-full h-full object-cover group-hover:scale-105 transition duration-300"
                        />
                        <span class="absolute top-3 left-3 px-2.5 py-1 rounded-full text-[11px] font-bold bg-white/95 dark:bg-slate-900/90 text-blue-700 dark:text-sky-300">
                            {{ item.category }}
                        </span>
                    </div>
                    <div class="p-5 flex-1 flex flex-col justify-between space-y-3">
                        <div class="space-y-1.5">
                            <div class="flex items-center gap-1.5 text-[11px] text-slate-400">
                                <Calendar class="w-3.5 h-3.5" />
                                {{ item.published_at }}
                            </div>
                            <h2 class="font-bold text-base text-slate-900 dark:text-white line-clamp-2">{{ item.title }}</h2>
                            <p class="text-xs text-slate-600 dark:text-slate-400 line-clamp-2 leading-relaxed">{{ item.excerpt }}</p>
                        </div>
                        <span class="inline-flex items-center gap-1 text-xs font-bold text-blue-600 dark:text-sky-400">
                            Baca Selengkapnya <ArrowRight class="w-3.5 h-3.5" />
                        </span>
                    </div>
                </Link>
            </div>
        </div>
    </PublicLayout>
</template>
