<script setup>
import { ref, computed, onMounted, onUnmounted } from 'vue';
import { Head, Link, usePage } from '@inertiajs/vue3';
import PublicLayout from '@/Layouts/PublicLayout.vue';
import QuranReaderSection from '@/Components/QuranReaderSection.vue';
import QiblaAndHijriSection from '@/Components/QiblaAndHijriSection.vue';
import axios from 'axios';
import {
    Clock,
    BookOpen,
    Sparkles,
    Sun,
    Moon,
    Bell,
    BellRing,
    Download,
    Play,
    CheckCircle2,
    RotateCcw,
    Award,
    Library,
    Video,
    FileText,
    X,
    MapPin,
    LocateFixed,
    ExternalLink,
    Compass,
} from 'lucide-vue-next';

const quranReaderRef = ref(null);

const props = defineProps({
    initialTab: { type: String, default: 'sholat' },
    prayerSchedule: Object,
    cities: Array,
    surahs: Array,
    hadiths: Array,
    dailyHadith: Object,
    ebooks: Array,
    videos: Array,
});

const page = usePage();
const vapidPublicKey = computed(() => page.props.pwa?.vapid_public_key || '');

const validTabs = ['sholat', 'quran', 'hafalan', 'dzikir', 'kiblat', 'pustaka'];
const activeTab = ref(validTabs.includes(props.initialTab) ? props.initialTab : 'sholat');

// ==================== 1. JADWAL SHOLAT & IMSAKIYAH ====================
const currentSchedule = ref(props.prayerSchedule);
const selectedCityId = ref(props.prayerSchedule?.city_id || '1407');
const citySearch = ref('');
const loadingCity = ref(false);
const detectingLocation = ref(false);
const locationNotice = ref('');
const nowWib = ref(new Date());
let clockTimer = null;

const prayerEntries = computed(() => {
    const j = currentSchedule.value?.jadwal || {};
    return [
        { key: 'imsak', label: 'Imsak', time: j.imsak || '04:08', highlight: true },
        { key: 'subuh', label: 'Subuh', time: j.subuh || '04:18' },
        { key: 'terbit', label: 'Terbit', time: j.terbit || '05:34' },
        { key: 'dhuha', label: 'Dhuha', time: j.dhuha || '06:02' },
        { key: 'dzuhur', label: 'Dzuhur', time: j.dzuhur || '11:46' },
        { key: 'ashar', label: 'Ashar', time: j.ashar || '15:08' },
        { key: 'maghrib', label: 'Maghrib', time: j.maghrib || '17:54', highlight: true },
        { key: 'isya', label: 'Isya', time: j.isya || '19:07' },
    ];
});

const filteredCities = computed(() => {
    const q = citySearch.value.trim().toLowerCase();
    const list = props.cities || [];
    if (!q) {
        // Ensure currently selected city is always present in the dropdown options
        const current = list.find((c) => c.id === selectedCityId.value);
        const rest = list.filter((c) => c.id !== selectedCityId.value);
        return current ? [current, ...rest] : list;
    }
    return list.filter((c) => (c.lokasi || '').toLowerCase().includes(q));
});

const activeTimezone = computed(() => currentSchedule.value?.timezone || 'Asia/Jakarta');
const activeTimezoneLabel = computed(() => currentSchedule.value?.timezone_label || 'WIB');

const nextPrayerInfo = computed(() => {
    // Compute current HH:MM:SS in the selected city's Indonesian timezone (WIB/WITA/WIT)
    const cityNow = new Date(nowWib.value.toLocaleString('en-US', { timeZone: activeTimezone.value }));
    const nowSec = cityNow.getHours() * 3600 + cityNow.getMinutes() * 60 + cityNow.getSeconds();

    const targets = prayerEntries.value.filter((p) => !['terbit', 'dhuha'].includes(p.key));
    for (const p of targets) {
        const [hh, mm] = (p.time || '00:00').split(':').map(Number);
        const pSec = hh * 3600 + mm * 60;
        if (pSec > nowSec) {
            const diff = pSec - nowSec;
            return { key: p.key, label: p.label, time: p.time, countdown: formatDiff(diff) };
        }
    }
    // Wrap to tomorrow Imsak
    const first = targets[0] || { key: 'imsak', label: 'Imsak', time: '04:08' };
    const [hh, mm] = (first.time || '04:08').split(':').map(Number);
    const diff = 86400 - nowSec + hh * 3600 + mm * 60;
    return { key: first.key, label: `${first.label} Besok`, time: first.time, countdown: formatDiff(diff) };
});

function formatDiff(sec) {
    const h = String(Math.floor(sec / 3600)).padStart(2, '0');
    const m = String(Math.floor((sec % 3600) / 60)).padStart(2, '0');
    const s = String(sec % 60).padStart(2, '0');
    return `${h}:${m}:${s}`;
}

async function changeCity(cityId) {
    selectedCityId.value = cityId;
    loadingCity.value = true;
    locationNotice.value = '';
    try {
        localStorage.setItem('laz_prayer_city_id', cityId);
        const res = await axios.get(`/api/islamic/prayer-schedule?city_id=${encodeURIComponent(cityId)}`);
        currentSchedule.value = res.data;
        if (pushEndpoint.value) {
            await savePushPreferences(false);
        }
    } catch {
        // Ignore network glitch
    } finally {
        loadingCity.value = false;
    }
}

async function detectMyLocation(silent = false) {
    if (typeof navigator === 'undefined' || !('geolocation' in navigator)) {
        if (!silent) locationNotice.value = 'Browser tidak mendukung deteksi GPS. Silakan pilih kota manual.';
        return;
    }

    detectingLocation.value = true;
    if (!silent) locationNotice.value = 'Mendeteksi lokasi GPS Anda...';

    navigator.geolocation.getCurrentPosition(
        async (pos) => {
            try {
                const { latitude, longitude } = pos.coords;
                const res = await axios.get('/api/islamic/detect-city', {
                    params: { lat: latitude, lng: longitude },
                });

                if (res.data?.found && res.data?.city) {
                    const detectedCityId = String(res.data.city.id);
                    const movedCity = detectedCityId !== String(selectedCityId.value);
                    selectedCityId.value = detectedCityId;
                    currentSchedule.value = res.data.schedule;
                    localStorage.setItem('laz_prayer_city_id', detectedCityId);

                    if (pushEndpoint.value) {
                        await savePushPreferences(false);
                    }

                    if (!silent || movedCity) {
                        locationNotice.value = `Lokasi otomatis disesuaikan ke ${res.data.city.lokasi}.`;
                    } else {
                        locationNotice.value = '';
                    }
                }
            } catch {
                if (!silent) locationNotice.value = 'Wilayah kota tidak dapat dideteksi otomatis. Pilih manual dari daftar.';
            } finally {
                detectingLocation.value = false;
            }
        },
        () => {
            detectingLocation.value = false;
            if (!silent) locationNotice.value = 'Izin lokasi GPS belum diaktifkan di browser. Silakan pilih kota manual.';
        },
        { enableHighAccuracy: false, timeout: 8000, maximumAge: 600000 }
    );
}

// ==================== PUSH PREFERENCES (DZIKIR & SHOLAT) ====================
const pushSupported = ref(false);
const pushEndpoint = ref('');
const notifyDzikirDaily = ref(true);
const notifyPrayerTimes = ref(true);
const notifySedekahSubuh = ref(false);
const notifyFridayKahfi = ref(false);
const notifyFastingSunnah = ref(false);
const savingPref = ref(false);
const prefStatus = ref('');

function urlBase64ToUint8Array(base64String) {
    const padding = '='.repeat((4 - (base64String.length % 4)) % 4);
    const base64 = (base64String + padding).replace(/-/g, '+').replace(/_/g, '/');
    const rawData = window.atob(base64);
    const outputArray = new Uint8Array(rawData.length);
    for (let i = 0; i < rawData.length; ++i) {
        outputArray[i] = rawData.charCodeAt(i);
    }
    return outputArray;
}

async function loadPushState() {
    if (typeof window === 'undefined' || !('serviceWorker' in navigator) || !('PushManager' in window)) return;
    pushSupported.value = true;
    try {
        const reg = await navigator.serviceWorker.ready;
        const sub = await reg.pushManager.getSubscription();
        if (sub) {
            pushEndpoint.value = sub.endpoint;
            const res = await axios.get(`/api/push/preferences?endpoint=${encodeURIComponent(sub.endpoint)}`);
            if (res.data?.found) {
                notifyDzikirDaily.value = !!res.data.notify_dzikir_daily;
                notifyPrayerTimes.value = !!res.data.notify_prayer_times;
                notifySedekahSubuh.value = !!res.data.notify_sedekah_subuh;
                notifyFridayKahfi.value = !!res.data.notify_friday_kahfi;
                notifyFastingSunnah.value = !!res.data.notify_fasting_sunnah;
            }
        }
    } catch {
        // Ignore silent failure
    }
}

