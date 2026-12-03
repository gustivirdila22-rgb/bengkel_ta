<?php

namespace App\Http\Controllers;

use App\Models\JasaServis;
use App\Models\KategoriJasa;
use Illuminate\Http\Request;
use Illuminate\Validation\Rule;
use Inertia\Inertia;

class JasaServisController extends Controller
{
    public function index(Request $request)
    {
        $userId = $request->user()->id;
        $jasaServis = JasaServis::where('user_id', $userId)
            ->with('kategori')
            ->latest()
            ->get();

        $kategoriJasa = KategoriJasa::where('user_id', $userId)
            ->withCount('jasaServis')
            ->orderBy('nama')
            ->get();

        return Inertia::render('JasaServis', [
            'jasaServis' => $jasaServis,
            'kategoriJasa' => $kategoriJasa,
            'ringkasan' => [
                'total' => $jasaServis->count(),
                'aktif' => $jasaServis->where('aktif', true)->count(),
                'nonaktif' => $jasaServis->where('aktif', false)->count(),
                'totalKategori' => $kategoriJasa->count(),
                'kategoriDipakai' => $kategoriJasa->where('jasa_servis_count', '>', 0)->count(),
            ],
        ]);
    }

    // HALAMAN TAMBAH JASA
    public function create(Request $request)
    {
        return Inertia::render('TambahJasaServis', [
            'kategoriJasa' => KategoriJasa::where('user_id', $request->user()->id)
                ->orderBy('nama')
                ->get(),
        ]);
    }

    // SIMPAN JASA BARU
    public function store(Request $request)
    {
        $userId = $request->user()->id;
        $validated = $request->validate([
            'nama' => ['required', 'string', 'max:255'],
            'kategori_jasa_id' => [
                'nullable',
                Rule::exists('kategori_jasa', 'id')->where('user_id', $userId),
            ],
            'estimasi_menit' => ['nullable', 'integer', 'min:1'],
            'harga_standar' => ['required', 'integer', 'min:0'],
            'modal' => ['nullable', 'integer', 'min:0'],
            'keterangan' => ['nullable', 'string'],
            'aktif' => ['boolean'],
        ]);

        $validated['kode_jasa'] = 'JS-'.str_pad(
            (JasaServis::where('user_id', $userId)->max('id') ?? 0) + 1,
            4,
            '0',
            STR_PAD_LEFT
        );

        $validated['modal'] = $validated['modal'] ?? 0;
        $validated['aktif'] = $validated['aktif'] ?? true;
        $validated['user_id'] = $userId;

        JasaServis::create($validated);

        return redirect()
            ->route('jasa-servis.index')
            ->with('success', 'Jasa servis berhasil ditambahkan.');
    }

    // HALAMAN EDIT JASA
    public function edit(Request $request, JasaServis $jasaServi)
    {
        abort_unless(
            (int) $jasaServi->user_id === (int) $request->user()->id,
            403
        );

        return Inertia::render('EditJasaServis', [
            'jasa' => $jasaServi,
            'kategoriJasa' => KategoriJasa::where('user_id', $request->user()->id)
                ->orderBy('nama')
                ->get(),
        ]);
    }

    // UPDATE JASA
    public function update(Request $request, JasaServis $jasaServi)
    {
        abort_unless(
            (int) $jasaServi->user_id === (int) $request->user()->id,
            403
        );

        $userId = $request->user()->id;
        $validated = $request->validate([
            'nama' => ['required', 'string', 'max:255'],
            'kategori_jasa_id' => [
                'nullable',
                Rule::exists('kategori_jasa', 'id')->where('user_id', $userId),
            ],
            'estimasi_menit' => ['nullable', 'integer', 'min:1'],
            'harga_standar' => ['required', 'integer', 'min:0'],
            'modal' => ['nullable', 'integer', 'min:0'],
            'keterangan' => ['nullable', 'string'],
            'aktif' => ['required', 'boolean'],
        ]);

        $jasaServi->update($validated);

        return redirect()
            ->route('jasa-servis.index')
            ->with('success', 'Jasa servis berhasil diperbarui.');
    }

    // HAPUS JASA
    public function destroy(Request $request, JasaServis $jasaServi)
    {
        abort_unless(
            (int) $jasaServi->user_id === (int) $request->user()->id,
            403
        );

        $jasaServi->delete();

        return back()->with('success', 'Jasa servis berhasil dihapus.');
    }
}
