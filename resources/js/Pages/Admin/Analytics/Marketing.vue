<script setup>
import { computed } from 'vue';
import { Head, Link } from '@inertiajs/vue3';
import AdminLayout from '@/Layouts/AdminLayout.vue';
import { formatNumber } from '@/Utils/formatters';
import {
    Chart as ChartJS,
    CategoryScale,
    LinearScale,
    BarElement,
    ArcElement,
    Tooltip,
    Legend,
} from 'chart.js';
import { Bar, Doughnut } from 'vue-chartjs';
import { Smartphone, BellRing, Send, MousePointerClick, Eye } from 'lucide-vue-next';

ChartJS.register(CategoryScale, LinearScale, BarElement, ArcElement, Tooltip, Legend);

const props = defineProps({
    kpi: Object,
    platformBreakdown: Array,
    browserBreakdown: Array,
    campaigns: Array,
    topInfos: Array,
});

const campaignChartData = computed(() => {
    const recent = [...props.campaigns].slice(0, 8).reverse();
    return {
        labels: recent.map((c) => (c.title.length > 22 ? c.title.slice(0, 22) + '...' : c.title)),
        datasets: [
            {
                label: 'Terkirim',
                data: recent.map((c) => c.sent_count),
                backgroundColor: '#2563eb',
                borderRadius: 6,
            },
            {
                label: 'Diterima Device',
                data: recent.map((c) => c.delivered_count),
                backgroundColor: '#10b981',
                borderRadius: 6,
            },
            {
                label: 'Terbuka / Diklik',
                data: recent.map((c) => c.clicked_count),
                backgroundColor: '#f59e0b',
                borderRadius: 6,
            },
        ],
    };
});

const platformChartData = computed(() => ({
    labels: props.platformBreakdown.length ? props.platformBreakdown.map((p) => p.platform) : ['Belum ada data'],
    datasets: [
        {
            data: props.platformBreakdown.length ? props.platformBreakdown.map((p) => p.total) : [1],
            backgroundColor: props.platformBreakdown.length
                ? ['#2563eb', '#10b981', '#f59e0b', '#8b5cf6', '#06b6d4']
                : ['#cbd5e1'],
        },
    ],
}));

const barOptions = {
    responsive: true,
    maintainAspectRatio: false,
    plugins: { legend: { position: 'bottom' } },
    scales: { y: { beginAtZero: true } },
};

const doughnutOptions = {
    responsive: true,
    maintainAspectRatio: false,
    plugins: { legend: { position: 'bottom' } },
};
</script>

