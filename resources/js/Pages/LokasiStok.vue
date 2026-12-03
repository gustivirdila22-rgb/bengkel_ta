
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
    Info,
    MoreVertical,
    Eye,
    MapPin,
} from 'lucide-vue-next'

defineOptions({ layout: AppLayout })

const props = defineProps({
    lokasiStok: {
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
const halamanAktif = ref(1)
const perHalaman = ref(20)

const modalTerbuka = ref(false)
const modalDetailTerbuka = ref(false)
const lokasiDiedit = ref(null)
const lokasiDilihat = ref(null)

const menuTerbuka = ref(null)
const itemMenuAktif = ref(null)
const posisiMenu = ref({ top: 0, right: 0 })
const pesanError = ref('')
const lokasiAkanDihapus = ref(null)
const sedangMenghapus = ref(false)

const pesanKonfirmasiHapus = computed(() => {
    const lokasi = lokasiAkanDihapus.value

    return lokasi
        ? `Yakin ingin menghapus lokasi "${lokasi.nama_lokasi}"? Tindakan ini tidak dapat dibatalkan.`
        : ''
})

const form = useForm({
    nama_lokasi: '',
})

// JUMLAH STATUS
const jumlahStatus = computed(() => ({
    semua: props.lokasiStok.length,
    aktif: props.lokasiStok.filter(item => item.aktif).length,
    nonaktif: props.lokasiStok.filter(item => !item.aktif).length,
}))

// FILTER LOKASI
const lokasiTerfilter = computed(() => {
    const kata = pencarian.value.toLowerCase()

    return props.lokasiStok.filter(item => {
        const cocokCari =
            (item.kode_lokasi || '').toLowerCase().includes(kata) ||
            (item.nama_lokasi || '').toLowerCase().includes(kata)

        const cocokStatus =
            filterStatus.value === 'semua' ||
            (filterStatus.value === 'aktif' && item.aktif) ||
            (filterStatus.value === 'nonaktif' && !item.aktif)

        return cocokCari && cocokStatus
    })
})

// PAGINATION
const totalHalaman = computed(() =>
    Math.max(1, Math.ceil(lokasiTerfilter.value.length / perHalaman.value))
)

const lokasiDitampilkan = computed(() => {
    const awal = (halamanAktif.value - 1) * perHalaman.value

    return lokasiTerfilter.value.slice(
        awal,
        awal + perHalaman.value
    )
})

const nomorAwal = computed(() =>
    lokasiTerfilter.value.length === 0
        ? 0
        : (halamanAktif.value - 1) * perHalaman.value + 1
)

const nomorAkhir = computed(() =>
    Math.min(
        halamanAktif.value * perHalaman.value,
        lokasiTerfilter.value.length
    )
)

// TAMBAH LOKASI
const bukaTambah = () => {
    lokasiDiedit.value = null
    pesanError.value = ''

    form.reset()
    form.clearErrors()

    modalTerbuka.value = true
}

// EDIT LOKASI
const bukaEdit = (item) => {
    lokasiDiedit.value = item
    pesanError.value = ''

    form.clearErrors()
    form.nama_lokasi = item.nama_lokasi

    modalTerbuka.value = true
    tutupMenu()
}

// TUTUP MODAL
const tutupModal = () => {
    if (form.processing) return

    modalTerbuka.value = false
    lokasiDiedit.value = null
    pesanError.value = ''

    form.reset()
    form.clearErrors()
}

// SIMPAN LOKASI
const simpanLokasi = () => {
    pesanError.value = ''

    const options = {
        preserveScroll: true,

        onSuccess: () => {
            modalTerbuka.value = false
            lokasiDiedit.value = null
            form.reset()
            form.clearErrors()
        },

        onError: (errors) => {
            pesanError.value =
                Object.values(errors).find(
                    error => typeof error === 'string'
                ) || ''
        },
    }

    if (lokasiDiedit.value) {
        form.put(
            `/lokasi-stok/${lokasiDiedit.value.id}`,
            options
        )
    } else {
        form.post('/lokasi-stok', options)
    }
}

// DROPDOWN TITIK TIGA
const toggleMenu = (event, item) => {
    if (menuTerbuka.value === item.id) {
        tutupMenu()
        return
    }

    const rect = event.currentTarget.getBoundingClientRect()
    const tinggiMenu = 135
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

const tutupMenu = () => {
    menuTerbuka.value = null
    itemMenuAktif.value = null
}

// LIHAT DETAIL
const bukaDetail = (item) => {
    lokasiDilihat.value = item
    modalDetailTerbuka.value = true
    tutupMenu()
}

const tutupDetail = () => {
    modalDetailTerbuka.value = false
    lokasiDilihat.value = null
}

// UBAH STATUS
const ubahStatus = (item) => {
    router.patch(
        `/lokasi-stok/${item.id}/status`,
        {},
        {
            preserveScroll: true,
            onError: (errors) => {
                notify(errors.status || 'Status lokasi gagal diubah.', 'error')
            },
        }
    )

    tutupMenu()
}

// HAPUS LOKASI
const hapusLokasi = (item) => {
    lokasiAkanDihapus.value = item
    tutupMenu()
}

const batalkanHapusLokasi = () => {
    if (sedangMenghapus.value) return
    lokasiAkanDihapus.value = null
}

const konfirmasiHapusLokasi = () => {
    const lokasi = lokasiAkanDihapus.value

    if (!lokasi || sedangMenghapus.value) return

    router.delete(`/lokasi-stok/${lokasi.id}`, {
        preserveScroll: true,
        onStart: () => {
            sedangMenghapus.value = true
        },
        onSuccess: () => {
            lokasiAkanDihapus.value = null
        },
        onError: (errors) => {
            lokasiAkanDihapus.value = null
            notify(errors.delete || 'Lokasi gagal dihapus.', 'error')
        },
        onFinish: () => {
            sedangMenghapus.value = false
        },
    })
}

// DOWNLOAD CSV
const downloadCSV = () => {
    const header = [
        'Kode Lokasi',
        'Nama Lokasi',
        'Jumlah Barang',
        'Status',
    ]

    const rows = props.lokasiStok.map(item => [
        item.kode_lokasi,
        item.nama_lokasi,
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
    link.download = 'daftar-lokasi-stok.csv'
    link.click()

    URL.revokeObjectURL(url)
}
</script>

<template>
    <DeleteConfirmation
        :show="Boolean(lokasiAkanDihapus)"
        title="Hapus lokasi stok?"
        :message="pesanKonfirmasiHapus"
        :processing="sedangMenghapus"
        @confirm="konfirmasiHapusLokasi"
        @cancel="batalkanHapusLokasi"
    />
    <Head title="Lokasi Stok" />
   
     
     

    <div class="space-y-6">
        <!-- Judul Halaman -->
        <div>
            
            <h1 class="text-2xl font-bold text-slate-800">
                Lokasi Stok
            </h1>

            <p class="mt-1 text-sm text-slate-500">
              Atur lokasi penyimpanan sparepart agar stok mudah ditemukan dan dipantau.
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
                Tambah Lokasi
            </button>
        </div>

        <!-- RINGKASAN -->
        <div class="mb-5 flex flex-wrap items-center gap-2">

            <div class="rounded-xl border border-slate-200 bg-white px-4 py-2.5 text-sm">
                <span class="font-bold text-slate-800">
                    {{ props.ringkasan.total }}
                </span>
                <span class="ml-1 text-slate-500">
                    lokasi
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

        <!-- TABEL LOKASI -->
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
                        @input="halamanAktif = 1"
                        type="text"
                        placeholder="Cari lokasi..."
                        class="w-full rounded-xl border border-slate-200 py-3 pl-10 pr-4 text-sm outline-none transition focus:border-emerald-500 focus:ring-2 focus:ring-emerald-100"
                    />
                </div>

                <button
                    type="button"
                    disabled
                    title="Pengaturan kolom belum tersedia"
                    class="inline-flex cursor-not-allowed items-center gap-2 rounded-xl border border-slate-200 px-4 py-3 text-sm font-medium text-slate-400"
                >
                    <Info :size="17" />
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
                    @click="filterStatus = status.id; halamanAktif = 1"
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
            </div>

            <!-- TABEL -->
            <div class="overflow-x-auto">
                <table class="w-full min-w-[750px] text-left">

                    <thead>
                        <tr class="border-b border-slate-200 text-xs text-slate-500">
                            <th class="px-4 py-4 font-medium">Kode</th>
                            <th class="px-4 py-4 font-medium">Nama Lokasi</th>
                            <th class="px-4 py-4 font-medium">Jumlah Barang</th>
                            <th class="px-4 py-4 font-medium">Status</th>
                            <th class="px-4 py-4 text-right font-medium">Aksi</th>
                        </tr>
                    </thead>

                    <tbody>
                        <tr
                            v-for="item in lokasiDitampilkan"
                            :key="item.id"
                            class="border-b border-slate-100 transition hover:bg-slate-50/70"
                        >
                            <td class="px-4 py-5 text-sm text-slate-600">
                                {{ item.kode_lokasi }}
                            </td>

                            <td class="px-4 py-5">
                                <p class="text-sm font-semibold text-slate-900">
                                    {{ item.nama_lokasi }}
                                </p>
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

                                    <button
                                        type="button"
                                        @click="ubahStatus(item)"
                                        class="rounded-lg border border-slate-200 p-2 text-slate-500 transition hover:bg-emerald-50 hover:text-emerald-700"
                                        :title="item.aktif ? 'Nonaktifkan' : 'Aktifkan'"
                                    >
                                        <Power :size="16" />
                                    </button>

                                    <button
                                        type="button"
                                        @click="bukaEdit(item)"
                                        class="inline-flex items-center gap-1.5 rounded-lg px-2.5 py-2 text-sm font-medium text-slate-600 transition hover:bg-emerald-50 hover:text-emerald-700"
                                    >
                                        <Pencil :size="15" />
                                        Ubah
                                    </button>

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
                        <tr v-if="lokasiDitampilkan.length === 0">
                            <td colspan="5" class="px-4 py-14 text-center">
                                <MapPin
                                    :size="30"
                                    class="mx-auto mb-3 text-slate-300"
                                />
                                <p class="text-sm font-medium text-slate-600">
                                    Tidak ada lokasi ditemukan
                                </p>
                                <p class="mt-1 text-xs text-slate-400">
                                    Coba ubah kata pencarian atau filter.
                                </p>
                            </td>
                        </tr>
                    </tbody>
                </table>
            </div>

            <!-- FOOTER PAGINATION -->
            <div class="mt-4 flex flex-wrap items-center justify-between gap-4 border-t border-slate-100 pt-4">

                <div class="flex items-center gap-2 text-xs text-slate-500">
                    <span>Tampilkan</span>

                    <select
                        v-model.number="perHalaman"
                        @change="halamanAktif = 1"
                        class="rounded-lg border border-slate-200 bg-white px-2 py-1.5 text-xs outline-none focus:border-emerald-500"
                    >
                        <option :value="10">10</option>
                        <option :value="20">20</option>
                        <option :value="50">50</option>
                        <option :value="100">100</option>
                    </select>

                    <span>per halaman</span>
                    <span class="mx-1 text-slate-300">·</span>

                    Menampilkan {{ nomorAwal }}–{{ nomorAkhir }}
                    dari {{ lokasiTerfilter.length }} data
                </div>

                <div class="flex items-center gap-1">
                    <button
                        type="button"
                        @click="halamanAktif = Math.max(1, halamanAktif - 1)"
                        :disabled="halamanAktif === 1"
                        class="rounded-lg border border-slate-200 px-3 py-2 text-sm text-slate-600 transition hover:bg-slate-50 disabled:cursor-not-allowed disabled:opacity-40"
                    >
                        &lt;
                    </button>

                    <button
                        type="button"
                        v-for="halaman in totalHalaman"
                        :key="halaman"
                        @click="halamanAktif = halaman"
                        class="min-w-9 rounded-lg border px-3 py-2 text-sm transition"
                        :class="halamanAktif === halaman
                            ? 'border-emerald-600 bg-emerald-600 text-white'
                            : 'border-slate-200 text-slate-600 hover:bg-slate-50'"
                    >
                        {{ halaman }}
                    </button>

                    <button
                        type="button"
                        @click="halamanAktif = Math.min(totalHalaman, halamanAktif + 1)"
                        :disabled="halamanAktif === totalHalaman"
                        class="rounded-lg border border-slate-200 px-3 py-2 text-sm text-slate-600 transition hover:bg-slate-50 disabled:cursor-not-allowed disabled:opacity-40"
                    >
                        &gt;
                    </button>
                </div>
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

                    <div class="flex items-start justify-between border-b border-slate-100 px-6 py-5">
                        <div>
                            <h2 class="text-lg font-semibold text-slate-900">
                                {{ lokasiDiedit ? 'Ubah Lokasi' : 'Tambah Lokasi' }}
                            </h2>
                            <p class="mt-1 text-sm text-slate-500">
                                {{ lokasiDiedit
                                    ? 'Perbarui informasi lokasi penyimpanan.'
                                    : 'Tambahkan lokasi penyimpanan baru. Kode dibuat otomatis oleh sistem.' }}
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

                    <form @submit.prevent="simpanLokasi">
                        <div class="space-y-5 px-6 py-6">

                            <div v-if="lokasiDiedit">
                                <label class="mb-2 block text-sm font-medium text-slate-700">
                                    Kode Lokasi
                                </label>

                                <input
                                    :value="lokasiDiedit.kode_lokasi"
                                    disabled
                                    class="w-full rounded-xl border border-slate-200 bg-slate-50 px-4 py-3 text-sm text-slate-500"
                                />
                            </div>

                            <div>
                                <label class="mb-2 block text-sm font-medium text-slate-700">
                                    Nama Lokasi
                                    <span class="text-red-500">*</span>
                                </label>

                                <input
                                    v-model="form.nama_lokasi"
                                    type="text"
                                    placeholder="Contoh: Gudang Utama"
                                    class="w-full rounded-xl border border-slate-200 px-4 py-3 text-sm outline-none transition focus:border-emerald-500 focus:ring-2 focus:ring-emerald-100"
                                    :class="{
                                        'border-red-400': form.errors.nama_lokasi
                                    }"
                                />

                                <p
                                    v-if="form.errors.nama_lokasi"
                                    class="mt-1 text-xs text-red-500"
                                >
                                    {{ form.errors.nama_lokasi }}
                                </p>
                            </div>

                            <p
                                v-if="pesanError"
                                class="rounded-xl bg-red-50 p-3 text-sm text-red-600"
                            >
                                {{ pesanError }}
                            </p>
                        </div>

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

        <!-- MODAL DETAIL -->
        <Teleport to="body">
            <div
                v-if="modalDetailTerbuka && lokasiDilihat"
                class="fixed inset-0 z-[160] flex items-center justify-center bg-slate-950/50 p-4 backdrop-blur-[2px]"
                @click.self="tutupDetail"
            >
                <div class="w-full max-w-lg overflow-hidden rounded-3xl bg-white shadow-2xl">

                    <div class="flex items-start justify-between border-b border-slate-100 px-6 py-5">
                        <div>
                            <h2 class="text-lg font-semibold text-slate-900">
                                Detail Lokasi
                            </h2>
                            <p class="mt-1 text-sm text-slate-500">
                                Informasi lengkap lokasi penyimpanan.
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

                    <div class="space-y-5 px-6 py-6">

                        <div class="rounded-2xl bg-emerald-50 p-4">
                            <p class="text-xs font-medium text-emerald-600">
                                KODE LOKASI
                            </p>
                            <p class="mt-1 text-lg font-bold text-emerald-800">
                                {{ lokasiDilihat.kode_lokasi }}
                            </p>
                        </div>

                        <div class="grid grid-cols-2 gap-5">

                            <div>
                                <p class="text-xs text-slate-400">
                                    Nama Lokasi
                                </p>
                                <p class="mt-1 text-sm font-semibold text-slate-800">
                                    {{ lokasiDilihat.nama_lokasi }}
                                </p>
                            </div>

                            <div>
                                <p class="text-xs text-slate-400">
                                    Jumlah Barang
                                </p>
                                <p class="mt-1 text-sm font-semibold text-slate-800">
                                    {{ lokasiDilihat.jumlah_barang || 0 }} barang
                                </p>
                            </div>

                            <div>
                                <p class="text-xs text-slate-400">
                                    Status Lokasi
                                </p>

                                <span
                                    class="mt-1 inline-flex items-center gap-2 rounded-full px-3 py-1 text-xs font-medium"
                                    :class="lokasiDilihat.aktif
                                        ? 'bg-emerald-50 text-emerald-700'
                                        : 'bg-slate-100 text-slate-600'"
                                >
                                    <span
                                        class="h-2 w-2 rounded-full"
                                        :class="lokasiDilihat.aktif
                                            ? 'bg-emerald-500'
                                            : 'bg-slate-400'"
                                    ></span>

                                    {{ lokasiDilihat.aktif ? 'Aktif' : 'Nonaktif' }}
                                </span>
                            </div>
                        </div>
                    </div>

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
    </div>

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
            <button
                type="button"
                @click="bukaDetail(itemMenuAktif)"
                class="flex w-full items-center gap-2 rounded-lg px-3 py-2.5 text-left text-sm text-slate-700 transition hover:bg-emerald-50 hover:text-emerald-700"
            >
                <Eye :size="15" />
                Lihat detail
            </button>

            <button
                type="button"
                @click="ubahStatus(itemMenuAktif)"
                class="flex w-full items-center gap-2 rounded-lg px-3 py-2.5 text-left text-sm text-slate-700 transition hover:bg-emerald-50 hover:text-emerald-700"
            >
                <Power :size="15" />
                {{ itemMenuAktif.aktif ? 'Nonaktifkan' : 'Aktifkan' }}
            </button>

            <button
                type="button"
                @click="hapusLokasi(itemMenuAktif)"
                class="flex w-full items-center gap-2 rounded-lg px-3 py-2.5 text-left text-sm text-red-600 transition hover:bg-red-50"
            >
                <Trash2 :size="15" />
                Hapus lokasi
            </button>
        </div>
    </Teleport>
</template>
