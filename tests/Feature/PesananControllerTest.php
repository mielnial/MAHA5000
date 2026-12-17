<?php

namespace Tests\Feature;

use App\Models\Pegawai;
use Database\Seeders\KategoriPesananSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class PesananControllerTest extends TestCase
{
    use RefreshDatabase;

    private function seedPegawaiAktif(): Pegawai
    {
        $pegawai = Pegawai::query()->create([
            'id_pegawai' => 1,
            'nama' => 'Teh Rina',
            'username' => 'tehrina',
            'password_hash' => 'secret',
            'peran' => 'pegawai',
            'status_aktif' => true,
        ]);

        $this->actingAs($pegawai)
            ->withSession(['work_area' => 'front']);

        return $pegawai;
    }

    public function test_can_fetch_front_order_data(): void
    {
        $this->seed(KategoriPesananSeeder::class);
        $this->seedPegawaiAktif();

        $response = $this->getJson('/depan/pesanan/data');

        $response->assertOk()
            ->assertJsonPath('employeeId', 1)
            ->assertJsonCount(20, 'categories')
            ->assertJsonCount(0, 'orders');
    }

    public function test_can_store_order_and_customer_then_update_payment_and_status(): void
    {
        $this->seed(KategoriPesananSeeder::class);
        $this->seedPegawaiAktif();

        $create = $this->postJson('/depan/pesanan', [
            'id_pegawai' => 1,
            'pemesan' => [
                'nama' => 'Nadia Putri',
                'no_hp' => '081234567890',
            ],
            'items' => [
                ['id_kategori' => 'KAT-001', 'qty' => 3],
                ['id_kategori' => 'KAT-009', 'qty' => 1],
            ],
            'metode_bayar' => 'Belum bayar',
            'catatan' => 'Pisahkan baju putih',
        ]);

        $create->assertCreated()
            ->assertJsonPath('order.name', 'Nadia Putri')
            ->assertJsonPath('order.total', 41000)
            ->assertJsonPath('order.paid', 0)
            ->assertJsonPath('order.paymentStatus', 'Belum lunas')
            ->assertJsonPath('order.status', 'Baru Masuk')
            ->assertJsonPath('order.note', 'Pisahkan baju putih');

        $orderId = $create->json('order.id');

        $this->assertDatabaseHas('pemesan', [
            'nama' => 'Nadia Putri',
            'no_hp' => '081234567890',
        ]);

        $this->assertDatabaseHas('pesanan', [
            'id_pesanan' => $orderId,
            'id_kategori' => 'KAT-001',
            'metode_bayar' => 'Belum bayar',
            'status_pembayaran' => 'Belum lunas',
            'status_pesanan' => 'Baru Masuk',
            'total' => 41000,
        ]);

        // Tidak boleh ditandai Sudah Diambil jika belum lunas
        $this->patchJson("/depan/pesanan/{$orderId}/status", [
            'status_pesanan' => 'Sudah Diambil',
        ])->assertUnprocessable();

        // Lunasi pembayaran
        $this->patchJson("/depan/pesanan/{$orderId}/pembayaran", [
            'metode_bayar' => 'QRIS',
            'jumlah_bayar' => 41000,
        ])->assertOk()
            ->assertJsonPath('order.method', 'QRIS')
            ->assertJsonPath('order.paymentStatus', 'Lunas')
            ->assertJsonPath('order.paid', 41000);

        // Sekarang boleh ditandai Sudah Diambil
        $this->patchJson("/depan/pesanan/{$orderId}/status", [
            'status_pesanan' => 'Sudah Diambil',
        ])->assertOk()
            ->assertJsonPath('order.status', 'Sudah Diambil');
    }

    public function test_back_operations_returns_every_service_for_a_multi_item_order(): void
    {
        $this->seed(KategoriPesananSeeder::class);
        $this->seedPegawaiAktif();

        $created = $this->postJson('/depan/pesanan', [
            'id_pegawai' => 1,
            'pemesan' => ['nama' => 'Pelanggan Multi Layanan'],
            'items' => [
                ['id_kategori' => 'KAT-001', 'qty' => 2],
                ['id_kategori' => 'KAT-009', 'qty' => 1],
            ],
            'metode_bayar' => 'Belum bayar',
        ])->assertCreated();

        $orderId = $created->json('order.id');

        $this->withSession(['work_area' => 'back'])
            ->getJson('/belakang/operasional/data')
            ->assertOk()
            ->assertJsonPath('orders.0.id', $orderId)
            ->assertJsonCount(2, 'orders.0.items')
            ->assertJsonPath('orders.0.items.0.service', 'Cuci Siap Pakai 2-3 Hari')
            ->assertJsonPath('orders.0.items.1.service', 'Bantal / Guling');
    }

    public function test_back_status_update_is_visible_to_front_staff(): void
    {
        $this->seed(KategoriPesananSeeder::class);
        $this->seedPegawaiAktif();

        $created = $this->postJson('/depan/pesanan', [
            'id_pegawai' => 1,
            'pemesan' => ['nama' => 'Pelanggan Serah Terima'],
            'items' => [['id_kategori' => 'KAT-001', 'qty' => 2]],
            'metode_bayar' => 'Belum bayar',
        ])->assertCreated();

        $orderId = $created->json('order.id');

        $this->withSession(['work_area' => 'back'])
            ->patchJson("/belakang/pesanan/{$orderId}/status", ['status' => 'Siap Diambil'])
            ->assertOk()
            ->assertJsonPath('status', 'Siap Diambil');

        $this->withSession(['work_area' => 'front'])
            ->getJson('/depan/pesanan/data')
            ->assertOk()
            ->assertJsonPath('orders.0.id', $orderId)
            ->assertJsonPath('orders.0.status', 'Siap Diambil');
    }

    public function test_validates_minimum_kg_and_overpayment(): void
    {
        $this->seed(KategoriPesananSeeder::class);
        $this->seedPegawaiAktif();

        $this->postJson('/depan/pesanan', [
            'id_pegawai' => 1,
            'pemesan' => ['nama' => 'Budi'],
            'items' => [['id_kategori' => 'KAT-001', 'qty' => 1]],
            'metode_bayar' => 'Tunai',
        ])->assertUnprocessable()
            ->assertJsonValidationErrors(['items.0.qty']);

        $this->postJson('/depan/pesanan', [
            'id_pegawai' => 1,
            'pemesan' => ['nama' => 'Budi'],
            'items' => [['id_kategori' => 'KAT-001', 'qty' => 2]],
            'metode_bayar' => 'Tunai',
            'jumlah_bayar' => 50000,
        ])->assertUnprocessable()
            ->assertJsonValidationErrors(['jumlah_bayar']);
    }
}
