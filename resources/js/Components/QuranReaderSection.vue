<script setup>
import { ref, computed, watch, onUnmounted } from 'vue';
import axios from 'axios';
import {
    Search,
    LayoutGrid,
    ChevronLeft,
    ChevronRight,
    ChevronUp,
    ChevronDown,
    MoreVertical,
    Play,
    Pause,
    Square,
    SkipBack,
    SkipForward,
    Bookmark,
    BookmarkCheck,
    BookOpenText,
    Share2,
    Copy,
    SlidersHorizontal,
    Repeat,
    Volume2,
    Check,
    X,
    Sparkles,
} from 'lucide-vue-next';

const props = defineProps({
    surahs: { type: Array, default: () => [] },
    initialSurahNomor: { type: Number, default: null },
    initialAyatNomor: { type: Number, default: null },
});

const qoris = [
    { id: '05', name: 'Misyari Rasyid Al-Afasy' },
    { id: '03', name: 'Abdurrahman as-Sudais' },
    { id: '01', name: 'Abdullah Al-Juhany' },
    { id: '02', name: 'Abdul Muhsin Al-Qasim' },
    { id: '04', name: 'Ibrahim Al-Dossary' },
];

// ==================== DIRECTORY STATE ====================
const searchQuery = ref('');
const sortBy = ref('nomor'); // nomor | az | makkiyah | madaniyah

const filteredSurahs = computed(() => {
    let list = [...(props.surahs || [])];
    const q = searchQuery.value.trim().toLowerCase();

    if (q && !q.includes(':')) {
        list = list.filter(
            (s) =>
                (s.namaLatin || '').toLowerCase().includes(q) ||
                (s.arti || '').toLowerCase().includes(q) ||
                String(s.nomor) === q
        );
    }

    if (sortBy.value === 'az') {
        list.sort((a, b) => (a.namaLatin || '').localeCompare(b.namaLatin || ''));
    } else if (sortBy.value === 'makkiyah') {
        list = list.filter((s) => (s.tempatTurun || '').toLowerCase() === 'mekah');
    } else if (sortBy.value === 'madaniyah') {
        list = list.filter((s) => (s.tempatTurun || '').toLowerCase() === 'madinah');
    } else {
        list.sort((a, b) => a.nomor - b.nomor);
    }

    return list;
});

function handleQuickJumpSubmit() {
    const q = searchQuery.value.trim();
    const match = q.match(/^(\d{1,3}):(\d{1,3})$/);
    if (match) {
        const surahNo = Math.min(114, Math.max(1, parseInt(match[1], 10)));
        const ayatNo = Math.max(1, parseInt(match[2], 10));
        openSurah(surahNo, ayatNo);
    }
}

// ==================== READER & SETTINGS STATE ====================
const selectedSurah = ref(null);
const loadingSurah = ref(false);
const errorMsg = ref('');
const showSettingsPanel = ref(false);
const activeMenuAyat = ref(null);
const toastMessage = ref('');
let toastTimeout = null;

// Reading Display Settings (persisted in localStorage)
const arabicSize = ref('text-3xl sm:text-4xl');
const showLatin = ref(true);
const showTranslation = ref(true);

const sizeOptions = [
    { label: 'Kecil', cls: 'text-2xl sm:text-3xl', line: 'leading-[2.2]' },
    { label: 'Sedang', cls: 'text-3xl sm:text-4xl', line: 'leading-[2.35]' },
    { label: 'Besar', cls: 'text-4xl sm:text-[42px]', line: 'leading-[2.45]' },
    { label: 'Jumbo', cls: 'text-[40px] sm:text-5xl', line: 'leading-[2.6]' },
];
const activeSizeLine = computed(() => sizeOptions.find((s) => s.cls === arabicSize.value)?.line || 'leading-[2.35]');

// Bookmarks (lastRead + multi-bookmarks)
const lastRead = ref(null);
const savedBookmarks = ref([]);

function loadStoredPrefs() {
    try {
        const b = localStorage.getItem('laz_quran_bookmark');
        if (b) lastRead.value = JSON.parse(b);
        const list = localStorage.getItem('laz_quran_saved_bookmarks');
        if (list) savedBookmarks.value = JSON.parse(list);
        const disp = localStorage.getItem('laz_quran_display');
        if (disp) {
            const parsed = JSON.parse(disp);
            if (parsed.arabicSize) arabicSize.value = parsed.arabicSize;
            if (typeof parsed.showLatin === 'boolean') showLatin.value = parsed.showLatin;
            if (typeof parsed.showTranslation === 'boolean') showTranslation.value = parsed.showTranslation;
        }
    } catch {
        // Ignore storage error
    }
}
loadStoredPrefs();

watch([arabicSize, showLatin, showTranslation], () => {
    try {
        localStorage.setItem(
            'laz_quran_display',
            JSON.stringify({
                arabicSize: arabicSize.value,
                showLatin: showLatin.value,
                showTranslation: showTranslation.value,
            })
        );
    } catch {
        // Ignore
    }
});

function showToast(msg) {
    toastMessage.value = msg;
    if (toastTimeout) clearTimeout(toastTimeout);
    toastTimeout = setTimeout(() => {
        toastMessage.value = '';
    }, 2600);
}

// ==================== MUROTTAL AUDIO & LOOP / REPEAT ENGINE ====================
const selectedQori = ref('05');
const repeatPerAyat = ref(1); // 1, 2, 3, 5, 10, 0 (0 = infinite)
const autoNext = ref(true);
const loopRangeEnabled = ref(false);
const rangeStart = ref(1);
const rangeEnd = ref(7);
const playbackRate = ref(1);

const isPlaying = ref(false);
const playingAyatNomor = ref(null);
const currentRepeatCount = ref(1);
let audioEl = null;

const activeQoriName = computed(() => qoris.find((q) => q.id === selectedQori.value)?.name || 'Murottal');

function scrollToPlayingAyat() {
    if (!playingAyatNomor.value) return;
    document.getElementById(`mushaf-ayat-${playingAyatNomor.value}`)?.scrollIntoView({ behavior: 'smooth', block: 'center' });
}

function toggleSettingsSheet() {
    showSettingsPanel.value = !showSettingsPanel.value;
}

