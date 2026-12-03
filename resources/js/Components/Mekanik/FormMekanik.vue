
<script setup>
import { reactive, computed } from 'vue'

const props = defineProps({
    mekanik: {
        type: Object,
        default: null
    },

    mode: {
        type: String,
        default: 'tambah'
    },

    processing: {
        type: Boolean,
        default: false
    },

    errors: {
        type: Object,
        default: () => ({})
    }
})

const emit = defineEmits(['kembali', 'simpan'])

const isEdit = computed(() => props.mode === 'edit')

// ========================================
// DATA FORM
// ========================================

const form = reactive({
    nama: props.mekanik?.nama ?? '',
    jabatan: props.mekanik?.jabatan ?? 'Mekanik',
    telepon: props.mekanik?.telepon ?? '',
    cabang: props.mekanik?.cabang ?? 'Pusat',
    shift: props.mekanik?.shift ?? '',
    tanggal_masuk: props.mekanik?.tanggal_masuk?.slice(0, 10) ?? '',
    alamat: props.mekanik?.alamat ?? '',
    catatan: props.mekanik?.catatan ?? '',
    nomor_ktp: props.mekanik?.nomor_ktp ?? '',
    gaji_pokok: Number(props.mekanik?.gaji_pokok ?? 0),
    bank: props.mekanik?.bank ?? '',
    nomor_rekening: props.mekanik?.nomor_rekening ?? '',
    atas_nama: props.mekanik?.atas_nama ?? '',
    kontak_darurat: props.mekanik?.kontak_darurat ?? '',
    hp_darurat: props.mekanik?.hp_darurat ?? '',
    aktif: props.mekanik?.aktif ?? true
})

const localErrors = reactive({})

// ========================================
// CLASS INPUT
// ========================================

const inputClass = (field) => [
    'w-full rounded-lg border bg-white px-3 py-2.5 text-sm outline-none transition',
    props.errors[field] || localErrors[field]
        ? 'border-red-400 focus:border-red-500 focus:ring-1 focus:ring-red-500'
        : 'border-slate-200 focus:border-[#009966] focus:ring-1 focus:ring-[#009966]'
]

// ========================================
// SIMPAN DATA
// ========================================

const simpanData = () => {
    if (props.processing) return

    localErrors.nama = ''

    if (!form.nama.trim()) {
        localErrors.nama = 'Nama karyawan wajib diisi.'
        return
    }

    emit('simpan', {
        ...form,
        nama: form.nama.trim()
    })
}
</script>

