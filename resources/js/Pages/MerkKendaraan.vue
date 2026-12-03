<script setup>
import { computed, ref, onMounted, onBeforeUnmount } from 'vue'
import { router, useForm } from '@inertiajs/vue3'
import AppLayout from '@/Layouts/AppLayout.vue'
import {
    Search, Plus, Pencil, Power, MoreVertical,
    X, Download, CarFront, Info,
} from 'lucide-vue-next'

const props = defineProps({
    merek: {
        type: Array,
        default: () => [],
    },
})

const search = ref('')
const filterStatus = ref('semua')
const showModal = ref(false)
const isEdit = ref(false)
const selectedId = ref(null)

/*
|--------------------------------------------------------------------------
| DROPDOWN ACTION
|--------------------------------------------------------------------------
*/
const showActions = ref(null)
const actionMenuStyle = ref({})
const actionMenuRef = ref(null)

/*
|--------------------------------------------------------------------------
| POPUP
|--------------------------------------------------------------------------
*/
const confirmStatusData = ref(null)
const deleteData = ref(null)
const detailData = ref(null)

const form = useForm({
    nama: '',
})

/*
|--------------------------------------------------------------------------
| COMPUTED
|--------------------------------------------------------------------------
*/

const totalMerek = computed(() => props.merek.length)

const totalAktif = computed(() =>
    props.merek.filter(item => item.aktif).length
)

const totalNonaktif = computed(() =>
    props.merek.filter(item => !item.aktif).length
)

const totalDipakai = computed(() =>
    props.merek.filter(item => Number(item.jumlah) > 0).length
)

const totalKendaraan = computed(() =>
    props.merek.reduce(
        (total, item) => total + Number(item.jumlah || 0),
        0
    )
)

const filteredMerek = computed(() => {
    return props.merek
        .filter(item => {
            const keyword = search.value.toLowerCase()

            const cocokSearch =
                String(item.nama ?? '')
                    .toLowerCase()
                    .includes(keyword) ||
                String(item.kode ?? '')
                    .toLowerCase()
                    .includes(keyword)

            const cocokStatus =
                filterStatus.value === 'semua' ||
                (filterStatus.value === 'aktif' && item.aktif) ||
                (filterStatus.value === 'nonaktif' && !item.aktif)

            return cocokSearch && cocokStatus
        })
        .sort((a, b) => a.nama.localeCompare(b.nama))
})

/*
|--------------------------------------------------------------------------
| DROPDOWN
|--------------------------------------------------------------------------
*/

function toggleActions(item, event) {
    event.stopPropagation()

    if (showActions.value === item.id) {
        closeActions()
        return
    }

    const button = event.currentTarget
    const rect = button.getBoundingClientRect()

    const menuWidth = 176
    const menuHeight = 105
    const gap = 8

    let top = rect.bottom + gap

    // Kalau terlalu dekat dengan bawah layar,
    // dropdown dibuka ke atas.
    if (top + menuHeight > window.innerHeight - 12) {
        top = rect.top - menuHeight - gap
    }

    // Posisi kanan mengikuti tombol
    let right = window.innerWidth - rect.right

    // Jangan sampai dropdown keluar layar sebelah kanan
    if (right < 12) {
        right = 12
    }

    actionMenuStyle.value = {
        top: `${Math.max(12, top)}px`,
        right: `${right}px`,
    }

    showActions.value = item.id
}

function closeActions() {
    showActions.value = null
    actionMenuStyle.value = {}
}

function handleClickOutside(event) {
    if (!showActions.value) return

    const clickedMenu = actionMenuRef.value?.contains(event.target)

    if (!clickedMenu) {
        closeActions()
    }
}

function handleEscape(event) {
    if (event.key === 'Escape') {
        closeActions()
    }
}

function handleScroll() {
    if (showActions.value) {
        closeActions()
    }
}

