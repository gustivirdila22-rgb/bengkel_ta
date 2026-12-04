<?php

namespace App\Http\Controllers;

use App\Models\KasirPembayaran;
use App\Models\KasirTransaksi;
use App\Models\KasirTransaksiItem;
use App\Models\Pelanggan;
use App\Models\PergerakanStokSparepart;
use App\Models\Sparepart;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\Rule;
use Illuminate\Validation\ValidationException;
use Inertia\Inertia;
use Inertia\Response;

class KasirTransaksiController extends Controller
{
    private const CASH_ACCOUNTS = [
        'qris' => 'qris_bengkel',
        'transfer' => 'bank_operasional',
        'tunai' => 'kas_bengkel',
    ];

    private const ACCOUNT_LABELS = [
        'qris_bengkel' => 'QRIS Bengkel',
        'bank_operasional' => 'Bank Operasional',
        'kas_bengkel' => 'Kas Bengkel',
    ];

    public function index(Request $request): Response
    {
        $userId = $request->user()->id;
        $workshopName = $this->cashierWorkshopName($request->user()->email);

        $spareparts = Sparepart::query()
            ->with('satuan')
            ->where('user_id', $userId)
            ->where('aktif', true)
            ->orderBy('nama_sparepart')
            ->get()
            ->map(fn (Sparepart $sparepart): array => [
                'id' => $sparepart->id,
                'code' => $sparepart->kode_sparepart,
                'barcode' => $sparepart->barcode,
                'name' => $sparepart->nama_sparepart,
                'price' => (float) $sparepart->harga_jual,
                'stock' => (float) $sparepart->stok,
                'unit' => $sparepart->satuan?->nama ?? 'pcs',
                'manageStock' => $sparepart->kelola_stok,
                'allowFraction' => $sparepart->boleh_pecahan,
            ]);

        $transactions = KasirTransaksi::query()
            ->with(['pelanggan', 'items.sparepart', 'pembayaran'])
            ->where('user_id', $userId)
            ->latest()
            ->get()
            ->map(fn (KasirTransaksi $transaksi): array => $this->formatTransaction($transaksi));

        $payments = KasirPembayaran::query()
            ->with(['transaksi.pelanggan'])
            ->where('user_id', $userId)
            ->latest('dibayar_pada')
            ->get()
            ->map(fn (KasirPembayaran $pembayaran): array => [
                'id' => $pembayaran->id,
                'code' => $pembayaran->nomor_pembayaran,
                'date' => $pembayaran->dibayar_pada->format('Y-m-d H:i'),
                'customer' => $pembayaran->transaksi->pelanggan?->nama ?? 'Pelanggan Umum',
                'method' => $this->paymentMethodLabel($pembayaran->metode),
                'account' => self::ACCOUNT_LABELS[$pembayaran->akun_tujuan],
                'amount' => (float) $pembayaran->jumlah,
                'received' => (float) $pembayaran->uang_diterima,
                'change' => (float) $pembayaran->kembalian,
                'note' => $pembayaran->transaksi->nomor_nota,
                'status' => 'Selesai',
            ]);

        $cashTotals = KasirPembayaran::query()
            ->where('user_id', $userId)
            ->select('akun_tujuan', DB::raw('SUM(jumlah) as total'))
            ->groupBy('akun_tujuan')
            ->pluck('total', 'akun_tujuan')
            ->map(fn ($total): float => (float) $total);

        return Inertia::render('KasirCepat', [
            'workshopName' => $workshopName,
            'spareparts' => $spareparts,
            'pelanggans' => Pelanggan::query()
                ->where('user_id', $userId)
                ->where('aktif', true)
                ->orderBy('nama')
                ->get(['id', 'nama', 'no_hp']),
            'transactions' => $transactions,
            'payments' => $payments,
            'cashAccounts' => collect(self::ACCOUNT_LABELS)
                ->map(fn (string $label, string $account): array => [
                    'code' => $account,
                    'label' => $label,
                    'balance' => $cashTotals->get($account, 0),
                ])
                ->values(),
        ]);
    }

