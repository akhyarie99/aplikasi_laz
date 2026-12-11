<script setup>
import { ref } from 'vue';
import { Head, router, useForm, usePage } from '@inertiajs/vue3';
import axios from 'axios';
import AdminLayout from '@/Layouts/AdminLayout.vue';
import LazLogo from '@/Components/LazLogo.vue';
import {
    RefreshCw,
    Save,
    Send,
    CalendarClock,
    Building2,
    Users,
    Bell,
    CreditCard,
    LogOut,
    ChevronRight,
    Plus,
    Pencil,
    Trash2,
    X,
    Eye,
    EyeOff,
    CheckCircle2,
    Landmark,
    Copy,
} from 'lucide-vue-next';

const props = defineProps({
    activeTab: {
        type: String,
        default: 'whatsapp',
    },
    reportGroupJid: String,
    baseUrl: String,
    apiKey: String,
    profile: Object,
    payment: Object,
    moota: Object,
    users: Array,
    pushStats: Object,
    publishedInfos: {
        type: Array,
        default: () => [],
    },
});

const page = usePage();
const currentTab = ref(props.activeTab || 'whatsapp');

function selectTab(tab) {
    currentTab.value = tab;
}

// 1. Profil Lembaga Form
const logoPreview = ref(props.profile?.logo_url || null);
const profileForm = useForm({
    brand_name: props.profile?.brand_name || 'LAZ Al Azhar',
    brand_subtitle: props.profile?.brand_subtitle || 'Perwakilan Cilacap',
    name: props.profile?.name || '',
    tagline: props.profile?.tagline || '',
    address: props.profile?.address || '',
    phone: props.profile?.phone || '',
    email: props.profile?.email || '',
    hours: props.profile?.hours || '',
    leader_name: props.profile?.leader_name || '',
    social_facebook: props.profile?.social_facebook || '',
    social_instagram: props.profile?.social_instagram || '',
    social_youtube: props.profile?.social_youtube || '',
    social_tiktok: props.profile?.social_tiktok || '',
    legal_sk_kemenkumham: props.profile?.legal_sk_kemenkumham || '',
    legal_sk_baznas: props.profile?.legal_sk_baznas || '',
    legal_npwp: props.profile?.legal_npwp || '',
    legal_akta_notaris: props.profile?.legal_akta_notaris || '',
    privacy_policy: props.profile?.privacy_policy || '',
    terms_conditions: props.profile?.terms_conditions || '',
    google_maps_url: props.profile?.google_maps_url || '',
    google_maps_embed: props.profile?.google_maps_embed || '',
    receipt_template: props.profile?.receipt_template || 'modern',
    receipt_bank_info: props.profile?.receipt_bank_info || '',
    receipt_quote: props.profile?.receipt_quote || '',
    receipt_checklist_items: props.profile?.receipt_checklist_items || '',
    receipt_stamp: null,
    remove_receipt_stamp: false,
    logo: null,
    remove_logo: false,
});

const stampPreview = ref(props.profile?.receipt_stamp_url || null);

function onStampChange(event) {
    const file = event.target.files?.[0];
    profileForm.receipt_stamp = file || null;
    if (file) {
        profileForm.remove_receipt_stamp = false;
        stampPreview.value = URL.createObjectURL(file);
    }
}

function clearStamp() {
    profileForm.receipt_stamp = null;
    profileForm.remove_receipt_stamp = true;
    stampPreview.value = null;
}

function onLogoChange(event) {
    const file = event.target.files?.[0];
    profileForm.logo = file || null;
    if (file) {
        profileForm.remove_logo = false;
        logoPreview.value = URL.createObjectURL(file);
    }
}

function saveProfile() {
    profileForm.post(route('admin.settings.profile.update'), {
        forceFormData: true,
        preserveScroll: true,
    });
}

// 2. Pengguna Admin CRUD
const userModalOpen = ref(false);
const editingUserId = ref(null);
const userForm = useForm({
    name: '',
    email: '',
    role: 'admin_keuangan',
    phone: '',
    password: '',
});

const roleLabels = {
    super_admin: 'Super Admin',
    admin_keuangan: 'Admin Keuangan',
    admin_program: 'Admin Program',
    pimpinan: 'Pimpinan (Read-Only)',
};

function openCreateUser() {
    editingUserId.value = null;
    userForm.reset();
    userForm.role = 'admin_keuangan';
    userModalOpen.value = true;
}

function openEditUser(u) {
    editingUserId.value = u.id;
    userForm.name = u.name;
    userForm.email = u.email;
    userForm.role = u.role;
    userForm.phone = u.phone || '';
    userForm.password = '';
    userModalOpen.value = true;
}

function submitUser() {
    if (editingUserId.value) {
        userForm.put(route('admin.settings.users.update', editingUserId.value), {
            preserveScroll: true,
            onSuccess: () => {
                userModalOpen.value = false;
            },
        });
    } else {
        userForm.post(route('admin.settings.users.store'), {
            preserveScroll: true,
            onSuccess: () => {
                userModalOpen.value = false;
            },
        });
    }
}

function deleteUser(u) {
    if (confirm(`Hapus pengguna "${u.name}"?`)) {
        router.delete(route('admin.settings.users.destroy', u.id), { preserveScroll: true });
    }
}

// 3. WhatsApp Settings & Test
const groups = ref([]);
const loadingGroups = ref(false);
const groupError = ref('');
const showWaKey = ref(false);

const groupForm = useForm({
    report_group_jid: props.reportGroupJid || '',
    base_url: props.baseUrl || 'https://crm.waresponder.com/api/v1',
    api_key: props.apiKey || '',
});

const testForm = useForm({
    target: props.reportGroupJid || '',
    message: 'Tes koneksi WhatsApp API crm.waresponder.com dari Aplikasi Donasi LAZ Al Azhar Cilacap.',
});

async function fetchGroups() {
    loadingGroups.value = true;
    groupError.value = '';
    try {
        const res = await axios.get(route('admin.settings.whatsapp.groups'));
        groups.value = res.data.groups || [];
    } catch (err) {
        groupError.value = err.response?.data?.error || 'Gagal mengambil daftar grup WhatsApp.';
    } finally {
        loadingGroups.value = false;
    }
}

function saveGroup() {
    groupForm.post(route('admin.settings.whatsapp.update'), { preserveScroll: true });
}

function sendTest() {
    testForm.post(route('admin.settings.whatsapp.test'), { preserveScroll: true });
}

function triggerDailyReport() {
    router.post(route('admin.settings.whatsapp.daily-now'), {}, { preserveScroll: true });
}

// 3b. Web Push Broadcast Form
const pushImagePreview = ref(null);
const pushForm = useForm({
    title: 'Kabar Kebaikan LAZ Al Azhar Cilacap',
    body: 'Mari salurkan sedekah terbaik hari ini untuk program anak yatim dan air bersih.',
    url: '/program',
    target_group: 'all',
    image: null,
    image_url: '',
});

function onPickInfoForPush(event) {
    const id = Number(event.target.value);
    const info = props.publishedInfos.find((i) => i.id === id);
    if (!info) return;
    pushForm.title = info.title;
    pushForm.body = info.excerpt;
    pushForm.url = info.url;
    pushForm.image = null;
    pushForm.image_url = info.image_url || '';
    pushImagePreview.value = info.image_url || null;
}

function onPushImageChange(event) {
    const file = event.target.files?.[0];
    pushForm.image = file || null;
    if (file) {
        pushForm.image_url = '';
        pushImagePreview.value = URL.createObjectURL(file);
    }
}

function sendPushBroadcast() {
    pushForm.post(route('admin.settings.push.broadcast'), {
        forceFormData: true,
        preserveScroll: true,
    });
}

// 4. Midtrans & Moota Payment Settings
const showServerKey = ref(false);
const showMootaSecret = ref(false);
const showMootaApi = ref(false);
const loadingMootaBanks = ref(false);
const mootaBankError = ref('');
const copiedMootaWebhook = ref(false);

const paymentForm = useForm({
    midtrans_enabled: props.payment?.midtrans_enabled !== false,
    is_production: Boolean(props.payment?.is_production),
    server_key: props.payment?.server_key || '',
    client_key: props.payment?.client_key || '',
});

const mootaForm = useForm({
    enabled: Boolean(props.moota?.enabled),
    secret_token: props.moota?.secret_token || '',
    api_key: props.moota?.api_key || '',
    accounts: (props.moota?.accounts || []).length
        ? props.moota.accounts.map((a) => ({ ...a }))
        : [
              {
                  bank_code: 'bsi',
                  bank_name: 'Bank Syariah Indonesia (BSI)',
                  account_number: '',
                  account_holder: props.profile?.name || 'LAZ Al Azhar Cilacap',
                  moota_bank_id: '',
              },
          ],
});

