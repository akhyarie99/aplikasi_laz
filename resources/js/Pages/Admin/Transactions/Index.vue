<script setup>
import { ref, computed } from 'vue';
import { Head, Link, router, usePage } from '@inertiajs/vue3';
import AdminLayout from '@/Layouts/AdminLayout.vue';
import { formatRupiah } from '@/Utils/formatters';
import { Search, Send, FileText, PlusCircle } from 'lucide-vue-next';

const props = defineProps({
    transactions: Object,
    filters: Object,
});

const page = usePage();
const canWriteFinance = computed(() => ['super_admin', 'admin_keuangan'].includes(page.props.auth?.user?.role));

const status = ref(props.filters.status || 'all');
const channel = ref(props.filters.channel || 'all');
const search = ref(props.filters.search || '');

function applyFilters() {
    router.get(
        route('admin.transactions.index'),
        {
            status: status.value,
            channel: channel.value,
            search: search.value || undefined,
        },
        {
            preserveState: true,
            replace: true,
        }
    );
}

function resendReceipt(id) {
    router.post(route('admin.transactions.resend-receipt', id), {}, { preserveScroll: true });
}

function statusBadge(st) {
    return {
        paid: 'bg-emerald-100 dark:bg-emerald-950 text-emerald-700 dark:text-emerald-300',
        pending: 'bg-amber-100 dark:bg-amber-950 text-amber-700 dark:text-amber-300',
        expired: 'bg-slate-200 dark:bg-slate-800 text-slate-600 dark:text-slate-300',
        failed: 'bg-red-100 dark:bg-red-950 text-red-700 dark:text-red-300',
    }[st] || 'bg-slate-100 text-slate-600';
}
</script>

