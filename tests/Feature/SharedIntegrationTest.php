<?php

namespace Tests\Feature;

use App\Models\Pegawai;
use Database\Seeders\KategoriPesananSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Hash;
use Tests\TestCase;

class SharedIntegrationTest extends TestCase
{
    use RefreshDatabase;

    public function test_owner_pages_can_read_shared_order_data(): void
    {
        $this->seed(KategoriPesananSeeder::class);

        $frontStaff = Pegawai::query()->create([
            'id_pegawai' => 1,
            'nama' => 'Kasir Uji',
            'username' => 'kasir-uji',
            'password_hash' => Hash::make('kata-sandi-uji'),
            'peran' => 'pegawai',
            'status_aktif' => true,
        ]);

        $owner = Pegawai::query()->create([
            'id_pegawai' => 2,
            'nama' => 'Owner Uji',
            'username' => 'owner-uji',
            'password_hash' => Hash::make('kata-sandi-uji'),
            'peran' => 'owner',
            'status_aktif' => true,
        ]);

        $created = $this->actingAs($frontStaff)
            ->withSession(['work_area' => 'front'])
            ->postJson('/depan/pesanan', [
                'id_pegawai' => 1,
                'pemesan' => ['nama' => 'Pelanggan Laporan'],
                'items' => [['id_kategori' => 'KAT-001', 'qty' => 2]],
                'metode_bayar' => 'Belum bayar',
            ])->assertCreated();

        $this->actingAs($owner)
            ->get('/owner')
            ->assertOk()
            ->assertSee('Pelanggan Laporan');

        $this->get('/owner/laporan')
            ->assertOk()
            ->assertSee('Pelanggan Laporan');

        $this->get('/owner/transaksi')
            ->assertOk()
            ->assertSee($created->json('order.id'));
    }
}