onMounted(() => {
    document.addEventListener('click', handleClickOutside)
    document.addEventListener('keydown', handleEscape)
    window.addEventListener('scroll', handleScroll, true)
})

onBeforeUnmount(() => {
    document.removeEventListener('click', handleClickOutside)
    document.removeEventListener('keydown', handleEscape)
    window.removeEventListener('scroll', handleScroll, true)
})

/*
|--------------------------------------------------------------------------
| TAMBAH
|--------------------------------------------------------------------------
*/

function openTambah() {
    isEdit.value = false
    selectedId.value = null

    form.reset()
    form.clearErrors()

    showModal.value = true
}

/*
|--------------------------------------------------------------------------
| EDIT
|--------------------------------------------------------------------------
*/

function openEdit(item) {
    isEdit.value = true
    selectedId.value = item.id

    form.nama = item.nama
    form.clearErrors()

    showModal.value = true
    closeActions()
}

function closeModal() {
    showModal.value = false
    form.reset()
    form.clearErrors()
}

function submitForm() {
    if (isEdit.value) {
        form.put(`/merk-kendaraan/${selectedId.value}`, {
            preserveScroll: true,

            onSuccess: () => {
                closeModal()
            },
        })
    } else {
        form.post('/merk-kendaraan', {
            preserveScroll: true,

            onSuccess: () => {
                closeModal()
            },
        })
    }
}

/*
|--------------------------------------------------------------------------
| DETAIL
|--------------------------------------------------------------------------
*/

function openDetail(item) {
    if (!item) return

    detailData.value = { ...item }

    closeActions()
}

function editFromDetail() {
    if (!detailData.value) return

    const item = detailData.value

    detailData.value = null

    openEdit(item)
}

/*
|--------------------------------------------------------------------------
| AKTIF / NONAKTIF
|--------------------------------------------------------------------------
*/

function toggleStatus(item) {
    confirmStatusData.value = item

    closeActions()
}

function confirmToggleStatus() {
    if (!confirmStatusData.value) return

    const item = confirmStatusData.value

    router.patch(
        `/merk-kendaraan/${item.id}/status`,
        {},
        {
            preserveScroll: true,

            onSuccess: () => {
                confirmStatusData.value = null
            },
        }
    )
}

/*
|--------------------------------------------------------------------------
| HAPUS
|--------------------------------------------------------------------------
*/

function hapusMerek(item) {
    if (!item) return

    closeActions()

    if (Number(item.jumlah) > 0) {
        alert(
            'Merek ini masih digunakan oleh kendaraan dan tidak dapat dihapus.'
        )

        return
    }

    deleteData.value = item
}

function confirmDelete() {
    if (!deleteData.value) return

    const item = deleteData.value

    router.delete(`/merk-kendaraan/${item.id}`, {
        preserveScroll: true,

        onSuccess: () => {
            deleteData.value = null
        },

        onError: errors => {
            alert(
                Object.values(errors).join('\n') ||
                'Gagal menghapus merek kendaraan.'
            )
        },
    })
}

/*
|--------------------------------------------------------------------------
| DOWNLOAD CSV
|--------------------------------------------------------------------------
*/

function downloadCSV() {
    const headers = [
        'Kode',
        'Nama Merek',
        'Jumlah Kendaraan',
        'Status',
    ]

    const rows = filteredMerek.value.map(item => [
        item.kode,
        item.nama,
        item.jumlah,
        item.aktif ? 'Aktif' : 'Nonaktif',
    ])

    const csv = [
        headers,
        ...rows,
    ]
        .map(row =>
            row
                .map(value =>
                    `"${String(value ?? '').replace(/"/g, '""')}"`
                )
                .join(',')
        )
        .join('\n')

    const blob = new Blob(
        ['\uFEFF' + csv],
        {
            type: 'text/csv;charset=utf-8;',
        }
    )

    const url = URL.createObjectURL(blob)
    const link = document.createElement('a')

    link.href = url
    link.download = 'data-merk-kendaraan.csv'

    document.body.appendChild(link)
    link.click()
    document.body.removeChild(link)

    URL.revokeObjectURL(url)
}
</script>

