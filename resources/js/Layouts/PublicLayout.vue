<script setup>
import { computed } from 'vue';
import { Link, usePage } from '@inertiajs/vue3';
import LazLogo from '@/Components/LazLogo.vue';
import ThemeToggle from '@/Components/ThemeToggle.vue';
import FlashMessage from '@/Components/FlashMessage.vue';
import PwaControls from '@/Components/PwaControls.vue';
import PwaInstallOnboardingModal from '@/Components/PwaInstallOnboardingModal.vue';
import {
    Heart,
    LayoutGrid,
    BarChart3,
    BookOpen,
    PhoneCall,
    LayoutDashboard,
    Newspaper,
    Compass,
    MapPin,
    Phone,
    Mail,
    History,
    UserCheck,
    Lock,
    Calculator,
    Store,
} from 'lucide-vue-next';

const page = usePage();
const donorAuth = computed(() => page.props.auth?.donor || null);
const institution = computed(() => page.props.institution || {
    brand_name: 'LAZ Al Azhar',
    brand_subtitle: 'Perwakilan Cilacap',
    name: 'LAZ Al Azhar Perwakilan Cilacap',
    tagline: 'Berbagi Kebaikan Menebar Manfaat',
});

const navItems = [
    { label: 'Donasi', routeName: 'home', icon: Heart, match: ['home'] },
    { label: 'Program', routeName: 'programs.index', icon: LayoutGrid, match: ['programs.index', 'programs.show'] },
    { label: 'Ibadah', routeName: 'public.ibadah', icon: Compass, match: ['public.ibadah'] },
    { label: 'Info', routeName: 'public.infos.index', icon: Newspaper, match: ['public.infos.index', 'public.infos.show'] },
    { label: 'Laporan', routeName: 'public.reports', icon: BarChart3, match: ['public.reports'] },
];

const desktopNavItems = [
    ...navItems,
    { label: 'Zakat', routeName: 'public.zakat', icon: Calculator, match: ['public.zakat'] },
    { label: 'Kemitraan', routeName: 'public.partners', icon: Store, match: ['public.partners'] },
    { label: 'Doa', routeName: 'public.prayers', icon: BookOpen, match: ['public.prayers'] },
    { label: 'Kontak', routeName: 'public.contact', icon: PhoneCall, match: ['public.contact'] },
];

function isActive(item) {
    return item.match.some((name) => route().current(name));
}
</script>

