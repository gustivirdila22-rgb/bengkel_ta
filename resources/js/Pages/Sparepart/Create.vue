<script setup>
import AppLayout from '@/Layouts/AppLayout.vue'
import SparepartCreate from '@/Components/Sparepart/Create.vue'

const props = defineProps({
    sparepart: {
        type: Object,
        default: null,
    },
    kategoriSparepart: {
        type: Array,
        default: () => [],
    },
    merekSparepart: {
        type: Array,
        default: () => [],
    },
    satuanSparepart: {
        type: Array,
        default: () => [],
    },
    lokasiStok: {
        type: Array,
        default: () => [],
    },
})

defineOptions({
    layout: AppLayout,
})
</script>

<template>
    <SparepartCreate
        :sparepart="props.sparepart"
        :kategoriSparepart="props.kategoriSparepart"
        :merekSparepart="props.merekSparepart"
        :satuanSparepart="props.satuanSparepart"
        :lokasiStok="props.lokasiStok"
    />
</template>
