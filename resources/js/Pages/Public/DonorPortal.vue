<script setup>
import { ref, computed } from 'vue';
import { Head, Link, useForm, usePage, router } from '@inertiajs/vue3';
import PublicLayout from '@/Layouts/PublicLayout.vue';
import { formatRupiah } from '@/Utils/formatters';
import { usePwaAndPush } from '@/Composables/usePwaAndPush';
import {
    UserCheck,
    Heart,
    CheckCircle2,
    Clock,
    Download,
    ExternalLink,
    LogOut,
    MessageSquare,
    Sparkles,
    Volume2,
    Pencil,
    X,
    Send,
    ShieldCheck,
    KeyRound,
    Camera,
    Trash2,
    MapPin,
    Target,
    BellRing,
    Bell,
    Newspaper,
    Megaphone,
} from 'lucide-vue-next';

const props = defineProps({
    donor: Object,
    stats: Object,
    transactions: Array,
    notifications: { type: Array, default: () => [] },
    initialTab: { type: String, default: 'riwayat' },
    otpPhone: String,
});

const page = usePage();
const { pushSupported, webpushEnabled, isPushSubscribed, pushBusy, enablePush } = usePwaAndPush();
const needsRegistration = computed(() => Boolean(page.props.flash?.needs_registration));
const registerMode = ref(needsRegistration.value);

const otpRequestForm = useForm({
    phone_whatsapp: props.otpPhone || '',
    name: '',
});

const otpVerifyForm = useForm({
    phone_whatsapp: props.otpPhone || '',
    otp: '',
});

function requestOtp() {
    otpRequestForm.post(route('donor.otp.request'), {
        preserveScroll: true,
        onSuccess: () => {
            otpVerifyForm.phone_whatsapp = otpRequestForm.phone_whatsapp;
        },
    });
}

function verifyOtp() {
    if (!otpVerifyForm.phone_whatsapp) {
        otpVerifyForm.phone_whatsapp = props.otpPhone || otpRequestForm.phone_whatsapp;
    }
    otpVerifyForm.post(route('donor.otp.verify'), {
        preserveScroll: true,
    });
}

// ==================== LOGGED IN DONOR STATE ====================
const portalSection = ref(props.initialTab === 'notifikasi' ? 'notifikasi' : 'riwayat'); // riwayat | notifikasi
const statusFilter = ref('all'); // all | paid | pending
const notifFilter = ref('all'); // all | info | broadcast | category
const editProfileOpen = ref(false);

const filteredNotifications = computed(() => {
    const list = props.notifications || [];
    if (notifFilter.value === 'all') return list;
    if (notifFilter.value === 'category') {
        return list.filter((n) => n.source_type === 'category' || n.source_type === 'receipt');
    }
    return list.filter((n) => n.source_type === notifFilter.value);
});

function openNotificationTab() {
    portalSection.value = 'notifikasi';
    try {
        localStorage.setItem('laz_notif_last_seen', String(Date.now()));
    } catch {}
}

function notifBadgeStyle(type) {
    if (type === 'info') return 'bg-sky-100 text-sky-700 dark:bg-sky-950/60 dark:text-sky-300';
    if (type === 'category' || type === 'receipt') return 'bg-amber-100 text-amber-800 dark:bg-amber-950/60 dark:text-amber-300';
    return 'bg-emerald-100 text-emerald-700 dark:bg-emerald-950/60 dark:text-emerald-300';
}
const avatarPreview = ref(null);
const avatarInputRef = ref(null);

const profileForm = useForm({
    name: props.donor?.name || '',
    email: props.donor?.email || '',
    gender: props.donor?.gender || '',
    city: props.donor?.city || '',
    address: props.donor?.address || '',
    npwp: props.donor?.npwp || '',
    nik: props.donor?.nik || '',
    avatar: null,
    remove_avatar: false,
});

const displayedEditAvatar = computed(() => {
    if (profileForm.remove_avatar) return null;
    if (avatarPreview.value) return avatarPreview.value;
    return props.donor?.avatar_url || null;
});

function openEditProfile() {
    profileForm.name = props.donor?.name || '';
    profileForm.email = props.donor?.email || '';
    profileForm.gender = props.donor?.gender || '';
    profileForm.city = props.donor?.city || '';
    profileForm.address = props.donor?.address || '';
    profileForm.npwp = props.donor?.npwp || '';
    profileForm.nik = props.donor?.nik || '';
    profileForm.avatar = null;
    profileForm.remove_avatar = false;
    profileForm.clearErrors();
    avatarPreview.value = null;
    editProfileOpen.value = true;
}

function handleAvatarChange(event) {
    const file = event.target.files?.[0];
    if (!file) return;
    profileForm.avatar = file;
    profileForm.remove_avatar = false;
    avatarPreview.value = URL.createObjectURL(file);
}

function clearAvatar() {
    profileForm.avatar = null;
    profileForm.remove_avatar = true;
    avatarPreview.value = null;
    if (avatarInputRef.value) {
        avatarInputRef.value.value = '';
    }
}

function genderLabel(gender) {
    if (gender === 'L') return 'Laki-laki';
    if (gender === 'P') return 'Perempuan';
    return null;
}

function saveProfile() {
    profileForm.post(route('donor.profile.update'), {
        preserveScroll: true,
        forceFormData: true,
        onSuccess: () => {
            editProfileOpen.value = false;
            avatarPreview.value = null;
        },
    });
}

function logoutDonor() {
    router.post(route('donor.logout'));
}

const goalForm = useForm({
    monthly_donation_target: Number(props.donor?.monthly_donation_target || 0),
    reminder_sedekah_subuh: Boolean(props.donor?.reminder_sedekah_subuh),
    reminder_sedekah_friday: Boolean(props.donor?.reminder_sedekah_friday),
    endpoint: null,
});

const monthlyGoalPercent = computed(() => {
    const target = Number(goalForm.monthly_donation_target || 0);
    const current = Number(props.stats?.current_month_paid || 0);
    if (target <= 0) return 0;
    return Math.min(100, Math.round((current / target) * 100));
});

