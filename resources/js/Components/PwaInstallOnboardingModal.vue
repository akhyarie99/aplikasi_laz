<script setup>
import { ref, computed } from 'vue';
import { Link, usePage } from '@inertiajs/vue3';
import { usePwaAndPush } from '@/Composables/usePwaAndPush';
import LazLogo from '@/Components/LazLogo.vue';
import {
    Download,
    Sparkles,
    BellRing,
    BookOpen,
    HeartHandshake,
    Store,
    ShieldCheck,
    Smartphone,
    Share,
    MoreVertical,
    X,
    CheckCircle2,
    ArrowLeft,
} from 'lucide-vue-next';

const page = usePage();
const institution = computed(() => page.props.institution || {
    brand_name: 'LAZ Al Azhar',
    brand_subtitle: 'Perwakilan Cilacap',
    name: 'LAZ Al Azhar Perwakilan Cilacap',
});

const {
    isInstalled,
    hasNativePrompt,
    isSecureOrigin,
    browserPlatform,
    onboardingOpen,
    installGuideStepOpen,
    onboardingSnoozed,
    openOnboarding,
    snoozeOnboarding,
    promptInstall,
    pushSupported,
    webpushEnabled,
    isPushSubscribed,
} = usePwaAndPush();

const alsoSubscribePush = ref(true);
</script>