<template>
    <AppLayout>

        <Head title="Merk Kendaraan" />
   
     
     

    <div class="space-y-6">
        <!-- Judul Halaman -->
        <div>
            
            <h1 class="text-2xl font-bold text-slate-800">
                Merek Kendaraan
            </h1>

            <p class="mt-1 text-sm text-slate-500">
              Kelola daftar merek kendaraan untuk memudahkan pendataan pelanggan dan servis.
            </p>
        </div>
        </div>
        
        <div class="min-h-screen bg-slate-50">
            <div class="space-y-6 p-6">

                

                <!-- =====================================================
                     TOMBOL ATAS
                ====================================================== -->
                <div class="flex flex-wrap items-center justify-end gap-3">

                    <button
                        type="button"
                        @click="downloadCSV"
                        class="inline-flex items-center gap-2 rounded-lg border border-slate-200 bg-white px-4 py-2.5 text-sm text-slate-700 hover:bg-slate-50"
                    >
                        <Download class="h-4 w-4" />
                        Download Excel
                    </button>

                    <button
                        type="button"
                        @click="openTambah"
                        class="inline-flex items-center gap-2 rounded-lg bg-emerald-600 px-4 py-2.5 text-sm font-medium text-white hover:bg-emerald-700"
                    >
                        <Plus class="h-4 w-4" />
                        Tambah Merek
                    </button>

                </div>

                <!-- =====================================================
                     RINGKASAN
                ====================================================== -->
                <div class="flex flex-wrap items-center gap-3">

                    <div
                        class="rounded-xl border border-slate-200 bg-white px-4 py-3 text-sm"
                    >
                        <span class="font-semibold text-slate-800">
                            {{ totalMerek }}
                        </span>

                        <span class="ml-1 text-slate-500">
                            merek
                        </span>
                    </div>

                    <div
                        class="rounded-xl border border-slate-200 bg-white px-4 py-3 text-sm"
                    >
                        <span class="font-semibold text-slate-800">
                            {{ totalDipakai }}
                        </span>

                        <span class="ml-1 text-slate-500">
                            dipakai · {{ totalKendaraan }}
                            kendaraan terhubung
                        </span>
                    </div>

                </div>

                <!-- =====================================================
                     CARD TABEL
                ====================================================== -->
                <div
                    class="w-full rounded-2xl border border-slate-200 bg-white p-6 shadow-sm"
                >

                    <!-- SEARCH -->
                    <div
                        class="flex flex-wrap items-center justify-between gap-4"
                    >

                        <div class="relative w-full max-w-md">

                            <Search
                                class="absolute left-3 top-1/2 h-4 w-4 -translate-y-1/2 text-slate-400"
                            />

                            <input
                                v-model="search"
                                type="text"
                                placeholder="Cari merek..."
                                class="w-full rounded-lg border border-slate-200 py-3 pl-10 pr-4 text-sm outline-none focus:border-emerald-500 focus:ring-2 focus:ring-emerald-100"
                            />

                        </div>

                        <div
                            class="flex items-center gap-2 text-sm text-slate-500"
                        >
                            <CarFront class="h-4 w-4" />

                            Data merek kendaraan
                        </div>

                    </div>

                    <!-- FILTER STATUS -->
                    <div
                        class="mt-5 flex flex-wrap items-center gap-3"
                    >

                        <button
                            type="button"
                            @click="filterStatus = 'semua'"
                            :class="
                                filterStatus === 'semua'
                                    ? 'border-emerald-600 bg-emerald-50 text-emerald-700'
                                    : 'border-slate-200 bg-white text-slate-600 hover:bg-slate-50'
                            "
                            class="rounded-full border px-4 py-2 text-sm"
                        >
                            Semua {{ totalMerek }}
                        </button>

                        <button
                            type="button"
                            @click="filterStatus = 'aktif'"
                            :class="
                                filterStatus === 'aktif'
                                    ? 'border-emerald-600 bg-emerald-50 text-emerald-700'
                                    : 'border-slate-200 bg-white text-slate-600 hover:bg-slate-50'
                            "
                            class="rounded-full border px-4 py-2 text-sm"
                        >
                            Aktif {{ totalAktif }}
                        </button>

                        <button
                            type="button"
                            @click="filterStatus = 'nonaktif'"
                            :class="
                                filterStatus === 'nonaktif'
                                    ? 'border-emerald-600 bg-emerald-50 text-emerald-700'
                                    : 'border-slate-200 bg-white text-slate-600 hover:bg-slate-50'
                            "
                            class="rounded-full border px-4 py-2 text-sm"
                        >
                            Nonaktif {{ totalNonaktif }}
                        </button>

                        <Info class="h-4 w-4 text-slate-400" />

                    </div>

                    <!-- =================================================
                         TABEL
                    ================================================== -->
                    <div class="mt-6 w-full overflow-x-auto">

                        <table
                            class="w-full min-w-[1100px] table-fixed border-collapse text-sm"
                        >

                            <colgroup>
                                <col style="width: 13%" />
                                <col style="width: 27%" />
                                <col style="width: 27%" />
                                <col style="width: 15%" />
                                <col style="width: 18%" />
                            </colgroup>

                            <thead>
                                <tr
                                    class="border-b border-slate-200 text-left text-xs text-slate-500"
                                >

                                    <th class="px-5 py-4 font-medium">
                                        Kode
                                    </th>

                                    <th class="px-5 py-4 font-medium">
                                        Nama Merek
                                    </th>

                                    <th class="px-5 py-4 font-medium">
                                        Jumlah Kendaraan
                                    </th>

                                    <th class="px-5 py-4 font-medium">
                                        Status
                                    </th>

                                    <th class="px-5 py-4 font-medium">
                                        Aksi
                                    </th>

                                </tr>
                            </thead>

                            <tbody>

                                <tr
                                    v-for="item in filteredMerek"
                                    :key="item.id"
                                    class="border-b border-slate-100 transition hover:bg-slate-50/70"
                                >

                                    <!-- KODE -->
                                    <td class="px-5 py-5 text-slate-700">
                                        {{ item.kode }}
                                    </td>

                                    <!-- NAMA -->
                                    <td
                                        class="px-5 py-5 font-medium text-slate-900"
                                    >
                                        {{ item.nama }}
                                    </td>

                                    <!-- JUMLAH -->
                                    <td class="px-5 py-5 text-slate-700">
                                        {{ item.jumlah }} kendaraan
                                    </td>

                                    <!-- STATUS -->
                                    <td class="px-5 py-5">

                                        <span
                                            class="inline-flex items-center gap-2 whitespace-nowrap text-slate-600"
                                        >

                                            <span
                                                class="h-2 w-2 rounded-full"
                                                :class="
                                                    item.aktif
                                                        ? 'bg-emerald-500'
                                                        : 'bg-slate-400'
                                                "
                                            ></span>

                                            {{ item.aktif ? 'Aktif' : 'Nonaktif' }}

                                        </span>

                                    </td>

                                    <!-- AKSI -->
                                    <td class="px-5 py-4">

                                        <div
                                            class="flex items-center gap-2 whitespace-nowrap"
                                        >

                                            <!-- POWER -->
                                            <button
                                                type="button"
                                                @click="toggleStatus(item)"
                                                :title="
                                                    item.aktif
                                                        ? 'Nonaktifkan'
                                                        : 'Aktifkan'
                                                "
                                                class="rounded-lg border border-slate-200 p-2.5 text-slate-500 transition hover:border-emerald-200 hover:bg-emerald-50 hover:text-emerald-700"
                                            >
                                                <Power class="h-4 w-4" />
                                            </button>

                                            <!-- UBAH -->
                                            <button
                                                type="button"
                                                @click="openEdit(item)"
                                                class="inline-flex items-center gap-2 rounded-lg px-2 py-2.5 text-slate-600 transition hover:bg-slate-50 hover:text-emerald-700"
                                            >
                                                <Pencil class="h-4 w-4" />

                                                Ubah
                                            </button>

                                            <!-- TITIK TIGA -->
                                            <button
                                                type="button"
                                                @click="toggleActions(item, $event)"
                                                class="rounded-lg p-2.5 text-slate-500 transition hover:bg-slate-100 hover:text-slate-700"
                                            >
                                                <MoreVertical class="h-4 w-4" />
                                            </button>

                                        </div>

                                    </td>

                                </tr>

                                <!-- DATA KOSONG -->
                                <tr
                                    v-if="filteredMerek.length === 0"
                                >
                                    <td
                                        colspan="5"
                                        class="px-5 py-14 text-center text-sm text-slate-400"
                                    >
                                        Data merek tidak ditemukan.
                                    </td>
                                </tr>

                            </tbody>

                        </table>

                    </div>

                    <!-- FOOTER -->
                    <div
                        class="mt-6 flex flex-wrap items-center justify-between gap-4 border-t border-slate-100 pt-5"
                    >

                        <div class="text-sm text-slate-500">

                            Menampilkan

                            <span
                                class="font-medium text-slate-700"
                            >
                                {{ filteredMerek.length }}
                            </span>

                            dari

                            <span
                                class="font-medium text-slate-700"
                            >
                                {{ totalMerek }}
                            </span>

                            data

                        </div>

                        <div class="text-xs text-slate-400">
                            Data merek kendaraan bengkel
                        </div>

                    </div>

                </div>

            </div>
        </div>

        <!-- =============================================================
             DROPDOWN AKSI
             TELEPORT KE BODY AGAR TIDAK TERPOTONG overflow-x-auto
        ============================================================== -->
        <Teleport to="body">

            <div
                v-if="showActions"
                ref="actionMenuRef"
                :style="actionMenuStyle"
                class="fixed z-[9999] w-44 overflow-hidden rounded-xl border border-slate-200 bg-white p-1.5 shadow-2xl"
                @click.stop
            >

                <!-- LIHAT DETAIL -->
                <button
                    type="button"
                    @click="openDetail(
                        filteredMerek.find(item => item.id === showActions)
                    )"
                    class="block w-full rounded-lg px-3 py-2.5 text-left text-sm text-slate-700 transition hover:bg-slate-50"
                >
                    Lihat detail
                </button>

                <!-- HAPUS -->
                <button
                    type="button"
                    @click="hapusMerek(
                        filteredMerek.find(item => item.id === showActions)
                    )"
                    class="mt-0.5 block w-full rounded-lg px-3 py-2.5 text-left text-sm text-red-600 transition hover:bg-red-50"
                >
                    Hapus
                </button>

            </div>

        </Teleport>

        <!-- =============================================================
             MODAL TAMBAH / EDIT
        ============================================================== -->
        <div
            v-if="showModal"
            class="fixed inset-0 z-[110] flex items-center justify-center bg-slate-900/40 p-4 backdrop-blur-[2px]"
            @click.self="closeModal"
        >

            <div
                class="w-full max-w-lg overflow-hidden rounded-[28px] bg-white shadow-2xl"
            >

                <div
                    class="flex items-start justify-between border-b border-slate-100 px-7 py-5"
                >

                    <div>

                        <h2
                            class="text-xl font-semibold text-slate-900"
                        >
                            {{
                                isEdit
                                    ? 'Ubah Merek Kendaraan'
                                    : 'Tambah Merek Kendaraan'
                            }}
                        </h2>

                        <p class="mt-1 text-sm text-slate-500">
                            {{
                                isEdit
                                    ? 'Perbarui informasi nama merek kendaraan.'
                                    : 'Tambahkan merek kendaraan baru ke dalam sistem.'
                            }}
                        </p>

                    </div>

                    <button
                        type="button"
                        @click="closeModal"
                        class="flex h-10 w-10 items-center justify-center rounded-full bg-slate-100 text-slate-500 hover:bg-slate-200"
                    >
                        <X class="h-5 w-5" />
                    </button>

                </div>

                <form
                    @submit.prevent="submitForm"
                    class="space-y-5 px-7 py-6"
                >

                    <div>

                        <label
                            class="mb-2 block text-sm font-medium text-slate-700"
                        >
                            Nama Merek

                            <span class="text-red-500">
                                *
                            </span>
                        </label>

                        <input
                            v-model="form.nama"
                            type="text"
                            placeholder="Contoh: Honda, Yamaha, Toyota"
                            autofocus
                            class="w-full rounded-xl border border-slate-200 px-4 py-3 text-sm outline-none transition placeholder:text-slate-400 focus:border-emerald-500 focus:ring-2 focus:ring-emerald-100"
                            :class="{
                                'border-red-400': form.errors.nama
                            }"
                        />

                        <p
                            v-if="form.errors.nama"
                            class="mt-2 text-xs text-red-500"
                        >
                            {{ form.errors.nama }}
                        </p>

                    </div>

                    <div class="rounded-xl bg-emerald-50 p-4">

                        <p
                            class="text-xs leading-relaxed text-emerald-800"
                        >
                            <span class="font-semibold">
                                Informasi:
                            </span>

                            Kode merek akan dibuat secara otomatis oleh sistem.
                        </p>

                    </div>

                    <div
                        class="flex justify-end gap-3 border-t border-slate-100 pt-5"
                    >

                        <button
                            type="button"
                            @click="closeModal"
                            class="rounded-xl border border-slate-200 px-5 py-3 text-sm text-slate-700 hover:bg-slate-50"
                        >
                            Batal
                        </button>

                        <button
                            type="submit"
                            :disabled="form.processing"
                            class="rounded-xl bg-emerald-600 px-5 py-3 text-sm font-semibold text-white hover:bg-emerald-700 disabled:cursor-not-allowed disabled:opacity-50"
                        >
                            {{
                                form.processing
                                    ? 'Menyimpan...'
                                    : (
                                        isEdit
                                            ? 'Simpan Perubahan'
                                            : 'Tambah Merek'
                                    )
                            }}
                        </button>

                    </div>

                </form>

            </div>

        </div>

        <!-- =============================================================
             MODAL DETAIL
        ============================================================== -->
        <div
            v-if="detailData"
            class="fixed inset-0 z-[115] flex items-center justify-center bg-slate-900/40 p-4 backdrop-blur-[2px]"
            @click.self="detailData = null"
        >

            <div
                class="w-full max-w-lg overflow-hidden rounded-[28px] bg-white shadow-2xl"
            >

                <div
                    class="flex items-start justify-between px-7 py-5"
                >

                    <div>

                        <h2
                            class="text-xl font-semibold text-slate-900"
                        >
                            {{ detailData.nama }}
                        </h2>

                        <p
                            class="mt-1 text-sm uppercase text-slate-500"
                        >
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

                <div
                    class="border-y border-slate-100 px-7 py-6"
                >

                    <div class="grid grid-cols-2 gap-6">

                        <div>

                            <p class="text-sm text-slate-500">
                                Kode Merek
                            </p>

                            <p
                                class="mt-1 text-base font-medium text-slate-900"
                            >
                                {{ detailData.kode }}
                            </p>

                        </div>

                        <div>

                            <p class="text-sm text-slate-500">
                                Jumlah Kendaraan
                            </p>

                            <p
                                class="mt-1 text-base font-medium text-slate-900"
                            >
                                {{ detailData.jumlah }} kendaraan
                            </p>

                        </div>

                    </div>

                    <div class="mt-6">

                        <p class="text-sm text-slate-500">
                            Nama Merek
                        </p>

                        <p
                            class="mt-1 text-base font-medium text-slate-900"
                        >
                            {{ detailData.nama }}
                        </p>

                    </div>

                    <div class="mt-6">

                        <p class="text-sm text-slate-500">
                            Status
                        </p>

                        <div
                            class="mt-2 flex items-center gap-2"
                        >

                            <span
                                class="h-2.5 w-2.5 rounded-full"
                                :class="
                                    detailData.aktif
                                        ? 'bg-emerald-500'
                                        : 'bg-slate-400'
                                "
                            ></span>

                            <span class="text-base text-slate-700">
                                {{
                                    detailData.aktif
                                        ? 'Aktif'
                                        : 'Nonaktif'
                                }}
                            </span>

                        </div>

                    </div>

                </div>

                <div
                    class="flex justify-end gap-3 px-7 py-5"
                >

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

        <!-- =============================================================
             POPUP KONFIRMASI AKTIF / NONAKTIF
        ============================================================== -->
        <div
            v-if="confirmStatusData"
            class="fixed inset-0 z-[120] flex items-center justify-center bg-slate-900/40 p-4 backdrop-blur-[2px]"
            @click.self="confirmStatusData = null"
        >

            <div
                class="w-full max-w-md overflow-hidden rounded-2xl bg-white shadow-2xl"
            >

                <div
                    class="flex items-start justify-between px-6 pt-6"
                >

                    <div>

                        <h2
                            class="text-lg font-semibold text-slate-900"
                        >
                            {{
                                confirmStatusData.aktif
                                    ? 'Nonaktifkan'
                                    : 'Aktifkan'
                            }}

                            merek
                            {{ confirmStatusData.nama }}?
                        </h2>

                        <p
                            class="mt-2 text-sm leading-relaxed text-slate-500"
                        >

                            <template
                                v-if="confirmStatusData.aktif"
                            >
                                Merek {{ confirmStatusData.nama }}
                                tidak akan muncul lagi sebagai pilihan
                                saat mengisi transaksi baru.
                                Data lama yang memakainya tetap utuh.
                            </template>

                            <template v-else>
                                Merek {{ confirmStatusData.nama }}
                                akan kembali muncul sebagai pilihan
                                saat mengisi transaksi baru.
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

                <div
                    class="flex justify-end gap-3 px-6 py-5"
                >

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
                        {{
                            confirmStatusData.aktif
                                ? 'Ya, Nonaktifkan'
                                : 'Ya, Aktifkan'
                        }}
                    </button>

                </div>

            </div>

        </div>

        <!-- =============================================================
             POPUP KONFIRMASI HAPUS
        ============================================================== -->
        <div
            v-if="deleteData"
            class="fixed inset-0 z-[130] flex items-center justify-center bg-slate-900/40 p-4 backdrop-blur-[2px]"
            @click.self="deleteData = null"
        >

            <div
                class="w-full max-w-md overflow-hidden rounded-2xl bg-white shadow-2xl"
            >

                <div
                    class="flex items-start justify-between px-6 pt-6"
                >

                    <div>

                        <h2
                            class="text-lg font-semibold text-slate-900"
                        >
                            Hapus merek?
                        </h2>

                        <p
                            class="mt-2 text-sm leading-relaxed text-slate-500"
                        >
                            "{{ deleteData.nama }}"
                            akan dihapus dari daftar merek kendaraan.

                            <br />

                            Riwayat yang memuat merek ini tetap tersimpan.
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

                <div
                    class="flex justify-end gap-3 px-6 py-5"
                >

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

    </AppLayout>
</template>