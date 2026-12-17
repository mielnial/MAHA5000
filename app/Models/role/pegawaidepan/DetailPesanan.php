<?php

namespace App\Models\role\pegawaidepan;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class DetailPesanan extends Model
{
    protected $table = 'detail_pesanan';

    protected $primaryKey = 'id_detail';

    public $incrementing = false;

    protected $keyType = 'int';

    public $timestamps = false;

    protected $fillable = [
        'id_detail',
        'id_pesanan',
        'id_kategori',
        'jumlah',
        'satuan',
        'tarif_saat_pesan',
        'subtotal',
    ];

    protected function casts(): array
    {
        return [
            'jumlah' => 'decimal:2',
            'tarif_saat_pesan' => 'decimal:2',
            'subtotal' => 'decimal:2',
        ];
    }

    public function setRawAttributes(array $attributes, $sync = false)
    {
        return parent::setRawAttributes(array_change_key_case($attributes, CASE_LOWER), $sync);
    }

    public function pesanan(): BelongsTo
    {
        return $this->belongsTo(Pesanan::class, 'id_pesanan', 'id_pesanan');
    }

    public function kategoriPesanan(): BelongsTo
    {
        return $this->belongsTo(KategoriPesanan::class, 'id_kategori', 'id_kategori');
    }
}
