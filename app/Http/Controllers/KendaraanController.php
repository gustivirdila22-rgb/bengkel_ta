<?php

namespace App\Http\Controllers;

use App\Models\Kendaraan;
use Illuminate\Http\Request;
use Illuminate\Validation\Rule;

class KendaraanController extends Controller
{
    public function index()
    {
        return redirect()->route('pelanggan.index');
    }

    public function store(Request $request)
    {
        $userId = $request->user()->id;
        $validated = $request->validate([
            'pelanggan_id' => [
                'required',
                Rule::exists('pelanggans', 'id')->where('user_id', $userId),
            ],
            'nomor_polisi' => [
                'required',
                'string',
                'max:20',
                Rule::unique('kendaraans', 'nomor_polisi')
                    ->where('user_id', $userId),
            ],
            'merek' => ['nullable', 'string', 'max:100'],
            'tipe' => ['nullable', 'string', 'max:100'],
            'tahun' => ['nullable', 'integer', 'min:1900', 'max:2100'],
            'warna' => ['nullable', 'string', 'max:100'],
            'catatan' => ['nullable', 'string'],
        ]);

        $validated['nomor_polisi'] = strtoupper($validated['nomor_polisi']);
        $validated['user_id'] = $userId;

        Kendaraan::create($validated);

        return redirect()
            ->back()
            ->with('success', 'Kendaraan berhasil ditambahkan.');
    }

    public function update(Request $request, Kendaraan $kendaraan)
    {
        abort_unless(
            (int) $kendaraan->user_id === (int) $request->user()->id,
            403
        );

        $userId = $request->user()->id;
        $validated = $request->validate([
            'pelanggan_id' => [
                'required',
                Rule::exists('pelanggans', 'id')->where('user_id', $userId),
            ],
            'nomor_polisi' => [
                'required',
                'string',
                'max:20',
                Rule::unique('kendaraans', 'nomor_polisi')
                    ->where('user_id', $userId)
                    ->ignore($kendaraan->id),
            ],
            'merek' => ['nullable', 'string', 'max:100'],
            'tipe' => ['nullable', 'string', 'max:100'],
            'tahun' => ['nullable', 'integer', 'min:1900', 'max:2100'],
            'warna' => ['nullable', 'string', 'max:100'],
            'catatan' => ['nullable', 'string'],
        ]);

        $validated['nomor_polisi'] = strtoupper($validated['nomor_polisi']);

        $kendaraan->update($validated);

        return redirect()
            ->back()
            ->with('success', 'Kendaraan berhasil diperbarui.');
    }

    public function destroy(Request $request, Kendaraan $kendaraan)
    {
        abort_unless(
            (int) $kendaraan->user_id === (int) $request->user()->id,
            403
        );

        $kendaraan->delete();

        return redirect()
            ->back()
            ->with('success', 'Kendaraan berhasil dihapus.');
    }
}