function stopAudio() {
    if (audioEl) {
        audioEl.pause();
        audioEl.onended = null;
        audioEl = null;
    }
    isPlaying.value = false;
    playingAyatNomor.value = null;
    currentRepeatCount.value = 1;
}

function playAyat(ayatNomor, resetRepeat = true) {
    if (!selectedSurah.value) return;
    const ayat = selectedSurah.value.ayat?.find((a) => a.nomorAyat === ayatNomor);
    if (!ayat) return;

    const url = ayat.audio?.[selectedQori.value] || ayat.audio?.['05'];
    if (!url) {
        showToast('Audio ayat tidak tersedia untuk Qori ini.');
        return;
    }

    if (audioEl) {
        audioEl.pause();
        audioEl.onended = null;
    }

    if (resetRepeat) {
        currentRepeatCount.value = 1;
    }

    playingAyatNomor.value = ayatNomor;
    isPlaying.value = true;
    activeMenuAyat.value = null;

    // Scroll gently to active ayat
    document.getElementById(`mushaf-ayat-${ayatNomor}`)?.scrollIntoView({ behavior: 'smooth', block: 'center' });

    audioEl = new Audio(url);
    audioEl.playbackRate = playbackRate.value;
    audioEl.onended = () => {
        // Check repeat per ayat
        const maxRep = repeatPerAyat.value;
        if (maxRep === 0 || currentRepeatCount.value < maxRep) {
            currentRepeatCount.value += 1;
            playAyat(ayatNomor, false);
            return;
        }

        // Move to next ayat if autoNext enabled
        if (!autoNext.value || !selectedSurah.value) {
            stopAudio();
            return;
        }

        const totalAyat = selectedSurah.value.jumlahAyat;
        const maxBound = loopRangeEnabled.value ? Math.min(totalAyat, Math.max(rangeStart.value, rangeEnd.value)) : totalAyat;
        const minBound = loopRangeEnabled.value ? Math.max(1, Math.min(rangeStart.value, rangeEnd.value)) : 1;

        if (ayatNomor < maxBound) {
            playAyat(ayatNomor + 1, true);
        } else if (loopRangeEnabled.value) {
            playAyat(minBound, true);
        } else {
            stopAudio();
        }
    };

    audioEl.play().catch(() => {
        isPlaying.value = false;
    });
}

function togglePlayPause() {
    if (!audioEl) {
        const start = loopRangeEnabled.value ? rangeStart.value : 1;
        playAyat(start, true);
        return;
    }
    if (isPlaying.value) {
        audioEl.pause();
        isPlaying.value = false;
    } else {
        audioEl.play().catch(() => {});
        isPlaying.value = true;
    }
}

watch(playbackRate, (rate) => {
    if (audioEl) audioEl.playbackRate = rate;
});

watch(selectedQori, () => {
    if (isPlaying.value && playingAyatNomor.value) {
        playAyat(playingAyatNomor.value, true);
    }
});

// ==================== OPEN SURAH & TAFSIR ====================
async function openSurah(nomor, scrollToAyat = null) {
    stopAudio();
    activeMenuAyat.value = null;
    loadingSurah.value = true;
    errorMsg.value = '';
    try {
        const res = await axios.get(`/api/islamic/quran/${nomor}`);
        selectedSurah.value = res.data.data;
        rangeStart.value = 1;
        rangeEnd.value = res.data.data?.jumlahAyat || 7;

        if (scrollToAyat) {
            setTimeout(() => {
                document.getElementById(`mushaf-ayat-${scrollToAyat}`)?.scrollIntoView({ behavior: 'smooth', block: 'center' });
            }, 220);
        } else {
            window.scrollTo({ top: 0, behavior: 'smooth' });
        }
    } catch (err) {
        errorMsg.value = err.response?.data?.message || 'Gagal memuat data Al-Qur\'an.';
    } finally {
        loadingSurah.value = false;
    }
}

defineExpose({ openSurah });

function backToDirectory() {
    stopAudio();
    selectedSurah.value = null;
    activeMenuAyat.value = null;
}

function jumpToAyat(ayatNo) {
    const no = parseInt(ayatNo, 10);
    if (!no) return;
    document.getElementById(`mushaf-ayat-${no}`)?.scrollIntoView({ behavior: 'smooth', block: 'center' });
}

// ==================== AYAT ACTION MENU HANDLERS ====================
function markLastRead(ayat) {
    if (!selectedSurah.value) return;
    const payload = {
        nomor: selectedSurah.value.nomor,
        namaLatin: selectedSurah.value.namaLatin,
        ayat: ayat.nomorAyat,
        updatedAt: new Date().toLocaleDateString('id-ID'),
    };
    lastRead.value = payload;
    localStorage.setItem('laz_quran_bookmark', JSON.stringify(payload));
    activeMenuAyat.value = null;
    showToast(`Terakhir baca ditandai: QS. ${selectedSurah.value.namaLatin} ayat ${ayat.nomorAyat}`);
}

function isSavedBookmark(surahNomor, ayatNomor) {
    return savedBookmarks.value.some((b) => b.nomor === surahNomor && b.ayat === ayatNomor);
}

function toggleSavedBookmark(ayat) {
    if (!selectedSurah.value) return;
    const idx = savedBookmarks.value.findIndex(
        (b) => b.nomor === selectedSurah.value.nomor && b.ayat === ayat.nomorAyat
    );
    if (idx >= 0) {
        savedBookmarks.value.splice(idx, 1);
        showToast('Dihapus dari daftar bookmark.');
    } else {
        savedBookmarks.value.unshift({
            nomor: selectedSurah.value.nomor,
            namaLatin: selectedSurah.value.namaLatin,
            ayat: ayat.nomorAyat,
        });
        showToast(`Disimpan ke bookmark: ${selectedSurah.value.namaLatin}:${ayat.nomorAyat}`);
    }
    localStorage.setItem('laz_quran_saved_bookmarks', JSON.stringify(savedBookmarks.value));
    activeMenuAyat.value = null;
}

function copyAyatText(ayat) {
    if (!selectedSurah.value) return;
    const text = `${ayat.teksArab}\n\n"${ayat.teksIndonesia}"\n(QS. ${selectedSurah.value.namaLatin}: ${ayat.nomorAyat})`;
    navigator.clipboard?.writeText(text);
    activeMenuAyat.value = null;
    showToast('Teks Arab & terjemahan berhasil disalin.');
}

