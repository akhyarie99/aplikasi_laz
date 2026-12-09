<script setup>
import { ref, computed, onMounted, onUnmounted } from 'vue';
import { Compass, Calendar, LocateFixed, Sparkles, Moon } from 'lucide-vue-next';

const props = defineProps({
    cityName: { type: String, default: 'KAB. CILACAP' },
});

// Default coordinates for Kab. Cilacap; updated if user allows GPS
const lat = ref(-7.7188);
const lng = ref(109.0159);
const usingGps = ref(false);
const gpsMessage = ref('');
const deviceHeading = ref(null);
const compassListening = ref(false);

// Ka'bah coordinates in Makkah
const KAABA_LAT = (21.4225 * Math.PI) / 180;
const KAABA_LNG = (39.8262 * Math.PI) / 180;

const qiblaData = computed(() => {
    const phi1 = (lat.value * Math.PI) / 180;
    const lambda1 = (lng.value * Math.PI) / 180;
    const dLambda = KAABA_LNG - lambda1;

    const y = Math.sin(dLambda);
    const x = Math.cos(phi1) * Math.tan(KAABA_LAT) - Math.sin(phi1) * Math.cos(dLambda);
    let bearing = (Math.atan2(y, x) * 180) / Math.PI;
    bearing = (bearing + 360) % 360;

    // Haversine distance in km
    const R = 6371;
    const dPhi = KAABA_LAT - phi1;
    const a = Math.sin(dPhi / 2) ** 2 + Math.cos(phi1) * Math.cos(KAABA_LAT) * Math.sin(dLambda / 2) ** 2;
    const distanceKm = Math.round(R * 2 * Math.atan2(Math.sqrt(a), Math.sqrt(1 - a)));

    return {
        bearing: Number(bearing.toFixed(1)),
        distanceKm,
    };
});

const needleRotation = computed(() => {
    if (deviceHeading.value === null) return qiblaData.value.bearing;
    return (qiblaData.value.bearing - deviceHeading.value + 360) % 360;
});

function detectQiblaGps() {
    if (typeof navigator === 'undefined' || !('geolocation' in navigator)) {
        gpsMessage.value = 'Browser tidak mendukung GPS.';
        return;
    }
    gpsMessage.value = 'Mencari koordinat GPS akurat...';
    navigator.geolocation.getCurrentPosition(
        (pos) => {
            lat.value = pos.coords.latitude;
            lng.value = pos.coords.longitude;
            usingGps.value = true;
            gpsMessage.value = `Koordinat GPS aktif (${lat.value.toFixed(4)}, ${lng.value.toFixed(4)}).`;
        },
        () => {
            gpsMessage.value = 'Izin GPS belum aktif — menampilkan perhitungan arah Kiblat wilayah Cilacap.';
        },
        { enableHighAccuracy: true, timeout: 8000 }
    );
}

function handleOrientation(e) {
    let heading = null;
    if (typeof e.webkitCompassHeading === 'number') {
        heading = e.webkitCompassHeading;
    } else if (typeof e.alpha === 'number') {
        heading = 360 - e.alpha;
    }
    if (heading !== null && !Number.isNaN(heading)) {
        deviceHeading.value = Math.round(heading);
    }
}

async function enableLiveCompass() {
    try {
        if (typeof DeviceOrientationEvent !== 'undefined' && typeof DeviceOrientationEvent.requestPermission === 'function') {
            const state = await DeviceOrientationEvent.requestPermission();
            if (state !== 'granted') return;
        }
        window.addEventListener('deviceorientationabsolute', handleOrientation, true);
        window.addEventListener('deviceorientation', handleOrientation, true);
        compassListening.value = true;
    } catch {
        // Fallback silently on desktop
    }
}

// ==================== HIJRI CALENDAR & SUNNAH FASTING ====================
const hijriToday = computed(() => {
    try {
        return new Intl.DateTimeFormat('id-ID-u-ca-islamic-umalqura', {
            day: 'numeric',
            month: 'long',
            year: 'numeric',
        }).format(new Date());
    } catch {
        return 'Kalender Hijriyah';
    }
});

