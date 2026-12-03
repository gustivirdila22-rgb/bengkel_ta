<?php

namespace App\Http\Controllers;

use App\Models\KategoriSparepart;
use App\Models\LokasiStok;
use App\Models\MerekSparepart;
use App\Models\PergerakanStokSparepart;
use App\Models\SatuanSparepart;
use App\Models\Sparepart;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\Rule;
use Inertia\Inertia;

class SparepartController extends Controller
{
    /**
     * Menampilkan daftar sparepart.
     */
    public function index(Request $request)
    {
        $userId = $request->user()->id;

        $dataSparepart = Sparepart::with([
            'satuan',
            'kategoriSparepart',
            'merekSparepart',
            'lokasiStok',
        ])
            ->where('user_id', $userId)
            ->latest()
            ->get();

        // Sesuaikan nama field dengan kebutuhan halaman Vue.
        $spareparts = $dataSparepart->map(function ($item) {
            return [
                'id' => $item->id,
                'nama' => $item->nama_sparepart,
                'kode' => $item->kode_sparepart,
                'barcode' => $item->barcode,

                'kategori' => $item->kategoriSparepart?->nama_kategori
                    ?? $item->kategori,

                'merek' => $item->merekSparepart?->nama_merek
                    ?? $item->merk,

                'satuan' => $item->satuan?->nama,

                'stok' => $item->stok,
                'minimum' => $item->stok_minimum,

                'hargaModal' => $item->harga_beli,
                'hargaJual' => $item->harga_jual,

                'lokasi' => $item->lokasiStok?->nama_lokasi,

                'aktif' => $item->aktif,
                'kelola_stok' => $item->kelola_stok,
                'boleh_pecahan' => $item->boleh_pecahan,

                'nomor_part' => $item->nomor_part,
                'cocok_untuk' => $item->cocok_untuk,
                'deskripsi' => $item->deskripsi,
                'catatan' => $item->catatan,
            ];
        });

        $pergerakanStok = PergerakanStokSparepart::with([
            'sparepart.satuan',
            'sparepart.kategoriSparepart',
        ])
            ->where('user_id', $userId)
            ->orderBy('tanggal')
            ->orderBy('id')
            ->get()
            ->map(function (PergerakanStokSparepart $item) {
                $sparepart = $item->sparepart;

                return [
                    'id' => $item->id,
                    'sparepartId' => $item->sparepart_id,
                    'nama' => $sparepart->nama_sparepart,
                    'kode' => $sparepart->kode_sparepart,
                    'kategori' => $sparepart->kategoriSparepart?->nama_kategori
                        ?? $sparepart->kategori
                        ?? 'Tanpa kategori',
                    'satuan' => $sparepart->satuan?->nama ?? 'pcs',
                    'tanggal' => $item->tanggal->format('Y-m-d'),
                    'jenis' => $item->jenis,
                    'masuk' => (float) $item->jumlah_masuk,
                    'keluar' => (float) $item->jumlah_keluar,
                    'saldoAwal' => (float) $item->saldo_awal,
                    'saldoAkhir' => (float) $item->saldo_akhir,
                    'keterangan' => $item->keterangan,
                ];
            });

        return Inertia::render('Sparepart', [
            'spareparts' => $spareparts,
            'pergerakanStok' => $pergerakanStok,

            'ringkasan' => [
                'total' => $dataSparepart->count(),

                'aktif' => $dataSparepart
                    ->where('aktif', true)
                    ->count(),

                'stokMenipis' => $dataSparepart
                    ->filter(function ($item) {
                        return $item->kelola_stok
                            && (float) $item->stok > 0
                            && (float) $item->stok
                                <= (float) $item->stok_minimum + 5;
                    })
                    ->count(),
            ],
        ]);
    }

