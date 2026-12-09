<script setup>
import { ref, computed } from 'vue';
import { Head, Link } from '@inertiajs/vue3';
import AdminLayout from '@/Layouts/AdminLayout.vue';
import { formatRupiah, formatNumber } from '@/Utils/formatters';
import {
    Chart as ChartJS,
    CategoryScale,
    LinearScale,
    PointElement,
    LineElement,
    Tooltip,
    Legend,
    Filler,
} from 'chart.js';
import { Line } from 'vue-chartjs';
import { Wallet, Heart, LayoutGrid, PieChart, ArrowRight } from 'lucide-vue-next';

ChartJS.register(CategoryScale, LinearScale, PointElement, LineElement, Tooltip, Legend, Filler);

const props = defineProps({
    summary: Object,
    grandTotal: Object,
    activeProgramsCount: Number,
    filters: Object,
    trend: Array,
    monthlyTrend: Array,
    latestTransactions: Array,
});

const chartMode = ref('monthly');

const chartData = computed(() => {
    const source = chartMode.value === 'monthly' ? (props.monthlyTrend || []) : (props.trend || []);
    return {
        labels: source.map((t) => t.label),
        datasets: [
            {
                label: 'Bruto (Rp)',
                data: source.map((t) => t.gross),
                borderColor: '#2563eb',
                backgroundColor: 'rgba(37, 99, 235, 0.14)',
                fill: true,
                tension: 0.35,
            },
            {
                label: 'Neto (Rp)',
                data: source.map((t) => t.net),
                borderColor: '#10b981',
                backgroundColor: 'rgba(16, 185, 129, 0.08)',
                fill: false,
                tension: 0.35,
            },
        ],
    };
});

const chartOptions = {
    responsive: true,
    maintainAspectRatio: false,
    plugins: {
        legend: {
            position: 'bottom',
        },
    },
    scales: {
        y: {
            beginAtZero: true,
        },
    },
};

function statusBadge(status) {
    return {
        paid: 'bg-emerald-100 dark:bg-emerald-950 text-emerald-700 dark:text-emerald-300',
        pending: 'bg-amber-100 dark:bg-amber-950 text-amber-700 dark:text-amber-300',
        expired: 'bg-slate-200 dark:bg-slate-800 text-slate-600 dark:text-slate-300',
        failed: 'bg-red-100 dark:bg-red-950 text-red-700 dark:text-red-300',
    }[status] || 'bg-slate-100 text-slate-600';
}
</script>

