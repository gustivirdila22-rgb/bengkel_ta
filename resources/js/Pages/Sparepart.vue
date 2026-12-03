
<script setup>
import { ref } from 'vue'
import { router } from '@inertiajs/vue3'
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
        <div class="p-6">

            <!-- DAFTAR & RINGKASAN -->
            <DaftarRingkasan
                v-if="activeTab === 'daftar'"
                :spareparts="props.spareparts"
                :ringkasan="props.ringkasan"
                @menu-change="pindahMenu"
                @riwayat-stok="pindahMenu('riwayat-stok')"
                @tambah="bukaTambah"
                @ubah="bukaUbah"
            />

            <!-- RIWAYAT STOK -->
            <RiwayatStok
                v-else-if="activeTab === 'riwayat-stok'"
                :spareparts="props.spareparts"
                :pergerakan-stok="props.pergerakanStok"
                @menu-change="pindahMenu"
                @kembali="pindahMenu('daftar')"
            />

            <!-- HITUNG STOK -->
            <HitungStok
                v-else-if="activeTab === 'hitung-stok'"
                @menu-change="pindahMenu"
            />

            <!-- HARGA & ATURAN -->
            <HargaAturan
                v-else-if="activeTab === 'harga-aturan'"
                @menu-change="pindahMenu"
            />

        </div>
    </AppLayout>
</template>
