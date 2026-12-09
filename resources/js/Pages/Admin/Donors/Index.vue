<script setup>
import { ref, computed, watch, onBeforeUnmount } from 'vue';
import { Head, Link, router, useForm, usePage } from '@inertiajs/vue3';
import AdminLayout from '@/Layouts/AdminLayout.vue';
import { formatRupiah } from '@/Utils/formatters';
import {
    Users,
    Search,
    Download,
    Eye,
    Pencil,
    X,
    Camera,
    Trash2,
    MapPin,
    Mail,
    Phone,
    CheckCircle2,
    FileText,
    Sparkles,
    RotateCcw,
    FileSpreadsheet,
    Upload,
    Tag,
    Send,
    UserPlus,
    Plus,
    Bell,
    ShieldCheck,
    CalendarClock,
} from 'lucide-vue-next';

const props = defineProps({
    donors: Object,
    summary: Object,
    cities: Array,
    categories: {
        type: Array,
        default: () => [],
    },
    recentBroadcasts: {
        type: Array,
        default: () => [],
    },
    filters: Object,
});

const page = usePage();
const canManageDonors = computed(() =>
    ['super_admin', 'admin_program', 'admin_keuangan'].includes(page.props.auth?.user?.role)
);

const search = ref(props.filters?.search || '');
const gender = ref(props.filters?.gender || 'all');
const city = ref(props.filters?.city || 'all');
const donationStatus = ref(props.filters?.donation_status || 'all');
const profileStatus = ref(props.filters?.profile_status || 'all');
const categoryId = ref(String(props.filters?.category_id || 'all'));
const sort = ref(props.filters?.sort || 'latest');
const perPage = ref(Number(props.filters?.per_page || 15));

let searchDebounceTimer = null;

const hasActiveFilters = computed(() => (
    Boolean(search.value)
    || gender.value !== 'all'
    || city.value !== 'all'
    || donationStatus.value !== 'all'
    || profileStatus.value !== 'all'
    || categoryId.value !== 'all'
    || sort.value !== 'latest'
    || perPage.value !== 15
));

function applyFilters() {
    if (searchDebounceTimer) {
        clearTimeout(searchDebounceTimer);
        searchDebounceTimer = null;
    }
    router.get(
        route('admin.donors.index'),
        {
            search: search.value || undefined,
            gender: gender.value !== 'all' ? gender.value : undefined,
            city: city.value !== 'all' ? city.value : undefined,
            donation_status: donationStatus.value !== 'all' ? donationStatus.value : undefined,
            profile_status: profileStatus.value !== 'all' ? profileStatus.value : undefined,
            category_id: categoryId.value !== 'all' ? categoryId.value : undefined,
            sort: sort.value !== 'latest' ? sort.value : undefined,
            per_page: perPage.value !== 15 ? perPage.value : undefined,
        },
        {
            preserveState: true,
            preserveScroll: true,
            replace: true,
        }
    );
}

watch(search, (newVal, oldVal) => {
    if (newVal === oldVal) return;
    if (searchDebounceTimer) {
        clearTimeout(searchDebounceTimer);
    }
    searchDebounceTimer = setTimeout(() => {
        applyFilters();
    }, 350);
});

onBeforeUnmount(() => {
    if (searchDebounceTimer) {
        clearTimeout(searchDebounceTimer);
    }
});

function resetFilters() {
    if (searchDebounceTimer) {
        clearTimeout(searchDebounceTimer);
        searchDebounceTimer = null;
    }
    search.value = '';
    gender.value = 'all';
    city.value = 'all';
    donationStatus.value = 'all';
    profileStatus.value = 'all';
    categoryId.value = 'all';
    sort.value = 'latest';
    perPage.value = 15;
    applyFilters();
}

function buildFilterParams() {
    return {
        search: search.value || undefined,
        gender: gender.value !== 'all' ? gender.value : undefined,
        city: city.value !== 'all' ? city.value : undefined,
        donation_status: donationStatus.value !== 'all' ? donationStatus.value : undefined,
        profile_status: profileStatus.value !== 'all' ? profileStatus.value : undefined,
        category_id: categoryId.value !== 'all' ? categoryId.value : undefined,
    };
}

const exportUrl = computed(() => route('admin.donors.export', buildFilterParams()));
const exportExcelUrl = computed(() => route('admin.donors.export-excel', buildFilterParams()));

function formatPageLabel(label) {
    if (label === 'pagination.previous' || String(label).includes('Previous')) {
        return '« Sebelumnya';
    }
    if (label === 'pagination.next' || String(label).includes('Next')) {
        return 'Berikutnya »';
    }
    return label;
}

function categoryBadgeClass(color) {
    return {
        blue: 'bg-blue-100 dark:bg-blue-950/60 text-blue-700 dark:text-sky-300 border-blue-200 dark:border-blue-800',
        emerald: 'bg-emerald-100 dark:bg-emerald-950/60 text-emerald-700 dark:text-emerald-300 border-emerald-200 dark:border-emerald-800',
        amber: 'bg-amber-100 dark:bg-amber-950/60 text-amber-800 dark:text-amber-300 border-amber-200 dark:border-amber-800',
        purple: 'bg-purple-100 dark:bg-purple-950/60 text-purple-700 dark:text-purple-300 border-purple-200 dark:border-purple-800',
        rose: 'bg-rose-100 dark:bg-rose-950/60 text-rose-700 dark:text-rose-300 border-rose-200 dark:border-rose-800',
        indigo: 'bg-indigo-100 dark:bg-indigo-950/60 text-indigo-700 dark:text-indigo-300 border-indigo-200 dark:border-indigo-800',
        slate: 'bg-slate-100 dark:bg-slate-800 text-slate-700 dark:text-slate-300 border-slate-200 dark:border-slate-700',
    }[color] || 'bg-blue-100 dark:bg-blue-950/60 text-blue-700 dark:text-sky-300 border-blue-200 dark:border-blue-800';
}

function initials(name) {
    if (!name) return 'DN';
    const parts = String(name).trim().split(/\s+/).slice(0, 2);
    return parts.map((p) => p.charAt(0).toUpperCase()).join('');
}

function genderLabel(val) {
    if (val === 'L') return 'Laki-laki';
    if (val === 'P') return 'Perempuan';
    return 'Belum Diisi';
}

function genderBadgeClass(val) {
    if (val === 'L') return 'bg-blue-100 dark:bg-blue-950/60 text-blue-700 dark:text-sky-300';
    if (val === 'P') return 'bg-rose-100 dark:bg-rose-950/60 text-rose-700 dark:text-rose-300';
    return 'bg-slate-100 dark:bg-slate-800 text-slate-500 dark:text-slate-400';
}

function statusBadge(st) {
    return {
        paid: 'bg-emerald-100 dark:bg-emerald-950 text-emerald-700 dark:text-emerald-300',
        pending: 'bg-amber-100 dark:bg-amber-950 text-amber-700 dark:text-amber-300',
        expired: 'bg-slate-200 dark:bg-slate-800 text-slate-600 dark:text-slate-300',
        failed: 'bg-red-100 dark:bg-red-950 text-red-700 dark:text-red-300',
    }[st] || 'bg-slate-100 text-slate-600';
}

// Modal Detail & Riwayat Donasi
const detailModalOpen = ref(false);
const detailLoading = ref(false);
const detailError = ref('');
const selectedDetail = ref(null);

async function openDetailModal(donorId) {
    detailModalOpen.value = true;
    detailLoading.value = true;
    detailError.value = '';
    selectedDetail.value = null;

    try {
        const res = await fetch(route('admin.donors.show', donorId), {
            headers: {
                Accept: 'application/json',
                'X-Requested-With': 'XMLHttpRequest',
            },
        });
        if (!res.ok) {
            throw new Error(`HTTP ${res.status}`);
        }
        selectedDetail.value = await res.json();
    } catch (e) {
        detailError.value = 'Gagal memuat detail dan riwayat transaksi donatur.';
    } finally {
        detailLoading.value = false;
    }
}

// Modal Edit Profil Donatur
const editModalOpen = ref(false);
const editingDonor = ref(null);
const avatarPreview = ref(null);
const avatarInputRef = ref(null);

const editForm = useForm({
    name: '',
    phone_whatsapp: '',
    email: '',
    gender: '',
    city: '',
    address: '',
    npwp: '',
    nik: '',
    avatar: null,
    remove_avatar: false,
    category_ids: [],
});

const displayedEditAvatar = computed(() => {
    if (editForm.remove_avatar) return null;
    if (avatarPreview.value) return avatarPreview.value;
    return editingDonor.value?.avatar_url || null;
});

function openEditModal(donor) {
    editingDonor.value = donor;
    editForm.name = donor.name || '';
    editForm.phone_whatsapp = donor.phone_whatsapp || '';
    editForm.email = donor.email || '';
    editForm.gender = donor.gender || '';
    editForm.city = donor.city || '';
    editForm.address = donor.address || '';
    editForm.npwp = donor.npwp || '';
    editForm.nik = donor.nik || '';
    editForm.avatar = null;
    editForm.remove_avatar = false;
    editForm.category_ids = (donor.categories || []).map((c) => c.id);
    editForm.clearErrors();
    avatarPreview.value = null;
    editModalOpen.value = true;
}

// Selection & Bulk Assign Category
const selectedDonorIds = ref([]);
const bulkCategoryId = ref('');
const allPageSelected = computed(() => {
    const list = props.donors?.data || [];
    return list.length > 0 && list.every((d) => selectedDonorIds.value.includes(d.id));
});

function toggleSelectAllPage() {
    const list = props.donors?.data || [];
    if (allPageSelected.value) {
        selectedDonorIds.value = [];
    } else {
        selectedDonorIds.value = list.map((d) => d.id);
    }
}

function submitBulkCategory(action = 'attach') {
    if (!bulkCategoryId.value || selectedDonorIds.value.length === 0) return;
    router.post(
        route('admin.donors.bulk-category'),
        {
            donor_ids: selectedDonorIds.value,
            category_id: Number(bulkCategoryId.value),
            action,
        },
        {
            preserveScroll: true,
            onSuccess: () => {
                selectedDonorIds.value = [];
            },
        }
    );
}

// Modal Tambah Kontak Manual
const createModalOpen = ref(false);
const createForm = useForm({
    name: '',
    phone_whatsapp: '',
    email: '',
    gender: '',
    city: '',
    address: '',
    category_ids: [],
});

function openCreateModal() {
    createForm.reset();
    createForm.clearErrors();
    createModalOpen.value = true;
}

function submitCreateDonor() {
    createForm.post(route('admin.donors.store'), {
        preserveScroll: true,
        onSuccess: () => {
            createModalOpen.value = false;
        },
    });
}

// Modal Import Excel
const importModalOpen = ref(false);
const importForm = useForm({
    file: null,
    default_category_id: '',
    new_category_name: '',
});

function openImportModal() {
    importForm.reset();
    importForm.clearErrors();
    importModalOpen.value = true;
}

function submitImport() {
    importForm.post(route('admin.donors.import'), {
        preserveScroll: true,
        forceFormData: true,
        onSuccess: () => {
            importModalOpen.value = false;
        },
    });
}

