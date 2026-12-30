<script setup>
import { onBeforeUnmount, onMounted, ref } from 'vue';
import { Head, Link } from '@inertiajs/vue3';
import axios from 'axios';

const props = defineProps({
    initialData: {
        type: Object,
        default: () => ({ event: null, attendance_count: 0, latest: null, latest_scan: null, recent: [] }),
    },
});

const data = ref(props.initialData);
const isDark = ref(true);
const scanNotice = ref(null);
const connectionError = ref('');
const fullscreenError = ref('');
let knownEventId = props.initialData.event?.id ?? null;
let knownLatestScanId = props.initialData.latest_scan?.id ?? null;
let refreshTimer;
let greetingTimer;

const refreshDisplay = async () => {
    try {
        const response = await axios.get(route('attendance.display-data'));
        const nextData = response.data;
        const nextEventId = nextData.event?.id ?? null;

        if (nextEventId !== knownEventId) {
            knownEventId = nextEventId;
            knownLatestScanId = nextData.latest_scan?.id ?? null;
            scanNotice.value = null;
            window.clearTimeout(greetingTimer);
        } else if (nextData.latest_scan && nextData.latest_scan.id !== knownLatestScanId) {
            knownLatestScanId = nextData.latest_scan.id;
            scanNotice.value = nextData.latest_scan;
            window.clearTimeout(greetingTimer);
            greetingTimer = window.setTimeout(() => {
                scanNotice.value = null;
            }, 8000);
        }

        data.value = nextData;
        connectionError.value = '';
    } catch {
        connectionError.value = 'Koneksi terputus. Layar akan mencoba terhubung kembali.';
    }
};

const toggleFullscreen = async () => {
    fullscreenError.value = '';
    try {
        if (document.fullscreenElement) {
            await document.exitFullscreen();
        } else {
            await document.documentElement.requestFullscreen();
        }
    } catch {
        fullscreenError.value = 'Mode layar penuh tidak dapat diaktifkan di browser ini.';
    }
};

const toggleTheme = () => {
    isDark.value = !isDark.value;
    window.localStorage.setItem('attendance-display-theme', isDark.value ? 'dark' : 'light');
};

onMounted(() => {
    isDark.value = window.localStorage.getItem('attendance-display-theme') !== 'light';
    refreshDisplay();
    refreshTimer = window.setInterval(refreshDisplay, 2500);
});

onBeforeUnmount(() => {
    window.clearInterval(refreshTimer);
    window.clearTimeout(greetingTimer);
});
</script>

