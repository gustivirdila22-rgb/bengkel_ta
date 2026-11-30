<?php

namespace App\Http\Controllers;

use App\Models\KategoriSparepart;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;
use Inertia\Inertia;

class KategoriSparepartController extends Controller
{
    // CEK JUMLAH BARANG YANG TERHUBUNG
    private function jumlahBarang($kategoriId): int
    {
        // Sesuaikan nama tabel dan foreign key jika berbeda
        if (
            Schema::hasTable('spareparts') &&
            Schema::hasColumn('spareparts', 'kategori_sparepart_id')
        ) {
            return DB::table('spareparts')
                ->where('kategori_sparepart_id', $kategoriId)
                ->count();
        }

        return 0;
    }

    // DAFTAR KATEGORI
    public function index(Request $request)
    {
        $userId = $request->user()->id;

        $kategori = KategoriSparepart::with('parent:id,nama_kategori')
            ->where('user_id', $userId)
            ->withCount('children')
            ->orderBy('kode_kategori')
            ->get()
            ->map(function ($item) {
                $item->jumlah_barang = $this->jumlahBarang($item->id);
                return $item;
            });

        $totalBarang = $kategori->sum('jumlah_barang');

        return Inertia::render('KategoriSparepart', [
            'kategoriSparepart' => $kategori,
            'kelompokInduk' => $kategori
                ->whereNull('parent_id')
                ->values()
                ->map(fn ($item) => [
                    'id' => $item->id,
                    'nama_kategori' => $item->nama_kategori,
                ]),
            'ringkasan' => [
                'total' => $kategori->count(),
                'aktif' => $kategori->where('aktif', true)->count(),
                'nonaktif' => $kategori->where('aktif', false)->count(),
                'dipakai' => $kategori->filter(
                    fn ($item) => $item->jumlah_barang > 0
                )->count(),
                'totalBarang' => $totalBarang,
            ],
        ]);
    }

    // SIMPAN KATEGORI
    public function store(Request $request)
    {
        $validated = $request->validate([
            'nama_kategori' => ['required', 'string', 'max:255'],
            'parent_id' => ['nullable', 'integer'],
        ]);

        $userId = $request->user()->id;

        $parent = null;

        if (!empty($validated['parent_id'])) {
            $parent = KategoriSparepart::where('user_id', $userId)
                ->where('id', $validated['parent_id'])
                ->firstOrFail();

            if ($parent->parent_id !== null) {
                return back()->withErrors([
                    'parent_id' => 'Kategori hanya boleh memiliki dua tingkat.',
                ]);
            }
        }

        DB::transaction(function () use ($validated, $userId) {
            $nomor = (KategoriSparepart::where('user_id', $userId)
                ->lockForUpdate()
                ->max('id') ?? 0) + 1;

            KategoriSparepart::create([
                'user_id' => $userId,
                'kode_kategori' => 'KTS-' . str_pad(
                    $nomor,
                    3,
                    '0',
                    STR_PAD_LEFT
                ),
                'nama_kategori' => $validated['nama_kategori'],
                'parent_id' => $validated['parent_id'] ?? null,
                'aktif' => true,
            ]);
        });

        return back()->with('success', 'Kategori sparepart berhasil ditambahkan.');
    }

    // UPDATE KATEGORI
    public function update(Request $request, KategoriSparepart $kategoriSparepart)
    {
        abort_unless(
            $kategoriSparepart->user_id === $request->user()->id,
            403
        );

        $validated = $request->validate([
            'nama_kategori' => ['required', 'string', 'max:255'],
            'parent_id' => ['nullable', 'integer'],
        ]);

        $parentId = $validated['parent_id'] ?? null;

        if ($parentId) {
            if ((int) $parentId === (int) $kategoriSparepart->id) {
                return back()->withErrors([
                    'parent_id' => 'Kategori tidak bisa menjadi induk dirinya sendiri.',
                ]);
            }

            $parent = KategoriSparepart::where('user_id', $request->user()->id)
                ->where('id', $parentId)
                ->firstOrFail();

            if ($parent->parent_id !== null) {
                return back()->withErrors([
                    'parent_id' => 'Kategori hanya boleh memiliki dua tingkat.',
                ]);
            }

            if ($kategoriSparepart->children()->exists()) {
                return back()->withErrors([
                    'parent_id' => 'Kategori induk yang memiliki subkategori tidak dapat dijadikan subkategori.',
                ]);
            }
        }

        $kategoriSparepart->update([
            'nama_kategori' => $validated['nama_kategori'],
            'parent_id' => $parentId,
        ]);

        return back()->with('success', 'Kategori sparepart berhasil diperbarui.');
    }

    // AKTIF / NONAKTIF
    public function toggleStatus(Request $request, KategoriSparepart $kategoriSparepart)
    {
        abort_unless(
            $kategoriSparepart->user_id === $request->user()->id,
            403
        );

        $kategoriSparepart->update([
            'aktif' => !$kategoriSparepart->aktif,
        ]);

        return back()->with('success', 'Status kategori berhasil diperbarui.');
    }

    // HAPUS KATEGORI
    public function destroy(Request $request, KategoriSparepart $kategoriSparepart)
    {
        abort_unless(
            $kategoriSparepart->user_id === $request->user()->id,
            403
        );

        if ($kategoriSparepart->children()->exists()) {
            return back()->withErrors([
                'delete' => 'Kategori masih memiliki subkategori.',
            ]);
        }

        if ($this->jumlahBarang($kategoriSparepart->id) > 0) {
            return back()->withErrors([
                'delete' => 'Kategori masih digunakan oleh barang sparepart.',
            ]);
        }

        $kategoriSparepart->delete();

        return back()->with('success', 'Kategori sparepart berhasil dihapus.');
    }
}