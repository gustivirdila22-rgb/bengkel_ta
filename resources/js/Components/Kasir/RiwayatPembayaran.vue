
<script setup>
import { ref, computed } from 'vue'
import {
    Search,
    ChevronDown,
    ChevronRight,
    ChevronLeft,
    FileText,
    Download,
    Info,
    MessageCircle,
} from 'lucide-vue-next'

const search = ref('')
const activeFilter = ref('Semua')
const currentPage = ref(1)
const perPage = ref(20)
const expandedRow = ref(null)
const selectedPayment = ref(null)
const whatsappPhone = ref('')
const props = defineProps({
    payments: { type: Array, default: () => [] },
    cashAccounts: { type: Array, default: () => [] },
    transactions: { type: Array, default: () => [] },
    workshopName: { type: String, default: 'Bengkel' },
})

const payments = computed(() => props.payments)
const transactionsByNote = computed(() =>
    new Map(props.transactions.map(transaction => [transaction.code, transaction]))
)
const filters = computed(() => [
    { name: 'Semua', count: payments.value.length },
    { name: 'Selesai', count: payments.value.filter(payment => payment.status === 'Selesai').length },
])
const totalAmount = computed(() =>
    payments.value.reduce((sum, payment) => sum + payment.amount, 0)
)

const filteredPayments = computed(() => {
    return payments.value.filter(payment => {
        const keyword = search.value.toLowerCase()

        const matchesSearch =
            payment.code.toLowerCase().includes(keyword) ||
            payment.customer.toLowerCase().includes(keyword) ||
            payment.note.toLowerCase().includes(keyword) ||
            payment.method.toLowerCase().includes(keyword) ||
            payment.account.toLowerCase().includes(keyword)

        const matchesFilter =
            activeFilter.value === 'Semua' ||
            (activeFilter.value === 'Selesai' && payment.status === 'Selesai')

        return matchesSearch && matchesFilter
    })
})

const totalPages = computed(() =>
    Math.max(1, Math.ceil(filteredPayments.value.length / perPage.value))
)

const paginatedPayments = computed(() => {
    const start = (currentPage.value - 1) * perPage.value
    return filteredPayments.value.slice(start, start + perPage.value)
})

const formatRupiah = (value) => {
    return 'Rp ' + Math.round(value).toLocaleString('id-ID')
}

const transactionForPayment = (payment) => transactionsByNote.value.get(payment.note)

const openWhatsappDialog = (payment) => {
    selectedPayment.value = payment
    whatsappPhone.value = transactionForPayment(payment)?.phone ?? ''
}

const closeWhatsappDialog = () => {
    selectedPayment.value = null
    whatsappPhone.value = ''
}

const buildWhatsappUrl = (payment, phoneValue) => {
    const transaction = transactionForPayment(payment)
    const digits = String(phoneValue ?? '').replace(/\D/g, '')
    const phone = digits.startsWith('0') ? `62${digits.slice(1)}` : digits

    if (phone.length < 9) return null

    const lines = transaction
        ? [
            props.workshopName,
            `Nota ${transaction.code}`,
            `Tanggal: ${transaction.date}`,
            `Pelanggan: ${transaction.customer}`,
            ...(transaction.plate ? [`Nopol: ${transaction.plate}`] : []),
            '',
            ...transaction.items.map(item =>
                `${item.name} x${item.quantity} - ${formatRupiah(item.subtotal)}`
            ),
            `Subtotal: ${formatRupiah(transaction.subtotal)}`,
            ...(transaction.discount > 0 ? [`Diskon: ${formatRupiah(transaction.discount)}`] : []),
            ...(transaction.tax > 0 ? [`PPN: ${formatRupiah(transaction.tax)}`] : []),
            `Total: ${formatRupiah(transaction.total)}`,
            `Status: ${transaction.status}`,
            `Pembayaran: ${transaction.methodLabel} (${transaction.accountLabel})`,
            `Diterima: ${formatRupiah(transaction.received)}`,
            `Kembalian: ${formatRupiah(transaction.change)}`,
        ]
        : [
            props.workshopName,
            `Nota ${payment.note}`,
            `Pelanggan: ${payment.customer}`,
            `Tanggal pembayaran: ${payment.date}`,
            `Metode: ${payment.method}`,
            `Masuk ke: ${payment.account}`,
            `Jumlah: ${formatRupiah(payment.amount)}`,
            `Diterima: ${formatRupiah(payment.received)}`,
            `Kembalian: ${formatRupiah(payment.change)}`,
        ]
    const recipient = phone.length >= 9 ? phone : ''

    return `https://wa.me/${recipient}?text=${encodeURIComponent(lines.join('\n'))}`
}

