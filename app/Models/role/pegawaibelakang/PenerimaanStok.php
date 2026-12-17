<?php

namespace App\Models\role\pegawaibelakang;

use App\Models\Pegawai;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\BelongsToMany;

class PenerimaanStok extends Model
{
    protected $table = 'penerimaan_stok';

    protected $primaryKey = 'id_penerimaan';

    public $incrementing = false;

    protected $keyType = 'string';

    public $timestamps = false;

    protected $fillable = [
        'id_penerimaan',
        'id_pegawai',
        'tanggal',
        'total_biaya',
    ];

    protected function casts(): array
    {
        return [
            'tanggal' => 'date',
            'total_biaya' => 'decimal:2',
        ];
    }

    public function setRawAttributes(array $attributes, $sync = false)
    {
        return parent::setRawAttributes(array_change_key_case($attributes, CASE_LOWER), $sync);
    }

    public function pegawai(): BelongsTo
    {
        return $this->belongsTo(Pegawai::class, 'id_pegawai', 'id_pegawai');
    }

    public function barangs(): BelongsToMany
    {
        return $this->belongsToMany(
            BarangStok::class,
            'menambah_stok',
            'id_penerimaan',
            'id_barang',
            'id_penerimaan',
            'id_barang',
        )->using(MenambahStok::class)
            ->withPivot('harga_per_unit', 'jumlah_beli');
    }
}