<template>
    <!-- 1. Persistent Subtle Install Ribbon when user snoozed onboarding & not yet installed -->
    <div
        v-if="!isInstalled && onboardingSnoozed && !onboardingOpen"
        class="bg-gradient-to-r from-blue-700 via-blue-600 to-sky-600 text-white border-b border-blue-500/40"
    >
        <div class="max-w-6xl mx-auto px-4 sm:px-6 py-2 flex items-center justify-between gap-3 text-xs">
            <div class="flex items-center gap-2 min-w-0">
                <Smartphone class="w-4 h-4 text-amber-300 shrink-0" />
                <p class="truncate font-medium">
                    <strong class="font-extrabold">Pasang Aplikasi {{ institution.brand_name }}</strong>
                    <span class="hidden sm:inline text-sky-100"> — Pengingat Sholat, Dzikir Pagi/Petang, Al-Qur'an, promo kemitraan usaha &amp; info kebaikan langsung di layar HP Anda.</span>
                </p>
            </div>
            <button
                type="button"
                @click="openOnboarding"
                class="shrink-0 inline-flex items-center gap-1.5 px-3 py-1 rounded-full bg-amber-400 hover:bg-amber-300 text-slate-950 font-extrabold text-[11px] shadow-xs transition cursor-pointer"
            >
                <Download class="w-3.5 h-3.5" />
                Pasang Sekarang
            </button>
        </div>
    </div>

    <!-- 2. High-Impact Persuasive Install Onboarding Modal -->
    <div
        v-if="!isInstalled && onboardingOpen"
        class="fixed inset-0 z-50 bg-slate-950/70 backdrop-blur-xs flex items-end sm:items-center justify-center p-0 sm:p-4"
        @click.self="snoozeOnboarding(12)"
    >
        <div class="bg-white dark:bg-slate-900 border border-slate-200 dark:border-slate-800 rounded-t-3xl sm:rounded-3xl max-w-lg w-full max-h-[92vh] flex flex-col shadow-2xl overflow-hidden animate-in fade-in zoom-in-95 duration-200">
            <!-- Top Gradient Identity Header -->
            <div class="relative bg-gradient-to-br from-blue-700 via-blue-600 to-sky-500 text-white p-5 sm:p-6 pb-4 shrink-0">
                <button
                    type="button"
                    @click="snoozeOnboarding(12)"
                    aria-label="Tutup sementara"
                    class="absolute top-4 right-4 p-1.5 rounded-full bg-white/15 hover:bg-white/25 text-white transition cursor-pointer"
                >
                    <X class="w-4 h-4" />
                </button>

                <div class="flex items-center gap-3.5 pr-8">
                    <div class="w-14 h-14 rounded-2xl bg-white p-1.5 shadow-lg shrink-0 flex items-center justify-center">
                        <LazLogo size-class="w-11 h-11" />
                    </div>
                    <div>
                        <span class="inline-flex items-center gap-1 px-2.5 py-0.5 rounded-full text-[10px] font-extrabold uppercase tracking-wider bg-amber-400 text-slate-950 mb-1">
                            <Sparkles class="w-3 h-3" />
                            Aplikasi Resmi Tanpa Play Store
                        </span>
                        <h2 class="text-lg sm:text-xl font-extrabold leading-tight">
                            {{ installGuideStepOpen ? 'Langkah Mudah Memasang Aplikasi' : `Pasang Aplikasi ${institution.brand_name}` }}
                        </h2>
                    </div>
                </div>
            </div>

            <!-- STEP A: Benefit Value Proposition (Default Welcome View) -->
            <div v-if="!installGuideStepOpen" class="p-5 sm:p-6 space-y-3.5 overflow-y-auto">
                <p class="text-xs sm:text-sm text-slate-600 dark:text-slate-300 leading-relaxed">
                    Pasang aplikasi ringan (<strong class="text-slate-900 dark:text-white">&lt;1 MB</strong>) ini di layar utama HP atau laptop Anda untuk menikmati kemudahan ibadah dan informasi kebaikan setiap hari:
                </p>

                <div class="space-y-2.5">
                    <div class="flex items-start gap-3 p-3 rounded-2xl bg-sky-50/80 dark:bg-sky-950/30 border border-sky-200/80 dark:border-sky-800/40">
                        <div class="w-9 h-9 rounded-xl bg-blue-600 text-white flex items-center justify-center shrink-0">
                            <BellRing class="w-4 h-4" />
                        </div>
                        <div class="text-xs">
                            <p class="font-extrabold text-slate-900 dark:text-white">Pengingat Sholat, Dzikir Pagi/Petang &amp; Hadits</p>
                            <p class="text-slate-600 dark:text-slate-400 mt-0.5">Notifikasi otomatis waktu Imsakiyah, Sholat 5 waktu, serta dzikir &amp; hadits harian pukul 05:30 &amp; 16:00 WIB.</p>
                        </div>
                    </div>

                    <div class="flex items-start gap-3 p-3 rounded-2xl bg-emerald-50/80 dark:bg-emerald-950/30 border border-emerald-200/80 dark:border-emerald-800/40">
                        <div class="w-9 h-9 rounded-xl bg-emerald-600 text-white flex items-center justify-center shrink-0">
                            <BookOpen class="w-4 h-4" />
                        </div>
                        <div class="text-xs">
                            <p class="font-extrabold text-slate-900 dark:text-white">Al-Qur'an LPMQ, Hafalan &amp; Pustaka Kajian</p>
                            <p class="text-slate-600 dark:text-slate-400 mt-0.5">Baca Al-Qur'an 30 Juz standar Kemenag + pengulangan murottal, pelacak hafalan Juz 30 &amp; E-Book PDF gratis.</p>
                        </div>
                    </div>

                    <div class="flex items-start gap-3 p-3 rounded-2xl bg-amber-50/80 dark:bg-amber-950/30 border border-amber-200/80 dark:border-amber-800/40">
                        <div class="w-9 h-9 rounded-xl bg-amber-500 text-slate-950 flex items-center justify-center shrink-0">
                            <HeartHandshake class="w-4 h-4" />
                        </div>
                        <div class="text-xs">
                            <p class="font-extrabold text-slate-900 dark:text-white">Program Darurat, ZISWAF &amp; Laporan Transparan</p>
                            <p class="text-slate-600 dark:text-slate-400 mt-0.5">Donasi cepat tanpa login via QRIS &amp; VA, lengkap dengan E-Kwitansi PDF resmi (WA &amp; Push Web) serta laporan penyaluran.</p>
                        </div>
                    </div>

                    <div class="flex items-start gap-3 p-3 rounded-2xl bg-teal-50/85 dark:bg-teal-950/30 border border-teal-200/80 dark:border-teal-800/40">
                        <div class="w-9 h-9 rounded-xl bg-teal-600 text-white flex items-center justify-center shrink-0">
                            <Store class="w-4 h-4" />
                        </div>
                        <div class="text-xs space-y-1">
                            <p class="font-extrabold text-slate-900 dark:text-white">Keuntungan Kemitraan Usaha &amp; Promo Donatur</p>
                            <p class="text-slate-600 dark:text-slate-400 leading-relaxed">
                                Punya usaha? <strong class="text-teal-700 dark:text-teal-300">Promosikan gratis</strong> ke ribuan donatur aktif, tampil di halaman Kemitraan + push promo, sekaligus nikmati <strong class="text-slate-800 dark:text-slate-200">diskon khusus Sahabat Dermawan</strong> &amp; keberkahan ekonomi umat.
                            </p>
                            <Link
                                :href="route('public.partners')"
                                @click="snoozeOnboarding(1)"
                                class="inline-flex items-center gap-1 font-bold text-teal-700 dark:text-teal-300 hover:underline"
                            >
                                Lihat keuntungan &amp; daftar mitra →
                            </Link>
                        </div>
                    </div>
                </div>

                <!-- Optional Dual Opt-in Checkbox -->
                <label
                    v-if="pushSupported && webpushEnabled && !isPushSubscribed"
                    class="flex items-center gap-2.5 px-3.5 py-2.5 rounded-xl bg-slate-50 dark:bg-slate-800/70 border border-slate-200 dark:border-slate-700 text-xs font-semibold text-slate-700 dark:text-slate-200 cursor-pointer"
                >
                    <input v-model="alsoSubscribePush" type="checkbox" class="rounded text-blue-600 focus:ring-blue-500" />
                    <span>Sekaligus aktifkan notifikasi pengingat sholat, dzikir &amp; info program</span>
                </label>

                <div class="pt-1 space-y-2.5">
                    <button
                        type="button"
                        @click="promptInstall(alsoSubscribePush)"
                        class="w-full py-3.5 px-5 rounded-2xl bg-gradient-to-r from-blue-600 to-sky-500 hover:from-blue-700 hover:to-sky-600 text-white font-extrabold text-sm shadow-lg shadow-blue-600/25 flex items-center justify-center gap-2 transition active:scale-[0.99] cursor-pointer"
                    >
                        <Download class="w-4 h-4" />
                        <span>{{ hasNativePrompt ? 'Install Aplikasi Sekarang (1 Klik)' : 'Pasang ke Layar Utama Sekarang' }}</span>
                    </button>

                    <div class="flex items-center justify-between text-[11px] text-slate-400 px-1">
                        <span class="inline-flex items-center gap-1">
                            <ShieldCheck class="w-3.5 h-3.5 text-emerald-500" />
                            Aman, resmi &amp; bebas iklan
                        </span>
                        <button
                            type="button"
                            @click="snoozeOnboarding(12)"
                            class="font-semibold text-slate-500 hover:text-slate-800 dark:hover:text-slate-200 underline underline-offset-2 cursor-pointer"
                        >
                            Nanti saja, lanjutkan via browser
                        </button>
                    </div>
                </div>
            </div>

            <!-- STEP B: Visual Step-by-Step Guide (When Browser Requires Manual Add-to-Home-Screen) -->
            <div v-else class="p-5 sm:p-6 space-y-4 overflow-y-auto">
                <div
                    v-if="!isSecureOrigin"
                    class="rounded-xl bg-amber-50 dark:bg-amber-950/50 border border-amber-200 dark:border-amber-800 px-3.5 py-2.5 text-[11px] text-amber-800 dark:text-amber-200 leading-relaxed"
                >
                    <strong>Info:</strong> Situs ini sedang dibuka via <strong>HTTP</strong> (belum HTTPS). Browser Chrome hanya mengizinkan tombol <strong>Install 1-Klik</strong> otomatis setelah SSL/HTTPS diaktifkan pada domain.
                </div>
                <div v-if="browserPlatform === 'ios'" class="space-y-3 text-xs text-slate-700 dark:text-slate-300">
                    <p class="font-bold text-slate-900 dark:text-white text-sm">Panduan Pemasangan di iPhone / iPad (Safari):</p>
                    <ol class="space-y-2.5">
                        <li class="flex items-start gap-2.5 p-3 rounded-xl bg-slate-50 dark:bg-slate-800">
                            <span class="w-6 h-6 rounded-full bg-blue-600 text-white font-bold flex items-center justify-center shrink-0">1</span>
                            <span>Ketuk ikon <Share class="w-4 h-4 inline text-blue-600 mx-0.5" /> <strong>Bagikan (Share)</strong> di bilah bawah Safari.</span>
                        </li>
                        <li class="flex items-start gap-2.5 p-3 rounded-xl bg-slate-50 dark:bg-slate-800">
                            <span class="w-6 h-6 rounded-full bg-blue-600 text-white font-bold flex items-center justify-center shrink-0">2</span>
                            <span>Gulir ke bawah lalu pilih menu <strong>"Tambahkan ke Layar Utama" (Add to Home Screen)</strong>.</span>
                        </li>
                        <li class="flex items-start gap-2.5 p-3 rounded-xl bg-slate-50 dark:bg-slate-800">
                            <span class="w-6 h-6 rounded-full bg-blue-600 text-white font-bold flex items-center justify-center shrink-0">3</span>
                            <span>Ketuk <strong>"Tambah" (Add)</strong> di pojok kanan atas — ikon {{ institution.brand_name }} siap digunakan!</span>
                        </li>
                    </ol>
                </div>

                <div v-else-if="browserPlatform === 'android'" class="space-y-3 text-xs text-slate-700 dark:text-slate-300">
                    <p class="font-bold text-slate-900 dark:text-white text-sm">Panduan Pemasangan di HP Android (Chrome):</p>
                    <ol class="space-y-2.5">
                        <li class="flex items-start gap-2.5 p-3 rounded-xl bg-slate-50 dark:bg-slate-800">
                            <span class="w-6 h-6 rounded-full bg-blue-600 text-white font-bold flex items-center justify-center shrink-0">1</span>
                            <span>Ketuk ikon <MoreVertical class="w-4 h-4 inline text-slate-700 dark:text-white" /> (titik tiga) di pojok kanan atas browser Chrome.</span>
                        </li>
                        <li class="flex items-start gap-2.5 p-3 rounded-xl bg-slate-50 dark:bg-slate-800">
                            <span class="w-6 h-6 rounded-full bg-blue-600 text-white font-bold flex items-center justify-center shrink-0">2</span>
                            <span>Pilih <strong>"Install aplikasi"</strong> atau <strong>"Tambahkan ke Layar utama"</strong>.</span>
                        </li>
                        <li class="flex items-start gap-2.5 p-3 rounded-xl bg-slate-50 dark:bg-slate-800">
                            <span class="w-6 h-6 rounded-full bg-blue-600 text-white font-bold flex items-center justify-center shrink-0">3</span>
                            <span>Ketuk <strong>Install</strong> pada pop-up konfirmasi — aplikasi akan muncul di daftar aplikasi HP Anda.</span>
                        </li>
                    </ol>
                </div>

                <div v-else class="space-y-3 text-xs text-slate-700 dark:text-slate-300">
                    <p class="font-bold text-slate-900 dark:text-white text-sm">Panduan Pemasangan di Laptop / PC (Chrome &amp; Edge):</p>
                    <ol class="space-y-2.5">
                        <li class="flex items-start gap-2.5 p-3 rounded-xl bg-slate-50 dark:bg-slate-800">
                            <span class="w-6 h-6 rounded-full bg-blue-600 text-white font-bold flex items-center justify-center shrink-0">1</span>
                            <span>Klik ikon <Download class="w-4 h-4 inline text-blue-600" /> di ujung kanan kolom alamat URL browser, atau buka menu titik tiga (<MoreVertical class="w-3.5 h-3.5 inline" />).</span>
                        </li>
                        <li class="flex items-start gap-2.5 p-3 rounded-xl bg-slate-50 dark:bg-slate-800">
                            <span class="w-6 h-6 rounded-full bg-blue-600 text-white font-bold flex items-center justify-center shrink-0">2</span>
                            <span>Pilih menu <strong>"Install {{ institution.brand_name }}..."</strong> (atau <em>Apps → Install this site as an app</em>).</span>
                        </li>
                        <li class="flex items-start gap-2.5 p-3 rounded-xl bg-slate-50 dark:bg-slate-800">
                            <span class="w-6 h-6 rounded-full bg-blue-600 text-white font-bold flex items-center justify-center shrink-0">3</span>
                            <span>Klik <strong>Install</strong> untuk akses cepat dari Desktop / Start Menu.</span>
                        </li>
                    </ol>
                </div>

                <div class="flex items-center justify-between gap-2 pt-2">
                    <button
                        type="button"
                        @click="installGuideStepOpen = false"
                        class="inline-flex items-center gap-1.5 px-4 py-2.5 rounded-xl border border-slate-200 dark:border-slate-700 text-xs font-bold text-slate-700 dark:text-slate-200 cursor-pointer"
                    >
                        <ArrowLeft class="w-3.5 h-3.5" />
                        Kembali
                    </button>
                    <button
                        type="button"
                        @click="snoozeOnboarding(12)"
                        class="inline-flex items-center gap-1.5 px-5 py-2.5 rounded-xl bg-blue-600 hover:bg-blue-700 text-white text-xs font-extrabold cursor-pointer"
                    >
                        <CheckCircle2 class="w-4 h-4" />
                        Siap, Saya Mengerti
                    </button>
                </div>
            </div>
        </div>
    </div>
</template>
