<script setup>
import { ref, computed } from 'vue';
import { Link, usePage, router } from '@inertiajs/vue3';
import LazLogo from '@/Components/LazLogo.vue';
import ThemeToggle from '@/Components/ThemeToggle.vue';
import FlashMessage from '@/Components/FlashMessage.vue';
import PwaControls from '@/Components/PwaControls.vue';
import {
    LayoutDashboard,
    BarChart3,
    Receipt,
    PlusCircle,
    FolderKanban,
    Send,
    Newspaper,
    BookOpen,
    Images,
    TrendingUp,
    Users,
    Settings,
    LogOut,
    Menu,
    X,
    ExternalLink,
    Store,
} from 'lucide-vue-next';

const page = usePage();
const sidebarOpen = ref(false);

const user = computed(() => page.props.auth?.user);
const institution = computed(() => page.props.institution || {
    brand_name: 'LAZ Al Azhar',
    brand_subtitle: 'Cilacap',
    name: 'LAZ Al Azhar Perwakilan Cilacap',
});
const role = computed(() => user.value?.role || '');

const canWriteFinance = computed(() => ['super_admin', 'admin_keuangan'].includes(role.value));
const canManagePrograms = computed(() => ['super_admin', 'admin_program', 'admin_keuangan'].includes(role.value));

const roleLabel = computed(() => {
    const labels = {
        super_admin: 'Super Admin',
        admin_keuangan: 'Admin Keuangan',
        admin_program: 'Admin Program',
        pimpinan: 'Pimpinan (Read-Only)',
    };
    return labels[role.value] || role.value;
});

function logout() {
    router.post(route('logout'));
}
</script>

