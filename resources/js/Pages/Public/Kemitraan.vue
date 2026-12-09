<script setup>
import { ref, computed } from 'vue';
import { Head, Link, useForm, usePage } from '@inertiajs/vue3';
import axios from 'axios';
import PublicLayout from '@/Layouts/PublicLayout.vue';
import {
    Store,
    Search,
    Sparkles,
    MapPin,
    Globe,
    MessageCircle,
    Plus,
    X,
    CheckCircle2,
    Tag,
    User,
    ShieldCheck,
    ArrowRight,
} from 'lucide-vue-next';

const props = defineProps({
    partners: {
        type: Array,
        default: () => [],
    },
    categories: {
        type: Array,
        default: () => [],
    },
    filters: {
        type: Object,
        default: () => ({ category: 'semua', search: '' }),
    },
});

const page = usePage();
const donorAuth = computed(() => page.props.auth?.donor || null);

const selectedCategory = ref(props.filters?.category || 'semua');
const searchQuery = ref(props.filters?.search || '');
const registerOpen = ref(false);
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

const categoryLabelMap = Object.fromEntries(categoryOptions.map((c) => [c.value, c.label]));

const availableFilterCategories = computed(() => {
    const activeSet = new Set((props.categories || []).filter(Boolean));
    if (activeSet.size === 0) return categoryOptions;
    return Array.from(activeSet).map((val) => ({
        value: val,
        label: categoryLabelMap[val] || val,
    }));
});

function categoryLabel(val) {
    return categoryLabelMap[val] || val || 'Usaha Mitra';
}

const filteredPartners = computed(() => {
    const q = searchQuery.value.trim().toLowerCase();
    return (props.partners || []).filter((partner) => {
        if (selectedCategory.value !== 'semua' && partner.category !== selectedCategory.value) {
            return false;
        }
        if (!q) return true;
        return [
            partner.business_name,
            partner.description,
            partner.promo_badge,
            partner.city,
            partner.address,
            partner.partnership_scheme,
        ]
            .filter(Boolean)
            .some((field) => field.toLowerCase().includes(q));
    });
});

const form = useForm({
    business_name: '',
    owner_name: donorAuth.value?.name || '',
    phone_whatsapp: donorAuth.value?.phone_whatsapp || '',
    category: 'kuliner',
    city: donorAuth.value?.city || 'Cilacap',
    address: '',
    promo_badge: '',
    description: '',
    partnership_scheme: '',
    website_url: '',
    image: null,
});

function openRegisterModal() {
    form.clearErrors();
    if (!form.owner_name && donorAuth.value?.name) {
        form.owner_name = donorAuth.value.name;
    }
    if (!form.phone_whatsapp && donorAuth.value?.phone_whatsapp) {
        form.phone_whatsapp = donorAuth.value.phone_whatsapp;
    }
    if (!form.city && donorAuth.value?.city) {
        form.city = donorAuth.value.city;
    }
    registerOpen.value = true;
}

function handleImageChange(event) {
    const file = event.target.files?.[0] || null;
    form.image = file;
    imagePreview.value = file ? URL.createObjectURL(file) : null;
}

function submitApplication() {
    form.post(route('public.partners.apply'), {
        preserveScroll: true,
        forceFormData: true,
        onSuccess: () => {
            form.reset(
                'business_name',
                'address',
                'promo_badge',
                'description',
                'partnership_scheme',
                'website_url',
                'image'
            );
            imagePreview.value = null;
            registerOpen.value = false;
        },
    });
}

async function openPartnerWhatsapp(partner) {
    try {
        await axios.post(route('api.partners.click-wa', partner.id));
        partner.wa_clicks_count = Number(partner.wa_clicks_count || 0) + 1;
    } catch {
        // Tetap buka WhatsApp meskipun tracking gagal
    }
    if (partner.whatsapp_url && typeof window !== 'undefined') {
        window.open(partner.whatsapp_url, '_blank', 'noopener,noreferrer');
    }
}
</script>