async function saveGoalAndReminders() {
    if (typeof window !== 'undefined' && 'serviceWorker' in navigator && 'PushManager' in window) {
        try {
            const reg = await navigator.serviceWorker.ready;
            const sub = await reg.pushManager.getSubscription();
            goalForm.endpoint = sub?.endpoint || null;
        } catch {
            goalForm.endpoint = null;
        }
    }
    goalForm.post(route('donor.goal-reminders.update'), {
        preserveScroll: true,
    });
}

const filteredTransactions = computed(() => {
    const list = props.transactions || [];
    if (statusFilter.value === 'paid') return list.filter((t) => t.status === 'paid');
    if (statusFilter.value === 'pending') return list.filter((t) => t.status === 'pending');
    return list;
});

function statusBadge(status) {
    if (status === 'paid') return { label: 'Berhasil', cls: 'bg-emerald-100 text-emerald-700 dark:bg-emerald-950/60 dark:text-emerald-300' };
    if (status === 'pending') return { label: 'Menunggu Pembayaran', cls: 'bg-amber-100 text-amber-800 dark:bg-amber-950/60 dark:text-amber-300' };
    return { label: status.toUpperCase(), cls: 'bg-slate-100 text-slate-600 dark:bg-slate-800 dark:text-slate-300' };
}
</script>

