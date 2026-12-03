
<script setup>
import { ref, computed } from 'vue'
import { router } from '@inertiajs/vue3'
import AppLayout from '@/Layouts/AppLayout.vue'
import {
    Search, Plus, Download, Upload, Columns3,
    Pencil, Power, MoreVertical, ChevronDown,
    ChevronLeft, ChevronRight, Info, X,
} from 'lucide-vue-next'

const props = defineProps({
    satuan: {
        type: Array,
        default: () => [],
    },
})

const satuan = computed(() => props.satuan ?? [])

const search = ref('')
const activeFilter = ref('semua')
const showColumns = ref(false)

const showAddInput = ref(false)
const newSatuan = ref('')
const editData = ref(null)

const menuId = ref(null)
const menuPosition = ref({ top: 0, left: 0 })
const detailData = ref(null)

// KONFIRMASI STATUS
const confirmStatusData = ref(null)

// KONFIRMASI HAPUS
const deleteData = ref(null)

const perPage = ref(20)
const currentPage = ref(1)

const columns = ref({
    kode: true,
    nama: true,
    jumlah: true,
    status: true,
    aksi: true,
})

const totalSatuan = computed(() => satuan.value.length)

const totalAktif = computed(() =>
    satuan.value.filter(s => s.aktif).length
)

const totalNonaktif = computed(() =>
    satuan.value.filter(s => !s.aktif).length
)

const totalBarang = computed(() =>
    satuan.value.reduce(
        (total, s) => total + Number(s.jumlah || 0), 0
    )
)

const filteredSatuan = computed(() => {
    return satuan.value.filter(item => {
        const keyword = search.value.toLowerCase()

        const cocokSearch =
            String(item.kode ?? '').toLowerCase().includes(keyword) ||
            String(item.nama ?? '').toLowerCase().includes(keyword)

        const cocokFilter =
            activeFilter.value === 'semua' ||
            (activeFilter.value === 'aktif' && item.aktif) ||
            (activeFilter.value === 'nonaktif' && !item.aktif)

        return cocokSearch && cocokFilter
    })
})

const totalPages = computed(() =>
    Math.max(1, Math.ceil(filteredSatuan.value.length / perPage.value))
)

const paginatedSatuan = computed(() => {
    const start = (currentPage.value - 1) * perPage.value
    return filteredSatuan.value.slice(start, start + perPage.value)
})

const startData = computed(() =>
    filteredSatuan.value.length === 0
        ? 0
        : (currentPage.value - 1) * perPage.value + 1
)

const endData = computed(() =>
    Math.min(currentPage.value * perPage.value, filteredSatuan.value.length)
)

// GENERATE KODE OTOMATIS DAN UNIK
function generateKode(nama) {
    const dasar = nama
        .trim()
        .toUpperCase()
        .replace(/[^A-Z0-9]+/g, '-')
        .replace(/^-|-$/g, '')

    let kode = dasar
    let nomor = 1

    const kodeTerpakai = satuan.value.map(s =>
        String(s.kode ?? '').toUpperCase()
    )

    while (kodeTerpakai.includes(kode)) {
        kode = `${dasar}-${nomor}`
        nomor++
    }

    return kode
}

// TAMBAH SATUAN
function openAddModal() {
    newSatuan.value = ''
    showAddInput.value = true
}

function closeAddModal() {
    showAddInput.value = false
    newSatuan.value = ''
}

function addSatuan() {
    const nama = newSatuan.value.trim().toLowerCase()

    if (!nama) {
        alert('Nama satuan wajib diisi.')
        return
    }

    const sudahAda = satuan.value.some(
        s => String(s.nama).toLowerCase() === nama
    )

    if (sudahAda) {
        alert('Satuan tersebut sudah tersedia.')
        return
    }

    const kode = generateKode(nama)

    router.post(
        '/satuan-sparepart',
        {
            kode: kode,
            kode_satuan: kode,
            nama: nama,
        },
        {
            preserveScroll: true,
            onSuccess: () => {
                closeAddModal()
                currentPage.value = 1
                search.value = ''
                activeFilter.value = 'semua'
            },
            onError: (errors) => {
                alert(
                    Object.values(errors).join('\n') ||
                    'Gagal menyimpan satuan.'
                )
            },
        }
    )
}

