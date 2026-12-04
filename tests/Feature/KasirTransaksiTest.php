<?php

namespace Tests\Feature;

use App\Models\KasirTransaksi;
use App\Models\SatuanSparepart;
use App\Models\Sparepart;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Inertia\Testing\AssertableInertia as Assert;
use Tests\TestCase;

class KasirTransaksiTest extends TestCase
{
    use RefreshDatabase;

    public function test_cashier_lists_only_the_authenticated_workshops_spareparts(): void
    {
        $owner = User::factory()->create([
            'email' => 'bengkeljaya@example.test',
            'workshop_name' => 'Nama Bengkel Tersimpan',
        ]);
        $otherUser = User::factory()->create();
        $this->createSparepart($owner);
        $this->createSparepart($otherUser);

        $this->actingAs($owner)
            ->get('/kasir')
            ->assertInertia(fn (Assert $page) => $page
                ->component('KasirCepat')
                ->where('workshopName', 'Bengkel bengkeljaya')
                ->has('spareparts', 1)
                ->where('spareparts.0.name', 'Filter Oli'));

        $this->actingAs($otherUser)
            ->get('/kasir')
            ->assertInertia(fn (Assert $page) => $page
                ->component('KasirCepat')
                ->has('spareparts', 1)
                ->where('spareparts.0.name', 'Filter Oli'));
    }

    public function test_paid_cash_checkout_records_cash_change_and_stock_movement(): void
    {
        $user = User::factory()->create();
        $sparepart = $this->createSparepart($user);

        $this->actingAs($user)
            ->post('/kasir/checkout', [
                'action' => 'bayar',
                'items' => [['sparepart_id' => $sparepart->id, 'quantity' => 2]],
                'discount' => 0,
                'use_tax' => false,
                'payment_method' => 'tunai',
                'amount_received' => 250000,
            ])
            ->assertRedirect(route('kasir.index'))
            ->assertSessionHas('receipt', fn (array $receipt): bool => $receipt['status'] === 'Lunas'
                && (float) $receipt['change'] === 50000.0);

        $transaction = KasirTransaksi::query()->firstOrFail();
        $this->assertSame('lunas', $transaction->status);
        $this->assertSame(200000.0, (float) $transaction->total);

        $this->assertDatabaseHas('kasir_pembayarans', [
            'kasir_transaksi_id' => $transaction->id,
            'metode' => 'tunai',
            'akun_tujuan' => 'kas_bengkel',
            'jumlah' => 200000,
            'uang_diterima' => 250000,
            'kembalian' => 50000,
        ]);
        $this->assertDatabaseHas('spareparts', [
            'id' => $sparepart->id,
            'stok' => 3,
        ]);
        $this->assertDatabaseHas('pergerakan_stok_spareparts', [
            'sparepart_id' => $sparepart->id,
            'jenis' => 'penjualan',
            'jumlah_keluar' => 2,
            'saldo_awal' => 5,
            'saldo_akhir' => 3,
        ]);
    }

    public function test_pay_later_creates_an_unfinished_note_without_reducing_stock_then_can_be_paid_by_transfer(): void
    {
        $user = User::factory()->create();
        $sparepart = $this->createSparepart($user);
        $payload = [
            'action' => 'nanti',
            'items' => [['sparepart_id' => $sparepart->id, 'quantity' => 2]],
            'discount' => 0,
            'use_tax' => false,
        ];

        $this->actingAs($user)
            ->post('/kasir/checkout', $payload)
            ->assertRedirect(route('kasir.index'))
            ->assertSessionHas('receipt', fn (array $receipt): bool => $receipt['status'] === 'Belum dibayar');

        $transaction = KasirTransaksi::query()->firstOrFail();
        $this->assertSame('belum_selesai', $transaction->status);
        $this->assertSame(5.0, (float) $sparepart->fresh()->stok);
        $this->assertDatabaseCount('pergerakan_stok_spareparts', 0);
        $this->assertDatabaseCount('kasir_pembayarans', 0);

        $this->actingAs($user)
            ->post('/kasir/checkout', [
                ...$payload,
                'transaction_id' => $transaction->id,
                'action' => 'bayar',
                'payment_method' => 'transfer',
            ])
            ->assertRedirect(route('kasir.index'));

        $this->assertSame('lunas', $transaction->fresh()->status);
        $this->assertSame(3.0, (float) $sparepart->fresh()->stok);
        $this->assertDatabaseHas('kasir_pembayarans', [
            'kasir_transaksi_id' => $transaction->id,
            'metode' => 'transfer',
            'akun_tujuan' => 'bank_operasional',
            'jumlah' => 200000,
        ]);
    }

    public function test_qris_payment_is_recorded_in_the_workshop_qris_account(): void
    {
        $user = User::factory()->create();
        $sparepart = $this->createSparepart($user);

        $this->actingAs($user)
            ->post('/kasir/checkout', [
                'action' => 'bayar',
                'items' => [['sparepart_id' => $sparepart->id, 'quantity' => 1]],
                'discount' => 0,
                'use_tax' => false,
                'payment_method' => 'qris',
            ])
            ->assertRedirect(route('kasir.index'));

        $this->assertDatabaseHas('kasir_pembayarans', [
            'metode' => 'qris',
            'akun_tujuan' => 'qris_bengkel',
            'jumlah' => 100000,
            'uang_diterima' => 100000,
        ]);

        $this->actingAs($user)
            ->get('/dashboard')
            ->assertInertia(fn (Assert $page) => $page
                ->where('kasirAccounts.0.label', 'QRIS Bengkel')
                ->where('kasirAccounts.0.amount', 100000));
    }

    public function test_checkout_rejects_underpayment_and_spareparts_owned_by_another_workshop(): void
    {
        $owner = User::factory()->create();
        $otherUser = User::factory()->create();
        $sparepart = $this->createSparepart($owner);

        $this->actingAs($owner)
            ->post('/kasir/checkout', [
                'action' => 'bayar',
                'items' => [['sparepart_id' => $sparepart->id, 'quantity' => 2]],
                'discount' => 0,
                'use_tax' => false,
                'payment_method' => 'tunai',
                'amount_received' => 199999,
            ])
            ->assertSessionHasErrors('amount_received');

        $this->assertDatabaseCount('kasir_transaksis', 0);
        $this->assertSame(5.0, (float) $sparepart->fresh()->stok);

        $this->actingAs($otherUser)
            ->post('/kasir/checkout', [
                'action' => 'bayar',
                'items' => [['sparepart_id' => $sparepart->id, 'quantity' => 1]],
                'discount' => 0,
                'use_tax' => false,
                'payment_method' => 'qris',
            ])
            ->assertSessionHasErrors('items.0.sparepart_id');

        $this->assertDatabaseCount('kasir_transaksis', 0);
        $this->assertDatabaseCount('kasir_pembayarans', 0);
    }

    private function createSparepart(User $user): Sparepart
    {
        $satuan = SatuanSparepart::create([
            'user_id' => $user->id,
            'kode' => 'PCS',
            'nama' => 'pcs',
            'aktif' => true,
        ]);

        return Sparepart::create([
            'user_id' => $user->id,
            'kode_sparepart' => 'SPR-0001',
            'nama_sparepart' => 'Filter Oli',
            'satuan_sparepart_id' => $satuan->id,
            'stok' => 5,
            'stok_minimum' => 1,
            'harga_beli' => 50000,
            'harga_jual' => 100000,
            'kelola_stok' => true,
            'boleh_pecahan' => false,
            'aktif' => true,
        ]);
    }
}
