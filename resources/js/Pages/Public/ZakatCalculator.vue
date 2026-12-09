<script setup>
import { ref, computed } from 'vue';
import { Head, Link } from '@inertiajs/vue3';
import PublicLayout from '@/Layouts/PublicLayout.vue';
import { formatRupiah } from '@/Utils/formatters';
import { Calculator, CheckCircle2, Info, ArrowRight, Sparkles, Coins } from 'lucide-vue-next';

const props = defineProps({
    programs: {
        type: Array,
        default: () => [],
    },
});

const activeType = ref('profesi'); // profesi | maal | emas | fitrah
const goldPricePerGram = ref(1450000);

// Profesi
const profesiMode = ref('bulanan'); // bulanan | tahunan
const gajiPokok = ref(12000000);
const penghasilanLain = ref(0);
const pengeluaranPokok = ref(0);

// Maal
const hartaTabungan = ref(150000000);
const hutangJatuhTempo = ref(0);

// Emas
const beratEmasGram = ref(90);

// Fitrah
const jumlahJiwa = ref(4);
const fitrahPerJiwa = ref(45000);

const nisabTahunan = computed(() => Math.round(goldPricePerGram.value * 85));
const nisabBulanan = computed(() => Math.round(nisabTahunan.value / 12));

const calculation = computed(() => {
    if (activeType.value === 'profesi') {
        const net = Math.max(0, (Number(gajiPokok.value) || 0) + (Number(penghasilanLain.value) || 0) - (Number(pengeluaranPokok.value) || 0));
        const nisab = profesiMode.value === 'bulanan' ? nisabBulanan.value : nisabTahunan.value;
        const wajib = net >= nisab && net > 0;
        const zakatAmount = Math.round(net * 0.025);
        return {
            basis: net,
            nisab,
            wajib,
            amount: wajib ? zakatAmount : Math.max(10000, zakatAmount),
            note: wajib
                ? 'Harta/penghasilan Anda telah mencapai batas Nisab (setara 85 gr emas).'
                : 'Belum mencapai Nisab wajib zakat, namun Anda tetap dapat menyalurkan Infak/Sedekah terbaik.',
        };
    }

    if (activeType.value === 'maal') {
        const net = Math.max(0, (Number(hartaTabungan.value) || 0) - (Number(hutangJatuhTempo.value) || 0));
        const nisab = nisabTahunan.value;
        const wajib = net >= nisab && net > 0;
        const zakatAmount = Math.round(net * 0.025);
        return {
            basis: net,
            nisab,
            wajib,
            amount: wajib ? zakatAmount : Math.max(10000, zakatAmount),
            note: wajib
                ? 'Total harta bersih (haul 1 tahun) telah melampaui Nisab 85 gram emas.'
                : 'Belum mencapai Nisab 85 gram emas.',
        };
    }

    if (activeType.value === 'emas') {
        const grams = Math.max(0, Number(beratEmasGram.value) || 0);
        const nilai = Math.round(grams * goldPricePerGram.value);
        const wajib = grams >= 85;
        const zakatAmount = Math.round(nilai * 0.025);
        return {
            basis: nilai,
            nisab: nisabTahunan.value,
            wajib,
            amount: wajib ? zakatAmount : Math.max(10000, zakatAmount),
            note: wajib
                ? `Berat emas (${grams} gr) telah mencapai/melebihi Nisab 85 gram.`
                : `Berat emas (${grams} gr) masih di bawah Nisab 85 gram.`,
        };
    }

    // Fitrah
    const jiwa = Math.max(1, Number(jumlahJiwa.value) || 1);
    const amount = jiwa * Math.max(10000, Number(fitrahPerJiwa.value) || 45000);
    return {
        basis: amount,
        nisab: 0,
        wajib: true,
        amount,
        note: `Zakat Fitrah untuk ${jiwa} jiwa (setara 2,5 kg / 3,5 liter beras per jiwa).`,
    };
});

// Auto-pick best Zakat/Infak target program
const defaultProgram = computed(() => {
    const zakatMatch = props.programs.find(
        (p) =>
            (p.category_name || '').toLowerCase().includes('zakat') ||
            (p.title || '').toLowerCase().includes('zakat')
    );
    if (calculation.value.wajib && zakatMatch) return zakatMatch;
    return props.programs[0] || null;
});

