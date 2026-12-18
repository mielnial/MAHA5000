<?php

namespace App\Models\role\pegawaidepan;

use App\Models\Pegawai;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

class Pesanan extends Model
{
    protected $table = 'pesanan';

    protected $primaryKey = 'id_pesanan';

    public $incrementing = false;

    protected $keyType = 'string';

    public $timestamps = false;

    protected $fillable = [
        'id_pesanan',
        'id_pemesan',
        'id_pegawai',
        'id_kategori',
        'metode_bayar',
        'status_pembayaran',
        'tanggal_masuk',
        'tanggal_diambil',
        'status_pesanan',
        'catatan',
        'total',
    ];

    protected function casts(): array
    {
        return [
            'tanggal_masuk' => 'datetime',
            'tanggal_diambil' => 'date:Y-m-d',
            'total' => 'decimal:2',
        ];
    }

    public function setRawAttributes(array $attributes, $sync = false)
    {
        return parent::setRawAttributes(array_change_key_case($attributes, CASE_LOWER), $sync);
    }

    public function pemesan(): BelongsTo
    {
        return $this->belongsTo(Pemesan::class, 'id_pemesan', 'id_pemesan');
    }

    public function pegawai(): BelongsTo
    {
        return $this->belongsTo(Pegawai::class, 'id_pegawai', 'id_pegawai');
    }

    public function kategoriPesanan(): BelongsTo
    {
        return $this->belongsTo(KategoriPesanan::class, 'id_kategori', 'id_kategori');
    }

    public function detailPesanan(): HasMany
    {
        return $this->hasMany(DetailPesanan::class, 'id_pesanan', 'id_pesanan');
    }
}
