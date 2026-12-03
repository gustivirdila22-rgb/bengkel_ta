
<script setup>
import { ref, computed, onUnmounted } from 'vue'
import { Head, router } from '@inertiajs/vue3'
import AppLayout from '@/Layouts/AppLayout.vue'

import DaftarRingkasan from '@/Components/Mekanik/DaftarRingkasan.vue'
import FormMekanik from '@/Components/Mekanik/FormMekanik.vue'

// Data dari MekanikController
const props = defineProps({
    mekaniks: {
        type: Array,
        default: () => []
    }
})

// State halaman
const halamanAktif = ref('daftar')
const mekanikDipilih = ref(null)
const processing = ref(false)
const errors = ref({})
const notifikasi = ref('')

// State popup konfirmasi
const showModal = ref(false)
const targetMekanik = ref(null)
const modalAction = ref('')
const modalError = ref('')

let timerNotifikasi = null

// ========================================
// NOTIFIKASI
// ========================================

const tampilkanNotifikasi = (pesan) => {
    notifikasi.value = pesan

    clearTimeout(timerNotifikasi)

    timerNotifikasi = setTimeout(() => {
        notifikasi.value = ''
    }, 3000)
}

onUnmounted(() => {
    clearTimeout(timerNotifikasi)
})

// ========================================
// BUKA FORM TAMBAH
// ========================================

const bukaFormMekanik = () => {
    if (processing.value) return

    mekanikDipilih.value = null
    errors.value = {}
    halamanAktif.value = 'tambah'
}

// ========================================
// BUKA FORM EDIT
// ========================================

const bukaFormEdit = (mekanik) => {
    if (processing.value) return

    mekanikDipilih.value = { ...mekanik }
    errors.value = {}
    halamanAktif.value = 'edit'
}

// ========================================
// KEMBALI KE DAFTAR
// ========================================

const kembaliKeDaftar = () => {
    halamanAktif.value = 'daftar'
    mekanikDipilih.value = null
    errors.value = {}
}

// ========================================
// SIMPAN DATA MEKANIK
// ========================================

const simpanMekanik = (data) => {
    if (processing.value) return

    const modeEdit = halamanAktif.value === 'edit'

    if (modeEdit && !mekanikDipilih.value?.id) return

    processing.value = true
    errors.value = {}

    const options = {
        preserveScroll: true,
        preserveState: true,

        onSuccess: () => {
            tampilkanNotifikasi(
                modeEdit
                    ? 'Data mekanik berhasil diperbarui.'
                    : 'Data mekanik berhasil ditambahkan.'
            )

            kembaliKeDaftar()
        },

        onError: (validationErrors) => {
            errors.value = validationErrors
        },

        onFinish: () => {
            processing.value = false
        }
    }

    // Update data mekanik
    if (modeEdit) {
        router.put(
            `/mekanik/${mekanikDipilih.value.id}`,
            data,
            options
        )

        return
    }

    // Tambah mekanik baru
    router.post('/mekanik', data, options)
}

// ========================================
// KONFIGURASI POPUP
// ========================================