    /**
     * Menampilkan halaman tambah sparepart.
     */
    public function create(Request $request)
    {
        $userId = $request->user()->id;

        return Inertia::render('Sparepart/Create', [
            'kategoriSparepart' => KategoriSparepart::where('user_id', $userId)
                ->where('aktif', true)
                ->orderBy('nama_kategori')
                ->get(['id', 'nama_kategori']),

            'merekSparepart' => MerekSparepart::where('user_id', $userId)
                ->where('aktif', true)
                ->orderBy('nama_merek')
                ->get(['id', 'nama_merek']),

            'lokasiStok' => LokasiStok::where('user_id', $userId)
                ->where('aktif', true)
                ->orderBy('nama_lokasi')
                ->get(['id', 'nama_lokasi']),

            'satuanSparepart' => SatuanSparepart::where('user_id', $userId)
                ->where('aktif', true)
                ->orderBy('nama')
                ->get(['id', 'nama']),
        ]);
    }

    /**
     * Menampilkan form ubah sparepart.
     */
    public function edit(Request $request, Sparepart $sparepart)
    {
        abort_unless(
            (int) $sparepart->user_id === (int) $request->user()->id,
            403
        );

        $userId = $request->user()->id;

        return Inertia::render('Sparepart/Create', [
            'sparepart' => [
                'id' => $sparepart->id,
                'kode_sparepart' => $sparepart->kode_sparepart,
                'nama_sparepart' => $sparepart->nama_sparepart,
                'satuan_sparepart_id' => $sparepart->satuan_sparepart_id,
                'kategori_sparepart_id' => $sparepart->kategori_sparepart_id,
                'merek_sparepart_id' => $sparepart->merek_sparepart_id,
                'lokasi_stok_id' => $sparepart->lokasi_stok_id,
                'nomor_part' => $sparepart->nomor_part,
                'barcode' => $sparepart->barcode,
                'cocok_untuk' => $sparepart->cocok_untuk,
                'harga_beli' => $sparepart->harga_beli,
                'harga_jual' => $sparepart->harga_jual,
                'stok' => $sparepart->stok,
                'stok_minimum' => $sparepart->stok_minimum,
                'kelola_stok' => $sparepart->kelola_stok,
                'boleh_pecahan' => $sparepart->boleh_pecahan,
                'deskripsi' => $sparepart->deskripsi,
                'catatan' => $sparepart->catatan,
            ],
            'kategoriSparepart' => KategoriSparepart::where('user_id', $userId)
                ->where(function ($query) use ($sparepart) {
                    $query->where('aktif', true)
                        ->orWhere('id', $sparepart->kategori_sparepart_id);
                })
                ->orderBy('nama_kategori')
                ->get(['id', 'nama_kategori']),

            'merekSparepart' => MerekSparepart::where('user_id', $userId)
                ->where(function ($query) use ($sparepart) {
                    $query->where('aktif', true)
                        ->orWhere('id', $sparepart->merek_sparepart_id);
                })
                ->orderBy('nama_merek')
                ->get(['id', 'nama_merek']),

            'lokasiStok' => LokasiStok::where('user_id', $userId)
                ->where(function ($query) use ($sparepart) {
                    $query->where('aktif', true)
                        ->orWhere('id', $sparepart->lokasi_stok_id);
                })
                ->orderBy('nama_lokasi')
                ->get(['id', 'nama_lokasi']),

            'satuanSparepart' => SatuanSparepart::where('user_id', $userId)
                ->where(function ($query) use ($sparepart) {
                    $query->where('aktif', true)
                        ->orWhere('id', $sparepart->satuan_sparepart_id);
                })
                ->orderBy('nama')
                ->get(['id', 'nama']),
        ]);
    }

