<script setup>
import { ref, watch } from 'vue';
import { useForm, router } from '@inertiajs/vue3';
import AppLayout from '@/Layouts/AppLayout.vue';
import Button from '@/Components/UI/Button.vue';
import Input from '@/Components/UI/Input.vue';
import Select from '@/Components/UI/Select.vue';
import Modal from '@/Components/UI/Modal.vue';
import Pagination from '@/Components/Data/Pagination.vue';
import { useAuth } from '@/Composables/useAuth';

const props = defineProps({
    keluargas: Object,
    filters: Object,
    desas: Array,
    kelompoks: Array,
    jamaahs: {
        type: Array,
        default: () => [],
    },
});

const { isSuperAdmin } = useAuth();
const filterDesa = ref(props.filters?.desa_id || '');
const filterKelompok = ref(props.filters?.kelompok_id || '');
const search = ref(props.filters?.search || '');

watch([filterDesa, filterKelompok, search], () => {
    router.get(route('keluarga.index'), {
        desa_id: filterDesa.value,
        kelompok_id: filterKelompok.value,
        search: search.value,
    }, { preserveState: true });
});

const showModal = ref(false);
const editMode = ref(false);
const editId = ref(null);

const form = useForm({
    no_kk: '',
    alamat_rumah: '',
    kelompok_id: '',
    kepala_keluarga_id: '',
});

const openCreate = () => {
    editMode.value = false;
    editId.value = null;
    form.reset();
    showModal.value = true;
};

const openEdit = (keluarga) => {
    editMode.value = true;
    editId.value = keluarga.id;
    form.no_kk = keluarga.no_kk;
    form.alamat_rumah = keluarga.alamat_rumah || '';
    form.kelompok_id = keluarga.kelompok_id;
    form.kepala_keluarga_id = keluarga.kepala_keluarga_id || '';
    showModal.value = true;
};

const submit = () => {
    if (editMode.value) {
        form.put(route('keluarga.update', editId.value), {
            onSuccess: () => {
                showModal.value = false;
                form.reset();
            },
        });
    } else {
        form.post(route('keluarga.store'), {
            onSuccess: () => {
                showModal.value = false;
                form.reset();
            },
        });
    }
};

const showDeleteModal = ref(false);
const deleteId = ref(null);
const deleteName = ref('');
const deleteAnggotaCount = ref(0);

const confirmDelete = (keluarga) => {
    deleteId.value = keluarga.id;
    deleteName.value = keluarga.no_kk;
    deleteAnggotaCount.value = keluarga.jumlah_anggota || 0;
    showDeleteModal.value = true;
};

const deleteKeluarga = () => {
    router.delete(route('keluarga.destroy', deleteId.value), {
        onSuccess: () => {
            showDeleteModal.value = false;
        },
    });
};
</script>

