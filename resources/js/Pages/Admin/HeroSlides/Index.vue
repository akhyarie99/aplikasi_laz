<script setup>
import { ref } from 'vue';
import { Head, useForm, router } from '@inertiajs/vue3';
import AdminLayout from '@/Layouts/AdminLayout.vue';
import {
    Plus,
    Pencil,
    Trash2,
    X,
    Sparkles,
    ArrowUpRight,
    Flame,
    Images,
} from 'lucide-vue-next';

const props = defineProps({
    slides: Array,
    programs: Array,
    infos: Array,
});

const modalOpen = ref(false);
const editingSlide = ref(null);
const previewImg = ref(null);

const form = useForm({
    badge_text: 'Program Unggulan',
    title: '',
    subtitle: '',
    cta_label: 'Donasi Sekarang',
    target_url: '/program',
    theme_color: 'blue',
    sort_order: 0,
    is_active: true,
    fallback_image_url: '',
    image: null,
    remove_image: false,
});

function openCreate() {
    editingSlide.value = null;
    form.reset();
    form.badge_text = 'Program Unggulan';
    form.cta_label = 'Donasi Sekarang';
    form.target_url = '/program';
    form.theme_color = 'blue';
    form.sort_order = (props.slides?.length || 0) + 1;
    form.is_active = true;
    previewImg.value = null;
    modalOpen.value = true;
}

function openEdit(slide) {
    editingSlide.value = slide;
    form.badge_text = slide.badge_text;
    form.title = slide.title;
    form.subtitle = slide.subtitle || '';
    form.cta_label = slide.cta_label;
    form.target_url = slide.target_url;
    form.theme_color = slide.theme_color;
    form.sort_order = slide.sort_order;
    form.is_active = !!slide.is_active;
    form.fallback_image_url = slide.fallback_image_url || '';
    form.image = null;
    form.remove_image = false;
    previewImg.value = slide.image_url;
    modalOpen.value = true;
}

function onPickProgram(e) {
    const id = Number(e.target.value);
    const prog = props.programs?.find((p) => p.id === id);
    if (!prog) return;
    form.badge_text = '🚨 Program Prioritas';
    form.title = prog.title;
    form.subtitle = (prog.description || '').slice(0, 180);
    form.cta_label = 'Donasi Sekarang';
    form.target_url = prog.url;
    form.fallback_image_url = prog.image_url || '';
    if (!form.image) previewImg.value = prog.image_url;
}

function onPickInfo(e) {
    const id = Number(e.target.value);
    const info = props.infos?.find((i) => i.id === id);
    if (!info) return;
    form.badge_text = `📢 ${info.category || 'Info Terkini'}`;
    form.title = info.title;
    form.subtitle = (info.excerpt || '').slice(0, 180);
    form.cta_label = 'Baca Selengkapnya';
    form.target_url = info.url;
    form.fallback_image_url = info.image_url || '';
    if (!form.image) previewImg.value = info.image_url;
}

function onImageChange(e) {
    const file = e.target.files?.[0];
    form.image = file || null;
    if (file) {
        form.remove_image = false;
        previewImg.value = URL.createObjectURL(file);
    }
}

function submitSlide() {
    if (editingSlide.value) {
        form.post(route('admin.hero-slides.update', editingSlide.value.id), {
            forceFormData: true,
            onSuccess: () => {
                modalOpen.value = false;
            },
        });
    } else {
        form.post(route('admin.hero-slides.store'), {
            forceFormData: true,
            onSuccess: () => {
                modalOpen.value = false;
            },
        });
    }
}

function deleteSlide(slide) {
    if (confirm(`Hapus banner slider "${slide.title}"?`)) {
        router.delete(route('admin.hero-slides.destroy', slide.id));
    }
}

function slideThemeBadge(theme) {
    if (theme === 'urgent') return { label: 'Urgent / Darurat', cls: 'bg-rose-100 text-rose-700' };
    if (theme === 'emerald') return { label: 'Hijau ZISWAF', cls: 'bg-emerald-100 text-emerald-700' };
    if (theme === 'amber') return { label: 'Emas Promo', cls: 'bg-amber-100 text-amber-800' };
    return { label: 'Biru Al Azhar', cls: 'bg-blue-100 text-blue-700' };
}

