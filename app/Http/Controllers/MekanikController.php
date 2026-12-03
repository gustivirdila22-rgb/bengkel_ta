<?php

namespace App\Http\Controllers;

use App\Models\User;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Inertia\Inertia;

class MekanikController extends Controller
{
    // ========================================
    // MENAMPILKAN DATA MEKANIK
    // ========================================

    public function index(Request $request)
    {
        $mekaniks = $request->user()
            ->mekaniks()
            ->latest()
            ->get()
            ->map(function ($mekanik) {
                return array_merge($mekanik->toArray(), [
                    'status' => $mekanik->aktif
                        ? 'Aktif'
                        : 'Nonaktif',

                    'keterangan' => $mekanik->catatan,
                ]);
            });

        return Inertia::render('Mekanik', [
            'mekaniks' => $mekaniks,
        ]);
    }


    // ========================================
    // MENAMBAHKAN MEKANIK
    // ========================================

    public function store(Request $request)
    {
        $validated = $this->validasiData($request);

        DB::transaction(function () use ($request, $validated) {

            // Mengunci akun agar kode tidak bentrok
            // ketika ada penambahan data bersamaan
            $user = User::query()
                ->whereKey($request->user()->id)
                ->lockForUpdate()
                ->firstOrFail();

            // Membuat kode karyawan otomatis
            $validated['kode'] = $this->buatKodeMekanik($user);

            // Simpan data berdasarkan akun pemilik bengkel
            $user->mekaniks()->create($validated);
        });

        return redirect()
            ->route('mekanik.index')
            ->with('success', 'Data mekanik berhasil ditambahkan.');
    }


    // ========================================
    // MENGUBAH DATA MEKANIK
    // ========================================

    public function update(Request $request, $id)
    {
        // Pastikan mekanik milik akun yang sedang login
        $mekanik = $request->user()
            ->mekaniks()
            ->findOrFail($id);

        $validated = $this->validasiData($request);

        $mekanik->update($validated);

        return redirect()
            ->route('mekanik.index')
            ->with('success', 'Data mekanik berhasil diperbarui.');
    }


    // ========================================
    // MENGUBAH STATUS MEKANIK
    // ========================================

    public function toggleStatus(Request $request, $id)
    {
        $mekanik = $request->user()
            ->mekaniks()
            ->findOrFail($id);

        $mekanik->update([
            'aktif' => !$mekanik->aktif,
        ]);

        return redirect()
            ->route('mekanik.index')
            ->with(
                'success',
                $mekanik->aktif
                    ? 'Mekanik berhasil diaktifkan.'
                    : 'Mekanik berhasil dinonaktifkan.'
            );
    }


    // ========================================
    // MENGHAPUS DATA MEKANIK (SOFT DELETE)
    // ========================================

    public function destroy(Request $request, $id)
    {
        $mekanik = $request->user()
            ->mekaniks()
            ->findOrFail($id);

        $mekanik->delete();

        return redirect()
            ->route('mekanik.index')
            ->with('success', 'Data mekanik berhasil dihapus.');
    }


    // ========================================
    // VALIDASI DATA FORM
    // ========================================

    private function validasiData(Request $request): array
    {
        $validated = $request->validate([
            'nama' => [
                'required',
                'string',
                'max:255',
            ],

            'jabatan' => [
                'required',
                'string',
                'in:Mekanik,Admin,Kasir,Service Advisor,Lainnya',
            ],

            'telepon' => [
                'nullable',
                'string',
                'max:25',
            ],

            'cabang' => [
                'nullable',
                'string',
                'max:100',
            ],

            'shift' => [
                'nullable',
                'string',
                'in:Pagi,Siang,Malam,Full Time',
            ],

            'tanggal_masuk' => [
                'nullable',
                'date_format:Y-m-d',
            ],

            'alamat' => [
                'nullable',
                'string',
            ],

            'catatan' => [
                'nullable',
                'string',
            ],

            'nomor_ktp' => [
                'nullable',
                'digits:16',
            ],

            'gaji_pokok' => [
                'nullable',
                'numeric',
                'min:0',
                'max:9999999999999.99',
            ],

            'bank' => [
                'nullable',
                'string',
                'max:100',
            ],

            'nomor_rekening' => [
                'nullable',
                'string',
                'max:50',
            ],

            'atas_nama' => [
                'nullable',
                'string',
                'max:255',
            ],

            'kontak_darurat' => [
                'nullable',
                'string',
                'max:255',
            ],

            'hp_darurat' => [
                'nullable',
                'string',
                'max:25',
            ],

            'aktif' => [
                'required',
                'boolean',
            ],

        ], [
            'nama.required' => 'Nama karyawan wajib diisi.',
            'nama.max' => 'Nama karyawan maksimal 255 karakter.',
            'jabatan.required' => 'Jabatan wajib dipilih.',
            'jabatan.in' => 'Jabatan tidak valid.',
            'shift.in' => 'Shift tidak valid.',
            'tanggal_masuk.date_format' => 'Format tanggal masuk tidak valid.',
            'nomor_ktp.digits' => 'Nomor KTP harus terdiri dari 16 digit.',
            'gaji_pokok.numeric' => 'Gaji pokok harus berupa angka.',
            'gaji_pokok.min' => 'Gaji pokok tidak boleh kurang dari 0.',
            'gaji_pokok.max' => 'Gaji pokok melebihi batas maksimal.',
            'aktif.required' => 'Status karyawan wajib ditentukan.',
            'aktif.boolean' => 'Status karyawan tidak valid.',
        ]);

        $validated['cabang'] = $validated['cabang'] ?? 'Pusat';
        $validated['gaji_pokok'] = $validated['gaji_pokok'] ?? 0;

        return $validated;
    }


    // ========================================
    // GENERATE KODE KARYAWAN OTOMATIS
    // ========================================

    private function buatKodeMekanik(User $user): string
    {
        // Termasuk data yang sudah di-soft delete
        // agar kode lama tidak digunakan kembali
        $nomorTerakhir = $user->mekaniks()
            ->withTrashed()
            ->pluck('kode')
            ->map(function ($kode) {
                return (int) substr($kode, 4);
            })
            ->max() ?? 0;

        $nomorBerikutnya = $nomorTerakhir + 1;

        return 'KRY-' . str_pad(
            $nomorBerikutnya,
            6,
            '0',
            STR_PAD_LEFT
        );
    }
}
