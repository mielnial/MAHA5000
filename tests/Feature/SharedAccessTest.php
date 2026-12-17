<?php

namespace Tests\Feature;

use App\Models\Pegawai;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Hash;
use Tests\TestCase;

class SharedAccessTest extends TestCase
{
    use RefreshDatabase;

    private function employee(int $id, string $username, string $role = 'pegawai'): Pegawai
    {
        return Pegawai::query()->create([
            'id_pegawai' => $id,
            'nama' => ucfirst($username),
            'username' => $username,
            'password_hash' => Hash::make('kata-sandi-uji'),
            'peran' => $role,
            'status_aktif' => true,
        ]);
    }

    public function test_staff_area_session_limits_access_to_the_selected_work_area(): void
    {
        $pegawai = $this->employee(1, 'rina');

        $this->actingAs($pegawai)
            ->withSession(['work_area' => 'front'])
            ->get('/belakang/stok')
            ->assertRedirectToRoute('work-area.choose');

        $this->withSession(['work_area' => 'back'])
            ->get('/depan/pesanan')
            ->assertRedirectToRoute('work-area.choose');
    }

    public function test_owner_cannot_open_staff_work_area(): void
    {
        $owner = $this->employee(1, 'owner', 'owner');

        $this->actingAs($owner)
            ->withSession(['work_area' => 'front'])
            ->get('/depan/pesanan')
            ->assertForbidden();
    }
}
