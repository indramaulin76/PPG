<script setup>
import { computed } from 'vue';
import { Link, usePage } from '@inertiajs/vue3';
import { useAuth } from '@/Composables/useAuth';

defineProps({
    isOpen: {
        type: Boolean,
        default: false,
    },
});

defineEmits(['close']);

const page = usePage();
const globalSettings = computed(() => page.props.global_settings || {});

const isActive = (routeName) => {
    return route().current(routeName) || route().current(routeName + '.*');
};

const { user, userRole, isSuperAdmin, isAdminDesa, isDeveloper } = useAuth();
</script>

<template>
    <!-- Mobile Backdrop & Sidebar -->
    <div class="relative z-50 lg:h-full lg:flex-shrink-0">
        <!-- Mobile Overlay -->
        <Transition
            enter-active-class="transition-opacity ease-linear duration-300"
            enter-from-class="opacity-0"
            enter-to-class="opacity-100"
            leave-active-class="transition-opacity ease-linear duration-300"
            leave-from-class="opacity-100"
            leave-to-class="opacity-0"
        >
            <div v-if="isOpen" class="fixed inset-0 bg-gray-900/60 backdrop-blur-sm lg:hidden" @click="$emit('close')"></div>
        </Transition>

        <!-- Sidebar Container -->
        <aside 
            class="fixed inset-y-0 left-0 w-64 bg-white border-r border-gray-200 shadow-2xl transform transition-transform duration-300 ease-in-out lg:translate-x-0 lg:static lg:inset-0 lg:shadow-none lg:h-full z-50 flex flex-col"
            :class="isOpen ? 'translate-x-0' : '-translate-x-full'"
        >
            <!-- Logo Area -->
            <div class="flex items-center justify-between min-h-[5rem] py-3 px-6 border-b border-gray-100 flex-shrink-0">
                <Link :href="route('dashboard')" class="flex items-center gap-3" @click="$emit('close')">
                    <div class="w-12 h-12 flex items-center justify-center shrink-0">
                        <img v-if="globalSettings.app_logo" :src="globalSettings.app_logo" class="w-full h-full object-contain rounded-xl shadow-sm" alt="Logo" />
                        <div v-else class="w-full h-full bg-gradient-to-br from-blue-600 to-indigo-700 rounded-xl flex items-center justify-center text-white shadow-lg shadow-blue-200">
                            <svg class="w-6 h-6" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                                <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2.5" d="M19 21V5a2 2 0 00-2-2H7a2 2 0 00-2 2v16m14 0h2m-2 0h-5m-9 0H3m2 0h5M9 7h1m-1 4h1m4-4h1m-1 4h1m-5 10v-5a1 1 0 011-1h2a1 1 0 011 1v5m-4 0h4" />
                            </svg>
                        </div>
                    </div>
                    <div class="flex-1 min-w-0">
                        <span class="font-bold text-gray-900 text-sm sm:text-base leading-tight block break-words" :title="globalSettings.app_name">
                            {{ globalSettings.app_name }}
                        </span>
                    </div>
                </Link>
                
                <button 
                    class="lg:hidden p-2 -mr-2 rounded-lg text-gray-400 hover:text-gray-600 hover:bg-gray-50 transition-colors"
                    @click="$emit('close')"
                >
                    <svg class="w-6 h-6" fill="none" viewBox="0 0 24 24" stroke="currentColor">
                        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M6 18L18 6M6 6l12 12" />
                    </svg>
                </button>
            </div>

            <!-- Menu Content -->
            <nav class="flex-1 overflow-y-auto py-4 px-4 space-y-5 scrollbar-hide">
                <!-- Group 1 -->
                <div>
                    <div class="px-3 mb-2 text-[10px] font-bold text-gray-400 uppercase tracking-[0.2em]">Dashboard & Data</div>
                    <div class="space-y-1">
                        <Link :href="route('dashboard')" :class="isActive('dashboard') ? 'bg-blue-50 text-blue-700' : 'text-gray-600 hover:bg-gray-50 hover:text-gray-900'" class="flex items-center px-3 py-2.5 text-sm font-semibold rounded-xl transition-all duration-200 group" @click="$emit('close')">
                            <svg class="w-5 h-5 mr-3 transition-colors" :class="isActive('dashboard') ? 'text-blue-600' : 'text-gray-400 group-hover:text-gray-500'" fill="none" viewBox="0 0 24 24" stroke="currentColor">
                                <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M4 6a2 2 0 012-2h2a2 2 0 012 2v2a2 2 0 01-2 2H6a2 2 0 01-2-2V6zM14 6a2 2 0 012-2h2a2 2 0 012 2v2a2 2 0 01-2 2h-2a2 2 0 01-2-2V6zM4 16a2 2 0 012-2h2a2 2 0 012 2v2a2 2 0 01-2 2H6a2 2 0 01-2-2v-2zM14 16a2 2 0 012-2h2a2 2 0 012 2v2a2 2 0 01-2 2h-2a2 2 0 01-2-2v-2z" />
                            </svg>
                            Dashboard
                        </Link>

                        <Link :href="route('jamaah.index')" :class="isActive('jamaah') ? 'bg-blue-50 text-blue-700' : 'text-gray-600 hover:bg-gray-50 hover:text-gray-900'" class="flex items-center px-3 py-2.5 text-sm font-semibold rounded-xl transition-all duration-200 group" @click="$emit('close')">
                            <svg class="w-5 h-5 mr-3 transition-colors" :class="isActive('jamaah') ? 'text-blue-600' : 'text-gray-400 group-hover:text-gray-500'" fill="none" viewBox="0 0 24 24" stroke="currentColor">
                                <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M12 4.354a4 4 0 110 5.292M15 21H3v-1a6 6 0 0112 0v1zm0 0h6v-1a6 6 0 00-9-5.197M13 7a4 4 0 11-8 0 4 4 0 018 0z" />
                            </svg>
                            Data Jamaah
                        </Link>

                        <Link :href="route('keluarga.index')" :class="isActive('keluarga') ? 'bg-blue-50 text-blue-700' : 'text-gray-600 hover:bg-gray-50 hover:text-gray-900'" class="flex items-center px-3 py-2.5 text-sm font-semibold rounded-xl transition-all duration-200 group" @click="$emit('close')">
                            <svg class="w-5 h-5 mr-3 transition-colors" :class="isActive('keluarga') ? 'text-blue-600' : 'text-gray-400 group-hover:text-gray-500'" fill="none" viewBox="0 0 24 24" stroke="currentColor">
                                <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M3 12l2-2m0 0l7-7 7 7M5 10v10a1 1 0 001 1h3m10-11l2 2m-2-2v10a1 1 0 01-1 1h-3m-6 0a1 1 0 001-1v-4a1 1 0 011-1h2a1 1 0 011 1v4a1 1 0 001 1m-6 0h6" />
                            </svg>
                            Data Keluarga
                        </Link>
                    </div>
                </div>

                <!-- Group 2: Wilayah -->
                <div v-if="isSuperAdmin || isAdminDesa">
                    <div class="px-3 mb-2 text-[10px] font-bold text-gray-400 uppercase tracking-[0.2em]">Wilayah</div>
                    <div class="space-y-1">
                        <Link v-if="isSuperAdmin" :href="route('wilayah.desa.index')" :class="isActive('wilayah.desa') ? 'bg-blue-50 text-blue-700' : 'text-gray-600 hover:bg-gray-50 hover:text-gray-900'" class="flex items-center px-3 py-2.5 text-sm font-semibold rounded-xl transition-all duration-200 group" @click="$emit('close')">
                            <svg class="w-5 h-5 mr-3 transition-colors" :class="isActive('wilayah.desa') ? 'text-blue-600' : 'text-gray-400 group-hover:text-gray-500'" fill="none" viewBox="0 0 24 24" stroke="currentColor">
                                <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M19 21V5a2 2 0 00-2-2H7a2 2 0 00-2 2v16m14 0h2m-2 0h-5m-9 0H3m2 0h5M9 7h1m-1 4h1m4-4h1m-1 4h1m-5 10v-5a1 1 0 011-1h2a1 1 0 011 1v5m-4 0h4" />
                            </svg>
                            Data Desa
                        </Link>

                        <Link v-if="isSuperAdmin || isAdminDesa" :href="route('wilayah.kelompok.index')" :class="isActive('wilayah.kelompok') ? 'bg-blue-50 text-blue-700' : 'text-gray-600 hover:bg-gray-50 hover:text-gray-900'" class="flex items-center px-3 py-2.5 text-sm font-semibold rounded-xl transition-all duration-200 group" @click="$emit('close')">
                            <svg class="w-5 h-5 mr-3 transition-colors" :class="isActive('wilayah.kelompok') ? 'text-blue-600' : 'text-gray-400 group-hover:text-gray-500'" fill="none" viewBox="0 0 24 24" stroke="currentColor">
                                <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M17 20h5v-2a3 3 0 00-5.356-1.857M17 20H7m10 0v-2c0-.656-.126-1.283-.356-1.857M7 20H2v-2a3 3 0 015.356-1.857M7 20v-2c0-.656.126-1.283.356-1.857m0 0a5.002 5.002 0 019.288 0M15 7a3 3 0 11-6 0 3 3 0 016 0z" />
                            </svg>
                            Data Kelompok
                        </Link>
                    </div>
                </div>

                <!-- Group 3: System -->
                <div>
                    <div class="px-3 mb-2 text-[10px] font-bold text-gray-400 uppercase tracking-[0.2em]">Sistem & Laporan</div>
                    <div class="space-y-1">
                        <Link v-if="isSuperAdmin" :href="route('admin.index')" :class="isActive('admin') ? 'bg-blue-50 text-blue-700' : 'text-gray-600 hover:bg-gray-50 hover:text-gray-900'" class="flex items-center px-3 py-2.5 text-sm font-semibold rounded-xl transition-all duration-200 group" @click="$emit('close')">
                            <svg class="w-5 h-5 mr-3 transition-colors" :class="isActive('admin') ? 'text-blue-600' : 'text-gray-400 group-hover:text-gray-500'" fill="none" viewBox="0 0 24 24" stroke="currentColor">
                                <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M10.325 4.317c.426-1.756 2.924-1.756 3.35 0a1.724 1.724 0 002.573 1.066c1.543-.94 3.31.826 2.37 2.37a1.724 1.724 0 001.066 2.573c1.756.426 1.756 2.924 0 3.35a1.724 1.724 0 00-1.066 2.573c.94 1.543-.826 3.31-2.37 2.37a1.724 1.724 0 00-2.573 1.066c-.426 1.756-2.924 1.756-3.35 0a1.724 1.724 0 00-2.573-1.066c-1.543.94-3.31-.826-2.37-2.37a1.724 1.724 0 00-1.066-2.573c-1.756-.426-1.756-2.924 0-3.35a1.724 1.724 0 001.066-2.573c-.94-1.543.826-3.31 2.37-2.37.996.608 2.296.07 2.572-1.065z" />
                                <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M15 12a3 3 0 11-6 0 3 3 0 016 0z" />
                            </svg>
                            Kelola User
                        </Link>

                        <Link v-if="userRole === 'super_admin'" :href="route('attendance.index')" :class="isActive('attendance') ? 'bg-blue-50 text-blue-700' : 'text-gray-600 hover:bg-gray-50 hover:text-gray-900'" class="flex items-center px-3 py-2.5 text-sm font-semibold rounded-xl transition-all duration-200 group" @click="$emit('close')">
                            <svg class="w-5 h-5 mr-3 transition-colors" :class="isActive('attendance') ? 'text-blue-600' : 'text-gray-400 group-hover:text-gray-500'" fill="none" viewBox="0 0 24 24" stroke="currentColor">
                                <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M12 8v4l3 3m6-3a9 9 0 11-18 0 9 9 0 0118 0z" />
                            </svg>
                            Sistem Absensi RFID
                        </Link>

                        <a v-if="globalSettings.support_whatsapp" :href="'https://wa.me/' + globalSettings.support_whatsapp + '?text=Halo, saya butuh bantuan terkait aplikasi PPG.'" target="_blank" class="flex items-center px-3 py-2.5 text-sm font-semibold rounded-xl transition-all duration-200 text-gray-600 hover:bg-gray-50 hover:text-gray-900 group">
                            <svg class="w-5 h-5 mr-3 transition-colors text-gray-400 group-hover:text-gray-500" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                                <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M8.228 9c.549-1.165 2.03-2 3.772-2 2.21 0 4 1.343 4 3 0 1.4-1.278 2.575-3.006 2.907-.542.104-.994.54-.994 1.093m0 3h.01M21 12a9 9 0 11-18 0 9 9 0 0118 0z" />
                            </svg>
                            Chat Support
                        </a>

                        <Link v-if="isDeveloper" :href="route('settings.index')" :class="isActive('settings') ? 'bg-blue-50 text-blue-700' : 'text-gray-600 hover:bg-gray-50 hover:text-gray-900'" class="flex items-center px-3 py-2.5 text-sm font-semibold rounded-xl transition-all duration-200 group" @click="$emit('close')">
                            <svg class="w-5 h-5 mr-3 transition-colors" :class="isActive('settings') ? 'text-blue-600' : 'text-gray-400 group-hover:text-gray-500'" fill="none" viewBox="0 0 24 24" stroke="currentColor">
                                <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M10.325 4.317c.426-1.756 2.924-1.756 3.35 0a1.724 1.724 0 002.573 1.066c1.543-.94 3.31.826 2.37 2.37a1.724 1.724 0 001.066 2.573c1.756.426 1.756 2.924 0 3.35a1.724 1.724 0 00-1.066 2.573c.94 1.543-.826 3.31-2.37 2.37a1.724 1.724 0 00-2.573 1.066c-.426 1.756-2.924 1.756-3.35 0a1.724 1.724 0 00-2.573-1.066c-1.543.94-3.31-.826-2.37-2.37a1.724 1.724 0 00-1.066-2.573c-1.756-.426-1.756-2.924 0-3.35a1.724 1.724 0 001.066-2.573c-.94-1.543.826-3.31 2.37-2.37.996.608 2.296.07 2.572-1.065z" />
                                <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M15 12a3 3 0 11-6 0 3 3 0 016 0z" />
                            </svg>
                            Pengaturan Web
                        </Link>

                        <Link :href="route('import.index')" :class="isActive('import') ? 'bg-blue-50 text-blue-700' : 'text-gray-600 hover:bg-gray-50 hover:text-gray-900'" class="flex items-center px-3 py-2.5 text-sm font-semibold rounded-xl transition-all duration-200 group" @click="$emit('close')">
                             <svg class="w-5 h-5 mr-3 transition-colors" :class="isActive('import') ? 'text-blue-600' : 'text-gray-400 group-hover:text-gray-500'" fill="none" viewBox="0 0 24 24" stroke="currentColor">
                                <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M4 16v1a3 3 0 003 3h10a3 3 0 003-3v-1m-4-8l-4-4m0 0L8 8m4-4v12" />
                            </svg>
                              Import Data
                        </Link>

                        <Link :href="route('share-link.index')" :class="isActive('share-link') ? 'bg-blue-50 text-blue-700' : 'text-gray-600 hover:bg-gray-50 hover:text-gray-900'" class="flex items-center px-3 py-2.5 text-sm font-semibold rounded-xl transition-all duration-200 group" @click="$emit('close')">
                            <svg class="w-5 h-5 mr-3 transition-colors" :class="isActive('share-link') ? 'text-blue-600' : 'text-gray-400 group-hover:text-gray-500'" fill="none" viewBox="0 0 24 24" stroke="currentColor">
                                <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M13.828 10.172a4 4 0 00-5.656 0l-4 4a4 4 0 105.656 5.656l1.102-1.101m-.758-4.899a4 4 0 005.656 0l4-4a4 4 0 00-5.656-5.656l-1.1 1.1" />
                            </svg>
                            Tautan Isi Data
                        </Link>

                        <Link :href="route('laporan.index')" :class="isActive('laporan') ? 'bg-blue-50 text-blue-700' : 'text-gray-600 hover:bg-gray-50 hover:text-gray-900'" class="flex items-center px-3 py-2.5 text-sm font-semibold rounded-xl transition-all duration-200 group" @click="$emit('close')">
                            <svg class="w-5 h-5 mr-3 transition-colors" :class="isActive('laporan') ? 'text-blue-600' : 'text-gray-400 group-hover:text-gray-500'" fill="none" viewBox="0 0 24 24" stroke="currentColor">
                                <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M9 19v-6a2 2 0 00-2-2H5a2 2 0 00-2 2v6a2 2 0 002 2h2a2 2 0 002-2zm0 0V9a2 2 0 012-2h2a2 2 0 012 2v10m-6 0a2 2 0 002 2h2a2 2 0 002-2m0 0V5a2 2 0 012-2h2a2 2 0 012 2v14a2 2 0 01-2 2h-2a2 2 0 01-2-2z" />
                            </svg>
                            Laporan
                        </Link>

                        <Link :href="route('profile.index')" :class="isActive('profile') ? 'bg-blue-50 text-blue-700' : 'text-gray-600 hover:bg-gray-50 hover:text-gray-900'" class="flex items-center px-3 py-2.5 text-sm font-semibold rounded-xl transition-all duration-200 group" @click="$emit('close')">
                             <svg class="w-5 h-5 mr-3 transition-colors" :class="isActive('profile') ? 'text-blue-600' : 'text-gray-400 group-hover:text-gray-500'" fill="none" viewBox="0 0 24 24" stroke="currentColor">
                                <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M16 7a4 4 0 11-8 0 4 4 0 018 0zM12 14a7 7 0 00-7 7h14a7 7 0 00-7-7z" />
                            </svg>
                             Profil Saya
                        </Link>
                    </div>
                </div>
            </nav>

            <!-- User Footer -->
            <div class="p-4 border-t border-gray-100 bg-white">
                <div class="flex items-center gap-3 p-2 rounded-xl bg-white border border-gray-100 shadow-sm">
                    <div class="w-11 h-11 rounded-lg bg-gradient-to-br from-blue-500 to-indigo-600 flex items-center justify-center text-white font-bold text-sm uppercase shadow-sm">
                        {{ user.name?.charAt(0) || 'U' }}
                    </div>
                    <div class="flex-1 min-w-0">
                        <p class="text-sm font-bold text-gray-900 truncate leading-none mb-1" :title="user.name">{{ user.name || 'User' }}</p>
                        <p class="text-[10px] font-medium text-gray-500 truncate uppercase tracking-tighter">{{ user.scope_label || user.email || '' }}</p>
                    </div>
                </div>
            </div>
        </aside>
    </div>
</template>

<style scoped>
.scrollbar-hide::-webkit-scrollbar {
    display: none;
}
.scrollbar-hide {
    -ms-overflow-style: none;
    scrollbar-width: none;
}
</style>