const modalConfig = computed(() => {
    if (modalAction.value === 'hapus') {
        return {
            judul: 'Hapus Mekanik?',
            deskripsi: `Apakah kamu yakin ingin menghapus ${targetMekanik.value?.nama ?? ''}?`,
            keterangan: 'Data mekanik akan dihapus dari daftar. Riwayat data tetap tersimpan di database.',
            tombol: 'Hapus',
            notifikasi: 'Data mekanik berhasil dihapus.',
            warnaIkon: 'bg-red-50 text-red-500',
            warnaTombol: 'bg-red-600 hover:bg-red-700'
        }
    }

    if (modalAction.value === 'nonaktifkan') {
        return {
            judul: 'Nonaktifkan Mekanik?',
            deskripsi: `Apakah kamu yakin ingin menonaktifkan ${targetMekanik.value?.nama ?? ''}?`,
            keterangan: 'Riwayat mekanik tetap tersimpan dan dapat diaktifkan kembali kapan saja.',
            tombol: 'Nonaktifkan',
            notifikasi: 'Mekanik berhasil dinonaktifkan.',
            warnaIkon: 'bg-amber-50 text-amber-500',
            warnaTombol: 'bg-[#009966] hover:bg-[#00875B]'
        }
    }

    return {
        judul: 'Aktifkan Mekanik?',
        deskripsi: `Apakah kamu yakin ingin mengaktifkan kembali ${targetMekanik.value?.nama ?? ''}?`,
        keterangan: 'Mekanik dapat kembali digunakan dalam kegiatan bengkel.',
        tombol: 'Aktifkan',
        notifikasi: 'Mekanik berhasil diaktifkan kembali.',
        warnaIkon: 'bg-emerald-50 text-[#009966]',
        warnaTombol: 'bg-[#009966] hover:bg-[#00875B]'
    }
})

// ========================================
// BUKA POPUP UBAH STATUS
// ========================================

const ubahStatusMekanik = (mekanik) => {
    if (processing.value) return

    targetMekanik.value = { ...mekanik }

    modalAction.value = mekanik.aktif
        ? 'nonaktifkan'
        : 'aktifkan'

    modalError.value = ''
    showModal.value = true
}

// ========================================
// BUKA POPUP HAPUS
// ========================================

const hapusMekanik = (mekanik) => {
    if (processing.value) return

    targetMekanik.value = { ...mekanik }
    modalAction.value = 'hapus'
    modalError.value = ''
    showModal.value = true
}

// ========================================
// TUTUP POPUP
// ========================================

const resetModal = () => {
    showModal.value = false
    targetMekanik.value = null
    modalAction.value = ''
    modalError.value = ''
}

const tutupModal = () => {
    if (processing.value) return

    resetModal()
}

// ========================================
// KONFIRMASI AKSI MEKANIK
// ========================================

const konfirmasiAksi = () => {
    if (processing.value || !targetMekanik.value) return

    const id = targetMekanik.value.id
    const action = modalAction.value
    const pesanBerhasil = modalConfig.value.notifikasi

    processing.value = true
    modalError.value = ''

    const options = {
        preserveScroll: true,
        preserveState: true,

        onSuccess: () => {
            tampilkanNotifikasi(pesanBerhasil)
            resetModal()
        },

        onError: () => {
            modalError.value =
                'Terjadi kesalahan. Silakan coba kembali.'
        },

        onFinish: () => {
            processing.value = false
        }
    }

    // Hapus mekanik
    if (action === 'hapus') {
        router.delete(`/mekanik/${id}`, options)

        return
    }

    // Aktifkan atau nonaktifkan mekanik
    router.patch(
        `/mekanik/${id}/status`,
        {},
        options
    )
}
</script>

