<script setup>
import { computed, ref, watch } from 'vue';
import { Link, useForm } from '@inertiajs/vue3';
import AppLayout from '@/Layouts/AppLayout.vue';
import Button from '@/Components/UI/Button.vue';
import Input from '@/Components/UI/Input.vue';
import Select from '@/Components/UI/Select.vue';
import Card from '@/Components/UI/Card.vue';

const props = defineProps({
    desas: Array,
    kelompoks: Array,
    jamaahs: Array,
});

const selectedDesa = ref('');
const form = useForm({
    no_kk: '',
    alamat_rumah: '',
    kelompok_id: '',
    kepala_keluarga_id: '',
});

const filteredKelompoks = computed(() => {
    if (!selectedDesa.value) return props.kelompoks;
    return props.kelompoks.filter(kelompok => kelompok.desa_id == selectedDesa.value);
});

watch(selectedDesa, () => {
    form.kelompok_id = '';
});

const submit = () => {
    form.post(route('keluarga.store'));
};
</script>

<template>
    <AppLayout title="Tambah Keluarga">
        <template #header>Tambah Keluarga</template>

        <Card class="max-w-3xl">
            <form @submit.prevent="submit" class="space-y-4">
                <Input
                    v-model="form.no_kk"
                    label="Nomor KK"
                    placeholder="Masukkan nomor KK"
                    :error="form.errors.no_kk"
                    required
                />
                <Input
                    v-model="form.alamat_rumah"
                    label="Alamat Rumah"
                    placeholder="Masukkan alamat rumah"
                    :error="form.errors.alamat_rumah"
                />
                <Select
                    v-if="desas.length"
                    v-model="selectedDesa"
                    label="Desa"
                    :options="desas.map(desa => ({ value: desa.id, label: desa.nama_desa }))"
                    placeholder="Pilih desa"
                />
                <Select
                    v-model="form.kelompok_id"
                    label="Kelompok"
                    :options="filteredKelompoks.map(kelompok => ({ value: kelompok.id, label: kelompok.nama_kelompok }))"
                    placeholder="Pilih kelompok"
                    :error="form.errors.kelompok_id"
                    required
                />
                <Select
                    v-model="form.kepala_keluarga_id"
                    label="Kepala Keluarga"
                    :options="jamaahs.map(jamaah => ({ value: jamaah.id, label: jamaah.nama_lengkap }))"
                    placeholder="Pilih kepala keluarga (opsional)"
                    :error="form.errors.kepala_keluarga_id"
                />

                <div class="flex justify-end gap-3 pt-4">
                    <Link :href="route('keluarga.index')">
                        <Button type="button" variant="secondary">Batal</Button>
                    </Link>
                    <Button type="submit" variant="primary" :loading="form.processing">
                        Tambah
                    </Button>
                </div>
            </form>
        </Card>
    </AppLayout>
</template>
