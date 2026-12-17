<?php

namespace Tests\Feature;

use App\Models\Pegawai;
use Database\Seeders\KategoriPesananSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\DB;
use Tests\TestCase;

class BackupControllerTest extends TestCase
{
    use RefreshDatabase;

    private function signInFront(): Pegawai
    {
        $pegawai = Pegawai::query()->create([
            'id_pegawai' => 1,
            'nama' => 'Teh Rina',
            'username' => 'tehrina',
            'password_hash' => 'not-used-in-this-test',
            'peran' => 'pegawai',
            'status_aktif' => true,
        ]);

        $this->actingAs($pegawai)
            ->withSession(['work_area' => 'front', 'employee_id' => $pegawai->id_pegawai]);

        return $pegawai;
    }

    public function test_front_backup_exports_order_details(): void
    {
        $this->seed(KategoriPesananSeeder::class);
        $this->signInFront();

        $created = $this->postJson('/depan/pesanan', [
            'id_pegawai' => 1,
            'pemesan' => ['nama' => 'Pelanggan Backup'],
            'items' => [
                ['id_kategori' => 'KAT-001', 'qty' => 2],
                ['id_kategori' => 'KAT-009', 'qty' => 1],
            ],
            'metode_bayar' => 'Belum bayar',
        ])->assertCreated();

        $backup = json_decode($this->get('/backup')->streamedContent(), true, flags: JSON_THROW_ON_ERROR);

        $this->assertArrayHasKey('detail_pesanan', $backup['tables']);
        $this->assertCount(2, $backup['tables']['detail_pesanan']);
        $this->assertSame($created->json('order.id'), $backup['tables']['detail_pesanan'][0]['id_pesanan']);
    }

    public function test_front_backup_import_restores_order_details(): void
    {
        $this->seed(KategoriPesananSeeder::class);
        $this->signInFront();

        $created = $this->postJson('/depan/pesanan', [
            'id_pegawai' => 1,
            'pemesan' => ['nama' => 'Pelanggan Restore'],
            'items' => [['id_kategori' => 'KAT-001', 'qty' => 2]],
            'metode_bayar' => 'Belum bayar',
        ])->assertCreated();

        $detail = DB::table('detail_pesanan')->first();
        DB::table('detail_pesanan')->delete();

        $payload = [
            'format' => 'larisma-laundry-laravel-backup',
            'version' => 1,
            'sourceRole' => 'front',
            'tables' => [
                'detail_pesanan' => [[
                    'id_detail' => $detail->id_detail,
                    'id_pesanan' => $detail->id_pesanan,
                    'id_kategori' => $detail->id_kategori,
                    'jumlah' => $detail->jumlah,
                    'satuan' => $detail->satuan,
                    'tarif_saat_pesan' => $detail->tarif_saat_pesan,
                    'subtotal' => $detail->subtotal,
                ]],
            ],
        ];

        $this->post('/backup', [
            'backup' => UploadedFile::fake()->createWithContent('backup.json', json_encode($payload, JSON_THROW_ON_ERROR)),
        ])->assertOk();

        $this->assertDatabaseHas('detail_pesanan', [
            'id_detail' => $detail->id_detail,
            'id_pesanan' => $created->json('order.id'),
            'id_kategori' => 'KAT-001',
        ]);
    }
}
