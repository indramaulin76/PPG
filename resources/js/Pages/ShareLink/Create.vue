<script setup>
import { ref } from 'vue';
import { useForm, router } from '@inertiajs/vue3';
import AppLayout from '@/Layouts/AppLayout.vue';
import Button from '@/Components/UI/Button.vue';
import Input from '@/Components/UI/Input.vue';
import Select from '@/Components/UI/Select.vue';

const props = defineProps({
    kelompoks: Array,
    jamaahs: Array,
});

const form = useForm({
    tipe: 'kelompok',
    kelompok_id: '',
    jamaah_id: '',
    kedaluwarsa: '',
});

const submit = () => {
    form.post(route('share-link.store'), {
        onSuccess: () => {
            router.get(route('share-link.index'));
        },
    });
};
</script>

<template>
    <AppLayout>
        <template #header>
            <h2 class="text-xl font-semibold leading-tight text-gray-800">
                Buat Tautan Isi Data
            </h2>
        </template>

        <div class="py-6">
            <div class="mx-auto max-w-2xl sm:px-6 lg:px-8">
                <div class="rounded-lg bg-white p-6 shadow">
                    <form @submit.prevent="submit" class="space-y-6">
                        <!-- Tipe Tautan -->
                        <div>
                            <label class="mb-2 block text-sm font-medium text-gray-700">
                                Tipe Tautan
                            </label>
                            <div class="flex gap-4">
                                <label class="flex items-center">
                                    <input
                                        type="radio"
                                        v-model="form.tipe"
                                        value="kelompok"
                                        class="h-4 w-4 text-indigo-600 focus:ring-indigo-500"
                                    >
                                    <span class="ml-2 text-sm text-gray-700">Untuk Satu Kelompok</span>
                                </label>
                                <label class="flex items-center">
                                    <input
                                        type="radio"
                                        v-model="form.tipe"
                                        value="jamaah"
                                        class="h-4 w-4 text-indigo-600 focus:ring-indigo-500"
                                    >
                                    <span class="ml-2 text-sm text-gray-700">Untuk Satu Jamaah</span>
                                </label>
                            </div>
                        </div>

                        <!-- Pilih Kelompok -->
                        <Select
                            v-if="form.tipe === 'kelompok'"
                            v-model="form.kelompok_id"
                            label="Kelompok"
                            :options="kelompoks.map(k => ({ value: k.id, label: k.nama_kelompok }))"
                            placeholder="Pilih kelompok"
                            :error="form.errors.kelompok_id"
                        />

                        <!-- Pilih Jamaah -->
                        <Select
                            v-if="form.tipe === 'jamaah'"
                            v-model="form.jamaah_id"
                            label="Jamaah"
                            :options="jamaahs.map(j => ({ value: j.id, label: j.nama_lengkap }))"
                            placeholder="Pilih jamaah"
                            :error="form.errors.jamaah_id"
                        />

                        <!-- Kedaluwarsa -->
                        <Input
                            v-model="form.kedaluwarsa"
                            type="date"
                            label="Tanggal Kedaluwarsa (opsional)"
                            placeholder="Pilih tanggal kedaluwarsa"
                            :error="form.errors.kedaluwarsa"
                        />

                        <div class="rounded-lg bg-blue-50 p-4">
                            <h4 class="text-sm font-medium text-blue-800">Informasi</h4>
                            <ul class="mt-2 list-inside list-disc text-sm text-blue-700">
                                <li>Tautan untuk kelompok: jamaah bisa menambah atau memperbarui data diri mereka sendiri.</li>
                                <li>Tautan untuk jamaah: hanya jamaah tertentu yang bisa mengisi/memperbarui data.</li>
                                <li>Kolom KATAGORI SODAQOH tidak akan ditampilkan di form public.</li>
                                <li>Data yang dikirim akan otomatis dicocokkan dengan data yang sudah ada.</li>
                            </ul>
                        </div>

                        <div class="flex justify-end gap-3">
                            <Button type="button" variant="secondary" @click="router.get(route('share-link.index'))">
                                Batal
                            </Button>
                            <Button type="submit" variant="primary" :loading="form.processing">
                                Buat Tautan
                            </Button>
                        </div>
                    </form>
                </div>
            </div>
        </div>
    </AppLayout>
</template>