<template>
    <Head :title="donor ? `Portal Donatur - ${donor.name}` : 'Masuk Portal Donatur'" />

    <PublicLayout>
        <div class="max-w-5xl mx-auto px-4 sm:px-6 py-6 sm:py-8 space-y-6">
            <!-- ==================== STATE 1: LOGIN OTP WHATSAPP DONATUR ==================== -->
            <div v-if="!donor" class="grid grid-cols-1 lg:grid-cols-12 gap-6 items-start">
                <!-- Info Card (Explains Auto-Account + Convenience) -->
                <div class="lg:col-span-5 bg-gradient-to-br from-blue-700 via-blue-600 to-sky-500 text-white rounded-3xl p-6 sm:p-7 shadow-lg space-y-4">
                    <span class="inline-flex items-center gap-1.5 px-3 py-1 rounded-full text-xs font-bold bg-amber-400/20 text-amber-200 border border-amber-300/30">
                        <Sparkles class="w-3.5 h-3.5" />
                        Portal Khusus Donatur
                    </span>
                    <h1 class="text-2xl font-extrabold leading-tight">
                        Pantau Riwayat Kebaikan &amp; E-Kwitansi Anda
                    </h1>
                    <p class="text-xs sm:text-sm text-sky-100 leading-relaxed">
                        Baru pertama kali berdonasi? Anda <strong>tidak perlu mendaftar rumit atau mengingat password</strong>. Begitu mengisi Nama &amp; Nomor WhatsApp pada saat checkout donasi, akun Anda otomatis terbuat dan langsung terhubung.
                    </p>
                    <ul class="space-y-2.5 text-xs text-sky-50 pt-1">
                        <li class="flex items-start gap-2">
                            <CheckCircle2 class="w-4 h-4 text-amber-300 shrink-0 mt-0.5" />
                            <span>Unduh ulang semua E-Kwitansi PDF resmi kapan saja.</span>
                        </li>
                        <li class="flex items-start gap-2">
                            <CheckCircle2 class="w-4 h-4 text-amber-300 shrink-0 mt-0.5" />
                            <span>Lihat total akumulasi ZISWAF &amp; program yang telah didukung.</span>
                        </li>
                        <li class="flex items-start gap-2">
                            <CheckCircle2 class="w-4 h-4 text-amber-300 shrink-0 mt-0.5" />
                            <span>Pengisian data otomatis lebih cepat saat berdonasi berikutnya.</span>
                        </li>
                    </ul>
                </div>

                <!-- OTP Login Form Card -->
                <div class="lg:col-span-7 bg-white dark:bg-slate-900 rounded-3xl border border-slate-200 dark:border-slate-800 p-6 sm:p-8 shadow-xs space-y-5">
                    <div>
                        <h2 class="text-lg sm:text-xl font-extrabold text-slate-900 dark:text-white">
                            Masuk atau Buat Akun via WhatsApp OTP
                        </h2>
                        <p class="text-xs text-slate-500 dark:text-slate-400 mt-1">
                            Cukup masukkan Nomor WhatsApp yang pernah Anda gunakan saat berdonasi. Kode OTP 6 digit akan dikirim instan ke WhatsApp Anda.
                        </p>
                    </div>

                    <!-- Step 1: Request OTP -->
                    <form @submit.prevent="requestOtp" class="space-y-4">
                        <div>
                            <label class="block text-xs font-bold text-slate-700 dark:text-slate-200 mb-1.5">
                                Nomor WhatsApp Aktif <span class="text-rose-500">*</span>
                            </label>
                            <div class="flex gap-2">
                                <input
                                    v-model="otpRequestForm.phone_whatsapp"
                                    type="text"
                                    required
                                    placeholder="Contoh: 081234567890"
                                    class="flex-1 px-3.5 py-2.5 rounded-xl border border-slate-300 dark:border-slate-700 bg-slate-50 dark:bg-slate-800 text-slate-900 dark:text-white text-sm focus:bg-white dark:focus:bg-slate-900 focus:border-blue-500 focus:ring-2 focus:ring-blue-500/20 focus:outline-none transition"
                                />
                                <button
                                    type="submit"
                                    :disabled="otpRequestForm.processing"
                                    class="inline-flex items-center gap-1.5 px-4 py-2.5 rounded-xl bg-blue-600 hover:bg-blue-700 text-white text-xs sm:text-sm font-bold shadow-xs shrink-0 transition cursor-pointer disabled:opacity-60"
                                >
                                    <Send class="w-4 h-4" />
                                    <span>{{ otpRequestForm.processing ? 'Mengirim...' : 'Kirim OTP WA' }}</span>
                                </button>
                            </div>
                            <p v-if="otpRequestForm.errors.phone_whatsapp" class="mt-1.5 text-xs font-medium text-rose-600">
                                {{ otpRequestForm.errors.phone_whatsapp }}
                            </p>
                        </div>

                        <!-- Optional Name if registering fresh account before donating -->
                        <div v-if="registerMode || needsRegistration" class="p-4 rounded-2xl bg-sky-50/80 dark:bg-sky-950/30 border border-sky-200 dark:border-sky-800/40 space-y-2">
                            <label class="block text-xs font-bold text-blue-900 dark:text-sky-200">
                                Nama Lengkap (Untuk Pendaftaran Akun Donatur Baru)
                            </label>
                            <input
                                v-model="otpRequestForm.name"
                                type="text"
                                placeholder="Masukkan nama lengkap Anda..."
                                class="w-full px-3.5 py-2.5 rounded-xl border border-slate-300 dark:border-slate-700 bg-white dark:bg-slate-900 text-slate-900 dark:text-white text-sm focus:border-blue-500 focus:outline-none"
                            />
                            <p class="text-[11px] text-blue-700 dark:text-sky-300">
                                Setelah mengisi nama, klik tombol <strong>Kirim OTP WA</strong> di atas untuk membuat akun dan menerima kode masuk.
                            </p>
                        </div>

                        <button
                            v-if="!registerMode && !needsRegistration"
                            type="button"
                            @click="registerMode = true"
                            class="text-xs font-bold text-blue-600 dark:text-sky-400 hover:underline cursor-pointer"
                        >
                            Belum pernah donasi sebelumnya? Daftar akun donatur baru →
                        </button>
                    </form>

                    <!-- Step 2: Verify 6-Digit OTP -->
                    <form
                        v-if="otpPhone || otpRequestForm.phone_whatsapp"
                        @submit.prevent="verifyOtp"
                        class="pt-4 border-t border-slate-200 dark:border-slate-800 space-y-3"
                    >
                        <div class="flex items-center justify-between">
                            <label class="text-xs font-bold text-slate-700 dark:text-slate-200 flex items-center gap-1.5">
                                <KeyRound class="w-4 h-4 text-amber-500" />
                                Masukkan 6 Digit Kode OTP WhatsApp
                            </label>
                            <span v-if="otpPhone" class="text-[11px] font-semibold text-emerald-600 dark:text-emerald-400">
                                Terkirim ke {{ otpPhone }}
                            </span>
                        </div>

                        <div class="flex gap-2">
                            <input
                                v-model="otpVerifyForm.otp"
                                type="text"
                                maxlength="6"
                                inputmode="numeric"
                                placeholder="123456"
                                class="w-40 px-4 py-2.5 rounded-xl border border-slate-300 dark:border-slate-700 bg-slate-50 dark:bg-slate-800 text-slate-900 dark:text-white text-base font-mono font-extrabold tracking-widest text-center focus:bg-white dark:focus:bg-slate-900 focus:border-blue-500 focus:outline-none"
                            />
                            <button
                                type="submit"
                                :disabled="otpVerifyForm.processing"
                                class="flex-1 py-2.5 px-4 rounded-xl bg-emerald-600 hover:bg-emerald-700 text-white text-xs sm:text-sm font-extrabold shadow-xs transition cursor-pointer disabled:opacity-60"
                            >
                                {{ otpVerifyForm.processing ? 'Memverifikasi...' : 'Verifikasi & Masuk Portal' }}
                            </button>
                        </div>
                        <p v-if="otpVerifyForm.errors.otp" class="text-xs font-medium text-rose-600">
                            {{ otpVerifyForm.errors.otp }}
                        </p>
                    </form>

                    <div class="pt-2 flex items-center gap-2 text-[11px] text-slate-400">
                        <ShieldCheck class="w-4 h-4 text-emerald-500 shrink-0" />
                        <span>Login aman tanpa kata sandi dengan verifikasi OTP WhatsApp resmi.</span>
                    </div>
                </div>
            </div>

            <!-- ==================== STATE 2: DASHBOARD RIWAYAT DONATUR ==================== -->
            <div v-else class="space-y-6">
                <!-- Header Profile Banner -->
                <div class="bg-gradient-to-br from-blue-700 via-blue-600 to-sky-500 text-white rounded-3xl p-6 sm:p-7 shadow-lg flex flex-col sm:flex-row sm:items-center justify-between gap-4">
                    <div class="flex items-center gap-4">
                        <div class="w-16 h-16 rounded-2xl bg-white/15 border-2 border-white/25 overflow-hidden flex items-center justify-center shrink-0">
                            <img v-if="donor.avatar_url" :src="donor.avatar_url" :alt="donor.name" class="w-full h-full object-cover" />
                            <UserCheck v-else class="w-7 h-7 text-amber-300" />
                        </div>
                        <div>
                            <span class="text-[11px] font-bold uppercase tracking-wider text-sky-100">
                                Akun Donatur Terhubung • Sejak {{ donor.joined_at }}
                            </span>
                            <h1 class="text-xl sm:text-2xl font-extrabold leading-tight">
                                Assalamu'alaikum, {{ donor.name }}
                            </h1>
                            <div class="flex flex-wrap items-center gap-x-3 gap-y-1 text-xs text-sky-100 mt-1">
                                <span>WhatsApp: {{ donor.phone_whatsapp }}</span>
                                <span v-if="donor.email">• {{ donor.email }}</span>
                                <span v-if="genderLabel(donor.gender)">• {{ genderLabel(donor.gender) }}</span>
                                <span v-if="donor.city" class="inline-flex items-center gap-1">• <MapPin class="w-3 h-3" /> {{ donor.city }}</span>
                            </div>
                            <p v-if="donor.address" class="text-[11px] text-sky-100/90 mt-1 line-clamp-1">
                                Alamat: {{ donor.address }}
                            </p>
                        </div>
                    </div>

                    <div class="flex flex-wrap items-center gap-2 self-start sm:self-center">
                        <span
                            v-if="pushSupported && webpushEnabled && isPushSubscribed"
                            class="inline-flex items-center gap-1.5 px-3.5 py-2 rounded-xl text-xs font-bold border bg-emerald-500/25 text-emerald-100 border-emerald-300/40"
                        >
                            <BellRing class="w-3.5 h-3.5" />
                            Notif E-Kwitansi Aktif ✓
                        </span>
                        <button
                            v-else-if="pushSupported && webpushEnabled"
                            type="button"
                            :disabled="pushBusy"
                            @click="enablePush"
                            class="inline-flex items-center gap-1.5 px-3.5 py-2 rounded-xl text-xs font-bold border bg-amber-400/20 hover:bg-amber-400/30 text-amber-100 border-amber-300/40 transition cursor-pointer disabled:opacity-60"
                        >
                            <BellRing class="w-3.5 h-3.5" />
                            {{ pushBusy ? 'Memproses...' : 'Aktifkan Notif E-Kwitansi' }}
                        </button>
                        <button
                            type="button"
                            @click="openEditProfile"
                            class="inline-flex items-center gap-1.5 px-3.5 py-2 rounded-xl bg-white/15 hover:bg-white/25 text-white text-xs font-bold border border-white/20 transition cursor-pointer"
                        >
                            <Pencil class="w-3.5 h-3.5" />
                            Edit Profil
                        </button>
                        <button
                            type="button"
                            @click="logoutDonor"
                            class="inline-flex items-center gap-1.5 px-3.5 py-2 rounded-xl bg-rose-500/80 hover:bg-rose-600 text-white text-xs font-bold transition cursor-pointer"
                        >
                            <LogOut class="w-3.5 h-3.5" />
                            Keluar
                        </button>
                    </div>
                </div>

                <!-- Summary Stats -->
                <div class="grid grid-cols-1 sm:grid-cols-3 gap-4">
                    <div class="bg-white dark:bg-slate-900 rounded-2xl border border-slate-200 dark:border-slate-800 p-5 shadow-xs">
                        <span class="text-xs font-bold text-slate-500 dark:text-slate-400">Total Kebaikan Berhasil</span>
                        <p class="mt-1 text-2xl font-extrabold text-blue-700 dark:text-sky-400">
                            {{ formatRupiah(stats?.total_paid || 0) }}
                        </p>
                    </div>
                    <div class="bg-white dark:bg-slate-900 rounded-2xl border border-slate-200 dark:border-slate-800 p-5 shadow-xs">
                        <span class="text-xs font-bold text-slate-500 dark:text-slate-400">Transaksi Berhasil</span>
                        <p class="mt-1 text-2xl font-extrabold text-emerald-600 dark:text-emerald-400">
                            {{ stats?.paid_count || 0 }}x Donasi
                        </p>
                    </div>
                    <div class="bg-white dark:bg-slate-900 rounded-2xl border border-slate-200 dark:border-slate-800 p-5 shadow-xs">
                        <span class="text-xs font-bold text-slate-500 dark:text-slate-400">Program Kebaikan Didukung</span>
                        <p class="mt-1 text-2xl font-extrabold text-amber-500">
                            {{ stats?.program_count || 0 }} Program
                        </p>
                    </div>
                </div>

                <!-- Target Kebaikan Bulan Ini & Pengingat Sedekah -->
                <div class="bg-white dark:bg-slate-900 rounded-3xl border border-slate-200 dark:border-slate-800 p-5 sm:p-6 shadow-xs space-y-5">
                    <div class="flex flex-col sm:flex-row sm:items-center justify-between gap-2">
                        <div class="flex items-center gap-2.5">
                            <div class="w-9 h-9 rounded-xl bg-blue-50 dark:bg-blue-950/60 text-blue-600 dark:text-sky-400 flex items-center justify-center shrink-0">
                                <Target class="w-5 h-5" />
                            </div>
                            <div>
                                <h2 class="font-extrabold text-base text-slate-900 dark:text-white">
                                    Target Kebaikan Bulan Ini &amp; Pengingat Sedekah
                                </h2>
                                <p class="text-xs text-slate-500 dark:text-slate-400">
                                    Pantau istiqomah sedekah bulanan dan aktifkan pengingat rutin pribadi Anda.
                                </p>
                            </div>
                        </div>
                        <span class="text-xs font-extrabold text-emerald-600 dark:text-emerald-400">
                            Bulan ini: {{ formatRupiah(stats?.current_month_paid || 0) }}
                        </span>
                    </div>

                    <div v-if="goalForm.monthly_donation_target > 0" class="space-y-1.5">
                        <div class="flex items-center justify-between text-xs font-bold">
                            <span class="text-slate-600 dark:text-slate-300">
                                Progres Menuju {{ formatRupiah(goalForm.monthly_donation_target) }}
                            </span>
                            <span class="text-blue-700 dark:text-sky-400">{{ monthlyGoalPercent }}%</span>
                        </div>
                        <div class="w-full h-2.5 rounded-full bg-slate-100 dark:bg-slate-800 overflow-hidden">
                            <div
                                class="h-full rounded-full bg-linear-to-r from-blue-600 to-emerald-500 transition-all duration-500"
                                :style="{ width: `${monthlyGoalPercent}%` }"
                            ></div>
                        </div>
                    </div>

                    <form @submit.prevent="saveGoalAndReminders" class="grid grid-cols-1 md:grid-cols-12 gap-4 items-end">
                        <div class="md:col-span-4">
                            <label class="block text-xs font-bold text-slate-700 dark:text-slate-300 mb-1.5">
                                Target Sedekah Bulanan (Rp)
                            </label>
                            <input
                                v-model.number="goalForm.monthly_donation_target"
                                type="number"
                                min="0"
                                step="10000"
                                placeholder="Contoh: 500000"
                                class="w-full rounded-xl border border-slate-300 dark:border-slate-700 bg-slate-50 dark:bg-slate-800 px-3.5 py-2.5 text-sm font-bold text-slate-900 dark:text-white focus:border-blue-500 focus:ring-2 focus:ring-blue-500/20 outline-none"
                            />
                        </div>

                        <div class="md:col-span-5 grid grid-cols-1 sm:grid-cols-2 gap-2.5">
                            <label class="flex items-center gap-2.5 px-3.5 py-2.5 rounded-xl border border-slate-200 dark:border-slate-700 bg-slate-50 dark:bg-slate-800/70 cursor-pointer">
                                <input
                                    v-model="goalForm.reminder_sedekah_subuh"
                                    type="checkbox"
                                    class="w-4 h-4 rounded border-slate-300 text-blue-600 focus:ring-blue-500"
                                />
                                <span class="text-xs font-bold text-slate-700 dark:text-slate-200">
                                    Sedekah Subuh (04:45)
                                </span>
                            </label>
                            <label class="flex items-center gap-2.5 px-3.5 py-2.5 rounded-xl border border-slate-200 dark:border-slate-700 bg-slate-50 dark:bg-slate-800/70 cursor-pointer">
                                <input
                                    v-model="goalForm.reminder_sedekah_friday"
                                    type="checkbox"
                                    class="w-4 h-4 rounded border-slate-300 text-blue-600 focus:ring-blue-500"
                                />
                                <span class="text-xs font-bold text-slate-700 dark:text-slate-200">
                                    Jumat Kahfi &amp; Berkah
                                </span>
                            </label>
                        </div>

                        <div class="md:col-span-3">
                            <button
                                type="submit"
                                :disabled="goalForm.processing"
                                class="w-full inline-flex items-center justify-center gap-1.5 px-4 py-2.5 rounded-xl bg-blue-600 hover:bg-blue-700 text-white text-xs font-extrabold transition cursor-pointer disabled:opacity-50"
                            >
                                <BellRing class="w-4 h-4" />
                                {{ goalForm.processing ? 'Menyimpan...' : 'Simpan Target & Pengingat' }}
                            </button>
                        </div>
                    </form>
                </div>

                <!-- Main Portal Section Switcher (Riwayat Donasi vs Kotak Notifikasi) -->
                <div class="flex flex-wrap items-center gap-2 border-b border-slate-200 dark:border-slate-800 pb-3">
                    <button
                        type="button"
                        @click="portalSection = 'riwayat'"
                        :class="[
                            'inline-flex items-center gap-2 px-4 py-2.5 rounded-2xl text-xs sm:text-sm font-extrabold transition cursor-pointer',
                            portalSection === 'riwayat'
                                ? 'bg-blue-600 text-white shadow-sm'
                                : 'bg-white dark:bg-slate-900 text-slate-600 dark:text-slate-300 border border-slate-200 dark:border-slate-800 hover:border-blue-300',
                        ]"
                    >
                        <Heart class="w-4 h-4" />
                        <span>Riwayat Donasi &amp; E-Kwitansi ({{ transactions.length }})</span>
                    </button>
                    <button
                        type="button"
                        @click="openNotificationTab"
                        :class="[
                            'inline-flex items-center gap-2 px-4 py-2.5 rounded-2xl text-xs sm:text-sm font-extrabold transition cursor-pointer',
                            portalSection === 'notifikasi'
                                ? 'bg-blue-600 text-white shadow-sm'
                                : 'bg-white dark:bg-slate-900 text-slate-600 dark:text-slate-300 border border-slate-200 dark:border-slate-800 hover:border-blue-300',
                        ]"
                    >
                        <Bell class="w-4 h-4" />
                        <span>Kotak Notifikasi &amp; Info ({{ notifications.length }})</span>
                    </button>
                </div>

                <!-- ==================== TAB A: RIWAYAT DONASI & E-KWITANSI ==================== -->
                <div v-if="portalSection === 'riwayat'" class="space-y-4">
                <!-- History Header + Status Filter -->
                <div class="flex flex-col sm:flex-row sm:items-center justify-between gap-3">
                    <h2 class="text-lg font-extrabold text-slate-900 dark:text-white">
                        Riwayat Donasi &amp; E-Kwitansi
                    </h2>
                    <div class="flex items-center gap-1.5">
                        <button
                            v-for="tab in [
                                { id: 'all', label: `Semua (${transactions.length})` },
                                { id: 'paid', label: 'Berhasil' },
                                { id: 'pending', label: 'Menunggu Pembayaran' },
                            ]"
                            :key="tab.id"
                            type="button"
                            @click="statusFilter = tab.id"
                            :class="[
                                'px-3.5 py-2 rounded-xl text-xs font-bold border transition cursor-pointer',
                                statusFilter === tab.id
                                    ? 'bg-blue-600 text-white border-blue-600'
                                    : 'bg-white dark:bg-slate-900 text-slate-600 dark:text-slate-300 border-slate-200 dark:border-slate-800',
                            ]"
                        >
                            {{ tab.label }}
                        </button>
                    </div>
                </div>

                <!-- Empty History -->
                <div
                    v-if="filteredTransactions.length === 0"
                    class="bg-white dark:bg-slate-900 rounded-3xl border border-dashed border-slate-300 dark:border-slate-700 p-10 text-center space-y-3"
                >
                    <Heart class="w-10 h-10 text-blue-500 mx-auto opacity-80" />
                    <p class="font-extrabold text-base text-slate-800 dark:text-slate-100">
                        Belum ada riwayat transaksi pada filter ini
                    </p>
                    <p class="text-xs text-slate-500 dark:text-slate-400">
                        Mulai salurkan zakat, infak, sedekah, atau wakaf Anda bersama LAZ Al Azhar Cilacap.
                    </p>
                    <Link
                        :href="route('programs.index')"
                        class="inline-flex items-center gap-1.5 px-5 py-2.5 rounded-xl bg-blue-600 hover:bg-blue-700 text-white text-xs font-bold transition"
                    >
                        Jelajahi Program Kebaikan →
                    </Link>
                </div>

                <!-- Transactions List -->
                <div v-else class="space-y-4">
                    <article
                        v-for="tx in filteredTransactions"
                        :key="tx.id"
                        class="bg-white dark:bg-slate-900 rounded-3xl border border-slate-200/90 dark:border-slate-800 p-5 sm:p-6 shadow-xs space-y-4"
                    >
                        <div class="flex flex-col sm:flex-row sm:items-start justify-between gap-3">
                            <div class="space-y-1">
                                <div class="flex items-center gap-2 flex-wrap">
                                    <span :class="['px-2.5 py-0.5 rounded-full text-[11px] font-bold', statusBadge(tx.status).cls]">
                                        {{ statusBadge(tx.status).label }}
                                    </span>
                                    <span class="text-xs font-mono font-bold text-slate-500 dark:text-slate-400">
                                        {{ tx.invoice_number }}
                                    </span>
                                    <span class="text-xs text-slate-400">• {{ tx.payment_channel }}</span>
                                </div>
                                <h3 class="font-extrabold text-base text-slate-900 dark:text-white">
                                    {{ tx.items?.[0]?.program_title }}
                                </h3>
                                <p class="text-xs text-slate-500 dark:text-slate-400">
                                    {{ tx.paid_at_formatted ? `Dibayar: ${tx.paid_at_formatted} WIB` : `Dibuat: ${tx.created_at_formatted} WIB` }}
                                    <span v-if="tx.items?.[0]?.category_name"> • Akad: {{ tx.items[0].category_name }}</span>
                                    <span v-if="tx.is_anonymous"> • Mode Hamba Allah</span>
                                </p>
                            </div>

                            <div class="sm:text-right">
                                <span class="text-xs text-slate-400 block">Nominal Donasi</span>
                                <span class="text-xl font-extrabold text-blue-700 dark:text-sky-400">
                                    {{ formatRupiah(tx.gross_amount) }}
                                </span>
                            </div>
                        </div>

                        <!-- Donor Prayer & Program Audio/Text Prayer -->
                        <div v-if="tx.items?.[0]?.prayer_message || tx.prayer_text" class="bg-sky-50/70 dark:bg-slate-800/60 rounded-2xl p-4 space-y-2.5 border border-sky-100 dark:border-slate-700 text-xs">
                            <p v-if="tx.items?.[0]?.prayer_message" class="text-slate-700 dark:text-slate-200 flex items-start gap-2">
                                <MessageSquare class="w-4 h-4 text-blue-600 shrink-0 mt-0.5" />
                                <span><strong>Hajat / Doa Anda:</strong> "{{ tx.items[0].prayer_message }}"</span>
                            </p>
                            <p v-if="tx.prayer_text" class="text-emerald-800 dark:text-emerald-300 leading-relaxed">
                                <strong>Doa Program LAZ Al Azhar:</strong> {{ tx.prayer_text }}
                            </p>
                            <div v-if="tx.prayer_voice_url" class="flex items-center gap-2 pt-1">
                                <Volume2 class="w-4 h-4 text-amber-500 shrink-0" />
                                <audio :src="tx.prayer_voice_url" controls preload="none" class="h-8 max-w-xs" />
                            </div>
                        </div>

                        <!-- Actions Row -->
                        <div class="pt-3 border-t border-slate-100 dark:border-slate-800 flex flex-wrap items-center justify-between gap-2">
                            <Link
                                :href="route('donations.status', tx.invoice_number)"
                                class="inline-flex items-center gap-1.5 text-xs font-bold text-slate-600 dark:text-slate-300 hover:text-blue-600"
                            >
                                <Clock v-if="tx.status === 'pending'" class="w-3.5 h-3.5 text-amber-500" />
                                {{ tx.status === 'pending' ? 'Lanjutkan Pembayaran (QRIS / VA) →' : 'Detail Transaksi →' }}
                            </Link>

                            <div class="flex items-center gap-2 flex-wrap">
                                <a
                                    v-if="tx.receipt_url"
                                    :href="tx.receipt_url"
                                    class="inline-flex items-center gap-1.5 px-3.5 py-2 rounded-xl bg-emerald-600 hover:bg-emerald-700 text-white text-xs font-bold transition"
                                >
                                    <Download class="w-3.5 h-3.5" />
                                    Unduh E-Kwitansi PDF
                                </a>
                                <Link
                                    v-if="tx.items?.[0]?.program_slug"
                                    :href="route('programs.show', tx.items[0].program_slug)"
                                    class="inline-flex items-center gap-1.5 px-3.5 py-2 rounded-xl bg-blue-50 dark:bg-slate-800 hover:bg-blue-100 text-blue-700 dark:text-sky-300 text-xs font-bold transition"
                                >
                                    <Heart class="w-3.5 h-3.5" />
                                    Donasi Lagi
                                </Link>
                            </div>
                        </div>
                    </article>
                </div>
                </div>

                <!-- ==================== TAB B: KOTAK NOTIFIKASI & BROADCAST ==================== -->
                <div v-else class="space-y-4">
                    <div class="flex flex-col sm:flex-row sm:items-center justify-between gap-3">
                        <div>
                            <h2 class="text-lg font-extrabold text-slate-900 dark:text-white">
                                Kotak Notifikasi, Info &amp; Broadcast
                            </h2>
                            <p class="text-xs text-slate-500 dark:text-slate-400">
                                Arsip kabar kebaikan, pengumuman resmi, dan broadcast yang pernah dikirim agar tidak terlewat.
                            </p>
                        </div>
                        <div class="flex flex-wrap items-center gap-1.5">
                            <button
                                v-for="nf in [
                                    { id: 'all', label: `Semua (${notifications.length})` },
                                    { id: 'info', label: 'Info Resmi' },
                                    { id: 'broadcast', label: 'Broadcast Push' },
                                    { id: 'category', label: 'Kategori / Personal' },
                                ]"
                                :key="nf.id"
                                type="button"
                                @click="notifFilter = nf.id"
                                :class="[
                                    'px-3 py-1.5 rounded-xl text-xs font-bold border transition cursor-pointer',
                                    notifFilter === nf.id
                                        ? 'bg-blue-600 text-white border-blue-600'
                                        : 'bg-white dark:bg-slate-900 text-slate-600 dark:text-slate-300 border-slate-200 dark:border-slate-800',
                                ]"
                            >
                                {{ nf.label }}
                            </button>
                        </div>
                    </div>

                    <div
                        v-if="filteredNotifications.length === 0"
                        class="bg-white dark:bg-slate-900 rounded-3xl border border-dashed border-slate-300 dark:border-slate-700 p-10 text-center space-y-3"
                    >
                        <Bell class="w-10 h-10 text-blue-500 mx-auto opacity-80" />
                        <p class="font-extrabold text-base text-slate-800 dark:text-slate-100">
                            Belum ada riwayat notifikasi pada kategori ini
                        </p>
                        <p class="text-xs text-slate-500 dark:text-slate-400">
                            Kabar kebaikan, promo kemitraan, dan info penyaluran terbaru akan tampil otomatis di sini.
                        </p>
                    </div>

                    <div v-else class="space-y-3">
                        <article
                            v-for="item in filteredNotifications"
                            :key="item.id"
                            class="bg-white dark:bg-slate-900 rounded-3xl border border-slate-200/90 dark:border-slate-800 p-4 sm:p-5 shadow-xs flex flex-col sm:flex-row gap-4 items-start justify-between"
                        >
                            <div class="flex items-start gap-3.5 min-w-0 flex-1">
                                <img
                                    v-if="item.image_url"
                                    :src="item.image_url"
                                    :alt="item.title"
                                    class="w-16 h-16 rounded-2xl object-cover border border-slate-200 dark:border-slate-700 shrink-0"
                                />
                                <div
                                    v-else
                                    class="w-12 h-12 rounded-2xl bg-blue-50 dark:bg-blue-950/60 text-blue-600 dark:text-sky-400 flex items-center justify-center shrink-0"
                                >
                                    <Newspaper v-if="item.source_type === 'info'" class="w-5 h-5" />
                                    <Megaphone v-else class="w-5 h-5" />
                                </div>

                                <div class="min-w-0 space-y-1">
                                    <div class="flex flex-wrap items-center gap-2">
                                        <span :class="['px-2.5 py-0.5 rounded-full text-[10px] font-extrabold', notifBadgeStyle(item.source_type)]">
                                            {{ item.badge }}
                                        </span>
                                        <span class="text-[11px] font-medium text-slate-400">
                                            {{ item.timestamp_formatted }}
                                        </span>
                                    </div>
                                    <h3 class="font-extrabold text-sm sm:text-base text-slate-900 dark:text-white leading-snug">
                                        {{ item.title }}
                                    </h3>
                                    <p class="text-xs text-slate-600 dark:text-slate-300 leading-relaxed whitespace-pre-line">
                                        {{ item.body }}
                                    </p>
                                </div>
                            </div>

                            <a
                                v-if="item.url"
                                :href="item.url"
                                class="shrink-0 inline-flex items-center gap-1.5 px-3.5 py-2 rounded-xl bg-blue-50 dark:bg-slate-800 hover:bg-blue-100 dark:hover:bg-slate-700 text-blue-700 dark:text-sky-300 text-xs font-bold transition"
                            >
                                <span>Buka Info</span>
                                <ExternalLink class="w-3.5 h-3.5" />
                            </a>
                        </article>
                    </div>
                </div>
            </div>
        </div>

        <!-- Edit Donor Profile Modal -->
        <div v-if="editProfileOpen" class="fixed inset-0 z-50 bg-slate-950/75 backdrop-blur-xs flex items-center justify-center p-4" @click.self="editProfileOpen = false">
            <div class="bg-white dark:bg-slate-900 rounded-3xl max-w-lg w-full max-h-[90vh] overflow-y-auto border border-slate-200 dark:border-slate-800 shadow-2xl">
                <div class="flex items-center justify-between px-6 py-4 border-b border-slate-200 dark:border-slate-800 bg-slate-50/70 dark:bg-slate-800/40 sticky top-0 z-10">
                    <h3 class="font-extrabold text-base text-slate-900 dark:text-white">Edit Profil Donatur</h3>
                    <button type="button" @click="editProfileOpen = false" class="p-1.5 rounded-lg text-slate-400 hover:bg-slate-200 cursor-pointer">
                        <X class="w-5 h-5" />
                    </button>
                </div>
                <form @submit.prevent="saveProfile" class="p-6 space-y-4 text-xs">
                    <!-- Foto Profil -->
                    <div class="flex items-center gap-4 p-3.5 rounded-2xl bg-slate-50 dark:bg-slate-800/60 border border-slate-200 dark:border-slate-700">
                        <div class="w-16 h-16 rounded-2xl bg-blue-100 dark:bg-blue-950/60 border border-blue-200 dark:border-blue-800 overflow-hidden flex items-center justify-center shrink-0">
                            <img v-if="displayedEditAvatar" :src="displayedEditAvatar" alt="Preview Avatar" class="w-full h-full object-cover" />
                            <UserCheck v-else class="w-7 h-7 text-blue-600 dark:text-sky-400" />
                        </div>
                        <div class="flex-1 min-w-0">
                            <p class="font-bold text-slate-800 dark:text-slate-100 mb-1">Foto Profil (Opsional)</p>
                            <div class="flex flex-wrap items-center gap-2">
                                <label class="inline-flex items-center gap-1.5 px-3 py-1.5 rounded-xl bg-blue-600 hover:bg-blue-700 text-white font-bold cursor-pointer transition">
                                    <Camera class="w-3.5 h-3.5" />
                                    <span>{{ displayedEditAvatar ? 'Ganti Foto' : 'Upload Foto' }}</span>
                                    <input
                                        ref="avatarInputRef"
                                        type="file"
                                        accept="image/jpeg,image/png,image/webp"
                                        class="hidden"
                                        @change="handleAvatarChange"
                                    />
                                </label>
                                <button
                                    v-if="displayedEditAvatar"
                                    type="button"
                                    @click="clearAvatar"
                                    class="inline-flex items-center gap-1 px-2.5 py-1.5 rounded-xl bg-rose-50 dark:bg-rose-950/50 text-rose-600 dark:text-rose-400 hover:bg-rose-100 font-bold cursor-pointer"
                                >
                                    <Trash2 class="w-3.5 h-3.5" />
                                    Hapus
                                </button>
                            </div>
                            <p class="text-[11px] text-slate-500 dark:text-slate-400 mt-1">Format JPG, PNG, atau WEBP maksimal 2 MB.</p>
                            <p v-if="profileForm.errors.avatar" class="text-[11px] text-rose-600 font-semibold mt-1">{{ profileForm.errors.avatar }}</p>
                        </div>
                    </div>

                    <div class="grid grid-cols-1 sm:grid-cols-2 gap-3.5">
                        <div>
                            <label class="block font-bold text-slate-700 dark:text-slate-200 mb-1.5">Nama Lengkap <span class="text-rose-500">*</span></label>
                            <input
                                v-model="profileForm.name"
                                type="text"
                                required
                                class="w-full px-3.5 py-2.5 rounded-xl border border-slate-300 dark:border-slate-700 bg-slate-50 dark:bg-slate-800 text-slate-900 dark:text-white text-sm focus:bg-white focus:border-blue-500 focus:outline-none"
                            />
                            <p v-if="profileForm.errors.name" class="text-[11px] text-rose-600 mt-1">{{ profileForm.errors.name }}</p>
                        </div>
                        <div>
                            <label class="block font-bold text-slate-700 dark:text-slate-200 mb-1.5">Jenis Kelamin</label>
                            <select
                                v-model="profileForm.gender"
                                class="w-full px-3.5 py-2.5 rounded-xl border border-slate-300 dark:border-slate-700 bg-slate-50 dark:bg-slate-800 text-slate-900 dark:text-white text-sm focus:bg-white focus:border-blue-500 focus:outline-none"
                            >
                                <option value="">Pilih Jenis Kelamin</option>
                                <option value="L">Laki-laki</option>
                                <option value="P">Perempuan</option>
                            </select>
                            <p v-if="profileForm.errors.gender" class="text-[11px] text-rose-600 mt-1">{{ profileForm.errors.gender }}</p>
                        </div>
                    </div>

                    <div class="grid grid-cols-1 sm:grid-cols-2 gap-3.5">
                        <div>
                            <label class="block font-bold text-slate-700 dark:text-slate-200 mb-1.5">Email (Opsional)</label>
                            <input
                                v-model="profileForm.email"
                                type="email"
                                placeholder="nama@email.com"
                                class="w-full px-3.5 py-2.5 rounded-xl border border-slate-300 dark:border-slate-700 bg-slate-50 dark:bg-slate-800 text-slate-900 dark:text-white text-sm focus:bg-white focus:border-blue-500 focus:outline-none"
                            />
                            <p v-if="profileForm.errors.email" class="text-[11px] text-rose-600 mt-1">{{ profileForm.errors.email }}</p>
                        </div>
                        <div>
                            <label class="block font-bold text-slate-700 dark:text-slate-200 mb-1.5">Kota / Kabupaten</label>
                            <input
                                v-model="profileForm.city"
                                type="text"
                                placeholder="Contoh: Cilacap"
                                class="w-full px-3.5 py-2.5 rounded-xl border border-slate-300 dark:border-slate-700 bg-slate-50 dark:bg-slate-800 text-slate-900 dark:text-white text-sm focus:bg-white focus:border-blue-500 focus:outline-none"
                            />
                            <p v-if="profileForm.errors.city" class="text-[11px] text-rose-600 mt-1">{{ profileForm.errors.city }}</p>
                        </div>
                    </div>

                    <div class="grid grid-cols-1 sm:grid-cols-2 gap-3.5">
                        <div>
                            <label class="block font-bold text-slate-700 dark:text-slate-200 mb-1.5">NPWP Muzakki (Opsional untuk BSZ Pajak)</label>
                            <input
                                v-model="profileForm.npwp"
                                type="text"
                                placeholder="Contoh: 12.345.678.9-012.000"
                                class="w-full px-3.5 py-2.5 rounded-xl border border-slate-300 dark:border-slate-700 bg-slate-50 dark:bg-slate-800 text-slate-900 dark:text-white text-sm focus:bg-white focus:border-blue-500 focus:outline-none"
                            />
                        </div>
                        <div>
                            <label class="block font-bold text-slate-700 dark:text-slate-200 mb-1.5">NIK / No. KTP (Opsional)</label>
                            <input
                                v-model="profileForm.nik"
                                type="text"
                                placeholder="16 digit NIK KTP"
                                class="w-full px-3.5 py-2.5 rounded-xl border border-slate-300 dark:border-slate-700 bg-slate-50 dark:bg-slate-800 text-slate-900 dark:text-white text-sm focus:bg-white focus:border-blue-500 focus:outline-none"
                            />
                        </div>
                    </div>

                    <div>
                        <label class="block font-bold text-slate-700 dark:text-slate-200 mb-1.5">Alamat Lengkap</label>
                        <textarea
                            v-model="profileForm.address"
                            rows="3"
                            placeholder="Nama jalan, RT/RW, kecamatan..."
                            class="w-full px-3.5 py-2.5 rounded-xl border border-slate-300 dark:border-slate-700 bg-slate-50 dark:bg-slate-800 text-slate-900 dark:text-white text-sm focus:bg-white focus:border-blue-500 focus:outline-none"
                        ></textarea>
                        <p v-if="profileForm.errors.address" class="text-[11px] text-rose-600 mt-1">{{ profileForm.errors.address }}</p>
                    </div>

                    <div class="flex justify-end gap-2 pt-2 border-t border-slate-200 dark:border-slate-800">
                        <button type="button" @click="editProfileOpen = false" class="px-4 py-2 rounded-xl border border-slate-300 dark:border-slate-700 font-bold cursor-pointer">
                            Batal
                        </button>
                        <button type="submit" :disabled="profileForm.processing" class="px-4 py-2 rounded-xl bg-blue-600 hover:bg-blue-700 text-white font-bold cursor-pointer disabled:opacity-60">
                            Simpan Perubahan
                        </button>
                    </div>
                </form>
            </div>
        </div>
    </PublicLayout>
</template>