<template>
    <Head title="Analitik Marketing & PWA" />
    <AdminLayout>
        <template #header>Analitik Marketing, PWA &amp; Broadcast</template>

        <!-- 4 Marketing KPI Cards -->
        <div class="grid grid-cols-2 xl:grid-cols-4 gap-4">
            <div class="rounded-2xl p-5 bg-gradient-to-br from-blue-600 to-sky-500 text-white shadow-md">
                <div class="flex items-center justify-between text-xs font-bold uppercase text-blue-100 mb-2">
                    <span>Device Install PWA</span>
                    <Smartphone class="w-5 h-5" />
                </div>
                <div class="text-2xl font-extrabold">{{ formatNumber(kpi.total_installs) }}</div>
                <p class="text-[11px] text-blue-100 mt-1">Aktif 30 hari: {{ formatNumber(kpi.active_installs_30d) }} perangkat</p>
            </div>

            <div class="rounded-2xl p-5 bg-gradient-to-br from-emerald-500 to-teal-500 text-white shadow-md">
                <div class="flex items-center justify-between text-xs font-bold uppercase text-emerald-100 mb-2">
                    <span>Subscriber Push</span>
                    <BellRing class="w-5 h-5" />
                </div>
                <div class="text-2xl font-extrabold">{{ formatNumber(kpi.total_subscribers) }}</div>
                <p class="text-[11px] text-emerald-100 mt-1">{{ kpi.donor_subscribers }} Donatur &bull; {{ kpi.admin_subscribers }} Admin</p>
            </div>

            <div class="rounded-2xl p-5 bg-gradient-to-br from-purple-600 to-indigo-600 text-white shadow-md">
                <div class="flex items-center justify-between text-xs font-bold uppercase text-purple-100 mb-2">
                    <span>Notif Diterima</span>
                    <Send class="w-5 h-5" />
                </div>
                <div class="text-2xl font-extrabold">{{ formatNumber(kpi.total_delivered) }}</div>
                <p class="text-[11px] text-purple-100 mt-1">Dari {{ formatNumber(kpi.total_sent) }} terkirim (Delivery {{ kpi.delivery_rate }}%)</p>
            </div>

            <div class="rounded-2xl p-5 bg-gradient-to-br from-amber-500 to-orange-500 text-white shadow-md">
                <div class="flex items-center justify-between text-xs font-bold uppercase text-amber-50 mb-2">
                    <span>Pesan Terbuka (CTR)</span>
                    <MousePointerClick class="w-5 h-5" />
                </div>
                <div class="text-2xl font-extrabold">{{ kpi.open_rate }}%</div>
                <p class="text-[11px] text-amber-50 mt-1">{{ formatNumber(kpi.total_clicked) }} klik notif &bull; {{ formatNumber(kpi.total_wa_clicks) }} klik WA</p>
            </div>
        </div>

        <!-- Charts Row -->
        <div class="grid grid-cols-1 xl:grid-cols-12 gap-6">
            <div class="xl:col-span-8 bg-white dark:bg-slate-900 rounded-2xl border border-slate-200 dark:border-slate-800 p-5 shadow-xs">
                <h2 class="font-bold text-slate-900 dark:text-white mb-4">Performa Broadcast Push (Terkirim vs Diterima vs Terbuka)</h2>
                <div class="h-72">
                    <Bar :data="campaignChartData" :options="barOptions" />
                </div>
            </div>

            <div class="xl:col-span-4 bg-white dark:bg-slate-900 rounded-2xl border border-slate-200 dark:border-slate-800 p-5 shadow-xs space-y-4">
                <h2 class="font-bold text-slate-900 dark:text-white">Distribusi OS Install PWA</h2>
                <div class="h-56">
                    <Doughnut :data="platformChartData" :options="doughnutOptions" />
                </div>
                <div v-if="browserBreakdown.length > 0" class="flex flex-wrap gap-1.5 pt-2 border-t border-slate-100 dark:border-slate-800">
                    <span
                        v-for="b in browserBreakdown"
                        :key="b.browser"
                        class="text-[11px] font-semibold px-2.5 py-1 rounded-full bg-slate-100 dark:bg-slate-800 text-slate-700 dark:text-slate-300"
                    >
                        {{ b.browser }}: {{ b.total }}
                    </span>
                </div>
            </div>
        </div>

        <!-- Campaign Performance Table -->
        <div class="bg-white dark:bg-slate-900 rounded-2xl border border-slate-200 dark:border-slate-800 shadow-xs overflow-hidden">
            <div class="px-5 py-4 border-b border-slate-200 dark:border-slate-800 flex items-center justify-between">
                <h2 class="font-bold text-slate-900 dark:text-white">Riwayat &amp; Statistik Kampanye Push Broadcast</h2>
                <span class="text-xs text-slate-400">Total {{ formatNumber(kpi.total_campaigns) }} kampanye</span>
            </div>
            <div class="overflow-x-auto">
                <table class="w-full text-xs sm:text-sm text-left">
                    <thead class="bg-slate-50 dark:bg-slate-800/80 text-slate-600 dark:text-slate-300 uppercase text-[11px] font-bold border-b border-slate-200 dark:border-slate-800">
                        <tr>
                            <th class="px-4 py-3">Judul Kampanye</th>
                            <th class="px-4 py-3">Waktu Kirim</th>
                            <th class="px-4 py-3">Target</th>
                            <th class="px-4 py-3 text-right">Terkirim</th>
                            <th class="px-4 py-3 text-right">Diterima</th>
                            <th class="px-4 py-3 text-right">Terbuka (Klik)</th>
                            <th class="px-4 py-3 text-right">Delivery Rate</th>
                            <th class="px-4 py-3 text-right">Open Rate (CTR)</th>
                        </tr>
                    </thead>
                    <tbody class="divide-y divide-slate-100 dark:divide-slate-800">
                        <tr v-if="campaigns.length === 0">
                            <td colspan="8" class="px-4 py-8 text-center text-slate-400">Belum ada riwayat broadcast push.</td>
                        </tr>
                        <tr v-for="c in campaigns" :key="c.id" class="hover:bg-slate-50/70 dark:hover:bg-slate-800/50">
                            <td class="px-4 py-3">
                                <div class="font-bold text-slate-900 dark:text-white">{{ c.title }}</div>
                                <div class="text-[11px] font-mono text-slate-400">{{ c.target_url }}</div>
                            </td>
                            <td class="px-4 py-3 text-slate-500 dark:text-slate-400 whitespace-nowrap">{{ c.sent_at }}</td>
                            <td class="px-4 py-3 uppercase text-xs font-bold text-blue-600 dark:text-sky-400">{{ c.target_group }}</td>
                            <td class="px-4 py-3 text-right font-semibold">{{ formatNumber(c.sent_count) }}</td>
                            <td class="px-4 py-3 text-right font-semibold text-emerald-600 dark:text-emerald-400">{{ formatNumber(c.delivered_count) }}</td>
                            <td class="px-4 py-3 text-right font-bold text-amber-600 dark:text-amber-400">{{ formatNumber(c.clicked_count) }}</td>
                            <td class="px-4 py-3 text-right">{{ c.delivery_rate }}%</td>
                            <td class="px-4 py-3 text-right font-extrabold text-blue-700 dark:text-sky-400">{{ c.open_rate }}%</td>
                        </tr>
                    </tbody>
                </table>
            </div>
        </div>

        <!-- Top Info Content Engagement -->
        <div class="bg-white dark:bg-slate-900 rounded-2xl border border-slate-200 dark:border-slate-800 shadow-xs overflow-hidden">
            <div class="px-5 py-4 border-b border-slate-200 dark:border-slate-800 flex items-center justify-between">
                <h2 class="font-bold text-slate-900 dark:text-white">Performa Pembaca Halaman Info &amp; Klik WhatsApp</h2>
                <span class="inline-flex items-center gap-1 text-xs font-semibold text-slate-500 dark:text-slate-400">
                    <Eye class="w-4 h-4" /> Total Views: {{ formatNumber(kpi.total_info_views) }}
                </span>
            </div>
            <div class="overflow-x-auto">
                <table class="w-full text-xs sm:text-sm text-left">
                    <thead class="bg-slate-50 dark:bg-slate-800/80 text-slate-600 dark:text-slate-300 uppercase text-[11px] font-bold border-b border-slate-200 dark:border-slate-800">
                        <tr>
                            <th class="px-4 py-3">Judul Info</th>
                            <th class="px-4 py-3">Kategori</th>
                            <th class="px-4 py-3 text-right">Total Dibaca (Views)</th>
                            <th class="px-4 py-3 text-right">Klik Link dari WA</th>
                            <th class="px-4 py-3">Push Terakhir</th>
                        </tr>
                    </thead>
                    <tbody class="divide-y divide-slate-100 dark:divide-slate-800">
                        <tr v-if="topInfos.length === 0">
                            <td colspan="5" class="px-4 py-8 text-center text-slate-400">Belum ada halaman info yang dipublikasikan.</td>
                        </tr>
                        <tr v-for="info in topInfos" :key="info.id" class="hover:bg-slate-50/70 dark:hover:bg-slate-800/50">
                            <td class="px-4 py-3">
                                <Link :href="route('public.infos.show', info.slug)" target="_blank" class="font-bold text-blue-700 dark:text-sky-400 hover:underline">
                                    {{ info.title }}
                                </Link>
                            </td>
                            <td class="px-4 py-3 text-slate-600 dark:text-slate-300">{{ info.category }}</td>
                            <td class="px-4 py-3 text-right font-bold text-slate-900 dark:text-white">{{ formatNumber(info.views_count) }}</td>
                            <td class="px-4 py-3 text-right font-bold text-emerald-600 dark:text-emerald-400">{{ formatNumber(info.wa_clicks_count) }}</td>
                            <td class="px-4 py-3 text-slate-500 dark:text-slate-400">{{ info.last_pushed_at || '-' }}</td>
                        </tr>
                    </tbody>
                </table>
            </div>
        </div>
    </AdminLayout>
</template>