<template>
    <Head title="Transaksi Donasi" />
    <AdminLayout>
        <template #header>Transaksi Donasi</template>

        <div class="bg-white dark:bg-slate-900 rounded-2xl border border-slate-200 dark:border-slate-800 p-4 sm:p-5 flex flex-col lg:flex-row lg:items-center justify-between gap-3">
            <div class="flex flex-wrap items-center gap-2.5">
                <div class="relative">
                    <Search class="w-4 h-4 text-slate-400 absolute left-3 top-1/2 -translate-y-1/2" />
                    <input
                        v-model="search"
                        @keyup.enter="applyFilters"
                        type="text"
                        placeholder="Cari invoice, nama, WA..."
                        class="pl-9 pr-3 py-2 rounded-xl border border-slate-300 dark:border-slate-700 bg-white dark:bg-slate-800 text-slate-900 dark:text-white text-sm w-56"
                    />
                </div>
                <select v-model="status" @change="applyFilters" class="px-3 py-2 rounded-xl border border-slate-300 dark:border-slate-700 bg-white dark:bg-slate-800 text-slate-900 dark:text-white text-sm">
                    <option value="all">Semua Status</option>
                    <option value="paid">Berhasil (Paid)</option>
                    <option value="pending">Pending</option>
                    <option value="expired">Expired</option>
                    <option value="failed">Failed</option>
                </select>
                <select v-model="channel" @change="applyFilters" class="px-3 py-2 rounded-xl border border-slate-300 dark:border-slate-700 bg-white dark:bg-slate-800 text-slate-900 dark:text-white text-sm">
                    <option value="all">Semua Kanal</option>
                    <option value="online">Online (Midtrans)</option>
                    <option value="offline">Offline</option>
                </select>
                <button
                    type="button"
                    @click="applyFilters"
                    class="px-4 py-2 rounded-xl bg-slate-800 dark:bg-slate-700 hover:bg-slate-900 text-white text-sm font-semibold cursor-pointer"
                >
                    Filter
                </button>
            </div>

            <Link
                v-if="canWriteFinance"
                :href="route('admin.transactions.offline.create')"
                class="inline-flex items-center justify-center gap-1.5 px-4 py-2 rounded-xl bg-blue-600 hover:bg-blue-700 text-white text-sm font-bold shadow-xs"
            >
                <PlusCircle class="w-4 h-4" />
                Input Donasi Offline
            </Link>
        </div>

        <div class="bg-white dark:bg-slate-900 rounded-2xl border border-slate-200 dark:border-slate-800 shadow-xs overflow-hidden">
            <div class="overflow-x-auto">
                <table class="w-full text-xs sm:text-sm text-left">
                    <thead class="bg-slate-50 dark:bg-slate-800/80 text-slate-600 dark:text-slate-300 uppercase text-[11px] font-bold border-b border-slate-200 dark:border-slate-800">
                        <tr>
                            <th class="px-4 py-3">Invoice</th>
                            <th class="px-4 py-3">Donatur</th>
                            <th class="px-4 py-3">Program</th>
                            <th class="px-4 py-3">Kanal</th>
                            <th class="px-4 py-3 text-right">Bruto</th>
                            <th class="px-4 py-3 text-right">Neto</th>
                            <th class="px-4 py-3">Status</th>
                            <th class="px-4 py-3 text-right">Aksi</th>
                        </tr>
                    </thead>
                    <tbody class="divide-y divide-slate-100 dark:divide-slate-800">
                        <tr v-if="transactions.data.length === 0">
                            <td colspan="8" class="px-4 py-8 text-center text-slate-400">Tidak ada transaksi ditemukan.</td>
                        </tr>
                        <tr v-for="tx in transactions.data" :key="tx.id" class="hover:bg-slate-50/70 dark:hover:bg-slate-800/50">
                            <td class="px-4 py-3">
                                <div class="font-mono font-bold text-slate-900 dark:text-white">{{ tx.invoice_number }}</div>
                                <div class="text-[11px] text-slate-400">{{ tx.created_at }}</div>
                            </td>
                            <td class="px-4 py-3">
                                <div class="font-semibold text-slate-800 dark:text-slate-200">
                                    {{ tx.donor_name }}
                                    <span v-if="tx.is_anonymous" class="text-[10px] text-slate-400">(Hamba Allah)</span>
                                </div>
                                <div class="text-[11px] text-slate-500 dark:text-slate-400">{{ tx.donor_phone }}</div>
                            </td>
                            <td class="px-4 py-3 font-medium text-slate-700 dark:text-slate-300">{{ tx.program_titles }}</td>
                            <td class="px-4 py-3 uppercase text-xs font-semibold text-slate-600 dark:text-slate-400">
                                {{ tx.payment_type }} / {{ tx.payment_channel }}
                            </td>
                            <td class="px-4 py-3 text-right font-semibold text-slate-900 dark:text-white">{{ formatRupiah(tx.gross_amount) }}</td>
                            <td class="px-4 py-3 text-right font-bold text-blue-700 dark:text-sky-400">{{ formatRupiah(tx.net_amount) }}</td>
                            <td class="px-4 py-3">
                                <span :class="['px-2.5 py-1 rounded-full text-[10px] font-bold uppercase', statusBadge(tx.status)]">
                                    {{ tx.status === 'paid' ? 'Berhasil' : tx.status }}
                                </span>
                                <div v-if="tx.wa_receipt_sent_at" class="text-[10px] text-emerald-600 dark:text-emerald-400 mt-1">
                                    WA terkirim
                                </div>
                            </td>
                            <td class="px-4 py-3 text-right">
                                <div v-if="tx.status === 'paid'" class="inline-flex items-center gap-1.5">
                                    <a
                                        v-if="tx.receipt_url"
                                        :href="tx.receipt_url"
                                        target="_blank"
                                        title="Unduh E-Kwitansi PDF (Sesuai Pengaturan)"
                                        class="p-1.5 rounded-lg bg-slate-100 dark:bg-slate-800 hover:bg-slate-200 dark:hover:bg-slate-700 text-slate-700 dark:text-slate-200"
                                    >
                                        <FileText class="w-4 h-4" />
                                    </a>
                                    <a
                                        :href="route('admin.transactions.receipt', { transaction: tx.id, template: 'classic' })"
                                        target="_blank"
                                        title="Cetak Format Kwitansi Klasik Landscape"
                                        class="px-2 py-1 rounded-lg bg-amber-50 dark:bg-amber-950/50 hover:bg-amber-100 text-amber-800 dark:text-amber-300 border border-amber-200 dark:border-amber-800 text-[10px] font-bold"
                                    >
                                        Klasik
                                    </a>
                                    <button
                                        v-if="canWriteFinance"
                                        type="button"
                                        @click="resendReceipt(tx.id)"
                                        title="Kirim E-Kwitansi & Doa via WhatsApp + Push Web Donatur"
                                        class="inline-flex items-center gap-1 px-2.5 py-1.5 rounded-lg bg-blue-50 dark:bg-blue-950 hover:bg-blue-100 text-blue-700 dark:text-sky-300 text-xs font-semibold cursor-pointer"
                                    >
                                        <Send class="w-3.5 h-3.5" />
                                        Kirim E-Kwitansi
                                    </button>
                                </div>
                            </td>
                        </tr>
                    </tbody>
                </table>
            </div>

            <div v-if="transactions.links?.length > 3" class="px-4 py-3 border-t border-slate-200 dark:border-slate-800 flex flex-wrap gap-1 justify-end">
                <template v-for="(link, idx) in transactions.links" :key="idx">
                    <Link
                        v-if="link.url"
                        :href="link.url"
                        v-html="link.label"
                        :class="[
                            'px-3 py-1 rounded-lg text-xs font-semibold',
                            link.active ? 'bg-blue-600 text-white' : 'bg-slate-100 dark:bg-slate-800 text-slate-700 dark:text-slate-300 hover:bg-slate-200',
                        ]"
                    />
                </template>
            </div>
        </div>
    </AdminLayout>
</template>
