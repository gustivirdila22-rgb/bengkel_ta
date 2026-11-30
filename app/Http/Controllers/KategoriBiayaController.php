<?php

namespace App\Http\Controllers;


use App\Models\KategoriBiaya;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Inertia\Inertia;

class KategoriBiayaController extends Controller
{
    /**
     * Halaman daftar kategori biaya.
     */
    public function index()
    {
        $userId = auth()->id();

        $kategoriBiaya = KategoriBiaya::where('user_id', $userId)
            ->orderBy('id', 'desc')
            ->get();

        $ringkasan = [
            'total' => $kategoriBiaya->count(),
            'aktif' => $kategoriBiaya->where('aktif', true)->count(),
            'nonaktif' => $kategoriBiaya->where('aktif', false)->count(),
            'uangKeluar' => $kategoriBiaya->where('arah_transaksi', 'keluar')->count(),
            'uangMasuk' => $kategoriBiaya->where('arah_transaksi', 'masuk')->count(),
        ];

        return Inertia::render('KategoriBiaya', [
            'kategoriBiaya' => $kategoriBiaya,
            'ringkasan' => $ringkasan,
        ]);
    }

    /**
     * Menambahkan kategori biaya.
     */
    public function store(Request $request)
    {
        $validated = $request->validate([
            'nama_kategori' => [
                'required',
                'string',
                'max:100',
            ],
            'arah_transaksi' => [
                'required',
                'in:keluar,masuk',
            ],
            'aktif' => [
                'required',
                'boolean',
            ],
        ], [
            'nama_kategori.required' => 'Nama kategori wajib diisi.',
            'nama_kategori.max' => 'Nama kategori maksimal 100 karakter.',
            'arah_transaksi.required' => 'Arah transaksi wajib dipilih.',
            'arah_transaksi.in' => 'Arah transaksi tidak valid.',
        ]);

        $userId = auth()->id();

        DB::transaction(function () use ($validated, $userId) {
            $kategori = KategoriBiaya::where('user_id', $userId)
                ->lockForUpdate()
                ->get();

            $nomorTerakhir = 0;

            foreach ($kategori as $item) {
                if (preg_match('/KB-(\d+)/', $item->kode_kategori, $matches)) {
                    $nomorTerakhir = max(
                        $nomorTerakhir,
                        (int) $matches[1]
                    );
                }
            }

            $kode = 'KB-' . str_pad(
                $nomorTerakhir + 1,
                4,
                '0',
                STR_PAD_LEFT
            );

            KategoriBiaya::create([
                'user_id' => $userId,
                'kode_kategori' => $kode,
                'nama_kategori' => trim($validated['nama_kategori']),
                'arah_transaksi' => $validated['arah_transaksi'],
                'aktif' => $validated['aktif'],
            ]);
        });

        return redirect()->route('kategori-biaya.index')
            ->with('success', 'Kategori biaya berhasil ditambahkan.');
    }

    /**
     * Mengubah kategori biaya.
     */
    public function update(Request $request, KategoriBiaya $kategoriBiaya)
    {
        abort_unless(
            $kategoriBiaya->user_id === auth()->id(),
            404
        );

        $validated = $request->validate([
            'nama_kategori' => [
                'required',
                'string',
                'max:100',
            ],
            'arah_transaksi' => [
                'required',
                'in:keluar,masuk',
            ],
            'aktif' => [
                'required',
                'boolean',
            ],
        ], [
            'nama_kategori.required' => 'Nama kategori wajib diisi.',
            'arah_transaksi.required' => 'Arah transaksi wajib dipilih.',
        ]);

        $kategoriBiaya->update([
            'nama_kategori' => trim($validated['nama_kategori']),
            'arah_transaksi' => $validated['arah_transaksi'],
            'aktif' => $validated['aktif'],
        ]);

        return redirect()->route('kategori-biaya.index')
            ->with('success', 'Kategori biaya berhasil diperbarui.');
    }

    /**
     * Mengaktifkan atau menonaktifkan kategori.
     */
    public function toggleStatus(KategoriBiaya $kategoriBiaya)
    {
        abort_unless(
            $kategoriBiaya->user_id === auth()->id(),
            404
        );

        $kategoriBiaya->update([
            'aktif' => !$kategoriBiaya->aktif,
        ]);

        return redirect()->route('kategori-biaya.index')
            ->with('success', 'Status kategori berhasil diperbarui.');
    }

    /**
     * Menghapus kategori biaya.
     */
    public function destroy(KategoriBiaya $kategoriBiaya)
    {
        abort_unless(
            $kategoriBiaya->user_id === auth()->id(),
            404
        );

        $kategoriBiaya->delete();

        return redirect()->route('kategori-biaya.index')
            ->with('success', 'Kategori biaya berhasil dihapus.');
    }
}