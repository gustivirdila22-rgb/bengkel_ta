<?php

namespace App\Http\Controllers;

use App\Models\MerkKendaraan;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Inertia\Inertia;

class MerkKendaraanController extends Controller
{
    // MENAMPILKAN DATA MEREK
    public function index()
{
    $merek = MerkKendaraan::query()
        ->orderBy('id', 'asc')
        ->get()
        ->map(function ($item) {
            return [
                'id' => $item->id,
                'kode' => $item->kode,
                'nama' => $item->nama,
                'jumlah' => \App\Models\Kendaraan::where('merek', $item->nama)->count(),
                'aktif' => $item->aktif,
            ];
        });

    return Inertia::render('MerkKendaraan', [
        'merek' => $merek,
    ]);
}

    // MENAMBAHKAN MEREK
    public function store(Request $request)
    {
        $validated = $request->validate([
            'nama' => 'required|string|max:255|unique:merk_kendaraans,nama',
        ]);

        DB::transaction(function () use ($validated) {
            $nomor = (MerkKendaraan::lockForUpdate()->max('id') ?? 0) + 1;

            MerkKendaraan::create([
                'kode' => 'MRK-' . str_pad($nomor, 2, '0', STR_PAD_LEFT),
                'nama' => $validated['nama'],
                'aktif' => true,
            ]);
        });

        return back()->with('success', 'Merek kendaraan berhasil ditambahkan.');
    }

    // MENGUBAH MEREK
    public function update(Request $request, MerkKendaraan $merkKendaraan)
    {
        $validated = $request->validate([
            'nama' => 'required|string|max:255|unique:merk_kendaraans,nama,' . $merkKendaraan->id,
        ]);

        $merkKendaraan->update([
            'nama' => $validated['nama'],
        ]);

        return back()->with('success', 'Merek kendaraan berhasil diperbarui.');
    }

    // MENGAKTIFKAN / MENONAKTIFKAN MEREK
    public function toggleStatus(MerkKendaraan $merkKendaraan)
    {
        $merkKendaraan->update([
            'aktif' => !$merkKendaraan->aktif,
        ]);

        return back();
    }

    // MENGHAPUS MEREK
    public function destroy(MerkKendaraan $merkKendaraan)
    {
        $merkKendaraan->delete();

        return back()->with('success', 'Merek kendaraan berhasil dihapus.');
    }
}
