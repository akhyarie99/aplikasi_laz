<script setup>
import { ref, computed } from 'vue';
import { Head, useForm, router } from '@inertiajs/vue3';
import AdminLayout from '@/Layouts/AdminLayout.vue';
import {
    Store,
    Plus,
    Search,
    CheckCircle2,
    XCircle,
    BellRing,
    Pencil,
    Trash2,
    X,
    Sparkles,
    MessageCircle,
    Clock,
    ExternalLink,
} from 'lucide-vue-next';

const props = defineProps({
    partners: {
        type: Array,
        default: () => [],
    },
    stats: {
        type: Object,
        default: () => ({ total: 0, active: 0, pending: 0, clicks: 0 }),
    },
});

const statusFilter = ref('all');
const searchQuery = ref('');
const modalOpen = ref(false);
const editingPartner = ref(null);
const imagePreview = ref(null);

const categoryOptions = [
    { value: 'kuliner', label: 'Kuliner & Catering' },
    { value: 'fashion', label: 'Fashion Muslim' },
    { value: 'jasa', label: 'Jasa & Bengkel' },
    { value: 'kesehatan', label: 'Kesehatan & Herbal' },
    { value: 'pendidikan', label: 'Pendidikan & Buku' },
    { value: 'properti', label: 'Properti & Bangunan' },
    { value: 'lainnya', label: 'Usaha Halal Lainnya' },
];

const form = useForm({
    business_name: '',
    owner_name: '',
    phone_whatsapp: '',
    category: 'kuliner',
    city: 'Cilacap',
    address: '',
    promo_badge: '',
    description: '',
    partnership_scheme: '',
    website_url: '',
    status: 'active',
    is_featured: false,
    image: null,
});

const filteredPartners = computed(() => {
    const q = searchQuery.value.trim().toLowerCase();
    return (props.partners || []).filter((p) => {
        if (statusFilter.value !== 'all' && p.status !== statusFilter.value) {
            return false;
        }
        if (!q) return true;
        return [p.business_name, p.owner_name, p.promo_badge, p.city, p.phone_whatsapp]
            .filter(Boolean)
            .some((v) => v.toLowerCase().includes(q));
    });
});

function openCreateModal() {
    editingPartner.value = null;
    form.reset();
    form.clearErrors();
    form.category = 'kuliner';
    form.city = 'Cilacap';
    form.status = 'active';
    form.is_featured = false;
    imagePreview.value = null;
    modalOpen.value = true;
}

function openEditModal(partner) {
    editingPartner.value = partner;
    form.clearErrors();
    form.business_name = partner.business_name || '';
    form.owner_name = partner.owner_name || '';
    form.phone_whatsapp = partner.phone_whatsapp || '';
    form.category = partner.category || 'kuliner';
    form.city = partner.city || '';
    form.address = partner.address || '';
    form.promo_badge = partner.promo_badge || '';
    form.description = partner.description || '';
    form.partnership_scheme = partner.partnership_scheme || '';
    form.website_url = partner.website_url || '';
    form.status = partner.status || 'active';
    form.is_featured = Boolean(partner.is_featured);
    form.image = null;
    imagePreview.value = partner.image_url || null;
    modalOpen.value = true;
}

function handleImageChange(event) {
    const file = event.target.files?.[0] || null;
    form.image = file;
    if (file) {
        imagePreview.value = URL.createObjectURL(file);
    }
}

function submitModal() {
    if (editingPartner.value) {
        form.post(route('admin.partners.update', editingPartner.value.id), {
            preserveScroll: true,
            forceFormData: true,
            onSuccess: () => {
                modalOpen.value = false;
            },
        });
    } else {
        form.post(route('admin.partners.store'), {
            preserveScroll: true,
            forceFormData: true,
            onSuccess: () => {
                modalOpen.value = false;
            },
        });
    }
}

function approvePartner(partner) {
    router.post(route('admin.partners.approve', partner.id), {}, { preserveScroll: true });
}

function rejectPartner(partner) {
    router.post(route('admin.partners.reject', partner.id), {}, { preserveScroll: true });
}

