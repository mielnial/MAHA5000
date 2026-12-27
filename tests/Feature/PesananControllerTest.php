<?php

namespace Tests\Feature;

use App\Models\Pegawai;
use Database\Seeders\KategoriPesananSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Carbon;
use Tests\TestCase;

class PesananControllerTest extends TestCase
{
    use RefreshDatabase;

    private function seedPegawaiAktif(): Pegawai
    {
        Pegawai::query()->create([
            'id_pegawai' => 1,
            'nama' => 'Owner Larisma',
            'username' => 'owner',
            'password_hash' => 'secret',
            'peran' => 'owner',
            'status_aktif' => true,
        ]);

        $pegawai = Pegawai::query()->create([
            'id_pegawai' => 2,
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
            ->assertJsonPath('employeeId', 2)
            ->assertJsonPath('workHours.start', 7)
            ->assertJsonPath('workHours.end', 20)
            ->assertJsonCount(20, 'categories')
            ->assertJsonCount(0, 'orders');
    }

    public function test_can_store_order_and_customer_then_update_payment_and_status(): void
    {
        $this->seed(KategoriPesananSeeder::class);
        $this->seedPegawaiAktif();

        // Meskipun client mencoba mengirim id_pegawai=1 (Owner), server wajib mencatat pegawai login (2)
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
            ->assertJsonPath('order.employeeId', 2)
            ->assertJsonPath('order.total', 41000)
            ->assertJsonPath('order.paid', 0)
            ->assertJsonPath('order.paymentStatus', 'Belum lunas')
            ->assertJsonPath('order.status', 'Baru Masuk')
            ->assertJsonPath('order.estimatedHours', 72)
            ->assertJsonPath('order.estimatedLabel', '3 hari')
            ->assertJsonPath('order.note', 'Pisahkan baju putih');

        $orderId = $create->json('order.id');

        $this->assertDatabaseHas('pemesan', [
            'nama' => 'Nadia Putri',
            'no_hp' => '081234567890',
        ]);

        $this->assertDatabaseHas('pesanan', [
            'id_pesanan' => $orderId,
            'id_pegawai' => 2,
            'id_kategori' => 'KAT-001',
            'metode_bayar' => 'Belum bayar',
            'status_pembayaran' => 'Belum lunas',
            'status_pesanan' => 'Baru Masuk',
            'total' => 41000,
        ]);

        // Tidak boleh lompat dari Baru Masuk langsung ke Sudah Diambil atau Siap Diambil
        $this->patchJson("/depan/pesanan/{$orderId}/status", [
            'status_pesanan' => 'Sudah Diambil',
        ])->assertUnprocessable();

        $this->patchJson("/depan/pesanan/{$orderId}/status", [
            'status_pesanan' => 'Siap Diambil',
        ])->assertUnprocessable();

        // Lunasi pembayaran, tetapi status masih Baru Masuk -> tetap tidak boleh langsung Sudah Diambil
        $this->patchJson("/depan/pesanan/{$orderId}/pembayaran", [
            'metode_bayar' => 'QRIS',
            'jumlah_bayar' => 41000,
        ])->assertOk()
            ->assertJsonPath('order.method', 'QRIS')
            ->assertJsonPath('order.paymentStatus', 'Lunas')
            ->assertJsonPath('order.paid', 41000);

        $this->patchJson("/depan/pesanan/{$orderId}/status", [
            'status_pesanan' => 'Sudah Diambil',
        ])->assertUnprocessable();

        // Simulasikan Pegawai Belakang menyelesaikan proses hingga Siap Diambil
        \App\Models\role\pegawaidepan\Pesanan::query()
            ->whereKey($orderId)
            ->update(['status_pesanan' => 'Siap Diambil']);

        // Sekarang boleh ditandai Sudah Diambil oleh Pegawai Depan
        $this->patchJson("/depan/pesanan/{$orderId}/status", [
            'status_pesanan' => 'Sudah Diambil',
        ])->assertOk()
            ->assertJsonPath('order.status', 'Sudah Diambil');

        // Status yang sudah diambil bersifat final dan tidak boleh dikembalikan ke Siap Diambil
        $this->patchJson("/depan/pesanan/{$orderId}/status", [
            'status_pesanan' => 'Siap Diambil',
        ])->assertUnprocessable()
            ->assertJsonValidationErrors(['status_pesanan']);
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

    public function test_estimated_done_respects_working_hours(): void
    {
        $this->seed(KategoriPesananSeeder::class);
        $this->seedPegawaiAktif();

        $cases = [
            ['2026-12-27 18:00:00', 'KAT-004', '2026-12-28', '28 Des 2026 · 09.00'],
            ['2026-12-27 15:00:00', 'KAT-003', '2026-12-28', '28 Des 2026 · 10.00'],
            ['2026-12-27 16:00:00', 'KAT-004', '2026-12-27', '27 Des 2026 · 20.00'],
            ['2026-12-27 16:01:00', 'KAT-004', '2026-12-28', '28 Des 2026 · 07.01'],
            ['2026-12-27 05:30:00', 'KAT-004', '2026-12-27', '27 Des 2026 · 11.00'],
            ['2026-12-27 21:30:00', 'KAT-004', '2026-12-28', '28 Des 2026 · 11.00'],
            ['2026-12-27 14:30:00', 'KAT-002', '2026-12-28', '28 Des 2026 · 14.30'],
            ['2026-12-27 21:00:00', 'KAT-002', '2026-12-29', '29 Des 2026 · 07.00'],
            ['2026-12-27 06:00:00', 'KAT-002', '2026-12-28', '28 Des 2026 · 07.00'],
        ];

        try {
            foreach ($cases as [$enteredAt, $categoryId, $expectedIso, $expectedFormatted]) {
                Carbon::setTestNow(Carbon::parse($enteredAt, 'Asia/Jakarta'));

                $response = $this->postJson('/depan/pesanan', [
                    'pemesan' => ['nama' => 'Pelanggan Jam Kerja'],
                    'items' => [['id_kategori' => $categoryId, 'qty' => 2]],
                    'metode_bayar' => 'Belum bayar',
                ]);

                $response->assertCreated()
                    ->assertJsonPath('order.estimatedDoneISO', $expectedIso)
                    ->assertJsonPath('order.estimatedDone', $expectedFormatted);
            }

            Carbon::setTestNow(Carbon::parse('2026-12-27 18:00:00', 'Asia/Jakarta'));

            $mixed = $this->postJson('/depan/pesanan', [
                'pemesan' => ['nama' => 'Pelanggan Campuran'],
                'items' => [
                    ['id_kategori' => 'KAT-004', 'qty' => 2],
                    ['id_kategori' => 'KAT-002', 'qty' => 2],
                ],
                'metode_bayar' => 'Belum bayar',
            ]);

            $mixed->assertCreated()
                ->assertJsonPath('order.hasMixedEstimates', true)
                ->assertJsonPath('order.items.0.estimatedDone', '28 Des 2026 · 09.00')
                ->assertJsonPath('order.items.1.estimatedDone', '28 Des 2026 · 18.00')
                ->assertJsonPath('order.estimatedDoneISO', '2026-12-28')
                ->assertJsonPath('order.estimatedDone', '28 Des 2026 · 18.00');
        } finally {
            Carbon::setTestNow();
        }
    }
}
