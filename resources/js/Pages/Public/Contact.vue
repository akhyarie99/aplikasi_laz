<script setup>
import { computed } from 'vue';
import { Head, Link, usePage } from '@inertiajs/vue3';
import PublicLayout from '@/Layouts/PublicLayout.vue';
import LazLogo from '@/Components/LazLogo.vue';
import { MapPin, PhoneCall, QrCode, ShieldCheck, ArrowRight, FileCheck2, ExternalLink, Navigation } from 'lucide-vue-next';

const page = usePage();
const institution = computed(() => page.props.institution || {});

const mapsQueryText = computed(() => {
    const parts = [institution.value.name, institution.value.address].filter(Boolean);
    return parts.join(', ') || 'Cilacap, Jawa Tengah';
});

const googleMapsLink = computed(() => {
    if (institution.value.google_maps_url) {
        return institution.value.google_maps_url;
    }
    return `https://www.google.com/maps/search/?api=1&query=${encodeURIComponent(mapsQueryText.value)}`;
});

const googleMapsEmbedSrc = computed(() => {
    if (institution.value.google_maps_embed) {
        return institution.value.google_maps_embed;
    }
    return `https://maps.google.com/maps?q=${encodeURIComponent(mapsQueryText.value)}&t=&z=15&ie=UTF8&iwloc=&output=embed`;
});

const whatsappLink = computed(() => {
    const digits = String(institution.value.phone || '').replace(/\D+/g, '');
    if (!digits) return null;
    const normalized = digits.startsWith('0') ? `62${digits.slice(1)}` : (digits.startsWith('8') ? `62${digits}` : digits);
    return `https://wa.me/${normalized}`;
});
</script>

