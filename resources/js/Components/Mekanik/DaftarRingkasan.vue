
<script setup>
import { ref, computed, watch } from 'vue'
import RingkasanMekanik from '@/Components/Mekanik/RingkasanMekanik.vue'
import Kinerja from '@/Components/Mekanik/Kinerja.vue'

// ========================================
// PROPS DAN EMIT
// ========================================

const props = defineProps({
    mekaniks: {
        type: Array,
        default: () => []
    },

    processing: {
        type: Boolean,
        default: false
    }
})

const emit = defineEmits([
    'tambah-mekanik',
    'edit-mekanik',
    'ubah-status',
    'hapus-mekanik'
])

// ========================================
// STATE
// ========================================

const activeTab = ref('daftar')
const activeSubTab = ref('mekanik')
const activeFilter = ref('semua')
const search = ref('')
const showColumns = ref(false)
const currentPage = ref(1)
const perPage = ref(20)
const showDetail = ref(null)

const columns = ref({
    jabatan: true,
    telepon: true,
    servis: true,
    status: true
})

const columnOptions = [
    { key: 'jabatan', label: 'Jabatan' },
    { key: 'telepon', label: 'Telepon' },
    { key: 'servis', label: 'Servis Ditangani' },
    { key: 'status', label: 'Status' }
]

const totalColumns = computed(() =>
    3 + Object.values(columns.value).filter(Boolean).length
)

// ========================================
// DATA MEKANIK DARI DATABASE
// ========================================

const mekanik = computed(() => props.mekaniks)

const totalMekanik = computed(() =>
    mekanik.value.length
)

const totalAktif = computed(() =>
    mekanik.value.filter(item => item.aktif).length
)

const totalNonaktif = computed(() =>
    mekanik.value.filter(item => !item.aktif).length
)

// ========================================
// PENCARIAN DAN FILTER
// ========================================

const filteredMekanik = computed(() => {
    const keyword = search.value.trim().toLowerCase()

    return mekanik.value.filter(item => {
        const cocokSearch =
            (item.nama ?? '').toLowerCase().includes(keyword) ||
            (item.kode ?? '').toLowerCase().includes(keyword)

        const cocokFilter =
            activeFilter.value === 'semua' ||
            (activeFilter.value === 'aktif' && item.aktif) ||
            (activeFilter.value === 'nonaktif' && !item.aktif)

        return cocokSearch && cocokFilter
    })
})

// ========================================
// PAGINATION
// ========================================

const totalPages = computed(() =>
    Math.max(
        1,
        Math.ceil(filteredMekanik.value.length / perPage.value)
    )
)

const paginatedMekanik = computed(() => {
    const start = (currentPage.value - 1) * perPage.value

    return filteredMekanik.value.slice(
        start,
        start + perPage.value
    )
})

const firstData = computed(() =>
    filteredMekanik.value.length
        ? (currentPage.value - 1) * perPage.value + 1
        : 0
)

const lastData = computed(() =>
    Math.min(
        currentPage.value * perPage.value,
        filteredMekanik.value.length
    )
)

watch([search, activeFilter, perPage], () => {
    currentPage.value = 1
    showDetail.value = null
})

watch(totalPages, (total) => {
    if (currentPage.value > total) {
        currentPage.value = total
    }
})

const changePage = (page) => {
    if (page >= 1 && page <= totalPages.value) {
        currentPage.value = page
        showDetail.value = null
    }
}

// ========================================
// DETAIL MEKANIK
// ========================================

const toggleDetail = (id) => {
    showDetail.value = showDetail.value === id
        ? null
        : id
}

const formatTanggal = (tanggal) => {
    if (!tanggal) return '-'

    const date = new Date(`${tanggal.slice(0, 10)}T00:00:00`)

    return date.toLocaleDateString('id-ID', {
        day: 'numeric',
        month: 'long',
        year: 'numeric'
    })
}
</script>