<template>
    <div class="min-h-screen flex flex-col bg-sky-50/50 dark:bg-slate-950 pb-20 md:pb-0 transition-colors">
        <!-- Top Header -->
        <header class="sticky top-0 z-40 bg-white/95 dark:bg-slate-900/95 backdrop-blur border-b border-slate-200/80 dark:border-slate-800 shadow-xs">
            <div class="max-w-[1400px] mx-auto px-3 sm:px-6 h-16 flex items-center justify-between gap-1.5 sm:gap-3">
                <Link :href="route('home')" class="flex items-center gap-2 group min-w-0 shrink">
                    <LazLogo size-class="w-8 h-8 sm:w-9 sm:h-9 shrink-0" />
                    <div class="min-w-0">
                        <span class="block text-xs sm:text-sm font-extrabold tracking-tight text-blue-900 dark:text-white leading-tight whitespace-nowrap max-w-[115px] sm:max-w-[175px] truncate">
                            {{ institution.brand_name }}
                        </span>
                        <span class="block text-[9.5px] sm:text-[10px] font-semibold text-blue-600 dark:text-sky-400 whitespace-nowrap max-w-[115px] sm:max-w-[175px] truncate">
                            {{ institution.brand_subtitle }}
                        </span>
                    </div>
                </Link>

                <!-- Desktop Navigation -->
                <nav class="hidden lg:flex items-center gap-0.5 bg-slate-100/80 dark:bg-slate-800/80 p-1 rounded-2xl min-w-0 overflow-x-auto">
                    <Link
                        v-for="item in desktopNavItems"
                        :key="item.routeName"
                        :href="route(item.routeName)"
                        :class="[
                            'inline-flex items-center gap-1 px-2.5 py-1.5 rounded-xl text-xs font-bold whitespace-nowrap transition shrink-0',
                            isActive(item)
                                ? 'bg-blue-600 text-white shadow-xs'
                                : 'text-slate-600 dark:text-slate-300 hover:text-blue-700 dark:hover:text-white',
                        ]"
                    >
                        {{ item.label }}
                    </Link>
                </nav>

                <div class="flex items-center gap-1 sm:gap-1.5 shrink-0">
                    <PwaControls :use-onboarding="true" :show-inbox="true" />
                    <ThemeToggle />

                    <!-- Portal Donatur / Riwayat Saya -->
                    <Link
                        :href="route('donor.portal')"
                        :class="[
                            'inline-flex items-center gap-1.5 px-2 sm:px-3 py-2 rounded-xl text-xs font-bold whitespace-nowrap shrink-0 transition border',
                            route().current('donor.portal')
                                ? 'bg-blue-600 text-white border-blue-600 shadow-xs'
                                : donorAuth
                                    ? 'bg-emerald-50 dark:bg-emerald-950/60 text-emerald-700 dark:text-emerald-300 border-emerald-200 dark:border-emerald-800 hover:bg-emerald-100'
                                    : 'bg-blue-50 dark:bg-slate-800 text-blue-700 dark:text-sky-300 border-blue-200 dark:border-slate-700 hover:bg-blue-100',
                        ]"
                    >
                        <UserCheck v-if="donorAuth" class="w-4 h-4 shrink-0" />
                        <History v-else class="w-4 h-4 shrink-0" />
                        <span class="hidden sm:inline">{{ donorAuth ? donorAuth.name.split(' ')[0] : 'Riwayat Saya' }}</span>
                    </Link>

                    <Link
                        v-if="page.props.auth?.user"
                        :href="route('admin.dashboard')"
                        title="Dashboard Admin"
                        class="inline-flex items-center gap-1.5 px-2 sm:px-2.5 xl:px-3 py-2 rounded-xl text-xs font-bold bg-blue-600 hover:bg-blue-700 text-white whitespace-nowrap shrink-0 transition shadow-xs"
                    >
                        <LayoutDashboard class="w-4 h-4" />
                        <span class="hidden xl:inline">Dashboard</span>
                    </Link>
                    <Link
                        v-else
                        :href="route('login')"
                        title="Portal Khusus Admin / Amil"
                        class="inline-flex items-center justify-center p-1.5 sm:p-2 rounded-xl text-xs font-semibold text-slate-500 dark:text-slate-400 hover:text-blue-700 dark:hover:text-white hover:bg-slate-100 dark:hover:bg-slate-800 shrink-0 transition"
                    >
                        <Lock class="w-4 h-4" />
                    </Link>
                </div>
            </div>
        </header>

        <!-- Flash Error / Success -->
        <PwaInstallOnboardingModal />
        <FlashMessage wrapper-class="max-w-6xl mx-auto w-full px-4 sm:px-6 pt-4" />

        <!-- Main Content -->
        <main class="flex-1">
            <slot />
        </main>

        <!-- Desktop & Tablet Footer -->
        <footer class="bg-slate-900 dark:bg-slate-950 text-slate-300 mt-14 border-t border-slate-800">
            <div class="max-w-6xl mx-auto px-4 sm:px-6 py-12 grid grid-cols-1 md:grid-cols-2 lg:grid-cols-4 gap-8">
                <!-- Kolom 1: Identitas & Alamat -->
                <div class="space-y-3">
                    <div class="flex items-center gap-2.5 text-white font-bold text-lg">
                        <LazLogo size-class="w-9 h-9" />
                        <span>{{ institution.name }}</span>
                    </div>
                    <p class="text-xs sm:text-sm text-slate-400 leading-relaxed">
                        {{ institution.tagline }}. Platform penghimpunan dana ZISWAF &amp; kemanusiaan terpisah per program sesuai PSAK 109.
                    </p>
                    <div class="space-y-2 pt-1 text-xs text-slate-400">
                        <p v-if="institution.address" class="flex items-start gap-2">
                            <MapPin class="w-4 h-4 text-sky-400 shrink-0 mt-0.5" />
                            <span>{{ institution.address }}</span>
                        </p>
                        <p v-if="institution.phone" class="flex items-center gap-2">
                            <Phone class="w-4 h-4 text-sky-400 shrink-0" />
                            <span>{{ institution.phone }}</span>
                        </p>
                        <p v-if="institution.email" class="flex items-center gap-2">
                            <Mail class="w-4 h-4 text-sky-400 shrink-0" />
                            <span>{{ institution.email }}</span>
                        </p>
                    </div>
                </div>

                <!-- Kolom 2: Navigasi Cepat -->
                <div>
                    <h4 class="text-white font-bold text-sm mb-3">Navigasi Cepat</h4>
                    <ul class="space-y-2 text-xs sm:text-sm text-slate-400">
                        <li><Link :href="route('programs.index')" class="hover:text-white transition">Program Kebaikan</Link></li>
                        <li><Link :href="route('public.zakat')" class="hover:text-white transition">Kalkulator Zakat Lengkap</Link></li>
                        <li><Link :href="route('public.partners')" class="hover:text-white transition">Kemitraan Usaha &amp; Promo</Link></li>
                        <li><Link :href="route('public.ibadah')" class="hover:text-white transition">Pojok Ibadah &amp; Al-Qur'an</Link></li>
                        <li><Link :href="route('public.reports')" class="hover:text-white transition">Laporan &amp; Transparansi</Link></li>
                        <li><Link :href="route('public.infos.index')" class="hover:text-white transition">Info &amp; Berita Terkini</Link></li>
                        <li><Link :href="route('public.prayers')" class="hover:text-white transition">Doa &amp; Amalan Harian</Link></li>
                        <li><Link :href="route('donor.portal')" class="hover:text-white transition">Portal &amp; Riwayat Donatur</Link></li>
                        <li><Link :href="route('public.contact')" class="hover:text-white transition">Hubungi Kami</Link></li>
                    </ul>
                </div>

                <!-- Kolom 3: Kebijakan & Layanan -->
                <div>
                    <h4 class="text-white font-bold text-sm mb-3">Privasi &amp; Ketentuan</h4>
                    <ul class="space-y-2 text-xs sm:text-sm text-slate-400 mb-5">
                        <li><Link :href="route('public.privacy')" class="hover:text-white transition">Kebijakan Privasi</Link></li>
                        <li><Link :href="route('public.terms')" class="hover:text-white transition">Syarat &amp; Ketentuan</Link></li>
                        <li><Link :href="route('login')" class="hover:text-white transition">Portal Admin Pengelola</Link></li>
                    </ul>
                    <h4 class="text-white font-bold text-sm mb-2">Layanan Digital</h4>
                    <p class="text-xs text-slate-400 leading-relaxed">
                        Donasi instan QRIS Dinamis &amp; Virtual Account tanpa login, lengkap dengan E-Kwitansi PDF &amp; doa otomatis via WhatsApp.
                    </p>
                </div>

                <!-- Kolom 4: Ikuti Kami & Legalitas -->
                <div class="space-y-5">
                    <div>
                        <h4 class="text-white font-bold text-sm mb-3">Ikuti Kami</h4>
                        <div class="flex items-center gap-2.5 flex-wrap">
                            <a
                                v-if="institution.social_facebook"
                                :href="institution.social_facebook"
                                target="_blank"
                                rel="noopener noreferrer"
                                aria-label="Facebook"
                                class="w-10 h-10 rounded-xl bg-slate-800 hover:bg-blue-600 text-slate-200 hover:text-white flex items-center justify-center transition border border-slate-700"
                            >
                                <svg class="w-4 h-4 fill-current" viewBox="0 0 24 24"><path d="M13.5 22v-8.5h2.8l.4-3.3h-3.2V8.1c0-.9.3-1.6 1.6-1.6h1.7V3.6c-.3 0-1.4-.1-2.6-.1-2.6 0-4.3 1.6-4.3 4.4v2.3H7v3.3h2.9V22h3.6z"/></svg>
                            </a>
                            <a
                                v-if="institution.social_instagram"
                                :href="institution.social_instagram"
                                target="_blank"
                                rel="noopener noreferrer"
                                aria-label="Instagram"
                                class="w-10 h-10 rounded-xl bg-slate-800 hover:bg-pink-600 text-slate-200 hover:text-white flex items-center justify-center transition border border-slate-700"
                            >
                                <svg class="w-4 h-4 stroke-current fill-none" stroke-width="2" viewBox="0 0 24 24"><rect x="2" y="2" width="20" height="20" rx="5"/><path d="M16 11.37A4 4 0 1 1 12.63 8 4 4 0 0 1 16 11.37z"/><line x1="17.5" y1="6.5" x2="17.51" y2="6.5"/></svg>
                            </a>
                            <a
                                v-if="institution.social_youtube"
                                :href="institution.social_youtube"
                                target="_blank"
                                rel="noopener noreferrer"
                                aria-label="YouTube"
                                class="w-10 h-10 rounded-xl bg-slate-800 hover:bg-red-600 text-slate-200 hover:text-white flex items-center justify-center transition border border-slate-700"
                            >
                                <svg class="w-4 h-4 fill-current" viewBox="0 0 24 24"><path d="M23.5 6.2a3 3 0 0 0-2.1-2.1C19.5 3.5 12 3.5 12 3.5s-7.5 0-9.4.6A3 3 0 0 0 .5 6.2 31.4 31.4 0 0 0 0 12a31.4 31.4 0 0 0 .5 5.8 3 3 0 0 0 2.1 2.1c1.9.6 9.4.6 9.4.6s7.5 0 9.4-.6a3 3 0 0 0 2.1-2.1c.5-1.9.5-5.8.5-5.8s0-3.9-.5-5.8zM9.6 15.5V8.5l6.3 3.5-6.3 3.5z"/></svg>
                            </a>
                            <a
                                v-if="institution.social_tiktok"
                                :href="institution.social_tiktok"
                                target="_blank"
                                rel="noopener noreferrer"
                                aria-label="TikTok"
                                class="w-10 h-10 rounded-xl bg-slate-800 hover:bg-slate-700 text-slate-200 hover:text-white flex items-center justify-center transition border border-slate-700"
                            >
                                <svg class="w-4 h-4 fill-current" viewBox="0 0 24 24"><path d="M19.59 6.69a4.83 4.83 0 0 1-3.77-4.25V2h-3.45v13.67a2.89 2.89 0 0 1-2.88 2.5 2.89 2.89 0 0 1-2.89-2.89 2.89 2.89 0 0 1 2.89-2.89c.34 0 .66.06.96.16V8.96a6.35 6.35 0 0 0-.96-.08A6.33 6.33 0 0 0 3 15.22a6.33 6.33 0 0 0 6.33 6.34 6.34 6.34 0 0 0 6.34-6.34V8.5a8.18 8.18 0 0 0 4.77 1.52V6.69h-.85z"/></svg>
                            </a>
                        </div>
                    </div>

                    <div>
                        <h4 class="text-white font-bold text-sm mb-2">Legalitas</h4>
                        <div class="space-y-1 text-xs text-slate-400 leading-relaxed">
                            <p v-if="institution.legal_sk_kemenkumham">{{ institution.legal_sk_kemenkumham }}</p>
                            <p v-if="institution.legal_sk_baznas">{{ institution.legal_sk_baznas }}</p>
                            <p v-if="institution.legal_npwp">{{ institution.legal_npwp }}</p>
                            <p v-if="institution.legal_akta_notaris">{{ institution.legal_akta_notaris }}</p>
                        </div>
                    </div>
                </div>
            </div>
            <div class="border-t border-slate-800 py-4 px-4 text-center text-xs text-slate-500 flex flex-col sm:flex-row items-center justify-center gap-2 sm:gap-4">
                <span>&copy; {{ new Date().getFullYear() }} {{ institution.name }}. Seluruh hak cipta dilindungi.</span>
                <span class="hidden sm:inline">•</span>
                <div class="flex items-center gap-3">
                    <Link :href="route('public.privacy')" class="hover:text-slate-300 transition">Kebijakan Privasi</Link>
                    <span>•</span>
                    <Link :href="route('public.terms')" class="hover:text-slate-300 transition">Syarat &amp; Ketentuan</Link>
                </div>
            </div>
        </footer>

        <!-- Mobile Bottom Navigation Bar (App Style) -->
        <nav class="md:hidden fixed bottom-0 inset-x-0 z-40 bg-white/95 dark:bg-slate-900/95 backdrop-blur border-t border-slate-200 dark:border-slate-800 px-2 py-1.5 shadow-lg">
            <div class="grid grid-cols-5 gap-1">
                <Link
                    v-for="item in navItems"
                    :key="item.routeName"
                    :href="route(item.routeName)"
                    :class="[
                        'flex flex-col items-center justify-center py-1.5 rounded-xl transition',
                        isActive(item)
                            ? 'text-blue-600 dark:text-sky-400 bg-blue-50/80 dark:bg-slate-800'
                            : 'text-slate-500 dark:text-slate-400',
                    ]"
                >
                    <component :is="item.icon" class="w-5 h-5 mb-0.5" />
                    <span class="text-[10px] font-bold">{{ item.label }}</span>
                </Link>
            </div>
        </nav>
    </div>
</template>