const selectedProgramSlug = ref('');
const activeProgramSlug = computed(() => selectedProgramSlug.value || defaultProgram.value?.slug || '');
</script>

<template>
    <Head title="Kalkulator Zakat Lengkap" />

    <PublicLayout>
        <div class="max-w-5xl mx-auto px-4 sm:px-6 py-6 sm:py-8 space-y-6">
            <!-- Hero Header -->
            <div class="rounded-3xl bg-gradient-to-br from-blue-700 via-blue-600 to-sky-500 text-white p-6 sm:p-8 shadow-lg flex flex-col md:flex-row md:items-center justify-between gap-4">
                <div class="space-y-2 max-w-xl">
                    <span class="inline-flex items-center gap-1.5 px-3 py-1 rounded-full text-xs font-bold bg-amber-400/20 text-amber-200 border border-amber-300/30">
                        <Calculator class="w-3.5 h-3.5" />
                        Kalkulator ZISWAF Syariah
                    </span>
                    <h1 class="text-2xl sm:text-3xl font-extrabold">Hitung &amp; Tunaikan Zakat Anda</h1>
                    <p class="text-xs sm:text-sm text-sky-100">
                        Hitung Zakat Penghasilan, Maal, Emas, dan Fitrah sesuai ketentuan Nisab 85 gram emas, lalu bayar instan dalam 1 klik.
                    </p>
                </div>

                <!-- Reference Gold Price Box -->
                <div class="bg-white/15 backdrop-blur-md border border-white/25 rounded-2xl p-4 min-w-[230px] space-y-1.5">
                    <label class="text-[11px] font-bold text-sky-100 flex items-center gap-1.5">
                        <Coins class="w-3.5 h-3.5 text-amber-300" />
                        Acuan Harga Emas / Gram
                    </label>
                    <input
                        v-model.number="goldPricePerGram"
                        type="number"
                        step="10000"
                        min="500000"
                        class="w-full px-3 py-1.5 rounded-xl bg-white/95 text-slate-900 text-sm font-extrabold border-0 focus:ring-2 focus:ring-amber-300"
                    />
                    <p class="text-[11px] text-sky-100">Nisab 85gr: <strong>{{ formatRupiah(nisabTahunan) }}</strong></p>
                </div>
            </div>

            <!-- Type Tabs -->
            <div class="flex flex-wrap items-center gap-2">
                <button
                    v-for="t in [
                        { id: 'profesi', label: 'Zakat Penghasilan' },
                        { id: 'maal', label: 'Zakat Maal / Tabungan' },
                        { id: 'emas', label: 'Zakat Emas' },
                        { id: 'fitrah', label: 'Zakat Fitrah' },
                    ]"
                    :key="t.id"
                    type="button"
                    @click="activeType = t.id"
                    :class="[
                        'px-4 py-2.5 rounded-2xl text-xs sm:text-sm font-bold border transition cursor-pointer',
                        activeType === t.id
                            ? 'bg-blue-600 text-white border-blue-600 shadow-xs'
                            : 'bg-white dark:bg-slate-900 text-slate-700 dark:text-slate-200 border-slate-200 dark:border-slate-800 hover:border-blue-400',
                    ]"
                >
                    {{ t.label }}
                </button>
            </div>

            <div class="grid grid-cols-1 lg:grid-cols-12 gap-6 items-start">
                <!-- Left Calculator Inputs -->
                <div class="lg:col-span-7 bg-white dark:bg-slate-900 rounded-3xl border border-slate-200 dark:border-slate-800 p-6 shadow-xs space-y-4">
                    <template v-if="activeType === 'profesi'">
                        <div class="flex items-center justify-between gap-2">
                            <h2 class="font-extrabold text-base text-slate-900 dark:text-white">Zakat Penghasilan / Profesi (2,5%)</h2>
                            <div class="inline-flex rounded-xl bg-slate-100 dark:bg-slate-800 p-1 text-xs font-bold">
                                <button
                                    type="button"
                                    @click="profesiMode = 'bulanan'"
                                    :class="['px-3 py-1 rounded-lg cursor-pointer', profesiMode === 'bulanan' ? 'bg-white dark:bg-slate-900 text-blue-600 shadow-2xs' : 'text-slate-500']"
                                >
                                    Bulanan
                                </button>
                                <button
                                    type="button"
                                    @click="profesiMode = 'tahunan'"
                                    :class="['px-3 py-1 rounded-lg cursor-pointer', profesiMode === 'tahunan' ? 'bg-white dark:bg-slate-900 text-blue-600 shadow-2xs' : 'text-slate-500']"
                                >
                                    Tahunan
                                </button>
                            </div>
                        </div>

                        <div class="space-y-3 text-xs">
                            <div>
                                <label class="block font-bold text-slate-700 dark:text-slate-200 mb-1">
                                    Penghasilan / Gaji {{ profesiMode === 'bulanan' ? 'per Bulan' : 'per Tahun' }} (Rp)
                                </label>
                                <input v-model.number="gajiPokok" type="number" min="0" step="100000" class="w-full px-3.5 py-2.5 rounded-xl border border-slate-300 dark:border-slate-700 bg-slate-50 dark:bg-slate-800 text-slate-900 dark:text-white text-sm font-bold" />
                            </div>
                            <div>
                                <label class="block font-bold text-slate-700 dark:text-slate-200 mb-1">Bonus / THR / Penghasilan Tambahan (Rp)</label>
                                <input v-model.number="penghasilanLain" type="number" min="0" step="100000" class="w-full px-3.5 py-2.5 rounded-xl border border-slate-300 dark:border-slate-700 bg-slate-50 dark:bg-slate-800 text-slate-900 dark:text-white text-sm font-bold" />
                            </div>
                            <div>
                                <label class="block font-bold text-slate-700 dark:text-slate-200 mb-1">Cicilan Pokok / Kebutuhan Mendesak (Opsional)</label>
                                <input v-model.number="pengeluaranPokok" type="number" min="0" step="100000" class="w-full px-3.5 py-2.5 rounded-xl border border-slate-300 dark:border-slate-700 bg-slate-50 dark:bg-slate-800 text-slate-900 dark:text-white text-sm font-bold" />
                            </div>
                        </div>
                    </template>

                    <template v-else-if="activeType === 'maal'">
                        <h2 class="font-extrabold text-base text-slate-900 dark:text-white">Zakat Maal / Harta Tersimpan (2,5%)</h2>
                        <div class="space-y-3 text-xs">
                            <div>
                                <label class="block font-bold text-slate-700 dark:text-slate-200 mb-1">Total Tabungan, Deposito, Giro &amp; Investasi Halal (1 Tahun)</label>
                                <input v-model.number="hartaTabungan" type="number" min="0" step="500000" class="w-full px-3.5 py-2.5 rounded-xl border border-slate-300 dark:border-slate-700 bg-slate-50 dark:bg-slate-800 text-slate-900 dark:text-white text-sm font-bold" />
                            </div>
                            <div>
                                <label class="block font-bold text-slate-700 dark:text-slate-200 mb-1">Hutang Jatuh Tempo Tahun Ini (Pengurang)</label>
                                <input v-model.number="hutangJatuhTempo" type="number" min="0" step="500000" class="w-full px-3.5 py-2.5 rounded-xl border border-slate-300 dark:border-slate-700 bg-slate-50 dark:bg-slate-800 text-slate-900 dark:text-white text-sm font-bold" />
                            </div>
                        </div>
                    </template>

                    <template v-else-if="activeType === 'emas'">
                        <h2 class="font-extrabold text-base text-slate-900 dark:text-white">Zakat Emas Tersimpan ≥ 1 Tahun (2,5%)</h2>
                        <div class="space-y-3 text-xs">
                            <div>
                                <label class="block font-bold text-slate-700 dark:text-slate-200 mb-1">Total Berat Emas (Gram)</label>
                                <input v-model.number="beratEmasGram" type="number" min="0" step="1" class="w-full px-3.5 py-2.5 rounded-xl border border-slate-300 dark:border-slate-700 bg-slate-50 dark:bg-slate-800 text-slate-900 dark:text-white text-sm font-bold" />
                            </div>
                            <p class="text-[11px] text-slate-500">Nisab emas adalah 85 gram dengan nilai {{ formatRupiah(nisabTahunan) }}.</p>
                        </div>
                    </template>

                    <template v-else>
                        <h2 class="font-extrabold text-base text-slate-900 dark:text-white">Zakat Fitrah (Per Jiwa)</h2>
                        <div class="space-y-3 text-xs">
                            <div>
                                <label class="block font-bold text-slate-700 dark:text-slate-200 mb-1">Jumlah Anggota Keluarga / Jiwa</label>
                                <input v-model.number="jumlahJiwa" type="number" min="1" class="w-full px-3.5 py-2.5 rounded-xl border border-slate-300 dark:border-slate-700 bg-slate-50 dark:bg-slate-800 text-slate-900 dark:text-white text-sm font-bold" />
                            </div>
                            <div>
                                <label class="block font-bold text-slate-700 dark:text-slate-200 mb-1">Besaran Zakat Fitrah per Jiwa (Rp)</label>
                                <input v-model.number="fitrahPerJiwa" type="number" min="10000" step="1000" class="w-full px-3.5 py-2.5 rounded-xl border border-slate-300 dark:border-slate-700 bg-slate-50 dark:bg-slate-800 text-slate-900 dark:text-white text-sm font-bold" />
                            </div>
                        </div>
                    </template>
                </div>

                <!-- Right Result & 1-Click Donate -->
                <div class="lg:col-span-5 bg-white dark:bg-slate-900 rounded-3xl border border-slate-200 dark:border-slate-800 p-6 shadow-xs space-y-4">
                    <div
                        :class="[
                            'p-4 rounded-2xl border space-y-1',
                            calculation.wajib
                                ? 'bg-emerald-50 dark:bg-emerald-950/30 border-emerald-200 dark:border-emerald-800/50'
                                : 'bg-amber-50 dark:bg-amber-950/30 border-amber-200 dark:border-amber-800/50',
                        ]"
                    >
                        <div class="flex items-center gap-2 text-xs font-extrabold" :class="calculation.wajib ? 'text-emerald-700 dark:text-emerald-300' : 'text-amber-800 dark:text-amber-300'">
                            <CheckCircle2 v-if="calculation.wajib" class="w-4 h-4" />
                            <Info v-else class="w-4 h-4" />
                            <span>{{ calculation.wajib ? 'Wajib Menunaikan Zakat' : 'Belum Mencapai Nisab (Infak / Sedekah)' }}</span>
                        </div>
                        <p class="text-[11px] text-slate-600 dark:text-slate-300">{{ calculation.note }}</p>
                    </div>

                    <div class="text-center py-2 space-y-1">
                        <span class="text-xs font-semibold text-slate-500 dark:text-slate-400">
                            {{ calculation.wajib ? 'Estimasi Zakat Anda' : 'Rekomendasi Sedekah Kebaikan' }}
                        </span>
                        <p class="text-3xl font-extrabold text-blue-700 dark:text-sky-400">
                            {{ formatRupiah(calculation.amount) }}
                        </p>
                    </div>

                    <div v-if="programs.length > 0" class="space-y-3 pt-2 border-t border-slate-100 dark:border-slate-800">
                        <div>
                            <label class="block text-xs font-bold text-slate-600 dark:text-slate-300 mb-1">Salurkan ke Program:</label>
                            <select
                                :value="activeProgramSlug"
                                @change="selectedProgramSlug = $event.target.value"
                                class="w-full px-3 py-2.5 rounded-xl border border-slate-300 dark:border-slate-700 bg-slate-50 dark:bg-slate-800 text-slate-900 dark:text-white text-xs font-bold"
                            >
                                <option v-for="p in programs" :key="p.id" :value="p.slug">
                                    {{ p.title }} ({{ p.category_name }})
                                </option>
                            </select>
                        </div>

                        <Link
                            :href="`${route('programs.show', activeProgramSlug)}?amount=${calculation.amount}#form-donasi`"
                            class="w-full py-3.5 px-4 rounded-2xl bg-gradient-to-r from-blue-600 to-sky-500 hover:from-blue-700 hover:to-sky-600 text-white font-extrabold text-xs sm:text-sm shadow-md flex items-center justify-center gap-2 transition"
                        >
                            <span>Tunaikan {{ formatRupiah(calculation.amount) }} Sekarang</span>
                            <ArrowRight class="w-4 h-4" />
                        </Link>
                    </div>
                </div>
            </div>
        </div>
    </PublicLayout>
</template>
