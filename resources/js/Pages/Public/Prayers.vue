<script setup>
import { ref } from 'vue';
import { Head, Link } from '@inertiajs/vue3';
import PublicLayout from '@/Layouts/PublicLayout.vue';
import { BookOpen, Sparkles, Volume2, ChevronDown, ChevronUp, Compass } from 'lucide-vue-next';

const props = defineProps({
    programVoices: Array,
});

const activeTab = ref('harian');
const expandedId = ref('h1');

const dailyPrayers = [
    {
        id: 'h1',
        title: 'Doa Memohon Rezeki Halal & Keberkahan',
        arab: 'اللَّهُمَّ اكْفِنِي بِحَلَالِكَ عَنْ حَرَامِكَ، وَأَغْنِنِي بِفَضْلِكَ عَمَّنْ سِوَاكَ',
        latin: "Allāhummak-finī biḥalālika 'an ḥarāmika, wa aghninī bifaḍlika 'amman siwāk.",
        arti: 'Ya Allah, cukupkanlah aku dengan rezeki-Mu yang halal (hingga terhindar) dari yang Engkau haramkan, dan kayakanlah aku dengan karunia-Mu hingga tidak bergantung kepada selain-Mu.',
    },
    {
        id: 'h2',
        title: 'Doa Keluar Rumah',
        arab: 'بِسْمِ اللهِ تَوَكَّلْتُ عَلَى اللهِ لَا حَوْلَ وَلَا قُوَّةَ إِلَّا بِاللهِ',
        latin: 'Bismillāhi tawakkaltu ‘alallāhi, lā ḥaula wa lā quwwata illā billāh.',
        arti: 'Dengan menyebut nama Allah, aku bertawakal kepada Allah, tiada daya dan kekuatan melainkan dengan pertolongan Allah.',
    },
    {
        id: 'h3',
        title: 'Doa untuk Kedua Orang Tua',
        arab: 'رَبِّ اغْفِرْ لِي وَلِوَالِدَيَّ وَارْحَمْهُمَا كَمَا رَبَّيَانِي صَغِيرًا',
        latin: 'Rabbighfirlī wa liwālidayya warḥamhumā kamā rabbayānī ṣaghīrā.',
        arti: 'Ya Tuhanku, ampunilah dosaku dan dosa kedua orang tuaku, serta sayangilah keduanya sebagaimana mereka menyayangiku di waktu kecil.',
    },
    {
        id: 'h4',
        title: 'Doa Kebaikan Dunia & Akhirat',
        arab: 'رَبَّنَا آتِنَا فِي الدُّنْيَا حَسَنَةً وَفِي الْآخِرَةِ حَسَنَةً وَقِنَا عَذَابَ النَّارِ',
        latin: 'Rabbanā ātinā fid-dunyā ḥasanatan wa fil-ākhirati ḥasanatan wa qinā ‘ażāban-nār.',
        arti: 'Ya Tuhan kami, berilah kami kebaikan di dunia dan kebaikan di akhirat, serta peliharalah kami dari siksa neraka.',
    },
    {
        id: 'h5',
        title: 'Doa Sebelum Tidur',
        arab: 'بِاسْمِكَ اللّٰهُمَّ أَحْيَا وَبِاسْمِكَ أَمُوتُ',
        latin: 'Bismikallāhumma aḥyā wa bismika amūt.',
        arti: 'Dengan nama-Mu ya Allah aku hidup, dan dengan nama-Mu aku mati.',
    },
    {
        id: 'h6',
        title: 'Doa Bangun Tidur',
        arab: 'اَلْحَمْدُ لِلّٰهِ الَّذِيْ أَحْيَانَا بَعْدَ مَا أَمَاتَنَا وَإِلَيْهِ النُّشُوْرُ',
        latin: 'Alḥamdulillāhillażī aḥyānā ba’da mā amātanā wa ilaihin-nusyūr.',
        arti: 'Segala puji bagi Allah yang telah menghidupkan kami setelah mematikan kami dan kepada-Nya kami dikembalikan.',
    },
    {
        id: 'h7',
        title: 'Doa Masuk Masjid',
        arab: 'اَللّٰهُمَّ افْتَحْ لِيْ أَبْوَابَ رَحْمَتِكَ',
        latin: 'Allāhummaf-taḥ lī abwāba raḥmatik.',
        arti: 'Ya Allah, bukakanlah bagiku pintu-pintu rahmat-Mu.',
    },
    {
        id: 'h8',
        title: 'Doa Memohon Ilmu yang Bermanfaat',
        arab: 'اَللّٰهُمَّ إِنِّيْ أَسْأَلُكَ عِلْمًا نَافِعًا، وَرِزْقًا طَيِّبًا، وَعَمَلًا مُتَقَبَّلًا',
        latin: 'Allāhumma innī as-aluka ‘ilman nāfi’an, wa rizqan ṭayyiban, wa ‘amalan mutaqabbalā.',
        arti: 'Ya Allah, sesungguhnya aku memohon kepada-Mu ilmu yang bermanfaat, rezeki yang baik, dan amal yang diterima.',
    },
];

