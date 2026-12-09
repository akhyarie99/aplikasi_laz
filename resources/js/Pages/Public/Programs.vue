<script setup>
import { ref, watch } from 'vue';
import { Head, Link, router } from '@inertiajs/vue3';
import PublicLayout from '@/Layouts/PublicLayout.vue';
import { formatRupiah, calcPercent } from '@/Utils/formatters';
import { Search, ArrowRight } from 'lucide-vue-next';

const props = defineProps({
    categories: Array,
    programs: Array,
    filters: Object,
});

const selectedCategory = ref(props.filters?.category_id || null);
const searchQuery = ref(props.filters?.search || '');

let searchTimeout = null;
function applyFilters() {
    router.get(
        route('programs.index'),
        {
            category_id: selectedCategory.value || undefined,
            search: searchQuery.value || undefined,
        },
        {
            preserveState: true,
            preserveScroll: true,
            replace: true,
        }
    );
}

function selectCategory(id) {
    selectedCategory.value = id;
    applyFilters();
}

watch(searchQuery, () => {
    clearTimeout(searchTimeout);
    searchTimeout = setTimeout(() => {
        applyFilters();
    }, 350);
});
</script>

<template>
    <Head title="Program Kebaikan" />
    <PublicLayout>
        <div class="max-w-6xl mx-auto px-4 sm:px-6 py-6 sm:py-8 space-y-6">
            <div class="flex flex-col md:flex-row md:items-center justify-between gap-4">
                <div>
                    <h1 class="text-xl sm:text-2xl font-extrabold text-slate-900 dark:text-white">Program Kebaikan</h1>
                    <p class="text-xs sm:text-sm text-slate-500 dark:text-slate-400">
                        Pilih program ZISWAF &amp; kemanusiaan terpisah sesuai akad syariah
                    </p>
                </div>
                <div class="relative w-full md:w-72">
                    <Search class="w-4 h-4 text-slate-400 absolute left-3.5 top-1/2 -translate-y-1/2" />
                    <input
                        v-model="searchQuery"
                        type="text"
                        placeholder="Cari program kebaikan..."
                        class="w-full pl-10 pr-4 py-2.5 text-sm bg-white dark:bg-slate-900 text-slate-900 dark:text-white border border-slate-200 dark:border-slate-700 rounded-xl focus:outline-none focus:ring-2 focus:ring-blue-600"
                    />
                </div>
            </div>

            <!-- Category Pills -->
            <div class="flex items-center gap-2 overflow-x-auto pb-1">
                <button
                    type="button"
                    @click="selectCategory(null)"
                    :class="[
                        'px-4 py-2 rounded-full text-xs sm:text-sm font-bold whitespace-nowrap transition cursor-pointer',
                        !selectedCategory
                            ? 'bg-blue-600 text-white shadow-xs'
                            : 'bg-white dark:bg-slate-900 text-slate-600 dark:text-slate-300 border border-slate-200 dark:border-slate-800 hover:border-blue-400',
                    ]"
                >
                    Semua
                </button>
                <button
                    v-for="cat in categories"
                    :key="cat.id"
                    type="button"
                    @click="selectCategory(cat.id)"
                    :class="[
                        'px-4 py-2 rounded-full text-xs sm:text-sm font-bold whitespace-nowrap transition cursor-pointer',
                        selectedCategory === cat.id
                            ? 'bg-blue-600 text-white shadow-xs'
                            : 'bg-white dark:bg-slate-900 text-slate-600 dark:text-slate-300 border border-slate-200 dark:border-slate-800 hover:border-blue-400',
                    ]"
                >
                    {{ cat.name }}
                </button>
            </div>

            <!-- Horizontal Cards (Mockup Screen 3) -->
            <div v-if="programs.length === 0" class="bg-white dark:bg-slate-900 rounded-2xl border border-slate-200 dark:border-slate-800 p-12 text-center">
                <p class="text-slate-500 dark:text-slate-400 font-medium">Tidak ada program yang sesuai pencarian.</p>
            </div>

            <div v-else class="grid grid-cols-1 md:grid-cols-2 gap-4">
                <Link
                    v-for="program in programs"
                    :key="program.id"
                    :href="route('programs.show', program.slug)"
                    class="bg-white dark:bg-slate-900 rounded-2xl border border-slate-200 dark:border-slate-800 p-4 shadow-xs hover:shadow-md hover:border-blue-300 dark:hover:border-blue-700 transition flex gap-4 items-center group"
                >
                    <div class="w-24 h-24 sm:w-28 sm:h-28 rounded-xl overflow-hidden shrink-0 bg-blue-100 dark:bg-slate-800">
                        <img
                            :src="program.image_url || '/images/mosque-bg.jpg'"
                            :alt="program.title"
                            class="w-full h-full object-cover group-hover:scale-105 transition duration-300"
                        />
                    </div>
                    <div class="flex-1 min-w-0 space-y-2">
                        <div class="flex items-center justify-between gap-2">
                            <span class="text-[10px] font-bold px-2 py-0.5 rounded-full bg-blue-50 dark:bg-blue-950 text-blue-700 dark:text-sky-300">
                                {{ program.category?.name }}
                            </span>
                            <span class="text-xs font-extrabold text-blue-600 dark:text-sky-400">
                                {{ calcPercent(program.collected_amount, program.target_amount) }}%
                            </span>
                        </div>
                        <h3 class="font-bold text-sm sm:text-base text-slate-900 dark:text-white truncate">
                            {{ program.title }}
                        </h3>
                        <p class="text-xs text-slate-500 dark:text-slate-400 line-clamp-1">
                            {{ program.description }}
                        </p>
                        <div class="w-full h-2 bg-slate-100 dark:bg-slate-800 rounded-full overflow-hidden">
                            <div
                                class="h-full bg-gradient-to-r from-blue-600 to-emerald-500 rounded-full"
                                :style="{ width: calcPercent(program.collected_amount, program.target_amount) + '%' }"
                            ></div>
                        </div>
                        <div class="flex items-center justify-between text-[11px] font-semibold">
                            <span class="text-slate-900 dark:text-white">
                                {{ formatRupiah(program.collected_amount) }}
                                <span class="text-slate-400 font-normal">/ {{ formatRupiah(program.target_amount) }}</span>
                            </span>
                            <span class="text-blue-600 dark:text-sky-400 inline-flex items-center gap-0.5 font-bold">
                                Donasi <ArrowRight class="w-3 h-3" />
                            </span>
                        </div>
                    </div>
                </Link>
            </div>
        </div>
    </PublicLayout>
</template>
