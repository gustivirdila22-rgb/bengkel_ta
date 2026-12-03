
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
    Wallet,
    ArrowDownCircle,
    ArrowUpCircle,
} from 'lucide-vue-next'

defineOptions({ layout: AppLayout })

const props = defineProps({
    kategoriBiaya: {
        type: Array,
        default: () => [],
    },
    ringkasan: {
        type: Object,
        default: () => ({
            total: 0,
            aktif: 0,
            nonaktif: 0,
            uangKeluar: 0,
            uangMasuk: 0,
        }),
    },
})

const pencarian = ref('')
const halamanAktif = ref(1)
const perHalaman = ref(20)

const modalTerbuka = ref(false)
const modalDetailTerbuka = ref(false)
const kategoriDiedit = ref(null)
const kategoriDilihat = ref(null)

const menuTerbuka = ref(null)
const itemMenuAktif = ref(null)
const posisiMenu = ref({ top: 0, right: 0 })

const pesanError = ref('')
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
    arah_transaksi: 'keluar',
    aktif: true,
})

// PENCARIAN KATEGORI
const kategoriTerfilter = computed(() => {
    const kata = pencarian.value.toLowerCase().trim()

    return props.kategoriBiaya.filter(item => {
        return (
            (item.kode_kategori || '').toLowerCase().includes(kata) ||
            (item.nama_kategori || '').toLowerCase().includes(kata) ||
            (item.arah_transaksi || '').toLowerCase().includes(kata)
        )
    })
})

// PAGINATION
const totalHalaman = computed(() =>
    Math.max(1, Math.ceil(kategoriTerfilter.value.length / perHalaman.value))
)

const kategoriDitampilkan = computed(() => {
    const awal = (halamanAktif.value - 1) * perHalaman.value

    return kategoriTerfilter.value.slice(
        awal,
        awal + perHalaman.value
    )
})

const nomorAwal = computed(() =>
    kategoriTerfilter.value.length === 0
        ? 0
        : (halamanAktif.value - 1) * perHalaman.value + 1
)

const nomorAkhir = computed(() =>
    Math.min(
        halamanAktif.value * perHalaman.value,
        kategoriTerfilter.value.length
    )
)

// FORMAT ARAH TRANSAKSI
const formatArah = (arah) => {
    return arah === 'masuk' || arah === 'Uang Masuk'
        ? 'Uang Masuk'
        : 'Uang Keluar'
}

// TAMBAH KATEGORI
const bukaTambah = () => {
    kategoriDiedit.value = null
    pesanError.value = ''

    form.reset()
    form.clearErrors()

    form.nama_kategori = ''
    form.arah_transaksi = 'keluar'
    form.aktif = true

    modalTerbuka.value = true
}

// EDIT KATEGORI
const bukaEdit = (item) => {
    kategoriDiedit.value = item
    pesanError.value = ''

    form.clearErrors()
    form.nama_kategori = item.nama_kategori
    form.arah_transaksi = item.arah_transaksi
    form.aktif = Boolean(item.aktif)

    modalTerbuka.value = true
    tutupMenu()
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
                Object.values(errors).find(
                    error => typeof error === 'string'
                ) || ''
        },
    }

    if (kategoriDiedit.value) {
        form.put(
            `/kategori-biaya/${kategoriDiedit.value.id}`,
            options
        )
    } else {
        form.post('/kategori-biaya', options)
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
    kategoriDilihat.value = item
    modalDetailTerbuka.value = true
    tutupMenu()
}

const tutupDetail = () => {
    modalDetailTerbuka.value = false
    kategoriDilihat.value = null
}

// UBAH STATUS
const ubahStatus = (item) => {
    router.patch(
        `/kategori-biaya/${item.id}/status`,
        {},
        {
            preserveScroll: true,
            onError: (errors) => {
                notify(
                    errors.status || 'Status kategori gagal diubah.',
                    'error'
                )
            },
        }
    )

    tutupMenu()
}

// HAPUS KATEGORI
const hapusKategori = (item) => {
    kategoriAkanDihapus.value = item
    tutupMenu()
}

const batalkanHapusKategori = () => {
    if (sedangMenghapus.value) return
    kategoriAkanDihapus.value = null
}

