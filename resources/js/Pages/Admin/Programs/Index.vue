<script setup>
import { ref, computed } from 'vue';
import { Head, router, useForm, usePage } from '@inertiajs/vue3';
import axios from 'axios';
import AdminLayout from '@/Layouts/AdminLayout.vue';
import { formatRupiah, calcPercent } from '@/Utils/formatters';
import { Plus, Pencil, Trash2, X, Volume2, Sparkles, Play } from 'lucide-vue-next';

const props = defineProps({
    programs: Array,
    categories: Array,
});

const page = usePage();
const canEdit = computed(() => ['super_admin', 'admin_program', 'admin_keuangan'].includes(page.props.auth?.user?.role));

const modalOpen = ref(false);
const editingId = ref(null);
const existingPrayerVoiceUrl = ref(null);
const previewDonorName = ref('Akhyar');
const previewAmount = ref(100000);
const previewAudioUrl = ref(null);
const previewLoading = ref(false);
const previewError = ref('');

const form = useForm({
    category_id: props.categories?.[0]?.id || '',
    code: '',
    title: '',
    description: '',
    prayer_text_template: '',
    prayer_voice_mode: 'hybrid',
    prayer_voice_language: 'id',
    prayer_voice_gender: 'male',
    prayer_voice_script: '',
    target_amount: 50000000,
    start_date: '',
    end_date: '',
    is_featured: false,
    status: 'active',
    image: null,
    prayer_voice: null,
    remove_prayer_voice: false,
});

function applyPresetScript(preset) {
    if (preset === 'ar_id') {
        form.prayer_voice_language = 'id';
        form.prayer_voice_script = `[ar]بِسْمِ اللَّهِ الرَّحْمَٰنِ الرَّحِيمِ، آَجَرَكَ اللَّهُ فِيمَا أَعْطَيْتَ وَبَارَكَ لَكَ فِيمَا أَبْقَيْتَ وَجَعَلَهُ لَكَ طَهُورًا.[/ar]

Ya Allah Ya Rahman Ya Rahim, limpahkanlah pahala dan keberkahan kepada keluarga {nama_sapaan} atas donasi program {program} sebesar {nominal_terbilang} yang disalurkan melalui {lembaga}. Berkahkanlah umurnya, sehatkanlah keluarganya, lancarkanlah rezekinya, dan jadikanlah harta yang tersisa penuh keberkahan dunia dan akhirat.

[ar]رَبَّنَا آتِنَا فِي الدُّنْيَا حَسَنَةً وَفِي الْآخِرَةِ حَسَنَةً وَقِنَا عَذَابَ النَّارِ، وَالْحَمْدُ لِلَّهِ رَبِّ الْعَالَمِينَ.[/ar]`;
        return;
    }

    form.prayer_voice_language = 'id';
    form.prayer_voice_script = `[ar]بِسْمِ اللَّهِ الرَّحْمَٰنِ الرَّحِيمِ، آَجَرَكَ اللَّهُ فِيمَا أَعْطَيْتَ وَبَارَكَ لَكَ فِيمَا أَبْقَيْتَ وَجَعَلَهُ لَكَ طَهُورًا.[/ar]

Ya Allah, limpahkanlah pahala dan keberkahan kepada keluarga {nama_sapaan} atas donasi pada program {program} sebesar {nominal_terbilang} melalui {lembaga}.

[en]May Allah reward {nama_en} and your beloved family abundantly for this charity of {nominal_en}, bless your sustenance, and make it continuous jariyah.[/en]

[ar]رَبَّنَا تَقَبَّلْ مِنَّا إِنَّكَ أَنْتَ السَّمِيعُ الْعَلِيمُ، وَالْحَمْدُ لِلَّهِ رَبِّ الْعَالَمِينَ.[/ar]`;
}

async function runVoicePreview() {
    previewError.value = '';
    previewLoading.value = true;
    try {
        const res = await axios.post(route('admin.programs.preview-voice'), {
            title: form.title || 'Program Kebaikan',
            donor_name: previewDonorName.value || 'Akhyar',
            amount: Number(previewAmount.value || 100000),
            prayer_voice_language: form.prayer_voice_language,
            prayer_voice_gender: form.prayer_voice_gender,
            prayer_voice_script: form.prayer_voice_script,
            prayer_text_template: form.prayer_text_template,
        });
        previewAudioUrl.value = res.data?.url || null;
    } catch (err) {
        previewError.value = err?.response?.data?.message || 'Gagal menghasilkan suara preview.';
    } finally {
        previewLoading.value = false;
    }
}