<template>
    <div class="min-w-0 space-y-6 text-slate-700">

        <!-- Header Tombol -->
        <div class="flex flex-wrap items-center justify-end gap-2">

            <!-- Dokumen -->
            <button
                type="button"
                class="inline-flex h-10 items-center gap-2 rounded-lg border border-slate-200 bg-white px-4 text-sm transition hover:bg-slate-50"
            >
                <svg
                    class="h-4 w-4"
                    fill="none"
                    viewBox="0 0 24 24"
                    stroke="currentColor"
                    stroke-width="1.8"
                >
                    <path
                        stroke-linecap="round"
                        stroke-linejoin="round"
                        d="M8 7V3.5h6L19 8v12.5H5V7h3Z"
                    />
                    <path
                        stroke-linecap="round"
                        stroke-linejoin="round"
                        d="M14 3.5V8h5M8 13h8M8 17h8"
                    />
                </svg>

                Dokumen

                <svg
                    class="h-4 w-4"
                    fill="none"
                    viewBox="0 0 24 24"
                    stroke="currentColor"
                    stroke-width="1.8"
                >
                    <path
                        stroke-linecap="round"
                        stroke-linejoin="round"
                        d="m6 9 6 6 6-6"
                    />
                </svg>
            </button>

            <!-- Tambah Mekanik -->
            <button
                @click="emit('tambah-mekanik')"
                :disabled="processing"
                type="button"
                class="inline-flex h-10 items-center gap-2 rounded-lg bg-[#009966] px-4 text-sm font-medium text-white transition hover:bg-[#00875B] disabled:opacity-50"
            >
                <svg
                    class="h-4 w-4"
                    fill="none"
                    viewBox="0 0 24 24"
                    stroke="currentColor"
                    stroke-width="2"
                >
                    <path
                        stroke-linecap="round"
                        d="M12 5v14M5 12h14"
                    />
                </svg>

                Tambah Mekanik
            </button>
        </div>

        <!-- Statistik -->
        <div class="flex flex-wrap gap-2">

            <button
                @click="activeTab = 'daftar'; activeSubTab = 'mekanik'; activeFilter = 'semua'"
                class="flex items-center gap-2 rounded-xl border border-slate-200 bg-slate-100 px-3 py-2 text-sm hover:bg-slate-200"
            >
                <span class="font-semibold text-slate-900">
                    {{ totalMekanik }}
                </span>
                <span>mekanik</span>
                <span class="text-slate-400">›</span>
            </button>

            <button
                @click="activeTab = 'daftar'; activeSubTab = 'mekanik'; activeFilter = 'aktif'"
                class="flex items-center gap-2 rounded-xl border border-slate-200 bg-slate-100 px-3 py-2 text-sm hover:bg-slate-200"
            >
                <span class="h-2 w-2 rounded-full bg-[#009966]"></span>

                <span class="font-semibold text-slate-900">
                    {{ totalAktif }}
                </span>

                <span>masih aktif</span>
                <span class="text-slate-400">›</span>
            </button>

        </div>

        <!-- Navigasi Utama -->
        <div class="flex gap-7 border-b border-slate-200">

            <button
                @click="activeTab = 'daftar'"
                :class="activeTab === 'daftar'
                    ? 'border-[#009966] text-[#009966]'
                    : 'border-transparent text-slate-500 hover:text-slate-700'"
                class="border-b-2 px-4 pb-3 text-sm font-medium transition"
            >
                Daftar & Ringkasan
            </button>

            <button
                @click="activeTab = 'kinerja'"
                :class="activeTab === 'kinerja'
                    ? 'border-[#009966] text-[#009966]'
                    : 'border-transparent text-slate-500 hover:text-slate-700'"
                class="border-b-2 px-4 pb-3 text-sm font-medium transition"
            >
                Kinerja
            </button>

        </div>

        <!-- Daftar & Ringkasan -->
        <template v-if="activeTab === 'daftar'">

            <!-- Sub Navigasi -->
            <div class="inline-flex rounded-xl bg-slate-100 p-1">

                <button
                    @click="activeSubTab = 'mekanik'"
                    :class="activeSubTab === 'mekanik'
                        ? 'bg-white text-[#009966] shadow-sm'
                        : 'text-slate-500 hover:text-slate-700'"
                    class="rounded-lg px-3 py-2 text-sm font-medium transition"
                >
                    Daftar Mekanik
                </button>

                <button
                    @click="activeSubTab = 'ringkasan'"
                    :class="activeSubTab === 'ringkasan'
                        ? 'bg-white text-[#009966] shadow-sm'
                        : 'text-slate-500 hover:text-slate-700'"
                    class="rounded-lg px-3 py-2 text-sm font-medium transition"
                >
                    Ringkasan
                </button>

            </div>

            <!-- Ringkasan Mekanik -->
            <RingkasanMekanik
                v-if="activeSubTab === 'ringkasan'"
                :mekaniks="mekanik"
                @lihat-mekanik="activeSubTab = 'mekanik'; activeFilter = 'aktif'"
            />

            <!-- Daftar Mekanik -->
            <div
                v-else
                class="min-w-0 rounded-2xl border border-slate-200 bg-white p-4 shadow-sm md:p-5"
            >

                <!-- Search dan Kolom -->
                <div class="flex flex-wrap items-center justify-between gap-3">

                    <div class="relative w-full sm:w-[352px]">

                        <svg
                            class="absolute left-3 top-1/2 h-4 w-4 -translate-y-1/2 text-slate-400"
                            fill="none"
                            viewBox="0 0 24 24"
                            stroke="currentColor"
                            stroke-width="1.8"
                        >
                            <circle cx="11" cy="11" r="7" />
                            <path
                                stroke-linecap="round"
                                d="m16 16 4 4"
                            />
                        </svg>

                        <input
                            v-model="search"
                            type="text"
                            placeholder="Cari nama atau kode mekanik..."
                            class="h-10 w-full rounded-lg border border-slate-200 pl-9 pr-3 text-sm outline-none transition focus:border-[#009966] focus:ring-1 focus:ring-[#009966]"
                        />

                    </div>

                    <!-- Pengaturan Kolom -->
                    <div class="relative">

                        <button
                            @click="showColumns = !showColumns"
                            :aria-expanded="showColumns"
                            type="button"
                            class="flex h-10 items-center gap-2 rounded-lg border border-slate-200 px-4 text-sm hover:bg-slate-50"
                        >
                            <svg
                                class="h-4 w-4 text-slate-500"
                                fill="none"
                                viewBox="0 0 24 24"
                                stroke="currentColor"
                                stroke-width="1.8"
                            >
                                <rect
                                    x="3"
                                    y="4"
                                    width="18"
                                    height="16"
                                    rx="2"
                                />
                                <path d="M9 4v16M15 4v16" />
                            </svg>

                            Kolom
                        </button>

                        <div
                            v-if="showColumns"
                            class="absolute right-0 z-20 mt-2 w-52 rounded-xl border border-slate-200 bg-white p-3 shadow-lg"
                        >
                            <div class="mb-3 flex items-center justify-between">
                                <p class="text-xs font-semibold text-slate-700">
                                    Pengaturan kolom
                                </p>

                                <button
                                    @click="showColumns = false"
                                    class="text-slate-400 hover:text-slate-700"
                                    aria-label="Tutup pengaturan kolom"
                                >
                                    ×
                                </button>
                            </div>

                            <label
                                v-for="column in columnOptions"
                                :key="column.key"
                                class="flex cursor-pointer items-center gap-2 rounded-md px-2 py-2 text-sm hover:bg-slate-50"
                            >
                                <input
                                    v-model="columns[column.key]"
                                    type="checkbox"
                                    class="h-4 w-4 accent-[#009966]"
                                />

                                {{ column.label }}
                            </label>
                        </div>

                    </div>

                </div>

                <!-- Filter Status -->
                <div class="mt-4 flex flex-wrap items-center gap-2">

                    <button
                        @click="activeFilter = 'semua'"
                        :class="activeFilter === 'semua'
                            ? 'border-[#009966] bg-[#E6F5F0] text-[#009966]'
                            : 'border-slate-200 text-slate-600 hover:bg-slate-50'"
                        class="rounded-full border px-3.5 py-1.5 text-sm transition"
                    >
                        Semua {{ totalMekanik }}
                    </button>

                    <button
                        @click="activeFilter = 'aktif'"
                        :class="activeFilter === 'aktif'
                            ? 'border-[#009966] bg-[#E6F5F0] text-[#009966]'
                            : 'border-slate-200 text-slate-600 hover:bg-slate-50'"
                        class="rounded-full border px-3.5 py-1.5 text-sm transition"
                    >
                        Aktif {{ totalAktif }}
                    </button>

                    <button
                        @click="activeFilter = 'nonaktif'"
                        :class="activeFilter === 'nonaktif'
                            ? 'border-[#009966] bg-[#E6F5F0] text-[#009966]'
                            : 'border-slate-200 text-slate-600 hover:bg-slate-50'"
                        class="rounded-full border px-3.5 py-1.5 text-sm transition"
                    >
                        Nonaktif {{ totalNonaktif }}
                    </button>

                    <span
                        class="ml-1 text-slate-400"
                        title="Filter berdasarkan status"
                    >
                        ⓘ
                    </span>

                </div>

                <!-- Tabel Mekanik -->
                <div class="mt-5 overflow-x-auto rounded-xl border border-slate-200">

                    <table class="w-full min-w-[900px] text-left text-sm">

                        <!-- Header Tabel -->
                        <thead class="bg-slate-50">
                            <tr class="border-b border-slate-200 text-xs font-semibold text-slate-500">

                                <th class="w-12 px-3 py-3.5"></th>

                                <th class="min-w-[180px] px-4 py-3.5">
                                    Nama Mekanik
                                </th>

                                <th
                                    v-if="columns.jabatan"
                                    class="whitespace-nowrap px-4 py-3.5"
                                >
                                    Jabatan
                                </th>

                                <th
                                    v-if="columns.telepon"
                                    class="whitespace-nowrap px-4 py-3.5"
                                >
                                    Telepon
                                </th>

                                <th
                                    v-if="columns.servis"
                                    class="whitespace-nowrap px-4 py-3.5 text-center"
                                >
                                    Servis Ditangani
                                </th>

                                <th
                                    v-if="columns.status"
                                    class="px-4 py-3.5"
                                >
                                    Status
                                </th>

                                <th class="w-36 px-4 py-3.5 text-center">
                                    Aksi
                                </th>

                            </tr>
                        </thead>

                        <tbody class="divide-y divide-slate-100">

                            <template
                                v-for="item in paginatedMekanik"
                                :key="item.id"
                            >

                                <!-- Baris Data Mekanik -->
                                <tr class="transition-colors hover:bg-slate-50">

                                    <!-- Tombol Detail -->
                                    <td class="px-3 py-4">
                                        <button
                                            @click="toggleDetail(item.id)"
                                            :aria-expanded="showDetail === item.id"
                                            aria-label="Lihat detail mekanik"
                                            type="button"
                                            class="flex h-7 w-7 items-center justify-center rounded-md text-slate-500 hover:bg-slate-200"
                                        >
                                            <svg
                                                class="h-4 w-4 transition-transform"
                                                :class="showDetail === item.id
                                                    ? 'rotate-90'
                                                    : ''"
                                                fill="none"
                                                viewBox="0 0 24 24"
                                                stroke="currentColor"
                                                stroke-width="2"
                                            >
                                                <path
                                                    stroke-linecap="round"
                                                    stroke-linejoin="round"
                                                    d="m9 18 6-6-6-6"
                                                />
                                            </svg>
                                        </button>
                                    </td>

                                    <!-- Nama dan Kode -->
                                    <td class="px-4 py-4">
                                        <div class="flex flex-col gap-1">

                                            <span class="font-semibold text-slate-800">
                                                {{ item.nama }}
                                            </span>

                                            <span class="text-xs text-slate-400">
                                                {{ item.kode }}
                                            </span>

                                        </div>
                                    </td>

                                    <!-- Jabatan -->
                                    <td
                                        v-if="columns.jabatan"
                                        class="whitespace-nowrap px-4 py-4 text-slate-600"
                                    >
                                        {{ item.jabatan }}
                                    </td>

                                    <!-- Telepon -->
                                    <td
                                        v-if="columns.telepon"
                                        class="whitespace-nowrap px-4 py-4 text-slate-600"
                                    >
                                        {{ item.telepon || '-' }}
                                    </td>

                                    <!-- Servis Ditangani -->
                                    <td
                                        v-if="columns.servis"
                                        class="px-4 py-4 text-center"
                                    >
                                        <span class="inline-flex min-w-[36px] items-center justify-center rounded-lg bg-slate-100 px-3 py-1.5 font-medium text-slate-700">
                                            {{ item.servis ?? '-' }}
                                        </span>
                                    </td>

                                    <!-- Status -->
                                    <td
                                        v-if="columns.status"
                                        class="px-4 py-4"
                                    >
                                        <span
                                            class="inline-flex items-center gap-2 whitespace-nowrap rounded-full px-2.5 py-1 text-xs font-medium"
                                            :class="item.aktif
                                                ? 'bg-emerald-50 text-[#009966]'
                                                : 'bg-slate-100 text-slate-500'"
                                        >
                                            <span
                                                class="h-1.5 w-1.5 rounded-full"
                                                :class="item.aktif
                                                    ? 'bg-[#009966]'
                                                    : 'bg-slate-400'"
                                            ></span>

                                            {{ item.aktif ? 'Aktif' : 'Nonaktif' }}
                                        </span>
                                    </td>

                                    <!-- Tombol Aksi -->
                                    <td class="px-4 py-4">

                                        <div class="flex items-center justify-center gap-1">

                                            <!-- Edit -->
                                            <button
                                                @click="emit('edit-mekanik', item)"
                                                :disabled="processing"
                                                type="button"
                                                title="Ubah mekanik"
                                                class="inline-flex items-center gap-1.5 rounded-lg px-2.5 py-2 text-xs font-medium text-slate-600 transition hover:bg-emerald-50 hover:text-[#009966] disabled:opacity-50"
                                            >
                                                <svg
                                                    class="h-4 w-4"
                                                    fill="none"
                                                    viewBox="0 0 24 24"
                                                    stroke="currentColor"
                                                    stroke-width="1.8"
                                                >
                                                    <path
                                                        stroke-linecap="round"
                                                        stroke-linejoin="round"
                                                        d="m16.862 4.487 2.651 2.651M4 20l4.5-.9L19.5 8.1a1.875 1.875 0 0 0-2.652-2.652L5.848 16.45 4 20Z"
                                                    />
                                                </svg>

                                                Ubah
                                            </button>

                                            <!-- Detail Aksi -->
                                            <button
                                                @click="toggleDetail(item.id)"
                                                type="button"
                                                title="Aksi lainnya"
                                                aria-label="Aksi lainnya"
                                                class="flex h-8 w-8 items-center justify-center rounded-lg text-slate-500 hover:bg-slate-100"
                                            >
                                                <svg
                                                    class="h-5 w-5"
                                                    viewBox="0 0 24 24"
                                                    fill="currentColor"
                                                >
                                                    <circle cx="5" cy="12" r="1.5" />
                                                    <circle cx="12" cy="12" r="1.5" />
                                                    <circle cx="19" cy="12" r="1.5" />
                                                </svg>
                                            </button>

                                        </div>

                                    </td>

                                </tr>

                                <!-- Dropdown Detail Mekanik -->
                                <tr v-if="showDetail === item.id">

                                    <td
                                        :colspan="totalColumns"
                                        class="bg-slate-50 px-6 py-5"
                                    >

                                        <div class="grid grid-cols-1 gap-x-10 gap-y-5 sm:grid-cols-2 lg:grid-cols-3">

                                            <div>
                                                <p class="mb-1 text-xs text-slate-500">
                                                    Kode karyawan
                                                </p>
                                                <p class="text-sm font-medium text-slate-800">
                                                    {{ item.kode }}
                                                </p>
                                            </div>

                                            <div>
                                                <p class="mb-1 text-xs text-slate-500">
                                                    Jabatan
                                                </p>
                                                <p class="text-sm font-medium text-slate-800">
                                                    {{ item.jabatan }}
                                                </p>
                                            </div>

                                            <div>
                                                <p class="mb-1 text-xs text-slate-500">
                                                    Nomor HP
                                                </p>
                                                <p class="text-sm font-medium text-slate-800">
                                                    {{ item.telepon || '-' }}
                                                </p>
                                            </div>

                                            <div>
                                                <p class="mb-1 text-xs text-slate-500">
                                                    Cabang
                                                </p>
                                                <p class="text-sm font-medium text-slate-800">
                                                    {{ item.cabang || '-' }}
                                                </p>
                                            </div>

                                            <div>
                                                <p class="mb-1 text-xs text-slate-500">
                                                    Shift
                                                </p>
                                                <p class="text-sm font-medium text-slate-800">
                                                    {{ item.shift || '-' }}
                                                </p>
                                            </div>

                                            <div>
                                                <p class="mb-1 text-xs text-slate-500">
                                                    Tanggal masuk
                                                </p>
                                                <p class="text-sm font-medium text-slate-800">
                                                    {{ formatTanggal(item.tanggal_masuk) }}
                                                </p>
                                            </div>

                                            <div>
                                                <p class="mb-1 text-xs text-slate-500">
                                                    Servis ditangani
                                                </p>
                                                <p class="text-sm font-medium text-slate-800">
                                                    {{ item.servis == null
                                                        ? '-'
                                                        : `${item.servis} servis` }}
                                                </p>
                                            </div>

                                            <div>
                                                <p class="mb-1 text-xs text-slate-500">
                                                    Alamat
                                                </p>
                                                <p class="whitespace-pre-wrap break-words text-sm font-medium text-slate-800">
                                                    {{ item.alamat || '-' }}
                                                </p>
                                            </div>

                                            <div>
                                                <p class="mb-1 text-xs text-slate-500">
                                                    Keterangan
                                                </p>
                                                <p class="whitespace-pre-wrap break-words text-sm font-medium text-slate-800">
                                                    {{ item.catatan || '-' }}
                                                </p>
                                            </div>

                                            <div>
                                                <p class="mb-1 text-xs text-slate-500">
                                                    Status
                                                </p>

                                                <div class="flex items-center gap-2 text-sm font-medium text-slate-800">
                                                    <span
                                                        class="h-2 w-2 rounded-full"
                                                        :class="item.aktif
                                                            ? 'bg-[#009966]'
                                                            : 'bg-slate-400'"
                                                    ></span>

                                                    {{ item.aktif
                                                        ? 'Aktif'
                                                        : 'Nonaktif' }}
                                                </div>
                                            </div>

                                        </div>

                                        <!-- Aksi Tambahan -->
                                        <div class="mt-5 flex flex-wrap items-center justify-end gap-2 border-t border-slate-200 pt-4">

                                            <button
                                                @click="emit('ubah-status', item)"
                                                :disabled="processing"
                                                type="button"
                                                class="rounded-lg border border-slate-200 bg-white px-4 py-2 text-xs font-medium text-slate-600 transition hover:border-[#009966] hover:text-[#009966] disabled:opacity-50"
                                            >
                                                {{ item.aktif
                                                    ? 'Nonaktifkan'
                                                    : 'Aktifkan kembali' }}
                                            </button>

                                            <button
                                                @click="emit('hapus-mekanik', item)"
                                                :disabled="processing"
                                                type="button"
                                                class="inline-flex items-center gap-2 rounded-lg border border-red-200 bg-white px-4 py-2 text-xs font-medium text-red-600 transition hover:bg-red-50 disabled:opacity-50"
                                            >
                                                <svg
                                                    class="h-4 w-4"
                                                    fill="none"
                                                    viewBox="0 0 24 24"
                                                    stroke="currentColor"
                                                    stroke-width="1.8"
                                                >
                                                    <path
                                                        stroke-linecap="round"
                                                        stroke-linejoin="round"
                                                        d="M3 6h18M8 6V3h8v3M5 6l1 15h12l1-15M10 10v7M14 10v7"
                                                    />
                                                </svg>

                                                Hapus
                                            </button>

                                        </div>

                                    </td>

                                </tr>

                            </template>

                            <!-- Data Kosong -->
                            <tr v-if="filteredMekanik.length === 0">

                                <td
                                    :colspan="totalColumns"
                                    class="px-4 py-14 text-center"
                                >

                                    <div class="flex flex-col items-center">

                                        <div class="mb-3 flex h-12 w-12 items-center justify-center rounded-full bg-slate-100 text-slate-400">

                                            <svg
                                                class="h-6 w-6"
                                                fill="none"
                                                viewBox="0 0 24 24"
                                                stroke="currentColor"
                                                stroke-width="1.5"
                                            >
                                                <circle cx="12" cy="8" r="4" />

                                                <path
                                                    stroke-linecap="round"
                                                    stroke-linejoin="round"
                                                    d="M4 21v-2a8 8 0 0 1 16 0v2"
                                                />
                                            </svg>

                                        </div>

                                        <p class="font-medium text-slate-600">
                                            {{ totalMekanik === 0
                                                ? 'Belum ada data mekanik'
                                                : 'Data mekanik tidak ditemukan' }}
                                        </p>

                                        <p class="mt-1 text-xs text-slate-400">
                                            {{ totalMekanik === 0
                                                ? 'Tambahkan mekanik pertama bengkelmu.'
                                                : 'Coba gunakan kata kunci atau filter lainnya.' }}
                                        </p>

                                        <button
                                            v-if="totalMekanik === 0"
                                            @click="emit('tambah-mekanik')"
                                            :disabled="processing"
                                            class="mt-4 rounded-lg bg-[#009966] px-4 py-2 text-xs font-medium text-white hover:bg-[#00875B] disabled:opacity-50"
                                        >
                                            + Tambah Mekanik
                                        </button>

                                    </div>

                                </td>

                            </tr>

                        </tbody>

                    </table>

                </div>

                <!-- Pagination -->
                <div class="mt-5 flex flex-wrap items-center justify-between gap-4 text-sm">

                    <div class="flex flex-wrap items-center gap-2 text-slate-500">

                        <span>Tampilkan</span>

                        <select
                            v-model.number="perPage"
                            class="rounded-lg border border-slate-200 bg-white px-3 py-2 outline-none focus:border-[#009966] focus:ring-1 focus:ring-[#009966]"
                        >
                            <option :value="20">20</option>
                            <option :value="50">50</option>
                            <option :value="100">100</option>
                        </select>

                        <span>per halaman</span>

                        <span class="mx-1 text-slate-300">|</span>

                        <span>
                            Menampilkan

                            <span class="font-medium text-slate-700">
                                {{ firstData }}–{{ lastData }}
                            </span>

                            dari

                            <span class="font-medium text-slate-700">
                                {{ filteredMekanik.length }}
                            </span>

                            data
                        </span>

                    </div>

                    <div class="flex items-center gap-1.5">

                        <button
                            @click="changePage(currentPage - 1)"
                            :disabled="currentPage === 1"
                            aria-label="Halaman sebelumnya"
                            class="flex h-9 w-9 items-center justify-center rounded-lg border border-slate-200 text-slate-600 hover:bg-slate-50 disabled:cursor-not-allowed disabled:opacity-40"
                        >
                            ‹
                        </button>

                        <span class="flex h-9 min-w-[36px] items-center justify-center rounded-lg bg-[#009966] px-3 font-medium text-white">
                            {{ currentPage }}
                        </span>

                        <button
                            @click="changePage(currentPage + 1)"
                            :disabled="currentPage >= totalPages"
                            aria-label="Halaman berikutnya"
                            class="flex h-9 w-9 items-center justify-center rounded-lg border border-slate-200 text-slate-600 hover:bg-slate-50 disabled:cursor-not-allowed disabled:opacity-40"
                        >
                            ›
                        </button>

                    </div>

                </div>

            </div>

        </template>

        <!-- Halaman Kinerja -->
        <Kinerja v-if="activeTab === 'kinerja'" />

    </div>
</template>
