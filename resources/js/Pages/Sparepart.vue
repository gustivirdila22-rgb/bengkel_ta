
<script setup>
import { ref } from 'vue'
import { Head, router } from '@inertiajs/vue3'
import AppLayout from '@/Layouts/AppLayout.vue'

import DaftarRingkasan from '@/Components/Sparepart/DaftarRingkasan.vue'
import RiwayatStok from '@/Components/Sparepart/RiwayatStok.vue'
import HitungStok from '@/Components/Sparepart/HitungStok.vue'
import HargaAturan from '@/Components/Sparepart/HargaAturan.vue'

const props = defineProps({
    spareparts: {
        type: Array,
        default: () => [],
    },
    pergerakanStok: {
        type: Array,
        default: () => [],
    },
    ringkasan: {
        type: Object,
        default: () => ({
            total: 0,
            aktif: 0,
            stokMenipis: 0,
        }),
    },
})

const activeTab = ref('daftar')

const pindahMenu = (menu) => {
    activeTab.value = menu
}

const bukaTambah = () => {
    router.visit('/sparepart/create')
}

const bukaUbah = (item) => {
    router.visit(`/sparepart/${item.id}/edit`)
}
</script>

<template>
    <AppLayout>
        <Head title="Sparepart" />

        <div class="space-y-6">
            <div>
                <h1 class="text-2xl font-bold text-slate-800">
                    Sparepart
                </h1>
                <p class="mt-1 text-sm text-slate-500">
                    Pantau stok dan kelola data sparepart bengkel agar selalu terkontrol.
                </p>
            </div>

            <div class="p-6">
                <DaftarRingkasan
                    v-if="activeTab === 'daftar'"
                    :spareparts="props.spareparts"
                    :ringkasan="props.ringkasan"
                    @menu-change="pindahMenu"
                    @riwayat-stok="pindahMenu('riwayat-stok')"
                    @tambah="bukaTambah"
                    @ubah="bukaUbah"
                />

                <RiwayatStok
                    v-else-if="activeTab === 'riwayat-stok'"
                    :spareparts="props.spareparts"
                    :pergerakan-stok="props.pergerakanStok"
                    @menu-change="pindahMenu"
                    @kembali="pindahMenu('daftar')"
                />

                <HitungStok
                    v-else-if="activeTab === 'hitung-stok'"
                    @menu-change="pindahMenu"
                />

                <HargaAturan
                    v-else-if="activeTab === 'harga-aturan'"
                    @menu-change="pindahMenu"
                />
            </div>
        </div>
    </AppLayout>
</template>