async function enableAndSyncPush() {
    if (!pushSupported.value || !vapidPublicKey.value) return;
    savingPref.value = true;
    prefStatus.value = '';
    try {
        const perm = await Notification.requestPermission();
        if (perm !== 'granted') {
            prefStatus.value = 'Izin notifikasi browser ditolak. Aktifkan di pengaturan browser.';
            return;
        }
        const reg = await navigator.serviceWorker.ready;
        let sub = await reg.pushManager.getSubscription();
        if (!sub) {
            sub = await reg.pushManager.subscribe({
                userVisibleOnly: true,
                applicationServerKey: urlBase64ToUint8Array(vapidPublicKey.value),
            });
            const json = sub.toJSON();
            await axios.post('/push/subscribe', {
                endpoint: json.endpoint,
                keys: json.keys,
            });
        }
        pushEndpoint.value = sub.endpoint;
        await savePushPreferences(true);
    } catch {
        prefStatus.value = 'Gagal menghubungkan notifikasi perangkat.';
    } finally {
        savingPref.value = false;
    }
}

async function savePushPreferences(showMsg = true) {
    if (!pushEndpoint.value) {
        await enableAndSyncPush();
        return;
    }
    savingPref.value = true;
    try {
        await axios.post('/api/push/preferences', {
            endpoint: pushEndpoint.value,
            notify_dzikir_daily: notifyDzikirDaily.value,
            notify_prayer_times: notifyPrayerTimes.value,
            notify_sedekah_subuh: notifySedekahSubuh.value,
            notify_friday_kahfi: notifyFridayKahfi.value,
            notify_fasting_sunnah: notifyFastingSunnah.value,
            city_id: selectedCityId.value,
        });
        if (showMsg) {
            prefStatus.value = 'Preferensi pengingat Sholat & Dzikir harian berhasil disimpan!';
        }
    } catch {
        if (showMsg) {
            prefStatus.value = 'Gagal menyimpan preferensi. Coba aktifkan ulang notifikasi.';
        }
    } finally {
        savingPref.value = false;
    }
}

// ==================== 2. AL-QUR'AN DIGITAL 30 JUZ (QuranReaderSection.vue) ====================
function jumpToQuranSurah(nomor) {
    activeTab.value = 'quran';
    quranReaderRef.value?.openSurah(nomor);
}

// ==================== 3. TARGET HAFALAN JUZ 30 & HADITS ====================
const juz30List = [
    { nomor: 78, nama: 'An-Naba', ayat: 40 },
    { nomor: 79, nama: "An-Nazi'at", ayat: 46 },
    { nomor: 80, nama: 'Abasa', ayat: 42 },
    { nomor: 81, nama: 'At-Takwir', ayat: 29 },
    { nomor: 82, nama: 'Al-Infitar', ayat: 19 },
    { nomor: 83, nama: 'Al-Mutaffifin', ayat: 36 },
    { nomor: 84, nama: 'Al-Insyiqaq', ayat: 25 },
    { nomor: 85, nama: 'Al-Buruj', ayat: 22 },
    { nomor: 86, nama: 'At-Tariq', ayat: 17 },
    { nomor: 87, nama: "Al-A'la", ayat: 19 },
    { nomor: 88, nama: 'Al-Gasyiyah', ayat: 26 },
    { nomor: 89, nama: 'Al-Fajr', ayat: 30 },
    { nomor: 90, nama: 'Al-Balad', ayat: 20 },
    { nomor: 91, nama: 'Asy-Syams', ayat: 15 },
    { nomor: 92, nama: 'Al-Lail', ayat: 21 },
    { nomor: 93, nama: 'Ad-Duha', ayat: 11 },
    { nomor: 94, nama: 'Asy-Syarh', ayat: 8 },
    { nomor: 95, nama: 'At-Tin', ayat: 8 },
    { nomor: 96, nama: "Al-'Alaq", ayat: 19 },
    { nomor: 97, nama: 'Al-Qadr', ayat: 5 },
    { nomor: 98, nama: 'Al-Bayyinah', ayat: 8 },
    { nomor: 99, nama: 'Az-Zalzalah', ayat: 8 },
    { nomor: 100, nama: "Al-'Adiyat", ayat: 11 },
    { nomor: 101, nama: "Al-Qari'ah", ayat: 11 },
    { nomor: 102, nama: 'At-Takasur', ayat: 8 },
    { nomor: 103, nama: "Al-'Asr", ayat: 3 },
    { nomor: 104, nama: 'Al-Humazah', ayat: 9 },
    { nomor: 105, nama: 'Al-Fil', ayat: 5 },
    { nomor: 106, nama: 'Quraisy', ayat: 4 },
    { nomor: 107, nama: "Al-Ma'un", ayat: 7 },
    { nomor: 108, nama: 'Al-Kausar', ayat: 3 },
    { nomor: 109, nama: 'Al-Kafirun', ayat: 6 },
    { nomor: 110, nama: 'An-Nasr', ayat: 3 },
    { nomor: 111, nama: 'Al-Lahab', ayat: 5 },
    { nomor: 112, nama: 'Al-Ikhlas', ayat: 4 },
    { nomor: 113, nama: 'Al-Falaq', ayat: 5 },
    { nomor: 114, nama: 'An-Nas', ayat: 6 },
];

const hafalanTab = ref('juz30'); // juz30 | hadits
const juz30Progress = ref({}); // { [nomor]: 'belum' | 'proses' | 'murojaah' | 'mutqin' }
const hadithProgress = ref({}); // { [id]: boolean }

const juz30MutqinCount = computed(() =>
    Object.values(juz30Progress.value).filter((v) => v === 'mutqin').length
);
const juz30ProgressPct = computed(() => Math.round((juz30MutqinCount.value / juz30List.length) * 100));
const hadithMemorizedCount = computed(() =>
    Object.values(hadithProgress.value).filter(Boolean).length
);

function setSurahStatus(nomor, status) {
    juz30Progress.value = { ...juz30Progress.value, [nomor]: status };
    localStorage.setItem('laz_hafalan_juz30', JSON.stringify(juz30Progress.value));
}

function toggleHadithMemorized(id) {
    hadithProgress.value = { ...hadithProgress.value, [id]: !hadithProgress.value[id] };
    localStorage.setItem('laz_hafalan_hadits', JSON.stringify(hadithProgress.value));
}

// ==================== 4. DZIKIR PAGI & PETANG + TASBIH COUNTER ====================
const dzikirPeriod = ref('pagi'); // pagi | petang
const dzikirCounts = ref({});

