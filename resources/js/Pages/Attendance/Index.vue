<script setup>
import { onBeforeUnmount, onMounted, reactive, ref } from 'vue';
import { Link, router, useForm } from '@inertiajs/vue3';
import axios from 'axios';
import AppLayout from '@/Layouts/AppLayout.vue';
import Pagination from '@/Components/Data/Pagination.vue';

const props = defineProps({
    events: { type: Array, default: () => [] },
    activeEventId: { type: Number, default: null },
    selectedEventId: { type: Number, default: null },
    records: { type: Object, default: null },
    rfidCards: { type: Object, default: () => ({ data: [], links: [] }) },
    stats: { type: Object, default: () => ({ registeredCards: 0, pendingCards: 0, todayAttendance: 0 }) },
    deviceConfigured: { type: Boolean, default: false },
    scanEndpoint: { type: String, default: '' },
});

const today = new Date();
const localDate = [
    today.getFullYear(),
    String(today.getMonth() + 1).padStart(2, '0'),
    String(today.getDate()).padStart(2, '0'),
].join('-');
const eventForm = useForm({ name: '', held_on: localDate });
const searchTerms = reactive({});
const searchResults = reactive({});
const selectedJamaahs = reactive({});
const searchErrors = reactive({});
const searchingCardIds = ref([]);
let refreshTimer;

const createEvent = () => {
    eventForm.post(route('attendance.events.store'), {
        preserveScroll: true,
        onSuccess: () => eventForm.reset('name'),
    });
};

const selectEvent = (eventId) => {
    router.get(route('attendance.index'), { event_id: eventId }, {
        preserveScroll: true,
        preserveState: true,
        replace: true,
    });
};

const updateEventStatus = (event) => {
    router.put(route('attendance.events.status', event.id), {
        is_active: !event.is_active,
    }, { preserveScroll: true });
};

const searchJamaahs = async (card) => {
    const query = (searchTerms[card.id] || '').trim();
    if (query.length < 2) {
        searchErrors[card.id] = 'Ketik minimal 2 karakter untuk mencari jamaah.';
        searchResults[card.id] = [];
        return;
    }

    searchingCardIds.value = [...searchingCardIds.value, card.id];
    searchErrors[card.id] = '';
    try {
        const response = await axios.get(route('attendance.jamaah-search'), { params: { q: query } });
        searchResults[card.id] = response.data.jamaahs;
    } catch (error) {
        searchErrors[card.id] = error.response?.data?.message || 'Pencarian jamaah gagal. Coba lagi.';
    } finally {
        searchingCardIds.value = searchingCardIds.value.filter((id) => id !== card.id);
    }
};

const assignCard = (card) => {
    const jamaah = selectedJamaahs[card.id];
    if (!jamaah) return;

    router.post(route('attendance.cards.assign', card.id), { jamaah_id: jamaah.id }, {
        preserveScroll: true,
        onSuccess: () => {
            delete searchTerms[card.id];
            delete searchResults[card.id];
            delete selectedJamaahs[card.id];
        },
    });
};

const updateCardStatus = (card) => {
    router.put(route('attendance.cards.status', card.id), {
        is_active: !card.is_active,
    }, { preserveScroll: true });
};

const refreshAttendance = () => {
    if (document.hidden) return;
    router.reload({
        only: ['events', 'activeEventId', 'selectedEventId', 'records', 'rfidCards', 'stats'],
        preserveScroll: true,
        preserveState: true,
    });
};

onMounted(() => {
    refreshTimer = window.setInterval(refreshAttendance, 10000);
});

onBeforeUnmount(() => {
    window.clearInterval(refreshTimer);
});
</script>

