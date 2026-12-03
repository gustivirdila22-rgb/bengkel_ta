<?php

namespace App\Http\Controllers;

use App\Models\Kendaraan;
use App\Models\MerkKendaraan;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\Rule;
use Inertia\Inertia;

class MerkKendaraanController extends Controller
{
    // MENAMPILKAN DATA MEREK
    public function index(Request $request)
    {
        $userId = $request->user()->id;
        $merek = MerkKendaraan::where('user_id', $userId)
            ->orderBy('id', 'asc')
            ->get()
            ->map(function ($item) use ($userId) {
                return [
                    'id' => $item->id,
                    'kode' => $item->kode,
                    'nama' => $item->nama,
                    'jumlah' => Kendaraan::where('user_id', $userId)
                        ->where('merek', $item->nama)
                        ->count(),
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
        $userId = $request->user()->id;
        $validated = $request->validate([
            'nama' => [
                'required',
                'string',
                'max:255',
                Rule::unique('merk_kendaraans', 'nama')->where('user_id', $userId),
            ],
        ]);

        DB::transaction(function () use ($validated, $userId) {
            $nomor = (MerkKendaraan::where('user_id', $userId)
                ->lockForUpdate()
                ->max('id') ?? 0) + 1;

            MerkKendaraan::create([
                'user_id' => $userId,
                'kode' => 'MRK-'.str_pad($nomor, 2, '0', STR_PAD_LEFT),
                'nama' => $validated['nama'],
                'aktif' => true,
            ]);
        });

        return back()->with('success', 'Merek kendaraan berhasil ditambahkan.');
    }

    // MENGUBAH MEREK
    public function update(Request $request, MerkKendaraan $merkKendaraan)
    {
        abort_unless(
            (int) $merkKendaraan->user_id === (int) $request->user()->id,
            403
        );

        $validated = $request->validate([
            'nama' => [
                'required',
                'string',
                'max:255',
                Rule::unique('merk_kendaraans', 'nama')
                    ->where('user_id', $request->user()->id)
                    ->ignore($merkKendaraan->id),
            ],
        ]);

        $merkKendaraan->update([
            'nama' => $validated['nama'],
        ]);

        return back()->with('success', 'Merek kendaraan berhasil diperbarui.');
    }

    // MENGAKTIFKAN / MENONAKTIFKAN MEREK
    public function toggleStatus(Request $request, MerkKendaraan $merkKendaraan)
    {
        abort_unless(
            (int) $merkKendaraan->user_id === (int) $request->user()->id,
            403
        );

        $merkKendaraan->update([
            'aktif' => ! $merkKendaraan->aktif,
        ]);

        return back();
    }

    // MENGHAPUS MEREK
    public function destroy(Request $request, MerkKendaraan $merkKendaraan)
    {
        abort_unless(
            (int) $merkKendaraan->user_id === (int) $request->user()->id,
            403
        );

        $merkKendaraan->delete();

        return back()->with('success', 'Merek kendaraan berhasil dihapus.');
    }
}
