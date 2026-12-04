<?php

namespace Database\Factories;

use App\Models\KasirPembayaran;
use App\Models\KasirTransaksi;
use App\Models\User;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends Factory<KasirPembayaran>
 */
class KasirPembayaranFactory extends Factory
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
            'user_id' => User::factory(),
            'nomor_pembayaran' => fake()->unique()->bothify('BYR-########'),
            'metode' => 'tunai',
            'akun_tujuan' => 'kas_bengkel',
            'jumlah' => 100000,
            'uang_diterima' => 100000,
            'kembalian' => 0,
            'dibayar_pada' => now(),
        ];
    }
}
