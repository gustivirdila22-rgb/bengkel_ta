<?php

namespace Tests\Feature;

use App\Models\KategoriJasa;
use App\Models\Kendaraan;
use App\Models\Pelanggan;
use App\Models\SatuanSparepart;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\DB;
use Inertia\Testing\AssertableInertia as Assert;
use Tests\TestCase;

class TenantIsolationTest extends TestCase
{
    use RefreshDatabase;

    public function test_customer_and_vehicle_data_are_only_visible_to_their_owner(): void
    {
        $owner = User::factory()->create();
        $otherUser = User::factory()->create();

        $this->actingAs($owner)
            ->post('/pelanggan', [
                'nama' => 'Pelanggan Bengkel A',
                'tingkat_harga' => 'Umum',
                'aktif' => true,
            ])
            ->assertRedirect();

        $pelanggan = Pelanggan::query()->firstOrFail();

        $this->assertSame($owner->id, $pelanggan->user_id);

        $this->actingAs($otherUser)
            ->get('/pelanggan')
            ->assertInertia(fn (Assert $page) => $page
                ->component('Pelanggan')
                ->where('pelanggans', [])
                ->where('kendaraans', []));

        $this->actingAs($otherUser)
            ->get('/servis/tambah')
            ->assertInertia(fn (Assert $page) => $page
                ->where('pelangganList', [])
                ->where('daftarKendaraan', []));

        $this->actingAs($otherUser)
            ->get('/dashboard')
            ->assertInertia(fn (Assert $page) => $page
                ->where('workshopName', $otherUser->workshop_name));

        $this->actingAs($otherUser)
            ->put("/pelanggan/{$pelanggan->id}", [
                'nama' => 'Data diubah akun lain',
                'tingkat_harga' => 'Umum',
                'aktif' => true,
            ])
            ->assertForbidden();

        $this->actingAs($otherUser)
            ->post('/kendaraan', [
                'pelanggan_id' => $pelanggan->id,
                'nomor_polisi' => 'B 1234 XYZ',
            ])
            ->assertSessionHasErrors('pelanggan_id');
    }

    public function test_service_categories_and_services_are_scoped_to_the_authenticated_user(): void
    {
        $owner = User::factory()->create();
        $otherUser = User::factory()->create();

        $this->actingAs($owner)
            ->post('/kategori-jasa', [
                'nama' => 'Servis Mesin',
            ])
            ->assertRedirect();

        $kategoriJasa = KategoriJasa::query()->firstOrFail();
        $this->assertSame($owner->id, $kategoriJasa->user_id);

        $this->actingAs($owner)
            ->post('/jasa-servis', [
                'nama' => 'Ganti Oli',
                'kategori_jasa_id' => $kategoriJasa->id,
                'harga_standar' => 100000,
            ])
            ->assertRedirect(route('jasa-servis.index'));

        $this->actingAs($owner)
            ->get('/jasa-servis')
            ->assertInertia(fn (Assert $page) => $page
                ->where('ringkasan.total', 1)
                ->where('ringkasan.totalKategori', 1)
                ->where('ringkasan.kategoriDipakai', 1));

        $this->actingAs($otherUser)
            ->get('/jasa-servis')
            ->assertInertia(fn (Assert $page) => $page
                ->component('JasaServis')
                ->where('jasaServis', [])
                ->where('kategoriJasa', [])
                ->where('ringkasan.total', 0)
                ->where('ringkasan.totalKategori', 0));

        $this->actingAs($otherUser)
            ->post('/jasa-servis', [
                'nama' => 'Servis Mesin',
                'kategori_jasa_id' => $kategoriJasa->id,
                'harga_standar' => 100000,
            ])
            ->assertSessionHasErrors('kategori_jasa_id');

        $this->actingAs($otherUser)
            ->post('/kategori-jasa', [
                'nama' => 'Servis Mesin',
            ])
            ->assertRedirect();
    }

    public function test_app_data_pages_require_authentication(): void
    {
        foreach ([
            '/pelanggan',
            '/jasa-servis',
            '/satuan-sparepart',
            '/merk-kendaraan',
            '/kasir',
            '/servis',
            '/pembelian',
        ] as $path) {
            $this->get($path)->assertRedirect('/login');
        }
    }

    public function test_reference_data_and_vehicle_plates_are_unique_per_user(): void
    {
        $owner = User::factory()->create();
        $otherUser = User::factory()->create();

        foreach ([$owner, $otherUser] as $user) {
            $this->actingAs($user)
                ->post('/satuan-sparepart', [
                    'kode' => 'PCS',
                    'nama' => 'Pcs',
                ])
                ->assertRedirect();

            $this->post('/merk-kendaraan', [
                'nama' => 'Honda',
            ])->assertRedirect();
        }

        $this->assertDatabaseCount('satuan_spareparts', 2);
        $this->assertDatabaseCount('merk_kendaraans', 2);

        $this->actingAs($otherUser)
            ->get('/satuan-sparepart')
            ->assertInertia(fn (Assert $page) => $page
                ->has('satuan', 1));

        $this->actingAs($otherUser)
            ->get('/merk-kendaraan')
            ->assertInertia(fn (Assert $page) => $page
                ->has('merek', 1));

        $pelangganOwner = Pelanggan::create([
            'user_id' => $owner->id,
            'nama' => 'Pemilik A',
            'tingkat_harga' => 'Umum',
        ]);
        $pelangganOther = Pelanggan::create([
            'user_id' => $otherUser->id,
            'nama' => 'Pemilik B',
            'tingkat_harga' => 'Umum',
        ]);

        foreach ([[$owner, $pelangganOwner], [$otherUser, $pelangganOther]] as [$user, $pelanggan]) {
            $this->actingAs($user)
                ->post('/kendaraan', [
                    'pelanggan_id' => $pelanggan->id,
                    'nomor_polisi' => 'B 1234 XYZ',
                ])
                ->assertRedirect();
        }

        $this->assertSame(
            2,
            Kendaraan::where('nomor_polisi', 'B 1234 XYZ')->count()
        );
        $this->assertSame(
            1,
            SatuanSparepart::where('user_id', $otherUser->id)->count()
        );
    }

    public function test_sparepart_codes_can_start_from_the_same_number_for_each_user(): void
    {
        $users = [
            User::factory()->create(),
            User::factory()->create(),
        ];

        foreach ($users as $user) {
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
                    'harga_jual' => 100000,
                    'stok' => 0,
                    'kelola_stok' => true,
                    'boleh_pecahan' => false,
                ])
                ->assertRedirect(route('sparepart.index'));
        }

        $this->assertDatabaseCount('spareparts', 2);
        $this->assertSame(
            2,
            DB::table('spareparts')->where('kode_sparepart', 'SPR-0001')->count()
        );
    }
}