const chosenPrayers = [
    {
        id: 'p1',
        title: 'Doa Amil untuk Para Muzakki & Donatur',
        arab: 'آجَرَكَ اللهُ فِيْمَا أَعْطَيْتَ، وَبَارَكَ فِيْمَا أَبْقَيْتَ، وَجَعَلَهُ لَكَ طَهُوْرًا',
        latin: "Ājarakallāhu fīmā a'thaita, wa bāraka fīmā abqaita, wa ja'alahu laka thahūrā.",
        arti: 'Semoga Allah memberikan pahala atas apa yang telah engkau berikan, memberkahi harta yang tersisa, dan menjadikannya penyuci bagimu.',
    },
    {
        id: 'p2',
        title: 'Doa Agar Diterima Amal Kebaikan & ZISWAF',
        arab: 'رَبَّنَا تَقَبَّلْ مِنَّا إِنَّكَ أَنْتَ السَّمِيعُ الْعَلِيمُ',
        latin: 'Rabbanā taqabbal minnā innaka antas-samī‘ul-‘alīm.',
        arti: 'Ya Tuhan kami, terimalah amal kebaikan dari kami, sesungguhnya Engkaulah Yang Maha Mendengar lagi Maha Mengetahui.',
    },
];

function toggleItem(id) {
    expandedId.value = expandedId.value === id ? null : id;
}
</script>

