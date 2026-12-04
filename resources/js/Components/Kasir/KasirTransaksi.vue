
<script setup>
import { ref, computed, watch } from 'vue'
import { router, usePage } from '@inertiajs/vue3'
import {
    Search,
    ShoppingBasket,
    ShoppingCart,
    Package,
    Info,
    Clock3,
    CreditCard,
    Plus,
    Minus,
    X,
    Wallet,
    Landmark,
    QrCode,
    Check,
} from 'lucide-vue-next'
import NotaThermal from './NotaThermal.vue'

const props = defineProps({
    workshopName: { type: String, default: 'Bengkel' },
    spareparts: { type: Array, default: () => [] },
    pelanggans: { type: Array, default: () => [] },
    transactions: { type: Array, default: () => [] },
})

const page = usePage()
const search = ref('')
const cart = ref([])
const nopol = ref('')
const discount = ref(0)
const useTax = ref(false)
const currentTransactionId = ref(null)
const showPaymentModal = ref(false)
const receipt = ref(page.props.flash?.receipt ?? null)
const showSuccessModal = ref(Boolean(receipt.value))
const showThermalReceiptModal = ref(false)
const receiptPhone = ref(receipt.value?.phone ?? '')
const paymentMethod = ref('tunai')
const amountReceived = ref(0)
const isSubmitting = ref(false)
const products = computed(() => props.spareparts)
const unfinishedNotes = computed(() =>
    props.transactions.filter(transaction => transaction.status === 'Belum selesai')
)

const filteredProducts = computed(() => {
    return products.value.filter(product => {
        const keyword = search.value.toLowerCase()
        const matchesSearch =
            product.name.toLowerCase().includes(keyword) ||
            product.code.toLowerCase().includes(keyword) ||
            (product.barcode ?? '').toLowerCase().includes(keyword)
        return matchesSearch
    })
})

const subtotal = computed(() => {
    return Math.round(cart.value.reduce((sum, item) =>
        sum + Math.round(item.price * item.qty * 100) / 100, 0) * 100) / 100
})

const discountAmount = computed(() => {
    const value = Number(discount.value) || 0
    if (value <= 100) return Math.round(subtotal.value * value) / 100
    return Math.min(value, subtotal.value)
})

const taxAmount = computed(() => {
    return useTax.value
        ? Math.round((subtotal.value - discountAmount.value) * 0.11 * 100) / 100
        : 0
})

const total = computed(() => {
    return Math.round((subtotal.value - discountAmount.value + taxAmount.value) * 100) / 100
})

const formatRupiah = (value) => {
    return 'Rp ' + Math.round(value).toLocaleString('id-ID')
}

const addToCart = (product) => {
    const existing = cart.value.find(item => item.id === product.id)

    if (existing) {
        if (existing.manageStock && existing.qty >= existing.stock) return

        existing.qty++
    } else {
        cart.value.push({ ...product, qty: 1 })
    }
}

const decreaseQty = (item) => {
    if (item.qty > 1) {
        item.qty--
    } else {
        cart.value = cart.value.filter(product => product.id !== item.id)
    }
}

const normalizeQty = (item) => {
    const quantity = Number(item.qty)

    if (!Number.isFinite(quantity) || quantity <= 0) {
        item.qty = 1
        return
    }

    const normalizedQuantity = item.allowFraction ? quantity : Math.floor(quantity)
    item.qty = normalizedQuantity > 0 ? normalizedQuantity : 1
}

const increaseQty = (item) => {
    if (item.manageStock && item.qty >= item.stock) return

    item.qty++
}

const removeFromCart = (id) => {
    cart.value = cart.value.filter(item => item.id !== id)
}

const stockLabel = (product) => {
    if (!product.manageStock) return 'Stok tidak dikelola'
    if (product.stock <= 0) return 'Stok habis'

    return `Sisa ${product.stock} ${product.unit}`
}

