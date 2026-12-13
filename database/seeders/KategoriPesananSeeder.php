<?php

namespace Database\Seeders;

use App\Models\role\pegawaidepan\KategoriPesanan;
use Illuminate\Database\Seeder;

class KategoriPesananSeeder extends Seeder
{
    public function run(): void
    {
        $items = [
            ['id_kategori' => 'KAT-001', 'nama_kategori' => 'Cuci Siap Pakai 2-3 Hari', 'tarif' => 7000, 'satuan' => 'kg'],
            ['id_kategori' => 'KAT-002', 'nama_kategori' => 'Cuci Siap Pakai 1 Hari Express', 'tarif' => 12000, 'satuan' => 'kg'],
            ['id_kategori' => 'KAT-003', 'nama_kategori' => 'Cuci Siap Pakai Express (8 Jam)', 'tarif' => 15000, 'satuan' => 'kg'],
            ['id_kategori' => 'KAT-004', 'nama_kategori' => 'Cuci Siap Pakai Kilat Khusus (4 Jam)', 'tarif' => 20000, 'satuan' => 'kg'],
            ['id_kategori' => 'KAT-005', 'nama_kategori' => 'Setrika (Tanpa Mencuci) 2 Hari', 'tarif' => 6000, 'satuan' => 'kg'],
            ['id_kategori' => 'KAT-006', 'nama_kategori' => 'Setrika Express 1 Hari', 'tarif' => 9000, 'satuan' => 'kg'],
            ['id_kategori' => 'KAT-007', 'nama_kategori' => 'Cuci Lipat', 'tarif' => 5000, 'satuan' => 'kg'],
            ['id_kategori' => 'KAT-008', 'nama_kategori' => 'Cuci Lipat Express 1 Hari', 'tarif' => 8000, 'satuan' => 'kg'],
            ['id_kategori' => 'KAT-009', 'nama_kategori' => 'Bantal / Guling', 'tarif' => 20000, 'satuan' => 'pcs'],
            ['id_kategori' => 'KAT-010', 'nama_kategori' => 'Selimut Kecil', 'tarif' => 12000, 'satuan' => 'pcs'],
            ['id_kategori' => 'KAT-011', 'nama_kategori' => 'Selimut Sedang', 'tarif' => 17000, 'satuan' => 'pcs'],
            ['id_kategori' => 'KAT-012', 'nama_kategori' => 'Selimut Besar', 'tarif' => 22000, 'satuan' => 'pcs'],
            ['id_kategori' => 'KAT-013', 'nama_kategori' => 'Bed Cover Kecil (120 cm)', 'tarif' => 20000, 'satuan' => 'pcs'],
            ['id_kategori' => 'KAT-014', 'nama_kategori' => 'Bed Cover Besar (160 cm)', 'tarif' => 30000, 'satuan' => 'pcs'],
            ['id_kategori' => 'KAT-015', 'nama_kategori' => 'Bed Cover King (180 cm)', 'tarif' => 40000, 'satuan' => 'pcs'],
            ['id_kategori' => 'KAT-016', 'nama_kategori' => 'Bed Cover Supper Tebal', 'tarif' => 50000, 'satuan' => 'pcs'],
            ['id_kategori' => 'KAT-017', 'nama_kategori' => 'Boneka Kecil (tinggi 20 cm)', 'tarif' => 15000, 'satuan' => 'pcs'],
            ['id_kategori' => 'KAT-018', 'nama_kategori' => 'Boneka Besar (tinggi 40 cm)', 'tarif' => 25000, 'satuan' => 'pcs'],
            ['id_kategori' => 'KAT-019', 'nama_kategori' => 'Tas', 'tarif' => 20000, 'satuan' => 'pcs'],
            ['id_kategori' => 'KAT-020', 'nama_kategori' => 'Sepatu', 'tarif' => 25000, 'satuan' => 'pcs'],
        ];

        foreach ($items as $item) {
            KategoriPesanan::query()->updateOrCreate(
                ['id_kategori' => $item['id_kategori']],
                [
                    'nama_kategori' => $item['nama_kategori'],
                    'tarif' => $item['tarif'],
                    'satuan' => $item['satuan'],
                ],
            );
        }
    }
}
