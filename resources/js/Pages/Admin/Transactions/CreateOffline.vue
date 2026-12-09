<script setup>
import { Head, Link, useForm } from '@inertiajs/vue3';
import AdminLayout from '@/Layouts/AdminLayout.vue';
import { ArrowLeft, Save } from 'lucide-vue-next';

const props = defineProps({
    programs: Array,
});

const today = new Date().toISOString().slice(0, 16);

const form = useForm({
    program_id: props.programs?.[0]?.id || '',
    donor_name: '',
    phone_whatsapp: '',
    email: '',
    amount: 100000,
    payment_channel: 'tunai',
    paid_at: today,
    prayer_message: '',
    is_anonymous: false,
    send_wa_receipt: true,
});

function submit() {
    form.post(route('admin.transactions.offline.store'));
}
</script>

<template>
    <Head title="Input Donasi Offline" />
    <AdminLayout>
        <template #header>Input Donasi Offline (Tunai / Kotak Amal / Transfer Manual)</template>

        <div class="max-w-2xl">
            <Link
                :href="route('admin.transactions.index')"
                class="inline-flex items-center gap-1.5 text-sm font-semibold text-slate-600 dark:text-slate-300 hover:text-blue-600 dark:hover:text-sky-400 mb-4"
            >
                <ArrowLeft class="w-4 h-4" />
                Kembali ke Daftar Transaksi
            </Link>

            <form @submit.prevent="submit" class="bg-white dark:bg-slate-900 rounded-2xl border border-slate-200 dark:border-slate-800 p-6 shadow-xs space-y-4">
                <div>
                    <label class="block text-xs font-bold uppercase text-slate-600 dark:text-slate-300 mb-1">Program Donasi</label>
                    <select v-model="form.program_id" required class="w-full px-3.5 py-2.5 rounded-xl border border-slate-300 dark:border-slate-700 bg-white dark:bg-slate-800 text-slate-900 dark:text-white text-sm">
                        <option v-for="p in programs" :key="p.id" :value="p.id">
                            [{{ p.code }}] {{ p.title }} ({{ p.category?.name }})
                        </option>
                    </select>
                </div>

                <div class="grid grid-cols-1 sm:grid-cols-2 gap-4">
                    <div>
                        <label class="block text-xs font-bold uppercase text-slate-600 dark:text-slate-300 mb-1">Nama Donatur</label>
                        <input v-model="form.donor_name" type="text" required class="w-full px-3.5 py-2.5 rounded-xl border border-slate-300 dark:border-slate-700 bg-white dark:bg-slate-800 text-slate-900 dark:text-white text-sm" />
                    </div>
                    <div>
                        <label class="block text-xs font-bold uppercase text-slate-600 dark:text-slate-300 mb-1">Nomor WhatsApp</label>
                        <input v-model="form.phone_whatsapp" type="text" required placeholder="08123456789" class="w-full px-3.5 py-2.5 rounded-xl border border-slate-300 dark:border-slate-700 bg-white dark:bg-slate-800 text-slate-900 dark:text-white text-sm" />
                    </div>
                </div>

                <div class="grid grid-cols-1 sm:grid-cols-2 gap-4">
                    <div>
                        <label class="block text-xs font-bold uppercase text-slate-600 dark:text-slate-300 mb-1">Nominal Donasi (Rp)</label>
                        <input v-model.number="form.amount" type="number" min="1000" required class="w-full px-3.5 py-2.5 rounded-xl border border-slate-300 dark:border-slate-700 bg-white dark:bg-slate-800 text-slate-900 dark:text-white text-sm font-bold" />
                    </div>
                    <div>
                        <label class="block text-xs font-bold uppercase text-slate-600 dark:text-slate-300 mb-1">Kanal Penerimaan</label>
                        <select v-model="form.payment_channel" class="w-full px-3.5 py-2.5 rounded-xl border border-slate-300 dark:border-slate-700 bg-white dark:bg-slate-800 text-slate-900 dark:text-white text-sm">
                            <option value="tunai">Tunai Kantor</option>
                            <option value="kotak_amal">Kotak Amal</option>
                            <option value="transfer_bsi">Transfer Manual BSI</option>
                            <option value="transfer_bri">Transfer Manual BRI</option>
                            <option value="transfer_mandiri">Transfer Manual Mandiri</option>
                            <option value="transfer_bni">Transfer Manual BNI</option>
                        </select>
                    </div>
                </div>

                <div class="grid grid-cols-1 sm:grid-cols-2 gap-4">
                    <div>
                        <label class="block text-xs font-bold uppercase text-slate-600 dark:text-slate-300 mb-1">Waktu Diterima (WIB)</label>
                        <input v-model="form.paid_at" type="datetime-local" required class="w-full px-3.5 py-2.5 rounded-xl border border-slate-300 dark:border-slate-700 bg-white dark:bg-slate-800 text-slate-900 dark:text-white text-sm" />
                    </div>
                    <div>
                        <label class="block text-xs font-bold uppercase text-slate-600 dark:text-slate-300 mb-1">Email (Opsional)</label>
                        <input v-model="form.email" type="email" class="w-full px-3.5 py-2.5 rounded-xl border border-slate-300 dark:border-slate-700 bg-white dark:bg-slate-800 text-slate-900 dark:text-white text-sm" />
                    </div>
                </div>

                <div>
                    <label class="block text-xs font-bold uppercase text-slate-600 dark:text-slate-300 mb-1">Catatan / Doa Donatur</label>
                    <textarea v-model="form.prayer_message" rows="2" class="w-full px-3.5 py-2 rounded-xl border border-slate-300 dark:border-slate-700 bg-white dark:bg-slate-800 text-slate-900 dark:text-white text-sm"></textarea>
                </div>

                <div class="space-y-2 pt-1">
                    <label class="flex items-center gap-2 text-sm text-slate-700 dark:text-slate-300 cursor-pointer">
                        <input v-model="form.is_anonymous" type="checkbox" class="rounded border-slate-300 text-blue-600" />
                        Tampilkan sebagai "Hamba Allah" di publik
                    </label>
                    <label class="flex items-center gap-2 text-sm text-slate-700 dark:text-slate-300 cursor-pointer">
                        <input v-model="form.send_wa_receipt" type="checkbox" class="rounded border-slate-300 text-blue-600" />
                        Otomatis kirim E-Kwitansi PDF &amp; doa ke WhatsApp (+ Push Web jika donatur mengaktifkan notifikasi)
                    </label>
                </div>

                <div class="pt-3">
                    <button
                        type="submit"
                        :disabled="form.processing"
                        class="inline-flex items-center gap-2 px-6 py-3 rounded-xl bg-blue-600 hover:bg-blue-700 disabled:opacity-60 text-white font-bold text-sm cursor-pointer"
                    >
                        <Save class="w-4 h-4" />
                        {{ form.processing ? 'Menyimpan...' : 'Simpan Donasi Offline' }}
                    </button>
                </div>
            </form>
        </div>
    </AdminLayout>
</template>