const whatsappUrl = computed(() => {
    if (!selectedPayment.value) return null

    return buildWhatsappUrl(selectedPayment.value, whatsappPhone.value)
})

const changeFilter = (filter) => {
    activeFilter.value = filter
    currentPage.value = 1
    expandedRow.value = null
}

const exportExcel = () => {
    const headers = [
        'Nomor Pembayaran',
        'Tanggal',
        'Pelanggan',
        'Metode',
        'Akun tujuan',
        'Jumlah',
        'Status',
        'Nomor Nota',
    ]

    const rows = filteredPayments.value.map(payment => [
        payment.code,
        payment.date,
        payment.customer,
        payment.method,
        payment.account,
        payment.amount,
        payment.status,
        payment.note,
    ])

    const csv = [headers, ...rows]
        .map(row =>
            row.map(value =>
                `"${String(value).replaceAll('"', '""')}"`
            ).join(';')
        )
        .join('\n')

    const blob = new Blob(['\uFEFF' + csv], {
        type: 'text/csv;charset=utf-8;',
    })

    const url = URL.createObjectURL(blob)
    const link = document.createElement('a')

    link.href = url
    link.download = 'riwayat-pembayaran.csv'
    link.click()

    URL.revokeObjectURL(url)
}

const exportPdf = () => {
    window.print()
}
</script>