    /**
     * Menyimpan sparepart baru.
     */
    public function store(Request $request)
    {
        $userId = $request->user()->id;

        $validated = $request->validate($this->sparepartValidationRules($userId));

        $validated['harga_beli'] = 0;

        // Jika pengelolaan stok dimatikan, stok awal menjadi 0.
        $validated['stok'] = $validated['kelola_stok']
            ? ($validated['stok'] ?? 0)
            : 0;

        $validated['stok_minimum'] = $validated['stok_minimum'] ?? 0;

        // Pastikan stok berupa bilangan bulat jika pecahan tidak diizinkan.
        if (! $validated['boleh_pecahan']) {
            if (
                floor((float) $validated['stok'])
                    != (float) $validated['stok']
                ||
                floor((float) $validated['stok_minimum'])
                    != (float) $validated['stok_minimum']
            ) {
                return back()
                    ->withErrors([
                        'stok' => 'Stok harus berupa bilangan bulat jika jumlah pecahan tidak diizinkan.',
                    ])
                    ->withInput();
            }
        }

        DB::transaction(function () use ($validated, $userId) {
            $kode = $this->generateKode($userId);

            $sparepart = Sparepart::create([
                ...$validated,

                'user_id' => $userId,
                'kode_sparepart' => $kode,

                'aktif' => true,
            ]);

            $jumlahStokAwal = (float) $sparepart->stok;

            if ($jumlahStokAwal > 0) {
                $sparepart->pergerakanStok()->create([
                    'user_id' => $userId,
                    'jenis' => 'stok_awal',
                    'jumlah_masuk' => $jumlahStokAwal,
                    'saldo_awal' => 0,
                    'saldo_akhir' => $jumlahStokAwal,
                    'keterangan' => 'Stok awal saat sparepart ditambahkan.',
                    'tanggal' => $sparepart->created_at,
                ]);
            }
        });

        // Jika memilih Simpan & Tambah Lagi.
        if ($request->boolean('lanjut')) {
            return redirect()
                ->route('sparepart.create')
                ->with(
                    'success',
                    'Sparepart berhasil ditambahkan. Silakan tambah sparepart berikutnya.'
                );
        }

        // Jika memilih Simpan.
        return redirect()
            ->route('sparepart.index')
            ->with(
                'success',
                'Sparepart berhasil ditambahkan.'
            );
    }

    /**
     * Memperbarui sparepart dan mencatat perubahan saldo stok.
     */
    public function update(Request $request, Sparepart $sparepart)
    {
        abort_unless(
            (int) $sparepart->user_id === (int) $request->user()->id,
            403
        );

        $userId = $request->user()->id;
        $validated = $request->validate(
            $this->sparepartValidationRules($userId, $sparepart)
        );

        $validated['stok'] = $validated['kelola_stok']
            ? ($validated['stok'] ?? 0)
            : 0;

        $validated['stok_minimum'] = $validated['stok_minimum'] ?? 0;

        if (! $validated['boleh_pecahan']) {
            if (
                floor((float) $validated['stok'])
                    != (float) $validated['stok']
                ||
                floor((float) $validated['stok_minimum'])
                    != (float) $validated['stok_minimum']
            ) {
                return back()
                    ->withErrors([
                        'stok' => 'Stok harus berupa bilangan bulat jika jumlah pecahan tidak diizinkan.',
                    ])
                    ->withInput();
            }
        }

        DB::transaction(function () use ($sparepart, $validated, $userId) {
            $saldoAwal = (float) $sparepart->stok;
            $saldoAkhir = (float) $validated['stok'];

            $sparepart->update($validated);

            if (round($saldoAwal, 3) === round($saldoAkhir, 3)) {
                return;
            }

            $pergerakanTerakhir = $sparepart->pergerakanStok()
                ->orderByDesc('tanggal')
                ->orderByDesc('id')
                ->first();

            $tanggal = now();

            if (
                $pergerakanTerakhir
                && $pergerakanTerakhir->tanggal->greaterThanOrEqualTo($tanggal)
            ) {
                $tanggal = $pergerakanTerakhir->tanggal->copy()->addSecond();
            }

            $sparepart->pergerakanStok()->create([
                'user_id' => $userId,
                'jenis' => 'penyesuaian',
                'jumlah_masuk' => max($saldoAkhir - $saldoAwal, 0),
                'jumlah_keluar' => max($saldoAwal - $saldoAkhir, 0),
                'saldo_awal' => $saldoAwal,
                'saldo_akhir' => $saldoAkhir,
                'keterangan' => 'Penyesuaian stok saat data sparepart diubah.',
                'tanggal' => $tanggal,
            ]);
        });

        return redirect()
            ->route('sparepart.index')
            ->with('success', 'Sparepart berhasil diperbarui.');
    }