function openCreate() {
    editingId.value = null;
    existingPrayerVoiceUrl.value = null;
    previewAudioUrl.value = null;
    previewError.value = '';
    form.reset();
    form.category_id = props.categories?.[0]?.id || '';
    form.status = 'active';
    form.prayer_voice_mode = 'hybrid';
    form.prayer_voice_language = 'id';
    form.prayer_voice_gender = 'male';
    form.target_amount = 50000000;
    modalOpen.value = true;
}

function openEdit(p) {
    editingId.value = p.id;
    existingPrayerVoiceUrl.value = p.prayer_voice_url || null;
    previewAudioUrl.value = null;
    previewError.value = '';
    form.category_id = p.category_id;
    form.code = p.code;
    form.title = p.title;
    form.description = p.description;
    form.prayer_text_template = p.prayer_text_template || '';
    form.prayer_voice_mode = p.prayer_voice_mode || 'hybrid';
    form.prayer_voice_language = p.prayer_voice_language || 'id';
    form.prayer_voice_gender = p.prayer_voice_gender || 'male';
    form.prayer_voice_script = p.prayer_voice_script || '';
    form.target_amount = p.target_amount;
    form.start_date = p.start_date || '';
    form.end_date = p.end_date || '';
    form.is_featured = p.is_featured;
    form.status = p.status;
    form.image = null;
    form.prayer_voice = null;
    form.remove_prayer_voice = false;
    modalOpen.value = true;
}

function submit() {
    if (editingId.value) {
        form.transform((data) => ({ ...data, _method: 'put' }))
            .post(route('admin.programs.update', editingId.value), {
                forceFormData: true,
                onSuccess: () => {
                    modalOpen.value = false;
                },
            });
    } else {
        form.post(route('admin.programs.store'), {
            forceFormData: true,
            onSuccess: () => {
                modalOpen.value = false;
            },
        });
    }
}

function deleteProgram(p) {
    if (confirm(`Arsipkan/hapus program "${p.title}"?`)) {
        router.delete(route('admin.programs.destroy', p.id));
    }
}
</script>

