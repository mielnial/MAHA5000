<?php

namespace Tests\Feature;

use App\Models\Pegawai;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Hash;
use Tests\TestCase;

class LoginRememberTest extends TestCase
{
    use RefreshDatabase;

    public function test_login_can_remember_the_employee_on_this_device(): void
    {
        Pegawai::query()->create([
            'id_pegawai' => 1,
            'nama' => 'Teh Rina',
            'username' => 'tehrina',
            'password_hash' => Hash::make('kata-sandi-uji'),
            'peran' => 'pegawai',
            'status_aktif' => true,
        ]);

        $response = $this->post('/login', [
            'username' => 'tehrina',
            'password' => 'kata-sandi-uji',
            'remember' => '1',
        ]);

        $response->assertRedirectToRoute('work-area.choose');

        $this->assertNotEmpty(Pegawai::query()->where('username', 'tehrina')->value('remember_token'));
        $this->assertAuthenticatedAs(Pegawai::query()->where('username', 'tehrina')->first());
        $response->assertCookieNotExpired(Auth::guard()->getRecallerName());
    }
}
