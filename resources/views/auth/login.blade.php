<!doctype html>
<html lang="id">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <meta name="theme-color" content="#092f72">
    <title>Masuk — Larisma Laundry</title>
    <link rel="stylesheet" href="{{ asset('style.css') }}?v=larisma-register-3">
    <style>#registerModal[hidden] { display: none; }</style>
</head>
<body>
    <main class="login-wrap">
        <section class="login-art">
            <div class="brand">
                <img
                    class="brand-logo"
                    src="{{ asset('assets/logo-larisma.jpg') }}"
                    alt="Logo Larisma Laundry"
                >
            </div>

            <div class="login-story">
                <div class="eyebrow">Laundry, terasa lebih teratur</div>
                <h1>Setiap helai,<br><i>tercatat rapi.</i></h1>
                <p>Masuk untuk mengelola ruang kerja Larisma Laundry.</p>
                <div class="shapes">
                    <i class="shape"></i>
                    <i class="shape"></i>
                    <i class="shape"></i>
                </div>
            </div>

            <span class="tiny">LARISMA LAUNDRY · SARIJADI</span>
        </section>

        <section class="login-panel">
            <form class="login-form" method="POST" action="{{ route('login.store') }}">
                @csrf

                <div class="eyebrow">Selamat datang</div>
                <h2>Masuk ke ruang kerja</h2>
                <p>Masukkan username dan kata sandi akun pegawai.</p>

                @if ($errors->any())
                    <div role="alert" style="color:#bd4238; margin-bottom:12px;">
                        {{ $errors->first() }}
                    </div>
                @endif
                @if (session('status'))
                    <div role="status" style="color:#18734a; margin-bottom:12px;">
                        {{ session('status') }}
                    </div>
                @endif

                <div class="login-fields">
                    <div class="field">
                        <label for="username">Username</label>
                        <input
                            id="username"
                            name="username"
                            type="text"
                            value="{{ old('username', request()->cookie('larisma_saved_username', '')) }}"
                            autocomplete="username"
                            required
                            autofocus
                        >
                    </div>

                    <div class="field">
                        <label for="password">Kata sandi</label>
                        <input
                            id="password"
                            name="password"
                            type="password"
                            autocomplete="current-password"
                            required
                        >
                    </div>
                </div>

                <label class="login-remember" for="remember">
                    <input id="remember" name="remember" type="checkbox" value="1" @checked(old('remember'))>
                    <span>Ingat perangkat ini</span>
                </label>

                <button class="btn primary" type="submit">Masuk</button>
                <button class="register" type="button" id="openRegister">Buat akun pegawai</button>
            </form>
        </section>
    </main>

    <div class="modal-bg" id="registerModal" @if (!$errors->register->any()) hidden @endif>
        <section class="modal" role="dialog" aria-modal="true" aria-labelledby="registerTitle">
            <div class="modal-head">
                <div>
                    <div class="eyebrow">Larisma Laundry</div>
                    <h3 id="registerTitle">Buat akun pegawai</h3>
                </div>
                <button class="close" type="button" id="closeRegister" aria-label="Tutup">×</button>
            </div>

            <p class="muted" style="font-size:12px">Buat akun untuk masuk ke ruang kerja. Setelah masuk, pilih bagian depan atau belakang.</p>

            @if ($errors->register->any())
                <div role="alert" style="color:#bd4238; margin-bottom:12px;">{{ $errors->register->first() }}</div>
            @endif

            <form method="POST" action="{{ route('register.store') }}">
                @csrf
                <div class="form-grid">
                    <div class="field wide">
                        <label for="registerName">Nama pegawai</label>
                        <input id="registerName" name="nama" value="{{ old('nama') }}" maxlength="100" required>
                    </div>
                    <div class="field wide">
                        <label for="registerUsername">Username</label>
                        <input id="registerUsername" name="username" value="{{ old('username') }}" maxlength="50" autocomplete="username" required>
                    </div>
                    <div class="field">
                        <label for="registerPassword">Kata sandi</label>
                        <input id="registerPassword" type="password" name="password" minlength="6" autocomplete="new-password" required>
                    </div>
                    <div class="field">
                        <label for="registerPasswordConfirm">Ulangi kata sandi</label>
                        <input id="registerPasswordConfirm" type="password" name="password_confirmation" minlength="6" autocomplete="new-password" required>
                    </div>
                    <div class="field wide">
                        <label for="registerInvite">Kode undangan dari owner</label>
                        <input id="registerInvite" name="kode_undangan" inputmode="numeric" pattern="[0-9]{6}" maxlength="6" placeholder="6 digit · berlaku 60 detik" value="{{ old('kode_undangan') }}" required>
                    </div>
                </div>
                <div class="notice">Minta kode aktif kepada owner. Kode berganti setiap 60 detik. Akun dibuat sebagai pegawai dan kata sandi disimpan dalam bentuk hash.</div>
                <div class="form-actions"><button class="btn primary" type="submit">Buat akun pegawai</button></div>
            </form>
        </section>
    </div>

    <script>
        const registerModal = document.getElementById('registerModal');
        document.getElementById('openRegister').addEventListener('click', () => {
            registerModal.hidden = false;
            document.getElementById('registerName').focus();
        });
        document.getElementById('closeRegister').addEventListener('click', () => {
            registerModal.hidden = true;
        });
        registerModal.addEventListener('click', event => {
            if (event.target === registerModal) registerModal.hidden = true;
        });
    </script>
</body>
</html>
