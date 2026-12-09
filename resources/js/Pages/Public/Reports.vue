<script setup>
import { ref } from 'vue';
import { Head } from '@inertiajs/vue3';
import PublicLayout from '@/Layouts/PublicLayout.vue';
import { formatRupiah, formatNumber } from '@/Utils/formatters';
import { FileText, Download, Image as ImageIcon, ShieldCheck } from 'lucide-vue-next';

const props = defineProps({
    report: Object,
    categories: Array,
    documentations: Array,
});

const activeTab = ref('laporan');
</script>

<template>
    <Head title="Laporan & Transparansi" />
    <PublicLayout>
        <div class="max-w-6xl mx-auto px-4 sm:px-6 py-6 sm:py-8 space-y-6">
            <div class="flex flex-col sm:flex-row sm:items-center justify-between gap-4">
                <div>
                    <h1 class="text-xl sm:text-2xl font-extrabold text-slate-900 dark:text-white">
                        Laporan &amp; Transparansi
                    </h1>
                    <p class="text-xs sm:text-sm text-slate-500 dark:text-slate-400">
                        Akuntabilitas dana terpisah per program sesuai standar PSAK 109
                    </p>
                </div>

                <!-- Segmented Tabs (Mockup Screen 5) -->
                <div class="inline-flex bg-slate-200/80 dark:bg-slate-800 p-1 rounded-2xl self-start">
                    <button
                        type="button"
                        @click="activeTab = 'laporan'"
                        :class="[
                            'px-5 py-2 rounded-xl text-xs sm:text-sm font-bold transition cursor-pointer',
                            activeTab === 'laporan'
                                ? 'bg-blue-600 text-white shadow-xs'
                                : 'text-slate-600 dark:text-slate-300',
                        ]"
                    >
                        Laporan
                    </button>
                    <button
                        type="button"
                        @click="activeTab = 'dokumentasi'"
                        :class="[
                            'px-5 py-2 rounded-xl text-xs sm:text-sm font-bold transition cursor-pointer',
                            activeTab === 'dokumentasi'
                                ? 'bg-blue-600 text-white shadow-xs'
                                : 'text-slate-600 dark:text-slate-300',
                        ]"
                    >
                        Dokumentasi
                    </button>
                </div>
            </div>

            <!-- TAB LAPORAN -->
            <div v-if="activeTab === 'laporan'" class="space-y-6">
                <!-- Executive Grand Total Cards -->
                <div class="grid grid-cols-1 sm:grid-cols-3 gap-4">
                    <div class="bg-white dark:bg-slate-900 rounded-2xl p-5 border border-slate-200 dark:border-slate-800 shadow-xs">
                        <span class="text-xs font-bold uppercase text-slate-400">Total Penghimpunan Bulan Ini</span>
                        <div class="text-2xl font-extrabold text-blue-700 dark:text-sky-400 mt-1">
                            {{ formatRupiah(report.summary.gross_total) }}
                        </div>
                    </div>
                    <div class="bg-white dark:bg-slate-900 rounded-2xl p-5 border border-slate-200 dark:border-slate-800 shadow-xs">
                        <span class="text-xs font-bold uppercase text-slate-400">Total Penyaluran</span>
                        <div class="text-2xl font-extrabold text-emerald-600 dark:text-emerald-400 mt-1">
                            {{ formatRupiah(report.summary.disbursement_total) }}
                        </div>
                    </div>
                    <div class="bg-white dark:bg-slate-900 rounded-2xl p-5 border border-slate-200 dark:border-slate-800 shadow-xs">
                        <span class="text-xs font-bold uppercase text-slate-400">Donatur Terverifikasi</span>
                        <div class="text-2xl font-extrabold text-slate-900 dark:text-white mt-1">
                            {{ formatNumber(report.summary.unique_donor_count) }} Orang
                        </div>
                    </div>
                </div>

                <!-- Downloadable Public PDF Report Card -->
                <div class="bg-white dark:bg-slate-900 rounded-2xl border border-slate-200 dark:border-slate-800 p-5 flex flex-col sm:flex-row sm:items-center justify-between gap-4 shadow-xs">
                    <div class="flex items-center gap-4">
                        <div class="w-12 h-12 rounded-2xl bg-red-50 dark:bg-red-950/60 text-red-600 dark:text-red-400 flex items-center justify-center shrink-0">
                            <FileText class="w-6 h-6" />
                        </div>
                        <div>
                            <h2 class="font-bold text-slate-900 dark:text-white text-sm sm:text-base">
                                Laporan Transparansi Keuangan ({{ report.filters.start_date }} s.d. {{ report.filters.end_date }})
                            </h2>
                            <p class="text-xs text-slate-500 dark:text-slate-400">
                                Format resmi ber-kop surat LAZ Al Azhar Perwakilan Cilacap (PDF)
                            </p>
                        </div>
                    </div>
                    <a
                        :href="route('public.reports.pdf')"
                        class="inline-flex items-center justify-center gap-2 px-5 py-2.5 rounded-xl bg-blue-600 hover:bg-blue-700 text-white text-xs sm:text-sm font-bold shrink-0 transition"
                    >
                        <Download class="w-4 h-4" />
                        Unduh PDF
                    </a>
                </div>

                <!-- Per Program Real-Time Table -->
                <div class="bg-white dark:bg-slate-900 rounded-2xl border border-slate-200 dark:border-slate-800 shadow-xs overflow-hidden">
                    <div class="px-5 py-4 border-b border-slate-200 dark:border-slate-800 flex items-center justify-between">
                        <span class="font-bold text-slate-900 dark:text-white text-sm">Rekapitulasi Dana per Program</span>
                        <span class="inline-flex items-center gap-1 text-[11px] font-semibold text-emerald-600 dark:text-emerald-400">
                            <ShieldCheck class="w-3.5 h-3.5" /> Real-Time
                        </span>
                    </div>
                    <div class="overflow-x-auto">
                        <table class="w-full text-xs sm:text-sm text-left">
                            <thead class="bg-slate-50 dark:bg-slate-800/80 text-slate-500 dark:text-slate-400 uppercase text-[11px] font-bold">
                                <tr>
                                    <th class="px-4 py-3">Program</th>
                                    <th class="px-4 py-3">Akad</th>
                                    <th class="px-4 py-3 text-right">Penghimpunan</th>
                                    <th class="px-4 py-3 text-right">Penyaluran</th>
                                    <th class="px-4 py-3 text-right">Sisa Saldo</th>
                                </tr>
                            </thead>
                            <tbody class="divide-y divide-slate-100 dark:divide-slate-800">
                                <tr v-for="row in report.programs" :key="row.program_id">
                                    <td class="px-4 py-3 font-bold text-slate-900 dark:text-white">
                                        {{ row.title }}
                                        <span class="block text-[11px] font-mono font-normal text-slate-400">{{ row.code }}</span>
                                    </td>
                                    <td class="px-4 py-3 text-slate-600 dark:text-slate-300">{{ row.category_name }}</td>
                                    <td class="px-4 py-3 text-right font-bold text-blue-700 dark:text-sky-400">{{ formatRupiah(row.net_amount) }}</td>
                                    <td class="px-4 py-3 text-right text-emerald-600 dark:text-emerald-400 font-semibold">{{ formatRupiah(row.disbursed_amount) }}</td>
                                    <td class="px-4 py-3 text-right font-bold text-slate-900 dark:text-white">{{ formatRupiah(row.remaining_balance) }}</td>
                                </tr>
                            </tbody>
                            <tfoot class="bg-blue-50/80 dark:bg-slate-800 font-extrabold text-slate-900 dark:text-white border-t-2 border-blue-600">
                                <tr>
                                    <td colspan="2" class="px-4 py-3 text-xs uppercase tracking-wider">TOTAL KESELURUHAN (GRAND TOTAL)</td>
                                    <td class="px-4 py-3 text-right text-blue-700 dark:text-sky-400">{{ formatRupiah(report.grand_total.net_amount) }}</td>
                                    <td class="px-4 py-3 text-right text-emerald-600 dark:text-emerald-400">{{ formatRupiah(report.grand_total.disbursed_amount) }}</td>
                                    <td class="px-4 py-3 text-right">{{ formatRupiah(report.grand_total.remaining_balance) }}</td>
                                </tr>
                            </tfoot>
                        </table>
                    </div>
                </div>
            </div>

            <!-- TAB DOKUMENTASI -->
            <div v-if="activeTab === 'dokumentasi'" class="space-y-4">
                <div v-if="documentations.length === 0" class="bg-white dark:bg-slate-900 rounded-2xl border border-slate-200 dark:border-slate-800 p-12 text-center">
                    <ImageIcon class="w-10 h-10 text-slate-300 dark:text-slate-600 mx-auto mb-2" />
                    <p class="text-sm text-slate-500 dark:text-slate-400">Belum ada dokumentasi penyaluran yang dipublikasikan.</p>
                </div>

                <div v-else class="grid grid-cols-1 sm:grid-cols-2 lg:grid-cols-3 gap-5">
                    <div
                        v-for="doc in documentations"
                        :key="doc.id"
                        class="bg-white dark:bg-slate-900 rounded-2xl border border-slate-200 dark:border-slate-800 overflow-hidden shadow-xs"
                    >
                        <div class="h-44 bg-slate-100 dark:bg-slate-800">
                            <img
                                :src="doc.proof_url || '/images/hero-santri.jpg'"
                                :alt="doc.program_title"
                                class="w-full h-full object-cover"
                            />
                        </div>
                        <div class="p-4 space-y-2">
                            <div class="flex items-center justify-between text-xs">
                                <span class="font-bold text-blue-600 dark:text-sky-400">{{ doc.program_title }}</span>
                                <span class="text-slate-400">{{ doc.disbursed_at }}</span>
                            </div>
                            <p class="text-sm text-slate-700 dark:text-slate-300 line-clamp-2">{{ doc.description }}</p>
                            <div class="text-xs font-extrabold text-emerald-600 dark:text-emerald-400 pt-1">
                                Disalurkan: {{ formatRupiah(doc.amount) }}
                            </div>
                        </div>
                    </div>
                </div>
            </div>
        </div>
    </PublicLayout>
</template>