function pushPartnerPromo(partner) {
    if (!confirm(`Kirim Web Push promo usaha "${partner.business_name}" ke seluruh subscriber aktif?`)) return;
    router.post(route('admin.partners.broadcast-push', partner.id), {}, { preserveScroll: true });
}

function deletePartner(partner) {
    if (!confirm(`Hapus permanen data mitra "${partner.business_name}"?`)) return;
    router.delete(route('admin.partners.destroy', partner.id), { preserveScroll: true });
}

function statusBadge(status) {
    if (status === 'active') {
        return { label: 'Aktif & Tayang', cls: 'bg-emerald-100 text-emerald-700 dark:bg-emerald-950/60 dark:text-emerald-300' };
    }
    if (status === 'pending') {
        return { label: 'Menunggu Kurasi', cls: 'bg-amber-100 text-amber-800 dark:bg-amber-950/60 dark:text-amber-300' };
    }
    return { label: 'Ditolak', cls: 'bg-rose-100 text-rose-700 dark:bg-rose-950/60 dark:text-rose-300' };
}
</script>

<template>
    <Head title="Admin • Kemitraan Usaha" />

    <AdminLayout>
        <div class="space-y-6">
            <!-- Header -->
            <div class="flex flex-col sm:flex-row sm:items-center justify-between gap-4">
                <div>
                    <h1 class="text-xl sm:text-2xl font-extrabold text-slate-900 dark:text-white flex items-center gap-2">
                        <Store class="w-6 h-6 text-blue-600 dark:text-sky-400" />
                        Kurasi Program Kemitraan Usaha
                    </h1>
                    <p class="text-xs sm:text-sm text-slate-500 dark:text-slate-400">
                        Review pengajuan UMKM donatur, kelola promo khusus sahabat dermawan, dan kirim notifikasi push promo.
                    </p>
                </div>

                <button
                    type="button"
                    @click="openCreateModal"
                    class="inline-flex items-center justify-center gap-2 px-4 py-2.5 rounded-xl bg-blue-600 hover:bg-blue-700 text-white text-xs sm:text-sm font-extrabold shadow-xs transition cursor-pointer shrink-0"
                >
                    <Plus class="w-4 h-4" />
                    Tambah Mitra Usaha
                </button>
            </div>

            <!-- KPI Cards -->
            <div class="grid grid-cols-2 lg:grid-cols-4 gap-4">
                <div class="bg-white dark:bg-slate-900 rounded-2xl border border-slate-200 dark:border-slate-800 p-4 shadow-xs">
                    <span class="text-xs font-bold text-slate-500 dark:text-slate-400">Total Mitra</span>
                    <p class="mt-1 text-2xl font-extrabold text-slate-900 dark:text-white">{{ stats.total }}</p>
                </div>
                <div class="bg-white dark:bg-slate-900 rounded-2xl border border-slate-200 dark:border-slate-800 p-4 shadow-xs">
                    <span class="text-xs font-bold text-slate-500 dark:text-slate-400">Mitra Aktif Tayang</span>
                    <p class="mt-1 text-2xl font-extrabold text-emerald-600 dark:text-emerald-400">{{ stats.active }}</p>
                </div>
                <div class="bg-white dark:bg-slate-900 rounded-2xl border border-slate-200 dark:border-slate-800 p-4 shadow-xs">
                    <span class="text-xs font-bold text-slate-500 dark:text-slate-400">Menunggu Kurasi</span>
                    <p class="mt-1 text-2xl font-extrabold text-amber-500">{{ stats.pending }}</p>
                </div>
                <div class="bg-white dark:bg-slate-900 rounded-2xl border border-slate-200 dark:border-slate-800 p-4 shadow-xs">
                    <span class="text-xs font-bold text-slate-500 dark:text-slate-400">Total Klik WhatsApp</span>
                    <p class="mt-1 text-2xl font-extrabold text-blue-600 dark:text-sky-400">{{ stats.clicks }}</p>
                </div>
            </div>

            <!-- Filter Bar -->
            <div class="bg-white dark:bg-slate-900 rounded-2xl border border-slate-200 dark:border-slate-800 p-4 flex flex-col sm:flex-row sm:items-center justify-between gap-3">
                <div class="flex flex-wrap items-center gap-1.5">
                    <button
                        v-for="tab in [
                            { id: 'all', label: `Semua (${stats.total})` },
                            { id: 'pending', label: `Menunggu (${stats.pending})` },
                            { id: 'active', label: `Aktif (${stats.active})` },
                            { id: 'rejected', label: 'Ditolak' },
                        ]"
                        :key="tab.id"
                        type="button"
                        @click="statusFilter = tab.id"
                        :class="[
                            'px-3.5 py-2 rounded-xl text-xs font-bold border transition whitespace-nowrap cursor-pointer',
                            statusFilter === tab.id
                                ? 'bg-blue-600 text-white border-blue-600'
                                : 'bg-slate-50 dark:bg-slate-800 text-slate-600 dark:text-slate-300 border-slate-200 dark:border-slate-700',
                        ]"
                    >
                        {{ tab.label }}
                    </button>
                </div>

                <div class="relative w-full sm:w-64">
                    <Search class="w-4 h-4 text-slate-400 absolute left-3 top-1/2 -translate-y-1/2 pointer-events-none" />
                    <input
                        v-model="searchQuery"
                        type="text"
                        placeholder="Cari usaha / pemilik..."
                        class="w-full rounded-xl border border-slate-300 dark:border-slate-700 bg-slate-50 dark:bg-slate-800 pl-9 pr-3 py-2 text-xs text-slate-900 dark:text-white focus:border-blue-500 outline-none"
                    />
                </div>
            </div>

            <!-- List -->
            <div v-if="filteredPartners.length === 0" class="bg-white dark:bg-slate-900 rounded-2xl border border-dashed border-slate-300 dark:border-slate-700 p-10 text-center space-y-2">
                <Clock class="w-10 h-10 text-slate-400 mx-auto" />
                <p class="font-bold text-sm text-slate-700 dark:text-slate-300">Tidak ada data mitra pada filter ini.</p>
            </div>

            <div v-else class="grid grid-cols-1 gap-4">
                <div
                    v-for="p in filteredPartners"
                    :key="p.id"
                    class="bg-white dark:bg-slate-900 rounded-2xl border border-slate-200 dark:border-slate-800 p-4 sm:p-5 flex flex-col lg:flex-row lg:items-center justify-between gap-4 shadow-xs"
                >
                    <div class="flex items-start gap-4">
                        <div class="w-20 h-20 rounded-2xl bg-slate-100 dark:bg-slate-800 overflow-hidden shrink-0 border border-slate-200 dark:border-slate-700 flex items-center justify-center">
                            <img v-if="p.image_url" :src="p.image_url" :alt="p.business_name" class="w-full h-full object-cover" />
                            <Store v-else class="w-8 h-8 text-blue-500" />
                        </div>

                        <div class="space-y-1">
                            <div class="flex flex-wrap items-center gap-2">
                                <h3 class="font-extrabold text-base text-slate-900 dark:text-white">{{ p.business_name }}</h3>
                                <span :class="['px-2.5 py-0.5 rounded-full text-[11px] font-bold', statusBadge(p.status).cls]">
                                    {{ statusBadge(p.status).label }}
                                </span>
                                <span v-if="p.is_featured" class="inline-flex items-center gap-1 px-2 py-0.5 rounded-full bg-amber-100 text-amber-800 dark:bg-amber-950/60 dark:text-amber-300 text-[11px] font-bold">
                                    <Sparkles class="w-3 h-3" /> Unggulan
                                </span>
                                <span v-if="p.promo_badge" class="px-2 py-0.5 rounded-full bg-emerald-50 text-emerald-700 dark:bg-emerald-950/50 dark:text-emerald-300 text-[11px] font-bold">
                                    {{ p.promo_badge }}
                                </span>
                            </div>

                            <p class="text-xs text-slate-500 dark:text-slate-400">
                                Pemilik: <strong class="text-slate-700 dark:text-slate-200">{{ p.owner_name }}</strong>
                                • WA: {{ p.phone_whatsapp }}
                                <span v-if="p.city"> • {{ p.city }}</span>
                                • <span class="inline-flex items-center gap-1 text-blue-600 dark:text-sky-400 font-bold"><MessageCircle class="w-3 h-3" /> {{ p.wa_clicks_count }}x klik WA</span>
                            </p>

                            <p class="text-xs text-slate-600 dark:text-slate-300 whitespace-pre-line">{{ p.description }}</p>
                        </div>
                    </div>

                    <!-- Actions -->
                    <div class="flex flex-wrap items-center gap-2 shrink-0">
                        <a
                            v-if="p.status === 'active'"
                            :href="route('public.partners.show', p.slug)"
                            target="_blank"
                            rel="noopener noreferrer"
                            class="inline-flex items-center gap-1 px-3 py-2 rounded-xl bg-blue-50 dark:bg-slate-800 hover:bg-blue-100 dark:hover:bg-slate-700 text-blue-700 dark:text-sky-300 text-xs font-bold transition"
                        >
                            <ExternalLink class="w-3.5 h-3.5" />
                            Lihat
                        </a>
                        <button
                            v-if="p.status !== 'active'"
                            type="button"
                            @click="approvePartner(p)"
                            class="inline-flex items-center gap-1 px-3 py-2 rounded-xl bg-emerald-600 hover:bg-emerald-700 text-white text-xs font-bold transition cursor-pointer"
                        >
                            <CheckCircle2 class="w-3.5 h-3.5" />
                            Setujui
                        </button>
                        <button
                            v-if="p.status !== 'rejected'"
                            type="button"
                            @click="rejectPartner(p)"
                            class="inline-flex items-center gap-1 px-3 py-2 rounded-xl bg-rose-50 dark:bg-rose-950/40 text-rose-700 dark:text-rose-300 border border-rose-200 dark:border-rose-900 text-xs font-bold hover:bg-rose-100 transition cursor-pointer"
                        >
                            <XCircle class="w-3.5 h-3.5" />
                            Tolak
                        </button>
                        <button
                            v-if="p.status === 'active'"
                            type="button"
                            @click="pushPartnerPromo(p)"
                            class="inline-flex items-center gap-1 px-3 py-2 rounded-xl bg-amber-500 hover:bg-amber-600 text-white text-xs font-bold transition cursor-pointer"
                        >
                            <BellRing class="w-3.5 h-3.5" />
                            Push Promo
                        </button>
                        <button
                            type="button"
                            @click="openEditModal(p)"
                            class="inline-flex items-center gap-1 px-3 py-2 rounded-xl bg-slate-100 dark:bg-slate-800 hover:bg-slate-200 dark:hover:bg-slate-700 text-slate-700 dark:text-slate-200 text-xs font-bold transition cursor-pointer"
                        >
                            <Pencil class="w-3.5 h-3.5" />
                            Edit
                        </button>
                        <button
                            type="button"
                            @click="deletePartner(p)"
                            class="inline-flex items-center gap-1 p-2 rounded-xl bg-slate-100 dark:bg-slate-800 hover:bg-rose-100 text-slate-500 hover:text-rose-600 transition cursor-pointer"
                            title="Hapus Mitra"
                        >
                            <Trash2 class="w-4 h-4" />
                        </button>
                    </div>
                </div>
            </div>
        </div>

        <!-- Sticky Modal Create / Edit -->
        <div
            v-if="modalOpen"
            class="fixed inset-0 z-50 bg-slate-950/60 backdrop-blur-xs flex items-center justify-center p-4"
        >
            <div class="bg-white dark:bg-slate-900 w-full max-w-2xl max-h-[90vh] rounded-3xl border border-slate-200 dark:border-slate-800 shadow-2xl flex flex-col overflow-hidden">
                <div class="px-6 py-4 border-b border-slate-200 dark:border-slate-800 flex items-center justify-between shrink-0 bg-white dark:bg-slate-900">
                    <h3 class="font-extrabold text-lg text-slate-900 dark:text-white">
                        {{ editingPartner ? 'Edit Mitra Usaha' : 'Tambah Mitra Usaha Baru' }}
                    </h3>
                    <button
                        type="button"
                        @click="modalOpen = false"
                        class="p-2 rounded-xl text-slate-400 hover:text-slate-700 dark:hover:text-white hover:bg-slate-100 dark:hover:bg-slate-800 cursor-pointer"
                    >
                        <X class="w-5 h-5" />
                    </button>
                </div>

                <form @submit.prevent="submitModal" class="flex-1 overflow-y-auto p-6 space-y-4">
                    <div class="grid grid-cols-1 sm:grid-cols-2 gap-4">
                        <div>
                            <label class="block text-xs font-bold text-slate-700 dark:text-slate-300 mb-1.5">Nama Usaha *</label>
                            <input
                                v-model="form.business_name"
                                type="text"
                                required
                                class="w-full rounded-xl border border-slate-300 dark:border-slate-700 bg-slate-50 dark:bg-slate-800 px-3.5 py-2.5 text-sm text-slate-900 dark:text-white focus:border-blue-500 outline-none"
                            />
                        </div>
                        <div>
                            <label class="block text-xs font-bold text-slate-700 dark:text-slate-300 mb-1.5">Pemilik / PIC *</label>
                            <input
                                v-model="form.owner_name"
                                type="text"
                                required
                                class="w-full rounded-xl border border-slate-300 dark:border-slate-700 bg-slate-50 dark:bg-slate-800 px-3.5 py-2.5 text-sm text-slate-900 dark:text-white focus:border-blue-500 outline-none"
                            />
                        </div>
                    </div>

                    <div class="grid grid-cols-1 sm:grid-cols-3 gap-4">
                        <div>
                            <label class="block text-xs font-bold text-slate-700 dark:text-slate-300 mb-1.5">No. WhatsApp *</label>
                            <input
                                v-model="form.phone_whatsapp"
                                type="text"
                                required
                                class="w-full rounded-xl border border-slate-300 dark:border-slate-700 bg-slate-50 dark:bg-slate-800 px-3.5 py-2.5 text-sm text-slate-900 dark:text-white focus:border-blue-500 outline-none"
                            />
                        </div>
                        <div>
                            <label class="block text-xs font-bold text-slate-700 dark:text-slate-300 mb-1.5">Kategori *</label>
                            <select
                                v-model="form.category"
                                class="w-full rounded-xl border border-slate-300 dark:border-slate-700 bg-slate-50 dark:bg-slate-800 px-3.5 py-2.5 text-sm text-slate-900 dark:text-white focus:border-blue-500 outline-none"
                            >
                                <option v-for="cat in categoryOptions" :key="cat.value" :value="cat.value">{{ cat.label }}</option>
                            </select>
                        </div>
                        <div>
                            <label class="block text-xs font-bold text-slate-700 dark:text-slate-300 mb-1.5">Status *</label>
                            <select
                                v-model="form.status"
                                class="w-full rounded-xl border border-slate-300 dark:border-slate-700 bg-slate-50 dark:bg-slate-800 px-3.5 py-2.5 text-sm text-slate-900 dark:text-white focus:border-blue-500 outline-none"
                            >
                                <option value="active">Disetujui &amp; Tayang</option>
                                <option value="pending">Menunggu Kurasi</option>
                                <option value="rejected">Ditolak</option>
                            </select>
                        </div>
                    </div>

                    <div class="grid grid-cols-1 sm:grid-cols-2 gap-4">
                        <div>
                            <label class="block text-xs font-bold text-slate-700 dark:text-slate-300 mb-1.5">Kota / Wilayah</label>
                            <input
                                v-model="form.city"
                                type="text"
                                class="w-full rounded-xl border border-slate-300 dark:border-slate-700 bg-slate-50 dark:bg-slate-800 px-3.5 py-2.5 text-sm text-slate-900 dark:text-white focus:border-blue-500 outline-none"
                            />
                        </div>
                        <div>
                            <label class="block text-xs font-bold text-slate-700 dark:text-slate-300 mb-1.5">Badge Promo Donatur</label>
                            <input
                                v-model="form.promo_badge"
                                type="text"
                                placeholder="Diskon 15% untuk Donatur"
                                class="w-full rounded-xl border border-slate-300 dark:border-slate-700 bg-slate-50 dark:bg-slate-800 px-3.5 py-2.5 text-sm text-slate-900 dark:text-white focus:border-blue-500 outline-none"
                            />
                        </div>
                    </div>

                    <div>
                        <label class="block text-xs font-bold text-slate-700 dark:text-slate-300 mb-1.5">Deskripsi Produk / Usaha *</label>
                        <textarea
                            v-model="form.description"
                            rows="3"
                            required
                            class="w-full rounded-xl border border-slate-300 dark:border-slate-700 bg-slate-50 dark:bg-slate-800 px-3.5 py-2.5 text-sm text-slate-900 dark:text-white focus:border-blue-500 outline-none"
                        ></textarea>
                    </div>

                    <div class="grid grid-cols-1 sm:grid-cols-2 gap-4">
                        <div>
                            <label class="block text-xs font-bold text-slate-700 dark:text-slate-300 mb-1.5">Skema Manfaat Kemitraan</label>
                            <input
                                v-model="form.partnership_scheme"
                                type="text"
                                placeholder="Contoh: Infak 5% per transaksi / Diskon donatur"
                                class="w-full rounded-xl border border-slate-300 dark:border-slate-700 bg-slate-50 dark:bg-slate-800 px-3.5 py-2.5 text-sm text-slate-900 dark:text-white focus:border-blue-500 outline-none"
                            />
                        </div>
                        <div>
                            <label class="block text-xs font-bold text-slate-700 dark:text-slate-300 mb-1.5">Website / Sosial Media</label>
                            <input
                                v-model="form.website_url"
                                type="url"
                                placeholder="https://instagram.com/usahakita (opsional)"
                                class="w-full rounded-xl border border-slate-300 dark:border-slate-700 bg-slate-50 dark:bg-slate-800 px-3.5 py-2.5 text-sm text-slate-900 dark:text-white focus:border-blue-500 outline-none"
                            />
                        </div>
                    </div>

                    <div>
                        <label class="block text-xs font-bold text-slate-700 dark:text-slate-300 mb-1.5">Alamat Lengkap</label>
                        <input
                            v-model="form.address"
                            type="text"
                            class="w-full rounded-xl border border-slate-300 dark:border-slate-700 bg-slate-50 dark:bg-slate-800 px-3.5 py-2.5 text-sm text-slate-900 dark:text-white focus:border-blue-500 outline-none"
                        />
                    </div>

                    <div class="grid grid-cols-1 sm:grid-cols-2 gap-4 items-center">
                        <div>
                            <label class="block text-xs font-bold text-slate-700 dark:text-slate-300 mb-1.5">Foto / Banner Usaha</label>
                            <div class="flex items-center gap-3">
                                <img v-if="imagePreview" :src="imagePreview" alt="Preview" class="w-12 h-12 rounded-xl object-cover border border-slate-200" />
                                <input
                                    type="file"
                                    accept="image/*"
                                    @change="handleImageChange"
                                    class="text-xs text-slate-600 dark:text-slate-300 file:mr-2 file:py-1.5 file:px-3 file:rounded-lg file:border-0 file:bg-blue-600 file:text-white file:font-bold cursor-pointer"
                                />
                            </div>
                        </div>
                        <label class="flex items-center gap-2.5 px-3.5 py-3 rounded-xl border border-slate-300 dark:border-slate-700 bg-slate-50 dark:bg-slate-800 cursor-pointer">
                            <input v-model="form.is_featured" type="checkbox" class="w-4 h-4 rounded text-blue-600" />
                            <span class="text-xs font-bold text-slate-700 dark:text-slate-200">Tampilkan sebagai Mitra Pilihan (Featured)</span>
                        </label>
                    </div>
                </form>

                <div class="px-6 py-4 border-t border-slate-200 dark:border-slate-800 bg-slate-50 dark:bg-slate-900 flex items-center justify-end gap-2.5 shrink-0">
                    <button
                        type="button"
                        @click="modalOpen = false"
                        class="px-4 py-2.5 rounded-xl border border-slate-300 dark:border-slate-700 text-xs font-bold text-slate-700 dark:text-slate-300 cursor-pointer"
                    >
                        Batal
                    </button>
                    <button
                        type="button"
                        @click="submitModal"
                        :disabled="form.processing"
                        class="px-5 py-2.5 rounded-xl bg-blue-600 hover:bg-blue-700 text-white text-xs font-extrabold cursor-pointer disabled:opacity-50"
                    >
                        {{ form.processing ? 'Menyimpan...' : 'Simpan Data Mitra' }}
                    </button>
                </div>
            </div>
        </div>
    </AdminLayout>
</template>