const openPayment = () => {
    if (cart.value.length === 0) return

    paymentMethod.value = 'tunai'
    amountReceived.value = Math.ceil(total.value)
    showPaymentModal.value = true
}

const submitCheckout = (action) => {
    if (isSubmitting.value) return

    isSubmitting.value = true
    router.post('/kasir/checkout', {
        transaction_id: currentTransactionId.value,
        action,
        customer_id: customerId.value || null,
        nomor_polisi: nopol.value,
        discount: Number(discount.value) || 0,
        use_tax: useTax.value,
        items: cart.value.map(item => ({
            sparepart_id: item.id,
            quantity: item.qty,
        })),
        payment_method: paymentMethod.value,
        amount_received: Number(amountReceived.value) || 0,
    }, {
        preserveScroll: true,
        onSuccess: () => {
            showPaymentModal.value = false
        },
        onFinish: () => {
            isSubmitting.value = false
        },
    })
}

const customerId = ref('')
const openNote = (note) => {
    if (note.items.some(item => !item.id)) return

    currentTransactionId.value = note.id
    cart.value = note.items.map(item => ({
        ...item,
        qty: item.quantity,
    }))
    customerId.value = note.customerId ?? ''
    nopol.value = note.plate ?? ''
    discount.value = note.discountInput ?? 0
    useTax.value = note.taxEnabled
    showPaymentModal.value = true
}

const startNewTransaction = () => {
    cart.value = []
    currentTransactionId.value = null
    customerId.value = ''
    nopol.value = ''
    discount.value = 0
    useTax.value = false
    receipt.value = null
    showSuccessModal.value = false
    showThermalReceiptModal.value = false
    showPaymentModal.value = false
    search.value = ''
}

const openThermalReceipt = () => {
    showSuccessModal.value = false
    showThermalReceiptModal.value = true
}

const closeThermalReceipt = () => {
    showThermalReceiptModal.value = false
    showSuccessModal.value = true
}

const receiptText = computed(() => {
    if (!receipt.value) return ''

    const lines = [
        `Nota ${receipt.value.code}`,
        `Status: ${receipt.value.status}`,
        `Pelanggan: ${receipt.value.customer}`,
        ...receipt.value.items.map(item =>
            `${item.name} x${item.quantity} - ${formatRupiah(item.subtotal)}`
        ),
        `Subtotal: ${formatRupiah(receipt.value.subtotal)}`,
    ]

    if (receipt.value.discount > 0) {
        lines.push(`Diskon: ${formatRupiah(receipt.value.discount)}`)
    }

    if (receipt.value.tax > 0) {
        lines.push(`PPN: ${formatRupiah(receipt.value.tax)}`)
    }

    lines.push(`Total: ${formatRupiah(receipt.value.total)}`)

    if (receipt.value.method) {
        lines.push(`Pembayaran: ${receipt.value.method} (${receipt.value.account})`)
        lines.push(`Diterima: ${formatRupiah(receipt.value.received)}`)
        lines.push(`Kembalian: ${formatRupiah(receipt.value.change)}`)
    }

    return lines.join('\n')
})

const whatsappUrl = computed(() => {
    const digits = receiptPhone.value.replace(/\D/g, '')
    const phone = digits.startsWith('0') ? `62${digits.slice(1)}` : digits

    return phone.length >= 9
        ? `https://wa.me/${phone}?text=${encodeURIComponent(receiptText.value)}`
        : null
})

watch(
    () => page.props.flash?.receipt,
    (value) => {
        if (!value) return

        receipt.value = value
        showSuccessModal.value = true
        showThermalReceiptModal.value = false
        currentTransactionId.value = value.transactionId
        receiptPhone.value = value.phone ?? ''
        cart.value = []
    }
)
</script>

