<script setup>
import { computed } from 'vue';
import { Head, router, useForm, usePage } from '@inertiajs/vue3';
import AdminLayout from '@/Layouts/AdminLayout.vue';
import { formatRupiah } from '@/Utils/formatters';
import { Send, Trash2, ExternalLink } from 'lucide-vue-next';

const props = defineProps({
    disbursements: Object,
    programs: Array,
});

const page = usePage();
const canWrite = computed(() => ['super_admin', 'admin_keuangan', 'admin_program'].includes(page.props.auth?.user?.role));

const form = useForm({
    program_id: props.programs?.[0]?.id || '',
    amount: 500000,
    disbursed_at: new Date().toISOString().slice(0, 10),
    description: '',
    proof_file: null,
});

function submit() {
    form.post(route('admin.disbursements.store'), {
        forceFormData: true,
        onSuccess: () => {
            form.description = '';
            form.proof_file = null;
        },
    });
}

function remove(id) {
    if (confirm('Hapus catatan penyaluran ini?')) {
        router.delete(route('admin.disbursements.destroy', id));
    }
}
</script>

<template>
    <Head title="Penyaluran & Dokumentasi" />
    <AdminLayout>
        <template #header>Penyaluran &amp; Dokumentasi Program</template>

        <div class="grid grid-cols-1 lg:grid-cols-12 gap-6">
            <div v-if="canWrite" class="lg:col-span-4">
                <form @submit.prevent="submit" class="bg-white dark:bg-slate-900 rounded-2xl border border-slate-200 dark:border-slate-800 p-5 shadow-xs space-y-4">
                    <h2 class="font-bold text-slate-900 dark:text-white">Tambah Dokumentasi Penyaluran</h2>

                    <div>
                        <label class="block text-xs font-bold text-slate-600 dark:text-slate-300 mb-1">Program</label>
                        <select v-model="form.program_id" required class="w-full px-3 py-2 rounded-xl border border-slate-300 dark:border-slate-700 bg-white dark:bg-slate-800 text-slate-900 dark:text-white text-sm">
                            <option v-for="p in programs" :key="p.id" :value="p.id">[{{ p.code }}] {{ p.title }}</option>
                        </select>
                    </div>

                    <div>
                        <label class="block text-xs font-bold text-slate-600 dark:text-slate-300 mb-1">Nominal Disalurkan (Rp)</label>
                        <input v-model.number="form.amount" type="number" min="1000" required class="w-full px-3 py-2 rounded-xl border border-slate-300 dark:border-slate-700 bg-white dark:bg-slate-800 text-slate-900 dark:text-white text-sm font-bold" />
                    </div>

                    <div>
                        <label class="block text-xs font-bold text-slate-600 dark:text-slate-300 mb-1">Tanggal Penyaluran</label>
                        <input v-model="form.disbursed_at" type="date" required class="w-full px-3 py-2 rounded-xl border border-slate-300 dark:border-slate-700 bg-white dark:bg-slate-800 text-slate-900 dark:text-white text-sm" />
                    </div>

                    <div>
                        <label class="block text-xs font-bold text-slate-600 dark:text-slate-300 mb-1">Keterangan / Penerima Manfaat</label>
                        <textarea v-model="form.description" rows="3" required placeholder="Contoh: Penyaluran santunan 25 anak yatim di Kroya" class="w-full px-3 py-2 rounded-xl border border-slate-300 dark:border-slate-700 bg-white dark:bg-slate-800 text-slate-900 dark:text-white text-sm"></textarea>
                    </div>

                    <div>
                        <label class="block text-xs font-bold text-slate-600 dark:text-slate-300 mb-1">Foto / Bukti Penyaluran (JPG/PNG/PDF)</label>
                        <input type="file" accept=".jpg,.jpeg,.png,.pdf" @change="form.proof_file = $event.target.files[0]" class="text-xs text-slate-600 dark:text-slate-300" />
                    </div>

                    <button
                        type="submit"
                        :disabled="form.processing"
                        class="w-full inline-flex items-center justify-center gap-2 px-4 py-2.5 rounded-xl bg-blue-600 hover:bg-blue-700 text-white text-sm font-bold cursor-pointer"
                    >
                        <Send class="w-4 h-4" />
                        {{ form.processing ? 'Menyimpan...' : 'Tambah Dokumentasi +' }}
                    </button>
                </form>
            </div>

            <div :class="canWrite ? 'lg:col-span-8' : 'lg:col-span-12'">
                <div class="bg-white dark:bg-slate-900 rounded-2xl border border-slate-200 dark:border-slate-800 shadow-xs overflow-hidden">
                    <div class="overflow-x-auto">
                        <table class="w-full text-xs sm:text-sm text-left">
                            <thead class="bg-slate-50 dark:bg-slate-800/80 text-slate-600 dark:text-slate-300 uppercase text-[11px] font-bold border-b border-slate-200 dark:border-slate-800">
                                <tr>
                                    <th class="px-4 py-3">Tanggal</th>
                                    <th class="px-4 py-3">Program</th>
                                    <th class="px-4 py-3">Keterangan</th>
                                    <th class="px-4 py-3 text-right">Nominal</th>
                                    <th class="px-4 py-3 text-right">Bukti &amp; Aksi</th>
                                </tr>
                            </thead>
                            <tbody class="divide-y divide-slate-100 dark:divide-slate-800">
                                <tr v-if="disbursements.data.length === 0">
                                    <td colspan="5" class="px-4 py-8 text-center text-slate-400">Belum ada data penyaluran.</td>
                                </tr>
                                <tr v-for="d in disbursements.data" :key="d.id" class="hover:bg-slate-50/70 dark:hover:bg-slate-800/50">
                                    <td class="px-4 py-3 whitespace-nowrap text-slate-600 dark:text-slate-300">{{ d.disbursed_at_formatted }}</td>
                                    <td class="px-4 py-3">
                                        <div class="font-bold text-slate-900 dark:text-white">{{ d.program_title }}</div>
                                        <div class="text-[11px] text-slate-400">{{ d.program_code }} &bull; Oleh {{ d.creator_name }}</div>
                                    </td>
                                    <td class="px-4 py-3 text-slate-700 dark:text-slate-300">{{ d.description }}</td>
                                    <td class="px-4 py-3 text-right font-bold text-emerald-600 dark:text-emerald-400 whitespace-nowrap">{{ formatRupiah(d.amount) }}</td>
                                    <td class="px-4 py-3 text-right space-x-1.5 whitespace-nowrap">
                                        <a
                                            v-if="d.proof_url"
                                            :href="d.proof_url"
                                            target="_blank"
                                            class="inline-flex items-center gap-1 px-2.5 py-1 rounded-lg bg-slate-100 dark:bg-slate-800 hover:bg-slate-200 text-xs font-semibold text-slate-700 dark:text-slate-200"
                                        >
                                            Bukti <ExternalLink class="w-3 h-3" />
                                        </a>
                                        <button
                                            v-if="canWrite"
                                            type="button"
                                            @click="remove(d.id)"
                                            class="p-1.5 rounded-lg bg-red-50 dark:bg-red-950/60 hover:bg-red-100 text-red-600 dark:text-red-400 cursor-pointer"
                                        >
                                            <Trash2 class="w-4 h-4" />
                                        </button>
                                    </td>
                                </tr>
                            </tbody>
                        </table>
                    </div>
                </div>
            </div>
        </div>
    </AdminLayout>
</template>
