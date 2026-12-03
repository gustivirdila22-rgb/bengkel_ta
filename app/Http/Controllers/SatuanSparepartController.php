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
    public function index(Request $request)
    {
        $userId = $request->user()->id;
        $satuan = SatuanSparepart::where('user_id', $userId)
            ->withCount([
                'spareparts' => fn ($query) => $query->where('user_id', $userId),
            ])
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
        $userId = $request->user()->id;
        $validated = $request->validate([
            'kode' => [
                'required',
                'string',
                'max:50',
                Rule::unique('satuan_spareparts', 'kode')->where('user_id', $userId),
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
            'user_id' => $userId,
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
        abort_unless(
            (int) $satuanSparepart->user_id === (int) $request->user()->id,
            403
        );

        $validated = $request->validate([
            'kode' => [
                'required',
                'string',
                'max:50',
                Rule::unique('satuan_spareparts', 'kode')
                    ->where('user_id', $request->user()->id)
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
    public function toggleStatus(Request $request, SatuanSparepart $satuanSparepart)
    {
        abort_unless(
            (int) $satuanSparepart->user_id === (int) $request->user()->id,
            403
        );

        $satuanSparepart->update([
            'aktif' => ! $satuanSparepart->aktif,
        ]);

        return redirect()->route('satuan-sparepart.index')
            ->with('success', 'Status satuan berhasil diperbarui.');
    }

    /**
     * Menghapus satuan.
     */
    public function destroy(Request $request, SatuanSparepart $satuanSparepart)
    {
        abort_unless(
            (int) $satuanSparepart->user_id === (int) $request->user()->id,
            403
        );

        if ($satuanSparepart->spareparts()->exists()) {
            return redirect()->route('satuan-sparepart.index')
                ->with('error', 'Satuan tidak dapat dihapus karena masih digunakan sparepart.');
        }

        $satuanSparepart->delete();

        return redirect()->route('satuan-sparepart.index')
            ->with('success', 'Satuan sparepart berhasil dihapus.');
    }
}
