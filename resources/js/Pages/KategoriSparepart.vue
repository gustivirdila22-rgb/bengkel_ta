
<script setup>
import { ref, computed } from 'vue'
import { Head, router, useForm } from '@inertiajs/vue3'
import AppLayout from '@/Layouts/AppLayout.vue'
import DeleteConfirmation from '@/Components/DeleteConfirmation.vue'
import { notify } from '@/notification'
import {
    Search,
    Plus,
    Pencil,
    Trash2,
    Power,
    Download,
    Upload,
    X,
    ChevronDown,
    Info,
    Layers3,
    MoreVertical,
    Eye,
} from 'lucide-vue-next'

defineOptions({ layout: AppLayout })

const props = defineProps({
    kategoriSparepart: {
        type: Array,
        default: () => [],
    },
    kelompokInduk: {
        type: Array,
        default: () => [],
    },
    ringkasan: {
        type: Object,
        default: () => ({
            total: 0,
            aktif: 0,
            nonaktif: 0,
            dipakai: 0,
            totalBarang: 0,
        }),
    },
})

const pencarian = ref('')
const filterStatus = ref('semua')
const modalTerbuka = ref(false)
const kategoriDiedit = ref(null)
const menuTerbuka = ref(null)
const pesanError = ref('')

// STATE DETAIL
const modalDetailTerbuka = ref(false)
const kategoriDilihat = ref(null)

// STATE DROPDOWN
const itemMenuAktif = ref(null)
const posisiMenu = ref({
    top: 0,
    right: 0,
})
const kategoriAkanDihapus = ref(null)
const sedangMenghapus = ref(false)

const pesanKonfirmasiHapus = computed(() => {
    const kategori = kategoriAkanDihapus.value

    return kategori
        ? `Yakin ingin menghapus kategori "${kategori.nama_kategori}"? Tindakan ini tidak dapat dibatalkan.`
        : ''
})

const form = useForm({
    nama_kategori: '',
    parent_id: '',
})

// JUMLAH STATUS
const jumlahStatus = computed(() => ({
    semua: props.kategoriSparepart.length,
    aktif: props.kategoriSparepart.filter(item => item.aktif).length,
    nonaktif: props.kategoriSparepart.filter(item => !item.aktif).length,
}))

// FILTER KATEGORI
const kategoriTerfilter = computed(() => {
    const kata = pencarian.value.toLowerCase()

    return props.kategoriSparepart.filter(item => {
        const cocokCari =
            (item.nama_kategori || '').toLowerCase().includes(kata) ||
            (item.kode_kategori || '').toLowerCase().includes(kata) ||
            (item.parent?.nama_kategori || '').toLowerCase().includes(kata)

        const cocokStatus =
            filterStatus.value === 'semua' ||
            (filterStatus.value === 'aktif' && item.aktif) ||
            (filterStatus.value === 'nonaktif' && !item.aktif)

        return cocokCari && cocokStatus
    })
})

// TAMBAH KATEGORI
const bukaTambah = () => {
    kategoriDiedit.value = null
    pesanError.value = ''

    form.reset()
    form.clearErrors()

    modalTerbuka.value = true
}

// EDIT KATEGORI
const bukaEdit = (item) => {
    kategoriDiedit.value = item
    pesanError.value = ''

    form.clearErrors()
    form.nama_kategori = item.nama_kategori
    form.parent_id = item.parent_id ?? ''

    modalTerbuka.value = true
    menuTerbuka.value = null
    itemMenuAktif.value = null
}

// TUTUP MODAL
const tutupModal = () => {
    if (form.processing) return

    modalTerbuka.value = false
    kategoriDiedit.value = null
    pesanError.value = ''

    form.reset()
    form.clearErrors()
}

// SIMPAN KATEGORI
const simpanKategori = () => {
    pesanError.value = ''

    const options = {
        preserveScroll: true,

        onSuccess: () => {
            modalTerbuka.value = false
            kategoriDiedit.value = null
            form.reset()
            form.clearErrors()
        },

        onError: (errors) => {
            pesanError.value =
                Object.values(errors).find(error => typeof error === 'string') || ''
        },
    }

    if (kategoriDiedit.value) {
        form.put(
            `/kategori-sparepart/${kategoriDiedit.value.id}`,
            options
        )
    } else {
        form.post('/kategori-sparepart', options)
    }
}