<template>
    <AppLayout>
        <template #header>
            <h2 class="text-xl font-semibold leading-tight text-gray-800">
                Kelola Keluarga
            </h2>
        </template>

        <div class="py-6">
            <div class="mx-auto max-w-7xl sm:px-6 lg:px-8">
                <!-- Filters -->
                <div class="mb-6 rounded-lg bg-white p-4 shadow">
                    <div class="flex flex-wrap items-end gap-4">
                        <div class="min-w-[200px] flex-1">
                            <Input
                                v-model="search"
                                label="Cari No KK / Kepala Keluarga"
                                placeholder="Ketik nomor KK atau nama kepala keluarga..."
                            />
                        </div>
                        <div class="min-w-[180px]">
                            <Select
                                v-model="filterDesa"
                                label="Desa"
                                :options="desas.map(d => ({ value: d.id, label: d.nama_desa }))"
                                placeholder="Semua Desa"
                            />
                        </div>
                        <div class="min-w-[180px]">
                            <Select
                                v-model="filterKelompok"
                                label="Kelompok"
                                :options="kelompoks.map(k => ({ value: k.id, label: k.nama_kelompok }))"
                                placeholder="Semua Kelompok"
                            />
                        </div>
                        <Button @click="openCreate" variant="primary">
                            + Tambah Keluarga
                        </Button>
                    </div>
                </div>

                <!-- Table -->
                <div class="overflow-hidden rounded-lg bg-white shadow">
                    <table class="min-w-full divide-y divide-gray-200">
                        <thead class="bg-gray-50">
                            <tr>
                                <th class="px-6 py-3 text-left text-xs font-medium uppercase tracking-wider text-gray-500">No KK</th>
                                <th class="px-6 py-3 text-left text-xs font-medium uppercase tracking-wider text-gray-500">Kepala Keluarga</th>
                                <th class="px-6 py-3 text-left text-xs font-medium uppercase tracking-wider text-gray-500">Alamat</th>
                                <th class="px-6 py-3 text-left text-xs font-medium uppercase tracking-wider text-gray-500">Kelompok</th>
                                <th class="px-6 py-3 text-left text-xs font-medium uppercase tracking-wider text-gray-500">Desa</th>
                                <th class="px-6 py-3 text-left text-xs font-medium uppercase tracking-wider text-gray-500">Jumlah Anggota</th>
                                <th class="px-6 py-3 text-left text-xs font-medium uppercase tracking-wider text-gray-500">Aksi</th>
                            </tr>
                        </thead>
                        <tbody class="divide-y divide-gray-200 bg-white">
                            <tr v-for="keluarga in keluargas.data" :key="keluarga.id" class="hover:bg-gray-50">
                                <td class="whitespace-nowrap px-6 py-4 text-sm font-medium text-gray-900">
                                    {{ keluarga.no_kk }}
                                </td>
                                <td class="whitespace-nowrap px-6 py-4 text-sm text-gray-900">
                                    {{ keluarga.kepala_keluarga || '-' }}
                                </td>
                                <td class="px-6 py-4 text-sm text-gray-900">
                                    {{ keluarga.alamat_rumah || '-' }}
                                </td>
                                <td class="whitespace-nowrap px-6 py-4 text-sm text-gray-900">
                                    {{ keluarga.kelompok || '-' }}
                                </td>
                                <td class="whitespace-nowrap px-6 py-4 text-sm text-gray-900">
                                    {{ keluarga.desa || '-' }}
                                </td>
                                <td class="whitespace-nowrap px-6 py-4 text-sm text-gray-900">
                                    <span class="inline-flex items-center rounded-full bg-blue-100 px-2.5 py-0.5 text-xs font-medium text-blue-800">
                                        {{ keluarga.jumlah_anggota }} anggota
                                    </span>
                                </td>
                                <td class="whitespace-nowrap px-6 py-4 text-sm font-medium">
                                    <div class="flex gap-2">
                                        <button
                                            @click="openEdit(keluarga)"
                                            class="text-indigo-600 hover:text-indigo-900"
                                        >
                                            Edit
                                        </button>
                                        <button
                                            @click="confirmDelete(keluarga)"
                                            class="text-red-600 hover:text-red-900"
                                        >
                                            Hapus
                                        </button>
                                    </div>
                                </td>
                            </tr>
                            <tr v-if="keluargas.data.length === 0">
                                <td colspan="7" class="px-6 py-4 text-center text-sm text-gray-500">
                                    Tidak ada data keluarga.
                                </td>
                            </tr>
                        </tbody>
                    </table>
                </div>

                <Pagination :links="keluargas.links" class="mt-4" />
            </div>
        </div>

        <!-- Create/Edit Modal -->
        <Modal :show="showModal" @close="showModal = false">
            <div class="p-6">
                <h3 class="mb-4 text-lg font-medium text-gray-900">
                    {{ editMode ? 'Edit Keluarga' : 'Tambah Keluarga' }}
                </h3>
                <form @submit.prevent="submit" class="space-y-4">
                    <Input
                        v-model="form.no_kk"
                        label="Nomor KK"
                        placeholder="Masukkan nomor KK"
                        :error="form.errors.no_kk"
                    />
                    <Input
                        v-model="form.alamat_rumah"
                        label="Alamat Rumah"
                        placeholder="Masukkan alamat rumah"
                        :error="form.errors.alamat_rumah"
                    />
                    <Select
                        v-model="form.kelompok_id"
                        label="Kelompok"
                        :options="kelompoks.map(k => ({ value: k.id, label: k.nama_kelompok }))"
                        placeholder="Pilih kelompok"
                        :error="form.errors.kelompok_id"
                    />
                    <Select
                        v-model="form.kepala_keluarga_id"
                        label="Kepala Keluarga"
                        :options="jamaahs.map(j => ({ value: j.id, label: j.nama_lengkap }))"
                        placeholder="Pilih kepala keluarga (opsional)"
                        :error="form.errors.kepala_keluarga_id"
                    />
                    <div class="flex justify-end gap-3 pt-4">
                        <Button type="button" variant="secondary" @click="showModal = false">
                            Batal
                        </Button>
                        <Button type="submit" variant="primary" :loading="form.processing">
                            {{ editMode ? 'Simpan Perubahan' : 'Tambah' }}
                        </Button>
                    </div>
                </form>
            </div>
        </Modal>

        <!-- Delete Confirmation Modal -->
        <Modal :show="showDeleteModal" @close="showDeleteModal = false">
            <div class="p-6">
                <h3 class="mb-4 text-lg font-medium text-gray-900">Hapus Keluarga</h3>
                <p class="mb-4 text-sm text-gray-600">
                    Apakah Anda yakin ingin menghapus keluarga dengan No KK <strong>{{ deleteName }}</strong>?
                    <span v-if="deleteAnggotaCount > 0" class="mt-2 block text-red-600">
                        Keluarga ini masih memiliki {{ deleteAnggotaCount }} anggota. Hapus atau pindahkan anggotanya terlebih dahulu.
                    </span>
                </p>
                <div class="flex justify-end gap-3">
                    <Button type="button" variant="secondary" @click="showDeleteModal = false">
                        Batal
                    </Button>
                    <Button
                        type="button"
                        variant="danger"
                        @click="deleteKeluarga"
                        :disabled="deleteAnggotaCount > 0"
                    >
                        Hapus
                    </Button>
                </div>
            </div>
        </Modal>
    </AppLayout>
</template>
