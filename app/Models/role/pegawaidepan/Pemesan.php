<?php

namespace App\Models\role\pegawaidepan;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\HasMany;

class Pemesan extends Model
{
    protected $table = 'pemesan';

    protected $primaryKey = 'id_pemesan';

    public $incrementing = false;

    protected $keyType = 'string';

    public $timestamps = false;

    protected $fillable = [
        'id_pemesan',
        'nama',
        'no_hp',
    ];

    public function setRawAttributes(array $attributes, $sync = false)
    {
        return parent::setRawAttributes(array_change_key_case($attributes, CASE_LOWER), $sync);
    }

    public function pesanan(): HasMany
    {
        return $this->hasMany(Pesanan::class, 'id_pemesan', 'id_pemesan');
    }
}