// EDIT SATUAN
function saveEdit() {
    if (!editData.value) return

    const nama = editData.value.nama.trim().toLowerCase()

    if (!nama) {
        alert('Nama satuan wajib diisi.')
        return
    }

    const sudahAda = satuan.value.some(
        s =>
            s.id !== editData.value.id &&
            String(s.nama).toLowerCase() === nama
    )

    if (sudahAda) {
        alert('Nama satuan tersebut sudah tersedia.')
        return
    }

    const kode = editData.value.kode

    router.put(
        `/satuan-sparepart/${editData.value.id}`,
        {
            kode: kode,
            kode_satuan: kode,
            nama: nama,
        },
        {
            preserveScroll: true,
            onSuccess: () => {
                editData.value = null
            },
            onError: (errors) => {
                alert(
                    Object.values(errors).join('\n') ||
                    'Gagal memperbarui satuan.'
                )
            },
        }
    )
}

// AKTIF / NONAKTIF DENGAN KONFIRMASI
function toggleStatus(item) {
    confirmStatusData.value = item
    menuId.value = null
}

function confirmToggleStatus() {
    if (!confirmStatusData.value) return

    const item = confirmStatusData.value

    router.patch(
        `/satuan-sparepart/${item.id}/status`,
        {},
        {
            preserveScroll: true,
            onSuccess: () => {
                confirmStatusData.value = null
                menuId.value = null
            },
        }
    )
}

// DROPDOWN TITIK TIGA
function openMenu(item, event) {
    if (menuId.value === item.id) {
        menuId.value = null
        return
    }

    const rect = event.currentTarget.getBoundingClientRect()
    const menuWidth = 176
    const menuHeight = 90

    const left = Math.min(
        window.innerWidth - menuWidth - 8,
        Math.max(8, rect.right - menuWidth)
    )

    const top =
        rect.bottom + menuHeight + 8 > window.innerHeight
            ? rect.top - menuHeight - 6
            : rect.bottom + 6

    menuPosition.value = { top, left }
    menuId.value = item.id
}

// DETAIL
function openDetail(item) {
    if (!item) return

    detailData.value = { ...item }
    menuId.value = null
}

function editFromDetail() {
    if (!detailData.value) return

    editData.value = { ...detailData.value }
    detailData.value = null
}

// HAPUS DENGAN POPUP KONFIRMASI
function deleteSatuan(item) {
    if (!item) return

    menuId.value = null
    deleteData.value = item
}

function confirmDelete() {
    if (!deleteData.value) return

    const item = deleteData.value

    router.delete(
        `/satuan-sparepart/${item.id}`,
        {
            preserveScroll: true,
            onSuccess: () => {
                deleteData.value = null

                if (currentPage.value > totalPages.value) {
                    currentPage.value = totalPages.value
                }
            },
            onError: (errors) => {
                alert(
                    Object.values(errors).join('\n') ||
                    'Gagal menghapus satuan.'
                )
            },
        }
    )
}

// EXPORT CSV
function exportExcel() {
    const headers = [
        'Kode',
        'Nama Satuan',
        'Jumlah Barang',
        'Status',
    ]

    const rows = satuan.value.map(s => [
        s.kode,
        s.nama,
        s.jumlah,
        s.aktif ? 'Aktif' : 'Nonaktif',
    ])

    const csv = [headers, ...rows]
        .map(row =>
            row.map(value =>
                `"${String(value ?? '').replace(/"/g, '""')}"`
            ).join(',')
        )
        .join('\n')

    const blob = new Blob(
        ['\uFEFF' + csv],
        { type: 'text/csv;charset=utf-8;' }
    )

    const url = URL.createObjectURL(blob)
    const link = document.createElement('a')

    link.href = url
    link.download = 'data-satuan-sparepart.csv'
    link.click()

    URL.revokeObjectURL(url)
}

