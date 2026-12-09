<script setup>
import { ref } from 'vue';
import { Head, useForm, router } from '@inertiajs/vue3';
import AdminLayout from '@/Layouts/AdminLayout.vue';
import {
    BookOpen,
    FileText,
    Video,
    Plus,
    Pencil,
    Trash2,
    Bell,
    Sun,
    Moon,
    X,
    Upload,
    Download,
    ExternalLink,
} from 'lucide-vue-next';

const props = defineProps({
    contents: Array,
    hadiths: Array,
    subscriberStats: Object,
});

const activeTab = ref('pustaka'); // pustaka | hadits

// ==================== PUSTAKA MODAL (E-BOOK / VIDEO) ====================
const showContentModal = ref(false);
const editingContent = ref(null);

const contentForm = useForm({
    type: 'ebook',
    title: '',
    speaker_or_author: '',
    category: 'Fiqih Zakat',
    description: '',
    cover: null,
    file: null,
    video_url: '',
    is_published: true,
});

function openCreateContent(defaultType = 'ebook') {
    editingContent.value = null;
    contentForm.reset();
    contentForm.type = defaultType;
    contentForm.category = defaultType === 'ebook' ? 'Panduan Zakat' : 'Tausyiah Singkat';
    contentForm.is_published = true;
    showContentModal.value = true;
}

function openEditContent(item) {
    editingContent.value = item;
    contentForm.type = item.type;
    contentForm.title = item.title;
    contentForm.speaker_or_author = item.speaker_or_author || '';
    contentForm.category = item.category;
    contentForm.description = item.description || '';
    contentForm.video_url = item.video_url || '';
    contentForm.is_published = !!item.is_published;
    contentForm.cover = null;
    contentForm.file = null;
    showContentModal.value = true;
}

function submitContent() {
    if (editingContent.value) {
        contentForm.post(route('admin.islamic-contents.update', editingContent.value.id), {
            forceFormData: true,
            onSuccess: () => {
                showContentModal.value = false;
            },
        });
    } else {
        contentForm.post(route('admin.islamic-contents.store'), {
            forceFormData: true,
            onSuccess: () => {
                showContentModal.value = false;
            },
        });
    }
}

function deleteContent(item) {
    if (confirm(`Hapus konten "${item.title}"?`)) {
        router.delete(route('admin.islamic-contents.destroy', item.id));
    }
}

function pushContent(item) {
    router.post(route('admin.islamic-contents.broadcast-push', item.id));
}

// ==================== HADITS HAFALAN MODAL ====================
const showHadithModal = ref(false);
const editingHadith = ref(null);

const hadithForm = useForm({
    title: '',
    narrator: 'HR. Bukhari',
    arabic_text: '',
    latin_text: '',
    translation: '',
    category: 'Sedekah & Kebaikan',
    is_memorization_target: true,
});

function openCreateHadith() {
    editingHadith.value = null;
    hadithForm.reset();
    hadithForm.narrator = 'HR. Bukhari';
    hadithForm.category = 'Sedekah & Kebaikan';
    hadithForm.is_memorization_target = true;
    showHadithModal.value = true;
}

function openEditHadith(h) {
    editingHadith.value = h;
    hadithForm.title = h.title;
    hadithForm.narrator = h.narrator;
    hadithForm.arabic_text = h.arabic_text;
    hadithForm.latin_text = h.latin_text || '';
    hadithForm.translation = h.translation;
    hadithForm.category = h.category;
    hadithForm.is_memorization_target = !!h.is_memorization_target;
    showHadithModal.value = true;
}

function submitHadith() {
    if (editingHadith.value) {
        hadithForm.put(route('admin.hadiths.update', editingHadith.value.id), {
            onSuccess: () => {
                showHadithModal.value = false;
            },
        });
    } else {
        hadithForm.post(route('admin.hadiths.store'), {
            onSuccess: () => {
                showHadithModal.value = false;
            },
        });
    }
}

function deleteHadith(h) {
    if (confirm(`Hapus hadits "${h.title}"?`)) {
        router.delete(route('admin.hadiths.destroy', h.id));
    }
}

