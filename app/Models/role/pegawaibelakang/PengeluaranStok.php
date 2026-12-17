<?php

namespace App\Models\role\pegawaibelakang;

use App\Models\Pegawai;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\BelongsToMany;

class PengeluaranStok extends Model
{
    protected $table = 'pengeluaran_stok';

    protected $primaryKey = 'id_pengeluaran';

    public $incrementing = false;

    protected $keyType = 'string';

    public $timestamps = false;

    protected $fillable = [
        'id_pengeluaran',
        'id_pegawai',
        'tanggal',
    ];

    protected function casts(): array
    {
        return [
            'tanggal' => 'date',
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
            'mengurangi_stok',
            'id_pengeluaran',
            'id_barang',
            'id_pengeluaran',
            'id_barang',
        )->using(MengurangiStok::class)
            ->withPivot('jumlah_pengambilan');
    }
}
