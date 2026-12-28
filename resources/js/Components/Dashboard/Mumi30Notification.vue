<script setup>
import { computed } from 'vue';
import { Link } from '@inertiajs/vue3';

const props = defineProps({
    notification: {
        type: Object,
        default: () => ({ count: 0, items: [] }),
    },
});

const count = computed(() => props.notification.count ?? 0);
const items = computed(() => props.notification.items ?? []);

const genderLabel = (gender) => {
    if (gender === 'L') return 'Laki-laki';
    if (gender === 'P') return 'Perempuan';
    return 'Jenis kelamin tidak diketahui';
};
</script>

<template>
    <section class="rounded-xl border border-amber-200 bg-amber-50 p-5" aria-label="Notifikasi MUMI usia 30 tahun">
        <div class="flex flex-col gap-3 sm:flex-row sm:items-center sm:justify-between">
            <div>
                <h2 class="text-base font-semibold text-amber-950">
                    Peringatan MUMI usia 30 tahun belum menikah
                </h2>
                <p class="mt-1 text-sm text-amber-900">
                    Jamaah berusia tepat 30 tahun dengan status pernikahan BELUM.
                </p>
            </div>
            <span class="inline-flex w-fit rounded-full bg-amber-200 px-3 py-1 text-sm font-semibold text-amber-950">
                {{ count }} orang
            </span>
        </div>

        <ul v-if="items.length" class="mt-4 divide-y divide-amber-200 rounded-lg border border-amber-200 bg-white">
            <li v-for="item in items" :key="item.id" class="px-4 py-3">
                <Link :href="route('jamaah.show', item.id)" class="block rounded focus:outline-none focus:ring-2 focus:ring-amber-600">
                    <span class="font-medium text-gray-900">{{ item.nama_lengkap }}</span>
                    <span class="mt-1 block text-sm text-gray-600">
                        {{ genderLabel(item.jenis_kelamin) }} · {{ item.kelompok || 'Kelompok tidak tersedia' }}
                        <template v-if="item.desa">, {{ item.desa }}</template>
                    </span>
                </Link>
            </li>
        </ul>
        <p v-else class="mt-4 rounded-lg border border-amber-200 bg-white px-4 py-3 text-sm text-gray-600">
            Tidak ada jamaah yang memenuhi kriteria saat ini.
        </p>

        <p v-if="count > items.length" class="mt-3 text-sm text-amber-900">
            Menampilkan {{ items.length }} dari {{ count }} jamaah.
        </p>
    </section>
</template>