    public function checkout(Request $request): RedirectResponse
    {
        $userId = $request->user()->id;
        $workshopName = $this->cashierWorkshopName($request->user()->email);
        $validated = $request->validate([
            'transaction_id' => ['nullable', 'integer'],
            'action' => ['required', Rule::in(['bayar', 'nanti'])],
            'customer_id' => [
                'nullable',
                'integer',
                Rule::exists('pelanggans', 'id')->where('user_id', $userId),
            ],
            'nomor_polisi' => ['nullable', 'string', 'max:20'],
            'discount' => ['required', 'numeric', 'min:0'],
            'use_tax' => ['required', 'boolean'],
            'items' => ['required', 'array', 'min:1'],
            'items.*.sparepart_id' => [
                'required',
                'integer',
                'distinct',
                Rule::exists('spareparts', 'id')
                    ->where('user_id', $userId)
                    ->where('aktif', true),
            ],
            'items.*.quantity' => ['required', 'numeric', 'gt:0'],
            'payment_method' => [
                'nullable',
                Rule::requiredIf($request->input('action') === 'bayar'),
                Rule::in(['qris', 'transfer', 'tunai']),
            ],
            'amount_received' => [
                Rule::requiredIf(
                    $request->input('action') === 'bayar'
                        && $request->input('payment_method') === 'tunai'
                ),
                'nullable',
                'numeric',
                'min:0',
            ],
        ]);

        $receipt = DB::transaction(function () use ($validated, $userId, $workshopName): array {
            $transaction = null;

            if (! empty($validated['transaction_id'])) {
                $transaction = KasirTransaksi::query()
                    ->where('user_id', $userId)
                    ->lockForUpdate()
                    ->findOrFail($validated['transaction_id']);

                abort_unless($transaction->status === 'belum_selesai', 409);
            }

            $items = collect($validated['items']);
            $spareparts = Sparepart::query()
                ->with('satuan')
                ->where('user_id', $userId)
                ->where('aktif', true)
                ->whereIn('id', $items->pluck('sparepart_id'))
                ->lockForUpdate()
                ->get()
                ->keyBy('id');

            if ($spareparts->count() !== $items->count()) {
                throw ValidationException::withMessages([
                    'items' => 'Salah satu sparepart sudah tidak tersedia. Muat ulang kasir dan coba lagi.',
                ]);
            }

            $lineItems = [];
            $subtotal = 0.0;

            foreach ($items as $item) {
                /** @var Sparepart $sparepart */
                $sparepart = $spareparts->get($item['sparepart_id']);
                $quantity = (float) $item['quantity'];

                if (! $sparepart->boleh_pecahan && floor($quantity) !== $quantity) {
                    throw ValidationException::withMessages([
                        'items' => "Jumlah {$sparepart->nama_sparepart} harus bilangan bulat.",
                    ]);
                }

                if ($sparepart->boleh_pecahan && round($quantity, 3) !== $quantity) {
                    throw ValidationException::withMessages([
                        'items' => "Jumlah {$sparepart->nama_sparepart} maksimal tiga angka desimal.",
                    ]);
                }

                if (
                    $validated['action'] === 'bayar'
                    && $sparepart->kelola_stok
                    && $quantity > (float) $sparepart->stok
                ) {
                    throw ValidationException::withMessages([
                        'items' => "Stok {$sparepart->nama_sparepart} tidak mencukupi.",
                    ]);
                }

                $price = (float) $sparepart->harga_jual;
                $lineSubtotal = round($price * $quantity, 2);
                $subtotal += $lineSubtotal;
                $lineItems[] = [
                    'sparepart' => $sparepart,
                    'quantity' => $quantity,
                    'price' => $price,
                    'subtotal' => $lineSubtotal,
                ];
            }

            $subtotal = round($subtotal, 2);
            $discountInput = (float) $validated['discount'];
            $discount = $discountInput <= 100
                ? round($subtotal * $discountInput / 100, 2)
                : min($discountInput, $subtotal);
            $tax = $validated['use_tax']
                ? round(($subtotal - $discount) * 0.11, 2)
                : 0;
            $total = round($subtotal - $discount + $tax, 2);

            if ($transaction === null) {
                $transaction = new KasirTransaksi([
                    'user_id' => $userId,
                ]);
            }

            $transaction->fill([
                'pelanggan_id' => $validated['customer_id'] ?? null,
                'nomor_polisi' => filled($validated['nomor_polisi'] ?? null)
                    ? strtoupper($validated['nomor_polisi'])
                    : null,
                'status' => $validated['action'] === 'bayar' ? 'lunas' : 'belum_selesai',
                'subtotal' => $subtotal,
                'diskon_input' => $discountInput,
                'kenakan_ppn' => $validated['use_tax'],
                'diskon' => $discount,
                'ppn' => $tax,
                'total' => $total,
            ]);
            $transaction->save();

            if ($transaction->nomor_nota === null) {
                $transaction->update([
                    'nomor_nota' => 'KSR-'.now()->format('Ymd').'-'.str_pad(
                        (string) $transaction->id,
                        6,
                        '0',
                        STR_PAD_LEFT
                    ),
                ]);
            }

            $transaction->items()->delete();

            foreach ($lineItems as $lineItem) {
                /** @var Sparepart $sparepart */
                $sparepart = $lineItem['sparepart'];
                $transaction->items()->create([
                    'sparepart_id' => $sparepart->id,
                    'kode_sparepart' => $sparepart->kode_sparepart,
                    'nama_sparepart' => $sparepart->nama_sparepart,
                    'satuan' => $sparepart->satuan?->nama,
                    'jumlah' => $lineItem['quantity'],
                    'harga_satuan' => $lineItem['price'],
                    'subtotal' => $lineItem['subtotal'],
                ]);
            }

            if ($validated['action'] === 'bayar') {
                $method = $validated['payment_method'];
                $received = $method === 'tunai'
                    ? (float) $validated['amount_received']
                    : $total;

                if ($received < $total) {
                    throw ValidationException::withMessages([
                        'amount_received' => 'Uang yang diterima kurang dari total pembayaran.',
                    ]);
                }

                foreach ($lineItems as $lineItem) {
                    /** @var Sparepart $sparepart */
                    $sparepart = $lineItem['sparepart'];

                    if (! $sparepart->kelola_stok) {
                        continue;
                    }

                    $stockBefore = (float) $sparepart->stok;
                    $stockAfter = round($stockBefore - $lineItem['quantity'], 3);
                    $sparepart->update(['stok' => $stockAfter]);

                    PergerakanStokSparepart::create([
                        'user_id' => $userId,
                        'sparepart_id' => $sparepart->id,
                        'jenis' => 'penjualan',
                        'jumlah_masuk' => 0,
                        'jumlah_keluar' => $lineItem['quantity'],
                        'saldo_awal' => $stockBefore,
                        'saldo_akhir' => $stockAfter,
                        'keterangan' => "Penjualan kasir {$transaction->nomor_nota}.",
                        'tanggal' => now(),
                    ]);
                }

                $payment = KasirPembayaran::create([
                    'kasir_transaksi_id' => $transaction->id,
                    'user_id' => $userId,
                    'metode' => $method,
                    'akun_tujuan' => self::CASH_ACCOUNTS[$method],
                    'jumlah' => $total,
                    'uang_diterima' => $received,
                    'kembalian' => round($received - $total, 2),
                    'dibayar_pada' => now(),
                ]);
                $payment->update([
                    'nomor_pembayaran' => 'BYR-'.now()->format('Ymd').'-'.str_pad(
                        (string) $payment->id,
                        6,
                        '0',
                        STR_PAD_LEFT
                    ),
                ]);
            }

            $transaction->load(['pelanggan', 'items', 'pembayaran']);
            $payment = $transaction->pembayaran->first();

            return [
                'transactionId' => $transaction->id,
                'workshop' => $workshopName,
                'code' => $transaction->nomor_nota,
                'date' => $transaction->created_at->format('d M Y H:i'),
                'status' => $transaction->status === 'lunas' ? 'Lunas' : 'Belum dibayar',
                'customer' => $transaction->pelanggan?->nama ?? 'Pelanggan Umum',
                'phone' => $transaction->pelanggan?->no_hp,
                'plate' => $transaction->nomor_polisi,
                'items' => $transaction->items->map(fn (KasirTransaksiItem $item): array => [
                    'name' => $item->nama_sparepart,
                    'quantity' => (float) $item->jumlah,
                    'unit' => $item->satuan,
                    'price' => (float) $item->harga_satuan,
                    'subtotal' => (float) $item->subtotal,
                ])->all(),
                'subtotal' => (float) $transaction->subtotal,
                'discount' => (float) $transaction->diskon,
                'tax' => (float) $transaction->ppn,
                'total' => (float) $transaction->total,
                'method' => $payment ? $this->paymentMethodLabel($payment->metode) : null,
                'account' => $payment ? self::ACCOUNT_LABELS[$payment->akun_tujuan] : null,
                'received' => $payment ? (float) $payment->uang_diterima : 0,
                'change' => $payment ? (float) $payment->kembalian : 0,
            ];
        });

        return redirect()
            ->route('kasir.index')
            ->with('receipt', $receipt);
    }