<template>
    <Head title="Dashboard Admin" />
    <AdminLayout>
        <template #header>Dashboard Admin ({{ filters.start_date }} s.d. {{ filters.end_date }})</template>

        <!-- 4 Colorful Stat Cards Matching Mockup -->
        <div class="grid grid-cols-2 xl:grid-cols-4 gap-4">
            <div class="rounded-2xl p-5 bg-gradient-to-br from-blue-600 to-sky-500 text-white shadow-md">
                <div class="flex items-center justify-between text-xs font-bold uppercase text-blue-100 mb-2">
                    <span>Total Donasi</span>
                    <Wallet class="w-5 h-5 text-white/90" />
                </div>
                <div class="text-xl sm:text-2xl font-extrabold truncate">{{ formatRupiah(summary.gross_total) }}</div>
                <p class="text-[11px] text-blue-100 mt-1">Neto: {{ formatRupiah(summary.net_total) }}</p>
            </div>

            <div class="rounded-2xl p-5 bg-gradient-to-br from-emerald-500 to-teal-500 text-white shadow-md">
                <div class="flex items-center justify-between text-xs font-bold uppercase text-emerald-100 mb-2">
                    <span>Total Donatur</span>
                    <Heart class="w-5 h-5 text-white/90" />
                </div>
                <div class="text-xl sm:text-2xl font-extrabold">{{ formatNumber(summary.unique_donor_count) }}</div>
                <p class="text-[11px] text-emerald-100 mt-1">{{ formatNumber(summary.transaction_count) }} Transaksi Lunas</p>
            </div>

            <div class="rounded-2xl p-5 bg-gradient-to-br from-amber-400 to-orange-500 text-white shadow-md">
                <div class="flex items-center justify-between text-xs font-bold uppercase text-amber-50 mb-2">
                    <span>Program Aktif</span>
                    <LayoutGrid class="w-5 h-5 text-white/90" />
                </div>
                <div class="text-xl sm:text-2xl font-extrabold">{{ formatNumber(activeProgramsCount) }}</div>
                <p class="text-[11px] text-amber-50 mt-1">Tersalurkan: {{ formatRupiah(summary.disbursement_total) }}</p>
            </div>

            <div class="rounded-2xl p-5 bg-gradient-to-br from-purple-600 to-indigo-600 text-white shadow-md">
                <div class="flex items-center justify-between text-xs font-bold uppercase text-purple-100 mb-2">
                    <span>Capaian Target</span>
                    <PieChart class="w-5 h-5 text-white/90" />
                </div>
                <div class="text-xl sm:text-2xl font-extrabold">{{ grandTotal?.achievement_percent ?? 0 }}%</div>
                <p class="text-[11px] text-purple-100 mt-1">Sisa Saldo: {{ formatRupiah(summary.remaining_balance) }}</p>
            </div>
        </div>

        <!-- Trend Chart & Latest Transactions -->
        <div class="grid grid-cols-1 xl:grid-cols-12 gap-6">
            <div class="xl:col-span-7 bg-white dark:bg-slate-900 rounded-2xl border border-slate-200 dark:border-slate-800 p-5 shadow-xs">
                <div class="flex flex-wrap items-center justify-between gap-2 mb-4">
                    <h2 class="font-bold text-slate-900 dark:text-white">
                        {{ chartMode === 'monthly' ? 'Tren Donasi 6 Bulan Terakhir' : 'Tren Donasi 14 Hari Terakhir' }}
                    </h2>
                    <div class="flex items-center gap-2">
                        <div class="inline-flex bg-slate-100 dark:bg-slate-800 p-0.5 rounded-xl text-xs font-bold">
                            <button
                                type="button"
                                @click="chartMode = 'monthly'"
                                :class="['px-2.5 py-1 rounded-lg cursor-pointer', chartMode === 'monthly' ? 'bg-blue-600 text-white' : 'text-slate-600 dark:text-slate-300']"
                            >
                                6 Bulan
                            </button>
                            <button
                                type="button"
                                @click="chartMode = 'daily'"
                                :class="['px-2.5 py-1 rounded-lg cursor-pointer', chartMode === 'daily' ? 'bg-blue-600 text-white' : 'text-slate-600 dark:text-slate-300']"
                            >
                                14 Hari
                            </button>
                        </div>
                        <Link
                            :href="route('admin.reports.programs')"
                            class="text-xs font-bold text-blue-600 dark:text-sky-400 hover:underline inline-flex items-center gap-1"
                        >
                            Rincian <ArrowRight class="w-3.5 h-3.5" />
                        </Link>
                    </div>
                </div>
                <div class="h-72">
                    <Line :data="chartData" :options="chartOptions" />
                </div>
            </div>

            <div class="xl:col-span-5 bg-white dark:bg-slate-900 rounded-2xl border border-slate-200 dark:border-slate-800 p-5 shadow-xs flex flex-col">
                <div class="flex items-center justify-between mb-4">
                    <h2 class="font-bold text-slate-900 dark:text-white">5 Transaksi Terbaru</h2>
                    <Link
                        :href="route('admin.transactions.index')"
                        class="text-xs font-bold text-blue-600 dark:text-sky-400 hover:underline"
                    >
                        Semua Transaksi
                    </Link>
                </div>

                <div class="flex-1 space-y-3">
                    <p v-if="latestTransactions.length === 0" class="text-sm text-slate-400 text-center py-8">
                        Belum ada transaksi tercatat.
                    </p>
                    <div
                        v-for="tx in latestTransactions"
                        :key="tx.id"
                        class="p-3.5 rounded-2xl bg-slate-50 dark:bg-slate-800/70 border border-slate-200/70 dark:border-slate-700 flex items-center justify-between gap-3"
                    >
                        <div class="min-w-0">
                            <div class="flex items-center gap-2">
                                <span class="text-xs font-mono font-bold text-slate-900 dark:text-white">{{ tx.invoice_number }}</span>
                                <span :class="['px-2 py-0.5 rounded-full text-[10px] font-bold uppercase', statusBadge(tx.status)]">
                                    {{ tx.status === 'paid' ? 'Berhasil' : tx.status }}
                                </span>
                            </div>
                            <div class="text-xs font-semibold text-slate-700 dark:text-slate-300 truncate mt-0.5">
                                {{ tx.donor_name }} &bull; {{ tx.program_titles }}
                            </div>
                            <div class="text-[11px] text-slate-400">{{ tx.created_at }} &bull; {{ tx.payment_channel.toUpperCase() }}</div>
                        </div>
                        <div class="text-right shrink-0">
                            <div class="text-sm font-extrabold text-blue-700 dark:text-sky-400">{{ formatRupiah(tx.gross_amount) }}</div>
                        </div>
                    </div>
                </div>
            </div>
        </div>
    </AdminLayout>
</template>
