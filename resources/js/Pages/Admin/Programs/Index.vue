<script setup>
import { ref, computed } from 'vue';
import { Head, router, useForm, usePage } from '@inertiajs/vue3';
import AdminLayout from '@/Layouts/AdminLayout.vue';
import { formatRupiah, calcPercent } from '@/Utils/formatters';
import { Plus, Pencil, Trash2, X, Volume2 } from 'lucide-vue-next';

const props = defineProps({
    programs: Array,
    categories: Array,
});

const page = usePage();
const canEdit = computed(() => ['super_admin', 'admin_program', 'admin_keuangan'].includes(page.props.auth?.user?.role));

const modalOpen = ref(false);
const editingId = ref(null);
const existingPrayerVoiceUrl = ref(null);

const form = useForm({
    category_id: props.categories?.[0]?.id || '',
    code: '',
    title: '',
    description: '',
    prayer_text_template: '',
    target_amount: 50000000,
    start_date: '',
    end_date: '',
    is_featured: false,
    status: 'active',
    image: null,
    prayer_voice: null,
    remove_prayer_voice: false,
});

function openCreate() {
    editingId.value = null;
    existingPrayerVoiceUrl.value = null;
    form.reset();
    form.category_id = props.categories?.[0]?.id || '';
    form.status = 'active';
    form.target_amount = 50000000;
    modalOpen.value = true;
}

function openEdit(p) {
    editingId.value = p.id;
    existingPrayerVoiceUrl.value = p.prayer_voice_url || null;
    form.category_id = p.category_id;
    form.code = p.code;
    form.title = p.title;
    form.description = p.description;
    form.prayer_text_template = p.prayer_text_template || '';
    form.target_amount = p.target_amount;
    form.start_date = p.start_date || '';
    form.end_date = p.end_date || '';
    form.is_featured = p.is_featured;
    form.status = p.status;
    form.image = null;
    form.prayer_voice = null;
    form.remove_prayer_voice = false;
    modalOpen.value = true;
}

function submit() {
    if (editingId.value) {
        form.transform((data) => ({ ...data, _method: 'put' }))
            .post(route('admin.programs.update', editingId.value), {
                forceFormData: true,
                onSuccess: () => {
                    modalOpen.value = false;
                },
            });
    } else {
        form.post(route('admin.programs.store'), {
            forceFormData: true,
            onSuccess: () => {
                modalOpen.value = false;
            },
        });
    }
}

function deleteProgram(p) {
    if (confirm(`Arsipkan/hapus program "${p.title}"?`)) {
        router.delete(route('admin.programs.destroy', p.id));
    }
}
</script>

