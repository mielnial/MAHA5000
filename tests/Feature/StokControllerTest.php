<?php

namespace Tests\Feature;

use App\Models\Pegawai;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class StokControllerTest extends TestCase
{
    use RefreshDatabase;

    public function test_staff_can_create_update_and_delete_an_unused_catalog_item(): void
    {
        $this->signInAsBackStaff();

        $this->postJson('/belakang/stok/katalog', [
            'kode_barang' => 'BRG-011',
            'nama_barang' => 'Pewangi',
            'satuan' => 'liter',
            'stok_minimum' => 2,
        ])->assertCreated();

        $this->assertDatabaseHas('barang_stok', [
            'id_barang' => 'BRG-011',
            'kode_barang' => 'BRG-011',
            'stok_tersedia' => 0,
        ]);

        $this->patchJson('/belakang/stok/katalog/BRG-011', [
            'kode_barang' => 'BRG-012',
            'nama_barang' => 'Pewangi pakaian',
            'satuan' => 'liter',
            'stok_minimum' => 3,
        ])->assertOk();

        $this->assertDatabaseHas('barang_stok', [
            'id_barang' => 'BRG-012',
            'nama_barang' => 'Pewangi pakaian',
            'stok_minimum' => 3,
        ]);

        $this->deleteJson('/belakang/stok/katalog/BRG-012')->assertOk();

        $this->assertDatabaseMissing('barang_stok', ['id_barang' => 'BRG-012']);
    }

    public function test_staff_can_record_stock_movements_and_search_the_history(): void
    {
        $staff = $this->signInAsBackStaff();
        $otherStaff = Pegawai::query()->create([
            'id_pegawai' => 2,
            'nama' => 'Pegawai Lain',
            'username' => 'pegawai_lain',
            'password_hash' => 'password-hash-test',
            'peran' => 'pegawai',
            'status_aktif' => true,
        ]);
        $this->createItem();

        $this->postJson('/belakang/stok/barang-masuk', [
            'penerimaan' => [
                'tanggal' => '2026-12-14',
                // A forged client ID must not override the authenticated staff member.
                'id_pegawai' => $otherStaff->id_pegawai,
                'items' => [[
                    'id_barang' => 'BRG-001',
                    'jumlah' => 4,
                    'harga_per_unit' => 2000,
                ]],
            ],
        ])->assertOk();

        $this->assertDatabaseHas('penerimaan_stok', [
            'id_pegawai' => $staff->id_pegawai,
        ]);

        $this->postJson('/belakang/stok/barang-keluar', [
            'pengeluaran' => [
                'tanggal' => '2026-12-14',
                'id_pegawai' => $otherStaff->id_pegawai,
                'items' => [[
                    'id_barang' => 'BRG-001',
                    'jumlah_pengambilan' => 1,
                ]],
            ],
        ])->assertOk();

        $this->assertDatabaseHas('pengeluaran_stok', [
            'id_pegawai' => $staff->id_pegawai,
        ]);

        $this->assertDatabaseHas('barang_stok', [
            'id_barang' => 'BRG-001',
            'stok_tersedia' => 3,
        ]);

        $this->getJson('/belakang/stok/riwayat?q=Deterjen&jenis=keluar&dari=2026-12-14&sampai=2026-12-14')
            ->assertOk()
            ->assertJsonPath('total', 1)
            ->assertJsonPath('data.0.jenis', 'keluar')
            ->assertJsonPath('data.0.nama_barang', 'Deterjen')
            ->assertJsonPath('data.0.nama_pegawai', 'Staf Belakang');

        $this->getJson('/belakang/stok/riwayat?jenis=masuk')
            ->assertOk()
            ->assertJsonPath('total', 1)
            ->assertJsonPath('data.0.harga_per_unit', 2000);
    }

    public function test_owner_cannot_access_staff_stock_catalog(): void
    {
        $owner = Pegawai::query()->create([
            'id_pegawai' => 2,
            'nama' => 'Pemilik',
            'username' => 'pemilik',
            'password_hash' => 'password-hash-test',
            'peran' => 'owner',
            'status_aktif' => true,
        ]);

        $this->actingAs($owner)
            ->withSession(['work_area' => 'back'])
            ->postJson('/belakang/stok/katalog', [
                'kode_barang' => 'BRG-011',
                'nama_barang' => 'Pewangi',
                'satuan' => 'liter',
                'stok_minimum' => 2,
            ])
            ->assertForbidden();

        $this->assertDatabaseCount('barang_stok', 0);
    }

    public function test_stock_cannot_be_deleted_after_a_movement(): void
    {
        $staff = $this->signInAsBackStaff();
        $this->createItem();

        $this->postJson('/belakang/stok/barang-masuk', [
            'penerimaan' => [
                'tanggal' => '2026-12-14',
                'id_pegawai' => $staff->id_pegawai,
                'items' => [[
                    'id_barang' => 'BRG-001',
                    'jumlah' => 2,
                    'harga_per_unit' => 2000,
                ]],
            ],
        ])->assertOk();

        $this->deleteJson('/belakang/stok/katalog/BRG-001')
            ->assertConflict()
            ->assertJsonPath('message', 'Barang tidak dapat dihapus karena stoknya masih ada atau sudah memiliki riwayat transaksi.');

        $this->assertDatabaseHas('barang_stok', ['id_barang' => 'BRG-001']);
    }

    public function test_stock_cannot_be_reduced_below_zero(): void
    {
        $staff = $this->signInAsBackStaff();
        $this->createItem();

        $this->postJson('/belakang/stok/barang-keluar', [
            'pengeluaran' => [
                'tanggal' => '2026-12-14',
                'id_pegawai' => $staff->id_pegawai,
                'items' => [[
                    'id_barang' => 'BRG-001',
                    'jumlah_pengambilan' => 1,
                ]],
            ],
        ])->assertUnprocessable()
            ->assertJsonValidationErrors(['pengeluaran.items']);

        $this->assertDatabaseHas('barang_stok', [
            'id_barang' => 'BRG-001',
            'stok_tersedia' => 0,
        ]);
        $this->assertDatabaseCount('pengeluaran_stok', 0);
    }

    private function signInAsBackStaff(): Pegawai
    {
        $staff = Pegawai::query()->create([
            'id_pegawai' => 1,
            'nama' => 'Staf Belakang',
            'username' => 'stafbelakang',
            'password_hash' => 'password-hash-test',
            'peran' => 'pegawai',
            'status_aktif' => true,
        ]);

        $this->actingAs($staff)->withSession(['work_area' => 'back']);

        return $staff;
    }

    private function createItem(): void
    {
        $this->postJson('/belakang/stok/katalog', [
            'kode_barang' => 'BRG-001',
            'nama_barang' => 'Deterjen',
            'satuan' => 'liter',
            'stok_minimum' => 1,
        ])->assertCreated();
    }
}
