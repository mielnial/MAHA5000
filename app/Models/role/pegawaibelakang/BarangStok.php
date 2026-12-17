<?php

namespace App\Models\role\pegawaibelakang;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsToMany;

class BarangStok extends Model
{
    protected $table = 'barang_stok';

    protected $primaryKey = 'id_barang';

    public $incrementing = false;

    protected $keyType = 'string';

    public $timestamps = false;

    protected $fillable = [
        'id_barang',
        'nama_barang',
        'stok_minimum',
        'stok_tersedia',
        'satuan',
        'kode_barang',
    ];

    protected function casts(): array
    {
        return [
            'stok_minimum' => 'decimal:2',
            'stok_tersedia' => 'decimal:2',
        ];
    }

    public function setRawAttributes(array $attributes, $sync = false)
    {
        return parent::setRawAttributes(array_change_key_case($attributes, CASE_LOWER), $sync);
    }

    public function penerimaanStok(): BelongsToMany
    {
        return $this->belongsToMany(
            PenerimaanStok::class,
            'menambah_stok',
            'id_barang',
            'id_penerimaan',
            'id_barang',
            'id_penerimaan',
        )->using(MenambahStok::class)
            ->withPivot('harga_per_unit', 'jumlah_beli');
    }

    public function pengeluaranStok(): BelongsToMany
    {
        return $this->belongsToMany(
            PengeluaranStok::class,
            'mengurangi_stok',
            'id_barang',
            'id_pengeluaran',
            'id_barang',
            'id_pengeluaran',
        )->using(MengurangiStok::class)
            ->withPivot('jumlah_pengambilan');
    }
}