// BUKA DROPDOWN TITIK TIGA
const toggleMenu = (event, item) => {
    if (menuTerbuka.value === item.id) {
        menuTerbuka.value = null
        itemMenuAktif.value = null
        return
    }

    const rect = event.currentTarget.getBoundingClientRect()
    const tinggiMenu = 90
    const ruangBawah = window.innerHeight - rect.bottom

    posisiMenu.value = {
        top: ruangBawah < tinggiMenu
            ? Math.max(8, rect.top - tinggiMenu - 6)
            : rect.bottom + 6,
        right: window.innerWidth - rect.right,
    }

    menuTerbuka.value = item.id
    itemMenuAktif.value = item
}

// LIHAT DETAIL KATEGORI
const bukaDetail = (item) => {
    kategoriDilihat.value = item
    modalDetailTerbuka.value = true

    menuTerbuka.value = null
    itemMenuAktif.value = null
}

// TUTUP DETAIL
const tutupDetail = () => {
    modalDetailTerbuka.value = false
    kategoriDilihat.value = null
}

// UBAH STATUS
const ubahStatus = (item) => {
    router.patch(
        `/kategori-sparepart/${item.id}/status`,
        {},
        {
            preserveScroll: true,
            onError: (errors) => {
                notify(
                    errors.status ||
                    'Status kategori gagal diubah.',
                    'error',
                )
            },
        }
    )

    menuTerbuka.value = null
    itemMenuAktif.value = null
}

// HAPUS KATEGORI
const hapusKategori = (item) => {
    kategoriAkanDihapus.value = item
    menuTerbuka.value = null
    itemMenuAktif.value = null
}

const batalkanHapusKategori = () => {
    if (sedangMenghapus.value) return
    kategoriAkanDihapus.value = null
}

const konfirmasiHapusKategori = () => {
    const kategori = kategoriAkanDihapus.value

    if (!kategori || sedangMenghapus.value) return

    router.delete(`/kategori-sparepart/${kategori.id}`, {
        preserveScroll: true,
        onStart: () => {
            sedangMenghapus.value = true
        },
        onSuccess: () => {
            kategoriAkanDihapus.value = null
        },
        onError: (errors) => {
            kategoriAkanDihapus.value = null
            notify(
                errors.delete ||
                'Kategori gagal dihapus.',
                'error',
            )
        },
        onFinish: () => {
            sedangMenghapus.value = false
        },
    })
}

// DOWNLOAD CSV
const downloadCSV = () => {
    const header = [
        'Kode Kategori',
        'Nama Kategori',
        'Kelompok Induk',
        'Jumlah Barang',
        'Status',
    ]

    const rows = props.kategoriSparepart.map(item => [
        item.kode_kategori,
        item.nama_kategori,
        item.parent?.nama_kategori || 'Kelompok',
        item.jumlah_barang || 0,
        item.aktif ? 'Aktif' : 'Nonaktif',
    ])

    const csv = [header, ...rows]
        .map(row =>
            row.map(value =>
                `"${String(value ?? '').replace(/"/g, '""')}"`
            ).join(',')
        )
        .join('\n')

    const blob = new Blob(['\uFEFF' + csv], {
        type: 'text/csv;charset=utf-8;',
    })

    const url = URL.createObjectURL(blob)
    const link = document.createElement('a')

    link.href = url
    link.download = 'kategori-sparepart.csv'
    link.click()

    URL.revokeObjectURL(url)
}
</script>

