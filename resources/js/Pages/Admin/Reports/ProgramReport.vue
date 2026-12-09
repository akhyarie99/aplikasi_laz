<script setup>
import { ref } from 'vue';
import { Head, router } from '@inertiajs/vue3';
import axios from 'axios';
import AdminLayout from '@/Layouts/AdminLayout.vue';
import { formatRupiah, formatNumber } from '@/Utils/formatters';
import { FileSpreadsheet, FileText, Filter, X } from 'lucide-vue-next';

const props = defineProps({
    report: Object,
    categories: Array,
});

const startDate = ref(props.report.filters.start_date);
const endDate = ref(props.report.filters.end_date);
const categoryId = ref(props.report.filters.category_id || '');
const channel = ref(props.report.filters.channel || 'all');

const drillModalOpen = ref(false);
const drillLoading = ref(false);
const drillProgram = ref(null);
const drillTransactions = ref([]);

function applyFilters() {
    router.get(
        route('admin.reports.programs'),
        {
            start_date: startDate.value,
            end_date: endDate.value,
            category_id: categoryId.value || undefined,
            channel: channel.value,
        },
        {
            preserveState: true,
            replace: true,
        }
    );
}

function exportUrl(routeName) {
    const params = new URLSearchParams({
        start_date: startDate.value,
        end_date: endDate.value,
        channel: channel.value,
    });
    if (categoryId.value) {
        params.set('category_id', categoryId.value);
    }
    return route(routeName) + '?' + params.toString();
}

async function openDrillDown(programRow) {
    drillProgram.value = programRow;
    drillModalOpen.value = true;
    drillLoading.value = true;
    drillTransactions.value = [];

    try {
        const res = await axios.get(route('admin.reports.programs.transactions', programRow.program_id), {
            params: {
                start_date: startDate.value,
                end_date: endDate.value,
                channel: channel.value,
            },
        });
        drillTransactions.value = res.data.transactions || [];
    } finally {
        drillLoading.value = false;
    }
}
</script>

