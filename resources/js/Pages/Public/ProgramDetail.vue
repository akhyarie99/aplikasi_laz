<script setup>
import { ref, computed } from 'vue';
import { Head, Link, useForm, usePage } from '@inertiajs/vue3';
import axios from 'axios';
import PublicLayout from '@/Layouts/PublicLayout.vue';
import { formatRupiah, calcPercent } from '@/Utils/formatters';
import { ArrowLeft, QrCode, Building2, Landmark, Heart, CheckCircle2, HandHeart, ShieldCheck } from 'lucide-vue-next';

const props = defineProps({
    program: Object,
    recentDonations: Array,
    disbursements: Array,
    paymentOptions: {
        type: Object,
        default: () => ({ midtrans_enabled: true, moota_enabled: false, moota_accounts: [] }),
    },
});

const page = usePage();
const donorAuth = computed(() => page.props.auth?.donor || null);

const presetAmounts = [10000, 25000, 50000, 100000, 250000, 500000];
const vaBanks = [
    { code: 'bsi', name: 'Bank Syariah Indonesia (BSI)' },
    { code: 'bri', name: 'BRI Virtual Account' },
    { code: 'bni', name: 'BNI Virtual Account' },
    { code: 'mandiri', name: 'Mandiri Bill Payment' },
    { code: 'bca', name: 'BCA Virtual Account' },
];

const activeTab = ref('description');

const urlAmount = typeof window !== 'undefined'
    ? Number(new URLSearchParams(window.location.search).get('amount') || 0)
    : 0;
const initialAmount = Number.isFinite(urlAmount) && urlAmount >= 10000 ? Math.round(urlAmount) : 50000;

const localDonations = ref((props.recentDonations || []).map((item) => ({
    ...item,
    aamiin_count: Number(item.aamiin_count || 0),
})));

const aamiinedIds = ref([]);
if (typeof window !== 'undefined') {
    try {
        aamiinedIds.value = JSON.parse(localStorage.getItem('laz_aamiin_clicked') || '[]');
    } catch {
        aamiinedIds.value = [];
    }
}

async function toggleAamiin(item) {
    if (aamiinedIds.value.includes(item.id)) return;
    aamiinedIds.value = [...aamiinedIds.value, item.id];
    item.aamiin_count = (item.aamiin_count || 0) + 1;
    try {
        if (typeof window !== 'undefined') {
            localStorage.setItem('laz_aamiin_clicked', JSON.stringify(aamiinedIds.value));
        }
        const { data } = await axios.post(route('api.prayers.aamiin', item.id));
        if (data?.aamiin_count !== undefined) {
            item.aamiin_count = data.aamiin_count;
        }
    } catch {
        // Pertahankan feedback optimistik apabila offline
    }
}

const midtransEnabled = computed(() => props.paymentOptions?.midtrans_enabled !== false);
const mootaAccounts = computed(() => props.paymentOptions?.moota_accounts || []);
const mootaEnabled = computed(() => Boolean(props.paymentOptions?.moota_enabled && mootaAccounts.value.length > 0));

const defaultMethod = midtransEnabled.value ? 'qris' : (mootaEnabled.value ? 'moota' : 'qris');
const defaultChannel = defaultMethod === 'moota' ? (mootaAccounts.value[0]?.bank_code || 'bsi') : 'qris';

const form = useForm({
    program_id: props.program.id,
    amount: initialAmount,
    donor_name: donorAuth.value?.name || '',
    is_anonymous: false,
    phone_whatsapp: donorAuth.value?.phone_whatsapp || '',
    email: donorAuth.value?.email || '',
    prayer_message: '',
    payment_method: defaultMethod,
    payment_channel: defaultChannel,
});

function selectPreset(val) {
    form.amount = val;
}

function selectPaymentMethod(method) {
    form.payment_method = method;
    if (method === 'qris') {
        form.payment_channel = 'qris';
    } else if (method === 'moota') {
        form.payment_channel = mootaAccounts.value[0]?.bank_code || 'bsi';
    } else if (form.payment_channel === 'qris' || !vaBanks.some((b) => b.code === form.payment_channel)) {
        form.payment_channel = 'bsi';
    }
}

function submitDonation() {
    form.post(route('donations.store'));
}
</script>

