<?php

namespace App\Http\Controllers\Auth;

use App\Http\Controllers\Controller;
use App\Models\Pegawai;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Cookie;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Hash;
use Illuminate\Validation\Rule;
use Illuminate\View\View;

class LoginController extends Controller
{
    public function create(): View
    {
        return view('auth.login');
    }

    public function store(Request $request): RedirectResponse
    {
        $credentials = $request->validate([
            'username' => ['required', 'string'],
            'password' => ['required', 'string'],
        ]);

        $credentials['status_aktif'] = true;

        $remember = $request->boolean('remember');

        if ($remember) {
            // Keep the persistent login cookie bounded to 30 days.
            Auth::guard()->setRememberDuration(30 * 24 * 60);
        }

        if (! Auth::attempt($credentials, $remember)) {
            return back()
                ->withErrors([
                    'username' => 'Username atau kata sandi salah, atau akun tidak aktif.',
                ])
                ->onlyInput('username');
        }

        $request->session()->regenerate();
        $request->session()->forget('work_area');

        if ($remember) {
            Cookie::queue(cookie(
                'larisma_saved_username',
                $credentials['username'],
                60 * 24 * 365,
                '/',
                null,
                $request->isSecure(),
                true,
                false,
                'lax',
            ));
        } else {
            Cookie::queue(Cookie::forget('larisma_saved_username'));
        }

        if (Auth::user()->peran === 'owner') {
            return redirect()->route('owner.dashboard');
        }

        return redirect()->route('work-area.choose');
    }

    public function register(Request $request): RedirectResponse
    {
        $data = $request->validateWithBag('register', [
            'nama' => ['required', 'string', 'max:100'],
            'username' => ['required', 'string', 'max:50', 'alpha_dash', Rule::unique('pegawai', 'username')],
            'password' => ['required', 'string', 'min:6', 'confirmed'],
            'kode_undangan' => [
                'required',
                'digits:6',
                function (string $attribute, mixed $value, \Closure $fail): void {
                    if (! hash_equals($this->currentInviteCode(), (string) $value)) {
                        $fail('Kode undangan salah atau sudah tidak berlaku. Minta kode aktif yang terbaru kepada owner.');
                    }
                },
            ],
        ]);

        DB::transaction(function () use ($data): void {
            $lastId = Pegawai::query()
                ->orderByDesc('id_pegawai')
                ->lockForUpdate()
                ->value('id_pegawai');

            Pegawai::query()->create([
                'id_pegawai' => (int) $lastId + 1,
                'nama' => $data['nama'],
                'username' => $data['username'],
                'password_hash' => Hash::make($data['password']),
                'peran' => 'pegawai',
                'status_aktif' => true,
            ]);
        });

        return redirect()
            ->route('login')
            ->with('status', 'Akun pegawai berhasil dibuat. Silakan masuk.');
    }

    public function selectWorkArea(Request $request): RedirectResponse
    {
        if (Auth::user()->peran !== 'pegawai') {
            abort(403);
        }

        $validated = $request->validate([
            'work_area' => ['required', Rule::in(['front', 'back'])],
        ]);

        $request->session()->put('work_area', $validated['work_area']);

        if ($validated['work_area'] === 'back') {
            return redirect()->route('belakang.stok.index');
        }

        return redirect()->route('depan.home');
    }

    public function updateProfile(Request $request): JsonResponse
    {
        $pegawai = Auth::user();

        $data = $request->validate([
            'username' => [
                'required',
                'string',
                'max:50',
                'alpha_dash',
                Rule::unique('pegawai', 'username')->ignore($pegawai->getAuthIdentifier(), 'id_pegawai'),
            ],
            'current_password' => ['required', 'string'],
            'new_password' => ['nullable', 'string', 'min:6', 'confirmed'],
        ]);

        if (! Hash::check($data['current_password'], $pegawai->password_hash)) {
            return response()->json([
                'message' => 'Kata sandi saat ini tidak cocok.',
                'errors' => ['current_password' => ['Kata sandi saat ini tidak cocok.']],
            ], 422);
        }

        $pegawai->username = $data['username'];

        if (! empty($data['new_password'])) {
            $pegawai->password_hash = Hash::make($data['new_password']);
        }

        $pegawai->save();

        return response()->json([
            'message' => 'Data login berhasil diperbarui.',
            'username' => $pegawai->username,
        ]);
    }

    public function destroy(Request $request): RedirectResponse
    {
        Auth::logout();

        $request->session()->invalidate();
        $request->session()->regenerateToken();

        return redirect()->route('login');
    }

    private function currentInviteCode(): string
    {
        $seed = 'larisma-'.intdiv(now()->timestamp, 60);
        $hash = 2166136261;

        foreach (str_split($seed) as $character) {
            $hash = (($hash ^ ord($character)) * 16777619) & 0xFFFFFFFF;
        }

        return str_pad((string) ($hash % 1000000), 6, '0', STR_PAD_LEFT);
    }
}