<template>
    <Head title="Laporan Keuangan per Program" />
    <AdminLayout>
        <template #header>Laporan Keuangan Terpisah per Program &amp; Grand Total</template>

        <div class="bg-white dark:bg-slate-900 rounded-2xl border border-slate-200 dark:border-slate-800 p-5 shadow-xs space-y-4">
            <div class="grid grid-cols-1 sm:grid-cols-2 lg:grid-cols-5 gap-3 items-end">
                <div>
                    <label class="block text-xs font-bold text-slate-600 dark:text-slate-300 mb-1">Tanggal Mulai</label>
                    <input v-model="startDate" type="date" class="w-full px-3 py-2 rounded-xl border border-slate-300 dark:border-slate-700 bg-white dark:bg-slate-800 text-slate-900 dark:text-white text-sm" />
                </div>
                <div>
                    <label class="block text-xs font-bold text-slate-600 dark:text-slate-300 mb-1">Tanggal Akhir</label>
                    <input v-model="endDate" type="date" class="w-full px-3 py-2 rounded-xl border border-slate-300 dark:border-slate-700 bg-white dark:bg-slate-800 text-slate-900 dark:text-white text-sm" />
                </div>
                <div>
                    <label class="block text-xs font-bold text-slate-600 dark:text-slate-300 mb-1">Kategori Akad (PSAK 109)</label>
                    <select v-model="categoryId" class="w-full px-3 py-2 rounded-xl border border-slate-300 dark:border-slate-700 bg-white dark:bg-slate-800 text-slate-900 dark:text-white text-sm">
                        <option value="">Semua Akad</option>
                        <option v-for="cat in categories" :key="cat.id" :value="cat.id">{{ cat.name }}</option>
                    </select>
                </div>
                <div>
                    <label class="block text-xs font-bold text-slate-600 dark:text-slate-300 mb-1">Sumber Transaksi</label>
                    <select v-model="channel" class="w-full px-3 py-2 rounded-xl border border-slate-300 dark:border-slate-700 bg-white dark:bg-slate-800 text-slate-900 dark:text-white text-sm">
                        <option value="all">Semua Kanal</option>
                        <option value="online">Online (Midtrans)</option>
                        <option value="offline">Offline (Tunai / Transfer Manual)</option>
                    </select>
                </div>
                <div class="flex gap-2">
                    <button
                        type="button"
                        @click="applyFilters"
                        class="flex-1 inline-flex items-center justify-center gap-1.5 px-4 py-2 rounded-xl bg-blue-600 hover:bg-blue-700 text-white text-sm font-bold transition cursor-pointer"
                    >
                        <Filter class="w-4 h-4" />
                        Terapkan
                    </button>
                </div>
            </div>

            <div class="flex flex-wrap gap-2 pt-2 border-t border-slate-100 dark:border-slate-800">
                <a
                    :href="exportUrl('admin.reports.programs.excel')"
                    class="inline-flex items-center gap-1.5 px-4 py-2 rounded-xl bg-emerald-50 dark:bg-emerald-950/60 hover:bg-emerald-100 text-emerald-700 dark:text-emerald-300 border border-emerald-200 dark:border-emerald-800 text-xs font-bold transition"
                >
                    <FileSpreadsheet class="w-4 h-4" />
                    Ekspor Excel (2 Sheet .xlsx)
                </a>
                <a
                    :href="exportUrl('admin.reports.programs.pdf')"
                    class="inline-flex items-center gap-1.5 px-4 py-2 rounded-xl bg-amber-50 dark:bg-amber-950/60 hover:bg-amber-100 text-amber-800 dark:text-amber-300 border border-amber-200 dark:border-amber-800 text-xs font-bold transition"
                >
                    <FileText class="w-4 h-4" />
                    Ekspor PDF Resmi (Kop Surat)
                </a>
            </div>
        </div>

        <div class="grid grid-cols-1 sm:grid-cols-2 lg:grid-cols-4 gap-4">
            <div class="bg-white dark:bg-slate-900 rounded-2xl p-4 border border-slate-200 dark:border-slate-800">
                <span class="text-xs font-bold text-slate-400 uppercase">Total Penghimpunan Bruto</span>
                <div class="text-xl font-extrabold text-slate-900 dark:text-white mt-1">{{ formatRupiah(report.summary.gross_total) }}</div>
            </div>
            <div class="bg-white dark:bg-slate-900 rounded-2xl p-4 border border-slate-200 dark:border-slate-800">
                <span class="text-xs font-bold text-slate-400 uppercase">Total Biaya Gateway / MDR</span>
                <div class="text-xl font-extrabold text-amber-600 dark:text-amber-400 mt-1">{{ formatRupiah(report.summary.mdr_total) }}</div>
            </div>
            <div class="bg-white dark:bg-slate-900 rounded-2xl p-4 border border-slate-200 dark:border-slate-800">
                <span class="text-xs font-bold text-slate-400 uppercase">Total Penghimpunan Neto</span>
                <div class="text-xl font-extrabold text-blue-700 dark:text-sky-400 mt-1">{{ formatRupiah(report.summary.net_total) }}</div>
            </div>
            <div class="bg-white dark:bg-slate-900 rounded-2xl p-4 border border-slate-200 dark:border-slate-800">
                <span class="text-xs font-bold text-slate-400 uppercase">Transaksi Lunas &amp; Donatur Unik</span>
                <div class="text-xl font-extrabold text-slate-900 dark:text-white mt-1">
                    {{ formatNumber(report.summary.transaction_count) }} Trx / {{ formatNumber(report.summary.unique_donor_count) }} Donatur
                </div>
            </div>
        </div>

        <div class="bg-white dark:bg-slate-900 rounded-2xl border border-slate-200 dark:border-slate-800 shadow-xs overflow-hidden">
            <div class="px-5 py-4 border-b border-slate-200 dark:border-slate-800 flex items-center justify-between">
                <h2 class="font-bold text-slate-900 dark:text-white">Rincian Terpisah per Program</h2>
                <span class="text-xs text-slate-500 dark:text-slate-400">Klik nama program untuk melihat daftar transaksi</span>
            </div>
            <div class="overflow-x-auto">
                <table class="w-full text-xs sm:text-sm text-left">
                    <thead class="bg-slate-50 dark:bg-slate-800/80 text-slate-600 dark:text-slate-300 uppercase text-[11px] font-bold border-b border-slate-200 dark:border-slate-800">
                        <tr>
                            <th class="px-4 py-3">Kode</th>
                            <th class="px-4 py-3">Nama Program</th>
                            <th class="px-4 py-3">Kategori</th>
                            <th class="px-4 py-3 text-right">Trx</th>
                            <th class="px-4 py-3 text-right">Bruto (Rp)</th>
                            <th class="px-4 py-3 text-right">MDR (Rp)</th>
                            <th class="px-4 py-3 text-right">Neto (Rp)</th>
                            <th class="px-4 py-3 text-right">Target (Rp)</th>
                            <th class="px-4 py-3 text-right">Capaian</th>
                            <th class="px-4 py-3 text-right">Penyaluran (Rp)</th>
                            <th class="px-4 py-3 text-right">Sisa Saldo (Rp)</th>
                        </tr>
                    </thead>
                    <tbody class="divide-y divide-slate-100 dark:divide-slate-800">
                        <tr v-for="row in report.programs" :key="row.program_id" class="hover:bg-slate-50/80 dark:hover:bg-slate-800/50">
                            <td class="px-4 py-3 font-mono text-xs font-semibold text-slate-500 dark:text-slate-400">{{ row.code }}</td>
                            <td class="px-4 py-3">
                                <button
                                    type="button"
                                    @click="openDrillDown(row)"
                                    class="font-bold text-blue-700 dark:text-sky-400 hover:underline text-left cursor-pointer"
                                >
                                    {{ row.title }}
                                </button>
                            </td>
                            <td class="px-4 py-3 text-slate-600 dark:text-slate-300">{{ row.category_name }}</td>
                            <td class="px-4 py-3 text-right">{{ formatNumber(row.transaction_count) }}</td>
                            <td class="px-4 py-3 text-right font-semibold">{{ formatRupiah(row.gross_amount) }}</td>
                            <td class="px-4 py-3 text-right text-amber-600 dark:text-amber-400">{{ formatRupiah(row.admin_fee) }}</td>
                            <td class="px-4 py-3 text-right font-bold text-blue-700 dark:text-sky-400">{{ formatRupiah(row.net_amount) }}</td>
                            <td class="px-4 py-3 text-right text-slate-500 dark:text-slate-400">{{ formatRupiah(row.target_amount) }}</td>
                            <td class="px-4 py-3 text-right font-semibold">{{ row.achievement_percent }}%</td>
                            <td class="px-4 py-3 text-right text-slate-700 dark:text-slate-300">{{ formatRupiah(row.disbursed_amount) }}</td>
                            <td class="px-4 py-3 text-right font-bold text-slate-900 dark:text-white">{{ formatRupiah(row.remaining_balance) }}</td>
                        </tr>
                    </tbody>
                    <tfoot class="bg-blue-50 dark:bg-slate-800 border-t-2 border-blue-600 font-extrabold text-slate-900 dark:text-white">
                        <tr>
                            <td colspan="3" class="px-4 py-3.5 uppercase text-xs tracking-wider text-blue-900 dark:text-sky-300">
                                TOTAL KESELURUHAN (GRAND TOTAL)
                            </td>
                            <td class="px-4 py-3.5 text-right">{{ formatNumber(report.grand_total.transaction_count) }}</td>
                            <td class="px-4 py-3.5 text-right">{{ formatRupiah(report.grand_total.gross_amount) }}</td>
                            <td class="px-4 py-3.5 text-right text-amber-600 dark:text-amber-400">{{ formatRupiah(report.grand_total.admin_fee) }}</td>
                            <td class="px-4 py-3.5 text-right text-blue-700 dark:text-sky-400">{{ formatRupiah(report.grand_total.net_amount) }}</td>
                            <td class="px-4 py-3.5 text-right">{{ formatRupiah(report.grand_total.target_amount) }}</td>
                            <td class="px-4 py-3.5 text-right">{{ report.grand_total.achievement_percent }}%</td>
                            <td class="px-4 py-3.5 text-right">{{ formatRupiah(report.grand_total.disbursed_amount) }}</td>
                            <td class="px-4 py-3.5 text-right">{{ formatRupiah(report.grand_total.remaining_balance) }}</td>
                        </tr>
                    </tfoot>
                </table>
            </div>
        </div>

        <div class="bg-white dark:bg-slate-900 rounded-2xl border border-slate-200 dark:border-slate-800 shadow-xs overflow-hidden">
            <div class="px-5 py-4 border-b border-slate-200 dark:border-slate-800">
                <h2 class="font-bold text-slate-900 dark:text-white">Rekapitulasi per Kanal Pembayaran (Rekonsiliasi)</h2>
            </div>
            <div class="overflow-x-auto">
                <table class="w-full text-sm text-left">
                    <thead class="bg-slate-50 dark:bg-slate-800/80 text-slate-600 dark:text-slate-300 uppercase text-[11px] font-bold border-b border-slate-200 dark:border-slate-800">
                        <tr>
                            <th class="px-4 py-3">Kanal Pembayaran</th>
                            <th class="px-4 py-3 text-right">Jumlah Transaksi</th>
                            <th class="px-4 py-3 text-right">Bruto (Rp)</th>
                            <th class="px-4 py-3 text-right">MDR (Rp)</th>
                            <th class="px-4 py-3 text-right">Neto (Rp)</th>
                        </tr>
                    </thead>
                    <tbody class="divide-y divide-slate-100 dark:divide-slate-800">
                        <tr v-if="report.channels.length === 0">
                            <td colspan="5" class="px-4 py-6 text-center text-slate-400">Belum ada transaksi pada periode ini.</td>
                        </tr>
                        <tr v-for="ch in report.channels" :key="ch.payment_type + ch.payment_channel">
                            <td class="px-4 py-3 font-semibold text-slate-900 dark:text-white">{{ ch.label }}</td>
                            <td class="px-4 py-3 text-right">{{ formatNumber(ch.transaction_count) }}</td>
                            <td class="px-4 py-3 text-right">{{ formatRupiah(ch.gross_amount) }}</td>
                            <td class="px-4 py-3 text-right text-amber-600 dark:text-amber-400">{{ formatRupiah(ch.admin_fee) }}</td>
                            <td class="px-4 py-3 text-right font-bold text-blue-700 dark:text-sky-400">{{ formatRupiah(ch.net_amount) }}</td>
                        </tr>
                    </tbody>
                </table>
            </div>
        </div>

        <!-- Drill-Down Modal -->
        <div v-if="drillModalOpen" class="fixed inset-0 z-50 bg-slate-900/60 flex items-center justify-center p-4">
            <div class="bg-white dark:bg-slate-900 border border-slate-200 dark:border-slate-800 rounded-2xl max-w-3xl w-full max-h-[85vh] flex flex-col shadow-2xl overflow-hidden">
                <div class="px-5 py-4 border-b border-slate-200 dark:border-slate-800 flex items-center justify-between">
                    <div>
                        <span class="text-xs font-mono text-blue-600 dark:text-sky-400 font-bold">{{ drillProgram?.code }}</span>
                        <h3 class="text-base font-extrabold text-slate-900 dark:text-white">Rincian Transaksi: {{ drillProgram?.title }}</h3>
                    </div>
                    <button @click="drillModalOpen = false" class="p-1.5 rounded-lg text-slate-400 hover:text-slate-700 dark:hover:text-white cursor-pointer">
                        <X class="w-5 h-5" />
                    </button>
                </div>
                <div class="p-5 overflow-y-auto flex-1">
                    <p v-if="drillLoading" class="text-center text-sm text-slate-500 py-8">Memuat data transaksi...</p>
                    <p v-else-if="drillTransactions.length === 0" class="text-center text-sm text-slate-500 py-8">
                        Tidak ada transaksi lunas pada filter ini.
                    </p>
                    <table v-else class="w-full text-xs sm:text-sm text-left">
                        <thead class="bg-slate-50 dark:bg-slate-800 text-slate-500 dark:text-slate-300 uppercase text-[11px] font-bold border-b dark:border-slate-700">
                            <tr>
                                <th class="px-3 py-2">Invoice</th>
                                <th class="px-3 py-2">Donatur</th>
                                <th class="px-3 py-2">Kanal</th>
                                <th class="px-3 py-2">Waktu Lunas</th>
                                <th class="px-3 py-2 text-right">Nominal</th>
                            </tr>
                        </thead>
                        <tbody class="divide-y divide-slate-100 dark:divide-slate-800">
                            <tr v-for="tx in drillTransactions" :key="tx.invoice_number">
                                <td class="px-3 py-2.5 font-mono font-semibold">{{ tx.invoice_number }}</td>
                                <td class="px-3 py-2.5">
                                    {{ tx.donor_name }}
                                    <span v-if="tx.is_anonymous" class="text-[10px] text-slate-400">(Anonim)</span>
                                </td>
                                <td class="px-3 py-2.5 uppercase">{{ tx.payment_channel }}</td>
                                <td class="px-3 py-2.5 text-slate-500 dark:text-slate-400">{{ tx.paid_at }}</td>
                                <td class="px-3 py-2.5 text-right font-bold text-blue-700 dark:text-sky-400">{{ formatRupiah(tx.amount) }}</td>
                            </tr>
                        </tbody>
                    </table>
                </div>
            </div>
        </div>
    </AdminLayout>
</template>