<template>
    <AppLayout title="Sistem Absensi RFID">
        <template #header>
            <h2 class="text-xl font-semibold leading-tight text-gray-800">Sistem Absensi RFID</h2>
        </template>

        <div class="mx-auto max-w-7xl space-y-6">
            <div class="flex justify-end">
                <Link :href="route('attendance.display')" target="_blank" rel="noopener noreferrer" class="rounded-lg bg-slate-900 px-4 py-2 text-sm font-semibold text-white hover:bg-slate-800">
                    Buka layar tampilan
                </Link>
            </div>

            <section class="grid gap-4 sm:grid-cols-3">
                <article class="rounded-xl border border-gray-200 bg-white p-5 shadow-sm">
                    <p class="text-sm text-gray-500">Kehadiran kegiatan aktif</p>
                    <p class="mt-2 text-3xl font-bold text-gray-900">{{ stats.todayAttendance }}</p>
                </article>
                <article class="rounded-xl border border-gray-200 bg-white p-5 shadow-sm">
                    <p class="text-sm text-gray-500">Kartu terdaftar</p>
                    <p class="mt-2 text-3xl font-bold text-gray-900">{{ stats.registeredCards }}</p>
                </article>
                <article class="rounded-xl border border-amber-200 bg-amber-50 p-5 shadow-sm">
                    <p class="text-sm text-amber-900">Kartu menunggu pendaftaran</p>
                    <p class="mt-2 text-3xl font-bold text-amber-950">{{ stats.pendingCards }}</p>
                </article>
            </section>

            <section class="rounded-xl border border-gray-200 bg-white p-5 shadow-sm">
                <div class="flex flex-col gap-3 sm:flex-row sm:items-start sm:justify-between">
                    <div>
                        <h3 class="text-lg font-semibold text-gray-900">Koneksi ESP32</h3>
                        <p class="mt-1 text-sm text-gray-600">
                            {{ deviceConfigured ? 'Token perangkat sudah dikonfigurasi di server.' : 'Token perangkat belum dikonfigurasi di server.' }}
                        </p>
                    </div>
                    <span :class="deviceConfigured ? 'bg-green-100 text-green-800' : 'bg-amber-100 text-amber-800'" class="rounded-full px-3 py-1 text-xs font-semibold">
                        {{ deviceConfigured ? 'Siap menerima koneksi' : 'Perlu konfigurasi' }}
                    </span>
                </div>
                <div class="mt-4 rounded-lg bg-gray-50 p-4 text-sm">
                    <p class="font-medium text-gray-800">Endpoint scan perangkat</p>
                    <code class="mt-1 block break-all text-indigo-700">{{ scanEndpoint }}</code>
                    <p class="mt-3 text-gray-600">
                        ESP32 harus memakai alamat IP komputer server di jaringan Wi-Fi yang sama, bukan
                        <code>localhost</code>. Jalankan Laravel dengan <code>php artisan serve --host=0.0.0.0</code>.
                        Simpan token di <code>.env</code> server dan berkas rahasia lokal ESP32; jangan unggah token ke GitHub.
                    </p>
                </div>
            </section>

            <section class="grid gap-6 lg:grid-cols-[minmax(0,1fr)_minmax(0,1.3fr)]">
                <div class="rounded-xl border border-gray-200 bg-white p-5 shadow-sm">
                    <h3 class="text-lg font-semibold text-gray-900">Buat kegiatan pengajian</h3>
                    <p class="mt-1 text-sm text-gray-600">Kegiatan baru langsung diaktifkan; kegiatan sebelumnya akan ditutup.</p>
                    <form class="mt-4 space-y-4" @submit.prevent="createEvent">
                        <div>
                            <label for="event-name" class="mb-1 block text-sm font-medium text-gray-700">Nama kegiatan</label>
                            <input id="event-name" v-model="eventForm.name" maxlength="150" required class="w-full rounded-lg border-gray-300 text-sm focus:border-indigo-500 focus:ring-indigo-500" placeholder="Contoh: Pengajian rutin mingguan">
                            <p v-if="eventForm.errors.name" class="mt-1 text-sm text-red-600">{{ eventForm.errors.name }}</p>
                        </div>
                        <div>
                            <label for="event-date" class="mb-1 block text-sm font-medium text-gray-700">Tanggal</label>
                            <input id="event-date" v-model="eventForm.held_on" type="date" required class="w-full rounded-lg border-gray-300 text-sm focus:border-indigo-500 focus:ring-indigo-500">
                            <p v-if="eventForm.errors.held_on" class="mt-1 text-sm text-red-600">{{ eventForm.errors.held_on }}</p>
                        </div>
                        <button :disabled="eventForm.processing" class="rounded-lg bg-indigo-600 px-4 py-2 text-sm font-semibold text-white hover:bg-indigo-700 disabled:opacity-50">
                            {{ eventForm.processing ? 'Menyimpan...' : 'Buat & Aktifkan Kegiatan' }}
                        </button>
                    </form>
                </div>

                <div class="rounded-xl border border-gray-200 bg-white p-5 shadow-sm">
                    <div class="flex flex-col gap-3 sm:flex-row sm:items-end sm:justify-between">
                        <div>
                            <h3 class="text-lg font-semibold text-gray-900">Data kehadiran</h3>
                            <p class="mt-1 text-sm text-gray-600">
                                {{ activeEventId ? 'Scan kartu dicatat ke kegiatan yang aktif.' : 'Belum ada kegiatan aktif.' }}
                            </p>
                        </div>
                        <label class="text-sm font-medium text-gray-700">
                            Kegiatan
                            <select :value="selectedEventId || ''" class="mt-1 block w-full rounded-lg border-gray-300 text-sm sm:min-w-56" @change="selectEvent($event.target.value)">
                                <option v-if="!events.length" value="">Belum ada kegiatan</option>
                                <option v-for="event in events" :key="event.id" :value="event.id">
                                    {{ event.held_on_label }} — {{ event.name }}
                                </option>
                            </select>
                        </label>
                    </div>

                    <div class="mt-4 space-y-3">
                        <div v-for="event in events" :key="event.id" class="flex flex-col gap-3 rounded-lg border p-3 sm:flex-row sm:items-center sm:justify-between" :class="event.id === activeEventId ? 'border-green-200 bg-green-50' : 'border-gray-200'">
                            <div>
                                <p class="font-medium text-gray-900">{{ event.name }}</p>
                                <p class="text-sm text-gray-600">{{ event.held_on_label }} · {{ event.attendance_count }} hadir</p>
                            </div>
                            <button class="rounded-md border px-3 py-1.5 text-sm font-medium" :class="event.is_active ? 'border-red-200 text-red-700 hover:bg-red-50' : 'border-indigo-200 text-indigo-700 hover:bg-indigo-50'" @click="updateEventStatus(event)">
                                {{ event.is_active ? 'Tutup kegiatan' : 'Aktifkan kegiatan' }}
                            </button>
                        </div>
                        <p v-if="!events.length" class="rounded-lg bg-gray-50 p-4 text-sm text-gray-600">
                            Belum ada kegiatan. Buat kegiatan agar scan kartu dapat dicatat.
                        </p>
                    </div>

                    <div class="mt-5 overflow-x-auto">
                        <table class="min-w-full divide-y divide-gray-200 text-sm">
                            <thead class="bg-gray-50 text-left text-xs uppercase text-gray-500">
                                <tr>
                                    <th class="px-3 py-2">Jamaah</th>
                                    <th class="px-3 py-2">Kelompok / Desa</th>
                                    <th class="px-3 py-2">Waktu scan</th>
                                </tr>
                            </thead>
                            <tbody class="divide-y divide-gray-100">
                                <tr v-for="record in records?.data || []" :key="record.id">
                                    <td class="whitespace-nowrap px-3 py-3 font-medium text-gray-900">{{ record.nama_lengkap }}</td>
                                    <td class="px-3 py-3 text-gray-600">{{ record.kelompok || '—' }}<span v-if="record.desa"> / {{ record.desa }}</span></td>
                                    <td class="whitespace-nowrap px-3 py-3 text-gray-600">{{ record.scanned_at }}</td>
                                </tr>
                                <tr v-if="!records?.data?.length">
                                    <td colspan="3" class="px-3 py-6 text-center text-gray-500">Belum ada kehadiran pada kegiatan ini.</td>
                                </tr>
                            </tbody>
                        </table>
                        <Pagination v-if="records" :links="records.links" />
                    </div>
                </div>
            </section>

            <section class="rounded-xl border border-gray-200 bg-white p-5 shadow-sm">
                <div class="mb-4">
                    <h3 class="text-lg font-semibold text-gray-900">Pendaftaran & pengelolaan kartu</h3>
                    <p class="mt-1 text-sm text-gray-600">
                        Tempelkan kartu baru ke ESP32. UID yang belum dikenal muncul sebagai menunggu pendaftaran; cari jamaah lalu hubungkan.
                        Setelah terdaftar, scan ulang kartu agar kehadirannya masuk ke kegiatan aktif.
                    </p>
                </div>
                <div class="overflow-x-auto">
                    <table class="min-w-full divide-y divide-gray-200 text-sm">
                        <thead class="bg-gray-50 text-left text-xs uppercase text-gray-500">
                            <tr>
                                <th class="px-3 py-3">UID kartu</th>
                                <th class="px-3 py-3">Status / jamaah</th>
                                <th class="px-3 py-3">Scan terakhir</th>
                                <th class="px-3 py-3">Tindakan</th>
                            </tr>
                        </thead>
                        <tbody class="divide-y divide-gray-100">
                            <tr v-for="card in rfidCards.data" :key="card.id" class="align-top">
                                <td class="whitespace-nowrap px-3 py-4 font-mono text-gray-900">{{ card.uid }}</td>
                                <td class="px-3 py-4">
                                    <template v-if="card.jamaah">
                                        <p class="font-medium text-gray-900">{{ card.jamaah.nama_lengkap }}</p>
                                        <p class="mt-1 text-xs text-gray-500">{{ card.jamaah.kelompok || 'Kelompok tidak tersedia' }}</p>
                                        <span :class="card.is_active ? 'bg-green-100 text-green-800' : 'bg-gray-100 text-gray-700'" class="mt-2 inline-flex rounded-full px-2 py-0.5 text-xs font-medium">
                                            {{ card.is_active ? 'Aktif' : 'Nonaktif' }}
                                        </span>
                                    </template>
                                    <div v-else>
                                        <span class="rounded-full bg-amber-100 px-2 py-0.5 text-xs font-semibold text-amber-900">Menunggu pendaftaran</span>
                                        <div class="mt-3 flex flex-col gap-2 sm:flex-row">
                                            <input v-model="searchTerms[card.id]" class="w-full rounded-lg border-gray-300 text-sm sm:max-w-xs" placeholder="Cari nama jamaah">
                                            <button class="rounded-lg border border-indigo-200 px-3 py-2 text-sm font-medium text-indigo-700 hover:bg-indigo-50 disabled:opacity-50" :disabled="searchingCardIds.includes(card.id)" @click="searchJamaahs(card)">
                                                {{ searchingCardIds.includes(card.id) ? 'Mencari...' : 'Cari' }}
                                            </button>
                                        </div>
                                        <p v-if="searchErrors[card.id]" class="mt-1 text-xs text-red-600">{{ searchErrors[card.id] }}</p>
                                        <ul v-if="searchResults[card.id]?.length" class="mt-2 max-h-40 space-y-1 overflow-y-auto rounded-lg border border-gray-200 p-2">
                                            <li v-for="jamaah in searchResults[card.id]" :key="jamaah.id">
                                                <button class="w-full rounded px-2 py-1.5 text-left hover:bg-indigo-50" :class="selectedJamaahs[card.id]?.id === jamaah.id ? 'bg-indigo-50 ring-1 ring-indigo-300' : ''" @click="selectedJamaahs[card.id] = jamaah">
                                                    <span class="block font-medium text-gray-900">{{ jamaah.nama_lengkap }}</span>
                                                    <span class="block text-xs text-gray-500">{{ jamaah.kelompok || '—' }}<span v-if="jamaah.desa"> / {{ jamaah.desa }}</span></span>
                                                </button>
                                            </li>
                                        </ul>
                                        <p v-else-if="searchResults[card.id]" class="mt-2 text-xs text-gray-500">Tidak ada jamaah yang cocok.</p>
                                        <button v-if="selectedJamaahs[card.id]" class="mt-2 rounded-lg bg-indigo-600 px-3 py-2 text-xs font-semibold text-white hover:bg-indigo-700" @click="assignCard(card)">
                                            Daftarkan ke {{ selectedJamaahs[card.id].nama_lengkap }}
                                        </button>
                                    </div>
                                </td>
                                <td class="whitespace-nowrap px-3 py-4 text-gray-600">{{ card.last_scanned_at || 'Belum pernah' }}</td>
                                <td class="whitespace-nowrap px-3 py-4">
                                    <button v-if="card.jamaah" class="text-sm font-medium" :class="card.is_active ? 'text-red-600 hover:text-red-800' : 'text-green-700 hover:text-green-900'" @click="updateCardStatus(card)">
                                        {{ card.is_active ? 'Nonaktifkan' : 'Aktifkan' }}
                                    </button>
                                </td>
                            </tr>
                            <tr v-if="!rfidCards.data.length">
                                <td colspan="4" class="px-3 py-8 text-center text-gray-500">Belum ada kartu yang dipindai.</td>
                            </tr>
                        </tbody>
                    </table>
                    <Pagination :links="rfidCards.links" />
                </div>
            </section>
        </div>
    </AppLayout>
</template>