<template>
    <div class="min-h-screen bg-sky-50/50 dark:bg-slate-950 flex transition-colors">
        <!-- Mobile backdrop -->
        <div
            v-if="sidebarOpen"
            @click="sidebarOpen = false"
            class="fixed inset-0 bg-slate-900/50 z-40 lg:hidden"
        ></div>

        <!-- Sidebar -->
        <aside
            :class="[
                'fixed lg:static inset-y-0 left-0 z-50 w-64 bg-white dark:bg-slate-900 border-r border-slate-200 dark:border-slate-800 flex flex-col transition-transform duration-200',
                sidebarOpen ? 'translate-x-0' : '-translate-x-full lg:translate-x-0',
            ]"
        >
            <div class="h-16 px-5 flex items-center justify-between border-b border-slate-200 dark:border-slate-800">
                <Link :href="route('admin.dashboard')" class="flex items-center gap-2.5 min-w-0">
                    <LazLogo size-class="w-9 h-9" />
                    <div class="min-w-0">
                        <span class="block text-sm font-extrabold text-blue-900 dark:text-white leading-tight truncate">{{ institution.brand_name }}</span>
                        <span class="block text-[10px] font-bold text-blue-600 dark:text-sky-400 uppercase tracking-wider truncate">{{ institution.brand_subtitle }}</span>
                    </div>
                </Link>
                <button @click="sidebarOpen = false" class="lg:hidden text-slate-400 hover:text-slate-700 dark:hover:text-white">
                    <X class="w-5 h-5" />
                </button>
            </div>

            <nav class="flex-1 p-4 space-y-1.5 overflow-y-auto text-sm">
                <Link
                    :href="route('admin.dashboard')"
                    :class="[
                        'flex items-center gap-3 px-3.5 py-2.5 rounded-xl font-semibold transition',
                        route().current('admin.dashboard')
                            ? 'bg-blue-600 text-white shadow-xs'
                            : 'text-slate-600 dark:text-slate-300 hover:bg-blue-50 dark:hover:bg-slate-800 hover:text-blue-700 dark:hover:text-white',
                    ]"
                >
                    <LayoutDashboard class="w-4 h-4" />
                    Dashboard Admin
                </Link>

                <Link
                    :href="route('admin.reports.programs')"
                    :class="[
                        'flex items-center gap-3 px-3.5 py-2.5 rounded-xl font-semibold transition',
                        route().current('admin.reports.programs')
                            ? 'bg-blue-600 text-white shadow-xs'
                            : 'text-slate-600 dark:text-slate-300 hover:bg-blue-50 dark:hover:bg-slate-800 hover:text-blue-700 dark:hover:text-white',
                    ]"
                >
                    <BarChart3 class="w-4 h-4" />
                    Laporan per Program
                </Link>

                <Link
                    :href="route('admin.transactions.index')"
                    :class="[
                        'flex items-center gap-3 px-3.5 py-2.5 rounded-xl font-semibold transition',
                        route().current('admin.transactions.index')
                            ? 'bg-blue-600 text-white shadow-xs'
                            : 'text-slate-600 dark:text-slate-300 hover:bg-blue-50 dark:hover:bg-slate-800 hover:text-blue-700 dark:hover:text-white',
                    ]"
                >
                    <Receipt class="w-4 h-4" />
                    Transaksi Donasi
                </Link>

                <Link
                    v-if="canWriteFinance"
                    :href="route('admin.transactions.offline.create')"
                    :class="[
                        'flex items-center gap-3 px-3.5 py-2.5 rounded-xl font-semibold transition',
                        route().current('admin.transactions.offline.create')
                            ? 'bg-blue-600 text-white shadow-xs'
                            : 'text-slate-600 dark:text-slate-300 hover:bg-blue-50 dark:hover:bg-slate-800 hover:text-blue-700 dark:hover:text-white',
                    ]"
                >
                    <PlusCircle class="w-4 h-4" />
                    Input Donasi Offline
                </Link>

                <Link
                    :href="route('admin.donors.index')"
                    :class="[
                        'flex items-center gap-3 px-3.5 py-2.5 rounded-xl font-semibold transition',
                        route().current('admin.donors.*')
                            ? 'bg-blue-600 text-white shadow-xs'
                            : 'text-slate-600 dark:text-slate-300 hover:bg-blue-50 dark:hover:bg-slate-800 hover:text-blue-700 dark:hover:text-white',
                    ]"
                >
                    <Users class="w-4 h-4" />
                    Data Donatur
                </Link>

                <Link
                    v-if="canManagePrograms"
                    :href="route('admin.programs.index')"
                    :class="[
                        'flex items-center gap-3 px-3.5 py-2.5 rounded-xl font-semibold transition',
                        route().current('admin.programs.index')
                            ? 'bg-blue-600 text-white shadow-xs'
                            : 'text-slate-600 dark:text-slate-300 hover:bg-blue-50 dark:hover:bg-slate-800 hover:text-blue-700 dark:hover:text-white',
                    ]"
                >
                    <FolderKanban class="w-4 h-4" />
                    Kelola Program
                </Link>

                <Link
                    :href="route('admin.disbursements.index')"
                    :class="[
                        'flex items-center gap-3 px-3.5 py-2.5 rounded-xl font-semibold transition',
                        route().current('admin.disbursements.index')
                            ? 'bg-blue-600 text-white shadow-xs'
                            : 'text-slate-600 dark:text-slate-300 hover:bg-blue-50 dark:hover:bg-slate-800 hover:text-blue-700 dark:hover:text-white',
                    ]"
                >
                    <Send class="w-4 h-4" />
                    Penyaluran &amp; Dokumentasi
                </Link>

                <Link
                    v-if="canManagePrograms"
                    :href="route('admin.infos.index')"
                    :class="[
                        'flex items-center gap-3 px-3.5 py-2.5 rounded-xl font-semibold transition',
                        route().current('admin.infos.index')
                            ? 'bg-blue-600 text-white shadow-xs'
                            : 'text-slate-600 dark:text-slate-300 hover:bg-blue-50 dark:hover:bg-slate-800 hover:text-blue-700 dark:hover:text-white',
                    ]"
                >
                    <Newspaper class="w-4 h-4" />
                    Info &amp; Broadcast
                </Link>

                <Link
                    v-if="canManagePrograms"
                    :href="route('admin.islamic-contents.index')"
                    :class="[
                        'flex items-center gap-3 px-3.5 py-2.5 rounded-xl font-semibold transition',
                        route().current('admin.islamic-contents.index')
                            ? 'bg-blue-600 text-white shadow-xs'
                            : 'text-slate-600 dark:text-slate-300 hover:bg-blue-50 dark:hover:bg-slate-800 hover:text-blue-700 dark:hover:text-white',
                    ]"
                >
                    <BookOpen class="w-4 h-4" />
                    Pustaka Islami
                </Link>

                <Link
                    v-if="canManagePrograms"
                    :href="route('admin.hero-slides.index')"
                    :class="[
                        'flex items-center gap-3 px-3.5 py-2.5 rounded-xl font-semibold transition',
                        route().current('admin.hero-slides.index')
                            ? 'bg-blue-600 text-white shadow-xs'
                            : 'text-slate-600 dark:text-slate-300 hover:bg-blue-50 dark:hover:bg-slate-800 hover:text-blue-700 dark:hover:text-white',
                    ]"
                >
                    <Images class="w-4 h-4" />
                    Banner &amp; Slider
                </Link>

                <Link
                    v-if="canManagePrograms"
                    :href="route('admin.partners.index')"
                    :class="[
                        'flex items-center gap-3 px-3.5 py-2.5 rounded-xl font-semibold transition',
                        route().current('admin.partners.index')
                            ? 'bg-blue-600 text-white shadow-xs'
                            : 'text-slate-600 dark:text-slate-300 hover:bg-blue-50 dark:hover:bg-slate-800 hover:text-blue-700 dark:hover:text-white',
                    ]"
                >
                    <Store class="w-4 h-4" />
                    Kemitraan Usaha
                </Link>

                <Link
                    :href="route('admin.analytics.marketing')"
                    :class="[
                        'flex items-center gap-3 px-3.5 py-2.5 rounded-xl font-semibold transition',
                        route().current('admin.analytics.marketing')
                            ? 'bg-blue-600 text-white shadow-xs'
                            : 'text-slate-600 dark:text-slate-300 hover:bg-blue-50 dark:hover:bg-slate-800 hover:text-blue-700 dark:hover:text-white',
                    ]"
                >
                    <TrendingUp class="w-4 h-4" />
                    Analitik Marketing
                </Link>

                <Link
                    v-if="canWriteFinance"
                    :href="route('admin.settings.whatsapp')"
                    :class="[
                        'flex items-center gap-3 px-3.5 py-2.5 rounded-xl font-semibold transition',
                        route().current('admin.settings.whatsapp')
                            ? 'bg-blue-600 text-white shadow-xs'
                            : 'text-slate-600 dark:text-slate-300 hover:bg-blue-50 dark:hover:bg-slate-800 hover:text-blue-700 dark:hover:text-white',
                    ]"
                >
                    <Settings class="w-4 h-4" />
                    Pengaturan
                </Link>
            </nav>

            <div class="p-4 border-t border-slate-200 dark:border-slate-800 space-y-3">
                <Link
                    :href="route('home')"
                    class="flex items-center justify-between px-3 py-2 rounded-xl text-xs font-bold text-blue-700 dark:text-sky-300 bg-blue-50 dark:bg-slate-800 hover:bg-blue-100 dark:hover:bg-slate-700 transition"
                >
                    <span>Lihat Halaman Publik</span>
                    <ExternalLink class="w-3.5 h-3.5" />
                </Link>
                <div class="px-1">
                    <div class="text-xs font-bold text-slate-900 dark:text-white truncate">{{ user?.name }}</div>
                    <div class="text-[11px] font-semibold text-blue-600 dark:text-sky-400">{{ roleLabel }}</div>
                </div>
                <button
                    type="button"
                    @click="logout"
                    class="w-full flex items-center justify-center gap-2 px-3 py-2 rounded-xl text-xs font-bold bg-red-500 hover:bg-red-600 text-white transition cursor-pointer"
                >
                    <LogOut class="w-3.5 h-3.5" />
                    Keluar
                </button>
            </div>
        </aside>

        <!-- Main Column -->
        <div class="flex-1 flex flex-col min-w-0">
            <header class="h-16 bg-white dark:bg-slate-900 border-b border-slate-200 dark:border-slate-800 px-4 sm:px-6 flex items-center justify-between sticky top-0 z-30">
                <div class="flex items-center gap-3 min-w-0">
                    <button
                        type="button"
                        @click="sidebarOpen = true"
                        class="lg:hidden p-2 rounded-xl text-slate-600 dark:text-slate-300 hover:bg-slate-100 dark:hover:bg-slate-800"
                    >
                        <Menu class="w-5 h-5" />
                    </button>
                    <h1 class="text-base sm:text-lg font-extrabold text-slate-900 dark:text-white truncate">
                        <slot name="header">Dashboard</slot>
                    </h1>
                </div>
                <div class="flex items-center gap-2.5 shrink-0">
                    <span class="hidden sm:inline-block text-xs font-bold px-3 py-1 rounded-full bg-blue-50 dark:bg-slate-800 text-blue-700 dark:text-sky-300">
                        {{ roleLabel }}
                    </span>
                    <PwaControls />
                    <ThemeToggle />
                </div>
            </header>

            <main class="flex-1 p-4 sm:p-6 space-y-6">
                <FlashMessage />

                <slot />
            </main>
        </div>
    </div>
</template>