// IMPORT
function importFile(event) {
    const file = event.target.files?.[0]

    if (!file) return

    alert(
        `File "${file.name}" dipilih. Fitur import Excel belum terhubung ke backend.`
    )

    event.target.value = ''
}

// PAGINATION
function changePage(page) {
    if (page >= 1 && page <= totalPages.value) {
        currentPage.value = page
    }
}
</script>

<template>
    <AppLayout>

          <Head title="Satuan Sparepart" />
     

    <div class="space-y-6">
        <!-- Judul Halaman -->
        <div>
            
            <h1 class="text-2xl font-bold text-slate-800">
                Satuan Sparepart
            </h1>

            <p class="mt-1 text-sm text-slate-500">
                Atur satuan barang untuk memudahkan pencatatan stok sparepart.
            </p>
        </div>
        </div>
        <div class="min-h-screen bg-slate-50">
            <div class="space-y-6 p-6">

                <!-- TOMBOL ATAS -->
                <div class="flex flex-wrap items-center justify-end gap-3">
                    <button
                        type="button"
                        @click="exportExcel"
                        class="inline-flex items-center gap-2 rounded-lg border border-slate-200 bg-white px-4 py-2.5 text-sm text-slate-700 hover:bg-slate-50"
                    >
                        <Download class="h-4 w-4" />
                        Download Excel
                    </button>

                    <label
                        class="inline-flex cursor-pointer items-center gap-2 rounded-lg border border-slate-200 bg-white px-4 py-2.5 text-sm text-slate-700 hover:bg-slate-50"
                    >
                        <Upload class="h-4 w-4" />
                        Upload Excel
                        <input
                            type="file"
                            accept=".xlsx,.xls,.csv"
                            class="hidden"
                            @change="importFile"
                        />
                    </label>

                    <button
                        type="button"
                        @click="openAddModal"
                        class="inline-flex items-center gap-2 rounded-lg bg-emerald-600 px-4 py-2.5 text-sm font-medium text-white hover:bg-emerald-700"
                    >
                        <Plus class="h-4 w-4" />
                        Tambah Satuan
                    </button>
                </div>

                <!-- RINGKASAN -->
                <div class="flex flex-wrap items-center gap-3">
                    <div class="rounded-xl border border-slate-200 bg-white px-4 py-3 text-sm">
                        <span class="font-semibold text-slate-800">
                            {{ totalSatuan }}
                        </span>
                        <span class="ml-1 text-slate-500">satuan</span>
                    </div>

                    <div class="rounded-xl border border-slate-200 bg-white px-4 py-3 text-sm">
                        <span class="font-semibold text-slate-800">
                            {{ totalAktif }}
                        </span>
                        <span class="ml-1 text-slate-500">
                            dipakai · {{ totalBarang }} barang terhubung
                        </span>
                    </div>
                </div>

                <!-- CARD TABEL -->
                <div class="w-full rounded-2xl border border-slate-200 bg-white p-6 shadow-sm">

                    <!-- SEARCH DAN KOLOM -->
                    <div class="flex flex-wrap items-center justify-between gap-4">
                        <div class="relative w-full max-w-md">
                            <Search
                                class="absolute left-3 top-1/2 h-4 w-4 -translate-y-1/2 text-slate-400"
                            />

                            <input
                                v-model="search"
                                type="text"
                                placeholder="Cari satuan..."
                                class="w-full rounded-lg border border-slate-200 py-3 pl-10 pr-4 text-sm outline-none focus:border-emerald-500 focus:ring-2 focus:ring-emerald-100"
                                @input="currentPage = 1"
                            />
                        </div>

                        <div class="relative">
                            <button
                                type="button"
                                @click="showColumns = !showColumns"
                                class="inline-flex items-center gap-2 rounded-lg border border-slate-200 px-4 py-3 text-sm text-slate-700 hover:bg-slate-50"
                            >
                                <Columns3 class="h-4 w-4" />
                                Kolom
                            </button>

                            <div
                                v-if="showColumns"
                                class="absolute right-0 z-20 mt-2 w-48 rounded-xl border border-slate-200 bg-white p-3 shadow-lg"
                            >
                                <p class="mb-2 text-xs font-semibold text-slate-500">
                                    Tampilkan kolom
                                </p>

                                <label
                                    v-for="(value, key) in columns"
                                    :key="key"
                                    class="flex cursor-pointer items-center gap-2 py-2 text-sm capitalize text-slate-700"
                                >
                                    <input
                                        type="checkbox"
                                        v-model="columns[key]"
                                        class="rounded border-slate-300 text-emerald-600 focus:ring-emerald-500"
                                    />
                                    {{ key === 'jumlah' ? 'Jumlah Barang' : key }}
                                </label>
                            </div>
                        </div>
                    </div>

                    <!-- FILTER -->
                    <div class="mt-5 flex flex-wrap items-center gap-3">
                        <button
                            type="button"
                            @click="activeFilter = 'semua'; currentPage = 1"
                            :class="activeFilter === 'semua'
                                ? 'border-emerald-600 bg-emerald-50 text-emerald-700'
                                : 'border-slate-200 bg-white text-slate-600 hover:bg-slate-50'"
                            class="rounded-full border px-4 py-2 text-sm"
                        >
                            Semua {{ totalSatuan }}
                        </button>

                        <button
                            type="button"
                            @click="activeFilter = 'aktif'; currentPage = 1"
                            :class="activeFilter === 'aktif'
                                ? 'border-emerald-600 bg-emerald-50 text-emerald-700'
                                : 'border-slate-200 bg-white text-slate-600 hover:bg-slate-50'"
                            class="rounded-full border px-4 py-2 text-sm"
                        >
                            Aktif {{ totalAktif }}
                        </button>

                        <button
                            type="button"
                            @click="activeFilter = 'nonaktif'; currentPage = 1"
                            :class="activeFilter === 'nonaktif'
                                ? 'border-emerald-600 bg-emerald-50 text-emerald-700'
                                : 'border-slate-200 bg-white text-slate-600 hover:bg-slate-50'"
                            class="rounded-full border px-4 py-2 text-sm"
                        >
                            Nonaktif {{ totalNonaktif }}
                        </button>

                        <Info class="h-4 w-4 text-slate-400" />
                    </div>

                    <!-- TABEL -->
                    <div class="mt-6 w-full overflow-x-auto">
                        <table class="w-full min-w-[1100px] table-fixed border-collapse text-sm">
                            <colgroup>
                                <col v-if="columns.kode" style="width: 13%" />
                                <col v-if="columns.nama" style="width: 27%" />
                                <col v-if="columns.jumlah" style="width: 27%" />
                                <col v-if="columns.status" style="width: 15%" />
                                <col v-if="columns.aksi" style="width: 18%" />
                            </colgroup>

                            <thead>
                                <tr class="border-b border-slate-200 text-left text-xs text-slate-500">
                                    <th v-if="columns.kode" class="px-5 py-4 font-medium">
                                        Kode
                                    </th>
                                    <th v-if="columns.nama" class="px-5 py-4 font-medium">
                                        Nama Satuan
                                    </th>
                                    <th v-if="columns.jumlah" class="px-5 py-4 font-medium">
                                        Jumlah Barang
                                    </th>
                                    <th v-if="columns.status" class="px-5 py-4 font-medium">
                                        Status
                                    </th>
                                    <th v-if="columns.aksi" class="px-5 py-4 font-medium">
                                        Aksi
                                    </th>
                                </tr>
                            </thead>

                            <tbody>
                                <tr
                                    v-for="item in paginatedSatuan"
                                    :key="item.id"
                                    class="border-b border-slate-100 transition hover:bg-slate-50/70"
                                >
                                    <td
                                        v-if="columns.kode"
                                        class="px-5 py-5 text-slate-700"
                                    >
                                        {{ item.kode }}
                                    </td>

                                    <td
                                        v-if="columns.nama"
                                        class="px-5 py-5 font-medium text-slate-900"
                                    >
                                        {{ item.nama }}
                                    </td>

                                    <td
                                        v-if="columns.jumlah"
                                        class="px-5 py-5 text-slate-700"
                                    >
                                        {{ item.jumlah }} barang
                                    </td>

                                    <td v-if="columns.status" class="px-5 py-5">
                                        <span class="inline-flex items-center gap-2 whitespace-nowrap text-slate-600">
                                            <span
                                                class="h-2 w-2 rounded-full"
                                                :class="item.aktif
                                                    ? 'bg-emerald-500'
                                                    : 'bg-slate-400'"
                                            ></span>
                                            {{ item.aktif ? 'Aktif' : 'Nonaktif' }}
                                        </span>
                                    </td>

                                    <!-- AKSI -->
                                    <td v-if="columns.aksi" class="px-5 py-4">
                                        <div class="flex items-center gap-2 whitespace-nowrap">
                                            <button
                                                type="button"
                                                @click="toggleStatus(item)"
                                                :title="item.aktif ? 'Nonaktifkan' : 'Aktifkan'"
                                                class="rounded-lg border border-slate-200 p-2.5 text-slate-500 transition hover:border-emerald-200 hover:bg-emerald-50 hover:text-emerald-700"
                                            >
                                                <Power class="h-4 w-4" />
                                            </button>

                                            <button
                                                type="button"
                                                @click="editData = { ...item }"
                                                class="inline-flex items-center gap-2 rounded-lg px-2 py-2.5 text-slate-600 transition hover:bg-slate-50 hover:text-emerald-700"
                                            >
                                                <Pencil class="h-4 w-4" />
                                                Ubah
                                            </button>

                                            <button
                                                type="button"
                                                @click="openMenu(item, $event)"
                                                class="rounded-lg p-2.5 text-slate-500 transition hover:bg-slate-100"
                                            >
                                                <MoreVertical class="h-4 w-4" />
                                            </button>
                                        </div>
                                    </td>
                                </tr>

                                <!-- DATA KOSONG -->
                                <tr v-if="paginatedSatuan.length === 0">
                                    <td
                                        :colspan="Object.values(columns).filter(Boolean).length"
                                        class="px-5 py-14 text-center text-sm text-slate-400"
                                    >
                                        Data satuan tidak ditemukan.
                                    </td>
                                </tr>
                            </tbody>
                        </table>
                    </div>

                    <!-- PAGINATION -->
                    <div class="mt-6 flex flex-wrap items-center justify-between gap-4 border-t border-slate-100 pt-5">
                        <div class="flex flex-wrap items-center gap-3 text-sm text-slate-500">
                            <span>Tampilkan</span>

                            <div class="relative">
                                <select
                                    v-model.number="perPage"
                                    @change="currentPage = 1"
                                    class="appearance-none rounded-lg border border-slate-200 bg-white py-2.5 pl-3 pr-9 text-sm outline-none focus:border-emerald-500"
                                >
                                    <option :value="10">10</option>
                                    <option :value="20">20</option>
                                    <option :value="50">50</option>
                                    <option :value="100">100</option>
                                </select>

                                <ChevronDown
                                    class="pointer-events-none absolute right-2 top-1/2 h-4 w-4 -translate-y-1/2 text-slate-400"
                                />
                            </div>

                            <span>per halaman</span>
                            <span>·</span>

                            <span>
                                Menampilkan {{ startData }}–{{ endData }} dari {{ filteredSatuan.length }} data
                            </span>
                        </div>

                        <div class="flex items-center gap-2">
                            <button
                                type="button"
                                @click="changePage(currentPage - 1)"
                                :disabled="currentPage === 1"
                                class="rounded-lg border border-slate-200 p-2.5 text-slate-500 transition hover:bg-slate-50 disabled:opacity-40"
                            >
                                <ChevronLeft class="h-4 w-4" />
                            </button>

                            <button
                                type="button"
                                class="min-w-10 rounded-lg bg-emerald-600 px-3 py-2.5 text-sm font-medium text-white"
                            >
                                {{ currentPage }}
                            </button>

                            <button
                                type="button"
                                @click="changePage(currentPage + 1)"
                                :disabled="currentPage >= totalPages"
                                class="rounded-lg border border-slate-200 p-2.5 text-slate-500 transition hover:bg-slate-50 disabled:opacity-40"
                            >
                                <ChevronRight class="h-4 w-4" />
                            </button>
                        </div>
                    </div>
                </div>
            </div>

            <!-- DROPDOWN TITIK TIGA -->
            <Teleport to="body">
                <div
                    v-if="menuId !== null"
                    class="fixed inset-0 z-[100]"
                    @click="menuId = null"
                >
                    <div
                        class="fixed z-[101] w-44 rounded-xl border border-slate-200 bg-white p-1.5 shadow-xl"
                        :style="{
                            top: menuPosition.top + 'px',
                            left: menuPosition.left + 'px'
                        }"
                        @click.stop
                    >
                        <button
                            type="button"
                            @click="openDetail(satuan.find(s => s.id === menuId))"
                            class="w-full rounded-lg px-3 py-2.5 text-left text-sm text-slate-700 hover:bg-slate-50"
                        >
                            Lihat detail
                        </button>

                        <button
                            type="button"
                            @click="deleteSatuan(satuan.find(s => s.id === menuId))"
                            class="w-full rounded-lg px-3 py-2.5 text-left text-sm text-red-600 hover:bg-red-50"
                        >
                            Hapus
                        </button>
                    </div>
                </div>
            </Teleport>

            <!-- MODAL TAMBAH -->
            <div
                v-if="showAddInput"
                class="fixed inset-0 z-[110] flex items-center justify-center bg-slate-900/40 p-4 backdrop-blur-[2px]"
                @click.self="closeAddModal"
            >
                <div class="w-full max-w-lg overflow-hidden rounded-[28px] bg-white shadow-2xl">
                    <div class="flex items-start justify-between border-b border-slate-100 px-7 py-5">
                        <div>
                            <h2 class="text-xl font-semibold text-slate-900">
                                Tambah Satuan
                            </h2>
                            <p class="mt-1 text-sm text-slate-500">
                                Kode satuan dibuat otomatis oleh sistem.
                            </p>
                        </div>

                        <button
                            type="button"
                            @click="closeAddModal"
                            class="flex h-10 w-10 items-center justify-center rounded-full bg-slate-100 text-slate-500 hover:bg-slate-200"
                        >
                            <X class="h-5 w-5" />
                        </button>
                    </div>

                    <div class="px-7 py-6">
                        <label class="mb-2 flex items-center gap-1 text-sm font-medium text-slate-700">
                            Nama Satuan
                            <span class="text-red-500">*</span>
                        </label>

                        <input
                            v-model="newSatuan"
                            type="text"
                            placeholder="Masukkan nama satuan"
                            @keyup.enter.prevent="addSatuan"
                            class="w-full rounded-xl border border-slate-200 px-4 py-3 text-sm outline-none focus:border-emerald-500 focus:ring-2 focus:ring-emerald-100"
                        />
                    </div>

                    <div class="flex justify-end gap-3 border-t border-slate-100 px-7 py-5">
                        <button
                            type="button"
                            @click="closeAddModal"
                            class="rounded-xl border border-slate-200 px-5 py-3 text-sm text-slate-700 hover:bg-slate-50"
                        >
                            Batal
                        </button>

                        <button
                            type="button"
                            @click="addSatuan"
                            :disabled="!newSatuan.trim()"
                            class="rounded-xl bg-emerald-600 px-5 py-3 text-sm font-semibold text-white hover:bg-emerald-700 disabled:opacity-50"
                        >
                            Simpan
                        </button>
                    </div>
                </div>
            </div>

            <!-- MODAL DETAIL -->
            <div
                v-if="detailData"
                class="fixed inset-0 z-[110] flex items-center justify-center bg-slate-900/40 p-4"
                @click.self="detailData = null"
            >
                <div class="w-full max-w-lg overflow-hidden rounded-[28px] bg-white shadow-2xl">
                    <div class="flex items-start justify-between px-7 py-5">
                        <div>
                            <h2 class="text-xl font-semibold text-slate-900">
                                {{ detailData.nama }}
                            </h2>
                            <p class="mt-1 text-sm uppercase text-slate-500">
                                {{ detailData.kode }}
                            </p>
                        </div>

                        <button
                            type="button"
                            @click="detailData = null"
                            class="flex h-11 w-11 items-center justify-center rounded-full bg-slate-100 text-slate-500 hover:bg-slate-200"
                        >
                            <X class="h-5 w-5" />
                        </button>
                    </div>

                    <div class="border-y border-slate-100 px-7 py-6">
                        <div class="grid grid-cols-2 gap-6">
                            <div>
                                <p class="text-sm text-slate-500">Kode</p>
                                <p class="mt-1 text-base font-medium text-slate-900">
                                    {{ detailData.kode }}
                                </p>
                            </div>

                            <div>
                                <p class="text-sm text-slate-500">Dipakai barang</p>
                                <p class="mt-1 text-base font-medium text-slate-900">
                                    {{ detailData.jumlah }} barang
                                </p>
                            </div>
                        </div>

                        <div class="mt-6">
                            <p class="text-sm text-slate-500">Status</p>

                            <div class="mt-2 flex items-center gap-2">
                                <span
                                    class="h-2.5 w-2.5 rounded-full"
                                    :class="detailData.aktif
                                        ? 'bg-emerald-500'
                                        : 'bg-slate-400'"
                                ></span>

                                <span class="text-base text-slate-700">
                                    {{ detailData.aktif ? 'Aktif' : 'Nonaktif' }}
                                </span>
                            </div>
                        </div>
                    </div>

                    <div class="flex justify-end gap-3 px-7 py-5">
                        <button
                            type="button"
                            @click="detailData = null"
                            class="rounded-xl border border-slate-200 px-5 py-3 text-sm text-slate-700 hover:bg-slate-50"
                        >
                            Tutup
                        </button>

                        <button
                            type="button"
                            @click="editFromDetail"
                            class="rounded-xl bg-emerald-600 px-5 py-3 text-sm font-semibold text-white hover:bg-emerald-700"
                        >
                            Ubah
                        </button>
                    </div>
                </div>
            </div>

            <!-- MODAL EDIT -->
            <div
                v-if="editData"
                class="fixed inset-0 z-[110] flex items-center justify-center bg-slate-900/40 p-4"
                @click.self="editData = null"
            >
                <div class="w-full max-w-md rounded-2xl bg-white p-6 shadow-xl">
                    <div class="mb-5 flex items-center justify-between">
                        <h2 class="text-lg font-semibold text-slate-800">
                            Ubah Satuan
                        </h2>

                        <button
                            type="button"
                            @click="editData = null"
                            class="rounded-lg p-1 text-slate-400 hover:bg-slate-100"
                        >
                            <X class="h-5 w-5" />
                        </button>
                    </div>

                    <label class="mb-2 block text-sm font-medium text-slate-700">
                        Nama Satuan
                    </label>

                    <input
                        v-model="editData.nama"
                        @keyup.enter="saveEdit"
                        class="w-full rounded-lg border border-slate-200 px-4 py-3 text-sm outline-none focus:border-emerald-500 focus:ring-2 focus:ring-emerald-100"
                        placeholder="Masukkan nama satuan"
                    />

                    <div class="mt-6 flex justify-end gap-3">
                        <button
                            type="button"
                            @click="editData = null"
                            class="rounded-lg border border-slate-200 px-4 py-2.5 text-sm text-slate-600 hover:bg-slate-50"
                        >
                            Batal
                        </button>

                        <button
                            type="button"
                            @click="saveEdit"
                            class="rounded-lg bg-emerald-600 px-4 py-2.5 text-sm font-medium text-white hover:bg-emerald-700"
                        >
                            Simpan
                        </button>
                    </div>
                </div>
            </div>

            <!-- MODAL KONFIRMASI AKTIF / NONAKTIF -->
            <div
                v-if="confirmStatusData"
                class="fixed inset-0 z-[120] flex items-center justify-center bg-slate-900/40 p-4 backdrop-blur-[2px]"
                @click.self="confirmStatusData = null"
            >
                <div class="w-full max-w-md overflow-hidden rounded-2xl bg-white shadow-2xl">
                    <div class="flex items-start justify-between px-6 pt-6">
                        <div>
                            <h2 class="text-lg font-semibold text-slate-900">
                                {{ confirmStatusData.aktif ? 'Nonaktifkan' : 'Aktifkan' }}
                                satuan {{ confirmStatusData.nama }}?
                            </h2>

                            <p class="mt-2 text-sm leading-relaxed text-slate-500">
                                <template v-if="confirmStatusData.aktif">
                                    Satuan {{ confirmStatusData.nama }} tidak akan muncul lagi
                                    sebagai pilihan saat mengisi transaksi baru. Data lama
                                    yang memakainya tetap utuh.
                                </template>

                                <template v-else>
                                    Satuan {{ confirmStatusData.nama }} akan kembali muncul
                                    sebagai pilihan saat mengisi transaksi baru.
                                </template>
                            </p>
                        </div>

                        <button
                            type="button"
                            @click="confirmStatusData = null"
                            class="ml-3 rounded-lg p-1 text-slate-400 hover:bg-slate-100"
                        >
                            <X class="h-5 w-5" />
                        </button>
                    </div>

                    <div class="flex justify-end gap-3 px-6 py-5">
                        <button
                            type="button"
                            @click="confirmStatusData = null"
                            class="rounded-xl border border-slate-200 px-4 py-2.5 text-sm font-medium text-slate-700 hover:bg-slate-50"
                        >
                            Batal
                        </button>

                        <button
                            type="button"
                            @click="confirmToggleStatus"
                            class="rounded-xl bg-emerald-600 px-4 py-2.5 text-sm font-semibold text-white hover:bg-emerald-700"
                        >
                            {{ confirmStatusData.aktif ? 'Ya, Nonaktifkan' : 'Ya, Aktifkan' }}
                        </button>
                    </div>
                </div>
            </div>

            <!-- MODAL KONFIRMASI HAPUS -->
            <div
                v-if="deleteData"
                class="fixed inset-0 z-[130] flex items-center justify-center bg-slate-900/40 p-4 backdrop-blur-[2px]"
                @click.self="deleteData = null"
            >
                <div class="w-full max-w-md overflow-hidden rounded-2xl bg-white shadow-2xl">
                    <div class="flex items-start justify-between px-6 pt-6">
                        <div>
                            <h2 class="text-lg font-semibold text-slate-900">
                                Hapus satuan?
                            </h2>

                            <p class="mt-2 text-sm leading-relaxed text-slate-500">
                                "{{ deleteData.nama }}" akan dihapus dari daftar.
                                <br />
                                Riwayat yang memuat satuan ini tetap tersimpan.
                            </p>
                        </div>

                        <button
                            type="button"
                            @click="deleteData = null"
                            class="ml-3 rounded-lg p-1 text-slate-400 hover:bg-slate-100"
                        >
                            <X class="h-5 w-5" />
                        </button>
                    </div>

                    <div class="flex justify-end gap-3 px-6 py-5">
                        <button
                            type="button"
                            @click="deleteData = null"
                            class="rounded-xl border border-slate-200 px-4 py-2.5 text-sm font-medium text-slate-700 hover:bg-slate-50"
                        >
                            Batal
                        </button>

                        <button
                            type="button"
                            @click="confirmDelete"
                            class="rounded-xl bg-red-600 px-4 py-2.5 text-sm font-semibold text-white hover:bg-red-700"
                        >
                            Ya, Hapus
                        </button>
                    </div>
                </div>
            </div>

        </div>
    </AppLayout>
</template>
