
<script setup>
import { Head, Link, useForm } from '@inertiajs/vue3'
import { computed } from 'vue'
import AppLayout from '@/Layouts/AppLayout.vue'
import {
    ArrowLeft,
    Package,
    Tag,
    Wallet,
    Warehouse,
    FileText,
    Save,
    Plus,
} from 'lucide-vue-next'

defineOptions({
    layout: AppLayout,
})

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

const isEditing = computed(() => Boolean(props.sparepart?.id))

const form = useForm({
    nama_sparepart: props.sparepart?.nama_sparepart ?? '',
    satuan_sparepart_id: props.sparepart?.satuan_sparepart_id ?? '',
    kategori_sparepart_id: props.sparepart?.kategori_sparepart_id ?? '',
    merek_sparepart_id: props.sparepart?.merek_sparepart_id ?? '',
    nomor_part: props.sparepart?.nomor_part ?? '',
    barcode: props.sparepart?.barcode ?? '',
    cocok_untuk: props.sparepart?.cocok_untuk ?? '',
    harga_jual: Number(props.sparepart?.harga_jual ?? 0),
    lokasi_stok_id: props.sparepart?.lokasi_stok_id ?? '',
    stok_minimum: Number(props.sparepart?.stok_minimum ?? 0),
    stok: Number(props.sparepart?.stok ?? 0),
    kelola_stok: props.sparepart?.kelola_stok ?? true,
    boleh_pecahan: props.sparepart?.boleh_pecahan ?? false,
    deskripsi: props.sparepart?.deskripsi ?? '',
    catatan: props.sparepart?.catatan ?? '',
})

const formatRupiah = (value) => new Intl.NumberFormat('id-ID').format(
    Number(value) || 0
)

const simpan = (lanjut = false) => {
    const options = {
        preserveScroll: true,
        onSuccess: () => {
            if (!isEditing.value && lanjut) {
                form.reset()
                form.kelola_stok = true
                form.boleh_pecahan = false
            }
        },
    }

    if (isEditing.value) {
        form.put(`/sparepart/${props.sparepart.id}`, options)
        return
    }

    form.post(lanjut ? '/sparepart?lanjut=1' : '/sparepart', options)
}

const inputClass = 'mt-1.5 h-11 w-full rounded-xl border border-slate-200 bg-white px-3 text-sm text-slate-700 outline-none transition placeholder:text-slate-400 focus:border-emerald-500 focus:ring-2 focus:ring-emerald-100'

const labelClass = 'text-sm font-medium text-slate-700'

const errorClass = 'mt-1 text-xs text-red-500'
</script>