const mootaBankOptions = [
    { code: 'bsi', name: 'Bank Syariah Indonesia (BSI)' },
    { code: 'bri', name: 'Bank BRI' },
    { code: 'bni', name: 'Bank BNI' },
    { code: 'mandiri', name: 'Bank Mandiri' },
    { code: 'bca', name: 'Bank BCA' },
    { code: 'muamalat', name: 'Bank Muamalat' },
    { code: 'btn', name: 'Bank BTN' },
    { code: 'bank', name: 'Bank Lainnya' },
];

function addMootaAccount() {
    mootaForm.accounts.push({
        bank_code: 'bsi',
        bank_name: 'Bank Syariah Indonesia (BSI)',
        account_number: '',
        account_holder: props.profile?.name || 'LAZ Al Azhar Cilacap',
        moota_bank_id: '',
    });
}

function removeMootaAccount(index) {
    if (mootaForm.accounts.length <= 1) return;
    mootaForm.accounts.splice(index, 1);
}

function onSelectMootaBank(acc) {
    const found = mootaBankOptions.find((b) => b.code === acc.bank_code);
    if (found && (!acc.bank_name || mootaBankOptions.some((b) => b.name === acc.bank_name))) {
        acc.bank_name = found.name;
    }
}

function saveMoota() {
    mootaForm.post(route('admin.settings.moota.update'), { preserveScroll: true });
}

function testMoota() {
    router.post(route('admin.settings.moota.test'), {}, { preserveScroll: true });
}

async function fetchMootaBanks() {
    loadingMootaBanks.value = true;
    mootaBankError.value = '';
    try {
        const res = await axios.get(route('admin.settings.moota.banks'));
        if (Array.isArray(res.data?.banks) && res.data.banks.length > 0) {
            mootaForm.accounts = res.data.banks;
        } else {
            mootaBankError.value = 'Belum ada rekening bank terdaftar di akun Moota Anda.';
        }
    } catch (e) {
        mootaBankError.value = e?.response?.data?.message || 'Gagal mengambil daftar rekening. Simpan API Key Moota dulu.';
    } finally {
        loadingMootaBanks.value = false;
    }
}

function copyMootaWebhookUrl() {
    const url = props.moota?.webhook_url || `${window.location.origin}/api/webhooks/moota`;
    navigator.clipboard?.writeText(url);
    copiedMootaWebhook.value = true;
    setTimeout(() => {
        copiedMootaWebhook.value = false;
    }, 2000);
}

function savePayment() {
    paymentForm.post(route('admin.settings.payment.update'), { preserveScroll: true });
}

function testPayment() {
    router.post(route('admin.settings.payment.test'), {}, { preserveScroll: true });
}

function logout() {
    router.post(route('logout'));
}
</script>

