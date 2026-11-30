<?php

namespace App\Http\Controllers;

use App\Models\LokasiStok;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;
use Inertia\Inertia;

class LokasiStokController extends Controller
{
    private function jumlahBarang($lokasiId): int
    {
        if (
            Schema::hasTable('spareparts') &&
            Schema::hasColumn('spareparts', 'lokasi_stok_id')
        ) {
            return DB::table('spareparts')
                ->where('lokasi_stok_id', $lokasiId)
                ->count();
        }

        return 0;
    }

    public function index(Request $request)
    {
        $lokasi = LokasiStok::where('user_id', $request->user()->id)
            ->orderBy('kode_lokasi')
            ->get()
            ->map(function ($item) {
                $item->jumlah_barang = $this->jumlahBarang($item->id);

                return $item;
            });

        return Inertia::render('LokasiStok', [
            'lokasiStok' => $lokasi,
            'ringkasan' => [
                'total' => $lokasi->count(),
                'aktif' => $lokasi->where('aktif', true)->count(),
                'nonaktif' => $lokasi->where('aktif', false)->count(),
                'dipakai' => $lokasi->filter(
                    fn ($item) => $item->jumlah_barang > 0
                )->count(),
                'totalBarang' => $lokasi->sum('jumlah_barang'),
            ],
        ]);
    }

    public function store(Request $request)
    {
        $validated = $request->validate([
            'nama_lokasi' => ['required', 'string', 'max:255'],
        ]);

        $userId = $request->user()->id;

        DB::transaction(function () use ($validated, $userId) {
            $nomorTerakhir = LokasiStok::where('user_id', $userId)
                ->lockForUpdate()
                ->get()
                ->map(fn ($item) => (int) substr($item->kode_lokasi, 4))
                ->max() ?? 0;

            LokasiStok::create([
                'user_id' => $userId,
                'kode_lokasi' => 'LOK-' . str_pad(
                    $nomorTerakhir + 1,
                    3,
                    '0',
                    STR_PAD_LEFT
                ),
                'nama_lokasi' => $validated['nama_lokasi'],
                'aktif' => true,
            ]);
        });

        return back()->with('success', 'Lokasi stok berhasil ditambahkan.');
    }

    public function update(Request $request, LokasiStok $lokasiStok)
    {
        abort_unless(
            (int) $lokasiStok->user_id === (int) $request->user()->id,
            403
        );

        $validated = $request->validate([
            'nama_lokasi' => ['required', 'string', 'max:255'],
        ]);

        $lokasiStok->update($validated);

        return back()->with('success', 'Lokasi stok berhasil diperbarui.');
    }

    public function toggleStatus(Request $request, LokasiStok $lokasiStok)
    {
        abort_unless(
            (int) $lokasiStok->user_id === (int) $request->user()->id,
            403
        );

        $lokasiStok->update([
            'aktif' => !$lokasiStok->aktif,
        ]);

        return back()->with('success', 'Status lokasi berhasil diperbarui.');
    }

    public function destroy(Request $request, LokasiStok $lokasiStok)
    {
        abort_unless(
            (int) $lokasiStok->user_id === (int) $request->user()->id,
            403
        );

        if ($this->jumlahBarang($lokasiStok->id) > 0) {
            return back()->withErrors([
                'delete' => 'Lokasi masih digunakan oleh barang.',
            ]);
        }

        $lokasiStok->delete();

        return back()->with('success', 'Lokasi stok berhasil dihapus.');
    }
}