    private function formatTransaction(KasirTransaksi $transaksi): array
    {
        $payment = $transaksi->pembayaran->first();

        return [
            'id' => $transaksi->id,
            'code' => $transaksi->nomor_nota,
            'date' => $transaksi->created_at->format('Y-m-d H:i'),
            'customerId' => $transaksi->pelanggan_id,
            'customer' => $transaksi->pelanggan?->nama ?? 'Pelanggan Umum',
            'phone' => $transaksi->pelanggan?->no_hp,
            'plate' => $transaksi->nomor_polisi,
            'items' => $transaksi->items->map(fn (KasirTransaksiItem $item): array => [
                'id' => $item->sparepart_id,
                'name' => $item->nama_sparepart,
                'code' => $item->kode_sparepart,
                'quantity' => (float) $item->jumlah,
                'price' => (float) $item->harga_satuan,
                'subtotal' => (float) $item->subtotal,
                'unit' => $item->satuan,
                'stock' => (float) ($item->sparepart?->stok ?? 0),
                'manageStock' => (bool) ($item->sparepart?->kelola_stok ?? false),
                'allowFraction' => (bool) ($item->sparepart?->boleh_pecahan ?? false),
            ]),
            'itemCount' => $transaksi->items->count(),
            'subtotal' => (float) $transaksi->subtotal,
            'discountInput' => (float) $transaksi->diskon_input,
            'taxEnabled' => $transaksi->kenakan_ppn,
            'discount' => (float) $transaksi->diskon,
            'tax' => (float) $transaksi->ppn,
            'total' => (float) $transaksi->total,
            'status' => $transaksi->status === 'lunas' ? 'Lunas' : 'Belum selesai',
            'method' => $payment?->metode,
            'account' => $payment?->akun_tujuan,
            'methodLabel' => $payment ? $this->paymentMethodLabel($payment->metode) : null,
            'accountLabel' => $payment ? self::ACCOUNT_LABELS[$payment->akun_tujuan] : null,
            'received' => $payment ? (float) $payment->uang_diterima : 0,
            'change' => $payment ? (float) $payment->kembalian : 0,
            'unpaid' => $transaksi->status === 'lunas' ? 0 : (float) $transaksi->total,
        ];
    }

    private function paymentMethodLabel(string $method): string
    {
        return match ($method) {
            'qris' => 'QRIS',
            'transfer' => 'Transfer',
            'tunai' => 'Tunai',
        };
    }

    private function cashierWorkshopName(string $email): string
    {
        $emailName = explode('@', $email, 2)[0];

        return "Bengkel {$emailName}";
    }
}
