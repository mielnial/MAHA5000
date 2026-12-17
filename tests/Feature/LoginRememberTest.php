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

    public function test_logout_ends_the_authenticated_session(): void
    {
        $pegawai = Pegawai::query()->create([
            'id_pegawai' => 1,
            'nama' => 'Teh Rina',
            'username' => 'tehrina',
            'password_hash' => Hash::make('kata-sandi-uji'),
            'peran' => 'pegawai',
            'status_aktif' => true,
        ]);

        $this->actingAs($pegawai)
            ->post('/logout')
            ->assertRedirectToRoute('login');

        $this->assertGuest();
    }

    public function test_profile_update_requires_current_password_and_hashes_new_password(): void
    {
        $pegawai = Pegawai::query()->create([
            'id_pegawai' => 1,
            'nama' => 'Teh Rina',
            'username' => 'tehrina',
            'password_hash' => Hash::make('kata-sandi-awal'),
            'peran' => 'pegawai',
            'status_aktif' => true,
        ]);

        $this->actingAs($pegawai)
            ->postJson('/profil', [
                'username' => 'tehrina',
                'current_password' => 'salah',
                'new_password' => 'kata-sandi-baru',
                'new_password_confirmation' => 'kata-sandi-baru',
            ])
            ->assertUnprocessable()
            ->assertJsonValidationErrors(['current_password']);

        $this->postJson('/profil', [
            'username' => 'tehrina-baru',
            'current_password' => 'kata-sandi-awal',
            'new_password' => 'kata-sandi-baru',
            'new_password_confirmation' => 'kata-sandi-baru',
        ])->assertOk()
            ->assertJsonPath('username', 'tehrina-baru');

        $pegawai->refresh();
        $this->assertTrue(Hash::check('kata-sandi-baru', $pegawai->password_hash));
    }
}
