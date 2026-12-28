<script setup>
defineProps({
    message: String,
});
</script>

<template>
    <div class="flex min-h-screen items-center justify-center bg-gray-50">
        <div class="mx-auto max-w-md px-4 text-center">
            <div class="rounded-lg bg-white p-8 shadow">
                <div class="mx-auto mb-4 flex h-12 w-12 items-center justify-center rounded-full bg-red-100">
                    <svg class="h-6 w-6 text-red-600" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M6 18L18 6M6 6l12 12" />
                    </svg>
                </div>
                <h1 class="mb-2 text-xl font-semibold text-gray-900">Tautan Tidak Berlaku</h1>
                <p class="text-sm text-gray-600">
                    {{ message || 'Tautan ini sudah tidak berlaku atau sudah kedaluwarsa.' }}
                </p>
                <p class="mt-4 text-xs text-gray-500">
                    Silakan hubungi admin untuk mendapatkan tautan baru.
                </p>
            </div>
        </div>
    </div>
</template>