<template>
    <div class="space-y-5 text-slate-700">

        <!-- Kembali -->
        <button
            @click="emit('kembali')"
            type="button"
            :disabled="processing"
            class="flex items-center gap-2 text-sm font-medium text-[#009966] transition hover:text-[#00875B] disabled:opacity-50"
        >
            <svg
                class="h-4 w-4"
                fill="none"
                viewBox="0 0 24 24"
                stroke="currentColor"
                stroke-width="1.8"
            >
                <path
                    stroke-linecap="round"
                    stroke-linejoin="round"
                    d="m12 19-7-7 7-7M5 12h14"
                />
            </svg>

            Kembali ke Mekanik
        </button>

        <!-- Judul Form -->
        <div>
            <h2 class="text-lg font-semibold text-slate-800">
                {{ isEdit ? 'Ubah Mekanik' : 'Tambah Mekanik' }}
            </h2>

            <p class="mt-1 text-sm text-slate-500">
                {{
                    isEdit
                        ? 'Perbarui informasi dan data karyawan.'
                        : 'Lengkapi informasi karyawan bengkel.'
                }}
            </p>
        </div>

        <form
            @submit.prevent="simpanData"
            class="space-y-5"
        >

            <fieldset
                :disabled="processing"
                class="space-y-5 disabled:opacity-80"
            >

                <!-- Data Utama -->
                <div class="rounded-2xl border border-slate-200 bg-white p-5 shadow-sm">

                    <div class="grid grid-cols-1 gap-x-5 gap-y-4 md:grid-cols-2">

                        <!-- Kode Karyawan (Mode Edit) -->
                        <div
                            v-if="isEdit"
                            class="md:col-span-2"
                        >
                            <label class="mb-1.5 block text-xs font-medium">
                                Kode karyawan
                            </label>

                            <input
                                :value="mekanik?.kode"
                                type="text"
                                readonly
                                class="w-full cursor-not-allowed rounded-lg border border-slate-200 bg-slate-50 px-3 py-2.5 text-sm text-slate-500 outline-none"
                            />

                            <p class="mt-1 text-[11px] text-slate-400">
                                Kode karyawan dibuat secara otomatis.
                            </p>
                        </div>

                        <!-- Nama Karyawan -->
                        <div class="md:col-span-2">
                            <label class="mb-1.5 block text-xs font-medium">
                                Nama karyawan
                                <span class="text-red-500">*</span>
                            </label>

                            <input
                                v-model="form.nama"
                                @input="localErrors.nama = ''"
                                type="text"
                                placeholder="Contoh: Budi Santoso"
                                maxlength="255"
                                :class="inputClass('nama')"
                            />

                            <p
                                v-if="errors.nama || localErrors.nama"
                                class="mt-1 text-xs text-red-500"
                            >
                                {{ localErrors.nama || errors.nama }}
                            </p>
                        </div>

                        <!-- Jabatan -->
                        <div>
                            <label class="mb-1.5 block text-xs font-medium">
                                Jabatan
                            </label>

                            <select
                                v-model="form.jabatan"
                                :class="inputClass('jabatan')"
                            >
                                <option>Mekanik</option>
                                <option>Admin</option>
                                <option>Kasir</option>
                                <option>Service Advisor</option>
                                <option>Lainnya</option>
                            </select>

                            <p
                                v-if="errors.jabatan"
                                class="mt-1 text-xs text-red-500"
                            >
                                {{ errors.jabatan }}
                            </p>
                        </div>

                        <!-- Nomor HP -->
                        <div>
                            <label class="mb-1.5 block text-xs font-medium">
                                Nomor HP
                            </label>

                            <input
                                v-model="form.telepon"
                                type="tel"
                                maxlength="25"
                                placeholder="0812-3456-7890"
                                :class="inputClass('telepon')"
                            />

                            <p
                                v-if="errors.telepon"
                                class="mt-1 text-xs text-red-500"
                            >
                                {{ errors.telepon }}
                            </p>

                            <p
                                v-else
                                class="mt-1 text-[11px] text-slate-400"
                            >
                                Contoh: 0812-3456-7890 — boleh diawali 08..., 62..., atau +62...
                            </p>
                        </div>

                        <!-- Shift -->
                        <div>
                            <label class="mb-1.5 block text-xs font-medium">
                                Shift
                            </label>

                            <select
                                v-model="form.shift"
                                :class="inputClass('shift')"
                            >
                                <option value="">Pilih shift</option>
                                <option>Pagi</option>
                                <option>Siang</option>
                                <option>Malam</option>
                                <option>Full Time</option>
                            </select>

                            <p
                                v-if="errors.shift"
                                class="mt-1 text-xs text-red-500"
                            >
                                {{ errors.shift }}
                            </p>

                            <p
                                v-else
                                class="mt-1 text-[11px] text-slate-400"
                            >
                                Dasar jam masuk dan pulang.
                            </p>
                        </div>

                        <!-- Tanggal Masuk -->
                        <div>
                            <label class="mb-1.5 block text-xs font-medium">
                                Tanggal masuk
                            </label>

                            <input
                                v-model="form.tanggal_masuk"
                                type="date"
                                :class="inputClass('tanggal_masuk')"
                            />

                            <p
                                v-if="errors.tanggal_masuk"
                                class="mt-1 text-xs text-red-500"
                            >
                                {{ errors.tanggal_masuk }}
                            </p>
                        </div>

                        <!-- Alamat -->
                        <div>
                            <label class="mb-1.5 block text-xs font-medium">
                                Alamat
                            </label>

                            <textarea
                                v-model="form.alamat"
                                rows="2"
                                placeholder="Masukkan alamat karyawan"
                                :class="inputClass('alamat')"
                            ></textarea>

                            <p
                                v-if="errors.alamat"
                                class="mt-1 text-xs text-red-500"
                            >
                                {{ errors.alamat }}
                            </p>
                        </div>

                        <!-- Catatan -->
                        <div>
                            <label class="mb-1.5 block text-xs font-medium">
                                Catatan
                            </label>

                            <textarea
                                v-model="form.catatan"
                                rows="2"
                                placeholder="Tambahkan catatan"
                                :class="inputClass('catatan')"
                            ></textarea>

                            <p
                                v-if="errors.catatan"
                                class="mt-1 text-xs text-red-500"
                            >
                                {{ errors.catatan }}
                            </p>
                        </div>

                    </div>
                </div>

                <!-- Data Tambahan -->
                <div class="rounded-2xl border border-slate-200 bg-white p-5 shadow-sm">

                    <h3 class="mb-4 text-sm font-semibold text-slate-800">
                        Data tambahan (opsional)
                    </h3>

                    <div class="grid grid-cols-1 gap-x-5 gap-y-4 md:grid-cols-2">

                        <!-- Nomor KTP -->
                        <div>
                            <label class="mb-1.5 block text-xs font-medium">
                                Nomor KTP
                            </label>

                            <input
                                v-model="form.nomor_ktp"
                                type="text"
                                inputmode="numeric"
                                maxlength="16"
                                placeholder="Masukkan nomor KTP"
                                :class="inputClass('nomor_ktp')"
                            />

                            <p
                                v-if="errors.nomor_ktp"
                                class="mt-1 text-xs text-red-500"
                            >
                                {{ errors.nomor_ktp }}
                            </p>
                        </div>

                        <!-- Gaji Pokok -->
                        <div>
                            <label class="mb-1.5 block text-xs font-medium">
                                Gaji pokok (Rp)
                            </label>

                            <input
                                v-model.number="form.gaji_pokok"
                                type="number"
                                min="0"
                                step="0.01"
                                placeholder="0"
                                :class="inputClass('gaji_pokok')"
                            />

                            <p
                                v-if="errors.gaji_pokok"
                                class="mt-1 text-xs text-red-500"
                            >
                                {{ errors.gaji_pokok }}
                            </p>
                        </div>

                        <!-- Bank -->
                        <div>
                            <label class="mb-1.5 block text-xs font-medium">
                                Bank rekening gaji
                            </label>

                            <input
                                v-model="form.bank"
                                type="text"
                                maxlength="100"
                                placeholder="Mis. BCA"
                                :class="inputClass('bank')"
                            />

                            <p
                                v-if="errors.bank"
                                class="mt-1 text-xs text-red-500"
                            >
                                {{ errors.bank }}
                            </p>
                        </div>

                        <!-- Nomor Rekening -->
                        <div>
                            <label class="mb-1.5 block text-xs font-medium">
                                Nomor rekening
                            </label>

                            <input
                                v-model="form.nomor_rekening"
                                type="text"
                                inputmode="numeric"
                                maxlength="50"
                                placeholder="Masukkan nomor rekening"
                                :class="inputClass('nomor_rekening')"
                            />

                            <p
                                v-if="errors.nomor_rekening"
                                class="mt-1 text-xs text-red-500"
                            >
                                {{ errors.nomor_rekening }}
                            </p>
                        </div>

                        <!-- Atas Nama -->
                        <div>
                            <label class="mb-1.5 block text-xs font-medium">
                                Atas nama rekening
                            </label>

                            <input
                                v-model="form.atas_nama"
                                type="text"
                                maxlength="255"
                                placeholder="Nama pemilik rekening"
                                :class="inputClass('atas_nama')"
                            />

                            <p
                                v-if="errors.atas_nama"
                                class="mt-1 text-xs text-red-500"
                            >
                                {{ errors.atas_nama }}
                            </p>
                        </div>

                        <!-- Kontak Darurat -->
                        <div>
                            <label class="mb-1.5 block text-xs font-medium">
                                Kontak darurat
                            </label>

                            <input
                                v-model="form.kontak_darurat"
                                type="text"
                                maxlength="255"
                                placeholder="Nama keluarga"
                                :class="inputClass('kontak_darurat')"
                            />

                            <p
                                v-if="errors.kontak_darurat"
                                class="mt-1 text-xs text-red-500"
                            >
                                {{ errors.kontak_darurat }}
                            </p>
                        </div>

                        <!-- HP Darurat -->
                        <div>
                            <label class="mb-1.5 block text-xs font-medium">
                                HP kontak darurat
                            </label>

                            <input
                                v-model="form.hp_darurat"
                                type="tel"
                                maxlength="25"
                                placeholder="Nomor HP kontak darurat"
                                :class="inputClass('hp_darurat')"
                            />

                            <p
                                v-if="errors.hp_darurat"
                                class="mt-1 text-xs text-red-500"
                            >
                                {{ errors.hp_darurat }}
                            </p>
                        </div>

                    </div>

                    <!-- Status Aktif -->
                    <div class="mt-5">

                        <label class="inline-flex cursor-pointer items-center gap-3">

                            <input
                                v-model="form.aktif"
                                type="checkbox"
                                class="peer sr-only"
                            />

                            <span
                                class="relative h-5 w-9 rounded-full bg-slate-300 transition peer-checked:bg-[#009966] peer-focus-visible:ring-2 peer-focus-visible:ring-[#009966] peer-focus-visible:ring-offset-2"
                            >
                                <span
                                    class="absolute left-0.5 top-0.5 h-4 w-4 rounded-full bg-white shadow transition-transform"
                                    :class="form.aktif ? 'translate-x-4' : 'translate-x-0'"
                                ></span>
                            </span>

                            <span class="text-sm font-medium">
                                {{ form.aktif ? 'Aktif' : 'Nonaktif' }}
                            </span>

                        </label>

                        <p
                            v-if="errors.aktif"
                            class="mt-1 text-xs text-red-500"
                        >
                            {{ errors.aktif }}
                        </p>

                        <p class="mt-2 text-xs text-slate-500">
                            Karyawan yang sudah tidak bekerja dinonaktifkan,
                            bukan dihapus, supaya riwayatnya tetap utuh.
                        </p>

                    </div>

                </div>

            </fieldset>

            <!-- Tombol Aksi -->
            <div class="flex items-center justify-end gap-3 pb-3">

                <!-- Batal -->
                <button
                    @click="emit('kembali')"
                    type="button"
                    :disabled="processing"
                    class="rounded-lg border border-slate-200 bg-white px-5 py-2.5 text-sm text-slate-700 transition hover:bg-slate-50 disabled:cursor-not-allowed disabled:opacity-50"
                >
                    Batal
                </button>

                <!-- Simpan -->
                <button
                    type="submit"
                    :disabled="processing"
                    class="inline-flex items-center justify-center gap-2 rounded-lg bg-[#009966] px-5 py-2.5 text-sm font-medium text-white transition hover:bg-[#00875B] disabled:cursor-not-allowed disabled:opacity-60"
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
                            ? 'Menyimpan...'
                            : isEdit
                                ? 'Simpan Perubahan'
                                : 'Simpan'
                    }}

                </button>

            </div>

        </form>

    </div>
</template>
