<?php

namespace Tests\Feature;

use App\Models\SatuanSparepart;
use App\Models\Sparepart;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Inertia\Testing\AssertableInertia as Assert;
use Tests\TestCase;

class SparepartPageTest extends TestCase
{
    use RefreshDatabase;

    public function test_sparepart_route_renders_the_existing_page_component(): void
    {
        $this->actingAs(User::factory()->create())
            ->get('/sparepart')
            ->assertInertia(fn (Assert $page) => $page
                ->component('Sparepart')
                ->has('pergerakanStok'));
    }

    public function test_stock_within_five_above_minimum_is_counted_as_low(): void
    {
        $user = User::factory()->create();
        $satuan = SatuanSparepart::create([
            'user_id' => $user->id,
            'kode' => 'PCS',
            'nama' => 'pcs',
            'aktif' => true,
        ]);

        foreach ([
            ['kode_sparepart' => 'SPR-0001', 'stok' => 10],
            ['kode_sparepart' => 'SPR-0002', 'stok' => 11],
            ['kode_sparepart' => 'SPR-0003', 'stok' => 0],
        ] as $sparepart) {
            Sparepart::create([
                ...$sparepart,
                'user_id' => $user->id,
                'nama_sparepart' => $sparepart['kode_sparepart'],
                'satuan_sparepart_id' => $satuan->id,
                'stok_minimum' => 5,
                'harga_jual' => 1000,
                'kelola_stok' => true,
                'boleh_pecahan' => false,
                'aktif' => true,
            ]);
        }

        $this->actingAs($user)
            ->get('/sparepart')
            ->assertInertia(fn (Assert $page) => $page
                ->where('ringkasan.stokMenipis', 1));
    }

    public function test_creating_sparepart_records_its_initial_stock_movement(): void
    {
        $user = User::factory()->create();
        $satuan = SatuanSparepart::create([
            'user_id' => $user->id,
            'kode' => 'PCS',
            'nama' => 'pcs',
            'aktif' => true,
        ]);

        $this->actingAs($user)
            ->post('/sparepart', [
                'nama_sparepart' => 'Kampas Rem',
                'satuan_sparepart_id' => $satuan->id,
                'harga_jual' => 150000,
                'stok' => 3,
                'stok_minimum' => 1,
                'kelola_stok' => true,
                'boleh_pecahan' => false,
            ])
            ->assertRedirect(route('sparepart.index'));

        $this->assertDatabaseHas('pergerakan_stok_spareparts', [
            'user_id' => $user->id,
            'jenis' => 'stok_awal',
            'jumlah_masuk' => 3,
            'jumlah_keluar' => 0,
            'saldo_awal' => 0,
            'saldo_akhir' => 3,
        ]);
    }

    public function test_owner_can_update_sparepart_and_stock_movement(): void
    {
        $user = User::factory()->create();
        $satuan = SatuanSparepart::create([
            'user_id' => $user->id,
            'kode' => 'PCS',
            'nama' => 'pcs',
            'aktif' => true,
        ]);

        $this->actingAs($user)
            ->post('/sparepart', [
                'nama_sparepart' => 'Kampas Rem',
                'satuan_sparepart_id' => $satuan->id,
                'harga_jual' => 150000,
                'stok' => 3,
                'stok_minimum' => 1,
                'kelola_stok' => true,
                'boleh_pecahan' => false,
            ]);

        $sparepart = Sparepart::query()->firstOrFail();

        $this->put("/sparepart/{$sparepart->id}", [
            'nama_sparepart' => 'Kampas Rem Premium',
            'satuan_sparepart_id' => $satuan->id,
            'harga_jual' => 175000,
            'stok' => 5,
            'stok_minimum' => 2,
            'kelola_stok' => true,
            'boleh_pecahan' => false,
        ])
            ->assertRedirect(route('sparepart.index'));

        $this->assertDatabaseHas('spareparts', [
            'id' => $sparepart->id,
            'nama_sparepart' => 'Kampas Rem Premium',
            'harga_jual' => 175000,
            'stok' => 5,
            'stok_minimum' => 2,
        ]);

        $this->assertDatabaseHas('pergerakan_stok_spareparts', [
            'sparepart_id' => $sparepart->id,
            'jenis' => 'penyesuaian',
            'jumlah_masuk' => 2,
            'jumlah_keluar' => 0,
            'saldo_awal' => 3,
            'saldo_akhir' => 5,
        ]);
    }

    public function test_sparepart_edit_page_loads_only_for_its_owner(): void
    {
        $owner = User::factory()->create();
        $otherUser = User::factory()->create();
        $satuan = SatuanSparepart::create([
            'user_id' => $owner->id,
            'kode' => 'PCS',
            'nama' => 'pcs',
            'aktif' => true,
        ]);

        $this->actingAs($owner)
            ->post('/sparepart', [
                'nama_sparepart' => 'Filter Oli',
                'satuan_sparepart_id' => $satuan->id,
                'harga_jual' => 50000,
                'stok' => 0,
                'kelola_stok' => true,
                'boleh_pecahan' => false,
            ]);

        $sparepart = Sparepart::query()->firstOrFail();

        $this->actingAs($owner)
            ->get("/sparepart/{$sparepart->id}/edit")
            ->assertInertia(fn (Assert $page) => $page
                ->component('Sparepart/Create')
                ->where('sparepart.id', $sparepart->id)
                ->where('sparepart.nama_sparepart', 'Filter Oli'));

        $this->actingAs($otherUser)
            ->get("/sparepart/{$sparepart->id}/edit")
            ->assertForbidden();
    }

    public function test_owner_can_delete_sparepart_and_its_stock_history(): void
    {
        $user = User::factory()->create();
        $satuan = SatuanSparepart::create([
            'user_id' => $user->id,
            'kode' => 'PCS',
            'nama' => 'pcs',
            'aktif' => true,
        ]);

        $this->actingAs($user)
            ->post('/sparepart', [
                'nama_sparepart' => 'Busi',
                'satuan_sparepart_id' => $satuan->id,
                'harga_jual' => 25000,
                'stok' => 2,
                'kelola_stok' => true,
                'boleh_pecahan' => false,
            ]);

        $sparepart = Sparepart::query()->firstOrFail();

        $this->delete("/sparepart/{$sparepart->id}")
            ->assertRedirect(route('sparepart.index'));

        $this->assertDatabaseMissing('spareparts', [
            'id' => $sparepart->id,
        ]);
        $this->assertDatabaseMissing('pergerakan_stok_spareparts', [
            'sparepart_id' => $sparepart->id,
        ]);
    }
}
