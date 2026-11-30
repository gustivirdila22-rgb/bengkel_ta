
<script setup>
import { router } from '@inertiajs/vue3'
import {
    ShoppingCart,
    Package,
    ChartNoAxesCombined,
    Boxes,
    ChevronRight,
} from 'lucide-vue-next'

const laporan = [
    {
        title: 'Laporan Penjualan',
        description: 'Lihat ringkasan penjualan servis dan kasir bengkel.',
        icon: ShoppingCart,
        color: 'bg-blue-50 text-blue-600',
        route: '/laporan/penjualan',
    },
    {
        title: 'Laporan Pembelian',
        description: 'Lihat laporan pembelian barang dan transaksi supplier.',
        icon: Package,
        color: 'bg-orange-50 text-orange-600',
        route: '/pembelian?tab=laporan',
    },
    {
        title: 'Laba Rugi',
        description: 'Pantau pendapatan, pengeluaran, dan keuntungan bengkel.',
        icon: ChartNoAxesCombined,
        color: 'bg-emerald-50 text-emerald-600',
        route: '/laporan/laba-rugi',
    },
    {
        title: 'Laporan Stok',
        description: 'Lihat informasi persediaan dan pergerakan stok barang.',
        icon: Boxes,
        color: 'bg-violet-50 text-violet-600',
        route: '/laporan/stok',
    },
]

const bukaLaporan = (url) => {
    router.visit(url)
}
</script>

<template>
    <div>
        <div class="mb-5">
            <h2 class="text-lg font-bold text-slate-800">
                Laporan
            </h2>
            <p class="mt-1 text-sm text-slate-500">
                Pilih jenis laporan yang ingin kamu lihat.
            </p>
        </div>

        <div class="grid grid-cols-1 gap-4 md:grid-cols-2">
            <button
                v-for="item in laporan"
                :key="item.title"
                type="button"
                @click="bukaLaporan(item.route)"
                class="group flex w-full items-center gap-4 rounded-2xl border border-slate-200 bg-white p-5 text-left transition hover:border-emerald-300 hover:shadow-md"
            >
                <div
                    class="flex h-12 w-12 shrink-0 items-center justify-center rounded-xl"
                    :class="item.color"
                >
                    <component :is="item.icon" :size="23" />
                </div>

                <div class="min-w-0 flex-1">
                    <h3 class="font-semibold text-slate-800">
                        {{ item.title }}
                    </h3>
                    <p class="mt-1 text-sm leading-relaxed text-slate-500">
                        {{ item.description }}
                    </p>
                </div>

                <ChevronRight
                    :size="20"
                    class="shrink-0 text-slate-400 transition group-hover:translate-x-1 group-hover:text-emerald-600"
                />
            </button>
        </div>
    </div>
</template>