const dzikirItems = [
    {
        id: 'ayat-kursi',
        periods: ['pagi', 'petang'],
        title: 'Ayat Kursi (QS. Al-Baqarah: 255)',
        target: 1,
        arab: 'اَللّٰهُ لَآ اِلٰهَ اِلَّا هُوَۚ اَلْحَيُّ الْقَيُّوْمُ ەۚ لَا تَأْخُذُهٗ سِنَةٌ وَّلَا نَوْمٌۗ لَهٗ مَا فِى السَّمٰوٰتِ وَمَا فِى الْاَرْضِۗ',
        latin: "Allāhu lā ilāha illā huw, al-ḥayyul-qayyūm, lā ta'khużuhū sinatuw wa lā naum...",
        meaning: 'Allah, tidak ada tuhan selain Dia. Yang Mahahidup, Yang terus menerus mengurus makhluk-Nya, tidak mengantuk dan tidak tidur.',
        fadhilah: 'Siapa yang membacanya di waktu pagi akan dilindungi dari gangguan jin hingga petang, dan sebaliknya.',
    },
    {
        id: 'muawwidzat',
        periods: ['pagi', 'petang'],
        title: 'Surat Al-Ikhlas, Al-Falaq & An-Nas',
        target: 3,
        arab: 'قُلْ هُوَ اللّٰهُ اَحَدٌ ۚ اَللّٰهُ الصَّمَدُ ۚ لَمْ يَلِدْ وَلَمْ يُوْلَدْ ۙ وَلَمْ يَكُنْ لَّهٗ كُفُوًا اَحَدٌ',
        latin: 'Qul huwallāhu aḥad, Allāhuṣ-ṣamad, lam yalid wa lam yūlad, wa lam yakul lahū kufuwan aḥad.',
        meaning: 'Katakanlah (Muhammad): Dialah Allah Yang Maha Esa. Allah tempat bergantung segala sesuatu.',
        fadhilah: 'Membaca masing-masing 3x di waktu pagi dan petang mencukupimu dari segala sesuatu (HR. Abu Dawud & Tirmidzi).',
    },
    {
        id: 'sayyidul-istighfar',
        periods: ['pagi', 'petang'],
        title: 'Sayyidul Istighfar',
        target: 1,
        arab: 'اَللّٰهُمَّ أَنْتَ رَبِّيْ لَا إِلٰهَ إِلَّا أَنْتَ خَلَقْتَنِيْ وَأَنَا عَبْدُكَ وَأَنَا عَلَى عَهْدِكَ وَوَعْدِكَ مَا اسْتَطَعْتُ',
        latin: "Allāhumma anta rabbī lā ilāha illā anta khalaqtanī wa ana 'abduka wa ana 'alā 'ahdika wa wa'dika mastaṭa'tu, a'ūżu bika min syarri mā ṣana'tu, abū'u laka bini'matika 'alayya wa abū'u biżambī fagfir lī fa innahū lā yagfiruż-żunūba illā anta.",
        meaning: 'Ya Allah, Engkau adalah Tuhanku, tiada tuhan selain Engkau. Engkau yang menciptakanku dan aku hamba-Mu. Aku memohon ampunan-Mu karena sesungguhnya tiada yang mengampuni dosa selain Engkau.',
        fadhilah: 'Barangsiapa membacanya dengan yakin di pagi/petang hari lalu wafat hari itu, ia termasuk ahli surga (HR. Bukhari).',
    },
    {
        id: 'pagi-ashbahna',
        periods: ['pagi'],
        title: 'Dzikir Pagi: Ashbahnaa wa Ashbahal Mulku Lillah',
        target: 1,
        arab: 'أَصْبَحْنَا وَأَصْبَحَ الْمُلْكُ لِلّٰهِ، وَالْحَمْدُ لِلّٰهِ، لَا إِلٰهَ إِلَّا اللّٰهُ وَحْدَهُ لَا شَرِيْكَ لَهُ، لَهُ الْمُلْكُ وَلَهُ الْحَمْدُ وَهُوَ عَلَى كُلِّ شَيْءٍ قَدِيْرٌ',
        latin: 'Aṣbaḥnā wa aṣbaḥal-mulku lillāh, wal-ḥamdu lillāh, lā ilāha illallāhu waḥdahū lā syarīka lah, lahul-mulku wa lahul-ḥamdu wa huwa alā kulli syai-in qadīr.',
        meaning: 'Kami telah memasuki waktu pagi dan kerajaan hanya milik Allah, segala puji bagi Allah. Tidak ada tuhan selain Allah Yang Maha Esa.',
        fadhilah: 'Memohon kebaikan hari ini dan perlindungan dari keburukannya (HR. Muslim).',
    },
    {
        id: 'petang-amsaina',
        periods: ['petang'],
        title: 'Dzikir Petang: Amsainaa wa Amsal Mulku Lillah',
        target: 1,
        arab: 'أَمْسَيْنَا وَأَمْسَى الْمُلْكُ لِلّٰهِ، وَالْحَمْدُ لِلّٰهِ، لَا إِلٰهَ إِلَّا اللّٰهُ وَحْدَهُ لَا شَرِيْكَ لَهُ، لَهُ الْمُلْكُ وَلَهُ الْحَمْدُ وَهُوَ عَلَى كُلِّ شَيْءٍ قَدِيْرٌ',
        latin: 'Amsainā wa amsal-mulku lillāh, wal-ḥamdu lillāh, lā ilāha illallāhu waḥdahū lā syarīka lah, lahul-mulku wa lahul-ḥamdu wa huwa alā kulli syai-in qadīr.',
        meaning: 'Kami telah memasuki waktu petang dan kerajaan hanya milik Allah, segala puji bagi Allah.',
        fadhilah: 'Memohon kebaikan malam ini dan perlindungan dari keburukannya (HR. Muslim).',
    },
    {
        id: 'bismillah-la-yadhurru',
        periods: ['pagi', 'petang'],
        title: 'Perlindungan Dari Segala Bahaya',
        target: 3,
        arab: 'بِسْمِ اللّٰهِ الَّذِيْ لَا يَضُرُّ مَعَ اسْمِهِ شَيْءٌ فِي الْأَرْضِ وَلَا فِي السَّمَاءِ وَهُوَ السَّمِيْعُ الْعَلِيْمُ',
        latin: 'Bismillāhillażī lā yaḍurru ma’asmihī syai-un fil-arḍi wa lā fis-samā-i wa huwas-samī’ul-‘alīm.',
        meaning: 'Dengan nama Allah yang bila disebut, segala sesuatu di bumi dan langit tidak akan berbahaya. Dialah Yang Maha Mendengar lagi Maha Mengetahui.',
        fadhilah: 'Dibaca 3x pagi & petang, tidak akan ada sesuatu pun yang membahayakannya (HR. Abu Dawud & Tirmidzi).',
    },
    {
        id: 'hasbiyallah',
        periods: ['pagi', 'petang'],
        title: 'Hasbiyallah (Cukuplah Allah Bagiku)',
        target: 7,
        arab: 'حَسْبِيَ اللّٰهُ لَا إِلٰهَ إِلَّا هُوَ عَلَيْهِ تَوَكَّلْتُ وَهُوَ رَبُّ الْعَرْشِ الْعَظِيْمِ',
        latin: 'Ḥasbiyallāhu lā ilāha illā huwa ‘alaihi tawakkaltu wa huwa rabbul-‘arsyil-‘aẓīm.',
        meaning: 'Cukuplah Allah bagiku; tidak ada tuhan selain Dia. Hanya kepada-Nya aku bertawakal dan Dialah Tuhan pemilik Arsy yang agung.',
        fadhilah: 'Dibaca 7x pagi & petang, Allah akan mencukupi urusan dunia dan akhiratnya (HR. Abu Dawud).',
    },
    {
        id: 'tasbih-subhanallah',
        periods: ['pagi', 'petang'],
        title: 'Subhanallahi wa Bihamdihi',
        target: 100,
        arab: 'سُبْحَانَ اللّٰهِ وَبِحَمْدِهِ',
        latin: 'Subḥānallāhi wa biḥamdih.',
        meaning: 'Mahasuci Allah dan segala puji bagi-Nya.',
        fadhilah: 'Dibaca 100x di pagi & petang hari, dihapuskan dosanya walau sebanyak buih di lautan (HR. Muslim).',
    },
];

const activeDzikirList = computed(() =>
    dzikirItems.filter((item) => item.periods.includes(dzikirPeriod.value))
);

function tapTasbih(item) {
    const key = `${dzikirPeriod.value}_${item.id}`;
    const current = dzikirCounts.value[key] || 0;
    const next = current >= item.target ? item.target : current + 1;
    dzikirCounts.value = { ...dzikirCounts.value, [key]: next };
    if (navigator?.vibrate) navigator.vibrate(25);
}

function resetTasbih(item) {
    const key = `${dzikirPeriod.value}_${item.id}`;
    dzikirCounts.value = { ...dzikirCounts.value, [key]: 0 };
}

// ==================== 5. PUSTAKA ISLAMI (E-BOOK & VIDEO) ====================
const pustakaFilter = ref('all'); // all | ebook | video
const activeVideo = ref(null);

async function openVideoModal(video) {
    activeVideo.value = video;
    try {
        await axios.post(`/api/islamic/video/${video.id}/view`);
        video.views_count = (video.views_count || 0) + 1;
    } catch {
        // Ignore silent failure
    }
}

onMounted(() => {
    clockTimer = setInterval(() => {
        nowWib.value = new Date();
    }, 1000);

    try {
        const savedCity = localStorage.getItem('laz_prayer_city_id');
        if (savedCity && savedCity !== selectedCityId.value) {
            changeCity(savedCity);
        }

        const savedJuz30 = localStorage.getItem('laz_hafalan_juz30');
        if (savedJuz30) juz30Progress.value = JSON.parse(savedJuz30);

        const savedHadiths = localStorage.getItem('laz_hafalan_hadits');
        if (savedHadiths) hadithProgress.value = JSON.parse(savedHadiths);
    } catch {
        // Ignore storage errors
    }

    // Auto set pagi/petang based on hour
    const jakartaNow = new Date(new Date().toLocaleString('en-US', { timeZone: 'Asia/Jakarta' }));
    if (jakartaNow.getHours() >= 14) {
        dzikirPeriod.value = 'petang';
    }

    loadPushState();

    // Auto-update prayer city quietly when user has already granted geolocation permission (seamless travel detection)
    if (typeof navigator !== 'undefined' && navigator.permissions?.query) {
        navigator.permissions
            .query({ name: 'geolocation' })
            .then((status) => {
                if (status.state === 'granted') {
                    detectMyLocation(true);
                }
            })
            .catch(() => {});
    }
});