<template>
    <Head :title="isEditing ? 'Ubah Sparepart' : 'Tambah Sparepart'" />

    <div class="mx-auto max-w-5xl space-y-6 pb-10">

        <!-- HEADER -->
        <div class="flex flex-wrap items-center justify-between gap-4">
            <div class="flex items-center gap-3">
                <Link
                    href="/sparepart"
                    class="flex h-10 w-10 items-center justify-center rounded-xl border border-slate-200 bg-white text-slate-600 transition hover:bg-slate-50"
                >
                    <ArrowLeft class="h-5 w-5" />
                </Link>

                <div>
                    <h1 class="text-xl font-bold text-slate-800">
                        {{ isEditing ? 'Ubah Sparepart' : 'Tambah Sparepart' }}
                    </h1>
                    <p class="mt-1 text-sm text-slate-500">
                        {{ isEditing
                            ? 'Perbarui data barang dan pengaturan stok bengkel.'
                            : 'Tambahkan data barang dan pengaturan stok bengkel.' }}
                    </p>
                </div>
            </div>

            <div class="rounded-full bg-emerald-50 px-3 py-1.5 text-xs font-medium text-emerald-700">
                {{ isEditing ? `Kode ${props.sparepart.kode_sparepart}` : 'Data Sparepart Baru' }}
            </div>
        </div>

        <!-- IDENTITAS -->
        <section class="rounded-2xl border border-slate-200 bg-white shadow-sm">
            <div class="flex items-center gap-3 border-b border-slate-100 px-6 py-5">
                <div class="flex h-10 w-10 items-center justify-center rounded-xl bg-emerald-50 text-emerald-600">
                    <Package class="h-5 w-5" />
                </div>
                <div>
                    <h2 class="font-semibold text-slate-800">
                        Identitas Sparepart
                    </h2>
                    <p class="text-xs text-slate-500">
                        Informasi dasar barang yang akan didaftarkan.
                    </p>
                </div>
            </div>

            <div class="grid gap-5 p-6 md:grid-cols-2">

                <div class="md:col-span-2">
                    <label :class="labelClass">
                        Nama Sparepart <span class="text-red-500">*</span>
                    </label>
                    <input
                        v-model="form.nama_sparepart"
                        type="text"
                        :class="inputClass"
                        placeholder="Contoh: Aki Mobil GS Astra"
                    />
                    <p v-if="form.errors.nama_sparepart" :class="errorClass">
                        {{ form.errors.nama_sparepart }}
                    </p>
                </div>

                <div>
                    <label :class="labelClass">
                        Satuan <span class="text-red-500">*</span>
                    </label>
                    <select v-model="form.satuan_sparepart_id" :class="inputClass">
                        <option value="">Pilih satuan</option>
                        <option
                            v-for="item in satuanSparepart"
                            :key="item.id"
                            :value="item.id"
                        >
                            {{ item.nama }}
                        </option>
                    </select>
                    <p v-if="form.errors.satuan_sparepart_id" :class="errorClass">
                        {{ form.errors.satuan_sparepart_id }}
                    </p>
                </div>

                <div>
                    <label :class="labelClass">Kategori</label>
                    <select v-model="form.kategori_sparepart_id" :class="inputClass">
                        <option value="">Pilih kategori</option>
                        <option
                            v-for="item in kategoriSparepart"
                            :key="item.id"
                            :value="item.id"
                        >
                            {{ item.nama_kategori }}
                        </option>
                    </select>
                    <p v-if="form.errors.kategori_sparepart_id" :class="errorClass">
                        {{ form.errors.kategori_sparepart_id }}
                    </p>
                </div>

                <div>
                    <label :class="labelClass">Merek</label>
                    <select v-model="form.merek_sparepart_id" :class="inputClass">
                        <option value="">Pilih merek</option>
                        <option
                            v-for="item in merekSparepart"
                            :key="item.id"
                            :value="item.id"
                        >
                            {{ item.nama_merek }}
                        </option>
                    </select>
                    <p v-if="form.errors.merek_sparepart_id" :class="errorClass">
                        {{ form.errors.merek_sparepart_id }}
                    </p>
                </div>

                <div>
                    <label :class="labelClass">Nomor Part / OEM</label>
                    <input
                        v-model="form.nomor_part"
                        type="text"
                        :class="inputClass"
                        placeholder="Contoh: 16410-0C140"
                    />
                    <p v-if="form.errors.nomor_part" :class="errorClass">
                        {{ form.errors.nomor_part }}
                    </p>
                </div>

                <div>
                    <label :class="labelClass">Barcode</label>
                    <input
                        v-model="form.barcode"
                        type="text"
                        :class="inputClass"
                        placeholder="Masukkan nomor barcode"
                    />
                    <p v-if="form.errors.barcode" :class="errorClass">
                        {{ form.errors.barcode }}
                    </p>
                </div>

                <div>
                    <label :class="labelClass">Cocok Untuk</label>
                    <input
                        v-model="form.cocok_untuk"
                        type="text"
                        :class="inputClass"
                        placeholder="Contoh: Toyota Avanza, Daihatsu Xenia"
                    />
                    <p v-if="form.errors.cocok_untuk" :class="errorClass">
                        {{ form.errors.cocok_untuk }}
                    </p>
                </div>
            </div>
        </section>

        <!-- HARGA -->
        <section class="rounded-2xl border border-slate-200 bg-white shadow-sm">
            <div class="flex items-center gap-3 border-b border-slate-100 px-6 py-5">
                <div class="flex h-10 w-10 items-center justify-center rounded-xl bg-emerald-50 text-emerald-600">
                    <Wallet class="h-5 w-5" />
                </div>
                <div>
                    <h2 class="font-semibold text-slate-800">
                        Harga Sparepart
                    </h2>
                    <p class="text-xs text-slate-500">
                        Atur harga jual barang.
                    </p>
                </div>
            </div>

            <div class="grid gap-5 p-6 md:grid-cols-2">
                <div>
                    <label :class="labelClass">
                        Harga Jual (Rp) <span class="text-red-500">*</span>
                    </label>
                    <input
                        v-model.number="form.harga_jual"
                        type="number"
                        min="0"
                        :class="inputClass"
                        placeholder="0"
                    />
                    <p v-if="form.errors.harga_jual" :class="errorClass">
                        {{ form.errors.harga_jual }}
                    </p>
                </div>

                <div class="flex flex-col justify-center rounded-xl border border-slate-200 bg-slate-50 p-4">
                    <p class="text-xs font-medium text-slate-500">
                        Harga modal saat ini
                    </p>
                    <p class="mt-1 text-lg font-bold text-slate-800">
                        Rp {{ formatRupiah(props.sparepart?.harga_beli ?? 0) }}
                    </p>
                    <p class="mt-1 text-xs text-slate-500">
                        {{ Number(props.sparepart?.harga_beli ?? 0) === 0
                            ? 'Masih nol karena barang ini belum pernah dibeli.'
                            : 'Harga modal tersimpan saat ini.' }}
                    </p>
                </div>
            </div>
        </section>

        <!-- STOK -->
        <section class="rounded-2xl border border-slate-200 bg-white shadow-sm">
            <div class="flex items-center gap-3 border-b border-slate-100 px-6 py-5">
                <div class="flex h-10 w-10 items-center justify-center rounded-xl bg-emerald-50 text-emerald-600">
                    <Warehouse class="h-5 w-5" />
                </div>
                <div>
                    <h2 class="font-semibold text-slate-800">
                        Pengaturan Stok
                    </h2>
                    <p class="text-xs text-slate-500">
                        Tentukan lokasi penyimpanan dan jumlah stok.
                    </p>
                </div>
            </div>

            <div class="space-y-5 p-6">

                <div>
                    <label :class="labelClass">
                        Lokasi Rak
                    </label>
                    <select v-model="form.lokasi_stok_id" :class="inputClass">
                        <option value="">Pilih lokasi penyimpanan</option>
                        <option
                            v-for="item in lokasiStok"
                            :key="item.id"
                            :value="item.id"
                        >
                            {{ item.nama_lokasi }}
                        </option>
                    </select>
                    <p v-if="form.errors.lokasi_stok_id" :class="errorClass">
                        {{ form.errors.lokasi_stok_id }}
                    </p>
                    <p v-if="lokasiStok.length === 0" class="mt-1 text-xs text-amber-600">
                        Belum ada lokasi stok aktif. Tambahkan melalui Data Referensi → Lokasi Stok.
                    </p>
                </div>

                <div class="grid gap-5 md:grid-cols-2">
                    <div>
                        <label :class="labelClass">
                            {{ isEditing ? 'Stok Saat Ini' : 'Stok Awal' }}
                        </label>
                        <input
                            v-model.number="form.stok"
                            type="number"
                            min="0"
                            :step="form.boleh_pecahan ? '0.001' : '1'"
                            :disabled="!form.kelola_stok"
                            :class="inputClass"
                            placeholder="0"
                        />
                        <p v-if="form.errors.stok" :class="errorClass">
                            {{ form.errors.stok }}
                        </p>
                    </div>

                    <div>
                        <label :class="labelClass">Stok Minimum</label>
                        <input
                            v-model.number="form.stok_minimum"
                            type="number"
                            min="0"
                            :step="form.boleh_pecahan ? '0.001' : '1'"
                            :disabled="!form.kelola_stok"
                            :class="inputClass"
                            placeholder="0"
                        />
                        <p v-if="form.errors.stok_minimum" :class="errorClass">
                            {{ form.errors.stok_minimum }}
                        </p>
                    </div>
                </div>

                <div class="space-y-4 rounded-xl border border-slate-200 p-4">
                    <label class="flex cursor-pointer items-start gap-3">
                        <input
                            v-model="form.kelola_stok"
                            type="checkbox"
                            class="mt-1 h-4 w-4 rounded border-slate-300 text-emerald-600 focus:ring-emerald-500"
                        />
                        <span>
                            <span class="block text-sm font-medium text-slate-700">
                                Kelola stok barang
                            </span>
                            <span class="mt-1 block text-xs text-slate-500">
                                Sistem akan mencatat jumlah stok dan perubahannya.
                            </span>
                        </span>
                    </label>

                    <div class="border-t border-slate-100"></div>

                    <label class="flex cursor-pointer items-start gap-3">
                        <input
                            v-model="form.boleh_pecahan"
                            type="checkbox"
                            class="mt-1 h-4 w-4 rounded border-slate-300 text-emerald-600 focus:ring-emerald-500"
                        />
                        <span>
                            <span class="block text-sm font-medium text-slate-700">
                                Izinkan stok pecahan
                            </span>
                            <span class="mt-1 block text-xs text-slate-500">
                                Aktifkan jika barang dapat dihitung dalam satuan desimal.
                            </span>
                        </span>
                    </label>
                </div>
            </div>
        </section>

        <!-- CATATAN -->
        <section class="rounded-2xl border border-slate-200 bg-white shadow-sm">
            <div class="flex items-center gap-3 border-b border-slate-100 px-6 py-5">
                <div class="flex h-10 w-10 items-center justify-center rounded-xl bg-emerald-50 text-emerald-600">
                    <FileText class="h-5 w-5" />
                </div>
                <div>
                    <h2 class="font-semibold text-slate-800">
                        Catatan
                    </h2>
                    <p class="text-xs text-slate-500">
                        Informasi tambahan mengenai sparepart.
                    </p>
                </div>
            </div>

            <div class="p-6">
                <textarea
                    v-model="form.catatan"
                    rows="4"
                    class="w-full rounded-xl border border-slate-200 px-3 py-3 text-sm text-slate-700 outline-none transition placeholder:text-slate-400 focus:border-emerald-500 focus:ring-2 focus:ring-emerald-100"
                    placeholder="Tambahkan catatan jika diperlukan..."
                ></textarea>
                <p v-if="form.errors.catatan" :class="errorClass">
                    {{ form.errors.catatan }}
                </p>
            </div>
        </section>

        <!-- ACTION -->
        <div class="flex flex-wrap items-center justify-between gap-3">
            <Link
                href="/sparepart"
                class="flex h-11 items-center rounded-xl border border-slate-200 bg-white px-5 text-sm font-medium text-slate-600 transition hover:bg-slate-50"
            >
                Batal
            </Link>

            <div class="flex flex-wrap gap-2">
                <button
                    v-if="!isEditing"
                    type="button"
                    @click="simpan(true)"
                    :disabled="form.processing"
                    class="flex h-11 items-center gap-2 rounded-xl border border-emerald-600 bg-white px-5 text-sm font-semibold text-emerald-700 transition hover:bg-emerald-50 disabled:opacity-50"
                >
                    <Plus class="h-4 w-4" />
                    Simpan & Tambah Lagi
                </button>

                <button
                    type="button"
                    @click="simpan(false)"
                    :disabled="form.processing"
                    class="flex h-11 items-center gap-2 rounded-xl bg-emerald-600 px-6 text-sm font-semibold text-white shadow-sm transition hover:bg-emerald-700 disabled:opacity-50"
                >
                    <Save class="h-4 w-4" />
                    {{ form.processing
                        ? 'Menyimpan...'
                        : (isEditing ? 'Simpan Perubahan' : 'Simpan Sparepart') }}
                </button>
            </div>
        </div>

    </div>
</template>