<template>
    <Head title="Kelola Program" />
    <AdminLayout>
        <template #header>Kelola Program</template>

        <div class="flex flex-wrap justify-between items-center gap-3">
            <p class="text-sm text-slate-600 dark:text-slate-400">
                Kelola master program donasi, foto, template doa, dan rekaman voice doa.
            </p>
            <button
                v-if="canEdit"
                type="button"
                @click="openCreate"
                class="inline-flex items-center gap-1.5 px-4 py-2.5 rounded-xl bg-blue-600 hover:bg-blue-700 text-white text-sm font-bold shadow-xs cursor-pointer"
            >
                <Plus class="w-4 h-4" />
                Tambah
            </button>
        </div>

        <!-- Card List Layout Matching Mockup -->
        <div class="grid grid-cols-1 md:grid-cols-2 gap-4">
            <div
                v-for="p in programs"
                :key="p.id"
                class="bg-white dark:bg-slate-900 rounded-2xl border border-slate-200 dark:border-slate-800 p-4 shadow-xs flex gap-4 items-center"
            >
                <div class="w-20 h-20 rounded-xl overflow-hidden shrink-0 bg-blue-50 dark:bg-slate-800">
                    <img
                        :src="p.image_url || '/images/mosque-bg.jpg'"
                        :alt="p.title"
                        class="w-full h-full object-cover"
                    />
                </div>
                <div class="flex-1 min-w-0 space-y-1.5">
                    <div class="flex items-start justify-between gap-2">
                        <div class="min-w-0">
                            <span class="text-[10px] font-mono font-bold text-slate-400">{{ p.code }} &bull; {{ p.category_name }}</span>
                            <h3 class="font-bold text-sm sm:text-base text-slate-900 dark:text-white truncate">{{ p.title }}</h3>
                        </div>
                        <span
                            :class="[
                                'px-2.5 py-0.5 rounded-full text-[10px] font-bold uppercase shrink-0',
                                p.status === 'active'
                                    ? 'bg-emerald-100 dark:bg-emerald-950 text-emerald-700 dark:text-emerald-300'
                                    : p.status === 'completed'
                                    ? 'bg-blue-100 dark:bg-blue-950 text-blue-700 dark:text-sky-300'
                                    : 'bg-amber-100 dark:bg-amber-950 text-amber-700 dark:text-amber-300',
                            ]"
                        >
                            {{ p.status === 'active' ? 'Aktif' : p.status === 'completed' ? 'Selesai' : 'Arsip' }}
                        </span>
                    </div>

                    <div class="flex items-center justify-between text-xs">
                        <span class="font-bold text-blue-700 dark:text-sky-400">{{ formatRupiah(p.collected_amount) }}</span>
                        <span class="text-slate-400">/ {{ formatRupiah(p.target_amount) }} ({{ calcPercent(p.collected_amount, p.target_amount) }}%)</span>
                    </div>

                    <div class="flex items-center justify-between pt-1">
                        <div class="flex gap-1.5">
                            <span v-if="p.is_featured" class="text-[10px] font-bold text-amber-700 dark:text-amber-300 bg-amber-100 dark:bg-amber-950 px-2 py-0.5 rounded-full">
                                Unggulan
                            </span>
                            <span v-if="p.prayer_voice_url" class="inline-flex items-center gap-1 text-[10px] font-bold text-blue-700 dark:text-sky-300 bg-blue-50 dark:bg-blue-950 px-2 py-0.5 rounded-full">
                                <Volume2 class="w-3 h-3" /> Voice Doa
                            </span>
                        </div>
                        <div v-if="canEdit" class="flex gap-1.5">
                            <button
                                type="button"
                                @click="openEdit(p)"
                                class="p-1.5 rounded-lg bg-slate-100 dark:bg-slate-800 hover:bg-slate-200 dark:hover:bg-slate-700 text-slate-700 dark:text-slate-200 cursor-pointer"
                            >
                                <Pencil class="w-3.5 h-3.5" />
                            </button>
                            <button
                                type="button"
                                @click="deleteProgram(p)"
                                class="p-1.5 rounded-lg bg-red-50 dark:bg-red-950/60 hover:bg-red-100 text-red-600 dark:text-red-400 cursor-pointer"
                            >
                                <Trash2 class="w-3.5 h-3.5" />
                            </button>
                        </div>
                    </div>
                </div>
            </div>
        </div>

        <!-- Program Modal -->
        <div v-if="modalOpen" class="fixed inset-0 z-50 bg-slate-900/60 flex items-center justify-center p-4">
            <div class="bg-white dark:bg-slate-900 border border-slate-200 dark:border-slate-800 rounded-2xl max-w-xl w-full max-h-[90vh] overflow-y-auto p-6 space-y-4 shadow-2xl">
                <div class="flex items-center justify-between border-b border-slate-200 dark:border-slate-800 pb-3">
                    <h3 class="font-extrabold text-slate-900 dark:text-white">{{ editingId ? 'Edit Program' : 'Tambah Program Baru' }}</h3>
                    <button @click="modalOpen = false" class="p-1 rounded-lg text-slate-400 hover:text-slate-700 dark:hover:text-white cursor-pointer">
                        <X class="w-5 h-5" />
                    </button>
                </div>

                <form @submit.prevent="submit" class="space-y-3.5">
                    <div class="grid grid-cols-1 sm:grid-cols-2 gap-3">
                        <div>
                            <label class="block text-xs font-bold text-slate-600 dark:text-slate-300 mb-1">Kode Program</label>
                            <input v-model="form.code" type="text" required placeholder="PRG-XXX" class="w-full px-3 py-2 rounded-xl border border-slate-300 dark:border-slate-700 bg-white dark:bg-slate-800 text-slate-900 dark:text-white text-sm uppercase" />
                            <p v-if="form.errors.code" class="text-xs text-red-600 mt-1">{{ form.errors.code }}</p>
                        </div>
                        <div>
                            <label class="block text-xs font-bold text-slate-600 dark:text-slate-300 mb-1">Kategori Akad</label>
                            <select v-model="form.category_id" required class="w-full px-3 py-2 rounded-xl border border-slate-300 dark:border-slate-700 bg-white dark:bg-slate-800 text-slate-900 dark:text-white text-sm">
                                <option v-for="c in categories" :key="c.id" :value="c.id">{{ c.name }} ({{ c.code }})</option>
                            </select>
                        </div>
                    </div>

                    <div>
                        <label class="block text-xs font-bold text-slate-600 dark:text-slate-300 mb-1">Judul Program</label>
                        <input v-model="form.title" type="text" required class="w-full px-3 py-2 rounded-xl border border-slate-300 dark:border-slate-700 bg-white dark:bg-slate-800 text-slate-900 dark:text-white text-sm" />
                    </div>

                    <div>
                        <label class="block text-xs font-bold text-slate-600 dark:text-slate-300 mb-1">Deskripsi Program</label>
                        <textarea v-model="form.description" rows="4" required class="w-full px-3 py-2 rounded-xl border border-slate-300 dark:border-slate-700 bg-white dark:bg-slate-800 text-slate-900 dark:text-white text-sm"></textarea>
                    </div>

                    <div class="grid grid-cols-1 sm:grid-cols-2 gap-3">
                        <div>
                            <label class="block text-xs font-bold text-slate-600 dark:text-slate-300 mb-1">Target Dana (Rp)</label>
                            <input v-model.number="form.target_amount" type="number" min="0" required class="w-full px-3 py-2 rounded-xl border border-slate-300 dark:border-slate-700 bg-white dark:bg-slate-800 text-slate-900 dark:text-white text-sm font-bold" />
                        </div>
                        <div>
                            <label class="block text-xs font-bold text-slate-600 dark:text-slate-300 mb-1">Status</label>
                            <select v-model="form.status" class="w-full px-3 py-2 rounded-xl border border-slate-300 dark:border-slate-700 bg-white dark:bg-slate-800 text-slate-900 dark:text-white text-sm">
                                <option value="active">Aktif</option>
                                <option value="completed">Selesai</option>
                                <option value="archived">Arsip</option>
                            </select>
                        </div>
                    </div>

                    <div class="grid grid-cols-1 sm:grid-cols-2 gap-3">
                        <div>
                            <label class="block text-xs font-bold text-slate-600 dark:text-slate-300 mb-1">Tanggal Mulai</label>
                            <input v-model="form.start_date" type="date" class="w-full px-3 py-2 rounded-xl border border-slate-300 dark:border-slate-700 bg-white dark:bg-slate-800 text-slate-900 dark:text-white text-sm" />
                        </div>
                        <div>
                            <label class="block text-xs font-bold text-slate-600 dark:text-slate-300 mb-1">Tanggal Selesai</label>
                            <input v-model="form.end_date" type="date" class="w-full px-3 py-2 rounded-xl border border-slate-300 dark:border-slate-700 bg-white dark:bg-slate-800 text-slate-900 dark:text-white text-sm" />
                        </div>
                    </div>

                    <div>
                        <label class="block text-xs font-bold text-slate-600 dark:text-slate-300 mb-1">Foto Program (Opsional, max 2MB)</label>
                        <input type="file" accept="image/*" @change="form.image = $event.target.files[0]" class="text-xs text-slate-600 dark:text-slate-300" />
                    </div>

                    <div class="bg-blue-50/70 dark:bg-slate-800 border border-blue-200 dark:border-slate-700 rounded-xl p-4 space-y-3">
                        <div class="text-xs font-bold text-blue-900 dark:text-sky-300 uppercase tracking-wider">
                            Doa Teks &amp; Voice Doa Otomatis (Setelah Lunas)
                        </div>
                        <div>
                            <label class="block text-xs font-bold text-slate-600 dark:text-slate-300 mb-1">
                                Template Teks Doa Personal
                            </label>
                            <textarea
                                v-model="form.prayer_text_template"
                                rows="3"
                                placeholder="Assalamu'alaikum Bapak/Ibu {nama}, jazakumullahu khairan atas donasi {nominal} untuk {program}..."
                                class="w-full px-3 py-2 rounded-xl border border-slate-300 dark:border-slate-700 bg-white dark:bg-slate-900 text-slate-900 dark:text-white text-xs"
                            ></textarea>
                            <p class="text-[11px] text-slate-500 dark:text-slate-400 mt-1">
                                Variabel otomatis: <code>{nama}</code>, <code>{program}</code>, <code>{nominal}</code>.
                            </p>
                        </div>
                        <div>
                            <label class="block text-xs font-bold text-slate-600 dark:text-slate-300 mb-1">
                                Rekaman Voice Doa (MP3 / OGG / WAV / M4A, max 5MB)
                            </label>
                            <div v-if="existingPrayerVoiceUrl && !form.remove_prayer_voice" class="mb-2 space-y-1.5">
                                <audio :src="existingPrayerVoiceUrl" controls class="w-full h-9"></audio>
                                <label class="inline-flex items-center gap-1.5 text-xs text-red-600 cursor-pointer">
                                    <input v-model="form.remove_prayer_voice" type="checkbox" class="rounded border-slate-300 text-red-600" />
                                    Hapus rekaman audio saat ini
                                </label>
                            </div>
                            <input
                                type="file"
                                accept=".mp3,.ogg,.oga,.wav,.m4a,audio/*"
                                @change="form.prayer_voice = $event.target.files[0]"
                                class="text-xs text-slate-600 dark:text-slate-300"
                            />
                        </div>
                    </div>

                    <label class="flex items-center gap-2 text-sm text-slate-700 dark:text-slate-300 cursor-pointer">
                        <input v-model="form.is_featured" type="checkbox" class="rounded border-slate-300 text-blue-600" />
                        Tampilkan sebagai Program Unggulan (Banner Utama)
                    </label>

                    <div class="flex justify-end gap-2 pt-3 border-t border-slate-200 dark:border-slate-800">
                        <button type="button" @click="modalOpen = false" class="px-4 py-2 rounded-xl bg-slate-100 dark:bg-slate-800 text-slate-700 dark:text-slate-300 text-sm font-semibold cursor-pointer">
                            Batal
                        </button>
                        <button type="submit" :disabled="form.processing" class="px-5 py-2 rounded-xl bg-blue-600 hover:bg-blue-700 text-white text-sm font-bold cursor-pointer">
                            {{ form.processing ? 'Menyimpan...' : 'Simpan Program' }}
                        </button>
                    </div>
                </form>
            </div>
        </div>
    </AdminLayout>
</template>