<template>
    
    <DeleteConfirmation
        :show="Boolean(kategoriAkanDihapus)"
        title="Hapus kategori sparepart?"
        :message="pesanKonfirmasiHapus"
        :processing="sedangMenghapus"
        @confirm="konfirmasiHapusKategori"
        @cancel="batalkanHapusKategori"
    />
    <Head title="Kategori Sparepart" />
     

    <div class="space-y-6">
        <!-- Judul Halaman -->
        <div>
            
            <h1 class="text-2xl font-bold text-slate-800">
                Kategori Sparepart
            </h1>

            <p class="mt-1 text-sm text-slate-500">
                Kelompokkan sparepart berdasarkan jenisnya agar data lebih mudah dikelola.
            </p>
        </div>
        </div>

    <div class="min-h-screen bg-[#f6f8fb] p-5">

        <!-- HEADER AKSI -->
        <div class="mb-5 flex flex-wrap items-center justify-end gap-2">

            <button
                type="button"
                @click="downloadCSV"
                class="inline-flex items-center gap-2 rounded-xl border border-slate-200 bg-white px-4 py-3 text-sm font-medium text-slate-700 transition hover:bg-slate-50"
            >
                <Download :size="17" />
                Download Excel
            </button>

            <button
                type="button"
                disabled
                title="Fitur impor Excel belum tersedia"
                class="inline-flex cursor-not-allowed items-center gap-2 rounded-xl border border-slate-200 bg-white px-4 py-3 text-sm font-medium text-slate-400"
            >
                <Upload :size="17" />
                Upload Excel
            </button>

            <button
                type="button"
                @click="bukaTambah"
                class="inline-flex items-center gap-2 rounded-xl bg-emerald-600 px-5 py-3 text-sm font-semibold text-white shadow-sm transition hover:bg-emerald-700"
            >
                <Plus :size="18" />
                Tambah Kategori
            </button>
        </div>

        <!-- RINGKASAN -->
        <div class="mb-5 flex flex-wrap items-center gap-2">

            <div class="rounded-xl border border-slate-200 bg-white px-4 py-2.5 text-sm">
                <span class="font-bold text-slate-800">
                    {{ props.ringkasan.total }}
                </span>
                <span class="ml-1 text-slate-500">
                    kategori
                </span>
            </div>

            <div class="rounded-xl border border-slate-200 bg-white px-4 py-2.5 text-sm">
                <span class="font-bold text-slate-800">
                    {{ props.ringkasan.dipakai }}
                </span>
                <span class="ml-1 text-slate-500">
                    dipakai
                </span>
                <span class="mx-1 text-slate-300">·</span>
                <span class="font-bold text-slate-800">
                    {{ props.ringkasan.totalBarang }}
                </span>
                <span class="text-slate-500">
                    barang terhubung
                </span>
            </div>
        </div>

        <!-- TABEL KATEGORI -->
        <div class="rounded-3xl border border-slate-100 bg-white p-5 shadow-sm">

            <!-- TOOLBAR -->
            <div class="mb-4 flex flex-col gap-3 sm:flex-row sm:items-center sm:justify-between">

                <div class="relative w-full max-w-sm">
                    <Search
                        :size="17"
                        class="absolute left-3 top-1/2 -translate-y-1/2 text-slate-400"
                    />

                    <input
                        v-model="pencarian"
                        type="text"
                        placeholder="Cari kategori..."
                        class="w-full rounded-xl border border-slate-200 py-3 pl-10 pr-4 text-sm outline-none transition focus:border-emerald-500 focus:ring-2 focus:ring-emerald-100"
                    />
                </div>

                <button
                    type="button"
                    disabled
                    title="Pengaturan kolom belum tersedia"
                    class="inline-flex cursor-not-allowed items-center gap-2 rounded-xl border border-slate-200 px-4 py-3 text-sm font-medium text-slate-400"
                >
                    <Layers3 :size="17" />
                    Kolom
                </button>
            </div>

            <!-- FILTER STATUS -->
            <div class="mb-5 flex flex-wrap items-center gap-2">

                <button
                    v-for="status in [
                        { id: 'semua', label: 'Semua' },
                        { id: 'aktif', label: 'Aktif' },
                        { id: 'nonaktif', label: 'Nonaktif' },
                    ]"
                    :key="status.id"
                    type="button"
                    @click="filterStatus = status.id"
                    class="rounded-full border px-3.5 py-1.5 text-sm font-medium transition"
                    :class="filterStatus === status.id
                        ? 'border-emerald-500 bg-emerald-50 text-emerald-700'
                        : 'border-slate-200 bg-white text-slate-600 hover:bg-slate-50'"
                >
                    {{ status.label }}
                    <span class="ml-1">
                        {{ jumlahStatus[status.id] }}
                    </span>
                </button>

                <Info :size="15" class="text-slate-400" />
            </div>

            <!-- TABEL -->
            <div class="overflow-x-auto">
                <table class="w-full min-w-[850px] text-left">

                    <thead>
                        <tr class="border-b border-slate-200 text-xs text-slate-500">
                            <th class="px-4 py-4 font-medium">Kode</th>
                            <th class="px-4 py-4 font-medium">Nama Kategori</th>
                            <th class="px-4 py-4 font-medium">Kelompok Induk</th>
                            <th class="px-4 py-4 font-medium">Jumlah Barang</th>
                            <th class="px-4 py-4 font-medium">Status</th>
                            <th class="px-4 py-4 text-right font-medium">Aksi</th>
                        </tr>
                    </thead>

                    <tbody>
                        <tr
                            v-for="item in kategoriTerfilter"
                            :key="item.id"
                            class="border-b border-slate-100 transition hover:bg-slate-50/70"
                        >
                            <td class="px-4 py-5 text-sm text-slate-600">
                                {{ item.kode_kategori }}
                            </td>

                            <td class="px-4 py-5">
                                <p class="text-sm font-medium text-slate-900">
                                    {{ item.nama_kategori }}
                                </p>
                                <p
                                    v-if="item.parent"
                                    class="mt-1 text-xs text-slate-400"
                                >
                                    Subkategori
                                </p>
                            </td>

                            <td class="px-4 py-5 text-sm text-slate-600">
                                {{ item.parent?.nama_kategori || 'Kelompok' }}
                            </td>

                            <td class="px-4 py-5 text-sm text-slate-600">
                                <span class="font-medium">
                                    {{ item.jumlah_barang || 0 }}
                                </span>
                                barang
                            </td>

                            <td class="px-4 py-5">
                                <span class="inline-flex items-center gap-2 text-sm text-slate-600">
                                    <span
                                        class="h-2 w-2 rounded-full"
                                        :class="item.aktif
                                            ? 'bg-emerald-500'
                                            : 'bg-slate-400'"
                                    ></span>
                                    {{ item.aktif ? 'Aktif' : 'Nonaktif' }}
                                </span>
                            </td>

                            <td class="px-4 py-5">
                                <div class="flex items-center justify-end gap-2">

                                    <!-- AKTIF / NONAKTIF -->
                                    <button
                                        type="button"
                                        @click="ubahStatus(item)"
                                        class="rounded-lg border border-slate-200 p-2 text-slate-500 transition hover:bg-emerald-50 hover:text-emerald-700"
                                        :title="item.aktif ? 'Nonaktifkan' : 'Aktifkan'"
                                    >
                                        <Power :size="16" />
                                    </button>

                                    <!-- UBAH -->
                                    <button
                                        type="button"
                                        @click="bukaEdit(item)"
                                        class="inline-flex items-center gap-1.5 rounded-lg px-2.5 py-2 text-sm font-medium text-slate-600 transition hover:bg-emerald-50 hover:text-emerald-700"
                                    >
                                        <Pencil :size="15" />
                                        Ubah
                                    </button>

                                    <!-- TITIK TIGA -->
                                    <button
                                        type="button"
                                        @click="toggleMenu($event, item)"
                                        class="rounded-lg p-2 text-slate-400 transition hover:bg-slate-100 hover:text-slate-700"
                                    >
                                        <MoreVertical :size="17" />
                                    </button>

                                </div>
                            </td>
                        </tr>

                        <!-- DATA KOSONG -->
                        <tr v-if="kategoriTerfilter.length === 0">
                            <td colspan="6" class="px-4 py-14 text-center">
                                <Search
                                    :size="30"
                                    class="mx-auto mb-3 text-slate-300"
                                />
                                <p class="text-sm font-medium text-slate-600">
                                    Tidak ada kategori ditemukan
                                </p>
                                <p class="mt-1 text-xs text-slate-400">
                                    Coba ubah kata pencarian atau filter.
                                </p>
                            </td>
                        </tr>
                    </tbody>
                </table>
            </div>

            <!-- FOOTER -->
            <div class="mt-4 border-t border-slate-100 pt-4">
                <p class="text-xs text-slate-500">
                    Menampilkan {{ kategoriTerfilter.length }}
                    dari {{ props.kategoriSparepart.length }} kategori
                </p>
            </div>
        </div>

        <!-- MODAL TAMBAH / EDIT -->
        <Teleport to="body">
            <div
                v-if="modalTerbuka"
                class="fixed inset-0 z-[150] flex items-center justify-center bg-slate-950/50 p-4 backdrop-blur-[2px]"
                @click.self="tutupModal"
            >
                <div class="w-full max-w-lg overflow-hidden rounded-3xl bg-white shadow-2xl">

                    <!-- HEADER -->
                    <div class="flex items-start justify-between border-b border-slate-100 px-6 py-5">
                        <div>
                            <h2 class="text-lg font-semibold text-slate-900">
                                {{ kategoriDiedit ? 'Ubah Kategori' : 'Tambah Kategori' }}
                            </h2>
                            <p class="mt-1 text-sm text-slate-500">
                                {{ kategoriDiedit
                                    ? 'Perbarui informasi kategori sparepart.'
                                    : 'Tambahkan kategori baru. Kode dibuat otomatis oleh sistem.' }}
                            </p>
                        </div>

                        <button
                            type="button"
                            @click="tutupModal"
                            class="rounded-full bg-slate-100 p-2 text-slate-500 transition hover:bg-slate-200"
                        >
                            <X :size="18" />
                        </button>
                    </div>

                    <!-- FORM -->
                    <form @submit.prevent="simpanKategori">
                        <div class="space-y-5 px-6 py-6">

                            <div>
                                <label class="mb-2 block text-sm font-medium text-slate-700">
                                    Nama Kategori
                                    <span class="text-red-500">*</span>
                                </label>

                                <input
                                    v-model="form.nama_kategori"
                                    type="text"
                                    placeholder="Masukkan nama kategori"
                                    class="w-full rounded-xl border border-slate-200 px-4 py-3 text-sm outline-none transition focus:border-emerald-500 focus:ring-2 focus:ring-emerald-100"
                                    :class="{
                                        'border-red-400': form.errors.nama_kategori
                                    }"
                                />

                                <p
                                    v-if="form.errors.nama_kategori"
                                    class="mt-1 text-xs text-red-500"
                                >
                                    {{ form.errors.nama_kategori }}
                                </p>
                            </div>

                            <div>
                                <label class="mb-2 block text-sm font-medium text-slate-700">
                                    Kelompok Induk
                                    <Info :size="14" class="ml-1 inline text-slate-400" />
                                </label>

                                <div class="relative">
                                    <select
                                        v-model="form.parent_id"
                                        class="w-full appearance-none rounded-xl border border-slate-200 bg-white px-4 py-3 pr-10 text-sm text-slate-700 outline-none transition focus:border-emerald-500 focus:ring-2 focus:ring-emerald-100"
                                    >
                                        <option value="">
                                            Tanpa kelompok (kelompok teratas)
                                        </option>

                                        <option
                                            v-for="parent in props.kelompokInduk.filter(item => !kategoriDiedit || item.id !== kategoriDiedit.id)"
                                            :key="parent.id"
                                            :value="parent.id"
                                        >
                                            {{ parent.nama_kategori }}
                                        </option>
                                    </select>

                                    <ChevronDown
                                        :size="17"
                                        class="pointer-events-none absolute right-4 top-1/2 -translate-y-1/2 text-slate-400"
                                    />
                                </div>

                                <p class="mt-2 text-xs text-slate-500">
                                    Boleh dikosongkan — hanya dua tingkat.
                                </p>

                                <p
                                    v-if="form.errors.parent_id"
                                    class="mt-1 text-xs text-red-500"
                                >
                                    {{ form.errors.parent_id }}
                                </p>
                            </div>

                            <p
                                v-if="pesanError"
                                class="rounded-xl bg-red-50 p-3 text-sm text-red-600"
                            >
                                {{ pesanError }}
                            </p>
                        </div>

                        <!-- FOOTER MODAL -->
                        <div class="flex justify-end gap-3 border-t border-slate-100 px-6 py-5">

                            <button
                                type="button"
                                @click="tutupModal"
                                :disabled="form.processing"
                                class="rounded-xl border border-slate-200 px-5 py-2.5 text-sm font-medium text-slate-700 transition hover:bg-slate-50 disabled:opacity-50"
                            >
                                Batal
                            </button>

                            <button
                                type="submit"
                                :disabled="form.processing"
                                class="inline-flex items-center justify-center rounded-xl bg-emerald-600 px-6 py-2.5 text-sm font-semibold text-white shadow-sm transition hover:bg-emerald-700 disabled:cursor-not-allowed disabled:opacity-60"
                            >
                                {{ form.processing ? 'Menyimpan...' : 'Simpan' }}
                            </button>
                        </div>
                    </form>
                </div>
            </div>
        </Teleport>

        <!-- MODAL DETAIL KATEGORI -->
        <Teleport to="body">
            <div
                v-if="modalDetailTerbuka && kategoriDilihat"
                class="fixed inset-0 z-[160] flex items-center justify-center bg-slate-950/50 p-4 backdrop-blur-[2px]"
                @click.self="tutupDetail"
            >
                <div class="w-full max-w-lg overflow-hidden rounded-3xl bg-white shadow-2xl">

                    <!-- HEADER DETAIL -->
                    <div class="flex items-start justify-between border-b border-slate-100 px-6 py-5">
                        <div>
                            <h2 class="text-lg font-semibold text-slate-900">
                                Detail Kategori
                            </h2>
                            <p class="mt-1 text-sm text-slate-500">
                                Informasi lengkap kategori sparepart.
                            </p>
                        </div>

                        <button
                            type="button"
                            @click="tutupDetail"
                            class="rounded-full bg-slate-100 p-2 text-slate-500 transition hover:bg-slate-200"
                        >
                            <X :size="18" />
                        </button>
                    </div>

                    <!-- ISI DETAIL -->
                    <div class="space-y-5 px-6 py-6">

                        <div class="rounded-2xl bg-emerald-50 p-4">
                            <p class="text-xs font-medium text-emerald-600">
                                KODE KATEGORI
                            </p>

                            <p class="mt-1 text-lg font-bold text-emerald-800">
                                {{ kategoriDilihat.kode_kategori }}
                            </p>
                        </div>

                        <div class="grid grid-cols-2 gap-5">

                            <div>
                                <p class="text-xs text-slate-400">
                                    Nama Kategori
                                </p>
                                <p class="mt-1 text-sm font-semibold text-slate-800">
                                    {{ kategoriDilihat.nama_kategori }}
                                </p>
                            </div>

                            <div>
                                <p class="text-xs text-slate-400">
                                    Kelompok Induk
                                </p>
                                <p class="mt-1 text-sm font-semibold text-slate-800">
                                    {{ kategoriDilihat.parent?.nama_kategori || 'Kelompok teratas' }}
                                </p>
                            </div>

                            <div>
                                <p class="text-xs text-slate-400">
                                    Jumlah Barang
                                </p>
                                <p class="mt-1 text-sm font-semibold text-slate-800">
                                    {{ kategoriDilihat.jumlah_barang || 0 }} barang
                                </p>
                            </div>

                            <div>
                                <p class="text-xs text-slate-400">
                                    Status Kategori
                                </p>

                                <span
                                    class="mt-1 inline-flex items-center gap-2 rounded-full px-3 py-1 text-xs font-medium"
                                    :class="kategoriDilihat.aktif
                                        ? 'bg-emerald-50 text-emerald-700'
                                        : 'bg-slate-100 text-slate-600'"
                                >
                                    <span
                                        class="h-2 w-2 rounded-full"
                                        :class="kategoriDilihat.aktif
                                            ? 'bg-emerald-500'
                                            : 'bg-slate-400'"
                                    ></span>

                                    {{ kategoriDilihat.aktif ? 'Aktif' : 'Nonaktif' }}
                                </span>
                            </div>

                        </div>
                    </div>

                    <!-- FOOTER DETAIL -->
                    <div class="flex justify-end border-t border-slate-100 px-6 py-5">
                        <button
                            type="button"
                            @click="tutupDetail"
                            class="rounded-xl bg-emerald-600 px-5 py-2.5 text-sm font-semibold text-white transition hover:bg-emerald-700"
                        >
                            Tutup
                        </button>
                    </div>
                </div>
            </div>
        </Teleport>

        <!-- DROPDOWN TITIK TIGA -->
        <Teleport to="body">
            <div
                v-if="menuTerbuka !== null && itemMenuAktif"
                class="fixed z-[200] w-48 rounded-xl border border-slate-100 bg-white p-1 shadow-xl"
                :style="{
                    top: `${posisiMenu.top}px`,
                    right: `${posisiMenu.right}px`,
                }"
            >
                <!-- LIHAT DETAIL -->
                <button
                    type="button"
                    @click="bukaDetail(itemMenuAktif)"
                    class="flex w-full items-center gap-2 rounded-lg px-3 py-2.5 text-left text-sm text-slate-700 transition hover:bg-emerald-50 hover:text-emerald-700"
                >
                    <Eye :size="15" />
                    Lihat detail
                </button>

                <!-- HAPUS -->
                <button
                    type="button"
                    @click="hapusKategori(itemMenuAktif)"
                    class="flex w-full items-center gap-2 rounded-lg px-3 py-2.5 text-left text-sm text-red-600 transition hover:bg-red-50"
                >
                    <Trash2 :size="15" />
                    Hapus kategori
                </button>
            </div>
        </Teleport>

    </div>
</template>
