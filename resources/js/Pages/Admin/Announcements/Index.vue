<script setup>
import { ref } from 'vue';
import { Head, Link, router, useForm } from '@inertiajs/vue3';
import AdminLayout from '@/Layouts/AdminLayout.vue';
import { Plus, Pencil, Trash2, X, Bell, Send, ExternalLink, Newspaper, CalendarClock } from 'lucide-vue-next';

const props = defineProps({
    announcements: Array,
    programs: Array,
    donorCategories: {
        type: Array,
        default: () => [],
    },
});

const modalOpen = ref(false);
const editingId = ref(null);
const existingImageUrl = ref(null);

const categoryOptions = ['Pengumuman', 'Kabar Penyaluran', 'Kajian', 'Darurat Bencana', 'Ramadan'];
const weekDays = [
    { value: 0, label: 'Ahad (Minggu)' },
    { value: 1, label: 'Senin' },
    { value: 2, label: 'Selasa' },
    { value: 3, label: 'Rabu' },
    { value: 4, label: 'Kamis' },
    { value: 5, label: 'Jumat' },
    { value: 6, label: 'Sabtu' },
];

const form = useForm({
    title: '',
    category: 'Pengumuman',
    excerpt: '',
    content: '',
    cta_label: '',
    cta_url: '',
    is_published: true,
    schedule_mode: 'none',
    scheduled_at: '',
    recurrence_type: 'weekly',
    recurrence_day: 5,
    recurrence_time: '06:30',
    broadcast_channels: ['push'],
    broadcast_target_group: 'all',
    broadcast_donor_category_id: '',
    is_schedule_active: true,
    image: null,
    remove_image: false,
});

function defaultDateTimeWib() {
    const dt = new Date(Date.now() + 3600 * 1000);
    const pad = (n) => String(n).padStart(2, '0');
    return `${dt.getFullYear()}-${pad(dt.getMonth() + 1)}-${pad(dt.getDate())}T${pad(dt.getHours())}:${pad(dt.getMinutes())}`;
}

function openCreate() {
    editingId.value = null;
    existingImageUrl.value = null;
    form.reset();
    form.category = 'Pengumuman';
    form.is_published = true;
    form.schedule_mode = 'none';
    form.scheduled_at = defaultDateTimeWib();
    form.recurrence_type = 'weekly';
    form.recurrence_day = 5;
    form.recurrence_time = '06:30';
    form.broadcast_channels = ['push'];
    form.broadcast_target_group = 'all';
    form.broadcast_donor_category_id = '';
    form.is_schedule_active = true;
    modalOpen.value = true;
}

function openEdit(a) {
    editingId.value = a.id;
    existingImageUrl.value = a.image_url || null;
    form.title = a.title;
    form.category = a.category;
    form.excerpt = a.excerpt;
    form.content = a.content;
    form.cta_label = a.cta_label || '';
    form.cta_url = a.cta_url || '';
    form.is_published = a.is_published;
    form.schedule_mode = a.schedule_mode === 'now' ? 'none' : (a.schedule_mode || 'none');
    form.scheduled_at = a.scheduled_at || defaultDateTimeWib();
    form.recurrence_type = a.recurrence_type || 'weekly';
    form.recurrence_day = a.recurrence_day ?? 5;
    form.recurrence_time = a.recurrence_time || '06:30';
    form.broadcast_channels = Array.isArray(a.broadcast_channels) && a.broadcast_channels.length
        ? [...a.broadcast_channels]
        : ['push'];
    form.broadcast_target_group = a.broadcast_target_group || 'all';
    form.broadcast_donor_category_id = a.broadcast_donor_category_id || '';
    form.is_schedule_active = a.is_schedule_active ?? true;
    form.image = null;
    form.remove_image = false;
    modalOpen.value = true;
}

function toggleChannel(channel) {
    const idx = form.broadcast_channels.indexOf(channel);
    if (idx === -1) {
        form.broadcast_channels.push(channel);
    } else if (form.broadcast_channels.length > 1) {
        form.broadcast_channels.splice(idx, 1);
    }
}

function onSelectProgramCta(e) {
    const slug = e.target.value;
    if (!slug) return;
    form.cta_url = `/program/${slug}`;
    if (!form.cta_label) {
        form.cta_label = 'Donasi Sekarang';
    }
}