const upcomingSunnahFasts = computed(() => {
    const items = [];
    const today = new Date();
    const fmtHijriDay = new Intl.DateTimeFormat('en-u-ca-islamic-umalqura', { day: 'numeric' });
    const fmtHijriFull = new Intl.DateTimeFormat('id-ID-u-ca-islamic-umalqura', { day: 'numeric', month: 'long', year: 'numeric' });
    const fmtGreg = new Intl.DateTimeFormat('id-ID', { weekday: 'long', day: 'numeric', month: 'short' });

    for (let i = 0; i < 18 && items.length < 6; i++) {
        const d = new Date(today);
        d.setDate(today.getDate() + i);
        const dow = d.getDay(); // 1=Mon, 4=Thu
        let hDay = 0;
        try {
            hDay = parseInt(fmtHijriDay.format(d), 10) || 0;
        } catch {
            hDay = 0;
        }

        const tags = [];
        if (dow === 1) tags.push('Puasa Senin');
        if (dow === 4) tags.push('Puasa Kamis');
        if ([13, 14, 15].includes(hDay)) tags.push('Ayyamul Bidh');

        if (tags.length > 0) {
            items.push({
                label: tags.join(' • '),
                gregorian: i === 0 ? `Hari Ini (${fmtGreg.format(d)})` : fmtGreg.format(d),
                hijri: fmtHijriFull.format(d),
                isToday: i === 0,
                isAyyamulBidh: [13, 14, 15].includes(hDay),
            });
        }
    }

    return items;
});

onMounted(() => {
    if (typeof navigator !== 'undefined' && navigator.permissions?.query) {
        navigator.permissions
            .query({ name: 'geolocation' })
            .then((s) => {
                if (s.state === 'granted') detectQiblaGps();
            })
            .catch(() => {});
    }
});

onUnmounted(() => {
    if (typeof window !== 'undefined') {
        window.removeEventListener('deviceorientationabsolute', handleOrientation, true);
        window.removeEventListener('deviceorientation', handleOrientation, true);
    }
});
</script>