<template>
    <Head title="Pengaturan Sistem" />
    <AdminLayout>
        <template #header>Pengaturan Sistem</template>

        <!-- 4 Interactive Navigation Cards -->
        <div class="grid grid-cols-1 md:grid-cols-2 lg:grid-cols-4 gap-3.5">
            <button
                type="button"
                @click="selectTab('profile')"
                :class="[
                    'text-left bg-white dark:bg-slate-900 rounded-2xl border p-4 flex items-center justify-between transition cursor-pointer',
                    currentTab === 'profile'
                        ? 'border-blue-600 ring-2 ring-blue-600/20 shadow-sm'
                        : 'border-slate-200 dark:border-slate-800 hover:border-blue-300',
                ]"
            >
                <div class="flex items-center gap-3">
                    <div class="w-10 h-10 rounded-xl bg-blue-50 dark:bg-blue-950 text-blue-600 dark:text-sky-400 flex items-center justify-center">
                        <Building2 class="w-5 h-5" />
                    </div>
                    <div>
                        <div class="text-xs font-bold text-slate-900 dark:text-white">Profil Lembaga</div>
                        <div class="text-[11px] text-slate-400 truncate max-w-[140px]">{{ profileForm.name }}</div>
                    </div>
                </div>
                <ChevronRight :class="['w-4 h-4', currentTab === 'profile' ? 'text-blue-600' : 'text-slate-400']" />
            </button>

            <button
                type="button"
                @click="selectTab('users')"
                :class="[
                    'text-left bg-white dark:bg-slate-900 rounded-2xl border p-4 flex items-center justify-between transition cursor-pointer',
                    currentTab === 'users'
                        ? 'border-blue-600 ring-2 ring-blue-600/20 shadow-sm'
                        : 'border-slate-200 dark:border-slate-800 hover:border-blue-300',
                ]"
            >
                <div class="flex items-center gap-3">
                    <div class="w-10 h-10 rounded-xl bg-emerald-50 dark:bg-emerald-950 text-emerald-600 dark:text-emerald-400 flex items-center justify-center">
                        <Users class="w-5 h-5" />
                    </div>
                    <div>
                        <div class="text-xs font-bold text-slate-900 dark:text-white">Pengguna Admin</div>
                        <div class="text-[11px] text-slate-400">{{ users.length }} Akun RBAC Aktif</div>
                    </div>
                </div>
                <ChevronRight :class="['w-4 h-4', currentTab === 'users' ? 'text-blue-600' : 'text-slate-400']" />
            </button>

            <button
                type="button"
                @click="selectTab('whatsapp')"
                :class="[
                    'text-left bg-white dark:bg-slate-900 rounded-2xl border p-4 flex items-center justify-between transition cursor-pointer',
                    currentTab === 'whatsapp'
                        ? 'border-blue-600 ring-2 ring-blue-600/20 shadow-sm'
                        : 'border-slate-200 dark:border-slate-800 hover:border-blue-300',
                ]"
            >
                <div class="flex items-center gap-3">
                    <div class="w-10 h-10 rounded-xl bg-amber-50 dark:bg-amber-950 text-amber-600 dark:text-amber-400 flex items-center justify-center">
                        <Bell class="w-5 h-5" />
                    </div>
                    <div>
                        <div class="text-xs font-bold text-slate-900 dark:text-white">Notifikasi WhatsApp</div>
                        <div class="text-[11px] text-emerald-600 dark:text-emerald-400">WaResponder v1</div>
                    </div>
                </div>
                <ChevronRight :class="['w-4 h-4', currentTab === 'whatsapp' ? 'text-blue-600' : 'text-slate-400']" />
            </button>

            <button
                type="button"
                @click="selectTab('payment')"
                :class="[
                    'text-left bg-white dark:bg-slate-900 rounded-2xl border p-4 flex items-center justify-between transition cursor-pointer',
                    currentTab === 'payment'
                        ? 'border-blue-600 ring-2 ring-blue-600/20 shadow-sm'
                        : 'border-slate-200 dark:border-slate-800 hover:border-blue-300',
                ]"
            >
                <div class="flex items-center gap-3">
                    <div class="w-10 h-10 rounded-xl bg-purple-50 dark:bg-purple-950 text-purple-600 dark:text-purple-400 flex items-center justify-center">
                        <CreditCard class="w-5 h-5" />
                    </div>
                    <div>
                        <div class="text-xs font-bold text-slate-900 dark:text-white">Metode Pembayaran</div>
                        <div class="text-[11px] text-slate-400">
                            Midtrans {{ paymentForm.is_production ? 'Production' : 'Sandbox' }}
                        </div>
                    </div>
                </div>
                <ChevronRight :class="['w-4 h-4', currentTab === 'payment' ? 'text-blue-600' : 'text-slate-400']" />
            </button>
        </div>

        <!-- TAB 1: PROFIL LEMBAGA -->
        <div v-if="currentTab === 'profile'" class="max-w-3xl bg-white dark:bg-slate-900 rounded-2xl border border-slate-200 dark:border-slate-800 p-6 shadow-xs space-y-5">
            <div>
                <h2 class="font-bold text-slate-900 dark:text-white text-base">Logo, Nama &amp; Profil Lembaga</h2>
                <p class="text-xs text-slate-500 dark:text-slate-400 mt-0.5">
                    Perubahan logo dan nama langsung diterapkan pada header publik, sidebar admin, halaman login, dan kop surat PDF.
                </p>
            </div>

            <form @submit.prevent="saveProfile" class="space-y-4">
                <!-- Logo Preview & Upload -->
                <div class="bg-slate-50 dark:bg-slate-800/70 border border-slate-200 dark:border-slate-700 rounded-2xl p-4 flex flex-col sm:flex-row sm:items-center gap-4">
                    <div class="w-16 h-16 rounded-2xl bg-white dark:bg-slate-900 border border-slate-200 dark:border-slate-700 p-1.5 flex items-center justify-center shrink-0">
                        <LazLogo size-class="w-12 h-12" :src="logoPreview" :force-default="profileForm.remove_logo" />
                    </div>
                    <div class="flex-1 space-y-2">
                        <label class="block text-xs font-bold text-slate-700 dark:text-slate-200">
                            Logo Lembaga (PNG / JPG / SVG / WEBP, max 2MB)
                        </label>
                        <input
                            type="file"
                            accept=".png,.jpg,.jpeg,.webp,.svg,image/*"
                            @change="onLogoChange"
                            class="text-xs text-slate-600 dark:text-slate-300"
                        />
                        <label v-if="props.profile?.logo_url" class="flex items-center gap-1.5 text-xs text-red-600 dark:text-red-400 cursor-pointer">
                            <input v-model="profileForm.remove_logo" type="checkbox" class="rounded border-slate-300 text-red-600" />
                            Kembalikan ke logo default (hapus logo kustom)
                        </label>
                        <p v-if="profileForm.errors.logo" class="text-xs text-red-600">{{ profileForm.errors.logo }}</p>
                    </div>
                </div>

                <div class="grid grid-cols-1 sm:grid-cols-2 gap-4">
                    <div>
                        <label class="block text-xs font-bold text-slate-600 dark:text-slate-300 mb-1">Nama Pendek / Brand (Header &amp; Sidebar)</label>
                        <input v-model="profileForm.brand_name" type="text" required placeholder="LAZ Al Azhar" class="w-full px-3.5 py-2.5 rounded-xl border border-slate-300 dark:border-slate-700 bg-white dark:bg-slate-800 text-slate-900 dark:text-white text-sm" />
                    </div>
                    <div>
                        <label class="block text-xs font-bold text-slate-600 dark:text-slate-300 mb-1">Subjudul / Wilayah</label>
                        <input v-model="profileForm.brand_subtitle" type="text" required placeholder="Perwakilan Cilacap" class="w-full px-3.5 py-2.5 rounded-xl border border-slate-300 dark:border-slate-700 bg-white dark:bg-slate-800 text-slate-900 dark:text-white text-sm" />
                    </div>
                </div>

                <div class="grid grid-cols-1 sm:grid-cols-2 gap-4">
                    <div>
                        <label class="block text-xs font-bold text-slate-600 dark:text-slate-300 mb-1">Nama Lengkap Lembaga (Kop PDF &amp; Kontak)</label>
                        <input v-model="profileForm.name" type="text" required class="w-full px-3.5 py-2.5 rounded-xl border border-slate-300 dark:border-slate-700 bg-white dark:bg-slate-800 text-slate-900 dark:text-white text-sm" />
                    </div>
                    <div>
                        <label class="block text-xs font-bold text-slate-600 dark:text-slate-300 mb-1">Tagline</label>
                        <input v-model="profileForm.tagline" type="text" required class="w-full px-3.5 py-2.5 rounded-xl border border-slate-300 dark:border-slate-700 bg-white dark:bg-slate-800 text-slate-900 dark:text-white text-sm" />
                    </div>
                </div>

                <div>
                    <label class="block text-xs font-bold text-slate-600 dark:text-slate-300 mb-1">Alamat Kantor Layanan</label>
                    <textarea v-model="profileForm.address" rows="2" required class="w-full px-3.5 py-2 rounded-xl border border-slate-300 dark:border-slate-700 bg-white dark:bg-slate-800 text-slate-900 dark:text-white text-sm"></textarea>
                </div>

                <div class="grid grid-cols-1 sm:grid-cols-2 gap-4">
                    <div>
                        <label class="block text-xs font-bold text-slate-600 dark:text-slate-300 mb-1">Nomor Telepon / WhatsApp Layanan</label>
                        <input v-model="profileForm.phone" type="text" class="w-full px-3.5 py-2.5 rounded-xl border border-slate-300 dark:border-slate-700 bg-white dark:bg-slate-800 text-slate-900 dark:text-white text-sm" />
                    </div>
                    <div>
                        <label class="block text-xs font-bold text-slate-600 dark:text-slate-300 mb-1">Email Resmi</label>
                        <input v-model="profileForm.email" type="email" class="w-full px-3.5 py-2.5 rounded-xl border border-slate-300 dark:border-slate-700 bg-white dark:bg-slate-800 text-slate-900 dark:text-white text-sm" />
                    </div>
                </div>

                <div class="grid grid-cols-1 sm:grid-cols-2 gap-4">
                    <div>
                        <label class="block text-xs font-bold text-slate-600 dark:text-slate-300 mb-1">Jam Operasional</label>
                        <input v-model="profileForm.hours" type="text" class="w-full px-3.5 py-2.5 rounded-xl border border-slate-300 dark:border-slate-700 bg-white dark:bg-slate-800 text-slate-900 dark:text-white text-sm" />
                    </div>
                    <div>
                        <label class="block text-xs font-bold text-slate-600 dark:text-slate-300 mb-1">Nama Pimpinan / Kepala Perwakilan</label>
                        <input v-model="profileForm.leader_name" type="text" class="w-full px-3.5 py-2.5 rounded-xl border border-slate-300 dark:border-slate-700 bg-white dark:bg-slate-800 text-slate-900 dark:text-white text-sm" />
                    </div>
                </div>

                <!-- Desain & Template E-Kwitansi PDF -->
                <div class="pt-4 border-t border-slate-200 dark:border-slate-800 space-y-4">
                    <div>
                        <h3 class="text-sm font-bold text-slate-900 dark:text-white">Desain E-Kwitansi PDF, Stempel &amp; Rekening Resmi</h3>
                        <p class="text-[11px] text-slate-500 dark:text-slate-400">Pilih format tampilan E-Kwitansi PDF resmi lembaga yang dikirim via Web &amp; WhatsApp, lengkap dengan QR verifikasi &amp; info BSZ pajak.</p>
                    </div>

                    <div class="grid grid-cols-1 sm:grid-cols-2 gap-3">
                        <button
                            type="button"
                            @click="profileForm.receipt_template = 'modern'"
                            :class="[
                                'p-4 rounded-2xl border text-left transition cursor-pointer space-y-1',
                                profileForm.receipt_template === 'modern'
                                    ? 'border-blue-600 bg-blue-50/70 dark:bg-blue-950/40 ring-2 ring-blue-500/20'
                                    : 'border-slate-200 dark:border-slate-700 bg-slate-50 dark:bg-slate-800/50',
                            ]"
                        >
                            <span class="block text-xs font-extrabold text-slate-900 dark:text-white">
                                📄 Modern Resmi (Portrait A4)
                            </span>
                            <span class="block text-[11px] text-slate-500 dark:text-slate-400">
                                Format tabel rincian PSAK 109, NPWP/NIK Muzakki, badge lunas, QR verifikasi &amp; BSZ.
                            </span>
                        </button>

                        <button
                            type="button"
                            @click="profileForm.receipt_template = 'classic'"
                            :class="[
                                'p-4 rounded-2xl border text-left transition cursor-pointer space-y-1',
                                profileForm.receipt_template === 'classic'
                                    ? 'border-blue-600 bg-blue-50/70 dark:bg-blue-950/40 ring-2 ring-blue-500/20'
                                    : 'border-slate-200 dark:border-slate-700 bg-slate-50 dark:bg-slate-800/50',
                            ]"
                        >
                            <span class="block text-xs font-extrabold text-slate-900 dark:text-white">
                                🧾 Kwitansi Digital Klasik (Landscape 1 Halaman)
                            </span>
                            <span class="block text-[11px] text-slate-500 dark:text-slate-400">
                                Bingkai ganda khas lembaga, checklist program 2 kolom, kutipan ayat, stempel TTD &amp; no. rekening.
                            </span>
                        </button>
                    </div>

                    <div class="grid grid-cols-1 sm:grid-cols-2 gap-4 items-start">
                        <div>
                            <label class="block text-xs font-bold text-slate-600 dark:text-slate-300 mb-1">Upload Gambar Stempel / TTD Petugas (PNG Transparan disarankan)</label>
                            <div class="p-3 rounded-xl border border-slate-200 dark:border-slate-700 bg-slate-50 dark:bg-slate-800/50 flex items-center gap-3">
                                <div class="w-16 h-12 rounded-lg bg-white dark:bg-slate-900 border border-slate-200 dark:border-slate-700 flex items-center justify-center overflow-hidden shrink-0">
                                    <img v-if="stampPreview" :src="stampPreview" alt="Stempel Preview" class="max-h-full max-w-full object-contain" />
                                    <span v-else class="text-[10px] text-slate-400">Kosong</span>
                                </div>
                                <div class="flex flex-wrap items-center gap-2">
                                    <input type="file" accept="image/png,image/jpeg,image/webp" @change="onStampChange" class="text-[11px] text-slate-600 dark:text-slate-300 file:mr-2 file:py-1 file:px-2.5 file:rounded-lg file:border-0 file:bg-blue-600 file:text-white file:font-bold cursor-pointer" />
                                    <button v-if="stampPreview" type="button" @click="clearStamp" class="text-[11px] font-bold text-rose-600 hover:underline cursor-pointer">Hapus Stempel</button>
                                </div>
                            </div>
                        </div>

                        <div>
                            <label class="block text-xs font-bold text-slate-600 dark:text-slate-300 mb-1">Info Rekening Transfer Resmi (Tampil di Kwitansi)</label>
                            <textarea v-model="profileForm.receipt_bank_info" rows="2" placeholder="BSI 7125 777 777&#10;a.n LAZ Al Azhar Cilacap" class="w-full px-3.5 py-2 rounded-xl border border-slate-300 dark:border-slate-700 bg-white dark:bg-slate-800 text-slate-900 dark:text-white text-xs"></textarea>
                        </div>
                    </div>

                    <div class="grid grid-cols-1 sm:grid-cols-2 gap-3.5">
                        <div>
                            <label class="block text-xs font-bold text-slate-600 dark:text-slate-300 mb-1">Daftar Opsi Checklist Program (Template Klasik, pisahkan koma)</label>
                            <textarea v-model="profileForm.receipt_checklist_items" rows="2" class="w-full px-3.5 py-2 rounded-xl border border-slate-300 dark:border-slate-700 bg-white dark:bg-slate-800 text-slate-900 dark:text-white text-xs"></textarea>
                        </div>
                        <div>
                            <label class="block text-xs font-bold text-slate-600 dark:text-slate-300 mb-1">Kutipan Ayat / Firman Allah (Template Klasik)</label>
                            <textarea v-model="profileForm.receipt_quote" rows="2" class="w-full px-3.5 py-2 rounded-xl border border-slate-300 dark:border-slate-700 bg-white dark:bg-slate-800 text-slate-900 dark:text-white text-xs"></textarea>
                        </div>
                    </div>
                </div>

                <!-- Google Maps Kantor Layanan -->
                <div class="pt-4 border-t border-slate-200 dark:border-slate-800 space-y-3">
                    <div>
                        <h4 class="font-bold text-slate-800 dark:text-slate-100 text-sm">Peta Lokasi Google Maps (Halaman Kontak)</h4>
                        <p class="text-xs text-slate-500 dark:text-slate-400">Opsional: isi link Google Maps &amp; embed peta (bisa paste kode &lt;iframe&gt; dari Google Maps). Jika dikosongkan, peta otomatis mencari berdasarkan Alamat Kantor di atas.</p>
                    </div>
                    <div class="grid grid-cols-1 sm:grid-cols-2 gap-3">
                        <div>
                            <label class="block text-xs font-bold text-slate-600 dark:text-slate-300 mb-1">Link Google Maps (Tombol Buka Peta)</label>
                            <input v-model="profileForm.google_maps_url" type="text" placeholder="https://maps.google.com/?q=..." class="w-full px-3.5 py-2 rounded-xl border border-slate-300 dark:border-slate-700 bg-white dark:bg-slate-800 text-slate-900 dark:text-white text-xs" />
                        </div>
                        <div>
                            <label class="block text-xs font-bold text-slate-600 dark:text-slate-300 mb-1">URL / Kode Embed Iframe Google Maps</label>
                            <input v-model="profileForm.google_maps_embed" type="text" placeholder="Paste link https://www.google.com/maps/embed... atau <iframe...>" class="w-full px-3.5 py-2 rounded-xl border border-slate-300 dark:border-slate-700 bg-white dark:bg-slate-800 text-slate-900 dark:text-white text-xs" />
                        </div>
                    </div>
                </div>

                <!-- Media Sosial Footer (Ikuti Kami) -->
                <div class="pt-4 border-t border-slate-200 dark:border-slate-800 space-y-3">
                    <div>
                        <h3 class="text-sm font-bold text-slate-900 dark:text-white">Pengaturan Media Sosial Footer (Ikuti Kami)</h3>
                        <p class="text-[11px] text-slate-500 dark:text-slate-400">Kosongkan URL jika ikon media sosial tersebut tidak ingin ditampilkan.</p>
                    </div>
                    <div class="grid grid-cols-1 sm:grid-cols-2 gap-3.5">
                        <div>
                            <label class="block text-xs font-bold text-slate-600 dark:text-slate-300 mb-1">URL Facebook</label>
                            <input v-model="profileForm.social_facebook" type="text" placeholder="https://facebook.com/..." class="w-full px-3.5 py-2 rounded-xl border border-slate-300 dark:border-slate-700 bg-white dark:bg-slate-800 text-slate-900 dark:text-white text-xs" />
                        </div>
                        <div>
                            <label class="block text-xs font-bold text-slate-600 dark:text-slate-300 mb-1">URL Instagram</label>
                            <input v-model="profileForm.social_instagram" type="text" placeholder="https://instagram.com/..." class="w-full px-3.5 py-2 rounded-xl border border-slate-300 dark:border-slate-700 bg-white dark:bg-slate-800 text-slate-900 dark:text-white text-xs" />
                        </div>
                        <div>
                            <label class="block text-xs font-bold text-slate-600 dark:text-slate-300 mb-1">URL YouTube</label>
                            <input v-model="profileForm.social_youtube" type="text" placeholder="https://youtube.com/..." class="w-full px-3.5 py-2 rounded-xl border border-slate-300 dark:border-slate-700 bg-white dark:bg-slate-800 text-slate-900 dark:text-white text-xs" />
                        </div>
                        <div>
                            <label class="block text-xs font-bold text-slate-600 dark:text-slate-300 mb-1">URL TikTok (Opsional)</label>
                            <input v-model="profileForm.social_tiktok" type="text" placeholder="https://tiktok.com/@..." class="w-full px-3.5 py-2 rounded-xl border border-slate-300 dark:border-slate-700 bg-white dark:bg-slate-800 text-slate-900 dark:text-white text-xs" />
                        </div>
                    </div>
                </div>

                <!-- Legalitas Lembaga di Footer -->
                <div class="pt-4 border-t border-slate-200 dark:border-slate-800 space-y-3">
                    <div>
                        <h3 class="text-sm font-bold text-slate-900 dark:text-white">Legalitas Lembaga (Tampil di Footer)</h3>
                        <p class="text-[11px] text-slate-500 dark:text-slate-400">Cantumkan nomor SK Kemenkumham, Izin Operasional LAZ, NPWP, dan Akta Notaris.</p>
                    </div>
                    <div class="grid grid-cols-1 sm:grid-cols-2 gap-3.5">
                        <div>
                            <label class="block text-xs font-bold text-slate-600 dark:text-slate-300 mb-1">SK Kemenkumham</label>
                            <input v-model="profileForm.legal_sk_kemenkumham" type="text" placeholder="SK Kemenkumham: AHU-..." class="w-full px-3.5 py-2 rounded-xl border border-slate-300 dark:border-slate-700 bg-white dark:bg-slate-800 text-slate-900 dark:text-white text-xs" />
                        </div>
                        <div>
                            <label class="block text-xs font-bold text-slate-600 dark:text-slate-300 mb-1">Izin Operasional / SK LAZNAS</label>
                            <input v-model="profileForm.legal_sk_baznas" type="text" placeholder="SK Kemenag RI No. ..." class="w-full px-3.5 py-2 rounded-xl border border-slate-300 dark:border-slate-700 bg-white dark:bg-slate-800 text-slate-900 dark:text-white text-xs" />
                        </div>
                        <div>
                            <label class="block text-xs font-bold text-slate-600 dark:text-slate-300 mb-1">NPWP Lembaga</label>
                            <input v-model="profileForm.legal_npwp" type="text" placeholder="NPWP: 84.070.338.3-522.000" class="w-full px-3.5 py-2 rounded-xl border border-slate-300 dark:border-slate-700 bg-white dark:bg-slate-800 text-slate-900 dark:text-white text-xs" />
                        </div>
                        <div>
                            <label class="block text-xs font-bold text-slate-600 dark:text-slate-300 mb-1">Akta Notaris</label>
                            <input v-model="profileForm.legal_akta_notaris" type="text" placeholder="Akta Notaris: Nomor ..." class="w-full px-3.5 py-2 rounded-xl border border-slate-300 dark:border-slate-700 bg-white dark:bg-slate-800 text-slate-900 dark:text-white text-xs" />
                        </div>
                    </div>
                </div>

                <!-- Kebijakan Privasi & Syarat Ketentuan -->
                <div class="pt-4 border-t border-slate-200 dark:border-slate-800 space-y-3">
                    <div>
                        <h3 class="text-sm font-bold text-slate-900 dark:text-white">Konten Kebijakan Privasi &amp; Syarat Ketentuan</h3>
                        <p class="text-[11px] text-slate-500 dark:text-slate-400">Teks ini ditampilkan pada halaman `/kebijakan-privasi` dan `/syarat-ketentuan` yang tertaut di footer.</p>
                    </div>
                    <div>
                        <label class="block text-xs font-bold text-slate-600 dark:text-slate-300 mb-1">Isi Kebijakan Privasi</label>
                        <textarea v-model="profileForm.privacy_policy" rows="4" class="w-full px-3.5 py-2 rounded-xl border border-slate-300 dark:border-slate-700 bg-white dark:bg-slate-800 text-slate-900 dark:text-white text-xs leading-relaxed"></textarea>
                    </div>
                    <div>
                        <label class="block text-xs font-bold text-slate-600 dark:text-slate-300 mb-1">Isi Syarat &amp; Ketentuan</label>
                        <textarea v-model="profileForm.terms_conditions" rows="4" class="w-full px-3.5 py-2 rounded-xl border border-slate-300 dark:border-slate-700 bg-white dark:bg-slate-800 text-slate-900 dark:text-white text-xs leading-relaxed"></textarea>
                    </div>
                </div>

                <button
                    type="submit"
                    :disabled="profileForm.processing"
                    class="inline-flex items-center gap-2 px-5 py-2.5 rounded-xl bg-blue-600 hover:bg-blue-700 text-white text-sm font-bold cursor-pointer"
                >
                    <Save class="w-4 h-4" />
                    {{ profileForm.processing ? 'Menyimpan...' : 'Simpan Profil Lembaga' }}
                </button>
            </form>
        </div>

        <!-- TAB 2: PENGGUNA ADMIN -->
        <div v-if="currentTab === 'users'" class="space-y-4">
            <div class="flex flex-wrap items-center justify-between gap-3">
                <div>
                    <h2 class="font-bold text-slate-900 dark:text-white text-base">Daftar Pengguna Admin &amp; Hak Akses (RBAC)</h2>
                    <p class="text-xs text-slate-500 dark:text-slate-400">Kelola akun Super Admin, Admin Keuangan, Admin Program, dan Pimpinan.</p>
                </div>
                <button
                    type="button"
                    @click="openCreateUser"
                    class="inline-flex items-center gap-1.5 px-4 py-2.5 rounded-xl bg-blue-600 hover:bg-blue-700 text-white text-sm font-bold cursor-pointer"
                >
                    <Plus class="w-4 h-4" />
                    Tambah Admin
                </button>
            </div>

            <div class="bg-white dark:bg-slate-900 rounded-2xl border border-slate-200 dark:border-slate-800 shadow-xs overflow-hidden">
                <div class="overflow-x-auto">
                    <table class="w-full text-xs sm:text-sm text-left">
                        <thead class="bg-slate-50 dark:bg-slate-800/80 text-slate-600 dark:text-slate-300 uppercase text-[11px] font-bold border-b border-slate-200 dark:border-slate-800">
                            <tr>
                                <th class="px-4 py-3">Nama</th>
                                <th class="px-4 py-3">Email</th>
                                <th class="px-4 py-3">No. WhatsApp</th>
                                <th class="px-4 py-3">Peran RBAC</th>
                                <th class="px-4 py-3 text-right">Aksi</th>
                            </tr>
                        </thead>
                        <tbody class="divide-y divide-slate-100 dark:divide-slate-800">
                            <tr v-for="u in users" :key="u.id" class="hover:bg-slate-50/70 dark:hover:bg-slate-800/50">
                                <td class="px-4 py-3 font-bold text-slate-900 dark:text-white">{{ u.name }}</td>
                                <td class="px-4 py-3 text-slate-600 dark:text-slate-300">{{ u.email }}</td>
                                <td class="px-4 py-3 font-mono text-xs text-slate-500 dark:text-slate-400">{{ u.phone || '-' }}</td>
                                <td class="px-4 py-3">
                                    <span class="px-2.5 py-1 rounded-full text-[11px] font-bold bg-blue-50 dark:bg-blue-950 text-blue-700 dark:text-sky-300">
                                        {{ roleLabels[u.role] || u.role }}
                                    </span>
                                </td>
                                <td class="px-4 py-3 text-right space-x-1.5">
                                    <button
                                        type="button"
                                        @click="openEditUser(u)"
                                        class="p-1.5 rounded-lg bg-slate-100 dark:bg-slate-800 hover:bg-slate-200 text-slate-700 dark:text-slate-200 cursor-pointer"
                                    >
                                        <Pencil class="w-3.5 h-3.5" />
                                    </button>
                                    <button
                                        v-if="u.id !== page.props.auth?.user?.id"
                                        type="button"
                                        @click="deleteUser(u)"
                                        class="p-1.5 rounded-lg bg-red-50 dark:bg-red-950/60 hover:bg-red-100 text-red-600 dark:text-red-400 cursor-pointer"
                                    >
                                        <Trash2 class="w-3.5 h-3.5" />
                                    </button>
                                </td>
                            </tr>
                        </tbody>
                    </table>
                </div>
            </div>
        </div>

        <!-- TAB 3: NOTIFIKASI WHATSAPP -->
        <div v-if="currentTab === 'whatsapp'" class="grid grid-cols-1 lg:grid-cols-2 gap-6">
            <div class="bg-white dark:bg-slate-900 rounded-2xl border border-slate-200 dark:border-slate-800 p-6 shadow-xs space-y-5">
                <div class="flex items-center justify-between">
                    <div>
                        <h2 class="font-bold text-slate-900 dark:text-white">Konfigurasi WaResponder &amp; Grup Laporan</h2>
                        <p class="text-xs text-slate-500 dark:text-slate-400 mt-0.5">Rekap otomatis setiap hari pukul 21:00 WIB</p>
                    </div>
                    <button
                        type="button"
                        @click="fetchGroups"
                        :disabled="loadingGroups"
                        class="inline-flex items-center gap-1.5 px-3 py-2 rounded-xl bg-slate-100 dark:bg-slate-800 hover:bg-slate-200 text-slate-700 dark:text-slate-200 text-xs font-bold cursor-pointer"
                    >
                        <RefreshCw :class="['w-3.5 h-3.5', loadingGroups ? 'animate-spin' : '']" />
                        Ambil Grup WA
                    </button>
                </div>

                <div v-if="groupError" class="text-xs text-red-600 dark:text-red-300 bg-red-50 dark:bg-red-950/60 border border-red-200 dark:border-red-800 p-3 rounded-xl">
                    {{ groupError }}
                </div>

                <div v-if="groups.length > 0" class="space-y-2">
                    <label class="block text-xs font-bold text-slate-600 dark:text-slate-300">Pilih dari Daftar Grup WaResponder</label>
                    <select
                        v-model="groupForm.report_group_jid"
                        class="w-full px-3 py-2.5 rounded-xl border border-slate-300 dark:border-slate-700 bg-white dark:bg-slate-800 text-slate-900 dark:text-white text-sm"
                    >
                        <option v-for="g in groups" :key="g.id || g.jid" :value="g.jid || g.id">
                            {{ g.name || g.subject || g.jid || g.id }} ({{ g.jid || g.id }})
                        </option>
                    </select>
                </div>

                <form @submit.prevent="saveGroup" class="space-y-4">
                    <div>
                        <label class="block text-xs font-bold text-slate-600 dark:text-slate-300 mb-1">Base URL WaResponder</label>
                        <input
                            v-model="groupForm.base_url"
                            type="url"
                            class="w-full px-3.5 py-2.5 rounded-xl border border-slate-300 dark:border-slate-700 bg-white dark:bg-slate-800 text-slate-900 dark:text-white text-sm font-mono"
                        />
                    </div>
                    <div>
                        <label class="block text-xs font-bold text-slate-600 dark:text-slate-300 mb-1">API Key / Token WaResponder</label>
                        <div class="relative">
                            <input
                                v-model="groupForm.api_key"
                                :type="showWaKey ? 'text' : 'password'"
                                class="w-full pl-3.5 pr-10 py-2.5 rounded-xl border border-slate-300 dark:border-slate-700 bg-white dark:bg-slate-800 text-slate-900 dark:text-white text-sm font-mono"
                            />
                            <button type="button" @click="showWaKey = !showWaKey" class="absolute right-3 top-1/2 -translate-y-1/2 text-slate-400 cursor-pointer">
                                <EyeOff v-if="showWaKey" class="w-4 h-4" />
                                <Eye v-else class="w-4 h-4" />
                            </button>
                        </div>
                    </div>
                    <div>
                        <label class="block text-xs font-bold text-slate-600 dark:text-slate-300 mb-1">JID Grup WhatsApp Pimpinan</label>
                        <input
                            v-model="groupForm.report_group_jid"
                            type="text"
                            required
                            placeholder="120363xxxxxxxxxx@g.us"
                            class="w-full px-3.5 py-2.5 rounded-xl border border-slate-300 dark:border-slate-700 bg-white dark:bg-slate-800 text-slate-900 dark:text-white text-sm font-mono"
                        />
                    </div>
                    <div class="flex flex-wrap gap-2">
                        <button
                            type="submit"
                            :disabled="groupForm.processing"
                            class="inline-flex items-center gap-1.5 px-5 py-2.5 rounded-xl bg-blue-600 hover:bg-blue-700 text-white text-sm font-bold cursor-pointer"
                        >
                            <Save class="w-4 h-4" />
                            Simpan Pengaturan WA
                        </button>
                        <button
                            type="button"
                            @click="triggerDailyReport"
                            class="inline-flex items-center gap-1.5 px-4 py-2.5 rounded-xl bg-amber-50 dark:bg-amber-950/60 hover:bg-amber-100 text-amber-800 dark:text-amber-300 border border-amber-200 dark:border-amber-800 text-sm font-bold cursor-pointer"
                        >
                            <CalendarClock class="w-4 h-4" />
                            Kirim Rekap Harian Sekarang
                        </button>
                    </div>
                </form>
            </div>

            <div class="space-y-6">
                <div class="bg-white dark:bg-slate-900 rounded-2xl border border-slate-200 dark:border-slate-800 p-6 shadow-xs space-y-4">
                    <h2 class="font-bold text-slate-900 dark:text-white">Tes Kirim Pesan WhatsApp</h2>
                    <form @submit.prevent="sendTest" class="space-y-4">
                        <div>
                            <label class="block text-xs font-bold text-slate-600 dark:text-slate-300 mb-1">Nomor WA (08xxx / 628xxx) atau JID Grup (@g.us)</label>
                            <input
                                v-model="testForm.target"
                                type="text"
                                required
                                placeholder="6281234567890"
                                class="w-full px-3.5 py-2.5 rounded-xl border border-slate-300 dark:border-slate-700 bg-white dark:bg-slate-800 text-slate-900 dark:text-white text-sm font-mono"
                            />
                        </div>
                        <div>
                            <label class="block text-xs font-bold text-slate-600 dark:text-slate-300 mb-1">Isi Pesan Tes</label>
                            <textarea v-model="testForm.message" rows="3" required class="w-full px-3.5 py-2.5 rounded-xl border border-slate-300 dark:border-slate-700 bg-white dark:bg-slate-800 text-slate-900 dark:text-white text-sm"></textarea>
                        </div>
                        <div class="flex items-center justify-between pt-1">
                            <button
                                type="submit"
                                :disabled="testForm.processing"
                                class="inline-flex items-center gap-2 px-5 py-2.5 rounded-xl bg-slate-900 dark:bg-blue-600 hover:bg-slate-800 dark:hover:bg-blue-700 text-white text-sm font-bold cursor-pointer"
                            >
                                <Send class="w-4 h-4" />
                                {{ testForm.processing ? 'Mengirim...' : 'Kirim Pesan Tes' }}
                            </button>

                            <button
                                type="button"
                                @click="logout"
                                class="inline-flex items-center gap-1.5 px-4 py-2.5 rounded-xl bg-red-500 hover:bg-red-600 text-white text-sm font-bold cursor-pointer"
                            >
                                <LogOut class="w-4 h-4" />
                                Keluar
                            </button>
                        </div>
                    </form>
                </div>

                <!-- Web Push Broadcast Card -->
                <div class="bg-white dark:bg-slate-900 rounded-2xl border border-slate-200 dark:border-slate-800 p-6 shadow-xs space-y-4">
                    <div class="flex items-center justify-between gap-2">
                        <div>
                            <h2 class="font-bold text-slate-900 dark:text-white">Broadcast Push Notif Web &amp; PWA</h2>
                            <p class="text-xs text-slate-500 dark:text-slate-400">
                                Subscriber aktif: <strong>{{ pushStats?.total ?? 0 }}</strong> perangkat
                                ({{ pushStats?.donor ?? 0 }} Donatur, {{ pushStats?.admin ?? 0 }} Admin)
                            </p>
                        </div>
                        <Bell class="w-5 h-5 text-blue-600 dark:text-sky-400 shrink-0" />
                    </div>

                    <form @submit.prevent="sendPushBroadcast" class="space-y-3">
                        <div v-if="publishedInfos.length > 0">
                            <label class="block text-xs font-bold text-slate-600 dark:text-slate-300 mb-1">
                                Ambil Konten dari Halaman Info (Opsional)
                            </label>
                            <select @change="onPickInfoForPush" class="w-full px-3 py-2 rounded-xl border border-slate-300 dark:border-slate-700 bg-white dark:bg-slate-800 text-slate-900 dark:text-white text-xs">
                                <option value="">-- Isi Manual atau Pilih Info Publik --</option>
                                <option v-for="info in publishedInfos" :key="info.id" :value="info.id">
                                    {{ info.title }} ({{ info.url }})
                                </option>
                            </select>
                        </div>
                        <div class="grid grid-cols-1 sm:grid-cols-2 gap-3">
                            <div>
                                <label class="block text-xs font-bold text-slate-600 dark:text-slate-300 mb-1">Judul Notifikasi</label>
                                <input v-model="pushForm.title" type="text" required class="w-full px-3 py-2 rounded-xl border border-slate-300 dark:border-slate-700 bg-white dark:bg-slate-800 text-slate-900 dark:text-white text-sm" />
                            </div>
                            <div>
                                <label class="block text-xs font-bold text-slate-600 dark:text-slate-300 mb-1">Target Penerima</label>
                                <select v-model="pushForm.target_group" class="w-full px-3 py-2 rounded-xl border border-slate-300 dark:border-slate-700 bg-white dark:bg-slate-800 text-slate-900 dark:text-white text-sm">
                                    <option value="all">Semua Perangkat ({{ pushStats?.total ?? 0 }})</option>
                                    <option value="donor">Hanya Donatur ({{ pushStats?.donor ?? 0 }})</option>
                                    <option value="admin">Hanya Admin ({{ pushStats?.admin ?? 0 }})</option>
                                </select>
                            </div>
                        </div>
                        <div>
                            <label class="block text-xs font-bold text-slate-600 dark:text-slate-300 mb-1">Pesan Notifikasi</label>
                            <textarea v-model="pushForm.body" rows="2" required class="w-full px-3 py-2 rounded-xl border border-slate-300 dark:border-slate-700 bg-white dark:bg-slate-800 text-slate-900 dark:text-white text-sm"></textarea>
                        </div>
                        <div class="grid grid-cols-1 sm:grid-cols-2 gap-3">
                            <div>
                                <label class="block text-xs font-bold text-slate-600 dark:text-slate-300 mb-1">URL Tujuan saat diklik</label>
                                <input v-model="pushForm.url" type="text" placeholder="/info/..." class="w-full px-3 py-2 rounded-xl border border-slate-300 dark:border-slate-700 bg-white dark:bg-slate-800 text-slate-900 dark:text-white text-sm font-mono" />
                            </div>
                            <div>
                                <label class="block text-xs font-bold text-slate-600 dark:text-slate-300 mb-1">Lampiran Gambar Banner (Opsional)</label>
                                <input type="file" accept="image/*" @change="onPushImageChange" class="text-xs text-slate-600 dark:text-slate-300 pt-1" />
                            </div>
                        </div>
                        <img v-if="pushImagePreview" :src="pushImagePreview" alt="Preview Banner" class="h-24 rounded-xl object-cover border border-slate-200 dark:border-slate-700" />
                        <button
                            type="submit"
                            :disabled="pushForm.processing"
                            class="inline-flex items-center gap-2 px-5 py-2.5 rounded-xl bg-blue-600 hover:bg-blue-700 text-white text-sm font-bold cursor-pointer"
                        >
                            <Send class="w-4 h-4" />
                            {{ pushForm.processing ? 'Mengirim Push...' : 'Kirim Push Notifikasi' }}
                        </button>
                    </form>
                </div>
            </div>
        </div>

        <!-- TAB 4: METODE PEMBAYARAN (MIDTRANS & MOOTA) -->
        <div v-if="currentTab === 'payment'" class="space-y-6 max-w-3xl">
            <div class="bg-white dark:bg-slate-900 rounded-2xl border border-slate-200 dark:border-slate-800 p-6 shadow-xs space-y-5">
                <div class="flex flex-col sm:flex-row sm:items-center justify-between gap-3">
                    <div>
                        <h2 class="font-bold text-slate-900 dark:text-white text-base">Konfigurasi Payment Gateway (Midtrans Core API &amp; Snap)</h2>
                        <p class="text-xs text-slate-500 dark:text-slate-400 mt-0.5">
                            Mengatur kredensial QRIS Dinamis &amp; Virtual Account (BSI, BRI, BNI, Mandiri, BCA). Perubahan langsung aktif tanpa restart server.
                        </p>
                    </div>
                    <label class="inline-flex items-center gap-2 px-3 py-1.5 rounded-xl bg-slate-100 dark:bg-slate-800 text-xs font-bold text-slate-700 dark:text-slate-200 cursor-pointer shrink-0">
                        <input v-model="paymentForm.midtrans_enabled" type="checkbox" class="rounded text-blue-600 focus:ring-blue-600" />
                        Aktifkan Midtrans
                    </label>
                </div>

                <form @submit.prevent="savePayment" class="space-y-4">
                    <div>
                        <label class="block text-xs font-bold text-slate-600 dark:text-slate-300 mb-2">Mode Environment</label>
                        <div class="grid grid-cols-2 gap-3 max-w-md">
                            <button
                                type="button"
                                @click="paymentForm.is_production = false"
                                :class="[
                                    'py-2.5 px-4 rounded-xl border text-xs font-bold cursor-pointer transition',
                                    !paymentForm.is_production
                                        ? 'border-blue-600 bg-blue-50 dark:bg-blue-950 text-blue-700 dark:text-sky-300'
                                        : 'border-slate-200 dark:border-slate-700 text-slate-600 dark:text-slate-300',
                                ]"
                            >
                                Sandbox (Testing)
                            </button>
                            <button
                                type="button"
                                @click="paymentForm.is_production = true"
                                :class="[
                                    'py-2.5 px-4 rounded-xl border text-xs font-bold cursor-pointer transition',
                                    paymentForm.is_production
                                        ? 'border-emerald-600 bg-emerald-50 dark:bg-emerald-950 text-emerald-700 dark:text-emerald-300'
                                        : 'border-slate-200 dark:border-slate-700 text-slate-600 dark:text-slate-300',
                                ]"
                            >
                                Production (Live)
                            </button>
                        </div>
                    </div>

                    <div>
                        <label class="block text-xs font-bold text-slate-600 dark:text-slate-300 mb-1">Midtrans Server Key</label>
                        <div class="relative">
                            <input
                                v-model="paymentForm.server_key"
                                :type="showServerKey ? 'text' : 'password'"
                                placeholder="SB-Mid-server-..."
                                class="w-full pl-3.5 pr-10 py-2.5 rounded-xl border border-slate-300 dark:border-slate-700 bg-white dark:bg-slate-800 text-slate-900 dark:text-white text-sm font-mono"
                            />
                            <button type="button" @click="showServerKey = !showServerKey" class="absolute right-3 top-1/2 -translate-y-1/2 text-slate-400 cursor-pointer">
                                <EyeOff v-if="showServerKey" class="w-4 h-4" />
                                <Eye v-else class="w-4 h-4" />
                            </button>
                        </div>
                    </div>

                    <div>
                        <label class="block text-xs font-bold text-slate-600 dark:text-slate-300 mb-1">Midtrans Client Key</label>
                        <input
                            v-model="paymentForm.client_key"
                            type="text"
                            placeholder="SB-Mid-client-..."
                            class="w-full px-3.5 py-2.5 rounded-xl border border-slate-300 dark:border-slate-700 bg-white dark:bg-slate-800 text-slate-900 dark:text-white text-sm font-mono"
                        />
                    </div>

                    <div class="bg-slate-50 dark:bg-slate-800/80 rounded-xl p-4 text-xs text-slate-600 dark:text-slate-300 space-y-1">
                        <div class="font-bold text-slate-900 dark:text-white">Webhook Endpoint Midtrans:</div>
                        <code class="block text-blue-700 dark:text-sky-400">POST /api/webhooks/midtrans</code>
                    </div>

                    <div class="flex flex-wrap gap-2">
                        <button
                            type="submit"
                            :disabled="paymentForm.processing"
                            class="inline-flex items-center gap-2 px-5 py-2.5 rounded-xl bg-blue-600 hover:bg-blue-700 text-white text-sm font-bold cursor-pointer"
                        >
                            <Save class="w-4 h-4" />
                            {{ paymentForm.processing ? 'Menyimpan...' : 'Simpan Pengaturan Midtrans' }}
                        </button>
                        <button
                            type="button"
                            @click="testPayment"
                            class="inline-flex items-center gap-2 px-4 py-2.5 rounded-xl bg-emerald-50 dark:bg-emerald-950/60 hover:bg-emerald-100 text-emerald-700 dark:text-emerald-300 border border-emerald-200 dark:border-emerald-800 text-sm font-bold cursor-pointer"
                        >
                            <CheckCircle2 class="w-4 h-4" />
                            Tes Koneksi Midtrans
                        </button>
                    </div>
                </form>
            </div>

            <!-- MOOTA DIRECT BANK TRANSFER (0% FEE) -->
            <div class="bg-white dark:bg-slate-900 rounded-2xl border border-slate-200 dark:border-slate-800 p-6 shadow-xs space-y-5">
                <div class="flex flex-col sm:flex-row sm:items-center justify-between gap-3">
                    <div class="flex items-start gap-3">
                        <div class="w-10 h-10 rounded-xl bg-emerald-50 dark:bg-emerald-950 text-emerald-600 dark:text-emerald-400 flex items-center justify-center shrink-0">
                            <Landmark class="w-5 h-5" />
                        </div>
                        <div>
                            <h2 class="font-bold text-slate-900 dark:text-white text-base">
                                Transfer Bank Otomatis via Moota.co <span class="ml-1 text-[11px] font-extrabold px-2 py-0.5 rounded-full bg-emerald-100 dark:bg-emerald-950 text-emerald-700 dark:text-emerald-300">Biaya 0%</span>
                            </h2>
                            <p class="text-xs text-slate-500 dark:text-slate-400 mt-0.5">
                                Donatur transfer langsung ke rekening bank lembaga menggunakan 3 digit kode unik; Moota otomatis memverifikasi mutasi masuk &amp; mengirim E-Kwitansi + Voice Doa.
                            </p>
                        </div>
                    </div>
                    <label class="inline-flex items-center gap-2 px-3 py-1.5 rounded-xl bg-emerald-50 dark:bg-emerald-950/60 border border-emerald-200 dark:border-emerald-800 text-xs font-bold text-emerald-800 dark:text-emerald-200 cursor-pointer shrink-0">
                        <input v-model="mootaForm.enabled" type="checkbox" class="rounded text-emerald-600 focus:ring-emerald-600" />
                        Aktifkan Moota
                    </label>
                </div>

                <form @submit.prevent="saveMoota" class="space-y-4">
                    <div class="grid grid-cols-1 md:grid-cols-2 gap-4">
                        <div>
                            <label class="block text-xs font-bold text-slate-600 dark:text-slate-300 mb-1">
                                Webhook Secret Token Moota <span class="text-red-500">*</span>
                            </label>
                            <div class="relative">
                                <input
                                    v-model="mootaForm.secret_token"
                                    :type="showMootaSecret ? 'text' : 'password'"
                                    placeholder="Token rahasia webhook di dashboard Moota"
                                    class="w-full pl-3.5 pr-10 py-2.5 rounded-xl border border-slate-300 dark:border-slate-700 bg-white dark:bg-slate-800 text-slate-900 dark:text-white text-sm font-mono"
                                />
                                <button type="button" @click="showMootaSecret = !showMootaSecret" class="absolute right-3 top-1/2 -translate-y-1/2 text-slate-400 cursor-pointer">
                                    <EyeOff v-if="showMootaSecret" class="w-4 h-4" />
                                    <Eye v-else class="w-4 h-4" />
                                </button>
                            </div>
                        </div>

                        <div>
                            <label class="block text-xs font-bold text-slate-600 dark:text-slate-300 mb-1">
                                API Key / Bearer Token Moota v2 (Opsional)
                            </label>
                            <div class="relative">
                                <input
                                    v-model="mootaForm.api_key"
                                    :type="showMootaApi ? 'text' : 'password'"
                                    placeholder="Untuk tarik rekening &amp; fallback cek mutasi"
                                    class="w-full pl-3.5 pr-10 py-2.5 rounded-xl border border-slate-300 dark:border-slate-700 bg-white dark:bg-slate-800 text-slate-900 dark:text-white text-sm font-mono"
                                />
                                <button type="button" @click="showMootaApi = !showMootaApi" class="absolute right-3 top-1/2 -translate-y-1/2 text-slate-400 cursor-pointer">
                                    <EyeOff v-if="showMootaApi" class="w-4 h-4" />
                                    <Eye v-else class="w-4 h-4" />
                                </button>
                            </div>
                        </div>
                    </div>

                    <div class="bg-slate-50 dark:bg-slate-800/80 rounded-xl p-4 text-xs text-slate-600 dark:text-slate-300 flex flex-col sm:flex-row sm:items-center justify-between gap-2">
                        <div>
                            <div class="font-bold text-slate-900 dark:text-white">URL Webhook untuk Dashboard Moota:</div>
                            <code class="text-emerald-700 dark:text-emerald-400 break-all">{{ moota?.webhook_url || '/api/webhooks/moota' }}</code>
                        </div>
                        <button
                            type="button"
                            @click="copyMootaWebhookUrl"
                            class="inline-flex items-center gap-1.5 px-3 py-1.5 rounded-lg bg-white dark:bg-slate-900 border border-slate-200 dark:border-slate-700 font-bold text-slate-700 dark:text-slate-200 hover:bg-slate-100 cursor-pointer shrink-0"
                        >
                            <Copy class="w-3.5 h-3.5" />
                            {{ copiedMootaWebhook ? 'Tersalin!' : 'Salin URL' }}
                        </button>
                    </div>

                    <!-- Bank Accounts List -->
                    <div class="space-y-3">
                        <div class="flex flex-wrap items-center justify-between gap-2">
                            <div>
                                <label class="block text-xs font-bold text-slate-700 dark:text-slate-200">Rekening Bank Tujuan Lembaga</label>
                                <span class="text-[11px] text-slate-500 dark:text-slate-400">Pilih bank yang muncul di formulir donasi (bisa lebih dari 1 rekening).</span>
                            </div>
                            <div class="flex flex-wrap gap-2">
                                <button
                                    type="button"
                                    :disabled="loadingMootaBanks"
                                    @click="fetchMootaBanks"
                                    class="inline-flex items-center gap-1.5 px-3 py-1.5 rounded-lg bg-sky-50 dark:bg-sky-950/60 text-sky-700 dark:text-sky-300 border border-sky-200 dark:border-sky-800 text-xs font-bold cursor-pointer disabled:opacity-60"
                                >
                                    <RefreshCw :class="['w-3.5 h-3.5', loadingMootaBanks ? 'animate-spin' : '']" />
                                    Tarik Rekening dari Moota
                                </button>
                                <button
                                    type="button"
                                    @click="addMootaAccount"
                                    class="inline-flex items-center gap-1 px-3 py-1.5 rounded-lg bg-blue-50 dark:bg-blue-950/60 text-blue-700 dark:text-sky-300 border border-blue-200 dark:border-blue-800 text-xs font-bold cursor-pointer"
                                >
                                    <Plus class="w-3.5 h-3.5" />
                                    Tambah Rekening
                                </button>
                            </div>
                        </div>

                        <p v-if="mootaBankError" class="text-xs text-red-600">{{ mootaBankError }}</p>
                        <p v-if="mootaForm.errors.accounts" class="text-xs text-red-600">{{ mootaForm.errors.accounts }}</p>

                        <div
                            v-for="(acc, idx) in mootaForm.accounts"
                            :key="idx"
                            class="grid grid-cols-1 sm:grid-cols-12 gap-2.5 p-3.5 rounded-xl bg-slate-50 dark:bg-slate-800/70 border border-slate-200 dark:border-slate-700"
                        >
                            <div class="sm:col-span-3">
                                <label class="block text-[10px] font-bold uppercase text-slate-500 mb-1">Bank</label>
                                <select
                                    v-model="acc.bank_code"
                                    @change="onSelectMootaBank(acc)"
                                    class="w-full px-2.5 py-2 rounded-lg border border-slate-300 dark:border-slate-700 bg-white dark:bg-slate-900 text-xs font-semibold text-slate-900 dark:text-white"
                                >
                                    <option v-for="b in mootaBankOptions" :key="b.code" :value="b.code">{{ b.name }}</option>
                                </select>
                            </div>
                            <div class="sm:col-span-3">
                                <label class="block text-[10px] font-bold uppercase text-slate-500 mb-1">Nama Tampilan</label>
                                <input
                                    v-model="acc.bank_name"
                                    type="text"
                                    required
                                    placeholder="BSI"
                                    class="w-full px-2.5 py-2 rounded-lg border border-slate-300 dark:border-slate-700 bg-white dark:bg-slate-900 text-xs text-slate-900 dark:text-white"
                                />
                            </div>
                            <div class="sm:col-span-3">
                                <label class="block text-[10px] font-bold uppercase text-slate-500 mb-1">No. Rekening</label>
                                <input
                                    v-model="acc.account_number"
                                    type="text"
                                    required
                                    placeholder="7125777777"
                                    class="w-full px-2.5 py-2 rounded-lg border border-slate-300 dark:border-slate-700 bg-white dark:bg-slate-900 text-xs font-mono text-slate-900 dark:text-white"
                                />
                            </div>
                            <div class="sm:col-span-2">
                                <label class="block text-[10px] font-bold uppercase text-slate-500 mb-1">Atas Nama</label>
                                <input
                                    v-model="acc.account_holder"
                                    type="text"
                                    required
                                    placeholder="LAZ Al Azhar"
                                    class="w-full px-2.5 py-2 rounded-lg border border-slate-300 dark:border-slate-700 bg-white dark:bg-slate-900 text-xs text-slate-900 dark:text-white"
                                />
                            </div>
                            <div class="sm:col-span-1 flex items-end justify-end">
                                <button
                                    type="button"
                                    :disabled="mootaForm.accounts.length <= 1"
                                    @click="removeMootaAccount(idx)"
                                    title="Hapus rekening"
                                    class="p-2 rounded-lg text-red-500 hover:bg-red-50 dark:hover:bg-red-950/40 disabled:opacity-30 cursor-pointer"
                                >
                                    <Trash2 class="w-4 h-4" />
                                </button>
                            </div>
                        </div>
                    </div>

                    <div class="flex flex-wrap gap-2">
                        <button
                            type="submit"
                            :disabled="mootaForm.processing"
                            class="inline-flex items-center gap-2 px-5 py-2.5 rounded-xl bg-emerald-600 hover:bg-emerald-700 text-white text-sm font-bold cursor-pointer"
                        >
                            <Save class="w-4 h-4" />
                            {{ mootaForm.processing ? 'Menyimpan...' : 'Simpan Pengaturan Moota' }}
                        </button>
                        <button
                            type="button"
                            @click="testMoota"
                            class="inline-flex items-center gap-2 px-4 py-2.5 rounded-xl bg-slate-100 dark:bg-slate-800 hover:bg-slate-200 dark:hover:bg-slate-700 text-slate-700 dark:text-slate-200 border border-slate-200 dark:border-slate-700 text-sm font-bold cursor-pointer"
                        >
                            <CheckCircle2 class="w-4 h-4 text-emerald-600" />
                            Tes Koneksi API Moota
                        </button>
                    </div>
                </form>
            </div>
        </div>

        <!-- USER CRUD MODAL -->
        <div v-if="userModalOpen" class="fixed inset-0 z-50 bg-slate-900/60 flex items-center justify-center p-4">
            <div class="bg-white dark:bg-slate-900 border border-slate-200 dark:border-slate-800 rounded-2xl max-w-md w-full p-6 space-y-4 shadow-2xl">
                <div class="flex items-center justify-between border-b border-slate-200 dark:border-slate-800 pb-3">
                    <h3 class="font-extrabold text-slate-900 dark:text-white">
                        {{ editingUserId ? 'Edit Pengguna Admin' : 'Tambah Pengguna Admin' }}
                    </h3>
                    <button @click="userModalOpen = false" class="p-1 text-slate-400 hover:text-slate-700 dark:hover:text-white cursor-pointer">
                        <X class="w-5 h-5" />
                    </button>
                </div>

                <form @submit.prevent="submitUser" class="space-y-3.5">
                    <div>
                        <label class="block text-xs font-bold text-slate-600 dark:text-slate-300 mb-1">Nama Lengkap</label>
                        <input v-model="userForm.name" type="text" required class="w-full px-3 py-2 rounded-xl border border-slate-300 dark:border-slate-700 bg-white dark:bg-slate-800 text-slate-900 dark:text-white text-sm" />
                    </div>
                    <div>
                        <label class="block text-xs font-bold text-slate-600 dark:text-slate-300 mb-1">Email</label>
                        <input v-model="userForm.email" type="email" required class="w-full px-3 py-2 rounded-xl border border-slate-300 dark:border-slate-700 bg-white dark:bg-slate-800 text-slate-900 dark:text-white text-sm" />
                        <p v-if="userForm.errors.email" class="text-xs text-red-600 mt-1">{{ userForm.errors.email }}</p>
                    </div>
                    <div>
                        <label class="block text-xs font-bold text-slate-600 dark:text-slate-300 mb-1">Peran RBAC</label>
                        <select v-model="userForm.role" class="w-full px-3 py-2 rounded-xl border border-slate-300 dark:border-slate-700 bg-white dark:bg-slate-800 text-slate-900 dark:text-white text-sm">
                            <option value="super_admin">Super Admin</option>
                            <option value="admin_keuangan">Admin Keuangan</option>
                            <option value="admin_program">Admin Program</option>
                            <option value="pimpinan">Pimpinan (Read-Only)</option>
                        </select>
                    </div>
                    <div>
                        <label class="block text-xs font-bold text-slate-600 dark:text-slate-300 mb-1">Nomor WhatsApp</label>
                        <input v-model="userForm.phone" type="text" placeholder="628xxx" class="w-full px-3 py-2 rounded-xl border border-slate-300 dark:border-slate-700 bg-white dark:bg-slate-800 text-slate-900 dark:text-white text-sm" />
                    </div>
                    <div>
                        <label class="block text-xs font-bold text-slate-600 dark:text-slate-300 mb-1">
                            Password {{ editingUserId ? '(Kosongkan jika tidak diubah)' : '' }}
                        </label>
                        <input v-model="userForm.password" :required="!editingUserId" type="password" minlength="6" class="w-full px-3 py-2 rounded-xl border border-slate-300 dark:border-slate-700 bg-white dark:bg-slate-800 text-slate-900 dark:text-white text-sm" />
                    </div>
                    <div class="flex justify-end gap-2 pt-2 border-t border-slate-200 dark:border-slate-800">
                        <button type="button" @click="userModalOpen = false" class="px-4 py-2 rounded-xl bg-slate-100 dark:bg-slate-800 text-slate-700 dark:text-slate-300 text-sm font-semibold cursor-pointer">
                            Batal
                        </button>
                        <button type="submit" :disabled="userForm.processing" class="px-5 py-2 rounded-xl bg-blue-600 hover:bg-blue-700 text-white text-sm font-bold cursor-pointer">
                            {{ userForm.processing ? 'Menyimpan...' : 'Simpan' }}
                        </button>
                    </div>
                </form>
            </div>
        </div>
    </AdminLayout>
</template>
