<?php

namespace Tests\Feature;

use App\Models\Kendaraan;
use App\Models\Pelanggan;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class PelangganDeletionTest extends TestCase
{
    use RefreshDatabase;

    public function test_customer_without_vehicles_can_be_deleted(): void
    {
        $user = User::factory()->create();
        $pelanggan = Pelanggan::create([
            'user_id' => $user->id,
            'nama' => 'Pelanggan Tanpa Kendaraan',
            'tingkat_harga' => 'Umum',
            'aktif' => true,
        ]);

        $this->actingAs($user)
            ->from('/pelanggan')
            ->delete('/pelanggan/'.$pelanggan->id)
            ->assertRedirect('/pelanggan');

        $this->assertDatabaseMissing('pelanggans', [
            'id' => $pelanggan->id,
        ]);
    }

    public function test_customer_with_vehicles_cannot_be_deleted(): void
    {
        $user = User::factory()->create();
        $pelanggan = Pelanggan::create([
            'user_id' => $user->id,
            'nama' => 'Pelanggan Dengan Kendaraan',
            'tingkat_harga' => 'Umum',
            'aktif' => true,
        ]);

        Kendaraan::create([
            'user_id' => $user->id,
            'pelanggan_id' => $pelanggan->id,
            'nomor_polisi' => 'B 1234 XYZ',
        ]);

        $this->actingAs($user)
            ->from('/pelanggan')
            ->delete('/pelanggan/'.$pelanggan->id)
            ->assertRedirect('/pelanggan')
            ->assertSessionHasErrors('delete');

        $this->assertDatabaseHas('pelanggans', [
            'id' => $pelanggan->id,
        ]);
    }
}