<template>
    <Head title="Kontak & Layanan" />
    <PublicLayout>
        <div class="max-w-4xl mx-auto px-4 sm:px-6 py-6 sm:py-10 space-y-6">
            <div class="bg-white dark:bg-slate-900 rounded-3xl border border-slate-200 dark:border-slate-800 p-6 sm:p-8 shadow-xs flex flex-col sm:flex-row items-center gap-6">
                <LazLogo size-class="w-20 h-20" />
                <div class="text-center sm:text-left space-y-1.5">
                    <h1 class="text-2xl font-extrabold text-slate-900 dark:text-white">{{ institution.name }}</h1>
                    <p class="text-sm font-semibold text-blue-600 dark:text-sky-400">{{ institution.tagline }}</p>
                    <p class="text-xs sm:text-sm text-slate-600 dark:text-slate-300">
                        Lembaga Amil Zakat — Amanah, Profesional, dan Transparan sesuai prinsip syariah PSAK 109.
                    </p>
                </div>
            </div>

            <div class="grid grid-cols-1 md:grid-cols-2 gap-4">
                <div class="bg-white dark:bg-slate-900 rounded-2xl border border-slate-200 dark:border-slate-800 p-5 space-y-2.5">
                    <div class="w-10 h-10 rounded-xl bg-blue-50 dark:bg-blue-950 text-blue-600 dark:text-sky-400 flex items-center justify-center">
                        <MapPin class="w-5 h-5" />
                    </div>
                    <h2 class="font-bold text-slate-900 dark:text-white">
                        Kantor Layanan {{ institution.brand_subtitle || '' }}
                    </h2>
                    <p class="text-sm text-slate-600 dark:text-slate-300">
                        {{ institution.address }}<br />
                        {{ institution.hours }}
                    </p>
                    <a
                        :href="googleMapsLink"
                        target="_blank"
                        rel="noopener noreferrer"
                        class="inline-flex items-center gap-1.5 text-xs font-extrabold text-blue-600 dark:text-sky-400 hover:underline pt-1"
                    >
                        <Navigation class="w-3.5 h-3.5" />
                        Buka di Google Maps
                        <ExternalLink class="w-3 h-3" />
                    </a>
                </div>

                <div class="bg-white dark:bg-slate-900 rounded-2xl border border-slate-200 dark:border-slate-800 p-5 space-y-2.5">
                    <div class="w-10 h-10 rounded-xl bg-emerald-50 dark:bg-emerald-950 text-emerald-600 dark:text-emerald-400 flex items-center justify-center">
                        <PhoneCall class="w-5 h-5" />
                    </div>
                    <h2 class="font-bold text-slate-900 dark:text-white">Layanan Konfirmasi &amp; WhatsApp</h2>
                    <div class="text-sm text-slate-600 dark:text-slate-300 space-y-1">
                        <p>
                            Telp/WA:
                            <a
                                v-if="whatsappLink"
                                :href="whatsappLink"
                                target="_blank"
                                rel="noopener noreferrer"
                                class="font-bold text-emerald-700 dark:text-emerald-400 hover:underline"
                            >
                                {{ institution.phone }}
                            </a>
                            <strong v-else>{{ institution.phone }}</strong>
                        </p>
                        <p v-if="institution.email">
                            Email:
                            <a :href="`mailto:${institution.email}`" class="hover:text-blue-600 dark:hover:text-sky-400 hover:underline">
                                {{ institution.email }}
                            </a>
                        </p>
                    </div>
                </div>

                <div class="bg-white dark:bg-slate-900 rounded-2xl border border-slate-200 dark:border-slate-800 p-5 space-y-2">
                    <div class="w-10 h-10 rounded-xl bg-amber-50 dark:bg-amber-950 text-amber-600 dark:text-amber-400 flex items-center justify-center">
                        <QrCode class="w-5 h-5" />
                    </div>
                    <h2 class="font-bold text-slate-900 dark:text-white">Kanal Pembayaran Resmi</h2>
                    <p class="text-sm text-slate-600 dark:text-slate-300">
                        QRIS Dinamis (Gopay, OVO, DANA, ShopeePay, Mobile Banking) serta Virtual Account BSI, BRI, BNI, Mandiri, dan BCA via Midtrans.
                    </p>
                </div>

                <div class="bg-white dark:bg-slate-900 rounded-2xl border border-slate-200 dark:border-slate-800 p-5 space-y-3">
                    <div class="w-10 h-10 rounded-xl bg-purple-50 dark:bg-purple-950 text-purple-600 dark:text-purple-400 flex items-center justify-center">
                        <ShieldCheck class="w-5 h-5" />
                    </div>
                    <h2 class="font-bold text-slate-900 dark:text-white">Portal Pengelola / Amil</h2>
                    <Link
                        :href="route('login')"
                        class="inline-flex items-center gap-1.5 text-sm font-bold text-blue-600 dark:text-sky-400 hover:underline"
                    >
                        Masuk ke Portal Admin
                        <ArrowRight class="w-4 h-4" />
                    </Link>
                </div>
            </div>

            <!-- Google Maps Embed Interactive Card -->
            <div class="bg-white dark:bg-slate-900 rounded-2xl border border-slate-200 dark:border-slate-800 p-5 sm:p-6 space-y-4 shadow-xs">
                <div class="flex flex-col sm:flex-row sm:items-center justify-between gap-3">
                    <div class="flex items-start gap-3">
                        <div class="w-10 h-10 rounded-xl bg-blue-50 dark:bg-blue-950 text-blue-600 dark:text-sky-400 flex items-center justify-center shrink-0">
                            <MapPin class="w-5 h-5" />
                        </div>
                        <div>
                            <h2 class="font-extrabold text-slate-900 dark:text-white">Peta Lokasi Kantor</h2>
                            <p class="text-xs sm:text-sm text-slate-500 dark:text-slate-400">{{ institution.address }}</p>
                        </div>
                    </div>
                    <a
                        :href="googleMapsLink"
                        target="_blank"
                        rel="noopener noreferrer"
                        class="inline-flex items-center justify-center gap-2 px-4 py-2.5 rounded-xl bg-blue-600 hover:bg-blue-700 text-white text-xs font-extrabold shadow-xs transition shrink-0"
                    >
                        <Navigation class="w-3.5 h-3.5" />
                        Petunjuk Arah Google Maps
                        <ExternalLink class="w-3.5 h-3.5" />
                    </a>
                </div>

                <div class="rounded-2xl overflow-hidden border border-slate-200 dark:border-slate-800 bg-slate-100 dark:bg-slate-800">
                    <iframe
                        :src="googleMapsEmbedSrc"
                        title="Peta Lokasi Kantor"
                        class="w-full h-72 sm:h-80 border-0"
                        loading="lazy"
                        referrerpolicy="no-referrer-when-downgrade"
                        allowfullscreen
                    ></iframe>
                </div>
            </div>

            <!-- Legalitas Resmi Card on Kontak Page -->
            <div class="bg-white dark:bg-slate-900 rounded-2xl border border-slate-200 dark:border-slate-800 p-5 sm:p-6 space-y-2.5">
                <div class="flex items-center gap-2.5">
                    <div class="w-9 h-9 rounded-xl bg-sky-50 dark:bg-sky-950 text-blue-600 dark:text-sky-400 flex items-center justify-center">
                        <FileCheck2 class="w-5 h-5" />
                    </div>
                    <h2 class="font-bold text-slate-900 dark:text-white">Legalitas &amp; Perizinan Resmi</h2>
                </div>
                <div class="grid grid-cols-1 sm:grid-cols-2 gap-1.5 text-xs sm:text-sm text-slate-600 dark:text-slate-300 pt-1">
                    <p v-if="institution.legal_sk_kemenkumham">{{ institution.legal_sk_kemenkumham }}</p>
                    <p v-if="institution.legal_sk_baznas">{{ institution.legal_sk_baznas }}</p>
                    <p v-if="institution.legal_npwp">{{ institution.legal_npwp }}</p>
                    <p v-if="institution.legal_akta_notaris">{{ institution.legal_akta_notaris }}</p>
                </div>
            </div>
        </div>
    </PublicLayout>
</template>
