<?php

namespace App\Http\Controllers;

use App\Models\KategoriJasa;
use Illuminate\Http\Request;
use Illuminate\Validation\Rule;

class KategoriJasaController extends Controller
{
    public function store(Request $request)
    {
        $userId = $request->user()->id;
        $validated = $request->validate([
            'nama' => [
                'required',
                'string',
                'max:255',
                Rule::unique('kategori_jasa', 'nama')->where('user_id', $userId),
            ],
            'aktif' => ['boolean'],
        ]);

        $validated['kode_kategori'] = 'KJS-'.str_pad(
            (KategoriJasa::where('user_id', $userId)->max('id') ?? 0) + 1,
            4,
            '0',
            STR_PAD_LEFT
        );

        $validated['aktif'] = $validated['aktif'] ?? true;
        $validated['user_id'] = $userId;

        KategoriJasa::create($validated);

        return back()->with('success', 'Kategori jasa berhasil ditambahkan.');
    }

    public function update(Request $request, KategoriJasa $kategoriJasa)
    {
        abort_unless(
            (int) $kategoriJasa->user_id === (int) $request->user()->id,
            403
        );

        $validated = $request->validate([
            'nama' => [
                'required',
                'string',
                'max:255',
                Rule::unique('kategori_jasa', 'nama')
                    ->where('user_id', $request->user()->id)
                    ->ignore($kategoriJasa->id),
            ],
            'aktif' => ['required', 'boolean'],
        ]);

        $kategoriJasa->update($validated);

        return back()->with('success', 'Kategori jasa berhasil diperbarui.');
    }

    public function destroy(Request $request, KategoriJasa $kategoriJasa)
    {
        abort_unless(
            (int) $kategoriJasa->user_id === (int) $request->user()->id,
            403
        );

        $kategoriJasa->delete();

        return back()->with('success', 'Kategori jasa berhasil dihapus.');
    }
}
