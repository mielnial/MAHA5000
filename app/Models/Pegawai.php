<?php

namespace App\Models;

use App\Models\role\pegawaibelakang\PenerimaanStok;
use App\Models\role\pegawaibelakang\PengeluaranStok;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Foundation\Auth\User as Authenticatable;

class Pegawai extends Authenticatable
{
    protected $table = 'pegawai';

    protected $primaryKey = 'id_pegawai';

    public $incrementing = false;

    protected $keyType = 'int';

    public $timestamps = false;

    protected $fillable = [
        'id_pegawai',
        'nama',
        'username',
        'password_hash',
        'peran',
        'area_kerja',
        'status_aktif',
    ];

    protected $hidden = [
        'password_hash',
    ];

    protected function casts(): array
    {
        return [
            'status_aktif' => 'boolean',
        ];
    }

    public function setRawAttributes(array $attributes, $sync = false)
    {
        $attributes = array_change_key_case($attributes, CASE_LOWER);

        return parent::setRawAttributes($attributes, $sync);
    }

    public function getAuthPasswordName()
    {
        return 'password_hash';
    }

    public function penerimaanStok(): HasMany
    {
        return $this->hasMany(
            PenerimaanStok::class,
            'id_pegawai',
            'id_pegawai'
        );
    }

    public function pengeluaranStok(): HasMany
    {
        return $this->hasMany(
            PengeluaranStok::class,
            'id_pegawai',
            'id_pegawai'
        );
    }
}
