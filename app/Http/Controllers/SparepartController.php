<?php

namespace App\Http\Controllers;

use App\Models\Sparepart;
use App\Models\SatuanSparepart;
use Illuminate\Http\Request;
use Illuminate\Validation\Rule;
use Inertia\Inertia;

class SparepartController extends Controller
{
    /**
     * Menampilkan halaman sparepart.
     */
    public function index()
    {
        $spareparts = Sparepart::with('satuan')
            ->orderBy('nama_sparepart')
            ->get()
            ->map(function ($item) {
                return [
                    'id' => $item->id,
                    'kode_sparepart' => $item->kode_sparepart,
                    'nama_sparepart' => $item->nama_sparepart,
                    'satuan_sparepart_id' => $item->satuan_sparepart_id,
                    'satuan' => $item->satuan?->nama,
                    'stok' => $item->stok,
                    'stok_minimum' => $item->stok_minimum,
                    'harga_beli' => $item->harga_beli,
                    'harga_jual' => $item->harga_jual,
                    'kategori' => $item->kategori,
                    'merk' => $item->merk,
                    'deskripsi' => $item->deskripsi,
                    'aktif' => $item->aktif,
                ];
            });

        $satuan = SatuanSparepart::where('aktif', true)
            ->orderBy('nama')
            ->get()
            ->map(function ($item) {
                return [
                    'id' => $item->id,
                    'kode' => $item->kode,
                    'nama' => $item->nama,
                ];
            });

        return Inertia::render('Sparepart', [
            'spareparts' => $spareparts,
            'satuan' => $satuan,
        ]);
    }

    /**
     * Menambahkan sparepart baru.
     */
    public function store(Request $request)
    {
        $validated = $request->validate([
            'kode_sparepart' => [
                'required',
                'string',
                'max:50',
                'unique:spareparts,kode_sparepart',
            ],
            'nama_sparepart' => [
                'required',
                'string',
                'max:150',
            ],
            'satuan_sparepart_id' => [
                'required',
                'exists:satuan_spareparts,id',
            ],
            'stok' => [
                'nullable',
                'integer',
                'min:0',
            ],
            'stok_minimum' => [
                'nullable',
                'integer',
                'min:0',
            ],
            'harga_beli' => [
                'nullable',
                'numeric',
                'min:0',
            ],
            'harga_jual' => [
                'nullable',
                'numeric',
                'min:0',
            ],
            'kategori' => [
                'nullable',
                'string',
                'max:100',
            ],
            'merk' => [
                'nullable',
                'string',
                'max:100',
            ],
            'deskripsi' => [
                'nullable',
                'string',
            ],
        ]);

        Sparepart::create([
            ...$validated,
            'stok' => $validated['stok'] ?? 0,
            'stok_minimum' => $validated['stok_minimum'] ?? 0,
            'harga_beli' => $validated['harga_beli'] ?? 0,
            'harga_jual' => $validated['harga_jual'] ?? 0,
            'aktif' => true,
        ]);

        return redirect()->route('sparepart.index')
            ->with('success', 'Sparepart berhasil ditambahkan.');
    }

    /**
     * Mengubah data sparepart.
     */
    public function update(Request $request, Sparepart $sparepart)
    {
        $validated = $request->validate([
            'kode_sparepart' => [
                'required',
                'string',
                'max:50',
                Rule::unique('spareparts', 'kode_sparepart')
                    ->ignore($sparepart->id),
            ],
            'nama_sparepart' => [
                'required',
                'string',
                'max:150',
            ],
            'satuan_sparepart_id' => [
                'required',
                'exists:satuan_spareparts,id',
            ],
            'stok' => [
                'nullable',
                'integer',
                'min:0',
            ],
            'stok_minimum' => [
                'nullable',
                'integer',
                'min:0',
            ],
            'harga_beli' => [
                'nullable',
                'numeric',
                'min:0',
            ],
            'harga_jual' => [
                'nullable',
                'numeric',
                'min:0',
            ],
            'kategori' => [
                'nullable',
                'string',
                'max:100',
            ],
            'merk' => [
                'nullable',
                'string',
                'max:100',
            ],
            'deskripsi' => [
                'nullable',
                'string',
            ],
        ]);

        $sparepart->update($validated);

        return redirect()->route('sparepart.index')
            ->with('success', 'Sparepart berhasil diperbarui.');
    }

    /**
     * Mengaktifkan atau menonaktifkan sparepart.
     */
    public function toggleStatus(Sparepart $sparepart)
    {
        $sparepart->update([
            'aktif' => !$sparepart->aktif,
        ]);

        return redirect()->route('sparepart.index')
            ->with('success', 'Status sparepart berhasil diperbarui.');
    }

    /**
     * Menghapus sparepart.
     */
    public function destroy(Sparepart $sparepart)
    {
        $sparepart->delete();

        return redirect()->route('sparepart.index')
            ->with('success', 'Sparepart berhasil dihapus.');
    }
}
