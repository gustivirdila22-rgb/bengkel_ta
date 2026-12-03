
<script setup>
import { computed } from 'vue'

const props = defineProps({
    mekaniks: {
        type: Array,
        default: () => []
    }
})

const emit = defineEmits(['lihat-mekanik'])

// ========================================
// STATISTIK MEKANIK
// ========================================

const totalMekanik = computed(() =>
    props.mekaniks.length
)

const mekanikAktif = computed(() =>
    props.mekaniks.filter(item => item.aktif).length
)

// ========================================
// STATISTIK SERVIS
// Belum terhubung dengan transaksi servis
// ========================================

const servisSelesaiBulanIni = null
const nilaiServisBulanIni = null
const servisBerjalan = null
const servisTanpaMekanik = null

const servisTerbanyak = []
const sedangDikerjakan = []

const formatRupiah = (angka) => {
    if (angka === null || angka === undefined) {
        return '-'
    }

    return new Intl.NumberFormat('id-ID', {
        style: 'currency',
        currency: 'IDR',
        maximumFractionDigits: 0
    }).format(angka)
}
</script>

<template>
    <div class="space-y-5">

        <!-- 4 Card Ringkasan -->
        <div class="grid grid-cols-1 gap-4 sm:grid-cols-2 xl:grid-cols-4">

            <!-- Mekanik -->
            <div class="rounded-2xl border border-slate-200 bg-white p-5 shadow-sm">

                <p class="text-sm text-slate-600">
                    Mekanik
                </p>

                <p class="mt-3 text-3xl font-semibold text-slate-900">
                    {{ mekanikAktif }}
                </p>

                <p class="mt-1 text-xs text-slate-500">
                    {{ mekanikAktif }} aktif dari {{ totalMekanik }} karyawan
                </p>

                <button
                    @click="emit('lihat-mekanik')"
                    type="button"
                    class="mt-3 text-xs font-semibold text-[#009966] hover:underline"
                >
                    Lihat →
                </button>

            </div>

            <!-- Servis Selesai Bulan Ini -->
            <div class="rounded-2xl border border-slate-200 bg-white p-5 shadow-sm">

                <p class="text-sm text-slate-600">
                    Servis selesai bulan ini
                </p>

                <p class="mt-3 text-3xl font-semibold text-slate-900">
                    {{ servisSelesaiBulanIni ?? '-' }}
                </p>

                <p class="mt-1 text-xs text-slate-500">
                    Senilai {{ formatRupiah(nilaiServisBulanIni) }}
                </p>

            </div>

            <!-- Servis Berjalan -->
            <div class="rounded-2xl border border-slate-200 bg-white p-5 shadow-sm">

                <p class="text-sm text-slate-600">
                    Servis berjalan
                </p>

                <p class="mt-3 text-3xl font-semibold text-slate-900">
                    {{ servisBerjalan ?? '-' }}
                </p>

                <p class="mt-1 text-xs text-slate-500">
                    Menunggu atau sedang dikerjakan
                </p>

                <span class="mt-3 inline-block text-xs text-slate-400">
                    Belum terhubung
                </span>

            </div>

            <!-- Tanpa Mekanik -->
            <div class="rounded-2xl border border-slate-200 bg-white p-5 shadow-sm">

                <p class="text-sm text-slate-600">
                    Tanpa mekanik
                </p>

                <p class="mt-3 text-3xl font-semibold text-slate-900">
                    {{ servisTanpaMekanik ?? '-' }}
                </p>

                <p class="mt-1 text-xs text-slate-500">
                    Servis selesai bulan ini tanpa nama mekanik
                </p>

            </div>

        </div>

        <!-- 2 Card Bagian Bawah -->
        <div class="grid grid-cols-1 gap-4 xl:grid-cols-2">

            <!-- Servis Terbanyak -->
            <div class="rounded-2xl border border-slate-200 bg-white p-5 shadow-sm">

                <h3 class="text-base font-semibold text-slate-900">
                    Servis terbanyak (90 hari terakhir)
                </h3>

                <div
                    v-for="item in servisTerbanyak"
                    :key="item.kode"
                    class="mt-5 flex items-center justify-between gap-4 border-b border-slate-100 pb-4 last:border-0 last:pb-0"
                >

                    <div class="flex items-center gap-5">

                        <span class="text-sm text-slate-500">
                            {{ item.ranking }}
                        </span>

                        <div>
                            <p class="text-sm font-medium text-slate-900">
                                {{ item.nama }}
                            </p>

                            <p class="text-xs text-slate-500">
                                {{ item.kode }}
                            </p>
                        </div>

                    </div>

                    <p class="text-sm font-medium text-slate-900">
                        {{ item.jumlahServis }} servis ·
                        {{ formatRupiah(item.total) }}
                    </p>

                </div>

                <!-- Data Belum Tersedia -->
                <div
                    v-if="servisTerbanyak.length === 0"
                    class="flex flex-col items-center justify-center py-10 text-center"
                >

                    <div class="mb-3 flex h-12 w-12 items-center justify-center rounded-full bg-slate-100">

                        <svg
                            class="h-6 w-6 text-slate-400"
                            fill="none"
                            viewBox="0 0 24 24"
                            stroke="currentColor"
                            stroke-width="1.5"
                        >
                            <path
                                stroke-linecap="round"
                                stroke-linejoin="round"
                                d="M4 19h16M7 15v-4M12 15V5M17 15V8"
                            />
                        </svg>

                    </div>

                    <p class="text-sm font-medium text-slate-600">
                        Data servis belum tersedia
                    </p>

                    <p class="mt-1 text-xs text-slate-400">
                        Statistik akan tersedia setelah transaksi servis terhubung.
                    </p>

                </div>

            </div>

            <!-- Sedang Dikerjakan -->
            <div class="rounded-2xl border border-slate-200 bg-white p-5 shadow-sm">

                <h3 class="text-base font-semibold text-slate-900">
                    Sedang dikerjakan sekarang
                </h3>

                <div
                    v-for="item in sedangDikerjakan"
                    :key="item.kode"
                    class="mt-5 flex items-center justify-between gap-4 border-b border-slate-100 pb-4 last:border-0 last:pb-0"
                >

                    <div class="flex items-center gap-5">

                        <span class="text-sm text-slate-500">
                            {{ item.ranking }}
                        </span>

                        <div>
                            <p class="text-sm font-medium text-slate-900">
                                {{ item.nama }}
                            </p>

                            <p class="text-xs text-slate-500">
                                {{ item.kode }}
                            </p>
                        </div>

                    </div>

                    <p class="text-sm font-medium text-slate-900">
                        {{ item.jumlahServis }} servis
                    </p>

                </div>

                <!-- Data Belum Tersedia -->
                <div
                    v-if="sedangDikerjakan.length === 0"
                    class="flex flex-col items-center justify-center py-10 text-center"
                >

                    <div class="mb-3 flex h-12 w-12 items-center justify-center rounded-full bg-slate-100">

                        <svg
                            class="h-6 w-6 text-slate-400"
                            fill="none"
                            viewBox="0 0 24 24"
                            stroke="currentColor"
                            stroke-width="1.5"
                        >
                            <circle cx="12" cy="12" r="9" />

                            <path
                                stroke-linecap="round"
                                stroke-linejoin="round"
                                d="M12 7v5l3 2"
                            />
                        </svg>

                    </div>

                    <p class="text-sm font-medium text-slate-600">
                        Data servis berjalan belum tersedia
                    </p>

                    <p class="mt-1 text-xs text-slate-400">
                        Data akan tersedia setelah transaksi servis terhubung.
                    </p>

                </div>

            </div>

        </div>

    </div>
</template>