<template>
    <Head title="Kelola Program" />
    <AdminLayout>
        <template #header>Kelola Program</template>

        <div class="flex flex-wrap justify-between items-center gap-3">
            <p class="text-sm text-slate-600 dark:text-slate-400">
                Kelola master program donasi, foto, template doa, dan rekaman voice doa.
            </p>
            <button
                v-if="canEdit"
                type="button"
                @click="openCreate"
                class="inline-flex items-center gap-1.5 px-4 py-2.5 rounded-xl bg-blue-600 hover:bg-blue-700 text-white text-sm font-bold shadow-xs cursor-pointer"
            >
                <Plus class="w-4 h-4" />
                Tambah
            </button>
        </div>

        <!-- Card List Layout Matching Mockup -->
        <div class="grid grid-cols-1 md:grid-cols-2 gap-4">
            <div
                v-for="p in programs"
                :key="p.id"
                class="bg-white dark:bg-slate-900 rounded-2xl border border-slate-200 dark:border-slate-800 p-4 shadow-xs flex gap-4 items-center"
            >
                <div class="w-20 h-20 rounded-xl overflow-hidden shrink-0 bg-blue-50 dark:bg-slate-800">
                    <img
                        :src="p.image_url || '/images/mosque-bg.jpg'"
                        :alt="p.title"
                        class="w-full h-full object-cover"
                    />
                </div>
                <div class="flex-1 min-w-0 space-y-1.5">
                    <div class="flex items-start justify-between gap-2">
                        <div class="min-w-0">
                            <span class="text-[10px] font-mono font-bold text-slate-400">{{ p.code }} &bull; {{ p.category_name }}</span>
                            <h3 class="font-bold text-sm sm:text-base text-slate-900 dark:text-white truncate">{{ p.title }}</h3>
                        </div>
                        <span
                            :class="[
                                'px-2.5 py-0.5 rounded-full text-[10px] font-bold uppercase shrink-0',
                                p.status === 'active'
                                    ? 'bg-emerald-100 dark:bg-emerald-950 text-emerald-700 dark:text-emerald-300'
                                    : p.status === 'completed'
                                    ? 'bg-blue-100 dark:bg-blue-950 text-blue-700 dark:text-sky-300'
                                    : 'bg-amber-100 dark:bg-amber-950 text-amber-700 dark:text-amber-300',
                            ]"
                        >
                            {{ p.status === 'active' ? 'Aktif' : p.status === 'completed' ? 'Selesai' : 'Arsip' }}
                        </span>
                    </div>

                    <div class="flex items-center justify-between text-xs">
                        <span class="font-bold text-blue-700 dark:text-sky-400">{{ formatRupiah(p.collected_amount) }}</span>
                        <span class="text-slate-400">/ {{ formatRupiah(p.target_amount) }} ({{ calcPercent(p.collected_amount, p.target_amount) }}%)</span>
                    </div>

                    <div class="flex items-center justify-between pt-1">
                        <div class="flex gap-1.5">
                            <span v-if="p.is_featured" class="text-[10px] font-bold text-amber-700 dark:text-amber-300 bg-amber-100 dark:bg-amber-950 px-2 py-0.5 rounded-full">
                                Unggulan
                            </span>
                            <span v-if="p.prayer_voice_mode === 'full_ai'" class="inline-flex items-center gap-1 text-[10px] font-bold text-emerald-700 dark:text-emerald-300 bg-emerald-50 dark:bg-emerald-950 px-2 py-0.5 rounded-full">
                                <Sparkles class="w-3 h-3" /> Voice AI ({{ (p.prayer_voice_language || 'id').toUpperCase() }})
                            </span>
                            <span v-else-if="p.prayer_voice_url && p.prayer_voice_mode !== 'disabled'" class="inline-flex items-center gap-1 text-[10px] font-bold text-blue-700 dark:text-sky-300 bg-blue-50 dark:bg-blue-950 px-2 py-0.5 rounded-full">
                                <Volume2 class="w-3 h-3" /> Voice Doa
                            </span>
                        </div>
                        <div v-if="canEdit" class="flex gap-1.5">
                            <button
                                type="button"
                                @click="openEdit(p)"
                                class="p-1.5 rounded-lg bg-slate-100 dark:bg-slate-800 hover:bg-slate-200 dark:hover:bg-slate-700 text-slate-700 dark:text-slate-200 cursor-pointer"
                            >
                                <Pencil class="w-3.5 h-3.5" />
                            </button>
                            <button
                                type="button"
                                @click="deleteProgram(p)"
                                class="p-1.5 rounded-lg bg-red-50 dark:bg-red-950/60 hover:bg-red-100 text-red-600 dark:text-red-400 cursor-pointer"
                            >
                                <Trash2 class="w-3.5 h-3.5" />
                            </button>
                        </div>
                    </div>
                </div>
            </div>
        </div>

        <!-- Program Modal -->
        <div v-if="modalOpen" class="fixed inset-0 z-50 bg-slate-900/60 flex items-center justify-center p-4">
            <div class="bg-white dark:bg-slate-900 border border-slate-200 dark:border-slate-800 rounded-2xl max-w-xl w-full max-h-[90vh] overflow-y-auto p-6 space-y-4 shadow-2xl">
                <div class="flex items-center justify-between border-b border-slate-200 dark:border-slate-800 pb-3">
                    <h3 class="font-extrabold text-slate-900 dark:text-white">{{ editingId ? 'Edit Program' : 'Tambah Program Baru' }}</h3>
                    <button @click="modalOpen = false" class="p-1 rounded-lg text-slate-400 hover:text-slate-700 dark:hover:text-white cursor-pointer">
                        <X class="w-5 h-5" />
                    </button>
                </div>

                <form @submit.prevent="submit" class="space-y-3.5">
                    <div class="grid grid-cols-1 sm:grid-cols-2 gap-3">
                        <div>
                            <label class="block text-xs font-bold text-slate-600 dark:text-slate-300 mb-1">Kode Program</label>
                            <input v-model="form.code" type="text" required placeholder="PRG-XXX" class="w-full px-3 py-2 rounded-xl border border-slate-300 dark:border-slate-700 bg-white dark:bg-slate-800 text-slate-900 dark:text-white text-sm uppercase" />
                            <p v-if="form.errors.code" class="text-xs text-red-600 mt-1">{{ form.errors.code }}</p>
                        </div>
                        <div>
                            <label class="block text-xs font-bold text-slate-600 dark:text-slate-300 mb-1">Kategori Akad</label>
                            <select v-model="form.category_id" required class="w-full px-3 py-2 rounded-xl border border-slate-300 dark:border-slate-700 bg-white dark:bg-slate-800 text-slate-900 dark:text-white text-sm">
                                <option v-for="c in categories" :key="c.id" :value="c.id">{{ c.name }} ({{ c.code }})</option>
                            </select>
                        </div>
                    </div>

                    <div>
                        <label class="block text-xs font-bold text-slate-600 dark:text-slate-300 mb-1">Judul Program</label>
                        <input v-model="form.title" type="text" required class="w-full px-3 py-2 rounded-xl border border-slate-300 dark:border-slate-700 bg-white dark:bg-slate-800 text-slate-900 dark:text-white text-sm" />
                    </div>

                    <div>
                        <label class="block text-xs font-bold text-slate-600 dark:text-slate-300 mb-1">Deskripsi Program</label>
                        <textarea v-model="form.description" rows="4" required class="w-full px-3 py-2 rounded-xl border border-slate-300 dark:border-slate-700 bg-white dark:bg-slate-800 text-slate-900 dark:text-white text-sm"></textarea>
                    </div>

                    <div class="grid grid-cols-1 sm:grid-cols-2 gap-3">
                        <div>
                            <label class="block text-xs font-bold text-slate-600 dark:text-slate-300 mb-1">Target Dana (Rp)</label>
                            <input v-model.number="form.target_amount" type="number" min="0" required class="w-full px-3 py-2 rounded-xl border border-slate-300 dark:border-slate-700 bg-white dark:bg-slate-800 text-slate-900 dark:text-white text-sm font-bold" />
                        </div>
                        <div>
                            <label class="block text-xs font-bold text-slate-600 dark:text-slate-300 mb-1">Status</label>
                            <select v-model="form.status" class="w-full px-3 py-2 rounded-xl border border-slate-300 dark:border-slate-700 bg-white dark:bg-slate-800 text-slate-900 dark:text-white text-sm">
                                <option value="active">Aktif</option>
                                <option value="completed">Selesai</option>
                                <option value="archived">Arsip</option>
                            </select>
                        </div>
                    </div>

                    <div class="grid grid-cols-1 sm:grid-cols-2 gap-3">
                        <div>
                            <label class="block text-xs font-bold text-slate-600 dark:text-slate-300 mb-1">Tanggal Mulai</label>
                            <input v-model="form.start_date" type="date" class="w-full px-3 py-2 rounded-xl border border-slate-300 dark:border-slate-700 bg-white dark:bg-slate-800 text-slate-900 dark:text-white text-sm" />
                        </div>
                        <div>
                            <label class="block text-xs font-bold text-slate-600 dark:text-slate-300 mb-1">Tanggal Selesai</label>
                            <input v-model="form.end_date" type="date" class="w-full px-3 py-2 rounded-xl border border-slate-300 dark:border-slate-700 bg-white dark:bg-slate-800 text-slate-900 dark:text-white text-sm" />
                        </div>
                    </div>

                    <div>
                        <label class="block text-xs font-bold text-slate-600 dark:text-slate-300 mb-1">Foto Program (Opsional, max 2MB)</label>
                        <input type="file" accept="image/*" @change="form.image = $event.target.files[0]" class="text-xs text-slate-600 dark:text-slate-300" />
                    </div>

                    <div class="bg-blue-50/70 dark:bg-slate-800 border border-blue-200 dark:border-slate-700 rounded-xl p-4 space-y-3">
                        <div class="text-xs font-bold text-blue-900 dark:text-sky-300 uppercase tracking-wider">
                            Doa Teks &amp; Voice Doa Otomatis (Setelah Lunas)
                        </div>
                        <div>
                            <label class="block text-xs font-bold text-slate-600 dark:text-slate-300 mb-1">
                                Template Teks Doa Personal
                            </label>
                            <textarea
                                v-model="form.prayer_text_template"
                                rows="3"
                                placeholder="Assalamu'alaikum Bapak/Ibu {nama}, jazakumullahu khairan atas donasi {nominal} untuk {program}..."
                                class="w-full px-3 py-2 rounded-xl border border-slate-300 dark:border-slate-700 bg-white dark:bg-slate-900 text-slate-900 dark:text-white text-xs"
                            ></textarea>
                            <p class="text-[11px] text-slate-500 dark:text-slate-400 mt-1">
                                Variabel otomatis: <code>{nama}</code>, <code>{program}</code>, <code>{nominal}</code>.
                            </p>
                        </div>

                        <!-- Voice AI & Multilingual Controls -->
                        <div class="grid grid-cols-1 sm:grid-cols-3 gap-2.5 pt-2 border-t border-blue-200/80 dark:border-slate-700">
                            <div>
                                <label class="block text-[11px] font-bold text-slate-600 dark:text-slate-300 mb-1">Mode Voice Doa</label>
                                <select
                                    v-model="form.prayer_voice_mode"
                                    class="w-full px-2.5 py-2 rounded-xl border border-slate-300 dark:border-slate-700 bg-white dark:bg-slate-900 text-slate-900 dark:text-white text-xs font-semibold"
                                >
                                    <option value="full_ai">Full Voice AI (AR / ID / EN)</option>
                                    <option value="hybrid">Kombinasi (Intro AI + Rekaman)</option>
                                    <option value="template_only">Rekaman Template Saja</option>
                                    <option value="disabled">Nonaktif (Teks Saja)</option>
                                </select>
                            </div>
                            <div>
                                <label class="block text-[11px] font-bold text-slate-600 dark:text-slate-300 mb-1">Bahasa Utama AI</label>
                                <select
                                    v-model="form.prayer_voice_language"
                                    class="w-full px-2.5 py-2 rounded-xl border border-slate-300 dark:border-slate-700 bg-white dark:bg-slate-900 text-slate-900 dark:text-white text-xs font-semibold"
                                >
                                    <option value="id">Indonesia (+ Auto Arab)</option>
                                    <option value="ar">Arab (Fasih)</option>
                                    <option value="en">Inggris (+ Auto Arab)</option>
                                </select>
                            </div>
                            <div>
                                <label class="block text-[11px] font-bold text-slate-600 dark:text-slate-300 mb-1">Suara AI</label>
                                <select
                                    v-model="form.prayer_voice_gender"
                                    class="w-full px-2.5 py-2 rounded-xl border border-slate-300 dark:border-slate-700 bg-white dark:bg-slate-900 text-slate-900 dark:text-white text-xs font-semibold"
                                >
                                    <option value="male">Pria (Ardi / Hamed / Andrew)</option>
                                    <option value="female">Wanita (Gadis / Zariyah / Jenny)</option>
                                </select>
                            </div>
                        </div>

                        <!-- Full AI Multilingual Script & Live Preview -->
                        <div v-if="form.prayer_voice_mode === 'full_ai'" class="space-y-2.5 pt-2 border-t border-blue-200/80 dark:border-slate-700">
                            <div class="flex flex-wrap items-center justify-between gap-2">
                                <label class="text-xs font-bold text-slate-700 dark:text-slate-200">
                                    Naskah Suara AI (Arab + Indonesia + Inggris)
                                </label>
                                <div class="flex flex-wrap gap-1.5">
                                    <button
                                        type="button"
                                        @click="applyPresetScript('ar_id')"
                                        class="px-2.5 py-1 rounded-lg bg-emerald-100 dark:bg-emerald-950/60 hover:bg-emerald-200 text-emerald-800 dark:text-emerald-300 text-[11px] font-bold cursor-pointer"
                                    >
                                        + Contoh Arab &amp; ID
                                    </button>
                                    <button
                                        type="button"
                                        @click="applyPresetScript('3lang')"
                                        class="px-2.5 py-1 rounded-lg bg-indigo-100 dark:bg-indigo-950/60 hover:bg-indigo-200 text-indigo-800 dark:text-indigo-300 text-[11px] font-bold cursor-pointer"
                                    >
                                        + Contoh 3 Bahasa (AR+ID+EN)
                                    </button>
                                </div>
                            </div>
                            <textarea
                                v-model="form.prayer_voice_script"
                                rows="4"
                                placeholder="Kosongkan untuk pakai doa bawaan Arab + Indonesia, atau tulis bebas dengan tag [ar]...[/ar], [en]...[/en], dan variabel {nama_sapaan}, {program}, {nominal_terbilang}."
                                class="w-full px-3 py-2 rounded-xl border border-slate-300 dark:border-slate-700 bg-white dark:bg-slate-900 text-slate-900 dark:text-white text-xs leading-relaxed"
                            ></textarea>
                            <p class="text-[11px] text-slate-500 dark:text-slate-400">
                                Teks berhuruf Arab otomatis dibaca fasih oleh suara Arab (<code>ar-SA</code>). Gunakan <code>[en]...[/en]</code> untuk kalimat Inggris, serta variabel <code>{nama_sapaan}</code>, <code>{nama_en}</code>, <code>{program}</code>, <code>{nominal_terbilang}</code>, <code>{nominal_en}</code>.
                            </p>
                        </div>

                        <!-- Live Audio Preview Box (Available in Full AI & Kombinasi modes) -->
                        <div
                            v-if="form.prayer_voice_mode === 'full_ai' || form.prayer_voice_mode === 'hybrid'"
                            class="bg-white dark:bg-slate-900 rounded-xl p-3 border border-slate-200 dark:border-slate-700 space-y-2"
                        >
                            <div class="text-[11px] font-extrabold text-slate-700 dark:text-slate-200">
                                Uji Dengar Hasil Suara AI (Sebelum Disimpan)
                            </div>
                            <div class="grid grid-cols-1 sm:grid-cols-3 gap-2 items-center">
                                <input
                                    v-model="previewDonorName"
                                    type="text"
                                    placeholder="Nama contoh (mis. Akhyar)"
                                    class="px-2.5 py-1.5 rounded-lg border border-slate-300 dark:border-slate-700 bg-slate-50 dark:bg-slate-800 text-xs text-slate-900 dark:text-white"
                                />
                                <input
                                    v-model.number="previewAmount"
                                    type="number"
                                    min="1000"
                                    step="10000"
                                    placeholder="Nominal (100000)"
                                    class="px-2.5 py-1.5 rounded-lg border border-slate-300 dark:border-slate-700 bg-slate-50 dark:bg-slate-800 text-xs text-slate-900 dark:text-white"
                                />
                                <button
                                    type="button"
                                    :disabled="previewLoading"
                                    @click="runVoicePreview"
                                    class="inline-flex items-center justify-center gap-1.5 px-3 py-1.5 rounded-lg bg-blue-600 hover:bg-blue-700 text-white text-xs font-bold cursor-pointer disabled:opacity-60"
                                >
                                    <Play class="w-3.5 h-3.5" />
                                    {{ previewLoading ? 'Memproses AI...' : 'Test Putar Suara AI' }}
                                </button>
                            </div>
                            <p v-if="previewError" class="text-[11px] font-semibold text-rose-600">{{ previewError }}</p>
                            <audio v-if="previewAudioUrl" :src="previewAudioUrl" controls autoplay class="w-full h-9"></audio>
                        </div>

                        <div v-if="form.prayer_voice_mode === 'hybrid' || form.prayer_voice_mode === 'template_only'">
                            <label class="block text-xs font-bold text-slate-600 dark:text-slate-300 mb-1">
                                Rekaman Voice Doa (MP3 / OGG / WAV / M4A, max 10MB)
                            </label>
                            <p class="text-[11px] text-blue-700/90 dark:text-sky-300/90 mb-2">
                                Sistem otomatis menyambung intro suara sapaan menyebut <strong>nama donatur</strong> di awal rekaman doa ini saat donasi lunas (mode Hamba Allah memakai audio template asli).
                            </p>
                            <div v-if="existingPrayerVoiceUrl && !form.remove_prayer_voice" class="mb-2 space-y-1.5">
                                <audio :src="existingPrayerVoiceUrl" controls class="w-full h-9"></audio>
                                <label class="inline-flex items-center gap-1.5 text-xs text-red-600 cursor-pointer">
                                    <input v-model="form.remove_prayer_voice" type="checkbox" class="rounded border-slate-300 text-red-600" />
                                    Hapus rekaman audio saat ini
                                </label>
                            </div>
                            <input
                                type="file"
                                accept=".mp3,.ogg,.oga,.wav,.m4a,audio/*"
                                @change="form.prayer_voice = $event.target.files[0]"
                                class="text-xs text-slate-600 dark:text-slate-300"
                            />
                        </div>
                    </div>

                    <label class="flex items-center gap-2 text-sm text-slate-700 dark:text-slate-300 cursor-pointer">
                        <input v-model="form.is_featured" type="checkbox" class="rounded border-slate-300 text-blue-600" />
                        Tampilkan sebagai Program Unggulan (Banner Utama)
                    </label>

                    <div class="flex justify-end gap-2 pt-3 border-t border-slate-200 dark:border-slate-800">
                        <button type="button" @click="modalOpen = false" class="px-4 py-2 rounded-xl bg-slate-100 dark:bg-slate-800 text-slate-700 dark:text-slate-300 text-sm font-semibold cursor-pointer">
                            Batal
                        </button>
                        <button type="submit" :disabled="form.processing" class="px-5 py-2 rounded-xl bg-blue-600 hover:bg-blue-700 text-white text-sm font-bold cursor-pointer">
                            {{ form.processing ? 'Menyimpan...' : 'Simpan Program' }}
                        </button>
                    </div>
                </form>
            </div>
        </div>
    </AdminLayout>
</template>