const konfirmasiHapusKategori = () => {
    const kategori = kategoriAkanDihapus.value

    if (!kategori || sedangMenghapus.value) return

    router.delete(`/kategori-biaya/${kategori.id}`, {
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
                errors.delete || 'Kategori gagal dihapus.',
                'error'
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
        'Arah Transaksi',
        'Status',
    ]

    const rows = props.kategoriBiaya.map(item => [
        item.kode_kategori,
        item.nama_kategori,
        formatArah(item.arah_transaksi),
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
    link.download = 'daftar-kategori-biaya.csv'
    link.click()

    URL.revokeObjectURL(url)
}
</script>

<template>
    <DeleteConfirmation
        :show="Boolean(kategoriAkanDihapus)"
        title="Hapus kategori biaya?"
        :message="pesanKonfirmasiHapus"
        :processing="sedangMenghapus"
        @confirm="konfirmasiHapusKategori"
        @cancel="batalkanHapusKategori"
    />

    <Head title="Kategori Biaya" />

    <div class="space-y-6">
        <!-- Judul Halaman -->
        <div>
            
            <h1 class="text-2xl font-bold text-slate-800">
                Kategori Biaya
            </h1>

            <p class="mt-1 text-sm text-slate-500">
              Kelompokkan pengeluaran bengkel agar pencatatan keuangan lebih teratur.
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
                    {{ props.ringkasan.aktif }}
                </span>
                <span class="ml-1 text-slate-500">
                    aktif
                </span>

                <span class="mx-1 text-slate-300">·</span>

                <span class="font-bold text-slate-800">
                    {{ props.ringkasan.uangKeluar }}
                </span>
                <span class="text-slate-500">
                    uang keluar
                </span>

                <span class="mx-1 text-slate-300">·</span>

                <span class="font-bold text-slate-800">
                    {{ props.ringkasan.uangMasuk }}
                </span>
                <span class="text-slate-500">
                    uang masuk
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
                        @input="halamanAktif = 1"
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
                    <Info :size="17" />
                    Kolom
                </button>
            </div>

            <!-- TABEL -->
            <div class="overflow-x-auto">
                <table class="w-full min-w-[750px] text-left">

                    <thead>
                        <tr class="border-b border-slate-200 text-xs text-slate-500">
                            <th class="px-4 py-4 font-medium">Kode</th>
                            <th class="px-4 py-4 font-medium">Nama Kategori</th>
                            <th class="px-4 py-4 font-medium">Arah Transaksi</th>
                            <th class="px-4 py-4 font-medium">Status</th>
                            <th class="px-4 py-4 text-right font-medium">Aksi</th>
                        </tr>
                    </thead>

                    <tbody>
                        <tr
                            v-for="item in kategoriDitampilkan"
                            :key="item.id"
                            class="border-b border-slate-100 transition hover:bg-slate-50/70"
                        >
                            <td class="px-4 py-5 text-sm text-slate-600">
                                {{ item.kode_kategori }}
                            </td>

                            <td class="px-4 py-5">
                                <p class="text-sm font-semibold text-slate-900">
                                    {{ item.nama_kategori }}
                                </p>
                            </td>

                            <td class="px-4 py-5">
                                <span
                                    class="inline-flex items-center gap-2 rounded-lg px-3 py-1.5 text-xs font-medium"
                                    :class="item.arah_transaksi === 'masuk' || item.arah_transaksi === 'Uang Masuk'
                                        ? 'bg-sky-50 text-sky-700'
                                        : 'bg-amber-50 text-amber-700'"
                                >
                                    <ArrowUpCircle
                                        v-if="item.arah_transaksi === 'masuk' || item.arah_transaksi === 'Uang Masuk'"
                                        :size="14"
                                    />
                                    <ArrowDownCircle
                                        v-else
                                        :size="14"
                                    />
                                    {{ formatArah(item.arah_transaksi) }}
                                </span>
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
                        <tr v-if="kategoriDitampilkan.length === 0">
                            <td colspan="5" class="px-4 py-14 text-center">
                                <Wallet
                                    :size="30"
                                    class="mx-auto mb-3 text-slate-300"
                                />
                                <p class="text-sm font-medium text-slate-600">
                                    Tidak ada kategori ditemukan
                                </p>
                                <p class="mt-1 text-xs text-slate-400">
                                    Coba ubah kata pencarian.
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
                    dari {{ kategoriTerfilter.length }} data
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
                                {{ kategoriDiedit ? 'Ubah Kategori Biaya' : 'Tambah Kategori Biaya' }}
                            </h2>
                            <p class="mt-1 text-sm text-slate-500">
                                {{ kategoriDiedit
                                    ? 'Perbarui informasi kategori biaya.'
                                    : 'Tambahkan kategori untuk pencatatan transaksi.' }}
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

                    <form @submit.prevent="simpanKategori">
                        <div class="space-y-5 px-6 py-6">

                            <div v-if="kategoriDiedit">
                                <label class="mb-2 block text-sm font-medium text-slate-700">
                                    Kode Kategori
                                </label>

                                <input
                                    :value="kategoriDiedit.kode_kategori"
                                    disabled
                                    class="w-full rounded-xl border border-slate-200 bg-slate-50 px-4 py-3 text-sm text-slate-500"
                                />
                            </div>

                            <div
                                v-else
                                class="flex items-start gap-3 rounded-xl bg-emerald-50 p-3"
                            >
                                <Info
                                    :size="18"
                                    class="mt-0.5 shrink-0 text-emerald-600"
                                />
                                <p class="text-xs leading-relaxed text-emerald-700">
                                    Kode kategori akan dibuat otomatis oleh sistem.
                                </p>
                            </div>

                            <!-- NAMA KATEGORI -->
                            <div>
                                <label class="mb-2 block text-sm font-medium text-slate-700">
                                    Nama Kategori
                                    <span class="text-red-500">*</span>
                                </label>

                                <input
                                    v-model="form.nama_kategori"
                                    type="text"
                                    placeholder="Contoh: Biaya Parkir"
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

                            <!-- ARAH TRANSAKSI -->
                            <div>
                                <label class="mb-2 block text-sm font-medium text-slate-700">
                                    Arah Transaksi
                                    <span class="text-red-500">*</span>
                                </label>

                                <div class="grid grid-cols-1 gap-3 sm:grid-cols-2">

                                    <button
                                        type="button"
                                        @click="form.arah_transaksi = 'keluar'"
                                        class="rounded-xl border p-4 text-left transition"
                                        :class="form.arah_transaksi === 'keluar'
                                            ? 'border-emerald-500 bg-emerald-50 ring-1 ring-emerald-500'
                                            : 'border-slate-200 hover:border-slate-300'"
                                    >
                                        <div class="mb-2 flex items-center gap-2">
                                            <ArrowDownCircle
                                                :size="19"
                                                class="text-amber-600"
                                            />
                                            <span class="text-sm font-semibold text-slate-800">
                                                Uang Keluar
                                            </span>
                                        </div>

                                        <p class="text-xs leading-relaxed text-slate-500">
                                            Biaya atau pengeluaran, misalnya parkir dan sewa.
                                        </p>

                                        <div
                                            v-if="form.arah_transaksi === 'keluar'"
                                            class="mt-3 text-xs font-semibold text-emerald-700"
                                        >
                                            Terpilih
                                        </div>
                                    </button>

                                    <button
                                        type="button"
                                        @click="form.arah_transaksi = 'masuk'"
                                        class="rounded-xl border p-4 text-left transition"
                                        :class="form.arah_transaksi === 'masuk'
                                            ? 'border-emerald-500 bg-emerald-50 ring-1 ring-emerald-500'
                                            : 'border-slate-200 hover:border-slate-300'"
                                    >
                                        <div class="mb-2 flex items-center gap-2">
                                            <ArrowUpCircle
                                                :size="19"
                                                class="text-sky-600"
                                            />
                                            <span class="text-sm font-semibold text-slate-800">
                                                Uang Masuk
                                            </span>
                                        </div>

                                        <p class="text-xs leading-relaxed text-slate-500">
                                            Pemasukan di luar transaksi servis atau kasir.
                                        </p>

                                        <div
                                            v-if="form.arah_transaksi === 'masuk'"
                                            class="mt-3 text-xs font-semibold text-emerald-700"
                                        >
                                            Terpilih
                                        </div>
                                    </button>
                                </div>

                                <p
                                    v-if="form.errors.arah_transaksi"
                                    class="mt-1 text-xs text-red-500"
                                >
                                    {{ form.errors.arah_transaksi }}
                                </p>
                            </div>

                            <!-- STATUS AKTIF -->
                            <div class="rounded-xl border border-slate-200 p-4">
                                <label class="flex cursor-pointer items-start gap-3">
                                    <input
                                        v-model="form.aktif"
                                        type="checkbox"
                                        class="mt-0.5 h-4 w-4 rounded border-slate-300 text-emerald-600 focus:ring-emerald-500"
                                    />

                                    <span>
                                        <span class="block text-sm font-semibold text-slate-800">
                                            Aktifkan kategori
                                        </span>
                                        <span class="mt-1 block text-xs leading-relaxed text-slate-500">
                                            Jika dimatikan, kategori tidak akan muncul pada pilihan transaksi baru. Data transaksi lama tetap tersimpan.
                                        </span>
                                    </span>
                                </label>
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
                v-if="modalDetailTerbuka && kategoriDilihat"
                class="fixed inset-0 z-[160] flex items-center justify-center bg-slate-950/50 p-4 backdrop-blur-[2px]"
                @click.self="tutupDetail"
            >
                <div class="w-full max-w-lg overflow-hidden rounded-3xl bg-white shadow-2xl">

                    <div class="flex items-start justify-between border-b border-slate-100 px-6 py-5">
                        <div>
                            <h2 class="text-lg font-semibold text-slate-900">
                                Detail Kategori Biaya
                            </h2>
                            <p class="mt-1 text-sm text-slate-500">
                                Informasi lengkap kategori biaya.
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
                                    Arah Transaksi
                                </p>
                                <p class="mt-1 text-sm font-semibold text-slate-800">
                                    {{ formatArah(kategoriDilihat.arah_transaksi) }}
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
                @click="hapusKategori(itemMenuAktif)"
                class="flex w-full items-center gap-2 rounded-lg px-3 py-2.5 text-left text-sm text-red-600 transition hover:bg-red-50"
            >
                <Trash2 :size="15" />
                Hapus kategori
            </button>
        </div>
    </Teleport>
</template>
