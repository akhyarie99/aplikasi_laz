<script setup>
import { Head, Link } from '@inertiajs/vue3';
import PublicLayout from '@/Layouts/PublicLayout.vue';
import { formatRupiah } from '@/Utils/formatters';
import { CheckCircle2, ShieldCheck, XCircle, ArrowLeft, Receipt } from 'lucide-vue-next';

const props = defineProps({
    found: Boolean,
    verified: Boolean,
    receipt: Object,
});
</script>

<template>
    <Head title="Verifikasi Keaslian E-Kwitansi" />

    <PublicLayout>
        <div class="max-w-2xl mx-auto px-4 sm:px-6 py-8 sm:py-12 space-y-6">
            <Link
                :href="route('home')"
                class="inline-flex items-center gap-1.5 text-xs sm:text-sm font-bold text-slate-600 dark:text-slate-300 hover:text-blue-600"
            >
                <ArrowLeft class="w-4 h-4" />
                Kembali ke Beranda
            </Link>

            <div
                v-if="found && verified"
                class="bg-white dark:bg-slate-900 rounded-3xl border border-emerald-200 dark:border-emerald-800/70 p-6 sm:p-8 shadow-sm space-y-5"
            >
                <div class="flex items-center gap-3">
                    <div class="w-12 h-12 rounded-2xl bg-emerald-100 dark:bg-emerald-950/60 text-emerald-600 dark:text-emerald-400 flex items-center justify-center shrink-0">
                        <CheckCircle2 class="w-7 h-7" />
                    </div>
                    <div>
                        <span class="inline-flex items-center gap-1 text-[11px] font-extrabold uppercase tracking-wider text-emerald-700 dark:text-emerald-300">
                            <ShieldCheck class="w-3.5 h-3.5" />
                            Dokumen Resmi Terverifikasi
                        </span>
                        <h1 class="text-xl font-extrabold text-slate-900 dark:text-white">
                            E-Kwitansi Sah &amp; Tercatat
                        </h1>
                    </div>
                </div>

                <div class="rounded-2xl bg-slate-50 dark:bg-slate-800/60 border border-slate-200 dark:border-slate-700 p-4 sm:p-5 space-y-2.5 text-xs sm:text-sm">
                    <div class="flex justify-between gap-4">
                        <span class="text-slate-500 dark:text-slate-400">No. Invoice / Kwitansi</span>
                        <strong class="font-mono text-slate-900 dark:text-white">{{ receipt.invoice_number }}</strong>
                    </div>
                    <div class="flex justify-between gap-4">
                        <span class="text-slate-500 dark:text-slate-400">Atas Nama Donatur</span>
                        <strong class="text-slate-900 dark:text-white">{{ receipt.donor_name }}</strong>
                    </div>
                    <div class="flex justify-between gap-4">
                        <span class="text-slate-500 dark:text-slate-400">Program &amp; Akad</span>
                        <strong class="text-right text-slate-900 dark:text-white">{{ receipt.program_titles }}</strong>
                    </div>
                    <div class="flex justify-between gap-4">
                        <span class="text-slate-500 dark:text-slate-400">Nominal Diterima</span>
                        <strong class="text-emerald-600 dark:text-emerald-400 text-base">{{ formatRupiah(receipt.gross_amount) }}</strong>
                    </div>
                    <div class="flex justify-between gap-4">
                        <span class="text-slate-500 dark:text-slate-400">Tanggal Lunas</span>
                        <strong class="text-slate-900 dark:text-white">{{ receipt.paid_at }} WIB</strong>
                    </div>
                    <div class="flex justify-between gap-4">
                        <span class="text-slate-500 dark:text-slate-400">Kanal Pembayaran</span>
                        <strong class="uppercase text-slate-900 dark:text-white">{{ receipt.payment_channel }}</strong>
                    </div>
                </div>

                <div class="flex items-center gap-2 text-xs text-slate-500 dark:text-slate-400">
                    <Receipt class="w-4 h-4 text-blue-600 shrink-0" />
                    <span>Diterbitkan secara resmi oleh {{ receipt.institution_name }}.</span>
                </div>
            </div>

            <div
                v-else
                class="bg-white dark:bg-slate-900 rounded-3xl border border-rose-200 dark:border-rose-800 p-8 text-center space-y-3"
            >
                <XCircle class="w-12 h-12 text-rose-500 mx-auto" />
                <h1 class="text-lg font-extrabold text-slate-900 dark:text-white">
                    Kwitansi Tidak Terverifikasi
                </h1>
                <p class="text-xs sm:text-sm text-slate-500 dark:text-slate-400">
                    Nomor invoice tidak ditemukan atau transaksi belum berstatus lunas.
                </p>
            </div>
        </div>
    </PublicLayout>
</template>