function submit() {
    if (editingId.value) {
        form.transform((data) => ({ ...data, _method: 'put' }))
            .post(route('admin.infos.update', editingId.value), {
                forceFormData: true,
                onSuccess: () => {
                    modalOpen.value = false;
                },
            });
    } else {
        form.post(route('admin.infos.store'), {
            forceFormData: true,
            onSuccess: () => {
                modalOpen.value = false;
            },
        });
    }
}

function deleteInfo(a) {
    if (confirm(`Hapus info "${a.title}"?`)) {
        router.delete(route('admin.infos.destroy', a.id));
    }
}

function pushNow(a) {
    router.post(route('admin.infos.broadcast-push', a.id), { target_group: a.broadcast_target_group || 'all' }, { preserveScroll: true });
}

function waNow(a) {
    router.post(route('admin.infos.broadcast-wa', a.id), {}, { preserveScroll: true });
}
</script>

<template>
    <Head title="Info & Broadcast Terjadwal" />
    <AdminLayout>
        <template #header>Info, Kabar &amp; Broadcast Terjadwal</template>

        <div class="flex flex-wrap justify-between items-center gap-3">
            <p class="text-sm text-slate-600 dark:text-slate-400">
                Buat halaman info fleksibel dengan gambar banner, atur jadwal sekali kirim atau rutin (misal tiap Jumat), dan kirim ke Web Push &amp; WhatsApp.
            </p>
            <button
                type="button"
                @click="openCreate"
                class="inline-flex items-center gap-1.5 px-4 py-2.5 rounded-xl bg-blue-600 hover:bg-blue-700 text-white text-sm font-bold shadow-xs cursor-pointer"
            >
                <Plus class="w-4 h-4" />
                Buat Info Baru
            </button>
        </div>

        <div v-if="announcements.length === 0" class="bg-white dark:bg-slate-900 rounded-2xl border border-slate-200 dark:border-slate-800 p-12 text-center space-y-2">
            <Newspaper class="w-10 h-10 text-slate-300 dark:text-slate-600 mx-auto" />
            <p class="text-sm text-slate-500 dark:text-slate-400">Belum ada info atau pengumuman yang dibuat.</p>
        </div>

        <div v-else class="grid grid-cols-1 md:grid-cols-2 gap-4">
            <div
                v-for="a in announcements"
                :key="a.id"
                class="bg-white dark:bg-slate-900 rounded-2xl border border-slate-200 dark:border-slate-800 overflow-hidden shadow-xs flex flex-col justify-between"
            >
                <div class="flex gap-4 p-4">
                    <div class="w-24 h-24 rounded-xl overflow-hidden shrink-0 bg-blue-50 dark:bg-slate-800">
                        <img
                            :src="a.image_url || '/images/hero-santri.jpg'"
                            :alt="a.title"
                            class="w-full h-full object-cover"
                        />
                    </div>
                    <div class="flex-1 min-w-0 space-y-1.5">
                        <div class="flex items-center justify-between gap-2">
                            <span class="text-[10px] font-bold px-2 py-0.5 rounded-full bg-blue-50 dark:bg-blue-950 text-blue-700 dark:text-sky-300">
                                {{ a.category }}
                            </span>
                            <span
                                :class="[
                                    'text-[10px] font-bold px-2 py-0.5 rounded-full uppercase',
                                    a.is_published
                                        ? 'bg-emerald-100 dark:bg-emerald-950 text-emerald-700 dark:text-emerald-300'
                                        : 'bg-amber-100 dark:bg-amber-950 text-amber-700 dark:text-amber-300',
                                ]"
                            >
                                {{ a.is_published ? 'Terbit' : 'Draft' }}
                            </span>
                        </div>
                        <h3 class="font-bold text-sm sm:text-base text-slate-900 dark:text-white line-clamp-1">{{ a.title }}</h3>
                        <p class="text-xs text-slate-500 dark:text-slate-400 line-clamp-2">{{ a.excerpt }}</p>

                        <div v-if="a.schedule_summary" class="inline-flex items-center gap-1 text-[11px] font-bold px-2.5 py-0.5 rounded-full bg-amber-50 dark:bg-amber-950/60 text-amber-800 dark:text-amber-300 border border-amber-200 dark:border-amber-800">
                            <CalendarClock class="w-3 h-3" />
                            {{ a.schedule_summary }}
                        </div>

                        <div class="text-[10px] text-slate-400 space-y-0.5">
                            <div v-if="a.broadcast_donor_category_name" class="font-bold text-emerald-600 dark:text-emerald-400">
                                Target WA: Kategori {{ a.broadcast_donor_category_name }}
                            </div>
                            <span v-if="a.last_pushed_at">Push terakhir: {{ a.last_pushed_at }}</span>
                            <span v-else>Belum pernah di-push</span>
                        </div>
                    </div>
                </div>

                <div class="px-4 py-3 bg-slate-50 dark:bg-slate-800/60 border-t border-slate-100 dark:border-slate-800 flex flex-wrap items-center justify-between gap-2">
                    <div class="flex flex-wrap gap-1.5">
                        <button
                            v-if="a.is_published"
                            type="button"
                            @click="pushNow(a)"
                            class="inline-flex items-center gap-1 px-2.5 py-1.5 rounded-lg bg-blue-600 hover:bg-blue-700 text-white text-xs font-bold cursor-pointer"
                        >
                            <Bell class="w-3.5 h-3.5" />
                            Push Notif
                        </button>
                        <button
                            v-if="a.is_published"
                            type="button"
                            @click="waNow(a)"
                            class="inline-flex items-center gap-1 px-2.5 py-1.5 rounded-lg bg-emerald-600 hover:bg-emerald-700 text-white text-xs font-bold cursor-pointer"
                        >
                            <Send class="w-3.5 h-3.5" />
                            Kirim WA
                        </button>
                        <Link
                            v-if="a.is_published"
                            :href="route('public.infos.show', a.slug)"
                            target="_blank"
                            class="inline-flex items-center gap-1 px-2.5 py-1.5 rounded-lg bg-white dark:bg-slate-800 border border-slate-200 dark:border-slate-700 text-slate-700 dark:text-slate-200 text-xs font-semibold"
                        >
                            <ExternalLink class="w-3 h-3" />
                            Lihat
                        </Link>
                    </div>
                    <div class="flex gap-1.5">
                        <button type="button" @click="openEdit(a)" class="p-1.5 rounded-lg bg-slate-200/70 dark:bg-slate-700 text-slate-700 dark:text-slate-200 cursor-pointer">
                            <Pencil class="w-3.5 h-3.5" />
                        </button>
                        <button type="button" @click="deleteInfo(a)" class="p-1.5 rounded-lg bg-red-50 dark:bg-red-950/60 text-red-600 dark:text-red-400 cursor-pointer">
                            <Trash2 class="w-3.5 h-3.5" />
                        </button>
                    </div>
                </div>
            </div>
        </div>

        <!-- Fixed Header/Footer Scrollable Modal (Zero Clipping) -->
        <div v-if="modalOpen" class="fixed inset-0 z-50 bg-slate-900/60 flex items-center justify-center p-4">
            <div class="bg-white dark:bg-slate-900 border border-slate-200 dark:border-slate-800 rounded-2xl max-w-2xl w-full max-h-[90vh] flex flex-col shadow-2xl overflow-hidden">
                <!-- Modal Header -->
                <div class="px-6 py-4 border-b border-slate-200 dark:border-slate-800 flex items-center justify-between shrink-0">
                    <h3 class="font-extrabold text-slate-900 dark:text-white">
                        {{ editingId ? 'Edit Info & Jadwal Broadcast' : 'Buat Info & Broadcast Baru' }}
                    </h3>
                    <button type="button" @click="modalOpen = false" class="p-1 text-slate-400 hover:text-slate-700 dark:hover:text-white cursor-pointer">
                        <X class="w-5 h-5" />
                    </button>
                </div>

                <!-- Scrollable Form Body -->
                <form id="announcement-form" @submit.prevent="submit" class="p-6 overflow-y-auto flex-1 space-y-4">
                    <div class="grid grid-cols-1 sm:grid-cols-3 gap-3">
                        <div class="sm:col-span-2">
                            <label class="block text-xs font-bold text-slate-600 dark:text-slate-300 mb-1">Judul Info / Pengumuman</label>
                            <input v-model="form.title" type="text" required class="w-full px-3 py-2 rounded-xl border border-slate-300 dark:border-slate-700 bg-white dark:bg-slate-800 text-slate-900 dark:text-white text-sm" />
                        </div>
                        <div>
                            <label class="block text-xs font-bold text-slate-600 dark:text-slate-300 mb-1">Kategori</label>
                            <select v-model="form.category" class="w-full px-3 py-2 rounded-xl border border-slate-300 dark:border-slate-700 bg-white dark:bg-slate-800 text-slate-900 dark:text-white text-sm">
                                <option v-for="cat in categoryOptions" :key="cat" :value="cat">{{ cat }}</option>
                            </select>
                        </div>
                    </div>

                    <div>
                        <label class="block text-xs font-bold text-slate-600 dark:text-slate-300 mb-1">Ringkasan Singkat (Tampil di Push Notif &amp; Kartu)</label>
                        <input v-model="form.excerpt" type="text" maxlength="300" required placeholder="Maksimal 300 karakter..." class="w-full px-3 py-2 rounded-xl border border-slate-300 dark:border-slate-700 bg-white dark:bg-slate-800 text-slate-900 dark:text-white text-sm" />
                    </div>

                    <div>
                        <label class="block text-xs font-bold text-slate-600 dark:text-slate-300 mb-1">Isi Artikel / Pengumuman Lengkap</label>
                        <textarea v-model="form.content" rows="4" required class="w-full px-3 py-2 rounded-xl border border-slate-300 dark:border-slate-700 bg-white dark:bg-slate-800 text-slate-900 dark:text-white text-sm"></textarea>
                    </div>

                    <div>
                        <label class="block text-xs font-bold text-slate-600 dark:text-slate-300 mb-1">Gambar Banner (Tampil di Halaman Info &amp; Push Notif, max 2MB)</label>
                        <div v-if="existingImageUrl && !form.remove_image" class="mb-2 space-y-1.5">
                            <img :src="existingImageUrl" alt="Banner" class="h-28 rounded-xl object-cover border border-slate-200 dark:border-slate-700" />
                            <label class="inline-flex items-center gap-1.5 text-xs text-red-600 cursor-pointer">
                                <input v-model="form.remove_image" type="checkbox" class="rounded border-slate-300 text-red-600" />
                                Hapus gambar saat ini
                            </label>
                        </div>
                        <input type="file" accept="image/*" @change="form.image = $event.target.files[0]" class="text-xs text-slate-600 dark:text-slate-300" />
                    </div>

                    <div class="bg-slate-50 dark:bg-slate-800/70 rounded-xl p-3.5 space-y-2.5 border border-slate-200 dark:border-slate-700">
                        <div class="text-xs font-bold text-slate-700 dark:text-slate-200">Tombol Aksi Opsional di Halaman Info (Misal Arahkan ke Donasi)</div>
                        <div class="grid grid-cols-1 sm:grid-cols-3 gap-2.5">
                            <select @change="onSelectProgramCta" class="px-3 py-2 rounded-xl border border-slate-300 dark:border-slate-700 bg-white dark:bg-slate-900 text-slate-900 dark:text-white text-xs">
                                <option value="">-- Pilih Program --</option>
                                <option v-for="p in programs" :key="p.id" :value="p.slug">{{ p.title }}</option>
                            </select>
                            <input v-model="form.cta_label" type="text" placeholder="Label Tombol (mis. Donasi)" class="px-3 py-2 rounded-xl border border-slate-300 dark:border-slate-700 bg-white dark:bg-slate-900 text-slate-900 dark:text-white text-xs" />
                            <input v-model="form.cta_url" type="text" placeholder="URL (/program/...)" class="px-3 py-2 rounded-xl border border-slate-300 dark:border-slate-700 bg-white dark:bg-slate-900 text-slate-900 dark:text-white text-xs font-mono" />
                        </div>
                    </div>

                    <label class="flex items-center gap-2 text-sm font-medium text-slate-700 dark:text-slate-300 cursor-pointer">
                        <input v-model="form.is_published" type="checkbox" class="rounded border-slate-300 text-blue-600" />
                        Publikasikan info ini ke halaman publik (/info)
                    </label>

                    <!-- Scheduling Section -->
                    <div v-if="form.is_published" class="bg-blue-50/70 dark:bg-slate-800 border border-blue-200 dark:border-slate-700 rounded-2xl p-4 space-y-3.5">
                        <div class="flex items-center gap-2 text-xs font-extrabold uppercase tracking-wider text-blue-900 dark:text-sky-300">
                            <CalendarClock class="w-4 h-4" />
                            Jadwal Pengiriman Broadcast
                        </div>

                        <div class="grid grid-cols-2 sm:grid-cols-4 gap-2">
                            <button
                                v-for="opt in [
                                    { id: 'none', label: 'Tanpa Jadwal' },
                                    { id: 'now', label: 'Kirim Sekarang' },
                                    { id: 'once', label: 'Sekali Kirim' },
                                    { id: 'recurring', label: 'Rutin Berkala' },
                                ]"
                                :key="opt.id"
                                type="button"
                                @click="form.schedule_mode = opt.id"
                                :class="[
                                    'py-2 px-2.5 rounded-xl border text-xs font-bold cursor-pointer transition',
                                    form.schedule_mode === opt.id
                                        ? 'bg-blue-600 text-white border-blue-600 shadow-xs'
                                        : 'bg-white dark:bg-slate-900 text-slate-700 dark:text-slate-300 border-slate-200 dark:border-slate-700',
                                ]"
                            >
                                {{ opt.label }}
                            </button>
                        </div>

                        <!-- One-Time Schedule -->
                        <div v-if="form.schedule_mode === 'once'">
                            <label class="block text-xs font-bold text-slate-600 dark:text-slate-300 mb-1">Tanggal &amp; Jam Pengiriman (WIB)</label>
                            <input
                                v-model="form.scheduled_at"
                                type="datetime-local"
                                required
                                class="w-full sm:w-72 px-3 py-2 rounded-xl border border-slate-300 dark:border-slate-700 bg-white dark:bg-slate-900 text-slate-900 dark:text-white text-sm"
                            />
                        </div>

                        <!-- Recurring Schedule -->
                        <div v-if="form.schedule_mode === 'recurring'" class="space-y-3">
                            <div class="grid grid-cols-1 sm:grid-cols-3 gap-3">
                                <div>
                                    <label class="block text-xs font-bold text-slate-600 dark:text-slate-300 mb-1">Frekuensi</label>
                                    <select v-model="form.recurrence_type" class="w-full px-3 py-2 rounded-xl border border-slate-300 dark:border-slate-700 bg-white dark:bg-slate-900 text-slate-900 dark:text-white text-xs font-semibold">
                                        <option value="daily">Setiap Hari</option>
                                        <option value="weekly">Mingguan (Pilih Hari)</option>
                                        <option value="monthly">Bulanan (Pilih Tanggal)</option>
                                    </select>
                                </div>

                                <div v-if="form.recurrence_type === 'weekly'">
                                    <label class="block text-xs font-bold text-slate-600 dark:text-slate-300 mb-1">Hari Pengiriman</label>
                                    <select v-model.number="form.recurrence_day" class="w-full px-3 py-2 rounded-xl border border-slate-300 dark:border-slate-700 bg-white dark:bg-slate-900 text-slate-900 dark:text-white text-xs font-semibold">
                                        <option v-for="d in weekDays" :key="d.value" :value="d.value">{{ d.label }}</option>
                                    </select>
                                </div>

                                <div v-else-if="form.recurrence_type === 'monthly'">
                                    <label class="block text-xs font-bold text-slate-600 dark:text-slate-300 mb-1">Tanggal (1–31)</label>
                                    <input v-model.number="form.recurrence_day" type="number" min="1" max="31" class="w-full px-3 py-2 rounded-xl border border-slate-300 dark:border-slate-700 bg-white dark:bg-slate-900 text-slate-900 dark:text-white text-xs font-semibold" />
                                </div>

                                <div>
                                    <label class="block text-xs font-bold text-slate-600 dark:text-slate-300 mb-1">Jam Kirim (WIB)</label>
                                    <input v-model="form.recurrence_time" type="time" required class="w-full px-3 py-2 rounded-xl border border-slate-300 dark:border-slate-700 bg-white dark:bg-slate-900 text-slate-900 dark:text-white text-xs font-semibold" />
                                </div>
                            </div>

                            <label class="flex items-center gap-2 text-xs font-semibold text-slate-700 dark:text-slate-300 cursor-pointer">
                                <input v-model="form.is_schedule_active" type="checkbox" class="rounded border-slate-300 text-blue-600" />
                                Aktifkan jadwal rutin ini
                            </label>
                        </div>

                        <!-- Channels & Target -->
                        <div v-if="form.schedule_mode !== 'none'" class="pt-2 border-t border-blue-200/70 dark:border-slate-700 space-y-2.5">
                            <div class="flex flex-wrap items-center justify-between gap-3">
                                <div class="flex flex-wrap items-center gap-3">
                                    <span class="text-xs font-bold text-slate-600 dark:text-slate-300">Kanal:</span>
                                    <label class="inline-flex items-center gap-1.5 text-xs font-semibold text-slate-700 dark:text-slate-200 cursor-pointer">
                                        <input
                                            type="checkbox"
                                            :checked="form.broadcast_channels.includes('push')"
                                            @change="toggleChannel('push')"
                                            class="rounded border-slate-300 text-blue-600"
                                        />
                                        Push Notif Web/PWA
                                    </label>
                                    <label class="inline-flex items-center gap-1.5 text-xs font-semibold text-slate-700 dark:text-slate-200 cursor-pointer">
                                        <input
                                            type="checkbox"
                                            :checked="form.broadcast_channels.includes('whatsapp')"
                                            @change="toggleChannel('whatsapp')"
                                            class="rounded border-slate-300 text-blue-600"
                                        />
                                        WhatsApp
                                    </label>
                                </div>

                                <select v-model="form.broadcast_target_group" class="px-3 py-1.5 rounded-lg border border-slate-300 dark:border-slate-700 bg-white dark:bg-slate-900 text-slate-900 dark:text-white text-xs">
                                    <option value="all">Push: Semua Perangkat</option>
                                    <option value="donor">Push: Hanya Donatur</option>
                                    <option value="admin">Push: Hanya Admin</option>
                                </select>
                            </div>

                            <div v-if="form.broadcast_channels.includes('whatsapp')" class="flex flex-col sm:flex-row sm:items-center gap-2 bg-emerald-50/70 dark:bg-emerald-950/30 border border-emerald-200 dark:border-emerald-900 rounded-xl p-2.5">
                                <span class="text-xs font-bold text-emerald-800 dark:text-emerald-300 shrink-0">Target WhatsApp:</span>
                                <select
                                    v-model="form.broadcast_donor_category_id"
                                    class="flex-1 px-3 py-1.5 rounded-lg border border-emerald-300 dark:border-emerald-800 bg-white dark:bg-slate-900 text-slate-900 dark:text-white text-xs font-semibold"
                                >
                                    <option value="">Grup WhatsApp Lembaga (Default)</option>
                                    <option v-for="cat in donorCategories" :key="cat.id" :value="cat.id">
                                        Kategori: {{ cat.name }} ({{ cat.donors_count }} kontak)
                                    </option>
                                </select>
                            </div>
                        </div>
                    </div>
                </form>

                <!-- Fixed Modal Footer -->
                <div class="px-6 py-3.5 border-t border-slate-200 dark:border-slate-800 bg-slate-50 dark:bg-slate-800/60 flex justify-end gap-2 shrink-0">
                    <button type="button" @click="modalOpen = false" class="px-4 py-2 rounded-xl bg-white dark:bg-slate-800 border border-slate-200 dark:border-slate-700 text-slate-700 dark:text-slate-300 text-sm font-semibold cursor-pointer">
                        Batal
                    </button>
                    <button form="announcement-form" type="submit" :disabled="form.processing" class="px-5 py-2 rounded-xl bg-blue-600 hover:bg-blue-700 text-white text-sm font-bold cursor-pointer">
                        {{ form.processing ? 'Menyimpan...' : 'Simpan Info' }}
                    </button>
                </div>
            </div>
        </div>
    </AdminLayout>
</template>
