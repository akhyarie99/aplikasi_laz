<script setup>
import { ref, computed, onMounted, watch } from 'vue';
import { Link, usePage } from '@inertiajs/vue3';
import axios from 'axios';
import { usePwaAndPush } from '@/Composables/usePwaAndPush';
import {
    Bell,
    BellRing,
    Download,
    X,
    Share,
    Newspaper,
    Megaphone,
    ExternalLink,
    RefreshCw,
} from 'lucide-vue-next';

const props = defineProps({
    useOnboarding: { type: Boolean, default: false },
    showInbox: { type: Boolean, default: false },
});

const page = usePage();
const {
    canInstall,
    iosGuideOpen,
    openOnboarding,
    promptInstall,
    pushSupported,
    webpushEnabled,
    isPushSubscribed,
    pushBusy,
    pushError,
    enablePush,
    togglePush,
} = usePwaAndPush();

const inboxOpen = ref(false);
const loadingInbox = ref(false);
const inboxItems = ref([]);
const hasUnread = ref(false);

const latestNotifAt = computed(() => page.props.notifications_meta?.latest_at || null);
const donorAuth = computed(() => page.props.auth?.donor || null);

function computeUnread() {
    if (!props.showInbox || !latestNotifAt.value || typeof window === 'undefined') {
        hasUnread.value = false;
        return;
    }
    try {
        const lastSeen = Number(localStorage.getItem('laz_notif_last_seen') || '0');
        const latestTs = new Date(latestNotifAt.value).getTime();
        hasUnread.value = Number.isFinite(latestTs) && latestTs > lastSeen;
    } catch {
        hasUnread.value = false;
    }
}

onMounted(computeUnread);
watch(latestNotifAt, computeUnread);

async function openOrToggleInbox() {
    if (!props.showInbox) {
        await togglePush();
        return;
    }

    inboxOpen.value = !inboxOpen.value;
    if (!inboxOpen.value) return;

    try {
        localStorage.setItem('laz_notif_last_seen', String(Date.now()));
    } catch {}
    hasUnread.value = false;

    loadingInbox.value = true;
    try {
        const res = await axios.get(route('notifications.inbox'));
        inboxItems.value = res.data?.items || [];
    } catch {
        // Keep existing list on temporary error
    } finally {
        loadingInbox.value = false;
    }
}

function handleInstallClick() {
    if (props.useOnboarding) {
        openOnboarding();
    } else {
        promptInstall(false);
    }
}

function badgeClass(type) {
    if (type === 'info') return 'bg-sky-100 text-sky-700 dark:bg-sky-950/60 dark:text-sky-300';
    if (type === 'category' || type === 'receipt') return 'bg-amber-100 text-amber-800 dark:bg-amber-950/60 dark:text-amber-300';
    return 'bg-emerald-100 text-emerald-700 dark:bg-emerald-950/60 dark:text-emerald-300';
}
</script>

