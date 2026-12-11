<script setup>
import { ref, onMounted, onUnmounted, computed } from 'vue';
import { Head, Link } from '@inertiajs/vue3';
import axios from 'axios';
import PublicLayout from '@/Layouts/PublicLayout.vue';
import { formatRupiah } from '@/Utils/formatters';
import { usePwaAndPush } from '@/Composables/usePwaAndPush';
import {
    CheckCircle2,
    Clock,
    Copy,
    Download,
    FileText,
    RefreshCw,
    XCircle,
    ArrowLeft,
    Volume2,
    Sparkles,
    BellRing,
    CreditCard,
    ExternalLink,
    Landmark,
} from 'lucide-vue-next';

const props = defineProps({
    transaction: Object,
});

const { pushSupported, webpushEnabled, isPushSubscribed, pushBusy, enablePush } = usePwaAndPush();

const status = ref(props.transaction.status);
const receiptUrl = ref(props.transaction.receipt_url);
const prayerResponse = ref(props.transaction.prayer_response || null);
const copied = ref(false);
const copiedAmount = ref(false);
const countdownText = ref('--:--');
const snapLoading = ref(false);
const snapScriptReady = ref(false);

let pollInterval = null;
let timerInterval = null;

const isPaid = computed(() => status.value === 'paid');
const isPending = computed(() => status.value === 'pending');
const hasSnapFallback = computed(() => Boolean(props.transaction.snap_token || props.transaction.snap_redirect_url));

function loadSnapScript() {
    return new Promise((resolve) => {
        if (typeof window === 'undefined') return resolve(false);
        if (window.snap && typeof window.snap.pay === 'function') {
            snapScriptReady.value = true;
            return resolve(true);
        }

        const existing = document.getElementById('midtrans-snap-script');
        if (existing) {
            existing.addEventListener('load', () => {
                snapScriptReady.value = Boolean(window.snap);
                resolve(Boolean(window.snap));
            });
            return;
        }

        if (!props.transaction.midtrans_client_key) {
            return resolve(false);
        }

        const script = document.createElement('script');
        script.id = 'midtrans-snap-script';
        script.src = props.transaction.midtrans_is_production
            ? 'https://app.midtrans.com/snap/snap.js'
            : 'https://app.sandbox.midtrans.com/snap/snap.js';
        script.setAttribute('data-client-key', props.transaction.midtrans_client_key);
        script.onload = () => {
            snapScriptReady.value = Boolean(window.snap);
            resolve(Boolean(window.snap));
        };
        script.onerror = () => resolve(false);
        document.head.appendChild(script);
    });
}

async function openSnapPayment() {
    if (!isPending.value) return;
    snapLoading.value = true;
    try {
        if (props.transaction.snap_token) {
            const loaded = await loadSnapScript();
            if (loaded && window.snap && typeof window.snap.pay === 'function') {
                window.snap.pay(props.transaction.snap_token, {
                    onSuccess: () => pollStatus(),
                    onPending: () => pollStatus(),
                    onError: () => pollStatus(),
                    onClose: () => pollStatus(),
                });
                return;
            }
        }

        if (props.transaction.snap_redirect_url) {
            window.location.href = props.transaction.snap_redirect_url;
        }
    } finally {
        snapLoading.value = false;
    }
}

function updateCountdown() {
    if (!props.transaction.expired_at || !isPending.value) {
        countdownText.value = '00:00';
        return;
    }

    const diffMs = new Date(props.transaction.expired_at).getTime() - Date.now();
    if (diffMs <= 0) {
        countdownText.value = 'Kedaluwarsa';
        return;
    }

    const totalSec = Math.floor(diffMs / 1000);
    const hours = Math.floor(totalSec / 3600);
    const mins = Math.floor((totalSec % 3600) / 60);
    const secs = totalSec % 60;

    const pad = (n) => String(n).padStart(2, '0');
    countdownText.value = hours > 0 ? `${pad(hours)}:${pad(mins)}:${pad(secs)}` : `${pad(mins)}:${pad(secs)}`;
}