<template>
    <div class="kasir-page space-y-6">

        <!-- NOTA BELUM SELESAI -->
        <section
            v-if="unfinishedNotes.length"
            class="rounded-2xl border border-[#e8eee8] bg-white p-6 shadow-sm"
        >
            <div class="mb-4 flex flex-wrap items-center gap-3">
                <Clock3 class="h-5 w-5 text-emerald-700" />

                <span class="text-base font-semibold text-[#293c32]">
                    Nota belum selesai ({{ unfinishedNotes.length }})
                </span>

                <span class="text-sm text-slate-500">
                    Keranjang yang tadi belum dibayar. Klik untuk melanjutkan — isinya kembali utuh, stok belum berkurang.
                </span>
            </div>

            <div class="flex flex-wrap gap-3">
                <button
                    v-for="note in unfinishedNotes"
                    :key="note.code"
                    @click="openNote(note)"
                    :disabled="note.items.some(item => !item.id)"
                    class="min-w-[180px] rounded-xl bg-[#f0f5ef] px-4 py-3 text-left transition hover:bg-[#e3eee1]"
                >
                    <p class="text-sm font-semibold text-[#293c32]">
                        {{ note.code }}
                    </p>

                    <p class="mt-1 text-base font-bold text-emerald-800">
                        {{ formatRupiah(note.total) }}
                    </p>

                    <p class="mt-1 text-sm text-slate-500">
                        {{ note.items.length }} barang · {{ note.date }}
                    </p>
                </button>
            </div>
        </section>

        <!-- AREA KASIR -->
        <div class="grid grid-cols-1 items-start gap-6 xl:grid-cols-[minmax(0,1fr)_390px]">

            <!-- PRODUK -->
            <section class="min-w-0">

                <!-- PENCARIAN PRODUK -->
                <div class="mb-5 flex gap-3">
                    <div class="flex flex-1 items-center gap-3 rounded-xl border border-slate-200 bg-white px-4 py-3">
                        <Search class="h-5 w-5 shrink-0 text-slate-500" />

                        <input
                            v-model="search"
                            type="text"
                            placeholder="Cari nama, kode, atau barcode sparepart..."
                            class="w-full border-0 bg-transparent text-base outline-none placeholder:text-slate-400 focus:ring-0"
                        />
                    </div>
                </div>

                <!-- DAFTAR PRODUK -->
                <div class="grid grid-cols-2 gap-3 sm:grid-cols-3 lg:grid-cols-4">
                    <button
                        v-for="product in filteredProducts"
                        :key="product.id"
                        @click="addToCart(product)"
                        :disabled="product.manageStock && product.stock <= 0"
                        class="group flex min-h-[110px] flex-col justify-between rounded-xl border border-[#e8eee8] bg-white p-4 text-left shadow-sm transition hover:-translate-y-0.5 hover:border-emerald-300 hover:shadow-md disabled:cursor-not-allowed disabled:opacity-50"
                    >
                        <span class="text-base font-medium leading-snug text-[#293c32]">
                            {{ product.name }}
                        </span>

                        <div class="mt-4">
                            <p class="text-base font-bold text-emerald-800">
                                {{ formatRupiah(product.price) }}
                            </p>

                            <p
                                :class="[
                                    'mt-1 flex items-center gap-2 text-sm',
                                    product.manageStock && product.stock <= 0 ? 'text-red-500' : 'text-slate-500'
                                ]"
                            >
                                <span
                                    :class="[
                                        'h-2 w-2 rounded-full',
                                        product.manageStock && product.stock <= 0 ? 'bg-red-400' : 'bg-emerald-400'
                                    ]"
                                ></span>
                                {{ stockLabel(product) }}
                            </p>
                        </div>
                    </button>
                </div>

                <div
                    v-if="filteredProducts.length === 0"
                    class="rounded-2xl border border-dashed border-slate-300 bg-white py-12 text-center"
                >
                    <Package class="mx-auto mb-3 h-9 w-9 text-slate-300" />

                    <p class="text-base font-medium text-slate-500">
                        {{ products.length ? 'Produk tidak ditemukan' : 'Belum ada sparepart aktif' }}
                    </p>

                    <p class="mt-1 text-sm text-slate-400">
                        {{ products.length ? 'Coba kata kunci pencarian lain.' : 'Tambahkan sparepart terlebih dahulu melalui menu Sparepart.' }}
                    </p>
                </div>
            </section>

            <!-- KERANJANG -->
            <aside class="overflow-hidden rounded-2xl border border-[#e8eee8] bg-white shadow-sm xl:sticky xl:top-24">

                <div class="flex items-center justify-between border-b border-slate-100 px-5 py-5">
                    <div class="flex items-center gap-3">
                        <ShoppingCart class="h-5 w-5 text-emerald-700" />

                        <h2 class="text-lg font-semibold text-[#293c32]">
                            Keranjang
                        </h2>
                    </div>

                    <span class="rounded-full bg-[#edf4ec] px-3 py-1.5 text-sm font-semibold text-emerald-800">
                        {{ cart.length }} item
                    </span>
                </div>

                <div class="max-h-[350px] min-h-[170px] space-y-4 overflow-y-auto p-5">
                    <div
                        v-if="cart.length === 0"
                        class="flex min-h-[140px] flex-col items-center justify-center text-center"
                    >
                        <ShoppingBasket class="mb-3 h-10 w-10 text-slate-300" />

                        <p class="text-base text-slate-500">
                            Belum ada apa pun di keranjang.
                        </p>

                        <p class="mt-2 text-sm leading-relaxed text-slate-400">
                            Pilih sparepart dari daftar untuk mulai transaksi.
                            <Info class="inline h-4 w-4" />
                        </p>
                    </div>

                    <div
                        v-for="item in cart"
                        :key="item.id"
                        class="flex items-start justify-between gap-3 border-b border-slate-100 pb-4"
                    >
                        <div class="min-w-0 flex-1">
                            <p class="text-base font-semibold text-[#293c32]">
                                {{ item.name }}
                            </p>

                            <p class="mt-1 text-sm text-emerald-800">
                                {{ formatRupiah(item.price) }}
                            </p>

                            <div class="mt-3 flex items-center gap-3">
                                <button
                                    @click="decreaseQty(item)"
                                    class="rounded-lg border border-slate-200 p-1.5 transition hover:bg-emerald-50"
                                >
                                    <Minus class="h-4 w-4" />
                                </button>

                                <input
                                    v-model.number="item.qty"
                                    @change="normalizeQty(item)"
                                    type="number"
                                    min="1"
                                    :step="item.allowFraction ? '0.001' : '1'"
                                    class="w-20 rounded-lg border border-slate-200 px-2 py-1.5 text-center text-sm font-semibold"
                                />

                                <button
                                    @click="increaseQty(item)"
                                    :disabled="item.manageStock && item.qty >= item.stock"
                                    class="rounded-lg border border-slate-200 p-1.5 transition hover:bg-emerald-50"
                                >
                                    <Plus class="h-4 w-4" />
                                </button>
                            </div>
                        </div>

                        <div class="flex items-center gap-2">
                            <p class="text-sm font-semibold">
                                {{ formatRupiah(item.price * item.qty) }}
                            </p>

                            <button
                                @click="removeFromCart(item.id)"
                                class="text-slate-400 transition hover:text-red-500"
                            >
                                <X class="h-4 w-4" />
                            </button>
                        </div>
                    </div>
                </div>

                <!-- TOTAL DAN PEMBAYARAN -->
                <div class="border-t border-slate-100 p-5">

                    <div class="mb-5 space-y-3">
                        <label class="block text-sm text-slate-500">
                            Pelanggan (opsional)
                            <select
                                v-model="customerId"
                                class="mt-1.5 w-full rounded-lg border border-slate-200 bg-white px-3 py-2.5 text-sm outline-none focus:border-emerald-500 focus:ring-2 focus:ring-emerald-100"
                            >
                                <option value="">Pelanggan umum</option>
                                <option
                                    v-for="customer in pelanggans"
                                    :key="customer.id"
                                    :value="customer.id"
                                >
                                    {{ customer.nama }}
                                </option>
                            </select>
                        </label>

                        <label class="block text-sm text-slate-500">
                            Nopol (opsional)
                            <input
                                v-model="nopol"
                                type="text"
                                placeholder="B 1234 XYZ"
                                class="mt-1.5 w-full rounded-lg border border-slate-200 px-3 py-2.5 text-sm uppercase outline-none focus:border-emerald-500 focus:ring-2 focus:ring-emerald-100"
                            />
                        </label>
                    </div>

                    <div class="space-y-4 border-t border-slate-100 pt-4">
                        <div class="flex items-center justify-between text-base">
                            <span class="text-slate-500">Subtotal</span>
                            <span class="font-medium">{{ formatRupiah(subtotal) }}</span>
                        </div>

                        <div class="flex items-center justify-between gap-3 text-base">
                            <label class="text-slate-500">Diskon nota</label>

                            <input
                                v-model.number="discount"
                                type="number"
                                min="0"
                                class="w-28 rounded-lg border border-slate-200 px-3 py-2.5 text-right text-sm outline-none focus:border-emerald-500"
                            />
                        </div>

                        <p class="text-sm leading-relaxed text-slate-400">
                            Tulis diskon dalam persen, atau angka rupiah jika lebih dari 100.
                        </p>

                        <label class="flex cursor-pointer items-center gap-3 text-base">
                            <input
                                v-model="useTax"
                                type="checkbox"
                                class="h-4 w-4 rounded border-slate-300 text-emerald-700 focus:ring-emerald-500"
                            />
                            Kenakan PPN 11%
                        </label>

                        <div v-if="useTax" class="flex justify-between text-sm text-slate-500">
                            <span>PPN 11%</span>
                            <span>{{ formatRupiah(taxAmount) }}</span>
                        </div>
                    </div>

                    <div class="mt-6 flex items-center justify-between gap-3 border-t border-slate-100 pt-5">
                        <span class="text-base font-semibold text-[#293c32]">
                            Total
                        </span>

                        <span class="text-2xl font-bold tracking-tight text-[#293c32]">
                            {{ formatRupiah(total) }}
                        </span>
                    </div>

                    <button
                        @click="openPayment"
                        :disabled="cart.length === 0"
                        class="mt-5 flex w-full items-center justify-center gap-2 rounded-xl bg-emerald-800 py-3.5 text-base font-semibold text-white shadow-sm transition hover:bg-emerald-900 disabled:cursor-not-allowed disabled:bg-[#a9b9a7]"
                    >
                        <CreditCard class="h-5 w-5" />
                        Bayar (F8)
                    </button>
                </div>
            </aside>
        </div>

        <div
            v-if="showPaymentModal"
            class="fixed inset-0 z-50 flex items-center justify-center bg-slate-950/50 p-4"
            @click.self="showPaymentModal = false"
        >
            <section class="w-full max-w-lg rounded-2xl bg-white p-6 shadow-2xl">
                <div class="mb-5 flex items-start justify-between">
                    <div>
                        <h2 class="text-xl font-bold text-slate-800">Pembayaran</h2>
                        <p class="mt-1 text-sm text-slate-500">Pilih metode pembayaran dan tujuan kas.</p>
                    </div>
                    <button @click="showPaymentModal = false" class="rounded-lg p-2 text-slate-500 hover:bg-slate-100">
                        <X class="h-5 w-5" />
                    </button>
                </div>

                <div class="mb-5 grid grid-cols-3 gap-2">
                    <button
                        v-for="method in [
                            { id: 'qris', label: 'QRIS', account: 'QRIS Bengkel', icon: QrCode },
                            { id: 'transfer', label: 'Transfer', account: 'Bank Operasional', icon: Landmark },
                            { id: 'tunai', label: 'Tunai', account: 'Kas Bengkel', icon: Wallet },
                        ]"
                        :key="method.id"
                        @click="paymentMethod = method.id"
                        :class="[
                            'rounded-xl border p-3 text-left transition',
                            paymentMethod === method.id
                                ? 'border-emerald-700 bg-emerald-50 text-emerald-800'
                                : 'border-slate-200 text-slate-600 hover:border-emerald-300'
                        ]"
                    >
                        <component :is="method.icon" class="mb-2 h-5 w-5" />
                        <span class="block text-sm font-semibold">{{ method.label }}</span>
                        <span class="mt-1 block text-xs">{{ method.account }}</span>
                    </button>
                </div>

                <p class="mb-4 text-xs leading-relaxed text-slate-500">
                    QRIS dan transfer dikonfirmasi di luar aplikasi. Menekan Bayar dan simpan akan mencatat pelunasan ke akun tujuan yang dipilih.
                </p>

                <label v-if="paymentMethod === 'tunai'" class="block text-sm font-medium text-slate-700">
                    Uang diterima
                    <input
                        v-model.number="amountReceived"
                        type="number"
                        min="0"
                        step="1"
                        class="mt-1.5 w-full rounded-lg border border-slate-200 px-3 py-3 text-right text-lg font-semibold outline-none focus:border-emerald-500"
                    />
                </label>

                <div class="mt-5 space-y-2 rounded-xl bg-slate-50 p-4">
                    <div class="flex justify-between text-sm text-slate-600">
                        <span>Total tagihan</span>
                        <span class="font-semibold">{{ formatRupiah(total) }}</span>
                    </div>
                    <div v-if="paymentMethod === 'tunai'" class="flex justify-between text-sm text-slate-600">
                        <span>Kembalian</span>
                        <span class="font-semibold">{{ formatRupiah(Math.max(0, amountReceived - total)) }}</span>
                    </div>
                    <p v-else class="text-xs text-slate-500">
                        Pembayaran akan dicatat sebesar total ke {{ paymentMethod === 'qris' ? 'QRIS Bengkel' : 'Bank Operasional' }}.
                    </p>
                </div>

                <p
                    v-if="page.props.errors?.amount_received || page.props.errors?.items"
                    class="mt-3 rounded-lg bg-red-50 px-3 py-2 text-sm text-red-700"
                >
                    {{ page.props.errors.amount_received || page.props.errors.items }}
                </p>

                <div class="mt-6 grid gap-3 sm:grid-cols-2">
                    <button
                        @click="submitCheckout('nanti')"
                        :disabled="isSubmitting"
                        class="rounded-xl border border-slate-300 px-4 py-3 font-semibold text-slate-700 transition hover:bg-slate-50"
                    >
                        Bayar nanti
                    </button>
                    <button
                        @click="submitCheckout('bayar')"
                        :disabled="isSubmitting || (paymentMethod === 'tunai' && amountReceived < total)"
                        class="flex items-center justify-center gap-2 rounded-xl bg-emerald-800 px-4 py-3 font-semibold text-white transition hover:bg-emerald-900 disabled:cursor-not-allowed disabled:opacity-50"
                    >
                        <Check class="h-4 w-4" />
                        Bayar dan simpan
                    </button>
                </div>
            </section>
        </div>

        <div
            v-if="showSuccessModal && receipt"
            class="fixed inset-0 z-50 flex items-center justify-center bg-slate-950/50 p-4"
        >
            <section class="w-full max-w-md rounded-2xl bg-white p-6 shadow-2xl">
                <div class="mb-5 text-center">
                    <div class="mx-auto mb-3 flex h-12 w-12 items-center justify-center rounded-full bg-emerald-100 text-emerald-700">
                        <Check class="h-6 w-6" />
                    </div>
                    <h2 class="text-xl font-bold text-slate-800">
                        {{ receipt.method ? 'Transaksi berhasil' : 'Transaksi tersimpan' }}
                    </h2>
                    <p class="mt-1 text-sm text-slate-500">{{ receipt.code }} · {{ receipt.status }}</p>
                </div>

                <div class="space-y-2 rounded-xl bg-slate-50 p-4 text-sm">
                    <div class="flex justify-between gap-3">
                        <span class="text-slate-500">Pelanggan</span>
                        <span class="text-right font-medium text-slate-800">{{ receipt.customer }}</span>
                    </div>
                    <div class="flex justify-between gap-3 border-t border-slate-200 pt-2 font-semibold">
                        <span>Total transaksi</span>
                        <span>{{ formatRupiah(receipt.total) }}</span>
                    </div>
                    <template v-if="receipt.method">
                        <div class="flex justify-between gap-3">
                            <span class="text-slate-500">Metode</span>
                            <span class="text-right">{{ receipt.method }}</span>
                        </div>
                        <div class="flex justify-between gap-3">
                            <span class="text-slate-500">Masuk ke</span>
                            <span class="text-right">{{ receipt.account }}</span>
                        </div>
                        <div class="flex justify-between gap-3">
                            <span class="text-slate-500">Uang diterima</span>
                            <span>{{ formatRupiah(receipt.received) }}</span>
                        </div>
                        <div class="flex justify-between gap-3">
                            <span class="text-slate-500">Kembalian</span>
                            <span>{{ formatRupiah(receipt.change) }}</span>
                        </div>
                    </template>
                    <p v-else class="border-t border-slate-200 pt-2 text-center text-slate-600">
                        Pembayaran belum dilakukan.
                    </p>
                </div>

                <label class="mt-4 block text-sm font-medium text-slate-700">
                    Nomor WhatsApp
                    <input
                        v-model="receiptPhone"
                        type="tel"
                        placeholder="08xxxxxxxxxx"
                        class="mt-1.5 w-full rounded-lg border border-slate-200 px-3 py-2.5 outline-none focus:border-emerald-500"
                    />
                </label>

                <div
                    class="mt-5 grid gap-2"
                    :class="whatsappUrl ? 'sm:grid-cols-3' : 'sm:grid-cols-2'"
                >
                    <a
                        v-if="whatsappUrl"
                        :href="whatsappUrl"
                        target="_blank"
                        rel="noopener noreferrer"
                        class="flex items-center justify-center rounded-xl bg-green-600 px-3 py-3 text-sm font-semibold text-white hover:bg-green-700"
                    >
                        Kirim ke WhatsApp
                    </a>
                    <button
                        type="button"
                        @click="openThermalReceipt"
                        class="rounded-xl border border-slate-200 px-3 py-3 text-sm font-semibold text-slate-700 hover:bg-slate-50"
                    >
                        Nota
                    </button>
                    <button
                        type="button"
                        @click="startNewTransaction"
                        class="rounded-xl bg-emerald-800 px-3 py-3 text-sm font-semibold text-white hover:bg-emerald-900"
                    >
                        Transaksi baru
                    </button>
                </div>
            </section>
        </div>

        <NotaThermal
            v-if="showThermalReceiptModal && receipt"
            :receipt="receipt"
            @close="closeThermalReceipt"
        />
    </div>
</template>

<style scoped>
.kasir-page {
    font-size: 16px;
}

/* Menyamakan ukuran teks kecil */
.kasir-page :deep(.text-xs) {
    font-size: 14px;
    line-height: 1.5;
}

.kasir-page :deep(.text-sm) {
    font-size: 15px;
    line-height: 1.5;
}

.kasir-page :deep(.text-\[10px\]),
.kasir-page :deep(.text-\[11px\]) {
    font-size: 13px;
    line-height: 1.5;
}

.kasir-page :deep(.text-\[13px\]) {
    font-size: 15px;
    line-height: 1.5;
}

.kasir-page input {
    font-family: inherit;
}

</style>
