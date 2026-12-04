<script setup>
const props = defineProps({
    receipt: { type: Object, required: true },
})

const emit = defineEmits(['close'])

const formatRupiah = (value) => {
    return 'Rp ' + Math.round(value).toLocaleString('id-ID')
}
</script>

<template>
    <div
        class="fixed inset-0 z-50 flex items-center justify-center bg-slate-950/50 p-4"
        @click.self="emit('close')"
    >
        <section class="w-full max-w-sm rounded-2xl bg-white p-4 shadow-2xl">
            <article class="thermal-receipt mx-auto border border-dashed border-slate-300 bg-white px-3 py-4 font-mono text-[11px] leading-snug text-slate-900">
                <header class="text-center">
                    <p class="break-words text-sm font-bold uppercase">{{ receipt.workshop }}</p>
                    <p class="mt-1 text-[10px] font-semibold tracking-widest">NOTA PENJUALAN</p>
                </header>

                <div class="my-3 border-t border-dashed border-slate-400"></div>

                <div class="space-y-1 text-[10px]">
                    <div class="flex justify-between gap-2">
                        <span>No. nota</span>
                        <span class="text-right">{{ receipt.code }}</span>
                    </div>
                    <div class="flex justify-between gap-2">
                        <span>Tanggal</span>
                        <span>{{ receipt.date }}</span>
                    </div>
                    <div class="flex justify-between gap-2">
                        <span>Pelanggan</span>
                        <span class="max-w-[38mm] break-words text-right">{{ receipt.customer }}</span>
                    </div>
                    <div v-if="receipt.plate" class="flex justify-between gap-2">
                        <span>Nopol</span>
                        <span>{{ receipt.plate }}</span>
                    </div>
                    <div class="flex justify-between gap-2 font-bold">
                        <span>Status</span>
                        <span>{{ receipt.status }}</span>
                    </div>
                </div>

                <div class="my-3 border-t border-dashed border-slate-400"></div>

                <div
                    v-for="(item, index) in receipt.items"
                    :key="`${item.name}-${index}`"
                    class="mb-2 last:mb-0"
                >
                    <p class="break-words font-semibold">{{ item.name }}</p>
                    <div class="flex justify-between gap-2 text-[10px]">
                        <span>{{ item.quantity }} × {{ formatRupiah(item.price) }}</span>
                        <span>{{ formatRupiah(item.subtotal) }}</span>
                    </div>
                </div>

                <div class="my-3 border-t border-dashed border-slate-400"></div>

                <div class="space-y-1 text-[10px]">
                    <div class="flex justify-between gap-2">
                        <span>Subtotal</span>
                        <span>{{ formatRupiah(receipt.subtotal) }}</span>
                    </div>
                    <div v-if="receipt.discount > 0" class="flex justify-between gap-2">
                        <span>Diskon</span>
                        <span>-{{ formatRupiah(receipt.discount) }}</span>
                    </div>
                    <div v-if="receipt.tax > 0" class="flex justify-between gap-2">
                        <span>PPN</span>
                        <span>{{ formatRupiah(receipt.tax) }}</span>
                    </div>
                </div>

                <div class="my-2 border-t border-dashed border-slate-400"></div>

                <div class="flex justify-between gap-2 text-sm font-bold">
                    <span>TOTAL</span>
                    <span>{{ formatRupiah(receipt.total) }}</span>
                </div>

                <template v-if="receipt.method">
                    <div class="mt-2 space-y-1 text-[10px]">
                        <div class="flex justify-between gap-2">
                            <span>Metode</span>
                            <span class="text-right">{{ receipt.method }}</span>
                        </div>
                        <div class="flex justify-between gap-2">
                            <span>Masuk ke</span>
                            <span class="text-right">{{ receipt.account }}</span>
                        </div>
                        <div class="flex justify-between gap-2">
                            <span>Diterima</span>
                            <span>{{ formatRupiah(receipt.received) }}</span>
                        </div>
                        <div class="flex justify-between gap-2">
                            <span>Kembalian</span>
                            <span>{{ formatRupiah(receipt.change) }}</span>
                        </div>
                    </div>
                </template>
                <p v-else class="mt-2 text-center text-[10px] font-semibold">
                    BELUM ADA PEMBAYARAN
                </p>

                <div class="my-3 border-t border-dashed border-slate-400"></div>
                <p class="text-center text-[10px]">Terima kasih</p>
            </article>

            <div class="mt-4 grid grid-cols-2 gap-2">
                <button
                    type="button"
                    @click="emit('close')"
                    class="rounded-xl border border-slate-200 px-3 py-3 text-sm font-semibold text-slate-700 hover:bg-slate-50"
                >
                    Tutup
                </button>
                <button
                    type="button"
                    class="rounded-xl bg-emerald-800 px-3 py-3 text-sm font-semibold text-white hover:bg-emerald-900"
                >
                    Cetak
                </button>
            </div>
        </section>
    </div>
</template>

<style scoped>
.thermal-receipt {
    box-sizing: border-box;
    width: 58mm;
    max-width: 100%;
    overflow-wrap: anywhere;
}
</style>