<template>
    <Head title="Program Kemitraan Usaha &amp; Promo Donatur" />

    <PublicLayout>
        <div class="max-w-7xl mx-auto px-4 sm:px-6 py-8 space-y-8">
            <!-- Hero Banner -->
            <section class="relative overflow-hidden rounded-3xl bg-linear-to-br from-blue-900 via-blue-700 to-sky-600 p-6 sm:p-8 text-white shadow-lg">
                <div class="absolute -right-12 -top-12 w-56 h-56 rounded-full bg-white/10 blur-2xl pointer-events-none"></div>
                <div class="relative flex flex-col lg:flex-row lg:items-center justify-between gap-6">
                    <div class="space-y-3 max-w-2xl">
                        <span class="inline-flex items-center gap-1.5 px-3 py-1 rounded-full bg-white/15 border border-white/25 text-xs font-bold text-amber-300">
                            <Sparkles class="w-3.5 h-3.5" />
                            Ekonomi Umat &amp; UMKM Terkurasi
                        </span>
                        <h1 class="text-2xl sm:text-3xl font-extrabold tracking-tight leading-tight">
                            Kemitraan Usaha &amp; Promo Sahabat Dermawan
                        </h1>
                        <p class="text-sm text-sky-100 leading-relaxed">
                            Promosikan produk atau jasa usaha Anda secara gratis kepada ribuan donatur &amp; jamaah LAZ Al Azhar, sekaligus berbagi keberkahan melalui promo khusus atau infak kemitraan.
                        </p>
                    </div>
                    <div class="flex flex-col sm:flex-row items-stretch sm:items-center gap-3 shrink-0">
                        <button
                            type="button"
                            @click="openRegisterModal"
                            class="inline-flex items-center justify-center gap-2 px-5 py-3 rounded-2xl bg-amber-400 hover:bg-amber-300 text-slate-900 font-extrabold text-sm shadow-md transition cursor-pointer"
                        >
                            <Plus class="w-4 h-4" />
                            Daftarkan Usaha Anda
                        </button>
                    </div>
                </div>
            </section>

            <!-- Filter & Search -->
            <section class="bg-white dark:bg-slate-900 rounded-3xl border border-slate-200/90 dark:border-slate-800 p-4 sm:p-5 shadow-xs space-y-4">
                <div class="flex flex-col md:flex-row md:items-center justify-between gap-3">
                    <div class="flex flex-wrap items-center gap-2">
                        <button
                            type="button"
                            @click="selectedCategory = 'semua'"
                            :class="[
                                'px-4 py-2 rounded-full text-xs font-bold transition whitespace-nowrap cursor-pointer',
                                selectedCategory === 'semua'
                                    ? 'bg-blue-600 text-white shadow-xs'
                                    : 'bg-slate-100 dark:bg-slate-800 text-slate-700 dark:text-slate-300 hover:bg-blue-50 dark:hover:bg-slate-700',
                            ]"
                        >
                            Semua Usaha
                        </button>
                        <button
                            v-for="cat in availableFilterCategories"
                            :key="cat.value"
                            type="button"
                            @click="selectedCategory = cat.value"
                            :class="[
                                'px-4 py-2 rounded-full text-xs font-bold transition whitespace-nowrap cursor-pointer',
                                selectedCategory === cat.value
                                    ? 'bg-blue-600 text-white shadow-xs'
                                    : 'bg-slate-100 dark:bg-slate-800 text-slate-700 dark:text-slate-300 hover:bg-blue-50 dark:hover:bg-slate-700',
                            ]"
                        >
                            {{ cat.label }}
                        </button>
                    </div>

                    <div class="relative w-full md:w-72 shrink-0">
                        <Search class="w-4 h-4 text-slate-400 absolute left-3.5 top-1/2 -translate-y-1/2 pointer-events-none" />
                        <input
                            v-model="searchQuery"
                            type="text"
                            placeholder="Cari nama usaha, promo, kota..."
                            class="w-full rounded-xl border border-slate-300 dark:border-slate-700 bg-slate-50 dark:bg-slate-800 pl-10 pr-3.5 py-2 text-xs sm:text-sm font-medium text-slate-900 dark:text-white focus:border-blue-500 focus:ring-2 focus:ring-blue-500/20 outline-none"
                        />
                    </div>
                </div>
            </section>

            <!-- Empty State -->
            <div
                v-if="filteredPartners.length === 0"
                class="bg-white dark:bg-slate-900 rounded-3xl border border-dashed border-slate-300 dark:border-slate-700 p-10 text-center space-y-3"
            >
                <Store class="w-12 h-12 text-blue-500 mx-auto opacity-80" />
                <h2 class="text-base sm:text-lg font-extrabold text-slate-900 dark:text-white">
                    Belum ada mitra usaha pada filter ini
                </h2>
                <p class="text-xs sm:text-sm text-slate-500 dark:text-slate-400 max-w-md mx-auto">
                    Jadilah pelaku usaha pertama yang terkurasi dan tampil di halaman promosi LAZ Al Azhar untuk menjangkau ribuan sahabat dermawan.
                </p>
                <button
                    type="button"
                    @click="openRegisterModal"
                    class="inline-flex items-center gap-2 px-5 py-2.5 rounded-xl bg-blue-600 hover:bg-blue-700 text-white text-xs font-extrabold transition cursor-pointer"
                >
                    <Plus class="w-4 h-4" />
                    Ajukan Kemitraan Usaha
                </button>
            </div>

            <!-- Partner Grid -->
            <div v-else class="grid grid-cols-1 md:grid-cols-2 lg:grid-cols-3 gap-5">
                <article
                    v-for="partner in filteredPartners"
                    :key="partner.id"
                    class="bg-white dark:bg-slate-900 rounded-3xl border border-slate-200/90 dark:border-slate-800 overflow-hidden shadow-xs hover:shadow-md hover:border-blue-300 dark:hover:border-blue-700 transition flex flex-col"
                >
                    <!-- Cover -->
                    <Link
                        :href="route('public.partners.show', partner.slug)"
                        class="relative block h-48 bg-linear-to-br from-blue-600 to-sky-500 overflow-hidden group"
                    >
                        <img
                            v-if="partner.image_url"
                            :src="partner.image_url"
                            :alt="partner.business_name"
                            class="w-full h-full object-cover group-hover:scale-105 transition duration-300"
                        />
                        <div v-else class="w-full h-full flex flex-col items-center justify-center text-white/85 gap-2">
                            <Store class="w-12 h-12" />
                            <span class="text-xs font-bold uppercase tracking-wider">{{ categoryLabel(partner.category) }}</span>
                        </div>

                        <div class="absolute top-3 left-3 right-3 flex items-start justify-between gap-2">
                            <span class="inline-flex items-center gap-1 px-2.5 py-1 rounded-full bg-slate-900/75 backdrop-blur text-white text-[11px] font-bold">
                                {{ categoryLabel(partner.category) }}
                            </span>
                            <span
                                v-if="partner.is_featured"
                                class="inline-flex items-center gap-1 px-2.5 py-1 rounded-full bg-amber-400 text-slate-900 text-[11px] font-extrabold shadow-xs"
                            >
                                <Sparkles class="w-3 h-3" />
                                Mitra Pilihan
                            </span>
                        </div>

                        <div v-if="partner.promo_badge" class="absolute bottom-3 left-3">
                            <span class="inline-flex items-center gap-1 px-3 py-1 rounded-xl bg-emerald-600 text-white text-xs font-extrabold shadow-md">
                                <Tag class="w-3.5 h-3.5" />
                                {{ partner.promo_badge }}
                            </span>
                        </div>
                    </Link>

                    <!-- Content -->
                    <div class="p-5 flex-1 flex flex-col justify-between space-y-4">
                        <div class="space-y-2.5">
                            <div class="flex items-start justify-between gap-2">
                                <Link
                                    :href="route('public.partners.show', partner.slug)"
                                    class="font-extrabold text-base sm:text-lg text-slate-900 dark:text-white hover:text-blue-600 dark:hover:text-sky-400 leading-snug transition"
                                >
                                    {{ partner.business_name }}
                                </Link>
                            </div>

                            <div class="flex flex-wrap items-center gap-x-3 gap-y-1 text-xs text-slate-500 dark:text-slate-400 font-medium">
                                <span v-if="partner.city" class="inline-flex items-center gap-1">
                                    <MapPin class="w-3.5 h-3.5 text-blue-500" />
                                    {{ partner.city }}
                                </span>
                                <span v-if="partner.owner_name" class="inline-flex items-center gap-1">
                                    <User class="w-3.5 h-3.5 text-emerald-500" />
                                    {{ partner.owner_name }}
                                </span>
                            </div>

                            <div v-if="partner.description" class="space-y-1">
                                <p class="text-xs sm:text-sm text-slate-600 dark:text-slate-300 leading-relaxed line-clamp-3">
                                    {{ partner.description }}
                                </p>
                                <Link
                                    :href="route('public.partners.show', partner.slug)"
                                    class="inline-flex items-center gap-1 text-[11px] font-bold text-blue-600 dark:text-sky-400 hover:underline"
                                >
                                    Lihat detail lengkap
                                    <ArrowRight class="w-3 h-3" />
                                </Link>
                            </div>

                            <div
                                v-if="partner.partnership_scheme"
                                class="p-2.5 rounded-xl bg-blue-50/70 dark:bg-blue-950/40 border border-blue-100 dark:border-blue-900/50 text-[11px] text-blue-800 dark:text-sky-300 font-semibold"
                            >
                                <ShieldCheck class="w-3.5 h-3.5 inline mr-1 -mt-0.5" />
                                Manfaat Kemitraan: {{ partner.partnership_scheme }}
                            </div>

                            <p v-if="partner.address" class="text-[11px] text-slate-500 dark:text-slate-400">
                                Alamat: {{ partner.address }}
                            </p>
                        </div>

                        <!-- Actions -->
                        <div class="pt-3 border-t border-slate-100 dark:border-slate-800 flex items-center gap-2">
                            <Link
                                :href="route('public.partners.show', partner.slug)"
                                class="inline-flex items-center justify-center gap-1 px-3.5 py-2.5 rounded-xl bg-blue-50 dark:bg-slate-800 hover:bg-blue-100 dark:hover:bg-slate-700 text-blue-700 dark:text-sky-300 text-xs font-extrabold transition"
                            >
                                Detail
                            </Link>
                            <button
                                type="button"
                                @click="openPartnerWhatsapp(partner)"
                                class="flex-1 inline-flex items-center justify-center gap-2 px-4 py-2.5 rounded-xl bg-emerald-600 hover:bg-emerald-700 text-white text-xs font-extrabold transition cursor-pointer"
                            >
                                <MessageCircle class="w-4 h-4" />
                                Pesan / Tanya via WA
                            </button>
                            <a
                                v-if="partner.website_url"
                                :href="partner.website_url"
                                target="_blank"
                                rel="noopener noreferrer"
                                aria-label="Buka Website atau Katalog"
                                class="inline-flex items-center justify-center p-2.5 rounded-xl bg-slate-100 dark:bg-slate-800 hover:bg-blue-50 dark:hover:bg-slate-700 text-slate-700 dark:text-slate-200 border border-slate-200 dark:border-slate-700 transition"
                            >
                                <Globe class="w-4 h-4" />
                            </a>
                        </div>
                    </div>
                </article>
            </div>
        </div>

        <!-- Modal Pengajuan Kemitraan -->
        <div
            v-if="registerOpen"
            class="fixed inset-0 z-50 bg-slate-950/60 backdrop-blur-xs flex items-center justify-center p-4"
        >
            <div class="bg-white dark:bg-slate-900 w-full max-w-2xl max-h-[90vh] rounded-3xl border border-slate-200 dark:border-slate-800 shadow-2xl flex flex-col overflow-hidden">
                <!-- Sticky Header -->
                <div class="px-6 py-4 border-b border-slate-200 dark:border-slate-800 flex items-center justify-between gap-3 shrink-0 bg-white dark:bg-slate-900">
                    <div>
                        <span class="text-[11px] font-extrabold uppercase tracking-wider text-blue-600 dark:text-sky-400">
                            Program Kemitraan LAZ Al Azhar
                        </span>
                        <h3 class="font-extrabold text-lg text-slate-900 dark:text-white">
                            Daftarkan Usaha &amp; Promo Anda
                        </h3>
                    </div>
                    <button
                        type="button"
                        @click="registerOpen = false"
                        class="p-2 rounded-xl text-slate-400 hover:text-slate-700 dark:hover:text-white hover:bg-slate-100 dark:hover:bg-slate-800 transition cursor-pointer"
                    >
                        <X class="w-5 h-5" />
                    </button>
                </div>

                <!-- Scrollable Body -->
                <form @submit.prevent="submitApplication" class="flex-1 overflow-y-auto p-6 space-y-4">
                    <div class="grid grid-cols-1 sm:grid-cols-2 gap-4">
                        <div>
                            <label class="block text-xs font-bold text-slate-700 dark:text-slate-300 mb-1.5">
                                Nama Usaha / Brand *
                            </label>
                            <input
                                v-model="form.business_name"
                                type="text"
                                required
                                placeholder="Contoh: Warung Sehat Barokah"
                                class="w-full rounded-xl border border-slate-300 dark:border-slate-700 bg-slate-50 dark:bg-slate-800 px-3.5 py-2.5 text-sm text-slate-900 dark:text-white focus:border-blue-500 focus:ring-2 focus:ring-blue-500/20 outline-none"
                            />
                            <p v-if="form.errors.business_name" class="text-xs text-rose-500 mt-1">{{ form.errors.business_name }}</p>
                        </div>

                        <div>
                            <label class="block text-xs font-bold text-slate-700 dark:text-slate-300 mb-1.5">
                                Nama Pemilik / PIC *
                            </label>
                            <input
                                v-model="form.owner_name"
                                type="text"
                                required
                                placeholder="Nama lengkap pemilik usaha"
                                class="w-full rounded-xl border border-slate-300 dark:border-slate-700 bg-slate-50 dark:bg-slate-800 px-3.5 py-2.5 text-sm text-slate-900 dark:text-white focus:border-blue-500 focus:ring-2 focus:ring-blue-500/20 outline-none"
                            />
                            <p v-if="form.errors.owner_name" class="text-xs text-rose-500 mt-1">{{ form.errors.owner_name }}</p>
                        </div>
                    </div>

                    <div class="grid grid-cols-1 sm:grid-cols-3 gap-4">
                        <div>
                            <label class="block text-xs font-bold text-slate-700 dark:text-slate-300 mb-1.5">
                                No. WhatsApp Usaha *
                            </label>
                            <input
                                v-model="form.phone_whatsapp"
                                type="text"
                                required
                                placeholder="0812xxxxxxxx"
                                class="w-full rounded-xl border border-slate-300 dark:border-slate-700 bg-slate-50 dark:bg-slate-800 px-3.5 py-2.5 text-sm text-slate-900 dark:text-white focus:border-blue-500 focus:ring-2 focus:ring-blue-500/20 outline-none"
                            />
                            <p v-if="form.errors.phone_whatsapp" class="text-xs text-rose-500 mt-1">{{ form.errors.phone_whatsapp }}</p>
                        </div>

                        <div>
                            <label class="block text-xs font-bold text-slate-700 dark:text-slate-300 mb-1.5">
                                Kategori Usaha *
                            </label>
                            <select
                                v-model="form.category"
                                required
                                class="w-full rounded-xl border border-slate-300 dark:border-slate-700 bg-slate-50 dark:bg-slate-800 px-3.5 py-2.5 text-sm text-slate-900 dark:text-white focus:border-blue-500 focus:ring-2 focus:ring-blue-500/20 outline-none"
                            >
                                <option v-for="cat in categoryOptions" :key="cat.value" :value="cat.value">
                                    {{ cat.label }}
                                </option>
                            </select>
                        </div>

                        <div>
                            <label class="block text-xs font-bold text-slate-700 dark:text-slate-300 mb-1.5">
                                Kota / Kecamatan
                            </label>
                            <input
                                v-model="form.city"
                                type="text"
                                placeholder="Contoh: Cilacap"
                                class="w-full rounded-xl border border-slate-300 dark:border-slate-700 bg-slate-50 dark:bg-slate-800 px-3.5 py-2.5 text-sm text-slate-900 dark:text-white focus:border-blue-500 focus:ring-2 focus:ring-blue-500/20 outline-none"
                            />
                        </div>
                    </div>

                    <div class="grid grid-cols-1 sm:grid-cols-2 gap-4">
                        <div>
                            <label class="block text-xs font-bold text-slate-700 dark:text-slate-300 mb-1.5">
                                Promo Khusus Donatur *
                            </label>
                            <input
                                v-model="form.promo_badge"
                                type="text"
                                required
                                placeholder="Contoh: Diskon 15% untuk Donatur"
                                class="w-full rounded-xl border border-slate-300 dark:border-slate-700 bg-slate-50 dark:bg-slate-800 px-3.5 py-2.5 text-sm text-slate-900 dark:text-white focus:border-blue-500 focus:ring-2 focus:ring-blue-500/20 outline-none"
                            />
                            <p v-if="form.errors.promo_badge" class="text-xs text-rose-500 mt-1">{{ form.errors.promo_badge }}</p>
                        </div>

                        <div>
                            <label class="block text-xs font-bold text-slate-700 dark:text-slate-300 mb-1.5">
                                Link Website / Instagram (Opsional)
                            </label>
                            <input
                                v-model="form.website_url"
                                type="url"
                                placeholder="https://instagram.com/usahakita"
                                class="w-full rounded-xl border border-slate-300 dark:border-slate-700 bg-slate-50 dark:bg-slate-800 px-3.5 py-2.5 text-sm text-slate-900 dark:text-white focus:border-blue-500 focus:ring-2 focus:ring-blue-500/20 outline-none"
                            />
                            <p v-if="form.errors.website_url" class="text-xs text-rose-500 mt-1">{{ form.errors.website_url }}</p>
                        </div>
                    </div>

                    <div>
                        <label class="block text-xs font-bold text-slate-700 dark:text-slate-300 mb-1.5">
                            Deskripsi Produk / Layanan *
                        </label>
                        <textarea
                            v-model="form.description"
                            rows="3"
                            required
                            placeholder="Ceritakan produk unggulan, jam buka, serta keunggulan usaha halal Anda..."
                            class="w-full rounded-xl border border-slate-300 dark:border-slate-700 bg-slate-50 dark:bg-slate-800 px-3.5 py-2.5 text-sm text-slate-900 dark:text-white focus:border-blue-500 focus:ring-2 focus:ring-blue-500/20 outline-none"
                        ></textarea>
                        <p v-if="form.errors.description" class="text-xs text-rose-500 mt-1">{{ form.errors.description }}</p>
                    </div>

                    <div class="grid grid-cols-1 sm:grid-cols-2 gap-4">
                        <div>
                            <label class="block text-xs font-bold text-slate-700 dark:text-slate-300 mb-1.5">
                                Alamat Lengkap Usaha
                            </label>
                            <input
                                v-model="form.address"
                                type="text"
                                placeholder="Jl. S. Parman No. ..., Cilacap"
                                class="w-full rounded-xl border border-slate-300 dark:border-slate-700 bg-slate-50 dark:bg-slate-800 px-3.5 py-2.5 text-sm text-slate-900 dark:text-white focus:border-blue-500 focus:ring-2 focus:ring-blue-500/20 outline-none"
                            />
                        </div>
                        <div>
                            <label class="block text-xs font-bold text-slate-700 dark:text-slate-300 mb-1.5">
                                Komitmen Kemitraan / Infak (Opsional)
                            </label>
                            <input
                                v-model="form.partnership_scheme"
                                type="text"
                                placeholder="Contoh: Infak 2,5% omzet dari promo ini"
                                class="w-full rounded-xl border border-slate-300 dark:border-slate-700 bg-slate-50 dark:bg-slate-800 px-3.5 py-2.5 text-sm text-slate-900 dark:text-white focus:border-blue-500 focus:ring-2 focus:ring-blue-500/20 outline-none"
                            />
                        </div>
                    </div>

                    <div>
                        <label class="block text-xs font-bold text-slate-700 dark:text-slate-300 mb-1.5">
                            Foto Produk / Logo Usaha (Maks. 4 MB)
                        </label>
                        <div class="rounded-2xl border border-dashed border-slate-300 dark:border-slate-700 bg-slate-50 dark:bg-slate-800/60 p-4 flex items-center gap-4">
                            <img
                                v-if="imagePreview"
                                :src="imagePreview"
                                alt="Preview usaha"
                                class="w-16 h-16 rounded-xl object-cover shrink-0 border border-slate-200 dark:border-slate-700"
                            />
                            <input
                                type="file"
                                accept="image/*"
                                @change="handleImageChange"
                                class="text-xs text-slate-600 dark:text-slate-300 file:mr-3 file:py-2 file:px-3.5 file:rounded-xl file:border-0 file:text-xs file:font-bold file:bg-blue-600 file:text-white hover:file:bg-blue-700 cursor-pointer"
                            />
                        </div>
                        <p v-if="form.errors.image" class="text-xs text-rose-500 mt-1">{{ form.errors.image }}</p>
                    </div>
                </form>

                <!-- Sticky Footer -->
                <div class="px-6 py-4 border-t border-slate-200 dark:border-slate-800 bg-slate-50 dark:bg-slate-900 flex items-center justify-end gap-2.5 shrink-0">
                    <button
                        type="button"
                        @click="registerOpen = false"
                        class="px-4 py-2.5 rounded-xl border border-slate-300 dark:border-slate-700 text-xs font-bold text-slate-700 dark:text-slate-300 hover:bg-slate-100 dark:hover:bg-slate-800 transition cursor-pointer"
                    >
                        Batal
                    </button>
                    <button
                        type="button"
                        @click="submitApplication"
                        :disabled="form.processing"
                        class="inline-flex items-center gap-1.5 px-5 py-2.5 rounded-xl bg-blue-600 hover:bg-blue-700 text-white text-xs font-extrabold transition cursor-pointer disabled:opacity-50"
                    >
                        <CheckCircle2 class="w-4 h-4" />
                        {{ form.processing ? 'Mengirim Pengajuan...' : 'Kirim Pengajuan Kemitraan' }}
                    </button>
                </div>
            </div>
        </div>
    </PublicLayout>
</template>
