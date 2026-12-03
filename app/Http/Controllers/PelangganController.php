<?php

namespace App\Http\Controllers;

use App\Models\Kendaraan;
use App\Models\Pelanggan;
use Illuminate\Http\Request;
use Inertia\Inertia;

class PelangganController extends Controller
{
    public function index(Request $request)
    {
        $userId = $request->user()->id;
        $pelanggans = Pelanggan::where('user_id', $userId)
            ->withCount('kendaraans')
            ->latest()
            ->get();

        $kendaraans = Kendaraan::where('user_id', $userId)
            ->with('pelanggan')
            ->latest()
            ->get();

        return Inertia::render('Pelanggan', [
            'pelanggans' => $pelanggans,
            'kendaraans' => $kendaraans,
        ]);
    }

    public function store(Request $request)
    {
        $validated = $request->validate([
            'nama' => ['required', 'string', 'max:255'],
            'no_hp' => ['nullable', 'string', 'max:20'],
            'alamat' => ['nullable', 'string'],
            'tingkat_harga' => [
                'required',
                'in:Umum,Grosir,Distributor',
            ],
            'aktif' => ['required', 'boolean'],
        ]);

        $validated['user_id'] = $request->user()->id;

        Pelanggan::create($validated);

        return redirect()
            ->back()
            ->with('success', 'Pelanggan berhasil ditambahkan.');
    }

    public function update(Request $request, Pelanggan $pelanggan)
    {
        abort_unless(
            (int) $pelanggan->user_id === (int) $request->user()->id,
            403
        );

        $validated = $request->validate([
            'nama' => ['required', 'string', 'max:255'],
            'no_hp' => ['nullable', 'string', 'max:20'],
            'alamat' => ['nullable', 'string'],
            'tingkat_harga' => [
                'required',
                'in:Umum,Grosir,Distributor',
            ],
            'aktif' => ['required', 'boolean'],
        ]);

        $pelanggan->update($validated);

        return redirect()
            ->back()
            ->with('success', 'Pelanggan berhasil diperbarui.');
    }

    public function destroy(Request $request, Pelanggan $pelanggan)
    {
        abort_unless(
            (int) $pelanggan->user_id === (int) $request->user()->id,
            403
        );

        if ($pelanggan->kendaraans()->exists()) {
            return redirect()->back()->withErrors([
                'delete' => 'Pelanggan tidak bisa dihapus karena masih memiliki kendaraan.',
            ]);
        }

        $pelanggan->delete();

        return redirect()
            ->back()
            ->with('success', 'Pelanggan berhasil dihapus.');
    }
}