<template>
    <div class="riwayat-page space-y-6">

        <!-- TOMBOL EXPORT -->
        <div class="flex flex-wrap justify-end gap-3 print:hidden">
            <button
                @click="exportPdf"
                class="flex items-center gap-2 rounded-xl border border-slate-200 bg-white px-5 py-3 text-sm font-semibold text-slate-700 transition hover:bg-emerald-50 hover:text-emerald-700"
            >
                <FileText class="h-5 w-5" />
                Cetak PDF
            </button>

            <button
                @click="exportExcel"
                class="flex items-center gap-2 rounded-xl bg-emerald-800 px-5 py-3 text-sm font-semibold text-white shadow-sm transition hover:bg-emerald-900"
            >
                <Download class="h-5 w-5" />
                Download Excel
            </button>
        </div>

        <!-- RINGKASAN -->
        <section class="grid grid-cols-1 gap-3 sm:grid-cols-3">

            <div class="rounded-2xl border border-[#e8eee8] bg-white p-5 shadow-sm">
                <p class="text-sm text-slate-500">
                    Total uang masuk
                </p>

                <p class="mt-2 text-xl font-bold text-[#293c32]">
                    {{ formatRupiah(totalAmount) }}
                </p>

                <p class="mt-1 text-sm text-slate-400">
                    Dari pembayaran sah
                </p>
            </div>

            <div class="rounded-2xl border border-[#e8eee8] bg-white p-5 shadow-sm">
                <p class="text-sm text-slate-500">
                    Total pembayaran
                </p>

                <p class="mt-2 text-xl font-bold text-emerald-700">
                    {{ payments.length }}
                </p>

                <p class="mt-1 text-sm text-slate-400">
                    Pembayaran berhasil
                </p>
            </div>

            <div class="rounded-2xl border border-[#e8eee8] bg-white p-5 shadow-sm">
                <p class="text-sm text-slate-500">Total uang masuk per akun</p>
                <div class="mt-3 space-y-2">
                    <div
                        v-for="account in cashAccounts"
                        :key="account.code"
                        class="flex justify-between gap-3 text-sm"
                    >
                        <span class="text-slate-500">{{ account.label }}</span>
                        <span class="font-semibold text-slate-700">{{ formatRupiah(account.balance) }}</span>
                    </div>
                </div>
            </div>
        </section>

        <!-- INFORMASI -->
        <p class="flex items-start gap-2 text-sm leading-relaxed text-slate-500">
            <Info class="mt-0.5 h-5 w-5 shrink-0 text-emerald-700" />
            <span>
                Riwayat ini menampilkan pembayaran yang masuk dari transaksi kasir.
                Klik nomor pembayaran untuk melihat detailnya.
            </span>
        </p>

        <!-- TABEL PEMBAYARAN -->
        <section class="overflow-hidden rounded-2xl border border-[#e8eee8] bg-white p-5 shadow-sm">

            <!-- HEADER -->
            <div class="mb-5 flex flex-wrap items-center justify-between gap-3">
                <div>
                    <h2 class="text-lg font-bold text-[#293c32]">
                        Riwayat Pembayaran
                    </h2>

                    <p class="mt-1 text-sm text-slate-500">
                        Daftar seluruh pembayaran yang telah dilakukan.
                    </p>
                </div>

                <span class="rounded-full bg-[#edf4ec] px-3 py-1.5 text-sm font-semibold text-emerald-800">
                    {{ filteredPayments.length }} pembayaran
                </span>
            </div>

            <!-- SEARCH -->
            <div class="mb-5 flex items-center gap-3 rounded-xl border border-slate-200 px-4 py-3 sm:max-w-md">
                <Search class="h-5 w-5 shrink-0 text-slate-400" />

                <input
                    v-model="search"
                    @input="currentPage = 1"
                    type="text"
                    placeholder="Cari nomor pembayaran, nota, atau pelanggan..."
                    class="w-full border-0 bg-transparent text-base outline-none placeholder:text-slate-400 focus:ring-0"
                />
            </div>

            <!-- FILTER -->
            <div class="mb-5 flex flex-wrap items-center gap-2">
                <button
                    v-for="filter in filters"
                    :key="filter.name"
                    @click="changeFilter(filter.name)"
                    :class="[
                        'rounded-full border px-4 py-2 text-sm font-medium transition',
                        activeFilter === filter.name
                            ? 'border-emerald-700 bg-emerald-800 text-white'
                            : 'border-slate-200 bg-white text-slate-600 hover:border-emerald-300 hover:bg-emerald-50'
                    ]"
                >
                    {{ filter.name }}

                    <span
                        class="ml-1"
                        :class="activeFilter === filter.name ? 'text-emerald-100' : 'text-slate-400'"
                    >
                        {{ filter.count }}
                    </span>
                </button>
            </div>

            <!-- DAFTAR PEMBAYARAN -->
            <div class="overflow-x-auto">
                <table class="w-full min-w-[1050px] text-left">
                    <thead>
                        <tr class="border-b border-slate-200 bg-[#f8faf8] text-sm text-slate-500">
                            <th class="w-12 px-3 py-4"></th>
                            <th class="px-4 py-4 font-semibold">Nomor Pembayaran</th>
                            <th class="px-4 py-4 font-semibold">Tanggal</th>
                            <th class="px-4 py-4 font-semibold">Pelanggan / Supplier</th>
                            <th class="px-4 py-4 font-semibold">Metode</th>
                            <th class="px-4 py-4 text-right font-semibold">Jumlah</th>
                            <th class="px-4 py-4 font-semibold">Status</th>
                            <th class="px-4 py-4 text-right font-semibold">Aksi</th>
                        </tr>
                    </thead>

                    <tbody>
                        <template
                            v-for="payment in paginatedPayments"
                            :key="payment.code"
                        >
                            <tr class="border-b border-slate-100 transition hover:bg-[#f8faf8]">

                                <!-- EXPAND -->
                                <td class="px-3 py-5">
                                    <button
                                        @click="expandedRow = expandedRow === payment.code ? null : payment.code"
                                        class="rounded-lg p-2 text-slate-500 transition hover:bg-emerald-50 hover:text-emerald-700"
                                    >
                                        <ChevronDown
                                            v-if="expandedRow === payment.code"
                                            class="h-5 w-5"
                                        />

                                        <ChevronRight
                                            v-else
                                            class="h-5 w-5"
                                        />
                                    </button>
                                </td>

                                <td class="whitespace-nowrap px-4 py-5 font-semibold text-emerald-800">
                                    {{ payment.code }}
                                </td>

                                <td class="whitespace-nowrap px-4 py-5 text-slate-600">
                                    {{ payment.date }}
                                </td>

                                <td class="px-4 py-5 text-slate-600">
                                    {{ payment.customer }}
                                </td>

                                <td class="px-4 py-5">
                                    <span class="inline-flex rounded-lg bg-slate-100 px-3 py-1.5 text-sm font-medium text-slate-600">
                                        {{ payment.method }}
                                    </span>
                                </td>

                                <td class="whitespace-nowrap px-4 py-5 text-right font-semibold text-slate-700">
                                    {{ formatRupiah(payment.amount) }}
                                </td>

                                <td class="px-4 py-5">
                                    <span
                                        :class="[
                                            'inline-flex items-center gap-2 whitespace-nowrap rounded-full px-3 py-1.5 text-sm font-medium',
                                            payment.status === 'Selesai'
                                                ? 'bg-emerald-50 text-emerald-700'
                                                : 'bg-red-50 text-red-700'
                                        ]"
                                    >
                                        <span
                                            :class="[
                                                'h-2 w-2 rounded-full',
                                                payment.status === 'Selesai' ? 'bg-emerald-500' : 'bg-red-500'
                                            ]"
                                        ></span>

                                        {{ payment.status }}
                                    </span>
                                </td>

                                <td class="px-4 py-5">
                                    <div class="flex flex-wrap justify-end gap-2">
                                        <button
                                            type="button"
                                            @click="openWhatsappDialog(payment)"
                                            class="inline-flex items-center gap-2 rounded-lg bg-green-600 px-3 py-2 text-sm font-semibold text-white transition hover:bg-green-700"
                                        >
                                            <MessageCircle class="h-4 w-4" />
                                            Kirim nota ke WhatsApp
                                        </button>
                                    </div>
                                </td>
                            </tr>

                            <!-- DETAIL PEMBAYARAN -->
                            <tr
                                v-if="expandedRow === payment.code"
                                class="border-b border-slate-100 bg-[#f8faf8]"
                            >
                                <td colspan="8" class="px-8 py-5 sm:px-14">
                                    <div class="grid gap-5 sm:grid-cols-3">

                                        <div>
                                            <p class="text-sm text-slate-400">
                                                Nomor pembayaran
                                            </p>

                                            <p class="mt-1 text-base font-semibold text-slate-700">
                                                {{ payment.code }}
                                            </p>
                                        </div>

                                        <div>
                                            <p class="text-sm text-slate-400">
                                                Nomor nota terkait
                                            </p>

                                            <p class="mt-1 text-base font-semibold text-emerald-700">
                                                {{ payment.note }}
                                            </p>
                                        </div>

                                        <div>
                                            <p class="text-sm text-slate-400">
                                                Jumlah pembayaran
                                            </p>

                                            <p class="mt-1 text-base font-semibold text-slate-700">
                                                {{ formatRupiah(payment.amount) }}
                                            </p>
                                        </div>

                                        <div>
                                            <p class="text-sm text-slate-400">
                                                Pelanggan
                                            </p>

                                            <p class="mt-1 text-base font-semibold text-slate-700">
                                                {{ payment.customer }}
                                            </p>
                                        </div>

                                        <div>
                                            <p class="text-sm text-slate-400">
                                                Metode pembayaran
                                            </p>

                                            <p class="mt-1 text-base font-semibold text-slate-700">
                                                {{ payment.method }}
                                            </p>
                                        </div>

                                        <div>
                                            <p class="text-sm text-slate-400">Akun penerima</p>
                                            <p class="mt-1 text-base font-semibold text-slate-700">
                                                {{ payment.account }}
                                            </p>
                                        </div>

                                        <div>
                                            <p class="text-sm text-slate-400">Uang diterima</p>
                                            <p class="mt-1 text-base font-semibold text-slate-700">
                                                {{ formatRupiah(payment.received) }}
                                            </p>
                                        </div>

                                        <div>
                                            <p class="text-sm text-slate-400">Kembalian</p>
                                            <p class="mt-1 text-base font-semibold text-slate-700">
                                                {{ formatRupiah(payment.change) }}
                                            </p>
                                        </div>

                                        <div>
                                            <p class="text-sm text-slate-400">
                                                Tanggal pembayaran
                                            </p>

                                            <p class="mt-1 text-base font-semibold text-slate-700">
                                                {{ payment.date }}
                                            </p>
                                        </div>
                                    </div>
                                </td>
                            </tr>
                        </template>

                        <tr v-if="paginatedPayments.length === 0">
                            <td colspan="8" class="py-14 text-center">
                                <FileText class="mx-auto mb-3 h-10 w-10 text-slate-300" />

                                <p class="text-base font-semibold text-slate-500">
                                    Riwayat pembayaran tidak ditemukan
                                </p>

                                <p class="mt-1 text-sm text-slate-400">
                                    Coba gunakan kata kunci pencarian lain.
                                </p>
                            </td>
                        </tr>
                    </tbody>
                </table>
            </div>

            <!-- PAGINATION -->
            <div class="mt-5 flex flex-wrap items-center justify-between gap-4 border-t border-slate-100 pt-5">

                <div class="flex flex-wrap items-center gap-2 text-sm text-slate-500">
                    <span>Tampilkan</span>

                    <select
                        v-model.number="perPage"
                        @change="currentPage = 1"
                        class="rounded-lg border border-slate-200 bg-white px-3 py-2 text-sm outline-none focus:border-emerald-500"
                    >
                        <option :value="10">10</option>
                        <option :value="20">20</option>
                        <option :value="50">50</option>
                    </select>

                    <span>per halaman · Menampilkan</span>

                    <span class="font-semibold text-slate-700">
                        {{ filteredPayments.length ? (currentPage - 1) * perPage + 1 : 0 }}–{{ Math.min(currentPage * perPage, filteredPayments.length) }}
                    </span>

                    <span>dari {{ filteredPayments.length }} data</span>
                </div>

                <div class="flex items-center gap-2">
                    <button
                        @click="currentPage = Math.max(1, currentPage - 1)"
                        :disabled="currentPage === 1"
                        class="rounded-lg border border-slate-200 p-2.5 text-slate-600 transition hover:bg-emerald-50 disabled:cursor-not-allowed disabled:opacity-40"
                    >
                        <ChevronLeft class="h-5 w-5" />
                    </button>

                    <span class="rounded-lg bg-emerald-800 px-4 py-2.5 text-sm font-semibold text-white">
                        {{ currentPage }}
                    </span>

                    <span class="text-sm text-slate-500">
                        dari {{ totalPages }}
                    </span>

                    <button
                        @click="currentPage = Math.min(totalPages, currentPage + 1)"
                        :disabled="currentPage === totalPages"
                        class="rounded-lg border border-slate-200 p-2.5 text-slate-600 transition hover:bg-emerald-50 disabled:cursor-not-allowed disabled:opacity-40"
                    >
                        <ChevronRight class="h-5 w-5" />
                    </button>
                </div>
            </div>
        </section>

        <div
            v-if="selectedPayment"
            class="fixed inset-0 z-50 flex items-center justify-center bg-slate-950/50 p-4"
            @click.self="closeWhatsappDialog"
        >
            <section class="w-full max-w-md rounded-2xl bg-white p-6 shadow-2xl">
                <h2 class="text-lg font-bold text-slate-800">Kirim nota ke WhatsApp</h2>
                <p class="mt-1 text-sm text-slate-500">
                    Nota {{ selectedPayment.note }} · {{ selectedPayment.customer }}
                </p>

                <label class="mt-5 block text-sm font-medium text-slate-700">
                    Nomor telepon WhatsApp
                    <input
                        v-model="whatsappPhone"
                        type="tel"
                        autocomplete="tel"
                        placeholder="08xxxxxxxxxx"
                        class="mt-1.5 w-full rounded-lg border border-slate-200 px-3 py-2.5 outline-none focus:border-emerald-500"
                    />
                </label>

                <div class="mt-5 grid grid-cols-2 gap-2">
                    <button
                        type="button"
                        @click="closeWhatsappDialog"
                        class="rounded-xl border border-slate-200 px-3 py-3 text-sm font-semibold text-slate-700 hover:bg-slate-50"
                    >
                        Tutup
                    </button>
                    <a
                        v-if="whatsappUrl"
                        :href="whatsappUrl"
                        target="_blank"
                        rel="noopener noreferrer"
                        class="flex items-center justify-center gap-2 rounded-xl bg-green-600 px-3 py-3 text-sm font-semibold text-white hover:bg-green-700"
                    >
                        <MessageCircle class="h-4 w-4" />
                        Kirim nota
                    </a>
                    <button
                        v-else
                        type="button"
                        disabled
                        class="rounded-xl bg-slate-100 px-3 py-3 text-sm font-semibold text-slate-400"
                    >
                        Kirim nota
                    </button>
                </div>
            </section>
        </div>

    </div>
</template>

<style scoped>
.riwayat-page {
    font-size: 16px;
}

.riwayat-page input,
.riwayat-page select,
.riwayat-page button {
    font-family: inherit;
}

@media print {
    .riwayat-page {
        font-size: 12px;
    }

    .riwayat-page button,
    .riwayat-page input,
    .riwayat-page select {
        display: none;
    }

    .riwayat-page section {
        box-shadow: none;
    }
}
</style>
