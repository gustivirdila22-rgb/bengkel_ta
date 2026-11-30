<?php

namespace App\Http\Controllers;

use App\Models\MerekSparepart;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;
use Inertia\Inertia;

class MerekSparepartController extends Controller
{
    // JUMLAH SPAREPART YANG TERHUBUNG
    private function jumlahSparepart($merekId): int
    {
        if (
            Schema::hasTable('spareparts') &&
            Schema::hasColumn('spareparts', 'merek_sparepart_id')
        ) {
            return DB::table('spareparts')
                ->where('merek_sparepart_id', $merekId)
                ->count();
        }

        return 0;
    }

    // DAFTAR MEREK
    public function index(Request $request)
    {
        $userId = $request->user()->id;

        $merek = MerekSparepart::where('user_id', $userId)
            ->orderBy('kode_merek')
            ->get()
            ->map(function ($item) {
                $item->jumlah_sparepart = $this->jumlahSparepart($item->id);
                return $item;
            });

        return Inertia::render('MerekSparepart', [
            'merekSparepart' => $merek,
            'ringkasan' => [
                'total' => $merek->count(),
                'aktif' => $merek->where('aktif', true)->count(),
                'nonaktif' => $merek->where('aktif', false)->count(),
                'dipakai' => $merek->filter(
                    fn ($item) => $item->jumlah_sparepart > 0
                )->count(),
                'totalSparepart' => $merek->sum('jumlah_sparepart'),
            ],
        ]);
    }

    // SIMPAN MEREK
    public function store(Request $request)
    {
        $validated = $request->validate([
            'nama_merek' => ['required', 'string', 'max:255'],
        ]);

        $userId = $request->user()->id;

        DB::transaction(function () use ($validated, $userId) {
            $nomor = (MerekSparepart::where('user_id', $userId)
                ->lockForUpdate()
                ->max('id') ?? 0) + 1;

            MerekSparepart::create([
                'user_id' => $userId,
                'kode_merek' => 'MRB-' . str_pad(
                    $nomor,
                    3,
                    '0',
                    STR_PAD_LEFT
                ),
                'nama_merek' => $validated['nama_merek'],
                'aktif' => true,
            ]);
        });

        return back()->with('success', 'Merek sparepart berhasil ditambahkan.');
    }

    // UPDATE MEREK
    public function update(Request $request, MerekSparepart $merekSparepart)
    {
        abort_unless(
            (int) $merekSparepart->user_id === (int) $request->user()->id,
            403
        );

        $validated = $request->validate([
            'nama_merek' => ['required', 'string', 'max:255'],
        ]);

        $merekSparepart->update($validated);

        return back()->with('success', 'Merek sparepart berhasil diperbarui.');
    }

    // AKTIF / NONAKTIF
    public function toggleStatus(
        Request $request,
        MerekSparepart $merekSparepart
    ) {
        abort_unless(
            (int) $merekSparepart->user_id === (int) $request->user()->id,
            403
        );

        $merekSparepart->update([
            'aktif' => !$merekSparepart->aktif,
        ]);

        return back()->with('success', 'Status merek berhasil diperbarui.');
    }

    // HAPUS MEREK
    public function destroy(
        Request $request,
        MerekSparepart $merekSparepart
    ) {
        abort_unless(
            (int) $merekSparepart->user_id === (int) $request->user()->id,
            403
        );

        if ($this->jumlahSparepart($merekSparepart->id) > 0) {
            return back()->withErrors([
                'delete' => 'Merek masih digunakan oleh sparepart.',
            ]);
        }

        $merekSparepart->delete();

        return back()->with('success', 'Merek sparepart berhasil dihapus.');
    }
}