<template>
    <Head title="Layar Absensi Pengajian" />

    <main class="min-h-screen overflow-hidden transition-colors duration-300" :class="isDark ? 'bg-slate-950 text-white' : 'bg-slate-100 text-slate-900'">
        <div class="mx-auto flex min-h-screen max-w-7xl flex-col px-5 py-5 sm:px-10 sm:py-8">
            <header class="flex items-center justify-between gap-4">
                <div>
                    <p class="text-xs font-bold uppercase tracking-[0.3em]" :class="isDark ? 'text-emerald-300' : 'text-emerald-700'">SI-JEMAAH</p>
                    <p class="mt-1 text-sm" :class="isDark ? 'text-slate-400' : 'text-slate-600'">Layar Absensi Pengajian</p>
                </div>
                <div class="flex items-center gap-3">
                    <button
                        type="button"
                        class="rounded-xl px-4 py-2 text-sm font-semibold transition-colors"
                        :class="isDark ? 'bg-slate-800 text-slate-100 hover:bg-slate-700' : 'bg-white text-slate-800 shadow-sm hover:bg-slate-200'"
                        :aria-label="isDark ? 'Aktifkan mode terang' : 'Aktifkan mode gelap'"
                        @click="toggleTheme"
                    >
                        {{ isDark ? 'Mode terang' : 'Mode gelap' }}
                    </button>
                    <Link :href="route('attendance.index')" class="hidden rounded-xl border px-4 py-2 text-sm font-medium transition-colors sm:inline-flex" :class="isDark ? 'border-slate-700 text-slate-300 hover:bg-slate-800' : 'border-slate-300 text-slate-700 hover:bg-white'">
                        Kembali ke admin
                    </Link>
                    <button class="rounded-xl bg-emerald-400 px-4 py-2 text-sm font-bold text-slate-950 hover:bg-emerald-300" @click="toggleFullscreen">
                        Layar penuh
                    </button>
                </div>
            </header>

            <div v-if="connectionError" role="status" class="mt-5 rounded-xl border px-4 py-3 text-center text-sm" :class="isDark ? 'border-red-400/30 bg-red-400/10 text-red-200' : 'border-red-200 bg-red-50 text-red-700'">
                {{ connectionError }}
            </div>
            <div v-if="fullscreenError" role="alert" class="mt-3 rounded-xl border px-4 py-3 text-center text-sm" :class="isDark ? 'border-amber-400/30 bg-amber-400/10 text-amber-100' : 'border-amber-200 bg-amber-50 text-amber-800'">
                {{ fullscreenError }}
            </div>

            <section class="grid flex-1 items-center gap-8 py-10 lg:grid-cols-[1.4fr_0.8fr]">
                <div class="text-center lg:text-left">
                    <template v-if="data.event">
                        <p class="text-sm font-bold uppercase tracking-[0.25em]" :class="isDark ? 'text-emerald-300' : 'text-emerald-700'">
                            {{ data.event.held_on }}
                        </p>
                        <h1 class="mt-3 text-3xl font-black leading-tight sm:text-5xl" :class="isDark ? 'text-white' : 'text-slate-900'">
                            {{ data.event.name }}
                        </h1>

                        <Transition
                            enter-active-class="transition duration-300 ease-out"
                            enter-from-class="translate-y-3 opacity-0"
                            enter-to-class="translate-y-0 opacity-100"
                            leave-active-class="transition duration-500 ease-in"
                            leave-from-class="opacity-100"
                            leave-to-class="opacity-0"
                        >
                            <div v-if="scanNotice" :key="scanNotice.id" class="mt-9 rounded-3xl border p-6 sm:p-8" :class="scanNotice.status === 'already_recorded' ? (isDark ? 'border-amber-300/30 bg-amber-300/10' : 'border-amber-200 bg-amber-50') : (isDark ? 'border-emerald-300/30 bg-emerald-300/10' : 'border-emerald-200 bg-emerald-50')" role="status" aria-live="polite">
                                <template v-if="scanNotice.status === 'already_recorded'">
                                    <p class="text-sm font-bold uppercase tracking-[0.2em]" :class="isDark ? 'text-amber-300' : 'text-amber-700'">Pemberitahuan absensi</p>
                                    <p class="mt-3 text-3xl font-black sm:text-5xl" :class="isDark ? 'text-white' : 'text-slate-900'">Maaf, {{ scanNotice.display_name }}, kamu sudah absen.</p>
                                    <p class="mt-3 text-base sm:text-lg" :class="isDark ? 'text-amber-100' : 'text-amber-800'">Kehadiranmu sudah tercatat untuk kegiatan ini.</p>
                                </template>
                                <template v-else>
                                    <p class="text-sm font-bold uppercase tracking-[0.2em]" :class="isDark ? 'text-emerald-300' : 'text-emerald-700'">Absensi berhasil</p>
                                    <p class="mt-3 text-3xl font-black sm:text-5xl" :class="isDark ? 'text-white' : 'text-slate-900'">Selamat datang, {{ scanNotice.display_name }}!</p>
                                    <p class="mt-3 text-base sm:text-lg" :class="isDark ? 'text-emerald-100' : 'text-emerald-800'">Semoga pengajian hari ini membawa manfaat.</p>
                                </template>
                            </div>
                        </Transition>

                        <div v-if="!scanNotice" class="mt-9">
                            <p class="text-3xl font-bold sm:text-5xl" :class="isDark ? 'text-white' : 'text-slate-900'">Selamat datang</p>
                            <p class="mt-3 text-lg sm:text-2xl" :class="isDark ? 'text-slate-300' : 'text-slate-600'">Silakan tempelkan kartu untuk mengisi kehadiran.</p>
                        </div>
                    </template>
                    <div v-else class="rounded-3xl border p-8 sm:p-12" :class="isDark ? 'border-slate-800 bg-slate-900/70' : 'border-slate-200 bg-white shadow-sm'">
                        <p class="text-2xl font-bold sm:text-4xl" :class="isDark ? 'text-white' : 'text-slate-900'">Belum ada kegiatan aktif</p>
                        <p class="mt-4 text-base sm:text-xl" :class="isDark ? 'text-slate-300' : 'text-slate-600'">Minta Super Admin mengaktifkan kegiatan pengajian terlebih dahulu.</p>
                    </div>
                </div>

                <aside class="mx-auto w-full max-w-md rounded-3xl border p-6 shadow-2xl sm:p-8" :class="isDark ? 'border-slate-800 bg-slate-900/80 shadow-black/20' : 'border-slate-200 bg-white shadow-slate-300/40'">
                    <p class="text-sm font-bold uppercase tracking-[0.2em]" :class="isDark ? 'text-slate-400' : 'text-slate-500'">Jumlah hadir</p>
                    <p class="mt-2 text-7xl font-black tabular-nums sm:text-8xl" :class="isDark ? 'text-emerald-300' : 'text-emerald-700'">{{ data.attendance_count }}</p>
                    <p class="mt-1 text-sm" :class="isDark ? 'text-slate-400' : 'text-slate-500'">jamaah tercatat pada kegiatan ini</p>

                    <div class="my-7 h-px" :class="isDark ? 'bg-slate-800' : 'bg-slate-200'"></div>

                    <h2 class="text-sm font-bold uppercase tracking-[0.18em]" :class="isDark ? 'text-slate-300' : 'text-slate-700'">Baru saja hadir</h2>
                    <ul v-if="data.recent.length" class="mt-4 space-y-3">
                        <li v-for="person in data.recent" :key="person.id" class="flex items-center justify-between gap-3 rounded-2xl px-4 py-3" :class="isDark ? 'bg-slate-800/70' : 'bg-slate-100'">
                            <span class="truncate font-semibold" :class="isDark ? 'text-white' : 'text-slate-900'">{{ person.display_name }}</span>
                            <span class="shrink-0 text-sm tabular-nums" :class="isDark ? 'text-slate-400' : 'text-slate-500'">{{ person.time }}</span>
                        </li>
                    </ul>
                    <p v-else class="rounded-2xl px-4 py-5 text-sm" :class="isDark ? 'bg-slate-800/50 text-slate-400' : 'bg-slate-100 text-slate-500'">
                        Belum ada jamaah yang tercatat hadir.
                    </p>
                    <p class="mt-5 text-center text-xs" :class="isDark ? 'text-slate-500' : 'text-slate-500'">Layar diperbarui otomatis</p>
                </aside>
            </section>

            <footer class="flex items-center justify-center border-t pt-5 text-xs tracking-wide" :class="isDark ? 'border-slate-800 text-slate-500' : 'border-slate-200 text-slate-500'">
                Terima kasih telah hadir dan mengikuti pengajian
            </footer>
        </div>
    </main>
</template>
