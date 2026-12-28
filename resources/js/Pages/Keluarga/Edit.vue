<script setup>
import { computed, ref, watch } from 'vue';
import { Link, useForm } from '@inertiajs/vue3';
import AppLayout from '@/Layouts/AppLayout.vue';
import Button from '@/Components/UI/Button.vue';
import Input from '@/Components/UI/Input.vue';
import Select from '@/Components/UI/Select.vue';
import Card from '@/Components/UI/Card.vue';

const props = defineProps({
    keluarga: Object,
    desas: Array,
    kelompoks: Array,
    jamaahs: Array,
});

const selectedKelompok = props.kelompoks.find(kelompok => kelompok.id == props.keluarga.kelompok_id);
const selectedDesa = ref(selectedKelompok?.desa_id || '');
const form = useForm({
    no_kk: props.keluarga.no_kk,
    alamat_rumah: props.keluarga.alamat_rumah || '',
    kelompok_id: props.keluarga.kelompok_id || '',
    kepala_keluarga_id: props.keluarga.kepala_keluarga_id || '',
});

const filteredKelompoks = computed(() => {
    if (!selectedDesa.value) return props.kelompoks;
    return props.kelompoks.filter(kelompok => kelompok.desa_id == selectedDesa.value);
});

watch(selectedDesa, (desaId, previousDesaId) => {
    if (desaId != previousDesaId) {
        form.kelompok_id = '';
    }
});

const submit = () => {
    form.put(route('keluarga.update', props.keluarga.id));
};
</script>

<template>
    <AppLayout title="Edit Keluarga">
        <template #header>Edit Keluarga</template>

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
                        Simpan Perubahan
                    </Button>
                </div>
            </form>
        </Card>
    </AppLayout>
</template>