<template>
    <Head title="Doa & Amalan" />
    <PublicLayout>
        <div class="max-w-4xl mx-auto px-4 sm:px-6 py-6 sm:py-8 space-y-6">
            <!-- Banner (Mockup Screen 6) -->
            <div class="rounded-3xl bg-gradient-to-br from-amber-500 via-amber-600 to-orange-600 text-white p-6 sm:p-8 shadow-md relative overflow-hidden">
                <div class="relative z-10 max-w-xl space-y-2">
                    <span class="inline-flex items-center gap-1.5 text-xs font-bold bg-white/20 px-3 py-1 rounded-full">
                        <Sparkles class="w-3.5 h-3.5" />
                        Doa &amp; Amalan
                    </span>
                    <h1 class="text-2xl sm:text-3xl font-extrabold">Mari Perbanyak Doa &amp; Amal Sholeh</h1>
                    <p class="text-xs sm:text-sm text-amber-100">
                        Kumpulan doa harian, doa ZISWAF, serta rekaman audio doa khusus dari program LAZ Al Azhar Cilacap.
                    </p>
                </div>
            </div>

            <!-- Shortcut ke Pojok Ibadah -->
            <Link
                :href="route('public.ibadah')"
                class="flex items-center justify-between gap-4 p-4 rounded-2xl bg-blue-50 dark:bg-blue-950/30 border border-blue-200 dark:border-blue-800/50 hover:border-blue-400 transition"
            >
                <div class="flex items-center gap-3">
                    <div class="w-10 h-10 rounded-xl bg-blue-600 text-white flex items-center justify-center shrink-0">
                        <Compass class="w-5 h-5" />
                    </div>
                    <div>
                        <p class="text-xs sm:text-sm font-extrabold text-blue-900 dark:text-sky-200">
                            Buka Pojok Ibadah Lengkap
                        </p>
                        <p class="text-[11px] sm:text-xs text-blue-700 dark:text-sky-300">
                            Jadwal Sholat, Al-Qur'an 30 Juz, Hafalan Juz 30 &amp; Hadits, Dzikir Pagi/Petang &amp; E-Book Islami.
                        </p>
                    </div>
                </div>
                <span class="px-3 py-1.5 rounded-xl bg-blue-600 text-white text-xs font-bold shrink-0">Buka →</span>
            </Link>

            <!-- Tabs -->
            <div class="flex gap-2 bg-slate-200/80 dark:bg-slate-800 p-1 rounded-2xl w-fit">
                <button
                    type="button"
                    @click="activeTab = 'harian'"
                    :class="[
                        'px-5 py-2 rounded-xl text-xs sm:text-sm font-bold transition cursor-pointer',
                        activeTab === 'harian'
                            ? 'bg-blue-600 text-white shadow-xs'
                            : 'text-slate-600 dark:text-slate-300',
                    ]"
                >
                    Doa Harian
                </button>
                <button
                    type="button"
                    @click="activeTab = 'pilihan'"
                    :class="[
                        'px-5 py-2 rounded-xl text-xs sm:text-sm font-bold transition cursor-pointer',
                        activeTab === 'pilihan'
                            ? 'bg-blue-600 text-white shadow-xs'
                            : 'text-slate-600 dark:text-slate-300',
                    ]"
                >
                    Doa Pilihan &amp; Voice
                </button>
            </div>

            <!-- Doa List -->
            <div class="space-y-3">
                <div
                    v-for="doa in (activeTab === 'harian' ? dailyPrayers : chosenPrayers)"
                    :key="doa.id"
                    class="bg-white dark:bg-slate-900 rounded-2xl border border-slate-200 dark:border-slate-800 shadow-xs overflow-hidden"
                >
                    <button
                        type="button"
                        @click="toggleItem(doa.id)"
                        class="w-full px-5 py-4 flex items-center justify-between gap-3 text-left cursor-pointer hover:bg-slate-50 dark:hover:bg-slate-800/60 transition"
                    >
                        <div class="flex items-center gap-3">
                            <div class="w-9 h-9 rounded-xl bg-amber-100 dark:bg-amber-950/60 text-amber-600 dark:text-amber-400 flex items-center justify-center shrink-0">
                                <BookOpen class="w-4 h-4" />
                            </div>
                            <span class="font-bold text-sm sm:text-base text-slate-900 dark:text-white">{{ doa.title }}</span>
                        </div>
                        <ChevronUp v-if="expandedId === doa.id" class="w-4 h-4 text-slate-400 shrink-0" />
                        <ChevronDown v-else class="w-4 h-4 text-slate-400 shrink-0" />
                    </button>

                    <div v-if="expandedId === doa.id" class="px-5 pb-5 pt-2 border-t border-slate-100 dark:border-slate-800 space-y-3">
                        <p class="font-quran text-right text-2xl sm:text-[26px] leading-[2.3] text-slate-900 dark:text-white" dir="rtl" lang="ar">
                            {{ doa.arab }}
                        </p>
                        <p class="text-xs sm:text-sm italic text-blue-700 dark:text-sky-400 font-medium">
                            {{ doa.latin }}
                        </p>
                        <p class="text-xs sm:text-sm text-slate-600 dark:text-slate-300 leading-relaxed">
                            "{{ doa.arti }}"
                        </p>
                    </div>
                </div>
            </div>

            <!-- Program Voice Prayers (if uploaded by Admin) -->
            <div v-if="activeTab === 'pilihan' && programVoices.length > 0" class="space-y-3 pt-2">
                <h2 class="text-sm font-extrabold uppercase tracking-wider text-slate-500 dark:text-slate-400">
                    Rekaman Voice Doa Program LAZ Al Azhar
                </h2>
                <div
                    v-for="pv in programVoices"
                    :key="pv.id"
                    class="bg-white dark:bg-slate-900 rounded-2xl border border-slate-200 dark:border-slate-800 p-5 space-y-3 shadow-xs"
                >
                    <div class="flex items-center justify-between">
                        <span class="font-bold text-slate-900 dark:text-white flex items-center gap-2 text-sm">
                            <Volume2 class="w-4 h-4 text-blue-600 dark:text-sky-400" />
                            {{ pv.title }}
                        </span>
                        <span class="text-[11px] font-bold px-2.5 py-0.5 rounded-full bg-blue-50 dark:bg-blue-950 text-blue-700 dark:text-sky-300">
                            {{ pv.category_name }}
                        </span>
                    </div>
                    <p class="text-xs text-slate-600 dark:text-slate-300 whitespace-pre-line">{{ pv.prayer_text }}</p>
                    <audio :src="pv.voice_url" controls class="w-full h-10"></audio>
                </div>
            </div>
        </div>
    </PublicLayout>
</template>