<template>
    <div class="grid grid-cols-1 lg:grid-cols-2 gap-6">
        <!-- Qibla Compass Card -->
        <div class="bg-white dark:bg-slate-900 rounded-3xl border border-slate-200 dark:border-slate-800 p-6 shadow-xs space-y-5">
            <div class="flex items-start justify-between gap-3">
                <div>
                    <h2 class="text-lg font-extrabold text-slate-900 dark:text-white flex items-center gap-2">
                        <Compass class="w-5 h-5 text-blue-600 dark:text-sky-400" />
                        Kompas Arah Kiblat
                    </h2>
                    <p class="text-xs text-slate-500 dark:text-slate-400 mt-0.5">
                        Menghadap Ka'bah ({{ qiblaData.distanceKm.toLocaleString('id-ID') }} km) • {{ usingGps ? 'Koordinat GPS' : cityName }}
                    </p>
                </div>
                <button
                    type="button"
                    @click="detectQiblaGps"
                    class="inline-flex items-center gap-1.5 px-3 py-2 rounded-xl bg-sky-50 dark:bg-sky-950/50 border border-sky-200 dark:border-sky-800 text-blue-700 dark:text-sky-300 text-xs font-bold cursor-pointer hover:bg-sky-100"
                >
                    <LocateFixed class="w-3.5 h-3.5" />
                    Perbarui GPS
                </button>
            </div>

            <!-- Compass Dial -->
            <div class="flex flex-col items-center py-3 space-y-4">
                <div class="relative w-52 h-52 rounded-full border-4 border-blue-100 dark:border-slate-700 bg-gradient-to-br from-sky-50 to-white dark:from-slate-800 dark:to-slate-900 shadow-inner flex items-center justify-center">
                    <span class="absolute top-2 text-[11px] font-extrabold text-rose-500">U</span>
                    <span class="absolute bottom-2 text-[11px] font-bold text-slate-400">S</span>
                    <span class="absolute left-3 text-[11px] font-bold text-slate-400">B</span>
                    <span class="absolute right-3 text-[11px] font-bold text-slate-400">T</span>

                    <!-- Rotating Needle pointing to Ka'bah -->
                    <div
                        class="absolute inset-0 flex items-center justify-center transition-transform duration-300"
                        :style="{ transform: `rotate(${needleRotation}deg)` }"
                    >
                        <div class="relative h-36 w-6 flex flex-col items-center">
                            <div class="w-0 h-0 border-l-[9px] border-r-[9px] border-b-[52px] border-l-transparent border-r-transparent border-b-emerald-600 drop-shadow-xs"></div>
                            <div class="w-3 h-3 rounded-full bg-amber-400 border-2 border-slate-900 -my-1.5 z-10"></div>
                            <div class="w-0 h-0 border-l-[7px] border-r-[7px] border-t-[44px] border-l-transparent border-r-transparent border-t-slate-300 dark:border-t-slate-600"></div>
                        </div>
                    </div>

                    <div class="relative z-10 mt-20 px-2.5 py-0.5 rounded-full bg-slate-900/80 text-white text-[10px] font-extrabold">
                        {{ qiblaData.bearing }}° {{ deviceHeading !== null ? '• Live Sensor' : 'dari Utara' }}
                    </div>
                </div>

                <div class="text-center space-y-2">
                    <p class="text-xs font-semibold text-slate-600 dark:text-slate-300">
                        Arah Kiblat: <strong class="text-emerald-600 dark:text-emerald-400">{{ qiblaData.bearing }}°</strong> (Barat Laut searah jarum jam dari Utara Sejati)
                    </p>
                    <button
                        v-if="!compassListening"
                        type="button"
                        @click="enableLiveCompass"
                        class="inline-flex items-center gap-1.5 px-4 py-2 rounded-xl bg-blue-600 hover:bg-blue-700 text-white text-xs font-bold cursor-pointer transition"
                    >
                        <Compass class="w-3.5 h-3.5" />
                        Aktifkan Sensor Kompas HP
                    </button>
                    <p v-if="gpsMessage" class="text-[11px] text-slate-500 dark:text-slate-400">{{ gpsMessage }}</p>
                </div>
            </div>
        </div>

        <!-- Hijri Calendar & Upcoming Sunnah Fasts -->
        <div class="bg-white dark:bg-slate-900 rounded-3xl border border-slate-200 dark:border-slate-800 p-6 shadow-xs space-y-4">
            <div class="flex items-start justify-between gap-3">
                <div>
                    <h2 class="text-lg font-extrabold text-slate-900 dark:text-white flex items-center gap-2">
                        <Calendar class="w-5 h-5 text-amber-500" />
                        Kalender Hijriyah &amp; Puasa Sunnah
                    </h2>
                    <p class="text-xs font-bold text-blue-600 dark:text-sky-400 mt-0.5">
                        Hari Ini: {{ hijriToday }}
                    </p>
                </div>
                <span class="px-2.5 py-1 rounded-full bg-amber-100 dark:bg-amber-950/60 text-amber-800 dark:text-amber-300 text-[10px] font-bold">
                    Ummul Qura
                </span>
            </div>

            <div class="space-y-2.5">
                <div
                    v-for="(item, idx) in upcomingSunnahFasts"
                    :key="idx"
                    :class="[
                        'p-3.5 rounded-2xl border flex items-center justify-between gap-3',
                        item.isToday
                            ? 'bg-emerald-50 dark:bg-emerald-950/30 border-emerald-300 dark:border-emerald-700'
                            : item.isAyyamulBidh
                                ? 'bg-amber-50/70 dark:bg-amber-950/20 border-amber-200 dark:border-amber-800/50'
                                : 'bg-slate-50 dark:bg-slate-800/60 border-slate-200 dark:border-slate-800',
                    ]"
                >
                    <div class="flex items-center gap-3">
                        <div class="w-9 h-9 rounded-xl bg-white dark:bg-slate-900 border border-slate-200 dark:border-slate-700 flex items-center justify-center shrink-0">
                            <Moon class="w-4 h-4 text-amber-500" />
                        </div>
                        <div class="text-xs">
                            <p class="font-extrabold text-slate-900 dark:text-white">{{ item.label }}</p>
                            <p class="text-slate-500 dark:text-slate-400">{{ item.gregorian }}</p>
                        </div>
                    </div>
                    <span class="text-[11px] font-bold text-blue-700 dark:text-sky-300 text-right shrink-0">
                        {{ item.hijri }}
                    </span>
                </div>
            </div>

            <p class="text-[11px] text-slate-500 dark:text-slate-400 flex items-center gap-1.5 pt-1">
                <Sparkles class="w-3.5 h-3.5 text-amber-500 shrink-0" />
                Aktifkan pengingat Puasa Sunnah pada tab Sholat &amp; Imsakiyah untuk menerima notifikasi malam sebelumnya.
            </p>
        </div>
    </div>
</template>
