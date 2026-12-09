<script setup>
import { computed } from 'vue';
import { Head, Link, useForm, usePage } from '@inertiajs/vue3';
import LazLogo from '@/Components/LazLogo.vue';
import ThemeToggle from '@/Components/ThemeToggle.vue';
import { Lock, Mail, ArrowLeft } from 'lucide-vue-next';

const page = usePage();
const institution = computed(() => page.props.institution || {
    name: 'LAZ Al Azhar Perwakilan Cilacap',
});

const form = useForm({
    email: '',
    password: '',
    remember: false,
});

function submit() {
    form.post(route('login.store'));
}
</script>

<template>
    <Head title="Admin Portal - LAZ Al Azhar Cilacap" />
    <div class="min-h-screen relative flex items-center justify-center p-4 bg-sky-100 dark:bg-slate-950 overflow-hidden">
        <!-- Sky-Blue Mosque Background -->
        <img
            src="/images/mosque-bg.jpg"
            alt="Masjid LAZ Al Azhar"
            class="absolute inset-0 w-full h-full object-cover opacity-55 dark:opacity-20"
        />
        <div class="absolute inset-0 bg-gradient-to-b from-sky-100/70 via-white/40 to-blue-100/80 dark:from-slate-950/85 dark:via-slate-950/80 dark:to-slate-900/95"></div>

        <!-- Theme Toggle -->
        <div class="fixed top-4 right-4 z-20">
            <ThemeToggle />
        </div>

        <div class="relative z-10 w-full max-w-md bg-white/95 dark:bg-slate-900/95 backdrop-blur rounded-3xl shadow-2xl border border-white/60 dark:border-slate-800 p-6 sm:p-8 space-y-6">
            <div class="text-center space-y-2">
                <div class="flex justify-center">
                    <LazLogo size-class="w-16 h-16" />
                </div>
                <h1 class="text-xl font-extrabold text-blue-900 dark:text-white">Admin Portal</h1>
                <p class="text-xs text-slate-500 dark:text-slate-400">
                    Masuk untuk mengelola sistem {{ institution.name }}
                </p>
            </div>

            <form @submit.prevent="submit" class="space-y-4">
                <div>
                    <label class="block text-xs font-bold uppercase tracking-wider text-slate-600 dark:text-slate-300 mb-1">
                        Email
                    </label>
                    <div class="relative">
                        <Mail class="w-4 h-4 text-slate-400 absolute left-3.5 top-1/2 -translate-y-1/2" />
                        <input
                            v-model="form.email"
                            type="email"
                            required
                            autofocus
                            placeholder="keuangan@lazalazharcilacap.org"
                            class="w-full pl-10 pr-4 py-2.5 rounded-xl border border-slate-300 dark:border-slate-700 bg-white dark:bg-slate-800 text-slate-900 dark:text-white text-sm focus:ring-2 focus:ring-blue-600"
                        />
                    </div>
                    <p v-if="form.errors.email" class="text-xs text-red-600 mt-1">{{ form.errors.email }}</p>
                </div>

                <div>
                    <label class="block text-xs font-bold uppercase tracking-wider text-slate-600 dark:text-slate-300 mb-1">
                        Kata Sandi
                    </label>
                    <div class="relative">
                        <Lock class="w-4 h-4 text-slate-400 absolute left-3.5 top-1/2 -translate-y-1/2" />
                        <input
                            v-model="form.password"
                            type="password"
                            required
                            class="w-full pl-10 pr-4 py-2.5 rounded-xl border border-slate-300 dark:border-slate-700 bg-white dark:bg-slate-800 text-slate-900 dark:text-white text-sm focus:ring-2 focus:ring-blue-600"
                        />
                    </div>
                </div>

                <label class="flex items-center gap-2 text-xs text-slate-600 dark:text-slate-300 cursor-pointer">
                    <input v-model="form.remember" type="checkbox" class="rounded border-slate-300 text-blue-600 focus:ring-blue-600" />
                    Ingat saya di perangkat ini
                </label>

                <button
                    type="submit"
                    :disabled="form.processing"
                    class="w-full py-3 rounded-xl bg-blue-600 hover:bg-blue-700 disabled:opacity-60 text-white font-bold text-sm transition shadow-sm cursor-pointer"
                >
                    {{ form.processing ? 'Memverifikasi...' : 'Masuk' }}
                </button>
            </form>

            <div class="pt-4 border-t border-slate-100 dark:border-slate-800 text-center">
                <Link :href="route('home')" class="inline-flex items-center gap-1.5 text-xs font-bold text-slate-500 dark:text-slate-400 hover:text-blue-600 dark:hover:text-sky-400">
                    <ArrowLeft class="w-3.5 h-3.5" />
                    Kembali ke Halaman Donasi Publik
                </Link>
            </div>
        </div>
    </div>
</template>