    /**
     * Aturan validasi bersama untuk tambah dan ubah sparepart.
     */
    private function sparepartValidationRules(
        int $userId,
        ?Sparepart $sparepart = null
    ): array {
        $referenceRule = function (
            string $table,
            ?int $currentId = null,
            bool $ownedByUser = false
        ) use ($userId) {
            $rule = Rule::exists($table, 'id')
                ->where(function ($query) use ($currentId) {
                    $query->where('aktif', true);

                    if ($currentId !== null) {
                        $query->orWhere('id', $currentId);
                    }
                });

            if ($ownedByUser) {
                $rule->where('user_id', $userId);
            }

            return $rule;
        };

        return [
            'nama_sparepart' => [
                'required',
                'string',
                'max:150',
            ],

            'satuan_sparepart_id' => [
                'required',
                $referenceRule(
                    'satuan_spareparts',
                    $sparepart?->satuan_sparepart_id,
                    true
                ),
            ],

            'kategori_sparepart_id' => [
                'nullable',
                $referenceRule(
                    'kategori_spareparts',
                    $sparepart?->kategori_sparepart_id,
                    true
                ),
            ],

            'merek_sparepart_id' => [
                'nullable',
                $referenceRule(
                    'merek_spareparts',
                    $sparepart?->merek_sparepart_id,
                    true
                ),
            ],

            'lokasi_stok_id' => [
                'nullable',
                $referenceRule(
                    'lokasi_stoks',
                    $sparepart?->lokasi_stok_id,
                    true
                ),
            ],

            'nomor_part' => [
                'nullable',
                'string',
                'max:100',
            ],

            'barcode' => [
                'nullable',
                'string',
                'max:100',
            ],

            'cocok_untuk' => [
                'nullable',
                'string',
                'max:2000',
            ],

            'harga_jual' => [
                'required',
                'numeric',
                'min:0',
            ],

            'stok_minimum' => [
                'nullable',
                'numeric',
                'min:0',
            ],

            'stok' => [
                'nullable',
                'numeric',
                'min:0',
            ],

            'kelola_stok' => [
                'required',
                'boolean',
            ],

            'boleh_pecahan' => [
                'required',
                'boolean',
            ],

            'deskripsi' => [
                'nullable',
                'string',
            ],

            'catatan' => [
                'nullable',
                'string',
            ],
        ];
    }

    /**
     * Membuat kode sparepart otomatis.
     */
    private function generateKode(int $userId): string
    {
        $nomor = Sparepart::where('user_id', $userId)->count() + 1;

        do {
            $kode = 'SPR-'.str_pad(
                $nomor,
                4,
                '0',
                STR_PAD_LEFT
            );

            $nomor++;
        } while (
            Sparepart::where('user_id', $userId)
                ->where('kode_sparepart', $kode)
                ->exists()
        );

        return $kode;
    }

    /**
     * Menghapus sparepart.
     */
    public function destroy(Request $request, Sparepart $sparepart)
    {
        abort_unless(
            (int) $sparepart->user_id === (int) $request->user()->id,
            403
        );

        $sparepart->delete();

        return redirect()
            ->route('sparepart.index')
            ->with(
                'success',
                'Sparepart berhasil dihapus.'
            );
    }
}
