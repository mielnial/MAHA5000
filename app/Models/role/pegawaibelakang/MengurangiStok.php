<?php

namespace App\Models\role\pegawaibelakang;

use Illuminate\Database\Eloquent\Relations\Pivot;

class MengurangiStok extends Pivot
{
    protected $table = 'mengurangi_stok';

    /**
     * This table uses the composite primary key (id_pengeluaran, id_barang).
     * Laravel's custom pivot relation tracks both keys for pivot operations.
     */
    public $incrementing = false;

    protected $keyType = 'string';

    public $timestamps = false;

    protected $fillable = [
        'id_pengeluaran',
        'id_barang',
        'jumlah_pengambilan',
    ];

    protected function casts(): array
    {
        return [
            'jumlah_pengambilan' => 'decimal:2',
        ];
    }

    public function setRawAttributes(array $attributes, $sync = false)
    {
        return parent::setRawAttributes(array_change_key_case($attributes, CASE_LOWER), $sync);
    }
}
