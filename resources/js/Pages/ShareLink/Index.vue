<script setup>
import { ref } from 'vue';
import { router } from '@inertiajs/vue3';
import AppLayout from '@/Layouts/AppLayout.vue';
import Button from '@/Components/UI/Button.vue';
import Modal from '@/Components/UI/Modal.vue';
import Pagination from '@/Components/Data/Pagination.vue';

const props = defineProps({
    shareLinks: Object,
    filters: Object,
});

const showDeleteModal = ref(false);
const deleteId = ref(null);
const deleteUrl = ref('');

const confirmDelete = (link) => {
    deleteId.value = link.id;
    deleteUrl.value = link.url;
    showDeleteModal.value = true;
};

const deleteLink = () => {
    router.delete(route('share-link.destroy', deleteId.value), {
        onSuccess: () => {
            showDeleteModal.value = false;
        },
    });
};

const copyToClipboard = (url) => {
    navigator.clipboard.writeText(url);
    alert('Tautan disalin ke clipboard!');
};

const toggleStatus = (link) => {
    router.put(route('share-link.toggle', link.id), {}, {
        preserveState: true,
    });
};
</script>

<template>
    <AppLayout>
        <template #header>
            <h2 class="text-xl font-semibold leading-tight text-gray-800">
                Tautan Isi Data
            </h2>
        </template>

        <div class="py-6">
            <div class="mx-auto max-w-7xl sm:px-6 lg:px-8">
                <!-- Header -->
                <div class="mb-6 flex items-center justify-between">
                    <p class="text-sm text-gray-600">
                        Buat tautan untuk jamaah mengisi data mereka sendiri.
                    </p>
                    <Button @click="router.get(route('share-link.create'))" variant="primary">
                        + Buat Tautan
                    </Button>
                </div>

                <!-- Table -->
                <div class="overflow-hidden rounded-lg bg-white shadow">
                    <table class="min-w-full divide-y divide-gray-200">
                        <thead class="bg-gray-50">
                            <tr>
                                <th class="px-6 py-3 text-left text-xs font-medium uppercase tracking-wider text-gray-500">Tautan</th>
                                <th class="px-6 py-3 text-left text-xs font-medium uppercase tracking-wider text-gray-500">Untuk</th>
                                <th class="px-6 py-3 text-left text-xs font-medium uppercase tracking-wider text-gray-500">Status</th>
                                <th class="px-6 py-3 text-left text-xs font-medium uppercase tracking-wider text-gray-500">Kedaluwarsa</th>
                                <th class="px-6 py-3 text-left text-xs font-medium uppercase tracking-wider text-gray-500">Dibuat Oleh</th>
                                <th class="px-6 py-3 text-left text-xs font-medium uppercase tracking-wider text-gray-500">Aksi</th>
                            </tr>
                        </thead>
                        <tbody class="divide-y divide-gray-200 bg-white">
                            <tr v-for="link in shareLinks.data" :key="link.id" class="hover:bg-gray-50">
                                <td class="px-6 py-4">
                                    <button
                                        @click="copyToClipboard(link.url)"
                                        class="text-sm text-indigo-600 hover:text-indigo-900 hover:underline"
                                        title="Klik untuk menyalin"
                                    >
                                        {{ link.url.substring(0, 50) }}...
                                    </button>
                                </td>
                                <td class="px-6 py-4 text-sm text-gray-900">
                                    <div>
                                        <div v-if="link.kelompok">Kelompok: {{ link.kelompok }}</div>
                                        <div v-if="link.jamaah">Jamaah: {{ link.jamaah }}</div>
                                    </div>
                                </td>
                                <td class="px-6 py-4">
                                    <button
                                        @click="toggleStatus(link)"
                                        :class="[
                                            'inline-flex items-center rounded-full px-2.5 py-0.5 text-xs font-medium',
                                            link.aktif
                                                ? 'bg-green-100 text-green-800'
                                                : 'bg-red-100 text-red-800'
                                        ]"
                                    >
                                        {{ link.aktif ? 'Aktif' : 'Nonaktif' }}
                                    </button>
                                </td>
                                <td class="whitespace-nowrap px-6 py-4 text-sm text-gray-900">
                                    {{ link.kedaluwarsa || '-' }}
                                </td>
                                <td class="whitespace-nowrap px-6 py-4 text-sm text-gray-900">
                                    {{ link.dibuat_oleh }}
                                </td>
                                <td class="whitespace-nowrap px-6 py-4 text-sm font-medium">
                                    <div class="flex gap-2">
                                        <button
                                            @click="copyToClipboard(link.url)"
                                            class="text-indigo-600 hover:text-indigo-900"
                                            title="Salin tautan"
                                        >
                                            Salin
                                        </button>
                                        <button
                                            @click="confirmDelete(link)"
                                            class="text-red-600 hover:text-red-900"
                                        >
                                            Hapus
                                        </button>
                                    </div>
                                </td>
                            </tr>
                            <tr v-if="shareLinks.data.length === 0">
                                <td colspan="6" class="px-6 py-4 text-center text-sm text-gray-500">
                                    Belum ada tautan. Klik "Buat Tautan" untuk membuat tautan baru.
                                </td>
                            </tr>
                        </tbody>
                    </table>
                </div>

                <Pagination :links="shareLinks.links" class="mt-4" />
            </div>
        </div>

        <!-- Delete Confirmation Modal -->
        <Modal :show="showDeleteModal" @close="showDeleteModal = false">
            <div class="p-6">
                <h3 class="mb-4 text-lg font-medium text-gray-900">Hapus Tautan</h3>
                <p class="mb-4 text-sm text-gray-600">
                    Apakah Anda yakin ingin menghapus tautan ini?
                    <br>
                    <code class="mt-2 block rounded bg-gray-100 p-2 text-xs">{{ deleteUrl }}</code>
                </p>
                <div class="flex justify-end gap-3">
                    <Button type="button" variant="secondary" @click="showDeleteModal = false">
                        Batal
                    </Button>
                    <Button type="button" variant="danger" @click="deleteLink">
                        Hapus
                    </Button>
                </div>
            </div>
        </Modal>
    </AppLayout>
</template>