async function pollStatus() {
    if (!isPending.value) return;

    try {
        const res = await axios.get(route('api.transactions.status', props.transaction.invoice_number));
        if (res.data?.status && res.data.status !== status.value) {
            status.value = res.data.status;
            receiptUrl.value = res.data.receipt_url;
            prayerResponse.value = res.data.prayer_response || null;
        }
    } catch {
        // Silent retry on next interval
    }
}

function copyVa() {
    if (!props.transaction.va_number) return;
    navigator.clipboard?.writeText(props.transaction.va_number);
    copied.value = true;
    setTimeout(() => {
        copied.value = false;
    }, 2000);
}

function copyMootaAccount() {
    const accNo = props.transaction.moota_bank?.account_number;
    if (!accNo) return;
    navigator.clipboard?.writeText(accNo);
    copied.value = true;
    setTimeout(() => {
        copied.value = false;
    }, 2000);
}

function copyMootaAmount() {
    const amt = props.transaction.transfer_amount;
    if (!amt) return;
    navigator.clipboard?.writeText(String(amt));
    copiedAmount.value = true;
    setTimeout(() => {
        copiedAmount.value = false;
    }, 2000);
}

onMounted(() => {
    updateCountdown();
    timerInterval = setInterval(updateCountdown, 1000);

    if (isPending.value) {
        pollInterval = setInterval(pollStatus, 5000);
        if (hasSnapFallback.value && !props.transaction.qr_url && !props.transaction.va_number) {
            loadSnapScript();
        }
    }
});

onUnmounted(() => {
    clearInterval(pollInterval);
    clearInterval(timerInterval);
});
</script>