onUnmounted(() => {
    if (clockTimer) clearInterval(clockTimer);
});
</script>

<template>
    <Head title="Pojok Ibadah & Pustaka Islami" />

    <PublicLayout>
        <div class="max-w-7xl mx-auto px-4 sm:px-6 lg:px-8 py-6 space-y-6">
            <!-- Hero Header -->
            <div class="relative overflow-hidden rounded-3xl bg-gradient-to-br from-blue-700 via-blue-600 to-sky-500 text-white p-6 sm:p-8 shadow-lg">
                <div class="absolute right-4 -bottom-6 opacity-15 pointer-events-none select-none">
                    <Sparkles class="w-44 h-44" />
                </div>
                <div class="relative z-10 flex flex-col lg:flex-row lg:items-center justify-between gap-6">
                    <div class="space-y-2 max-w-2xl">
                        <span class="inline-flex items-center gap-1.5 px-3 py-1 rounded-full text-xs font-bold bg-amber-400/20 text-amber-200 border border-amber-300/30">
                            <Sparkles class="w-3.5 h-3.5" />
                            Layanan Umat Gratis • Tanpa Login
                        </span>
                        <h1 class="text-2xl sm:text-3xl font-extrabold tracking-tight">
                            Pojok Ibadah &amp; Pustaka Islami
                        </h1>
                        <p class="text-sm text-sky-100 leading-relaxed">
                            Jadwal Sholat &amp; Imsakiyah akurat Kemenag, Al-Qur'an 30 Juz berserta audio murottal, pelacak target hafalan Juz 30 &amp; Hadits, Dzikir Pagi/Petang, serta E-Book &amp; Video Tausyiah.
                        </p>
                    </div>

                    <!-- Next Prayer Live Countdown Card -->
                    <div class="bg-white/15 backdrop-blur-md border border-white/25 rounded-2xl p-4 sm:p-5 min-w-[250px] shrink-0">
                        <div class="flex items-center justify-between gap-2 text-xs text-sky-100 font-semibold">
                            <button
                                type="button"
                                @click="detectMyLocation(false)"
                                :disabled="detectingLocation"
                                title="Klik untuk menyesuaikan wilayah sesuai lokasi GPS Anda sekarang"
                                class="inline-flex items-center gap-1 hover:text-amber-200 transition cursor-pointer text-left"
                            >
                                <MapPin class="w-3.5 h-3.5 text-amber-300 shrink-0" />
                                <span class="underline decoration-dotted underline-offset-2">{{ currentSchedule?.lokasi || 'KAB. CILACAP' }}</span>
                                <LocateFixed :class="['w-3.5 h-3.5 ml-0.5 text-sky-200', detectingLocation ? 'animate-spin' : '']" />
                            </button>
                            <span>{{ activeTimezoneLabel }}</span>
                        </div>
                        <div class="mt-2 flex items-baseline justify-between gap-4">
                            <div>
                                <p class="text-xs text-sky-100">Menuju {{ nextPrayerInfo.label }}</p>
                                <p class="text-2xl font-extrabold tracking-tight text-amber-300 font-mono">
                                    {{ nextPrayerInfo.countdown }}
                                </p>
                            </div>
                            <div class="text-right">
                                <p class="text-xs text-sky-100">Pukul</p>
                                <p class="text-lg font-extrabold">{{ nextPrayerInfo.time }}</p>
                            </div>
                        </div>
                    </div>
                </div>

                <!-- Daily Hadith Highlight Strip -->
                <div v-if="dailyHadith" class="relative z-10 mt-5 pt-4 border-t border-white/20 flex flex-col sm:flex-row sm:items-center justify-between gap-3 text-xs">
                    <div class="space-y-0.5">
                        <span class="font-bold text-amber-300">✨ Hadits Hari Ini ({{ dailyHadith.title }}):</span>
                        <p class="text-sky-50 italic">"{{ dailyHadith.translation }}" — <span class="font-semibold not-italic">{{ dailyHadith.narrator }}</span></p>
                    </div>
                    <button
                        type="button"
                        @click="activeTab = 'hafalan'; hafalanTab = 'hadits'"
                        class="self-start sm:self-center shrink-0 px-3 py-1.5 rounded-xl bg-white/20 hover:bg-white/30 font-bold transition"
                    >
                        Hafalkan Hadits →
                    </button>
                </div>
            </div>

            <!-- Main Feature Tabs -->
            <div class="flex items-center gap-2 overflow-x-auto pb-1">
                <button
                    type="button"
                    @click="activeTab = 'sholat'"
                    :class="
                        activeTab === 'sholat'
                            ? 'inline-flex items-center gap-2 px-4 py-2.5 rounded-2xl text-xs sm:text-sm font-bold whitespace-nowrap cursor-pointer border bg-blue-600 text-white border-blue-600 shadow-xs focus:outline-none focus-visible:ring-2 focus-visible:ring-blue-400'
                            : 'inline-flex items-center gap-2 px-4 py-2.5 rounded-2xl text-xs sm:text-sm font-bold whitespace-nowrap cursor-pointer border bg-white dark:bg-slate-900 text-slate-700 dark:text-slate-200 border-slate-200 dark:border-slate-800 hover:border-blue-400 focus:outline-none focus-visible:ring-2 focus-visible:ring-blue-400'
                    "
                >
                    <Clock class="w-4 h-4" />
                    Sholat &amp; Imsakiyah
                </button>
                <button
                    type="button"
                    @click="activeTab = 'quran'"
                    :class="
                        activeTab === 'quran'
                            ? 'inline-flex items-center gap-2 px-4 py-2.5 rounded-2xl text-xs sm:text-sm font-bold whitespace-nowrap cursor-pointer border bg-blue-600 text-white border-blue-600 shadow-xs focus:outline-none focus-visible:ring-2 focus-visible:ring-blue-400'
                            : 'inline-flex items-center gap-2 px-4 py-2.5 rounded-2xl text-xs sm:text-sm font-bold whitespace-nowrap cursor-pointer border bg-white dark:bg-slate-900 text-slate-700 dark:text-slate-200 border-slate-200 dark:border-slate-800 hover:border-blue-400 focus:outline-none focus-visible:ring-2 focus-visible:ring-blue-400'
                    "
                >
                    <BookOpen class="w-4 h-4" />
                    Al-Qur'an 30 Juz
                </button>
                <button
                    type="button"
                    @click="activeTab = 'hafalan'"
                    :class="
                        activeTab === 'hafalan'
                            ? 'inline-flex items-center gap-2 px-4 py-2.5 rounded-2xl text-xs sm:text-sm font-bold whitespace-nowrap cursor-pointer border bg-blue-600 text-white border-blue-600 shadow-xs focus:outline-none focus-visible:ring-2 focus-visible:ring-blue-400'
                            : 'inline-flex items-center gap-2 px-4 py-2.5 rounded-2xl text-xs sm:text-sm font-bold whitespace-nowrap cursor-pointer border bg-white dark:bg-slate-900 text-slate-700 dark:text-slate-200 border-slate-200 dark:border-slate-800 hover:border-blue-400 focus:outline-none focus-visible:ring-2 focus-visible:ring-blue-400'
                    "
                >
                    <Award class="w-4 h-4" />
                    Hafalan &amp; Murojaah
                </button>
                <button
                    type="button"
                    @click="activeTab = 'dzikir'"
                    :class="
                        activeTab === 'dzikir'
                            ? 'inline-flex items-center gap-2 px-4 py-2.5 rounded-2xl text-xs sm:text-sm font-bold whitespace-nowrap cursor-pointer border bg-blue-600 text-white border-blue-600 shadow-xs focus:outline-none focus-visible:ring-2 focus-visible:ring-blue-400'
                            : 'inline-flex items-center gap-2 px-4 py-2.5 rounded-2xl text-xs sm:text-sm font-bold whitespace-nowrap cursor-pointer border bg-white dark:bg-slate-900 text-slate-700 dark:text-slate-200 border-slate-200 dark:border-slate-800 hover:border-blue-400 focus:outline-none focus-visible:ring-2 focus-visible:ring-blue-400'
                    "
                >
                    <Sun class="w-4 h-4" />
                    Dzikir &amp; Doa
                </button>
                <button
                    type="button"
                    @click="activeTab = 'kiblat'"
                    :class="
                        activeTab === 'kiblat'
                            ? 'inline-flex items-center gap-2 px-4 py-2.5 rounded-2xl text-xs sm:text-sm font-bold whitespace-nowrap cursor-pointer border bg-blue-600 text-white border-blue-600 shadow-xs focus:outline-none focus-visible:ring-2 focus-visible:ring-blue-400'
                            : 'inline-flex items-center gap-2 px-4 py-2.5 rounded-2xl text-xs sm:text-sm font-bold whitespace-nowrap cursor-pointer border bg-white dark:bg-slate-900 text-slate-700 dark:text-slate-200 border-slate-200 dark:border-slate-800 hover:border-blue-400 focus:outline-none focus-visible:ring-2 focus-visible:ring-blue-400'
                    "
                >
                    <Compass class="w-4 h-4" />
                    Kiblat &amp; Hijriyah
                </button>
                <button
                    type="button"
                    @click="activeTab = 'pustaka'"
                    :class="
                        activeTab === 'pustaka'
                            ? 'inline-flex items-center gap-2 px-4 py-2.5 rounded-2xl text-xs sm:text-sm font-bold whitespace-nowrap cursor-pointer border bg-blue-600 text-white border-blue-600 shadow-xs focus:outline-none focus-visible:ring-2 focus-visible:ring-blue-400'
                            : 'inline-flex items-center gap-2 px-4 py-2.5 rounded-2xl text-xs sm:text-sm font-bold whitespace-nowrap cursor-pointer border bg-white dark:bg-slate-900 text-slate-700 dark:text-slate-200 border-slate-200 dark:border-slate-800 hover:border-blue-400 focus:outline-none focus-visible:ring-2 focus-visible:ring-blue-400'
                    "
                >
                    <Library class="w-4 h-4" />
                    E-Book &amp; Tausyiah
                </button>
            </div>

            <!-- ==================== TAB 1: SHOLAT & IMSAKIYAH ==================== -->
            <section v-show="activeTab === 'sholat'" class="space-y-6">
                <div class="grid grid-cols-1 lg:grid-cols-3 gap-6">
                    <!-- Prayer Grid -->
                    <div class="lg:col-span-2 bg-white dark:bg-slate-900 rounded-3xl border border-slate-200 dark:border-slate-800 p-5 sm:p-6 shadow-xs space-y-5">
                        <div class="flex flex-col sm:flex-row sm:items-center justify-between gap-4">
                            <div>
                                <h2 class="text-lg font-extrabold text-slate-900 dark:text-white">
                                    Jadwal Sholat &amp; Imsakiyah Hari Ini
                                </h2>
                                <p class="text-xs text-slate-500 dark:text-slate-400">
                                    {{ currentSchedule?.jadwal?.tanggal || currentSchedule?.date }} • Sumber: Kemenag RI ({{ currentSchedule?.lokasi }})
                                </p>
                            </div>
                            <div class="flex flex-wrap items-center gap-2">
                                <button
                                    type="button"
                                    @click="detectMyLocation(false)"
                                    :disabled="detectingLocation"
                                    class="inline-flex items-center gap-1.5 px-3 py-2 rounded-xl bg-sky-50 dark:bg-sky-950/50 border border-sky-200 dark:border-sky-800 text-blue-700 dark:text-sky-300 hover:bg-sky-100 text-xs font-bold transition cursor-pointer disabled:opacity-60"
                                >
                                    <LocateFixed :class="['w-3.5 h-3.5', detectingLocation ? 'animate-spin' : '']" />
                                    <span>{{ detectingLocation ? 'Mencari...' : 'Lokasi Saya (GPS)' }}</span>
                                </button>
                                <input
                                    v-model="citySearch"
                                    type="text"
                                    placeholder="Cari kab/kota..."
                                    class="w-32 sm:w-36 px-3 py-2 text-xs rounded-xl border border-slate-200 dark:border-slate-700 bg-slate-50 dark:bg-slate-800 text-slate-800 dark:text-slate-100"
                                />
                                <select
                                    :value="selectedCityId"
                                    @change="changeCity($event.target.value)"
                                    :disabled="loadingCity"
                                    class="px-3 py-2 text-xs font-semibold rounded-xl border border-slate-200 dark:border-slate-700 bg-white dark:bg-slate-800 text-slate-800 dark:text-slate-100 max-w-[170px]"
                                >
                                    <option v-for="c in filteredCities" :key="c.id" :value="c.id">
                                        {{ c.lokasi }}
                                    </option>
                                </select>
                            </div>
                        </div>

                        <p v-if="locationNotice" class="text-xs font-semibold text-blue-700 dark:text-sky-300 bg-sky-50 dark:bg-sky-950/40 px-3.5 py-2 rounded-xl border border-sky-200/80 dark:border-sky-800/50">
                            {{ locationNotice }}
                        </p>

                        <div class="grid grid-cols-2 sm:grid-cols-4 gap-3">
                            <div
                                v-for="p in prayerEntries"
                                :key="p.key"
                                :class="[
                                    'rounded-2xl p-4 border transition',
                                    nextPrayerInfo.key === p.key
                                        ? 'bg-blue-600 text-white border-blue-600 shadow-md ring-2 ring-amber-400/50'
                                        : p.highlight
                                            ? 'bg-amber-50/70 dark:bg-amber-950/20 border-amber-200 dark:border-amber-800/50 text-slate-900 dark:text-white'
                                            : 'bg-slate-50 dark:bg-slate-800/70 border-slate-200/80 dark:border-slate-800 text-slate-900 dark:text-white',
                                ]"
                            >
                                <div class="flex items-center justify-between text-xs font-bold opacity-80">
                                    <span>{{ p.label }}</span>
                                    <span v-if="nextPrayerInfo.key === p.key" class="px-1.5 py-0.5 rounded-full bg-amber-400 text-slate-950 text-[10px]">
                                        Berikutnya
                                    </span>
                                </div>
                                <p class="mt-2 text-2xl font-extrabold font-mono tracking-tight">
                                    {{ p.time }}
                                </p>
                            </div>
                        </div>
                    </div>

                    <!-- Auto Reminder Web Push Preferences Card -->
                    <div class="bg-white dark:bg-slate-900 rounded-3xl border border-slate-200 dark:border-slate-800 p-5 sm:p-6 shadow-xs space-y-4">
                        <div class="flex items-center gap-3">
                            <div class="w-11 h-11 rounded-2xl bg-blue-100 dark:bg-blue-900/50 text-blue-600 dark:text-sky-400 flex items-center justify-center shrink-0">
                                <BellRing class="w-5 h-5" />
                            </div>
                            <div>
                                <h3 class="font-extrabold text-sm text-slate-900 dark:text-white">
                                    Pengingat Otomatis (Push Notif)
                                </h3>
                                <p class="text-xs text-slate-500 dark:text-slate-400">
                                    Dikirim otomatis ke perangkat ini
                                </p>
                            </div>
                        </div>

                        <div class="space-y-3 pt-1">
                            <label class="flex items-start gap-3 p-3 rounded-2xl bg-slate-50 dark:bg-slate-800/70 border border-slate-200 dark:border-slate-700 cursor-pointer">
                                <input v-model="notifyPrayerTimes" type="checkbox" class="mt-0.5 rounded text-blue-600" />
                                <div class="text-xs">
                                    <span class="font-bold text-slate-800 dark:text-slate-100 block">Pengingat Adzan &amp; Imsakiyah</span>
                                    <span class="text-slate-500 dark:text-slate-400">Notifikasi saat masuk Imsak, Subuh, Dzuhur, Ashar, Maghrib &amp; Isya.</span>
                                </div>
                            </label>

                            <label class="flex items-start gap-3 p-3 rounded-2xl bg-slate-50 dark:bg-slate-800/70 border border-slate-200 dark:border-slate-700 cursor-pointer">
                                <input v-model="notifyDzikirDaily" type="checkbox" class="mt-0.5 rounded text-blue-600" />
                                <div class="text-xs">
                                    <span class="font-bold text-slate-800 dark:text-slate-100 block">Dzikir Pagi/Petang &amp; Hadits Harian</span>
                                    <span class="text-slate-500 dark:text-slate-400">Pengingat rutin pukul 05:30 WIB &amp; 16:00 WIB disertai kutipan Hadits harian.</span>
                                </div>
                            </label>

                            <label class="flex items-start gap-3 p-3 rounded-2xl bg-slate-50 dark:bg-slate-800/70 border border-slate-200 dark:border-slate-700 cursor-pointer">
                                <input v-model="notifySedekahSubuh" type="checkbox" class="mt-0.5 rounded text-blue-600" />
                                <div class="text-xs">
                                    <span class="font-bold text-slate-800 dark:text-slate-100 block">Pengingat Sedekah Subuh (04:45 WIB)</span>
                                    <span class="text-slate-500 dark:text-slate-400">Motivasi harian memulai pagi dengan sedekah terbaik.</span>
                                </div>
                            </label>

                            <label class="flex items-start gap-3 p-3 rounded-2xl bg-slate-50 dark:bg-slate-800/70 border border-slate-200 dark:border-slate-700 cursor-pointer">
                                <input v-model="notifyFridayKahfi" type="checkbox" class="mt-0.5 rounded text-blue-600" />
                                <div class="text-xs">
                                    <span class="font-bold text-slate-800 dark:text-slate-100 block">Pengingat Jumat Berkah &amp; Al-Kahfi (06:15 WIB)</span>
                                    <span class="text-slate-500 dark:text-slate-400">Ajakan rutin membaca Surat Al-Kahfi &amp; sedekah hari Jumat.</span>
                                </div>
                            </label>

                            <label class="flex items-start gap-3 p-3 rounded-2xl bg-slate-50 dark:bg-slate-800/70 border border-slate-200 dark:border-slate-700 cursor-pointer">
                                <input v-model="notifyFastingSunnah" type="checkbox" class="mt-0.5 rounded text-blue-600" />
                                <div class="text-xs">
                                    <span class="font-bold text-slate-800 dark:text-slate-100 block">Pengingat Puasa Sunnah Senin–Kamis</span>
                                    <span class="text-slate-500 dark:text-slate-400">Notifikasi pengingat sahur &amp; niat malam sebelum hari puasa.</span>
                                </div>
                            </label>
                        </div>

                        <button
                            type="button"
                            @click="savePushPreferences(true)"
                            :disabled="savingPref"
                            class="w-full py-2.5 px-4 rounded-xl bg-blue-600 hover:bg-blue-700 text-white text-xs font-bold flex items-center justify-center gap-2 transition disabled:opacity-60"
                        >
                            <Bell class="w-4 h-4" />
                            {{ pushEndpoint ? 'Simpan Pengingat Perangkat' : 'Aktifkan Notif & Simpan Pengingat' }}
                        </button>

                        <p v-if="prefStatus" class="text-xs font-semibold text-blue-700 dark:text-sky-300 bg-blue-50 dark:bg-blue-950/40 p-3 rounded-xl">
                            {{ prefStatus }}
                        </p>
                    </div>
                </div>
            </section>

            <!-- ==================== TAB 2: AL-QUR'AN 30 JUZ ==================== -->
            <section v-show="activeTab === 'quran'">
                <QuranReaderSection ref="quranReaderRef" :surahs="surahs" />
            </section>

            <!-- ==================== TAB KIBLAT & HIJRIYAH ==================== -->
            <section v-show="activeTab === 'kiblat'">
                <QiblaAndHijriSection :city-name="currentSchedule?.lokasi || 'KAB. CILACAP'" />
            </section>

            <!-- ==================== TAB 3: HAFALAN JUZ 30 & HADITS ==================== -->
            <section v-show="activeTab === 'hafalan'" class="space-y-5">
                <div class="flex items-center gap-2">
                    <button
                        type="button"
                        @click="hafalanTab = 'juz30'"
                        :class="[
                            'px-4 py-2 rounded-xl text-xs font-bold border transition',
                            hafalanTab === 'juz30'
                                ? 'bg-blue-600 text-white border-blue-600'
                                : 'bg-white dark:bg-slate-900 text-slate-700 dark:text-slate-300 border-slate-200 dark:border-slate-800',
                        ]"
                    >
                        Target Hafalan &amp; Murojaah Juz 30 ({{ juz30MutqinCount }}/{{ juz30List.length }})
                    </button>
                    <button
                        type="button"
                        @click="hafalanTab = 'hadits'"
                        :class="[
                            'px-4 py-2 rounded-xl text-xs font-bold border transition',
                            hafalanTab === 'hadits'
                                ? 'bg-blue-600 text-white border-blue-600'
                                : 'bg-white dark:bg-slate-900 text-slate-700 dark:text-slate-300 border-slate-200 dark:border-slate-800',
                        ]"
                    >
                        Hafalan Hadits Pilihan ({{ hadithMemorizedCount }}/{{ hadiths?.length || 0 }})
                    </button>
                </div>

                <!-- Juz 30 Tracker -->
                <div v-if="hafalanTab === 'juz30'" class="space-y-4">
                    <div class="bg-white dark:bg-slate-900 rounded-2xl border border-slate-200 dark:border-slate-800 p-5 space-y-2">
                        <div class="flex items-center justify-between text-xs font-bold">
                            <span class="text-slate-700 dark:text-slate-200">Progres Hafalan Juz 30 (Mutqin / Lancar)</span>
                            <span class="text-blue-600 dark:text-sky-400">{{ juz30ProgressPct }}%</span>
                        </div>
                        <div class="h-2.5 bg-slate-100 dark:bg-slate-800 rounded-full overflow-hidden">
                            <div class="h-full bg-gradient-to-r from-blue-600 to-emerald-500 transition-all duration-300" :style="{ width: `${juz30ProgressPct}%` }"></div>
                        </div>
                        <p class="text-[11px] text-slate-500 dark:text-slate-400">
                            Progres disimpan otomatis di perangkat ini untuk membantu jadwal murojaah harian Anda.
                        </p>
                    </div>

                    <div class="grid grid-cols-1 sm:grid-cols-2 lg:grid-cols-3 gap-3">
                        <div
                            v-for="item in juz30List"
                            :key="item.nomor"
                            class="p-4 rounded-2xl bg-white dark:bg-slate-900 border border-slate-200 dark:border-slate-800 space-y-3"
                        >
                            <div class="flex items-center justify-between">
                                <div>
                                    <p class="font-extrabold text-sm text-slate-900 dark:text-white">
                                        {{ item.nomor }}. {{ item.nama }}
                                    </p>
                                    <p class="text-[11px] text-slate-500 dark:text-slate-400">{{ item.ayat }} Ayat</p>
                                </div>
                                <button
                                    type="button"
                                    @click="jumpToQuranSurah(item.nomor)"
                                    class="text-[11px] font-bold text-blue-600 dark:text-sky-400 hover:underline cursor-pointer"
                                >
                                    Baca →
                                </button>
                            </div>

                            <div class="grid grid-cols-3 gap-1.5 text-[11px] font-bold">
                                <button
                                    type="button"
                                    @click="setSurahStatus(item.nomor, 'proses')"
                                    :class="[
                                        'py-1.5 rounded-lg border transition',
                                        juz30Progress[item.nomor] === 'proses'
                                            ? 'bg-amber-500 text-slate-950 border-amber-500'
                                            : 'bg-slate-50 dark:bg-slate-800 text-slate-600 dark:text-slate-300 border-slate-200 dark:border-slate-700',
                                    ]"
                                >
                                    Menghafal
                                </button>
                                <button
                                    type="button"
                                    @click="setSurahStatus(item.nomor, 'murojaah')"
                                    :class="[
                                        'py-1.5 rounded-lg border transition',
                                        juz30Progress[item.nomor] === 'murojaah'
                                            ? 'bg-blue-600 text-white border-blue-600'
                                            : 'bg-slate-50 dark:bg-slate-800 text-slate-600 dark:text-slate-300 border-slate-200 dark:border-slate-700',
                                    ]"
                                >
                                    Murojaah
                                </button>
                                <button
                                    type="button"
                                    @click="setSurahStatus(item.nomor, 'mutqin')"
                                    :class="[
                                        'py-1.5 rounded-lg border transition',
                                        juz30Progress[item.nomor] === 'mutqin'
                                            ? 'bg-emerald-600 text-white border-emerald-600'
                                            : 'bg-slate-50 dark:bg-slate-800 text-slate-600 dark:text-slate-300 border-slate-200 dark:border-slate-700',
                                    ]"
                                >
                                    ✓ Hafal
                                </button>
                            </div>
                        </div>
                    </div>
                </div>

                <!-- Hadits Hafalan -->
                <div v-else class="grid grid-cols-1 md:grid-cols-2 gap-4">
                    <div
                        v-for="h in hadiths"
                        :key="h.id"
                        :class="[
                            'p-5 rounded-2xl border transition space-y-3',
                            hadithProgress[h.id]
                                ? 'bg-emerald-50/60 dark:bg-emerald-950/20 border-emerald-300 dark:border-emerald-700'
                                : 'bg-white dark:bg-slate-900 border-slate-200 dark:border-slate-800',
                        ]"
                    >
                        <div class="flex items-start justify-between gap-3">
                            <div>
                                <span class="px-2.5 py-0.5 rounded-full text-[10px] font-bold bg-blue-100 dark:bg-blue-900/50 text-blue-700 dark:text-sky-300">
                                    {{ h.category }}
                                </span>
                                <h3 class="mt-1.5 font-extrabold text-base text-slate-900 dark:text-white">
                                    {{ h.title }}
                                </h3>
                            </div>
                            <button
                                type="button"
                                @click="toggleHadithMemorized(h.id)"
                                :class="[
                                    'px-3 py-1.5 rounded-xl text-xs font-bold inline-flex items-center gap-1.5 shrink-0 transition border',
                                    hadithProgress[h.id]
                                        ? 'bg-emerald-600 text-white border-emerald-600'
                                        : 'bg-slate-50 dark:bg-slate-800 text-slate-600 dark:text-slate-300 border-slate-200 dark:border-slate-700',
                                ]"
                            >
                                <CheckCircle2 class="w-3.5 h-3.5" />
                                {{ hadithProgress[h.id] ? 'Sudah Hafal' : 'Tandai Hafal' }}
                            </button>
                        </div>

                        <p dir="rtl" class="font-quran text-right text-2xl leading-[2.2] text-slate-900 dark:text-white bg-slate-50/70 dark:bg-slate-800/60 p-3.5 rounded-xl">
                            {{ h.arabic_text }}
                        </p>
                        <p v-if="h.latin_text" class="text-xs italic text-blue-700 dark:text-sky-300">
                            {{ h.latin_text }}
                        </p>
                        <p class="text-xs sm:text-sm text-slate-700 dark:text-slate-300 leading-relaxed">
                            "{{ h.translation }}" <span class="font-bold text-slate-900 dark:text-white">— {{ h.narrator }}</span>
                        </p>
                    </div>
                </div>
            </section>

            <!-- ==================== TAB 4: DZIKIR PAGI & PETANG ==================== -->
            <section v-show="activeTab === 'dzikir'" class="space-y-5">
                <div class="flex flex-col sm:flex-row sm:items-center justify-between gap-3">
                    <div class="flex items-center gap-2">
                        <button
                            type="button"
                            @click="dzikirPeriod = 'pagi'"
                            :class="[
                                'inline-flex items-center gap-2 px-4 py-2 rounded-xl text-xs font-bold border transition',
                                dzikirPeriod === 'pagi'
                                    ? 'bg-amber-500 text-slate-950 border-amber-500'
                                    : 'bg-white dark:bg-slate-900 text-slate-700 dark:text-slate-300 border-slate-200 dark:border-slate-800',
                            ]"
                        >
                            <Sun class="w-4 h-4" />
                            Dzikir Pagi (Ba'da Subuh)
                        </button>
                        <button
                            type="button"
                            @click="dzikirPeriod = 'petang'"
                            :class="[
                                'inline-flex items-center gap-2 px-4 py-2 rounded-xl text-xs font-bold border transition',
                                dzikirPeriod === 'petang'
                                    ? 'bg-indigo-600 text-white border-indigo-600'
                                    : 'bg-white dark:bg-slate-900 text-slate-700 dark:text-slate-300 border-slate-200 dark:border-slate-800',
                            ]"
                        >
                            <Moon class="w-4 h-4" />
                            Dzikir Petang (Ba'da Ashar)
                        </button>
                    </div>

                    <Link
                        :href="route('public.prayers')"
                        class="inline-flex items-center gap-1.5 text-xs font-bold text-blue-600 dark:text-sky-400 hover:underline"
                    >
                        Lihat Doa Harian &amp; Doa Program →
                    </Link>
                </div>

                <div class="grid grid-cols-1 lg:grid-cols-2 gap-4">
                    <div
                        v-for="d in activeDzikirList"
                        :key="d.id"
                        class="p-5 rounded-3xl bg-white dark:bg-slate-900 border border-slate-200 dark:border-slate-800 space-y-3 flex flex-col justify-between"
                    >
                        <div class="space-y-3">
                            <div class="flex items-center justify-between gap-2">
                                <h3 class="font-extrabold text-sm sm:text-base text-slate-900 dark:text-white">
                                    {{ d.title }}
                                </h3>
                                <span class="px-2.5 py-1 rounded-full text-[11px] font-bold bg-blue-50 dark:bg-blue-900/50 text-blue-700 dark:text-sky-300 shrink-0">
                                    Dibaca {{ d.target }}x
                                </span>
                            </div>
                            <p dir="rtl" class="font-quran text-right text-2xl sm:text-[26px] leading-[2.2] text-slate-900 dark:text-white bg-slate-50 dark:bg-slate-800/60 p-4 rounded-2xl">
                                {{ d.arab }}
                            </p>
                            <p class="text-xs italic text-blue-700 dark:text-sky-300">{{ d.latin }}</p>
                            <p class="text-xs sm:text-sm text-slate-700 dark:text-slate-300 leading-relaxed">
                                {{ d.meaning }}
                            </p>
                            <p class="text-[11px] text-emerald-700 dark:text-emerald-300 bg-emerald-50 dark:bg-emerald-950/30 p-2.5 rounded-xl">
                                ✨ {{ d.fadhilah }}
                            </p>
                        </div>

                        <!-- Tasbih Counter Controls -->
                        <div class="pt-3 border-t border-slate-100 dark:border-slate-800 flex items-center justify-between gap-3">
                            <button
                                type="button"
                                @click="tapTasbih(d)"
                                :class="[
                                    'flex-1 py-2.5 px-4 rounded-xl text-xs font-extrabold transition flex items-center justify-center gap-2',
                                    (dzikirCounts[`${dzikirPeriod}_${d.id}`] || 0) >= d.target
                                        ? 'bg-emerald-600 text-white'
                                        : 'bg-blue-600 hover:bg-blue-700 text-white',
                                ]"
                            >
                                <CheckCircle2 v-if="(dzikirCounts[`${dzikirPeriod}_${d.id}`] || 0) >= d.target" class="w-4 h-4" />
                                {{
                                    (dzikirCounts[`${dzikirPeriod}_${d.id}`] || 0) >= d.target
                                        ? `Selesai (${d.target}/${d.target})`
                                        : `Hitung Tasbih: ${dzikirCounts[`${dzikirPeriod}_${d.id}`] || 0} / ${d.target}`
                                }}
                            </button>
                            <button
                                type="button"
                                @click="resetTasbih(d)"
                                class="p-2.5 rounded-xl bg-slate-100 dark:bg-slate-800 text-slate-600 dark:text-slate-300 hover:bg-slate-200 transition"
                                title="Reset hitungan"
                            >
                                <RotateCcw class="w-4 h-4" />
                            </button>
                        </div>
                    </div>
                </div>
            </section>

            <!-- ==================== TAB 5: PUSTAKA E-BOOK & VIDEO TAUSYIAH ==================== -->
            <section v-show="activeTab === 'pustaka'" class="space-y-5">
                <div class="flex items-center gap-2">
                    <button
                        type="button"
                        @click="pustakaFilter = 'all'"
                        :class="[
                            'px-4 py-2 rounded-xl text-xs font-bold border transition',
                            pustakaFilter === 'all'
                                ? 'bg-blue-600 text-white border-blue-600'
                                : 'bg-white dark:bg-slate-900 text-slate-700 dark:text-slate-300 border-slate-200 dark:border-slate-800',
                        ]"
                    >
                        Semua Pustaka
                    </button>
                    <button
                        type="button"
                        @click="pustakaFilter = 'ebook'"
                        :class="[
                            'inline-flex items-center gap-1.5 px-4 py-2 rounded-xl text-xs font-bold border transition',
                            pustakaFilter === 'ebook'
                                ? 'bg-blue-600 text-white border-blue-600'
                                : 'bg-white dark:bg-slate-900 text-slate-700 dark:text-slate-300 border-slate-200 dark:border-slate-800',
                        ]"
                    >
                        <FileText class="w-3.5 h-3.5" />
                        E-Book PDF ({{ ebooks?.length || 0 }})
                    </button>
                    <button
                        type="button"
                        @click="pustakaFilter = 'video'"
                        :class="[
                            'inline-flex items-center gap-1.5 px-4 py-2 rounded-xl text-xs font-bold border transition',
                            pustakaFilter === 'video'
                                ? 'bg-blue-600 text-white border-blue-600'
                                : 'bg-white dark:bg-slate-900 text-slate-700 dark:text-slate-300 border-slate-200 dark:border-slate-800',
                        ]"
                    >
                        <Video class="w-3.5 h-3.5" />
                        Video Tausyiah ({{ videos?.length || 0 }})
                    </button>
                </div>

                <!-- E-Books Section -->
                <div v-if="pustakaFilter === 'all' || pustakaFilter === 'ebook'" class="space-y-3">
                    <h2 class="text-base sm:text-lg font-extrabold text-slate-900 dark:text-white flex items-center gap-2">
                        <FileText class="w-5 h-5 text-blue-600" />
                        E-Book Islami &amp; Panduan Zakat (PDF Gratis)
                    </h2>

                    <div v-if="!ebooks || ebooks.length === 0" class="p-6 rounded-2xl bg-white dark:bg-slate-900 border border-slate-200 dark:border-slate-800 text-xs text-slate-500">
                        Belum ada E-Book PDF yang dipublikasikan. Admin dapat menambahkan E-Book melalui panel Pustaka Islami.
                    </div>

                    <div v-else class="grid grid-cols-1 sm:grid-cols-2 lg:grid-cols-3 gap-4">
                        <article
                            v-for="book in ebooks"
                            :key="book.id"
                            class="bg-white dark:bg-slate-900 rounded-2xl border border-slate-200 dark:border-slate-800 overflow-hidden flex flex-col justify-between shadow-xs"
                        >
                            <div>
                                <div class="h-44 bg-gradient-to-br from-blue-600 to-sky-500 relative">
                                    <img
                                        :src="book.cover_url || '/images/mosque-bg.jpg'"
                                        :alt="book.title"
                                        class="w-full h-full object-cover"
                                    />
                                    <span class="absolute top-3 left-3 px-2.5 py-1 rounded-full text-[10px] font-bold bg-white/95 text-blue-700">
                                        {{ book.category }}
                                    </span>
                                </div>
                                <div class="p-4 space-y-1.5">
                                    <h3 class="font-extrabold text-sm text-slate-900 dark:text-white line-clamp-2">
                                        {{ book.title }}
                                    </h3>
                                    <p v-if="book.speaker_or_author" class="text-xs font-semibold text-blue-600 dark:text-sky-400">
                                        Penulis: {{ book.speaker_or_author }}
                                    </p>
                                    <p v-if="book.description" class="text-xs text-slate-500 dark:text-slate-400 line-clamp-2">
                                        {{ book.description }}
                                    </p>
                                </div>
                            </div>
                            <div class="px-4 pb-4 flex items-center justify-between gap-2">
                                <span class="text-[11px] text-slate-400">{{ book.downloads_count }} unduhan</span>
                                <a
                                    :href="route('public.ibadah.ebook.download', book.id)"
                                    class="inline-flex items-center gap-1.5 px-3.5 py-2 rounded-xl bg-blue-600 hover:bg-blue-700 text-white text-xs font-bold transition"
                                >
                                    <Download class="w-3.5 h-3.5" />
                                    Unduh PDF
                                </a>
                            </div>
                        </article>
                    </div>
                </div>

                <!-- Videos Section -->
                <div v-if="pustakaFilter === 'all' || pustakaFilter === 'video'" class="space-y-3 pt-2">
                    <h2 class="text-base sm:text-lg font-extrabold text-slate-900 dark:text-white flex items-center gap-2">
                        <Video class="w-5 h-5 text-amber-500" />
                        Video Tausyiah &amp; Kajian Pilihan
                    </h2>

                    <div v-if="!videos || videos.length === 0" class="p-6 rounded-2xl bg-white dark:bg-slate-900 border border-slate-200 dark:border-slate-800 text-xs text-slate-500">
                        Belum ada Video Tausyiah yang dipublikasikan. Admin dapat menambahkan tautan YouTube melalui panel Pustaka Islami.
                    </div>

                    <div v-else class="grid grid-cols-1 sm:grid-cols-2 lg:grid-cols-3 gap-4">
                        <article
                            v-for="vid in videos"
                            :key="vid.id"
                            class="bg-white dark:bg-slate-900 rounded-2xl border border-slate-200 dark:border-slate-800 overflow-hidden flex flex-col justify-between shadow-xs"
                        >
                            <div>
                                <button
                                    type="button"
                                    @click="openVideoModal(vid)"
                                    class="relative w-full h-44 bg-slate-900 group overflow-hidden block"
                                >
                                    <img
                                        :src="vid.cover_url || '/images/mosque-bg.jpg'"
                                        :alt="vid.title"
                                        class="w-full h-full object-cover opacity-85 group-hover:scale-105 transition"
                                    />
                                    <div class="absolute inset-0 bg-slate-900/35 flex items-center justify-center">
                                        <div class="w-12 h-12 rounded-full bg-amber-400 text-slate-950 flex items-center justify-center shadow-lg group-hover:scale-110 transition">
                                            <Play class="w-5 h-5 fill-current ml-0.5" />
                                        </div>
                                    </div>
                                    <span class="absolute top-3 left-3 px-2.5 py-1 rounded-full text-[10px] font-bold bg-white/95 text-slate-900">
                                        {{ vid.category }}
                                    </span>
                                </button>
                                <div class="p-4 space-y-1.5">
                                    <h3 class="font-extrabold text-sm text-slate-900 dark:text-white line-clamp-2">
                                        {{ vid.title }}
                                    </h3>
                                    <p v-if="vid.speaker_or_author" class="text-xs font-semibold text-blue-600 dark:text-sky-400">
                                        Pemateri: {{ vid.speaker_or_author }}
                                    </p>
                                    <p v-if="vid.description" class="text-xs text-slate-500 dark:text-slate-400 line-clamp-2">
                                        {{ vid.description }}
                                    </p>
                                </div>
                            </div>
                            <div class="px-4 pb-4 flex items-center justify-between gap-2">
                                <span class="text-[11px] text-slate-400">{{ vid.views_count }} tayangan</span>
                                <button
                                    type="button"
                                    @click="openVideoModal(vid)"
                                    class="inline-flex items-center gap-1.5 px-3.5 py-2 rounded-xl bg-amber-400 hover:bg-amber-500 text-slate-950 text-xs font-bold transition"
                                >
                                    <Play class="w-3.5 h-3.5" />
                                    Tonton Kajian
                                </button>
                            </div>
                        </article>
                    </div>
                </div>
            </section>
        </div>

        <!-- YouTube Video Player Modal -->
        <div
            v-if="activeVideo"
            class="fixed inset-0 z-50 bg-slate-950/80 backdrop-blur-xs flex items-center justify-center p-4"
            @click.self="activeVideo = null"
        >
            <div class="bg-white dark:bg-slate-900 rounded-3xl max-w-3xl w-full overflow-hidden shadow-2xl border border-slate-200 dark:border-slate-800">
                <div class="flex items-center justify-between px-5 py-3.5 border-b border-slate-200 dark:border-slate-800">
                    <div>
                        <h3 class="font-extrabold text-sm text-slate-900 dark:text-white">{{ activeVideo.title }}</h3>
                        <p v-if="activeVideo.speaker_or_author" class="text-xs text-slate-500 dark:text-slate-400">
                            {{ activeVideo.speaker_or_author }}
                        </p>
                    </div>
                    <button
                        type="button"
                        @click="activeVideo = null"
                        class="p-2 rounded-xl text-slate-500 hover:bg-slate-100 dark:hover:bg-slate-800"
                    >
                        <X class="w-5 h-5" />
                    </button>
                </div>
                <div class="aspect-video bg-black">
                    <iframe
                        v-if="activeVideo.youtube_embed_url"
                        :src="activeVideo.youtube_embed_url"
                        class="w-full h-full"
                        frameborder="0"
                        allow="accelerometer; autoplay; clipboard-write; encrypted-media; gyroscope; picture-in-picture"
                        allowfullscreen
                    ></iframe>
                    <div v-else class="w-full h-full flex flex-col items-center justify-center text-white p-6 text-center space-y-3">
                        <p class="text-sm">Tautan video dibuka secara eksternal:</p>
                        <a :href="activeVideo.video_url" target="_blank" rel="noopener" class="px-4 py-2 rounded-xl bg-blue-600 font-bold text-xs inline-flex items-center gap-2">
                            Buka Video <ExternalLink class="w-4 h-4" />
                        </a>
                    </div>
                </div>
            </div>
        </div>
    </PublicLayout>
</template>
