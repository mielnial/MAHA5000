<?php

namespace App\Models\role\pegawaibelakang;

use Illuminate\Database\Eloquent\Relations\Pivot;

class MenambahStok extends Pivot
{
    protected $table = 'menambah_stok';

    /**
     * This table uses the composite primary key (id_penerimaan, id_barang).
     * Laravel's custom pivot relation tracks both keys for pivot operations.
     */
    public $incrementing = false;

    protected $keyType = 'string';

    public $timestamps = false;

    protected $fillable = [
        'id_penerimaan',
        'id_barang',
        'harga_per_unit',
        'jumlah_beli',
    ];

    protected function casts(): array
    {
        return [
            'harga_per_unit' => 'decimal:2',
            'jumlah_beli' => 'decimal:2',
        ];
    }

    public function setRawAttributes(array $attributes, $sync = false)
    {
        return parent::setRawAttributes(array_change_key_case($attributes, CASE_LOWER), $sync);
    }
}