<template>
    <Head :title="program.title" />
    <PublicLayout>
        <div class="max-w-6xl mx-auto px-4 sm:px-6 py-6 sm:py-8">
            <Link
                :href="route('programs.index')"
                class="inline-flex items-center gap-1.5 text-sm font-bold text-slate-600 dark:text-slate-300 hover:text-blue-600 dark:hover:text-sky-400 mb-5"
            >
                <ArrowLeft class="w-4 h-4" />
                Kembali ke Program Kebaikan
            </Link>

            <div class="grid grid-cols-1 lg:grid-cols-12 gap-8">
                <!-- Left Column: Program Details -->
                <div class="lg:col-span-7 space-y-6">
                    <div class="bg-white dark:bg-slate-900 rounded-3xl border border-slate-200 dark:border-slate-800 overflow-hidden shadow-xs">
                        <div class="relative h-56 sm:h-72 bg-gradient-to-br from-blue-700 to-sky-500">
                            <img
                                :src="program.image_url || '/images/hero-santri.jpg'"
                                :alt="program.title"
                                class="w-full h-full object-cover"
                            />
                            <div class="absolute inset-0 bg-gradient-to-t from-slate-900/50 via-transparent to-transparent"></div>
                            <span class="absolute top-4 left-4 px-3 py-1 rounded-full text-xs font-bold bg-white/95 dark:bg-slate-900/90 text-blue-700 dark:text-sky-300 shadow-xs">
                                {{ program.category?.name }} ({{ program.category?.code }})
                            </span>
                        </div>

                        <div class="p-5 sm:p-6 space-y-4">
                            <h1 class="text-2xl sm:text-3xl font-extrabold text-slate-900 dark:text-white">{{ program.title }}</h1>

                            <div class="bg-blue-50/70 dark:bg-slate-800/80 border border-blue-100 dark:border-slate-700 rounded-2xl p-4 space-y-2.5">
                                <div class="flex flex-wrap justify-between items-baseline gap-2">
                                    <div>
                                        <span class="text-xs text-slate-500 dark:text-slate-400 block">Dana Terkumpul Real-Time</span>
                                        <span class="text-xl sm:text-2xl font-extrabold text-blue-700 dark:text-sky-400">
                                            {{ formatRupiah(program.collected_amount) }}
                                        </span>
                                    </div>
                                    <div class="text-right">
                                        <span class="text-xs text-slate-500 dark:text-slate-400 block">Target Program</span>
                                        <span class="text-sm font-bold text-slate-700 dark:text-slate-200">
                                            {{ formatRupiah(program.target_amount) }}
                                        </span>
                                    </div>
                                </div>
                                <div class="w-full h-3 bg-white dark:bg-slate-900 rounded-full overflow-hidden border border-blue-200/70 dark:border-slate-700">
                                    <div
                                        class="h-full bg-gradient-to-r from-blue-600 to-sky-400 rounded-full transition-all duration-500"
                                        :style="{ width: calcPercent(program.collected_amount, program.target_amount) + '%' }"
                                    ></div>
                                </div>
                                <div class="flex justify-between text-xs text-slate-600 dark:text-slate-300 pt-1">
                                    <span>Tersalurkan: <strong>{{ formatRupiah(program.disbursed_amount) }}</strong></span>
                                    <span>Capaian: <strong class="text-blue-700 dark:text-sky-400">{{ calcPercent(program.collected_amount, program.target_amount) }}%</strong></span>
                                </div>
                            </div>

                            <a
                                href="#form-donasi"
                                class="lg:hidden w-full inline-flex items-center justify-center py-3 rounded-xl bg-blue-600 hover:bg-blue-700 text-white font-bold text-sm shadow-sm"
                            >
                                Donasi Sekarang
                            </a>

                            <!-- Content Tabs -->
                            <div class="border-b border-slate-200 dark:border-slate-800 flex gap-5 pt-2 overflow-x-auto">
                                <button
                                    type="button"
                                    @click="activeTab = 'description'"
                                    :class="[
                                        'pb-3 text-xs sm:text-sm font-bold border-b-2 transition whitespace-nowrap cursor-pointer',
                                        activeTab === 'description'
                                            ? 'border-blue-600 text-blue-600 dark:text-sky-400 dark:border-sky-400'
                                            : 'border-transparent text-slate-500 dark:text-slate-400 hover:text-slate-800',
                                    ]"
                                >
                                    Tentang Program
                                </button>
                                <button
                                    type="button"
                                    @click="activeTab = 'prayers'"
                                    :class="[
                                        'pb-3 text-xs sm:text-sm font-bold border-b-2 transition whitespace-nowrap cursor-pointer',
                                        activeTab === 'prayers'
                                            ? 'border-blue-600 text-blue-600 dark:text-sky-400 dark:border-sky-400'
                                            : 'border-transparent text-slate-500 dark:text-slate-400 hover:text-slate-800',
                                    ]"
                                >
                                    Doa Donatur ({{ recentDonations.length }})
                                </button>
                                <button
                                    type="button"
                                    @click="activeTab = 'disbursements'"
                                    :class="[
                                        'pb-3 text-xs sm:text-sm font-bold border-b-2 transition whitespace-nowrap cursor-pointer',
                                        activeTab === 'disbursements'
                                            ? 'border-blue-600 text-blue-600 dark:text-sky-400 dark:border-sky-400'
                                            : 'border-transparent text-slate-500 dark:text-slate-400 hover:text-slate-800',
                                    ]"
                                >
                                    Kabar Penyaluran ({{ disbursements.length }})
                                </button>
                            </div>

                            <div v-if="activeTab === 'description'" class="text-sm sm:text-base text-slate-700 dark:text-slate-300 whitespace-pre-line leading-relaxed pt-2">
                                {{ program.description }}
                            </div>

                            <div v-if="activeTab === 'prayers'" class="space-y-3 pt-2">
                                <p v-if="localDonations.length === 0" class="text-sm text-slate-500 dark:text-slate-400 py-4 text-center">
                                    Jadilah donatur pertama yang menebar kebaikan dan doa di program ini.
                                </p>
                                <div
                                    v-for="item in localDonations"
                                    :key="item.id"
                                    class="p-4 rounded-2xl bg-slate-50 dark:bg-slate-800/70 border border-slate-200/70 dark:border-slate-700 space-y-1.5"
                                >
                                    <div class="flex justify-between items-center">
                                        <span class="font-bold text-sm text-slate-900 dark:text-white flex items-center gap-1.5">
                                            <Heart class="w-3.5 h-3.5 text-blue-600 dark:text-sky-400" />
                                            {{ item.donor_name }}
                                        </span>
                                        <span class="text-xs font-bold text-emerald-600 dark:text-emerald-400">{{ formatRupiah(item.amount) }}</span>
                                    </div>
                                    <p v-if="item.prayer_message" class="text-xs sm:text-sm text-slate-600 dark:text-slate-300 italic">
                                        "{{ item.prayer_message }}"
                                    </p>
                                    <div class="flex items-center justify-between gap-2 pt-1">
                                        <span class="block text-[11px] text-slate-400">{{ item.paid_at }} WIB</span>
                                        <button
                                            type="button"
                                            @click="toggleAamiin(item)"
                                            :disabled="aamiinedIds.includes(item.id)"
                                            :class="[
                                                'inline-flex items-center gap-1.5 px-3 py-1 rounded-full text-xs font-bold border transition cursor-pointer',
                                                aamiinedIds.includes(item.id)
                                                    ? 'bg-emerald-50 dark:bg-emerald-950/60 text-emerald-700 dark:text-emerald-300 border-emerald-200 dark:border-emerald-800'
                                                    : 'bg-white dark:bg-slate-900 text-slate-700 dark:text-slate-200 border-slate-200 dark:border-slate-700 hover:border-blue-400 hover:text-blue-600 dark:hover:text-sky-400',
                                            ]"
                                        >
                                            <span>🤲</span>
                                            <span>{{ aamiinedIds.includes(item.id) ? 'Di-aamiin-kan' : 'Aamiin' }}</span>
                                            <span v-if="item.aamiin_count > 0" class="px-1.5 py-0.5 rounded-full bg-slate-100 dark:bg-slate-800 text-[10px]">
                                                {{ item.aamiin_count }}
                                            </span>
                                        </button>
                                    </div>
                                </div>
                            </div>

                            <div v-if="activeTab === 'disbursements'" class="space-y-3 pt-2">
                                <p v-if="disbursements.length === 0" class="text-sm text-slate-500 dark:text-slate-400 py-4 text-center">
                                    Belum ada catatan penyaluran untuk periode ini.
                                </p>
                                <div
                                    v-for="d in disbursements"
                                    :key="d.id"
                                    class="p-4 rounded-2xl bg-slate-50 dark:bg-slate-800/70 border border-slate-200/70 dark:border-slate-700 space-y-2"
                                >
                                    <div class="flex justify-between items-center text-xs">
                                        <span class="font-semibold text-slate-500 dark:text-slate-400">{{ d.disbursed_at }}</span>
                                        <span class="font-bold text-emerald-600 dark:text-emerald-400">{{ formatRupiah(d.amount) }}</span>
                                    </div>
                                    <p class="text-sm text-slate-700 dark:text-slate-200">{{ d.description }}</p>
                                    <a
                                        v-if="d.proof_url"
                                        :href="d.proof_url"
                                        target="_blank"
                                        class="inline-block text-xs font-bold text-blue-600 dark:text-sky-400 underline"
                                    >
                                        Lihat Bukti Penyaluran
                                    </a>
                                </div>
                            </div>
                        </div>
                    </div>
                </div>

                <!-- Right Column: Fast Donation Form -->
                <div id="form-donasi" class="lg:col-span-5">
                    <div class="bg-white dark:bg-slate-900 rounded-3xl border border-slate-200 dark:border-slate-800 shadow-sm p-5 sm:p-6 sticky top-20">
                        <div class="flex items-center gap-2 mb-4">
                            <HandHeart class="w-5 h-5 text-blue-600 dark:text-sky-400" />
                            <h2 class="text-lg font-extrabold text-slate-900 dark:text-white">Formulir Donasi Cepat</h2>
                        </div>

                        <form @submit.prevent="submitDonation" class="space-y-5">
                            <div>
                                <label class="block text-xs font-bold uppercase tracking-wider text-slate-600 dark:text-slate-300 mb-2">
                                    Pilih Nominal Donasi
                                </label>
                                <div class="grid grid-cols-3 gap-2 mb-3">
                                    <button
                                        v-for="preset in presetAmounts"
                                        :key="preset"
                                        type="button"
                                        @click="selectPreset(preset)"
                                        :class="[
                                            'py-2.5 px-2 rounded-xl text-xs sm:text-sm font-bold border transition cursor-pointer',
                                            Number(form.amount) === preset
                                                ? 'bg-blue-600 text-white border-blue-600 shadow-xs'
                                                : 'bg-slate-50 dark:bg-slate-800 text-slate-700 dark:text-slate-200 border-slate-200 dark:border-slate-700 hover:border-blue-400',
                                        ]"
                                    >
                                        {{ formatRupiah(preset) }}
                                    </button>
                                </div>
                                <div class="relative">
                                    <span class="absolute left-3.5 top-1/2 -translate-y-1/2 text-sm font-bold text-slate-500">Rp</span>
                                    <input
                                        v-model.number="form.amount"
                                        type="number"
                                        min="10000"
                                        step="1000"
                                        required
                                        class="w-full pl-11 pr-4 py-2.5 rounded-xl border border-slate-300 dark:border-slate-700 bg-white dark:bg-slate-800 font-bold text-slate-900 dark:text-white focus:ring-2 focus:ring-blue-600"
                                    />
                                </div>
                                <p v-if="form.errors.amount" class="text-xs text-red-600 mt-1">{{ form.errors.amount }}</p>
                            </div>

                            <div class="space-y-3">
                                <div>
                                    <label class="block text-xs font-bold uppercase tracking-wider text-slate-600 dark:text-slate-300 mb-1">
                                        Nama Lengkap Donatur <span class="text-red-500">*</span>
                                    </label>
                                    <input
                                        v-model="form.donor_name"
                                        type="text"
                                        required
                                        placeholder="Contoh: Ahmad Fauzi"
                                        class="w-full px-3.5 py-2.5 rounded-xl border border-slate-300 dark:border-slate-700 bg-white dark:bg-slate-800 text-slate-900 dark:text-white text-sm focus:ring-2 focus:ring-blue-600"
                                    />
                                    <p v-if="form.errors.donor_name" class="text-xs text-red-600 mt-1">{{ form.errors.donor_name }}</p>
                                </div>

                                <label class="flex items-center gap-2 text-xs sm:text-sm text-slate-700 dark:text-slate-300 cursor-pointer select-none">
                                    <input
                                        v-model="form.is_anonymous"
                                        type="checkbox"
                                        class="rounded border-slate-300 text-blue-600 focus:ring-blue-600"
                                    />
                                    <span>Tampilkan sebagai <strong>Hamba Allah</strong> di publik</span>
                                </label>

                                <div>
                                    <label class="block text-xs font-bold uppercase tracking-wider text-slate-600 dark:text-slate-300 mb-1">
                                        Nomor WhatsApp Aktif <span class="text-red-500">*</span>
                                    </label>
                                    <input
                                        v-model="form.phone_whatsapp"
                                        type="tel"
                                        required
                                        placeholder="081234567890"
                                        class="w-full px-3.5 py-2.5 rounded-xl border border-slate-300 dark:border-slate-700 bg-white dark:bg-slate-800 text-slate-900 dark:text-white text-sm focus:ring-2 focus:ring-blue-600"
                                    />
                                    <p class="text-[11px] text-slate-500 dark:text-slate-400 mt-1">
                                        QRIS, PDF E-Kwitansi &amp; doa akan dikirim ke WhatsApp ini.
                                    </p>
                                    <p v-if="form.errors.phone_whatsapp" class="text-xs text-red-600 mt-1">{{ form.errors.phone_whatsapp }}</p>
                                </div>

                                <div>
                                    <label class="block text-xs font-bold uppercase tracking-wider text-slate-600 dark:text-slate-300 mb-1">
                                        Email (Opsional)
                                    </label>
                                    <input
                                        v-model="form.email"
                                        type="email"
                                        placeholder="email@contoh.com"
                                        class="w-full px-3.5 py-2.5 rounded-xl border border-slate-300 dark:border-slate-700 bg-white dark:bg-slate-800 text-slate-900 dark:text-white text-sm focus:ring-2 focus:ring-blue-600"
                                    />
                                </div>

                                <div>
                                    <label class="block text-xs font-bold uppercase tracking-wider text-slate-600 dark:text-slate-300 mb-1">
                                        Doa / Pesan Kebaikan (Opsional)
                                    </label>
                                    <textarea
                                        v-model="form.prayer_message"
                                        rows="2"
                                        placeholder="Tuliskan doa atau niat donasi Anda..."
                                        class="w-full px-3.5 py-2 rounded-xl border border-slate-300 dark:border-slate-700 bg-white dark:bg-slate-800 text-slate-900 dark:text-white text-sm focus:ring-2 focus:ring-blue-600"
                                    ></textarea>
                                </div>
                            </div>

                            <div>
                                <label class="block text-xs font-bold uppercase tracking-wider text-slate-600 dark:text-slate-300 mb-2">
                                    Metode Pembayaran
                                </label>
                                <div class="grid grid-cols-1 sm:grid-cols-2 gap-2.5 mb-3">
                                    <button
                                        v-if="midtransEnabled"
                                        type="button"
                                        @click="selectPaymentMethod('qris')"
                                        :class="[
                                            'p-3 rounded-xl border text-left transition flex items-center gap-2.5 cursor-pointer',
                                            form.payment_method === 'qris'
                                                ? 'border-blue-600 bg-blue-50 dark:bg-blue-950/60 ring-1 ring-blue-600'
                                                : 'border-slate-200 dark:border-slate-700 hover:border-blue-400',
                                        ]"
                                    >
                                        <QrCode class="w-5 h-5 text-blue-600 dark:text-sky-400 shrink-0" />
                                        <div>
                                            <span class="block text-xs font-bold text-slate-900 dark:text-white">QRIS Dinamis</span>
                                            <span class="block text-[10px] text-slate-500 dark:text-slate-400">All E-Wallet &amp; Bank</span>
                                        </div>
                                    </button>
                                    <button
                                        v-if="midtransEnabled"
                                        type="button"
                                        @click="selectPaymentMethod('bank_transfer')"
                                        :class="[
                                            'p-3 rounded-xl border text-left transition flex items-center gap-2.5 cursor-pointer',
                                            form.payment_method === 'bank_transfer'
                                                ? 'border-blue-600 bg-blue-50 dark:bg-blue-950/60 ring-1 ring-blue-600'
                                                : 'border-slate-200 dark:border-slate-700 hover:border-blue-400',
                                        ]"
                                    >
                                        <Building2 class="w-5 h-5 text-blue-600 dark:text-sky-400 shrink-0" />
                                        <div>
                                            <span class="block text-xs font-bold text-slate-900 dark:text-white">Virtual Account</span>
                                            <span class="block text-[10px] text-slate-500 dark:text-slate-400">BSI, BRI, BNI, Mandiri</span>
                                        </div>
                                    </button>
                                    <button
                                        v-if="mootaEnabled"
                                        type="button"
                                        @click="selectPaymentMethod('moota')"
                                        :class="[
                                            'p-3 rounded-xl border text-left transition flex items-center gap-2.5 cursor-pointer sm:col-span-2',
                                            form.payment_method === 'moota'
                                                ? 'border-emerald-600 bg-emerald-50 dark:bg-emerald-950/60 ring-1 ring-emerald-600'
                                                : 'border-slate-200 dark:border-slate-700 hover:border-emerald-400',
                                        ]"
                                    >
                                        <Landmark class="w-5 h-5 text-emerald-600 dark:text-emerald-400 shrink-0" />
                                        <div class="flex-1 min-w-0">
                                            <div class="flex items-center justify-between gap-2">
                                                <span class="block text-xs font-bold text-slate-900 dark:text-white">Transfer Bank Langsung</span>
                                                <span class="text-[10px] font-extrabold px-2 py-0.5 rounded-full bg-emerald-100 dark:bg-emerald-900 text-emerald-700 dark:text-emerald-300">
                                                    Biaya Admin 0%
                                                </span>
                                            </div>
                                            <span class="block text-[10px] text-slate-500 dark:text-slate-400">
                                                Langsung ke rekening lembaga • Verifikasi otomatis via kode unik
                                            </span>
                                        </div>
                                    </button>
                                </div>

                                <div v-if="form.payment_method === 'bank_transfer'">
                                    <select
                                        v-model="form.payment_channel"
                                        class="w-full px-3.5 py-2.5 rounded-xl border border-slate-300 dark:border-slate-700 bg-white dark:bg-slate-800 text-slate-900 dark:text-white text-sm font-medium focus:ring-2 focus:ring-blue-600"
                                    >
                                        <option v-for="bank in vaBanks" :key="bank.code" :value="bank.code">
                                            {{ bank.name }}
                                        </option>
                                    </select>
                                </div>

                                <div v-else-if="form.payment_method === 'moota'" class="space-y-2">
                                    <select
                                        v-model="form.payment_channel"
                                        class="w-full px-3.5 py-2.5 rounded-xl border border-emerald-300 dark:border-emerald-700 bg-white dark:bg-slate-800 text-slate-900 dark:text-white text-sm font-semibold focus:ring-2 focus:ring-emerald-600"
                                    >
                                        <option v-for="acc in mootaAccounts" :key="acc.bank_code + acc.account_number" :value="acc.bank_code">
                                            {{ acc.bank_name }} — {{ acc.account_number }} (a.n {{ acc.account_holder }})
                                        </option>
                                    </select>
                                    <p class="text-[11px] text-emerald-700 dark:text-emerald-300 font-medium">
                                        Sistem menambahkan 3 digit kode unik agar donasi terverifikasi otomatis tanpa biaya potongan.
                                    </p>
                                </div>
                            </div>

                            <button
                                type="submit"
                                :disabled="form.processing"
                                class="w-full py-3.5 px-4 rounded-xl bg-blue-600 hover:bg-blue-700 disabled:opacity-60 text-white font-bold text-sm sm:text-base transition shadow-sm flex items-center justify-center gap-2 cursor-pointer"
                            >
                                <CheckCircle2 class="w-5 h-5" />
                                {{ form.processing ? 'Memproses Pembayaran...' : `Donasi Sekarang ${formatRupiah(form.amount)}` }}
                            </button>

                            <div class="flex items-center justify-center gap-1.5 text-[11px] text-slate-500 dark:text-slate-400">
                                <ShieldCheck class="w-3.5 h-3.5 text-blue-600 dark:text-sky-400" />
                                Nominal terkunci otomatis &amp; diawasi secara syariah
                            </div>
                        </form>
                    </div>
                </div>
            </div>
        </div>
    </PublicLayout>
</template>