<template>
    <AppLayout>

        <Head title="Mekanik" />

        <div class="min-h-screen bg-[#f6f8fb] p-4 md:p-6">

            <div class="space-y-6">

                <!-- Judul Halaman -->
                <div>
                    <h1 class="text-2xl font-bold text-slate-800">
                        Mekanik
                    </h1>

                    <p class="mt-1 text-sm text-slate-500">
                        Kelola informasi mekanik dan data tenaga kerja
                        bengkel dengan mudah.
                    </p>
                </div>

                <!-- Notifikasi Berhasil -->
                <Transition
                    enter-active-class="transition duration-200"
                    enter-from-class="translate-y-2 opacity-0"
                    enter-to-class="translate-y-0 opacity-100"
                    leave-active-class="transition duration-200"
                    leave-from-class="opacity-100"
                    leave-to-class="opacity-0"
                >

                    <div
                        v-if="notifikasi"
                        role="status"
                        class="flex items-center justify-between gap-3 rounded-xl border border-emerald-200 bg-emerald-50 px-4 py-3 text-sm text-[#009966]"
                    >

                        <div class="flex items-center gap-3">

                            <svg
                                class="h-5 w-5 shrink-0"
                                fill="none"
                                viewBox="0 0 24 24"
                                stroke="currentColor"
                                stroke-width="1.8"
                            >
                                <circle cx="12" cy="12" r="9" />

                                <path
                                    stroke-linecap="round"
                                    stroke-linejoin="round"
                                    d="m8 12 3 3 5-6"
                                />
                            </svg>

                            <span>
                                {{ notifikasi }}
                            </span>

                        </div>

                        <button
                            @click="notifikasi = ''"
                            type="button"
                            aria-label="Tutup notifikasi"
                            class="rounded-md p-1 hover:bg-emerald-100"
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
                                    stroke-linejoin="round"
                                    d="m6 6 12 12M18 6 6 18"
                                />
                            </svg>
                        </button>

                    </div>

                </Transition>

                <!-- Daftar Mekanik -->
                <DaftarRingkasan
                    v-if="halamanAktif === 'daftar'"
                    :mekaniks="props.mekaniks"
                    :processing="processing"
                    @tambah-mekanik="bukaFormMekanik"
                    @edit-mekanik="bukaFormEdit"
                    @ubah-status="ubahStatusMekanik"
                    @hapus-mekanik="hapusMekanik"
                />

                <!-- Form Tambah dan Edit Mekanik -->
                <FormMekanik
                    v-else-if="
                        halamanAktif === 'tambah' ||
                        halamanAktif === 'edit'
                    "
                    :key="mekanikDipilih?.id ?? 'tambah'"
                    :mekanik="mekanikDipilih"
                    :mode="halamanAktif"
                    :processing="processing"
                    :errors="errors"
                    @kembali="kembaliKeDaftar"
                    @simpan="simpanMekanik"
                />

            </div>

        </div>

        <!-- ======================================== -->
        <!-- POPUP KONFIRMASI -->
        <!-- ======================================== -->

        <Teleport to="body">

            <Transition
                enter-active-class="transition duration-200 ease-out"
                enter-from-class="opacity-0"
                enter-to-class="opacity-100"
                leave-active-class="transition duration-150 ease-in"
                leave-from-class="opacity-100"
                leave-to-class="opacity-0"
            >

                <!-- Background Overlay -->
                <div
                    v-if="showModal && targetMekanik"
                    @click.self="tutupModal"
                    @keydown.esc="tutupModal"
                    class="fixed inset-0 z-[9999] flex items-center justify-center overflow-y-auto bg-black/40 p-4 backdrop-blur-[2px]"
                >

                    <!-- Kotak Popup -->
                    <div
                        role="dialog"
                        aria-modal="true"
                        aria-labelledby="modal-title"
                        aria-describedby="modal-description"
                        class="relative w-full max-w-[420px] rounded-2xl bg-white p-6 shadow-2xl"
                    >

                        <!-- Tombol Close -->
                        <button
                            @click="tutupModal"
                            :disabled="processing"
                            type="button"
                            aria-label="Tutup popup"
                            class="absolute right-4 top-4 flex h-8 w-8 items-center justify-center rounded-lg text-slate-400 transition hover:bg-slate-100 hover:text-slate-600 disabled:opacity-50"
                        >

                            <svg
                                class="h-5 w-5"
                                fill="none"
                                viewBox="0 0 24 24"
                                stroke="currentColor"
                                stroke-width="1.8"
                            >
                                <path
                                    stroke-linecap="round"
                                    stroke-linejoin="round"
                                    d="M6 18 18 6M6 6l12 12"
                                />
                            </svg>

                        </button>

                        <!-- Ikon Popup -->
                        <div class="flex justify-center">

                            <div
                                :class="modalConfig.warnaIkon"
                                class="flex h-16 w-16 items-center justify-center rounded-full"
                            >

                                <!-- Ikon Hapus -->
                                <svg
                                    v-if="modalAction === 'hapus'"
                                    class="h-8 w-8"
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

                                <!-- Ikon Nonaktifkan -->
                                <svg
                                    v-else-if="modalAction === 'nonaktifkan'"
                                    class="h-8 w-8"
                                    fill="none"
                                    viewBox="0 0 24 24"
                                    stroke="currentColor"
                                    stroke-width="1.8"
                                >
                                    <path
                                        stroke-linecap="round"
                                        stroke-linejoin="round"
                                        d="M10.3 3.9 2.5 18a2 2 0 0 0 1.7 3h15.6a2 2 0 0 0 1.7-3L13.7 3.9a2 2 0 0 0-3.4 0Z"
                                    />

                                    <path
                                        stroke-linecap="round"
                                        d="M12 9v4M12 17h.01"
                                    />
                                </svg>

                                <!-- Ikon Aktifkan -->
                                <svg
                                    v-else
                                    class="h-8 w-8"
                                    fill="none"
                                    viewBox="0 0 24 24"
                                    stroke="currentColor"
                                    stroke-width="1.8"
                                >
                                    <circle cx="12" cy="12" r="9" />

                                    <path
                                        stroke-linecap="round"
                                        stroke-linejoin="round"
                                        d="m8 12 3 3 5-6"
                                    />
                                </svg>

                            </div>

                        </div>

                        <!-- Judul Popup -->
                        <h3
                            id="modal-title"
                            class="mt-5 text-center text-lg font-semibold text-slate-800"
                        >
                            {{ modalConfig.judul }}
                        </h3>

                        <!-- Deskripsi -->
                        <p
                            id="modal-description"
                            class="mt-3 text-center text-sm leading-relaxed text-slate-600"
                        >
                            {{ modalConfig.deskripsi }}
                        </p>

                        <!-- Keterangan Tambahan -->
                        <p class="mt-2 text-center text-xs leading-relaxed text-slate-400">
                            {{ modalConfig.keterangan }}
                        </p>

                        <!-- Pesan Error -->
                        <div
                            v-if="modalError"
                            role="alert"
                            class="mt-4 rounded-lg border border-red-200 bg-red-50 px-3 py-2.5 text-center text-xs text-red-600"
                        >
                            {{ modalError }}
                        </div>

                        <!-- Tombol Aksi Popup -->
                        <div class="mt-6 grid grid-cols-2 gap-3">

                            <!-- Batal -->
                            <button
                                @click="tutupModal"
                                :disabled="processing"
                                type="button"
                                class="rounded-lg border border-slate-200 bg-white px-4 py-2.5 text-sm font-medium text-slate-600 transition hover:bg-slate-50 disabled:cursor-not-allowed disabled:opacity-50"
                            >
                                Batal
                            </button>

                            <!-- Konfirmasi -->
                            <button
                                @click="konfirmasiAksi"
                                :disabled="processing"
                                :class="modalConfig.warnaTombol"
                                type="button"
                                class="flex items-center justify-center gap-2 rounded-lg px-4 py-2.5 text-sm font-medium text-white transition disabled:cursor-not-allowed disabled:opacity-60"
                            >

                                <!-- Loading -->
                                <svg
                                    v-if="processing"
                                    class="h-4 w-4 animate-spin"
                                    fill="none"
                                    viewBox="0 0 24 24"
                                >
                                    <circle
                                        class="opacity-25"
                                        cx="12"
                                        cy="12"
                                        r="10"
                                        stroke="currentColor"
                                        stroke-width="4"
                                    />

                                    <path
                                        class="opacity-75"
                                        fill="currentColor"
                                        d="M4 12a8 8 0 018-8V0C5.373 0 0 5.373 0 12h4Z"
                                    />
                                </svg>

                                {{
                                    processing
                                        ? 'Memproses...'
                                        : modalConfig.tombol
                                }}

                            </button>

                        </div>

                    </div>

                </div>

            </Transition>

        </Teleport>

        <!-- Akhir Popup -->

    </AppLayout>
</template>