async function shareAyat(ayat) {
    if (!selectedSurah.value) return;
    const text = `${ayat.teksArab}\n"${ayat.teksIndonesia}" (QS. ${selectedSurah.value.namaLatin}: ${ayat.nomorAyat})`;
    const url = `${window.location.origin}/ibadah?tab=quran`;
    activeMenuAyat.value = null;
    if (navigator.share) {
        try {
            await navigator.share({ title: `QS. ${selectedSurah.value.namaLatin}: ${ayat.nomorAyat}`, text, url });
            return;
        } catch {
            // Fall through to copy
        }
    }
    navigator.clipboard?.writeText(`${text}\n${url}`);
    showToast('Teks & tautan ayat disalin untuk dibagikan.');
}

// Tafsir Kemenag Modal
const tafsirCache = ref({});
const activeTafsir = ref(null);
const loadingTafsir = ref(false);

async function openTafsir(ayat) {
    if (!selectedSurah.value) return;
    activeMenuAyat.value = null;
    const surahNo = selectedSurah.value.nomor;

    if (!tafsirCache.value[surahNo]) {
        loadingTafsir.value = true;
        activeTafsir.value = { surah: selectedSurah.value.namaLatin, ayat: ayat.nomorAyat, teks: '' };
        try {
            const res = await axios.get(`/api/islamic/tafsir/${surahNo}`);
            tafsirCache.value[surahNo] = res.data.data?.tafsir || [];
        } catch {
            activeTafsir.value = {
                surah: selectedSurah.value.namaLatin,
                ayat: ayat.nomorAyat,
                teks: 'Tafsir Kemenag gagal dimuat. Pastikan koneksi internet tersedia.',
            };
            loadingTafsir.value = false;
            return;
        } finally {
            loadingTafsir.value = false;
        }
    }

    const found = tafsirCache.value[surahNo].find((t) => t.ayat === ayat.nomorAyat);
    activeTafsir.value = {
        surah: selectedSurah.value.namaLatin,
        ayat: ayat.nomorAyat,
        teks: found?.teks || 'Tafsir untuk ayat ini tidak ditemukan.',
    };
}

// Convert 123 -> ١٢٣ for authentic Mushaf rosette marker
function toArabicDigits(num) {
    const map = ['٠', '١', '٢', '٣', '٤', '٥', '٦', '٧', '٨', '٩'];
    return String(num)
        .split('')
        .map((d) => map[Number(d)] ?? d)
        .join('');
}

// Clean any embedded ayah marker at end of text
function cleanAyahText(text) {
    return String(text || '').replace(/\s*۝[\u0660-\u06690-9]*\s*$/u, '').trim();
}

onUnmounted(() => {
    stopAudio();
});
</script>

