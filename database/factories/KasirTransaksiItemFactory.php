<?php

namespace Database\Factories;

use App\Models\KasirTransaksi;
use App\Models\KasirTransaksiItem;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends Factory<KasirTransaksiItem>
 */
class KasirTransaksiItemFactory extends Factory
{
    /**
     * Define the model's default state.
     *
     * @return array<string, mixed>
     */
    public function definition(): array
    {
        return [
            'kasir_transaksi_id' => KasirTransaksi::factory(),
            'nama_sparepart' => fake()->words(2, true),
            'jumlah' => 1,
            'harga_satuan' => 100000,
            'subtotal' => 100000,
        ];
    }
}
