<script setup>
import { ref } from 'vue';
import { Head, Link } from '@inertiajs/vue3';
import axios from 'axios';
import PublicLayout from '@/Layouts/PublicLayout.vue';
import {
    ArrowLeft,
    Store,
    Sparkles,
    Tag,
    MapPin,
    User,
    ShieldCheck,
    MessageCircle,
    Globe,
    Share2,
    Check,
    ExternalLink,
} from 'lucide-vue-next';

const props = defineProps({
    partner: {
        type: Object,
        required: true,
    },
    relatedPartners: {
        type: Array,
        default: () => [],
    },
});

const categoryLabels = {
    kuliner: 'Kuliner & Catering',
    fashion: 'Fashion Muslim',
    jasa: 'Jasa & Bengkel',
    kesehatan: 'Kesehatan & Herbal',
    pendidikan: 'Pendidikan & Buku',
    properti: 'Properti & Bangunan',
    lainnya: 'Usaha Halal Lainnya',
};

function categoryLabel(val) {
    return categoryLabels[val] || val || 'Usaha Mitra';
}

const copied = ref(false);
const localClicks = ref(Number(props.partner?.wa_clicks_count || 0));

async function openPartnerWhatsapp(partnerItem = props.partner) {
    try {
        await axios.post(route('api.partners.click-wa', partnerItem.id));
        if (partnerItem.id === props.partner.id) {
            localClicks.value += 1;
        }
    } catch {
        // Tetap buka WhatsApp meskipun tracking gagal
    }
    if (partnerItem.whatsapp_url && typeof window !== 'undefined') {
        window.open(partnerItem.whatsapp_url, '_blank', 'noopener,noreferrer');
    }
}

async function copyShareLink() {
    if (typeof window === 'undefined') return;
    const shareUrl = window.location.href;
    if (navigator.share) {
        try {
            await navigator.share({
                title: `${props.partner.business_name} - Kemitraan LAZ Al Azhar`,
                text: `${props.partner.promo_badge} di ${props.partner.business_name}`,
                url: shareUrl,
            });
            return;
        } catch {
            // Lanjut fallback salin link
        }
    }
    try {
        await navigator.clipboard.writeText(shareUrl);
        copied.value = true;
        setTimeout(() => {
            copied.value = false;
        }, 2500);
    } catch {
        // Abaikan jika clipboard diblokir
    }
}
</script>