// Modal Kelola Kategori Kontak
const categoryModalOpen = ref(false);
const editingCategory = ref(null);
const categoryColorOptions = [
    { value: 'blue', label: 'Biru' },
    { value: 'emerald', label: 'Hijau' },
    { value: 'amber', label: 'Emas' },
    { value: 'purple', label: 'Ungu' },
    { value: 'rose', label: 'Merah' },
    { value: 'indigo', label: 'Indigo' },
    { value: 'slate', label: 'Abu' },
];
const categoryForm = useForm({
    name: '',
    color: 'blue',
    description: '',
});

function openCreateCategoryModal() {
    editingCategory.value = null;
    categoryForm.reset();
    categoryForm.color = 'blue';
    categoryForm.clearErrors();
    categoryModalOpen.value = true;
}

function openEditCategoryModal(cat) {
    editingCategory.value = cat;
    categoryForm.name = cat.name;
    categoryForm.color = cat.color || 'blue';
    categoryForm.description = cat.description || '';
    categoryForm.clearErrors();
    categoryModalOpen.value = true;
}

function submitCategoryModal() {
    if (editingCategory.value) {
        categoryForm.put(route('admin.donor-categories.update', editingCategory.value.id), {
            preserveScroll: true,
            onSuccess: () => {
                categoryModalOpen.value = false;
            },
        });
    } else {
        categoryForm.post(route('admin.donor-categories.store'), {
            preserveScroll: true,
            onSuccess: () => {
                categoryModalOpen.value = false;
            },
        });
    }
}

function deleteCategory(cat) {
    if (!confirm(`Hapus kategori kontak "${cat.name}"? Kontak donatur tidak akan terhapus.`)) return;
    router.delete(route('admin.donor-categories.destroy', cat.id), { preserveScroll: true });
}

// Modal Broadcast Multi-Kanal (WA Anti-Blokir & Push Web + Penjadwalan)
const broadcastModalOpen = ref(false);

function defaultScheduleDateTimeWib() {
    const dt = new Date(Date.now() + 3600 * 1000);
    const pad = (n) => String(n).padStart(2, '0');
    return `${dt.getFullYear()}-${pad(dt.getMonth() + 1)}-${pad(dt.getDate())}T${pad(dt.getHours())}:${pad(dt.getMinutes())}`;
}

const broadcastForm = useForm({
    category_id: '',
    title: '',
    message: "{Assalamu'alaikum|Salam hangat} Bapak/Ibu {nama},\n\nKami dari LAZ Al Azhar Cilacap ingin berbagi kabar kebaikan terbaru...\n\nJazakumullahu khairan katsiran.",
    target_url: '/program',
    channels: ['whatsapp'],
    push_target_group: 'all',
    schedule_mode: 'now',
    scheduled_at: defaultScheduleDateTimeWib(),
    safe_mode: true,
    min_delay_seconds: 15,
    max_delay_seconds: 35,
    batch_size: 25,
    batch_pause_minutes: 5,
    daily_limit: 200,
    active_start_hour: 7,
    active_end_hour: 20,
    image: null,
});

const selectedBroadcastCategory = computed(() =>
    (props.categories || []).find((c) => String(c.id) === String(broadcastForm.category_id)) || null
);

const canSubmitBroadcast = computed(() => {
    if (!selectedBroadcastCategory.value || broadcastForm.channels.length === 0) {
        return false;
    }
    if (broadcastForm.channels.includes('whatsapp') && selectedBroadcastCategory.value.donors_count === 0) {
        return false;
    }
    return true;
});

const safeEstimateSummary = computed(() => {
    const count = Number(selectedBroadcastCategory.value?.donors_count || 0);
    if (count <= 0) return '';
    if (!broadcastForm.safe_mode) {
        return `Mode cepat: ~${Math.max(1, Math.ceil((count * 2) / 60))} menit (hanya disarankan untuk < 50 kontak).`;
    }
    const daily = Math.max(10, Number(broadcastForm.daily_limit) || 200);
    const days = Math.ceil(count / daily);
    const avgDelay = ((Number(broadcastForm.min_delay_seconds) || 15) + (Number(broadcastForm.max_delay_seconds) || 35)) / 2;
    const batches = Math.floor(count / Math.max(5, Number(broadcastForm.batch_size) || 25));
    const totalMinutes = Math.ceil((count * avgDelay + batches * (Number(broadcastForm.batch_pause_minutes) || 5) * 60) / 60);

    if (days > 1) {
        return `Estimasi Mode Aman untuk ${count} kontak: ±${days} hari bertahap (maks. ${daily} pesan/hari pada pukul ${broadcastForm.active_start_hour}:00–${broadcastForm.active_end_hour}:00 WIB).`;
    }
    return `Estimasi Mode Aman untuk ${count} kontak: selesai ±${Math.max(1, totalMinutes)} menit dengan jeda acak & istirahat otomatis.`;
});

function openBroadcastModal(presetCategoryId = '') {
    broadcastForm.clearErrors();
    broadcastForm.category_id = presetCategoryId ? String(presetCategoryId) : (props.categories?.[0]?.id ? String(props.categories[0].id) : '');
    broadcastForm.scheduled_at = defaultScheduleDateTimeWib();
    broadcastForm.image = null;
    broadcastModalOpen.value = true;
}

function toggleBroadcastChannel(channel) {
    const idx = broadcastForm.channels.indexOf(channel);
    if (idx === -1) {
        broadcastForm.channels.push(channel);
    } else if (broadcastForm.channels.length > 1) {
        broadcastForm.channels.splice(idx, 1);
    }
}

function insertNamePlaceholder() {
    if (!broadcastForm.message.includes('{nama}')) {
        broadcastForm.message = `Assalamu'alaikum {nama},\n` + broadcastForm.message;
    }
}

function insertSpintaxSample() {
    broadcastForm.message = broadcastForm.message + `\n\n{Semoga sehat dan berkah selalu|Barakallahu fiikum}.`;
}

function submitBroadcastCategory() {
    if (!broadcastForm.category_id) return;
    broadcastForm.post(route('admin.donor-categories.broadcast-wa', broadcastForm.category_id), {
        preserveScroll: true,
        forceFormData: true,
        onSuccess: () => {
            broadcastModalOpen.value = false;
        },
    });
}

function cancelBroadcastJob(b) {
    if (!confirm(`Batalkan sisa antrean broadcast "${b.title || b.category_name}"?`)) return;
    router.post(route('admin.donor-broadcasts.cancel', b.id), {}, { preserveScroll: true });
}

function broadcastStatusBadge(status) {
    return {
        scheduled: { label: 'Terjadwal', cls: 'bg-amber-100 dark:bg-amber-950/60 text-amber-800 dark:text-amber-300' },
        processing: { label: 'Berjalan Bertahap', cls: 'bg-blue-100 dark:bg-blue-950/60 text-blue-700 dark:text-sky-300' },
        queued: { label: 'Dalam Antrean', cls: 'bg-blue-100 dark:bg-blue-950/60 text-blue-700 dark:text-sky-300' },
        completed: { label: 'Selesai', cls: 'bg-emerald-100 dark:bg-emerald-950/60 text-emerald-700 dark:text-emerald-300' },
        cancelled: { label: 'Dibatalkan', cls: 'bg-rose-100 dark:bg-rose-950/60 text-rose-700 dark:text-rose-300' },
    }[status] || { label: status, cls: 'bg-slate-100 text-slate-600' };
}

function handleAvatarChange(event) {
    const file = event.target.files?.[0];
    if (!file) return;
    editForm.avatar = file;
    editForm.remove_avatar = false;
    avatarPreview.value = URL.createObjectURL(file);
}

function clearAvatar() {
    editForm.avatar = null;
    editForm.remove_avatar = true;
    avatarPreview.value = null;
    if (avatarInputRef.value) {
        avatarInputRef.value.value = '';
    }
}

function submitEdit() {
    if (!editingDonor.value) return;
    editForm.post(route('admin.donors.update', editingDonor.value.id), {
        preserveScroll: true,
        forceFormData: true,
        onSuccess: () => {
            editModalOpen.value = false;
            editingDonor.value = null;
            avatarPreview.value = null;
        },
    });
}
</script>