function triggerDzikir(period) {
    router.post(route('admin.dzikir-reminder.trigger'), { period });
}
</script>

<template>
    <Head title="Kelola Pustaka Islami & Hafalan" />

    <AdminLayout>
        <div class="space-y-6">
            <!-- Header & Test Reminder Triggers -->
            <div class="flex flex-col lg:flex-row lg:items-center justify-between gap-4">
                <div>
                    <h1 class="text-xl sm:text-2xl font-extrabold text-slate-900 dark:text-white">
                        Pustaka Islami &amp; Pengingat Ibadah
                    </h1>
                    <p class="text-xs sm:text-sm text-slate-500 dark:text-slate-400">
                        Kelola E-Book PDF, Video Tausyiah, Hadits Hafalan, serta pantau pengingat otomatis Dzikir Pagi (05:30 WIB) &amp; Petang (16:00 WIB).
                    </p>
                </div>

                <div class="flex items-center gap-2 flex-wrap">
                    <button
                        type="button"
                        @click="triggerDzikir('pagi')"
                        class="inline-flex items-center gap-1.5 px-3 py-2 rounded-xl bg-amber-100 dark:bg-amber-900/40 text-amber-800 dark:text-amber-200 text-xs font-bold hover:bg-amber-200 transition"
                    >
                        <Sun class="w-3.5 h-3.5" />
                        Tes Push Dzikir Pagi
                    </button>
                    <button
                        type="button"
                        @click="triggerDzikir('petang')"
                        class="inline-flex items-center gap-1.5 px-3 py-2 rounded-xl bg-indigo-100 dark:bg-indigo-900/40 text-indigo-800 dark:text-indigo-200 text-xs font-bold hover:bg-indigo-200 transition"
                    >
                        <Moon class="w-3.5 h-3.5" />
                        Tes Push Dzikir Petang
                    </button>
                </div>
            </div>

            <!-- Stats Cards -->
            <div class="grid grid-cols-2 lg:grid-cols-4 gap-4">
                <div class="bg-white dark:bg-slate-900 p-4 rounded-2xl border border-slate-200 dark:border-slate-800">
                    <p class="text-xs font-semibold text-slate-500 dark:text-slate-400">Total E-Book &amp; Video</p>
                    <p class="mt-1 text-2xl font-extrabold text-slate-900 dark:text-white">{{ contents?.length || 0 }}</p>
                </div>
                <div class="bg-white dark:bg-slate-900 p-4 rounded-2xl border border-slate-200 dark:border-slate-800">
                    <p class="text-xs font-semibold text-slate-500 dark:text-slate-400">Hadits Hafalan</p>
                    <p class="mt-1 text-2xl font-extrabold text-blue-600 dark:text-sky-400">{{ hadiths?.length || 0 }}</p>
                </div>
                <div class="bg-white dark:bg-slate-900 p-4 rounded-2xl border border-slate-200 dark:border-slate-800">
                    <p class="text-xs font-semibold text-slate-500 dark:text-slate-400">Pelanggan Dzikir &amp; Hadits</p>
                    <p class="mt-1 text-2xl font-extrabold text-emerald-600">{{ subscriberStats?.dzikir_count || 0 }}</p>
                </div>
                <div class="bg-white dark:bg-slate-900 p-4 rounded-2xl border border-slate-200 dark:border-slate-800">
                    <p class="text-xs font-semibold text-slate-500 dark:text-slate-400">Pelanggan Pengingat Sholat</p>
                    <p class="mt-1 text-2xl font-extrabold text-amber-500">{{ subscriberStats?.prayer_count || 0 }}</p>
                </div>
            </div>

            <!-- Tabs & Actions -->
            <div class="flex flex-col sm:flex-row sm:items-center justify-between gap-3">
                <div class="flex items-center gap-2">
                    <button
                        type="button"
                        @click="activeTab = 'pustaka'"
                        :class="[
                            'px-4 py-2 rounded-xl text-xs font-bold border transition',
                            activeTab === 'pustaka'
                                ? 'bg-blue-600 text-white border-blue-600'
                                : 'bg-white dark:bg-slate-900 text-slate-600 dark:text-slate-300 border-slate-200 dark:border-slate-800',
                        ]"
                    >
                        E-Book PDF &amp; Video Tausyiah
                    </button>
                    <button
                        type="button"
                        @click="activeTab = 'hadits'"
                        :class="[
                            'px-4 py-2 rounded-xl text-xs font-bold border transition',
                            activeTab === 'hadits'
                                ? 'bg-blue-600 text-white border-blue-600'
                                : 'bg-white dark:bg-slate-900 text-slate-600 dark:text-slate-300 border-slate-200 dark:border-slate-800',
                        ]"
                    >
                        Bank Hadits Harian &amp; Hafalan
                    </button>
                </div>

                <div v-if="activeTab === 'pustaka'" class="flex items-center gap-2">
                    <button
                        type="button"
                        @click="openCreateContent('ebook')"
                        class="inline-flex items-center gap-1.5 px-3.5 py-2 rounded-xl bg-blue-600 hover:bg-blue-700 text-white text-xs font-bold"
                    >
                        <Plus class="w-4 h-4" />
                        Tambah E-Book PDF
                    </button>
                    <button
                        type="button"
                        @click="openCreateContent('video')"
                        class="inline-flex items-center gap-1.5 px-3.5 py-2 rounded-xl bg-amber-400 hover:bg-amber-500 text-slate-950 text-xs font-bold"
                    >
                        <Plus class="w-4 h-4" />
                        Tambah Video Tausyiah
                    </button>
                </div>
                <button
                    v-else
                    type="button"
                    @click="openCreateHadith"
                    class="inline-flex items-center gap-1.5 px-3.5 py-2 rounded-xl bg-blue-600 hover:bg-blue-700 text-white text-xs font-bold self-start"
                >
                    <Plus class="w-4 h-4" />
                    Tambah Hadits Pilihan
                </button>
            </div>

            <!-- TAB 1: E-BOOK & VIDEO LIST -->
            <div v-if="activeTab === 'pustaka'">
                <div
                    v-if="!contents || contents.length === 0"
                    class="bg-white dark:bg-slate-900 rounded-2xl border border-dashed border-slate-300 dark:border-slate-700 p-8 text-center space-y-2"
                >
                    <BookOpen class="w-8 h-8 text-blue-600 mx-auto opacity-80" />
                    <p class="font-bold text-sm text-slate-800 dark:text-slate-100">
                        Belum ada E-Book PDF atau Video Tausyiah yang diunggah
                    </p>
                    <p class="text-xs text-slate-500 dark:text-slate-400">
                        Klik "+ Tambah E-Book PDF" atau "+ Tambah Video Tausyiah" di atas untuk mulai mengisi Pustaka Islami bagi donatur.
                    </p>
                </div>

                <div v-else class="grid grid-cols-1 md:grid-cols-2 lg:grid-cols-3 gap-4">
                <div
                    v-for="item in contents"
                    :key="item.id"
                    class="bg-white dark:bg-slate-900 rounded-2xl border border-slate-200 dark:border-slate-800 overflow-hidden flex flex-col justify-between"
                >
                    <div class="p-4 space-y-3">
                        <div class="flex items-start justify-between gap-2">
                            <span
                                :class="[
                                    'inline-flex items-center gap-1 px-2.5 py-0.5 rounded-full text-[10px] font-bold',
                                    item.type === 'ebook'
                                        ? 'bg-blue-100 text-blue-700 dark:bg-blue-900/50 dark:text-sky-300'
                                        : 'bg-amber-100 text-amber-800 dark:bg-amber-900/50 dark:text-amber-300',
                                ]"
                            >
                                <FileText v-if="item.type === 'ebook'" class="w-3 h-3" />
                                <Video v-else class="w-3 h-3" />
                                {{ item.type === 'ebook' ? 'E-BOOK PDF' : 'VIDEO TAUSYIAH' }}
                            </span>
                            <span
                                :class="[
                                    'px-2 py-0.5 rounded-full text-[10px] font-bold',
                                    item.is_published ? 'bg-emerald-100 text-emerald-700' : 'bg-slate-100 text-slate-600',
                                ]"
                            >
                                {{ item.is_published ? 'TERBIT' : 'DRAFT' }}
                            </span>
                        </div>

                        <h3 class="font-extrabold text-sm text-slate-900 dark:text-white">{{ item.title }}</h3>
                        <p class="text-xs text-slate-500 dark:text-slate-400">
                            {{ item.category }}
                            <span v-if="item.speaker_or_author"> • {{ item.speaker_or_author }}</span>
                        </p>
                        <p class="text-xs text-slate-500 dark:text-slate-400 line-clamp-2">{{ item.description }}</p>
                    </div>

                    <div class="p-3 bg-slate-50 dark:bg-slate-800/60 border-t border-slate-100 dark:border-slate-800 flex items-center justify-between gap-2">
                        <button
                            type="button"
                            @click="pushContent(item)"
                            class="inline-flex items-center gap-1 px-3 py-1.5 rounded-xl bg-blue-600 hover:bg-blue-700 text-white text-[11px] font-bold"
                        >
                            <Bell class="w-3.5 h-3.5" />
                            Push Notif
                        </button>
                        <div class="flex items-center gap-1">
                            <button
                                type="button"
                                @click="openEditContent(item)"
                                class="p-2 rounded-lg text-slate-600 dark:text-slate-300 hover:bg-slate-200 dark:hover:bg-slate-700"
                            >
                                <Pencil class="w-3.5 h-3.5" />
                            </button>
                            <button
                                type="button"
                                @click="deleteContent(item)"
                                class="p-2 rounded-lg text-rose-600 hover:bg-rose-100 dark:hover:bg-rose-950/40"
                            >
                                <Trash2 class="w-3.5 h-3.5" />
                            </button>
                        </div>
                    </div>
                </div>
                </div>
            </div>

            <!-- TAB 2: HADITS LIST -->
            <div v-else class="grid grid-cols-1 md:grid-cols-2 gap-4">
                <div
                    v-for="h in hadiths"
                    :key="h.id"
                    class="bg-white dark:bg-slate-900 rounded-2xl border border-slate-200 dark:border-slate-800 p-4 space-y-2.5"
                >
                    <div class="flex items-start justify-between gap-2">
                        <div>
                            <span class="px-2 py-0.5 rounded-full text-[10px] font-bold bg-blue-50 dark:bg-blue-900/40 text-blue-700 dark:text-sky-300">
                                {{ h.category }}
                            </span>
                            <h3 class="mt-1 font-extrabold text-sm text-slate-900 dark:text-white">{{ h.title }}</h3>
                        </div>
                        <div class="flex items-center gap-1">
                            <button type="button" @click="openEditHadith(h)" class="p-1.5 rounded-lg text-slate-500 hover:bg-slate-100 dark:hover:bg-slate-800">
                                <Pencil class="w-3.5 h-3.5" />
                            </button>
                            <button type="button" @click="deleteHadith(h)" class="p-1.5 rounded-lg text-rose-600 hover:bg-rose-50 dark:hover:bg-rose-950/30">
                                <Trash2 class="w-3.5 h-3.5" />
                            </button>
                        </div>
                    </div>
                    <p dir="rtl" lang="ar" class="font-quran text-right text-xl leading-[2.2] text-slate-900 dark:text-white">{{ h.arabic_text }}</p>
                    <p class="text-xs text-slate-600 dark:text-slate-300">"{{ h.translation }}" ({{ h.narrator }})</p>
                </div>
            </div>
        </div>

        <!-- CONTENT MODAL -->
        <div v-if="showContentModal" class="fixed inset-0 z-50 bg-slate-950/75 backdrop-blur-xs flex items-center justify-center p-4" @click.self="showContentModal = false">
            <div class="bg-white dark:bg-slate-900 rounded-3xl max-w-lg w-full max-h-[92vh] overflow-hidden flex flex-col border border-slate-200 dark:border-slate-800 shadow-2xl">
                <div class="flex items-center justify-between px-6 py-4 border-b border-slate-200 dark:border-slate-800 bg-slate-50/70 dark:bg-slate-800/40">
                    <div>
                        <span class="text-[10px] font-extrabold uppercase tracking-wider text-blue-600 dark:text-sky-400">
                            Pustaka Islami
                        </span>
                        <h3 class="font-extrabold text-base text-slate-900 dark:text-white">
                            {{ editingContent ? 'Edit Konten Pustaka' : 'Tambah Konten Pustaka Islami' }}
                        </h3>
                    </div>
                    <button type="button" @click="showContentModal = false" class="p-2 rounded-xl text-slate-400 hover:text-slate-700 dark:hover:text-white hover:bg-slate-200/70 dark:hover:bg-slate-800 transition cursor-pointer">
                        <X class="w-5 h-5" />
                    </button>
                </div>

                <form @submit.prevent="submitContent" class="flex flex-col flex-1 min-h-0">
                    <div class="p-6 overflow-y-auto space-y-4 text-xs flex-1">
                    <div class="grid grid-cols-1 sm:grid-cols-2 gap-3.5">
                        <div>
                            <label class="font-bold text-slate-700 dark:text-slate-200 block mb-1.5">Jenis Konten</label>
                            <select
                                v-model="contentForm.type"
                                class="w-full px-3.5 py-2.5 rounded-xl border border-slate-300 dark:border-slate-700 bg-slate-50 dark:bg-slate-800 text-slate-900 dark:text-white text-xs sm:text-sm font-semibold focus:bg-white dark:focus:bg-slate-900 focus:border-blue-500 focus:ring-2 focus:ring-blue-500/20 focus:outline-none transition"
                            >
                                <option value="ebook">E-Book PDF</option>
                                <option value="video">Video Tausyiah (YouTube)</option>
                            </select>
                        </div>
                        <div>
                            <label class="font-bold text-slate-700 dark:text-slate-200 block mb-1.5">Kategori</label>
                            <input
                                v-model="contentForm.category"
                                type="text"
                                required
                                placeholder="Contoh: Panduan Zakat / Kajian"
                                class="w-full px-3.5 py-2.5 rounded-xl border border-slate-300 dark:border-slate-700 bg-slate-50 dark:bg-slate-800 text-slate-900 dark:text-white text-xs sm:text-sm placeholder-slate-400 focus:bg-white dark:focus:bg-slate-900 focus:border-blue-500 focus:ring-2 focus:ring-blue-500/20 focus:outline-none transition"
                            />
                            <p v-if="contentForm.errors.category" class="mt-1 text-[11px] text-rose-600">{{ contentForm.errors.category }}</p>
                        </div>
                    </div>

                    <div>
                        <label class="font-bold text-slate-700 dark:text-slate-200 block mb-1.5">Judul <span class="text-rose-500">*</span></label>
                        <input
                            v-model="contentForm.title"
                            type="text"
                            required
                            placeholder="Masukkan judul E-Book atau kajian tausyiah..."
                            class="w-full px-3.5 py-2.5 rounded-xl border border-slate-300 dark:border-slate-700 bg-slate-50 dark:bg-slate-800 text-slate-900 dark:text-white text-xs sm:text-sm placeholder-slate-400 focus:bg-white dark:focus:bg-slate-900 focus:border-blue-500 focus:ring-2 focus:ring-blue-500/20 focus:outline-none transition"
                        />
                        <p v-if="contentForm.errors.title" class="mt-1 text-[11px] text-rose-600">{{ contentForm.errors.title }}</p>
                    </div>

                    <div>
                        <label class="font-bold text-slate-700 dark:text-slate-200 block mb-1.5">
                            {{ contentForm.type === 'ebook' ? 'Penulis / Penyusun' : 'Ustadz / Pemateri' }}
                        </label>
                        <input
                            v-model="contentForm.speaker_or_author"
                            type="text"
                            :placeholder="contentForm.type === 'ebook' ? 'Contoh: Dewan Syariah LAZ Al Azhar' : 'Contoh: Ustadz H. Fulan, Lc.'"
                            class="w-full px-3.5 py-2.5 rounded-xl border border-slate-300 dark:border-slate-700 bg-slate-50 dark:bg-slate-800 text-slate-900 dark:text-white text-xs sm:text-sm placeholder-slate-400 focus:bg-white dark:focus:bg-slate-900 focus:border-blue-500 focus:ring-2 focus:ring-blue-500/20 focus:outline-none transition"
                        />
                    </div>

                    <div v-if="contentForm.type === 'ebook'" class="p-3.5 rounded-2xl border-2 border-dashed border-slate-300 dark:border-slate-700 bg-slate-50/70 dark:bg-slate-800/40 space-y-1.5">
                        <label class="font-bold text-slate-700 dark:text-slate-200 block">
                            File E-Book (PDF maks 20 MB) <span v-if="!editingContent" class="text-rose-500">*</span>
                        </label>
                        <input
                            type="file"
                            accept="application/pdf"
                            @change="contentForm.file = $event.target.files[0]"
                            class="w-full text-xs text-slate-600 dark:text-slate-300 file:mr-3 file:py-1.5 file:px-3 file:rounded-lg file:border-0 file:text-xs file:font-bold file:bg-blue-600 file:text-white hover:file:bg-blue-700 cursor-pointer"
                        />
                        <p v-if="contentForm.errors.file" class="text-[11px] text-rose-600">{{ contentForm.errors.file }}</p>
                    </div>

                    <div v-else>
                        <label class="font-bold text-slate-700 dark:text-slate-200 block mb-1.5">URL YouTube Video <span class="text-rose-500">*</span></label>
                        <input
                            v-model="contentForm.video_url"
                            type="url"
                            placeholder="https://www.youtube.com/watch?v=..."
                            class="w-full px-3.5 py-2.5 rounded-xl border border-slate-300 dark:border-slate-700 bg-slate-50 dark:bg-slate-800 text-slate-900 dark:text-white text-xs sm:text-sm placeholder-slate-400 focus:bg-white dark:focus:bg-slate-900 focus:border-blue-500 focus:ring-2 focus:ring-blue-500/20 focus:outline-none transition"
                        />
                        <p v-if="contentForm.errors.video_url" class="mt-1 text-[11px] text-rose-600">{{ contentForm.errors.video_url }}</p>
                    </div>

                    <div class="p-3.5 rounded-2xl border border-slate-200 dark:border-slate-700 bg-slate-50/70 dark:bg-slate-800/40 space-y-1.5">
                        <label class="font-bold text-slate-700 dark:text-slate-200 block">Cover / Thumbnail (Opsional, maks 2 MB)</label>
                        <input
                            type="file"
                            accept="image/*"
                            @change="contentForm.cover = $event.target.files[0]"
                            class="w-full text-xs text-slate-600 dark:text-slate-300 file:mr-3 file:py-1.5 file:px-3 file:rounded-lg file:border-0 file:text-xs file:font-bold file:bg-slate-200 dark:file:bg-slate-700 file:text-slate-700 dark:file:text-slate-200 hover:file:bg-slate-300 cursor-pointer"
                        />
                        <p v-if="contentForm.errors.cover" class="text-[11px] text-rose-600">{{ contentForm.errors.cover }}</p>
                    </div>

                    <div>
                        <label class="font-bold text-slate-700 dark:text-slate-200 block mb-1.5">Deskripsi Singkat</label>
                        <textarea
                            v-model="contentForm.description"
                            rows="3"
                            placeholder="Ringkasan materi E-Book atau tema kajian video..."
                            class="w-full px-3.5 py-2.5 rounded-xl border border-slate-300 dark:border-slate-700 bg-slate-50 dark:bg-slate-800 text-slate-900 dark:text-white text-xs sm:text-sm placeholder-slate-400 focus:bg-white dark:focus:bg-slate-900 focus:border-blue-500 focus:ring-2 focus:ring-blue-500/20 focus:outline-none transition"
                        ></textarea>
                    </div>

                    <label class="flex items-center gap-2.5 p-3 rounded-xl bg-blue-50/70 dark:bg-blue-950/30 border border-blue-200/80 dark:border-blue-800/40 font-bold text-slate-700 dark:text-slate-200 cursor-pointer">
                        <input v-model="contentForm.is_published" type="checkbox" class="rounded border-slate-300 text-blue-600 focus:ring-blue-500" />
                        <span>Publikasikan langsung di halaman Pojok Ibadah (`/ibadah`)</span>
                    </label>
                    </div>

                    <div class="flex justify-end gap-2.5 px-6 py-4 border-t border-slate-200 dark:border-slate-800 bg-slate-50/70 dark:bg-slate-800/40 shrink-0 text-xs">
                        <button type="button" @click="showContentModal = false" class="px-4 py-2.5 rounded-xl border border-slate-300 dark:border-slate-700 bg-white dark:bg-slate-800 text-slate-700 dark:text-slate-200 font-bold hover:bg-slate-50 cursor-pointer">
                            Batal
                        </button>
                        <button type="submit" :disabled="contentForm.processing" class="px-5 py-2.5 rounded-xl bg-blue-600 hover:bg-blue-700 text-white font-bold shadow-sm cursor-pointer disabled:opacity-60">
                            {{ contentForm.processing ? 'Menyimpan...' : 'Simpan Konten' }}
                        </button>
                    </div>
                </form>
            </div>
        </div>

        <!-- HADITH MODAL -->
        <div v-if="showHadithModal" class="fixed inset-0 z-50 bg-slate-950/75 backdrop-blur-xs flex items-center justify-center p-4" @click.self="showHadithModal = false">
            <div class="bg-white dark:bg-slate-900 rounded-3xl max-w-lg w-full max-h-[92vh] overflow-hidden flex flex-col border border-slate-200 dark:border-slate-800 shadow-2xl">
                <div class="flex items-center justify-between px-6 py-4 border-b border-slate-200 dark:border-slate-800 bg-slate-50/70 dark:bg-slate-800/40">
                    <div>
                        <span class="text-[10px] font-extrabold uppercase tracking-wider text-blue-600 dark:text-sky-400">
                            Bank Hadits Harian
                        </span>
                        <h3 class="font-extrabold text-base text-slate-900 dark:text-white">
                            {{ editingHadith ? 'Edit Hadits Hafalan' : 'Tambah Hadits Hafalan' }}
                        </h3>
                    </div>
                    <button type="button" @click="showHadithModal = false" class="p-2 rounded-xl text-slate-400 hover:text-slate-700 dark:hover:text-white hover:bg-slate-200/70 dark:hover:bg-slate-800 transition cursor-pointer">
                        <X class="w-5 h-5" />
                    </button>
                </div>

                <form @submit.prevent="submitHadith" class="flex flex-col flex-1 min-h-0">
                    <div class="p-6 overflow-y-auto space-y-4 text-xs flex-1">
                    <div class="grid grid-cols-1 sm:grid-cols-2 gap-3.5">
                        <div>
                            <label class="font-bold text-slate-700 dark:text-slate-200 block mb-1.5">Judul Hadits <span class="text-rose-500">*</span></label>
                            <input
                                v-model="hadithForm.title"
                                type="text"
                                required
                                placeholder="Contoh: Keutamaan Sedekah"
                                class="w-full px-3.5 py-2.5 rounded-xl border border-slate-300 dark:border-slate-700 bg-slate-50 dark:bg-slate-800 text-slate-900 dark:text-white text-xs sm:text-sm focus:bg-white dark:focus:bg-slate-900 focus:border-blue-500 focus:ring-2 focus:ring-blue-500/20 focus:outline-none transition"
                            />
                        </div>
                        <div>
                            <label class="font-bold text-slate-700 dark:text-slate-200 block mb-1.5">Perawi <span class="text-rose-500">*</span></label>
                            <input
                                v-model="hadithForm.narrator"
                                type="text"
                                required
                                placeholder="HR. Bukhari & Muslim"
                                class="w-full px-3.5 py-2.5 rounded-xl border border-slate-300 dark:border-slate-700 bg-slate-50 dark:bg-slate-800 text-slate-900 dark:text-white text-xs sm:text-sm focus:bg-white dark:focus:bg-slate-900 focus:border-blue-500 focus:ring-2 focus:ring-blue-500/20 focus:outline-none transition"
                            />
                        </div>
                    </div>

                    <div>
                        <label class="font-bold text-slate-700 dark:text-slate-200 block mb-1.5">Kategori <span class="text-rose-500">*</span></label>
                        <input
                            v-model="hadithForm.category"
                            type="text"
                            required
                            placeholder="Sedekah & Kebaikan"
                            class="w-full px-3.5 py-2.5 rounded-xl border border-slate-300 dark:border-slate-700 bg-slate-50 dark:bg-slate-800 text-slate-900 dark:text-white text-xs sm:text-sm focus:bg-white dark:focus:bg-slate-900 focus:border-blue-500 focus:ring-2 focus:ring-blue-500/20 focus:outline-none transition"
                        />
                    </div>

                    <div>
                        <label class="font-bold text-slate-700 dark:text-slate-200 block mb-1.5">Teks Arab <span class="text-rose-500">*</span></label>
                        <textarea
                            v-model="hadithForm.arabic_text"
                            dir="rtl"
                            rows="3"
                            required
                            placeholder="اَلْيَدُ الْعُلْيَا..."
                            class="font-quran w-full px-3.5 py-2.5 rounded-xl border border-slate-300 dark:border-slate-700 bg-slate-50 dark:bg-slate-800 text-slate-900 dark:text-white text-xl leading-relaxed focus:bg-white dark:focus:bg-slate-900 focus:border-blue-500 focus:ring-2 focus:ring-blue-500/20 focus:outline-none transition"
                        ></textarea>
                    </div>

                    <div>
                        <label class="font-bold text-slate-700 dark:text-slate-200 block mb-1.5">Transliterasi Latin</label>
                        <input
                            v-model="hadithForm.latin_text"
                            type="text"
                            placeholder="Al-yadul 'ulyā..."
                            class="w-full px-3.5 py-2.5 rounded-xl border border-slate-300 dark:border-slate-700 bg-slate-50 dark:bg-slate-800 text-slate-900 dark:text-white text-xs sm:text-sm focus:bg-white dark:focus:bg-slate-900 focus:border-blue-500 focus:ring-2 focus:ring-blue-500/20 focus:outline-none transition"
                        />
                    </div>

                    <div>
                        <label class="font-bold text-slate-700 dark:text-slate-200 block mb-1.5">Terjemahan Indonesia <span class="text-rose-500">*</span></label>
                        <textarea
                            v-model="hadithForm.translation"
                            rows="3"
                            required
                            placeholder="Terjemahan lengkap hadits..."
                            class="w-full px-3.5 py-2.5 rounded-xl border border-slate-300 dark:border-slate-700 bg-slate-50 dark:bg-slate-800 text-slate-900 dark:text-white text-xs sm:text-sm focus:bg-white dark:focus:bg-slate-900 focus:border-blue-500 focus:ring-2 focus:ring-blue-500/20 focus:outline-none transition"
                        ></textarea>
                    </div>
                    </div>

                    <div class="flex justify-end gap-2.5 px-6 py-4 border-t border-slate-200 dark:border-slate-800 bg-slate-50/70 dark:bg-slate-800/40 shrink-0 text-xs">
                        <button type="button" @click="showHadithModal = false" class="px-4 py-2.5 rounded-xl border border-slate-300 dark:border-slate-700 bg-white dark:bg-slate-800 text-slate-700 dark:text-slate-200 font-bold hover:bg-slate-50 cursor-pointer">
                            Batal
                        </button>
                        <button type="submit" :disabled="hadithForm.processing" class="px-5 py-2.5 rounded-xl bg-blue-600 hover:bg-blue-700 text-white font-bold shadow-sm cursor-pointer disabled:opacity-60">
                            {{ hadithForm.processing ? 'Menyimpan...' : 'Simpan Hadits' }}
                        </button>
                    </div>
                </form>
            </div>
        </div>
    </AdminLayout>
</template>