<template>
    <Head :title="`${partner.business_name} • Kemitraan Usaha`" />

    <PublicLayout>
        <div class="max-w-5xl mx-auto px-4 sm:px-6 py-6 sm:py-8 space-y-8">
            <!-- Back & Breadcrumb -->
            <div class="flex items-center justify-between gap-3 flex-wrap">
                <Link
                    :href="route('public.partners')"
                    class="inline-flex items-center gap-2 text-xs sm:text-sm font-bold text-slate-600 dark:text-slate-300 hover:text-blue-600 dark:hover:text-sky-400 transition"
                >
                    <ArrowLeft class="w-4 h-4" />
                    Kembali ke Daftar Kemitraan
                </Link>

                <button
                    type="button"
                    @click="copyShareLink"
                    class="inline-flex items-center gap-1.5 px-3.5 py-2 rounded-xl bg-white dark:bg-slate-900 border border-slate-200 dark:border-slate-700 text-xs font-bold text-slate-700 dark:text-slate-200 hover:border-blue-400 transition cursor-pointer"
                >
                    <Check v-if="copied" class="w-3.5 h-3.5 text-emerald-600" />
                    <Share2 v-else class="w-3.5 h-3.5 text-blue-600 dark:text-sky-400" />
                    {{ copied ? 'Link Disalin!' : 'Bagikan Usaha Ini' }}
                </button>
            </div>

            <!-- Main Detail Card -->
            <article class="bg-white dark:bg-slate-900 rounded-3xl border border-slate-200 dark:border-slate-800 overflow-hidden shadow-sm">
                <!-- Full Responsive Media -->
                <div class="relative bg-slate-100 dark:bg-slate-950 flex items-center justify-center">
                    <img
                        v-if="partner.image_url"
                        :src="partner.image_url"
                        :alt="partner.business_name"
                        class="w-full max-h-[460px] object-contain mx-auto"
                    />
                    <div
                        v-else
                        class="w-full h-56 bg-linear-to-br from-blue-600 to-sky-500 flex flex-col items-center justify-center text-white gap-2"
                    >
                        <Store class="w-14 h-14 opacity-90" />
                        <span class="text-xs font-bold uppercase tracking-wider">{{ categoryLabel(partner.category) }}</span>
                    </div>

                    <div class="absolute top-4 left-4 right-4 flex items-center justify-between gap-2 pointer-events-none">
                        <span class="inline-flex items-center gap-1.5 px-3 py-1 rounded-full bg-slate-900/80 backdrop-blur text-white text-xs font-bold">
                            {{ categoryLabel(partner.category) }}
                        </span>
                        <span
                            v-if="partner.is_featured"
                            class="inline-flex items-center gap-1 px-3 py-1 rounded-full bg-amber-400 text-slate-900 text-xs font-extrabold shadow-xs"
                        >
                            <Sparkles class="w-3.5 h-3.5" />
                            Mitra Pilihan
                        </span>
                    </div>
                </div>

                <!-- Content Body -->
                <div class="p-6 sm:p-8 space-y-6">
                    <div class="flex flex-col md:flex-row md:items-start justify-between gap-4 border-b border-slate-100 dark:border-slate-800 pb-6">
                        <div class="space-y-2.5">
                            <div class="flex flex-wrap items-center gap-2">
                                <span
                                    v-if="partner.promo_badge"
                                    class="inline-flex items-center gap-1.5 px-3.5 py-1.5 rounded-xl bg-emerald-600 text-white text-xs font-extrabold shadow-xs"
                                >
                                    <Tag class="w-3.5 h-3.5" />
                                    {{ partner.promo_badge }}
                                </span>
                                <span
                                    v-if="partner.created_at_formatted"
                                    class="text-xs text-slate-400 font-medium"
                                >
                                    Mitra sejak {{ partner.created_at_formatted }}
                                </span>
                            </div>

                            <h1 class="text-2xl sm:text-3xl font-extrabold text-slate-900 dark:text-white leading-tight">
                                {{ partner.business_name }}
                            </h1>

                            <div class="flex flex-wrap items-center gap-x-4 gap-y-1.5 text-xs sm:text-sm text-slate-600 dark:text-slate-300 font-medium">
                                <span v-if="partner.owner_name" class="inline-flex items-center gap-1.5">
                                    <User class="w-4 h-4 text-emerald-500" />
                                    Pemilik: <strong class="text-slate-900 dark:text-white">{{ partner.owner_name }}</strong>
                                </span>
                                <span v-if="partner.city" class="inline-flex items-center gap-1.5">
                                    <MapPin class="w-4 h-4 text-blue-500" />
                                    {{ partner.city }}
                                </span>
                            </div>
                        </div>

                        <!-- Action Buttons -->
                        <div class="flex flex-col sm:flex-row md:flex-col gap-2.5 shrink-0 min-w-[210px]">
                            <button
                                type="button"
                                @click="openPartnerWhatsapp(partner)"
                                class="inline-flex items-center justify-center gap-2 px-5 py-3 rounded-2xl bg-emerald-600 hover:bg-emerald-700 text-white text-sm font-extrabold shadow-sm transition cursor-pointer"
                            >
                                <MessageCircle class="w-4 h-4" />
                                Pesan / Tanya via WA
                            </button>
                            <a
                                v-if="partner.website_url"
                                :href="partner.website_url"
                                target="_blank"
                                rel="noopener noreferrer"
                                class="inline-flex items-center justify-center gap-2 px-5 py-2.5 rounded-2xl bg-slate-100 dark:bg-slate-800 hover:bg-blue-50 dark:hover:bg-slate-700 text-slate-800 dark:text-slate-100 text-xs font-bold border border-slate-200 dark:border-slate-700 transition"
                            >
                                <Globe class="w-4 h-4 text-blue-600 dark:text-sky-400" />
                                Buka Website / Sosmed
                                <ExternalLink class="w-3.5 h-3.5 opacity-60" />
                            </a>
                        </div>
                    </div>

                    <!-- Manfaat Kemitraan Callout -->
                    <div
                        v-if="partner.partnership_scheme"
                        class="p-4 rounded-2xl bg-blue-50 dark:bg-blue-950/40 border border-blue-200/80 dark:border-blue-800/60 flex items-start gap-3"
                    >
                        <div class="w-9 h-9 rounded-xl bg-blue-600 text-white flex items-center justify-center shrink-0">
                            <ShieldCheck class="w-5 h-5" />
                        </div>
                        <div>
                            <span class="block text-xs font-extrabold text-blue-900 dark:text-sky-300 uppercase tracking-wider">
                                Skema Manfaat Kemitraan
                            </span>
                            <p class="text-sm font-bold text-blue-800 dark:text-sky-100 mt-0.5">
                                {{ partner.partnership_scheme }}
                            </p>
                        </div>
                    </div>

                    <!-- Full Description (No line-clamp) -->
                    <div class="space-y-2">
                        <h2 class="text-sm font-extrabold uppercase tracking-wider text-slate-500 dark:text-slate-400">
                            Deskripsi Lengkap Produk &amp; Layanan
                        </h2>
                        <div class="text-sm sm:text-base text-slate-700 dark:text-slate-200 leading-relaxed whitespace-pre-line">
                            {{ partner.description || 'Belum ada deskripsi tambahan.' }}
                        </div>
                    </div>

                    <!-- Full Address & Engagement -->
                    <div class="grid grid-cols-1 sm:grid-cols-2 gap-4 pt-4 border-t border-slate-100 dark:border-slate-800 text-xs sm:text-sm">
                        <div class="p-4 rounded-2xl bg-slate-50 dark:bg-slate-800/60 border border-slate-200/70 dark:border-slate-700 space-y-1">
                            <span class="font-bold text-slate-500 dark:text-slate-400 flex items-center gap-1.5">
                                <MapPin class="w-4 h-4 text-blue-500" />
                                Alamat Lengkap Usaha
                            </span>
                            <p class="font-semibold text-slate-800 dark:text-slate-100">
                                {{ partner.address || partner.city || 'Wilayah Cilacap & Sekitarnya' }}
                            </p>
                        </div>
                        <div class="p-4 rounded-2xl bg-slate-50 dark:bg-slate-800/60 border border-slate-200/70 dark:border-slate-700 space-y-1">
                            <span class="font-bold text-slate-500 dark:text-slate-400 flex items-center gap-1.5">
                                <MessageCircle class="w-4 h-4 text-emerald-500" />
                                Minat Sahabat Dermawan
                            </span>
                            <p class="font-semibold text-slate-800 dark:text-slate-100">
                                {{ localClicks }}x pengguna menghubungi mitra via WhatsApp
                            </p>
                        </div>
                    </div>
                </div>
            </article>

            <!-- Related Partners -->
            <section v-if="relatedPartners.length > 0" class="space-y-4">
                <div class="flex items-center justify-between">
                    <h2 class="text-base sm:text-lg font-extrabold text-slate-900 dark:text-white">
                        Mitra Kebaikan Lainnya
                    </h2>
                    <Link :href="route('public.partners')" class="text-xs font-bold text-blue-600 dark:text-sky-400 hover:underline">
                        Lihat Semua →
                    </Link>
                </div>

                <div class="grid grid-cols-1 md:grid-cols-3 gap-4">
                    <Link
                        v-for="item in relatedPartners"
                        :key="item.id"
                        :href="route('public.partners.show', item.slug)"
                        class="bg-white dark:bg-slate-900 rounded-2xl border border-slate-200 dark:border-slate-800 p-4 hover:border-blue-400 transition space-y-2"
                    >
                        <div class="flex items-center justify-between gap-2">
                            <span class="text-[11px] font-bold text-blue-600 dark:text-sky-400">{{ categoryLabel(item.category) }}</span>
                            <span v-if="item.promo_badge" class="px-2 py-0.5 rounded-full bg-emerald-100 dark:bg-emerald-950/60 text-emerald-700 dark:text-emerald-300 text-[10px] font-extrabold">
                                {{ item.promo_badge }}
                            </span>
                        </div>
                        <h3 class="font-extrabold text-sm text-slate-900 dark:text-white line-clamp-1">
                            {{ item.business_name }}
                        </h3>
                        <p class="text-xs text-slate-500 dark:text-slate-400 line-clamp-2">
                            {{ item.description }}
                        </p>
                    </Link>
                </div>
            </section>
        </div>
    </PublicLayout>
</template>
