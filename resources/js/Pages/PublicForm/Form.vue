<script setup>
import { useForm } from '@inertiajs/vue3';
import Button from '@/Components/UI/Button.vue';
import Input from '@/Components/UI/Input.vue';
import Select from '@/Components/UI/Select.vue';

const props = defineProps({
    token: String,
    kelompok: String,
    desa: String,
    jamaah: Object,
    dropdowns: Object,
});

const form = useForm({
    nama_lengkap: props.jamaah?.nama_lengkap || '',
    tempat_lahir: props.jamaah?.tempat_lahir || '',
    tgl_lahir: props.jamaah?.tgl_lahir || '',
    jenis_kelamin: props.jamaah?.jenis_kelamin || '',
    golongan_darah: props.jamaah?.golongan_darah || '',
    kelas_generus: props.jamaah?.kelas_generus || '',
    status_pernikahan: props.jamaah?.status_pernikahan || '',
    dapukan: props.jamaah?.dapukan || '',
    pekerjaan: props.jamaah?.pekerjaan || '',
    status_mubaligh: props.jamaah?.status_mubaligh || '',
    pendidikan_terakhir: props.jamaah?.pendidikan_terakhir || '',
    minat_kbm: props.jamaah?.minat_kbm || '',
    pendidikan_aktivitas: props.jamaah?.pendidikan_aktivitas || '',
    no_telepon: props.jamaah?.no_telepon || '',
    role_dlm_keluarga: props.jamaah?.role_dlm_keluarga || '',
});

const submit = () => {
    form.post(`/form/${props.token}`, {
        preserveScroll: true,
    });
};
</script>

<template>
    <div class="min-h-screen bg-gray-50 py-8">
        <div class="mx-auto max-w-2xl px-4">
            <!-- Header -->
            <div class="mb-6 text-center">
                <h1 class="text-2xl font-bold text-gray-900">Form Data Jamaah</h1>
                <p class="mt-2 text-sm text-gray-600">
                    <span v-if="desa">Desa {{ desa }}</span>
                    <span v-if="kelompok"> - Kelompok {{ kelompok }}</span>
                </p>
                <p class="mt-1 text-sm text-gray-500">
                    Silakan isi data Anda dengan lengkap dan benar.
                </p>
            </div>

            <!-- Form -->
            <div class="rounded-lg bg-white p-6 shadow">
                <form @submit.prevent="submit" class="space-y-4">
                    <Input
                        v-model="form.nama_lengkap"
                        label="Nama Lengkap"
                        placeholder="Masukkan nama lengkap"
                        :error="form.errors.nama_lengkap"
                    />

                    <div class="grid grid-cols-1 gap-4 sm:grid-cols-2">
                        <Input
                            v-model="form.tempat_lahir"
                            label="Tempat Lahir"
                            placeholder="Masukkan tempat lahir"
                            :error="form.errors.tempat_lahir"
                        />
                        <Input
                            v-model="form.tgl_lahir"
                            type="date"
                            label="Tanggal Lahir"
                            :error="form.errors.tgl_lahir"
                        />
                    </div>

                    <div class="grid grid-cols-1 gap-4 sm:grid-cols-2">
                        <Select
                            v-model="form.jenis_kelamin"
                            label="Jenis Kelamin"
                            :options="[
                                { value: 'L', label: 'Laki-laki' },
                                { value: 'P', label: 'Perempuan' }
                            ]"
                            placeholder="Pilih jenis kelamin"
                            :error="form.errors.jenis_kelamin"
                        />
                        <Input
                            v-model="form.golongan_darah"
                            label="Golongan Darah"
                            placeholder="Masukkan golongan darah"
                            :error="form.errors.golongan_darah"
                        />
                    </div>

                    <div class="grid grid-cols-1 gap-4 sm:grid-cols-2">
                        <Select
                            v-model="form.kelas_generus"
                            label="Kelas Generus"
                            :options="dropdowns.kelas_generus.map(k => ({ value: k, label: k }))"
                            placeholder="Pilih kelas generus"
                            :error="form.errors.kelas_generus"
                        />
                        <Select
                            v-model="form.status_pernikahan"
                            label="Status Pernikahan"
                            :options="dropdowns.status_pernikahan.map(s => ({ value: s, label: s }))"
                            placeholder="Pilih status pernikahan"
                            :error="form.errors.status_pernikahan"
                        />
                    </div>

                    <div class="grid grid-cols-1 gap-4 sm:grid-cols-2">
                        <Select
                            v-model="form.dapukan"
                            label="Dapukan"
                            :options="dropdowns.dapukan.map(d => ({ value: d, label: d }))"
                            placeholder="Pilih dapukan (opsional)"
                            :error="form.errors.dapukan"
                        />
                        <Input
                            v-model="form.pekerjaan"
                            label="Pekerjaan"
                            placeholder="Masukkan pekerjaan"
                            :error="form.errors.pekerjaan"
                        />
                    </div>

                    <div class="grid grid-cols-1 gap-4 sm:grid-cols-2">
                        <Select
                            v-model="form.status_mubaligh"
                            label="Status Mubaligh"
                            :options="dropdowns.status_mubaligh.map(s => ({ value: s, label: s }))"
                            placeholder="Pilih status mubaligh"
                            :error="form.errors.status_mubaligh"
                        />
                        <Select
                            v-model="form.pendidikan_terakhir"
                            label="Pendidikan Terakhir"
                            :options="dropdowns.pendidikan.map(p => ({ value: p, label: p }))"
                            placeholder="Pilih pendidikan terakhir"
                            :error="form.errors.pendidikan_terakhir"
                        />
                    </div>

                    <div class="grid grid-cols-1 gap-4 sm:grid-cols-2">
                        <Select
                            v-model="form.minat_kbm"
                            label="Minat KBM"
                            :options="dropdowns.minat_kbm.map(m => ({ value: m, label: m }))"
                            placeholder="Pilih minat KBM"
                            :error="form.errors.minat_kbm"
                        />
                        <Select
                            v-model="form.role_dlm_keluarga"
                            label="Peran dalam Keluarga"
                            :options="[
                                { value: 'KEPALA', label: 'Kepala Keluarga' },
                                { value: 'ISTRI', label: 'Istri' },
                                { value: 'ANAK', label: 'Anak' },
                                { value: 'LAINNYA', label: 'Lainnya' }
                            ]"
                            placeholder="Pilih peran"
                            :error="form.errors.role_dlm_keluarga"
                        />
                    </div>

                    <Input
                        v-model="form.pendidikan_aktivitas"
                        label="Pendidikan / Aktivitas"
                        placeholder="Masukkan pendidikan atau aktivitas saat ini"
                        :error="form.errors.pendidikan_aktivitas"
                    />

                    <Input
                        v-model="form.no_telepon"
                        label="Nomor Telepon"
                        placeholder="Masukkan nomor telepon"
                        :error="form.errors.no_telepon"
                    />

                    <div class="flex justify-end pt-4">
                        <Button type="submit" variant="primary" :loading="form.processing">
                            {{ jamaah ? 'Perbarui Data' : 'Kirim Data' }}
                        </Button>
                    </div>
                </form>
            </div>

            <!-- Footer -->
            <p class="mt-6 text-center text-xs text-gray-500">
                Data yang Anda kirim akan otomatis dicocokkan dengan data yang sudah ada.
            </p>
        </div>
    </div>
</template>