<template>
    <Head :title="`Status Pembayaran ${transaction.invoice_number}`" />
    <PublicLayout>
        <div class="max-w-xl mx-auto px-4 sm:px-6 py-8 sm:py-12">
            <!-- PAID STATE -->
            <div
                v-if="isPaid"
                class="bg-white dark:bg-slate-900 rounded-3xl border border-emerald-200 dark:border-emerald-800 shadow-lg p-6 sm:p-8 text-center space-y-6"
            >
                <div class="w-20 h-20 rounded-full bg-emerald-100 dark:bg-emerald-900/50 text-emerald-600 dark:text-emerald-400 flex items-center justify-center mx-auto animate-bounce">
                    <CheckCircle2 class="w-11 h-11" />
                </div>

                <div>
                    <span class="inline-block px-3 py-1 rounded-full text-xs font-bold bg-emerald-100 dark:bg-emerald-950 text-emerald-700 dark:text-emerald-300 mb-2">
                        PEMBAYARAN BERHASIL
                    </span>
                    <h1 class="text-2xl font-extrabold text-slate-900 dark:text-white">Jazakumullahu Khairan Katsiran!</h1>
                    <p class="text-sm text-slate-600 dark:text-slate-300 mt-1">
                        Alhamdulillah, donasi Anda sebesar <strong class="text-blue-700 dark:text-sky-400">{{ formatRupiah(transaction.gross_amount) }}</strong> telah kami terima.
                    </p>
                </div>

                <div class="bg-slate-50 dark:bg-slate-800/80 rounded-2xl p-4 text-left text-sm space-y-2 border border-slate-200/80 dark:border-slate-700">
                    <div class="flex justify-between">
                        <span class="text-slate-500 dark:text-slate-400">No. Invoice</span>
                        <span class="font-bold text-slate-900 dark:text-white">{{ transaction.invoice_number }}</span>
                    </div>
                    <div class="flex justify-between">
                        <span class="text-slate-500 dark:text-slate-400">Nama Donatur</span>
                        <span class="font-semibold text-slate-900 dark:text-white">{{ transaction.donor_name }}</span>
                    </div>
                    <div class="flex justify-between" v-for="(item, idx) in transaction.items" :key="idx">
                        <span class="text-slate-500 dark:text-slate-400">Program</span>
                        <span class="font-semibold text-slate-900 dark:text-white text-right">{{ item.program_title }}</span>
                    </div>
                </div>

                <!-- Personalized Prayer & Voice Card -->
                <div v-if="prayerResponse" class="bg-amber-50/90 dark:bg-amber-950/30 border border-amber-200 dark:border-amber-800/70 rounded-2xl p-5 text-left space-y-3">
                    <div class="flex items-center gap-2 text-amber-900 dark:text-amber-300 font-bold text-sm">
                        <Sparkles class="w-4 h-4 text-amber-600 dark:text-amber-400" />
                        Doa Khusus untuk Anda
                    </div>
                    <p class="text-xs sm:text-sm text-slate-700 dark:text-slate-200 whitespace-pre-line leading-relaxed">
                        {{ prayerResponse.text }}
                    </p>
                    <div v-if="prayerResponse.voice_url" class="pt-2 border-t border-amber-200/80 dark:border-amber-800/60 space-y-1.5">
                        <div class="flex items-center gap-1.5 text-xs font-bold text-blue-700 dark:text-sky-300">
                            <Volume2 class="w-4 h-4" />
                            Dengarkan Rekaman Doa ({{ prayerResponse.program_title }})
                        </div>
                        <audio :src="prayerResponse.voice_url" controls class="w-full h-10"></audio>
                    </div>
                </div>

                <div class="flex flex-col sm:flex-row gap-3">
                    <a
                        v-if="receiptUrl"
                        :href="receiptUrl"
                        target="_blank"
                        class="flex-1 inline-flex items-center justify-center gap-2 px-5 py-3.5 rounded-xl bg-blue-600 hover:bg-blue-700 text-white font-bold text-sm transition shadow-sm"
                    >
                        <FileText class="w-4 h-4" />
                        Unduh E-Kwitansi (PDF)
                    </a>
                    <Link
                        :href="route('home')"
                        class="flex-1 inline-flex items-center justify-center gap-2 px-5 py-3.5 rounded-xl bg-slate-100 dark:bg-slate-800 hover:bg-slate-200 dark:hover:bg-slate-700 text-slate-800 dark:text-slate-200 font-bold text-sm transition"
                    >
                        <ArrowLeft class="w-4 h-4" />
                        Kembali ke Beranda
                    </Link>
                </div>
            </div>

            <!-- PENDING STATE -->
            <div
                v-else-if="isPending"
                class="bg-white dark:bg-slate-900 rounded-3xl border border-slate-200 dark:border-slate-800 shadow-lg p-6 sm:p-8 space-y-6"
            >
                <div class="flex items-center justify-between border-b border-slate-100 dark:border-slate-800 pb-4">
                    <div>
                        <span class="text-xs font-bold uppercase tracking-wider text-slate-400">No. Invoice</span>
                        <h1 class="text-lg font-extrabold text-slate-900 dark:text-white">{{ transaction.invoice_number }}</h1>
                    </div>
                    <div class="text-right">
                        <span class="text-xs text-slate-500 dark:text-slate-400 block">Batas Waktu</span>
                        <span class="inline-flex items-center gap-1 text-sm font-bold text-amber-600 dark:text-amber-400 bg-amber-50 dark:bg-amber-950/60 px-3 py-1 rounded-full">
                            <Clock class="w-3.5 h-3.5" />
                            {{ countdownText }}
                        </span>
                    </div>
                </div>

                <div class="text-center space-y-1">
                    <span class="text-xs text-slate-500 dark:text-slate-400">Total yang Harus Dibayar</span>
                    <div class="text-3xl font-extrabold text-blue-700 dark:text-sky-400">
                        {{ formatRupiah(transaction.gross_amount) }}
                    </div>
                    <div class="text-xs font-medium text-slate-500 dark:text-slate-400" v-for="(item, idx) in transaction.items" :key="idx">
                        Program: {{ item.program_title }}
                    </div>
                </div>

                <!-- Moota Direct Bank Transfer Instructions -->
                <div
                    v-if="transaction.moota_bank && transaction.transfer_amount"
                    class="bg-emerald-50/70 dark:bg-emerald-950/30 rounded-2xl p-5 sm:p-6 border border-emerald-200 dark:border-emerald-800 space-y-4 text-center"
                >
                    <div class="inline-flex items-center gap-1.5 px-3 py-1 rounded-full bg-emerald-100 dark:bg-emerald-900 text-emerald-700 dark:text-emerald-300 text-[11px] font-extrabold">
                        <Landmark class="w-3.5 h-3.5" />
                        Transfer Langsung ke Rekening Lembaga (Biaya 0%)
                    </div>

                    <div class="space-y-1">
                        <span class="block text-xs font-bold uppercase tracking-wider text-slate-500 dark:text-slate-400">
                            {{ transaction.moota_bank.bank_name }}
                        </span>
                        <div class="text-2xl font-mono font-extrabold tracking-wider text-slate-900 dark:text-white bg-white dark:bg-slate-900 py-3 px-4 rounded-xl border border-emerald-200 dark:border-emerald-800">
                            {{ transaction.moota_bank.account_number }}
                        </div>
                        <p class="text-xs font-semibold text-slate-600 dark:text-slate-300">
                            a.n <strong>{{ transaction.moota_bank.account_holder }}</strong>
                        </p>
                        <button
                            type="button"
                            @click="copyMootaAccount"
                            class="inline-flex items-center gap-1.5 px-4 py-1.5 rounded-lg bg-emerald-600 hover:bg-emerald-700 text-white text-xs font-bold transition cursor-pointer mt-1"
                        >
                            <Copy class="w-3.5 h-3.5" />
                            {{ copied ? 'No. Rekening Disalin!' : 'Salin No. Rekening' }}
                        </button>
                    </div>

                    <div class="pt-3 border-t border-emerald-200/80 dark:border-emerald-800/70 space-y-2">
                        <span class="block text-xs font-bold text-slate-600 dark:text-slate-300">
                            Nominal Transfer PERSIS (Termasuk Kode Unik {{ transaction.unique_code }})
                        </span>
                        <div class="text-2xl sm:text-3xl font-extrabold text-emerald-700 dark:text-emerald-300 bg-white dark:bg-slate-900 py-2.5 px-4 rounded-xl border border-amber-300 dark:border-amber-700">
                            {{ formatRupiah(transaction.transfer_amount) }}
                        </div>
                        <button
                            type="button"
                            @click="copyMootaAmount"
                            class="inline-flex items-center gap-1.5 px-4 py-1.5 rounded-lg bg-amber-500 hover:bg-amber-400 text-slate-950 text-xs font-extrabold transition cursor-pointer"
                        >
                            <Copy class="w-3.5 h-3.5" />
                            {{ copiedAmount ? 'Nominal Disalin!' : 'Salin Nominal Persis' }}
                        </button>
                        <p class="text-[11px] text-amber-800 dark:text-amber-300 font-semibold leading-relaxed">
                            Penting: Transfer persis hingga 3 digit terakhir ({{ formatRupiah(transaction.transfer_amount) }}) agar mutasi bank otomatis terbaca &amp; E-Kwitansi langsung terkirim.
                        </p>
                    </div>
                </div>

                <!-- QRIS Display -->
                <div v-else-if="transaction.payment_type === 'qris' && transaction.qr_url" class="bg-slate-50 dark:bg-slate-800 rounded-2xl p-6 border border-slate-200 dark:border-slate-700 text-center space-y-4">
                    <p class="text-xs font-bold uppercase tracking-wider text-slate-600 dark:text-slate-300">
                        Scan QRIS Dinamis (Nominal Otomatis Terkunci)
                    </p>
                    <div class="bg-white p-3 rounded-2xl inline-block shadow-xs border border-slate-200">
                        <img
                            :src="transaction.qr_url"
                            alt="QRIS Dinamis LAZ Al Azhar Cilacap"
                            class="w-60 h-60 object-contain mx-auto"
                        />
                    </div>
                    <div>
                        <a
                            :href="transaction.qr_url"
                            :download="`QRIS-${transaction.invoice_number}.png`"
                            target="_blank"
                            class="inline-flex items-center gap-2 px-5 py-2.5 rounded-xl bg-blue-600 hover:bg-blue-700 text-white text-sm font-bold transition"
                        >
                            <Download class="w-4 h-4" />
                            Unduh QRIS
                        </a>
                    </div>
                </div>

                <!-- Virtual Account Display -->
                <div v-else-if="transaction.va_number" class="bg-slate-50 dark:bg-slate-800 rounded-2xl p-6 border border-slate-200 dark:border-slate-700 space-y-3 text-center">
                    <span class="text-xs font-bold uppercase tracking-wider text-slate-500 dark:text-slate-400">
                        Virtual Account {{ transaction.payment_channel.toUpperCase() }}
                    </span>
                    <div class="text-2xl font-mono font-extrabold tracking-wider text-slate-900 dark:text-white bg-white dark:bg-slate-900 py-3 px-4 rounded-xl border border-slate-200 dark:border-slate-700">
                        {{ transaction.va_number }}
                    </div>
                    <button
                        type="button"
                        @click="copyVa"
                        class="inline-flex items-center gap-1.5 px-4 py-2 rounded-lg bg-blue-600 hover:bg-blue-700 text-white text-xs font-bold transition cursor-pointer"
                    >
                        <Copy class="w-3.5 h-3.5" />
                        {{ copied ? 'Nomor VA Disalin!' : 'Salin Nomor VA' }}
                    </button>
                </div>

                <!-- Midtrans Snap Fallback Display (when Core API direct channel isn't activated on merchant) -->
                <div
                    v-else-if="hasSnapFallback"
                    class="bg-slate-50 dark:bg-slate-800 rounded-2xl p-6 border border-slate-200 dark:border-slate-700 text-center space-y-4"
                >
                    <div class="w-12 h-12 rounded-2xl bg-blue-100 dark:bg-blue-950 text-blue-600 dark:text-sky-400 flex items-center justify-center mx-auto">
                        <CreditCard class="w-6 h-6" />
                    </div>
                    <div class="space-y-1">
                        <p class="text-sm font-extrabold text-slate-900 dark:text-white">
                            Selesaikan Pembayaran via Midtrans Snap
                        </p>
                        <p class="text-xs text-slate-500 dark:text-slate-400">
                            Pilih QRIS, E-Wallet, atau Virtual Account pada jendela pembayaran resmi Midtrans di bawah ini.
                        </p>
                    </div>
                    <div class="flex flex-col sm:flex-row gap-2.5 justify-center">
                        <button
                            type="button"
                            :disabled="snapLoading"
                            @click="openSnapPayment"
                            class="inline-flex items-center justify-center gap-2 px-6 py-3 rounded-xl bg-blue-600 hover:bg-blue-700 text-white text-sm font-extrabold shadow-sm transition cursor-pointer disabled:opacity-60"
                        >
                            <CreditCard class="w-4 h-4" />
                            {{ snapLoading ? 'Membuka Pembayaran...' : 'Bayar Sekarang (QRIS / VA)' }}
                        </button>
                        <a
                            v-if="transaction.snap_redirect_url"
                            :href="transaction.snap_redirect_url"
                            target="_blank"
                            rel="noopener noreferrer"
                            class="inline-flex items-center justify-center gap-1.5 px-4 py-3 rounded-xl border border-slate-300 dark:border-slate-600 text-slate-700 dark:text-slate-200 hover:bg-slate-100 dark:hover:bg-slate-700 text-xs font-bold transition"
                        >
                            <ExternalLink class="w-3.5 h-3.5" />
                            Buka Halaman Midtrans
                        </a>
                    </div>
                </div>

                <div class="flex items-center justify-center gap-2 text-xs text-slate-500 dark:text-slate-400 pt-2">
                    <RefreshCw class="w-3.5 h-3.5 animate-spin text-blue-600 dark:text-sky-400" />
                    Mengecek status pembayaran secara otomatis setiap 5 detik...
                </div>

                <!-- Optional Web Push E-Kwitansi Activation -->
                <div
                    v-if="pushSupported && webpushEnabled"
                    class="rounded-2xl border p-3.5 text-left flex flex-col sm:flex-row sm:items-center justify-between gap-3"
                    :class="isPushSubscribed
                        ? 'bg-emerald-50/80 dark:bg-emerald-950/30 border-emerald-200 dark:border-emerald-800/70'
                        : 'bg-blue-50/80 dark:bg-blue-950/30 border-blue-200 dark:border-blue-800/70'"
                >
                    <div class="flex items-start gap-2.5">
                        <BellRing
                            class="w-4 h-4 mt-0.5 shrink-0"
                            :class="isPushSubscribed ? 'text-emerald-600 dark:text-emerald-400' : 'text-blue-600 dark:text-sky-400'"
                        />
                        <div class="text-xs leading-relaxed">
                            <p v-if="isPushSubscribed" class="font-bold text-emerald-800 dark:text-emerald-200">
                                Notifikasi Push Web E-Kwitansi Aktif
                            </p>
                            <p v-if="isPushSubscribed" class="text-emerald-700/90 dark:text-emerald-300/90">
                                E-Kwitansi resmi akan dikirim ke WhatsApp &amp; langsung muncul di perangkat ini saat pembayaran terverifikasi.
                            </p>
                            <template v-else>
                                <p class="font-bold text-blue-900 dark:text-sky-200">
                                    Terima Notifikasi E-Kwitansi di Perangkat Ini?
                                </p>
                                <p class="text-blue-700/90 dark:text-sky-300/90">
                                    Selain via WhatsApp, Anda juga bisa menerima link E-Kwitansi PDF instan lewat notifikasi browser.
                                </p>
                            </template>
                        </div>
                    </div>
                    <button
                        v-if="!isPushSubscribed"
                        type="button"
                        :disabled="pushBusy"
                        @click="enablePush"
                        class="shrink-0 inline-flex items-center justify-center gap-1.5 px-3.5 py-2 rounded-xl bg-blue-600 hover:bg-blue-700 text-white text-xs font-bold transition cursor-pointer disabled:opacity-60"
                    >
                        <BellRing class="w-3.5 h-3.5" />
                        {{ pushBusy ? 'Memproses...' : 'Aktifkan Notif' }}
                    </button>
                </div>
            </div>

            <!-- EXPIRED / FAILED STATE -->
            <div
                v-else
                class="bg-white dark:bg-slate-900 rounded-3xl border border-red-200 dark:border-red-900 shadow-lg p-6 sm:p-8 text-center space-y-5"
            >
                <div class="w-16 h-16 rounded-full bg-red-100 dark:bg-red-950 text-red-600 dark:text-red-400 flex items-center justify-center mx-auto">
                    <XCircle class="w-9 h-9" />
                </div>
                <div>
                    <h1 class="text-xl font-extrabold text-slate-900 dark:text-white">
                        {{ status === 'expired' ? 'Waktu Pembayaran Kedaluwarsa' : 'Pembayaran Dibatalkan / Gagal' }}
                    </h1>
                    <p class="text-sm text-slate-600 dark:text-slate-300 mt-1">
                        Invoice <strong>{{ transaction.invoice_number }}</strong> berstatus <strong>{{ status }}</strong>. Silakan buat transaksi donasi baru.
                    </p>
                </div>
                <Link
                    :href="route('home')"
                    class="inline-flex items-center justify-center gap-2 px-6 py-3 rounded-xl bg-blue-600 hover:bg-blue-700 text-white font-bold text-sm transition"
                >
                    <ArrowLeft class="w-4 h-4" />
                    Kembali ke Beranda
                </Link>
            </div>
        </div>
    </PublicLayout>
</template>