<template>
    <Head title="Data Donatur" />
    <AdminLayout>
        <template #header>Data Donatur</template>

        <!-- Ringkasan Statistik Donatur -->
        <div class="grid grid-cols-2 lg:grid-cols-4 gap-3 sm:gap-4">
            <div class="bg-white dark:bg-slate-900 rounded-2xl border border-slate-200 dark:border-slate-800 p-4 shadow-xs">
                <div class="flex items-center justify-between text-xs font-bold text-slate-500 dark:text-slate-400">
                    <span>Total Donatur</span>
                    <Users class="w-4 h-4 text-blue-600 dark:text-sky-400" />
                </div>
                <p class="mt-2 text-2xl font-extrabold text-slate-900 dark:text-white">{{ summary.total_donors }}</p>
            </div>
            <div class="bg-white dark:bg-slate-900 rounded-2xl border border-slate-200 dark:border-slate-800 p-4 shadow-xs">
                <div class="flex items-center justify-between text-xs font-bold text-slate-500 dark:text-slate-400">
                    <span>Donatur Aktif (Paid)</span>
                    <CheckCircle2 class="w-4 h-4 text-emerald-600 dark:text-emerald-400" />
                </div>
                <p class="mt-2 text-2xl font-extrabold text-emerald-700 dark:text-emerald-400">{{ summary.active_donors }}</p>
            </div>
            <div class="bg-white dark:bg-slate-900 rounded-2xl border border-slate-200 dark:border-slate-800 p-4 shadow-xs">
                <div class="flex items-center justify-between text-xs font-bold text-slate-500 dark:text-slate-400">
                    <span>Email Terdaftar</span>
                    <Mail class="w-4 h-4 text-amber-600 dark:text-amber-400" />
                </div>
                <p class="mt-2 text-2xl font-extrabold text-slate-900 dark:text-white">{{ summary.with_email }}</p>
            </div>
            <div class="bg-white dark:bg-slate-900 rounded-2xl border border-slate-200 dark:border-slate-800 p-4 shadow-xs">
                <div class="flex items-center justify-between text-xs font-bold text-slate-500 dark:text-slate-400">
                    <span>Profil Lengkap</span>
                    <Sparkles class="w-4 h-4 text-purple-600 dark:text-purple-400" />
                </div>
                <p class="mt-2 text-2xl font-extrabold text-slate-900 dark:text-white">{{ summary.complete_profiles }}</p>
            </div>
        </div>

        <!-- Kategori Kontak & Broadcast WhatsApp -->
        <div class="bg-white dark:bg-slate-900 rounded-2xl border border-slate-200 dark:border-slate-800 p-4 sm:p-5 space-y-3">
            <div class="flex flex-col sm:flex-row sm:items-center justify-between gap-3">
                <div>
                    <h2 class="text-sm font-extrabold text-slate-900 dark:text-white flex items-center gap-2">
                        <Tag class="w-4 h-4 text-blue-600 dark:text-sky-400" />
                        Kategori Kontak &amp; Broadcast (WA + Push Web)
                    </h2>
                    <p class="text-xs text-slate-500 dark:text-slate-400">
                        Kelompokkan kontak donasi maupun Excel untuk mengirim broadcast WhatsApp (Mode Aman Anti-Blokir), Push Web, atau terjadwal.
                    </p>
                </div>
                <div v-if="canManageDonors" class="flex flex-wrap items-center gap-2 shrink-0">
                    <button
                        type="button"
                        @click="openCreateCategoryModal"
                        class="inline-flex items-center gap-1.5 px-3 py-2 rounded-xl border border-slate-300 dark:border-slate-700 bg-slate-50 dark:bg-slate-800 hover:bg-slate-100 dark:hover:bg-slate-700 text-slate-700 dark:text-slate-200 text-xs font-bold cursor-pointer"
                    >
                        <Plus class="w-3.5 h-3.5" />
                        Kategori Baru
                    </button>
                    <button
                        type="button"
                        @click="openBroadcastModal(categoryId !== 'all' && categoryId !== 'uncategorized' ? categoryId : '')"
                        :disabled="categories.length === 0"
                        class="inline-flex items-center gap-1.5 px-3.5 py-2 rounded-xl bg-emerald-600 hover:bg-emerald-700 text-white text-xs font-extrabold shadow-xs cursor-pointer disabled:opacity-50"
                    >
                        <Send class="w-3.5 h-3.5" />
                        Broadcast (WA &amp; Push)
                    </button>
                </div>
            </div>

            <div class="flex flex-wrap items-center gap-2">
                <button
                    type="button"
                    @click="categoryId = 'all'; applyFilters()"
                    :class="[
                        'px-3 py-1.5 rounded-full text-xs font-bold border transition cursor-pointer',
                        categoryId === 'all'
                            ? 'bg-blue-600 text-white border-blue-600'
                            : 'bg-slate-50 dark:bg-slate-800 text-slate-700 dark:text-slate-300 border-slate-200 dark:border-slate-700',
                    ]"
                >
                    Semua Kategori ({{ summary.total_donors }})
                </button>
                <div
                    v-for="cat in categories"
                    :key="cat.id"
                    class="inline-flex items-center rounded-full border overflow-hidden"
                    :class="categoryId === String(cat.id) ? 'border-blue-600 ring-2 ring-blue-500/20' : 'border-slate-200 dark:border-slate-700'"
                >
                    <button
                        type="button"
                        @click="categoryId = String(cat.id); applyFilters()"
                        :class="[
                            'px-3 py-1.5 text-xs font-bold transition cursor-pointer',
                            categoryId === String(cat.id)
                                ? 'bg-blue-600 text-white'
                                : 'bg-white dark:bg-slate-900 text-slate-700 dark:text-slate-200 hover:bg-slate-50 dark:hover:bg-slate-800',
                        ]"
                    >
                        {{ cat.name }} ({{ cat.donors_count }})
                    </button>
                    <button
                        v-if="canManageDonors"
                        type="button"
                        @click="openBroadcastModal(cat.id)"
                        title="Broadcast WA ke kategori ini"
                        class="px-2 py-1.5 bg-emerald-50 dark:bg-emerald-950/50 hover:bg-emerald-100 text-emerald-700 dark:text-emerald-300 border-l border-slate-200 dark:border-slate-700 cursor-pointer"
                    >
                        <Send class="w-3 h-3" />
                    </button>
                    <button
                        v-if="canManageDonors"
                        type="button"
                        @click="openEditCategoryModal(cat)"
                        title="Edit kategori"
                        class="px-2 py-1.5 bg-slate-50 dark:bg-slate-800 hover:bg-slate-200 text-slate-500 dark:text-slate-300 border-l border-slate-200 dark:border-slate-700 cursor-pointer"
                    >
                        <Pencil class="w-3 h-3" />
                    </button>
                    <button
                        v-if="canManageDonors"
                        type="button"
                        @click="deleteCategory(cat)"
                        title="Hapus kategori"
                        class="px-2 py-1.5 bg-slate-50 dark:bg-slate-800 hover:bg-rose-100 text-slate-400 hover:text-rose-600 border-l border-slate-200 dark:border-slate-700 cursor-pointer"
                    >
                        <Trash2 class="w-3 h-3" />
                    </button>
                </div>
                <button
                    type="button"
                    @click="categoryId = 'uncategorized'; applyFilters()"
                    :class="[
                        'px-3 py-1.5 rounded-full text-xs font-bold border transition cursor-pointer',
                        categoryId === 'uncategorized'
                            ? 'bg-slate-800 text-white border-slate-800'
                            : 'bg-slate-50 dark:bg-slate-800 text-slate-500 dark:text-slate-400 border-slate-200 dark:border-slate-700',
                    ]"
                >
                    Belum Berkategori
                </button>
            </div>
        </div>

        <!-- Bar Pencarian, Filter & Export/Import -->
        <div class="bg-white dark:bg-slate-900 rounded-2xl border border-slate-200 dark:border-slate-800 p-4 sm:p-5 flex flex-col xl:flex-row xl:items-center justify-between gap-3">
            <div class="flex flex-wrap items-center gap-2.5">
                <div class="relative">
                    <Search class="w-4 h-4 text-slate-400 absolute left-3 top-1/2 -translate-y-1/2" />
                    <input
                        v-model="search"
                        @keyup.enter="applyFilters"
                        type="text"
                        placeholder="Cari nama, WA, email, kota..."
                        class="pl-9 pr-8 py-2 rounded-xl border border-slate-300 dark:border-slate-700 bg-white dark:bg-slate-800 text-slate-900 dark:text-white text-sm w-64"
                    />
                    <button
                        v-if="search"
                        type="button"
                        @click="search = ''"
                        class="absolute right-2.5 top-1/2 -translate-y-1/2 text-slate-400 hover:text-slate-600 cursor-pointer"
                        title="Hapus pencarian"
                    >
                        <X class="w-3.5 h-3.5" />
                    </button>
                </div>
                <select
                    v-model="gender"
                    @change="applyFilters"
                    class="px-3 py-2 rounded-xl border border-slate-300 dark:border-slate-700 bg-white dark:bg-slate-800 text-slate-900 dark:text-white text-sm"
                >
                    <option value="all">Semua Gender</option>
                    <option value="L">Laki-laki</option>
                    <option value="P">Perempuan</option>
                    <option value="unknown">Belum Diisi</option>
                </select>
                <select
                    v-model="city"
                    @change="applyFilters"
                    class="px-3 py-2 rounded-xl border border-slate-300 dark:border-slate-700 bg-white dark:bg-slate-800 text-slate-900 dark:text-white text-sm"
                >
                    <option value="all">Semua Kota</option>
                    <option v-for="c in cities" :key="c" :value="c">{{ c }}</option>
                </select>
                <select
                    v-model="donationStatus"
                    @change="applyFilters"
                    class="px-3 py-2 rounded-xl border border-slate-300 dark:border-slate-700 bg-white dark:bg-slate-800 text-slate-900 dark:text-white text-sm"
                >
                    <option value="all">Semua Status Donasi</option>
                    <option value="paid">Pernah Berdonasi</option>
                    <option value="never">Belum Berdonasi</option>
                </select>
                <select
                    v-model="profileStatus"
                    @change="applyFilters"
                    class="px-3 py-2 rounded-xl border border-slate-300 dark:border-slate-700 bg-white dark:bg-slate-800 text-slate-900 dark:text-white text-sm"
                >
                    <option value="all">Semua Profil</option>
                    <option value="complete">Profil Lengkap</option>
                    <option value="incomplete">Belum Lengkap</option>
                </select>
                <select
                    v-model="sort"
                    @change="applyFilters"
                    class="px-3 py-2 rounded-xl border border-slate-300 dark:border-slate-700 bg-white dark:bg-slate-800 text-slate-900 dark:text-white text-sm"
                >
                    <option value="latest">Urut: Terbaru</option>
                    <option value="highest">Urut: Total Donasi Tertinggi</option>
                    <option value="name">Urut: Nama A–Z</option>
                </select>
                <button
                    v-if="hasActiveFilters"
                    type="button"
                    @click="resetFilters"
                    class="inline-flex items-center gap-1 px-3 py-2 rounded-xl border border-slate-300 dark:border-slate-700 text-slate-600 dark:text-slate-300 hover:bg-slate-100 dark:hover:bg-slate-800 text-xs font-semibold cursor-pointer"
                >
                    <RotateCcw class="w-3.5 h-3.5" />
                    Reset
                </button>
            </div>

            <div class="flex flex-wrap items-center gap-2 shrink-0">
                <a
                    :href="exportExcelUrl"
                    class="inline-flex items-center justify-center gap-1.5 px-3.5 py-2 rounded-xl bg-emerald-600 hover:bg-emerald-700 text-white text-xs sm:text-sm font-bold shadow-xs"
                >
                    <FileSpreadsheet class="w-4 h-4" />
                    Export Excel
                </a>
                <a
                    :href="exportUrl"
                    class="inline-flex items-center justify-center gap-1.5 px-3.5 py-2 rounded-xl border border-slate-300 dark:border-slate-700 bg-white dark:bg-slate-800 hover:bg-slate-50 text-slate-700 dark:text-slate-200 text-xs sm:text-sm font-bold"
                >
                    <Download class="w-4 h-4" />
                    CSV
                </a>
                <button
                    v-if="canManageDonors"
                    type="button"
                    @click="openImportModal"
                    class="inline-flex items-center justify-center gap-1.5 px-3.5 py-2 rounded-xl bg-blue-600 hover:bg-blue-700 text-white text-xs sm:text-sm font-bold shadow-xs cursor-pointer"
                >
                    <Upload class="w-4 h-4" />
                    Import Excel
                </button>
                <button
                    v-if="canManageDonors"
                    type="button"
                    @click="openCreateModal"
                    class="inline-flex items-center justify-center gap-1.5 px-3.5 py-2 rounded-xl bg-amber-400 hover:bg-amber-300 text-slate-950 text-xs sm:text-sm font-extrabold shadow-xs cursor-pointer"
                >
                    <UserPlus class="w-4 h-4" />
                    Tambah Kontak
                </button>
            </div>
        </div>

        <!-- Bulk Action Bar when Contacts Selected -->
        <div
            v-if="canManageDonors && selectedDonorIds.length > 0"
            class="bg-blue-50 dark:bg-blue-950/50 border border-blue-200 dark:border-blue-800 rounded-2xl px-4 py-3 flex flex-wrap items-center justify-between gap-3"
        >
            <span class="text-xs sm:text-sm font-extrabold text-blue-900 dark:text-sky-300">
                {{ selectedDonorIds.length }} kontak terpilih di halaman ini
            </span>
            <div class="flex flex-wrap items-center gap-2">
                <select
                    v-model="bulkCategoryId"
                    class="px-3 py-1.5 rounded-xl border border-blue-300 dark:border-blue-700 bg-white dark:bg-slate-900 text-xs font-bold text-slate-900 dark:text-white"
                >
                    <option value="">-- Pilih Kategori --</option>
                    <option v-for="cat in categories" :key="cat.id" :value="cat.id">{{ cat.name }}</option>
                </select>
                <button
                    type="button"
                    @click="submitBulkCategory('attach')"
                    :disabled="!bulkCategoryId"
                    class="px-3 py-1.5 rounded-xl bg-blue-600 hover:bg-blue-700 text-white text-xs font-bold cursor-pointer disabled:opacity-50"
                >
                    Masukkan ke Kategori
                </button>
                <button
                    type="button"
                    @click="submitBulkCategory('detach')"
                    :disabled="!bulkCategoryId"
                    class="px-3 py-1.5 rounded-xl bg-white dark:bg-slate-800 border border-slate-300 dark:border-slate-700 text-slate-700 dark:text-slate-200 text-xs font-bold cursor-pointer disabled:opacity-50"
                >
                    Lepas Kategori
                </button>
            </div>
        </div>

        <!-- Tabel Data Donatur -->
        <div class="bg-white dark:bg-slate-900 rounded-2xl border border-slate-200 dark:border-slate-800 shadow-xs overflow-hidden">
            <div class="overflow-x-auto">
                <table class="w-full text-xs sm:text-sm text-left">
                    <thead class="bg-slate-50 dark:bg-slate-800/80 text-slate-600 dark:text-slate-300 uppercase text-[11px] font-bold border-b border-slate-200 dark:border-slate-800">
                        <tr>
                            <th v-if="canManageDonors" class="px-3 py-3 w-10 text-center">
                                <input
                                    type="checkbox"
                                    :checked="allPageSelected"
                                    @change="toggleSelectAllPage"
                                    class="w-4 h-4 rounded border-slate-300 text-blue-600 cursor-pointer"
                                />
                            </th>
                            <th class="px-4 py-3">Donatur</th>
                            <th class="px-4 py-3">Kontak (WA &amp; Email)</th>
                            <th class="px-4 py-3">Profil &amp; Kategori</th>
                            <th class="px-4 py-3 text-right">Total Donasi</th>
                            <th class="px-4 py-3 text-right">Aksi</th>
                        </tr>
                    </thead>
                    <tbody class="divide-y divide-slate-100 dark:divide-slate-800">
                        <tr v-if="!donors.data?.length">
                            <td :colspan="canManageDonors ? 6 : 5" class="px-4 py-10 text-center text-slate-500 dark:text-slate-400">
                                Belum ada data donatur yang sesuai dengan filter.
                            </td>
                        </tr>
                        <tr v-for="d in donors.data" :key="d.id" class="hover:bg-slate-50/70 dark:hover:bg-slate-800/40">
                            <td v-if="canManageDonors" class="px-3 py-3.5 text-center">
                                <input
                                    v-model="selectedDonorIds"
                                    type="checkbox"
                                    :value="d.id"
                                    class="w-4 h-4 rounded border-slate-300 text-blue-600 cursor-pointer"
                                />
                            </td>
                            <td class="px-4 py-3.5">
                                <div class="flex items-center gap-3">
                                    <div class="w-10 h-10 rounded-full bg-blue-100 dark:bg-blue-950/60 border border-blue-200 dark:border-blue-800 overflow-hidden flex items-center justify-center shrink-0">
                                        <img v-if="d.avatar_url" :src="d.avatar_url" :alt="d.name" class="w-full h-full object-cover" />
                                        <span v-else class="text-xs font-extrabold text-blue-700 dark:text-sky-300">{{ initials(d.name) }}</span>
                                    </div>
                                    <div class="min-w-0">
                                        <p class="font-bold text-slate-900 dark:text-white truncate">{{ d.name }}</p>
                                        <p class="text-[11px] text-slate-500 dark:text-slate-400">
                                            ID #{{ d.id }} • Sejak {{ d.joined_at || '-' }}
                                        </p>
                                    </div>
                                </div>
                            </td>
                            <td class="px-4 py-3.5">
                                <div class="space-y-1">
                                    <div class="flex items-center gap-1.5 text-slate-800 dark:text-slate-200 font-semibold">
                                        <Phone class="w-3.5 h-3.5 text-emerald-600 shrink-0" />
                                        <span>{{ d.phone_whatsapp }}</span>
                                    </div>
                                    <div class="flex items-center gap-1.5 text-xs text-slate-500 dark:text-slate-400">
                                        <Mail class="w-3.5 h-3.5 text-slate-400 shrink-0" />
                                        <span class="truncate max-w-[200px]">{{ d.email || 'Belum ada email' }}</span>
                                    </div>
                                </div>
                            </td>
                            <td class="px-4 py-3.5">
                                <div class="space-y-1">
                                    <div class="flex flex-wrap items-center gap-1.5">
                                        <span :class="['px-2 py-0.5 rounded-full text-[11px] font-bold', genderBadgeClass(d.gender)]">
                                            {{ genderLabel(d.gender) }}
                                        </span>
                                        <span v-if="d.city" class="inline-flex items-center gap-1 px-2 py-0.5 rounded-full bg-slate-100 dark:bg-slate-800 text-slate-700 dark:text-slate-300 text-[11px] font-semibold">
                                            <MapPin class="w-3 h-3 text-blue-500" />
                                            {{ d.city }}
                                        </span>
                                    </div>
                                    <p class="text-[11px] text-slate-500 dark:text-slate-400 line-clamp-1 max-w-[240px]">
                                        {{ d.address || 'Alamat belum dilengkapi' }}
                                    </p>
                                    <div v-if="d.categories?.length" class="flex flex-wrap gap-1 pt-0.5">
                                        <span
                                            v-for="c in d.categories"
                                            :key="c.id"
                                            :class="['px-2 py-0.5 rounded-full text-[10px] font-bold border', categoryBadgeClass(c.color)]"
                                        >
                                            {{ c.name }}
                                        </span>
                                    </div>
                                </div>
                            </td>
                            <td class="px-4 py-3.5 text-right whitespace-nowrap">
                                <p class="font-extrabold text-slate-900 dark:text-white">{{ formatRupiah(d.total_donated) }}</p>
                                <p class="text-[11px] text-slate-500 dark:text-slate-400">
                                    {{ d.paid_count }}x berhasil
                                    <span v-if="d.last_donated_at"> • {{ d.last_donated_at }}</span>
                                </p>
                            </td>
                            <td class="px-4 py-3.5 text-right whitespace-nowrap">
                                <div class="inline-flex items-center gap-1.5">
                                    <button
                                        type="button"
                                        @click="openDetailModal(d.id)"
                                        class="inline-flex items-center gap-1 px-2.5 py-1.5 rounded-lg bg-slate-100 dark:bg-slate-800 hover:bg-slate-200 dark:hover:bg-slate-700 text-slate-700 dark:text-slate-200 text-xs font-semibold cursor-pointer"
                                        title="Lihat Profil & Riwayat Donasi"
                                    >
                                        <Eye class="w-3.5 h-3.5" />
                                        Riwayat
                                    </button>
                                    <button
                                        v-if="canManageDonors"
                                        type="button"
                                        @click="openEditModal(d)"
                                        class="inline-flex items-center gap-1 px-2.5 py-1.5 rounded-lg bg-blue-50 dark:bg-blue-950/60 hover:bg-blue-100 text-blue-700 dark:text-sky-300 text-xs font-semibold cursor-pointer"
                                        title="Edit Profil Donatur"
                                    >
                                        <Pencil class="w-3.5 h-3.5" />
                                        Edit
                                    </button>
                                </div>
                            </td>
                        </tr>
                    </tbody>
                </table>
            </div>

            <div class="px-4 py-3 border-t border-slate-200 dark:border-slate-800 flex flex-col sm:flex-row sm:items-center justify-between gap-3 bg-slate-50/50 dark:bg-slate-900">
                <div class="flex flex-wrap items-center gap-3 text-xs text-slate-600 dark:text-slate-400">
                    <span>
                        <template v-if="donors.total > 0">
                            Menampilkan <strong class="text-slate-900 dark:text-white">{{ donors.from }}–{{ donors.to }}</strong>
                            dari <strong class="text-slate-900 dark:text-white">{{ donors.total }}</strong> donatur
                        </template>
                        <template v-else>
                            Menampilkan <strong class="text-slate-900 dark:text-white">0</strong> donatur
                        </template>
                    </span>
                    <label class="inline-flex items-center gap-1.5">
                        <span>Per halaman:</span>
                        <select
                            v-model.number="perPage"
                            @change="applyFilters"
                            class="px-2 py-1 rounded-lg border border-slate-300 dark:border-slate-700 bg-white dark:bg-slate-800 text-slate-900 dark:text-white text-xs font-semibold"
                        >
                            <option :value="10">10</option>
                            <option :value="15">15</option>
                            <option :value="25">25</option>
                            <option :value="50">50</option>
                            <option :value="100">100</option>
                        </select>
                    </label>
                </div>

                <div class="flex flex-wrap gap-1 justify-end">
                    <template v-for="(link, idx) in donors.links" :key="idx">
                        <Link
                            v-if="link.url"
                            :href="link.url"
                            preserve-scroll
                            preserve-state
                            v-html="formatPageLabel(link.label)"
                            :class="[
                                'px-3 py-1 rounded-lg text-xs font-semibold transition',
                                link.active
                                    ? 'bg-blue-600 text-white'
                                    : 'bg-white dark:bg-slate-800 border border-slate-200 dark:border-slate-700 text-slate-700 dark:text-slate-300 hover:bg-slate-100 dark:hover:bg-slate-700',
                            ]"
                        />
                        <span
                            v-else
                            v-html="formatPageLabel(link.label)"
                            class="px-3 py-1 rounded-lg text-xs font-semibold bg-slate-100 dark:bg-slate-800/50 text-slate-400 dark:text-slate-600 cursor-not-allowed"
                        />
                    </template>
                </div>
            </div>
        </div>

        <!-- Modal Detail & Riwayat Donatur -->
        <div v-if="detailModalOpen" class="fixed inset-0 z-50 bg-slate-950/75 backdrop-blur-xs flex items-center justify-center p-4" @click.self="detailModalOpen = false">
            <div class="bg-white dark:bg-slate-900 rounded-3xl max-w-2xl w-full max-h-[90vh] overflow-y-auto border border-slate-200 dark:border-slate-800 shadow-2xl">
                <div class="flex items-center justify-between px-6 py-4 border-b border-slate-200 dark:border-slate-800 bg-slate-50/70 dark:bg-slate-800/40 sticky top-0 z-10">
                    <h3 class="font-extrabold text-base text-slate-900 dark:text-white">Detail Profil &amp; Riwayat Donatur</h3>
                    <button type="button" @click="detailModalOpen = false" class="p-1.5 rounded-lg text-slate-400 hover:bg-slate-200 cursor-pointer">
                        <X class="w-5 h-5" />
                    </button>
                </div>

                <div class="p-6 space-y-5 text-xs sm:text-sm">
                    <div v-if="detailLoading" class="py-10 text-center text-slate-500">Memuat data donatur...</div>
                    <div v-else-if="detailError" class="py-8 text-center text-rose-600 font-semibold">{{ detailError }}</div>
                    <template v-else-if="selectedDetail">
                        <!-- Profil Singkat -->
                        <div class="flex flex-col sm:flex-row sm:items-center gap-4 p-4 rounded-2xl bg-slate-50 dark:bg-slate-800/50 border border-slate-200 dark:border-slate-700">
                            <div class="w-16 h-16 rounded-2xl bg-blue-100 dark:bg-blue-950 border border-blue-200 dark:border-blue-800 overflow-hidden flex items-center justify-center shrink-0">
                                <img v-if="selectedDetail.donor.avatar_url" :src="selectedDetail.donor.avatar_url" :alt="selectedDetail.donor.name" class="w-full h-full object-cover" />
                                <span v-else class="text-lg font-extrabold text-blue-700 dark:text-sky-300">{{ initials(selectedDetail.donor.name) }}</span>
                            </div>
                            <div class="flex-1 min-w-0 space-y-1">
                                <div class="flex flex-wrap items-center gap-2">
                                    <h4 class="text-base font-extrabold text-slate-900 dark:text-white">{{ selectedDetail.donor.name }}</h4>
                                    <span :class="['px-2 py-0.5 rounded-full text-[11px] font-bold', genderBadgeClass(selectedDetail.donor.gender)]">
                                        {{ genderLabel(selectedDetail.donor.gender) }}
                                    </span>
                                </div>
                                <p class="text-xs text-slate-600 dark:text-slate-300">
                                    WA: <span class="font-semibold">{{ selectedDetail.donor.phone_whatsapp }}</span>
                                    • Email: <span class="font-semibold">{{ selectedDetail.donor.email || '-' }}</span>
                                </p>
                                <p class="text-xs text-slate-500 dark:text-slate-400">
                                    Kota: <span class="font-semibold">{{ selectedDetail.donor.city || '-' }}</span>
                                    • Alamat: {{ selectedDetail.donor.address || '-' }}
                                </p>
                            </div>
                        </div>

                        <!-- Riwayat Transaksi -->
                        <div>
                            <h5 class="font-extrabold text-xs uppercase tracking-wider text-slate-500 dark:text-slate-400 mb-2.5">
                                Riwayat Transaksi ({{ selectedDetail.transactions?.length || 0 }} terbaru)
                            </h5>
                            <div v-if="!selectedDetail.transactions?.length" class="p-6 text-center rounded-2xl border border-dashed border-slate-300 dark:border-slate-700 text-slate-500 text-xs">
                                Belum ada transaksi dari donatur ini.
                            </div>
                            <div v-else class="divide-y divide-slate-100 dark:divide-slate-800 border border-slate-200 dark:border-slate-800 rounded-2xl overflow-hidden">
                                <div v-for="tx in selectedDetail.transactions" :key="tx.id" class="p-3.5 flex flex-col sm:flex-row sm:items-center justify-between gap-2 bg-white dark:bg-slate-900">
                                    <div class="min-w-0">
                                        <div class="flex items-center gap-2">
                                            <span class="font-mono text-xs font-bold text-slate-800 dark:text-slate-200">{{ tx.invoice_number }}</span>
                                            <span :class="['px-2 py-0.5 rounded-full text-[10px] font-bold uppercase', statusBadge(tx.status)]">{{ tx.status }}</span>
                                        </div>
                                        <p class="text-xs font-semibold text-slate-700 dark:text-slate-300 truncate mt-0.5">{{ tx.program_titles }}</p>
                                        <p class="text-[11px] text-slate-500 dark:text-slate-400">
                                            {{ tx.payment_channel || tx.payment_type }} • {{ tx.paid_at || tx.created_at }}
                                        </p>
                                    </div>
                                    <div class="flex items-center gap-2.5 shrink-0">
                                        <span class="font-extrabold text-slate-900 dark:text-white">{{ formatRupiah(tx.gross_amount) }}</span>
                                        <a
                                            v-if="tx.receipt_url"
                                            :href="tx.receipt_url"
                                            target="_blank"
                                            class="p-1.5 rounded-lg bg-slate-100 dark:bg-slate-800 hover:bg-slate-200 text-slate-700 dark:text-slate-200"
                                            title="Unduh E-Kwitansi PDF"
                                        >
                                            <FileText class="w-4 h-4" />
                                        </a>
                                    </div>
                                </div>
                            </div>
                        </div>
                    </template>
                </div>
            </div>
        </div>

        <!-- Modal Edit Profil Donatur -->
        <div v-if="editModalOpen" class="fixed inset-0 z-50 bg-slate-950/75 backdrop-blur-xs flex items-center justify-center p-4" @click.self="editModalOpen = false">
            <div class="bg-white dark:bg-slate-900 rounded-3xl max-w-lg w-full max-h-[90vh] overflow-y-auto border border-slate-200 dark:border-slate-800 shadow-2xl">
                <div class="flex items-center justify-between px-6 py-4 border-b border-slate-200 dark:border-slate-800 bg-slate-50/70 dark:bg-slate-800/40 sticky top-0 z-10">
                    <h3 class="font-extrabold text-base text-slate-900 dark:text-white">Edit Data Donatur</h3>
                    <button type="button" @click="editModalOpen = false" class="p-1.5 rounded-lg text-slate-400 hover:bg-slate-200 cursor-pointer">
                        <X class="w-5 h-5" />
                    </button>
                </div>

                <form @submit.prevent="submitEdit" class="p-6 space-y-4 text-xs">
                    <!-- Avatar -->
                    <div class="flex items-center gap-4 p-3.5 rounded-2xl bg-slate-50 dark:bg-slate-800/60 border border-slate-200 dark:border-slate-700">
                        <div class="w-16 h-16 rounded-2xl bg-blue-100 dark:bg-blue-950 border border-blue-200 dark:border-blue-800 overflow-hidden flex items-center justify-center shrink-0">
                            <img v-if="displayedEditAvatar" :src="displayedEditAvatar" alt="Avatar Preview" class="w-full h-full object-cover" />
                            <span v-else class="text-lg font-extrabold text-blue-700 dark:text-sky-300">{{ initials(editForm.name) }}</span>
                        </div>
                        <div class="flex-1 min-w-0">
                            <p class="font-bold text-slate-800 dark:text-slate-100 mb-1">Foto Profil Donatur</p>
                            <div class="flex flex-wrap items-center gap-2">
                                <label class="inline-flex items-center gap-1.5 px-3 py-1.5 rounded-xl bg-blue-600 hover:bg-blue-700 text-white font-bold cursor-pointer">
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
                            <p v-if="editForm.errors.avatar" class="text-[11px] text-rose-600 font-semibold mt-1">{{ editForm.errors.avatar }}</p>
                        </div>
                    </div>

                    <div class="grid grid-cols-1 sm:grid-cols-2 gap-3.5">
                        <div>
                            <label class="block font-bold text-slate-700 dark:text-slate-200 mb-1.5">Nama Lengkap <span class="text-rose-500">*</span></label>
                            <input
                                v-model="editForm.name"
                                type="text"
                                required
                                class="w-full px-3.5 py-2.5 rounded-xl border border-slate-300 dark:border-slate-700 bg-slate-50 dark:bg-slate-800 text-slate-900 dark:text-white text-sm focus:bg-white focus:border-blue-500 focus:outline-none"
                            />
                            <p v-if="editForm.errors.name" class="text-[11px] text-rose-600 mt-1">{{ editForm.errors.name }}</p>
                        </div>
                        <div>
                            <label class="block font-bold text-slate-700 dark:text-slate-200 mb-1.5">No. WhatsApp <span class="text-rose-500">*</span></label>
                            <input
                                v-model="editForm.phone_whatsapp"
                                type="text"
                                required
                                class="w-full px-3.5 py-2.5 rounded-xl border border-slate-300 dark:border-slate-700 bg-slate-50 dark:bg-slate-800 text-slate-900 dark:text-white text-sm focus:bg-white focus:border-blue-500 focus:outline-none"
                            />
                            <p v-if="editForm.errors.phone_whatsapp" class="text-[11px] text-rose-600 mt-1">{{ editForm.errors.phone_whatsapp }}</p>
                        </div>
                    </div>

                    <div class="grid grid-cols-1 sm:grid-cols-2 gap-3.5">
                        <div>
                            <label class="block font-bold text-slate-700 dark:text-slate-200 mb-1.5">Email</label>
                            <input
                                v-model="editForm.email"
                                type="email"
                                placeholder="nama@email.com"
                                class="w-full px-3.5 py-2.5 rounded-xl border border-slate-300 dark:border-slate-700 bg-slate-50 dark:bg-slate-800 text-slate-900 dark:text-white text-sm focus:bg-white focus:border-blue-500 focus:outline-none"
                            />
                            <p v-if="editForm.errors.email" class="text-[11px] text-rose-600 mt-1">{{ editForm.errors.email }}</p>
                        </div>
                        <div>
                            <label class="block font-bold text-slate-700 dark:text-slate-200 mb-1.5">Jenis Kelamin</label>
                            <select
                                v-model="editForm.gender"
                                class="w-full px-3.5 py-2.5 rounded-xl border border-slate-300 dark:border-slate-700 bg-slate-50 dark:bg-slate-800 text-slate-900 dark:text-white text-sm focus:bg-white focus:border-blue-500 focus:outline-none"
                            >
                                <option value="">Belum Diisi</option>
                                <option value="L">Laki-laki</option>
                                <option value="P">Perempuan</option>
                            </select>
                            <p v-if="editForm.errors.gender" class="text-[11px] text-rose-600 mt-1">{{ editForm.errors.gender }}</p>
                        </div>
                    </div>

                    <div>
                        <label class="block font-bold text-slate-700 dark:text-slate-200 mb-1.5">Kota / Kabupaten</label>
                        <input
                            v-model="editForm.city"
                            type="text"
                            placeholder="Contoh: Cilacap"
                            class="w-full px-3.5 py-2.5 rounded-xl border border-slate-300 dark:border-slate-700 bg-slate-50 dark:bg-slate-800 text-slate-900 dark:text-white text-sm focus:bg-white focus:border-blue-500 focus:outline-none"
                        />
                        <p v-if="editForm.errors.city" class="text-[11px] text-rose-600 mt-1">{{ editForm.errors.city }}</p>
                    </div>

                    <div class="grid grid-cols-1 sm:grid-cols-2 gap-3.5">
                        <div>
                            <label class="block font-bold text-slate-700 dark:text-slate-200 mb-1.5">NPWP Muzakki (Opsional BSZ Pajak)</label>
                            <input
                                v-model="editForm.npwp"
                                type="text"
                                placeholder="Contoh: 12.345.678.9-012.000"
                                class="w-full px-3.5 py-2.5 rounded-xl border border-slate-300 dark:border-slate-700 bg-slate-50 dark:bg-slate-800 text-slate-900 dark:text-white text-sm focus:bg-white focus:border-blue-500 focus:outline-none"
                            />
                        </div>
                        <div>
                            <label class="block font-bold text-slate-700 dark:text-slate-200 mb-1.5">NIK / No. KTP (Opsional)</label>
                            <input
                                v-model="editForm.nik"
                                type="text"
                                placeholder="16 digit NIK KTP"
                                class="w-full px-3.5 py-2.5 rounded-xl border border-slate-300 dark:border-slate-700 bg-slate-50 dark:bg-slate-800 text-slate-900 dark:text-white text-sm focus:bg-white focus:border-blue-500 focus:outline-none"
                            />
                        </div>
                    </div>

                    <div>
                        <label class="block font-bold text-slate-700 dark:text-slate-200 mb-1.5">Alamat Lengkap</label>
                        <textarea
                            v-model="editForm.address"
                            rows="3"
                            placeholder="Nama jalan, RT/RW, kecamatan..."
                            class="w-full px-3.5 py-2.5 rounded-xl border border-slate-300 dark:border-slate-700 bg-slate-50 dark:bg-slate-800 text-slate-900 dark:text-white text-sm focus:bg-white focus:border-blue-500 focus:outline-none"
                        ></textarea>
                        <p v-if="editForm.errors.address" class="text-[11px] text-rose-600 mt-1">{{ editForm.errors.address }}</p>
                    </div>

                    <div v-if="categories.length > 0">
                        <label class="block font-bold text-slate-700 dark:text-slate-200 mb-1.5">Kategori Kontak (Untuk Broadcast WA)</label>
                        <div class="flex flex-wrap gap-2">
                            <label
                                v-for="cat in categories"
                                :key="cat.id"
                                class="inline-flex items-center gap-1.5 px-3 py-1.5 rounded-xl border border-slate-300 dark:border-slate-700 bg-slate-50 dark:bg-slate-800 cursor-pointer text-xs font-bold text-slate-700 dark:text-slate-200"
                            >
                                <input v-model="editForm.category_ids" type="checkbox" :value="cat.id" class="rounded text-blue-600" />
                                {{ cat.name }}
                            </label>
                        </div>
                    </div>

                    <div class="flex justify-end gap-2 pt-2 border-t border-slate-200 dark:border-slate-800">
                        <button type="button" @click="editModalOpen = false" class="px-4 py-2 rounded-xl border border-slate-300 dark:border-slate-700 font-bold cursor-pointer">
                            Batal
                        </button>
                        <button type="submit" :disabled="editForm.processing" class="px-4 py-2 rounded-xl bg-blue-600 hover:bg-blue-700 text-white font-bold cursor-pointer disabled:opacity-60">
                            Simpan Perubahan
                        </button>
                    </div>
                </form>
            </div>
        </div>

        <!-- Modal Tambah Kontak Manual -->
        <div v-if="createModalOpen" class="fixed inset-0 z-50 bg-slate-950/75 backdrop-blur-xs flex items-center justify-center p-4" @click.self="createModalOpen = false">
            <div class="bg-white dark:bg-slate-900 rounded-3xl max-w-lg w-full max-h-[90vh] flex flex-col overflow-hidden border border-slate-200 dark:border-slate-800 shadow-2xl">
                <div class="flex items-center justify-between px-6 py-4 border-b border-slate-200 dark:border-slate-800 bg-slate-50/70 dark:bg-slate-800/40 shrink-0">
                    <h3 class="font-extrabold text-base text-slate-900 dark:text-white">Tambah Kontak Donatur</h3>
                    <button type="button" @click="createModalOpen = false" class="p-1.5 rounded-lg text-slate-400 hover:bg-slate-200 cursor-pointer">
                        <X class="w-5 h-5" />
                    </button>
                </div>
                <form @submit.prevent="submitCreateDonor" class="p-6 overflow-y-auto flex-1 space-y-4 text-xs">
                    <div class="grid grid-cols-1 sm:grid-cols-2 gap-3.5">
                        <div>
                            <label class="block font-bold text-slate-700 dark:text-slate-200 mb-1.5">Nama Lengkap *</label>
                            <input v-model="createForm.name" type="text" required class="w-full px-3.5 py-2.5 rounded-xl border border-slate-300 dark:border-slate-700 bg-slate-50 dark:bg-slate-800 text-slate-900 dark:text-white text-sm" />
                            <p v-if="createForm.errors.name" class="text-[11px] text-rose-600 mt-1">{{ createForm.errors.name }}</p>
                        </div>
                        <div>
                            <label class="block font-bold text-slate-700 dark:text-slate-200 mb-1.5">No. WhatsApp *</label>
                            <input v-model="createForm.phone_whatsapp" type="text" required placeholder="0812xxxxxxxx" class="w-full px-3.5 py-2.5 rounded-xl border border-slate-300 dark:border-slate-700 bg-slate-50 dark:bg-slate-800 text-slate-900 dark:text-white text-sm" />
                            <p v-if="createForm.errors.phone_whatsapp" class="text-[11px] text-rose-600 mt-1">{{ createForm.errors.phone_whatsapp }}</p>
                        </div>
                    </div>
                    <div class="grid grid-cols-1 sm:grid-cols-3 gap-3.5">
                        <div>
                            <label class="block font-bold text-slate-700 dark:text-slate-200 mb-1.5">Email</label>
                            <input v-model="createForm.email" type="email" class="w-full px-3.5 py-2.5 rounded-xl border border-slate-300 dark:border-slate-700 bg-slate-50 dark:bg-slate-800 text-slate-900 dark:text-white text-sm" />
                        </div>
                        <div>
                            <label class="block font-bold text-slate-700 dark:text-slate-200 mb-1.5">Jenis Kelamin</label>
                            <select v-model="createForm.gender" class="w-full px-3.5 py-2.5 rounded-xl border border-slate-300 dark:border-slate-700 bg-slate-50 dark:bg-slate-800 text-slate-900 dark:text-white text-sm">
                                <option value="">Belum Diisi</option>
                                <option value="L">Laki-laki</option>
                                <option value="P">Perempuan</option>
                            </select>
                        </div>
                        <div>
                            <label class="block font-bold text-slate-700 dark:text-slate-200 mb-1.5">Kota / Kab.</label>
                            <input v-model="createForm.city" type="text" class="w-full px-3.5 py-2.5 rounded-xl border border-slate-300 dark:border-slate-700 bg-slate-50 dark:bg-slate-800 text-slate-900 dark:text-white text-sm" />
                        </div>
                    </div>
                    <div>
                        <label class="block font-bold text-slate-700 dark:text-slate-200 mb-1.5">Alamat</label>
                        <textarea v-model="createForm.address" rows="2" class="w-full px-3.5 py-2.5 rounded-xl border border-slate-300 dark:border-slate-700 bg-slate-50 dark:bg-slate-800 text-slate-900 dark:text-white text-sm"></textarea>
                    </div>
                    <div v-if="categories.length > 0">
                        <label class="block font-bold text-slate-700 dark:text-slate-200 mb-1.5">Masukkan ke Kategori Kontak</label>
                        <div class="flex flex-wrap gap-2">
                            <label
                                v-for="cat in categories"
                                :key="cat.id"
                                class="inline-flex items-center gap-1.5 px-3 py-1.5 rounded-xl border border-slate-300 dark:border-slate-700 bg-slate-50 dark:bg-slate-800 cursor-pointer text-xs font-bold text-slate-700 dark:text-slate-200"
                            >
                                <input v-model="createForm.category_ids" type="checkbox" :value="cat.id" class="rounded text-blue-600" />
                                {{ cat.name }}
                            </label>
                        </div>
                    </div>
                    <div class="flex justify-end gap-2 pt-3 border-t border-slate-200 dark:border-slate-800">
                        <button type="button" @click="createModalOpen = false" class="px-4 py-2 rounded-xl border border-slate-300 dark:border-slate-700 font-bold cursor-pointer">Batal</button>
                        <button type="submit" :disabled="createForm.processing" class="px-4 py-2 rounded-xl bg-blue-600 hover:bg-blue-700 text-white font-bold cursor-pointer disabled:opacity-60">Simpan Kontak</button>
                    </div>
                </form>
            </div>
        </div>

        <!-- Modal Import Excel / CSV Donatur -->
        <div v-if="importModalOpen" class="fixed inset-0 z-50 bg-slate-950/75 backdrop-blur-xs flex items-center justify-center p-4" @click.self="importModalOpen = false">
            <div class="bg-white dark:bg-slate-900 rounded-3xl max-w-lg w-full max-h-[90vh] flex flex-col overflow-hidden border border-slate-200 dark:border-slate-800 shadow-2xl">
                <div class="flex items-center justify-between px-6 py-4 border-b border-slate-200 dark:border-slate-800 bg-slate-50/70 dark:bg-slate-800/40 shrink-0">
                    <div>
                        <h3 class="font-extrabold text-base text-slate-900 dark:text-white">Import Kontak Donatur dari Excel</h3>
                        <p class="text-[11px] text-slate-500 dark:text-slate-400">Mendukung format .xlsx, .xls, dan .csv</p>
                    </div>
                    <button type="button" @click="importModalOpen = false" class="p-1.5 rounded-lg text-slate-400 hover:bg-slate-200 cursor-pointer">
                        <X class="w-5 h-5" />
                    </button>
                </div>

                <form @submit.prevent="submitImport" class="p-6 overflow-y-auto flex-1 space-y-4 text-xs">
                    <div class="p-3.5 rounded-2xl bg-blue-50 dark:bg-blue-950/40 border border-blue-200 dark:border-blue-800 space-y-2">
                        <p class="font-bold text-blue-900 dark:text-sky-300">Belum punya format Excel?</p>
                        <p class="text-[11px] text-blue-800 dark:text-sky-200">
                            Unduh template resmi agar kolom Nama, No. WhatsApp, Email, Gender, Kota, Alamat, dan Kategori Kontak terbaca otomatis.
                        </p>
                        <a
                            :href="route('admin.donors.import-template')"
                            class="inline-flex items-center gap-1.5 px-3 py-1.5 rounded-xl bg-blue-600 hover:bg-blue-700 text-white font-bold"
                        >
                            <Download class="w-3.5 h-3.5" />
                            Download Template Excel (.xlsx)
                        </a>
                    </div>

                    <div>
                        <label class="block font-bold text-slate-700 dark:text-slate-200 mb-1.5">Pilih File Excel (.xlsx / .xls / .csv) *</label>
                        <input
                            type="file"
                            required
                            accept=".xlsx,.xls,.csv,.txt"
                            @change="importForm.file = $event.target.files?.[0] || null"
                            class="w-full p-2.5 rounded-xl border border-slate-300 dark:border-slate-700 bg-slate-50 dark:bg-slate-800 text-slate-700 dark:text-slate-200 text-xs file:mr-3 file:py-1.5 file:px-3 file:rounded-lg file:border-0 file:bg-blue-600 file:text-white file:font-bold cursor-pointer"
                        />
                        <p v-if="importForm.errors.file" class="text-[11px] text-rose-600 mt-1">{{ importForm.errors.file }}</p>
                    </div>

                    <div class="grid grid-cols-1 sm:grid-cols-2 gap-3">
                        <div>
                            <label class="block font-bold text-slate-700 dark:text-slate-200 mb-1.5">Masukkan ke Kategori (Opsional)</label>
                            <select
                                v-model="importForm.default_category_id"
                                class="w-full px-3.5 py-2.5 rounded-xl border border-slate-300 dark:border-slate-700 bg-slate-50 dark:bg-slate-800 text-slate-900 dark:text-white text-xs"
                            >
                                <option value="">Sesuai kolom di Excel saja</option>
                                <option v-for="cat in categories" :key="cat.id" :value="cat.id">{{ cat.name }}</option>
                            </select>
                        </div>
                        <div>
                            <label class="block font-bold text-slate-700 dark:text-slate-200 mb-1.5">Atau Buat Kategori Baru</label>
                            <input
                                v-model="importForm.new_category_name"
                                type="text"
                                placeholder="Misal: Donatur Instansi A"
                                class="w-full px-3.5 py-2.5 rounded-xl border border-slate-300 dark:border-slate-700 bg-slate-50 dark:bg-slate-800 text-slate-900 dark:text-white text-xs"
                            />
                        </div>
                    </div>

                    <div class="flex justify-end gap-2 pt-3 border-t border-slate-200 dark:border-slate-800">
                        <button type="button" @click="importModalOpen = false" class="px-4 py-2 rounded-xl border border-slate-300 dark:border-slate-700 font-bold cursor-pointer">Batal</button>
                        <button type="submit" :disabled="importForm.processing" class="inline-flex items-center gap-1.5 px-4 py-2 rounded-xl bg-blue-600 hover:bg-blue-700 text-white font-bold cursor-pointer disabled:opacity-60">
                            <Upload class="w-3.5 h-3.5" />
                            {{ importForm.processing ? 'Mengimpor...' : 'Mulai Import Data' }}
                        </button>
                    </div>
                </form>
            </div>
        </div>

        <!-- Modal Kelola Kategori Kontak -->
        <div v-if="categoryModalOpen" class="fixed inset-0 z-50 bg-slate-950/75 backdrop-blur-xs flex items-center justify-center p-4" @click.self="categoryModalOpen = false">
            <div class="bg-white dark:bg-slate-900 rounded-3xl max-w-md w-full border border-slate-200 dark:border-slate-800 shadow-2xl overflow-hidden">
                <div class="flex items-center justify-between px-6 py-4 border-b border-slate-200 dark:border-slate-800 bg-slate-50/70 dark:bg-slate-800/40">
                    <h3 class="font-extrabold text-base text-slate-900 dark:text-white">
                        {{ editingCategory ? 'Edit Kategori Kontak' : 'Tambah Kategori Kontak Baru' }}
                    </h3>
                    <button type="button" @click="categoryModalOpen = false" class="p-1.5 rounded-lg text-slate-400 hover:bg-slate-200 cursor-pointer">
                        <X class="w-5 h-5" />
                    </button>
                </div>
                <form @submit.prevent="submitCategoryModal" class="p-6 space-y-4 text-xs">
                    <div>
                        <label class="block font-bold text-slate-700 dark:text-slate-200 mb-1.5">Nama Kategori *</label>
                        <input
                            v-model="categoryForm.name"
                            type="text"
                            required
                            placeholder="Contoh: Muzakki Rutin / Alumni / UMKM"
                            class="w-full px-3.5 py-2.5 rounded-xl border border-slate-300 dark:border-slate-700 bg-slate-50 dark:bg-slate-800 text-slate-900 dark:text-white text-sm"
                        />
                        <p v-if="categoryForm.errors.name" class="text-[11px] text-rose-600 mt-1">{{ categoryForm.errors.name }}</p>
                    </div>
                    <div>
                        <label class="block font-bold text-slate-700 dark:text-slate-200 mb-1.5">Warna Label</label>
                        <select v-model="categoryForm.color" class="w-full px-3.5 py-2.5 rounded-xl border border-slate-300 dark:border-slate-700 bg-slate-50 dark:bg-slate-800 text-slate-900 dark:text-white text-sm">
                            <option v-for="c in categoryColorOptions" :key="c.value" :value="c.value">{{ c.label }}</option>
                        </select>
                    </div>
                    <div>
                        <label class="block font-bold text-slate-700 dark:text-slate-200 mb-1.5">Keterangan (Opsional)</label>
                        <input
                            v-model="categoryForm.description"
                            type="text"
                            placeholder="Deskripsi singkat target segmen kontak"
                            class="w-full px-3.5 py-2.5 rounded-xl border border-slate-300 dark:border-slate-700 bg-slate-50 dark:bg-slate-800 text-slate-900 dark:text-white text-sm"
                        />
                    </div>
                    <div class="flex justify-end gap-2 pt-2 border-t border-slate-200 dark:border-slate-800">
                        <button type="button" @click="categoryModalOpen = false" class="px-4 py-2 rounded-xl border border-slate-300 dark:border-slate-700 font-bold cursor-pointer">Batal</button>
                        <button type="submit" :disabled="categoryForm.processing" class="px-4 py-2 rounded-xl bg-blue-600 hover:bg-blue-700 text-white font-bold cursor-pointer disabled:opacity-60">Simpan Kategori</button>
                    </div>
                </form>
            </div>
        </div>

        <!-- Riwayat & Progres Antrean Broadcast -->
        <div v-if="recentBroadcasts.length > 0" class="bg-white dark:bg-slate-900 rounded-2xl border border-slate-200 dark:border-slate-800 p-4 sm:p-5 space-y-3">
            <h2 class="text-xs sm:text-sm font-extrabold text-slate-900 dark:text-white flex items-center gap-2">
                <CalendarClock class="w-4 h-4 text-emerald-600 dark:text-emerald-400" />
                Progres &amp; Riwayat Broadcast Kategori
            </h2>
            <div class="grid grid-cols-1 md:grid-cols-2 gap-3">
                <div
                    v-for="b in recentBroadcasts"
                    :key="b.id"
                    class="p-3.5 rounded-2xl border border-slate-200 dark:border-slate-800 bg-slate-50/70 dark:bg-slate-800/40 flex items-center justify-between gap-3"
                >
                    <div class="min-w-0 space-y-1">
                        <div class="flex flex-wrap items-center gap-1.5">
                            <span class="font-extrabold text-xs text-slate-900 dark:text-white truncate">{{ b.title || b.category_name }}</span>
                            <span :class="['px-2 py-0.5 rounded-full text-[10px] font-bold', broadcastStatusBadge(b.status).cls]">
                                {{ broadcastStatusBadge(b.status).label }}
                            </span>
                            <span v-if="b.safe_mode && b.channels?.includes('whatsapp')" class="px-2 py-0.5 rounded-full bg-emerald-50 dark:bg-emerald-950/60 text-emerald-700 dark:text-emerald-300 text-[10px] font-bold">
                                🛡️ Anti-Blokir ({{ b.daily_limit }}/hr)
                            </span>
                        </div>
                        <p class="text-[11px] text-slate-500 dark:text-slate-400">
                            Kategori: <strong class="text-slate-700 dark:text-slate-200">{{ b.category_name }}</strong>
                            <span v-if="b.channels?.includes('whatsapp')"> • WA: {{ b.wa_sent_count }}/{{ b.wa_total }}</span>
                            <span v-if="b.wa_failed_count > 0" class="text-rose-500"> ({{ b.wa_failed_count }} gagal)</span>
                            <span v-if="b.channels?.includes('push')"> • Push: {{ b.push_sent_count }} perangkat</span>
                        </p>
                        <p class="text-[10px] text-slate-400">
                            <span v-if="b.status === 'scheduled' && b.scheduled_at">Jadwal: {{ b.scheduled_at }} WIB</span>
                            <span v-else>Dibuat: {{ b.created_at }} WIB</span>
                        </p>
                    </div>
                    <button
                        v-if="canManageDonors && ['scheduled', 'processing', 'queued'].includes(b.status)"
                        type="button"
                        @click="cancelBroadcastJob(b)"
                        class="px-2.5 py-1.5 rounded-xl border border-rose-200 dark:border-rose-800 bg-rose-50 dark:bg-rose-950/40 text-rose-700 dark:text-rose-300 text-[11px] font-bold hover:bg-rose-100 shrink-0 cursor-pointer"
                    >
                        Batalkan
                    </button>
                </div>
            </div>
        </div>

        <!-- Modal Broadcast Multi-Kanal (WA Anti-Blokir & Push Web + Jadwal) -->
        <div v-if="broadcastModalOpen" class="fixed inset-0 z-50 bg-slate-950/75 backdrop-blur-xs flex items-center justify-center p-4" @click.self="broadcastModalOpen = false">
            <div class="bg-white dark:bg-slate-900 rounded-3xl max-w-2xl w-full max-h-[90vh] flex flex-col overflow-hidden border border-slate-200 dark:border-slate-800 shadow-2xl">
                <div class="flex items-center justify-between px-6 py-4 border-b border-slate-200 dark:border-slate-800 bg-slate-50/70 dark:bg-slate-800/40 shrink-0">
                    <div>
                        <h3 class="font-extrabold text-base text-slate-900 dark:text-white">Broadcast Kategori (WhatsApp &amp; Push Web)</h3>
                        <p class="text-[11px] text-slate-500 dark:text-slate-400">Kirim sekarang atau jadwalkan dengan pengaman Anti-Blokir otomatis untuk ribuan kontak.</p>
                    </div>
                    <button type="button" @click="broadcastModalOpen = false" class="p-1.5 rounded-lg text-slate-400 hover:bg-slate-200 cursor-pointer">
                        <X class="w-5 h-5" />
                    </button>
                </div>

                <form id="broadcast-category-form" @submit.prevent="submitBroadcastCategory" class="p-6 overflow-y-auto flex-1 space-y-4 text-xs">
                    <div class="grid grid-cols-1 sm:grid-cols-2 gap-3.5">
                        <div>
                            <label class="block font-bold text-slate-700 dark:text-slate-200 mb-1.5">Pilih Kategori Kontak *</label>
                            <select
                                v-model="broadcastForm.category_id"
                                required
                                class="w-full px-3.5 py-2.5 rounded-xl border border-slate-300 dark:border-slate-700 bg-slate-50 dark:bg-slate-800 text-slate-900 dark:text-white text-sm font-semibold"
                            >
                                <option value="" disabled>-- Pilih Kategori Target --</option>
                                <option v-for="cat in categories" :key="cat.id" :value="cat.id">
                                    {{ cat.name }} ({{ cat.donors_count }} kontak)
                                </option>
                            </select>
                            <p v-if="selectedBroadcastCategory" class="mt-1 text-[11px] font-bold text-emerald-600 dark:text-emerald-400">
                                Target aktif: {{ selectedBroadcastCategory.donors_count }} kontak
                            </p>
                        </div>

                        <div>
                            <label class="block font-bold text-slate-700 dark:text-slate-200 mb-1.5">Judul Broadcast / Push Notif</label>
                            <input
                                v-model="broadcastForm.title"
                                type="text"
                                placeholder="Misal: Undangan Kajian &amp; Sedekah Jumat"
                                class="w-full px-3.5 py-2.5 rounded-xl border border-slate-300 dark:border-slate-700 bg-slate-50 dark:bg-slate-800 text-slate-900 dark:text-white text-sm"
                            />
                        </div>
                    </div>

                    <!-- Kanal & Waktu -->
                    <div class="p-3.5 rounded-2xl bg-slate-50 dark:bg-slate-800/60 border border-slate-200 dark:border-slate-700 space-y-3">
                        <div class="flex flex-wrap items-center justify-between gap-3">
                            <div class="flex flex-wrap items-center gap-3">
                                <span class="font-extrabold text-slate-700 dark:text-slate-200">Kanal Kirim:</span>
                                <label class="inline-flex items-center gap-1.5 font-bold text-slate-700 dark:text-slate-200 cursor-pointer">
                                    <input
                                        type="checkbox"
                                        :checked="broadcastForm.channels.includes('whatsapp')"
                                        @change="toggleBroadcastChannel('whatsapp')"
                                        class="rounded text-emerald-600"
                                    />
                                    <Send class="w-3.5 h-3.5 text-emerald-600" />
                                    WhatsApp
                                </label>
                                <label class="inline-flex items-center gap-1.5 font-bold text-slate-700 dark:text-slate-200 cursor-pointer">
                                    <input
                                        type="checkbox"
                                        :checked="broadcastForm.channels.includes('push')"
                                        @change="toggleBroadcastChannel('push')"
                                        class="rounded text-blue-600"
                                    />
                                    <Bell class="w-3.5 h-3.5 text-blue-600" />
                                    Push Web (Gratis, 0% Blokir)
                                </label>
                            </div>

                            <div class="inline-flex rounded-xl bg-white dark:bg-slate-900 border border-slate-200 dark:border-slate-700 p-0.5">
                                <button
                                    type="button"
                                    @click="broadcastForm.schedule_mode = 'now'"
                                    :class="[
                                        'px-2.5 py-1 rounded-lg font-bold transition cursor-pointer',
                                        broadcastForm.schedule_mode === 'now' ? 'bg-blue-600 text-white' : 'text-slate-600 dark:text-slate-300',
                                    ]"
                                >
                                    Kirim Sekarang
                                </button>
                                <button
                                    type="button"
                                    @click="broadcastForm.schedule_mode = 'once'"
                                    :class="[
                                        'px-2.5 py-1 rounded-lg font-bold transition cursor-pointer',
                                        broadcastForm.schedule_mode === 'once' ? 'bg-blue-600 text-white' : 'text-slate-600 dark:text-slate-300',
                                    ]"
                                >
                                    Jadwalkan Waktu
                                </button>
                            </div>
                        </div>

                        <div v-if="broadcastForm.channels.includes('push')" class="grid grid-cols-1 sm:grid-cols-2 gap-3 pt-2 border-t border-slate-200 dark:border-slate-700">
                            <div>
                                <label class="block font-bold text-slate-600 dark:text-slate-300 mb-1">Target Perangkat Push Web</label>
                                <select v-model="broadcastForm.push_target_group" class="w-full px-3 py-2 rounded-xl border border-slate-300 dark:border-slate-700 bg-white dark:bg-slate-900 text-slate-900 dark:text-white text-xs">
                                    <option value="all">Semua Perangkat Terinstal</option>
                                    <option value="donor">Khusus Perangkat Donatur</option>
                                    <option value="admin">Khusus Admin</option>
                                </select>
                            </div>
                            <div>
                                <label class="block font-bold text-slate-600 dark:text-slate-300 mb-1">Link Tujuan Saat Notif Push Diklik</label>
                                <input v-model="broadcastForm.target_url" type="text" placeholder="/program" class="w-full px-3 py-2 rounded-xl border border-slate-300 dark:border-slate-700 bg-white dark:bg-slate-900 text-slate-900 dark:text-white text-xs font-mono" />
                            </div>
                        </div>

                        <div v-if="broadcastForm.schedule_mode === 'once'" class="pt-2 border-t border-slate-200 dark:border-slate-700">
                            <label class="block font-bold text-slate-700 dark:text-slate-200 mb-1">Tanggal &amp; Jam Mulai Kirim (WIB) *</label>
                            <input
                                v-model="broadcastForm.scheduled_at"
                                type="datetime-local"
                                required
                                class="w-full sm:w-72 px-3 py-2 rounded-xl border border-slate-300 dark:border-slate-700 bg-white dark:bg-slate-900 text-slate-900 dark:text-white text-xs font-semibold"
                            />
                        </div>
                    </div>

                    <!-- Isi Pesan + Helper -->
                    <div>
                        <div class="flex flex-wrap items-center justify-between gap-2 mb-1.5">
                            <label class="font-bold text-slate-700 dark:text-slate-200">Isi Pesan *</label>
                            <div class="flex items-center gap-3">
                                <button
                                    type="button"
                                    @click="insertNamePlaceholder"
                                    class="text-[11px] font-bold text-blue-600 dark:text-sky-400 hover:underline cursor-pointer"
                                >
                                    + &#123;nama&#125;
                                </button>
                                <button
                                    type="button"
                                    @click="insertSpintaxSample"
                                    class="text-[11px] font-bold text-emerald-600 dark:text-emerald-400 hover:underline cursor-pointer"
                                >
                                    + Variasi Spintax &#123;A|B&#125;
                                </button>
                            </div>
                        </div>
                        <textarea
                            v-model="broadcastForm.message"
                            rows="5"
                            required
                            placeholder="Gunakan {nama} untuk menyebut penerima dan {Salam 1|Salam 2} agar kalimat bervariasi otomatis."
                            class="w-full px-3.5 py-2.5 rounded-xl border border-slate-300 dark:border-slate-700 bg-slate-50 dark:bg-slate-800 text-slate-900 dark:text-white text-sm"
                        ></textarea>
                        <p v-if="broadcastForm.errors.message" class="text-[11px] text-rose-600 mt-1">{{ broadcastForm.errors.message }}</p>
                    </div>

                    <!-- Pengaman Anti-Blokir WA -->
                    <div v-if="broadcastForm.channels.includes('whatsapp')" class="p-4 rounded-2xl bg-emerald-50/70 dark:bg-emerald-950/30 border border-emerald-200 dark:border-emerald-900 space-y-3">
                        <label class="flex items-center justify-between gap-2 cursor-pointer">
                            <span class="flex items-center gap-2 font-extrabold text-emerald-900 dark:text-emerald-300">
                                <ShieldCheck class="w-4 h-4 text-emerald-600" />
                                Mode Aman Anti-Blokir WhatsApp (Direkomendasikan untuk ratusan/ribuan kontak)
                            </span>
                            <input v-model="broadcastForm.safe_mode" type="checkbox" class="w-4 h-4 rounded text-emerald-600" />
                        </label>

                        <div v-if="broadcastForm.safe_mode" class="grid grid-cols-2 sm:grid-cols-3 gap-2.5 pt-1">
                            <div>
                                <label class="block text-[11px] font-bold text-slate-700 dark:text-slate-300 mb-1">Jeda Min (detik)</label>
                                <input v-model.number="broadcastForm.min_delay_seconds" type="number" min="5" max="120" class="w-full px-2.5 py-1.5 rounded-lg border border-emerald-300 dark:border-emerald-800 bg-white dark:bg-slate-900 text-xs font-bold" />
                            </div>
                            <div>
                                <label class="block text-[11px] font-bold text-slate-700 dark:text-slate-300 mb-1">Jeda Maks (detik)</label>
                                <input v-model.number="broadcastForm.max_delay_seconds" type="number" min="5" max="180" class="w-full px-2.5 py-1.5 rounded-lg border border-emerald-300 dark:border-emerald-800 bg-white dark:bg-slate-900 text-xs font-bold" />
                            </div>
                            <div>
                                <label class="block text-[11px] font-bold text-slate-700 dark:text-slate-300 mb-1">Maks. Pesan / Hari</label>
                                <input v-model.number="broadcastForm.daily_limit" type="number" min="10" max="2000" class="w-full px-2.5 py-1.5 rounded-lg border border-emerald-300 dark:border-emerald-800 bg-white dark:bg-slate-900 text-xs font-bold" />
                            </div>
                            <div>
                                <label class="block text-[11px] font-bold text-slate-700 dark:text-slate-300 mb-1">Istirahat Tiap (pesan)</label>
                                <input v-model.number="broadcastForm.batch_size" type="number" min="5" max="200" class="w-full px-2.5 py-1.5 rounded-lg border border-emerald-300 dark:border-emerald-800 bg-white dark:bg-slate-900 text-xs font-bold" />
                            </div>
                            <div>
                                <label class="block text-[11px] font-bold text-slate-700 dark:text-slate-300 mb-1">Lama Istirahat (menit)</label>
                                <input v-model.number="broadcastForm.batch_pause_minutes" type="number" min="1" max="60" class="w-full px-2.5 py-1.5 rounded-lg border border-emerald-300 dark:border-emerald-800 bg-white dark:bg-slate-900 text-xs font-bold" />
                            </div>
                            <div>
                                <label class="block text-[11px] font-bold text-slate-700 dark:text-slate-300 mb-1">Jam Kirim Aktif (WIB)</label>
                                <div class="flex items-center gap-1">
                                    <input v-model.number="broadcastForm.active_start_hour" type="number" min="0" max="22" class="w-full px-2 py-1.5 rounded-lg border border-emerald-300 dark:border-emerald-800 bg-white dark:bg-slate-900 text-xs font-bold" />
                                    <span>–</span>
                                    <input v-model.number="broadcastForm.active_end_hour" type="number" min="1" max="23" class="w-full px-2 py-1.5 rounded-lg border border-emerald-300 dark:border-emerald-800 bg-white dark:bg-slate-900 text-xs font-bold" />
                                </div>
                            </div>
                        </div>

                        <p v-if="safeEstimateSummary" class="text-[11px] font-semibold text-emerald-800 dark:text-emerald-200">
                            {{ safeEstimateSummary }}
                        </p>
                    </div>

                    <div>
                        <label class="block font-bold text-slate-700 dark:text-slate-200 mb-1.5">Lampirkan Gambar Poster (Tampil di WA &amp; Banner Push Web, maks. 2 MB)</label>
                        <input
                            type="file"
                            accept="image/*"
                            @change="broadcastForm.image = $event.target.files?.[0] || null"
                            class="w-full p-2.5 rounded-xl border border-slate-300 dark:border-slate-700 bg-slate-50 dark:bg-slate-800 text-slate-700 dark:text-slate-200 text-xs file:mr-3 file:py-1.5 file:px-3 file:rounded-lg file:border-0 file:bg-emerald-600 file:text-white file:font-bold cursor-pointer"
                        />
                    </div>
                </form>

                <div class="px-6 py-3.5 border-t border-slate-200 dark:border-slate-800 bg-slate-50 dark:bg-slate-800/60 flex justify-end gap-2 shrink-0">
                    <button type="button" @click="broadcastModalOpen = false" class="px-4 py-2 rounded-xl border border-slate-300 dark:border-slate-700 font-bold cursor-pointer text-xs">Batal</button>
                    <button
                        form="broadcast-category-form"
                        type="submit"
                        :disabled="broadcastForm.processing || !canSubmitBroadcast"
                        class="inline-flex items-center gap-1.5 px-5 py-2 rounded-xl bg-emerald-600 hover:bg-emerald-700 text-white text-xs font-extrabold cursor-pointer disabled:opacity-50"
                    >
                        <Send class="w-3.5 h-3.5" />
                        {{ broadcastForm.processing ? 'Memproses...' : (broadcastForm.schedule_mode === 'once' ? 'Simpan Jadwal Broadcast' : 'Kirim Broadcast Sekarang') }}
                    </button>
                </div>
            </div>
        </div>
    </AdminLayout>
</template>
