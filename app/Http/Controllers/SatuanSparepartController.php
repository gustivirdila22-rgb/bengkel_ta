<?php

namespace App\Http\Controllers;

use App\Models\SatuanSparepart;
use Illuminate\Http\Request;
use Illuminate\Validation\Rule;
use Inertia\Inertia;

class SatuanSparepartController extends Controller
{
    /**
     * Menampilkan halaman Master Satuan Sparepart.
     */
    public function index()
    {
        $satuan = SatuanSparepart::withCount('spareparts')
            ->orderBy('nama')
            ->get()
            ->map(function ($item) {
                return [
                    'id' => $item->id,
                    'kode' => $item->kode,
                    'nama' => $item->nama,
                    'jumlah' => $item->spareparts_count,
                    'aktif' => $item->aktif,
                ];
            });

        return Inertia::render('SatuanSparepart', [
            'satuan' => $satuan,
        ]);
    }

    /**
     * Menambahkan satuan baru.
     */
    public function store(Request $request)
    {
        $validated = $request->validate([
            'kode' => [
                'required',
                'string',
                'max:50',
                'unique:satuan_spareparts,kode',
            ],
            'nama' => [
                'required',
                'string',
                'max:100',
            ],
        ], [
            'kode.required' => 'Kode satuan wajib diisi.',
            'kode.unique' => 'Kode satuan sudah digunakan.',
            'nama.required' => 'Nama satuan wajib diisi.',
        ]);

        SatuanSparepart::create([
            'kode' => strtoupper($validated['kode']),
            'nama' => strtolower($validated['nama']),
            'aktif' => true,
        ]);

        return redirect()->route('satuan-sparepart.index')
            ->with('success', 'Satuan sparepart berhasil ditambahkan.');
    }

    /**
     * Mengubah satuan.
     */
    public function update(Request $request, SatuanSparepart $satuanSparepart)
    {
        $validated = $request->validate([
            'kode' => [
                'required',
                'string',
                'max:50',
                Rule::unique('satuan_spareparts', 'kode')
                    ->ignore($satuanSparepart->id),
            ],
            'nama' => [
                'required',
                'string',
                'max:100',
            ],
        ], [
            'kode.required' => 'Kode satuan wajib diisi.',
            'kode.unique' => 'Kode satuan sudah digunakan.',
            'nama.required' => 'Nama satuan wajib diisi.',
        ]);

        $satuanSparepart->update([
            'kode' => strtoupper($validated['kode']),
            'nama' => strtolower($validated['nama']),
        ]);

        return redirect()->route('satuan-sparepart.index')
            ->with('success', 'Satuan sparepart berhasil diperbarui.');
    }

    /**
     * Mengaktifkan atau menonaktifkan satuan.
     */
    public function toggleStatus(SatuanSparepart $satuanSparepart)
    {
        $satuanSparepart->update([
            'aktif' => !$satuanSparepart->aktif,
        ]);

        return redirect()->route('satuan-sparepart.index')
            ->with('success', 'Status satuan berhasil diperbarui.');
    }

    /**
     * Menghapus satuan.
     */
    public function destroy(SatuanSparepart $satuanSparepart)
    {
        if ($satuanSparepart->spareparts()->exists()) {
            return redirect()->route('satuan-sparepart.index')
                ->with('error', 'Satuan tidak dapat dihapus karena masih digunakan sparepart.');
        }

        $satuanSparepart->delete();

        return redirect()->route('satuan-sparepart.index')
            ->with('success', 'Satuan sparepart berhasil dihapus.');
    }
}