function slideBgGradient(theme) {
    if (theme === 'urgent') return 'from-rose-700 via-red-600 to-orange-500';
    if (theme === 'emerald') return 'from-emerald-700 via-teal-600 to-cyan-500';
    if (theme === 'amber') return 'from-amber-600 via-orange-600 to-amber-500';
    return 'from-blue-600 via-blue-700 to-sky-500';
}
</script>

<template>
    <Head title="Kelola Banner & Slider Beranda" />

    <AdminLayout>
        <div class="space-y-6">
            <div class="flex flex-col sm:flex-row sm:items-center justify-between gap-4">
                <div>
                    <h1 class="text-xl sm:text-2xl font-extrabold text-slate-900 dark:text-white">
                        Banner &amp; Slider Highlight Beranda
                    </h1>
                    <p class="text-xs sm:text-sm text-slate-500 dark:text-slate-400">
                        Atur slider highlight program urgen, promo sedekah, atau info penting. Saat kosong, beranda otomatis menampilkan slide dari Program Unggulan aktif.
                    </p>
                </div>
                <button
                    type="button"
                    @click="openCreate"
                    class="inline-flex items-center gap-1.5 px-4 py-2.5 rounded-xl bg-blue-600 hover:bg-blue-700 text-white text-xs sm:text-sm font-bold shadow-xs self-start cursor-pointer"
                >
                    <Plus class="w-4 h-4" />
                    Tambah Banner Slider
                </button>
            </div>

            <!-- Empty state notice -->
            <div
                v-if="!slides || slides.length === 0"
                class="bg-white dark:bg-slate-900 rounded-3xl border border-dashed border-slate-300 dark:border-slate-700 p-8 text-center space-y-2.5"
            >
                <Images class="w-10 h-10 text-blue-600 mx-auto opacity-80" />
                <p class="font-extrabold text-sm text-slate-800 dark:text-slate-100">
                    Belum ada Banner Kustom — Mode Otomatis Program Unggulan Aktif
                </p>
                <p class="text-xs text-slate-500 dark:text-slate-400 max-w-lg mx-auto">
                    Saat ini slider di beranda otomatis memutar Program Unggulan yang aktif. Tambahkan banner di sini kapan saja untuk menyorot program darurat bencana, promo kebaikan, atau halaman info tertentu.
                </p>
            </div>

            <!-- Slides List -->
            <div v-else class="grid grid-cols-1 md:grid-cols-2 gap-5">
                <article
                    v-for="s in slides"
                    :key="s.id"
                    class="bg-white dark:bg-slate-900 rounded-3xl border border-slate-200 dark:border-slate-800 overflow-hidden shadow-xs flex flex-col justify-between"
                >
                    <!-- Live Preview Card -->
                    <div class="relative min-h-[175px] flex items-center text-white p-5 bg-gradient-to-br" :class="slideBgGradient(s.theme_color)">
                        <img
                            :src="s.image_url || '/images/hero-santri.jpg'"
                            :alt="s.title"
                            class="absolute right-0 bottom-0 h-full w-3/5 object-cover opacity-45 [mask-image:linear-gradient(to_left,black_55%,transparent_100%)]"
                        />
                        <div class="relative z-10 max-w-[75%] space-y-2">
                            <span class="inline-flex items-center gap-1 px-2.5 py-0.5 rounded-full text-[10px] font-bold bg-white/25 backdrop-blur">
                                <Flame v-if="s.theme_color === 'urgent'" class="w-3 h-3" />
                                <Sparkles v-else class="w-3 h-3" />
                                {{ s.badge_text }}
                            </span>
                            <h3 class="font-extrabold text-base leading-snug line-clamp-2">{{ s.title }}</h3>
                            <p class="text-xs text-white/85 line-clamp-2">{{ s.subtitle }}</p>
                            <span class="inline-flex items-center gap-1 px-3 py-1 rounded-lg bg-amber-400 text-slate-900 font-extrabold text-[11px]">
                                {{ s.cta_label }}
                            </span>
                        </div>
                    </div>

                    <!-- Meta & Actions -->
                    <div class="p-4 flex flex-wrap items-center justify-between gap-3 bg-slate-50 dark:bg-slate-800/50 border-t border-slate-200 dark:border-slate-800 text-xs">
                        <div class="space-y-1">
                            <div class="flex items-center gap-2">
                                <span :class="['px-2 py-0.5 rounded-full text-[10px] font-bold', slideThemeBadge(s.theme_color).cls]">
                                    {{ slideThemeBadge(s.theme_color).label }}
                                </span>
                                <span :class="['px-2 py-0.5 rounded-full text-[10px] font-bold', s.is_active ? 'bg-emerald-100 text-emerald-700' : 'bg-slate-200 text-slate-600']">
                                    {{ s.is_active ? 'AKTIF' : 'NONAKTIF' }}
                                </span>
                                <span class="text-[11px] font-semibold text-slate-500">Urutan #{{ s.sort_order }}</span>
                            </div>
                            <p class="text-[11px] font-mono text-slate-500 dark:text-slate-400 flex items-center gap-1 truncate max-w-[240px]">
                                <ArrowUpRight class="w-3 h-3 shrink-0" />
                                {{ s.target_url }}
                            </p>
                        </div>

                        <div class="flex items-center gap-1.5">
                            <button
                                type="button"
                                @click="openEdit(s)"
                                class="inline-flex items-center gap-1 px-3 py-1.5 rounded-xl bg-white dark:bg-slate-800 border border-slate-300 dark:border-slate-700 text-slate-700 dark:text-slate-200 font-bold hover:border-blue-400 cursor-pointer"
                            >
                                <Pencil class="w-3.5 h-3.5" />
                                Edit
                            </button>
                            <button
                                type="button"
                                @click="deleteSlide(s)"
                                class="p-2 rounded-xl text-rose-600 hover:bg-rose-100 dark:hover:bg-rose-950/40 cursor-pointer"
                            >
                                <Trash2 class="w-4 h-4" />
                            </button>
                        </div>
                    </div>
                </article>
            </div>
        </div>

        <!-- CREATE / EDIT MODAL -->
        <div v-if="modalOpen" class="fixed inset-0 z-50 bg-slate-950/75 backdrop-blur-xs flex items-center justify-center p-4" @click.self="modalOpen = false">
            <div class="bg-white dark:bg-slate-900 rounded-3xl max-w-xl w-full max-h-[92vh] overflow-hidden flex flex-col border border-slate-200 dark:border-slate-800 shadow-2xl">
                <div class="flex items-center justify-between px-6 py-4 border-b border-slate-200 dark:border-slate-800 bg-slate-50/70 dark:bg-slate-800/40">
                    <div>
                        <span class="text-[10px] font-extrabold uppercase tracking-wider text-blue-600 dark:text-sky-400">
                            Banner Slider Beranda
                        </span>
                        <h3 class="font-extrabold text-base text-slate-900 dark:text-white">
                            {{ editingSlide ? 'Edit Banner Slider' : 'Tambah Banner Highlight Baru' }}
                        </h3>
                    </div>
                    <button type="button" @click="modalOpen = false" class="p-2 rounded-xl text-slate-400 hover:bg-slate-200 cursor-pointer">
                        <X class="w-5 h-5" />
                    </button>
                </div>

                <form @submit.prevent="submitSlide" class="flex flex-col flex-1 min-h-0">
                    <div class="p-6 overflow-y-auto space-y-4 text-xs flex-1">
                        <!-- Validation Error Banner -->
                        <div
                            v-if="Object.keys(form.errors).length > 0"
                            class="p-3.5 rounded-2xl bg-rose-50 dark:bg-rose-950/40 border border-rose-200 dark:border-rose-800 text-rose-700 dark:text-rose-300 space-y-1"
                        >
                            <p class="font-extrabold">Gagal menyimpan banner. Periksa kembali isian berikut:</p>
                            <ul class="list-disc list-inside space-y-0.5 text-[11px]">
                                <li v-for="(msg, field) in form.errors" :key="field">{{ msg }}</li>
                            </ul>
                        </div>

                        <!-- Quick Pick from Program or Info -->
                        <div class="p-3.5 rounded-2xl bg-sky-50/80 dark:bg-sky-950/30 border border-sky-200 dark:border-sky-800/40 space-y-2.5">
                            <p class="font-bold text-blue-900 dark:text-sky-200">Isi Cepat dari Program atau Info (Opsional)</p>
                            <div class="grid grid-cols-1 sm:grid-cols-2 gap-2.5">
                                <select
                                    @change="onPickProgram"
                                    class="w-full px-3 py-2 rounded-xl border border-slate-300 dark:border-slate-700 bg-white dark:bg-slate-900 text-slate-800 dark:text-slate-100 text-xs font-semibold"
                                >
                                    <option value="">-- Ambil dari Program --</option>
                                    <option v-for="p in programs" :key="p.id" :value="p.id">{{ p.title }}</option>
                                </select>
                                <select
                                    @change="onPickInfo"
                                    class="w-full px-3 py-2 rounded-xl border border-slate-300 dark:border-slate-700 bg-white dark:bg-slate-900 text-slate-800 dark:text-slate-100 text-xs font-semibold"
                                >
                                    <option value="">-- Ambil dari Info / Promo --</option>
                                    <option v-for="i in infos" :key="i.id" :value="i.id">{{ i.title }}</option>
                                </select>
                            </div>
                        </div>

                        <div class="grid grid-cols-1 sm:grid-cols-2 gap-3.5">
                            <div>
                                <label class="font-bold text-slate-700 dark:text-slate-200 block mb-1.5">Teks Badge <span class="text-rose-500">*</span></label>
                                <input v-model="form.badge_text" type="text" required placeholder="🚨 Darurat Bencana / Program Unggulan" class="w-full px-3.5 py-2.5 rounded-xl border border-slate-300 dark:border-slate-700 bg-slate-50 dark:bg-slate-800 text-slate-900 dark:text-white text-xs sm:text-sm focus:bg-white focus:border-blue-500 focus:outline-none" />
                            </div>
                            <div>
                                <label class="font-bold text-slate-700 dark:text-slate-200 block mb-1.5">Warna Tema Banner</label>
                                <select v-model="form.theme_color" class="w-full px-3.5 py-2.5 rounded-xl border border-slate-300 dark:border-slate-700 bg-slate-50 dark:bg-slate-800 text-slate-900 dark:text-white text-xs sm:text-sm font-semibold focus:bg-white focus:border-blue-500 focus:outline-none">
                                    <option value="blue">Biru Al Azhar (Standar)</option>
                                    <option value="urgent">Merah / Oranye (Urgen / Darurat)</option>
                                    <option value="emerald">Hijau ZISWAF (Edukasi / Wakaf)</option>
                                    <option value="amber">Emas (Promo / Spesial)</option>
                                </select>
                            </div>
                        </div>

                        <div>
                            <label class="font-bold text-slate-700 dark:text-slate-200 block mb-1.5">Judul Utama Banner <span class="text-rose-500">*</span></label>
                            <input v-model="form.title" type="text" required placeholder="Contoh: Tanggap Darurat Banjir Cilacap Timur" class="w-full px-3.5 py-2.5 rounded-xl border border-slate-300 dark:border-slate-700 bg-slate-50 dark:bg-slate-800 text-slate-900 dark:text-white text-xs sm:text-sm focus:bg-white focus:border-blue-500 focus:outline-none" />
                        </div>

                        <div>
                            <label class="font-bold text-slate-700 dark:text-slate-200 block mb-1.5">Subjudul / Deskripsi Singkat</label>
                            <textarea v-model="form.subtitle" rows="2" placeholder="Ajakan singkat yang tampil di banner..." class="w-full px-3.5 py-2.5 rounded-xl border border-slate-300 dark:border-slate-700 bg-slate-50 dark:bg-slate-800 text-slate-900 dark:text-white text-xs sm:text-sm focus:bg-white focus:border-blue-500 focus:outline-none"></textarea>
                        </div>

                        <div class="grid grid-cols-1 sm:grid-cols-2 gap-3.5">
                            <div>
                                <label class="font-bold text-slate-700 dark:text-slate-200 block mb-1.5">Teks Tombol (CTA) <span class="text-rose-500">*</span></label>
                                <input v-model="form.cta_label" type="text" required placeholder="Donasi Sekarang" class="w-full px-3.5 py-2.5 rounded-xl border border-slate-300 dark:border-slate-700 bg-slate-50 dark:bg-slate-800 text-slate-900 dark:text-white text-xs sm:text-sm focus:bg-white focus:border-blue-500 focus:outline-none" />
                            </div>
                            <div>
                                <label class="font-bold text-slate-700 dark:text-slate-200 block mb-1.5">Urutan Slide</label>
                                <input v-model.number="form.sort_order" type="number" min="0" class="w-full px-3.5 py-2.5 rounded-xl border border-slate-300 dark:border-slate-700 bg-slate-50 dark:bg-slate-800 text-slate-900 dark:text-white text-xs sm:text-sm focus:bg-white focus:border-blue-500 focus:outline-none" />
                            </div>
                        </div>

                        <div>
                            <label class="font-bold text-slate-700 dark:text-slate-200 block mb-1.5">URL Tujuan Saat Banner Diklik <span class="text-rose-500">*</span></label>
                            <input v-model="form.target_url" type="text" required placeholder="/program/slug-program atau /info/slug-info" class="w-full px-3.5 py-2.5 rounded-xl border border-slate-300 dark:border-slate-700 bg-slate-50 dark:bg-slate-800 text-slate-900 dark:text-white text-xs font-mono focus:bg-white focus:border-blue-500 focus:outline-none" />
                            <p v-if="form.errors.target_url" class="mt-1 text-[11px] text-rose-600">{{ form.errors.target_url }}</p>
                        </div>

                        <div class="p-3.5 rounded-2xl border-2 border-dashed border-slate-300 dark:border-slate-700 bg-slate-50/70 dark:bg-slate-800/40 space-y-2">
                            <label class="font-bold text-slate-700 dark:text-slate-200 block">Gambar Ilustrasi / Foto Banner (Opsional, maks 8 MB)</label>
                            <img v-if="previewImg" :src="previewImg" alt="Preview" class="h-24 rounded-xl object-cover border border-slate-200" />
                            <input type="file" accept="image/*" @change="onImageChange" class="w-full text-xs text-slate-600 file:mr-3 file:py-1.5 file:px-3 file:rounded-lg file:border-0 file:text-xs file:font-bold file:bg-blue-600 file:text-white hover:file:bg-blue-700 cursor-pointer" />
                            <p v-if="form.errors.image" class="text-[11px] font-bold text-rose-600">{{ form.errors.image }}</p>
                        </div>

                        <label class="flex items-center gap-2.5 p-3 rounded-xl bg-blue-50/70 dark:bg-blue-950/30 border border-blue-200/80 dark:border-blue-800/40 font-bold text-slate-700 dark:text-slate-200 cursor-pointer">
                            <input v-model="form.is_active" type="checkbox" class="rounded border-slate-300 text-blue-600" />
                            <span>Aktifkan banner ini di slider beranda</span>
                        </label>
                    </div>

                    <div class="flex justify-end gap-2.5 px-6 py-4 border-t border-slate-200 dark:border-slate-800 bg-slate-50/70 dark:bg-slate-800/40 shrink-0 text-xs">
                        <button type="button" @click="modalOpen = false" class="px-4 py-2.5 rounded-xl border border-slate-300 dark:border-slate-700 bg-white dark:bg-slate-800 text-slate-700 dark:text-slate-200 font-bold cursor-pointer">
                            Batal
                        </button>
                        <button type="submit" :disabled="form.processing" class="px-5 py-2.5 rounded-xl bg-blue-600 hover:bg-blue-700 text-white font-bold shadow-sm cursor-pointer disabled:opacity-60">
                            {{ form.processing ? 'Menyimpan...' : 'Simpan Banner' }}
                        </button>
                    </div>
                </form>
            </div>
        </div>
    </AdminLayout>
</template>