<template>
    <div class="space-y-5 relative">
        <!-- Toast Notice -->
        <div
            v-if="toastMessage"
            :class="[
                'fixed right-4 z-50 px-4 py-2.5 rounded-xl bg-slate-900 text-white text-xs font-bold shadow-xl border border-slate-700 flex items-center gap-2',
                selectedSurah ? 'bottom-36 md:bottom-24' : 'bottom-24 md:bottom-6',
            ]"
        >
            <Check class="w-4 h-4 text-emerald-400" />
            {{ toastMessage }}
        </div>

        <div v-if="errorMsg" class="p-4 rounded-2xl bg-rose-50 dark:bg-rose-950/30 text-rose-700 dark:text-rose-300 text-xs font-semibold border border-rose-200 dark:border-rose-800">
            {{ errorMsg }}
        </div>

        <!-- ==================== MUSHAF READER VIEW ==================== -->
        <div v-if="selectedSurah" class="bg-white dark:bg-slate-900 rounded-3xl border border-slate-200/90 dark:border-slate-800 shadow-xs overflow-visible pb-24 md:pb-16">
            <!-- Top Navigation Bar (Matches NU Online Reader Reference) -->
            <div class="sticky top-16 z-30 bg-white/95 dark:bg-slate-900/95 backdrop-blur-md border-b border-slate-200 dark:border-slate-800 px-4 sm:px-6 py-3 rounded-t-3xl flex flex-wrap items-center justify-between gap-3">
                <button
                    type="button"
                    @click="backToDirectory"
                    class="inline-flex items-center gap-2 text-xs sm:text-sm font-bold text-slate-700 dark:text-slate-200 hover:text-blue-600 dark:hover:text-sky-400 cursor-pointer"
                >
                    <LayoutGrid class="w-4 h-4" />
                    <span>Daftar Surah</span>
                </button>

                <!-- Center Quick Selectors -->
                <div class="flex items-center gap-1.5 sm:gap-2 flex-wrap">
                    <button
                        v-if="selectedSurah.suratSebelumnya"
                        type="button"
                        @click="openSurah(selectedSurah.suratSebelumnya.nomor)"
                        class="p-1.5 rounded-full hover:bg-slate-100 dark:hover:bg-slate-800 text-slate-600 dark:text-slate-300 cursor-pointer"
                        :title="selectedSurah.suratSebelumnya.namaLatin"
                    >
                        <ChevronLeft class="w-4 h-4" />
                    </button>

                    <select
                        :value="selectedSurah.nomor"
                        @change="openSurah(Number($event.target.value))"
                        class="px-3 py-1.5 rounded-full border border-slate-300 dark:border-slate-700 bg-white dark:bg-slate-800 text-xs font-bold text-slate-800 dark:text-slate-100 focus:ring-blue-500"
                    >
                        <option v-for="s in surahs" :key="s.nomor" :value="s.nomor">
                            {{ s.nomor }}. {{ s.namaLatin }}
                        </option>
                    </select>

                    <select
                        @change="jumpToAyat($event.target.value)"
                        class="px-3 py-1.5 rounded-full border border-slate-300 dark:border-slate-700 bg-white dark:bg-slate-800 text-xs font-bold text-slate-800 dark:text-slate-100 focus:ring-blue-500"
                    >
                        <option value="">Pilih Ayat</option>
                        <option v-for="a in selectedSurah.ayat" :key="a.nomorAyat" :value="a.nomorAyat">
                            Ayat {{ a.nomorAyat }}
                        </option>
                    </select>

                    <button
                        v-if="selectedSurah.suratSelanjutnya"
                        type="button"
                        @click="openSurah(selectedSurah.suratSelanjutnya.nomor)"
                        class="inline-flex items-center gap-1 px-2.5 py-1.5 rounded-full hover:bg-slate-100 dark:hover:bg-slate-800 text-xs font-bold text-slate-600 dark:text-slate-300 cursor-pointer"
                    >
                        <span class="hidden sm:inline">{{ selectedSurah.suratSelanjutnya.namaLatin }}</span>
                        <ChevronRight class="w-4 h-4" />
                    </button>
                </div>

                <!-- Settings & Murottal Sheet Toggle -->
                <button
                    type="button"
                    @click="toggleSettingsSheet"
                    :class="[
                        'inline-flex items-center gap-1.5 px-3 py-1.5 rounded-full text-xs font-bold border transition cursor-pointer',
                        showSettingsPanel
                            ? 'bg-blue-600 text-white border-blue-600'
                            : 'bg-slate-50 dark:bg-slate-800 text-slate-700 dark:text-slate-200 border-slate-200 dark:border-slate-700 hover:border-blue-400',
                    ]"
                >
                    <SlidersHorizontal class="w-3.5 h-3.5" />
                    <span>Pengaturan &amp; Qari</span>
                </button>
            </div>

            <!-- ==================== CENTERED MUSHAF HEADER ==================== -->
            <div class="py-8 px-4 text-center space-y-2 border-b border-slate-200 dark:border-slate-800">
                <p class="text-xs font-semibold text-slate-500 dark:text-slate-400">
                    Surah {{ selectedSurah.tempatTurun === 'Mekah' ? 'Makkiyah' : 'Madaniyah' }} • {{ selectedSurah.jumlahAyat }} ayat
                </p>
                <div class="py-1">
                    <i
                        aria-hidden="true"
                        :class="`icon-${selectedSurah.nomor}`"
                        class="text-6xl sm:text-7xl leading-none text-slate-900 dark:text-white"
                    ></i>
                </div>
                <h2 class="text-2xl sm:text-3xl font-extrabold text-slate-900 dark:text-white">
                    {{ selectedSurah.namaLatin }}
                </h2>
                <p class="text-sm font-medium text-slate-500 dark:text-slate-400">
                    {{ selectedSurah.arti }}
                </p>

                <!-- Calligraphic Basmalah (icon-115 from surah.woff2) -->
                <div v-if="selectedSurah.nomor !== 1 && selectedSurah.nomor !== 9" class="pt-5">
                    <i
                        class="icon-115 text-5xl sm:text-6xl text-slate-800 dark:text-sky-300"
                        role="img"
                        aria-label="Bismillāhir-raḥmānir-raḥīm"
                    ></i>
                </div>
            </div>

            <!-- ==================== VERSES LIST (CLEAN DIVIDER LAYOUT) ==================== -->
            <div class="divide-y divide-slate-200/80 dark:divide-slate-800 px-4 sm:px-8">
                <div
                    v-for="ayat in selectedSurah.ayat"
                    :key="ayat.nomorAyat"
                    :id="`mushaf-ayat-${ayat.nomorAyat}`"
                    :class="[
                        'py-6 sm:py-8 relative transition-colors',
                        playingAyatNomor === ayat.nomorAyat
                            ? 'bg-sky-50/80 dark:bg-blue-950/30 -mx-4 sm:-mx-8 px-4 sm:px-8 border-l-4 border-l-blue-600'
                            : lastRead?.nomor === selectedSurah.nomor && lastRead?.ayat === ayat.nomorAyat
                                ? 'bg-amber-50/40 dark:bg-amber-950/15 -mx-4 sm:-mx-8 px-4 sm:px-8'
                                : '',
                    ]"
                >
                    <div class="flex items-start justify-between gap-4">
                        <!-- Left Three-Dot Action Menu Button (Matches Reference Image 1) -->
                        <div class="relative shrink-0 pt-2">
                            <button
                                type="button"
                                @click.stop="activeMenuAyat = activeMenuAyat === ayat.nomorAyat ? null : ayat.nomorAyat"
                                class="p-2 rounded-xl text-slate-400 hover:text-slate-700 dark:hover:text-white hover:bg-slate-100 dark:hover:bg-slate-800 transition cursor-pointer"
                                title="Aksi ayat"
                            >
                                <MoreVertical class="w-4 h-4" />
                            </button>

                            <!-- Floating Action Menu -->
                            <div
                                v-if="activeMenuAyat === ayat.nomorAyat"
                                class="absolute left-0 top-11 z-40 w-52 bg-white dark:bg-slate-900 rounded-2xl shadow-xl border border-slate-200 dark:border-slate-700 py-2 text-xs font-semibold text-slate-700 dark:text-slate-200"
                            >
                                <button
                                    type="button"
                                    @click="playAyat(ayat.nomorAyat, true)"
                                    class="w-full px-4 py-2.5 text-left hover:bg-blue-50 dark:hover:bg-slate-800 hover:text-blue-700 flex items-center gap-2.5 cursor-pointer"
                                >
                                    <Play class="w-3.5 h-3.5 text-blue-600" />
                                    Putar Ayat
                                </button>
                                <button
                                    type="button"
                                    @click="markLastRead(ayat)"
                                    class="w-full px-4 py-2.5 text-left hover:bg-blue-50 dark:hover:bg-slate-800 hover:text-blue-700 flex items-center gap-2.5 cursor-pointer"
                                >
                                    <BookmarkCheck class="w-3.5 h-3.5 text-amber-500" />
                                    Tandai Terakhir Baca
                                </button>
                                <button
                                    type="button"
                                    @click="toggleSavedBookmark(ayat)"
                                    class="w-full px-4 py-2.5 text-left hover:bg-blue-50 dark:hover:bg-slate-800 hover:text-blue-700 flex items-center gap-2.5 cursor-pointer"
                                >
                                    <Bookmark class="w-3.5 h-3.5 text-emerald-600" />
                                    {{ isSavedBookmark(selectedSurah.nomor, ayat.nomorAyat) ? 'Hapus dari Bookmark' : 'Simpan ke Bookmark' }}
                                </button>
                                <button
                                    type="button"
                                    @click="openTafsir(ayat)"
                                    class="w-full px-4 py-2.5 text-left hover:bg-blue-50 dark:hover:bg-slate-800 hover:text-blue-700 flex items-center gap-2.5 cursor-pointer"
                                >
                                    <BookOpenText class="w-3.5 h-3.5 text-indigo-600" />
                                    Lihat Tafsir
                                </button>
                                <button
                                    type="button"
                                    @click="shareAyat(ayat)"
                                    class="w-full px-4 py-2.5 text-left hover:bg-blue-50 dark:hover:bg-slate-800 hover:text-blue-700 flex items-center gap-2.5 cursor-pointer"
                                >
                                    <Share2 class="w-3.5 h-3.5 text-sky-600" />
                                    Bagikan
                                </button>
                                <button
                                    type="button"
                                    @click="copyAyatText(ayat)"
                                    class="w-full px-4 py-2.5 text-left hover:bg-blue-50 dark:hover:bg-slate-800 hover:text-blue-700 flex items-center gap-2.5 cursor-pointer"
                                >
                                    <Copy class="w-3.5 h-3.5 text-slate-500" />
                                    Copy Text
                                </button>
                            </div>
                        </div>

                        <!-- Right Arabic LPMQ Mushaf Text + Native End-of-Ayah Marker (Exact funtahfidz / NU Online style) -->
                        <div class="flex-1 text-right space-y-4">
                            <p dir="rtl" lang="ar" :class="['font-quran text-slate-900 dark:text-white tracking-normal', arabicSize, activeSizeLine]">
                                <span>{{ cleanAyahText(ayat.teksArab) }}</span>
                                <span
                                    class="text-[#9e6b3b] dark:text-amber-400 ms-2 select-none font-normal"
                                    :title="`Ayat ${ayat.nomorAyat}`"
                                >
                                    ۝{{ toArabicDigits(ayat.nomorAyat) }}
                                </span>
                            </p>

                            <div class="text-left space-y-1.5">
                                <p v-if="showLatin" class="text-sm font-semibold text-blue-700 dark:text-sky-400">
                                    {{ ayat.teksLatin }}
                                </p>
                                <p v-if="showTranslation" class="text-sm sm:text-base text-slate-700 dark:text-slate-300 leading-relaxed">
                                    {{ ayat.teksIndonesia }}
                                </p>
                            </div>
                        </div>
                    </div>
                </div>
            </div>
        </div>

        <!-- ==================== SURAH DIRECTORY (MATCHES IMAGE 2) ==================== -->
        <div v-else class="space-y-5">
            <!-- Emerald/Blue Quran Banner with Search -->
            <div class="rounded-3xl bg-gradient-to-r from-blue-700 via-blue-600 to-teal-600 text-white p-5 sm:p-7 shadow-md flex flex-col md:flex-row md:items-center justify-between gap-4">
                <div class="flex items-center gap-3.5">
                    <div class="w-12 h-12 rounded-2xl bg-white/15 border border-white/25 flex items-center justify-center shrink-0">
                        <Sparkles class="w-6 h-6 text-amber-300" />
                    </div>
                    <div>
                        <h2 class="text-xl sm:text-2xl font-extrabold tracking-tight">Al-Qur'an Digital 30 Juz</h2>
                        <p class="text-xs text-sky-100">Font Mushaf Utsmani • Audio Murottal + Pengaturan Pengulangan Hafalan</p>
                    </div>
                </div>

                <form @submit.prevent="handleQuickJumpSubmit" class="w-full md:w-96 space-y-1">
                    <div class="relative">
                        <Search class="w-4 h-4 text-slate-400 absolute left-4 top-3" />
                        <input
                            v-model="searchQuery"
                            type="text"
                            placeholder="Nama/nomor surah, atau ketik 2:124..."
                            class="w-full pl-10 pr-4 py-2.5 rounded-full bg-white text-slate-800 placeholder-slate-400 text-xs sm:text-sm font-medium border-0 shadow-sm focus:ring-2 focus:ring-amber-300"
                        />
                    </div>
                    <p class="text-[11px] text-sky-100/90 pl-2">Contoh: Yasin, 36, atau tekan Enter pada <span class="font-bold">2:124</span> untuk Al-Baqarah ayat 124</p>
                </form>
            </div>

            <!-- Last Read & Saved Bookmarks Strip -->
            <div v-if="lastRead || savedBookmarks.length" class="flex flex-wrap items-center gap-2.5">
                <button
                    v-if="lastRead"
                    type="button"
                    @click="openSurah(lastRead.nomor, lastRead.ayat)"
                    class="inline-flex items-center gap-2 px-4 py-2 rounded-2xl bg-amber-50 dark:bg-amber-950/30 border border-amber-300 dark:border-amber-700 text-xs font-bold text-amber-900 dark:text-amber-200 hover:bg-amber-100 transition cursor-pointer"
                >
                    <BookmarkCheck class="w-4 h-4 text-amber-600" />
                    Terakhir Baca: QS. {{ lastRead.namaLatin }} : {{ lastRead.ayat }} →
                </button>

                <button
                    v-for="bm in savedBookmarks.slice(0, 4)"
                    :key="`${bm.nomor}-${bm.ayat}`"
                    type="button"
                    @click="openSurah(bm.nomor, bm.ayat)"
                    class="inline-flex items-center gap-1.5 px-3 py-2 rounded-2xl bg-white dark:bg-slate-900 border border-slate-200 dark:border-slate-800 text-xs font-semibold text-slate-700 dark:text-slate-200 hover:border-blue-400 cursor-pointer"
                >
                    <Bookmark class="w-3.5 h-3.5 text-emerald-600" />
                    {{ bm.namaLatin }}:{{ bm.ayat }}
                </button>
            </div>

            <!-- Sort / Filter Pills (Matches Image 2) -->
            <div class="flex flex-wrap items-center justify-between gap-2">
                <div class="inline-flex items-center gap-1 p-1 rounded-full bg-slate-200/70 dark:bg-slate-800">
                    <button
                        v-for="opt in [
                            { id: 'nomor', label: 'Surah (1-114)' },
                            { id: 'az', label: 'A-Z' },
                            { id: 'makkiyah', label: 'Makkiyah' },
                            { id: 'madaniyah', label: 'Madaniyah' },
                        ]"
                        :key="opt.id"
                        type="button"
                        @click="sortBy = opt.id"
                        :class="[
                            'px-3.5 py-1.5 rounded-full text-xs font-bold transition cursor-pointer',
                            sortBy === opt.id
                                ? 'bg-white dark:bg-slate-900 text-slate-900 dark:text-white shadow-2xs'
                                : 'text-slate-600 dark:text-slate-300',
                        ]"
                    >
                        {{ opt.label }}
                    </button>
                </div>

                <span class="text-xs font-semibold text-slate-500 dark:text-slate-400">
                    Menampilkan {{ filteredSurahs.length }} surah
                </span>
            </div>

            <div v-if="loadingSurah" class="p-10 text-center text-sm text-slate-500">
                Memuat Mushaf Al-Qur'an...
            </div>

            <div v-else-if="filteredSurahs.length === 0" class="p-10 text-center rounded-2xl bg-white dark:bg-slate-900 border border-slate-200 dark:border-slate-800 text-sm text-slate-500">
                Surat tidak ditemukan.
            </div>

            <!-- Clean 3-Column Surah Cards (Exact Layout from Reference Image 2) -->
            <div v-else class="grid grid-cols-1 sm:grid-cols-2 lg:grid-cols-3 gap-3.5">
                <button
                    v-for="s in filteredSurahs"
                    :key="s.nomor"
                    type="button"
                    @click="openSurah(s.nomor)"
                    class="group text-left p-4 rounded-2xl bg-white dark:bg-slate-900 border border-slate-200/90 dark:border-slate-800 hover:border-blue-500 hover:shadow-md transition flex items-center justify-between gap-3 cursor-pointer"
                >
                    <div class="flex items-center gap-3.5 min-w-0">
                        <div class="w-10 h-10 rounded-xl bg-slate-100 dark:bg-slate-800 group-hover:bg-blue-600 group-hover:text-white text-slate-700 dark:text-slate-200 font-extrabold text-xs flex items-center justify-center shrink-0 transition">
                            {{ s.nomor }}
                        </div>
                        <div class="min-w-0">
                            <p class="font-extrabold text-sm sm:text-base text-slate-900 dark:text-white group-hover:text-blue-700 dark:group-hover:text-sky-400 truncate transition">
                                {{ s.namaLatin }}
                            </p>
                            <p class="text-xs text-slate-500 dark:text-slate-400 truncate">
                                {{ s.arti }} • {{ s.jumlahAyat }} ayat
                            </p>
                        </div>
                    </div>
                    <i
                        aria-hidden="true"
                        :class="`icon-${s.nomor}`"
                        class="text-3xl sm:text-4xl text-teal-700 dark:text-sky-400 shrink-0 pr-1 leading-none"
                    ></i>
                </button>
            </div>
        </div>

        <!-- Backdrop when bottom settings sheet is open -->
        <div
            v-if="selectedSurah && showSettingsPanel"
            @click="showSettingsPanel = false"
            class="fixed inset-0 z-30 bg-slate-950/25 backdrop-blur-[1px]"
        ></div>

        <!-- ==================== FLOATING MUROTTAL PLAYER + BOTTOM SETTINGS SHEET ==================== -->
        <div
            v-if="selectedSurah"
            class="fixed bottom-[72px] md:bottom-5 left-1/2 -translate-x-1/2 z-40 w-[calc(100%-1.5rem)] max-w-xl pointer-events-none"
        >
            <div class="pointer-events-auto bg-white/98 dark:bg-slate-900/98 backdrop-blur-xl border border-slate-200/90 dark:border-slate-700/90 rounded-3xl shadow-2xl shadow-slate-900/20 dark:shadow-black/50 overflow-hidden">
                <!-- Expandable Bottom-Up Settings Sheet (No Need to Scroll Up!) -->
                <div v-if="showSettingsPanel" class="border-b border-slate-200/90 dark:border-slate-800">
                    <div class="flex items-center justify-between px-4 py-3 border-b border-slate-100 dark:border-slate-800 bg-slate-50/70 dark:bg-slate-800/50">
                        <span class="inline-flex items-center gap-2 text-xs sm:text-sm font-extrabold text-slate-900 dark:text-white">
                            <SlidersHorizontal class="w-4 h-4 text-emerald-600 dark:text-emerald-400" />
                            Pengaturan Murottal, Qari &amp; Mushaf
                        </span>
                        <button
                            type="button"
                            @click="showSettingsPanel = false"
                            class="inline-flex items-center gap-1 px-2.5 py-1 rounded-lg text-xs font-bold text-slate-500 hover:text-slate-800 dark:text-slate-400 dark:hover:text-white hover:bg-slate-200/60 dark:hover:bg-slate-700/60 cursor-pointer"
                        >
                            <span>Tutup</span>
                            <ChevronDown class="w-3.5 h-3.5" />
                        </button>
                    </div>

                    <div class="max-h-[58vh] overflow-y-auto px-4 py-3.5 space-y-4 text-xs">
                        <!-- Pengulangan per Ayat -->
                        <div class="space-y-2">
                            <span class="inline-flex items-center gap-1.5 font-bold text-slate-700 dark:text-slate-200">
                                <Repeat class="w-3.5 h-3.5 text-emerald-600 dark:text-emerald-400" />
                                Pengulangan per Ayat
                            </span>
                            <div class="flex flex-wrap gap-1.5">
                                <button
                                    v-for="rep in [1, 2, 3, 5, 10, 0]"
                                    :key="rep"
                                    type="button"
                                    @click="repeatPerAyat = rep"
                                    :class="[
                                        'px-3 py-1.5 rounded-full text-xs font-bold border transition cursor-pointer',
                                        repeatPerAyat === rep
                                            ? 'bg-emerald-600 text-white border-emerald-600 shadow-xs'
                                            : 'bg-slate-100 dark:bg-slate-800 text-slate-700 dark:text-slate-200 border-slate-200 dark:border-slate-700 hover:border-emerald-400',
                                    ]"
                                >
                                    {{ rep === 0 ? '∞ Loop' : `${rep}x` }}
                                </button>
                            </div>
                        </div>

                        <!-- Rentang Ayat (Loop) & Lanjut Otomatis -->
                        <div class="space-y-2 pt-1 border-t border-slate-100 dark:border-slate-800">
                            <div class="flex flex-wrap items-center justify-between gap-2">
                                <label class="inline-flex items-center gap-1.5 font-bold text-slate-700 dark:text-slate-200 cursor-pointer">
                                    <input v-model="loopRangeEnabled" type="checkbox" class="rounded text-emerald-600 focus:ring-emerald-500" />
                                    Rentang Ayat (Loop)
                                </label>
                                <label class="inline-flex items-center gap-1.5 font-semibold text-slate-600 dark:text-slate-300 cursor-pointer">
                                    <input v-model="autoNext" type="checkbox" class="rounded text-emerald-600 focus:ring-emerald-500" />
                                    Lanjut Otomatis
                                </label>
                            </div>
                            <div v-if="loopRangeEnabled" class="flex items-center gap-2">
                                <select
                                    v-model.number="rangeStart"
                                    class="flex-1 px-3 py-2 rounded-xl border border-slate-300 dark:border-slate-700 bg-white dark:bg-slate-800 text-slate-900 dark:text-white text-xs font-bold"
                                >
                                    <option v-for="a in selectedSurah.ayat" :key="`rs-${a.nomorAyat}`" :value="a.nomorAyat">
                                        Ayat {{ a.nomorAyat }}
                                    </option>
                                </select>
                                <span class="text-slate-400 font-semibold">s/d</span>
                                <select
                                    v-model.number="rangeEnd"
                                    class="flex-1 px-3 py-2 rounded-xl border border-slate-300 dark:border-slate-700 bg-white dark:bg-slate-800 text-slate-900 dark:text-white text-xs font-bold"
                                >
                                    <option v-for="a in selectedSurah.ayat" :key="`re-${a.nomorAyat}`" :value="a.nomorAyat">
                                        Ayat {{ a.nomorAyat }}
                                    </option>
                                </select>
                            </div>
                        </div>

                        <!-- Kecepatan Murottal -->
                        <div class="space-y-2 pt-1 border-t border-slate-100 dark:border-slate-800">
                            <span class="block font-bold text-slate-700 dark:text-slate-200">Kecepatan Bacaan</span>
                            <div class="flex flex-wrap items-center gap-1.5">
                                <button
                                    v-for="spd in [0.75, 1, 1.25]"
                                    :key="spd"
                                    type="button"
                                    @click="playbackRate = spd"
                                    :class="[
                                        'px-3 py-1.5 rounded-full text-xs font-bold border transition cursor-pointer',
                                        playbackRate === spd
                                            ? 'bg-emerald-600 text-white border-emerald-600 shadow-xs'
                                            : 'bg-slate-100 dark:bg-slate-800 text-slate-700 dark:text-slate-200 border-slate-200 dark:border-slate-700 hover:border-emerald-400',
                                    ]"
                                >
                                    {{ spd === 1 ? '1x Normal' : `${spd}x` }}
                                </button>
                            </div>
                        </div>

                        <!-- Pilih Qari (Cards seperti referensi) -->
                        <div class="space-y-2 pt-1 border-t border-slate-100 dark:border-slate-800">
                            <span class="block font-bold text-slate-700 dark:text-slate-200">Pilih Qari</span>
                            <div class="space-y-1.5">
                                <button
                                    v-for="q in qoris"
                                    :key="q.id"
                                    type="button"
                                    @click="selectedQori = q.id"
                                    :class="[
                                        'w-full flex items-center justify-between gap-2 px-3 py-2 rounded-2xl border text-left transition cursor-pointer',
                                        selectedQori === q.id
                                            ? 'bg-emerald-50/90 dark:bg-emerald-950/40 border-emerald-500 text-emerald-800 dark:text-emerald-200 font-bold'
                                            : 'bg-white dark:bg-slate-800/70 border-slate-200 dark:border-slate-700 text-slate-700 dark:text-slate-200 font-semibold hover:border-emerald-300',
                                    ]"
                                >
                                    <span class="inline-flex items-center gap-2 min-w-0">
                                        <Volume2 class="w-4 h-4 shrink-0" :class="selectedQori === q.id ? 'text-emerald-600 dark:text-emerald-400' : 'text-slate-400'" />
                                        <span class="truncate">{{ q.name }}</span>
                                    </span>
                                    <span
                                        v-if="selectedQori === q.id"
                                        class="px-2 py-0.5 rounded-full bg-emerald-600 text-white text-[10px] font-bold shrink-0"
                                    >
                                        Aktif
                                    </span>
                                </button>
                            </div>
                        </div>

                        <!-- Tampilan Mushaf & Ukuran Font -->
                        <div class="space-y-2.5 pt-1 border-t border-slate-100 dark:border-slate-800">
                            <span class="block font-bold text-slate-700 dark:text-slate-200">Tampilan Mushaf &amp; Ukuran Font</span>
                            <div class="grid grid-cols-4 gap-1.5">
                                <button
                                    v-for="sz in sizeOptions"
                                    :key="sz.label"
                                    type="button"
                                    @click="arabicSize = sz.cls"
                                    :class="[
                                        'py-1.5 rounded-xl text-xs font-bold border cursor-pointer transition',
                                        arabicSize === sz.cls
                                            ? 'bg-blue-600 text-white border-blue-600'
                                            : 'bg-slate-50 dark:bg-slate-800 text-slate-700 dark:text-slate-200 border-slate-200 dark:border-slate-700',
                                    ]"
                                >
                                    {{ sz.label }}
                                </button>
                            </div>
                            <div class="flex flex-wrap items-center gap-4 text-xs font-semibold text-slate-700 dark:text-slate-300">
                                <label class="inline-flex items-center gap-1.5 cursor-pointer">
                                    <input v-model="showLatin" type="checkbox" class="rounded text-blue-600" />
                                    Transliterasi Latin
                                </label>
                                <label class="inline-flex items-center gap-1.5 cursor-pointer">
                                    <input v-model="showTranslation" type="checkbox" class="rounded text-blue-600" />
                                    Terjemahan Indonesia
                                </label>
                            </div>
                        </div>
                    </div>
                </div>

                <!-- Always-Visible Bottom Transport Bar -->
                <div class="px-3 sm:px-4 py-2.5 flex items-center justify-between gap-2 sm:gap-3">
                    <!-- Left: Prominent Play/Pause + Info -->
                    <div class="min-w-0 flex items-center gap-2.5 flex-1">
                        <button
                            type="button"
                            @click="togglePlayPause"
                            class="w-10 h-10 rounded-2xl bg-emerald-600 hover:bg-emerald-700 active:scale-95 text-white flex items-center justify-center shrink-0 shadow-md shadow-emerald-600/25 cursor-pointer transition"
                            :title="isPlaying ? 'Jeda Murottal' : 'Putar Murottal'"
                        >
                            <Pause v-if="isPlaying" class="w-4 h-4" />
                            <Play v-else class="w-4 h-4 fill-current ml-0.5" />
                        </button>

                        <button
                            type="button"
                            @click="playingAyatNomor ? scrollToPlayingAyat() : togglePlayPause()"
                            class="min-w-0 text-left cursor-pointer group flex-1"
                            :title="playingAyatNomor ? 'Gulir ke ayat yang sedang diputar' : 'Putar murottal'"
                        >
                            <div class="flex items-center gap-1.5">
                                <span class="text-xs sm:text-sm font-extrabold text-slate-900 dark:text-white truncate group-hover:text-emerald-600 dark:group-hover:text-emerald-400">
                                    {{ selectedSurah.namaLatin }}
                                </span>
                                <span
                                    class="px-2 py-0.5 rounded-full bg-emerald-100 dark:bg-emerald-900/60 text-emerald-700 dark:text-emerald-300 text-[10px] font-bold shrink-0"
                                >
                                    Ayat {{ playingAyatNomor || 1 }}/{{ selectedSurah.jumlahAyat }}
                                </span>
                            </div>
                            <p class="text-[11px] text-slate-500 dark:text-slate-400 truncate mt-0.5">
                                <span class="font-semibold text-amber-600 dark:text-amber-400">
                                    {{ playingAyatNomor ? (isPlaying ? 'Putar' : 'Jeda') : 'Siap' }}: {{ currentRepeatCount }}/{{ repeatPerAyat === 0 ? '∞' : `${repeatPerAyat}x` }}
                                </span>
                                • {{ activeQoriName }}
                            </p>
                        </button>
                    </div>

                    <!-- Right: Prev / Next / Stop / Settings Drawer Toggle -->
                    <div class="flex items-center gap-1 sm:gap-1.5 shrink-0">
                        <button
                            type="button"
                            @click="playAyat(Math.max(1, (playingAyatNomor || 1) - 1))"
                            class="p-2 rounded-xl bg-slate-100 dark:bg-slate-800 hover:bg-slate-200 dark:hover:bg-slate-700 text-slate-700 dark:text-slate-200 cursor-pointer transition"
                            title="Ayat Sebelumnya"
                        >
                            <SkipBack class="w-4 h-4" />
                        </button>

                        <button
                            type="button"
                            @click="playAyat(Math.min(selectedSurah.jumlahAyat, (playingAyatNomor || 0) + 1))"
                            class="p-2 rounded-xl bg-slate-100 dark:bg-slate-800 hover:bg-slate-200 dark:hover:bg-slate-700 text-slate-700 dark:text-slate-200 cursor-pointer transition"
                            title="Ayat Berikutnya"
                        >
                            <SkipForward class="w-4 h-4" />
                        </button>

                        <button
                            v-if="playingAyatNomor"
                            type="button"
                            @click="stopAudio"
                            class="p-2 rounded-xl bg-rose-50 dark:bg-rose-950/60 hover:bg-rose-100 dark:hover:bg-rose-900/70 text-rose-600 dark:text-rose-400 cursor-pointer transition"
                            title="Berhenti"
                        >
                            <Square class="w-4 h-4" />
                        </button>

                        <button
                            type="button"
                            @click="toggleSettingsSheet"
                            class="inline-flex items-center gap-1 px-2.5 py-2 rounded-xl border text-xs font-bold cursor-pointer transition"
                            :class="showSettingsPanel
                                ? 'bg-emerald-50 dark:bg-emerald-950/60 border-emerald-400 dark:border-emerald-700 text-emerald-700 dark:text-emerald-300'
                                : 'bg-slate-50 dark:bg-slate-800 border-slate-200 dark:border-slate-700 text-slate-700 dark:text-slate-200 hover:bg-slate-100'"
                            title="Pengaturan Murottal, Qari & Mushaf"
                        >
                            <SlidersHorizontal class="w-3.5 h-3.5 text-emerald-600 dark:text-emerald-400" />
                            <ChevronDown v-if="showSettingsPanel" class="w-3.5 h-3.5" />
                            <ChevronUp v-else class="w-3.5 h-3.5" />
                        </button>
                    </div>
                </div>
            </div>
        </div>

        <!-- ==================== TAFSIR KEMENAG MODAL ==================== -->
        <div
            v-if="activeTafsir"
            class="fixed inset-0 z-50 bg-slate-950/75 backdrop-blur-xs flex items-center justify-center p-4"
            @click.self="activeTafsir = null"
        >
            <div class="bg-white dark:bg-slate-900 rounded-3xl max-w-2xl w-full max-h-[85vh] overflow-hidden flex flex-col border border-slate-200 dark:border-slate-800 shadow-2xl">
                <div class="flex items-center justify-between px-6 py-4 border-b border-slate-200 dark:border-slate-800">
                    <div>
                        <span class="text-[11px] font-bold uppercase tracking-wider text-blue-600 dark:text-sky-400">
                            Tafsir Kemenag RI
                        </span>
                        <h3 class="font-extrabold text-base text-slate-900 dark:text-white">
                            QS. {{ activeTafsir.surah }} Ayat {{ activeTafsir.ayat }}
                        </h3>
                    </div>
                    <button
                        type="button"
                        @click="activeTafsir = null"
                        class="p-2 rounded-xl text-slate-400 hover:bg-slate-100 dark:hover:bg-slate-800 cursor-pointer"
                    >
                        <X class="w-5 h-5" />
                    </button>
                </div>
                <div class="p-6 overflow-y-auto text-sm leading-relaxed text-slate-700 dark:text-slate-300 whitespace-pre-line">
                    <p v-if="loadingTafsir" class="text-center text-slate-500 py-8">Memuat tafsir...</p>
                    <p v-else>{{ activeTafsir.teks }}</p>
                </div>
            </div>
        </div>
    </div>
</template>
