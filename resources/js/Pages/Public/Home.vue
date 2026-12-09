<script setup>
import { ref, computed, onMounted, onUnmounted } from 'vue';
import { Head, Link } from '@inertiajs/vue3';
import PublicLayout from '@/Layouts/PublicLayout.vue';
import { formatRupiah, formatNumber, calcPercent } from '@/Utils/formatters';
import {
    Heart,
    Wallet,
    LayoutGrid,
    TrendingUp,
    ArrowRight,
    ChevronLeft,
    ChevronRight,
    Sparkles,
    ShieldCheck,
    Flame,
} from 'lucide-vue-next';

const props = defineProps({
    categories: Array,
    programs: Array,
    featuredPrograms: Array,
    heroSlides: {
        type: Array,
        default: () => [],
    },
    filters: Object,
    stats: Object,
    latestInfos: {
        type: Array,
        default: () => [],
    },
});

const slides = computed(() => {
    if (props.heroSlides?.length) return props.heroSlides;
    const fallbackProg = props.featuredPrograms?.[0] || props.programs?.[0];
    return [
        {
            id: 'default',
            badge_text: 'Program Unggulan',
            title: fallbackProg ? fallbackProg.title : 'Berbagi Kebaikan Menebar Manfaat',
            subtitle: 'Donasi instan tanpa login via QRIS Dinamis & Virtual Account, lengkap dengan E-Kwitansi & doa otomatis.',
            image_url: fallbackProg?.image_url || '/images/hero-santri.jpg',
            cta_label: 'Donasi Sekarang',
            target_url: fallbackProg ? route('programs.show', fallbackProg.slug) : route('programs.index'),
            theme_color: 'blue',
        },
    ];
});

const currentSlideIdx = ref(0);
const sliderPaused = ref(false);
let slideTimer = null;

const activeSlide = computed(() => slides.value[currentSlideIdx.value] || slides.value[0]);

function nextSlide() {
    if (slides.value.length <= 1) return;
    currentSlideIdx.value = (currentSlideIdx.value + 1) % slides.value.length;
}

function prevSlide() {
    if (slides.value.length <= 1) return;
    currentSlideIdx.value = (currentSlideIdx.value - 1 + slides.value.length) % slides.value.length;
}

function slideGradient(theme) {
    if (theme === 'urgent') return 'from-rose-700 via-red-600 to-orange-500';
    if (theme === 'emerald') return 'from-emerald-700 via-teal-600 to-cyan-500';
    if (theme === 'amber') return 'from-amber-600 via-orange-600 to-amber-500';
    return 'from-blue-600 via-blue-700 to-sky-500';
}

function isExternalUrl(url) {
    return /^https?:\/\//i.test(String(url || ''));
}

onMounted(() => {
    slideTimer = setInterval(() => {
        if (!sliderPaused.value && slides.value.length > 1) {
            nextSlide();
        }
    }, 5200);
});

onUnmounted(() => {
    if (slideTimer) clearInterval(slideTimer);
});
</script>