<template>
    <div class="relative inline-flex items-center gap-1.5">
        <!-- Web Push / Notification Center Bell -->
        <button
            v-if="showInbox || (pushSupported && webpushEnabled)"
            type="button"
            @click="openOrToggleInbox"
            :disabled="!showInbox && pushBusy"
            :title="showInbox ? 'Pusat Notifikasi, Info & Status Push' : (isPushSubscribed ? 'Notifikasi Push Aktif (Klik untuk nonaktifkan)' : 'Aktifkan Notifikasi Push')"
            :class="[
                'relative p-2 rounded-xl border transition cursor-pointer disabled:opacity-50',
                isPushSubscribed
                    ? 'bg-emerald-50 dark:bg-emerald-950/60 border-emerald-200 dark:border-emerald-800 text-emerald-700 dark:text-emerald-400'
                    : 'bg-slate-50 dark:bg-slate-800 border-slate-200 dark:border-slate-700 text-slate-600 dark:text-slate-300 hover:bg-slate-100 dark:hover:bg-slate-700',
            ]"
        >
            <BellRing v-if="isPushSubscribed" class="w-4 h-4" />
            <Bell v-else class="w-4 h-4" />
            <span
                v-if="showInbox && hasUnread"
                class="absolute -top-0.5 -right-0.5 w-2.5 h-2.5 rounded-full bg-rose-500 ring-2 ring-white dark:ring-slate-900"
            ></span>
        </button>

        <!-- Click-outside backdrop for Notification Center Popover -->
        <div
            v-if="showInbox && inboxOpen"
            @click="inboxOpen = false"
            class="fixed inset-0 z-40"
        ></div>

        <!-- Notification Center & Push Status Popover -->
        <div
            v-if="showInbox && inboxOpen"
            class="fixed sm:absolute right-3 sm:right-0 top-16 sm:top-full sm:mt-2 w-[calc(100vw-1.5rem)] sm:w-96 z-50 bg-white dark:bg-slate-900 border border-slate-200 dark:border-slate-800 rounded-2xl shadow-2xl overflow-hidden text-left"
        >
            <div class="flex items-center justify-between px-4 py-3 border-b border-slate-200 dark:border-slate-800 bg-slate-50/80 dark:bg-slate-800/50">
                <div>
                    <h3 class="text-xs sm:text-sm font-extrabold text-slate-900 dark:text-white">
                        Notifikasi &amp; Kabar Kebaikan
                    </h3>
                    <p class="text-[11px] text-slate-500 dark:text-slate-400">
                        Arsip info &amp; broadcast agar tidak terlewat
                    </p>
                </div>
                <button
                    type="button"
                    @click="inboxOpen = false"
                    class="p-1.5 rounded-lg text-slate-400 hover:text-slate-700 dark:hover:text-white hover:bg-slate-200/60 dark:hover:bg-slate-700/60 cursor-pointer"
                >
                    <X class="w-4 h-4" />
                </button>
            </div>

            <!-- Browser Web Push Status Bar (no one-click unsubscribe trap for users) -->
            <div
                v-if="pushSupported && webpushEnabled"
                class="px-4 py-2.5 border-b border-slate-100 dark:border-slate-800 flex items-center justify-between gap-2"
                :class="isPushSubscribed ? 'bg-emerald-50/70 dark:bg-emerald-950/25' : 'bg-amber-50/70 dark:bg-amber-950/25'"
            >
                <div class="flex items-center gap-2 min-w-0">
                    <BellRing
                        class="w-4 h-4 shrink-0"
                        :class="isPushSubscribed ? 'text-emerald-600 dark:text-emerald-400' : 'text-amber-600 dark:text-amber-400'"
                    />
                    <span class="text-[11px] font-bold truncate" :class="isPushSubscribed ? 'text-emerald-800 dark:text-emerald-200' : 'text-amber-800 dark:text-amber-200'">
                        {{ isPushSubscribed ? 'Push Web Aktif di Perangkat Ini' : 'Push Web Belum Diaktifkan' }}
                    </span>
                </div>
                <span
                    v-if="isPushSubscribed"
                    class="shrink-0 px-2.5 py-0.5 rounded-full text-[10px] font-extrabold bg-emerald-600 text-white"
                >
                    Aktif ✓
                </span>
                <button
                    v-else
                    type="button"
                    :disabled="pushBusy"
                    @click="enablePush"
                    class="shrink-0 px-2.5 py-1 rounded-lg text-[11px] font-extrabold bg-blue-600 hover:bg-blue-700 text-white transition cursor-pointer disabled:opacity-50"
                >
                    {{ pushBusy ? '...' : 'Aktifkan' }}
                </button>
            </div>

            <!-- Notification Feed -->
            <div class="max-h-80 overflow-y-auto divide-y divide-slate-100 dark:divide-slate-800">
                <div v-if="loadingInbox" class="p-6 text-center text-xs text-slate-500 flex items-center justify-center gap-2">
                    <RefreshCw class="w-3.5 h-3.5 animate-spin text-blue-600" />
                    Memuat riwayat notifikasi...
                </div>

                <div v-else-if="inboxItems.length === 0" class="p-6 text-center text-xs text-slate-500 dark:text-slate-400">
                    Belum ada riwayat info atau broadcast yang terkirim.
                </div>

                <a
                    v-else
                    v-for="item in inboxItems"
                    :key="item.id"
                    :href="item.url || '/'"
                    @click="inboxOpen = false"
                    class="flex items-start gap-3 px-4 py-3 hover:bg-slate-50 dark:hover:bg-slate-800/60 transition group"
                >
                    <img
                        v-if="item.image_url"
                        :src="item.image_url"
                        :alt="item.title"
                        class="w-11 h-11 rounded-xl object-cover border border-slate-200 dark:border-slate-700 shrink-0"
                    />
                    <div
                        v-else
                        class="w-9 h-9 rounded-xl bg-blue-50 dark:bg-blue-950/60 text-blue-600 dark:text-sky-400 flex items-center justify-center shrink-0 mt-0.5"
                    >
                        <Newspaper v-if="item.source_type === 'info'" class="w-4 h-4" />
                        <Megaphone v-else class="w-4 h-4" />
                    </div>
                    <div class="min-w-0 flex-1 space-y-0.5">
                        <div class="flex items-center justify-between gap-2">
                            <span :class="['px-2 py-0.5 rounded-full text-[10px] font-bold', badgeClass(item.source_type)]">
                                {{ item.badge }}
                            </span>
                            <span class="text-[10px] text-slate-400 shrink-0">{{ item.timestamp_formatted }}</span>
                        </div>
                        <p class="text-xs font-extrabold text-slate-900 dark:text-white group-hover:text-blue-600 dark:group-hover:text-sky-400 line-clamp-1">
                            {{ item.title }}
                        </p>
                        <p class="text-[11px] text-slate-500 dark:text-slate-400 line-clamp-2 leading-relaxed">
                            {{ item.body }}
                        </p>
                    </div>
                    <ExternalLink class="w-3.5 h-3.5 text-slate-300 group-hover:text-blue-500 shrink-0 mt-1" />
                </a>
            </div>

            <!-- Popover Footer -->
            <div class="px-4 py-2.5 border-t border-slate-200 dark:border-slate-800 bg-slate-50/80 dark:bg-slate-800/50 flex items-center justify-between gap-2 text-xs">
                <Link
                    :href="route('public.infos.index')"
                    @click="inboxOpen = false"
                    class="font-bold text-slate-600 dark:text-slate-300 hover:text-blue-600"
                >
                    Semua Info Resmi
                </Link>
                <Link
                    :href="donorAuth ? `${route('donor.portal')}?tab=notifikasi` : route('donor.portal')"
                    @click="inboxOpen = false"
                    class="font-extrabold text-blue-600 dark:text-sky-400 hover:underline"
                >
                    {{ donorAuth ? 'Buka di Portal Donatur →' : 'Portal Donatur →' }}
                </Link>
            </div>
        </div>

        <!-- Install PWA Button -->
        <button
            v-if="canInstall"
            type="button"
            @click="handleInstallClick"
            title="Install Aplikasi ke Perangkat"
            class="inline-flex items-center gap-1.5 px-2.5 py-2 rounded-xl border border-blue-200 dark:border-blue-800 bg-blue-50 dark:bg-blue-950/60 text-blue-700 dark:text-sky-300 hover:bg-blue-100 text-xs font-bold whitespace-nowrap shrink-0 transition cursor-pointer"
        >
            <Download class="w-3.5 h-3.5" />
            <span class="hidden sm:inline">Install App</span>
        </button>

        <!-- iOS Install Guide Modal -->
        <div v-if="iosGuideOpen" class="fixed inset-0 z-50 bg-slate-900/60 flex items-end sm:items-center justify-center p-4">
            <div class="bg-white dark:bg-slate-900 border border-slate-200 dark:border-slate-800 rounded-2xl max-w-sm w-full p-5 space-y-3 shadow-2xl">
                <div class="flex items-center justify-between">
                    <h3 class="font-extrabold text-slate-900 dark:text-white text-sm">Install di iPhone / iPad</h3>
                    <button @click="iosGuideOpen = false" class="p-1 text-slate-400 hover:text-slate-700 cursor-pointer">
                        <X class="w-4 h-4" />
                    </button>
                </div>
                <p class="text-xs text-slate-600 dark:text-slate-300 leading-relaxed">
                    Untuk memasang aplikasi di perangkat Apple iOS, ketuk ikon
                    <Share class="w-3.5 h-3.5 inline text-blue-600 mx-0.5" />
                    <strong>Bagikan (Share)</strong> di Safari, lalu pilih <strong>"Add to Home Screen"</strong> (Tambahkan ke Layar Utama).
                </p>
                <button
                    type="button"
                    @click="iosGuideOpen = false"
                    class="w-full py-2 rounded-xl bg-blue-600 text-white text-xs font-bold cursor-pointer"
                >
                    Mengerti
                </button>
            </div>
        </div>

        <!-- Push Permission Error Toast -->
        <div
            v-if="pushError"
            class="fixed bottom-20 md:bottom-5 right-4 z-50 bg-red-600 text-white text-xs font-semibold px-4 py-2.5 rounded-xl shadow-lg flex items-center gap-2"
        >
            <span>{{ pushError }}</span>
            <button type="button" @click="pushError = ''" class="cursor-pointer"><X class="w-3.5 h-3.5" /></button>
        </div>
    </div>
</template>
