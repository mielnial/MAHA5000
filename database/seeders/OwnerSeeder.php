<?php

namespace Database\Seeders;

use App\Models\Pegawai;
use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\Hash;

class OwnerSeeder extends Seeder
{
    public function run(): void
    {
        $existingOwner = Pegawai::query()
            ->where('peran', 'owner')
            ->first();

        if ($existingOwner) {
            return;
        }

        $nextId = ((int) Pegawai::query()->max('id_pegawai')) + 1;

        Pegawai::query()->create([
            'id_pegawai' => $nextId,
            'nama' => 'Owner Larisma',
            'username' => 'owner',
            'password_hash' => Hash::make('larisma123'),
            'peran' => 'owner',
            'status_aktif' => true,
        ]);
    }
}