<template>
    <Head title="Berbagi Kebaikan Menebar Manfaat" />
    <PublicLayout>
        <div class="max-w-6xl mx-auto px-4 sm:px-6 py-5 sm:py-8 space-y-6">
            <!-- Greeting & Featured Blue Banner (Mockup Screen 2) -->
            <div class="grid grid-cols-1 lg:grid-cols-12 gap-5 items-stretch">
                <!-- Left: Greeting + Featured Program Banner -->
                <div class="lg:col-span-7 flex flex-col justify-between gap-4">
                    <div class="flex items-center justify-between">
                        <div>
                            <p class="text-xs font-semibold text-slate-500 dark:text-slate-400">Assalamu'alaikum,</p>
                            <h1 class="text-lg sm:text-xl font-extrabold text-slate-900 dark:text-white">
                                Sahabat Dermawan Cilacap
                            </h1>
                        </div>
                        <span class="inline-flex items-center gap-1.5 text-[11px] font-bold px-3 py-1.5 rounded-full bg-blue-100 dark:bg-blue-950 text-blue-700 dark:text-sky-300 border border-blue-200 dark:border-blue-800">
                            <ShieldCheck class="w-3.5 h-3.5" />
                            PSAK 109
                        </span>
                    </div>

                    <!-- Interactive Hero Banner Carousel Slider -->
                    <div
                        class="relative rounded-3xl overflow-hidden shadow-lg min-h-[225px] flex items-center group transition-colors duration-500 bg-gradient-to-br"
                        :class="slideGradient(activeSlide.theme_color)"
                        @mouseenter="sliderPaused = true"
                        @mouseleave="sliderPaused = false"
                    >
                        <img
                            :src="activeSlide.image_url || '/images/hero-santri.jpg'"
                            :alt="activeSlide.title"
                            class="absolute right-0 bottom-0 h-full w-3/5 object-cover object-center opacity-40 sm:opacity-60 [mask-image:linear-gradient(to_left,black_55%,transparent_100%)] transition-all duration-500"
                        />

                        <!-- Whole slide quick click link -->
                        <component
                            :is="isExternalUrl(activeSlide.target_url) ? 'a' : Link"
                            :href="activeSlide.target_url || '/program'"
                            :target="isExternalUrl(activeSlide.target_url) ? '_blank' : undefined"
                            class="relative z-10 p-6 sm:p-7 max-w-md space-y-3 text-white block w-full"
                        >
                            <span
                                :class="[
                                    'inline-flex items-center gap-1 px-2.5 py-1 rounded-full text-[11px] font-bold backdrop-blur',
                                    activeSlide.theme_color === 'urgent'
                                        ? 'bg-white text-rose-700 animate-pulse'
                                        : 'bg-white/20 text-amber-200',
                                ]"
                            >
                                <Flame v-if="activeSlide.theme_color === 'urgent'" class="w-3 h-3" />
                                <Sparkles v-else class="w-3 h-3" />
                                {{ activeSlide.badge_text }}
                            </span>
                            <h2 class="text-xl sm:text-2xl font-extrabold leading-snug drop-shadow-xs">
                                {{ activeSlide.title }}
                            </h2>
                            <p class="text-xs sm:text-sm text-white/90 line-clamp-2">
                                {{ activeSlide.subtitle }}
                            </p>
                            <div class="pt-1">
                                <span class="inline-flex items-center gap-2 px-5 py-2.5 rounded-xl bg-amber-400 hover:bg-amber-300 text-slate-900 font-extrabold text-xs sm:text-sm shadow-sm transition">
                                    {{ activeSlide.cta_label || 'Donasi Sekarang' }}
                                    <ArrowRight class="w-4 h-4" />
                                </span>
                            </div>
                        </component>

                        <!-- Prev / Dots / Next Compact Pill Bar (never overlaps slide text) -->
                        <div
                            v-if="slides.length > 1"
                            class="absolute bottom-3.5 right-4 z-20 flex items-center gap-1.5 bg-slate-950/35 backdrop-blur-xs px-2 py-1 rounded-full"
                        >
                            <button
                                type="button"
                                @click.stop="prevSlide"
                                aria-label="Slide sebelumnya"
                                class="w-6 h-6 rounded-full hover:bg-white/20 text-white flex items-center justify-center transition cursor-pointer"
                            >
                                <ChevronLeft class="w-3.5 h-3.5" />
                            </button>

                            <div class="flex items-center gap-1.5 px-1">
                                <button
                                    v-for="(sl, idx) in slides"
                                    :key="sl.id"
                                    type="button"
                                    @click.stop="currentSlideIdx = idx"
                                    :aria-label="`Pilih slide ${idx + 1}`"
                                    :class="[
                                        'h-2 rounded-full transition-all cursor-pointer',
                                        currentSlideIdx === idx ? 'w-5 bg-amber-400' : 'w-2 bg-white/55 hover:bg-white',
                                    ]"
                                />
                            </div>

                            <button
                                type="button"
                                @click.stop="nextSlide"
                                aria-label="Slide berikutnya"
                                class="w-6 h-6 rounded-full hover:bg-white/20 text-white flex items-center justify-center transition cursor-pointer"
                            >
                                <ChevronRight class="w-3.5 h-3.5" />
                            </button>
                        </div>
                    </div>
                </div>

                <!-- Right: 2x2 Colored Metric Grid (Mockup Screen 2) -->
                <div class="lg:col-span-5 grid grid-cols-2 gap-3.5 content-end">
                    <div class="rounded-2xl p-4 bg-blue-50 dark:bg-blue-950/50 border border-blue-200/80 dark:border-blue-800/80 shadow-xs flex flex-col justify-between">
                        <div class="w-10 h-10 rounded-xl bg-blue-600 text-white flex items-center justify-center mb-3 shadow-xs">
                            <Heart class="w-5 h-5" />
                        </div>
                        <div>
                            <span class="block text-xs font-semibold text-blue-800 dark:text-sky-300">Donatur</span>
                            <span class="text-lg sm:text-xl font-extrabold text-slate-900 dark:text-white">
                                {{ formatNumber(stats.total_donors) }}
                            </span>
                        </div>
                    </div>

                    <div class="rounded-2xl p-4 bg-emerald-50 dark:bg-emerald-950/50 border border-emerald-200/80 dark:border-emerald-800/80 shadow-xs flex flex-col justify-between">
                        <div class="w-10 h-10 rounded-xl bg-emerald-600 text-white flex items-center justify-center mb-3 shadow-xs">
                            <Wallet class="w-5 h-5" />
                        </div>
                        <div>
                            <span class="block text-xs font-semibold text-emerald-800 dark:text-emerald-300">Donasi</span>
                            <span class="text-base sm:text-lg font-extrabold text-slate-900 dark:text-white truncate block">
                                {{ formatRupiah(stats.total_collected) }}
                            </span>
                        </div>
                    </div>

                    <div class="rounded-2xl p-4 bg-amber-50 dark:bg-amber-950/50 border border-amber-200/80 dark:border-amber-800/80 shadow-xs flex flex-col justify-between">
                        <div class="w-10 h-10 rounded-xl bg-amber-500 text-white flex items-center justify-center mb-3 shadow-xs">
                            <LayoutGrid class="w-5 h-5" />
                        </div>
                        <div>
                            <span class="block text-xs font-semibold text-amber-800 dark:text-amber-300">Program</span>
                            <span class="text-lg sm:text-xl font-extrabold text-slate-900 dark:text-white">
                                {{ formatNumber(stats.total_programs) }} Aktif
                            </span>
                        </div>
                    </div>

                    <Link
                        :href="route('public.reports')"
                        class="rounded-2xl p-4 bg-purple-50 dark:bg-purple-950/50 border border-purple-200/80 dark:border-purple-800/80 shadow-xs flex flex-col justify-between hover:border-purple-400 transition"
                    >
                        <div class="w-10 h-10 rounded-xl bg-purple-600 text-white flex items-center justify-center mb-3 shadow-xs">
                            <TrendingUp class="w-5 h-5" />
                        </div>
                        <div>
                            <span class="block text-xs font-semibold text-purple-800 dark:text-purple-300">Tersalurkan</span>
                            <span class="text-base sm:text-lg font-extrabold text-slate-900 dark:text-white truncate block">
                                {{ formatRupiah(stats.total_disbursed) }}
                            </span>
                        </div>
                    </Link>
                </div>
            </div>

            <!-- Program Unggulan Section & Kategori Akad -->
            <section class="space-y-4">
                <div class="flex flex-col sm:flex-row sm:items-center justify-between gap-2">
                    <div>
                        <h2 class="text-base sm:text-lg font-extrabold text-slate-900 dark:text-white">
                            Program Unggulan Kebaikan
                        </h2>
                        <p class="text-[11px] sm:text-xs text-slate-500 dark:text-slate-400">
                            Pilih kategori akad zakat, infak, sedekah, atau wakaf sesuai niat Anda.
                        </p>
                    </div>
                    <Link
                        :href="route('programs.index')"
                        class="inline-flex items-center gap-1 text-xs font-bold text-blue-600 dark:text-sky-400 hover:underline self-start sm:self-center shrink-0"
                    >
                        Lihat Semua
                        <ChevronRight class="w-4 h-4" />
                    </Link>
                </div>

                <!-- Category Quick Chips directly attached to Programs -->
                <div class="flex flex-wrap items-center gap-2">
                    <Link
                        :href="route('programs.index')"
                        class="px-3.5 py-1.5 rounded-full text-xs font-bold bg-blue-600 text-white shadow-xs whitespace-nowrap"
                    >
                        Semua Akad
                    </Link>
                    <Link
                        v-for="cat in categories"
                        :key="cat.id"
                        :href="route('programs.index', { category_id: cat.id })"
                        class="px-3.5 py-1.5 rounded-full text-xs font-bold bg-white dark:bg-slate-900 text-slate-700 dark:text-slate-200 border border-slate-200 dark:border-slate-800 hover:border-blue-400 hover:text-blue-600 whitespace-nowrap transition"
                    >
                        {{ cat.name }}
                    </Link>
                </div>

                <div class="grid grid-cols-1 sm:grid-cols-2 lg:grid-cols-3 gap-5">
                    <article
                        v-for="program in programs"
                        :key="program.id"
                        class="bg-white dark:bg-slate-900 rounded-2xl border border-slate-200/90 dark:border-slate-800 shadow-xs hover:shadow-md transition overflow-hidden flex flex-col"
                    >
                        <div class="relative h-40 bg-gradient-to-br from-blue-600 to-sky-500">
                            <img
                                :src="program.image_url || '/images/mosque-bg.jpg'"
                                :alt="program.title"
                                class="w-full h-full object-cover"
                            />
                            <div class="absolute inset-0 bg-gradient-to-t from-slate-900/65 via-transparent to-transparent"></div>
                            <span class="absolute top-3 left-3 px-2.5 py-1 rounded-full text-[11px] font-bold bg-white/95 dark:bg-slate-900/90 text-blue-700 dark:text-sky-300 shadow-xs">
                                {{ program.category?.name }}
                            </span>
                            <span class="absolute bottom-2.5 left-3 text-[11px] font-mono font-bold text-white/90">
                                {{ program.code }}
                            </span>
                        </div>

                        <div class="p-4 sm:p-5 flex-1 flex flex-col justify-between space-y-4">
                            <div>
                                <h3 class="font-bold text-base text-slate-900 dark:text-white mb-1 line-clamp-1">
                                    {{ program.title }}
                                </h3>
                                <p class="text-xs text-slate-600 dark:text-slate-400 line-clamp-2 leading-relaxed">
                                    {{ program.description }}
                                </p>
                            </div>

                            <div class="space-y-3">
                                <div>
                                    <div class="flex justify-between items-baseline text-xs mb-1.5">
                                        <span class="font-bold text-blue-700 dark:text-sky-400">
                                            {{ formatRupiah(program.collected_amount) }}
                                        </span>
                                        <span class="font-bold text-emerald-600 dark:text-emerald-400">
                                            {{ calcPercent(program.collected_amount, program.target_amount) }}%
                                        </span>
                                    </div>
                                    <div class="w-full h-2 bg-slate-100 dark:bg-slate-800 rounded-full overflow-hidden">
                                        <div
                                            class="h-full bg-gradient-to-r from-blue-600 to-emerald-500 rounded-full transition-all duration-500"
                                            :style="{ width: calcPercent(program.collected_amount, program.target_amount) + '%' }"
                                        ></div>
                                    </div>
                                    <div class="flex justify-between text-[11px] text-slate-500 dark:text-slate-400 mt-1.5">
                                        <span>{{ formatNumber(program.donor_count) }} Donatur</span>
                                        <span>Target {{ formatRupiah(program.target_amount) }}</span>
                                    </div>
                                </div>

                                <Link
                                    :href="route('programs.show', program.slug)"
                                    class="w-full inline-flex items-center justify-center gap-1.5 px-4 py-2.5 rounded-xl bg-blue-600 hover:bg-blue-700 text-white font-bold text-xs sm:text-sm transition shadow-xs"
                                >
                                    Donasi Sekarang
                                    <ArrowRight class="w-4 h-4" />
                                </Link>
                            </div>
                        </div>
                    </article>
                </div>
            </section>

            <!-- Pojok Ibadah & Layanan Umat (Compact App-Grid Style below Program Unggulan) -->
            <section class="bg-white dark:bg-slate-900 rounded-3xl border border-slate-200/90 dark:border-slate-800 p-4 sm:p-5 shadow-xs space-y-3.5">
                <div class="flex items-center justify-between gap-2">
                    <div>
                        <h2 class="text-sm sm:text-base font-extrabold text-slate-900 dark:text-white">
                            Pojok Ibadah &amp; Layanan Umat
                        </h2>
                        <p class="hidden sm:block text-xs text-slate-500 dark:text-slate-400">
                            Layanan harian gratis untuk sahabat dermawan: sholat, mengaji, hitung zakat, kiblat &amp; kemitraan.
                        </p>
                    </div>
                    <Link :href="route('public.ibadah')" class="text-xs font-bold text-blue-600 dark:text-sky-400 hover:underline whitespace-nowrap">
                        Buka Semua →
                    </Link>
                </div>

                <div class="grid grid-cols-4 gap-2 sm:gap-3">
                    <Link
                        :href="route('public.ibadah', { tab: 'sholat' })"
                        class="p-2 sm:p-3 rounded-2xl bg-sky-50/80 dark:bg-sky-950/30 border border-sky-200/80 dark:border-sky-800/40 hover:border-blue-400 transition text-center sm:text-left flex flex-col items-center sm:items-start gap-1"
                    >
                        <span class="text-xl sm:text-lg leading-none">🕌</span>
                        <span class="text-[11px] sm:text-xs font-extrabold text-blue-800 dark:text-sky-300 leading-tight">Jadwal Sholat</span>
                        <span class="hidden sm:block text-[11px] text-slate-600 dark:text-slate-400">Imsakiyah &amp; Pengingat</span>
                    </Link>
                    <Link
                        :href="route('public.ibadah', { tab: 'quran' })"
                        class="p-2 sm:p-3 rounded-2xl bg-emerald-50/80 dark:bg-emerald-950/30 border border-emerald-200/80 dark:border-emerald-800/40 hover:border-emerald-400 transition text-center sm:text-left flex flex-col items-center sm:items-start gap-1"
                    >
                        <span class="text-xl sm:text-lg leading-none">📖</span>
                        <span class="text-[11px] sm:text-xs font-extrabold text-emerald-800 dark:text-emerald-300 leading-tight">Al-Qur'an</span>
                        <span class="hidden sm:block text-[11px] text-slate-600 dark:text-slate-400">30 Juz &amp; Murottal</span>
                    </Link>
                    <Link
                        :href="route('public.ibadah', { tab: 'hafalan' })"
                        class="p-2 sm:p-3 rounded-2xl bg-amber-50/80 dark:bg-amber-950/30 border border-amber-200/80 dark:border-amber-800/40 hover:border-amber-400 transition text-center sm:text-left flex flex-col items-center sm:items-start gap-1"
                    >
                        <span class="text-xl sm:text-lg leading-none">🤲</span>
                        <span class="text-[11px] sm:text-xs font-extrabold text-amber-800 dark:text-amber-300 leading-tight">Hafalan</span>
                        <span class="hidden sm:block text-[11px] text-slate-600 dark:text-slate-400">Juz 30 &amp; Dzikir</span>
                    </Link>
                    <Link
                        :href="route('public.ibadah', { tab: 'pustaka' })"
                        class="p-2 sm:p-3 rounded-2xl bg-indigo-50/80 dark:bg-indigo-950/30 border border-indigo-200/80 dark:border-indigo-800/40 hover:border-indigo-400 transition text-center sm:text-left flex flex-col items-center sm:items-start gap-1"
                    >
                        <span class="text-xl sm:text-lg leading-none">📚</span>
                        <span class="text-[11px] sm:text-xs font-extrabold text-indigo-800 dark:text-indigo-300 leading-tight">Pustaka</span>
                        <span class="hidden sm:block text-[11px] text-slate-600 dark:text-slate-400">E-Book &amp; Tausyiah</span>
                    </Link>
                    <Link
                        :href="route('public.zakat')"
                        class="p-2 sm:p-3 rounded-2xl bg-blue-50/80 dark:bg-blue-950/30 border border-blue-200/80 dark:border-blue-800/40 hover:border-blue-400 transition text-center sm:text-left flex flex-col items-center sm:items-start gap-1"
                    >
                        <span class="text-xl sm:text-lg leading-none">🧮</span>
                        <span class="text-[11px] sm:text-xs font-extrabold text-blue-800 dark:text-sky-300 leading-tight">Hitung Zakat</span>
                        <span class="hidden sm:block text-[11px] text-slate-600 dark:text-slate-400">Maal, Profesi &amp; Emas</span>
                    </Link>
                    <Link
                        :href="route('public.partners')"
                        class="p-2 sm:p-3 rounded-2xl bg-teal-50/80 dark:bg-teal-950/30 border border-teal-200/80 dark:border-teal-800/40 hover:border-teal-400 transition text-center sm:text-left flex flex-col items-center sm:items-start gap-1"
                    >
                        <span class="text-xl sm:text-lg leading-none">🤝</span>
                        <span class="text-[11px] sm:text-xs font-extrabold text-teal-800 dark:text-teal-300 leading-tight">Kemitraan</span>
                        <span class="hidden sm:block text-[11px] text-slate-600 dark:text-slate-400">UMKM &amp; Promo Donatur</span>
                    </Link>
                    <Link
                        :href="route('public.ibadah', { tab: 'kiblat' })"
                        class="p-2 sm:p-3 rounded-2xl bg-rose-50/80 dark:bg-rose-950/30 border border-rose-200/80 dark:border-rose-800/40 hover:border-rose-400 transition text-center sm:text-left flex flex-col items-center sm:items-start gap-1"
                    >
                        <span class="text-xl sm:text-lg leading-none">🧭</span>
                        <span class="text-[11px] sm:text-xs font-extrabold text-rose-800 dark:text-rose-300 leading-tight">Arah Kiblat</span>
                        <span class="hidden sm:block text-[11px] text-slate-600 dark:text-slate-400">GPS &amp; Puasa Sunnah</span>
                    </Link>
                    <Link
                        :href="route('donor.portal')"
                        class="p-2 sm:p-3 rounded-2xl bg-violet-50/80 dark:bg-violet-950/30 border border-violet-200/80 dark:border-violet-800/40 hover:border-violet-400 transition text-center sm:text-left flex flex-col items-center sm:items-start gap-1"
                    >
                        <span class="text-xl sm:text-lg leading-none">🎯</span>
                        <span class="text-[11px] sm:text-xs font-extrabold text-violet-800 dark:text-violet-300 leading-tight">Portal Saya</span>
                        <span class="hidden sm:block text-[11px] text-slate-600 dark:text-slate-400">Target &amp; E-Kwitansi</span>
                    </Link>
                </div>
            </section>

            <!-- Info & Kabar Terkini Section -->
            <section v-if="latestInfos && latestInfos.length > 0" class="space-y-4">
                <div class="flex items-center justify-between">
                    <h2 class="text-base sm:text-lg font-extrabold text-slate-900 dark:text-white">
                        Info &amp; Kabar Terkini
                    </h2>
                    <Link
                        :href="route('public.infos.index')"
                        class="inline-flex items-center gap-1 text-xs font-bold text-blue-600 dark:text-sky-400 hover:underline"
                    >
                        Lihat Semua
                        <ChevronRight class="w-4 h-4" />
                    </Link>
                </div>

                <div class="grid grid-cols-1 md:grid-cols-3 gap-4">
                    <Link
                        v-for="info in latestInfos"
                        :key="info.id"
                        :href="route('public.infos.show', info.slug)"
                        class="bg-white dark:bg-slate-900 rounded-2xl border border-slate-200 dark:border-slate-800 p-4 shadow-xs hover:shadow-md transition flex gap-3.5 items-center"
                    >
                        <img
                            :src="info.image_url || '/images/hero-santri.jpg'"
                            :alt="info.title"
                            class="w-20 h-20 rounded-xl object-cover shrink-0 bg-blue-50 dark:bg-slate-800"
                        />
                        <div class="min-w-0 space-y-1">
                            <span class="text-[10px] font-bold px-2 py-0.5 rounded-full bg-blue-50 dark:bg-blue-950 text-blue-700 dark:text-sky-300">
                                {{ info.category }}
                            </span>
                            <h3 class="font-bold text-sm text-slate-900 dark:text-white line-clamp-1">{{ info.title }}</h3>
                            <p class="text-xs text-slate-500 dark:text-slate-400 line-clamp-2">{{ info.excerpt }}</p>
                        </div>
                    </Link>
                </div>
            </section>
        </div>
    </PublicLayout>
</template>
