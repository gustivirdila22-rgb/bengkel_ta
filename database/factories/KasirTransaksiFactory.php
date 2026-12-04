<?php

namespace Database\Factories;

use App\Models\KasirTransaksi;
use App\Models\User;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends Factory<KasirTransaksi>
 */
class KasirTransaksiFactory extends Factory
{
    /**
     * Define the model's default state.
     *
     * @return array<string, mixed>
     */
    public function definition(): array
    {
        return [
            'user_id' => User::factory(),
            'nomor_nota' => fake()->unique()->bothify('KSR-########'),
            'status' => 'belum_selesai',
            'subtotal' => 100000,
            'diskon_input' => 0,
            'diskon' => 0,
            'ppn' => 0,
            'total' => 100000,
        ];
    }
}
