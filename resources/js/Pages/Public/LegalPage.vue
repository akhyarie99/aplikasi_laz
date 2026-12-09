<script setup>
import { computed } from 'vue';
import { Head, Link, usePage } from '@inertiajs/vue3';
import PublicLayout from '@/Layouts/PublicLayout.vue';
import { ShieldCheck, FileText, ChevronLeft } from 'lucide-vue-next';

const props = defineProps({
    type: { type: String, required: true }, // privacy | terms
    title: { type: String, required: true },
    content: { type: String, required: true },
});

const page = usePage();
const institution = computed(() => page.props.institution || {});
</script>

<template>
    <Head :title="title" />

    <PublicLayout>
        <div class="max-w-4xl mx-auto px-4 sm:px-6 py-8 space-y-6">
            <div class="rounded-3xl bg-gradient-to-br from-blue-700 via-blue-600 to-sky-500 text-white p-6 sm:p-8 shadow-md">
                <div class="flex items-center gap-3 mb-2">
                    <div class="w-10 h-10 rounded-xl bg-white/15 flex items-center justify-center">
                        <ShieldCheck v-if="type === 'privacy'" class="w-5 h-5 text-amber-300" />
                        <FileText v-else class="w-5 h-5 text-amber-300" />
                    </div>
                    <span class="text-xs font-bold uppercase tracking-wider text-sky-100">
                        {{ institution.name }}
                    </span>
                </div>
                <h1 class="text-2xl sm:text-3xl font-extrabold">{{ title }}</h1>
                <p class="text-xs sm:text-sm text-sky-100 mt-1">
                    Ketentuan resmi penggunaan platform donasi ZISWAF &amp; layanan digital umat.
                </p>
            </div>

            <div class="bg-white dark:bg-slate-900 rounded-3xl border border-slate-200 dark:border-slate-800 p-6 sm:p-8 shadow-xs space-y-6">
                <div class="prose prose-sm sm:prose-base dark:prose-invert max-w-none text-slate-700 dark:text-slate-300 whitespace-pre-line leading-relaxed">
                    {{ content }}
                </div>

                <!-- Legalitas Summary Box -->
                <div class="pt-5 border-t border-slate-200 dark:border-slate-800 grid grid-cols-1 sm:grid-cols-2 gap-3 text-xs text-slate-500 dark:text-slate-400">
                    <div>
                        <p class="font-bold text-slate-800 dark:text-slate-200 mb-1">Legalitas Resmi Lembaga</p>
                        <p v-if="institution.legal_sk_kemenkumham">{{ institution.legal_sk_kemenkumham }}</p>
                        <p v-if="institution.legal_sk_baznas">{{ institution.legal_sk_baznas }}</p>
                        <p v-if="institution.legal_npwp">{{ institution.legal_npwp }}</p>
                        <p v-if="institution.legal_akta_notaris">{{ institution.legal_akta_notaris }}</p>
                    </div>
                    <div>
                        <p class="font-bold text-slate-800 dark:text-slate-200 mb-1">Kontak &amp; Alamat Layanan</p>
                        <p>{{ institution.address }}</p>
                        <p v-if="institution.phone">WhatsApp/Telp: {{ institution.phone }}</p>
                        <p v-if="institution.email">Email: {{ institution.email }}</p>
                    </div>
                </div>

                <div class="flex flex-wrap items-center justify-between gap-3 pt-2">
                    <Link
                        :href="route('home')"
                        class="inline-flex items-center gap-1.5 px-4 py-2 rounded-xl bg-blue-600 hover:bg-blue-700 text-white text-xs font-bold transition"
                    >
                        <ChevronLeft class="w-4 h-4" />
                        Kembali ke Beranda
                    </Link>

                    <Link
                        :href="type === 'privacy' ? route('public.terms') : route('public.privacy')"
                        class="text-xs font-bold text-blue-600 dark:text-sky-400 hover:underline"
                    >
                        {{ type === 'privacy' ? 'Baca Syarat & Ketentuan →' : 'Baca Kebijakan Privasi →' }}
                    </Link>
                </div>
            </div>
        </div>
    </PublicLayout>
</template>
